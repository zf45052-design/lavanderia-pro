<?php

namespace App\Services;

use App\Models\Aviso;
use App\Models\Pedido;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Avisos automáticos por WhatsApp.
 *
 * Dos modos de trabajo:
 *  - AUTOMÁTICO: si en el .env están WHATSAPP_TOKEN y WHATSAPP_PHONE_ID (API oficial de
 *    WhatsApp Business de Meta), el mensaje se envía solo, sin que nadie toque nada.
 *  - MANUAL ASISTIDO: sin esas claves, el aviso queda "pendiente" con el mensaje ya escrito
 *    y se envía con un clic desde la pantalla de Avisos (abre WhatsApp con el texto listo).
 *
 * En los dos casos queda registro de cada aviso y de si se envió.
 */
class Avisos
{
    // ¿Está conectada la API de WhatsApp Business?
    public static function automatico(): bool
    {
        return filled(config('services.whatsapp.token')) && filled(config('services.whatsapp.phone_id'));
    }

    // Crear el aviso de un pedido y, si hay API, enviarlo después de responder al usuario
    // (así la caja no espera a WhatsApp y sigue siendo rápida)
    public static function crear(Pedido $pedido, string $tipo): ?Aviso
    {
        if (! config('services.whatsapp.activo', true)) {
            return null;
        }

        $pedido->loadMissing('cliente');
        $telefono = $pedido->cliente?->whatsapp;

        $aviso = Aviso::create([
            'pedido_id' => $pedido->id,
            'tipo' => $tipo,
            'telefono' => $telefono,
            'mensaje' => self::mensaje($pedido, $tipo),
            'estado' => $telefono ? 'pendiente' : 'sin_telefono',
        ]);

        if ($telefono && self::automatico()) {
            $id = $aviso->id;
            dispatch(fn () => self::enviar(Aviso::find($id)))->afterResponse();
        }

        return $aviso;
    }

    // Enviar un aviso por la API de WhatsApp Business (Meta Cloud API)
    public static function enviar(?Aviso $aviso): ?Aviso
    {
        if (! $aviso || ! $aviso->telefono || $aviso->estado === 'enviado' || ! self::automatico()) {
            return $aviso;
        }

        $plantilla = config('services.whatsapp.plantilla');

        // Fuera de una conversación abierta, WhatsApp solo permite plantillas aprobadas por Meta
        $contenido = $plantilla
            ? ['type' => 'template', 'template' => [
                'name' => $plantilla,
                'language' => ['code' => config('services.whatsapp.idioma', 'es')],
                'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $aviso->mensaje]]]],
            ]]
            : ['type' => 'text', 'text' => ['body' => $aviso->mensaje]];

        try {
            $respuesta = Http::withToken(config('services.whatsapp.token'))
                ->timeout(10)
                ->post(
                    'https://graph.facebook.com/' . config('services.whatsapp.version', 'v21.0') . '/'
                        . config('services.whatsapp.phone_id') . '/messages',
                    ['messaging_product' => 'whatsapp', 'to' => $aviso->telefono] + $contenido
                );

            if ($respuesta->successful()) {
                $aviso->update(['estado' => 'enviado', 'canal' => 'api', 'error' => null, 'enviado_at' => now()]);
            } else {
                $aviso->update([
                    'estado' => 'error',
                    'error' => mb_substr($respuesta->json('error.message') ?? ('HTTP ' . $respuesta->status()), 0, 250),
                ]);
            }
        } catch (Throwable $e) {
            $aviso->update(['estado' => 'error', 'error' => mb_substr($e->getMessage(), 0, 250)]);
        }

        return $aviso;
    }

    // Recordar a los clientes que tienen la ropa lista y no vinieron a recogerla
    public static function enviarRecordatorios(): int
    {
        $dias = (int) config('services.whatsapp.dias_recordatorio', 3);
        $creados = 0;

        Pedido::with('cliente')
            ->where('estado', 'listo')
            ->where('listo_at', '<=', now()->subDays($dias))
            // no repetir el recordatorio si ya se mandó uno en los últimos días
            ->whereDoesntHave('avisos', fn ($q) => $q->where('tipo', 'recordatorio')->where('created_at', '>', now()->subDays($dias)))
            ->each(function (Pedido $pedido) use (&$creados) {
                $aviso = self::crear($pedido, 'recordatorio');
                if ($aviso && self::automatico()) {
                    self::enviar($aviso);
                }
                $creados++;
            });

        return $creados;
    }

    // Texto de cada mensaje
    public static function mensaje(Pedido $pedido, string $tipo): string
    {
        $bs = fn ($n) => number_format((float) $n, 2, ',', '.') . ' Bs';
        $nombre = trim(explode(' ', (string) $pedido->cliente?->nombre)[0] ?? '');
        $hola = 'Hola' . ($nombre !== '' ? ' ' . $nombre : '') . ', ';
        $saldo = $pedido->saldo > 0 ? 'Saldo a pagar: ' . $bs($pedido->saldo) . '.' : 'Tu pedido ya está pagado.';

        return match ($tipo) {
            'recibido' => $hola . 'recibimos tu pedido N.º ' . $pedido->numero . ' en Lavandería Pro ('
                . mb_strimwidth((string) $pedido->descripcion_prendas, 0, 120, '…') . '). Total: ' . $bs($pedido->total)
                . ', a cuenta: ' . $bs($pedido->a_cuenta) . '. '
                . ($pedido->fecha_entrega ? 'Entrega: ' . $pedido->fecha_entrega->format('d/m/Y') . '. ' : '')
                . '¡Gracias por tu preferencia!',
            'listo' => $hola . 'tu pedido N.º ' . $pedido->numero . ' de Lavandería Pro ya está LISTO para recoger. '
                . $saldo . ' ¡Te esperamos!',
            'recordatorio' => $hola . 'te recordamos que tu pedido N.º ' . $pedido->numero . ' está listo desde el '
                . ($pedido->listo_at?->format('d/m/Y') ?? 'hace unos días') . ' y te espera en Lavandería Pro. ' . $saldo,
            default => $hola . 'tienes novedades de tu pedido N.º ' . $pedido->numero . '.',
        };
    }
}

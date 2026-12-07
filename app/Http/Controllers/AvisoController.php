<?php

namespace App\Http\Controllers;

use App\Models\Aviso;
use App\Services\Avisos;
use Illuminate\Http\Request;

class AvisoController extends Controller
{
    // Historial de avisos por WhatsApp (los pendientes primero)
    public function index(Request $request)
    {
        $estado = $request->query('estado');

        $avisos = Aviso::with('pedido.cliente')
            ->when(array_key_exists((string) $estado, Aviso::ESTADOS), fn ($q) => $q->where('estado', $estado))
            ->orderByRaw("estado = 'pendiente' desc")
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('avisos.index', [
            'avisos' => $avisos,
            'estado' => $estado,
            'automatico' => Avisos::automatico(),
            'conteo' => Aviso::selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado'),
        ]);
    }

    // Reintentar el envío automático (cuando hubo un error con la API)
    public function enviar(Aviso $aviso)
    {
        Avisos::enviar($aviso);

        return back()->with(
            $aviso->estado === 'enviado' ? 'success' : 'error',
            $aviso->estado === 'enviado' ? 'Aviso enviado por WhatsApp.' : 'No se pudo enviar: ' . ($aviso->error ?? 'revisa la configuración.')
        );
    }

    // Envío manual de un clic: se marca como enviado y se abre WhatsApp con el mensaje escrito
    public function manual(Aviso $aviso)
    {
        abort_unless($aviso->enlace, 404);

        $aviso->update(['estado' => 'enviado', 'canal' => 'manual', 'error' => null, 'enviado_at' => now()]);

        return redirect()->away($aviso->enlace);
    }

    // Generar ahora los recordatorios de pedidos listos sin recoger
    public function recordatorios()
    {
        $creados = Avisos::enviarRecordatorios();

        return back()->with('success', $creados
            ? "Se generaron {$creados} recordatorio(s)."
            : 'No hay pedidos listos esperando más de ' . config('services.whatsapp.dias_recordatorio', 3) . ' días.');
    }
}

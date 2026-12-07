<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Mensaje de WhatsApp para un cliente
class Aviso extends Model
{
    protected $table = 'avisos';

    public const TIPOS = [
        'recibido' => 'Pedido recibido',
        'listo' => 'Pedido listo',
        'recordatorio' => 'Recordatorio de recojo',
    ];

    public const ESTADOS = [
        'pendiente' => ['Pendiente', 'warning'],
        'enviado' => ['Enviado', 'success'],
        'error' => ['Error', 'danger'],
        'sin_telefono' => ['Sin teléfono', 'secondary'],
    ];

    protected $fillable = [
        'pedido_id',
        'tipo',
        'telefono',
        'mensaje',
        'estado',
        'canal',
        'error',
        'enviado_at',
    ];

    protected function casts(): array
    {
        return [
            'enviado_at' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function getTipoTextoAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function getEstadoTextoAttribute(): string
    {
        return self::ESTADOS[$this->estado][0] ?? $this->estado;
    }

    public function getEstadoColorAttribute(): string
    {
        return self::ESTADOS[$this->estado][1] ?? 'secondary';
    }

    // Enlace que abre WhatsApp con el mensaje ya escrito (envío manual de un clic)
    public function getEnlaceAttribute(): ?string
    {
        return $this->telefono
            ? 'https://wa.me/' . $this->telefono . '?text=' . rawurlencode($this->mensaje)
            : null;
    }
}

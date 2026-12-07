<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    // Estados posibles del pedido (valor en la BD => texto en pantalla)
    public const ESTADOS = [
        'recibido' => 'Recibido',
        'en_proceso' => 'En proceso',
        'listo' => 'Listo',
        'entregado' => 'Entregado',
    ];

    // Color de Bootstrap para cada estado
    public const COLORES = [
        'recibido' => 'secondary',
        'en_proceso' => 'warning',
        'listo' => 'info',
        'entregado' => 'success',
    ];

    // Servicios que ofrece la lavandería
    public const SERVICIOS = [
        'Lavado',
        'Planchado',
        'Lavado y planchado',
    ];

    protected $fillable = [
        'cliente_id',
        'descripcion_prendas',
        'servicio',
        'cantidad',
        'precio_unitario',
        'total',
        'a_cuenta',
        'fecha_recepcion',
        'fecha_entrega',
        'estado',
        'listo_at',
        'entregado_at',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'precio_unitario' => 'decimal:2',
            'total' => 'decimal:2',
            'a_cuenta' => 'decimal:2',
            'listo_at' => 'datetime',
            'entregado_at' => 'datetime',
            'fecha_recepcion' => 'date',
            'fecha_entrega' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    // Las prendas del pedido
    public function detalles(): HasMany
    {
        return $this->hasMany(PedidoDetalle::class);
    }

    // Avisos de WhatsApp enviados al cliente sobre este pedido
    public function avisos(): HasMany
    {
        return $this->hasMany(Aviso::class);
    }

    // Lo que falta cobrar
    public function getSaldoAttribute(): float
    {
        return max(0, round((float) $this->total - (float) $this->a_cuenta, 2));
    }

    // Número con ceros a la izquierda: 00042
    public function getNumeroAttribute(): string
    {
        return str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    // Siguiente paso del pedido (para el botón de avance rápido)
    public function getSiguienteEstadoAttribute(): ?string
    {
        $claves = array_keys(self::ESTADOS);
        $pos = array_search($this->estado, $claves, true);

        return $claves[$pos + 1] ?? null;
    }

    // Texto del estado, por ejemplo "En proceso"
    public function getEstadoTextoAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    // Color del estado para las etiquetas
    public function getEstadoColorAttribute(): string
    {
        return self::COLORES[$this->estado] ?? 'secondary';
    }

    // Pedido no entregado cuya fecha de entrega ya pasó
    public function getAtrasadoAttribute(): bool
    {
        return $this->estado !== 'entregado'
            && $this->fecha_entrega
            && $this->fecha_entrega->lt(today());
    }
}

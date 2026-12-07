<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prenda extends Model
{
    protected $table = 'prendas';

    // Qué columna de precio corresponde a cada servicio
    public const COLUMNA_PRECIO = [
        'Lavado' => 'precio_lavado',
        'Planchado' => 'precio_planchado',
        'Lavado y planchado' => 'precio_lavado_planchado',
    ];

    public const UNIDADES = [
        'pza' => 'Por pieza',
        'kg' => 'Por kilo',
    ];

    protected $fillable = [
        'nombre',
        'categoria',
        'precio_lavado',
        'precio_planchado',
        'precio_lavado_planchado',
        'unidad',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'precio_lavado' => 'decimal:2',
            'precio_planchado' => 'decimal:2',
            'precio_lavado_planchado' => 'decimal:2',
        ];
    }

    // Veces que se pidió esta prenda
    public function detalles(): HasMany
    {
        return $this->hasMany(PedidoDetalle::class);
    }

    // Precio de la prenda según el servicio elegido
    public function precioPara(string $servicio): float
    {
        $columna = self::COLUMNA_PRECIO[$servicio] ?? 'precio_lavado';

        return (float) $this->{$columna};
    }

    // Datos que usa la pantalla de registro rápido
    public function paraCaja(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'categoria' => $this->categoria ?: 'Otros',
            'unidad' => $this->unidad ?: 'pza',
            'precios' => collect(self::COLUMNA_PRECIO)->map(fn ($col) => (float) $this->{$col})->all(),
        ];
    }
}

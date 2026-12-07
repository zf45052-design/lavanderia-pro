<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'nombre',
        'telefono',
        'direccion',
    ];

    // Número para WhatsApp en formato internacional (Bolivia: 591 + 8 dígitos).
    // Devuelve null si no hay un teléfono válido.
    public function getWhatsappAttribute(): ?string
    {
        $numero = preg_replace('/\D/', '', (string) $this->telefono);

        if (strlen($numero) === 8) {
            return '591' . $numero;
        }

        return strlen($numero) >= 10 ? $numero : null;
    }

    // Un cliente puede tener varios pedidos
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }
}

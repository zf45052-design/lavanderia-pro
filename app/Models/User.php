<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    // Roles del sistema
    public const ROLES = [
        'admin' => 'Administrador',
        'cajero' => 'Cajero',
    ];

    protected $fillable = [
        'name',
        'email',
        'rol',
        'password',
    ];

    // El administrador puede todo; el cajero solo atiende la caja y los pedidos
    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function getRolTextoAttribute(): string
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}

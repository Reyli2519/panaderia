<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'cedula',
        'email',
        'rol',
        'password',
        'pregunta_seguridad',
        'respuesta_seguridad',
        'activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'respuesta_seguridad',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function esAdministrador(): bool
    {
        return $this->rol === 'administrador';
    }

    public function esPanadero(): bool
    {
        return $this->rol === 'panadero';
    }

    public function esCajero(): bool
    {
        return $this->rol === 'cajero';
    }

    public function etiquetaRol(): string
    {
        return match ($this->rol) {
            'administrador' => 'Administrador / Gerente',
            'panadero' => 'Maestro Panadero (Producción)',
            'cajero' => 'Cajero / Atención en Mostrador',
            default => ucfirst($this->rol),
        };
    }

    public function ordenesProduccion(): HasMany
    {
        return $this->hasMany(OrdenProduccion::class, 'usuario_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'usuario_id');
    }
}

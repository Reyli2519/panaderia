<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'cedula',
        'nombre',
        'telefono',
        'cantidad_compras',
        'monto_acumulado_usd',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad_compras' => 'integer',
            'monto_acumulado_usd' => 'decimal:2',
        ];
    }
}

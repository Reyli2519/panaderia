<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = [
        'rif',
        'razon_social',
        'telefono',
        'direccion',
        'correo',
        'contacto_nombre',
    ];

    public function insumos(): HasMany
    {
        return $this->hasMany(Insumo::class, 'proveedor_id');
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'proveedor_id');
    }
}

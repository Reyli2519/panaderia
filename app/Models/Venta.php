<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    protected $table = 'ventas';

    protected $fillable = [
        'numero_factura',
        'cliente_nombre',
        'cliente_cedula',
        'cliente_telefono',
        'usuario_id',
        'tasa_bcv',
        'subtotal_usd',
        'iva_usd',
        'total_usd',
        'total_bs',
        'metodo_pago',
        'referencia_pago',
        'estado',
        'motivo_anulacion',
        'fecha',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tasa_bcv' => 'decimal:2',
            'subtotal_usd' => 'decimal:2',
            'iva_usd' => 'decimal:2',
            'total_usd' => 'decimal:2',
            'total_bs' => 'decimal:2',
            'fecha' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'venta_id');
    }
}

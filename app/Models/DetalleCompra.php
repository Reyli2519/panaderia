<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCompra extends Model
{
    protected $table = 'detalle_compras';

    protected $fillable = [
        'compra_id',
        'tipo_item',
        'item_id',
        'nombre_item',
        'cantidad',
        'costo_unitario_usd',
        'subtotal_usd',
        'fecha_vencimiento_lote',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
            'costo_unitario_usd' => 'decimal:2',
            'subtotal_usd' => 'decimal:2',
            'fecha_vencimiento_lote' => 'date',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenProduccion extends Model
{
    protected $table = 'ordenes_produccion';

    protected $fillable = [
        'codigo_orden',
        'producto_id',
        'usuario_id',
        'tandas_horneadas',
        'unidades_esperadas',
        'unidades_obtenidas',
        'merma_horno',
        'costo_estimado_usd',
        'fecha_hora',
        'observaciones',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tandas_horneadas' => 'integer',
            'unidades_esperadas' => 'integer',
            'unidades_obtenidas' => 'integer',
            'merma_horno' => 'integer',
            'costo_estimado_usd' => 'decimal:2',
            'fecha_hora' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}

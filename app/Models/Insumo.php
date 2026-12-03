<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Insumo extends Model
{
    protected $table = 'insumos';

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria',
        'unidad_medida',
        'stock_actual',
        'stock_minimo',
        'costo_usd',
        'fecha_vencimiento',
        'proveedor_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_actual' => 'decimal:3',
            'stock_minimo' => 'decimal:3',
            'costo_usd' => 'decimal:2',
            'fecha_vencimiento' => 'date',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class, 'insumo_id');
    }

    public function estadoSemaforo(): string
    {
        $stock = (float) $this->stock_actual;
        $minimo = (float) $this->stock_minimo;

        if ($stock <= $minimo) {
            return 'critico';
        }

        if ($stock <= ($minimo * 1.35)) {
            return 'preventivo';
        }

        return 'optimo';
    }

    public function diasParaVencer(): ?int
    {
        if (! $this->fecha_vencimiento) {
            return null;
        }

        return (int) Carbon::today()->diffInDays($this->fecha_vencimiento, false);
    }

    public function estadoVencimiento(): string
    {
        $dias = $this->diasParaVencer();

        if ($dias === null) {
            return 'no_aplica';
        }

        if ($dias < 0) {
            return 'vencido';
        }

        if ($dias <= 7) {
            return 'critico';
        }

        if ($dias <= 20) {
            return 'proximo';
        }

        return 'vigente';
    }

    public function cantidadSugeridaReposicion(): float
    {
        $stock = (float) $this->stock_actual;
        $minimo = (float) $this->stock_minimo;
        $metaOptima = $minimo * 2.5;

        return round(max($minimo, $metaOptima - $stock), 2);
    }
}

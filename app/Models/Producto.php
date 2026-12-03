<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria',
        'precio_usd',
        'stock_actual',
        'stock_minimo',
        'es_elaborado',
        'tamano_tanda_base',
        'unidad_medida',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio_usd' => 'decimal:2',
            'stock_actual' => 'decimal:3',
            'stock_minimo' => 'decimal:3',
            'es_elaborado' => 'boolean',
            'tamano_tanda_base' => 'integer',
        ];
    }

    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class, 'producto_id');
    }

    public function ordenesProduccion(): HasMany
    {
        return $this->hasMany(OrdenProduccion::class, 'producto_id');
    }

    public function precioBs(?float $tasa = null): float
    {
        $tasaActiva = $tasa ?? Configuracion::tasaBcv();

        return round((float) $this->precio_usd * $tasaActiva, 2);
    }

    public function costoTandaUsd(): float
    {
        $costo = 0.0;
        foreach ($this->recetas as $receta) {
            if ($receta->insumo) {
                $costo += (float) $receta->cantidad_requerida * (float) $receta->insumo->costo_usd;
            }
        }

        return round($costo, 2);
    }

    public function costoUnitarioUsd(): float
    {
        $tanda = max(1, (int) $this->tamano_tanda_base);

        return round($this->costoTandaUsd() / $tanda, 3);
    }

    public function gananciaUnitariaUsd(): float
    {
        return round((float) $this->precio_usd - $this->costoUnitarioUsd(), 3);
    }

    public function gananciaTandaUsd(): float
    {
        $tanda = max(1, (int) $this->tamano_tanda_base);

        return round(((float) $this->precio_usd * $tanda) - $this->costoTandaUsd(), 2);
    }

    public function margenRentabilidadPorcentaje(): float
    {
        $precio = (float) $this->precio_usd;
        if ($precio <= 0) {
            return 0.0;
        }

        return round((($precio - $this->costoUnitarioUsd()) / $precio) * 100, 1);
    }

    public function tandasDisponiblesSegunAlmacen(): int
    {
        if (! $this->es_elaborado || $this->recetas->isEmpty()) {
            return 0;
        }

        $maxTandas = null;
        foreach ($this->recetas as $receta) {
            $requerido = (float) $receta->cantidad_requerida;
            $disponible = $receta->insumo ? (float) $receta->insumo->stock_actual : 0.0;
            if ($requerido <= 0) {
                continue;
            }
            $posibles = (int) floor($disponible / $requerido);
            if ($maxTandas === null || $posibles < $maxTandas) {
                $maxTandas = $posibles;
            }
        }

        return $maxTandas ?? 0;
    }
}

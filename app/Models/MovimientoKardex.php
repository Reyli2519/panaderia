<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoKardex extends Model
{
    protected $table = 'movimientos_kardex';

    protected $fillable = [
        'tipo_item',
        'item_id',
        'nombre_item',
        'tipo_movimiento',
        'cantidad',
        'stock_anterior',
        'stock_resultante',
        'unidad_medida',
        'usuario_id',
        'referencia',
        'observacion',
        'fecha',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
            'stock_anterior' => 'decimal:3',
            'stock_resultante' => 'decimal:3',
            'fecha' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function etiquetaMovimiento(): string
    {
        return match ($this->tipo_movimiento) {
            'ENTRADA_COMPRA' => 'Compra a Proveedor',
            'SALIDA_PRODUCCION' => 'Usado en el Horno',
            'RETIRO_ALMACEN' => 'Retiro de Almacén (Panadería)',
            'ENTRADA_PRODUCCION' => 'Pan Recién Horneado',
            'SALIDA_VENTA' => 'Venta en Mostrador',
            'ENTRADA_ANULACION' => 'Reverso por Anulación de Factura',
            'BAJA_MERMA' => 'Baja por Pérdida / Dañado',
            'INVENTARIO_INICIAL' => 'Carga Inicial',
            default => ucfirst(strtolower(str_replace('_', ' ', $this->tipo_movimiento))),
        };
    }
}

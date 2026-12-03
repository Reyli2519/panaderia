<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Encargo extends Model
{
    protected $table = 'encargos';

    protected $fillable = [
        'codigo_encargo',
        'cliente_nombre',
        'cliente_cedula',
        'cliente_telefono',
        'descripcion_pedido',
        'dedicatoria',
        'fecha_entrega',
        'monto_total_usd',
        'abono_usd',
        'saldo_pendiente_usd',
        'tasa_bcv',
        'metodo_pago',
        'referencia_pago',
        'estado',
        'usuario_id',
        'observaciones',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'datetime',
            'monto_total_usd' => 'decimal:2',
            'abono_usd' => 'decimal:2',
            'saldo_pendiente_usd' => 'decimal:2',
            'tasa_bcv' => 'decimal:2',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            'pendiente' => 'Pendiente',
            'en_produccion' => 'En Horno / Decoración',
            'listo' => 'Listo para Entregar',
            'entregado' => 'Entregado y Pagado',
            'cancelado' => 'Cancelado',
            default => ucfirst($this->estado),
        };
    }

    public function claseBadgeEstado(): string
    {
        return match ($this->estado) {
            'pendiente' => 'badge-preventivo',
            'en_produccion' => 'badge-info',
            'listo' => 'badge-optimo',
            'entregado' => 'badge-optimo',
            'cancelado' => 'badge-critico',
            default => 'badge-info',
        };
    }
}

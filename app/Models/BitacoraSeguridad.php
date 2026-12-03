<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class BitacoraSeguridad extends Model
{
    protected $table = 'bitacora_seguridad';

    protected $fillable = [
        'usuario_id',
        'modulo',
        'accion',
        'detalle',
        'ip',
        'fecha',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public static function registrar(string $modulo, string $accion, string $detalle, ?int $usuarioId = null): void
    {
        self::query()->create([
            'usuario_id' => $usuarioId ?? Auth::id(),
            'modulo' => $modulo,
            'accion' => $accion,
            'detalle' => $detalle,
            'ip' => request()?->ip() ?? '127.0.0.1',
            'fecha' => Carbon::now(),
        ]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $fillable = [
        'clave',
        'valor',
        'descripcion',
    ];

    public static function obtener(string $clave, string $porDefecto = ''): string
    {
        $registro = static::query()->where('clave', $clave)->first();

        return $registro ? $registro->valor : $porDefecto;
    }

    public static function tasaBcv(): float
    {
        if (! app()->runningUnitTests()) {
            static::sincronizarTasaBcvAutomatica(false);
        }

        return (float) static::obtener('tasa_bcv', '45.50');
    }

    public static function sincronizarTasaBcvAutomatica(bool $forzar = false): ?float
    {
        $hoy = Carbon::today()->toDateString();
        $ultimaSync = static::obtener('tasa_bcv_fecha_sync', '');
        $tasaActual = (float) static::obtener('tasa_bcv', '45.50');

        // Si ya sincronizó hoy y la tasa no es el valor semilla de respaldo (45.50), usar la guardada
        if (! $forzar && $ultimaSync === $hoy && $tasaActual !== 45.50) {
            return $tasaActual;
        }

        $tasaObtenida = static::consultarApisBcv();

        if ($tasaObtenida !== null && $tasaObtenida > 0) {
            $tasaFormateada = number_format($tasaObtenida, 2, '.', '');
            static::actualizarValor('tasa_bcv', $tasaFormateada, 'Tasa Oficial BCV (Bs./USD)');
            static::actualizarValor('tasa_bcv_fecha_sync', $hoy, 'Última sincronización diaria API BCV');
            static::actualizarValor('tasa_bcv_actualizado_en', Carbon::now()->format('d/m/Y h:i A'), 'Fecha y hora de actualización BCV');

            return (float) $tasaFormateada;
        }

        return null;
    }

    protected static function consultarApisBcv(): ?float
    {
        // 1. Fuente Primaria: DolarApi Venezuela (Oficial BCV)
        try {
            $respuesta = Http::withoutVerifying()
                ->timeout(5)
                ->acceptJson()
                ->get('https://ve.dolarapi.com/v1/dolares/oficial');

            if ($respuesta->successful()) {
                $promedio = $respuesta->json('promedio');
                if (is_numeric($promedio) && (float) $promedio > 0) {
                    return (float) $promedio;
                }
            }
        } catch (Throwable) {
            // Continúa a la fuente de respaldo
        }

        // 2. Fuente de Respaldo: Open Exchange Rates (VES)
        try {
            $respaldo = Http::withoutVerifying()
                ->timeout(5)
                ->acceptJson()
                ->get('https://open.er-api.com/v6/latest/USD');

            if ($respaldo->successful()) {
                $tasaVes = $respaldo->json('rates.VES');
                if (is_numeric($tasaVes) && (float) $tasaVes > 0) {
                    return (float) $tasaVes;
                }
            }
        } catch (Throwable) {
            // Sin conexión a internet o API no disponible
        }

        return null;
    }

    public static function actualizarValor(string $clave, string $valor, ?string $descripcion = null): void
    {
        static::query()->updateOrCreate(
            ['clave' => $clave],
            [
                'valor' => $valor,
                'descripcion' => $descripcion ?? $clave,
            ]
        );
    }
}

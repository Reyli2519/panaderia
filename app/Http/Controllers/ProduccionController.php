<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\OrdenProduccion;
use App\Models\Producto;
use App\Models\Receta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProduccionController extends Controller
{
    public function index(): View
    {
        $productosElaborados = Producto::query()
            ->where('es_elaborado', true)
            ->with(['recetas.insumo'])
            ->orderBy('codigo')
            ->get();

        $insumos = Insumo::query()->orderBy('nombre')->get();

        $ordenes = OrdenProduccion::query()
            ->with(['producto', 'usuario'])
            ->latest('fecha_hora')
            ->limit(25)
            ->get();

        $retirosAlmacen = MovimientoKardex::query()
            ->with('usuario')
            ->where('tipo_movimiento', 'RETIRO_ALMACEN')
            ->latest('fecha')
            ->limit(25)
            ->get();

        return view('produccion.index', [
            'productosElaborados' => $productosElaborados,
            'insumos' => $insumos,
            'ordenes' => $ordenes,
            'retirosAlmacen' => $retirosAlmacen,
            'tasaBcv' => Configuracion::tasaBcv(),
        ]);
    }

    public function guardarIngredienteReceta(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'exists:productos,id'],
            'insumo_id' => ['required', 'exists:insumos,id'],
            'cantidad_requerida' => ['required', 'numeric', 'gt:0', 'max:5000'],
        ], [
            'producto_id.required' => 'Seleccione el producto elaborado.',
            'producto_id.exists' => 'El producto seleccionado no existe.',
            'insumo_id.required' => 'Seleccione el ingrediente o insumo de almacén.',
            'insumo_id.exists' => 'El insumo seleccionado no existe.',
            'cantidad_requerida.required' => 'Indique la cantidad requerida por tanda.',
            'cantidad_requerida.gt' => 'La cantidad requerida por tanda debe ser mayor a cero (0).',
        ]);

        $producto = Producto::query()->findOrFail($datos['producto_id']);

        if (! $producto->es_elaborado) {
            return back()->with('error', 'Solo los productos elaborados en horno pueden tener receta técnica.');
        }

        Receta::query()->updateOrCreate(
            [
                'producto_id' => $producto->id,
                'insumo_id' => $datos['insumo_id'],
            ],
            [
                'cantidad_requerida' => $datos['cantidad_requerida'],
                'tamano_tanda' => $producto->tamano_tanda_base ?: 50,
            ]
        );

        return redirect()->route('produccion.index')->with(
            'exito',
            'Ingrediente actualizado en la ficha técnica (receta) de '.$producto->nombre.'.'
        );
    }

    public function eliminarIngredienteReceta(Receta $receta): RedirectResponse
    {
        $receta->load(['producto', 'insumo']);
        $detalle = "Ingrediente {$receta->insumo?->nombre} eliminado de la receta de {$receta->producto?->nombre}.";
        $receta->delete();

        BitacoraSeguridad::registrar('Producción', 'ELIMINACION_INGREDIENTE_RECETA', $detalle);

        return redirect()->route('produccion.index')->with('exito', 'Ingrediente retirado de la receta.');
    }

    public function procesarOrden(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'exists:productos,id'],
            'tandas_horneadas' => ['required', 'integer', 'min:1', 'max:50'],
            'merma_horno' => ['nullable', 'integer', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'producto_id.required' => 'Seleccione el producto que desea hornear.',
            'producto_id.exists' => 'El producto seleccionado no es válido.',
            'tandas_horneadas.required' => 'Indique la cantidad de tandas horneadas.',
            'tandas_horneadas.min' => 'Debe hornear al menos 1 tanda.',
            'tandas_horneadas.max' => 'El máximo permitido por orden es de 50 tandas.',
            'merma_horno.min' => 'La merma en horno no puede ser un número negativo.',
        ]);

        $producto = Producto::query()->with('recetas.insumo')->findOrFail($datos['producto_id']);

        if (! $producto->es_elaborado) {
            return back()->with('error', 'El producto seleccionado es de comercialización directa y no se hornea.');
        }

        if ($producto->recetas->isEmpty()) {
            return back()->with('error', 'El producto "'.$producto->nombre.'" no posee una receta configurada.');
        }

        $tandas = (int) $datos['tandas_horneadas'];
        $mermaHorno = (int) ($datos['merma_horno'] ?? 0);
        $unidadesEsperadas = $tandas * ($producto->tamano_tanda_base ?: 50);

        if ($mermaHorno >= $unidadesEsperadas) {
            return back()->with('error', 'La merma de horno no puede ser igual o mayor al total de unidades esperadas ('.$unidadesEsperadas.').');
        }

        // Verificar disponibilidad de cada insumo en almacén
        $faltantes = [];
        foreach ($producto->recetas as $renglon) {
            $insumo = $renglon->insumo;
            $requeridoTotal = round((float) $renglon->cantidad_requerida * $tandas, 3);
            if (! $insumo || (float) $insumo->stock_actual < $requeridoTotal) {
                $disponible = $insumo ? $insumo->stock_actual : 0;
                $unidad = $insumo ? $insumo->unidad_medida : '';
                $faltantes[] = ($insumo ? $insumo->nombre : 'Insumo')." (Requerido: {$requeridoTotal} {$unidad}, Disponible: {$disponible} {$unidad})";
            }
        }

        if (! empty($faltantes)) {
            return back()->with(
                'error',
                'No hay suficiente materia prima en el almacén para hornear '.$tandas.' tanda(s) de '.$producto->nombre.': '.implode(' | ', $faltantes)
            );
        }

        $unidadesObtenidas = $unidadesEsperadas - $mermaHorno;
        $costoTotalOrden = round($producto->costoTandaUsd() * $tandas, 2);

        try {
            DB::transaction(function () use ($producto, $tandas, $unidadesEsperadas, $unidadesObtenidas, $mermaHorno, $costoTotalOrden, $datos) {
                // Re-verificar stock de insumos bajo bloqueo pesimista para evitar race conditions
                $insumosBloqueados = [];
                foreach ($producto->recetas as $renglon) {
                    $insumo = Insumo::query()->lockForUpdate()->findOrFail($renglon->insumo_id);
                    $consumo = round((float) $renglon->cantidad_requerida * $tandas, 3);
                    if ((float) $insumo->stock_actual < $consumo) {
                        throw new \RuntimeException(
                            "Existencia insuficiente de «{$insumo->nombre}» para hornear {$tandas} tanda(s). Disponible: {$insumo->stock_actual} {$insumo->unidad_medida}."
                        );
                    }
                    $insumosBloqueados[$insumo->id] = [$insumo, $consumo];
                }

                $productoBloqueado = Producto::query()->lockForUpdate()->findOrFail($producto->id);

                $consecutivo = ((int) OrdenProduccion::query()->max('id')) + 1;
                $codigoOrden = 'OP-'.Carbon::now()->format('Ymd').'-'.str_pad((string) $consecutivo, 3, '0', STR_PAD_LEFT);

                $orden = OrdenProduccion::query()->create([
                    'codigo_orden' => $codigoOrden,
                    'producto_id' => $productoBloqueado->id,
                    'usuario_id' => Auth::id(),
                    'tandas_horneadas' => $tandas,
                    'unidades_esperadas' => $unidadesEsperadas,
                    'unidades_obtenidas' => $unidadesObtenidas,
                    'merma_horno' => $mermaHorno,
                    'costo_estimado_usd' => $costoTotalOrden,
                    'fecha_hora' => Carbon::now(),
                    'observaciones' => $datos['observaciones'] ?? 'Orden de horneado estándar procesada automáticamente.',
                ]);

                // 1. Descontar automáticamente cada insumo del almacén y registrar en Kardex
                foreach ($insumosBloqueados as [$insumo, $consumo]) {
                    $stockAnterior = (float) $insumo->stock_actual;
                    $stockNuevo = round($stockAnterior - $consumo, 3);

                    $insumo->update(['stock_actual' => $stockNuevo]);

                    MovimientoKardex::query()->create([
                        'tipo_item' => 'insumo',
                        'item_id' => $insumo->id,
                        'nombre_item' => $insumo->nombre,
                        'tipo_movimiento' => 'SALIDA_PRODUCCION',
                        'cantidad' => $consumo,
                        'stock_anterior' => $stockAnterior,
                        'stock_resultante' => $stockNuevo,
                        'unidad_medida' => $insumo->unidad_medida,
                        'usuario_id' => Auth::id(),
                        'referencia' => $orden->codigo_orden,
                        'observacion' => "Consumo por {$tandas} tanda(s) de {$productoBloqueado->nombre}",
                        'fecha' => Carbon::now(),
                    ]);
                }

                // 2. Sumar unidades buenas al inventario de mostrador y registrar en Kardex
                $stockProdAnterior = (float) $productoBloqueado->stock_actual;
                $stockProdNuevo = round($stockProdAnterior + $unidadesObtenidas, 2);
                $productoBloqueado->update(['stock_actual' => $stockProdNuevo]);

                MovimientoKardex::query()->create([
                    'tipo_item' => 'producto',
                    'item_id' => $productoBloqueado->id,
                    'nombre_item' => $productoBloqueado->nombre,
                    'tipo_movimiento' => 'ENTRADA_PRODUCCION',
                    'cantidad' => $unidadesObtenidas,
                    'stock_anterior' => $stockProdAnterior,
                    'stock_resultante' => $stockProdNuevo,
                    'unidad_medida' => $productoBloqueado->unidad_medida,
                    'usuario_id' => Auth::id(),
                    'referencia' => $orden->codigo_orden,
                    'observacion' => "Alta de {$unidadesObtenidas} und horneadas ({$tandas} tanda(s)). Merma horno: {$mermaHorno} und.",
                    'fecha' => Carbon::now(),
                ]);

                if ($mermaHorno > 0) {
                    MovimientoKardex::query()->create([
                        'tipo_item' => 'producto',
                        'item_id' => $productoBloqueado->id,
                        'nombre_item' => $productoBloqueado->nombre,
                        'tipo_movimiento' => 'BAJA_MERMA',
                        'cantidad' => $mermaHorno,
                        'stock_anterior' => $stockProdNuevo,
                        'stock_resultante' => $stockProdNuevo,
                        'unidad_medida' => $productoBloqueado->unidad_medida,
                        'usuario_id' => Auth::id(),
                        'referencia' => $orden->codigo_orden,
                        'observacion' => "Merma en horno reportada durante orden {$orden->codigo_orden}",
                        'fecha' => Carbon::now(),
                    ]);
                }

                BitacoraSeguridad::registrar(
                    'Producción',
                    'ORDEN_PRODUCCION',
                    "Orden {$orden->codigo_orden}: {$tandas} tanda(s) de {$productoBloqueado->nombre} (+{$unidadesObtenidas} und, merma: {$mermaHorno})."
                );
            });
        } catch (\RuntimeException $ex) {
            return back()->withInput()->with('error', $ex->getMessage());
        }

        return redirect()->route('produccion.index')->with(
            'exito',
            "¡Orden de Horneado procesada! Se descontaron los insumos de {$tandas} tanda(s) y se sumaron {$unidadesObtenidas} unidades de {$producto->nombre} al mostrador."
        );
    }
}

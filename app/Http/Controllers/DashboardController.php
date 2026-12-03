<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\OrdenProduccion;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $tasaBcv = Configuracion::tasaBcv();
        $insumos = Insumo::query()->with('proveedor')->orderBy('nombre')->get();
        $productos = Producto::query()->with('recetas.insumo')->orderBy('nombre')->get();

        $insumosCriticos = $insumos->filter(fn (Insumo $i) => $i->estadoSemaforo() !== 'optimo');
        $insumosPorVencer = $insumos->filter(fn (Insumo $i) => in_array($i->estadoVencimiento(), ['vencido', 'critico', 'proximo'], true));
        $productosBajoStock = $productos->filter(fn (Producto $p) => (float) $p->stock_actual <= (float) $p->stock_minimo);

        $ventasHoy = Venta::query()
            ->whereDate('fecha', Carbon::today())
            ->where('estado', '!=', 'anulada')
            ->get();
        $totalVentasHoyUsd = (float) $ventasHoy->sum('total_usd');
        $totalVentasHoyBs = (float) $ventasHoy->sum('total_bs');

        $ordenesHoy = OrdenProduccion::query()
            ->with(['producto', 'usuario'])
            ->whereDate('fecha_hora', Carbon::today())
            ->latest('fecha_hora')
            ->get();

        $ultimosMovimientos = MovimientoKardex::query()
            ->with('usuario')
            ->latest('fecha')
            ->limit(8)
            ->get();

        $valorInventarioInsumosUsd = $insumos->sum(fn (Insumo $i) => (float) $i->stock_actual * (float) $i->costo_usd);
        $valorMostradorUsd = $productos->sum(fn (Producto $p) => (float) $p->stock_actual * (float) $p->precio_usd);

        return view('dashboard.index', [
            'tasaBcv' => $tasaBcv,
            'insumosCriticos' => $insumosCriticos,
            'insumosPorVencer' => $insumosPorVencer,
            'productosBajoStock' => $productosBajoStock,
            'totalVentasHoyUsd' => $totalVentasHoyUsd,
            'totalVentasHoyBs' => $totalVentasHoyBs,
            'cantidadFacturasHoy' => $ventasHoy->count(),
            'ordenesHoy' => $ordenesHoy,
            'ultimosMovimientos' => $ultimosMovimientos,
            'valorInventarioInsumosUsd' => $valorInventarioInsumosUsd,
            'valorMostradorUsd' => $valorMostradorUsd,
            'totalInsumos' => $insumos->count(),
            'totalProductos' => $productos->count(),
        ]);
    }

    public function actualizarTasaBcv(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tasa_bcv' => ['required', 'numeric', 'min:1', 'max:100000'],
        ], [
            'tasa_bcv.required' => 'Debe indicar el valor de la tasa BCV.',
            'tasa_bcv.numeric' => 'La tasa BCV debe ser un número válido.',
            'tasa_bcv.min' => 'La tasa BCV debe ser mayor o igual a Bs. 1.00.',
            'tasa_bcv.max' => 'Verifique el monto de la tasa BCV (excede el límite permitido).',
        ]);

        $nuevaTasa = number_format((float) $datos['tasa_bcv'], 2, '.', '');
        Configuracion::actualizarValor('tasa_bcv', $nuevaTasa, 'Tasa Oficial BCV (Bs./USD)');
        Configuracion::actualizarValor('tasa_bcv_fecha_sync', Carbon::today()->toDateString(), 'Fecha de actualización manual BCV');

        BitacoraSeguridad::registrar(
            'Configuración',
            'ACTUALIZACION_TASA_BCV',
            "Tasa oficial BCV actualizada manualmente a Bs. {$nuevaTasa} / USD."
        );

        return back()->with('exito', 'Tasa BCV actualizada manualmente a Bs. '.$nuevaTasa);
    }

    public function sincronizarTasaApi(): RedirectResponse
    {
        $tasa = Configuracion::sincronizarTasaBcvAutomatica(true);

        if ($tasa !== null) {
            return back()->with('exito', 'Tasa oficial BCV sincronizada automáticamente desde la API: Bs. '.number_format($tasa, 2));
        }

        return back()->with('error', 'No se pudo conectar con la API del BCV en este momento. Verifique su conexión a internet o ajuste el valor manualmente.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\OrdenProduccion;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReporteKardexController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
        ], [
            'fecha_hasta.after_or_equal' => 'La fecha final ("Hasta") no puede ser anterior a la fecha inicial ("Desde").',
        ]);

        $consulta = MovimientoKardex::query()->with('usuario')->latest('fecha');

        if ($request->filled('tipo_movimiento')) {
            $consulta->where('tipo_movimiento', $request->query('tipo_movimiento'));
        }

        if ($request->filled('tipo_item')) {
            $consulta->where('tipo_item', $request->query('tipo_item'));
        }

        if ($request->filled('fecha_desde')) {
            $consulta->whereDate('fecha', '>=', $request->query('fecha_desde'));
        }

        if ($request->filled('fecha_hasta')) {
            $consulta->whereDate('fecha', '<=', $request->query('fecha_hasta'));
        }

        $movimientos = $consulta->limit(80)->get();

        return view('reportes.index', [
            'movimientos' => $movimientos,
            'tasaBcv' => Configuracion::tasaBcv(),
        ]);
    }

    public function exportarPdf(Request $request, string $tipo): View|RedirectResponse
    {
        $tiposPermitidos = ['cierre-caja', 'kardex', 'produccion', 'stock-critico', 'reposicion-proveedores'];
        if (! in_array($tipo, $tiposPermitidos, true)) {
            abort(404);
        }

        // El Maestro Panadero no puede exportar reportes financieros de cierre de caja
        if (Auth::user()->rol === 'panadero' && $tipo === 'cierre-caja') {
            return redirect()->route('dashboard')->with(
                'error',
                'Acceso restringido: El reporte de Cierre de Caja es exclusivo para Administrador y Cajero.'
            );
        }

        $tasaBcv = Configuracion::tasaBcv();
        $fechaFiltro = $request->query('fecha', Carbon::today()->toDateString());

        $tituloReporte = match ($tipo) {
            'cierre-caja' => 'REPORTE DE CIERRE DE CAJA Y VENTAS DEL DÍA',
            'kardex' => 'HISTORIAL DE ENTRADAS Y SALIDAS DE MERCANCÍA',
            'produccion' => 'REPORTE DE HORNEADO, CONSUMO DE INGREDIENTES Y PÉRDIDAS',
            'stock-critico' => 'REPORTE DE INGREDIENTES Y PRODUCTOS POR AGOTARSE O VENCER',
            'reposicion-proveedores' => 'ORDEN DE COMPRA SUGERIDA POR PROVEEDOR (REPOSICIÓN AUTOMÁTICA)',
            default => 'REPORTE GENERAL DE LA PANADERÍA',
        };

        $consultaVentas = Venta::query()
            ->with(['usuario', 'detalles.producto'])
            ->latest('fecha');

        if ($request->filled('fecha')) {
            $consultaVentas->whereDate('fecha', $request->query('fecha'));
        }

        $ventas = $consultaVentas->get();
        $ventasActivas = $ventas->where('estado', '!=', 'anulada');

        $resumenMetodos = $ventasActivas->groupBy('metodo_pago')->map(fn ($grupo) => [
            'cantidad' => $grupo->count(),
            'total_usd' => $grupo->sum('total_usd'),
            'total_bs' => $grupo->sum('total_bs'),
        ]);

        $movimientos = MovimientoKardex::query()->with('usuario')->latest('fecha')->limit(100)->get();
        $ordenes = OrdenProduccion::query()->with(['producto', 'usuario'])->latest('fecha_hora')->get();
        $insumos = Insumo::query()->with('proveedor')->orderBy('codigo')->get();
        $productos = Producto::query()->orderBy('codigo')->get();

        return view('reportes.pdf', [
            'tipo' => $tipo,
            'tituloReporte' => $tituloReporte,
            'tasaBcv' => $tasaBcv,
            'fechaFiltro' => $fechaFiltro,
            'ventas' => $ventas,
            'resumenMetodos' => $resumenMetodos,
            'movimientos' => $movimientos,
            'ordenes' => $ordenes,
            'insumos' => $insumos,
            'productos' => $productos,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InsumoController extends Controller
{
    public function index(Request $request): View
    {
        $consulta = Insumo::query()->with('proveedor');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->query('buscar'));
            $consulta->where(function ($q) use ($termino) {
                $q->where('nombre', 'like', "%{$termino}%")
                    ->orWhere('codigo', 'like', "%{$termino}%")
                    ->orWhere('categoria', 'like', "%{$termino}%");
            });
        }

        $insumos = $consulta->orderBy('codigo')->get();

        if ($request->filled('estado')) {
            $filtroEstado = $request->query('estado');
            $insumos = $insumos->filter(function (Insumo $insumo) use ($filtroEstado) {
                if ($filtroEstado === 'vencimiento') {
                    return in_array($insumo->estadoVencimiento(), ['vencido', 'critico', 'proximo'], true);
                }

                return $insumo->estadoSemaforo() === $filtroEstado;
            });
        }

        return view('insumos.index', [
            'insumos' => $insumos,
            'proveedores' => Proveedor::query()->orderBy('razon_social')->get(),
            'tasaBcv' => Configuracion::tasaBcv(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'codigo' => strtoupper(trim((string) $request->input('codigo'))),
        ]);

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:30', 'regex:/^[A-Z]{2,6}-\d{2,6}$/i', 'unique:insumos,codigo'],
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'unidad_medida' => ['required', 'in:kg,g,l,ml,und'],
            'stock_actual' => ['required', 'numeric', 'min:0', 'max:5000'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:5000'],
            'costo_usd' => ['required', 'numeric', 'gt:0', 'max:500'],
            'fecha_vencimiento' => ['nullable', 'date', 'after:today'],
            'proveedor_id' => ['nullable', 'exists:proveedores,id'],
        ], [
            'codigo.required' => 'El código del insumo es obligatorio (Ej: INS-011).',
            'codigo.regex' => 'El código debe seguir el formato de letras, guion y números (Ej: INS-011).',
            'codigo.unique' => 'Ya existe un insumo registrado con este código en el almacén.',
            'nombre.required' => 'El nombre del insumo es obligatorio.',
            'nombre.min' => 'El nombre del insumo debe tener al menos 3 caracteres.',
            'unidad_medida.in' => 'Seleccione una unidad de medida válida (kg, g, l, ml, und).',
            'stock_actual.required' => 'Indique la existencia inicial del insumo.',
            'stock_actual.min' => 'La existencia inicial no puede ser negativa.',
            'stock_actual.max' => 'La existencia inicial no puede exceder 5,000 unidades/kg.',
            'stock_minimo.required' => 'Indique la cantidad mínima de alerta del insumo.',
            'stock_minimo.min' => 'La cantidad mínima no puede ser negativa.',
            'stock_minimo.max' => 'La cantidad mínima no puede exceder 5,000 unidades/kg.',
            'costo_usd.required' => 'El costo unitario en dólares ($) es obligatorio.',
            'costo_usd.gt' => 'El costo unitario debe ser mayor a $0.00.',
            'costo_usd.max' => 'El costo unitario en divisas ($) no puede exceder $500.00.',
            'fecha_vencimiento.after' => 'La fecha de vencimiento no puede estar vencida (debe ser posterior a hoy).',
            'proveedor_id.exists' => 'El proveedor seleccionado no es válido.',
        ]);

        $insumo = Insumo::query()->create($datos);

        if ((float) $insumo->stock_actual > 0) {
            MovimientoKardex::query()->create([
                'tipo_item' => 'insumo',
                'item_id' => $insumo->id,
                'nombre_item' => $insumo->nombre,
                'tipo_movimiento' => 'INVENTARIO_INICIAL',
                'cantidad' => $insumo->stock_actual,
                'stock_anterior' => 0,
                'stock_resultante' => $insumo->stock_actual,
                'unidad_medida' => $insumo->unidad_medida,
                'usuario_id' => Auth::id(),
                'referencia' => $insumo->codigo,
                'observacion' => 'Carga de existencia inicial al registrar insumo en almacén.',
                'fecha' => Carbon::now(),
            ]);
        }

        return redirect()->route('insumos.index')->with('exito', 'Insumo "'.$insumo->nombre.'" registrado en el almacén.');
    }

    public function update(Request $request, Insumo $insumo): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'unidad_medida' => ['required', 'in:kg,g,l,ml,und'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:5000'],
            'costo_usd' => ['required', 'numeric', 'gt:0', 'max:500'],
            'fecha_vencimiento' => ['nullable', 'date'],
            'proveedor_id' => ['nullable', 'exists:proveedores,id'],
        ], [
            'nombre.required' => 'El nombre del insumo es obligatorio.',
            'nombre.min' => 'El nombre del insumo debe tener al menos 3 caracteres.',
            'stock_minimo.required' => 'Indique la cantidad mínima de alerta.',
            'stock_minimo.min' => 'La cantidad mínima no puede ser negativa.',
            'stock_minimo.max' => 'La cantidad mínima no puede exceder 5,000 unidades/kg.',
            'costo_usd.required' => 'El costo unitario en dólares ($) es obligatorio.',
            'costo_usd.gt' => 'El costo unitario debe ser mayor a $0.00.',
            'costo_usd.max' => 'El costo unitario en divisas ($) no puede exceder $500.00.',
        ]);

        $insumo->update($datos);

        BitacoraSeguridad::registrar(
            'Almacén de Insumos',
            'EDICION_INSUMO',
            "Ficha del insumo {$insumo->codigo} ({$insumo->nombre}) actualizada. Costo: \${$insumo->costo_usd}."
        );

        return redirect()->route('insumos.index')->with('exito', 'Ficha del insumo "'.$insumo->nombre.'" actualizada.');
    }

    public function retirarDeAlmacen(Request $request): RedirectResponse
    {
        if (! $request->has('items') && $request->has('insumo_id')) {
            $request->merge([
                'items' => [[
                    'insumo_id' => $request->input('insumo_id'),
                    'cantidad' => $request->input('cantidad'),
                ]],
            ]);
        }

        $datos = $request->validate([
            'motivo_retiro' => ['required', 'string', 'min:4', 'max:300'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.insumo_id' => ['required', 'integer', 'exists:insumos,id'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:5000'],
        ], [
            'motivo_retiro.required' => 'Indique el destino o motivo del retiro de almacén (Ej: Saco para mesa de amasado).',
            'motivo_retiro.min' => 'El motivo del retiro debe describir al menos 4 caracteres.',
            'items.required' => 'Debe seleccionar al menos un insumo o saco para retirar del almacén.',
            'items.*.insumo_id.required' => 'Seleccione el insumo a retirar.',
            'items.*.insumo_id.exists' => 'El insumo seleccionado no existe en el almacén.',
            'items.*.cantidad.required' => 'Indique la cantidad a retirar del almacén.',
            'items.*.cantidad.gt' => 'La cantidad a retirar debe ser mayor a cero (0).',
            'items.*.cantidad.max' => 'La cantidad a retirar no puede superar 5,000 unidades/kg.',
        ]);

        // Consolidar cantidades por si el mismo insumo fue seleccionado más de una vez
        $cantidadesPorInsumo = [];
        foreach ($datos['items'] as $fila) {
            $id = (int) $fila['insumo_id'];
            $cant = round((float) $fila['cantidad'], 3);
            $cantidadesPorInsumo[$id] = round(($cantidadesPorInsumo[$id] ?? 0.0) + $cant, 3);
        }

        $insumosVerificados = [];
        foreach ($cantidadesPorInsumo as $insumoId => $cantidadRetirar) {
            $insumo = Insumo::query()->findOrFail($insumoId);
            if ((float) $insumo->stock_actual < $cantidadRetirar) {
                return back()->withInput()->with(
                    'error',
                    "Existencia insuficiente en almacén para «{$insumo->nombre}». Disponible: {$insumo->stock_actual} {$insumo->unidad_medida}, Solicitado: {$cantidadRetirar} {$insumo->unidad_medida}."
                );
            }
            $insumosVerificados[] = [
                'insumo' => $insumo,
                'cantidad' => $cantidadRetirar,
            ];
        }

        $codigoRetiro = 'RET-'.Carbon::now()->format('Ymd-His');
        $resumenTexto = [];

        DB::transaction(function () use ($insumosVerificados, $datos, $codigoRetiro, &$resumenTexto) {
            foreach ($insumosVerificados as $renglon) {
                /** @var Insumo $insumoBloqueado */
                $insumoBloqueado = Insumo::query()->lockForUpdate()->findOrFail($renglon['insumo']->id);
                $anterior = (float) $insumoBloqueado->stock_actual;
                $nuevo = round($anterior - $renglon['cantidad'], 3);

                $insumoBloqueado->update(['stock_actual' => $nuevo]);

                MovimientoKardex::query()->create([
                    'tipo_item' => 'insumo',
                    'item_id' => $insumoBloqueado->id,
                    'nombre_item' => $insumoBloqueado->nombre,
                    'tipo_movimiento' => 'RETIRO_ALMACEN',
                    'cantidad' => $renglon['cantidad'],
                    'stock_anterior' => $anterior,
                    'stock_resultante' => $nuevo,
                    'unidad_medida' => $insumoBloqueado->unidad_medida,
                    'usuario_id' => Auth::id(),
                    'referencia' => $codigoRetiro,
                    'observacion' => 'Retiro de Almacén para Panadería: '.trim($datos['motivo_retiro']),
                    'fecha' => Carbon::now(),
                ]);

                $resumenTexto[] = $renglon['cantidad'].' '.$insumoBloqueado->unidad_medida.' de '.$insumoBloqueado->nombre;
            }
        });

        return back()->with(
            'exito',
            'Retiro de almacén ('.$codigoRetiro.') procesado y descontado: '.implode(', ', $resumenTexto).'.'
        );
    }
}

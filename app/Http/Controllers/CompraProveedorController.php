<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\Compra;
use App\Models\Configuracion;
use App\Models\DetalleCompra;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompraProveedorController extends Controller
{
    public function index(): View
    {
        $proveedores = Proveedor::query()->with('insumos')->withCount(['insumos', 'compras'])->orderBy('razon_social')->get();
        $compras = Compra::query()->with(['proveedor', 'usuario', 'detalles'])->latest('fecha_compra')->limit(20)->get();
        $insumos = Insumo::query()->orderBy('nombre')->get();
        $productosReventa = Producto::query()->where('es_elaborado', false)->orderBy('nombre')->get();

        return view('compras.index', [
            'proveedores' => $proveedores,
            'compras' => $compras,
            'insumos' => $insumos,
            'productosReventa' => $productosReventa,
            'tasaBcv' => Configuracion::tasaBcv(),
        ]);
    }

    public function guardarProveedor(Request $request): RedirectResponse
    {
        $request->merge([
            'rif' => strtoupper(trim((string) $request->input('rif'))),
        ]);

        $datos = $request->validate([
            'rif' => ['required', 'string', 'max:25', 'regex:/^[VEJG]-(?!0+(?:-0)?$)\d{6,10}(-\d)?$/i', 'unique:proveedores,rif'],
            'razon_social' => ['required', 'string', 'min:3', 'max:150'],
            'telefono' => ['required', 'string', 'regex:/^(0412|0414|0424|0416|0426|02\d{2})[- ]?\d{7}$/'],
            'direccion' => ['required', 'string', 'min:5', 'max:255'],
            'correo' => ['nullable', 'email', 'max:120'],
            'contacto_nombre' => ['nullable', 'string', 'min:3', 'max:120', 'regex:/^[\pL\s\.\'-]+$/u'],
            'insumos_ids' => ['nullable', 'array'],
            'insumos_ids.*' => ['integer', 'exists:insumos,id'],
        ], [
            'rif.required' => 'El RIF del proveedor es obligatorio.',
            'rif.regex' => 'El RIF debe ser real y tener formato venezolano válido (Ej: J-31245789-0 o V-12345678).',
            'rif.unique' => 'Ya existe un proveedor registrado con este número de RIF.',
            'razon_social.required' => 'La razón social o nombre de la empresa es obligatoria.',
            'razon_social.min' => 'La razón social debe contener al menos 3 caracteres.',
            'telefono.required' => 'El número de teléfono del proveedor es obligatorio.',
            'telefono.regex' => 'Ingrese un teléfono venezolano válido (Ej: 0414-1234567 o 0241-8551234).',
            'direccion.required' => 'La dirección fiscal del proveedor es obligatoria.',
            'direccion.min' => 'La dirección debe describir al menos 5 caracteres.',
            'correo.email' => 'El formato del correo electrónico no es válido.',
            'contacto_nombre.min' => 'El nombre de contacto debe tener al menos 3 letras.',
            'contacto_nombre.regex' => 'El nombre de la persona de contacto solo debe contener letras y espacios.',
        ]);

        $datos['rif'] = strtoupper(trim($datos['rif']));

        $proveedor = DB::transaction(function () use ($datos) {
            $nuevoProveedor = Proveedor::query()->create([
                'rif' => $datos['rif'],
                'razon_social' => trim($datos['razon_social']),
                'telefono' => trim($datos['telefono']),
                'direccion' => trim($datos['direccion']),
                'correo' => ! empty($datos['correo']) ? strtolower(trim($datos['correo'])) : null,
                'contacto_nombre' => ! empty($datos['contacto_nombre']) ? trim($datos['contacto_nombre']) : null,
            ]);

            if (! empty($datos['insumos_ids'])) {
                Insumo::query()
                    ->whereIn('id', $datos['insumos_ids'])
                    ->update(['proveedor_id' => $nuevoProveedor->id]);
            }

            return $nuevoProveedor;
        });

        BitacoraSeguridad::registrar(
            'Compras y Proveedores',
            'NUEVO_PROVEEDOR',
            "Proveedor registrado: {$proveedor->razon_social} ({$proveedor->rif})."
        );

        $cantidadAsociados = count($datos['insumos_ids'] ?? []);
        $mensajeExtra = $cantidadAsociados > 0 ? " con {$cantidadAsociados} insumo(s) asociado(s)" : '';

        return redirect()->route('compras.index')->with(
            'exito',
            'Proveedor "'.$proveedor->razon_social.'" registrado en el directorio'.$mensajeExtra.'.'
        );
    }

    public function registrarCompra(Request $request): RedirectResponse
    {
        // Compatibilidad si se envía un solo ítem plano o un arreglo de múltiples ítems
        if (! $request->has('items') && $request->has('item_id')) {
            $request->merge([
                'items' => [[
                    'tipo_item' => $request->input('tipo_item', 'insumo'),
                    'item_id' => $request->input('item_id'),
                    'cantidad' => $request->input('cantidad'),
                    'costo_unitario_usd' => $request->input('costo_unitario_usd'),
                    'fecha_vencimiento_lote' => $request->input('fecha_vencimiento_lote'),
                ]],
            ]);
        }

        $request->merge([
            'numero_factura' => strtoupper(trim((string) $request->input('numero_factura'))),
        ]);

        $datos = $request->validate([
            'numero_factura' => ['required', 'string', 'min:3', 'max:40', 'unique:compras,numero_factura'],
            'proveedor_id' => ['required', 'exists:proveedores,id'],
            'fecha_compra' => ['required', 'date', 'before_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:400'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tipo_item' => ['required', 'in:insumo,producto'],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:5000'],
            'items.*.costo_unitario_usd' => ['required', 'numeric', 'gt:0', 'max:500'],
            'items.*.fecha_vencimiento_lote' => ['nullable', 'date', 'after:today'],
        ], [
            'numero_factura.required' => 'El número de factura del proveedor es obligatorio.',
            'numero_factura.min' => 'El número de factura debe tener al menos 3 caracteres.',
            'numero_factura.unique' => 'Esta factura de compra ya fue registrada anteriormente.',
            'proveedor_id.required' => 'Debe seleccionar un proveedor válido.',
            'proveedor_id.exists' => 'El proveedor seleccionado no existe en el directorio.',
            'fecha_compra.required' => 'La fecha de recepción de la factura es obligatoria.',
            'fecha_compra.before_or_equal' => 'La fecha de compra no puede ser una fecha futura.',
            'items.required' => 'Debe agregar al menos un producto o insumo a la factura.',
            'items.min' => 'Debe incluir al menos un renglón en la factura de compra.',
            'items.*.cantidad.required' => 'Indique la cantidad recibida en cada renglón.',
            'items.*.cantidad.gt' => 'La cantidad recibida debe ser mayor a cero (0).',
            'items.*.cantidad.max' => 'La cantidad recibida por renglón no puede superar 5,000 unidades/kg.',
            'items.*.costo_unitario_usd.required' => 'Indique el costo unitario en dólares ($) para cada renglón.',
            'items.*.costo_unitario_usd.gt' => 'El costo unitario debe ser mayor a $0.00.',
            'items.*.costo_unitario_usd.max' => 'El costo unitario en divisas ($) no puede exceder $500.00 por unidad.',
            'items.*.fecha_vencimiento_lote.after' => 'La fecha de vencimiento del lote recibido debe ser posterior a hoy.',
        ]);

        $tasaBcv = Configuracion::tasaBcv();
        $renglonesProcesar = [];
        $vistosFactura = [];
        $totalFacturaUsd = 0.0;

        foreach ($datos['items'] as $idx => $renglonInput) {
            $numFila = $idx + 1;
            $claveUnica = $renglonInput['tipo_item'].'_'.((int) $renglonInput['item_id']);
            if (isset($vistosFactura[$claveUnica])) {
                return back()->withInput()->with('error', "El ítem del renglón #{$numFila} está duplicado en esta factura. Consolide la cantidad en una sola fila.");
            }
            $vistosFactura[$claveUnica] = true;
            if ($renglonInput['tipo_item'] === 'insumo') {
                $item = Insumo::query()->find($renglonInput['item_id']);
            } else {
                $item = Producto::query()->find($renglonInput['item_id']);
            }

            if (! $item) {
                return back()->withInput()->with('error', "El ítem seleccionado en el renglón #{$numFila} no existe.");
            }

            $cantidad = round((float) $renglonInput['cantidad'], 3);
            $costoUnitario = round((float) $renglonInput['costo_unitario_usd'], 2);
            $subtotalUsd = round($cantidad * $costoUnitario, 2);
            $totalFacturaUsd += $subtotalUsd;

            $renglonesProcesar[] = [
                'tipo_item' => $renglonInput['tipo_item'],
                'item' => $item,
                'cantidad' => $cantidad,
                'costo_unitario_usd' => $costoUnitario,
                'subtotal_usd' => $subtotalUsd,
                'fecha_vencimiento_lote' => ! empty($renglonInput['fecha_vencimiento_lote']) ? $renglonInput['fecha_vencimiento_lote'] : null,
            ];
        }

        $totalFacturaUsd = round($totalFacturaUsd, 2);
        $totalFacturaBs = round($totalFacturaUsd * $tasaBcv, 2);

        DB::transaction(function () use ($datos, $renglonesProcesar, $tasaBcv, $totalFacturaUsd, $totalFacturaBs) {
            $compra = Compra::query()->create([
                'numero_factura' => strtoupper(trim($datos['numero_factura'])),
                'proveedor_id' => $datos['proveedor_id'],
                'usuario_id' => Auth::id(),
                'tasa_bcv' => $tasaBcv,
                'total_usd' => $totalFacturaUsd,
                'total_bs' => $totalFacturaBs,
                'fecha_compra' => $datos['fecha_compra'],
                'observaciones' => $datos['observaciones'] ?? 'Recepción de factura de compra con '.count($renglonesProcesar).' renglón(es).',
            ]);

            foreach ($renglonesProcesar as $renglon) {
                if ($renglon['tipo_item'] === 'insumo') {
                    $itemBloqueado = Insumo::query()->lockForUpdate()->findOrFail($renglon['item']->id);
                } else {
                    $itemBloqueado = Producto::query()->lockForUpdate()->findOrFail($renglon['item']->id);
                }

                DetalleCompra::query()->create([
                    'compra_id' => $compra->id,
                    'tipo_item' => $renglon['tipo_item'],
                    'item_id' => $itemBloqueado->id,
                    'nombre_item' => $itemBloqueado->nombre,
                    'cantidad' => $renglon['cantidad'],
                    'costo_unitario_usd' => $renglon['costo_unitario_usd'],
                    'subtotal_usd' => $renglon['subtotal_usd'],
                    'fecha_vencimiento_lote' => $renglon['fecha_vencimiento_lote'],
                ]);

                $stockAnterior = (float) $itemBloqueado->stock_actual;
                $stockResultante = round($stockAnterior + $renglon['cantidad'], 3);

                if ($renglon['tipo_item'] === 'insumo') {
                    $camposActualizar = [
                        'stock_actual' => $stockResultante,
                        'costo_usd' => $renglon['costo_unitario_usd'],
                        'proveedor_id' => $datos['proveedor_id'],
                    ];
                    if (! empty($renglon['fecha_vencimiento_lote'])) {
                        $camposActualizar['fecha_vencimiento'] = $renglon['fecha_vencimiento_lote'];
                    }
                    $itemBloqueado->update($camposActualizar);
                } else {
                    $itemBloqueado->update(['stock_actual' => $stockResultante]);
                }

                MovimientoKardex::query()->create([
                    'tipo_item' => $renglon['tipo_item'],
                    'item_id' => $itemBloqueado->id,
                    'nombre_item' => $itemBloqueado->nombre,
                    'tipo_movimiento' => 'ENTRADA_COMPRA',
                    'cantidad' => $renglon['cantidad'],
                    'stock_anterior' => $stockAnterior,
                    'stock_resultante' => $stockResultante,
                    'unidad_medida' => $itemBloqueado->unidad_medida,
                    'usuario_id' => Auth::id(),
                    'referencia' => $compra->numero_factura,
                    'observacion' => 'Entrada por factura de proveedor (Costo unitario: $'.number_format($renglon['costo_unitario_usd'], 2).')',
                    'fecha' => Carbon::now(),
                ]);
            }
        });

        $totalRenglones = count($renglonesProcesar);

        BitacoraSeguridad::registrar(
            'Compras y Proveedores',
            'REGISTRO_COMPRA',
            'Factura de compra '.strtoupper(trim($datos['numero_factura']))." registrada con {$totalRenglones} renglón(es) por \$".number_format($totalFacturaUsd, 2).'.'
        );

        return redirect()->route('compras.index')->with(
            'exito',
            'Factura de compra '.strtoupper(trim($datos['numero_factura']))." procesada exitosamente con {$totalRenglones} producto(s)/insumo(s) por un total de $".number_format($totalFacturaUsd, 2).'.'
        );
    }
}

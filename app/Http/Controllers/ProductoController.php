<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public function index(Request $request): View
    {
        $consulta = Producto::query();

        if ($request->filled('categoria')) {
            $consulta->where('categoria', $request->query('categoria'));
        }

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->query('buscar'));
            $consulta->where(function ($q) use ($termino) {
                $q->where('nombre', 'like', "%{$termino}%")
                    ->orWhere('codigo', 'like', "%{$termino}%");
            });
        }

        $productos = $consulta->orderBy('codigo')->get();
        $insumos = Insumo::query()->orderBy('nombre')->get();

        $historialMermas = MovimientoKardex::query()
            ->with('usuario')
            ->where('tipo_movimiento', 'BAJA_MERMA')
            ->latest('fecha')
            ->limit(15)
            ->get();

        return view('productos.index', [
            'productos' => $productos,
            'insumos' => $insumos,
            'historialMermas' => $historialMermas,
            'tasaBcv' => Configuracion::tasaBcv(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'codigo' => strtoupper(trim((string) $request->input('codigo'))),
        ]);

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:30', 'regex:/^[A-Z]{2,6}-\d{2,6}$/i', 'unique:productos,codigo'],
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'precio_usd' => ['required', 'numeric', 'gt:0', 'max:500'],
            'stock_actual' => ['required', 'numeric', 'min:0', 'max:5000'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:5000'],
            'es_elaborado' => ['required', 'boolean'],
            'tamano_tanda_base' => ['required', 'integer', 'min:1', 'max:5000'],
            'unidad_medida' => ['required', 'in:und,kg'],
        ], [
            'codigo.required' => 'El código del producto es obligatorio (Ej: PROD-009).',
            'codigo.regex' => 'El código debe seguir el formato de letras, guion y números (Ej: PROD-009).',
            'codigo.unique' => 'Ya existe un producto registrado con este código en el catálogo.',
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.min' => 'El nombre del producto debe tener al menos 3 caracteres.',
            'precio_usd.required' => 'El precio de venta en dólares ($) es obligatorio.',
            'precio_usd.gt' => 'El precio de venta debe ser mayor a $0.00.',
            'precio_usd.max' => 'El precio unitario de venta en divisas ($) no puede exceder $500.00.',
            'stock_actual.required' => 'Indique la existencia inicial en mostrador.',
            'stock_actual.min' => 'La existencia inicial no puede ser negativa.',
            'stock_actual.max' => 'La existencia inicial no puede exceder 5,000 unidades/kg.',
            'stock_minimo.required' => 'Indique la cantidad mínima de alerta.',
            'stock_minimo.min' => 'La cantidad mínima no puede ser negativa.',
            'stock_minimo.max' => 'La cantidad mínima no puede exceder 5,000 unidades/kg.',
            'tamano_tanda_base.required' => 'Indique la cantidad de unidades por tanda base.',
            'tamano_tanda_base.min' => 'El tamaño de tanda debe ser al menos 1 unidad.',
            'unidad_medida.in' => 'Seleccione una unidad válida (und o kg).',
        ]);

        $producto = Producto::query()->create($datos);

        if ((float) $producto->stock_actual > 0) {
            MovimientoKardex::query()->create([
                'tipo_item' => 'producto',
                'item_id' => $producto->id,
                'nombre_item' => $producto->nombre,
                'tipo_movimiento' => 'INVENTARIO_INICIAL',
                'cantidad' => $producto->stock_actual,
                'stock_anterior' => 0,
                'stock_resultante' => $producto->stock_actual,
                'unidad_medida' => $producto->unidad_medida,
                'usuario_id' => Auth::id(),
                'referencia' => $producto->codigo,
                'observacion' => 'Carga inicial de producto terminado en mostrador.',
                'fecha' => Carbon::now(),
            ]);
        }

        return redirect()->route('productos.index')->with('exito', 'Producto "'.$producto->nombre.'" agregado al catálogo.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'precio_usd' => ['required', 'numeric', 'gt:0', 'max:500'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:5000'],
            'tamano_tanda_base' => ['required', 'integer', 'min:1', 'max:5000'],
        ], [
            'nombre.required' => 'El nombre del producto es obligatorio.',
            'nombre.min' => 'El nombre del producto debe tener al menos 3 caracteres.',
            'precio_usd.required' => 'El precio de venta en dólares ($) es obligatorio.',
            'precio_usd.gt' => 'El precio de venta debe ser mayor a $0.00.',
            'precio_usd.max' => 'El precio unitario de venta no puede exceder $500.00.',
            'stock_minimo.required' => 'Indique la cantidad mínima de alerta.',
            'stock_minimo.max' => 'La cantidad mínima no puede exceder 5,000.',
            'tamano_tanda_base.min' => 'El tamaño de tanda debe ser al menos 1.',
        ]);

        $producto->update($datos);

        BitacoraSeguridad::registrar(
            'Productos',
            'EDICION_PRODUCTO',
            "Producto {$producto->codigo} ({$producto->nombre}) actualizado. Precio: \${$producto->precio_usd}."
        );

        return redirect()->route('productos.index')->with('exito', 'Producto "'.$producto->nombre.'" actualizado.');
    }

    public function registrarMerma(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tipo_item' => ['required', 'in:producto,insumo'],
            'item_id' => ['required', 'integer'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:5000'],
            'motivo' => ['required', 'string', 'min:4', 'max:300'],
        ], [
            'tipo_item.required' => 'Seleccione si la baja corresponde a un producto o a un insumo.',
            'item_id.required' => 'Seleccione el ítem afectado.',
            'cantidad.required' => 'Indique la cantidad o peso a descontar por merma.',
            'cantidad.gt' => 'La cantidad a descontar debe ser mayor a cero (0).',
            'cantidad.max' => 'La cantidad a descontar no puede superar 5,000 unidades/kg.',
            'motivo.required' => 'Debe escribir la justificación de la baja por merma.',
            'motivo.min' => 'La justificación debe explicar claramente el motivo (mínimo 4 caracteres).',
        ]);

        $cantidad = round((float) $datos['cantidad'], 3);

        try {
            $nombreItem = DB::transaction(function () use ($datos, $cantidad) {
                $item = $datos['tipo_item'] === 'producto'
                    ? Producto::query()->lockForUpdate()->findOrFail($datos['item_id'])
                    : Insumo::query()->lockForUpdate()->findOrFail($datos['item_id']);

                $anterior = (float) $item->stock_actual;
                if ($anterior < $cantidad) {
                    throw new \RuntimeException(
                        'No puede descontar una cantidad mayor a la disponible ('.$anterior.' '.$item->unidad_medida.').'
                    );
                }

                $nuevo = round($anterior - $cantidad, 3);
                $item->update(['stock_actual' => $nuevo]);

                $ref = 'MERMA-'.Carbon::now()->format('YmdHis');

                MovimientoKardex::query()->create([
                    'tipo_item' => $datos['tipo_item'],
                    'item_id' => $item->id,
                    'nombre_item' => $item->nombre,
                    'tipo_movimiento' => 'BAJA_MERMA',
                    'cantidad' => $cantidad,
                    'stock_anterior' => $anterior,
                    'stock_resultante' => $nuevo,
                    'unidad_medida' => $item->unidad_medida,
                    'usuario_id' => Auth::id(),
                    'referencia' => $ref,
                    'observacion' => 'Baja por Merma Justificada: '.trim($datos['motivo']),
                    'fecha' => Carbon::now(),
                ]);

                BitacoraSeguridad::registrar(
                    'Productos y Mermas',
                    'REGISTRO_MERMA',
                    "Baja por merma {$ref} en {$item->nombre} (-{$cantidad} {$item->unidad_medida}). Motivo: ".trim($datos['motivo'])
                );

                return [$item->nombre, $item->unidad_medida];
            });
        } catch (\RuntimeException $ex) {
            return back()->withInput()->with('error', $ex->getMessage());
        }

        return redirect()->route('productos.index')->with(
            'exito',
            'Baja por merma registrada correctamente para "'.$nombreItem[0].'" (-'.$cantidad.' '.$nombreItem[1].').'
        );
    }
}

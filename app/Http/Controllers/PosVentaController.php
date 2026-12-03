<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\DetalleVenta;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosVentaController extends Controller
{
    public function index(): View
    {
        $tasaBcv = Configuracion::tasaBcv();
        $productos = Producto::query()->orderBy('categoria')->orderBy('nombre')->get();
        $ventasRecientes = Venta::query()->with(['usuario', 'detalles.producto'])->latest('fecha')->limit(12)->get();
        $clientesFrecuentes = Cliente::query()->orderByDesc('cantidad_compras')->orderBy('nombre')->get();

        return view('pos.index', [
            'tasaBcv' => $tasaBcv,
            'productos' => $productos,
            'ventasRecientes' => $ventasRecientes,
            'clientesFrecuentes' => $clientesFrecuentes,
        ]);
    }

    public function facturar(Request $request): RedirectResponse
    {
        $metodosConReferencia = ['Pago Móvil', 'Punto de Venta', 'Biopago', 'Pago Mixto'];
        if (! in_array((string) $request->input('metodo_pago'), $metodosConReferencia, true)) {
            $request->merge(['referencia_pago' => null]);
        }

        // Normalizar cédula y nombre antes de validar
        $cedulaInput = strtoupper(trim((string) $request->input('cliente_cedula')));
        if (preg_match('/^\d{6,10}$/', $cedulaInput)) {
            $cedulaInput = 'V-'.$cedulaInput;
        } elseif (preg_match('/^[VEJG]\d{6,10}$/', $cedulaInput)) {
            $cedulaInput = substr($cedulaInput, 0, 1).'-'.substr($cedulaInput, 1);
        }
        $request->merge([
            'cliente_cedula' => $cedulaInput,
            'cliente_nombre' => trim((string) $request->input('cliente_nombre')),
        ]);

        $datos = $request->validate([
            'cliente_nombre' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[\pL\s\.\'-]+$/u'],
            'cliente_cedula' => ['required', 'string', 'max:25', 'regex:/^[VEJG]-(?!0+(?:-0)?$)\d{6,10}(-\d)?$/i'],
            'cliente_telefono' => ['nullable', 'string', 'max:35', 'regex:/^(0412|0414|0424|0416|0426|02\d{2})[- ]?\d{7}$/'],
            'metodo_pago' => ['required', 'string', 'in:Pago Móvil,Punto de Venta,Efectivo USD,Efectivo Bs.,Efectivo Bs,Biopago,Pago Mixto'],
            'referencia_pago' => ['nullable', 'string', 'regex:/^\d{4,12}$/'],
            'mixto_tipo_efectivo' => ['nullable', 'in:usd,bs'],
            'mixto_monto_efectivo' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'mixto_tipo_digital' => ['nullable', 'in:Pago Móvil,Punto de Venta,Biopago'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:5000'],
        ], [
            'cliente_nombre.required' => 'El nombre y apellido del cliente es obligatorio para emitir la factura.',
            'cliente_nombre.min' => 'El nombre del cliente debe contener al menos 3 caracteres.',
            'cliente_nombre.regex' => 'El nombre del cliente solo debe contener letras y espacios.',
            'cliente_cedula.required' => 'La Cédula o RIF del cliente es obligatoria para emitir la factura.',
            'cliente_cedula.regex' => 'Ingrese una Cédula o RIF real con formato válido (Ej: V-12345678 o J-31245789-0).',
            'cliente_telefono.regex' => 'El teléfono del cliente debe tener formato venezolano válido (Ej: 0414-1234567), o déjelo vacío.',
            'metodo_pago.required' => 'Debe seleccionar un método de pago.',
            'metodo_pago.in' => 'Seleccione un método de pago válido.',
            'referencia_pago.regex' => 'La referencia bancaria debe contener únicamente números (entre 4 y 12 dígitos).',
            'mixto_monto_efectivo.gt' => 'En Pago Mixto, el monto recibido en efectivo debe ser mayor a cero (0).',
            'items.required' => 'Debe agregar al menos un producto a la orden de venta.',
            'items.min' => 'La orden de venta está vacía. Seleccione productos del catálogo.',
            'items.*.cantidad.gt' => 'La cantidad o peso de cada producto debe ser mayor a cero (0).',
        ]);

        $esElectronico = in_array($datos['metodo_pago'], $metodosConReferencia, true);
        $referenciaLimpia = $esElectronico ? trim((string) ($datos['referencia_pago'] ?? '')) : '';

        if ($esElectronico && strlen($referenciaLimpia) < 4) {
            return back()->withInput()->with(
                'error',
                'Para pagos por '.$datos['metodo_pago'].' es obligatorio indicar los últimos 4 a 12 dígitos de la referencia bancaria.'
            );
        }

        $clienteNombre = trim($datos['cliente_nombre']);
        $clienteCedula = strtoupper(trim($datos['cliente_cedula']));

        // Consolidar cantidades por producto si fue enviado más de una vez
        $cantidadesPorProducto = [];
        foreach ($datos['items'] as $itemInput) {
            $pid = (int) $itemInput['producto_id'];
            $cant = round((float) $itemInput['cantidad'], 3);
            $cantidadesPorProducto[$pid] = round(($cantidadesPorProducto[$pid] ?? 0.0) + $cant, 3);
        }

        $tasaBcv = Configuracion::tasaBcv();
        $renglones = [];
        $subtotalUsd = 0.0;

        foreach ($cantidadesPorProducto as $productoId => $cantidad) {
            $producto = Producto::query()->findOrFail($productoId);

            if ((float) $producto->stock_actual < $cantidad) {
                return back()->withInput()->with(
                    'error',
                    "No hay suficiente existencia en mostrador de '{$producto->nombre}'. Disponible: {$producto->stock_actual} {$producto->unidad_medida}."
                );
            }

            $precioUsd = (float) $producto->precio_usd;
            $lineaUsd = round($cantidad * $precioUsd, 2);
            $lineaBs = round($lineaUsd * $tasaBcv, 2);

            $subtotalUsd += $lineaUsd;
            $renglones[] = [
                'producto' => $producto,
                'cantidad' => $cantidad,
                'precio_unitario_usd' => $precioUsd,
                'subtotal_usd' => $lineaUsd,
                'subtotal_bs' => $lineaBs,
            ];
        }

        // Alícuota fija legal de IVA General (16% SENIAT — no editable)
        $porcentajeIva = 16.0;
        $baseImponibleUsd = round($subtotalUsd, 2);
        $ivaUsd = round($baseImponibleUsd * ($porcentajeIva / 100), 2);
        $totalUsd = round($baseImponibleUsd + $ivaUsd, 2);
        $totalBs = round($totalUsd * $tasaBcv, 2);

        // Validación estricta de desglose cuando el método es Pago Mixto
        $metodoPagoGuardar = $datos['metodo_pago'];
        if ($datos['metodo_pago'] === 'Pago Mixto') {
            $tipoEf = $datos['mixto_tipo_efectivo'] ?? null;
            $montoEf = isset($datos['mixto_monto_efectivo']) ? (float) $datos['mixto_monto_efectivo'] : 0.0;
            $tipoDig = $datos['mixto_tipo_digital'] ?? null;

            if (! $tipoEf || $montoEf <= 0 || ! $tipoDig) {
                return back()->withInput()->with(
                    'error',
                    'Para Pago Mixto debe especificar la moneda y monto en efectivo y el medio de pago digital.'
                );
            }

            $efectivoEnUsd = $tipoEf === 'usd'
                ? round($montoEf, 2)
                : ($tasaBcv > 0 ? round($montoEf / $tasaBcv, 2) : 0.0);

            if ($efectivoEnUsd >= $totalUsd) {
                return back()->withInput()->with(
                    'error',
                    'En Pago Mixto la parte en efectivo debe ser menor al total de la factura ($'.number_format($totalUsd, 2).'). Si paga el total en efectivo, seleccione Efectivo Divisas o Efectivo Bolívares.'
                );
            }

            $etiquetaEf = $tipoEf === 'usd' ? 'Ef.$' : 'Ef.Bs';
            $etiquetaDig = match ($tipoDig) {
                'Pago Móvil' => 'P.Móvil',
                'Punto de Venta' => 'Pto.Venta',
                default => $tipoDig,
            };
            $metodoPagoGuardar = "Mixto ({$etiquetaEf}+{$etiquetaDig})";
        }

        try {
            $ventaCreada = DB::transaction(function () use ($datos, $metodoPagoGuardar, $clienteNombre, $clienteCedula, $referenciaLimpia, $tasaBcv, $baseImponibleUsd, $ivaUsd, $totalUsd, $totalBs, $renglones) {
                // Re-verificar stock bajo bloqueo pesimista para evitar ventas concurrentes con stock negativo
                $productosBloqueados = [];
                foreach ($renglones as $renglon) {
                    /** @var Producto $prod */
                    $prod = Producto::query()->lockForUpdate()->findOrFail($renglon['producto']->id);
                    if ((float) $prod->stock_actual < $renglon['cantidad']) {
                        throw new \RuntimeException(
                            "Existencia insuficiente en mostrador para '{$prod->nombre}'. Disponible: {$prod->stock_actual} {$prod->unidad_medida}."
                        );
                    }
                    $productosBloqueados[$prod->id] = $prod;
                }

                $consecutivo = ((int) Venta::query()->max('id')) + 1;
                $numeroFactura = 'FAC-'.str_pad((string) $consecutivo, 6, '0', STR_PAD_LEFT);

                $venta = Venta::query()->create([
                    'numero_factura' => $numeroFactura,
                    'cliente_nombre' => $clienteNombre,
                    'cliente_cedula' => $clienteCedula,
                    'cliente_telefono' => ! empty($datos['cliente_telefono']) ? trim($datos['cliente_telefono']) : null,
                    'usuario_id' => Auth::id(),
                    'tasa_bcv' => $tasaBcv,
                    'subtotal_usd' => $baseImponibleUsd,
                    'iva_usd' => $ivaUsd,
                    'total_usd' => $totalUsd,
                    'total_bs' => $totalBs,
                    'metodo_pago' => $metodoPagoGuardar,
                    'referencia_pago' => $referenciaLimpia !== '' ? $referenciaLimpia : null,
                    'fecha' => Carbon::now(),
                ]);

                foreach ($renglones as $renglon) {
                    /** @var Producto $prod */
                    $prod = $productosBloqueados[$renglon['producto']->id];
                    $stockAnt = (float) $prod->stock_actual;
                    $stockNuevo = round($stockAnt - $renglon['cantidad'], 3);

                    $prod->update(['stock_actual' => $stockNuevo]);

                    DetalleVenta::query()->create([
                        'venta_id' => $venta->id,
                        'producto_id' => $prod->id,
                        'cantidad' => $renglon['cantidad'],
                        'precio_unitario_usd' => $renglon['precio_unitario_usd'],
                        'subtotal_usd' => $renglon['subtotal_usd'],
                        'subtotal_bs' => $renglon['subtotal_bs'],
                    ]);

                    MovimientoKardex::query()->create([
                        'tipo_item' => 'producto',
                        'item_id' => $prod->id,
                        'nombre_item' => $prod->nombre,
                        'tipo_movimiento' => 'SALIDA_VENTA',
                        'cantidad' => $renglon['cantidad'],
                        'stock_anterior' => $stockAnt,
                        'stock_resultante' => $stockNuevo,
                        'unidad_medida' => $prod->unidad_medida,
                        'usuario_id' => Auth::id(),
                        'referencia' => $venta->numero_factura,
                        'observacion' => "Venta en POS a {$venta->cliente_nombre} ({$venta->cliente_cedula})",
                        'fecha' => Carbon::now(),
                    ]);
                }

                // Guardar o actualizar automáticamente en el Directorio de Clientes Frecuentes
                $clienteDir = Cliente::query()->where('cedula', $clienteCedula)->first();
                if ($clienteDir) {
                    $clienteDir->update([
                        'nombre' => $clienteNombre,
                        'telefono' => ! empty($datos['cliente_telefono']) ? trim($datos['cliente_telefono']) : $clienteDir->telefono,
                        'cantidad_compras' => $clienteDir->cantidad_compras + 1,
                        'monto_acumulado_usd' => round((float) $clienteDir->monto_acumulado_usd + $totalUsd, 2),
                    ]);
                } else {
                    Cliente::query()->create([
                        'cedula' => $clienteCedula,
                        'nombre' => $clienteNombre,
                        'telefono' => ! empty($datos['cliente_telefono']) ? trim($datos['cliente_telefono']) : null,
                        'cantidad_compras' => 1,
                        'monto_acumulado_usd' => $totalUsd,
                    ]);
                }

                return $venta;
            });
        } catch (\RuntimeException $ex) {
            return back()->withInput()->with('error', $ex->getMessage());
        }

        return redirect()->route('pos.factura', $ventaCreada)->with(
            'exito',
            "Factura {$ventaCreada->numero_factura} emitida exitosamente."
        );
    }

    public function anularFactura(Request $request, Venta $venta): RedirectResponse
    {
        if ($venta->estado === 'anulada') {
            return back()->with('error', "La factura {$venta->numero_factura} ya se encuentra anulada.");
        }

        $datos = $request->validate([
            'motivo_anulacion' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'motivo_anulacion.required' => 'Debe indicar el motivo o justificación para anular la factura.',
            'motivo_anulacion.min' => 'La justificación de anulación debe tener al menos 5 caracteres.',
        ]);

        DB::transaction(function () use ($venta, $datos) {
            $venta->load('detalles.producto');

            foreach ($venta->detalles as $det) {
                $prod = Producto::query()->lockForUpdate()->find($det->producto_id);
                if ($prod) {
                    $anterior = (float) $prod->stock_actual;
                    $nuevo = round($anterior + (float) $det->cantidad, 3);
                    $prod->update(['stock_actual' => $nuevo]);

                    MovimientoKardex::query()->create([
                        'tipo_item' => 'producto',
                        'item_id' => $prod->id,
                        'nombre_item' => $prod->nombre,
                        'tipo_movimiento' => 'ENTRADA_ANULACION',
                        'cantidad' => $det->cantidad,
                        'stock_anterior' => $anterior,
                        'stock_resultante' => $nuevo,
                        'unidad_medida' => $prod->unidad_medida,
                        'usuario_id' => Auth::id(),
                        'referencia' => $venta->numero_factura,
                        'observacion' => 'Reverso de inventario por anulación de factura: '.trim($datos['motivo_anulacion']),
                        'fecha' => Carbon::now(),
                    ]);
                }
            }

            $venta->update([
                'estado' => 'anulada',
                'motivo_anulacion' => trim($datos['motivo_anulacion']),
            ]);

            BitacoraSeguridad::registrar(
                'Facturación POS',
                'ANULACION_FACTURA',
                "Factura {$venta->numero_factura} (\${$venta->total_usd}) anulada con reverso de inventario. Motivo: ".trim($datos['motivo_anulacion'])
            );
        });

        return back()->with(
            'exito',
            "Factura {$venta->numero_factura} anulada correctamente. Los productos fueron devueltos al inventario de mostrador."
        );
    }

    public function mostrarFactura(Venta $venta): View
    {
        $venta->load(['usuario', 'detalles.producto']);

        return view('pos.factura', [
            'venta' => $venta,
        ]);
    }
}

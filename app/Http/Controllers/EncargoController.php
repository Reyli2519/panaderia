<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Encargo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EncargoController extends Controller
{
    public function index(Request $request): View
    {
        $consulta = Encargo::query()->with('usuario')->latest('fecha_entrega');

        if ($request->filled('estado')) {
            $consulta->where('estado', $request->query('estado'));
        }

        $encargos = $consulta->get();
        $clientes = Cliente::query()->orderBy('nombre')->get();

        return view('encargos.index', [
            'encargos' => $encargos,
            'clientes' => $clientes,
            'tasaBcv' => Configuracion::tasaBcv(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->filled('fecha_entrega') && $request->filled('fecha_entrega_dia') && $request->filled('fecha_entrega_hora')) {
            $request->merge([
                'fecha_entrega' => $request->input('fecha_entrega_dia').'T'.$request->input('fecha_entrega_hora'),
            ]);
        }

        $metodosConReferencia = ['Pago Móvil', 'Punto de Venta', 'Biopago', 'Pago Mixto'];
        if (! in_array((string) $request->input('metodo_pago'), $metodosConReferencia, true)) {
            $request->merge(['referencia_pago' => null]);
        }

        $datos = $request->validate([
            'cliente_cedula' => ['required', 'string', 'max:25', 'regex:/^[VEJG]-(?!0+(?:-0)?$)\d{6,10}(-\d)?$/i'],
            'cliente_nombre' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[\pL\s\.\'-]+$/u'],
            'cliente_telefono' => ['required', 'string', 'regex:/^(0412|0414|0424|0416|0426|02\d{2})[- ]?\d{7}$/'],
            'descripcion_pedido' => ['required', 'string', 'min:5', 'max:300'],
            'dedicatoria' => ['nullable', 'string', 'max:180'],
            'fecha_entrega' => ['required', 'date', 'after_or_equal:today'],
            'monto_total_usd' => ['required', 'numeric', 'gt:0', 'max:5000'],
            'abono_usd' => ['required', 'numeric', 'min:0', 'max:5000'],
            'metodo_pago' => ['required', 'string', 'in:Pago Móvil,Punto de Venta,Efectivo USD,Efectivo Bs.,Biopago,Pago Mixto'],
            'referencia_pago' => ['nullable', 'string', 'regex:/^\d{4,12}$/'],
            'observaciones' => ['nullable', 'string', 'max:400'],
        ], [
            'cliente_cedula.required' => 'La Cédula o RIF del cliente es obligatoria para el encargo.',
            'cliente_cedula.regex' => 'Ingrese una Cédula o RIF real con formato válido (Ej: V-12345678).',
            'cliente_nombre.required' => 'El nombre del cliente es obligatorio.',
            'cliente_nombre.min' => 'El nombre del cliente debe contener al menos 3 caracteres.',
            'cliente_nombre.regex' => 'El nombre del cliente solo debe contener letras y espacios.',
            'cliente_telefono.required' => 'El teléfono de contacto es obligatorio para avisar cuando el encargo esté listo.',
            'cliente_telefono.regex' => 'Ingrese un teléfono venezolano válido (Ej: 0414-1234567).',
            'descripcion_pedido.required' => 'Describa detalladamente el encargo (torta, peso, raciones o pasapalos).',
            'fecha_entrega.required' => 'Indique la fecha y hora de entrega del encargo.',
            'fecha_entrega.after_or_equal' => 'La fecha de entrega no puede ser anterior al día de hoy.',
            'monto_total_usd.required' => 'Indique el precio total del encargo en dólares ($).',
            'monto_total_usd.gt' => 'El monto total del encargo debe ser mayor a $0.00.',
            'abono_usd.required' => 'Indique el monto abonado por el cliente.',
            'metodo_pago.in' => 'Seleccione un método de pago válido.',
            'referencia_pago.regex' => 'La referencia de pago debe contener únicamente números (entre 4 y 12 dígitos).',
        ]);

        // Validar que la fecha/hora de entrega no sea pasada y esté dentro del horario laboral (7:00 a.m. a 7:00 p.m.)
        $fechaEntregaCarbon = Carbon::parse($datos['fecha_entrega']);
        if ($fechaEntregaCarbon->lt(Carbon::now()->subMinutes(5))) {
            return back()->withInput()->with(
                'error',
                'La fecha y hora de entrega no puede ser anterior al momento actual.'
            );
        }

        $minutosDia = ($fechaEntregaCarbon->hour * 60) + $fechaEntregaCarbon->minute;
        if ($minutosDia < (7 * 60) || $minutosDia > (19 * 60)) {
            return back()->withInput()->with(
                'error',
                'La hora de entrega está fuera del horario de trabajo de la panadería (7:00 a.m. a 7:00 p.m.).'
            );
        }

        $montoTotal = round((float) $datos['monto_total_usd'], 2);
        $abono = round((float) $datos['abono_usd'], 2);

        if ($abono > $montoTotal) {
            return back()->withInput()->with('error', 'El abono inicial no puede ser mayor al monto total del encargo.');
        }

        $esElectronico = in_array($datos['metodo_pago'], $metodosConReferencia, true);
        $referenciaLimpia = $esElectronico ? trim((string) ($datos['referencia_pago'] ?? '')) : '';

        if ($abono > 0 && $esElectronico && strlen($referenciaLimpia) < 4) {
            return back()->withInput()->with(
                'error',
                'Para abonos por '.$datos['metodo_pago'].' debe indicar al menos los últimos 4 dígitos de la referencia bancaria.'
            );
        }

        $saldoPendiente = round($montoTotal - $abono, 2);
        $consecutivo = ((int) Encargo::query()->max('id')) + 1;
        $codigoEncargo = 'ENC-'.str_pad((string) $consecutivo, 4, '0', STR_PAD_LEFT);
        $cedulaLimpia = strtoupper(trim($datos['cliente_cedula']));

        $encargo = Encargo::query()->create([
            'codigo_encargo' => $codigoEncargo,
            'cliente_nombre' => trim($datos['cliente_nombre']),
            'cliente_cedula' => $cedulaLimpia,
            'cliente_telefono' => trim($datos['cliente_telefono']),
            'descripcion_pedido' => trim($datos['descripcion_pedido']),
            'dedicatoria' => $datos['dedicatoria'] ?? null,
            'fecha_entrega' => $fechaEntregaCarbon->format('Y-m-d H:i:s'),
            'monto_total_usd' => $montoTotal,
            'abono_usd' => $abono,
            'saldo_pendiente_usd' => $saldoPendiente,
            'tasa_bcv' => Configuracion::tasaBcv(),
            'metodo_pago' => $datos['metodo_pago'],
            'referencia_pago' => $referenciaLimpia !== '' ? $referenciaLimpia : null,
            'estado' => 'pendiente',
            'usuario_id' => Auth::id(),
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        // Registrar o actualizar cliente en el Directorio de Clientes Frecuentes
        $clienteExistente = Cliente::query()->where('cedula', $cedulaLimpia)->first();
        if ($clienteExistente) {
            $clienteExistente->update([
                'nombre' => trim($datos['cliente_nombre']),
                'telefono' => trim($datos['cliente_telefono']),
                'cantidad_compras' => $clienteExistente->cantidad_compras + 1,
                'monto_acumulado_usd' => round((float) $clienteExistente->monto_acumulado_usd + $abono, 2),
            ]);
        } else {
            Cliente::query()->create([
                'cedula' => $cedulaLimpia,
                'nombre' => trim($datos['cliente_nombre']),
                'telefono' => trim($datos['cliente_telefono']),
                'cantidad_compras' => 1,
                'monto_acumulado_usd' => $abono,
            ]);
        }

        BitacoraSeguridad::registrar(
            'Encargos',
            'NUEVO_ENCARGO',
            "Encargo {$encargo->codigo_encargo} registrado para {$encargo->cliente_nombre} por \${$montoTotal} (Abono: \${$abono})."
        );

        return redirect()->route('encargos.index')->with(
            'exito',
            "Encargo {$encargo->codigo_encargo} agendado exitosamente para {$encargo->cliente_nombre}."
        );
    }

    public function actualizarEstado(Request $request, Encargo $encargo): RedirectResponse
    {
        if (in_array($encargo->estado, ['entregado', 'cancelado'], true)) {
            return back()->with('error', "El encargo {$encargo->codigo_encargo} ya se encuentra cerrado («{$encargo->etiquetaEstado()}») y no puede modificarse.");
        }

        $datos = $request->validate([
            'estado' => ['required', 'in:pendiente,en_produccion,listo,entregado,cancelado'],
        ]);

        $rolUsuario = Auth::user()->rol;
        // El panadero solo cambia estados de producción ('en_produccion', 'listo')
        if ($rolUsuario === 'panadero' && ! in_array($datos['estado'], ['en_produccion', 'listo'], true)) {
            return back()->with('error', 'El Maestro Panadero solo puede actualizar el estado a «En Horno / Decoración» o «Listo para Entregar».');
        }

        if ($datos['estado'] === 'cancelado' && $rolUsuario !== 'administrador') {
            return back()->with('error', 'Solo el Administrador puede cancelar un encargo agendado.');
        }

        $campos = ['estado' => $datos['estado']];
        if ($datos['estado'] === 'entregado') {
            $campos['abono_usd'] = $encargo->monto_total_usd;
            $campos['saldo_pendiente_usd'] = 0.00;
        }

        $encargo->update($campos);

        BitacoraSeguridad::registrar(
            'Encargos',
            'CAMBIO_ESTADO_ENCARGO',
            "Encargo {$encargo->codigo_encargo} actualizado al estado «{$encargo->etiquetaEstado()}»."
        );

        return back()->with(
            'exito',
            "Estado del encargo {$encargo->codigo_encargo} actualizado a «{$encargo->etiquetaEstado()}»."
        );
    }
}

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $tituloReporte }} — Panadería y Pastelería "El Señor", C.A.</title>
    <link rel="stylesheet" href="{{ asset('css/panaderia.css') }}">
    <style>
        body { background: #fff !important; background-image: none !important; padding: 24px; }
        .report-header {
            border-bottom: 3px solid #1f140e;
            padding-bottom: 14px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>
<body>
<div class="no-print" style="margin-bottom: 18px; display: flex; gap: 10px;">
    <button onclick="window.print()" class="btn btn-primary">Imprimir / Guardar como PDF</button>
    <a href="{{ route('reportes.index') }}" class="btn btn-outline">Volver a Historial</a>
</div>

<div class="report-header">
    <div>
        <h1 style="font-size: 20px; font-weight: 800;">PANADERÍA Y PASTELERÍA "EL SEÑOR", C.A.</h1>
        <p style="font-size: 12.5px;"><strong>RIF: J-50189432-8</strong> | Av. Piar con Calle Sucre, Local N° 14, Sector Centro, Guacara, Edo. Carabobo</p>
        <p style="font-size: 12px;">Representante Legal: Roberto Méndez (C.I: V-11.458.920)</p>
    </div>
    <div style="text-align: right; font-size: 12.5px;">
        <div><strong>Fecha de Emisión:</strong> {{ now()->format('d/m/Y h:i A') }}</div>
        <div><strong>Tasa Oficial BCV:</strong> Bs. {{ number_format($tasaBcv, 2) }} / USD</div>
        <div><strong>Emitido por:</strong> {{ auth()->user()->nombre }}</div>
    </div>
</div>

<h2 style="font-size: 16px; background: #faf5ed; padding: 10px 14px; border-left: 5px solid #d97706; margin-bottom: 16px;">
    {{ $tituloReporte }}
</h2>

@if($tipo === 'cierre-caja')
    @php
        $ventasValidas = $ventas->where('estado', '!=', 'anulada');
    @endphp
    <div class="kpi-grid" style="margin-bottom: 18px;">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Facturas Válidas</div>
                <div class="kpi-value">{{ $ventasValidas->count() }}</div>
            </div>
        </div>
        <div class="kpi-card success">
            <div>
                <div class="kpi-label">Total Divisas ($)</div>
                <div class="kpi-value">${{ number_format((float) $ventasValidas->sum('total_usd'), 2) }}</div>
            </div>
        </div>
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Total Bolívares (Bs.)</div>
                <div class="kpi-value">Bs. {{ number_format((float) $ventasValidas->sum('total_bs'), 2) }}</div>
            </div>
        </div>
    </div>

    <h3 style="margin-bottom: 8px;">Resumen por Método de Pago</h3>
    <table class="table" style="margin-bottom: 20px;">
        <thead>
            <tr>
                <th>Método de Pago</th>
                <th>Operaciones</th>
                <th>Total USD ($)</th>
                <th>Total Bolívares (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resumenMetodos as $metodo => $datos)
                <tr>
                    <td><strong>{{ $metodo }}</strong></td>
                    <td>{{ $datos['cantidad'] }}</td>
                    <td>${{ number_format((float) $datos['total_usd'], 2) }}</td>
                    <td>Bs. {{ number_format((float) $datos['total_bs'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3 style="margin-bottom: 8px;">Detalle de Facturas Emitidas</h3>
    <table class="table">
        <thead>
            <tr>
                <th>N° Factura</th>
                <th>Fecha y Hora</th>
                <th>Cliente</th>
                <th>Método de Pago</th>
                <th>Tasa BCV</th>
                <th>Subtotal ($)</th>
                <th>IVA ($)</th>
                <th>Total ($)</th>
                <th>Total (Bs.)</th>
                <th>Cajero</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ventas as $v)
                <tr>
                    <td><strong>{{ $v->numero_factura }}</strong></td>
                    <td>{{ $v->fecha->format('d/m/Y h:i A') }}</td>
                    <td>{{ $v->cliente_nombre }} ({{ $v->cliente_cedula }})</td>
                    <td>{{ $v->metodo_pago }}</td>
                    <td>{{ number_format((float) $v->tasa_bcv, 2) }}</td>
                    <td>${{ number_format((float) $v->subtotal_usd, 2) }}</td>
                    <td>${{ number_format((float) $v->iva_usd, 2) }}</td>
                    <td><strong>${{ number_format((float) $v->total_usd, 2) }}</strong></td>
                    <td>Bs. {{ number_format((float) $v->total_bs, 2) }}</td>
                    <td>{{ $v->usuario?->nombre }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@elseif($tipo === 'kardex')
    <table class="table">
        <thead>
            <tr>
                <th>Fecha y Hora</th>
                <th>Operación</th>
                <th>Tipo</th>
                <th>Ítem</th>
                <th>Cantidad</th>
                <th>Existencia Ant.</th>
                <th>Existencia Final</th>
                <th>Referencia / Observación</th>
                <th>Usuario</th>
            </tr>
        </thead>
        <tbody>
            @foreach($movimientos as $m)
                <tr>
                    <td>{{ $m->fecha->format('d/m/Y h:i A') }}</td>
                    <td><strong>{{ $m->etiquetaMovimiento() }}</strong></td>
                    <td>{{ ucfirst($m->tipo_item) }}</td>
                    <td>{{ $m->nombre_item }}</td>
                    <td>{{ number_format((float) $m->cantidad, 2) }} {{ $m->unidad_medida }}</td>
                    <td>{{ number_format((float) $m->stock_anterior, 2) }}</td>
                    <td><strong>{{ number_format((float) $m->stock_resultante, 2) }} {{ $m->unidad_medida }}</strong></td>
                    <td>{{ $m->referencia }} — {{ $m->observacion }}</td>
                    <td>{{ $m->usuario?->nombre }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@elseif($tipo === 'produccion')
    <table class="table">
        <thead>
            <tr>
                <th>Orden</th>
                <th>Fecha y Hora</th>
                <th>Producto Elaborado</th>
                <th>Tandas</th>
                <th>Esperadas</th>
                <th>Obtenidas</th>
                <th>Merma Horno</th>
                <th>Costo MP ($)</th>
                <th>Maestro Panadero</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ordenes as $op)
                <tr>
                    <td><strong>{{ $op->codigo_orden }}</strong></td>
                    <td>{{ $op->fecha_hora->format('d/m/Y h:i A') }}</td>
                    <td>{{ $op->producto?->nombre }}</td>
                    <td>{{ $op->tandas_horneadas }}</td>
                    <td>{{ $op->unidades_esperadas }} und</td>
                    <td><strong>+{{ $op->unidades_obtenidas }} und</strong></td>
                    <td>{{ $op->merma_horno }} und</td>
                    <td>${{ number_format((float) $op->costo_estimado_usd, 2) }}</td>
                    <td>{{ $op->usuario?->nombre }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@elseif($tipo === 'reposicion-proveedores')
    <p style="font-size: 13px; color: #574133; margin-bottom: 14px;">
        El siguiente listado agrupa automáticamente los insumos que se encuentran en nivel <strong>Crítico</strong> o <strong>Preventivo</strong> (o próximos a agotarse), calculando la cantidad recomendada a solicitar a cada proveedor para restablecer la capacidad operativa de la panadería:
    </p>
    @php
        $insumosReponer = $insumos->filter(fn ($i) => in_array($i->estadoSemaforo(), ['critico', 'preventivo'], true));
        if ($insumosReponer->isEmpty()) {
            $insumosReponer = $insumos;
        }
        $totalEstimadoOrdenUsd = 0;
    @endphp
    <table class="table">
        <thead>
            <tr>
                <th>Proveedor Asignado</th>
                <th>Teléfono</th>
                <th>Código</th>
                <th>Insumo</th>
                <th>Existencia Actual</th>
                <th>Cant. Sugerida a Pedir</th>
                <th>Costo Unit. ($)</th>
                <th>Subtotal Estimado ($)</th>
                <th>Subtotal Estimado (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($insumosReponer as $ins)
                @php
                    $cantPedir = $ins->cantidadSugeridaReposicion();
                    $subUsd = round($cantPedir * (float) $ins->costo_usd, 2);
                    $totalEstimadoOrdenUsd += $subUsd;
                @endphp
                <tr>
                    <td><strong>{{ $ins->proveedor?->razon_social ?? 'Proveedor General' }}</strong></td>
                    <td>{{ $ins->proveedor?->telefono ?? '—' }}</td>
                    <td><strong>{{ $ins->codigo }}</strong></td>
                    <td>{{ $ins->nombre }}</td>
                    <td>{{ number_format((float) $ins->stock_actual, 2) }} {{ $ins->unidad_medida }}</td>
                    <td><strong>+{{ number_format($cantPedir, 2) }} {{ $ins->unidad_medida }}</strong></td>
                    <td>${{ number_format((float) $ins->costo_usd, 2) }}</td>
                    <td><strong>${{ number_format($subUsd, 2) }}</strong></td>
                    <td>Bs. {{ number_format($subUsd * $tasaBcv, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div style="margin-top: 16px; text-align: right; font-size: 15px; font-weight: 800;">
        PRESUPUESTO ESTIMADO DE REPOSICIÓN: ${{ number_format($totalEstimadoOrdenUsd, 2) }}
        (Bs. {{ number_format($totalEstimadoOrdenUsd * $tasaBcv, 2) }})
    </div>
@else
    <h3 style="margin-bottom: 8px;">1. Estado del Almacén de Insumos</h3>
    <table class="table" style="margin-bottom: 20px;">
        <thead>
            <tr>
                <th>Código</th>
                <th>Insumo</th>
                <th>Existencia</th>
                <th>Mínimo</th>
                <th>Estado</th>
                <th>Vencimiento</th>
                <th>Proveedor</th>
            </tr>
        </thead>
        <tbody>
            @foreach($insumos as $i)
                <tr>
                    <td><strong>{{ $i->codigo }}</strong></td>
                    <td>{{ $i->nombre }}</td>
                    <td><strong>{{ number_format((float) $i->stock_actual, 2) }} {{ $i->unidad_medida }}</strong></td>
                    <td>{{ number_format((float) $i->stock_minimo, 2) }} {{ $i->unidad_medida }}</td>
                    <td>{{ strtoupper($i->estadoSemaforo()) }}</td>
                    <td>{{ $i->fecha_vencimiento ? $i->fecha_vencimiento->format('d/m/Y') : '—' }}</td>
                    <td>{{ $i->proveedor?->razon_social }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3 style="margin-bottom: 8px;">2. Estado de Productos en Mostrador</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Código</th>
                <th>Producto</th>
                <th>Categoría</th>
                <th>Existencia</th>
                <th>Mínimo</th>
                <th>Precio ($)</th>
                <th>Precio (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($productos as $p)
                <tr>
                    <td><strong>{{ $p->codigo }}</strong></td>
                    <td>{{ $p->nombre }}</td>
                    <td>{{ $p->categoria }}</td>
                    <td><strong>{{ number_format((float) $p->stock_actual, 2) }} {{ $p->unidad_medida }}</strong></td>
                    <td>{{ number_format((float) $p->stock_minimo, 2) }} {{ $p->unidad_medida }}</td>
                    <td>${{ number_format((float) $p->precio_usd, 2) }}</td>
                    <td>Bs. {{ number_format($p->precioBs($tasaBcv), 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
</body>
</html>

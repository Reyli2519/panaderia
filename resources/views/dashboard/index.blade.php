@extends('layouts.app')

@section('titulo', 'Inicio')
@section('encabezado', 'Inicio')

@section('contenido')
<!-- Banner de Panadería Profesional -->
<div class="bakery-hero">
    <div class="bakery-hero-text">
        <div class="bakery-hero-badge">
            <span>🥖 Panadería y Pastelería Artesanal • Guacara, Edo. Carabobo</span>
        </div>
        <h2>Panadería y Pastelería "El Señor", C.A.</h2>
        <p>Gestión administrativa, control de insumos, producción en horno y facturación multimoneda.</p>
    </div>
    <div class="bakery-hero-actions">
        @if(in_array(auth()->user()->rol, ['administrador', 'panadero']))
            <a href="{{ route('produccion.index') }}" class="btn btn-outline">
                Registrar Horneado
            </a>
        @endif
        @if(in_array(auth()->user()->rol, ['administrador', 'cajero']))
            <a href="{{ route('pos.index') }}" class="btn btn-primary">
                Nueva Venta (POS)
            </a>
        @endif
    </div>
</div>

<!-- Tarjetas de Indicadores Clave -->
<div class="kpi-grid">
    <div class="kpi-card success">
        <div>
            <div class="kpi-label">Ventas del Día</div>
            <div class="kpi-value">${{ number_format($totalVentasHoyUsd, 2) }}</div>
            <div class="kpi-sub">Bs. {{ number_format($totalVentasHoyBs, 2) }} ({{ $cantidadFacturasHoy }} facturas)</div>
        </div>
        <div class="kpi-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Almacén de Insumos</div>
            <div class="kpi-value">${{ number_format($valorInventarioInsumosUsd, 2) }}</div>
            <div class="kpi-sub">{{ $totalInsumos }} insumos registrados</div>
        </div>
        <div class="kpi-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Productos en Mostrador</div>
            <div class="kpi-value">${{ number_format($valorMostradorUsd, 2) }}</div>
            <div class="kpi-sub">{{ $totalProductos }} productos activos</div>
        </div>
        <div class="kpi-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
        </div>
    </div>

    <div class="kpi-card {{ ($insumosCriticos->count() + $insumosPorVencer->count()) > 0 ? 'danger' : '' }}">
        <div>
            <div class="kpi-label">Alertas de Inventario</div>
            <div class="kpi-value">{{ $insumosCriticos->merge($insumosPorVencer)->unique('id')->count() }}</div>
            <div class="kpi-sub">{{ $insumosCriticos->count() }} nivel bajo • {{ $insumosPorVencer->count() }} por vencer</div>
        </div>
        <div class="kpi-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Alertas de Materia Prima -->
    <div class="card">
        <div class="card-header">
            <h3>Alertas de Materia Prima y Vencimiento</h3>
            @if(in_array(auth()->user()->rol, ['administrador', 'panadero']))
                <a href="{{ route('insumos.index') }}" class="btn btn-outline btn-sm">Ver almacén</a>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th>Existencia</th>
                            <th>Estado</th>
                            <th>Vencimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($insumosCriticos->merge($insumosPorVencer)->unique('id')->take(6) as $insumo)
                            <tr>
                                <td>
                                    <strong>{{ $insumo->nombre }}</strong>
                                    <div style="font-size: 11.5px; color: #7c6555;">Mín: {{ number_format((float) $insumo->stock_minimo, 2) }} {{ $insumo->unidad_medida }}</div>
                                </td>
                                <td><strong>{{ number_format((float) $insumo->stock_actual, 2) }} {{ $insumo->unidad_medida }}</strong></td>
                                <td>
                                    @if($insumo->estadoSemaforo() === 'critico')
                                        <span class="badge badge-critico">Crítico</span>
                                    @elseif($insumo->estadoSemaforo() === 'preventivo')
                                        <span class="badge badge-preventivo">Preventivo</span>
                                    @else
                                        <span class="badge badge-optimo">Óptimo</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $dias = $insumo->diasParaVencer();
                                    @endphp
                                    @if($dias !== null && $dias <= 7)
                                        <span class="badge badge-critico">{{ $dias }} días</span>
                                    @elseif($dias !== null && $dias <= 20)
                                        <span class="badge badge-preventivo">{{ $dias }} días</span>
                                    @elseif($insumo->fecha_vencimiento)
                                        {{ $insumo->fecha_vencimiento->format('d/m/Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 24px; color: #7c6555;">
                                    Todos los insumos se encuentran en niveles óptimos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Producción del Día -->
    <div class="card">
        <div class="card-header">
            <h3>Producción de Hoy</h3>
            @if(in_array(auth()->user()->rol, ['administrador', 'panadero']))
                <a href="{{ route('produccion.index') }}" class="btn btn-outline btn-sm">Ir a producción</a>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Orden</th>
                            <th>Producto</th>
                            <th>Tandas</th>
                            <th>Obtenidas</th>
                            <th>Merma</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ordenesHoy->take(6) as $orden)
                            <tr>
                                <td>
                                    <strong>{{ $orden->codigo_orden }}</strong>
                                    <div style="font-size: 11.5px; color: #7c6555;">{{ $orden->fecha_hora->format('h:i A') }}</div>
                                </td>
                                <td><strong>{{ $orden->producto?->nombre }}</strong></td>
                                <td>{{ $orden->tandas_horneadas }}</td>
                                <td><span class="badge badge-optimo">+{{ $orden->unidades_obtenidas }} und</span></td>
                                <td>
                                    @if($orden->merma_horno > 0)
                                        <span class="badge badge-critico">-{{ $orden->merma_horno }}</span>
                                    @else
                                        0
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 24px; color: #7c6555;">
                                    Sin órdenes de horneado registradas hoy.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Historial Reciente de Movimientos -->
<div class="card">
    <div class="card-header">
        <h3>Movimientos Recientes de Inventario</h3>
        @if(in_array(auth()->user()->rol, ['administrador', 'cajero']))
            <a href="{{ route('reportes.index') }}" class="btn btn-outline btn-sm">Ver historial completo</a>
        @endif
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Operación</th>
                        <th>Ítem</th>
                        <th>Cantidad</th>
                        <th>Existencia Final</th>
                        <th>Referencia</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ultimosMovimientos->take(6) as $mov)
                        <tr>
                            <td>{{ $mov->fecha->format('d/m/Y h:i A') }}</td>
                            <td>
                                @if(str_contains($mov->tipo_movimiento, 'ENTRADA'))
                                    <span class="badge badge-optimo">{{ $mov->etiquetaMovimiento() }}</span>
                                @elseif(str_contains($mov->tipo_movimiento, 'MERMA'))
                                    <span class="badge badge-critico">{{ $mov->etiquetaMovimiento() }}</span>
                                @else
                                    <span class="badge badge-info">{{ $mov->etiquetaMovimiento() }}</span>
                                @endif
                            </td>
                            <td><strong>{{ $mov->nombre_item }}</strong></td>
                            <td>{{ number_format((float) $mov->cantidad, 2) }} {{ $mov->unidad_medida }}</td>
                            <td><strong>{{ number_format((float) $mov->stock_resultante, 2) }} {{ $mov->unidad_medida }}</strong></td>
                            <td>{{ $mov->referencia }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

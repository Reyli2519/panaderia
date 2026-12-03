@extends('layouts.app')

@section('titulo', 'Historial y Reportes')
@section('encabezado', 'Historial de Movimientos y Reportes PDF')

@section('contenido')
<!-- Barra de Filtros y Exportación PDF -->
<div class="page-toolbar">
    <form action="{{ route('reportes.index') }}" method="GET" class="page-toolbar-left" novalidate>
        <select name="tipo_movimiento" class="form-control" style="width: 215px;">
            <option value="">Todos los movimientos</option>
            <option value="ENTRADA_COMPRA" {{ request('tipo_movimiento') === 'ENTRADA_COMPRA' ? 'selected' : '' }}>Entradas por Compra</option>
            <option value="RETIRO_ALMACEN" {{ request('tipo_movimiento') === 'RETIRO_ALMACEN' ? 'selected' : '' }}>Retiros de Almacén (Sacos)</option>
            <option value="SALIDA_PRODUCCION" {{ request('tipo_movimiento') === 'SALIDA_PRODUCCION' ? 'selected' : '' }}>Consumo en Horno</option>
            <option value="ENTRADA_PRODUCCION" {{ request('tipo_movimiento') === 'ENTRADA_PRODUCCION' ? 'selected' : '' }}>Producción Horneada</option>
            <option value="SALIDA_VENTA" {{ request('tipo_movimiento') === 'SALIDA_VENTA' ? 'selected' : '' }}>Ventas POS</option>
            <option value="ENTRADA_ANULACION" {{ request('tipo_movimiento') === 'ENTRADA_ANULACION' ? 'selected' : '' }}>Reversos por Anulación</option>
            <option value="BAJA_MERMA" {{ request('tipo_movimiento') === 'BAJA_MERMA' ? 'selected' : '' }}>Bajas por Merma</option>
            <option value="INVENTARIO_INICIAL" {{ request('tipo_movimiento') === 'INVENTARIO_INICIAL' ? 'selected' : '' }}>Carga Inicial</option>
        </select>

        <select name="tipo_item" class="form-control" style="width: 165px;">
            <option value="">Todos los ítems</option>
            <option value="insumo" {{ request('tipo_item') === 'insumo' ? 'selected' : '' }}>Insumos</option>
            <option value="producto" {{ request('tipo_item') === 'producto' ? 'selected' : '' }}>Productos</option>
        </select>

        <input type="date" name="fecha_desde" class="form-control" style="width: 145px;"
               value="{{ request('fecha_desde') }}" data-label="Fecha Desde">
        <input type="date" name="fecha_hasta" class="form-control" style="width: 145px;"
               value="{{ request('fecha_hasta') }}" data-label="Fecha Hasta">

        <button type="submit" class="btn btn-primary">Filtrar</button>
        @if(request()->hasAny(['tipo_movimiento', 'tipo_item', 'fecha_desde', 'fecha_hasta']))
            <a href="{{ route('reportes.index') }}" class="btn btn-outline">Limpiar</a>
        @endif
    </form>

    <div class="page-toolbar-right">
        <a href="{{ route('reportes.pdf', 'reposicion-proveedores') }}" target="_blank" class="btn btn-outline">PDF Lista de Compra</a>
        <a href="{{ route('reportes.pdf', 'cierre-caja') }}" target="_blank" class="btn btn-outline">PDF Cierre Caja</a>
        <a href="{{ route('reportes.pdf', 'produccion') }}" target="_blank" class="btn btn-outline">PDF Producción</a>
        <a href="{{ route('reportes.pdf', 'stock-critico') }}" target="_blank" class="btn btn-outline">PDF Existencia Crítica</a>
        <a href="{{ route('reportes.pdf', 'kardex') }}" target="_blank" class="btn btn-primary">PDF Movimientos</a>
    </div>
</div>

<!-- Tabla de Movimientos (Compacta sin desbordamiento + Botón Ojito) -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-compact">
                <thead>
                    <tr>
                        <th style="width: 120px;">Fecha</th>
                        <th style="width: 155px;">Operación</th>
                        <th>Ítem</th>
                        <th style="width: 115px;">Cantidad</th>
                        <th style="width: 125px;">Stock Final</th>
                        <th style="width: 130px;">Referencia</th>
                        <th style="width: 56px; text-align: right;">Ver</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movimientos as $m)
                        @php
                            $detMovJs = [
                                'fecha' => $m->fecha->format('d/m/Y h:i A'),
                                'operacion' => $m->etiquetaMovimiento(),
                                'tipo_item' => ucfirst($m->tipo_item),
                                'nombre_item' => $m->nombre_item,
                                'cantidad' => number_format((float) $m->cantidad, 2).' '.$m->unidad_medida,
                                'stock_anterior' => number_format((float) $m->stock_anterior, 2).' '.$m->unidad_medida,
                                'stock_resultante' => number_format((float) $m->stock_resultante, 2).' '.$m->unidad_medida,
                                'referencia' => $m->referencia ?: '—',
                                'observacion' => $m->observacion ?: 'Sin observación adicional.',
                                'usuario' => $m->usuario?->nombre ?? 'Sistema',
                            ];
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $m->fecha->format('d/m/Y') }}</strong>
                                <div class="cell-sub">{{ $m->fecha->format('h:i A') }}</div>
                            </td>
                            <td>
                                @if(str_contains($m->tipo_movimiento, 'ENTRADA'))
                                    <span class="badge badge-optimo">{{ $m->etiquetaMovimiento() }}</span>
                                @elseif(str_contains($m->tipo_movimiento, 'MERMA'))
                                    <span class="badge badge-critico">{{ $m->etiquetaMovimiento() }}</span>
                                @else
                                    <span class="badge badge-info">{{ $m->etiquetaMovimiento() }}</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $m->nombre_item }}</strong>
                                <div class="cell-sub">{{ ucfirst($m->tipo_item) }} • {{ $m->usuario?->nombre ?? 'Sistema' }}</div>
                            </td>
                            <td><strong>{{ number_format((float) $m->cantidad, 2) }} {{ $m->unidad_medida }}</strong></td>
                            <td>
                                <strong>{{ number_format((float) $m->stock_resultante, 2) }} {{ $m->unidad_medida }}</strong>
                                <div class="cell-sub">Ant: {{ number_format((float) $m->stock_anterior, 2) }}</div>
                            </td>
                            <td><strong>{{ $m->referencia }}</strong></td>
                            <td style="text-align: right;">
                                <button type="button" class="btn-icon btn-eye" title="Ver detalle del movimiento"
                                        onclick='verDetalleMovimiento(@json($detMovJs))'>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: #7c6555;">
                                No se encontraron movimientos registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Ver Detalle del Movimiento de Kardex (Ojito) -->
<div class="modal-backdrop" id="modalDetalleMovimiento">
    <div class="modal-box" style="max-width: 560px;">
        <div class="modal-header">
            <h3>📋 Detalle del Movimiento de Inventario</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalDetalleMovimiento')">✕</button>
        </div>
        <div class="modal-body">
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Operación</span>
                    <strong id="detMovOp">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Fecha y Hora</span>
                    <strong id="detMovFecha">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Ítem (<span id="detMovTipo">—</span>)</span>
                    <strong id="detMovItem">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Referencia</span>
                    <strong id="detMovRef">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Cantidad Movida</span>
                    <strong id="detMovCant">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Existencia (Antes → Final)</span>
                    <strong id="detMovStock">—</strong>
                </div>
            </div>
            <div class="detail-highlight" style="margin-top: 12px;">
                <span class="detail-label">Observación / Detalle</span>
                <div id="detMovObs" style="font-size: 13.5px; color: #1f140e; font-weight: 600; margin-top: 2px;">—</div>
                <div id="detMovUsuario" class="cell-sub" style="margin-top: 6px;">—</div>
            </div>
            <div style="display: flex; justify-content: flex-end; margin-top: 16px;">
                <button type="button" class="btn btn-primary" onclick="cerrarModal('modalDetalleMovimiento')">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function verDetalleMovimiento(m) {
    document.getElementById('detMovOp').textContent = m.operacion;
    document.getElementById('detMovFecha').textContent = m.fecha;
    document.getElementById('detMovTipo').textContent = m.tipo_item;
    document.getElementById('detMovItem').textContent = m.nombre_item;
    document.getElementById('detMovRef').textContent = m.referencia;
    document.getElementById('detMovCant').textContent = m.cantidad;
    document.getElementById('detMovStock').textContent = m.stock_anterior + ' → ' + m.stock_resultante;
    document.getElementById('detMovObs').textContent = m.observacion;
    document.getElementById('detMovUsuario').textContent = 'Responsable: ' + m.usuario;
    abrirModal('modalDetalleMovimiento');
}
</script>
@endpush
@endsection

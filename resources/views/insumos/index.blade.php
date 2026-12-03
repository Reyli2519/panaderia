@extends('layouts.app')

@section('titulo', 'Almacén de Insumos')
@section('encabezado', 'Almacén de Materia Prima e Insumos')

@section('contenido')
<!-- Barra Superior de Filtros y Acción Principal -->
<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="filter-pills">
            <a href="{{ route('insumos.index') }}" class="filter-pill {{ !request('estado') ? 'active' : '' }}">Todos</a>
            <a href="{{ route('insumos.index', ['estado' => 'optimo']) }}" class="filter-pill {{ request('estado') === 'optimo' ? 'active' : '' }}">Óptimos</a>
            <a href="{{ route('insumos.index', ['estado' => 'preventivo']) }}" class="filter-pill {{ request('estado') === 'preventivo' ? 'active' : '' }}">Preventivos</a>
            <a href="{{ route('insumos.index', ['estado' => 'critico']) }}" class="filter-pill {{ request('estado') === 'critico' ? 'active' : '' }}">Críticos</a>
            <a href="{{ route('insumos.index', ['estado' => 'vencimiento']) }}" class="filter-pill {{ request('estado') === 'vencimiento' ? 'active' : '' }}">Por Vencer</a>
        </div>

        <form action="{{ route('insumos.index') }}" method="GET" style="display: flex; gap: 8px;" novalidate>
            <input type="text" name="buscar" class="form-control" style="width: 240px;"
                   placeholder="Buscar insumo o código..." value="{{ request('buscar') }}">
            @if(request()->hasAny(['buscar', 'estado']))
                <a href="{{ route('insumos.index') }}" class="btn btn-outline">Limpiar</a>
            @endif
        </form>
    </div>

    <div class="page-toolbar-right">
        <a href="{{ route('reportes.pdf', 'reposicion-proveedores') }}" target="_blank" class="btn btn-outline">
            📄 Lista de Compra Sugerida (PDF)
        </a>
        <button type="button" class="btn btn-outline" onclick="abrirModal('modalRetiroRapidoAlmacen')">
            📦 Sacar Sacos / Insumos
        </button>
        @if(auth()->user()->rol === 'administrador')
            <button type="button" class="btn btn-primary" onclick="abrirModal('modalNuevoInsumo')">
                + Nuevo Insumo
            </button>
        @endif
    </div>
</div>

<!-- Tabla Principal de Insumos (Compacta sin desbordamiento + Botón Ojito) -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-compact">
                <thead>
                    <tr>
                        <th style="width: 90px;">Código</th>
                        <th>Insumo</th>
                        <th style="width: 120px;">Existencia</th>
                        <th style="width: 105px;">Estado</th>
                        <th style="width: 125px;">Costo Unit.</th>
                        <th style="width: 135px;">Vencimiento</th>
                        <th style="width: 170px; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($insumos as $insumo)
                        @php
                            $diasVenc = $insumo->diasParaVencer();
                            $detInsJs = [
                                'codigo' => $insumo->codigo,
                                'nombre' => $insumo->nombre,
                                'categoria' => $insumo->categoria,
                                'unidad_medida' => $insumo->unidad_medida,
                                'stock_actual' => (float) $insumo->stock_actual,
                                'stock_minimo' => (float) $insumo->stock_minimo,
                                'costo_usd' => (float) $insumo->costo_usd,
                                'costo_bs' => round((float) $insumo->costo_usd * $tasaBcv, 2),
                                'estado' => $insumo->estadoSemaforo(),
                                'vencimiento' => $insumo->fecha_vencimiento ? $insumo->fecha_vencimiento->format('d/m/Y') : 'Sin vencimiento',
                                'dias_vencer' => $diasVenc,
                                'proveedor' => $insumo->proveedor?->razon_social ?? 'General / Sin asignar',
                            ];
                        @endphp
                        <tr>
                            <td><strong>{{ $insumo->codigo }}</strong></td>
                            <td>
                                <strong>{{ $insumo->nombre }}</strong>
                                <div class="cell-sub">{{ $insumo->categoria }}</div>
                            </td>
                            <td>
                                <strong>{{ number_format((float) $insumo->stock_actual, 2) }} {{ $insumo->unidad_medida }}</strong>
                                <div class="cell-sub">Mín: {{ number_format((float) $insumo->stock_minimo, 2) }} {{ $insumo->unidad_medida }}</div>
                            </td>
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
                                <strong>${{ number_format((float) $insumo->costo_usd, 2) }}</strong>
                                <div class="cell-sub">Bs. {{ number_format((float) $insumo->costo_usd * $tasaBcv, 2) }}</div>
                            </td>
                            <td>
                                @if($insumo->fecha_vencimiento)
                                    @if($diasVenc < 0)
                                        <span class="badge badge-critico">Vencido</span>
                                    @elseif($diasVenc <= 7)
                                        <span class="badge badge-critico">{{ $diasVenc }} días</span>
                                    @elseif($diasVenc <= 20)
                                        <span class="badge badge-preventivo">{{ $diasVenc }} días</span>
                                    @else
                                        {{ $insumo->fecha_vencimiento->format('d/m/Y') }}
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <button type="button" class="btn-icon btn-eye" title="Ver ficha completa del insumo"
                                            onclick='verDetalleInsumo(@json($detInsJs))'>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm"
                                            onclick="abrirRetiroDirectoInsumo({{ $insumo->id }})">
                                        📦 Sacar
                                    </button>
                                    @if(auth()->user()->rol === 'administrador')
                                        <button type="button" class="btn btn-outline btn-sm"
                                                onclick='abrirModalEditarInsumo(@json($insumo))'>
                                            Editar
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 28px; color: #7c6555;">
                                No se encontraron insumos con los criterios seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Ver Detalle Completo del Insumo (Ojito) -->
<div class="modal-backdrop" id="modalDetalleInsumo">
    <div class="modal-box" style="max-width: 580px;">
        <div class="modal-header">
            <h3 id="detInsTitulo">📦 Ficha del Insumo</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalDetalleInsumo')">✕</button>
        </div>
        <div class="modal-body">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; gap: 10px;">
                <div>
                    <span class="detail-label" id="detInsCodigo">—</span>
                    <strong id="detInsNombre" style="font-size: 18px; color: #1f140e;">—</strong>
                </div>
                <span id="detInsBadge" class="badge badge-optimo">—</span>
            </div>
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Categoría</span>
                    <strong id="detInsCategoria">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Proveedor Asignado</span>
                    <strong id="detInsProveedor">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Existencia Actual / Mínimo</span>
                    <strong id="detInsStock">—</strong>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Costo Unitario</span>
                    <strong id="detInsCosto">—</strong>
                </div>
                <div class="detail-item" style="grid-column: 1 / -1;">
                    <span class="detail-label">Fecha de Vencimiento</span>
                    <strong id="detInsVencimiento">—</strong>
                </div>
            </div>
            <div style="display: flex; justify-content: flex-end; margin-top: 16px;">
                <button type="button" class="btn btn-primary" onclick="cerrarModal('modalDetalleInsumo')">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para Registrar Nuevo Insumo -->
<div class="modal-backdrop" id="modalNuevoInsumo">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Registrar Nuevo Insumo</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalNuevoInsumo')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('insumos.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalNuevoInsumo">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Código</label>
                        <input type="text" name="codigo" class="form-control"
                               placeholder="Ej: INS-011" value="{{ old('codigo') }}"
                               data-rules="requerido|codigo">
                    </div>
                    <div class="form-group">
                        <label>Nombre del Insumo</label>
                        <input type="text" name="nombre" class="form-control"
                               placeholder="Ej: Margarina Pastelera" value="{{ old('nombre') }}"
                               data-rules="requerido|min_len:3">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Categoría</label>
                        <select name="categoria" class="form-control" data-rules="requerido">
                            <option value="Secos y Harinas">Secos y Harinas</option>
                            <option value="Fermentos y Aditivos">Fermentos y Aditivos</option>
                            <option value="Grasas y Aceites">Grasas y Aceites</option>
                            <option value="Lácteos y Refrigerados">Lácteos y Refrigerados</option>
                            <option value="Avícola y Pastelería">Avícola y Pastelería</option>
                            <option value="Charcutería de Producción">Charcutería de Producción</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Unidad de Medida</label>
                        <select name="unidad_medida" class="form-control" data-rules="requerido">
                            <option value="kg">Kilogramos (kg)</option>
                            <option value="g">Gramos (g)</option>
                            <option value="l">Litros (l)</option>
                            <option value="und">Unidades (und)</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Existencia Inicial</label>
                        <input type="number" step="0.001" name="stock_actual" class="form-control"
                               placeholder="Ej: 20.00" value="{{ old('stock_actual') }}"
                               data-rules="requerido|no_negativo|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Cantidad Mínima</label>
                        <input type="number" step="0.001" name="stock_minimo" class="form-control"
                               placeholder="Ej: 5.00" value="{{ old('stock_minimo') }}"
                               data-rules="requerido|no_negativo|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Costo Unitario ($)</label>
                        <input type="number" step="0.01" name="costo_usd" class="form-control"
                               placeholder="Ej: 1.50" value="{{ old('costo_usd') }}"
                               data-rules="requerido|mayor_cero|max_num:500">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Fecha de Vencimiento</label>
                        <input type="date" name="fecha_vencimiento" class="form-control"
                               min="{{ now()->addDay()->format('Y-m-d') }}"
                               value="{{ old('fecha_vencimiento') }}"
                               data-rules="fecha_futura">
                    </div>
                    <div class="form-group">
                        <label>Proveedor</label>
                        <select name="proveedor_id" class="form-control">
                            <option value="">Seleccione proveedor (Opcional)</option>
                            @foreach($proveedores as $prov)
                                <option value="{{ $prov->id }}" {{ old('proveedor_id') == $prov->id ? 'selected' : '' }}>
                                    {{ $prov->razon_social }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 12px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalNuevoInsumo')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Insumo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Editar Insumo -->
<div class="modal-backdrop" id="modalEditarInsumo">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Editar Ficha de Insumo</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalEditarInsumo')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formEditarInsumo" method="POST" novalidate>
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombre del Insumo</label>
                        <input type="text" name="nombre" id="edit_ins_nombre" class="form-control"
                               data-rules="requerido|min_len:3">
                    </div>
                    <div class="form-group">
                        <label>Categoría</label>
                        <select name="categoria" id="edit_ins_categoria" class="form-control" data-rules="requerido">
                            <option value="Secos y Harinas">Secos y Harinas</option>
                            <option value="Fermentos y Aditivos">Fermentos y Aditivos</option>
                            <option value="Grasas y Aceites">Grasas y Aceites</option>
                            <option value="Lácteos y Refrigerados">Lácteos y Refrigerados</option>
                            <option value="Avícola y Pastelería">Avícola y Pastelería</option>
                            <option value="Charcutería de Producción">Charcutería de Producción</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Unidad de Medida</label>
                        <select name="unidad_medida" id="edit_ins_unidad" class="form-control" data-rules="requerido">
                            <option value="kg">Kilogramos (kg)</option>
                            <option value="g">Gramos (g)</option>
                            <option value="l">Litros (l)</option>
                            <option value="und">Unidades (und)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cantidad Mínima</label>
                        <input type="number" step="0.001" name="stock_minimo" id="edit_ins_minimo" class="form-control"
                               data-rules="requerido|no_negativo|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Costo Unitario ($)</label>
                        <input type="number" step="0.01" name="costo_usd" id="edit_ins_costo" class="form-control"
                               data-rules="requerido|mayor_cero|max_num:500">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Fecha de Vencimiento</label>
                        <input type="date" name="fecha_vencimiento" id="edit_ins_vencimiento" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Proveedor</label>
                        <select name="proveedor_id" id="edit_ins_proveedor" class="form-control">
                            <option value="">Sin proveedor específico</option>
                            @foreach($proveedores as $prov)
                                <option value="{{ $prov->id }}">{{ $prov->razon_social }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 12px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditarInsumo')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Actualizar Insumo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para Sacar Sacos o Insumos del Almacén -->
<div class="modal-backdrop" id="modalRetiroRapidoAlmacen">
    <div class="modal-box">
        <div class="modal-header">
            <h3>📦 Sacar Sacos o Insumos del Almacén</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalRetiroRapidoAlmacen')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('insumos.retirar') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalRetiroRapidoAlmacen">

                <div class="form-group">
                    <label>Insumo a Retirar</label>
                    <select name="insumo_id" id="retiro_rapido_insumo_id" class="form-control" data-rules="requerido">
                        @foreach($insumos as $ins)
                            <option value="{{ $ins->id }}">
                                {{ $ins->codigo }} — {{ $ins->nombre }} (Disponible: {{ number_format((float) $ins->stock_actual, 2) }} {{ $ins->unidad_medida }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #574133; margin-bottom: 6px;">
                        Selección rápida por sacos o empaques:
                    </label>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('retiro_rapido_cantidad').value = 45">1 Saco (45 kg)</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('retiro_rapido_cantidad').value = 90">2 Sacos (90 kg)</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('retiro_rapido_cantidad').value = 22.5">½ Saco (22.5 kg)</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('retiro_rapido_cantidad').value = 20">1 Bulto (20)</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('retiro_rapido_cantidad').value = 30">1 Cartón (30)</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('retiro_rapido_cantidad').value = 5">5</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('retiro_rapido_cantidad').value = 10">10</button>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Cantidad a Descontar de Almacén</label>
                        <input type="number" step="0.001" name="cantidad" id="retiro_rapido_cantidad"
                               class="form-control" placeholder="Ej: 45 o 10"
                               data-rules="requerido|mayor_cero|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Destino / Motivo en Panadería</label>
                        <input type="text" name="motivo_retiro" class="form-control"
                               placeholder="Ej: Saco para mesa de trabajo"
                               data-rules="requerido|min_len:4">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 12px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalRetiroRapidoAlmacen')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Descontar de Almacén</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function verDetalleInsumo(ins) {
    document.getElementById('detInsTitulo').textContent = '📦 Ficha del Insumo — ' + ins.codigo;
    document.getElementById('detInsCodigo').textContent = ins.codigo;
    document.getElementById('detInsNombre').textContent = ins.nombre;
    document.getElementById('detInsCategoria').textContent = ins.categoria;
    document.getElementById('detInsProveedor').textContent = ins.proveedor;
    document.getElementById('detInsStock').textContent = `${ins.stock_actual.toFixed(2)} ${ins.unidad_medida} (Mín: ${ins.stock_minimo.toFixed(2)} ${ins.unidad_medida})`;
    document.getElementById('detInsCosto').textContent = `$${ins.costo_usd.toFixed(2)} (Bs. ${ins.costo_bs.toFixed(2)})`;
    document.getElementById('detInsVencimiento').textContent = ins.dias_vencer !== null ? `${ins.vencimiento} (${ins.dias_vencer} días)` : ins.vencimiento;

    const badge = document.getElementById('detInsBadge');
    if (ins.estado === 'critico') {
        badge.className = 'badge badge-critico';
        badge.textContent = 'Crítico';
    } else if (ins.estado === 'preventivo') {
        badge.className = 'badge badge-preventivo';
        badge.textContent = 'Preventivo';
    } else {
        badge.className = 'badge badge-optimo';
        badge.textContent = 'Óptimo';
    }
    abrirModal('modalDetalleInsumo');
}

function abrirRetiroDirectoInsumo(insumoId) {
    const select = document.getElementById('retiro_rapido_insumo_id');
    if (select) select.value = insumoId;
    document.getElementById('retiro_rapido_cantidad').value = '';
    abrirModal('modalRetiroRapidoAlmacen');
}

function abrirModalEditarInsumo(insumo) {
    document.getElementById('formEditarInsumo').action = '/insumos/' + insumo.id;
    document.getElementById('edit_ins_nombre').value = insumo.nombre;
    document.getElementById('edit_ins_categoria').value = insumo.categoria;
    document.getElementById('edit_ins_unidad').value = insumo.unidad_medida;
    document.getElementById('edit_ins_minimo').value = insumo.stock_minimo;
    document.getElementById('edit_ins_costo').value = insumo.costo_usd;
    document.getElementById('edit_ins_vencimiento').value = insumo.fecha_vencimiento ? insumo.fecha_vencimiento.substring(0, 10) : '';
    document.getElementById('edit_ins_proveedor').value = insumo.proveedor_id || '';
    abrirModal('modalEditarInsumo');
}
</script>
@endpush
@endsection

@extends('layouts.app')

@section('titulo', 'Producción y Recetas')
@section('encabezado', 'Producción en Horno, Recetario y Retiro de Sacos de Almacén')

@section('contenido')
<!-- Barra de Pestañas y Acciones del Maestro Panadero -->
<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="filter-pills">
            <button type="button" id="btnTabOrdenes" class="filter-pill active" onclick="cambiarTabProduccion('ordenes')">
                🔥 Órdenes de Horneado
            </button>
            <button type="button" id="btnTabRetiros" class="filter-pill" onclick="cambiarTabProduccion('retiros')">
                📦 Retiros de Almacén ({{ $retirosAlmacen->count() }})
            </button>
            <button type="button" id="btnTabRecetas" class="filter-pill" onclick="cambiarTabProduccion('recetas')">
                📋 Fichas Técnicas (Recetario)
            </button>
        </div>
    </div>
    <div class="page-toolbar-right">
        <button type="button" class="btn btn-outline" onclick="abrirModal('modalRetirarAlmacen')">
            📦 Sacar Sacos / Insumos de Almacén
        </button>
        @if(auth()->user()->rol === 'administrador')
            <button type="button" class="btn btn-outline" onclick="abrirModal('modalIngredienteReceta')">
                Configurar Ingrediente
            </button>
        @endif
        <button type="button" class="btn btn-primary" onclick="abrirModal('modalOrdenHorneado')">
            + Registrar Orden de Horneado
        </button>
    </div>
</div>

<!-- Panel 1: Historial de Órdenes de Horneado -->
<div id="panelOrdenes">
    <div class="card">
        <div class="card-header">
            <h3>Órdenes de Producción Ejecutadas</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Orden</th>
                            <th>Fecha y Hora</th>
                            <th>Producto</th>
                            <th>Tandas</th>
                            <th>Esperadas</th>
                            <th>Obtenidas</th>
                            <th>Merma</th>
                            <th>Costo MP ($)</th>
                            <th>Responsable</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ordenes as $op)
                            <tr>
                                <td><strong>{{ $op->codigo_orden }}</strong></td>
                                <td>{{ $op->fecha_hora->format('d/m/Y h:i A') }}</td>
                                <td><strong>{{ $op->producto?->nombre }}</strong></td>
                                <td>{{ $op->tandas_horneadas }}</td>
                                <td>{{ $op->unidades_esperadas }} und</td>
                                <td><span class="badge badge-optimo">+{{ $op->unidades_obtenidas }} und</span></td>
                                <td>
                                    @if($op->merma_horno > 0)
                                        <span class="badge badge-critico">-{{ $op->merma_horno }} und</span>
                                    @else
                                        0
                                    @endif
                                </td>
                                <td>${{ number_format((float) $op->costo_estimado_usd, 2) }}</td>
                                <td>{{ $op->usuario?->nombre }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 24px; color: #7c6555;">
                                    No hay órdenes de producción registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Panel 2: Historial de Retiros de Sacos e Insumos del Almacén -->
<div id="panelRetiros" style="display: none;">
    <div class="card">
        <div class="card-header">
            <div>
                <h3>Sacos e Insumos Retirados del Almacén por Panadería</h3>
                <span style="font-size: 12px; color: #7c6555;">
                    Control de sacos de harina, azúcar, grasas, huevos e insumos extraídos directamente del almacén para producción.
                </span>
            </div>
            <button type="button" class="btn btn-primary btn-sm" onclick="abrirModal('modalRetirarAlmacen')">
                📦 Nuevo Retiro de Almacén
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código Retiro</th>
                            <th>Fecha y Hora</th>
                            <th>Insumo / Materia Prima</th>
                            <th>Cantidad Retirada</th>
                            <th>Existencia Antes</th>
                            <th>Quedó en Almacén</th>
                            <th>Destino / Motivo</th>
                            <th>Panadero Responsable</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($retirosAlmacen as $ret)
                            <tr>
                                <td><strong>{{ $ret->referencia }}</strong></td>
                                <td>{{ $ret->fecha->format('d/m/Y h:i A') }}</td>
                                <td><strong>{{ $ret->nombre_item }}</strong></td>
                                <td>
                                    <span class="badge badge-preventivo">
                                        -{{ number_format((float) $ret->cantidad, 2) }} {{ $ret->unidad_medida }}
                                    </span>
                                    @if($ret->unidad_medida === 'kg' && (float) $ret->cantidad >= 22.5 && fmod((float) $ret->cantidad, 22.5) == 0)
                                        <div style="font-size: 11px; color: #7c6555; margin-top: 2px;">
                                            Equiv: {{ number_format((float) $ret->cantidad / 45, 1) }} saco(s) de 45kg
                                        </div>
                                    @endif
                                </td>
                                <td>{{ number_format((float) $ret->stock_anterior, 2) }} {{ $ret->unidad_medida }}</td>
                                <td><strong>{{ number_format((float) $ret->stock_resultante, 2) }} {{ $ret->unidad_medida }}</strong></td>
                                <td>{{ str_replace('Retiro de Almacén para Panadería: ', '', (string) $ret->observacion) }}</td>
                                <td>{{ $ret->usuario?->nombre }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 26px; color: #7c6555;">
                                    Aún no se han registrado retiros manuales de sacos o insumos. Pulse «📦 Sacar Sacos / Insumos de Almacén» para registrar uno.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Panel 3: Recetario Estandarizado y Calculadora de Rentabilidad -->
<div id="panelRecetas" style="display: none;">
    <div class="grid-2">
        @foreach($productosElaborados as $prod)
            <div class="card" style="margin-bottom: 0;">
                <div class="card-header">
                    <div>
                        <h3>{{ $prod->nombre }}</h3>
                        <span style="font-size: 12px; color: #7c6555;">
                            1 tanda = {{ $prod->tamano_tanda_base }} {{ $prod->unidad_medida }} • Costo MP Tanda: <strong>${{ number_format($prod->costoTandaUsd(), 2) }}</strong>
                        </span>
                    </div>
                    <span class="badge {{ $prod->tandasDisponiblesSegunAlmacen() > 0 ? 'badge-optimo' : 'badge-critico' }}">
                        Capacidad: {{ $prod->tandasDisponiblesSegunAlmacen() }} tandas
                    </span>
                </div>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; padding: 10px 16px; background: #fffbeb; border-bottom: 1px solid #eadfce; font-size: 12px;">
                    <div>
                        <span style="color: #7c6555; display: block;">Costo Unit. MP</span>
                        <strong>${{ number_format($prod->costoUnitarioUsd(), 3) }}</strong>
                    </div>
                    <div>
                        <span style="color: #7c6555; display: block;">Precio Venta</span>
                        <strong>${{ number_format((float) $prod->precio_usd, 2) }}</strong>
                    </div>
                    <div>
                        <span style="color: #7c6555; display: block;">Ganancia / Tanda</span>
                        <strong style="color: #047857;">+${{ number_format($prod->gananciaTandaUsd(), 2) }}</strong>
                    </div>
                    <div>
                        <span style="color: #7c6555; display: block;">Rentabilidad</span>
                        <span class="badge {{ $prod->margenRentabilidadPorcentaje() >= 35 ? 'badge-optimo' : 'badge-preventivo' }}" style="padding: 1px 7px; font-size: 11px;">
                            {{ $prod->margenRentabilidadPorcentaje() }}%
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Ingrediente</th>
                                <th>Por Tanda</th>
                                <th>Existencia</th>
                                @if(auth()->user()->rol === 'administrador')
                                    <th></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($prod->recetas as $rec)
                                <tr>
                                    <td><strong>{{ $rec->insumo?->nombre }}</strong></td>
                                    <td>
                                        @if($rec->insumo?->unidad_medida === 'kg' && (float) $rec->cantidad_requerida < 1)
                                            {{ number_format((float) $rec->cantidad_requerida * 1000, 0) }} g ({{ number_format((float) $rec->cantidad_requerida, 3) }} kg)
                                        @else
                                            {{ number_format((float) $rec->cantidad_requerida, 2) }} {{ $rec->insumo?->unidad_medida }}
                                        @endif
                                    </td>
                                    <td>{{ number_format((float) $rec->insumo?->stock_actual, 2) }} {{ $rec->insumo?->unidad_medida }}</td>
                                    @if(auth()->user()->rol === 'administrador')
                                        <td style="text-align: right;">
                                            <form action="{{ route('produccion.recetas.destroy', $rec) }}" method="POST"
                                                  data-swal-title="¿Quitar ingrediente de la receta?"
                                                  data-swal-confirm="Se retirará {{ $rec->insumo?->nombre }} de la ficha técnica de {{ $prod->nombre }}."
                                                  data-swal-icon="warning"
                                                  data-swal-btn="Sí, quitar"
                                                  data-swal-color="#e11d48"
                                                  data-swal-danger="true">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline btn-sm" title="Quitar">✕</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Modal: Sacar Sacos / Insumos del Almacén (Múltiples Renglones y Conversor de Sacos) -->
<div class="modal-backdrop" id="modalRetirarAlmacen">
    <div class="modal-box" style="max-width: 760px;">
        <div class="modal-header">
            <h3>📦 Sacar Sacos o Insumos del Almacén para Panadería</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalRetirarAlmacen')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('insumos.retirar') }}" method="POST" id="formRetirarAlmacen" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalRetirarAlmacen">

                <div class="multi-items-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <div>
                            <strong style="font-size: 13.5px; color: #1f140e;">Insumos o Sacos a Extraer del Almacén</strong>
                            <div style="font-size: 11.5px; color: #7c6555;">
                                Use los botones rápidos de sacos/bultos o escriba la cantidad exacta; el sistema la descontará de inmediato.
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="agregarFilaRetiroAlmacen()">
                            + Agregar Otro Insumo
                        </button>
                    </div>

                    <div id="contenedorFilasRetiro"></div>
                </div>

                <div class="form-group">
                    <label>Destino o Motivo del Retiro</label>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="fijarMotivoRetiro('Abastecimiento de mesa de amasado y panificación')">
                            Mesa de Amasado
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="fijarMotivoRetiro('Preparación de masa madre y fermentación del turno')">
                            Masa Madre / Turno
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="fijarMotivoRetiro('Elaboración de pastelería, dulces y rellenos')">
                            Pastelería y Dulces
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="fijarMotivoRetiro('Engrasado de bandejas y acondicionamiento de hornos')">
                            Engrasado de Bandejas
                        </button>
                    </div>
                    <input type="text" name="motivo_retiro" id="inputMotivoRetiro" class="form-control"
                           placeholder="Ej: Sacos de harina y azúcar para turno de la mañana"
                           value="{{ old('motivo_retiro') }}"
                           data-rules="requerido|min_len:4">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalRetirarAlmacen')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar Retiro y Descontar de Almacén</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Registrar Orden de Horneado -->
<div class="modal-backdrop" id="modalOrdenHorneado">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Registrar Orden de Horneado</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalOrdenHorneado')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('produccion.ordenes.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalOrdenHorneado">
                <div class="form-group">
                    <label>Producto a Hornear</label>
                    <select name="producto_id" class="form-control" data-rules="requerido">
                        @foreach($productosElaborados as $prod)
                            <option value="{{ $prod->id }}">
                                {{ $prod->nombre }} ({{ $prod->tamano_tanda_base }} und/tanda — Capacidad: {{ $prod->tandasDisponiblesSegunAlmacen() }} tandas)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Tandas Horneadas</label>
                        <input type="number" name="tandas_horneadas" placeholder="Ej: 1"
                               value="{{ old('tandas_horneadas') }}"
                               class="form-control" data-rules="requerido|mayor_cero|max_num:50">
                    </div>
                    <div class="form-group">
                        <label>Merma en Horno (Unidades)</label>
                        <input type="number" name="merma_horno" placeholder="0 (Opcional)"
                               value="{{ old('merma_horno') }}"
                               class="form-control" data-rules="no_negativo">
                    </div>
                </div>

                <div class="form-group">
                    <label>Observaciones</label>
                    <input type="text" name="observaciones" class="form-control"
                           placeholder="Opcional" value="{{ old('observaciones') }}">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalOrdenHorneado')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Procesar Horneado</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Configurar Ingrediente en Receta -->
<div class="modal-backdrop" id="modalIngredienteReceta">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Configurar Ingrediente en Receta</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalIngredienteReceta')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('produccion.recetas.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalIngredienteReceta">
                <div class="form-group">
                    <label>Producto Elaborado</label>
                    <select name="producto_id" class="form-control" data-rules="requerido">
                        @foreach($productosElaborados as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->nombre }} ({{ $prod->tamano_tanda_base }} {{ $prod->unidad_medida }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Insumo Requerido</label>
                        <select name="insumo_id" class="form-control" data-rules="requerido">
                            @foreach($insumos as $ins)
                                <option value="{{ $ins->id }}">{{ $ins->nombre }} ({{ $ins->unidad_medida }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cantidad por 1 Tanda</label>
                        <input type="number" step="0.001" name="cantidad_requerida"
                               class="form-control" placeholder="Ej: 6.000 o 0.120"
                               value="{{ old('cantidad_requerida') }}"
                               data-rules="requerido|mayor_cero">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalIngredienteReceta')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Ingrediente</button>
                </div>
            </form>
        </div>
    </div>
</div>

@php
    $catalogoInsumosRetiroJs = $insumos->map(fn ($i) => [
        'id' => $i->id,
        'nombre' => $i->nombre,
        'unidad' => $i->unidad_medida,
        'stock' => (float) $i->stock_actual,
    ])->values();
@endphp
@push('scripts')
<script>
const INSUMOS_ALMACEN = @json($catalogoInsumosRetiroJs);
let contadorFilasRetiro = 0;

function cambiarTabProduccion(tab) {
    document.getElementById('panelOrdenes').style.display = tab === 'ordenes' ? 'block' : 'none';
    document.getElementById('panelRetiros').style.display = tab === 'retiros' ? 'block' : 'none';
    document.getElementById('panelRecetas').style.display = tab === 'recetas' ? 'block' : 'none';

    document.getElementById('btnTabOrdenes').classList.toggle('active', tab === 'ordenes');
    document.getElementById('btnTabRetiros').classList.toggle('active', tab === 'retiros');
    document.getElementById('btnTabRecetas').classList.toggle('active', tab === 'recetas');
}

function fijarMotivoRetiro(texto) {
    const input = document.getElementById('inputMotivoRetiro');
    input.value = texto;
    if (window.validarCampoIndividual) {
        window.validarCampoIndividual(input, true);
    }
}

function agregarFilaRetiroAlmacen() {
    const contenedor = document.getElementById('contenedorFilasRetiro');
    const idx = contadorFilasRetiro++;

    const opcionesHtml = INSUMOS_ALMACEN.map(ins =>
        `<option value="${ins.id}" data-stock="${ins.stock}" data-unidad="${ins.unidad}">
            ${ins.nombre} (Disponible: ${ins.stock.toFixed(2)} ${ins.unidad})
        </option>`
    ).join('');

    const fila = document.createElement('div');
    fila.className = 'multi-item-row';
    fila.dataset.retiroIdx = idx;
    fila.innerHTML = `
        <div style="display: grid; grid-template-columns: 1.7fr 1fr auto; gap: 12px; align-items: start;">
            <div class="form-group" style="margin-bottom: 6px;">
                <label>Insumo / Saco en Almacén</label>
                <select name="items[${idx}][insumo_id]" id="retiroInsumo_${idx}" class="form-control" onchange="actualizarInfoStockRetiro(${idx})">
                    ${opcionesHtml}
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 6px;">
                <label id="retiroLabelCant_${idx}">Cantidad a Sacar</label>
                <input type="number" step="0.001" name="items[${idx}][cantidad]" id="retiroCant_${idx}"
                       class="form-control" placeholder="Ej: 45 o 10"
                       data-label="Cantidad a Sacar" data-rules="requerido|mayor_cero|max_num:5000"
                       oninput="actualizarInfoStockRetiro(${idx})">
            </div>
            <div style="padding-top: 24px;">
                <button type="button" class="btn btn-outline btn-sm" title="Quitar fila" onclick="eliminarFilaRetiro(this)">✕</button>
            </div>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; padding-top: 4px; border-top: 1px dashed #eadfce;">
            <div style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                <span style="font-size: 11px; font-weight: 700; color: #7c6555;">Medidas rápidas:</span>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 11px;" onclick="fijarCantidadSaco(${idx}, 45)">1 Saco (45 kg)</button>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 11px;" onclick="fijarCantidadSaco(${idx}, 90)">2 Sacos (90 kg)</button>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 11px;" onclick="fijarCantidadSaco(${idx}, 22.5)">½ Saco (22.5 kg)</button>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 11px;" onclick="fijarCantidadSaco(${idx}, 20)">1 Bulto (20)</button>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 11px;" onclick="fijarCantidadSaco(${idx}, 30)">1 Cartón (30)</button>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 11px;" onclick="fijarCantidadSaco(${idx}, 5)">5</button>
                <button type="button" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 11px;" onclick="fijarCantidadSaco(${idx}, 10)">10</button>
            </div>
            <div id="retiroSaldoInfo_${idx}" style="font-size: 12px; font-weight: 700; color: #574133;"></div>
        </div>
    `;

    contenedor.appendChild(fila);
    if (window.inicializarValidacionesFormulario) {
        window.inicializarValidacionesFormulario(fila);
    }
    actualizarInfoStockRetiro(idx);
}

function fijarCantidadSaco(idx, cantidad) {
    const input = document.getElementById('retiroCant_' + idx);
    if (!input) return;
    input.value = cantidad;
    actualizarInfoStockRetiro(idx);
    if (window.validarCampoIndividual) {
        window.validarCampoIndividual(input, true);
    }
}

function actualizarInfoStockRetiro(idx) {
    const select = document.getElementById('retiroInsumo_' + idx);
    const input = document.getElementById('retiroCant_' + idx);
    const info = document.getElementById('retiroSaldoInfo_' + idx);
    const label = document.getElementById('retiroLabelCant_' + idx);
    if (!select || !input || !info) return;

    const opt = select.options[select.selectedIndex];
    const stockActual = parseFloat(opt?.dataset.stock || 0);
    const unidad = opt?.dataset.unidad || '';
    if (label) label.textContent = `Cantidad a Sacar (${unidad})`;

    const cant = parseFloat(input.value || 0);
    if (isNaN(cant) || cant <= 0) {
        info.innerHTML = `En almacén: <strong>${stockActual.toFixed(2)} ${unidad}</strong>`;
        info.style.color = '#574133';
        return;
    }

    const restante = stockActual - cant;
    if (restante < 0) {
        info.innerHTML = `⚠️ Supera existencia (Faltan ${Math.abs(restante).toFixed(2)} ${unidad})`;
        info.style.color = '#e11d48';
    } else {
        info.innerHTML = `Quedará en almacén: <strong style="color:#047857;">${restante.toFixed(2)} ${unidad}</strong>`;
        info.style.color = '#574133';
    }
}

function eliminarFilaRetiro(btn) {
    const filas = document.querySelectorAll('#contenedorFilasRetiro .multi-item-row');
    if (filas.length <= 1) {
        if (window.mostrarAlertaValidacion) {
            window.mostrarAlertaValidacion('Debe mantener al menos un insumo en la orden de retiro.');
        }
        return;
    }
    btn.closest('.multi-item-row').remove();
}

document.addEventListener('DOMContentLoaded', function () {
    agregarFilaRetiroAlmacen();
});
</script>
@endpush
@endsection

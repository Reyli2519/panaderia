@extends('layouts.app')

@section('titulo', 'Compras y Proveedores')
@section('encabezado', 'Compras y Directorio de Proveedores')

@section('contenido')
<!-- Barra Superior con Pestañas y Botones Modales -->
<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="filter-pills">
            <button type="button" id="tabBtnCompras" class="filter-pill active" onclick="cambiarTabCompras('compras')">
                Facturas de Compra
            </button>
            <button type="button" id="tabBtnProveedores" class="filter-pill" onclick="cambiarTabCompras('proveedores')">
                Directorio de Proveedores ({{ $proveedores->count() }})
            </button>
        </div>
    </div>
    <div class="page-toolbar-right">
        <button type="button" class="btn btn-outline" onclick="abrirModal('modalNuevoProveedor')">
            + Nuevo Proveedor
        </button>
        <button type="button" class="btn btn-primary" onclick="abrirModal('modalNuevaCompra')">
            + Registrar Compra (Múltiples Productos)
        </button>
    </div>
</div>

<!-- Panel 1: Historial de Compras -->
<div id="panelCompras">
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Factura</th>
                            <th>Fecha</th>
                            <th>Proveedor</th>
                            <th>Mercancía Recibida (Renglones)</th>
                            <th>Total ($)</th>
                            <th>Total (Bs.)</th>
                            <th>Registrado por</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($compras as $c)
                            <tr>
                                <td><strong>{{ $c->numero_factura }}</strong></td>
                                <td>{{ $c->fecha_compra->format('d/m/Y') }}</td>
                                <td><strong>{{ $c->proveedor?->razon_social }}</strong></td>
                                <td>
                                    @foreach($c->detalles as $d)
                                        <div style="margin-bottom: 3px;">
                                            <span class="badge badge-optimo" style="padding: 2px 7px; font-size: 11px;">
                                                +{{ number_format((float) $d->cantidad, 2) }}
                                            </span>
                                            <strong>{{ $d->nombre_item }}</strong>
                                            <span style="color: #7c6555; font-size: 12px;">
                                                (${{ number_format((float) $d->costo_unitario_usd, 2) }} c/u = ${{ number_format((float) $d->subtotal_usd, 2) }})
                                            </span>
                                        </div>
                                    @endforeach
                                </td>
                                <td><strong>${{ number_format((float) $c->total_usd, 2) }}</strong></td>
                                <td>Bs. {{ number_format((float) $c->total_bs, 2) }}</td>
                                <td>{{ $c->usuario?->nombre }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 24px; color: #7c6555;">
                                    No hay facturas de compra registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Panel 2: Directorio de Proveedores -->
<div id="panelProveedores" style="display: none;">
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>RIF</th>
                            <th>Razón Social</th>
                            <th>Contacto</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th>Dirección</th>
                            <th>Insumos Suministrados</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($proveedores as $prov)
                            <tr>
                                <td><strong>{{ $prov->rif }}</strong></td>
                                <td><strong>{{ $prov->razon_social }}</strong></td>
                                <td>{{ $prov->contacto_nombre ?? '—' }}</td>
                                <td>{{ $prov->telefono }}</td>
                                <td>{{ $prov->correo ?? '—' }}</td>
                                <td>{{ $prov->direccion }}</td>
                                <td>
                                    @if($prov->insumos->isNotEmpty())
                                        <div style="display: flex; flex-wrap: wrap; gap: 4px; max-width: 280px;">
                                            @foreach($prov->insumos as $insProv)
                                                <span class="badge badge-info" style="font-size: 11px; padding: 2px 8px;">
                                                    {{ $insProv->nombre }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="badge badge-info">0 insumos</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Registrar Factura de Compra con Múltiples Productos / Insumos -->
<div class="modal-backdrop" id="modalNuevaCompra">
    <div class="modal-box" style="max-width: 820px;">
        <div class="modal-header">
            <h3>Registrar Factura de Compra (Múltiples Productos / Insumos)</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalNuevaCompra')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('compras.store') }}" method="POST" id="formNuevaCompra" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalNuevaCompra">

                <div class="form-grid">
                    <div class="form-group">
                        <label>N° de Factura</label>
                        <input type="text" name="numero_factura" class="form-control"
                               placeholder="Ej: FAC-PROV-00210"
                               value="{{ old('numero_factura') }}"
                               data-rules="requerido|min_len:3">
                    </div>
                    <div class="form-group">
                        <label>Proveedor</label>
                        <select name="proveedor_id" class="form-control" data-rules="requerido">
                            <option value="">Seleccione un proveedor...</option>
                            @foreach($proveedores as $prov)
                                <option value="{{ $prov->id }}" {{ old('proveedor_id') == $prov->id ? 'selected' : '' }}>
                                    {{ $prov->rif }} — {{ $prov->razon_social }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fecha de Factura</label>
                        <input type="date" name="fecha_compra" class="form-control"
                               value="{{ old('fecha_compra', date('Y-m-d')) }}"
                               data-rules="requerido|fecha_no_futura">
                    </div>
                </div>

                <!-- Contenedor Dinámico de Múltiples Renglones -->
                <div class="multi-items-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <div>
                            <strong style="font-size: 13.5px; color: #1f140e;">Productos e Insumos Recibidos en esta Factura</strong>
                            <div style="font-size: 11.5px; color: #7c6555;">Puede agregar todos los insumos o productos que vinieron en la misma factura del proveedor.</div>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="agregarRenglonCompra()">
                            + Agregar Otro Producto / Insumo
                        </button>
                    </div>

                    <div id="contenedorRenglonesCompra"></div>

                    <div style="display: flex; justify-content: flex-end; gap: 24px; align-items: center; padding-top: 10px; border-top: 1px dashed #d6c5b0; margin-top: 6px;">
                        <div style="font-size: 13.5px; color: #574133; font-weight: 700;">
                            Total Factura ($): <strong id="compraTotalUsd" style="font-size: 16px; color: #1f140e;">$0.00</strong>
                        </div>
                        <div style="font-size: 14px; color: #b45309; font-weight: 800;">
                            Total en Bolívares: <span id="compraTotalBs">Bs. 0.00</span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Observaciones de Recepción</label>
                    <input type="text" name="observaciones" class="form-control"
                           placeholder="Opcional: N° de guía, estado de los sacos o condición de entrega"
                           value="{{ old('observaciones') }}">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalNuevaCompra')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Factura y Sumar al Inventario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Nuevo Proveedor con Asociación de Múltiples Insumos -->
<div class="modal-backdrop" id="modalNuevoProveedor">
    <div class="modal-box" style="max-width: 680px;">
        <div class="modal-header">
            <h3>Registrar Nuevo Proveedor</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalNuevoProveedor')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('proveedores.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalNuevoProveedor">

                <div class="form-grid">
                    <div class="form-group">
                        <label>RIF del Proveedor</label>
                        <input type="text" name="rif" class="form-control"
                               placeholder="Ej: J-31245789-0"
                               value="{{ old('rif') }}"
                               data-rules="requerido|rif">
                    </div>
                    <div class="form-group">
                        <label>Razón Social / Empresa</label>
                        <input type="text" name="razon_social" class="form-control"
                               placeholder="Ej: Molinos Nacionales, C.A."
                               value="{{ old('razon_social') }}"
                               data-rules="requerido|min_len:3">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Teléfono de Contacto</label>
                        <input type="text" name="telefono" class="form-control"
                               placeholder="Ej: 0414-1234567 o 0241-8551234"
                               value="{{ old('telefono') }}"
                               data-rules="requerido|telefono">
                    </div>
                    <div class="form-group">
                        <label>Correo Electrónico</label>
                        <input type="text" name="correo" class="form-control"
                               placeholder="Ej: ventas@proveedor.com (Opcional)"
                               value="{{ old('correo') }}"
                               data-rules="email">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Persona de Contacto</label>
                        <input type="text" name="contacto_nombre" class="form-control"
                               placeholder="Ej: Carlos Mendoza (Opcional)"
                               value="{{ old('contacto_nombre') }}"
                               data-rules="solo_letras|min_len:3">
                    </div>
                    <div class="form-group">
                        <label>Dirección Fiscal</label>
                        <input type="text" name="direccion" class="form-control"
                               placeholder="Ej: Zona Industrial Municipal Norte, Valencia"
                               value="{{ old('direccion') }}"
                               data-rules="requerido|min_len:5">
                    </div>
                </div>

                <div class="form-group">
                    <label>Asignar Múltiples Insumos que Suministra este Proveedor (Opcional)</label>
                    <div style="font-size: 11.5px; color: #7c6555; margin-bottom: 6px;">
                        Marque todos los insumos o materias primas que distribuye este proveedor para asociarlos de una sola vez:
                    </div>
                    <div class="insumos-check-grid">
                        @foreach($insumos as $ins)
                            <label class="insumo-check-item">
                                <input type="checkbox" name="insumos_ids[]" value="{{ $ins->id }}">
                                <span>{{ $ins->nombre }} <small style="color:#7c6555;">({{ $ins->unidad_medida }})</small></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalNuevoProveedor')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Proveedor</button>
                </div>
            </form>
        </div>
    </div>
</div>

@php
    $catalogoInsumosJs = $insumos->map(fn ($i) => [
        'id' => $i->id,
        'nombre' => $i->nombre,
        'unidad' => $i->unidad_medida,
        'costo' => (float) $i->costo_usd,
    ])->values();

    $catalogoProductosReventaJs = $productosReventa->map(fn ($p) => [
        'id' => $p->id,
        'nombre' => $p->nombre,
        'unidad' => $p->unidad_medida,
        'costo' => round((float) $p->precio_usd * 0.7, 2),
    ])->values();
@endphp
@push('scripts')
<script>
const TASA_BCV_COMPRAS = {{ (float) $tasaBcv }};
const CATALOGO_INSUMOS = @json($catalogoInsumosJs);
const CATALOGO_PRODUCTOS_REVENTA = @json($catalogoProductosReventaJs);

let contadorFilasCompra = 0;

function cambiarTabCompras(tab) {
    const esCompras = tab === 'compras';
    document.getElementById('panelCompras').style.display = esCompras ? 'block' : 'none';
    document.getElementById('panelProveedores').style.display = esCompras ? 'none' : 'block';
    document.getElementById('tabBtnCompras').classList.toggle('active', esCompras);
    document.getElementById('tabBtnProveedores').classList.toggle('active', !esCompras);
}

function construirOpcionesItems(tipo) {
    const lista = tipo === 'insumo' ? CATALOGO_INSUMOS : CATALOGO_PRODUCTOS_REVENTA;
    return lista.map(item =>
        `<option value="${item.id}" data-costo="${item.costo.toFixed(2)}">${item.nombre} (${item.unidad} — Ref: $${item.costo.toFixed(2)})</option>`
    ).join('');
}

function agregarRenglonCompra() {
    const contenedor = document.getElementById('contenedorRenglonesCompra');
    const idx = contadorFilasCompra++;

    const costoInicial = CATALOGO_INSUMOS.length > 0 ? CATALOGO_INSUMOS[0].costo.toFixed(2) : '';

    const fila = document.createElement('div');
    fila.className = 'multi-item-row';
    fila.dataset.rowIdx = idx;
    fila.innerHTML = `
        <div style="display: grid; grid-template-columns: 1.1fr 1.8fr 0.9fr 0.9fr 1.1fr auto; gap: 10px; align-items: start;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Tipo</label>
                <select name="items[${idx}][tipo_item]" class="form-control select-tipo-compra" onchange="actualizarCatalogoFila(${idx}, this.value)">
                    <option value="insumo">Materia Prima</option>
                    <option value="producto">Prod. Reventa</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Producto / Insumo</label>
                <select name="items[${idx}][item_id]" id="itemSelect_${idx}" class="form-control" onchange="sugerirCostoFila(${idx})">
                    ${construirOpcionesItems('insumo')}
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Cantidad</label>
                <input type="number" step="0.001" name="items[${idx}][cantidad]" id="itemCant_${idx}"
                       class="form-control" placeholder="Ej: 10"
                       data-label="Cantidad" data-rules="requerido|mayor_cero|max_num:5000"
                       oninput="recalcularTotalesCompra()">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Costo Unit. ($)</label>
                <input type="number" step="0.01" name="items[${idx}][costo_unitario_usd]" id="itemCosto_${idx}"
                       class="form-control" placeholder="Ej: ${costoInicial}" value="${costoInicial}"
                       data-label="Costo Unitario ($)" data-rules="requerido|mayor_cero|max_num:500"
                       oninput="recalcularTotalesCompra()">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Vencimiento Lote</label>
                <input type="date" name="items[${idx}][fecha_vencimiento_lote]"
                       class="form-control" data-label="Vencimiento" data-rules="fecha_futura">
            </div>
            <div style="padding-top: 24px;">
                <button type="button" class="btn btn-outline btn-sm" title="Quitar renglón" onclick="eliminarRenglonCompra(this)">✕</button>
            </div>
        </div>
    `;

    contenedor.appendChild(fila);
    if (window.inicializarValidacionesFormulario) {
        window.inicializarValidacionesFormulario(fila);
    }
    recalcularTotalesCompra();
}

function actualizarCatalogoFila(idx, tipo) {
    const select = document.getElementById('itemSelect_' + idx);
    if (!select) return;
    select.innerHTML = construirOpcionesItems(tipo);
    sugerirCostoFila(idx);
}

function sugerirCostoFila(idx) {
    const select = document.getElementById('itemSelect_' + idx);
    const inputCosto = document.getElementById('itemCosto_' + idx);
    if (!select || !inputCosto) return;
    const opt = select.options[select.selectedIndex];
    if (opt && opt.dataset.costo) {
        inputCosto.value = opt.dataset.costo;
        recalcularTotalesCompra();
    }
}

function eliminarRenglonCompra(btn) {
    const filas = document.querySelectorAll('#contenedorRenglonesCompra .multi-item-row');
    if (filas.length <= 1) {
        if (window.mostrarAlertaValidacion) {
            window.mostrarAlertaValidacion('La factura de compra debe tener al menos un producto o insumo.');
        }
        return;
    }
    btn.closest('.multi-item-row').remove();
    recalcularTotalesCompra();
}

function recalcularTotalesCompra() {
    let totalUsd = 0;
    document.querySelectorAll('#contenedorRenglonesCompra .multi-item-row').forEach(fila => {
        const idx = fila.dataset.rowIdx;
        const cant = parseFloat(document.getElementById('itemCant_' + idx)?.value || 0);
        const costo = parseFloat(document.getElementById('itemCosto_' + idx)?.value || 0);
        if (!isNaN(cant) && !isNaN(costo) && cant > 0 && costo > 0) {
            totalUsd += cant * costo;
        }
    });
    const totalBs = totalUsd * TASA_BCV_COMPRAS;
    document.getElementById('compraTotalUsd').textContent = '$' + totalUsd.toFixed(2);
    document.getElementById('compraTotalBs').textContent = 'Bs. ' + totalBs.toFixed(2);
}

document.addEventListener('DOMContentLoaded', function () {
    agregarRenglonCompra();
});
</script>
@endpush
@endsection

@extends('layouts.app')

@section('titulo', 'Productos y Mermas')
@section('encabezado', 'Catálogo de Productos Terminados y Control de Mermas')

@section('contenido')
<!-- Barra de Filtros y Acciones -->
<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="filter-pills">
            <a href="{{ route('productos.index') }}" class="filter-pill {{ !request('categoria') ? 'active' : '' }}">Todos</a>
            <a href="{{ route('productos.index', ['categoria' => 'Panadería']) }}" class="filter-pill {{ request('categoria') === 'Panadería' ? 'active' : '' }}">Panadería</a>
            <a href="{{ route('productos.index', ['categoria' => 'Pastelería']) }}" class="filter-pill {{ request('categoria') === 'Pastelería' ? 'active' : '' }}">Pastelería</a>
            <a href="{{ route('productos.index', ['categoria' => 'Charcutería']) }}" class="filter-pill {{ request('categoria') === 'Charcutería' ? 'active' : '' }}">Charcutería</a>
            <a href="{{ route('productos.index', ['categoria' => 'Bebidas y Víveres']) }}" class="filter-pill {{ request('categoria') === 'Bebidas y Víveres' ? 'active' : '' }}">Bebidas</a>
        </div>

        <form action="{{ route('productos.index') }}" method="GET" style="display: flex; gap: 8px;" novalidate>
            @if(request('categoria'))
                <input type="hidden" name="categoria" value="{{ request('categoria') }}">
            @endif
            <input type="text" name="buscar" class="form-control" style="width: 220px;"
                   placeholder="Buscar producto o código..." value="{{ request('buscar') }}">
            @if(request()->hasAny(['buscar', 'categoria']))
                <a href="{{ route('productos.index') }}" class="btn btn-outline">Limpiar</a>
            @endif
        </form>
    </div>

    @if(in_array(auth()->user()->rol, ['administrador', 'panadero']))
        <div class="page-toolbar-right">
            <button type="button" class="btn btn-outline" onclick="abrirModal('modalRegistrarMerma')">
                Registrar Merma
            </button>
            @if(auth()->user()->rol === 'administrador')
                <button type="button" class="btn btn-primary" onclick="abrirModal('modalNuevoProducto')">
                    + Nuevo Producto
                </button>
            @endif
        </div>
    @endif
</div>

<!-- Catálogo de Productos -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Origen</th>
                        <th>Precio ($)</th>
                        <th>Precio (Bs.)</th>
                        <th>Existencia</th>
                        <th>Mínimo</th>
                        <th>Estado</th>
                        @if(auth()->user()->rol === 'administrador')
                            <th></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($productos as $prod)
                        <tr>
                            <td><strong>{{ $prod->codigo }}</strong></td>
                            <td><strong>{{ $prod->nombre }}</strong></td>
                            <td>{{ $prod->categoria }}</td>
                            <td>
                                @if($prod->es_elaborado)
                                    <span class="badge badge-info">Elaborado ({{ $prod->tamano_tanda_base }}/tanda)</span>
                                @else
                                    <span class="badge badge-info">Comercialización</span>
                                @endif
                            </td>
                            <td><strong>${{ number_format((float) $prod->precio_usd, 2) }}</strong></td>
                            <td>Bs. {{ number_format($prod->precioBs($tasaBcv), 2) }}</td>
                            <td>
                                <strong>
                                    {{ number_format((float) $prod->stock_actual, $prod->unidad_medida === 'kg' ? 3 : 0) }}
                                    {{ $prod->unidad_medida }}
                                </strong>
                            </td>
                            <td>
                                {{ number_format((float) $prod->stock_minimo, $prod->unidad_medida === 'kg' ? 3 : 0) }}
                                {{ $prod->unidad_medida }}
                            </td>
                            <td>
                                @if((float) $prod->stock_actual <= (float) $prod->stock_minimo)
                                    <span class="badge badge-critico">Crítico</span>
                                @else
                                    <span class="badge badge-optimo">Óptimo</span>
                                @endif
                            </td>
                            @if(auth()->user()->rol === 'administrador')
                                <td style="text-align: right;">
                                    <button type="button" class="btn btn-outline btn-sm"
                                            onclick='abrirModalEditarProducto(@json($prod))'>
                                        Editar
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Historial de Mermas -->
@if($historialMermas->isNotEmpty())
<div class="card">
    <div class="card-header">
        <h3>Bajas por Merma Recientes</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Referencia</th>
                        <th>Ítem</th>
                        <th>Cantidad</th>
                        <th>Motivo</th>
                        <th>Responsable</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($historialMermas->take(6) as $merma)
                        <tr>
                            <td>{{ $merma->fecha->format('d/m/Y h:i A') }}</td>
                            <td><strong>{{ $merma->referencia }}</strong></td>
                            <td><strong>{{ $merma->nombre_item }}</strong></td>
                            <td><span class="badge badge-critico">-{{ number_format((float) $merma->cantidad, 2) }} {{ $merma->unidad_medida }}</span></td>
                            <td>{{ $merma->observacion }}</td>
                            <td>{{ $merma->usuario?->nombre }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@if(in_array(auth()->user()->rol, ['administrador', 'panadero']))
<!-- Modal: Registrar Merma -->
<div class="modal-backdrop" id="modalRegistrarMerma">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Registrar Baja por Merma</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalRegistrarMerma')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('productos.mermas.store') }}" method="POST" novalidate
                  data-swal-title="¿Confirmar baja por merma?"
                  data-swal-confirm="La cantidad indicada será descontada del inventario y auditada en el Kardex y Bitácora."
                  data-swal-icon="warning"
                  data-swal-btn="Sí, registrar baja"
                  data-swal-color="#e11d48"
                  data-swal-danger="true">
                @csrf
                <input type="hidden" name="_modal_id" value="modalRegistrarMerma">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Tipo de Ítem</label>
                        <select name="tipo_item" id="merma_tipo_item" class="form-control" onchange="cambiarListaMerma()" data-rules="requerido">
                            <option value="producto">Producto Terminado</option>
                            <option value="insumo">Insumo de Almacén</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ítem Afectado</label>
                        <select name="item_id" id="merma_item_id" class="form-control" data-rules="requerido">
                            @foreach($productos as $p)
                                <option value="{{ $p->id }}" data-tipo="producto">
                                    {{ $p->nombre }} (Existencia: {{ $p->stock_actual }} {{ $p->unidad_medida }})
                                </option>
                            @endforeach
                            @foreach($insumos as $i)
                                <option value="{{ $i->id }}" data-tipo="insumo" style="display: none;">
                                    {{ $i->nombre }} (Existencia: {{ $i->stock_actual }} {{ $i->unidad_medida }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Cantidad a Descontar</label>
                        <input type="number" step="0.001" name="cantidad" class="form-control"
                               placeholder="Ej: 2 o 0.250" value="{{ old('cantidad') }}"
                               data-rules="requerido|mayor_cero|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Justificación</label>
                        <input type="text" name="motivo" class="form-control"
                               placeholder="Ej: Deterioro o caducidad" value="{{ old('motivo') }}"
                               data-rules="requerido|min_len:4">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalRegistrarMerma')">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Confirmar Baja</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Nuevo Producto -->
<div class="modal-backdrop" id="modalNuevoProducto">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Nuevo Producto</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalNuevoProducto')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('productos.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalNuevoProducto">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Código</label>
                        <input type="text" name="codigo" class="form-control"
                               placeholder="Ej: PROD-009" value="{{ old('codigo') }}"
                               data-rules="requerido|codigo">
                    </div>
                    <div class="form-group">
                        <label>Nombre</label>
                        <input type="text" name="nombre" class="form-control"
                               placeholder="Ej: Golfeado con Queso" value="{{ old('nombre') }}"
                               data-rules="requerido|min_len:3">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Categoría</label>
                        <select name="categoria" class="form-control" data-rules="requerido">
                            <option value="Panadería">Panadería</option>
                            <option value="Pastelería">Pastelería</option>
                            <option value="Charcutería">Charcutería</option>
                            <option value="Bebidas y Víveres">Bebidas y Víveres</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Precio de Venta ($)</label>
                        <input type="number" step="0.01" name="precio_usd" class="form-control"
                               placeholder="Ej: 1.20" value="{{ old('precio_usd') }}"
                               data-rules="requerido|mayor_cero|max_num:500">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Existencia Inicial</label>
                        <input type="number" step="0.001" name="stock_actual" class="form-control"
                               placeholder="Ej: 20" value="{{ old('stock_actual') }}"
                               data-rules="requerido|no_negativo|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Cantidad Mínima</label>
                        <input type="number" step="0.001" name="stock_minimo" class="form-control"
                               placeholder="Ej: 10" value="{{ old('stock_minimo') }}"
                               data-rules="requerido|no_negativo|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Unidad</label>
                        <select name="unidad_medida" class="form-control" data-rules="requerido">
                            <option value="und">Unidades (und)</option>
                            <option value="kg">Kilogramos (kg)</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Tipo de Producto</label>
                        <select name="es_elaborado" class="form-control">
                            <option value="1">Elaborado en Horno</option>
                            <option value="0">Comercialización Directa</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Unidades por Tanda</label>
                        <input type="number" name="tamano_tanda_base" class="form-control"
                               placeholder="Ej: 30" value="{{ old('tamano_tanda_base') }}"
                               data-rules="requerido|mayor_cero">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalNuevoProducto')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Producto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Editar Producto -->
<div class="modal-backdrop" id="modalEditarProducto">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Editar Producto</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalEditarProducto')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formEditarProducto" method="POST" novalidate>
                @csrf
                @method('PUT')

                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombre del Producto</label>
                        <input type="text" name="nombre" id="edit_prod_nombre" class="form-control"
                               data-rules="requerido|min_len:3">
                    </div>
                    <div class="form-group">
                        <label>Categoría</label>
                        <select name="categoria" id="edit_prod_categoria" class="form-control" data-rules="requerido">
                            <option value="Panadería">Panadería</option>
                            <option value="Pastelería">Pastelería</option>
                            <option value="Charcutería">Charcutería</option>
                            <option value="Bebidas y Víveres">Bebidas y Víveres</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Precio de Venta ($)</label>
                        <input type="number" step="0.01" name="precio_usd" id="edit_prod_precio" class="form-control"
                               data-rules="requerido|mayor_cero|max_num:500">
                    </div>
                    <div class="form-group">
                        <label>Cantidad Mínima</label>
                        <input type="number" step="0.001" name="stock_minimo" id="edit_prod_minimo" class="form-control"
                               data-rules="requerido|no_negativo|max_num:5000">
                    </div>
                    <div class="form-group">
                        <label>Unidades por Tanda</label>
                        <input type="number" name="tamano_tanda_base" id="edit_prod_tanda" class="form-control"
                               data-rules="requerido|mayor_cero|max_num:5000">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalEditarProducto')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Actualizar Producto</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
function cambiarListaMerma() {
    const tipo = document.getElementById('merma_tipo_item').value;
    const select = document.getElementById('merma_item_id');
    let primeraVisible = null;

    Array.from(select.options).forEach(opt => {
        if (opt.getAttribute('data-tipo') === tipo) {
            opt.style.display = '';
            if (!primeraVisible) primeraVisible = opt.value;
        } else {
            opt.style.display = 'none';
        }
    });

    if (primeraVisible) select.value = primeraVisible;
}

function abrirModalEditarProducto(prod) {
    document.getElementById('formEditarProducto').action = '/productos/' + prod.id;
    document.getElementById('edit_prod_nombre').value = prod.nombre;
    document.getElementById('edit_prod_categoria').value = prod.categoria;
    document.getElementById('edit_prod_precio').value = prod.precio_usd;
    document.getElementById('edit_prod_minimo').value = prod.stock_minimo;
    document.getElementById('edit_prod_tanda').value = prod.tamano_tanda_base;
    abrirModal('modalEditarProducto');
}
</script>
@endpush
@endsection

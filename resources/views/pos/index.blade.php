@extends('layouts.app')

@section('titulo', 'Punto de Venta')
@section('encabezado', 'Punto de Venta (POS)')

@section('contenido')
<!-- Barra de Búsqueda, Filtros de Categoría y Facturas Recientes -->
<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="filter-pills">
            <button type="button" class="filter-pill active" onclick="filtrarCategoriaPos('', this)">Todos</button>
            <button type="button" class="filter-pill" onclick="filtrarCategoriaPos('panadería', this)">Panadería</button>
            <button type="button" class="filter-pill" onclick="filtrarCategoriaPos('pastelería', this)">Pastelería</button>
            <button type="button" class="filter-pill" onclick="filtrarCategoriaPos('charcutería', this)">Charcutería</button>
            <button type="button" class="filter-pill" onclick="filtrarCategoriaPos('bebidas', this)">Bebidas</button>
        </div>
        <input type="text" id="buscadorPos" class="form-control" style="width: 230px;"
               placeholder="Buscar producto o código..." oninput="filtrarCatalogoPos()">
    </div>
    <div class="page-toolbar-right">
        <button type="button" class="btn btn-outline" onclick="abrirModal('modalClientesFrecuentes')">
            👥 Clientes Frecuentes ({{ $clientesFrecuentes->count() }})
        </button>
        <button type="button" class="btn btn-outline" onclick="abrirModal('modalHistorialVentas')">
            Facturas Recientes ({{ $ventasRecientes->count() }})
        </button>
        <a href="{{ route('reportes.pdf', 'cierre-caja') }}" target="_blank" class="btn btn-outline">
            Cierre de Caja PDF
        </a>
    </div>
</div>

<div class="grid-pos">
    <!-- Catálogo de Productos -->
    <div>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(195px, 1fr)); gap: 14px;" id="gridProductosPos">
            @foreach($productos as $prod)
                <div class="item-pos-card"
                     data-categoria="{{ mb_strtolower($prod->categoria) }}"
                     data-nombre="{{ mb_strtolower($prod->nombre.' '.$prod->categoria.' '.$prod->codigo) }}">
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 11px; color: #7c6555; font-weight: 700;">
                            <span>{{ $prod->codigo }}</span>
                            <span>{{ $prod->categoria }}</span>
                        </div>
                        <strong style="display: block; font-size: 14.5px; color: #1f140e; margin: 6px 0 8px;">{{ $prod->nombre }}</strong>
                        <div style="font-size: 18px; font-weight: 800; color: #d97706;">
                            ${{ number_format((float) $prod->precio_usd, 2) }}
                            <span style="font-size: 11.5px; color: #7c6555; font-weight: 600;">
                                / {{ $prod->unidad_medida }}
                            </span>
                            <span style="font-size: 12px; color: #574133; font-weight: 600; display: block;">
                                Bs. {{ number_format($prod->precioBs($tasaBcv), 2) }}
                            </span>
                        </div>
                        <div style="font-size: 12px; color: #574133; margin-top: 8px;">
                            Existencia: <strong>{{ number_format((float) $prod->stock_actual, $prod->unidad_medida === 'kg' ? 3 : 0) }} {{ $prod->unidad_medida }}</strong>
                        </div>
                    </div>

                    <div style="margin-top: 12px;">
                        @if((float) $prod->stock_actual > 0)
                            @if($prod->unidad_medida === 'kg')
                                <button type="button" class="btn btn-primary btn-sm" style="width: 100%;"
                                        onclick="abrirModalPesaje({{ $prod->id }}, '{{ addslashes($prod->nombre) }}', {{ (float) $prod->precio_usd }}, {{ (float) $prod->stock_actual }})">
                                    ⚖️ Indicar Peso (g / kg)
                                </button>
                            @else
                                <button type="button" class="btn btn-primary btn-sm" style="width: 100%;"
                                        onclick="agregarAlCarrito({{ $prod->id }}, '{{ addslashes($prod->nombre) }}', {{ (float) $prod->precio_usd }}, {{ (float) $prod->stock_actual }}, '{{ $prod->unidad_medida }}', 1)">
                                    + Agregar
                                </button>
                            @endif
                        @else
                            <button type="button" class="btn btn-outline btn-sm" style="width: 100%;" disabled>
                                Sin Existencia
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Panel de Facturación -->
    <div class="card" style="position: sticky; top: 80px;">
        <div class="card-header">
            <h3>Orden de Venta</h3>
            <span class="badge badge-info">Tasa BCV: Bs. {{ number_format($tasaBcv, 2) }}</span>
        </div>
        <div class="card-body">
            <form action="{{ route('pos.facturar') }}" method="POST" id="formFacturarPos" novalidate>
                @csrf
                <div class="pos-form-grid">
                    <div class="form-group">
                        <label>Cédula / RIF <span style="color:#e11d48;">*</span></label>
                        <input type="text" name="cliente_cedula" id="posClienteCedula" list="datalistClientesPos" class="form-control"
                               placeholder="Ej: V-12345678"
                               value="{{ old('cliente_cedula') }}"
                               data-label="Cédula / RIF del Cliente"
                               data-rules="requerido|cedula_rif"
                               oninput="autocompletarClientePos(this.value)">
                        <datalist id="datalistClientesPos">
                            @foreach($clientesFrecuentes as $cf)
                                <option value="{{ $cf->cedula }}">{{ $cf->nombre }} ({{ $cf->cantidad_compras }} compras)</option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label>Cliente <span style="color:#e11d48;">*</span></label>
                        <input type="text" name="cliente_nombre" id="posClienteNombre" class="form-control"
                               placeholder="Nombre y Apellido"
                               value="{{ old('cliente_nombre') }}"
                               data-label="Nombre del Cliente"
                               data-rules="requerido|solo_letras|min_len:3">
                    </div>
                </div>

                <div class="pos-form-grid">
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="text" name="cliente_telefono" id="posClienteTelefono" class="form-control"
                               placeholder="0414-1234567 (Opc.)"
                               value="{{ old('cliente_telefono') }}"
                               data-rules="telefono">
                    </div>
                    <div class="form-group">
                        <label>Método de Pago</label>
                        <select name="metodo_pago" id="posMetodoPago" class="form-control" data-rules="requerido" onchange="alCambiarMetodoPagoPos()">
                            <option value="Pago Móvil" {{ old('metodo_pago') === 'Pago Móvil' ? 'selected' : '' }}>Pago Móvil (Bs.)</option>
                            <option value="Punto de Venta" {{ old('metodo_pago') === 'Punto de Venta' ? 'selected' : '' }}>Punto de Venta (Bs.)</option>
                            <option value="Efectivo USD" {{ old('metodo_pago') === 'Efectivo USD' ? 'selected' : '' }}>Efectivo Divisas ($)</option>
                            <option value="Efectivo Bs." {{ old('metodo_pago') === 'Efectivo Bs.' ? 'selected' : '' }}>Efectivo Bolívares (Bs.)</option>
                            <option value="Biopago" {{ old('metodo_pago') === 'Biopago' ? 'selected' : '' }}>Biopago</option>
                            <option value="Pago Mixto" {{ old('metodo_pago') === 'Pago Mixto' ? 'selected' : '' }}>Pago Mixto (Efectivo + Digital)</option>
                        </select>
                    </div>
                </div>

                <!-- Desglose Especial cuando se selecciona Pago Mixto (Parte Efectivo + Parte Digital) -->
                <div id="panelPagoMixtoPos" class="mixto-box" style="display: none;">
                    <div style="font-size: 12px; font-weight: 800; color: #92400e; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <span>🔀 Desglose de Pago Mixto</span>
                        <span style="font-size: 11px; font-weight: 600; color: #7c6555;">Efectivo + Digital</span>
                    </div>
                    <div class="pos-form-grid" style="margin-bottom: 8px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Parte en Efectivo</label>
                            <select name="mixto_tipo_efectivo" id="mixtoTipoEfectivo" class="form-control" onchange="recalcularPagoMixtoPos()">
                                <option value="usd" {{ old('mixto_tipo_efectivo') === 'usd' ? 'selected' : '' }}>Efectivo Divisas ($)</option>
                                <option value="bs" {{ old('mixto_tipo_efectivo') === 'bs' ? 'selected' : '' }}>Efectivo Bolívares (Bs.)</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label id="labelMixtoMontoEfectivo">Monto Efectivo ($)</label>
                            <input type="number" step="0.01" min="0" name="mixto_monto_efectivo" id="mixtoMontoEfectivo" class="form-control"
                                   placeholder="Ej: 5.00" value="{{ old('mixto_monto_efectivo') }}"
                                   data-label="Monto en Efectivo (Pago Mixto)"
                                   oninput="recalcularPagoMixtoPos()">
                        </div>
                    </div>
                    <div class="pos-form-grid" style="margin-bottom: 8px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Parte Digital</label>
                            <select name="mixto_tipo_digital" id="mixtoTipoDigital" class="form-control" onchange="recalcularPagoMixtoPos()">
                                <option value="Pago Móvil" {{ old('mixto_tipo_digital') === 'Pago Móvil' ? 'selected' : '' }}>Pago Móvil (Bs.)</option>
                                <option value="Punto de Venta" {{ old('mixto_tipo_digital') === 'Punto de Venta' ? 'selected' : '' }}>Punto de Venta (Bs.)</option>
                                <option value="Biopago" {{ old('mixto_tipo_digital') === 'Biopago' ? 'selected' : '' }}>Biopago</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Monto Digital a Cobrar</label>
                            <div class="mixto-summary" id="mixtoRestanteDigital">$0.00 / Bs. 0.00</div>
                        </div>
                    </div>
                    <div id="mixtoAvisoError" style="display: none; font-size: 11.5px; color: #be123c; font-weight: 700; margin-top: 4px;"></div>
                </div>

                <div class="form-group" id="grupoReferenciaPos">
                    <label id="labelReferenciaPos">Referencia Bancaria (Solo Números)</label>
                    <input type="text" inputmode="numeric" name="referencia_pago" id="posReferenciaPago" class="form-control"
                           placeholder="Obligatorio: 4 a 12 dígitos"
                           value="{{ old('referencia_pago') }}"
                           data-label="Referencia Bancaria"
                           data-rules="referencia_numerica">
                </div>

                <div style="margin: 8px 0 14px; border: 1px solid #eadfce; border-radius: 10px; overflow: hidden;">
                    <table class="table" id="tablaCarritoPos">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th style="width: 110px;">Cant. / Peso</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoCarritoPos">
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 20px; color: #7c6555;">
                                    Seleccione productos del catálogo
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; color: #574133; margin-bottom: 4px;">
                        <span>Base Imponible (Subtotal):</span>
                        <span id="posSubtotalUsd" style="font-weight: 700;">$0.00 (Bs. 0.00)</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 13px; color: #574133; padding-bottom: 8px; margin-bottom: 8px; border-bottom: 1px dashed #f59e0b;">
                        <span id="posEtiquetaIva">IVA (16%):</span>
                        <span id="posIvaUsd" style="font-weight: 700; color: #b45309;">$0.00 (Bs. 0.00)</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 14.5px; color: #1f140e; font-weight: 800;">
                        <span>Total a Pagar ($):</span>
                        <span id="posTotalUsd">$0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 20px; font-weight: 800; color: #b45309; margin-top: 4px;">
                        <span>Total Bolívares:</span>
                        <span id="posTotalBs">Bs. 0.00</span>
                    </div>
                </div>

                <!-- Calculadora Avanzada Multimoneda de Vuelto (Divisas $, Bolívares Bs. y Mixto) -->
                <div class="calc-box" id="cajaCalculadoraPos">
                    <div class="calc-header">
                        <span style="font-size: 12.5px; font-weight: 800; color: #574133;">💵 Calculadora de Vuelto</span>
                        <div class="calc-tabs">
                            <button type="button" class="calc-tab active" data-modo="usd" onclick="cambiarModoCalc('usd')">Divisas ($)</button>
                            <button type="button" class="calc-tab" data-modo="bs" onclick="cambiarModoCalc('bs')">Bolívares (Bs.)</button>
                            <button type="button" class="calc-tab" data-modo="mixto" onclick="cambiarModoCalc('mixto')">Mixto ($ + Bs.)</button>
                        </div>
                    </div>

                    <!-- Modo Divisas ($) -->
                    <div id="calcPanelUsd">
                        <div class="calc-quick-row">
                            <button type="button" class="calc-chip calc-chip-exact" onclick="fijarPagoExactoPos('usd')">Exacto</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('usd', 1)">+$1</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('usd', 5)">+$5</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('usd', 10)">+$10</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('usd', 20)">+$20</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('usd', 50)">+$50</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('usd', 100)">+$100</button>
                            <button type="button" class="calc-chip calc-chip-clear" onclick="limpiarCalculadoraPos()" title="Limpiar">✕</button>
                        </div>
                        <div class="calc-input-row">
                            <div class="calc-input-wrap">
                                <span class="calc-prefix">$</span>
                                <input type="number" step="0.01" min="0" id="inputRecibidoUsd" class="form-control"
                                       placeholder="Monto recibido en $" oninput="calcularVueltoPos()">
                            </div>
                        </div>
                    </div>

                    <!-- Modo Bolívares (Bs.) -->
                    <div id="calcPanelBs" style="display: none;">
                        <div class="calc-quick-row">
                            <button type="button" class="calc-chip calc-chip-exact" onclick="fijarPagoExactoPos('bs')">Exacto</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('bs', 500)">+500</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('bs', 1000)">+1.000</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('bs', 2000)">+2.000</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('bs', 5000)">+5.000</button>
                            <button type="button" class="calc-chip" onclick="sumarBilletePos('bs', 10000)">+10.000</button>
                            <button type="button" class="calc-chip calc-chip-clear" onclick="limpiarCalculadoraPos()" title="Limpiar">✕</button>
                        </div>
                        <div class="calc-input-row">
                            <div class="calc-input-wrap">
                                <span class="calc-prefix">Bs.</span>
                                <input type="number" step="0.01" min="0" id="inputRecibidoBs" class="form-control"
                                       placeholder="Monto recibido en Bs." oninput="calcularVueltoPos()">
                            </div>
                        </div>
                    </div>

                    <!-- Modo Mixto ($ + Bs.) -->
                    <div id="calcPanelMixto" style="display: none;">
                        <div class="calc-quick-row" style="margin-bottom: 8px;">
                            <button type="button" class="calc-chip calc-chip-exact" onclick="completarRestoEnBs()">Completar resto en Bs.</button>
                            <button type="button" class="calc-chip calc-chip-clear" onclick="limpiarCalculadoraPos()">Limpiar</button>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                            <div class="calc-input-wrap">
                                <span class="calc-prefix">$</span>
                                <input type="number" step="0.01" min="0" id="inputMixtoUsd" class="form-control"
                                       placeholder="Divisas ($)" oninput="calcularVueltoPos()">
                            </div>
                            <div class="calc-input-wrap">
                                <span class="calc-prefix">Bs.</span>
                                <input type="number" step="0.01" min="0" id="inputMixtoBs" class="form-control"
                                       placeholder="Bolívares (Bs.)" oninput="calcularVueltoPos()">
                            </div>
                        </div>
                    </div>

                    <!-- Resultado en Tiempo Real -->
                    <div class="calc-result" id="calcResultadoBox">
                        <div>
                            <div id="posVueltoEstado" style="font-size: 11.5px; font-weight: 700; color: #7c6555;">Vuelto a entregar</div>
                            <div id="posRecibidoResumen" style="font-size: 11px; color: #7c6555;">Ingrese el monto recibido</div>
                        </div>
                        <div style="text-align: right;">
                            <strong id="posVueltoUsd" style="color: #047857; font-size: 16px;">$0.00</strong>
                            <div id="posVueltoBs" style="color: #574133; font-size: 11.5px; font-weight: 700;">Bs. 0.00</div>
                        </div>
                    </div>
                </div>

                <button type="submit" id="btnEmitirFactura" class="btn btn-primary" style="width: 100%; padding: 13px; font-size: 14.5px;" disabled>
                    Facturar y Cobrar
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal de Pesaje para Productos por Kilo (Charcutería) -->
<div class="modal-backdrop" id="modalPesajeKg">
    <div class="modal-box" style="max-width: 480px;">
        <div class="modal-header">
            <h3 id="pesajeTituloProducto">⚖️ Pesaje de Producto</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalPesajeKg')">✕</button>
        </div>
        <div class="modal-body">
            <div style="margin-bottom: 14px; font-size: 13px; color: #574133;">
                Precio por Kg: <strong id="pesajePrecioKgUsd">$0.00</strong>
                (<span id="pesajePrecioKgBs">Bs. 0.00</span>) •
                Disponible: <strong id="pesajeStockMax">0.000 kg</strong>
            </div>

            <!-- Botones Rápidos de Gramaje Frecuente -->
            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #574133; margin-bottom: 6px;">
                    Selección rápida de peso:
                </label>
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="fijarGramos(100)">100 g</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fijarGramos(150)">150 g</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fijarGramos(200)">200 g</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fijarGramos(250)">250 g (¼ Kg)</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fijarGramos(500)">500 g (½ Kg)</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="fijarGramos(1000)">1 Kg</button>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="inputPesoGramos">Peso en Gramos (g)</label>
                    <input type="number" step="1" min="5" id="inputPesoGramos" class="form-control"
                           placeholder="Ej: 250" oninput="actualizarDesdeGramos(this.value)">
                </div>
                <div class="form-group">
                    <label for="inputPesoKilos">Peso en Kilos (kg)</label>
                    <input type="number" step="0.001" min="0.005" id="inputPesoKilos" class="form-control"
                           placeholder="Ej: 0.250" oninput="actualizarDesdeKilos(this.value)">
                </div>
            </div>

            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 12px 14px; margin: 10px 0 16px;">
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 700;">
                    <span>Monto por este peso ($):</span>
                    <span id="pesajeMontoUsd">$0.00</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 17px; font-weight: 800; color: #b45309; margin-top: 4px;">
                    <span>Monto en Bolívares:</span>
                    <span id="pesajeMontoBs">Bs. 0.00</span>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-outline" onclick="cerrarModal('modalPesajeKg')">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="confirmarPesajeCarrito()">
                    Agregar Peso a la Orden
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Facturas Recientes -->
<div class="modal-backdrop" id="modalHistorialVentas">
    <div class="modal-box" style="max-width: 780px;">
        <div class="modal-header">
            <h3>Facturas Emitidas Recientemente</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalHistorialVentas')">✕</button>
        </div>
        <div class="modal-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Factura</th>
                            <th>Fecha y Hora</th>
                            <th>Cliente</th>
                            <th>Método de Pago</th>
                            <th>Total ($)</th>
                            <th>Total (Bs.)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ventasRecientes as $v)
                            <tr>
                                <td><strong>{{ $v->numero_factura }}</strong></td>
                                <td>{{ $v->fecha->format('d/m/Y h:i A') }}</td>
                                <td>{{ $v->cliente_nombre }}</td>
                                <td>
                                    @if($v->estado === 'anulada')
                                        <span class="badge badge-critico">Anulada</span>
                                    @else
                                        <span class="badge badge-info">{{ $v->metodo_pago }}</span>
                                    @endif
                                </td>
                                <td><strong>${{ number_format((float) $v->total_usd, 2) }}</strong></td>
                                <td>Bs. {{ number_format((float) $v->total_bs, 2) }}</td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="{{ route('pos.factura', $v) }}" class="btn btn-outline btn-sm">Ver recibo</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Directorio de Clientes Frecuentes -->
<div class="modal-backdrop" id="modalClientesFrecuentes">
    <div class="modal-box" style="max-width: 720px;">
        <div class="modal-header">
            <h3>👥 Directorio de Clientes Frecuentes</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalClientesFrecuentes')">✕</button>
        </div>
        <div class="modal-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Cédula / RIF</th>
                            <th>Nombre del Cliente</th>
                            <th>Teléfono</th>
                            <th>Compras</th>
                            <th>Monto Acumulado ($)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($clientesFrecuentes as $cf)
                            <tr>
                                <td><strong>{{ $cf->cedula }}</strong></td>
                                <td><strong>{{ $cf->nombre }}</strong></td>
                                <td>{{ $cf->telefono ?? '—' }}</td>
                                <td><span class="badge badge-info">{{ $cf->cantidad_compras }} compras</span></td>
                                <td><strong>${{ number_format((float) $cf->monto_acumulado_usd, 2) }}</strong></td>
                                <td style="text-align: right;">
                                    <button type="button" class="btn btn-primary btn-sm"
                                            onclick="seleccionarClienteEnPos('{{ $cf->cedula }}', '{{ addslashes($cf->nombre) }}', '{{ addslashes((string) $cf->telefono) }}')">
                                        Usar en Orden
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 22px; color: #7c6555;">
                                    Los clientes que facturen con su Cédula/RIF se registrarán aquí automáticamente.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@php
    $clientesPosJs = $clientesFrecuentes->map(fn ($c) => [
        'cedula' => $c->cedula,
        'nombre' => $c->nombre,
        'telefono' => $c->telefono,
    ])->values();
@endphp
@push('scripts')
<script>
const TASA_BCV = {{ (float) $tasaBcv }};
window.TASA_BCV = TASA_BCV;
const CLIENTES_POS = @json($clientesPosJs);
let carrito = [];
let productoPesajeActual = null;
let ultimoTotalOrdenUsd = 0;
window.obtenerTotalOrdenPosUsd = () => ultimoTotalOrdenUsd;
let categoriaFiltroPos = '';

function autocompletarClientePos(valorCedula) {
    const limpio = valorCedula.toUpperCase().trim();
    const encontrado = CLIENTES_POS.find(c => c.cedula === limpio || c.cedula === 'V-' + limpio);
    if (encontrado) {
        const inputNombre = document.getElementById('posClienteNombre');
        const inputTel = document.getElementById('posClienteTelefono');
        if (inputNombre) inputNombre.value = encontrado.nombre;
        if (inputTel && encontrado.telefono) inputTel.value = encontrado.telefono;
    }
}

function seleccionarClienteEnPos(cedula, nombre, telefono = '') {
    document.getElementById('posClienteCedula').value = cedula;
    document.getElementById('posClienteNombre').value = nombre;
    const inputTel = document.getElementById('posClienteTelefono');
    if (inputTel) inputTel.value = telefono;
    cerrarModal('modalClientesFrecuentes');
}

let modoCalculadoraPos = 'usd';

function cambiarModoCalc(modo) {
    modoCalculadoraPos = modo;
    document.querySelectorAll('.calc-tab').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.modo === modo);
    });
    document.getElementById('calcPanelUsd').style.display = modo === 'usd' ? 'block' : 'none';
    document.getElementById('calcPanelBs').style.display = modo === 'bs' ? 'block' : 'none';
    document.getElementById('calcPanelMixto').style.display = modo === 'mixto' ? 'block' : 'none';
    calcularVueltoPos();
}

function sumarBilletePos(modo, monto) {
    const id = modo === 'usd' ? 'inputRecibidoUsd' : 'inputRecibidoBs';
    const input = document.getElementById(id);
    if (!input) return;
    const actual = parseFloat(input.value || 0);
    const nuevo = (isNaN(actual) ? 0 : actual) + monto;
    input.value = nuevo.toFixed(2);
    calcularVueltoPos();
}

function fijarPagoExactoPos(modo) {
    if (ultimoTotalOrdenUsd <= 0) return;
    if (modo === 'usd') {
        document.getElementById('inputRecibidoUsd').value = ultimoTotalOrdenUsd.toFixed(2);
    } else if (modo === 'bs') {
        document.getElementById('inputRecibidoBs').value = (ultimoTotalOrdenUsd * TASA_BCV).toFixed(2);
    }
    calcularVueltoPos();
}

function completarRestoEnBs() {
    if (ultimoTotalOrdenUsd <= 0) return;
    const usd = parseFloat(document.getElementById('inputMixtoUsd')?.value || 0);
    const usdVal = isNaN(usd) ? 0 : usd;
    const faltaUsd = Math.max(0, ultimoTotalOrdenUsd - usdVal);
    document.getElementById('inputMixtoBs').value = (faltaUsd * TASA_BCV).toFixed(2);
    calcularVueltoPos();
}

function limpiarCalculadoraPos() {
    ['inputRecibidoUsd', 'inputRecibidoBs', 'inputMixtoUsd', 'inputMixtoBs'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    calcularVueltoPos();
}

function calcularVueltoPos() {
    const elUsd = document.getElementById('posVueltoUsd');
    const elBs = document.getElementById('posVueltoBs');
    const elEstado = document.getElementById('posVueltoEstado');
    const elResumen = document.getElementById('posRecibidoResumen');
    const box = document.getElementById('calcResultadoBox');
    if (!elUsd || !elBs || !elEstado || !elResumen) return;

    let recibidoUsdEquiv = 0;
    let hayEntrada = false;

    if (modoCalculadoraPos === 'usd') {
        const v = parseFloat(document.getElementById('inputRecibidoUsd')?.value || '');
        if (!isNaN(v) && v > 0) {
            recibidoUsdEquiv = v;
            hayEntrada = true;
        }
    } else if (modoCalculadoraPos === 'bs') {
        const v = parseFloat(document.getElementById('inputRecibidoBs')?.value || '');
        if (!isNaN(v) && v > 0 && TASA_BCV > 0) {
            recibidoUsdEquiv = v / TASA_BCV;
            hayEntrada = true;
        }
    } else {
        const u = parseFloat(document.getElementById('inputMixtoUsd')?.value || 0) || 0;
        const b = parseFloat(document.getElementById('inputMixtoBs')?.value || 0) || 0;
        if (u > 0 || b > 0) {
            recibidoUsdEquiv = u + (TASA_BCV > 0 ? b / TASA_BCV : 0);
            hayEntrada = true;
        }
    }

    if (!hayEntrada || ultimoTotalOrdenUsd <= 0) {
        elEstado.textContent = 'Vuelto a entregar';
        elEstado.style.color = '#7c6555';
        elResumen.textContent = ultimoTotalOrdenUsd <= 0 ? 'Agregue productos a la orden' : 'Ingrese el monto recibido';
        elUsd.textContent = '$0.00';
        elUsd.style.color = '#047857';
        elBs.textContent = 'Bs. 0.00';
        if (box) box.className = 'calc-result';
        return;
    }

    const totalBs = ultimoTotalOrdenUsd * TASA_BCV;
    const recibidoBsEquiv = recibidoUsdEquiv * TASA_BCV;
    elResumen.textContent = `Recibido: $${recibidoUsdEquiv.toFixed(2)} (Bs. ${recibidoBsEquiv.toFixed(2)})`;

    const diferenciaUsd = Math.round((recibidoUsdEquiv - ultimoTotalOrdenUsd) * 100) / 100;
    const diferenciaBs = Math.round((recibidoBsEquiv - totalBs) * 100) / 100;

    if (diferenciaUsd < -0.009) {
        elEstado.textContent = 'Falta por cobrar';
        elEstado.style.color = '#be123c';
        elUsd.textContent = '$' + Math.abs(diferenciaUsd).toFixed(2);
        elUsd.style.color = '#be123c';
        elBs.textContent = 'Bs. ' + Math.abs(diferenciaBs).toFixed(2);
        if (box) box.className = 'calc-result calc-result-danger';
    } else if (Math.abs(diferenciaUsd) <= 0.009) {
        elEstado.textContent = 'Pago Exacto ✓';
        elEstado.style.color = '#047857';
        elUsd.textContent = '$0.00';
        elUsd.style.color = '#047857';
        elBs.textContent = 'Sin vuelto pendiente';
        if (box) box.className = 'calc-result calc-result-ok';
    } else {
        elEstado.textContent = 'Vuelto a entregar';
        elEstado.style.color = '#047857';
        elUsd.textContent = '$' + diferenciaUsd.toFixed(2);
        elUsd.style.color = '#047857';
        elBs.textContent = 'Bs. ' + Math.abs(diferenciaBs).toFixed(2);
        if (box) box.className = 'calc-result calc-result-ok';
    }
}

function abrirModalPesaje(id, nombre, precioUsd, stockMax) {
    productoPesajeActual = { id, nombre, precioUsd, stockMax, unidad: 'kg' };
    document.getElementById('pesajeTituloProducto').textContent = '⚖️ ' + nombre;
    document.getElementById('pesajePrecioKgUsd').textContent = '$' + precioUsd.toFixed(2) + '/kg';
    document.getElementById('pesajePrecioKgBs').textContent = 'Bs. ' + (precioUsd * TASA_BCV).toFixed(2) + '/kg';
    document.getElementById('pesajeStockMax').textContent = stockMax.toFixed(3) + ' kg';
    document.getElementById('inputPesoGramos').value = '';
    document.getElementById('inputPesoKilos').value = '';
    document.getElementById('pesajeMontoUsd').textContent = '$0.00';
    document.getElementById('pesajeMontoBs').textContent = 'Bs. 0.00';
    abrirModal('modalPesajeKg');
    setTimeout(() => document.getElementById('inputPesoGramos').focus(), 80);
}

function fijarGramos(gramos) {
    document.getElementById('inputPesoGramos').value = gramos;
    actualizarDesdeGramos(gramos);
}

function actualizarDesdeGramos(valorGramos) {
    const g = parseFloat(valorGramos);
    if (isNaN(g) || g <= 0) {
        document.getElementById('inputPesoKilos').value = '';
        actualizarMontosPesaje(0);
        return;
    }
    const kg = Math.round((g / 1000) * 1000) / 1000;
    document.getElementById('inputPesoKilos').value = kg;
    actualizarMontosPesaje(kg);
}

function actualizarDesdeKilos(valorKilos) {
    const kg = parseFloat(valorKilos);
    if (isNaN(kg) || kg <= 0) {
        document.getElementById('inputPesoGramos').value = '';
        actualizarMontosPesaje(0);
        return;
    }
    const g = Math.round(kg * 1000);
    document.getElementById('inputPesoGramos').value = g;
    actualizarMontosPesaje(kg);
}

function actualizarMontosPesaje(kg) {
    if (!productoPesajeActual) return;
    const subUsd = kg * productoPesajeActual.precioUsd;
    const subBs = subUsd * TASA_BCV;
    document.getElementById('pesajeMontoUsd').textContent = '$' + subUsd.toFixed(2);
    document.getElementById('pesajeMontoBs').textContent = 'Bs. ' + subBs.toFixed(2);
}

function confirmarPesajeCarrito() {
    if (!productoPesajeActual) return;
    const kg = parseFloat(document.getElementById('inputPesoKilos').value);
    if (isNaN(kg) || kg <= 0) {
        window.mostrarAlertaValidacion('Por favor indique un peso válido en gramos (g) o kilogramos (kg).');
        return;
    }
    const yaEnCarrito = carrito.find(item => item.id === productoPesajeActual.id)?.cantidad || 0;
    if (Math.round((yaEnCarrito + kg) * 1000) / 1000 > productoPesajeActual.stockMax) {
        window.mostrarAlertaValidacion('El peso total solicitado supera la existencia disponible (' + productoPesajeActual.stockMax.toFixed(3) + ' kg).');
        return;
    }
    agregarAlCarrito(
        productoPesajeActual.id,
        productoPesajeActual.nombre,
        productoPesajeActual.precioUsd,
        productoPesajeActual.stockMax,
        'kg',
        kg
    );
    cerrarModal('modalPesajeKg');
}

function recalcularPagoMixtoPos() {
    const tipoEf = document.getElementById('mixtoTipoEfectivo')?.value || 'usd';
    const inputEf = document.getElementById('mixtoMontoEfectivo');
    const labelEf = document.getElementById('labelMixtoMontoEfectivo');
    const tipoDig = document.getElementById('mixtoTipoDigital')?.value || 'Pago Móvil';
    const elRestante = document.getElementById('mixtoRestanteDigital');
    const elAviso = document.getElementById('mixtoAvisoError');
    const labelRef = document.getElementById('labelReferenciaPos');

    if (labelEf) {
        labelEf.textContent = tipoEf === 'usd' ? 'Monto Efectivo ($)' : 'Monto Efectivo (Bs.)';
    }
    if (inputEf) {
        inputEf.placeholder = tipoEf === 'usd' ? 'Ej: 5.00' : 'Ej: 1500.00';
    }
    if (labelRef && document.getElementById('posMetodoPago')?.value === 'Pago Mixto') {
        labelRef.textContent = `Referencia de ${tipoDig} (Solo Números)`;
    }

    if (!elRestante || !elAviso) return;

    if (ultimoTotalOrdenUsd <= 0) {
        elRestante.textContent = '$0.00 / Bs. 0.00';
        elAviso.style.display = 'none';
        return;
    }

    const montoEf = parseFloat(inputEf?.value || 0) || 0;
    const efEnUsd = tipoEf === 'usd' ? montoEf : (TASA_BCV > 0 ? montoEf / TASA_BCV : 0);
    const restanteUsd = Math.round((ultimoTotalOrdenUsd - efEnUsd) * 100) / 100;

    if (efEnUsd >= ultimoTotalOrdenUsd && montoEf > 0) {
        elRestante.textContent = '$0.00 / Bs. 0.00';
        elAviso.textContent = '⚠️ El efectivo ya cubre el total completo. Si paga todo en efectivo, seleccione Efectivo USD o Efectivo Bs.';
        elAviso.style.display = 'block';
    } else {
        const restanteBs = Math.max(0, restanteUsd * TASA_BCV);
        elRestante.textContent = `$${Math.max(0, restanteUsd).toFixed(2)} / Bs. ${restanteBs.toFixed(2)}`;
        elAviso.style.display = 'none';
    }
}

function alCambiarMetodoPagoPos() {
    const metodo = document.getElementById('posMetodoPago')?.value || '';
    const grupoRef = document.getElementById('grupoReferenciaPos');
    const labelRef = document.getElementById('labelReferenciaPos');
    const inputRef = document.getElementById('posReferenciaPago');
    const cajaCalc = document.getElementById('cajaCalculadoraPos');
    const panelMixto = document.getElementById('panelPagoMixtoPos');
    const metodosElectronicos = ['Pago Móvil', 'Punto de Venta', 'Biopago', 'Pago Mixto'];

    if (panelMixto) {
        const esMixto = metodo === 'Pago Mixto';
        panelMixto.style.display = esMixto ? 'block' : 'none';
        panelMixto.querySelectorAll('input, select').forEach(el => {
            el.disabled = !esMixto;
        });
    }

    if (grupoRef && inputRef) {
        if (metodosElectronicos.includes(metodo)) {
            grupoRef.style.display = '';
            inputRef.disabled = false;
            inputRef.placeholder = 'Obligatorio: 4 a 12 dígitos';
            if (labelRef) {
                labelRef.textContent = metodo === 'Pago Mixto'
                    ? `Referencia de ${document.getElementById('mixtoTipoDigital')?.value || 'Pago Móvil'} (Solo Números)`
                    : `Referencia de ${metodo} (Solo Números)`;
            }
        } else {
            grupoRef.style.display = 'none';
            inputRef.disabled = true;
            inputRef.value = '';
            inputRef.classList.remove('input-invalid', 'input-valid');
            const next = inputRef.nextElementSibling;
            if (next && next.classList.contains('field-error-msg')) next.remove();
        }
    }

    // Sincronizar automáticamente la calculadora según el método elegido
    if (cajaCalc) {
        if (metodo === 'Efectivo USD') {
            cajaCalc.style.display = 'block';
            cambiarModoCalc('usd');
        } else if (metodo === 'Efectivo Bs.') {
            cajaCalc.style.display = 'block';
            cambiarModoCalc('bs');
        } else {
            cajaCalc.style.display = 'none';
        }
    }

    if (metodo === 'Pago Mixto') {
        recalcularPagoMixtoPos();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    alCambiarMetodoPagoPos();
});

function agregarAlCarrito(id, nombre, precioUsd, stockMax, unidad, cantidadAgregar = 1) {
    const existente = carrito.find(item => item.id === id);
    if (existente) {
        const nuevaCant = Math.round((existente.cantidad + cantidadAgregar) * 1000) / 1000;
        if (nuevaCant > stockMax) {
            window.mostrarAlertaValidacion('Existencia máxima disponible en mostrador: ' + stockMax + ' ' + unidad);
            return;
        }
        existente.cantidad = nuevaCant;
    } else {
        carrito.push({
            id: id,
            nombre: nombre,
            precioUsd: precioUsd,
            stockMax: stockMax,
            unidad: unidad,
            cantidad: Math.round(cantidadAgregar * 1000) / 1000
        });
    }
    renderizarCarrito();
}

function cambiarCantidad(index, nuevaCant) {
    let valor = parseFloat(nuevaCant);
    if (isNaN(valor) || valor <= 0) {
        valor = carrito[index].unidad === 'kg' ? 0.050 : 1;
    }
    if (valor > carrito[index].stockMax) {
        window.mostrarAlertaValidacion('Existencia máxima disponible en mostrador: ' + carrito[index].stockMax + ' ' + carrito[index].unidad);
        valor = carrito[index].stockMax;
    }
    carrito[index].cantidad = Math.round(valor * 1000) / 1000;
    renderizarCarrito();
}

function quitarDelCarrito(index) {
    carrito.splice(index, 1);
    renderizarCarrito();
}

function renderizarCarrito() {
    const tbody = document.getElementById('cuerpoCarritoPos');
    tbody.innerHTML = '';

    const porcIva = 16;
    document.getElementById('posEtiquetaIva').textContent = `IVA (${porcIva}%):`;

    if (carrito.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:20px;color:#7c6555;">Seleccione productos del catálogo</td></tr>';
        document.getElementById('posSubtotalUsd').textContent = '$0.00 (Bs. 0.00)';
        document.getElementById('posIvaUsd').textContent = '$0.00 (Bs. 0.00)';
        document.getElementById('posTotalUsd').textContent = '$0.00';
        document.getElementById('posTotalBs').textContent = 'Bs. 0.00';
        document.getElementById('btnEmitirFactura').disabled = true;
        ultimoTotalOrdenUsd = 0;
        calcularVueltoPos();
        recalcularPagoMixtoPos();
        return;
    }

    let baseUsd = 0;
    carrito.forEach((item, idx) => {
        const subUsd = item.cantidad * item.precioUsd;
        const subBs = subUsd * TASA_BCV;
        baseUsd += subUsd;

        const esKg = item.unidad === 'kg';
        const etiquetaPeso = esKg
            ? `<div style="font-size:11px;color:#7c6555;margin-top:2px;">${Math.round(item.cantidad * 1000)} g (${item.cantidad.toFixed(3)} kg)</div>`
            : `<div style="font-size:11px;color:#7c6555;margin-top:2px;">Unidades</div>`;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <strong>${item.nombre}</strong>
                ${etiquetaPeso}
                <input type="hidden" name="items[${idx}][producto_id]" value="${item.id}">
            </td>
            <td>
                <input type="number" step="${esKg ? '0.005' : '1'}" min="${esKg ? '0.005' : '1'}" max="${item.stockMax}"
                       name="items[${idx}][cantidad]" value="${item.cantidad}"
                       class="form-control" style="padding:5px 7px;"
                       onchange="cambiarCantidad(${idx}, this.value)">
            </td>
            <td>
                <strong>$${subUsd.toFixed(2)}</strong>
                <div style="font-size:11px;color:#7c6555;">Bs. ${subBs.toFixed(2)}</div>
            </td>
            <td>
                <button type="button" class="btn btn-outline btn-sm" onclick="quitarDelCarrito(${idx})">✕</button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    const baseBs = baseUsd * TASA_BCV;
    const ivaUsd = Math.round(baseUsd * (porcIva / 100) * 100) / 100;
    const ivaBs = ivaUsd * TASA_BCV;
    const totalUsd = baseUsd + ivaUsd;
    const totalBs = totalUsd * TASA_BCV;

    document.getElementById('posSubtotalUsd').textContent = `$${baseUsd.toFixed(2)} (Bs. ${baseBs.toFixed(2)})`;
    document.getElementById('posIvaUsd').textContent = `$${ivaUsd.toFixed(2)} (Bs. ${ivaBs.toFixed(2)})`;
    document.getElementById('posTotalUsd').textContent = '$' + totalUsd.toFixed(2);
    document.getElementById('posTotalBs').textContent = 'Bs. ' + totalBs.toFixed(2);
    document.getElementById('btnEmitirFactura').disabled = false;
    ultimoTotalOrdenUsd = totalUsd;
    calcularVueltoPos();
    recalcularPagoMixtoPos();
}

function filtrarCategoriaPos(cat, btn) {
    categoriaFiltroPos = cat;
    document.querySelectorAll('.page-toolbar-left .filter-pill').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    filtrarCatalogoPos();
}

function filtrarCatalogoPos() {
    const q = document.getElementById('buscadorPos').value.toLowerCase().trim();
    document.querySelectorAll('.item-pos-card').forEach(card => {
        const texto = card.getAttribute('data-nombre') || '';
        const cat = card.getAttribute('data-categoria') || '';
        const coincideTexto = !q || texto.includes(q);
        const coincideCat = !categoriaFiltroPos || cat.includes(categoriaFiltroPos);
        card.style.display = (coincideTexto && coincideCat) ? 'flex' : 'none';
    });
}
</script>
@endpush
@endsection

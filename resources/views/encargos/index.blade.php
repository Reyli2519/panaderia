@extends('layouts.app')

@section('titulo', 'Encargos y Pedidos Especiales')
@section('encabezado', 'Agenda de Encargos, Tortas por Pedido y Eventos')

@section('contenido')
<!-- Barra de Filtros por Estado y Acción Principal -->
<div class="page-toolbar">
    <div class="page-toolbar-left">
        <div class="filter-pills">
            <a href="{{ route('encargos.index') }}" class="filter-pill {{ !request('estado') ? 'active' : '' }}">Todos</a>
            <a href="{{ route('encargos.index', ['estado' => 'pendiente']) }}" class="filter-pill {{ request('estado') === 'pendiente' ? 'active' : '' }}">Pendientes</a>
            <a href="{{ route('encargos.index', ['estado' => 'en_produccion']) }}" class="filter-pill {{ request('estado') === 'en_produccion' ? 'active' : '' }}">En Horno / Decoración</a>
            <a href="{{ route('encargos.index', ['estado' => 'listo']) }}" class="filter-pill {{ request('estado') === 'listo' ? 'active' : '' }}">Listos para Entregar</a>
            <a href="{{ route('encargos.index', ['estado' => 'entregado']) }}" class="filter-pill {{ request('estado') === 'entregado' ? 'active' : '' }}">Entregados</a>
        </div>
    </div>

    @if(in_array(auth()->user()->rol, ['administrador', 'cajero']))
        <div class="page-toolbar-right">
            <button type="button" class="btn btn-primary" onclick="abrirModalNuevoEncargo()">
                + Agendar Nuevo Encargo
            </button>
        </div>
    @endif
</div>

<!-- Tabla Principal de Encargos (Compacta sin desbordamiento horizontal + Botón Ojito) -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-compact">
                <thead>
                    <tr>
                        <th style="width: 92px;">Código</th>
                        <th>Cliente</th>
                        <th>Pedido</th>
                        <th style="width: 112px;">Entrega</th>
                        <th style="width: 122px;">Total / Saldo</th>
                        <th style="width: 148px;">Estado</th>
                        <th style="width: 58px; text-align: center;">Ver</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($encargos as $enc)
                        @php
                            $detalleEncJs = [
                                'id' => $enc->id,
                                'codigo' => $enc->codigo_encargo,
                                'cliente_nombre' => $enc->cliente_nombre,
                                'cliente_cedula' => $enc->cliente_cedula,
                                'cliente_telefono' => $enc->cliente_telefono,
                                'descripcion_pedido' => $enc->descripcion_pedido,
                                'dedicatoria' => $enc->dedicatoria,
                                'observaciones' => $enc->observaciones,
                                'fecha_dia' => $enc->fecha_entrega->format('d/m/Y'),
                                'fecha_hora' => $enc->fecha_entrega->format('h:i A'),
                                'monto_total_usd' => (float) $enc->monto_total_usd,
                                'abono_usd' => (float) $enc->abono_usd,
                                'saldo_pendiente_usd' => (float) $enc->saldo_pendiente_usd,
                                'tasa_bcv' => (float) $tasaBcv,
                                'metodo_pago' => $enc->metodo_pago,
                                'referencia_pago' => $enc->referencia_pago,
                                'estado' => $enc->estado,
                                'etiqueta_estado' => $enc->etiquetaEstado(),
                                'clase_badge' => $enc->claseBadgeEstado(),
                                'usuario' => $enc->usuario?->nombre ?? 'Sistema',
                                'url_estado' => route('encargos.estado', $enc),
                            ];
                        @endphp
                        <tr>
                            <td><strong>{{ $enc->codigo_encargo }}</strong></td>
                            <td>
                                <strong>{{ $enc->cliente_nombre }}</strong>
                                <div class="cell-sub">{{ $enc->cliente_telefono }}</div>
                            </td>
                            <td>
                                <div class="cell-truncate" title="{{ $enc->descripcion_pedido }}">
                                    <strong>{{ $enc->descripcion_pedido }}</strong>
                                </div>
                                @if($enc->dedicatoria)
                                    <div class="cell-sub" style="color: #b45309; font-weight: 700;">
                                        🎂 Con dedicatoria
                                    </div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $enc->fecha_entrega->format('d/m/Y') }}</strong>
                                <div class="cell-sub">{{ $enc->fecha_entrega->format('h:i A') }}</div>
                            </td>
                            <td>
                                <strong>${{ number_format((float) $enc->monto_total_usd, 2) }}</strong>
                                @if((float) $enc->saldo_pendiente_usd > 0)
                                    <div class="cell-sub" style="color: #e11d48; font-weight: 700;">
                                        Resta: ${{ number_format((float) $enc->saldo_pendiente_usd, 2) }}
                                    </div>
                                @else
                                    <div class="cell-sub" style="color: #047857; font-weight: 700;">
                                        Pagado 100%
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $enc->claseBadgeEstado() }}">{{ $enc->etiquetaEstado() }}</span>
                            </td>
                            <td style="text-align: center;">
                                <button type="button" class="btn-icon btn-eye" title="Ver detalles y acciones del encargo"
                                        onclick='verDetalleEncargo(@json($detalleEncJs))'>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 32px; color: #7c6555;">
                                No hay encargos registrados con el filtro seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Ver Detalle Completo del Encargo (Ojito) -->
<div class="modal-backdrop" id="modalDetalleEncargo">
    <div class="modal-box" style="max-width: 660px;">
        <div class="modal-header">
            <h3 id="detEncTitulo">🎂 Detalle del Encargo</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalDetalleEncargo')">✕</button>
        </div>
        <div class="modal-body">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                <div>
                    <div style="font-size: 11.5px; color: #7c6555; font-weight: 700; text-transform: uppercase;">Código de Encargo</div>
                    <div id="detEncCodigo" style="font-size: 20px; font-weight: 800; color: #1f140e;">—</div>
                </div>
                <span id="detEncBadge" class="badge badge-info">—</span>
            </div>

            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Cliente</span>
                    <strong id="detEncCliente">—</strong>
                    <div id="detEncCedulaTel" class="cell-sub">—</div>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Fecha y Hora de Entrega</span>
                    <strong id="detEncFecha">—</strong>
                    <div id="detEncUsuario" class="cell-sub">—</div>
                </div>
            </div>

            <div class="detail-highlight" style="margin-top: 12px;">
                <span class="detail-label">Descripción del Pedido</span>
                <div id="detEncDescripcion" style="font-size: 14.5px; font-weight: 700; color: #1f140e; margin-top: 3px;">—</div>
                <div id="detEncDedicatoriaWrap" style="margin-top: 8px; display: none;">
                    <span class="badge badge-preventivo" id="detEncDedicatoria"></span>
                </div>
                <div id="detEncObsWrap" style="margin-top: 8px; font-size: 12.5px; color: #574133; display: none;">
                    <strong>Observaciones de decoración:</strong> <span id="detEncObs"></span>
                </div>
            </div>

            <div class="detail-grid" style="grid-template-columns: repeat(3, 1fr); margin-top: 12px;">
                <div class="detail-item">
                    <span class="detail-label">Total del Encargo</span>
                    <strong id="detEncTotalUsd" style="font-size: 16px;">$0.00</strong>
                    <div id="detEncTotalBs" class="cell-sub">Bs. 0.00</div>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Abonado</span>
                    <strong id="detEncAbonoUsd" style="font-size: 16px; color: #047857;">$0.00</strong>
                    <div id="detEncAbonoBs" class="cell-sub">Bs. 0.00</div>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Saldo Pendiente</span>
                    <strong id="detEncSaldoUsd" style="font-size: 16px; color: #e11d48;">$0.00</strong>
                    <div id="detEncSaldoBs" class="cell-sub">Bs. 0.00</div>
                </div>
            </div>

            <div class="detail-item" style="margin-top: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <div>
                    <span class="detail-label">Método de Pago del Abono</span>
                    <strong id="detEncMetodo">—</strong>
                </div>
                <div id="detEncRefWrap" style="text-align: right;">
                    <span class="detail-label">Referencia Bancaria</span>
                    <strong id="detEncRef">—</strong>
                </div>
            </div>

            <!-- Formulario oculto para entregar encargo (confirmado con SweetAlert2) -->
            <form id="formDetEncEntregar" method="POST" style="display: none; margin: 0;">
                @csrf
                @method('PATCH')
                <input type="hidden" name="estado" value="entregado">
            </form>

            <!-- Acciones Operativas del Encargo (dentro del modal del Ojito) -->
            <div id="detEncAccionesBar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-top: 18px; padding-top: 14px; border-top: 1px solid #eadfce;">
                <div id="detEncBotonesEstado" style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <form id="formDetEncHorno" method="POST" style="display: none; margin: 0;">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="en_produccion">
                        <button type="submit" class="btn btn-outline btn-sm">🔥 Pasar a Horno / Decoración</button>
                    </form>

                    <form id="formDetEncListo" method="POST" style="display: none; margin: 0;">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="listo">
                        <button type="submit" class="btn btn-outline btn-sm">✅ Marcar Listo para Entregar</button>
                    </form>

                    @if(in_array(auth()->user()->rol, ['administrador', 'cajero']))
                        <button type="button" id="btnDetEncEntregar" class="btn btn-primary btn-sm" style="display: none;" onclick="confirmarEntregaEncargoSwal()">
                            💰 Liquidar y Entregar
                        </button>
                    @endif
                </div>

                <button type="button" class="btn btn-outline btn-sm" onclick="cerrarModal('modalDetalleEncargo')">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@if(in_array(auth()->user()->rol, ['administrador', 'cajero']))
@php
    $hoyFecha = now()->format('Y-m-d');
    $mananaFecha = now()->addDay()->format('Y-m-d');
    $oldFechaFull = old('fecha_entrega');
    $valorDiaInicial = old('fecha_entrega_dia', $oldFechaFull ? substr($oldFechaFull, 0, 10) : $mananaFecha);
    $valorHoraInicial = old('fecha_entrega_hora', $oldFechaFull && strlen($oldFechaFull) >= 16 ? substr($oldFechaFull, 11, 5) : '15:00');
    $franjasLaborales = [];
    for ($h = 7; $h <= 19; $h++) {
        foreach ([0, 30] as $m) {
            if ($h === 19 && $m > 0) {
                continue;
            }
            $val24 = sprintf('%02d:%02d', $h, $m);
            $hora12 = $h % 12 === 0 ? 12 : $h % 12;
            $ampm = $h < 12 ? 'a.m.' : 'p.m.';
            $franjasLaborales[$val24] = sprintf('%02d:%02d %s', $hora12, $m, $ampm);
        }
    }
@endphp
<!-- Modal: Agendar Nuevo Encargo -->
<div class="modal-backdrop" id="modalNuevoEncargo">
    <div class="modal-box" style="max-width: 740px;">
        <div class="modal-header">
            <h3>🎂 Agendar Nuevo Encargo o Pedido Especial</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalNuevoEncargo')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('encargos.store') }}" method="POST" id="formNuevoEncargo" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalNuevoEncargo">
                <input type="hidden" name="fecha_entrega" id="enc_fecha_entrega" value="{{ $valorDiaInicial }}T{{ $valorHoraInicial }}">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Cédula / RIF del Cliente</label>
                        <input type="text" name="cliente_cedula" id="enc_cedula" class="form-control"
                               placeholder="Ej: V-19548231" value="{{ old('cliente_cedula') }}"
                               data-rules="requerido|cedula_rif"
                               oninput="autocompletarClienteEncargo(this.value)">
                    </div>
                    <div class="form-group">
                        <label>Nombre y Apellido</label>
                        <input type="text" name="cliente_nombre" id="enc_nombre" class="form-control"
                               placeholder="Ej: Elena Bolívar" value="{{ old('cliente_nombre') }}"
                               data-rules="requerido|solo_letras|min_len:3">
                    </div>
                    <div class="form-group">
                        <label>Teléfono de Contacto</label>
                        <input type="text" name="cliente_telefono" id="enc_telefono" class="form-control"
                               placeholder="Ej: 0412-4895123" value="{{ old('cliente_telefono') }}"
                               data-rules="requerido|telefono">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Descripción del Pedido (Torta, Raciones, Pasapalos)</label>
                        <input type="text" name="descripcion_pedido" class="form-control"
                               placeholder="Ej: Torta Tres Leches 2.5 Kg + 50 Mini Pastelitos"
                               value="{{ old('descripcion_pedido') }}"
                               data-rules="requerido|min_len:5">
                    </div>
                    <div class="form-group">
                        <label>Dedicatoria en la Torta (Opcional)</label>
                        <input type="text" name="dedicatoria" class="form-control"
                               placeholder="Ej: ¡Feliz Cumpleaños Mamá!"
                               value="{{ old('dedicatoria') }}">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Fecha de Entrega (Desde Hoy)</label>
                        <input type="date" name="fecha_entrega_dia" id="enc_fecha_dia" class="form-control"
                               min="{{ $hoyFecha }}"
                               value="{{ $valorDiaInicial }}"
                               data-label="Fecha de Entrega"
                               data-rules="requerido|fecha_no_pasada"
                               onchange="actualizarHorasDisponiblesEncargo()">
                    </div>
                    <div class="form-group">
                        <label>Hora Laboral (7:00 a.m. - 7:00 p.m.)</label>
                        <select name="fecha_entrega_hora" id="enc_hora_entrega" class="form-control"
                                data-label="Hora de Entrega"
                                data-rules="requerido"
                                onchange="sincronizarFechaHoraEncargo()">
                            @foreach($franjasLaborales as $val24 => $etiqueta12)
                                <option value="{{ $val24 }}" {{ $valorHoraInicial === $val24 ? 'selected' : '' }}>
                                    {{ $etiqueta12 }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Precio Total del Encargo ($)</label>
                        <input type="number" step="0.01" name="monto_total_usd" id="enc_total_usd" class="form-control"
                               placeholder="Ej: 35.00" value="{{ old('monto_total_usd') }}"
                               data-rules="requerido|mayor_cero|max_num:5000"
                               oninput="calcularSaldoEncargo()">
                    </div>
                    <div class="form-group">
                        <label>
                            Abono Inicial Recibido ($)
                            <button type="button" class="btn btn-outline btn-sm" style="padding: 1px 6px; font-size: 10px; margin-left: 4px;" onclick="fijarAbonoPorcentaje(0.5)">50%</button>
                            <button type="button" class="btn btn-outline btn-sm" style="padding: 1px 6px; font-size: 10px;" onclick="fijarAbonoPorcentaje(1)">100%</button>
                        </label>
                        <input type="number" step="0.01" name="abono_usd" id="enc_abono_usd" class="form-control"
                               placeholder="Ej: 17.50" value="{{ old('abono_usd') }}"
                               data-rules="requerido|no_negativo|max_num:5000|abono_no_mayor_total"
                               oninput="calcularSaldoEncargo()">
                    </div>
                </div>

                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 10px 16px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 13px; color: #574133; font-weight: 700;">Resta por cobrar al entregar:</span>
                    <strong id="enc_saldo_texto" style="font-size: 15px; color: #b45309;">$0.00 (Bs. 0.00)</strong>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Método de Pago del Abono</label>
                        <select name="metodo_pago" id="enc_metodo_pago" class="form-control" data-rules="requerido" onchange="actualizarReglaReferenciaEncargo()">
                            <option value="Pago Móvil" {{ old('metodo_pago') === 'Pago Móvil' ? 'selected' : '' }}>Pago Móvil (Bs.)</option>
                            <option value="Punto de Venta" {{ old('metodo_pago') === 'Punto de Venta' ? 'selected' : '' }}>Punto de Venta (Bs.)</option>
                            <option value="Efectivo USD" {{ old('metodo_pago') === 'Efectivo USD' ? 'selected' : '' }}>Efectivo Divisas ($)</option>
                            <option value="Efectivo Bs." {{ old('metodo_pago') === 'Efectivo Bs.' ? 'selected' : '' }}>Efectivo Bolívares (Bs.)</option>
                        </select>
                    </div>
                    <div class="form-group" id="grupoRefEncargo">
                        <label>Referencia de Pago (Solo Números)</label>
                        <input type="text" inputmode="numeric" name="referencia_pago" id="enc_referencia_pago" class="form-control"
                               placeholder="Obligatorio: 4 a 12 dígitos"
                               value="{{ old('referencia_pago') }}"
                               data-label="Referencia de Pago"
                               data-rules="referencia_numerica">
                    </div>
                    <div class="form-group">
                        <label>Observaciones de Decoración</label>
                        <input type="text" name="observaciones" class="form-control"
                               placeholder="Opcional: Color del merengue, relleno, etc."
                               value="{{ old('observaciones') }}">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 12px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalNuevoEncargo')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Encargo</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@php
    $clientesEncargosJs = $clientes->map(fn ($c) => [
        'cedula' => $c->cedula,
        'nombre' => $c->nombre,
        'telefono' => $c->telefono,
    ])->values();
@endphp
@push('scripts')
<script>
const TASA_BCV_ENC = {{ (float) $tasaBcv }};
const CLIENTES_ENC = @json($clientesEncargosJs);

let encargoDetalleActual = null;

function verDetalleEncargo(enc) {
    encargoDetalleActual = enc;

    document.getElementById('detEncTitulo').textContent = '🎂 Detalle del Encargo ' + enc.codigo;
    document.getElementById('detEncCodigo').textContent = enc.codigo;

    const badge = document.getElementById('detEncBadge');
    badge.className = 'badge ' + enc.clase_badge;
    badge.textContent = enc.etiqueta_estado;

    document.getElementById('detEncCliente').textContent = enc.cliente_nombre;
    document.getElementById('detEncCedulaTel').textContent = enc.cliente_cedula + ' • 📞 ' + enc.cliente_telefono;
    document.getElementById('detEncFecha').textContent = enc.fecha_dia + ' a las ' + enc.fecha_hora;
    document.getElementById('detEncUsuario').textContent = 'Registrado por: ' + enc.usuario;
    document.getElementById('detEncDescripcion').textContent = enc.descripcion_pedido;

    const dedWrap = document.getElementById('detEncDedicatoriaWrap');
    if (enc.dedicatoria) {
        dedWrap.style.display = 'block';
        document.getElementById('detEncDedicatoria').textContent = '🎂 Dedicatoria: «' + enc.dedicatoria + '»';
    } else {
        dedWrap.style.display = 'none';
    }

    const obsWrap = document.getElementById('detEncObsWrap');
    if (enc.observaciones) {
        obsWrap.style.display = 'block';
        document.getElementById('detEncObs').textContent = enc.observaciones;
    } else {
        obsWrap.style.display = 'none';
    }

    document.getElementById('detEncTotalUsd').textContent = '$' + enc.monto_total_usd.toFixed(2);
    document.getElementById('detEncTotalBs').textContent = 'Bs. ' + (enc.monto_total_usd * enc.tasa_bcv).toFixed(2);
    document.getElementById('detEncAbonoUsd').textContent = '$' + enc.abono_usd.toFixed(2);
    document.getElementById('detEncAbonoBs').textContent = 'Bs. ' + (enc.abono_usd * enc.tasa_bcv).toFixed(2);

    const elSaldoUsd = document.getElementById('detEncSaldoUsd');
    if (enc.saldo_pendiente_usd > 0) {
        elSaldoUsd.textContent = '$' + enc.saldo_pendiente_usd.toFixed(2);
        elSaldoUsd.style.color = '#e11d48';
        document.getElementById('detEncSaldoBs').textContent = 'Bs. ' + (enc.saldo_pendiente_usd * enc.tasa_bcv).toFixed(2);
    } else {
        elSaldoUsd.textContent = 'Pagado 100%';
        elSaldoUsd.style.color = '#047857';
        document.getElementById('detEncSaldoBs').textContent = 'Sin saldo pendiente';
    }

    document.getElementById('detEncMetodo').textContent = enc.metodo_pago;
    const refWrap = document.getElementById('detEncRefWrap');
    if (enc.referencia_pago) {
        refWrap.style.display = 'block';
        document.getElementById('detEncRef').textContent = enc.referencia_pago;
    } else {
        refWrap.style.display = 'none';
    }

    // Configurar acciones operativas dentro del modal según estado
    const formHorno = document.getElementById('formDetEncHorno');
    const formListo = document.getElementById('formDetEncListo');
    const formEntregar = document.getElementById('formDetEncEntregar');
    const btnEntregar = document.getElementById('btnDetEncEntregar');

    if (formHorno) {
        formHorno.action = enc.url_estado;
        formHorno.style.display = enc.estado === 'pendiente' ? 'inline-block' : 'none';
    }
    if (formListo) {
        formListo.action = enc.url_estado;
        formListo.style.display = ['pendiente', 'en_produccion'].includes(enc.estado) ? 'inline-block' : 'none';
    }
    if (formEntregar) {
        formEntregar.action = enc.url_estado;
    }
    if (btnEntregar) {
        btnEntregar.style.display = ['pendiente', 'en_produccion', 'listo'].includes(enc.estado) ? 'inline-flex' : 'none';
    }

    abrirModal('modalDetalleEncargo');
}

function confirmarEntregaEncargoSwal() {
    if (!encargoDetalleActual) return;
    const saldo = encargoDetalleActual.saldo_pendiente_usd;
    const saldoBs = saldo * encargoDetalleActual.tasa_bcv;
    const texto = saldo > 0
        ? `Se marcará el encargo ${encargoDetalleActual.codigo} como Entregado y se liquidará el saldo restante de $${saldo.toFixed(2)} (Bs. ${saldoBs.toFixed(2)}).`
        : `Se marcará el encargo ${encargoDetalleActual.codigo} como Entregado al cliente (pagado al 100%).`;

    window.confirmarAccionSwal({
        titulo: '¿Confirmar entrega del encargo?',
        texto: texto,
        icono: 'question',
        textoConfirmar: 'Sí, liquidar y entregar',
        colorConfirmar: '#059669',
        onConfirm: () => {
            document.getElementById('formDetEncEntregar').submit();
        },
    });
}

function abrirModalNuevoEncargo() {
    actualizarHorasDisponiblesEncargo();
    actualizarReglaReferenciaEncargo();
    abrirModal('modalNuevoEncargo');
}

function obtenerFechaHoyLocal() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

function actualizarHorasDisponiblesEncargo() {
    const inputDia = document.getElementById('enc_fecha_dia');
    const selectHora = document.getElementById('enc_hora_entrega');
    if (!inputDia || !selectHora) return;

    const hoyStr = obtenerFechaHoyLocal();
    inputDia.min = hoyStr;

    if (!inputDia.value || inputDia.value < hoyStr) {
        inputDia.value = hoyStr;
    }

    const esHoy = inputDia.value === hoyStr;
    const ahora = new Date();
    const minutosAhora = ahora.getHours() * 60 + ahora.getMinutes();

    let primeraDisponible = null;
    let seleccionActualValida = false;

    Array.from(selectHora.options).forEach(opt => {
        const [hh, mm] = opt.value.split(':').map(Number);
        const minOpt = hh * 60 + mm;
        const bloqueada = esHoy && minOpt <= minutosAhora;
        opt.disabled = bloqueada;
        opt.hidden = bloqueada;

        if (!bloqueada) {
            if (!primeraDisponible) primeraDisponible = opt.value;
            if (opt.value === selectHora.value) seleccionActualValida = true;
        }
    });

    // Si hoy ya pasó las 7:00 p.m., pasar automáticamente a mañana
    if (esHoy && !primeraDisponible) {
        const manana = new Date();
        manana.setDate(manana.getDate() + 1);
        const y = manana.getFullYear();
        const m = String(manana.getMonth() + 1).padStart(2, '0');
        const day = String(manana.getDate()).padStart(2, '0');
        inputDia.value = `${y}-${m}-${day}`;
        inputDia.min = inputDia.value;
        Array.from(selectHora.options).forEach(opt => {
            opt.disabled = false;
            opt.hidden = false;
        });
        selectHora.value = '09:00';
    } else if (!seleccionActualValida && primeraDisponible) {
        selectHora.value = primeraDisponible;
    }

    sincronizarFechaHoraEncargo();
}

function sincronizarFechaHoraEncargo() {
    const dia = document.getElementById('enc_fecha_dia')?.value || '';
    const hora = document.getElementById('enc_hora_entrega')?.value || '';
    const hidden = document.getElementById('enc_fecha_entrega');
    if (hidden && dia && hora) {
        hidden.value = `${dia}T${hora}`;
    }
}

function autocompletarClienteEncargo(valorCedula) {
    const limpio = valorCedula.toUpperCase().trim();
    const encontrado = CLIENTES_ENC.find(c => c.cedula === limpio || c.cedula === 'V-' + limpio);
    if (encontrado) {
        document.getElementById('enc_nombre').value = encontrado.nombre;
        if (encontrado.telefono) {
            document.getElementById('enc_telefono').value = encontrado.telefono;
        }
    }
}

function fijarAbonoPorcentaje(porcentaje) {
    const total = parseFloat(document.getElementById('enc_total_usd')?.value || 0);
    if (total > 0) {
        document.getElementById('enc_abono_usd').value = (total * porcentaje).toFixed(2);
        calcularSaldoEncargo();
    }
}

function calcularSaldoEncargo() {
    const total = parseFloat(document.getElementById('enc_total_usd')?.value || 0);
    const inputAbono = document.getElementById('enc_abono_usd');
    const abono = parseFloat(inputAbono?.value || 0);
    const saldoUsd = Math.max(0, total - abono);
    const saldoBs = saldoUsd * TASA_BCV_ENC;
    const el = document.getElementById('enc_saldo_texto');
    if (el) {
        el.textContent = `$${saldoUsd.toFixed(2)} (Bs. ${saldoBs.toFixed(2)})`;
    }
    if (inputAbono && inputAbono.value !== '' && window.validarCampoIndividual) {
        window.validarCampoIndividual(inputAbono, false);
    }
}

function actualizarReglaReferenciaEncargo() {
    const metodo = document.getElementById('enc_metodo_pago')?.value;
    const grupoRef = document.getElementById('grupoRefEncargo');
    const inputRef = document.getElementById('enc_referencia_pago');
    if (!grupoRef || !inputRef) return;

    const requiereRef = ['Pago Móvil', 'Punto de Venta'].includes(metodo);
    if (requiereRef) {
        grupoRef.style.display = '';
        inputRef.disabled = false;
        inputRef.placeholder = 'Obligatorio: 4 a 12 dígitos';
    } else {
        grupoRef.style.display = 'none';
        inputRef.disabled = true;
        inputRef.value = '';
        inputRef.classList.remove('input-invalid', 'input-valid');
        const next = inputRef.nextElementSibling;
        if (next && next.classList.contains('field-error-msg')) next.remove();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    actualizarHorasDisponiblesEncargo();
    actualizarReglaReferenciaEncargo();
});
</script>
@endpush
@endsection

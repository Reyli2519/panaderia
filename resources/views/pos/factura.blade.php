@extends('layouts.app')

@section('titulo', 'Factura Digital ' . $venta->numero_factura)
@section('encabezado', 'Comprobante de Facturación Digital — ' . $venta->numero_factura)

@section('contenido')
<div class="no-print page-toolbar" style="max-width: 920px; margin: 0 auto 18px;">
    <div class="page-toolbar-left">
        <a href="{{ route('pos.index') }}" class="btn btn-outline">
            ← Volver al Punto de Venta
        </a>
    </div>
    <div class="page-toolbar-right">
        @if(auth()->user()->rol === 'administrador' && $venta->estado !== 'anulada')
            <button type="button" class="btn btn-danger" onclick="abrirModal('modalAnularFactura')">
                Anular Factura (Reversar Inventario)
            </button>
        @endif
        <button type="button" onclick="window.print()" class="btn btn-primary">
            Imprimir / Guardar PDF
        </button>
    </div>
</div>

@if($venta->estado === 'anulada')
    <div class="alert alert-danger" style="max-width: 920px; margin: 0 auto 18px;">
        <strong>FACTURA ANULADA:</strong> Este comprobante fue anulado y los productos fueron devueltos al inventario. Motivo: «{{ $venta->motivo_anulacion }}».
    </div>
@endif

<!-- Contenedor de Factura Amplio y Sin Recortes -->
<div class="card" style="max-width: 920px; margin: 0 auto; border: 1px solid #d6c5b0; box-shadow: 0 12px 32px rgba(31, 20, 14, 0.10); overflow: visible;">
    <div class="card-body" style="padding: 34px 38px;">
        <!-- Encabezado Corporativo -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 18px; border-bottom: 2px solid #eadfce; padding-bottom: 20px; margin-bottom: 22px;">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div class="brand-logo" style="width: 50px; height: 50px; border-radius: 13px;">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2a9 9 0 0 0-9 9c0 3.1 1.6 5.8 4 7.4V20a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1.6c2.4-1.6 4-4.3 4-7.4a9 9 0 0 0-9-9z"/>
                        <path d="M9 7c1 1.5 1 3.5 0 5"/>
                        <path d="M15 7c1 1.5 1 3.5 0 5"/>
                    </svg>
                </div>
                <div>
                    <h2 style="font-size: 20px; font-weight: 800; color: #1f140e; letter-spacing: -0.02em;">
                        PANADERÍA Y PASTELERÍA "EL SEÑOR", C.A.
                    </h2>
                    <div style="font-size: 13px; font-weight: 700; color: #b45309;">RIF: J-50189432-8</div>
                    <div style="font-size: 12.5px; color: #574133; margin-top: 2px;">
                        Av. Piar, cruce con Calle Sucre, Local N° 14, Sector Centro, Guacara, Estado Carabobo
                    </div>
                </div>
            </div>

            <div style="text-align: right; background: #faf5ed; border: 1px solid #eadfce; padding: 10px 16px; border-radius: 10px;">
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #7c6555; font-weight: 700;">
                    Factura Digital
                </div>
                <div style="font-size: 19px; font-weight: 800; color: #1f140e;">
                    {{ $venta->numero_factura }}
                </div>
                <div style="font-size: 12px; color: #574133;">
                    {{ $venta->fecha->format('d/m/Y • h:i:s A') }}
                </div>
            </div>
        </div>

        <!-- Datos del Cliente y de la Operación -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px; background: #fdfaf5; border: 1px solid #eadfce; border-radius: 12px; padding: 16px 20px; margin-bottom: 22px; font-size: 13.5px;">
            <div>
                <div style="margin-bottom: 4px;">
                    <span style="color: #7c6555; font-weight: 600;">Cliente / Razón Social:</span>
                    <strong style="color: #1f140e;">{{ $venta->cliente_nombre }}</strong>
                </div>
                <div>
                    <span style="color: #7c6555; font-weight: 600;">Cédula / RIF:</span>
                    <strong style="color: #1f140e;">{{ $venta->cliente_cedula }}</strong>
                    @if($venta->cliente_telefono)
                        <span style="color: #574133; margin-left: 8px;">• 📞 {{ $venta->cliente_telefono }}</span>
                    @endif
                </div>
            </div>
            <div>
                <div style="margin-bottom: 4px;">
                    <span style="color: #7c6555; font-weight: 600;">Método de Pago:</span>
                    <strong style="color: #1f140e;">{{ $venta->metodo_pago }}</strong>
                    @if($venta->referencia_pago)
                        <span style="color: #574133;">(Ref: {{ $venta->referencia_pago }})</span>
                    @endif
                </div>
                <div>
                    <span style="color: #7c6555; font-weight: 600;">Atendido por:</span>
                    <strong style="color: #1f140e;">{{ $venta->usuario?->nombre }}</strong>
                </div>
            </div>
        </div>

        <!-- Tabla de Productos Facturados -->
        <div style="border: 1px solid #eadfce; border-radius: 12px; overflow: hidden; margin-bottom: 22px;">
            <table class="table" style="width: 100%; table-layout: auto;">
                <thead>
                    <tr>
                        <th style="width: 95px;">Código</th>
                        <th>Descripción del Producto</th>
                        <th style="text-align: center; width: 140px;">Cant. / Peso</th>
                        <th style="text-align: right; width: 120px;">Precio Unit.</th>
                        <th style="text-align: right; width: 120px;">Subtotal ($)</th>
                        <th style="text-align: right; width: 155px;">Subtotal (Bs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($venta->detalles as $det)
                        @php
                            $unidad = $det->producto?->unidad_medida ?? 'und';
                            $cant = (float) $det->cantidad;
                        @endphp
                        <tr>
                            <td><strong>{{ $det->producto?->codigo }}</strong></td>
                            <td><strong>{{ $det->producto?->nombre }}</strong></td>
                            <td style="text-align: center;">
                                @if($unidad === 'kg')
                                    @if($cant < 1)
                                        <strong>{{ number_format($cant * 1000, 0) }} g</strong>
                                        <div style="font-size: 11px; color: #7c6555;">({{ number_format($cant, 3) }} kg)</div>
                                    @else
                                        <strong>{{ number_format($cant, 3) }} kg</strong>
                                    @endif
                                @else
                                    <strong>{{ number_format($cant, 0) }} {{ $unidad }}</strong>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                ${{ number_format((float) $det->precio_unitario_usd, 2) }} / {{ $unidad }}
                            </td>
                            <td style="text-align: right;">
                                <strong>${{ number_format((float) $det->subtotal_usd, 2) }}</strong>
                            </td>
                            <td style="text-align: right;">
                                <strong>Bs. {{ number_format((float) $det->subtotal_bs, 2) }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Resumen Fiscal con Desglose de Base Imponible, IVA y Totales Multimoneda -->
        @php
            $tasaAplicada = (float) $venta->tasa_bcv;
            $baseImponibleUsd = (float) $venta->subtotal_usd;
            $baseImponibleBs = round($baseImponibleUsd * $tasaAplicada, 2);
            $montoIvaUsd = (float) $venta->iva_usd;
            $montoIvaBs = round($montoIvaUsd * $tasaAplicada, 2);
            $alicuotaPorc = ($baseImponibleUsd > 0 && $montoIvaUsd > 0)
                ? round(($montoIvaUsd / $baseImponibleUsd) * 100)
                : 0;
        @endphp
        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; background: #fffbeb; border: 1px solid #fde68a; padding: 20px 26px; border-radius: 14px;">
            <div style="font-size: 13px; color: #7c6555;">
                <div>Tasa Oficial BCV Aplicada: <strong style="color: #1f140e;">Bs. {{ number_format($tasaAplicada, 2) }} / USD</strong></div>
                <div style="margin-top: 4px;">Representante Legal: Roberto Méndez (C.I: V-11.458.920)</div>
                <div style="margin-top: 4px; font-size: 12px;">Documento emitido conforme a las normas de facturación vigentes.</div>
            </div>

            <div style="min-width: 340px; text-align: right;">
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: #574133; margin-bottom: 5px;">
                    <span>Base Imponible (Subtotal):</span>
                    <strong>${{ number_format($baseImponibleUsd, 2) }} &nbsp;|&nbsp; Bs. {{ number_format($baseImponibleBs, 2) }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 13.5px; color: #b45309; padding-bottom: 10px; margin-bottom: 10px; border-bottom: 1px dashed #f59e0b;">
                    <span>Impuesto al Valor Agregado (IVA {{ $alicuotaPorc > 0 ? $alicuotaPorc . '%' : 'Exento 0%' }}):</span>
                    <strong>${{ number_format($montoIvaUsd, 2) }} &nbsp;|&nbsp; Bs. {{ number_format($montoIvaBs, 2) }}</strong>
                </div>
                <div style="font-size: 15.5px; font-weight: 800; color: #1f140e;">
                    TOTAL EN DIVISAS ($): ${{ number_format((float) $venta->total_usd, 2) }}
                </div>
                <div style="font-size: 22px; font-weight: 800; color: #047857; margin-top: 4px;">
                    TOTAL A PAGAR EN BOLÍVARES: Bs. {{ number_format((float) $venta->total_bs, 2) }}
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 22px; font-size: 12.5px; color: #7c6555;">
            ¡Gracias por su compra en la Panadería y Pastelería "El Señor", C.A.!
        </div>
    </div>
</div>

@if(auth()->user()->rol === 'administrador' && $venta->estado !== 'anulada')
<div class="modal-backdrop" id="modalAnularFactura">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Anular Factura {{ $venta->numero_factura }}</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalAnularFactura')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('pos.anular', $venta) }}" method="POST" novalidate
                  data-swal-title="¿Anular factura {{ $venta->numero_factura }}?"
                  data-swal-confirm="Esta acción es irreversible, devolverá los productos al inventario y quedará registrada en la Bitácora de Seguridad."
                  data-swal-icon="warning"
                  data-swal-btn="Sí, anular factura"
                  data-swal-color="#e11d48"
                  data-swal-danger="true">
                @csrf
                <p style="font-size: 13px; color: #574133; margin-bottom: 12px;">
                    Al anular esta factura, el sistema devolverá automáticamente los productos vendidos al inventario de mostrador y registrará la operación en la Bitácora de Seguridad.
                </p>
                <div class="form-group">
                    <label>Justificación de la Anulación</label>
                    <input type="text" name="motivo_anulacion" class="form-control"
                           placeholder="Ej: Error en método de pago o devolución del cliente"
                           data-rules="requerido|min_len:5">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalAnularFactura')">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Confirmar Anulación</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

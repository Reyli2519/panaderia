/**
 * Panadería y Pastelería "El Señor", C.A.
 * Motor Centralizado de Validaciones y Notificaciones con SweetAlert2
 */
(function () {
    'use strict';

    function escaparHtml(texto) {
        return String(texto ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function obtenerSwal() {
        if (typeof window.Swal === 'undefined') {
            return null;
        }
        return window.Swal.mixin({
            confirmButtonColor: '#d97706',
            cancelButtonColor: '#7c6555',
            background: '#fffdf9',
            color: '#1f140e',
            customClass: {
                popup: 'swal-panaderia-popup',
                title: 'swal-panaderia-title',
                confirmButton: 'swal-panaderia-confirm',
                cancelButton: 'swal-panaderia-cancel',
            },
        });
    }

    window.mostrarAlertaValidacion = function (mensaje, titulo = 'Verifique los datos', listaErrores = []) {
        const swal = obtenerSwal();
        if (!swal) return;

        let htmlContenido = '';
        if (Array.isArray(listaErrores) && listaErrores.length > 0) {
            const items = listaErrores
                .map(err => `<li>${escaparHtml(err)}</li>`)
                .join('');
            htmlContenido = `
                <div style="text-align:left; font-size:13.5px; color:#574133;">
                    ${mensaje ? `<p style="margin-bottom:10px; font-weight:600;">${escaparHtml(mensaje)}</p>` : ''}
                    <ul class="swal-error-list">${items}</ul>
                </div>
            `;
        } else {
            htmlContenido = `<p style="font-size:14px; color:#574133; font-weight:600;">${escaparHtml(mensaje)}</p>`;
        }

        return swal.fire({
            icon: 'warning',
            title: titulo,
            html: htmlContenido,
            confirmButtonText: 'Entendido, corregir',
            confirmButtonColor: '#d97706',
        });
    };

    window.mostrarExitoSwal = function (mensaje, titulo = 'Operación exitosa') {
        const swal = obtenerSwal();
        if (!swal) return;

        return swal.fire({
            icon: 'success',
            title: titulo,
            text: String(mensaje ?? ''),
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#059669',
            timer: 4200,
            timerProgressBar: true,
        });
    };

    window.mostrarErrorSwal = function (mensaje, titulo = 'Atención', listaErrores = []) {
        const swal = obtenerSwal();
        if (!swal) return;

        let htmlContenido = '';
        if (Array.isArray(listaErrores) && listaErrores.length > 0) {
            const items = listaErrores
                .map(err => `<li>${escaparHtml(err)}</li>`)
                .join('');
            htmlContenido = `
                <div style="text-align:left; font-size:13.5px; color:#574133;">
                    ${mensaje ? `<p style="margin-bottom:10px; font-weight:600;">${escaparHtml(mensaje)}</p>` : ''}
                    <ul class="swal-error-list">${items}</ul>
                </div>
            `;
        } else {
            htmlContenido = `<p style="font-size:14px; color:#574133; font-weight:600;">${escaparHtml(mensaje)}</p>`;
        }

        return swal.fire({
            icon: 'error',
            title: titulo,
            html: htmlContenido,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#e11d48',
        });
    };

    window.confirmarAccionSwal = function (opciones) {
        const swal = obtenerSwal();
        if (!swal) {
            if (typeof opciones?.onConfirm === 'function') opciones.onConfirm();
            return;
        }

        return swal.fire({
            icon: opciones.icono || 'question',
            title: opciones.titulo || '¿Confirmar acción?',
            text: opciones.texto || '',
            html: opciones.html || undefined,
            showCancelButton: true,
            confirmButtonText: opciones.textoConfirmar || 'Sí, confirmar',
            cancelButtonText: opciones.textoCancelar || 'Cancelar',
            confirmButtonColor: opciones.colorConfirmar || '#d97706',
            cancelButtonColor: '#7c6555',
            reverseButtons: true,
            focusCancel: opciones.peligroso === true,
        }).then((resultado) => {
            if (resultado.isConfirmed && typeof opciones.onConfirm === 'function') {
                opciones.onConfirm();
            }
        });
    };

    function obtenerEtiquetaCampo(input) {
        if (input.dataset.label) {
            return input.dataset.label;
        }
        const grupo = input.closest('.form-group');
        if (grupo) {
            const label = grupo.querySelector('label');
            if (label) {
                const clone = label.cloneNode(true);
                clone.querySelectorAll('button').forEach(b => b.remove());
                return clone.textContent.replace('*', '').trim();
            }
        }
        return input.name || 'Este campo';
    }

    function esCedulaSoloCeros(valor) {
        const match = valor.match(/^[VEJG]-(\d{6,10})(-\d)?$/i);
        if (!match) return false;
        return /^0+$/.test(match[1]);
    }

    // Filtrado en vivo mientras el usuario escribe (impide caracteres inválidos)
    function filtrarCaracteresEnVivo(input) {
        const nombre = (input.name || '').toLowerCase();
        const reglas = (input.dataset.rules || '').toLowerCase();
        let val = input.value;
        if (!val) return;

        if (reglas.includes('solo_letras')) {
            const limpio = val.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s.'-]/g, '');
            if (limpio !== val) {
                input.value = limpio;
            }
            return;
        }

        if (nombre.includes('telefono') || reglas.includes('telefono')) {
            let digitos = val.replace(/\D/g, '').slice(0, 11);
            if (digitos.length > 4) {
                input.value = digitos.slice(0, 4) + '-' + digitos.slice(4);
            } else {
                input.value = digitos;
            }
            return;
        }

        if (nombre.includes('cedula') || nombre === 'rif' || reglas.includes('cedula') || reglas.includes('rif')) {
            let limpio = val.toUpperCase().replace(/[^VEJG0-9-]/g, '').slice(0, 14);
            if (/^[VEJG]\d/.test(limpio)) {
                limpio = limpio.charAt(0) + '-' + limpio.slice(1);
            }
            input.value = limpio;
            return;
        }

        if (nombre === 'codigo' || reglas.includes('codigo')) {
            let limpio = val.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 12);
            input.value = limpio;
            return;
        }

        if (nombre === 'referencia_pago' || reglas.includes('referencia_numerica')) {
            const soloNumeros = val.replace(/\D/g, '').slice(0, 12);
            if (soloNumeros !== val) {
                input.value = soloNumeros;
            }
            return;
        }
    }

    function autoFormatearAlSalir(input) {
        const nombre = (input.name || '').toLowerCase();
        const reglas = (input.dataset.rules || '').toLowerCase();
        let val = input.value.trim();
        if (!val) return;

        if (nombre.includes('cedula') || nombre === 'rif' || reglas.includes('cedula') || reglas.includes('rif')) {
            val = val.toUpperCase().replace(/\s+/g, '');
            if (/^\d{6,10}$/.test(val)) {
                input.value = (nombre === 'rif' ? 'J-' : 'V-') + val;
            } else if (/^[VEJG]\d{6,10}$/.test(val)) {
                input.value = val.charAt(0) + '-' + val.slice(1);
            } else if (/^[JG]-?\d{9}$/.test(val)) {
                const limpio = val.replace(/-/g, '');
                input.value = limpio.charAt(0) + '-' + limpio.slice(1, 9) + '-' + limpio.slice(9);
            } else {
                input.value = val;
            }
        }

        if (nombre === 'codigo' || reglas.includes('codigo')) {
            val = val.toUpperCase().replace(/\s+/g, '');
            const match = val.match(/^([A-Z]{2,6})-?(\d{2,6})$/);
            if (match) {
                input.value = match[1] + '-' + match[2];
            } else {
                input.value = val;
            }
        }
    }

    function mostrarErrorCampo(input, mensaje) {
        limpiarEstadoCampo(input);
        input.classList.add('input-invalid');
        input.classList.remove('input-valid');
        input.dataset.lastError = mensaje;
    }

    function marcarCampoValido(input) {
        limpiarEstadoCampo(input);
        if (input.value.trim() !== '') {
            input.classList.add('input-valid');
        }
    }

    function limpiarEstadoCampo(input) {
        input.classList.remove('input-invalid', 'input-valid');
        delete input.dataset.lastError;
    }

    window.validarCampoIndividual = function (input, esEventoBlurOSubmit = false) {
        if (input.disabled || input.type === 'hidden' || input.offsetParent === null) {
            limpiarEstadoCampo(input);
            return true;
        }

        if (esEventoBlurOSubmit) {
            autoFormatearAlSalir(input);
        }

        const valor = input.value.trim();
        const etiqueta = obtenerEtiquetaCampo(input);
        const reglasStr = input.dataset.rules || '';
        const reglas = reglasStr.split('|').filter(Boolean);

        const esRequerido = reglas.includes('requerido') || input.dataset.requerido === 'true';

        if (esRequerido && valor === '') {
            if (esEventoBlurOSubmit === 'submit' || (esEventoBlurOSubmit === true && input.dataset.dirty === 'true')) {
                mostrarErrorCampo(input, `El campo «${etiqueta}» es obligatorio.`);
            } else {
                limpiarEstadoCampo(input);
            }
            return false;
        }

        if (valor === '') {
            limpiarEstadoCampo(input);
            return true;
        }

        for (const regla of reglas) {
            if (regla === 'cedula_rif') {
                if (!/^[VEJG]-\d{6,10}(-\d)?$/i.test(valor) || esCedulaSoloCeros(valor)) {
                    mostrarErrorCampo(input, `Formato inválido en «${etiqueta}». Use una cédula o RIF real (Ej: V-12345678 o J-31245789-0).`);
                    return false;
                }
            } else if (regla === 'cedula') {
                if (!/^[VEJG]-\d{6,10}$/i.test(valor) || esCedulaSoloCeros(valor)) {
                    mostrarErrorCampo(input, `La cédula debe ser válida y tener entre 6 y 10 dígitos (Ej: V-12345678).`);
                    return false;
                }
            } else if (regla === 'rif') {
                if (!/^[VEJG]-\d{6,10}(-\d)?$/i.test(valor) || esCedulaSoloCeros(valor)) {
                    mostrarErrorCampo(input, `El RIF debe tener formato venezolano válido (Ej: J-31245789-0).`);
                    return false;
                }
            } else if (regla === 'telefono') {
                if (!/^(0412|0414|0424|0416|0426|02\d{2})[- ]?\d{7}$/.test(valor)) {
                    mostrarErrorCampo(input, `Ingrese un teléfono venezolano válido de 11 dígitos (Ej: 0414-1234567 o 0241-8551234).`);
                    return false;
                }
            } else if (regla === 'codigo') {
                if (!/^[A-Z]{2,6}-\d{2,6}$/i.test(valor)) {
                    mostrarErrorCampo(input, `Use formato LETRAS-NÚMEROS (Ej: INS-011 o PROD-009).`);
                    return false;
                }
            } else if (regla === 'solo_letras') {
                if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s.'-]+$/.test(valor)) {
                    mostrarErrorCampo(input, `«${etiqueta}» solo debe contener letras y espacios.`);
                    return false;
                }
            } else if (regla === 'email') {
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(valor)) {
                    mostrarErrorCampo(input, `Ingrese un correo electrónico válido (ejemplo@dominio.com).`);
                    return false;
                }
            } else if (regla.startsWith('min_len:')) {
                const minLen = parseInt(regla.split(':')[1], 10);
                if (valor.length < minLen) {
                    mostrarErrorCampo(input, `«${etiqueta}» debe contener al menos ${minLen} caracteres.`);
                    return false;
                }
            } else if (regla === 'mayor_cero') {
                const num = parseFloat(valor);
                if (isNaN(num) || num <= 0) {
                    mostrarErrorCampo(input, `«${etiqueta}» debe ser mayor a cero (0).`);
                    return false;
                }
            } else if (regla === 'no_negativo') {
                const num = parseFloat(valor);
                if (isNaN(num) || num < 0) {
                    mostrarErrorCampo(input, `«${etiqueta}» no puede ser negativo.`);
                    return false;
                }
            } else if (regla.startsWith('max_num:')) {
                const maxNum = parseFloat(regla.split(':')[1]);
                const num = parseFloat(valor);
                if (!isNaN(num) && num > maxNum) {
                    mostrarErrorCampo(input, `«${etiqueta}» no puede exceder ${maxNum.toLocaleString('es-VE')}. Verifique el monto ingresado.`);
                    return false;
                }
            } else if (regla === 'fecha_futura') {
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);
                const fechaInput = new Date(valor + 'T00:00:00');
                if (fechaInput <= hoy) {
                    mostrarErrorCampo(input, `La fecha de vencimiento debe ser posterior al día de hoy.`);
                    return false;
                }
            } else if (regla === 'fecha_no_futura') {
                const hoy = new Date();
                hoy.setHours(23, 59, 59, 999);
                const fechaInput = new Date(valor + 'T00:00:00');
                if (fechaInput > hoy) {
                    mostrarErrorCampo(input, `«${etiqueta}» no puede ser una fecha futura.`);
                    return false;
                }
            } else if (regla === 'fecha_no_pasada') {
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);
                const fechaInput = new Date(valor + 'T00:00:00');
                if (isNaN(fechaInput.getTime()) || fechaInput < hoy) {
                    mostrarErrorCampo(input, `«${etiqueta}» no puede ser anterior al día de hoy.`);
                    return false;
                }
            } else if (regla === 'referencia_numerica') {
                if (!/^\d{4,12}$/.test(valor)) {
                    mostrarErrorCampo(input, 'La referencia bancaria debe contener solo números (entre 4 y 12 dígitos).');
                    return false;
                }
            } else if (regla === 'abono_no_mayor_total') {
                const form = input.closest('form');
                const inputTotal = form ? form.querySelector('input[name="monto_total_usd"]') : null;
                const total = parseFloat(inputTotal?.value || 0);
                const abono = parseFloat(valor);
                if (!isNaN(total) && total > 0 && !isNaN(abono) && abono > total) {
                    mostrarErrorCampo(input, `El abono ($${abono.toFixed(2)}) no puede superar el precio total ($${total.toFixed(2)}).`);
                    return false;
                }
            }
        }

        marcarCampoValido(input);
        return true;
    };

    window.inicializarValidacionesFormulario = function (contenedor = document) {
        const formularios = contenedor.querySelectorAll ? contenedor.querySelectorAll('form') : [];
        formularios.forEach(form => {
            if (form.dataset.valInitialized === 'true') return;
            form.setAttribute('novalidate', 'novalidate');
            form.dataset.valInitialized = 'true';

            form.addEventListener('submit', function (e) {
                // Si el formulario ya fue confirmado vía SweetAlert2, dejarlo pasar tras validar
                const requiereConfirm = form.dataset.swalConfirm && form.dataset.swalConfirmed !== 'true';

                let formularioValido = true;
                let primerCampoInvalido = null;
                const erroresEncontrados = [];

                const registrarFallo = (campo, msg) => {
                    formularioValido = false;
                    if (campo && !primerCampoInvalido) primerCampoInvalido = campo;
                    if (msg && !erroresEncontrados.includes(msg)) {
                        erroresEncontrados.push(msg);
                    }
                };

                const campos = form.querySelectorAll('input.form-control, select.form-control, textarea.form-control');
                campos.forEach(campo => {
                    if (!window.validarCampoIndividual(campo, 'submit')) {
                        registrarFallo(campo, campo.dataset.lastError || `Revise el campo «${obtenerEtiquetaCampo(campo)}».`);
                    }
                });

                // Confirmación de contraseña
                const passNueva = form.querySelector('input[name="nueva_password"]');
                const passConfirm = form.querySelector('input[name="nueva_password_confirmation"]');
                if (passNueva && passConfirm && passNueva.value !== passConfirm.value) {
                    const msg = 'La confirmación de la contraseña no coincide.';
                    mostrarErrorCampo(passConfirm, msg);
                    registrarFallo(passConfirm, msg);
                }

                // Rango de fechas en reportes
                const fDesde = form.querySelector('input[name="fecha_desde"]');
                const fHasta = form.querySelector('input[name="fecha_hasta"]');
                if (fDesde && fHasta && fDesde.value && fHasta.value && fHasta.value < fDesde.value) {
                    const msg = 'La fecha "Hasta" no puede ser anterior a la fecha "Desde".';
                    mostrarErrorCampo(fHasta, msg);
                    registrarFallo(fHasta, msg);
                }

                // Factura de compra: evitar ítems duplicados
                if (form.id === 'formNuevaCompra') {
                    const vistos = new Set();
                    const filas = form.querySelectorAll('.multi-item-row');
                    filas.forEach(fila => {
                        const tipo = fila.querySelector('select[name*="[tipo_item]"]')?.value;
                        const selectItem = fila.querySelector('select[name*="[item_id]"]');
                        if (tipo && selectItem) {
                            const clave = tipo + '_' + selectItem.value;
                            if (vistos.has(clave)) {
                                const msg = 'Un producto o insumo está repetido en dos renglones de la misma factura.';
                                mostrarErrorCampo(selectItem, msg);
                                registrarFallo(selectItem, msg);
                            } else {
                                vistos.add(clave);
                            }
                        }
                    });
                }

                // Retiro de almacén: evitar duplicados y superar existencia
                if (form.id === 'formRetirarAlmacen') {
                    const acumulados = {};
                    const filas = form.querySelectorAll('#contenedorFilasRetiro .multi-item-row');
                    filas.forEach(fila => {
                        const sel = fila.querySelector('select[name*="[insumo_id]"]');
                        const inp = fila.querySelector('input[name*="[cantidad]"]');
                        if (!sel || !inp) return;
                        const opt = sel.options[sel.selectedIndex];
                        const id = sel.value;
                        const stockMax = parseFloat(opt?.dataset.stock || 0);
                        const cant = parseFloat(inp.value || 0);
                        if (!isNaN(cant) && cant > 0) {
                            acumulados[id] = (acumulados[id] || 0) + cant;
                            if (acumulados[id] > stockMax) {
                                const msg = `La cantidad solicitada supera la existencia disponible en almacén (${stockMax.toFixed(2)} ${opt?.dataset.unidad || ''}).`;
                                mostrarErrorCampo(inp, msg);
                                registrarFallo(inp, msg);
                            }
                        }
                    });
                }

                // Punto de Venta (POS): Cliente OBLIGATORIO, Carrito no vacío, Referencia obligatoria en digitales y Desglose en Pago Mixto
                if (form.id === 'formFacturarPos') {
                    const itemsCarrito = form.querySelectorAll('input[name^="items["][name$="][producto_id]"]');
                    if (itemsCarrito.length === 0) {
                        registrarFallo(null, 'Debe agregar al menos un producto al carrito antes de facturar.');
                    }

                    const metodo = form.querySelector('select[name="metodo_pago"]');
                    const ref = form.querySelector('input[name="referencia_pago"]');
                    const metodosElectronicos = ['Pago Móvil', 'Punto de Venta', 'Biopago', 'Pago Mixto'];

                    if (metodo && ref && metodosElectronicos.includes(metodo.value)) {
                        if (!/^\d{4,12}$/.test(ref.value.trim())) {
                            const msg = `Para ${metodo.value} debe indicar una referencia bancaria numérica (4 a 12 dígitos).`;
                            mostrarErrorCampo(ref, msg);
                            registrarFallo(ref, msg);
                        }
                    }

                    if (metodo && metodo.value === 'Pago Mixto') {
                        const inputEf = form.querySelector('#mixtoMontoEfectivo');
                        const tipoEf = form.querySelector('#mixtoTipoEfectivo')?.value || 'usd';
                        const montoEf = parseFloat(inputEf?.value || '');
                        const tasa = typeof window.TASA_BCV !== 'undefined' ? window.TASA_BCV : 1;
                        const totalOrdenUsd = typeof window.obtenerTotalOrdenPosUsd === 'function' ? window.obtenerTotalOrdenPosUsd() : 0;

                        if (isNaN(montoEf) || montoEf <= 0) {
                            const msg = 'En Pago Mixto debe indicar el monto recibido en efectivo (mayor a 0).';
                            if (inputEf) mostrarErrorCampo(inputEf, msg);
                            registrarFallo(inputEf, msg);
                        } else if (totalOrdenUsd > 0) {
                            const efEnUsd = tipoEf === 'usd' ? montoEf : (tasa > 0 ? montoEf / tasa : 0);
                            if (efEnUsd >= totalOrdenUsd) {
                                const msg = 'En Pago Mixto, la parte en efectivo debe ser menor al total de la venta. Si paga todo en efectivo, seleccione Efectivo Divisas o Efectivo Bolívares.';
                                if (inputEf) mostrarErrorCampo(inputEf, msg);
                                registrarFallo(inputEf, msg);
                            }
                        }
                    }
                }

                // Encargos Especiales: Fecha/hora laboral futura, Abono <= Total, Referencia en digitales
                if (form.id === 'formNuevoEncargo') {
                    const inputDia = form.querySelector('#enc_fecha_dia');
                    const selectHora = form.querySelector('#enc_hora_entrega');
                    const inputTotal = form.querySelector('input[name="monto_total_usd"]');
                    const inputAbono = form.querySelector('input[name="abono_usd"]');
                    const selectMetodo = form.querySelector('select[name="metodo_pago"]');
                    const inputRefEnc = form.querySelector('input[name="referencia_pago"]');

                    if (inputDia && selectHora && inputDia.value && selectHora.value) {
                        const fechaElegida = new Date(`${inputDia.value}T${selectHora.value}:00`);
                        const ahora = new Date();
                        ahora.setMinutes(ahora.getMinutes() - 5);
                        if (isNaN(fechaElegida.getTime()) || fechaElegida < ahora) {
                            const msg = 'La fecha y hora de entrega no puede ser anterior al momento actual.';
                            mostrarErrorCampo(selectHora, msg);
                            registrarFallo(selectHora, msg);
                        }
                        const [hh, mm] = selectHora.value.split(':').map(Number);
                        const mins = hh * 60 + mm;
                        if (mins < 420 || mins > 1140) {
                            const msg = 'La hora de entrega debe estar dentro del horario laboral (7:00 a.m. a 7:00 p.m.).';
                            mostrarErrorCampo(selectHora, msg);
                            registrarFallo(selectHora, msg);
                        }
                    }

                    const montoTotal = parseFloat(inputTotal?.value || 0);
                    const abono = parseFloat(inputAbono?.value || 0);
                    if (!isNaN(montoTotal) && !isNaN(abono) && abono > montoTotal) {
                        const msg = 'El abono inicial no puede ser mayor al precio total del encargo.';
                        mostrarErrorCampo(inputAbono, msg);
                        registrarFallo(inputAbono, msg);
                    }

                    const metodosElec = ['Pago Móvil', 'Punto de Venta', 'Biopago', 'Pago Mixto'];
                    if (abono > 0 && selectMetodo && inputRefEnc && metodosElec.includes(selectMetodo.value)) {
                        if (!/^\d{4,12}$/.test(inputRefEnc.value.trim())) {
                            const msg = `Para abonos por ${selectMetodo.value} debe indicar una referencia numérica (4 a 12 dígitos).`;
                            mostrarErrorCampo(inputRefEnc, msg);
                            registrarFallo(inputRefEnc, msg);
                        }
                    }
                }

                if (!formularioValido) {
                    e.preventDefault();
                    e.stopPropagation();
                    const alerta = window.mostrarAlertaValidacion(
                        'Por favor corrija los siguientes campos antes de continuar:',
                        'Campos incompletos o inválidos',
                        erroresEncontrados
                    );
                    if (alerta && typeof alerta.then === 'function') {
                        alerta.then(() => {
                            if (primerCampoInvalido) primerCampoInvalido.focus();
                        });
                    } else if (primerCampoInvalido) {
                        primerCampoInvalido.focus();
                    }
                    return;
                }

                if (requiereConfirm) {
                    e.preventDefault();
                    e.stopPropagation();
                    window.confirmarAccionSwal({
                        titulo: form.dataset.swalTitle || '¿Confirmar operación?',
                        texto: form.dataset.swalConfirm,
                        icono: form.dataset.swalIcon || 'warning',
                        textoConfirmar: form.dataset.swalBtn || 'Sí, confirmar',
                        colorConfirmar: form.dataset.swalColor || '#d97706',
                        peligroso: form.dataset.swalDanger === 'true',
                        onConfirm: () => {
                            form.dataset.swalConfirmed = 'true';
                            form.submit();
                        },
                    });
                }
            });
        });

        const inputs = contenedor.querySelectorAll
            ? contenedor.querySelectorAll('input.form-control, select.form-control, textarea.form-control')
            : [];

        inputs.forEach(input => {
            if (input.dataset.inputValBound === 'true') return;
            input.dataset.inputValBound = 'true';

            let reglas = (input.dataset.rules || '').split('|').filter(Boolean);
            if (input.hasAttribute('required')) {
                if (!reglas.includes('requerido')) reglas.push('requerido');
                input.removeAttribute('required');
                input.dataset.requerido = 'true';
            }
            if (input.type === 'email') {
                if (!reglas.includes('email')) reglas.push('email');
                input.type = 'text';
            }
            input.dataset.rules = reglas.join('|');

            if (input.type === 'number') {
                input.addEventListener('keydown', function (ev) {
                    if (['-', '+', 'e', 'E'].includes(ev.key)) {
                        ev.preventDefault();
                    }
                });
            }

            input.addEventListener('input', function () {
                input.dataset.dirty = 'true';
                filtrarCaracteresEnVivo(input);
                window.validarCampoIndividual(input, false);
            });

            input.addEventListener('blur', function () {
                window.validarCampoIndividual(input, true);
            });

            input.addEventListener('change', function () {
                window.validarCampoIndividual(input, true);
            });
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.inicializarValidacionesFormulario(document);
    });
})();

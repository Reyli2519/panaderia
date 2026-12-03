<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña — Panadería y Pastelería "El Señor", C.A.</title>
    <link rel="stylesheet" href="{{ asset('css/panaderia.css') }}">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="brand-logo">ES</div>
            <h1>Recuperación de Acceso</h1>
            <p>Verificación mediante pregunta de seguridad</p>
        </div>

        <div class="auth-body">
            <form action="{{ route('recuperar.form') }}" method="GET" style="margin-bottom: 18px;" novalidate>
                <div class="form-group">
                    <label for="cedula">Cédula de Identidad</label>
                    <div style="display: flex; gap: 8px; align-items: flex-start;">
                        <div style="flex: 1;">
                            <input type="text" id="cedula" name="cedula" class="form-control"
                                   placeholder="Ej: V-11458920" value="{{ $cedulaBuscada }}"
                                   data-rules="requerido|cedula">
                        </div>
                        <button type="submit" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
            </form>

            @if($usuarioEncontrado)
                <form action="{{ route('recuperar.post') }}" method="POST" novalidate
                      style="border-top: 1px solid #f1f5f9; padding-top: 16px;">
                    @csrf
                    <input type="hidden" name="cedula" value="{{ $usuarioEncontrado->cedula }}">

                    <div class="form-group">
                        <label>Pregunta de Seguridad</label>
                        <div style="padding: 10px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-weight: 600; color: #0f172a;">
                            {{ $usuarioEncontrado->pregunta_seguridad }}
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="respuesta_seguridad">Respuesta</label>
                        <input type="text" id="respuesta_seguridad" name="respuesta_seguridad"
                               class="form-control" placeholder="Escriba su respuesta"
                               data-rules="requerido|min_len:2">
                    </div>

                    <div class="form-group">
                        <label for="nueva_password">Nueva Contraseña</label>
                        <input type="password" id="nueva_password" name="nueva_password"
                               class="form-control" placeholder="Mínimo 6 caracteres"
                               data-rules="requerido|min_len:6">
                    </div>

                    <div class="form-group">
                        <label for="nueva_password_confirmation">Confirmar Contraseña</label>
                        <input type="password" id="nueva_password_confirmation" name="nueva_password_confirmation"
                               class="form-control" placeholder="Repita la nueva contraseña"
                               data-rules="requerido|min_len:6">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        Actualizar Contraseña
                    </button>
                </form>
            @endif

            <div style="margin-top: 18px; text-align: center;">
                <a href="{{ route('login') }}" class="btn btn-outline btn-sm">Volver al inicio de sesión</a>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('js/validaciones.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if($errors->any() || session('error'))
        const errs = @json($errors->all());
        const flashErr = @json(session('error'));
        if (flashErr) errs.unshift(flashErr);
        if (errs.length === 1) {
            window.mostrarErrorSwal(errs[0], 'Recuperación de acceso');
        } else {
            window.mostrarErrorSwal('Verifique los datos ingresados:', 'Recuperación de acceso', errs);
        }
    @elseif($cedulaBuscada && !$usuarioEncontrado)
        window.mostrarErrorSwal('No se encontró ninguna cuenta activa con la cédula ' + @json($cedulaBuscada) + '.', 'Usuario no encontrado');
    @endif
});
</script>
</body>
</html>

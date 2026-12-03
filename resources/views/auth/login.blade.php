<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — Panadería y Pastelería "El Señor", C.A.</title>
    <link rel="stylesheet" href="{{ asset('css/panaderia.css') }}">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="brand-logo">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2a9 9 0 0 0-9 9c0 3.1 1.6 5.8 4 7.4V20a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1.6c2.4-1.6 4-4.3 4-7.4a9 9 0 0 0-9-9z"/>
                    <path d="M9 7c1 1.5 1 3.5 0 5"/>
                    <path d="M15 7c1 1.5 1 3.5 0 5"/>
                </svg>
            </div>
            <h1>Panadería y Pastelería "El Señor", C.A.</h1>
            <p>Control de Horneado, Almacén y Ventas Diarias</p>
        </div>

        <div class="auth-body">
            <form action="{{ route('login.post') }}" method="POST" id="loginForm" novalidate autocomplete="off">
                @csrf
                <div class="form-group">
                    <label for="identificador">Cédula o Correo Electrónico</label>
                    <input type="text" id="identificador" name="identificador" class="form-control"
                           placeholder="Ej: V-11458920 o admin@elsenor.com"
                           data-label="Cédula o Correo"
                           data-rules="requerido|min_len:5"
                           value="{{ old('identificador') }}" autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <div class="password-input-wrapper">
                        <input type="password" id="password" name="password" class="form-control"
                               style="padding-right: 42px;"
                               placeholder="••••••••"
                               data-label="Contraseña"
                               data-rules="requerido|min_len:6">
                        <button type="button" class="password-toggle-btn" onclick="alternarVistaPassword()" id="btnTogglePass" title="Mostrar u ocultar contraseña" aria-label="Mostrar u ocultar contraseña">
                            <svg id="iconEyeOpen" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg id="iconEyeClosed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin: 16px 0 20px;">
                    <label style="font-size: 12.5px; color: #574133; display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="remember"> Recordarme
                    </label>
                    <a href="{{ route('recuperar.form') }}" style="font-size: 12.5px; font-weight: 700;">
                        ¿Olvidó su contraseña?
                    </a>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 14px;">
                    Entrar a la Panadería
                </button>
            </form>

            <div style="margin-top: 22px; padding-top: 18px; border-top: 1px solid #eadfce;">
                <div style="font-size: 11.5px; font-weight: 700; color: #7c6555; margin-bottom: 10px; text-align: center; text-transform: uppercase; letter-spacing: 0.05em;">
                    Entrar rápido como:
                </div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;">
                    <button type="button" class="btn btn-outline btn-sm"
                            onclick="cargarDemo('V-11458920', 'admin123')">
                        Gerente
                    </button>
                    <button type="button" class="btn btn-outline btn-sm"
                            onclick="cargarDemo('V-18945120', 'panadero123')">
                        Panadero
                    </button>
                    <button type="button" class="btn btn-outline btn-sm"
                            onclick="cargarDemo('V-27451890', 'cajero123')">
                        Cajero
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function cargarDemo(usuario, clave) {
    document.getElementById('identificador').value = usuario;
    document.getElementById('password').value = clave;
    document.getElementById('loginForm').submit();
}

function alternarVistaPassword() {
    const input = document.getElementById('password');
    const eyeOpen = document.getElementById('iconEyeOpen');
    const eyeClosed = document.getElementById('iconEyeClosed');
    const btn = document.getElementById('btnTogglePass');
    if (input.type === 'password') {
        input.type = 'text';
        eyeOpen.style.display = 'none';
        eyeClosed.style.display = 'block';
        btn.classList.add('active');
    } else {
        input.type = 'password';
        eyeOpen.style.display = 'block';
        eyeClosed.style.display = 'none';
        btn.classList.remove('active');
    }
}
</script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('js/validaciones.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(session('exito'))
        window.mostrarExitoSwal(@json(session('exito')), 'Sesión');
    @elseif($errors->any() || session('error'))
        const errs = @json($errors->all());
        const flashErr = @json(session('error'));
        if (flashErr) errs.unshift(flashErr);
        if (errs.length === 1) {
            window.mostrarErrorSwal(errs[0], 'Acceso denegado');
        } else {
            window.mostrarErrorSwal('Revise sus credenciales:', 'Acceso denegado', errs);
        }
    @endif
});
</script>
</body>
</html>

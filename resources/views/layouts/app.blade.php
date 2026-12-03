<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Inicio') — Panadería y Pastelería "El Señor", C.A.</title>
    <link rel="stylesheet" href="{{ asset('css/panaderia.css') }}">
</head>
<body>
<div class="layout-wrapper">
    <!-- Barra Lateral con Identidad de Panadería -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo" title="Panadería El Señor, C.A.">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2a9 9 0 0 0-9 9c0 3.1 1.6 5.8 4 7.4V20a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1.6c2.4-1.6 4-4.3 4-7.4a9 9 0 0 0-9-9z"/>
                    <path d="M9 7c1 1.5 1 3.5 0 5"/>
                    <path d="M15 7c1 1.5 1 3.5 0 5"/>
                </svg>
            </div>
            <div class="brand-text">
                <h1>Panadería "El Señor"</h1>
                <span>Gestión e Inventario</span>
            </div>
        </div>

        @auth
            <nav class="sidebar-nav">
                <div class="nav-section-title">Principal</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Inicio</span>
                </a>

                @if(in_array(auth()->user()->rol, ['administrador', 'cajero']))
                    <a href="{{ route('pos.index') }}" class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Punto de Venta</span>
                    </a>
                @endif

                <a href="{{ route('encargos.index') }}" class="nav-link {{ request()->routeIs('encargos.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15.546c-.523 0-1.046.151-1.5.454a2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.701 2.701 0 00-1.5-.454M9 6v2m3-2v2m3-2v2M9 3h.01M12 3h.01M15 3h.01M21 21v-7a2 2 0 00-2-2H5a2 2 0 00-2 2v7h18zm-3-9v-2a2 2 0 00-2-2H8a2 2 0 00-2 2v2h12z"/></svg>
                    <span>Encargos y Pedidos</span>
                </a>

                <div class="nav-section-title">Operaciones</div>
                @if(in_array(auth()->user()->rol, ['administrador', 'panadero']))
                    <a href="{{ route('insumos.index') }}" class="nav-link {{ request()->routeIs('insumos.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span>Almacén de Insumos</span>
                    </a>
                    <a href="{{ route('produccion.index') }}" class="nav-link {{ request()->routeIs('produccion.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                        <span>Producción y Recetas</span>
                    </a>
                @endif

                <a href="{{ route('productos.index') }}" class="nav-link {{ request()->routeIs('productos.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    <span>Productos y Mermas</span>
                </a>

                @if(auth()->user()->rol === 'administrador')
                    <a href="{{ route('compras.index') }}" class="nav-link {{ request()->routeIs('compras.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <span>Compras y Proveedores</span>
                    </a>
                @endif

                @if(in_array(auth()->user()->rol, ['administrador', 'cajero']))
                    <div class="nav-section-title">Administración</div>
                    <a href="{{ route('reportes.index') }}" class="nav-link {{ request()->routeIs('reportes.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Historial y Reportes</span>
                    </a>
                @endif

                @if(auth()->user()->rol === 'administrador')
                    <a href="{{ route('usuarios.index') }}" class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span>Usuarios</span>
                    </a>
                @endif
            </nav>

            <div class="sidebar-footer">
                <div class="user-profile-mini">
                    <div class="user-avatar">
                        {{ strtoupper(substr(auth()->user()->nombre, 0, 1)) }}
                    </div>
                    <div class="user-meta">
                        <strong>{{ auth()->user()->nombre }}</strong>
                        <span>{{ ucfirst(auth()->user()->rol) }} • {{ auth()->user()->cedula }}</span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-logout-icon" title="Cerrar sesión">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        @endauth
    </aside>

    <!-- Área Principal -->
    <div class="main-area">
        <header class="topbar">
            <div class="topbar-title">
                <h2>@yield('encabezado', 'Inicio')</h2>
            </div>

            @auth
                <div class="topbar-actions">
                    <div class="bcv-widget" title="Actualizada automáticamente con la tasa oficial del BCV">
                        <span class="bcv-live-dot"></span>
                        <span class="bcv-label">Tasa Oficial BCV:</span>
                        <strong class="bcv-value">Bs. {{ number_format(\App\Models\Configuracion::tasaBcv(), 2) }} / $</strong>
                    </div>
                </div>
            @endauth
        </header>

        <main class="content-container">
            @yield('contenido')
        </main>
    </div>
</div>

<script>
function abrirModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}
function cerrarModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}
window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop.open').forEach(m => m.classList.remove('open'));
    }
});
document.addEventListener('click', function(e) {
    if (e.target && e.target.classList && e.target.classList.contains('modal-backdrop') && e.target.classList.contains('open')) {
        e.target.classList.remove('open');
    }
});
function togglePasswordField(btn, inputId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';
    btn.classList.toggle('active', mostrar);
}
</script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('js/validaciones.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(($errors->any() || session('error')) && old('_modal_id'))
        abrirModal(@json(old('_modal_id')));
    @endif

    @if(session('exito'))
        if (window.mostrarExitoSwal) {
            window.mostrarExitoSwal(@json(session('exito')), '¡Listo!');
        }
    @elseif($errors->any() || session('error'))
        const listaErroresServidor = @json($errors->all());
        const mensajeErrorServidor = @json(session('error'));
        if (mensajeErrorServidor) {
            listaErroresServidor.unshift(mensajeErrorServidor);
        }
        if (window.mostrarErrorSwal) {
            if (listaErroresServidor.length === 1) {
                window.mostrarErrorSwal(listaErroresServidor[0], 'Verifique los datos');
            } else {
                window.mostrarErrorSwal('Se encontraron los siguientes detalles:', 'Verifique los datos', listaErroresServidor);
            }
        }
    @endif
});
</script>
@stack('scripts')
</body>
</html>

@extends('layouts.app')

@section('titulo', 'Usuarios')
@section('encabezado', 'Usuarios y Permisos del Sistema')

@section('contenido')
<div class="page-toolbar">
    <div class="page-toolbar-left">
        <span style="color: #7c6555; font-weight: 600;">Personal con acceso registrado en el sistema</span>
    </div>
    <div class="page-toolbar-right">
        <button type="button" class="btn btn-primary" onclick="abrirModal('modalNuevoUsuario')">
            + Nuevo Usuario
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Cédula</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Pregunta de Seguridad</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($usuarios as $u)
                        <tr>
                            <td><strong>{{ $u->cedula }}</strong></td>
                            <td><strong>{{ $u->nombre }}</strong></td>
                            <td>{{ $u->email }}</td>
                            <td><span class="badge badge-info">{{ $u->etiquetaRol() }}</span></td>
                            <td>{{ $u->pregunta_seguridad }}</td>
                            <td>
                                @if($u->activo)
                                    <span class="badge badge-optimo">Activo</span>
                                @else
                                    <span class="badge badge-critico">Inactivo</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @if(auth()->id() !== $u->id)
                                    <form action="{{ route('usuarios.estado', $u) }}" method="POST"
                                          data-swal-title="¿{{ $u->activo ? 'Desactivar' : 'Activar' }} cuenta?"
                                          data-swal-confirm="¿Confirma {{ $u->activo ? 'desactivar' : 'activar' }} el acceso de {{ $u->nombre }} ({{ $u->cedula }})?"
                                          data-swal-icon="warning"
                                          data-swal-btn="Sí, {{ $u->activo ? 'desactivar' : 'activar' }}"
                                          data-swal-color="{{ $u->activo ? '#e11d48' : '#059669' }}"
                                          data-swal-danger="{{ $u->activo ? 'true' : 'false' }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            {{ $u->activo ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                @else
                                    <span style="font-size: 12px; color: #94a3b8;">Sesión actual</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bitácora de Seguridad y Auditoría de Acciones Críticas -->
<div class="card">
    <div class="card-header">
        <div>
            <h3>🛡️ Bitácora de Seguridad y Auditoría del Sistema</h3>
            <span style="font-size: 12px; color: #7c6555;">
                Registro inalterable de inicios de sesión, anulaciones de facturas, agendamiento de encargos y operaciones críticas.
            </span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Módulo</th>
                        <th>Evento / Acción</th>
                        <th>Detalle Auditado</th>
                        <th>Usuario Responsable</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bitacora as $evento)
                        <tr>
                            <td>{{ $evento->fecha->format('d/m/Y h:i:s A') }}</td>
                            <td><strong>{{ $evento->modulo }}</strong></td>
                            <td>
                                @if(str_contains($evento->accion, 'ANULACION'))
                                    <span class="badge badge-critico">{{ $evento->accion }}</span>
                                @else
                                    <span class="badge badge-info">{{ $evento->accion }}</span>
                                @endif
                            </td>
                            <td>{{ $evento->detalle }}</td>
                            <td><strong>{{ $evento->usuario?->nombre ?? 'Sistema' }}</strong></td>
                            <td>{{ $evento->ip }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 22px; color: #7c6555;">
                                Sin eventos de seguridad registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Nuevo Usuario -->
<div class="modal-backdrop" id="modalNuevoUsuario">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Registrar Nuevo Usuario</h3>
            <button type="button" class="modal-close" onclick="cerrarModal('modalNuevoUsuario')">✕</button>
        </div>
        <div class="modal-body">
            <form action="{{ route('usuarios.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_modal_id" value="modalNuevoUsuario">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nombre y Apellido</label>
                        <input type="text" name="nombre" class="form-control"
                               placeholder="Ej: Ana Gómez" value="{{ old('nombre') }}"
                               data-rules="requerido|solo_letras|min_len:3">
                    </div>
                    <div class="form-group">
                        <label>Cédula</label>
                        <input type="text" name="cedula" class="form-control"
                               placeholder="Ej: V-24123456" value="{{ old('cedula') }}"
                               data-rules="requerido|cedula">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Correo Electrónico</label>
                        <input type="text" name="email" class="form-control"
                               placeholder="Ej: ana@panaderia.com" value="{{ old('email') }}"
                               data-rules="requerido|email">
                    </div>
                    <div class="form-group">
                        <label>Rol Operativo</label>
                        <select name="rol" class="form-control" data-rules="requerido">
                            <option value="cajero">Cajero / Atención en Mostrador</option>
                            <option value="panadero">Maestro Panadero (Producción)</option>
                            <option value="administrador">Administrador / Gerente</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Contraseña</label>
                        <div class="password-input-wrapper">
                            <input type="password" name="password" id="nuevoUsuarioPassword" class="form-control"
                                   style="padding-right: 40px;"
                                   placeholder="Mínimo 6 caracteres"
                                   data-rules="requerido|min_len:6">
                            <button type="button" class="password-toggle-btn" title="Mostrar u ocultar contraseña"
                                    onclick="togglePasswordField(this, 'nuevoUsuarioPassword')">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Pregunta de Seguridad</label>
                        <input type="text" name="pregunta_seguridad" class="form-control"
                               placeholder="Ej: ¿Nombre de su primera mascota?"
                               value="{{ old('pregunta_seguridad') }}"
                               data-rules="requerido|min_len:5">
                    </div>
                </div>

                <div class="form-group">
                    <label>Respuesta de Seguridad</label>
                    <input type="text" name="respuesta_seguridad" class="form-control"
                           placeholder="Respuesta para recuperación de acceso"
                           value="{{ old('respuesta_seguridad') }}"
                           data-rules="requerido|min_len:2">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                    <button type="button" class="btn btn-outline" onclick="cerrarModal('modalNuevoUsuario')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

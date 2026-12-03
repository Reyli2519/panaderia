<?php

namespace App\Http\Controllers;

use App\Models\BitacoraSeguridad;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function mostrarLogin(Request $request): View|RedirectResponse
    {
        // Si el usuario vuelve al formulario de login teniendo una sesión previa, cerrarla para exigir autenticación real
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return view('auth.login');
    }

    public function iniciarSesion(Request $request): RedirectResponse
    {
        // Si existía una sesión previa activa en el navegador, cerrarla antes de validar las nuevas credenciales
        if (Auth::check()) {
            Auth::logout();
        }

        $datos = $request->validate([
            'identificador' => ['required', 'string', 'min:5', 'max:120'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'identificador.required' => 'Por favor ingrese su número de Cédula (Ej: V-11458920) o Correo Electrónico.',
            'identificador.min' => 'El identificador debe tener al menos 5 caracteres.',
            'password.required' => 'Por favor ingrese su contraseña de acceso.',
            'password.min' => 'La contraseña debe contener al menos 6 caracteres.',
        ]);

        $identificador = trim($datos['identificador']);
        if (preg_match('/^\d{6,10}$/', $identificador)) {
            $identificador = 'V-'.$identificador;
        } elseif (preg_match('/^[vejg]-?\d{6,10}$/i', $identificador)) {
            $limpio = strtoupper(str_replace('-', '', $identificador));
            $identificador = substr($limpio, 0, 1).'-'.substr($limpio, 1);
        }

        $llaveIntentos = 'login_attempt:'.Str::lower($identificador).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($llaveIntentos, 5)) {
            $segundos = RateLimiter::availableIn($llaveIntentos);

            return back()
                ->withInput($request->only('identificador'))
                ->with('error', "Demasiados intentos fallidos. Por seguridad, el acceso está bloqueado temporalmente por {$segundos} segundos.");
        }

        // Validar que el identificador tenga formato de Cédula venezolana o Correo Electrónico válido
        $esCedula = (bool) preg_match('/^[VEJG]-\d{6,10}$/i', $identificador);
        $esCorreo = filter_var($identificador, FILTER_VALIDATE_EMAIL) !== false;

        if (! $esCedula && ! $esCorreo) {
            RateLimiter::hit($llaveIntentos, 60);

            return back()
                ->withInput($request->only('identificador'))
                ->with('error', 'Formato de usuario inválido. Ingrese una Cédula válida (Ej: V-11458920) o un Correo Electrónico.');
        }

        $usuario = User::query()
            ->where(function ($query) use ($identificador, $esCedula) {
                if ($esCedula) {
                    $query->where('cedula', strtoupper($identificador));
                } else {
                    $query->where('email', strtolower($identificador));
                }
            })
            ->first();

        // Verificación estricta de existencia de usuario y coincidencia exacta de hash bcrypt
        if (! $usuario || ! Hash::check($datos['password'], (string) $usuario->password)) {
            RateLimiter::hit($llaveIntentos, 60);
            $restantes = RateLimiter::remaining($llaveIntentos, 5);

            BitacoraSeguridad::registrar(
                'Autenticación',
                'INTENTO_FALLIDO_LOGIN',
                "Intento de inicio de sesión rechazado para el identificador «{$identificador}».",
                $usuario?->id
            );

            return back()
                ->withInput(['identificador' => $identificador])
                ->with('error', "Credenciales incorrectas: La cédula/correo o la contraseña no coinciden. (Intentos restantes: {$restantes})");
        }

        if (! $usuario->activo) {
            return back()
                ->withInput(['identificador' => $identificador])
                ->with('error', 'Acceso denegado: Este usuario se encuentra desactivado. Contacte al Administrador.');
        }

        RateLimiter::clear($llaveIntentos);
        Auth::login($usuario, $request->boolean('remember'));
        $request->session()->regenerate();

        BitacoraSeguridad::registrar(
            'Autenticación',
            'INICIO_SESION',
            "Inicio de sesión exitoso de {$usuario->nombre} (Rol: {$usuario->rol}).",
            $usuario->id
        );

        return redirect()->route('dashboard')->with('exito', '¡Bienvenido(a), '.$usuario->nombre.'!');
    }

    public function cerrarSesion(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            $u = Auth::user();
            BitacoraSeguridad::registrar(
                'Autenticación',
                'CIERRE_SESION',
                "Cierre de sesión de {$u->nombre} ({$u->cedula}).",
                $u->id
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('exito', 'Sesión cerrada correctamente.');
    }

    public function mostrarRecuperacion(Request $request): View
    {
        $usuarioEncontrado = null;
        $cedulaBuscada = $request->query('cedula');
        if ($request->filled('cedula')) {
            $limpia = strtoupper(trim((string) $cedulaBuscada));
            if (preg_match('/^\d{6,10}$/', $limpia)) {
                $limpia = 'V-'.$limpia;
            } elseif (preg_match('/^[VEJG]\d{6,10}$/', $limpia)) {
                $limpia = substr($limpia, 0, 1).'-'.substr($limpia, 1);
            }
            $cedulaBuscada = $limpia;

            $usuarioEncontrado = User::query()
                ->where('cedula', $limpia)
                ->where('activo', true)
                ->first();
        }

        return view('auth.recuperar', [
            'usuarioEncontrado' => $usuarioEncontrado,
            'cedulaBuscada' => $cedulaBuscada,
        ]);
    }

    public function restablecerPorPregunta(Request $request): RedirectResponse
    {
        $cedulaInput = strtoupper(trim((string) $request->input('cedula')));
        if (preg_match('/^\d{6,10}$/', $cedulaInput)) {
            $cedulaInput = 'V-'.$cedulaInput;
        } elseif (preg_match('/^[VEJG]\d{6,10}$/', $cedulaInput)) {
            $cedulaInput = substr($cedulaInput, 0, 1).'-'.substr($cedulaInput, 1);
        }
        $request->merge(['cedula' => $cedulaInput]);

        $datos = $request->validate([
            'cedula' => ['required', 'string', 'regex:/^[VEJG]-(?!0+$)\d{6,10}$/i'],
            'respuesta_seguridad' => ['required', 'string', 'min:2', 'max:255'],
            'nueva_password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], [
            'cedula.required' => 'La cédula de identidad es obligatoria.',
            'cedula.regex' => 'El formato de la cédula debe ser V-12345678 o E-12345678.',
            'respuesta_seguridad.required' => 'Debe escribir la respuesta a su pregunta de seguridad.',
            'nueva_password.required' => 'Debe ingresar una nueva contraseña.',
            'nueva_password.min' => 'La nueva contraseña debe tener un mínimo de 6 caracteres.',
            'nueva_password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ]);

        $llaveRec = 'recuperar_clave:'.Str::lower($datos['cedula']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($llaveRec, 5)) {
            $segundos = RateLimiter::availableIn($llaveRec);

            return back()
                ->withInput(['cedula' => $datos['cedula']])
                ->with('error', "Demasiados intentos de recuperación. Por seguridad, espere {$segundos} segundos.");
        }

        $usuario = User::query()->where('cedula', strtoupper(trim($datos['cedula'])))->first();

        if (! $usuario || ! $usuario->activo) {
            RateLimiter::hit($llaveRec, 120);

            return back()->with('error', 'No se encontró una cuenta activa con la cédula indicada.');
        }

        $respuestaEsperada = mb_strtolower(trim((string) $usuario->respuesta_seguridad));
        $respuestaIngresada = mb_strtolower(trim($datos['respuesta_seguridad']));

        if ($respuestaEsperada === '' || ! hash_equals($respuestaEsperada, $respuestaIngresada)) {
            RateLimiter::hit($llaveRec, 120);
            $restantes = RateLimiter::remaining($llaveRec, 5);

            BitacoraSeguridad::registrar(
                'Seguridad',
                'INTENTO_FALLIDO_RECUPERACION',
                "Respuesta de seguridad incorrecta al intentar restablecer la clave de {$usuario->cedula}.",
                $usuario->id
            );

            return back()
                ->withInput(['cedula' => $datos['cedula']])
                ->with('error', "La respuesta a la pregunta de seguridad no coincide. (Intentos restantes: {$restantes})");
        }

        RateLimiter::clear($llaveRec);

        $usuario->update([
            'password' => Hash::make($datos['nueva_password']),
        ]);

        BitacoraSeguridad::registrar(
            'Seguridad',
            'CAMBIO_CLAVE_RECUPERACION',
            "Contraseña restablecida mediante pregunta de seguridad para {$usuario->nombre} ({$usuario->cedula}).",
            $usuario->id
        );

        return redirect()->route('login')->with('exito', 'Contraseña actualizada con éxito. Ya puede iniciar sesión.');
    }

    public function indexUsuarios(): View
    {
        $usuarios = User::query()->orderBy('id')->get();
        $bitacora = BitacoraSeguridad::query()->with('usuario')->latest('fecha')->limit(35)->get();

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'bitacora' => $bitacora,
        ]);
    }

    public function guardarUsuario(Request $request): RedirectResponse
    {
        $request->merge([
            'cedula' => strtoupper(trim((string) $request->input('cedula'))),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[\pL\s\.\'-]+$/u'],
            'cedula' => ['required', 'string', 'max:25', 'regex:/^[VEJG]-(?!0+$)\d{6,10}$/i', 'unique:usuarios,cedula'],
            'email' => ['required', 'email', 'max:120', 'unique:usuarios,email'],
            'rol' => ['required', 'in:administrador,panadero,cajero'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'pregunta_seguridad' => ['required', 'string', 'min:5', 'max:255'],
            'respuesta_seguridad' => ['required', 'string', 'min:2', 'max:255'],
        ], [
            'nombre.required' => 'El nombre y apellido del trabajador son obligatorios.',
            'nombre.min' => 'El nombre debe contener al menos 3 caracteres.',
            'nombre.regex' => 'El nombre solo debe contener letras y espacios.',
            'cedula.required' => 'El número de cédula es obligatorio.',
            'cedula.regex' => 'La cédula debe ser real y tener formato venezolano válido (Ej: V-24123456).',
            'cedula.unique' => 'Ya existe un usuario registrado con esta cédula.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingrese una dirección de correo electrónico válida.',
            'email.unique' => 'Este correo electrónico ya está asignado a otro usuario.',
            'rol.required' => 'Seleccione el rol operativo del trabajador.',
            'password.required' => 'Debe asignar una contraseña inicial.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'pregunta_seguridad.required' => 'La pregunta de seguridad es obligatoria para recuperación de acceso.',
            'pregunta_seguridad.min' => 'La pregunta de seguridad debe tener al menos 5 caracteres.',
            'respuesta_seguridad.required' => 'La respuesta de seguridad es obligatoria.',
            'respuesta_seguridad.min' => 'La respuesta de seguridad debe tener al menos 2 caracteres.',
        ]);

        $nuevo = User::query()->create([
            'nombre' => trim($datos['nombre']),
            'cedula' => strtoupper(trim($datos['cedula'])),
            'email' => strtolower(trim($datos['email'])),
            'rol' => $datos['rol'],
            'password' => Hash::make($datos['password']),
            'pregunta_seguridad' => trim($datos['pregunta_seguridad']),
            'respuesta_seguridad' => mb_strtolower(trim($datos['respuesta_seguridad'])),
            'activo' => true,
        ]);

        BitacoraSeguridad::registrar(
            'Usuarios',
            'CREACION_USUARIO',
            "Nuevo usuario registrado: {$nuevo->nombre} ({$nuevo->cedula}) con rol «{$nuevo->rol}»."
        );

        return redirect()->route('usuarios.index')->with('exito', 'Usuario registrado exitosamente.');
    }

    public function alternarEstadoUsuario(User $usuario): RedirectResponse
    {
        if (Auth::id() === $usuario->id) {
            return back()->with('error', 'No puede desactivar su propia cuenta activa.');
        }

        $nuevoEstado = ! $usuario->activo;
        $usuario->update([
            'activo' => $nuevoEstado,
        ]);

        BitacoraSeguridad::registrar(
            'Usuarios',
            $nuevoEstado ? 'ACTIVACION_USUARIO' : 'DESACTIVACION_USUARIO',
            "Cuenta de {$usuario->nombre} ({$usuario->cedula}) marcada como ".($nuevoEstado ? 'ACTIVA' : 'INACTIVA').'.'
        );

        return back()->with('exito', 'Estado del usuario '.$usuario->nombre.' actualizado.');
    }
}

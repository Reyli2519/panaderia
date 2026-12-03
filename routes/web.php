<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompraProveedorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EncargoController;
use App\Http\Controllers\InsumoController;
use App\Http\Controllers\PosVentaController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ReporteKardexController;
use Illuminate\Support\Facades\Route;

// Rutas Públicas de Autenticación y Recuperación por Pregunta de Seguridad
Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
Route::post('/login', [AuthController::class, 'iniciarSesion'])->name('login.post');
Route::get('/recuperar-clave', [AuthController::class, 'mostrarRecuperacion'])->name('recuperar.form');
Route::post('/recuperar-clave', [AuthController::class, 'restablecerPorPregunta'])->name('recuperar.post');

// Rutas Protegidas del Sistema Automatizado Panadería "El Señor", C.A.
Route::middleware(['rol'])->group(function () {
    Route::post('/logout', [AuthController::class, 'cerrarSesion'])->name('logout');

    // Inicio
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Módulo de Encargos y Pedidos Especiales (Visible para Administrador, Cajero y Panadero)
    Route::get('/encargos', [EncargoController::class, 'index'])->name('encargos.index');
    Route::patch('/encargos/{encargo}/estado', [EncargoController::class, 'actualizarEstado'])->name('encargos.estado');

    // Módulo 1 y 2: Operaciones de Panadería (Administrador y Maestro Panadero)
    Route::middleware(['rol:administrador,panadero'])->group(function () {
        Route::get('/insumos', [InsumoController::class, 'index'])->name('insumos.index');
        Route::post('/insumos/retirar', [InsumoController::class, 'retirarDeAlmacen'])->name('insumos.retirar');

        Route::get('/produccion', [ProduccionController::class, 'index'])->name('produccion.index');
        Route::post('/produccion/recetas', [ProduccionController::class, 'guardarIngredienteReceta'])->name('produccion.recetas.store');
        Route::delete('/produccion/recetas/{receta}', [ProduccionController::class, 'eliminarIngredienteReceta'])->name('produccion.recetas.destroy');
        Route::post('/produccion/ordenes', [ProduccionController::class, 'procesarOrden'])->name('produccion.ordenes.store');
    });

    // Módulo 3: Inventario de Productos Terminados y Control de Mermas
    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::middleware(['rol:administrador,panadero'])->group(function () {
        Route::post('/productos/mermas', [ProductoController::class, 'registrarMerma'])->name('productos.mermas.store');
    });

    // Funciones Exclusivas del Administrador (Tasa BCV, Catálogos, Precios, Compras, Usuarios y Anulaciones)
    Route::middleware(['rol:administrador'])->group(function () {
        Route::post('/configuracion/tasa-bcv', [DashboardController::class, 'actualizarTasaBcv'])->name('configuracion.tasa');
        Route::post('/configuracion/tasa-bcv/sincronizar', [DashboardController::class, 'sincronizarTasaApi'])->name('configuracion.tasa.sync');
        Route::post('/insumos', [InsumoController::class, 'store'])->name('insumos.store');
        Route::put('/insumos/{insumo}', [InsumoController::class, 'update'])->name('insumos.update');

        Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
        Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');

        Route::get('/compras', [CompraProveedorController::class, 'index'])->name('compras.index');
        Route::post('/proveedores', [CompraProveedorController::class, 'guardarProveedor'])->name('proveedores.store');
        Route::post('/compras', [CompraProveedorController::class, 'registrarCompra'])->name('compras.store');

        Route::post('/ventas/{venta}/anular', [PosVentaController::class, 'anularFactura'])->name('pos.anular');

        // Gestión de Usuarios, Roles y Bitácora de Seguridad
        Route::get('/usuarios', [AuthController::class, 'indexUsuarios'])->name('usuarios.index');
        Route::post('/usuarios', [AuthController::class, 'guardarUsuario'])->name('usuarios.store');
        Route::patch('/usuarios/{usuario}/estado', [AuthController::class, 'alternarEstadoUsuario'])->name('usuarios.estado');
    });

    // Módulo 5: Punto de Venta (POS), Agendamiento de Encargos y Reportes PDF (Administrador y Cajero)
    Route::middleware(['rol:administrador,cajero'])->group(function () {
        Route::get('/pos', [PosVentaController::class, 'index'])->name('pos.index');
        Route::post('/pos/facturar', [PosVentaController::class, 'facturar'])->name('pos.facturar');
        Route::get('/ventas/{venta}/factura', [PosVentaController::class, 'mostrarFactura'])->name('pos.factura');

        Route::post('/encargos', [EncargoController::class, 'store'])->name('encargos.store');
    });

    // Auditoría de Movimientos (Administrador y Cajero) y Reportes PDF (validados por rol en el controlador)
    Route::middleware(['rol:administrador,cajero'])->group(function () {
        Route::get('/reportes', [ReporteKardexController::class, 'index'])->name('reportes.index');
    });
    Route::middleware(['rol:administrador,cajero,panadero'])->group(function () {
        Route::get('/reportes/pdf/{tipo}', [ReporteKardexController::class, 'exportarPdf'])->name('reportes.pdf');
    });
});

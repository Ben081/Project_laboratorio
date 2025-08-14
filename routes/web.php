<?php

/* use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;


use App\Http\Controllers\GoogleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\EncargadoController;




Route::get('/', fn() => Inertia::render('Login'))->name('login');


Route::get('/login', fn() => redirect()->route('login'));


Route::get('/registro', fn() => Inertia::render('RegistroUser'))->name('registro.show');


Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);


Route::post('/users', function (\Illuminate\Http\Request $request) {
    \App\Models\User::create([
        'name' => $request->name,
        'apellido_paterno' => $request->apellido_paterno,
        'apellido_materno' => $request->apellido_materno,
        'email' => $request->email,
        'avatar' => '',
        'tipo' => 1,
        'activo' => true,
    ]);
    return redirect('/login');
})->name('users.store');


Route::get('/qr/{token}', [AsistenciaController::class, 'procesarQr'])->name('qr.escanear');


Route::get('/asistencia', fn() => Inertia::render('Asistencia'))->name('asistencia.index');



Route::middleware(['auth'])->group(function () {


    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');


    Route::post('/logout', function () {
        Auth::logout();
        return redirect()->route('login');
    })->name('logout');


    Route::post('/completar-datos-externo', [DashboardController::class, 'completarDatosExterno'])
        ->name('completar.datos.externo');

    Route::post('/completar-datos-encargado', [DashboardController::class, 'completarDatosEncargado'])
        ->name('completar.datos.encargado');

    Route::post('/encargado/completar-datos', [EncargadoController::class, 'completarDatos'])
        ->name('encargado.completar-datos');

    Route::middleware(['tipo_usuario:0'])->group(function () {
        Route::get('/usuarios', [UserController::class, 'index'])->name('usuarios.index');
        Route::delete('/usuarios/{id}', [UserController::class, 'destroy'])->name('usuarios.destroy');
        Route::put('/usuarios/{id}', [UserController::class, 'update'])->name('usuarios.update');
    });

    Route::middleware(['tipo_usuario:3'])->group(function () {
        Route::get('/qr-management', [QrController::class, 'index'])->name('qr.index');
        Route::post('/qr/generar', [QrController::class, 'generar'])->name('qr.generar');
        Route::get('/qr/mostrar/{id}', [QrController::class, 'mostrar'])->name('qr.mostrar');
        Route::post('/qr/desactivar/{id}', [QrController::class, 'desactivar'])->name('qr.desactivar');
    });

    Route::get('/api/qr/estadisticas', [QrController::class, 'estadisticas'])->name('api.qr.estadisticas');
    Route::get('/api/asistencias/reporte', [AsistenciaController::class, 'reporte'])->name('api.asistencias.reporte');

    Route::middleware(['tipo_usuario:1,2'])->group(function () {
        Route::get('/mis-asistencias', [AsistenciaController::class, 'misAsistencias'])->name('asistencias.mis');
    });

    Route::get('/qr-pendiente', [AsistenciaController::class, 'procesarQrPendiente'])->name('qr.pendiente');
}); */

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

use Illuminate\Support\Facades\Log;

// Controladores
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\EncargadoController;

// ==================== RUTAS PÚBLICAS ====================

// Página de login principal
Route::get('/', fn() => Inertia::render('Login'))->name('login');

// Redirección desde /login hacia la página principal
Route::get('/login', fn() => redirect()->route('login'));

// Página de registro
Route::get('/registro', fn() => Inertia::render('RegistroUser'))->name('registro.show');

// Autenticación con Google
Route::get('/auth/google', [GoogleController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

// Crear usuario desde el formulario de registro
Route::post('/users', function (\Illuminate\Http\Request $request) {
    \App\Models\User::create([
        'name' => $request->name,
        'apellido_paterno' => $request->apellido_paterno,
        'apellido_materno' => $request->apellido_materno,
        'email' => $request->email,
        'avatar' => '',
        'tipo' => 1,
        'activo' => true,
    ]);
    return redirect('/login');
})->name('users.store');

// Ruta pública para escanear QR
Route::get('/qr/{token}', [AsistenciaController::class, 'procesarQr'])->name('qr.escanear');

// Página de asistencia (pública si es solo visualización)
Route::get('/asistencia', fn() => Inertia::render('Asistencia'))->name('asistencia.index');


//para la asistencia
Route::get('/login-qr/{token}', [AsistenciaController::class, 'procesarQr'])
    ->name('qr.procesar');

// ==================== RUTAS PROTEGIDAS ====================

Route::middleware(['auth'])->group(function () {

    // ==================== DASHBOARD PRINCIPAL ====================
    // Dashboard principal - Punto único de entrada
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ==================== RUTAS DEL DASHBOARD UNIFICADO ====================
    // Estas rutas cargan la misma vista Dashboard pero con datos específicos

    // Gestión de usuarios (Admin y Encargados)
    Route::middleware(['tipo_usuario:0,3'])->group(function () {
        Route::get('/usuarios', [DashboardController::class, 'usuarios'])->name('dashboard.usuarios');
    });

    // Gestión de QR (Solo Encargados)
    Route::middleware(['tipo_usuario:3'])->group(function () {
        Route::get('/qr-management', [DashboardController::class, 'qrManagement'])->name('dashboard.qr-management');
        Route::post('/qr/generar', [DashboardController::class, 'generarQr'])->name('dashboard.qr.generar');
        Route::get('/qr/mostrar/{id}', [DashboardController::class, 'mostrarQr'])->name('dashboard.qr.mostrar');
        Route::post('/qr/desactivar/{id}', [DashboardController::class, 'desactivarQr'])->name('dashboard.qr.desactivar');

    });


    // Mis asistencias (Estudiantes y Externos)
    Route::middleware(['tipo_usuario:1,2'])->group(function () {
        Route::get('/mis-asistencias', [DashboardController::class, 'misAsistencias'])->name('dashboard.mis-asistencias');
    });

    // ==================== RUTAS DE CONFIGURACIÓN DE USUARIO ====================

    // Logout
    Route::post('/logout', function () {
        Auth::logout();
        return redirect()->route('login');
    })->name('logout');

    // Completar datos - externo y encargado
    Route::post('/completar-datos-externo', [DashboardController::class, 'completarDatosExterno'])
        ->name('completar.datos.externo');

    Route::post('/completar-datos-encargado', [DashboardController::class, 'completarDatosEncargado'])
        ->name('completar.datos.encargado');

    Route::post('/encargado/completar-datos', [EncargadoController::class, 'completarDatos'])
        ->name('encargado.completar-datos');

    // ==================== RUTAS LEGACY (Mantenidas para compatibilidad) ====================
    // Estas rutas redirigen al dashboard unificado o mantienen funcionalidad específica

    // CRUD de usuarios tradicional (solo administradores)
    Route::middleware(['tipo_usuario:0'])->group(function () {
        // Estas podrían redirigir al dashboard o mantener su funcionalidad actual
        Route::delete('/usuarios/{id}', [UserController::class, 'destroy'])->name('usuarios.destroy');
        Route::put('/usuarios/{id}', [UserController::class, 'update'])->name('usuarios.update');
    });

    // Rutas QR legacy - Redirigen al dashboard unificado
    Route::middleware(['tipo_usuario:3'])->group(function () {
        // Redirecciones para compatibilidad
        Route::get('/qr-index', fn() => redirect()->route('dashboard.qr-management'));

        // Mantener estas si tienes funcionalidad específica diferente al dashboard
        // Route::get('/qr-management-old', [QrController::class, 'index'])->name('qr.index.old');
    });

    // ==================== APIS Y SERVICIOS ====================

    // API para estadísticas (acceso general o restringido según caso)
    Route::get('/api/qr/estadisticas', [QrController::class, 'estadisticas'])->name('api.qr.estadisticas');
    Route::get('/api/asistencias/reporte', [AsistenciaController::class, 'reporte'])->name('api.asistencias.reporte');

    // Procesar QR pendiente después del login
    Route::get('/qr-pendiente', [AsistenciaController::class, 'procesarQrPendiente'])->name('qr.pendiente');

    // ==================== RUTAS DE ASISTENCIA ====================

    // Rutas adicionales para el procesamiento de asistencias
    Route::post('/asistencia/registrar', [AsistenciaController::class, 'registrar'])->name('asistencia.registrar');

    /* Route::get('/login-qr/{token}', function ($token) {
    // Guardar el token en session para usarlo después del login
    session(['qr_token_pendiente' => $token]);

    Log::info('🔗 QR escaneado, token guardado: ' . $token);
    Log::info('🔄 Redirigiendo a login con Google');

    // Redirigir al login con Google
    return redirect('/auth/google'); */
});

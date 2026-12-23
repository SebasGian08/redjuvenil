<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CelulaController;
use App\Http\Controllers\CensoController;
use App\Http\Controllers\CensoRegistroController;
use App\Http\Controllers\Configuracion\MinisterioController;
use App\Http\Controllers\Configuracion\TipoContactoController;
use App\Http\Controllers\Configuracion\TipoPersonaController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\Seguridad\PermisoController;
use App\Http\Controllers\Seguridad\RolController;
use App\Http\Controllers\Seguridad\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Acceso
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Censo: formulario público. El límite es holgado porque muchos pueden compartir el mismo wifi
Route::get('/registro', [CensoController::class, 'create'])->name('censo.create');
Route::post('/registro', [CensoController::class, 'store'])->middleware('throttle:60,1')->name('censo.store');
Route::get('/registro/gracias', [CensoController::class, 'gracias'])->name('censo.gracias');

// Sistema (requiere sesión iniciada y usuario activo)
Route::middleware(['auth', 'activo'])->group(function () {
    // Mi perfil (cualquier usuario autenticado)
    Route::get('/perfil', [PerfilController::class, 'edit'])->name('perfil.edit');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::put('/perfil/password', [PerfilController::class, 'password'])->middleware('throttle:6,1')->name('perfil.password');

    Route::get('/', function () {
        return view('inicio', [
            'totales' => [
                'personas' => \App\Models\Persona::where('estado', 1)->count(),
                'ministerios' => \DB::table('ministerios')->where('estado', 1)->count(),
                'celulas' => \DB::table('celulas')->where('estado', 1)->whereNull('deleted_at')->count(),
                'usuarios' => \App\Models\Usuario::where('estado', 1)->count(),
            ],
            'cumpleanos' => app(\App\Services\Cumpleanos::class)->proximos(7),
        ]);
    })->name('inicio');

    // Congregación
    Route::post('personas/importar/revisar', [PersonaController::class, 'importarRevisar'])->name('personas.importar.revisar');
    Route::post('personas/importar', [PersonaController::class, 'importar'])->name('personas.importar');
    Route::get('personas/exportar', [PersonaController::class, 'exportar'])->name('personas.exportar');
    Route::patch('personas/{persona}/rapido', [PersonaController::class, 'rapido'])->name('personas.rapido');
    Route::resource('personas', PersonaController::class)->except('show');

    // Verificación del censo
    Route::prefix('registro/verificacion')->name('censo.registros.')->controller(CensoRegistroController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{registro}', 'show')->name('show');
        Route::post('{registro}/aprobar', 'aprobar')->name('aprobar');
        Route::post('{registro}/rechazar', 'rechazar')->name('rechazar');
    });

    // Células
    Route::get('celulas/historial', [CelulaController::class, 'historial'])->name('celulas.historial');
    Route::resource('celulas', CelulaController::class);
    Route::prefix('celulas/{celula}')->name('celulas.')->group(function () {
        Route::post('integrantes', [CelulaController::class, 'agregarIntegrante'])->name('integrantes.agregar');
        Route::post('integrantes/{integrante}/retirar', [CelulaController::class, 'retirarIntegrante'])->name('integrantes.retirar');
        Route::post('integrantes/{integrante}/trasladar', [CelulaController::class, 'trasladarIntegrante'])->name('integrantes.trasladar');
        Route::post('responsables', [CelulaController::class, 'asignarResponsable'])->name('responsables.asignar');
        Route::post('responsables/{responsable}/quitar', [CelulaController::class, 'quitarResponsable'])->name('responsables.quitar');
    });

    // Seguimiento de integrantes (tutores y timoneos)
    Route::prefix('seguimiento')->name('seguimiento.')->controller(SeguimientoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('registros', 'registros')->name('registros');
        Route::get('celula/{celula}/persona/{persona}', 'persona')->name('persona');
        Route::post('/', 'store')->name('store');
        Route::put('{seguimiento}', 'update')->name('update');
        Route::delete('{seguimiento}', 'destroy')->name('destroy');
    });

    // Configuración (maestros)
    Route::prefix('configuracion')->group(function () {
        Route::resource('ministerios', MinisterioController::class)->except('show');

        Route::resource('tipos-persona', TipoPersonaController::class)
            ->except('show')
            ->parameters(['tipos-persona' => 'tipoPersona']);

        Route::resource('tipos-contacto', TipoContactoController::class)
            ->except('show')
            ->parameters(['tipos-contacto' => 'tipoContacto']);
    });

    // Seguridad
    Route::prefix('seguridad')->group(function () {
        Route::resource('usuarios', UsuarioController::class)->except('show');
        Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])->name('usuarios.estado');

        Route::resource('roles', RolController::class)->except('show')->parameters(['roles' => 'rol']);

        Route::resource('permisos', PermisoController::class)->except('show');
    });
});

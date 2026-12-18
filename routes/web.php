<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// --- Público ---
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/privacidad', [PublicController::class, 'privacy'])->name('privacy');

Route::get('/e/{event:token}', [PublicController::class, 'show'])->name('register.show');
Route::post('/e/{event:token}', [PublicController::class, 'store'])->middleware('throttle:registro')->name('register.store');

Route::middleware('throttle:estado')->group(function () {
    Route::get('/recibido/{accessToken}', [PublicController::class, 'received'])->name('registration.received');
    Route::get('/estado/{accessToken}', [PublicController::class, 'status'])->name('status.show');
    Route::get('/reenviar/{token}', [PublicController::class, 'resubmitForm'])->name('resubmit.show');
});
Route::post('/reenviar/{token}', [PublicController::class, 'resubmitStore'])->middleware('throttle:reenvio')->name('resubmit.store');

// --- Tareas de mantenimiento por URL (solo si defines MAINTENANCE_TOKEN; ver DESPLIEGUE.md) ---
Route::get('/mantenimiento/{token}/{task}', MaintenanceController::class)->middleware('throttle:10,1')->name('maintenance');

// --- Administrador ---
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/registros')->name('home');

        Route::get('registros', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('registros/exportar', [RegistrationController::class, 'export'])->name('registrations.export');
        Route::get('registros/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
        Route::get('registros/{registration}/ticket', [RegistrationController::class, 'ticket'])->name('registrations.ticket');
        Route::post('registros/{registration}/verificar', [RegistrationController::class, 'reverify'])->name('registrations.reverify');
        Route::post('registros/{registration}/{action}', [RegistrationController::class, 'act'])
            ->whereIn('action', ['aprobar', 'corregir', 'espera', 'rechazar', 'cancelar'])->name('registrations.act');

        Route::resource('eventos', EventController::class)->parameters(['eventos' => 'event'])->except(['show', 'destroy'])->names('events');
        Route::get('eventos/{event}/qr', [EventController::class, 'qr'])->name('events.qr');
        Route::post('eventos/{event}/folios', [EventController::class, 'importFolios'])->name('events.folios');
    });
});

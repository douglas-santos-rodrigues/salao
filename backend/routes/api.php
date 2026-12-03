<?php

use App\Http\Controllers\Api\AccountsController;
use App\Http\Controllers\Api\AgendaController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\ClientesController;
use App\Http\Controllers\Api\SessionController;
use App\Http\RequirePermanentPassword;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']))->name('api.health');
Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('api.login');
Route::post('/cadastros', [AccountsController::class, 'register'])->middleware('throttle:account-links');

Route::middleware('auth:api')->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('api.logout');
    Route::post('/senha', [SessionController::class, 'changePassword'])->middleware('throttle:login');
    Route::middleware(RequirePermanentPassword::class)->group(function (): void {
        Route::get('/agenda/profissionais/{id}/foto', [\App\Http\Controllers\ProfessionalPhotoController::class, 'agenda'])->whereNumber('id');
        Route::get('/agenda', AgendaController::class)->name('api.agenda');
        Route::get('/clientes', [ClientesController::class, 'index']);
        Route::post('/clientes', [ClientesController::class, 'store']);
        Route::put('/clientes/{id}', [ClientesController::class, 'update'])->whereNumber('id');
        Route::patch('/clientes/{id}/status', [ClientesController::class, 'status'])->whereNumber('id');
        Route::get('/servicos', [CatalogoController::class, 'servicos']);
        Route::post('/servicos', [CatalogoController::class, 'salvarServico']);
        Route::put('/servicos/{id}', [CatalogoController::class, 'salvarServico'])->whereNumber('id');
        Route::patch('/servicos/{id}/status', [CatalogoController::class, 'status'])->whereNumber('id');
        Route::get('/categorias-servicos', [CatalogoController::class, 'categorias']);
        Route::post('/categorias-servicos', [CatalogoController::class, 'salvarCategoria']);
        Route::put('/categorias-servicos/{id}', [CatalogoController::class, 'salvarCategoria'])->whereNumber('id');
        Route::get('/equipe/contas/{id}', [\App\Http\Controllers\TeamDirectoryController::class, 'form'])->whereNumber('id');
        Route::put('/equipe/contas/{id}', [\App\Http\Controllers\TeamDirectoryController::class, 'save'])->whereNumber('id');
        Route::get('/equipe/contas/{id}/foto', [\App\Http\Controllers\TeamDirectoryController::class, 'photo'])->whereNumber('id');
        Route::get('/equipe', [\App\Http\Controllers\TeamDirectoryController::class, 'index']);
        Route::post('/equipe/contas', [\App\Http\Controllers\TeamDirectoryController::class, 'save']);
        Route::post('/equipe/convites', [AccountsController::class, 'invite'])->middleware('throttle:account-links');
        Route::post('/equipe/convites/{id}/reenviar', [AccountsController::class, 'resend'])
            ->whereNumber('id')->middleware('throttle:account-links');
        Route::delete('/equipe/convites/{id}', [AccountsController::class, 'revoke'])->whereNumber('id');
        Route::post('/conta/exclusao', [AccountsController::class, 'deletion'])->middleware('throttle:login');
    });
});

Route::middleware(['auth:api', RequirePermanentPassword::class])->group(function () {
    Route::get('/link', [\App\Http\Controllers\PortalController::class, 'config']);
    Route::put('/link', [\App\Http\Controllers\PortalController::class, 'salvar']);
});

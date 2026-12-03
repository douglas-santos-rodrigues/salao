<?php

use App\Http\Controllers\WebAccountsController as Accounts;
use App\Http\Controllers\WebCatalogoController as Catalogo;
use App\Http\Controllers\WebClientesController;
use App\Http\RequirePermanentPassword;
use App\Http\ValidateWebSession;
use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');
Route::view('/entrar', 'entrar')->name('login');
Route::post('/entrar', [Accounts::class, 'signIn'])->middleware('throttle:login');

Route::view('/cadastro', 'cadastro')->name('cadastro.inicio');
Route::post('/cadastro', [Accounts::class, 'register'])->middleware('throttle:account-links');
Route::get('/cadastro/{token}', [Accounts::class, 'confirmation'])->where('token', '[0-9a-f]{64}')->name('cadastro');
Route::post('/cadastro/{token}', [Accounts::class, 'confirm'])->where('token', '[0-9a-f]{64}')->middleware('throttle:login');
Route::get('/convite/{token}', [Accounts::class, 'invitation'])->where('token', '[0-9a-f]{64}')->name('convite');
Route::post('/convite/{token}', [Accounts::class, 'accept'])->where('token', '[0-9a-f]{64}')->middleware('throttle:login');

Route::view('/exclusao-de-conta', 'exclusao')->name('exclusao');
Route::post('/exclusao-de-conta', [Accounts::class, 'deletion'])->middleware('throttle:login');

Route::middleware(['auth:web', ValidateWebSession::class])->group(function (): void {
    Route::post('/sair', [Accounts::class, 'signOut'])->name('sair');
    Route::view('/senha', 'senha')->name('senha');
    Route::post('/senha', [Accounts::class, 'changePassword'])->middleware('throttle:login');

    Route::middleware(RequirePermanentPassword::class)->group(function (): void {
        Route::get('/painel/agenda/profissionais/{id}/foto', [\App\Http\Controllers\ProfessionalPhotoController::class, 'agenda'])->whereNumber('id')->name('agenda.foto');
        Route::get('/painel', [Accounts::class, 'dashboard'])->name('painel');
        Route::get('/painel/clientes', [WebClientesController::class, 'index'])->name('painel.clientes');
        Route::get('/painel/clientes/novo', [WebClientesController::class, 'create'])->name('painel.clientes.novo');
        Route::get('/painel/clientes/{id}/editar', [WebClientesController::class, 'edit'])
            ->whereNumber('id')->name('painel.clientes.editar');
        Route::post('/painel/clientes', [WebClientesController::class, 'store'])->name('painel.clientes.criar');
        Route::put('/painel/clientes/{id}', [WebClientesController::class, 'update'])
            ->whereNumber('id')->name('painel.clientes.atualizar');
        Route::patch('/painel/clientes/{id}/status', [WebClientesController::class, 'status'])
            ->whereNumber('id')->name('painel.clientes.status');
        Route::prefix('painel/servicos')->name('painel.servicos')->group(function (): void {
            Route::get('/', [Catalogo::class, 'servicos']);
            Route::get('/novo', [Catalogo::class, 'formularioServico'])->name('.novo');
            Route::get('/{id}/editar', [Catalogo::class, 'formularioServico'])->whereNumber('id')->name('.editar');
            Route::post('/', [Catalogo::class, 'salvarServico'])->name('.criar');
            Route::put('/{id}', [Catalogo::class, 'salvarServico'])->whereNumber('id')->name('.atualizar');
            Route::patch('/{id}/status', [Catalogo::class, 'status'])->whereNumber('id')->name('.status');
            Route::prefix('categorias')->name('.categorias')->group(function (): void {
                Route::get('/', [Catalogo::class, 'categorias']);
                Route::get('/novo', [Catalogo::class, 'formularioCategoria'])->name('.novo');
                Route::get('/{id}/editar', [Catalogo::class, 'formularioCategoria'])->whereNumber('id')->name('.editar');
                Route::post('/', [Catalogo::class, 'salvarCategoria'])->name('.criar');
                Route::put('/{id}', [Catalogo::class, 'salvarCategoria'])->whereNumber('id')->name('.atualizar');
            });
        });
        Route::view('/painel/conta', 'conta')->name('painel.conta');
        Route::get('/painel/equipe/novo', [\App\Http\Controllers\TeamDirectoryController::class, 'form'])->name('equipe.novo');
        Route::get('/painel/equipe/contas/{id}/editar', [\App\Http\Controllers\TeamDirectoryController::class, 'form'])->whereNumber('id')->name('equipe.editar');
        Route::put('/painel/equipe/contas/{id}', [\App\Http\Controllers\TeamDirectoryController::class, 'save'])->whereNumber('id')->name('equipe.atualizar');
        Route::get('/painel/equipe/contas/{id}/foto', [\App\Http\Controllers\TeamDirectoryController::class, 'photo'])->whereNumber('id')->name('equipe.foto');
        Route::get('/painel/equipe', [\App\Http\Controllers\TeamDirectoryController::class, 'index'])->name('equipe');
        Route::post('/painel/equipe/contas', [\App\Http\Controllers\TeamDirectoryController::class, 'save'])->name('equipe.criar');
        Route::post('/painel/equipe/convites', [Accounts::class, 'invite'])->middleware('throttle:account-links')
            ->name('equipe.convidar');
        Route::post('/painel/equipe/convites/{id}/reenviar', [Accounts::class, 'resend'])
            ->whereNumber('id')->middleware('throttle:account-links')->name('equipe.reenviar');
        Route::delete('/painel/equipe/convites/{id}', [Accounts::class, 'revoke'])
            ->whereNumber('id')->name('equipe.revogar');
    });
});

Route::get('/agendar/{slug}', [\App\Http\Controllers\PortalController::class, 'index']);
Route::get('/agendar/{slug}/horarios', [\App\Http\Controllers\PortalController::class, 'horarios'])->middleware('throttle:60,1');
Route::post('/agendar/{slug}', [\App\Http\Controllers\PortalController::class, 'reservar'])->middleware('throttle:10,1');
Route::middleware(['auth:web', ValidateWebSession::class, RequirePermanentPassword::class])->group(function () {
    Route::get('/painel/link', [\App\Http\Controllers\PortalController::class, 'config'])->name('painel.link');
    Route::post('/painel/link', [\App\Http\Controllers\PortalController::class, 'salvar']);
});

Route::prefix('agendar/{slug}')->middleware('throttle:30,1')->group(function () {
    Route::post('/acessar', [\App\Http\Controllers\PortalController::class, 'acessarPortal'])->middleware('throttle:10,1');
    Route::get('/meus', [\App\Http\Controllers\PortalController::class, 'meus']);
    Route::post('/meus/{id}/cancelar', [\App\Http\Controllers\PortalController::class, 'cancelar'])->whereNumber('id');
    Route::post('/sair', [\App\Http\Controllers\PortalController::class, 'sairPortal']);
});

Route::get('/agendar/{slug}/profissionais/{id}/foto', [\App\Http\Controllers\ProfessionalPhotoController::class, 'portal'])->whereNumber('id')->middleware('throttle:60,1');

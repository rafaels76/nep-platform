<?php

use App\Http\Controllers\ActiveCompanyController;
use App\Http\Controllers\Admin\UserCvController;
use App\Http\Controllers\CaseAttachmentController;
use App\Http\Controllers\ProfileCvController;
use App\Http\Controllers\QuotationPrintController;
use App\Http\Controllers\ServiceRequestAttachmentController;
use App\Livewire\Admin\Catalog\Index as AdminCatalogIndex;
use App\Livewire\Admin\Catalog\NormIndex as AdminCatalogNormIndex;
use App\Livewire\Admin\Catalog\OfferingForm as AdminCatalogOfferingForm;
use App\Livewire\Admin\Catalog\OptionIndex as AdminCatalogOptionIndex;
use App\Livewire\Admin\Companies\Form as AdminCompaniesForm;
use App\Livewire\Admin\Companies\Index as AdminCompaniesIndex;
use App\Livewire\Admin\Quotations\Index as AdminQuotationsIndex;
use App\Livewire\Admin\Quotations\Parameters as AdminQuotationsParameters;
use App\Livewire\Admin\Quotations\Show as AdminQuotationsShow;
use App\Livewire\Admin\Requests\Index as AdminRequestsIndex;
use App\Livewire\Admin\Requests\Show as AdminRequestsShow;
use App\Livewire\Admin\Users\Create as AdminUsersCreate;
use App\Livewire\Admin\Users\Edit as AdminUsersEdit;
use App\Livewire\Admin\Users\Index as AdminUsersIndex;
use App\Livewire\Cases\Index as CasesIndex;
use App\Livewire\Cases\Show as CasesShow;
use App\Livewire\Catalog\Index as CatalogIndex;
use App\Livewire\Catalog\Show as CatalogShow;
use App\Livewire\Dashboard;
use App\Livewire\Quotations\Index as QuotationsIndex;
use App\Livewire\Quotations\Show as QuotationsShow;
use App\Livewire\Requests\Index as RequestsIndex;
use App\Livewire\Requests\Show as RequestsShow;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
})->name('home');

Route::get('dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('profile/cv', ProfileCvController::class)
    ->middleware(['auth'])
    ->name('profile.cv');

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/usuarios', AdminUsersIndex::class)->name('usuarios.index');
        Route::get('/usuarios/crear', AdminUsersCreate::class)->name('usuarios.create');
        Route::get('/usuarios/{user}/editar', AdminUsersEdit::class)->name('usuarios.edit');
        Route::get('/usuarios/{user}/cv', UserCvController::class)->name('usuarios.cv');
        Route::get('/empresas', AdminCompaniesIndex::class)->name('empresas.index');
        Route::get('/empresas/crear', AdminCompaniesForm::class)->name('empresas.create');
        Route::get('/empresas/{company}/editar', AdminCompaniesForm::class)->name('empresas.edit');

        Route::get('/solicitudes', AdminRequestsIndex::class)->name('solicitudes.index');
        Route::get('/solicitudes/{serviceRequest}', AdminRequestsShow::class)->name('solicitudes.show');

        Route::get('/catalogo', AdminCatalogIndex::class)->name('catalogo.index');
        Route::get('/catalogo/servicios/crear', AdminCatalogOfferingForm::class)->name('catalogo.servicios.create');
        Route::get('/catalogo/servicios/{offering}/editar', AdminCatalogOfferingForm::class)->name('catalogo.servicios.edit');
        Route::get('/catalogo/normas', AdminCatalogNormIndex::class)->name('catalogo.normas');
        Route::get('/catalogo/opciones', AdminCatalogOptionIndex::class)->name('catalogo.opciones');
    });

    // Módulo OP03: accesible a personal interno con permisos comerciales
    // (admin, OP03, Dirección). Los componentes validan el rol interno.
    Route::middleware(['auth', 'verified'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/cotizaciones', AdminQuotationsIndex::class)
                ->middleware('can:cotizaciones.ver')
                ->name('cotizaciones.index');
            Route::get('/cotizaciones/parametros', AdminQuotationsParameters::class)
                ->middleware('can:tarifas.ver')
                ->name('cotizaciones.parametros');
            Route::get('/cotizaciones/{quotation}', AdminQuotationsShow::class)
                ->middleware('can:cotizaciones.ver')
                ->name('cotizaciones.show');
        });


Route::get('/casos', CasesIndex::class)
    ->middleware(['auth', 'verified'])
    ->name('casos.index');

Route::post('/empresa-activa', ActiveCompanyController::class)
    ->middleware(['auth', 'verified'])
    ->name('empresa-activa.update');

Route::get('/casos/{caseId}', CasesShow::class)
    ->middleware(['auth', 'verified'])
    ->name('casos.show');

Route::get('/casos/{case}/adjuntos/{attachment}', CaseAttachmentController::class)
    ->middleware(['auth', 'verified', 'can:casos.ver'])
    ->name('casos.adjuntos');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/catalogo', CatalogIndex::class)
        ->middleware('can:catalogo.ver')
        ->name('catalogo.index');

    Route::get('/catalogo/{family:code}/{module:code}', CatalogShow::class)
        ->middleware('can:catalogo.ver')
        ->name('catalogo.show');

    Route::get('/solicitudes', RequestsIndex::class)
        ->middleware('can:solicitudes.ver')
        ->name('solicitudes.index');

    Route::get('/solicitudes/{serviceRequest}', RequestsShow::class)
        ->middleware('can:solicitudes.ver')
        ->name('solicitudes.show');

    Route::get('/solicitudes/{serviceRequest}/adjuntos/{attachment}', ServiceRequestAttachmentController::class)
        ->middleware('can:solicitudes.ver')
        ->name('solicitudes.adjuntos');

    Route::get('/cotizaciones', QuotationsIndex::class)
        ->middleware('can:cotizaciones.ver')
        ->name('cotizaciones.index');

    Route::get('/cotizaciones/{quotation}', QuotationsShow::class)
        ->middleware('can:cotizaciones.ver')
        ->name('cotizaciones.show');

    Route::get('/cotizaciones/{quotation}/imprimir', QuotationPrintController::class)
        ->middleware('can:cotizaciones.ver')
        ->name('cotizaciones.imprimir');
});

require __DIR__ . '/auth.php';

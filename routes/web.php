<?php

use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalInsertionOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [PortalAuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [PortalAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [PortalInsertionOrderController::class, 'index'])->name('portal.orders.index');
    Route::get('/pi/nova', [PortalInsertionOrderController::class, 'create'])->name('portal.orders.create');
    Route::get('/pi/{order}/editar', [PortalInsertionOrderController::class, 'edit'])->name('portal.orders.edit');
    Route::get('/pi/{order}/pdf', [PortalInsertionOrderController::class, 'pdf'])->name('portal.orders.pdf');

    Route::post('/api/portal/pis', [PortalInsertionOrderController::class, 'savePi'])->name('portal.api.pis.save');
    Route::delete('/api/portal/pis/{order}', [PortalInsertionOrderController::class, 'deletePi'])->name('portal.api.pis.delete');

    Route::post('/api/portal/clientes', [PortalInsertionOrderController::class, 'saveClient'])->name('portal.api.clients.save');
    Route::delete('/api/portal/clientes/{client}', [PortalInsertionOrderController::class, 'deleteClient'])->name('portal.api.clients.delete');

    Route::post('/api/portal/agencias', [PortalInsertionOrderController::class, 'saveAgency'])->name('portal.api.agencies.save');
    Route::delete('/api/portal/agencias/{agency}', [PortalInsertionOrderController::class, 'deleteAgency'])->name('portal.api.agencies.delete');

    Route::post('/api/portal/veiculos', [PortalInsertionOrderController::class, 'saveVehicle'])->name('portal.api.vehicles.save');
    Route::delete('/api/portal/veiculos/{vehicle}', [PortalInsertionOrderController::class, 'deleteVehicle'])->name('portal.api.vehicles.delete');

    Route::post('/api/portal/aproveitamentos', [PortalInsertionOrderController::class, 'saveFormat'])->name('portal.api.formats.save');
    Route::delete('/api/portal/aproveitamentos/{format}', [PortalInsertionOrderController::class, 'deleteFormat'])->name('portal.api.formats.delete');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/api/portal/relatorio', [\App\Http\Controllers\PortalReportController::class, 'data'])->name('portal.api.report.data');
    Route::get('/portal/relatorio/excel', [\App\Http\Controllers\PortalReportController::class, 'exportExcel'])->name('portal.report.excel');
    Route::get('/portal/relatorio/csv', [\App\Http\Controllers\PortalReportController::class, 'exportCsv'])->name('portal.report.csv');
    Route::get('/portal/relatorio/pdf', [\App\Http\Controllers\PortalReportController::class, 'exportPdf'])->name('portal.report.pdf');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/pi/{insertionOrder}/anexo', [\App\Http\Controllers\PortalExternalDocumentController::class, 'show'])
        ->name('portal.orders.external-file');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/crm', [\App\Http\Controllers\PortalCrmController::class, 'index'])->name('portal.crm.index');
    Route::get('/api/portal/crm/bootstrap', [\App\Http\Controllers\PortalCrmController::class, 'bootstrap'])->name('portal.crm.api.bootstrap');
    Route::post('/api/portal/crm/worklog', [\App\Http\Controllers\PortalCrmController::class, 'saveWorklog'])->name('portal.crm.api.worklog');
    Route::post('/api/portal/crm/activities', [\App\Http\Controllers\PortalCrmController::class, 'saveActivity'])->name('portal.crm.api.activities.save');
    Route::delete('/api/portal/crm/activities/{activity}', [\App\Http\Controllers\PortalCrmController::class, 'deleteActivity'])->name('portal.crm.api.activities.delete');
    Route::post('/api/portal/crm/activities/{activity}/followup', [\App\Http\Controllers\PortalCrmController::class, 'updateFollowup'])->name('portal.crm.api.activities.followup');
    Route::get('/api/portal/crm/reports', [\App\Http\Controllers\PortalCrmController::class, 'reports'])->name('portal.crm.api.reports');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/planejamento', [\App\Http\Controllers\PortalPlanningController::class, 'index'])->name('portal.planning.index');
    Route::get('/planejamento/estudio/{planProduct?}', [\App\Http\Controllers\PortalPlanningController::class, 'studio'])->name('portal.planning.studio');
    Route::post('/api/portal/planejamento/estudio/salvar', [\App\Http\Controllers\PortalPlanningController::class, 'saveStudioReadySlides'])->name('portal.planning.api.studio.save');
    Route::get('/api/portal/planejamento/bootstrap', [\App\Http\Controllers\PortalPlanningController::class, 'bootstrap'])->name('portal.planning.api.bootstrap');
    Route::post('/api/portal/planejamento/propostas', [\App\Http\Controllers\PortalPlanningController::class, 'saveProposal'])->name('portal.planning.api.save');
    Route::delete('/api/portal/planejamento/propostas/{proposal}', [\App\Http\Controllers\PortalPlanningController::class, 'deleteProposal'])->name('portal.planning.api.delete');
    Route::get('/planejamento/propostas/{proposal}/pptx', [\App\Http\Controllers\PortalPlanningController::class, 'exportPptx'])->name('portal.planning.pptx');
    Route::get('/planejamento/propostas/{proposal}/pdf', [\App\Http\Controllers\PortalPlanningController::class, 'exportPdf'])->name('portal.planning.pdf');
    Route::post('/api/portal/planejamento/propostas/{proposal}/converter-pis', [\App\Http\Controllers\PortalPlanningController::class, 'convertToPis'])->name('portal.planning.api.convert');
    Route::post('/api/portal/planejamento/propostas/{proposal}/enviar-planejamento', [\App\Http\Controllers\PortalPlanningController::class, 'sendToPlanning'])->name('portal.planning.api.send_review');
    Route::post('/api/portal/planejamento/upload-asset', [\App\Http\Controllers\PortalPlanningController::class, 'uploadAsset'])->name('portal.planning.api.upload_asset');
    Route::post('/api/portal/planejamento/importar-pptx', [\App\Http\Controllers\PortalPlanningController::class, 'importPptx'])->name('portal.planning.api.import_pptx');
});

Route::middleware(['web', 'auth'])->get('/admin/price-tables/{priceTable}/pdf', [\App\Http\Controllers\PriceTablePdfController::class, 'show'])->name('admin.price-tables.pdf');

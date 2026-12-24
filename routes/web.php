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
    Route::get('/rateios', [\App\Http\Controllers\PortalAllocationController::class, 'index'])->name('portal.allocations.index');
    Route::get('/api/portal/rateios/bootstrap', [\App\Http\Controllers\PortalAllocationController::class, 'bootstrap'])->name('portal.allocations.api.bootstrap');
    Route::post('/api/portal/rateios', [\App\Http\Controllers\PortalAllocationController::class, 'save'])->name('portal.allocations.api.save');
    Route::delete('/api/portal/rateios/{planAllocation}', [\App\Http\Controllers\PortalAllocationController::class, 'destroy'])->name('portal.allocations.api.delete');
    Route::get('/rateios/{planAllocation}/imprimir', [\App\Http\Controllers\PortalAllocationController::class, 'print'])->name('portal.allocations.print');
    Route::get('/rateios/{planAllocation}/excel', [\App\Http\Controllers\PortalAllocationController::class, 'exportExcel'])->name('portal.allocations.excel');
    Route::get('/rateios/{planAllocation}/memorando-docx', [\App\Http\Controllers\PortalAllocationController::class, 'exportMemorandoDocx'])->name('portal.allocations.memorando_docx');
    Route::post('/api/portal/rateios/{planAllocation}/converter-pis', [\App\Http\Controllers\PortalAllocationController::class, 'convertToPis'])->name('portal.allocations.api.convert');
    Route::post('/api/portal/rateios/{planAllocation}/enviar-precificacao', [\App\Http\Controllers\PortalAllocationController::class, 'syncToPricing'])->name('portal.allocations.api.to_pricing');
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

// ONLYOFFICE Docs — Editor integrado de PPTX (Propostas e Templates de Produto)
Route::middleware(['auth'])->group(function () {
    Route::get('/planejamento/onlyoffice/propostas/{proposal}', [\App\Http\Controllers\OnlyOfficeController::class, 'editProposal'])
        ->name('portal.planning.onlyoffice.proposal');
    Route::get('/planejamento/onlyoffice/produtos/{planProduct}', [\App\Http\Controllers\OnlyOfficeController::class, 'editProduct'])
        ->name('portal.planning.onlyoffice.product');
    Route::post('/planejamento/onlyoffice/produtos/{planProduct}/upload', [\App\Http\Controllers\OnlyOfficeController::class, 'uploadProductPptx'])
        ->name('portal.planning.onlyoffice.product.upload');
});
Route::get('/onlyoffice/download/{type}/{id}', [\App\Http\Controllers\OnlyOfficeController::class, 'download'])
    ->name('onlyoffice.download');
Route::post('/onlyoffice/callback/{type}/{id}', [\App\Http\Controllers\OnlyOfficeController::class, 'callback'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('onlyoffice.callback');

Route::middleware(['web', 'auth'])->prefix('admin/rh/relatorios')->name('admin.hr.reports.')->group(function () {
    Route::get('/escalas/pdf', [\App\Http\Controllers\HrReportExportController::class, 'schedulesPdf'])->name('schedules.pdf');
    Route::get('/escalas/excel', [\App\Http\Controllers\HrReportExportController::class, 'schedulesExcel'])->name('schedules.excel');
    Route::get('/ferias/pdf', [\App\Http\Controllers\HrReportExportController::class, 'vacationsPdf'])->name('vacations.pdf');
    Route::get('/ferias/excel', [\App\Http\Controllers\HrReportExportController::class, 'vacationsExcel'])->name('vacations.excel');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/planejamento/precificacao', [\App\Http\Controllers\PortalPricingController::class, 'index'])->name('portal.pricing.index');
    Route::get('/api/portal/planning/precificacao/bootstrap', [\App\Http\Controllers\PortalPricingController::class, 'bootstrap'])->name('portal.pricing.api.bootstrap');
    Route::post('/api/portal/planning/precificacao', [\App\Http\Controllers\PortalPricingController::class, 'save'])->name('portal.pricing.api.save');
    Route::delete('/api/portal/planning/precificacao/{pricingPlan}', [\App\Http\Controllers\PortalPricingController::class, 'destroy'])->name('portal.pricing.api.delete');
    Route::get('/planejamento/precificacao/{pricingPlan}/excel', [\App\Http\Controllers\PortalPricingController::class, 'exportExcel'])->name('portal.pricing.excel');
    Route::post('/api/portal/planning/precificacao/{pricingPlan}/enviar-rateio', [\App\Http\Controllers\PortalPricingController::class, 'syncToAllocation'])->name('portal.pricing.api.to_allocation');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/opec', [\App\Http\Controllers\PortalOpecController::class, 'index'])->name('portal.opec.index');
    Route::get('/opec/editais', [\App\Http\Controllers\PortalOpecController::class, 'editais'])->name('portal.opec.editais');
    Route::get('/api/portal/opec/bootstrap', [\App\Http\Controllers\PortalOpecController::class, 'bootstrap'])->name('portal.opec.api.bootstrap');
    Route::post('/api/portal/opec/editais', [\App\Http\Controllers\PortalOpecController::class, 'saveEdital'])->name('portal.opec.api.editais.save');
    Route::post('/api/portal/opec/editais/{opecEdital}/duplicar', [\App\Http\Controllers\PortalOpecController::class, 'duplicateEdital'])->name('portal.opec.api.editais.duplicate');
    Route::delete('/api/portal/opec/editais/{opecEdital}', [\App\Http\Controllers\PortalOpecController::class, 'destroyEdital'])->name('portal.opec.api.editais.delete');
    Route::post('/api/portal/opec/calhaus/lote', [\App\Http\Controllers\PortalOpecController::class, 'uploadCalhaus'])->name('portal.opec.api.calhaus.upload');
    Route::patch('/api/portal/opec/calhaus/{opecCalhau}', [\App\Http\Controllers\PortalOpecController::class, 'updateCalhau'])->name('portal.opec.api.calhaus.update');
    Route::delete('/api/portal/opec/calhaus/{opecCalhau}', [\App\Http\Controllers\PortalOpecController::class, 'destroyCalhau'])->name('portal.opec.api.calhaus.delete');

    Route::get('/opec/ad-manager', [\App\Http\Controllers\PortalOpecGamController::class, 'index'])->name('portal.opec.gam');
    Route::get('/opec/ad-manager/{opecGamReport}/pdf', [\App\Http\Controllers\PortalOpecGamController::class, 'pdf'])->name('portal.opec.gam.pdf');
    Route::get('/api/portal/opec/gam/bootstrap', [\App\Http\Controllers\PortalOpecGamController::class, 'bootstrap'])->name('portal.opec.gam.api.bootstrap');
    Route::get('/api/portal/opec/gam/orders', [\App\Http\Controllers\PortalOpecGamController::class, 'gamOrders'])->name('portal.opec.gam.api.orders');
    Route::post('/api/portal/opec/gam/fetch', [\App\Http\Controllers\PortalOpecGamController::class, 'fetchMetrics'])->name('portal.opec.gam.api.fetch');
    Route::post('/api/portal/opec/gam/reports', [\App\Http\Controllers\PortalOpecGamController::class, 'save'])->name('portal.opec.gam.api.save');
    Route::delete('/api/portal/opec/gam/reports/{opecGamReport}', [\App\Http\Controllers\PortalOpecGamController::class, 'destroy'])->name('portal.opec.gam.api.delete');
    Route::post('/api/portal/opec/gam/reports/{opecGamReport}/screenshots', [\App\Http\Controllers\PortalOpecGamController::class, 'uploadScreenshots'])->name('portal.opec.gam.api.screenshots.upload');
    Route::patch('/api/portal/opec/gam/reports/{opecGamReport}/screenshots/{shotId}', [\App\Http\Controllers\PortalOpecGamController::class, 'updateScreenshotCaption'])->name('portal.opec.gam.api.screenshots.caption');
    Route::delete('/api/portal/opec/gam/reports/{opecGamReport}/screenshots/{shotId}', [\App\Http\Controllers\PortalOpecGamController::class, 'deleteScreenshot'])->name('portal.opec.gam.api.screenshots.delete');
    Route::post('/api/portal/opec/gam/reports/{opecGamReport}/email', [\App\Http\Controllers\PortalOpecGamController::class, 'sendEmail'])->name('portal.opec.gam.api.email');
    Route::post('/api/portal/opec/gam/reports/{opecGamReport}/share', [\App\Http\Controllers\PortalOpecGamController::class, 'updateShare'])->name('portal.opec.gam.api.share');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/planejamento/anual', [\App\Http\Controllers\PortalAnnualPlanningController::class, 'index'])->name('portal.planning.annual');
    Route::get('/api/portal/planejamento/anual/dados', [\App\Http\Controllers\PortalAnnualPlanningController::class, 'data'])->name('portal.planning.annual.data');
    Route::post('/api/portal/planejamento/anual/salvar', [\App\Http\Controllers\PortalAnnualPlanningController::class, 'savePlan'])->name('portal.planning.annual.save');
    // Gestão de Pauta (Planejamento)
    Route::get('/planejamento/pauta', [\App\Http\Controllers\PortalPlanningPautaController::class, 'index'])->name('portal.planning.pauta');
    Route::get('/api/portal/planejamento/pauta/bootstrap', [\App\Http\Controllers\PortalPlanningPautaController::class, 'bootstrap'])->name('portal.planning.pauta.bootstrap');
    Route::post('/api/portal/planejamento/pauta/itens', [\App\Http\Controllers\PortalPlanningPautaController::class, 'store'])->name('portal.planning.pauta.store');
    Route::put('/api/portal/planejamento/pauta/itens/{item}', [\App\Http\Controllers\PortalPlanningPautaController::class, 'update'])->name('portal.planning.pauta.update');
    Route::patch('/api/portal/planejamento/pauta/itens/{item}/status', [\App\Http\Controllers\PortalPlanningPautaController::class, 'quickStatus'])->name('portal.planning.pauta.status');
    Route::delete('/api/portal/planejamento/pauta/itens/{item}', [\App\Http\Controllers\PortalPlanningPautaController::class, 'destroy'])->name('portal.planning.pauta.destroy');
    Route::post('/api/portal/planejamento/pauta/share', [\App\Http\Controllers\PortalPlanningPautaController::class, 'updateShare'])->name('portal.planning.pauta.share');
});

// Link público interativo de Checking Digital (sem login)
Route::get('/checking/{token}', [\App\Http\Controllers\PublicCheckingController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('public.checking.show');
Route::get('/checking/{token}/pdf', [\App\Http\Controllers\PublicCheckingController::class, 'pdf'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('public.checking.pdf');
Route::post('/checking/{token}/refresh', [\App\Http\Controllers\PublicCheckingController::class, 'refresh'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('public.checking.refresh');

// Link público único de Gestão de Pauta (somente leitura, sem login)
Route::get('/pauta/{token}', [\App\Http\Controllers\PublicPautaController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('public.pauta.show');
Route::get('/pauta/{token}/dados', [\App\Http\Controllers\PublicPautaController::class, 'data'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('public.pauta.data');


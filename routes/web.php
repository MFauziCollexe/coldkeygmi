<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\DateCodeController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\VehicleTypeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');
Route::get('/dashboard/approval-subjects', [DashboardController::class, 'approvalSubjects'])
    ->middleware('auth')
    ->name('dashboard.approval-subjects');
Route::get('/dashboard/cold-chain-activities/refresh', [DashboardController::class, 'refreshActivities'])
    ->middleware('auth')
    ->name('dashboard.cold-chain-activities.refresh');
Route::post('/dashboard/cold-chain-activities', [DashboardController::class, 'storeActivity'])
    ->middleware('auth')
    ->name('dashboard.cold-chain-activities.store');
Route::put('/dashboard/cold-chain-activities/{activity}', [DashboardController::class, 'updateActivity'])
    ->middleware('auth')
    ->name('dashboard.cold-chain-activities.update');
Route::delete('/dashboard/cold-chain-activities/{activity}', [DashboardController::class, 'destroyActivity'])
    ->middleware('auth')
    ->name('dashboard.cold-chain-activities.destroy');
Route::post('/dashboard/repack-shifts', [DashboardController::class, 'storeRepackShift'])
    ->middleware('auth')
    ->name('dashboard.repack-shifts.store');
Route::put('/dashboard/repack-shifts/{shift}', [DashboardController::class, 'updateRepackShift'])
    ->middleware('auth')
    ->name('dashboard.repack-shifts.update');
Route::delete('/dashboard/repack-shifts/{shift}', [DashboardController::class, 'destroyRepackShift'])
    ->middleware('auth')
    ->name('dashboard.repack-shifts.destroy');

Route::get('/debug', function () {
    return response()->json([
        'user' => auth()->user(),
        'authenticated' => auth()->check(),
        'session_id' => session()->getId(),
    ]);
})->name('debug');

// Tickets (GMISL > Utility > Tickets) - protect route by module permission
Route::resource('tickets', App\Http\Controllers\TicketController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets']);

// Ticket actions: update status, resolve, close, reopen
Route::post('tickets/{ticket}/update-status', [App\Http\Controllers\TicketController::class, 'updateStatus'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.update-status');
Route::post('tickets/{ticket}/resolve', [App\Http\Controllers\TicketController::class, 'resolve'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.resolve');
Route::post('tickets/{ticket}/close', [App\Http\Controllers\TicketController::class, 'close'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.close');
Route::post('tickets/{ticket}/reopen', [App\Http\Controllers\TicketController::class, 'reopen'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.reopen');
Route::post('tickets/{ticket}/comments', [App\Http\Controllers\TicketController::class, 'storeComment'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.comments.store');

// Deadline change request and approval
Route::post('tickets/{ticket}/request-deadline', [App\Http\Controllers\TicketController::class, 'requestDeadlineChange'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.request-deadline');
Route::post('tickets/{ticket}/approve-deadline', [App\Http\Controllers\TicketController::class, 'approveDeadlineChange'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.approve-deadline');

// Distribute ticket to user (manager only)
Route::post('tickets/{ticket}/distribute', [App\Http\Controllers\TicketController::class, 'distribute'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.tickets'])
    ->name('tickets.distribute');

Route::post('notifications/{notification}/read', [App\Http\Controllers\NotificationController::class, 'read'])
    ->middleware('auth')
    ->name('notifications.read');

// Get users for existing_user type selection
Route::get('request-access/users', [App\Http\Controllers\RequestAccessController::class, 'getUsers'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.request_access'])
    ->name('request-access.users');

// Request Access (GMISL > Utility > Request Access) - protect route by module permission
Route::resource('request-access', App\Http\Controllers\RequestAccessController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.request_access']);

// Date Code (GMISL > Utility > Date Code)
Route::get('gmisl/utility/date-code', [DateCodeController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.date_code']);

// RCS (GMISL > Utility > RCS)
Route::get('gmisl/utility/rcs', [App\Http\Controllers\RcsController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.rcs'])
    ->name('gmisl.utility.rcs.index');
Route::post('gmisl/utility/rcs', [App\Http\Controllers\RcsController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.rcs'])
    ->name('gmisl.utility.rcs.store');
Route::post('gmisl/utility/rcs/tally', [App\Http\Controllers\RcsController::class, 'storeTally'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.rcs'])
    ->name('gmisl.utility.rcs.tally.store');
Route::post('gmisl/utility/rcs/tally/{id}/destroy', [App\Http\Controllers\RcsController::class, 'destroyTally'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.rcs'])
    ->name('gmisl.utility.rcs.tally.destroy');
Route::post('gmisl/utility/rcs/tally/approve', [App\Http\Controllers\RcsController::class, 'approveTally'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.rcs'])
    ->name('gmisl.utility.rcs.tally.approve');
Route::delete('gmisl/utility/rcs/{id}', [App\Http\Controllers\RcsController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.rcs'])
    ->name('gmisl.utility.rcs.destroy');

// Listrik (GMISL > Utility > Listrik)
Route::get('gmisl/listrik', [App\Http\Controllers\ListrikController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.listrik'])
    ->name('gmisl.listrik.index');

// Alias route for GMIUM Listrik (no module-permission middleware) to allow access during testing
Route::get('gmium/listrik', [App\Http\Controllers\ListrikController::class, 'index'])
    ->middleware(['auth'])
    ->name('gmium.listrik.index');

// Listrik store (used by the GMIUM index "Tambah" popup)
Route::post('gmium/listrik', [App\Http\Controllers\ListrikController::class, 'store'])
    ->middleware(['auth'])
    ->name('gmium.listrik.store');

// Listrik update (IT role only - can edit past/future dates)
Route::put('gmium/listrik/{listrik}', [App\Http\Controllers\ListrikController::class, 'update'])
    ->middleware(['auth'])
    ->name('gmium.listrik.update');
Route::delete('gmium/listrik/{listrik}', [App\Http\Controllers\ListrikController::class, 'destroy'])
    ->middleware(['auth'])
    ->name('gmium.listrik.destroy');

// PDAM (GMIUM > Utility Management > PDAM)
Route::get('gmisl/pdam', [App\Http\Controllers\PdamController::class, 'index'])
    ->middleware(['auth'])
    ->name('gmisl.pdam.index');
Route::post('gmisl/pdam', [App\Http\Controllers\PdamController::class, 'store'])
    ->middleware(['auth'])
    ->name('gmisl.pdam.store');

// Berita Acara (GMISL > Utility > Berita Acara)
Route::get('gmisl/utility/berita-acara', [App\Http\Controllers\BeritaAcaraController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.index');
Route::get('gmisl/utility/berita-acara/create', [App\Http\Controllers\BeritaAcaraController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.create');
Route::post('gmisl/utility/berita-acara', [App\Http\Controllers\BeritaAcaraController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.store');
Route::get('gmisl/utility/berita-acara/{beritaAcara}', [App\Http\Controllers\BeritaAcaraController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.show');
Route::get('gmisl/utility/berita-acara/{beritaAcara}/edit', [App\Http\Controllers\BeritaAcaraController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.edit');
Route::put('gmisl/utility/berita-acara/{beritaAcara}', [App\Http\Controllers\BeritaAcaraController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.update');
Route::get('gmisl/utility/berita-acara/{beritaAcara}/print', [App\Http\Controllers\BeritaAcaraController::class, 'print'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.print');
Route::get('gmisl/utility/berita-acara/{beritaAcara}/pdf', [App\Http\Controllers\BeritaAcaraController::class, 'downloadPdf'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.pdf');
Route::delete('gmisl/utility/berita-acara/{beritaAcara}', [App\Http\Controllers\BeritaAcaraController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.berita_acara'])
    ->name('berita-acara.destroy');

// Stock Card (GMISL > Utility > Stock Card)
Route::get('gmisl/utility/stock-card', [App\Http\Controllers\StockCardController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.stock_card'])
    ->name('stock-card.index');
Route::get('gmisl/cross-odoo/stock-card', [App\Http\Controllers\CrossOdoo\StockCardController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.stock_card'])
    ->name('stock-card.cross-odoo.index');
Route::get('gmisl/cross-odoo/stock-card/export', [App\Http\Controllers\CrossOdoo\StockCardController::class, 'export'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.stock_card'])
    ->name('stock-card.cross-odoo.export');
Route::get('gmisl/cross-odoo/soh', [App\Http\Controllers\CrossOdoo\StockOnHandController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.stock_card'])
    ->name('cross-odoo.soh.index');
Route::get('gmisl/cross-odoo/soh/export', [App\Http\Controllers\CrossOdoo\StockOnHandController::class, 'export'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.stock_card'])
    ->name('cross-odoo.soh.export');
Route::get('gmisl/cross-odoo/rekap-inbound', [App\Http\Controllers\CrossOdoo\RekapInboundController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.rekap_inbound'])
    ->name('cross-odoo.rekap-inbound.index');
Route::get('gmisl/cross-odoo/external-warehouse-integration', [App\Http\Controllers\CrossOdoo\ExternalWarehouseIntegrationController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.index');
Route::get('gmisl/cross-odoo/external-warehouse-integration/requests', [App\Http\Controllers\CrossOdoo\ExternalWarehouseIntegrationController::class, 'requestLogs'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.requests');
Route::get('gmisl/cross-odoo/external-warehouse-integration/outbound', [App\Http\Controllers\CrossOdoo\ExternalWarehouseOutboundController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.outbound');
Route::get('gmisl/cross-odoo/external-warehouse-integration/outbound/logs', [App\Http\Controllers\CrossOdoo\ExternalWarehouseOutboundController::class, 'requestLogs'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.outbound.logs');
Route::post('gmisl/cross-odoo/external-warehouse-integration/outbound/send', [App\Http\Controllers\CrossOdoo\ExternalWarehouseOutboundController::class, 'send'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.outbound.send');
Route::get('gmisl/cross-odoo/external-warehouse-integration/inspection', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection');
Route::get('gmisl/cross-odoo/external-warehouse-integration/inspection/instructions', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'instructionLogs'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.instructions');
Route::get('gmisl/cross-odoo/external-warehouse-integration/inspection/sessions', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'sessionLogs'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.sessions');
Route::post('gmisl/cross-odoo/external-warehouse-integration/inspection/start', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'start'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.start');
Route::get('gmisl/cross-odoo/external-warehouse-integration/inspection/{session}', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.show');
Route::post('gmisl/cross-odoo/external-warehouse-integration/inspection/{session}/preview-4-2', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'preview4_2'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.preview-4-2');
Route::post('gmisl/cross-odoo/external-warehouse-integration/inspection/{session}/pallet', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'createPallet'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.pallet');
Route::post('gmisl/cross-odoo/external-warehouse-integration/inspection/{session}/scan', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'scan'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.scan');
Route::post('gmisl/cross-odoo/external-warehouse-integration/inspection/{session}/pallet/{pallet}/finish', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'finishPallet'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.finish');
Route::post('gmisl/cross-odoo/external-warehouse-integration/inspection/{session}/complete', [App\Http\Controllers\CrossOdoo\ExternalWarehouseInspectionController::class, 'complete'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.inspection.complete');
Route::post('gmisl/cross-odoo/external-warehouse-integration/connect-staging', [App\Http\Controllers\CrossOdoo\ExternalWarehouseIntegrationController::class, 'connectStaging'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.connect-staging');
Route::post('gmisl/cross-odoo/external-warehouse-integration/create-gr', [App\Http\Controllers\CrossOdoo\ExternalWarehouseIntegrationController::class, 'createGr'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.external_warehouse_integration'])
    ->name('cross-odoo.external-warehouse-integration.create-gr');
Route::get('gmisl/cross-odoo/rekap-inbound/export', [App\Http\Controllers\CrossOdoo\RekapInboundController::class, 'export'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.rekap_inbound'])
    ->name('cross-odoo.rekap-inbound.export');
Route::get('gmisl/cross-odoo/rekap-outbound', [App\Http\Controllers\CrossOdoo\RekapOutboundController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.rekap_outbound'])
    ->name('cross-odoo.rekap-outbound.index');
Route::get('gmisl/cross-odoo/rekap-outbound/export', [App\Http\Controllers\CrossOdoo\RekapOutboundController::class, 'export'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.rekap_outbound'])
    ->name('cross-odoo.rekap-outbound.export');
Route::get('gmisl/cross-odoo/billing', [App\Http\Controllers\CrossOdoo\BillingController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.billing'])
    ->name('cross-odoo.billing.index');
Route::get('gmisl/cross-odoo/cold-storage', [App\Http\Controllers\CrossOdoo\ColdStorageController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.cold_storage'])
    ->name('cross-odoo.cold-storage.index');
Route::get('gmisl/cross-odoo/billing/export', [App\Http\Controllers\CrossOdoo\BillingController::class, 'export'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.cross_odoo.billing'])
    ->name('cross-odoo.billing.export');
Route::get('gmisl/utility/stock-card/export', [App\Http\Controllers\StockCardController::class, 'export'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.stock_card'])
    ->name('stock-card.export');
Route::post('gmisl/utility/stock-card/stock-in', [App\Http\Controllers\StockCardController::class, 'storeStockIn'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.stock_card'])
    ->name('stock-card.stock-in.store');
Route::post('gmisl/utility/stock-card/requests', [App\Http\Controllers\StockCardController::class, 'storeRequest'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.stock_card'])
    ->name('stock-card.requests.store');
Route::post('gmisl/utility/stock-card/requests/{stockCardRequest}/approve', [App\Http\Controllers\StockCardController::class, 'approveRequest'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.stock_card'])
    ->name('stock-card.requests.approve');
Route::put('gmisl/utility/stock-card/notes', [App\Http\Controllers\StockCardController::class, 'updateNotes'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.stock_card'])
    ->name('stock-card.notes.update');

// Check Inline (GMISL > Utility > Check Inline)
Route::get('check-inline', [App\Http\Controllers\CheckInlineController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.check_inline'])
    ->name('check-inline.index');
Route::get('check-inline/create', [App\Http\Controllers\CheckInlineController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.check_inline'])
    ->name('check-inline.create');
Route::get('check-inline/{checkInline}', [App\Http\Controllers\CheckInlineController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.check_inline'])
    ->name('check-inline.show');
Route::put('check-inline/{checkInline}', [App\Http\Controllers\CheckInlineController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.check_inline'])
    ->name('check-inline.update');
Route::post('check-inline', [App\Http\Controllers\CheckInlineController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.check_inline'])
    ->name('check-inline.store');

// Compress PDF (GMISL > Tools > Compress PDF)
Route::get('gmisl/tools/compress-pdf', [App\Http\Controllers\CompressPdfController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.compress_pdf'])
    ->name('compress-pdf.index');
Route::post('gmisl/tools/compress-pdf/upload', [App\Http\Controllers\CompressPdfController::class, 'upload'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.compress_pdf'])
    ->name('compress-pdf.upload');
Route::post('gmisl/tools/compress-pdf/batch', [App\Http\Controllers\CompressPdfController::class, 'batch'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.compress_pdf'])
    ->name('compress-pdf.batch');
Route::get('gmisl/tools/compress-pdf/{compressPdfJob}/download', [App\Http\Controllers\CompressPdfController::class, 'download'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.compress_pdf'])
    ->name('compress-pdf.download');
Route::get('gmisl/tools/compress-pdf/{compressPdfJob}', [App\Http\Controllers\CompressPdfController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.compress_pdf'])
    ->name('compress-pdf.show');
Route::delete('gmisl/tools/compress-pdf/{compressPdfJob}', [App\Http\Controllers\CompressPdfController::class, 'delete'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.compress_pdf'])
    ->name('compress-pdf.delete');
Route::get('gmisl/tools/compress-pdf-stats', [App\Http\Controllers\CompressPdfController::class, 'getStats'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.compress_pdf'])
    ->name('compress-pdf.stats');

// Merge PDF (GMISL > Tools > Merge PDF)
Route::get('gmisl/tools/merge-pdf', [App\Http\Controllers\MergePdfController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.merge_pdf'])
    ->name('merge-pdf.index');
Route::post('gmisl/tools/merge-pdf/upload', [App\Http\Controllers\MergePdfController::class, 'upload'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.merge_pdf'])
    ->name('merge-pdf.upload');
Route::get('gmisl/tools/merge-pdf/{mergePdfJob}/download', [App\Http\Controllers\MergePdfController::class, 'download'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.merge_pdf'])
    ->name('merge-pdf.download');
Route::get('gmisl/tools/merge-pdf/{mergePdfJob}', [App\Http\Controllers\MergePdfController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.merge_pdf'])
    ->name('merge-pdf.show');
Route::delete('gmisl/tools/merge-pdf/{mergePdfJob}', [App\Http\Controllers\MergePdfController::class, 'delete'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.merge_pdf'])
    ->name('merge-pdf.delete');

// Split PDF (GMISL > Tools > Split PDF)
Route::get('gmisl/tools/split-pdf', [App\Http\Controllers\SplitPdfController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.split_pdf'])
    ->name('split-pdf.index');
Route::post('gmisl/tools/split-pdf/upload', [App\Http\Controllers\SplitPdfController::class, 'upload'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.split_pdf'])
    ->name('split-pdf.upload');
Route::get('gmisl/tools/split-pdf/{splitPdfJob}/download', [App\Http\Controllers\SplitPdfController::class, 'download'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.split_pdf'])
    ->name('split-pdf.download');
Route::get('gmisl/tools/split-pdf/{splitPdfJob}', [App\Http\Controllers\SplitPdfController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.split_pdf'])
    ->name('split-pdf.show');
Route::delete('gmisl/tools/split-pdf/{splitPdfJob}', [App\Http\Controllers\SplitPdfController::class, 'delete'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':tools.split_pdf'])
    ->name('split-pdf.delete');

// GMIIC - Checklist
Route::get('gmiic/checklist', [App\Http\Controllers\ChecklistEntryController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.index');
Route::get('gmiit/inventaris', [App\Http\Controllers\ItAssetInventoryController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.inventaris'])
    ->name('gmiit.inventaris.index');
Route::get('gmiit/ip-management', [App\Http\Controllers\ItIpamController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.ip_management'])
    ->name('gmiit.ip-management.index');
Route::get('gmiit/stok-consumable-it', [App\Http\Controllers\ConsumableStockController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.stok_consumable'])
    ->name('gmiit.consumable-stock.index');
Route::post('gmiit/stok-consumable-it/orders', [App\Http\Controllers\ConsumableStockController::class, 'storeOrder'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.stok_consumable'])
    ->name('gmiit.consumable-stock.orders.store');
Route::post('gmiit/stok-consumable-it/usages', [App\Http\Controllers\ConsumableStockController::class, 'storeUsage'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.stok_consumable'])
    ->name('gmiit.consumable-stock.usages.store');
Route::delete('gmiit/stok-consumable-it/usages/{usage}', [App\Http\Controllers\ConsumableStockController::class, 'destroyUsage'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.stok_consumable'])
    ->name('gmiit.consumable-stock.usages.destroy');
Route::post('gmiit/ip-management/records', [App\Http\Controllers\ItIpamController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.ip_management'])
    ->name('gmiit.ip-management.records.store');
Route::delete('gmiit/ip-management/records/{record}', [App\Http\Controllers\ItIpamController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.ip_management'])
    ->name('gmiit.ip-management.records.destroy');
Route::delete('gmiit/ip-management/slots', [App\Http\Controllers\ItIpamController::class, 'destroySlot'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.ip_management'])
    ->name('gmiit.ip-management.slots.destroy');
Route::post('gmiit/inventaris/assets', [App\Http\Controllers\ItAssetInventoryController::class, 'storeAsset'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.inventaris'])
    ->name('gmiit.inventaris.assets.store');
Route::put('gmiit/inventaris/assets/{asset}', [App\Http\Controllers\ItAssetInventoryController::class, 'updateAsset'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.inventaris'])
    ->name('gmiit.inventaris.assets.update');
Route::delete('gmiit/inventaris/assets/{asset}', [App\Http\Controllers\ItAssetInventoryController::class, 'destroyAsset'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.inventaris'])
    ->name('gmiit.inventaris.assets.destroy');
Route::post('gmiit/inventaris/check-reachability', [App\Http\Controllers\ItAssetInventoryController::class, 'checkReachability'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.inventaris'])
    ->name('gmiit.inventaris.reachability.check');
Route::post('gmiit/inventaris/mutations', [App\Http\Controllers\ItAssetInventoryController::class, 'storeMutation'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.inventaris'])
    ->name('gmiit.inventaris.mutations.store');
Route::get('gmiic/checklist/create', [App\Http\Controllers\ChecklistEntryController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.create');
Route::post('gmiic/checklist/entries/save', [App\Http\Controllers\ChecklistEntryController::class, 'save'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.entries.save');
Route::post('gmiic/checklist/qr-bypass', [App\Http\Controllers\ChecklistEntryController::class, 'updateQrBypass'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.qr-bypass.update');
Route::post('gmiic/checklist/entries/bulk-save', [App\Http\Controllers\ChecklistEntryController::class, 'saveMany'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.entries.bulk-save');
Route::delete('gmiic/checklist/entries', [App\Http\Controllers\ChecklistEntryController::class, 'destroyMany'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.entries.delete');
Route::get('gmiic/checklist/{entryCode}/pdf', [App\Http\Controllers\ChecklistEntryController::class, 'downloadPdf'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.pdf');
Route::get('gmiic/checklist/entries/saved-list', [App\Http\Controllers\ChecklistEntryController::class, 'savedEntries'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.entries.saved-list');
Route::get('gmiic/checklist/entries/download-range', [App\Http\Controllers\ChecklistEntryController::class, 'downloadRangePdf'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.entries.download-range');
Route::get('gmiic/checklist/entries/preview', [App\Http\Controllers\ChecklistEntryController::class, 'preview'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.entries.preview');
Route::get('gmiic/checklist/media/{path}', [App\Http\Controllers\ChecklistMediaController::class, 'showPhoto'])
    ->where('path', '.*')
    ->name('gmiic.checklist.media.show');
Route::post('gmiic/checklist/waste-transport/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadWasteTransportPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.waste-transport.photo');
Route::delete('gmiic/checklist/waste-transport/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteWasteTransportPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.waste-transport.photo.delete');
Route::post('gmiic/checklist/patroli-security/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadPatroliSecurityPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.patroli-security.photo');
Route::delete('gmiic/checklist/patroli-security/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deletePatroliSecurityPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.patroli-security.photo.delete');
Route::post('gmiic/checklist/komputer-laptop/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadComputerLaptopPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.komputer-laptop.photo');
Route::delete('gmiic/checklist/komputer-laptop/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteComputerLaptopPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.komputer-laptop.photo.delete');
Route::post('gmiic/checklist/printer/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadPrinterPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.printer.photo');
Route::delete('gmiic/checklist/printer/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deletePrinterPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.printer.photo.delete');
Route::post('gmiic/checklist/cctv/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadCctvPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.cctv.photo');
Route::delete('gmiic/checklist/cctv/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteCctvPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.cctv.photo.delete');
Route::post('gmiic/checklist/site-visit-maintenance/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadSiteVisitMaintenancePhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.site-visit-maintenance.photo');
Route::delete('gmiic/checklist/site-visit-maintenance/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteSiteVisitMaintenancePhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.site-visit-maintenance.photo.delete');
Route::post('gmiic/checklist/cleaning-ob/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadCleaningOBPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.cleaning-ob.photo');
Route::delete('gmiic/checklist/cleaning-ob/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteCleaningOBPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.cleaning-ob.photo.delete');
Route::post('gmiic/checklist/checklist-it/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadChecklistITPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.checklist-it.photo');
Route::delete('gmiic/checklist/checklist-it/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteChecklistITPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.checklist-it.photo.delete');
Route::post('gmiic/checklist/running-genset/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadRunningGensetPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.running-genset.photo');
Route::delete('gmiic/checklist/running-genset/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteRunningGensetPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.running-genset.photo.delete');
Route::post('gmiic/checklist/kompresor-harian/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadKompresorHarianPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.kompresor-harian.photo');
Route::delete('gmiic/checklist/kompresor-harian/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteKompresorHarianPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.kompresor-harian.photo.delete');
Route::post('gmiic/checklist/charger-baterai/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadChargerBateraiPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.charger-baterai.photo');
Route::delete('gmiic/checklist/charger-baterai/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteChargerBateraiPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.charger-baterai.photo.delete');
Route::post('gmiic/checklist/checklist-baterai/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadChecklistBateraiPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.checklist-baterai.photo');
Route::delete('gmiic/checklist/checklist-baterai/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteChecklistBateraiPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.checklist-baterai.photo.delete');
Route::post('gmiic/checklist/inspeksi-loker/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadInspeksiLokerPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.inspeksi-loker.photo');
Route::delete('gmiic/checklist/inspeksi-loker/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteInspeksiLokerPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.inspeksi-loker.photo.delete');
Route::post('gmiic/checklist/warehouse/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadWarehousePhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.warehouse.photo');
Route::delete('gmiic/checklist/warehouse/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteWarehousePhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.warehouse.photo.delete');
Route::post('gmiic/checklist/sarana-prasarana/photo', [App\Http\Controllers\ChecklistMediaController::class, 'uploadSaranaPrasaranaPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.sarana-prasarana.photo');
Route::delete('gmiic/checklist/sarana-prasarana/photo', [App\Http\Controllers\ChecklistMediaController::class, 'deleteSaranaPrasaranaPhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiic.checklist'])
    ->name('gmiic.checklist.sarana-prasarana.photo.delete');

// Request Access custom actions: approve, reject, process
Route::post('request-access/{requestAccess}/approve', [App\Http\Controllers\RequestAccessController::class, 'approve'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.request_access'])
    ->name('request-access.approve');
Route::post('request-access/{requestAccess}/reject', [App\Http\Controllers\RequestAccessController::class, 'reject'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.request_access'])
    ->name('request-access.reject');
Route::post('request-access/{requestAccess}/process', [App\Http\Controllers\RequestAccessController::class, 'process'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':utility.request_access'])
    ->name('request-access.process');

// Purchase Requisition (GMISL > Procurement > Purchase Requisition)
Route::get('gmisl/procurement/purchase-requisition', [App\Http\Controllers\PurchaseRequisitionController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.index');
Route::get('gmisl/procurement/purchase-requisition/create', [App\Http\Controllers\PurchaseRequisitionController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.create');
Route::post('gmisl/procurement/purchase-requisition', [App\Http\Controllers\PurchaseRequisitionController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.store');
Route::get('gmisl/procurement/purchase-requisition/{purchaseRequisition}', [App\Http\Controllers\PurchaseRequisitionController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.show');
Route::get('gmisl/procurement/purchase-requisition/{purchaseRequisition}/edit', [App\Http\Controllers\PurchaseRequisitionController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.edit');
Route::post('gmisl/procurement/purchase-requisition/{purchaseRequisition}/approve', [App\Http\Controllers\PurchaseRequisitionController::class, 'approve'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.approve');
Route::post('gmisl/procurement/purchase-requisition/{purchaseRequisition}/reject', [App\Http\Controllers\PurchaseRequisitionController::class, 'reject'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.reject');
Route::post('gmisl/procurement/purchase-requisition/{purchaseRequisition}/attachments', [App\Http\Controllers\PurchaseRequisitionController::class, 'storeAttachment'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.attachments.store');
Route::put('gmisl/procurement/purchase-requisition/{purchaseRequisition}', [App\Http\Controllers\PurchaseRequisitionController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.update');
Route::delete('gmisl/procurement/purchase-requisition/{purchaseRequisition}', [App\Http\Controllers\PurchaseRequisitionController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.destroy');
Route::post('gmisl/procurement/purchase-requisition/{purchaseRequisition}/suppliers', [App\Http\Controllers\PurchaseRequisitionController::class, 'syncSuppliers'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.suppliers.sync');
Route::post('gmisl/procurement/purchase-requisition/{purchaseRequisition}/supplier-comparisons', [App\Http\Controllers\PurchaseRequisitionController::class, 'saveSupplierComparisons'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.suppliers.comparisons.save');
Route::post('gmisl/procurement/purchase-requisition/{purchaseRequisition}/process-vendor', [App\Http\Controllers\PurchaseRequisitionController::class, 'processVendor'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.process-vendor');
Route::post('gmisl/procurement/purchase-requisition/{purchaseRequisition}/invoice', [App\Http\Controllers\PurchaseRequisitionController::class, 'saveInvoice'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.invoice.save');

// Attachment Signing (for Purchase Requisition)
Route::post(
    'gmisl/procurement/purchase-requisition/{purchaseRequisition}/attachments/{attachment}/sign',
    [App\Http\Controllers\PurchaseRequisitionController::class, 'signAttachment']
)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('purchase-requisition.attachments.sign');

// Purchase Order (GMISL > Procurement > Purchase Order)
Route::get('gmisl/procurement/purchase-order', [App\Http\Controllers\PurchaseOrderListController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.index');
Route::get('gmisl/procurement/purchase-order/{purchaseRequisition}', [App\Http\Controllers\PurchaseOrderListController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.show');
Route::get('gmisl/procurement/purchase-order/{purchaseRequisition}/form', [App\Http\Controllers\PurchaseOrderListController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.form');
Route::get('gmisl/procurement/purchase-order/{purchaseRequisition}/edit', [App\Http\Controllers\PurchaseOrderListController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.edit');
Route::post('gmisl/procurement/purchase-order/{purchaseRequisition}/process', [App\Http\Controllers\PurchaseOrderListController::class, 'process'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.process');
Route::post('gmisl/procurement/purchase-order/{purchaseRequisition}/save', [App\Http\Controllers\PurchaseOrderListController::class, 'save'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.save');
Route::post('gmisl/procurement/purchase-order/{purchaseRequisition}/done', [App\Http\Controllers\PurchaseOrderListController::class, 'done'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.done');
Route::delete('gmisl/procurement/purchase-order/{purchaseRequisition}', [App\Http\Controllers\PurchaseOrderListController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_order'])
    ->name('purchase-order.destroy');

// Procurement Approval
Route::get('gmisl/procurement/approval', [App\Http\Controllers\ProcurementApprovalController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.approval'])
    ->name('procurement-approval.index');

// Legacy Procurement Master Item Redirect
Route::redirect('gmisl/procurement/master-item', '/master-data/master-item');

// Master Data - Procurement Master Item
Route::resource('master-data/master-item', App\Http\Controllers\ProcurementMasterItemController::class)
     ->except(['show'])
     ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.procurement_master_item'])
     ->parameters(['master-item' => 'procurementMasterItem'])
     ->names('procurement-master-item');

// Master Data - IT Inventory
Route::get('master-data/inventaris-it', [App\Http\Controllers\ItInventoryMasterDataController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.master_data.it_inventory'])
    ->name('it-inventory-master.index');
Route::post('master-data/inventaris-it', [App\Http\Controllers\ItInventoryMasterDataController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.master_data.it_inventory'])
    ->name('it-inventory-master.store');
Route::put('master-data/inventaris-it/{type}/{id}', [App\Http\Controllers\ItInventoryMasterDataController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.master_data.it_inventory'])
    ->name('it-inventory-master.update');
Route::delete('master-data/inventaris-it/{type}/{id}', [App\Http\Controllers\ItInventoryMasterDataController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmiit.master_data.it_inventory'])
    ->name('it-inventory-master.destroy');
Route::get('procurement-master-item/generate-code', [App\Http\Controllers\ProcurementMasterItemController::class, 'generateCode'])
     ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.procurement_master_item'])
     ->name('procurement-master-item.generate-code');

// Master Data - Department (route: /master-data/department)
Route::resource('master-data/department', DepartmentController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.department'])
    ->names('departments');

// Master Data - Customer (route: /master-data/customer)
Route::get('master-data/customer', [CustomerController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.customer'])
    ->name('customers.index');
Route::post('master-data/customer/refresh', [CustomerController::class, 'refresh'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.customer'])
    ->name('customers.refresh');

// Master Data - Products (route: /master-data/products)
Route::get('master-data/products', [App\Http\Controllers\ProductsController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.products'])
    ->name('products.index');
Route::post('master-data/products/import', [App\Http\Controllers\ProductsController::class, 'import'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.products'])
    ->name('products.import');

// Master Data - Supplier (route: /master-data/supplier)
Route::resource('master-data/supplier', App\Http\Controllers\SupplierController::class)
    ->except(['show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->names('suppliers');
Route::get('master-data/supplier/list', [App\Http\Controllers\SupplierController::class, 'list'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.procurement.purchase_requisition'])
    ->name('suppliers.list');

// Master Data - Vehicle Type (route: /master-data/vehicle-type)
Route::resource('master-data/vehicle-type', VehicleTypeController::class)
    ->except(['show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.vehicle_type'])
    ->names('vehicle-types');

// Master Data - Stock Card (route: /master-data/stock-card)
Route::get('master-data/stock-card', [App\Http\Controllers\StockCardController::class, 'masterIndex'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.stock_card'])
    ->name('stock-card.master.index');
Route::post('master-data/stock-card', [App\Http\Controllers\StockCardController::class, 'storeItem'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.stock_card'])
    ->name('stock-card.master.store');
Route::put('master-data/stock-card/{stockCardItem}', [App\Http\Controllers\StockCardController::class, 'updateItem'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.stock_card'])
    ->name('stock-card.master.update');
Route::delete('master-data/stock-card', [App\Http\Controllers\StockCardController::class, 'destroyItems'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.stock_card'])
    ->name('stock-card.master.destroy');
Route::resource('master-data/stock-card-item-type', \App\Http\Controllers\StockCardItemTypeController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.stock_card_item_type'])
    ->names('stock-card-item-types');
Route::resource('master-data/procurement-category', \App\Http\Controllers\ProcurementCategoryController::class)
    ->except(['show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.procurement_category'])
    ->parameters(['procurement-category' => 'procurementCategory'])
    ->names('procurement-category');
Route::resource('master-data/stock-card-unit', \App\Http\Controllers\StockCardUnitController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.stock_card_unit'])
    ->names('stock-card-units');
Route::resource('master-data/attendance-lock-area', \App\Http\Controllers\AttendanceLockAreaController::class)
    ->except(['show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.attendance_lock_area'])
    ->names('attendance-lock-areas');

// Master Data - Position (route: /master-data/position)
Route::resource('master-data/position', PositionController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.position'])
    ->names('positions');

// Master Data - Employee (route: /master-data/employee)
Route::get('master-data/employee/{employee}/face-reference-photo', [\App\Http\Controllers\EmployeeController::class, 'faceReferencePhoto'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.employee'])
    ->name('employees.face-reference-photo');
Route::put('master-data/employee/{employee}/resign', [\App\Http\Controllers\EmployeeController::class, 'resign'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.employee'])
    ->name('employees.resign');
Route::put('master-data/employee/{employee}/cancel-resign', [\App\Http\Controllers\EmployeeController::class, 'cancelResign'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.employee'])
    ->name('employees.cancel-resign');
Route::resource('master-data/employee', \App\Http\Controllers\EmployeeController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmisl.master_data.employee'])
    ->names('employees');

// Control Panel - User Management (route: /control-panel/user)
Route::post('control-panel/user/{user}/temporary-login-link', [App\Http\Controllers\UserImpersonationController::class, 'createLink'])
    ->middleware(['auth', App\Http\Middleware\EnsureModulePermission::class . ':control.users'])
    ->name('control.users.temporary-login-link');
Route::resource('control-panel/user', \App\Http\Controllers\MasterData\UserController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.users'])
    ->names('control.users');

// Control Panel - Module Control (admin or module access)
Route::get('control-panel/module-control', [App\Http\Controllers\ModuleControlController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.module'])
    ->name('control.module');
Route::post('control-panel/module-control/save', [App\Http\Controllers\ModuleControlController::class, 'save'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.module'])
    ->name('control.module.save');
Route::get('control-panel/module-control/user/{userId}', [App\Http\Controllers\ModuleControlController::class, 'forUser'])
    ->middleware(['auth']);

// Control Panel - Access Rules
Route::get('control-panel/access-rules', [App\Http\Controllers\AccessRuleController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.access_rules'])
    ->name('control.access-rules');
Route::post('control-panel/access-rules/save', [App\Http\Controllers\AccessRuleController::class, 'save'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.access_rules'])
    ->name('control.access-rules.save');
Route::post('control-panel/access-rules/session-timeout-exemptions', [App\Http\Controllers\AccessRuleController::class, 'saveSessionTimeoutExemptions'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.access_rules'])
    ->name('control.access-rules.session-timeout-exemptions');
Route::post('control-panel/access-rules/rollback', [App\Http\Controllers\AccessRuleController::class, 'rollback'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.access_rules'])
    ->name('control.access-rules.rollback');
Route::delete('control-panel/access-rules/reset', [App\Http\Controllers\AccessRuleController::class, 'reset'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.access_rules'])
    ->name('control.access-rules.reset');

// Control Panel - Logs
Route::get('control-panel/logs', [App\Http\Controllers\ActivityLogController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.logs'])
    ->name('control.logs');
Route::delete('control-panel/logs/clear', [App\Http\Controllers\ActivityLogController::class, 'clear'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.logs'])
    ->name('control.logs.clear');

// Control Panel - Database Backup
Route::get('control-panel/database-backup', [App\Http\Controllers\DatabaseBackupController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.database_backup.view'])
    ->name('control.database-backup');
Route::post('control-panel/database-backup', [App\Http\Controllers\DatabaseBackupController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.database_backup.manage'])
    ->name('control.database-backup.store');
Route::put('control-panel/database-backup/path', [App\Http\Controllers\DatabaseBackupController::class, 'updatePath'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.database_backup.manage'])
    ->name('control.database-backup.path');
Route::post('control-panel/database-backup/start', [App\Http\Controllers\DatabaseBackupController::class, 'start'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.database_backup.manage'])
    ->name('control.database-backup.start');
Route::post('control-panel/database-backup/stop', [App\Http\Controllers\DatabaseBackupController::class, 'stop'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.database_backup.manage'])
    ->name('control.database-backup.stop');
Route::get('control-panel/database-backup/{fileName}/download', [App\Http\Controllers\DatabaseBackupController::class, 'download'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.database_backup.view'])
    ->name('control.database-backup.download');
Route::delete('control-panel/database-backup/{fileName}', [App\Http\Controllers\DatabaseBackupController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.database_backup.manage'])
    ->name('control.database-backup.destroy');
Route::get('control-panel/tools', function () {
    return Inertia::render('ControlPanel/Tools');
})
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.tools'])
    ->name('control.tools');
Route::post('control-panel/tools/send-whatsapp-test', [App\Http\Controllers\ControlPanelToolsController::class, 'sendWhatsAppTest'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.tools'])
    ->name('control.tools.send-whatsapp-test');
Route::post('control-panel/tools/test-postgres', [App\Http\Controllers\ControlPanelToolsController::class, 'testPostgresConnection'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':control.tools'])
    ->name('control.tools.test-postgres');
// GMIHR - Device Integration - Fingerprint
Route::get('fingerprint', [App\Http\Controllers\FingerprintController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint'])
    ->name('fingerprint.index');
Route::post('fingerprint/preview', [App\Http\Controllers\FingerprintController::class, 'preview'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint'])
    ->name('fingerprint.preview');
Route::post('fingerprint/confirm-save', [App\Http\Controllers\FingerprintController::class, 'confirmSave'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint'])
    ->name('fingerprint.confirm-save');
Route::delete('fingerprint/clear', [App\Http\Controllers\FingerprintController::class, 'clear'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint'])
    ->name('fingerprint.clear');
// Backward-compatible fingerprint routes
Route::get('gmihr/device/fingerprint', [App\Http\Controllers\FingerprintController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint']);
Route::post('gmihr/device/fingerprint/preview', [App\Http\Controllers\FingerprintController::class, 'preview'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint']);
Route::post('gmihr/device/fingerprint/confirm-save', [App\Http\Controllers\FingerprintController::class, 'confirmSave'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint']);
Route::delete('gmihr/device/fingerprint/clear', [App\Http\Controllers\FingerprintController::class, 'clear'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.device.fingerprint']);

// GMIHR - Time & Attendance - Attendance Log
Route::get('attendance-log', [App\Http\Controllers\AttendanceLogController::class, 'index'])
    ->middleware(['auth'])
    ->name('attendance-log.index');
Route::post('attendance-log/corrections', [App\Http\Controllers\AttendanceLogController::class, 'storeCorrection'])
    ->middleware(['auth'])
    ->name('attendance-log.corrections.store');
Route::post('attendance-log/correction-requests', [App\Http\Controllers\AttendanceLogController::class, 'storeCorrectionRequest'])
    ->middleware(['auth'])
    ->name('attendance-log.correction-requests.store');
Route::post('attendance-log/corrections/{correction}/approve', [App\Http\Controllers\AttendanceLogController::class, 'approveCorrection'])
    ->middleware(['auth'])
    ->name('attendance-log.corrections.approve');
Route::post('attendance-log/corrections/{correction}/reject', [App\Http\Controllers\AttendanceLogController::class, 'rejectCorrection'])
    ->middleware(['auth'])
    ->name('attendance-log.corrections.reject');
Route::delete('attendance-log/corrections/{correction}', [App\Http\Controllers\AttendanceLogController::class, 'destroyCorrection'])
    ->middleware(['auth'])
    ->name('attendance-log.corrections.destroy');

Route::get('absensi', [App\Http\Controllers\AbsensiController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.absensi'])
    ->name('absensi.index');
Route::post('absensi/submit', [App\Http\Controllers\AbsensiController::class, 'submit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.absensi'])
    ->name('absensi.submit');

Route::get('the-days', [App\Http\Controllers\TheDaysController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.the_days'])
    ->name('the-days.index');
Route::post('the-days', [App\Http\Controllers\TheDaysController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.the_days'])
    ->name('the-days.store');
Route::delete('the-days/{theDay}', [App\Http\Controllers\TheDaysController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.the_days'])
    ->name('the-days.destroy');

// GMIHR - Time & Attendance - Leave & Permission
Route::get('leave-permission', [App\Http\Controllers\LeavePermissionController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.index');
Route::get('leave-permission/create', [App\Http\Controllers\LeavePermissionController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.create');
Route::get('leave-permission/{leavePermission}/edit', [App\Http\Controllers\LeavePermissionController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.edit');
Route::post('leave-permission', [App\Http\Controllers\LeavePermissionController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.store');
Route::put('leave-permission/{leavePermission}', [App\Http\Controllers\LeavePermissionController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.update');
Route::delete('leave-permission/{leavePermission}', [App\Http\Controllers\LeavePermissionController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.destroy');
Route::delete('leave-permission-batch', [App\Http\Controllers\LeavePermissionController::class, 'destroyMany'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.destroyMany');
Route::get('leave-permission/{leavePermission}', [App\Http\Controllers\LeavePermissionController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission'])
    ->name('leave-permission.show');
// Backward-compatible leave permission routes
Route::get('gmihr/attendance/leave-permission', [App\Http\Controllers\LeavePermissionController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission']);
Route::get('gmihr/attendance/leave-permission/create', [App\Http\Controllers\LeavePermissionController::class, 'create'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission']);
Route::get('gmihr/attendance/leave-permission/{leavePermission}/edit', [App\Http\Controllers\LeavePermissionController::class, 'edit'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission']);
Route::post('gmihr/attendance/leave-permission', [App\Http\Controllers\LeavePermissionController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission']);
Route::put('gmihr/attendance/leave-permission/{leavePermission}', [App\Http\Controllers\LeavePermissionController::class, 'update'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission']);
Route::delete('gmihr/attendance/leave-permission/{leavePermission}', [App\Http\Controllers\LeavePermissionController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission']);
Route::get('gmihr/attendance/leave-permission/{leavePermission}', [App\Http\Controllers\LeavePermissionController::class, 'show'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.leave_permission']);

// GMIHR - Time & Attendance - Overtime
Route::get('overtime', [App\Http\Controllers\OvertimeController::class, 'index'])
    ->middleware(['auth'])
    ->name('overtime.index');
Route::get('overtime/create', [App\Http\Controllers\OvertimeController::class, 'create'])
    ->middleware(['auth'])
    ->name('overtime.create');
Route::post('overtime', [App\Http\Controllers\OvertimeController::class, 'store'])
    ->middleware(['auth'])
    ->name('overtime.store');
Route::put('overtime/{overtime}', [App\Http\Controllers\OvertimeController::class, 'update'])
    ->middleware(['auth'])
    ->name('overtime.update');
Route::delete('overtime/{overtime}', [App\Http\Controllers\OvertimeController::class, 'destroy'])
    ->middleware(['auth'])
    ->name('overtime.destroy');
Route::delete('overtime-batch', [App\Http\Controllers\OvertimeController::class, 'destroyMany'])
    ->middleware(['auth'])
    ->name('overtime.destroyMany');

// GMIHR - Time & Attendance - Overtime Show
Route::get('overtime/{overtime}', [App\Http\Controllers\OvertimeController::class, 'show'])
    ->middleware(['auth'])
    ->name('overtime.show');
// Backward-compatible overtime routes
Route::get('gmihr/attendance/overtime', [App\Http\Controllers\OvertimeController::class, 'index'])
    ->middleware(['auth']);
Route::get('gmihr/attendance/overtime/create', [App\Http\Controllers\OvertimeController::class, 'create'])
    ->middleware(['auth']);
Route::post('gmihr/attendance/overtime', [App\Http\Controllers\OvertimeController::class, 'store'])
    ->middleware(['auth']);
Route::put('gmihr/attendance/overtime/{overtime}', [App\Http\Controllers\OvertimeController::class, 'update'])
    ->middleware(['auth']);
Route::delete('gmihr/attendance/overtime/{overtime}', [App\Http\Controllers\OvertimeController::class, 'destroy'])
    ->middleware(['auth']);
Route::delete('gmihr/attendance/overtime-batch', [App\Http\Controllers\OvertimeController::class, 'destroyMany'])
    ->middleware(['auth']);
Route::get('gmihr/attendance/overtime/{overtime}', [App\Http\Controllers\OvertimeController::class, 'show'])
    ->middleware(['auth']);

// GMIHR - Time & Attendance - Approval
Route::get('attendance-approval', function () {
    return Inertia::render('GMIHR/AttendanceApproval/Index');
})->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.approval']);

// GMIHR - Time & Attendance - Roster
Route::get('roster', [RosterController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.upload'])
    ->name('roster.index');
Route::get('roster/upload', [RosterController::class, 'uploadPage'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.upload'])
    ->name('roster.upload.index');
Route::get('roster/list', [RosterController::class, 'listPage'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.list'])
    ->name('roster.list.index');
Route::post('roster/preview', [RosterController::class, 'preview'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.upload'])
    ->name('roster.preview');
Route::post('roster/upload', [RosterController::class, 'upload'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.upload'])
    ->name('roster.upload');
Route::post('roster/{batch}/approve', [RosterController::class, 'approve'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.list'])
    ->name('roster.approve');
Route::post('roster/{batch}/reject', [RosterController::class, 'reject'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.list'])
    ->name('roster.reject');
Route::get('roster/{batch}/view', [RosterController::class, 'view'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.list'])
    ->name('roster.view');
Route::get('roster/{batch}/download', [RosterController::class, 'download'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.list'])
    ->name('roster.download');
Route::get('roster/template', [RosterController::class, 'template'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.payroll.roster.upload'])
    ->name('roster.template');

// GMIHR - Attendance (import matrix bulanan)
Route::get('attendance', [App\Http\Controllers\AttendanceImportController::class, 'index'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.import'])
    ->name('attendance.index');
Route::post('attendance/import/preview', [App\Http\Controllers\AttendanceImportController::class, 'preview'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.import'])
    ->name('attendance.preview');
Route::post('attendance/import/store', [App\Http\Controllers\AttendanceImportController::class, 'store'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.import'])
    ->name('attendance.store');
Route::delete('attendance/import/batches/{batch}', [App\Http\Controllers\AttendanceImportController::class, 'destroy'])
    ->middleware(['auth', \App\Http\Middleware\EnsureModulePermission::class . ':gmihr.attendance.import'])
    ->name('attendance.batches.destroy');

// Attachment actions: delete and replace
Route::delete('tickets/{ticket}/attachments/{attachment}', [App\Http\Controllers\TicketController::class, 'destroyAttachment'])->middleware('auth')->name('tickets.attachments.destroy');
Route::post('tickets/{ticket}/attachments/{attachment}/replace', [App\Http\Controllers\TicketController::class, 'replaceAttachment'])->middleware('auth')->name('tickets.attachments.replace');

Route::get('/', function () {
    return Inertia::render('Login');
})->name('login');

Route::get('/signup', [UserController::class, 'showSignUp'])->name('signup');
Route::post('/signup', [UserController::class, 'store'])->name('signup.store');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::put('/password', [AuthController::class, 'changePassword'])
    ->middleware('auth')
    ->name('password.update');
Route::get('/temporary-user-access/{token}', [App\Http\Controllers\UserImpersonationController::class, 'confirm'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('user-impersonation.confirm');
Route::post('/temporary-user-access/stop', [App\Http\Controllers\UserImpersonationController::class, 'stop'])
    ->middleware('auth')
    ->name('user-impersonation.stop');
Route::post('/temporary-user-access/{token}', [App\Http\Controllers\UserImpersonationController::class, 'redeem'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('user-impersonation.redeem');

// Forgot Password
Route::get('/forgot-password', [App\Http\Controllers\ForgotPasswordController::class, 'showForgotPassword'])->name('forgot-password');
Route::post('/forgot-password/verify', [App\Http\Controllers\ForgotPasswordController::class, 'verify'])->name('forgot-password.verify');
Route::get('/reset-password', [App\Http\Controllers\ForgotPasswordController::class, 'showResetPassword'])->name('reset-password');
Route::post('/reset-password', [App\Http\Controllers\ForgotPasswordController::class, 'reset'])->name('reset-password.post');

Route::get('/terms-and-conditions', function () {
    return Inertia::render('TermsAndConditions');
})->name('terms');

Route::get('/privacy-policy', function () {
    return Inertia::render('PrivacyPolicy');
})->name('privacy');

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/session-timeout', function (Request $request) {
    if (Auth::check() && Auth::user()->hasModulePermission(\App\Models\User::SESSION_TIMEOUT_EXEMPT_PERMISSION)) {
        return redirect()->route('dashboard');
    }

    if (Auth::check()) {
        Auth::logout();
    }

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->name('session-timeout');

Route::post('/session-heartbeat', function (Request $request) {
    $user = $request->user();
    if (!$user->hasModulePermission(\App\Models\User::SESSION_TIMEOUT_EXEMPT_PERMISSION)) {
        return response()->json(['exempt' => false]);
    }

    $request->session()->put('_session_timeout_heartbeat', now()->timestamp);

    return response()->json(['exempt' => true]);
})->middleware('auth')->name('session.heartbeat');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');

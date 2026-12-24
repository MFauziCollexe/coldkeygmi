<?php

use App\Http\Controllers\CrossOdoo\ExternalWarehouseIntegrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('integrasi/v1')->group(function (): void {
    Route::post('external-warehouse-instructions', [ExternalWarehouseIntegrationController::class, 'receiveWarehouseInstruction'])
        ->name('api.integrasi.external-warehouse-instructions');

    Route::post('customer-instructions', [ExternalWarehouseIntegrationController::class, 'receiveCustomerInstruction'])
        ->name('api.integrasi.customer-instructions');
});

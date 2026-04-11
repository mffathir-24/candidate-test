<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImportExportController;
use App\Http\Controllers\LayerController;
use App\Http\Controllers\LayupController;
use App\Http\Controllers\SupplierController;

Route::prefix('v1')->group(function () {

    Route::get('export-all', [ImportExportController::class, 'exportAll']);

    Route::apiResource('suppliers', SupplierController::class);

    Route::get('layups', [LayupController::class, 'globalIndex']);
    Route::get('layers', [LayerController::class, 'globalIndex']);
    
    Route::get('suppliers/{supplier}/export', [ImportExportController::class, 'export'])
        ->name('suppliers.export');

    Route::post('suppliers/{supplier}/import', [ImportExportController::class, 'import'])
        ->name('suppliers.import');

    Route::post('suppliers/{supplier}/import/dry-run', [ImportExportController::class, 'dryRun'])
        ->name('suppliers.import.dry-run');

    Route::post('suppliers/{supplier}/layups/{layup}/duplicate', [LayupController::class, 'duplicate'])
        ->name('suppliers.layups.duplicate');

    Route::apiResource('suppliers.layups', LayupController::class);

    Route::apiResource('suppliers.layups.layers', LayerController::class);
    
});
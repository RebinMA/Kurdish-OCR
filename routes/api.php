<?php

use App\Http\Controllers\Api\V1\OcrController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('health', HealthController::class)->name('health');

    Route::post('ocr', [OcrController::class, 'store'])->name('ocr');
});

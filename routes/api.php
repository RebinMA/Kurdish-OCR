<?php

use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\OcrController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\EnsureOcrApiIsEnabled;
use App\Models\OcrDocument;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
 * Resolve {document} only among the authenticated user's documents, so another
 * user's document is indistinguishable from a missing one (404).
 */
Route::bind('document', function (string $id): OcrDocument {
    $user = Auth::user();

    return OcrDocument::query()
        ->whereBelongsTo($user instanceof User ? $user : abort(404))
        ->findOrFail($id);
});

Route::prefix('v1')->name('api.v1.')->middleware(EnsureOcrApiIsEnabled::class)->group(function () {
    Route::get('health', HealthController::class)->name('health');

    Route::post('ocr', [OcrController::class, 'store'])->name('ocr');

    Route::apiResource('documents', DocumentController::class)->except('update');
});

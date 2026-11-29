<?php

namespace App\Providers;

use App\Contracts\OcrEngine;
use App\Ocr\ImagePreprocessor;
use App\Ocr\TesseractEngine;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class OcrServiceProvider extends ServiceProvider
{
    /**
     * Register the OCR engine and its collaborators.
     */
    public function register(): void
    {
        $this->app->singleton(OcrEngine::class, fn (Application $app): TesseractEngine => new TesseractEngine(
            binary: (string) config('ocr.tesseract_binary'),
            language: (string) config('ocr.lang'),
            tessdataDir: config('ocr.tessdata_dir') ?: null,
            timeout: (int) config('ocr.timeout'),
            modelVersion: (string) config('ocr.model_version'),
        ));

        $this->app->bind(ImagePreprocessor::class, fn (): ImagePreprocessor => new ImagePreprocessor(
            storage_path('app/private/tmp'),
        ));
    }
}

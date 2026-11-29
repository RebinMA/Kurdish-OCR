<?php

namespace App\Providers;

use App\Contracts\OcrEngine;
use App\Jobs\ProcessOcrDocument;
use App\Ocr\ImagePreprocessor;
use App\Ocr\PdfRasterizer;
use App\Ocr\TesseractEngine;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Queue;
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
            preserveInterwordSpaces: (bool) config('ocr.preserve_interword_spaces'),
        ));

        $this->app->bind(ImagePreprocessor::class, fn (): ImagePreprocessor => new ImagePreprocessor(
            storage_path('app/private/tmp'),
        ));

        $this->app->bind(PdfRasterizer::class, fn (): PdfRasterizer => new PdfRasterizer(
            dpi: (int) config('ocr.pdf_dpi'),
            maxPages: (int) config('ocr.max_pdf_pages'),
            timeoutPerPage: (int) config('ocr.timeout'),
            pdfinfoBinary: (string) config('ocr.pdfinfo_binary'),
            pdftoppmBinary: (string) config('ocr.pdftoppm_binary'),
        ));
    }

    /**
     * Send document jobs to the dedicated "ocr" queue.
     */
    public function boot(): void
    {
        Queue::route(ProcessOcrDocument::class, 'ocr');
    }
}

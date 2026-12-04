<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API
    |--------------------------------------------------------------------------
    |
    | The /api/v1 endpoints answer 404 unless this is on. The web demo works
    | either way.
    |
    */

    'api_enabled' => (bool) env('OCR_API_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Tesseract Engine
    |--------------------------------------------------------------------------
    |
    | The Tesseract binary, the folder that holds the trained model, and the
    | language passed to "-l". A null tessdata dir uses Tesseract's default.
    | Use absolute binary paths when PHP runs under a web server (PHP-FPM,
    | Herd, Valet), whose PATH usually doesn't include /opt/homebrew/bin.
    |
    */

    'tesseract_binary' => env('OCR_TESSERACT_BINARY', 'tesseract'),

    'pdfinfo_binary' => env('OCR_PDFINFO_BINARY', 'pdfinfo'),

    'pdftoppm_binary' => env('OCR_PDFTOPPM_BINARY', 'pdftoppm'),

    'tessdata_dir' => env('OCR_TESSDATA_DIR'),

    'lang' => env('OCR_LANG', 'ckb'),

    'model_version' => env('OCR_MODEL_VERSION', 'ckb-v1.1'),

    /*
    |--------------------------------------------------------------------------
    | Recognition Defaults
    |--------------------------------------------------------------------------
    |
    | The default mode is one of "line", "block" or "page" (see OcrMode).
    | The timeout is in seconds per Tesseract call.
    |
    */

    'default_mode' => env('OCR_DEFAULT_MODE', 'block'),

    'timeout' => (int) env('OCR_TIMEOUT', 60),

    'preprocess' => (bool) env('OCR_PREPROCESS', true),

    /*
    | Passes "-c preserve_interword_spaces=1" to Tesseract. Off by default: with the
    | ckb model it drops real spaces between RTL words (e.g. "کوێ بەرم" → "کوێبەرم").
    */

    'preserve_interword_spaces' => (bool) env('OCR_PRESERVE_INTERWORD_SPACES', false),

    /*
    |--------------------------------------------------------------------------
    | Uploads and Documents
    |--------------------------------------------------------------------------
    */

    'max_upload_kb' => (int) env('OCR_MAX_UPLOAD_KB', 10240),

    'max_pdf_pages' => (int) env('OCR_MAX_PDF_PAGES', 50),

    'pdf_dpi' => (int) env('OCR_PDF_DPI', 300),

    'keep_uploads' => (bool) env('OCR_KEEP_UPLOADS', false),

    'retention_days' => (int) env('OCR_RETENTION_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Rate Limits
    |--------------------------------------------------------------------------
    */

    'rate_per_minute' => (int) env('OCR_RATE_PER_MINUTE', 30),

    'demo_rate_per_minute' => (int) env('OCR_DEMO_RATE_PER_MINUTE', 10),

    'demo_max_upload_kb' => (int) env('OCR_DEMO_MAX_UPLOAD_KB', 5120),

    /*
    |--------------------------------------------------------------------------
    | Web Demo
    |--------------------------------------------------------------------------
    |
    | The source repository linked from the demo page footer (hidden when empty).
    |
    */

    'github_url' => env('OCR_GITHUB_URL', 'https://github.com/RebinMA/Kurdish-OCR'),

];

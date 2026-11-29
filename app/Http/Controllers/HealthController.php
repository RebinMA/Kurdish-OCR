<?php

namespace App\Http\Controllers;

use App\Contracts\OcrEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class HealthController extends Controller
{
    /**
     * How long the Tesseract probe is cached, in seconds.
     */
    private const int CACHE_SECONDS = 300;

    /**
     * Report the Tesseract version and whether the OCR language is installed.
     */
    public function __invoke(OcrEngine $engine): JsonResponse
    {
        $language = (string) config('ocr.lang');

        /** @var array{tesseract: string|null, language_available: bool} $probe */
        $probe = Cache::remember('ocr:health', self::CACHE_SECONDS, fn (): array => [
            'tesseract' => $engine->version(),
            'language_available' => in_array($language, $engine->availableLanguages(), true),
        ]);

        return response()->json([
            'data' => [
                'status' => $probe['language_available'] ? 'ok' : 'degraded',
                'tesseract' => $probe['tesseract'],
                'language' => $language,
                'language_available' => $probe['language_available'],
                'model_version' => config('ocr.model_version'),
            ],
        ], $probe['language_available'] ? 200 : 503);
    }
}

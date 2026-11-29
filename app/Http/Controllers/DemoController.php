<?php

namespace App\Http\Controllers;

use App\Enums\OcrMode;
use App\Http\Requests\DemoRecognizeRequest;
use App\Http\Resources\OcrResultResource;
use App\Models\OcrUsage;
use App\Ocr\OcrService;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Attributes\Controllers\Middleware;

#[Middleware('throttle:ocr-demo', only: ['recognize'])]
class DemoController extends Controller
{
    /**
     * The public upload page.
     */
    public function show(): View
    {
        return view('demo', [
            'defaultMode' => OcrMode::default(),
            'maxUploadKb' => (int) config('ocr.demo_max_upload_kb'),
            'modelVersion' => (string) config('ocr.model_version'),
            'githubUrl' => config('ocr.github_url'),
            'canonicalUrl' => SeoController::absoluteUrl(),
            'shareImageUrl' => SeoController::absoluteUrl('og-image.png'),
        ]);
    }

    /**
     * Recognize one image for an anonymous visitor. The upload is PHP's temp file, removed after the request.
     */
    public function recognize(DemoRecognizeRequest $request, OcrService $ocr): OcrResultResource
    {
        $options = $request->ocrOptions();

        $result = $ocr->recognize((string) $request->file('file')?->getRealPath(), $options);

        OcrUsage::recordDemo($request->ip(), durationMs: $result->durationMs);

        return new OcrResultResource($result, $options->mode);
    }
}

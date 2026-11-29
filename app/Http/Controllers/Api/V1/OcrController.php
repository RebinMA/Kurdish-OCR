<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecognizeImageRequest;
use App\Http\Resources\OcrResultResource;
use App\Models\OcrUsage;
use App\Models\User;
use App\Ocr\OcrService;
use Illuminate\Routing\Attributes\Controllers\Middleware;

#[Middleware('auth:sanctum')]
#[Middleware('abilities:ocr')]
#[Middleware('throttle:ocr')]
class OcrController extends Controller
{
    /**
     * Recognize the text in one uploaded image, synchronously.
     */
    public function store(RecognizeImageRequest $request, OcrService $ocr): OcrResultResource
    {
        $options = $request->ocrOptions();

        $result = $ocr->recognize((string) $request->file('file')?->getRealPath(), $options);

        /** @var User $user */
        $user = $request->user();

        OcrUsage::recordApi($user, pages: 1, durationMs: $result->durationMs);

        return new OcrResultResource($result, $options->mode);
    }
}

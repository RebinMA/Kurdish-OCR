<?php

namespace App\Http\Resources;

use App\Enums\OcrMode;
use App\Ocr\OcrResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property OcrResult $resource
 */
class OcrResultResource extends JsonResource
{
    public function __construct(OcrResult $result, private readonly OcrMode $mode)
    {
        parent::__construct($result);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array{text: string, mode: string, confidence: float|null, duration_ms: int, model_version: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'text' => $this->resource->text,
            'mode' => $this->mode->value,
            'confidence' => $this->resource->confidence,
            'duration_ms' => $this->resource->durationMs,
            'model_version' => $this->resource->modelVersion,
        ];
    }

    /**
     * Emit Kurdish text as readable UTF-8 instead of \u escapes.
     */
    public function jsonOptions(): int
    {
        return JSON_UNESCAPED_UNICODE;
    }
}

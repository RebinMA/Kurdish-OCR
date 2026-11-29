<?php

namespace App\Http\Resources;

use App\Enums\DocumentStatus;
use App\Models\OcrDocument;
use App\Models\OcrPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Text and pages are included only for a finished document whose pages were loaded,
 * so list responses (which don't load pages) stay small.
 *
 * @mixin OcrDocument
 */
class DocumentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $withContent = $this->status === DocumentStatus::Done && $this->relationLoaded('pages');

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'original_name' => $this->original_name,
            'page_count' => $this->page_count,
            'mode' => $this->mode->value,
            'text' => $this->when($withContent, fn () => $this->text),
            'pages' => $this->when($withContent, fn () => $this->pages->map(fn (OcrPage $page): array => [
                'page' => $page->page_number,
                'text' => $page->text,
                'duration_ms' => $page->duration_ms,
            ])->all()),
            'error' => $this->error,
            'model_version' => $this->model_version,
            'created_at' => $this->created_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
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

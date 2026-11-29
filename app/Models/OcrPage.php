<?php

namespace App\Models;

use Database\Factories\OcrPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ocr_document_id
 * @property int $page_number
 * @property string $text
 * @property float|null $confidence
 * @property int $duration_ms
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ocr_document_id', 'page_number', 'text', 'confidence', 'duration_ms'])]
class OcrPage extends Model
{
    /** @use HasFactory<OcrPageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<OcrDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(OcrDocument::class, 'ocr_document_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
            'confidence' => 'float',
            'duration_ms' => 'integer',
        ];
    }
}

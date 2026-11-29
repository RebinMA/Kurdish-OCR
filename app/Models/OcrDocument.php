<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\OcrMode;
use Database\Factories\OcrDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * An uploaded PDF or image, recognized asynchronously.
 *
 * @property string $id
 * @property int $user_id
 * @property DocumentStatus $status
 * @property string $original_name
 * @property string $mime
 * @property int $size_bytes
 * @property string|null $path Path on the local (private) disk; null once deleted.
 * @property OcrMode $mode
 * @property int|null $page_count
 * @property string|null $text
 * @property string|null $error
 * @property string $model_version
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'status', 'original_name', 'mime', 'size_bytes', 'path', 'mode', 'page_count', 'text', 'error', 'model_version', 'started_at', 'finished_at'])]
class OcrDocument extends Model
{
    /** @use HasFactory<OcrDocumentFactory> */
    use HasFactory, HasUlids, Prunable;

    /**
     * The disk that holds uploaded documents.
     */
    public const string DISK = 'local';

    /**
     * Delete the stored file along with the record, including when pruned.
     */
    protected static function booted(): void
    {
        static::deleted(fn (OcrDocument $document) => $document->deleteFile());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OcrPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(OcrPage::class)->orderBy('page_number');
    }

    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf';
    }

    /**
     * The absolute path of the stored upload.
     */
    public function absolutePath(): ?string
    {
        return $this->path === null ? null : Storage::disk(self::DISK)->path($this->path);
    }

    /**
     * Delete the stored upload, if any, and forget its path.
     */
    public function deleteFile(): void
    {
        if ($this->path === null) {
            return;
        }

        Storage::disk(self::DISK)->delete($this->path);

        if ($this->exists) {
            $this->forceFill(['path' => null])->saveQuietly();
        }
    }

    /**
     * Finished or failed documents older than the retention period.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->whereIn('status', [DocumentStatus::Done, DocumentStatus::Failed])
            ->where('finished_at', '<=', now()->subDays((int) config('ocr.retention_days')));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'mode' => OcrMode::class,
            'size_bytes' => 'integer',
            'page_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}

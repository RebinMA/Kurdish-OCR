<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Exceptions\OcrFailedException;
use App\Models\OcrDocument;
use App\Models\OcrUsage;
use App\Ocr\OcrOptions;
use App\Ocr\OcrService;
use App\Ocr\PdfRasterizer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

/**
 * Recognizes every page of an uploaded document. Routed to the "ocr" queue in OcrServiceProvider.
 */
#[Tries(1)]
#[Timeout(1800)]
#[FailOnTimeout]
#[DeleteWhenMissingModels]
class ProcessOcrDocument implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * The message stored for failures that are not OcrFailedException, which may hold paths.
     */
    public const string GENERIC_ERROR = 'The document could not be processed.';

    public function __construct(public OcrDocument $document) {}

    public function uniqueId(): string
    {
        return $this->document->id;
    }

    /**
     * Execute the job.
     */
    public function handle(OcrService $ocr, PdfRasterizer $rasterizer): void
    {
        $document = $this->document;
        $pageDirectory = storage_path('app/private/tmp/'.Str::ulid());

        $document->pages()->delete();
        $document->update(['status' => DocumentStatus::Processing, 'started_at' => now(), 'error' => null]);

        try {
            $source = $document->absolutePath() ?? throw OcrFailedException::unreadableImage();

            $pageImages = $document->isPdf() ? $rasterizer->rasterize($source, $pageDirectory) : [$source];

            $options = OcrOptions::fromConfig(mode: $document->mode);
            $texts = [];
            $durationMs = 0;

            foreach ($pageImages as $index => $pageImage) {
                $result = $ocr->recognize($pageImage, $options);

                $document->pages()->create([
                    'page_number' => $index + 1,
                    'text' => $result->text,
                    'confidence' => $result->confidence,
                    'duration_ms' => $result->durationMs,
                ]);

                $texts[] = $result->text;
                $durationMs += $result->durationMs;
            }

            $document->update([
                'status' => DocumentStatus::Done,
                'page_count' => count($pageImages),
                'text' => implode("\n\n", $texts),
                'finished_at' => now(),
            ]);

            OcrUsage::recordApi($document->user, pages: count($pageImages), durationMs: $durationMs);
        } catch (Throwable $exception) {
            $this->markFailed($exception);

            report($exception);
        } finally {
            File::deleteDirectory($pageDirectory);

            if (! config('ocr.keep_uploads')) {
                $document->deleteFile();
            }
        }
    }

    /**
     * Called by the worker when the job dies outside handle(), e.g. on a timeout.
     */
    public function failed(?Throwable $exception): void
    {
        $this->markFailed($exception);

        if (! config('ocr.keep_uploads')) {
            $this->document->deleteFile();
        }
    }

    private function markFailed(?Throwable $exception): void
    {
        $this->document->update([
            'status' => DocumentStatus::Failed,
            'error' => $exception instanceof OcrFailedException ? $exception->getMessage() : self::GENERIC_ERROR,
            'finished_at' => now(),
        ]);
    }
}

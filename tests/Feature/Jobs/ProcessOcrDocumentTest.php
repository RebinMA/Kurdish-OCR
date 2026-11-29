<?php

use App\Enums\DocumentStatus;
use App\Enums\UsageChannel;
use App\Exceptions\OcrFailedException;
use App\Jobs\ProcessOcrDocument;
use App\Models\OcrDocument;
use App\Models\OcrUsage;
use App\Ocr\OcrService;
use App\Ocr\PdfRasterizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\mock;

/**
 * A queued document whose upload is a real PNG on the faked local disk.
 */
function queuedImageDocument(): OcrDocument
{
    Storage::fake('local');
    $path = UploadedFile::fake()->image('scan.png', 1200, 200)->store('ocr', 'local');

    return OcrDocument::factory()->image()->create(['path' => $path]);
}

it('marks the document done, saves a page row and records usage', function () {
    fakeOcrEngine()->returning("خەیاڵی ئەم ژینە\n");
    $document = queuedImageDocument();
    $upload = $document->path;

    ProcessOcrDocument::dispatchSync($document);

    $document->refresh();
    expect($document->status)->toBe(DocumentStatus::Done)
        ->and($document->page_count)->toBe(1)
        ->and($document->text)->toBe('خەیاڵی ئەم ژینە')
        ->and($document->started_at)->not->toBeNull()
        ->and($document->finished_at)->not->toBeNull()
        ->and($document->pages()->sole()->only('page_number', 'text'))->toBe(['page_number' => 1, 'text' => 'خەیاڵی ئەم ژینە']);

    expect(OcrUsage::sole())
        ->user_id->toBe($document->user_id)
        ->channel->toBe(UsageChannel::Api)
        ->pages->toBe(1);

    Storage::disk('local')->assertMissing($upload);
    expect($document->path)->toBeNull();
});

it('keeps the upload when OCR_KEEP_UPLOADS is on', function () {
    config(['ocr.keep_uploads' => true]);
    fakeOcrEngine();
    $document = queuedImageDocument();

    ProcessOcrDocument::dispatchSync($document);

    Storage::disk('local')->assertExists($document->refresh()->path);
});

it('recognizes every page of a PDF and joins the text with a blank line', function () {
    $engine = fakeOcrEngine();
    Storage::fake('local');
    Storage::disk('local')->put('ocr/letter.pdf', '%PDF-1.4');
    $document = OcrDocument::factory()->create(['path' => 'ocr/letter.pdf']);

    mock(PdfRasterizer::class)
        ->shouldReceive('rasterize')
        ->once()
        ->andReturnUsing(function (string $pdf, string $directory): array {
            mkdir($directory, 0755, true);

            return array_map(function (int $page) use ($directory): string {
                imagepng(imagecreatetruecolor(1200, 200), $path = "{$directory}/page-{$page}.png");

                return $path;
            }, [1, 2]);
        });

    $engine->returning('یەکەم');
    ProcessOcrDocument::dispatchSync($document);

    $document->refresh();
    expect($document->status)->toBe(DocumentStatus::Done)
        ->and($document->page_count)->toBe(2)
        ->and($document->text)->toBe("یەکەم\n\nیەکەم")
        ->and($document->pages()->pluck('page_number')->all())->toBe([1, 2])
        ->and(glob(storage_path('app/private/tmp/*/page-*.png')))->toBeEmpty();
});

it('marks the document failed with the engine\'s safe message', function () {
    Exceptions::fake();
    fakeOcrEngine()->failWith(OcrFailedException::timedOut());
    $document = queuedImageDocument();

    ProcessOcrDocument::dispatchSync($document);

    expect($document->refresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error->toBe('The OCR engine timed out.')
        ->finished_at->not->toBeNull();
    expect(OcrUsage::count())->toBe(0);
    Exceptions::assertReported(OcrFailedException::class);
});

it('stores a generic message for unexpected errors so no paths leak', function () {
    Exceptions::fake();
    fakeOcrEngine()->failWith();
    $document = queuedImageDocument();

    mock(OcrService::class)
        ->shouldReceive('recognize')
        ->andThrow(new RuntimeException('Cannot open /var/www/storage/app/private/ocr/secret.png'));

    ProcessOcrDocument::dispatchSync($document);

    expect($document->refresh())
        ->status->toBe(DocumentStatus::Failed)
        ->error->toBe('The document could not be processed.');
    Exceptions::assertReported(RuntimeException::class);
});

it('is unique per document', function () {
    $document = OcrDocument::factory()->create();

    expect((new ProcessOcrDocument($document))->uniqueId())->toBe($document->id);
});

<?php

/*
 * Runs the real Tesseract binary and ckb.traineddata. Skipped automatically when the
 * language isn't installed (e.g. in CI, since the model is not in the repo).
 *
 * Run only these: php artisan test --group=tesseract
 */

use App\Contracts\OcrEngine;
use App\Enums\DocumentStatus;
use App\Enums\OcrMode;
use App\Jobs\ProcessOcrDocument;
use App\Models\OcrDocument;
use App\Models\User;
use App\Ocr\OcrOptions;
use App\Ocr\OcrService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

pest()->group('tesseract');

const SORANI_LINE = 'خەیاڵی ئەم ژینە نوێیە بۆ کوێ بەرم';
const SORANI_SECOND_PAGE = 'زمانی کوردی زمانێکی جوانە';

/**
 * Grapheme-level edit distance over the expected length. Byte-based levenshtein() is wrong for Kurdish.
 */
function characterErrorRate(string $expected, string $actual): float
{
    return grapheme_levenshtein($expected, $actual) / grapheme_strlen($expected);
}

beforeEach(function () {
    $language = (string) config('ocr.lang');

    if (! in_array($language, app(OcrEngine::class)->availableLanguages(), true)) {
        $this->markTestSkipped("Tesseract language [{$language}] is not installed.");
    }
});

it('recognizes the Sorani line fixture within a 10% character error rate', function () {
    $result = app(OcrService::class)->recognize(
        base_path('tests/Fixtures/sorani-line.jpg'),
        new OcrOptions(mode: OcrMode::Line, preprocess: true, withConfidence: true),
    );

    expect(characterErrorRate(SORANI_LINE, $result->text))->toBeLessThanOrEqual(0.10)
        ->and($result->confidence)->toBeFloat()->toBeGreaterThan(0)
        ->and($result->modelVersion)->toBe(config('ocr.model_version'));
});

it('returns the Sorani text from the API endpoint', function () {
    Sanctum::actingAs(User::factory()->create(), ['ocr']);
    $upload = new UploadedFile(base_path('tests/Fixtures/sorani-line.jpg'), 'sorani-line.jpg', 'image/jpeg', test: true);

    $text = $this->postJson(route('api.v1.ocr'), ['file' => $upload, 'mode' => 'line'])
        ->assertOk()
        ->json('data.text');

    expect(characterErrorRate(SORANI_LINE, $text))->toBeLessThanOrEqual(0.10);
});

it('runs a two-page PDF through the document job', function () {
    Storage::fake('local');
    Storage::disk('local')->put('ocr/two-pages.pdf', (string) file_get_contents(base_path('tests/Fixtures/sorani-2-pages.pdf')));
    $document = OcrDocument::factory()->create(['path' => 'ocr/two-pages.pdf', 'mode' => OcrMode::Page]);

    ProcessOcrDocument::dispatchSync($document);

    $document->refresh();
    $pages = $document->pages()->pluck('text')->all();

    expect($document->status)->toBe(DocumentStatus::Done)
        ->and($document->error)->toBeNull()
        ->and($document->page_count)->toBe(2)
        ->and($pages)->toHaveCount(2)
        ->and(characterErrorRate(SORANI_LINE, $pages[0]))->toBeLessThanOrEqual(0.10)
        ->and(characterErrorRate(SORANI_SECOND_PAGE, $pages[1]))->toBeLessThanOrEqual(0.10)
        ->and($document->text)->toBe(implode("\n\n", $pages));

    Storage::disk('local')->assertMissing('ocr/two-pages.pdf');
});

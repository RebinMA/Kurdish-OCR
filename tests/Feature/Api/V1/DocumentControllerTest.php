<?php

use App\Enums\DocumentStatus;
use App\Enums\OcrMode;
use App\Jobs\ProcessOcrDocument;
use App\Models\OcrDocument;
use App\Models\OcrPage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

describe('store', function () {
    it('returns 401 without a token', function () {
        $this->postJson(route('api.v1.documents.store'))->assertUnauthorized();
    });

    it('returns 422 for a file that is neither a PDF nor an image', function () {
        Sanctum::actingAs(User::factory()->create(), ['ocr']);

        $this->postJson(route('api.v1.documents.store'), ['file' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain')])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed');
    });

    it('returns 202, stores the file under a random name and queues the job', function () {
        Storage::fake('local');
        Queue::fake([ProcessOcrDocument::class]);
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['ocr']);

        $response = $this->postJson(route('api.v1.documents.store'), [
            'file' => UploadedFile::fake()->create('../../etc/letter.pdf', 20, 'application/pdf'),
            'mode' => 'page',
        ]);

        $document = OcrDocument::sole();

        $response->assertAccepted()
            ->assertHeader('Location', route('api.v1.documents.show', $document))
            ->assertJsonPath('data.id', $document->id)
            ->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.mode', 'page')
            ->assertJsonMissingPath('data.text');

        expect($document->user_id)->toBe($user->id)
            ->and($document->path)->toBe("ocr/{$document->id}.pdf")
            ->and($document->mode)->toBe(OcrMode::Page);
        Storage::disk('local')->assertExists($document->path);

        Queue::assertPushedOn('ocr', ProcessOcrDocument::class, fn (ProcessOcrDocument $job) => $job->document->is($document));
    });
});

describe('show', function () {
    it('returns the text and pages of a finished document', function () {
        $user = User::factory()->create();
        $document = OcrDocument::factory()->for($user)->done("یەکەم\n\nدووەم")->create(['page_count' => 2]);
        OcrPage::factory()->for($document, 'document')->createMany([
            ['page_number' => 2, 'text' => 'دووەم', 'duration_ms' => 20],
            ['page_number' => 1, 'text' => 'یەکەم', 'duration_ms' => 10],
        ]);
        Sanctum::actingAs($user, ['ocr']);

        $this->getJson(route('api.v1.documents.show', $document))
            ->assertOk()
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('data.text', "یەکەم\n\nدووەم")
            ->assertJsonPath('data.pages', [
                ['page' => 1, 'text' => 'یەکەم', 'duration_ms' => 10],
                ['page' => 2, 'text' => 'دووەم', 'duration_ms' => 20],
            ]);
    });

    it('leaves out text and pages until the document is done', function () {
        $user = User::factory()->create();
        $document = OcrDocument::factory()->for($user)->create(['status' => DocumentStatus::Processing]);
        Sanctum::actingAs($user, ['ocr']);

        $this->getJson(route('api.v1.documents.show', $document))
            ->assertOk()
            ->assertJsonPath('data.status', 'processing')
            ->assertJsonMissingPath('data.text')
            ->assertJsonMissingPath('data.pages');
    });

    it('returns 404 for another user\'s document', function () {
        $document = OcrDocument::factory()->done()->create();
        Sanctum::actingAs(User::factory()->create(), ['ocr']);

        $this->getJson(route('api.v1.documents.show', $document))
            ->assertNotFound()
            ->assertExactJson(['error' => ['code' => 'not_found', 'message' => 'Not found.']]);
    });

    it('returns 401 without a token', function () {
        $document = OcrDocument::factory()->create();

        $this->getJson(route('api.v1.documents.show', $document))->assertUnauthorized();
    });
});

describe('index', function () {
    it('lists only the user\'s documents, newest first, without their text', function () {
        $user = User::factory()->create();
        $older = OcrDocument::factory()->for($user)->done()->create(['created_at' => now()->subDay()]);
        $newer = OcrDocument::factory()->for($user)->create();
        OcrDocument::factory()->create();
        Sanctum::actingAs($user, ['ocr']);

        $this->getJson(route('api.v1.documents.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonMissingPath('data.1.text')
            ->assertJsonPath('meta.per_page', 20);
    });
});

describe('destroy', function () {
    it('deletes the record and its file', function () {
        Storage::fake('local');
        Storage::disk('local')->put('ocr/stored.pdf', 'pdf');
        $user = User::factory()->create();
        $document = OcrDocument::factory()->for($user)->create(['path' => 'ocr/stored.pdf']);
        Sanctum::actingAs($user, ['ocr']);

        $this->deleteJson(route('api.v1.documents.destroy', $document))->assertNoContent();

        $this->assertModelMissing($document);
        Storage::disk('local')->assertMissing('ocr/stored.pdf');
    });

    it('returns 404 for another user\'s document and keeps it', function () {
        $document = OcrDocument::factory()->create();
        Sanctum::actingAs(User::factory()->create(), ['ocr']);

        $this->deleteJson(route('api.v1.documents.destroy', $document))->assertNotFound();

        $this->assertModelExists($document);
    });
});

<?php

use App\Enums\DocumentStatus;
use App\Models\OcrDocument;
use Illuminate\Support\Facades\Storage;

it('prunes finished and failed documents past the retention period, with their files', function () {
    config(['ocr.retention_days' => 7]);
    Storage::fake('local');
    Storage::disk('local')->put('ocr/old.png', 'png');

    $oldDone = OcrDocument::factory()->done()->create(['finished_at' => now()->subDays(8), 'path' => 'ocr/old.png']);
    $oldFailed = OcrDocument::factory()->failed()->create(['finished_at' => now()->subDays(8)]);
    $recent = OcrDocument::factory()->done()->create(['finished_at' => now()->subDays(6)]);
    $stillQueued = OcrDocument::factory()->create(['status' => DocumentStatus::Queued, 'created_at' => now()->subDays(30)]);

    $this->artisan('model:prune', ['--model' => [OcrDocument::class]])->assertSuccessful();

    $this->assertModelMissing($oldDone);
    $this->assertModelMissing($oldFailed);
    $this->assertModelExists($recent);
    $this->assertModelExists($stillQueued);
    Storage::disk('local')->assertMissing('ocr/old.png');
});

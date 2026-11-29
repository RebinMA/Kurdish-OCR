<?php

use App\Enums\OcrMode;
use App\Enums\UsageChannel;
use App\Exceptions\OcrFailedException;
use App\Models\OcrUsage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;

function ocrImage(): UploadedFile
{
    return UploadedFile::fake()->image('line.png', 400, 40);
}

it('hides the API behind a 404 when it is turned off', function () {
    config(['ocr.api_enabled' => false]);
    $engine = fakeOcrEngine();
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
    $this->getJson(route('api.v1.health'))->assertNotFound();
    expect($engine->calls)->toBeEmpty();
});

it('returns 401 without a token', function () {
    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])
        ->assertUnauthorized()
        ->assertExactJson(['error' => ['code' => 'unauthenticated', 'message' => 'Unauthenticated.']]);
});

it('returns 403 for a token without the ocr ability', function () {
    Sanctum::actingAs(User::factory()->create(), ['something-else']);

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])
        ->assertForbidden()
        ->assertJsonPath('error.code', 'forbidden');
});

it('returns 422 when the file is missing', function () {
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->postJson(route('api.v1.ocr'), [])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonPath('error.details.file.0', 'The file field is required.');
});

it('returns 422 when the file is not an image', function () {
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $path = tempnam(sys_get_temp_dir(), 'ocr');
    file_put_contents($path, 'plain text pretending to be a picture');
    $file = new UploadedFile($path, 'fake.png', 'image/png', test: true);

    $this->postJson(route('api.v1.ocr'), ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonPath('error.details.file.0', 'The file field must be a file of type: png, jpg, jpeg, webp, tiff, bmp.');
});

it('returns 422 for an invalid mode', function () {
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage(), 'mode' => 'paragraph'])
        ->assertUnprocessable()
        ->assertJsonPath('error.details.mode.0', 'The selected mode is invalid.');
});

it('returns 413 when the file is over the upload limit', function () {
    config(['ocr.max_upload_kb' => 1]);
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->postJson(route('api.v1.ocr'), ['file' => UploadedFile::fake()->image('big.png', 400, 40)->size(50)])
        ->assertStatus(413)
        ->assertJsonPath('error.code', 'file_too_large');
});

it('returns the recognized text and records usage', function () {
    $engine = fakeOcrEngine()->returning("  خەیاڵی ئەم ژینە  \n\n");
    $user = User::factory()->create();
    Sanctum::actingAs($user, ['ocr']);

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage(), 'mode' => 'line'])
        ->assertOk()
        ->assertJsonPath('data.text', 'خەیاڵی ئەم ژینە')
        ->assertJsonPath('data.mode', 'line')
        ->assertJsonPath('data.confidence', null)
        ->assertJsonPath('data.model_version', 'ckb-v1.0')
        ->assertJsonStructure(['data' => ['text', 'mode', 'confidence', 'duration_ms', 'model_version']]);

    expect($engine->calls)->toHaveCount(1)
        ->and($engine->calls[0]['options']->mode)->toBe(OcrMode::Line);

    $usage = OcrUsage::sole();
    expect($usage->user_id)->toBe($user->id)
        ->and($usage->channel)->toBe(UsageChannel::Api)
        ->and($usage->pages)->toBe(1);
});

it('uses the configured default mode when none is given', function () {
    config(['ocr.default_mode' => 'page']);
    fakeOcrEngine();
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])
        ->assertOk()
        ->assertJsonPath('data.mode', 'page');
});

it('returns a confidence when include_confidence is true', function () {
    fakeOcrEngine();
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->post(route('api.v1.ocr'), ['file' => ocrImage(), 'include_confidence' => 'true'], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.confidence', 91.4);
});

it('skips preprocessing when preprocess is false', function () {
    $engine = fakeOcrEngine();
    Sanctum::actingAs(User::factory()->create(), ['ocr']);
    $file = ocrImage();

    $this->post(route('api.v1.ocr'), ['file' => $file, 'preprocess' => 'false'], ['Accept' => 'application/json'])
        ->assertOk();

    expect($engine->calls[0]['options']->preprocess)->toBeFalse()
        ->and($engine->calls[0]['path'])->toBe($file->getRealPath());
});

it('returns 500 with a safe message when OCR fails', function () {
    fakeOcrEngine()->failWith(OcrFailedException::languageMissing('ckb'));
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])
        ->assertStatus(500)
        ->assertExactJson(['error' => ['code' => 'ocr_failed', 'message' => 'The OCR language [ckb] is not installed.']]);

    expect(OcrUsage::count())->toBe(0);
});

it('returns 429 after the configured number of requests', function () {
    config(['ocr.rate_per_minute' => 2]);
    fakeOcrEngine();
    Sanctum::actingAs(User::factory()->create(), ['ocr']);

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])->assertOk();
    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])->assertOk();

    $this->postJson(route('api.v1.ocr'), ['file' => ocrImage()])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('error.code', 'rate_limited');
});

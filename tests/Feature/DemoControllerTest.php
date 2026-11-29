<?php

use App\Enums\UsageChannel;
use App\Models\OcrUsage;
use Illuminate\Http\UploadedFile;

describe('show', function () {
    it('renders the upload page', function () {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ناسینەوەی دەقی کوردی')
            ->assertSee('dir="rtl" lang="ckb"', escape: false)
            ->assertSee('Images are deleted right after processing');
    });
});

describe('recognize', function () {
    it('recognizes an image without authentication and records demo usage', function () {
        fakeOcrEngine();

        $this->postJson(route('demo.ocr'), ['file' => UploadedFile::fake()->image('screenshot.png', 600, 80), 'mode' => 'line'])
            ->assertOk()
            ->assertJsonPath('data.text', 'خەیاڵی ئەم ژینە نوێیە بۆ کوێ بەرم')
            ->assertJsonPath('data.mode', 'line')
            ->assertJsonStructure(['data' => ['text', 'mode', 'confidence', 'duration_ms', 'model_version']]);

        expect(OcrUsage::sole())
            ->user_id->toBeNull()
            ->channel->toBe(UsageChannel::Demo)
            ->ip->toBe('127.0.0.1');
    });

    it('rejects a PDF because the demo takes images only', function () {
        $this->postJson(route('demo.ocr'), ['file' => UploadedFile::fake()->create('letter.pdf', 10, 'application/pdf')])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed');
    });

    it('returns 413 above the demo upload limit even when the API limit allows it', function () {
        config(['ocr.demo_max_upload_kb' => 100, 'ocr.max_upload_kb' => 10240]);

        $this->postJson(route('demo.ocr'), ['file' => UploadedFile::fake()->image('big.png', 400, 40)->size(200)])
            ->assertStatus(413)
            ->assertJsonPath('error.code', 'file_too_large');
    });

    it('returns 429 after the configured number of requests per IP', function () {
        config(['ocr.demo_rate_per_minute' => 1]);
        fakeOcrEngine();

        $this->postJson(route('demo.ocr'), ['file' => UploadedFile::fake()->image('a.png', 400, 40)])->assertOk();

        $this->postJson(route('demo.ocr'), ['file' => UploadedFile::fake()->image('b.png', 400, 40)])
            ->assertTooManyRequests()
            ->assertJsonPath('error.code', 'rate_limited');
    });
});

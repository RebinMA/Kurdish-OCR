<?php

namespace App\Ocr;

use App\Contracts\OcrEngine;
use App\Exceptions\OcrFailedException;

/**
 * An in-memory engine for tests. It returns preset text and records each call.
 */
class FakeOcrEngine implements OcrEngine
{
    /**
     * @var list<array{path: string, options: OcrOptions}>
     */
    public array $calls = [];

    /**
     * @param  list<string>  $languages
     */
    public function __construct(
        private string $text = 'خەیاڵی ئەم ژینە نوێیە بۆ کوێ بەرم',
        private float $confidence = 91.4,
        private ?OcrFailedException $failure = null,
        private ?string $version = '5.5.1',
        private array $languages = ['ckb', 'eng'],
    ) {}

    public function returning(string $text): static
    {
        $this->text = $text;

        return $this;
    }

    public function failWith(?OcrFailedException $failure = null): static
    {
        $this->failure = $failure ?? OcrFailedException::engineFailed();

        return $this;
    }

    /**
     * @param  list<string>  $languages
     */
    public function withLanguages(array $languages): static
    {
        $this->languages = $languages;

        return $this;
    }

    public function recognize(string $imagePath, OcrOptions $options): OcrResult
    {
        $this->calls[] = ['path' => $imagePath, 'options' => $options];

        if ($this->failure) {
            throw $this->failure;
        }

        return new OcrResult(
            text: $this->text,
            confidence: $options->withConfidence ? $this->confidence : null,
            durationMs: 1,
            modelVersion: (string) config('ocr.model_version'),
        );
    }

    public function version(): ?string
    {
        return $this->version;
    }

    public function availableLanguages(): array
    {
        return $this->languages;
    }
}

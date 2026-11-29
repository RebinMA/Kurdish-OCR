<?php

namespace App\Ocr;

final readonly class OcrResult
{
    public function __construct(
        public string $text,
        public ?float $confidence,
        public int $durationMs,
        public string $modelVersion,
    ) {}

    #[\NoDiscard]
    public function withText(string $text): self
    {
        return clone ($this, ['text' => $text]);
    }

    #[\NoDiscard]
    public function withDurationMs(int $durationMs): self
    {
        return clone ($this, ['durationMs' => $durationMs]);
    }
}

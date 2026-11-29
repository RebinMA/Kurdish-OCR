<?php

namespace App\Ocr;

use App\Enums\OcrMode;

final readonly class OcrOptions
{
    public function __construct(
        public OcrMode $mode = OcrMode::Block,
        public bool $preprocess = true,
        public bool $withConfidence = false,
    ) {}

    /**
     * Build options from the configured defaults, overriding any given value.
     */
    public static function fromConfig(?OcrMode $mode = null, ?bool $preprocess = null, bool $withConfidence = false): self
    {
        return new self(
            mode: $mode ?? OcrMode::default(),
            preprocess: $preprocess ?? (bool) config('ocr.preprocess'),
            withConfidence: $withConfidence,
        );
    }

    #[\NoDiscard]
    public function withMode(OcrMode $mode): self
    {
        return clone ($this, ['mode' => $mode]);
    }

    #[\NoDiscard]
    public function withPreprocess(bool $preprocess): self
    {
        return clone ($this, ['preprocess' => $preprocess]);
    }

    #[\NoDiscard]
    public function withConfidence(bool $withConfidence = true): self
    {
        return clone ($this, ['withConfidence' => $withConfidence]);
    }
}

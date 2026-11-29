<?php

namespace App\Enums;

enum OcrMode: string
{
    case Line = 'line';
    case Block = 'block';
    case Page = 'page';

    /**
     * The Tesseract page segmentation mode for this OCR mode.
     */
    public function psm(): int
    {
        return match ($this) {
            self::Line => 7,
            self::Block => 6,
            self::Page => 3,
        };
    }

    /**
     * The mode configured as the application default.
     */
    public static function default(): self
    {
        return self::tryFrom((string) config('ocr.default_mode')) ?? self::Block;
    }
}

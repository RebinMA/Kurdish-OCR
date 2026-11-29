<?php

namespace App\Contracts;

use App\Exceptions\OcrFailedException;
use App\Ocr\OcrOptions;
use App\Ocr\OcrResult;

interface OcrEngine
{
    /**
     * Recognize the text in the image at the given path.
     *
     * @throws OcrFailedException
     */
    public function recognize(string $imagePath, OcrOptions $options): OcrResult;

    /**
     * The engine version, or null when it cannot be determined.
     */
    public function version(): ?string;

    /**
     * The languages the engine can recognize.
     *
     * @return list<string>
     */
    public function availableLanguages(): array;
}

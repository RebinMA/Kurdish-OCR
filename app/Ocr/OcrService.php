<?php

namespace App\Ocr;

use App\Contracts\OcrEngine;
use App\Exceptions\OcrFailedException;

/**
 * Runs one image through preprocess → engine → normalize.
 */
class OcrService
{
    public function __construct(
        private readonly OcrEngine $engine,
        private readonly ImagePreprocessor $preprocessor,
        private readonly SoraniNormalizer $normalizer,
    ) {}

    /**
     * @throws OcrFailedException
     */
    public function recognize(string $imagePath, OcrOptions $options): OcrResult
    {
        $startedAt = hrtime(true);
        $preprocessedPath = null;

        try {
            if ($options->preprocess) {
                $preprocessedPath = $this->preprocessor->process($imagePath);
            }

            $result = $this->engine->recognize($preprocessedPath ?? $imagePath, $options);
        } finally {
            if ($preprocessedPath !== null) {
                @unlink($preprocessedPath);
            }
        }

        return $result
            ->withText($this->normalizer->normalize($result->text))
            ->withDurationMs((int) round((hrtime(true) - $startedAt) / 1_000_000));
    }
}

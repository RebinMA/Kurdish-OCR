<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when OCR cannot produce text. The message is always safe to show to clients:
 * it never contains server paths or raw Tesseract output.
 */
class OcrFailedException extends RuntimeException
{
    public static function engineFailed(): self
    {
        return new self('The OCR engine could not process the image.');
    }

    public static function timedOut(): self
    {
        return new self('The OCR engine timed out.');
    }

    public static function languageMissing(string $language): self
    {
        return new self("The OCR language [{$language}] is not installed.");
    }

    public static function unreadableImage(): self
    {
        return new self('The image could not be read.');
    }

    public static function unreadablePdf(): self
    {
        return new self('The PDF could not be read.');
    }

    public static function tooManyPages(int $pages, int $max): self
    {
        return new self("The document has {$pages} pages; the maximum is {$max}.");
    }
}

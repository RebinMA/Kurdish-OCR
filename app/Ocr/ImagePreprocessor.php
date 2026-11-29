<?php

namespace App\Ocr;

use App\Exceptions\OcrFailedException;
use GdImage;
use Illuminate\Support\Str;

/**
 * Prepares an image for Tesseract: grayscale, and upscaling of small images.
 */
class ImagePreprocessor
{
    public function __construct(private readonly string $tempDirectory) {}

    /**
     * Write a preprocessed copy of the image to a temp PNG and return its path.
     *
     * Returns null when GD cannot decode the format (e.g. TIFF); Tesseract then reads
     * the original. The caller must delete the returned file.
     *
     * @throws OcrFailedException
     */
    public function process(string $imagePath): ?string
    {
        $contents = @file_get_contents($imagePath);

        if ($contents === false) {
            throw OcrFailedException::unreadableImage();
        }

        $image = @imagecreatefromstring($contents);

        if (! $image instanceof GdImage) {
            return null;
        }

        imagefilter($image, IMG_FILTER_GRAYSCALE);

        $image = $this->upscale($image);

        if (! is_dir($this->tempDirectory)) {
            mkdir($this->tempDirectory, 0755, true);
        }

        $outputPath = $this->tempDirectory.'/'.Str::ulid().'.png';

        if (! imagepng($image, $outputPath)) {
            throw OcrFailedException::unreadableImage();
        }

        return $outputPath;
    }

    /**
     * The scale factor for an image: 3× when very short, 2× when narrow, otherwise 1×.
     */
    public function scaleFactor(int $width, int $height): int
    {
        return match (true) {
            $height < 60 => 3,
            $width < 1000 => 2,
            default => 1,
        };
    }

    private function upscale(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $factor = $this->scaleFactor($width, $height);

        if ($factor === 1) {
            return $image;
        }

        $scaledWidth = max(1, $width * $factor);
        $scaledHeight = max(1, $height * $factor);

        $scaled = imagecreatetruecolor($scaledWidth, $scaledHeight);
        imagecopyresampled($scaled, $image, 0, 0, 0, 0, $scaledWidth, $scaledHeight, $width, $height);

        return $scaled;
    }
}

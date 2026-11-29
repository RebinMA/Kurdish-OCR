<?php

namespace App\Ocr;

use App\Exceptions\OcrFailedException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Turns PDF pages into PNG images with poppler's pdfinfo and pdftoppm.
 */
class PdfRasterizer
{
    public function __construct(
        private readonly int $dpi,
        private readonly int $maxPages,
        private readonly int $timeoutPerPage,
        private readonly string $pdfinfoBinary = 'pdfinfo',
        private readonly string $pdftoppmBinary = 'pdftoppm',
    ) {}

    /**
     * The number of pages in the PDF.
     *
     * @throws OcrFailedException
     */
    public function pageCount(string $pdfPath): int
    {
        $result = Process::timeout(30)->run([$this->pdfinfoBinary, $pdfPath]);

        $pages = preg_match('/^Pages:\s+(\d+)/m', $result->output(), $matches) === 1 ? (int) $matches[1] : 0;

        if ($result->failed() || $pages < 1) {
            Log::warning('pdfinfo could not read the PDF.', ['exit_code' => $result->exitCode(), 'stderr' => $result->errorOutput()]);

            throw OcrFailedException::unreadablePdf();
        }

        return $pages;
    }

    /**
     * Render every page to a PNG in the output directory and return the paths in page order.
     *
     * @return list<string>
     *
     * @throws OcrFailedException
     */
    public function rasterize(string $pdfPath, string $outputDirectory): array
    {
        $pages = $this->pageCount($pdfPath);

        if ($pages > $this->maxPages) {
            throw OcrFailedException::tooManyPages($pages, $this->maxPages);
        }

        if (! is_dir($outputDirectory)) {
            mkdir($outputDirectory, 0755, true);
        }

        $result = Process::timeout($this->timeoutPerPage * $pages)->run([
            $this->pdftoppmBinary,
            '-r', (string) $this->dpi,
            '-png',
            '-f', '1',
            '-l', (string) $pages,
            $pdfPath,
            $outputDirectory.'/page',
        ]);

        if ($result->failed()) {
            Log::error('pdftoppm failed.', ['exit_code' => $result->exitCode(), 'stderr' => $result->errorOutput()]);

            throw OcrFailedException::unreadablePdf();
        }

        $images = glob($outputDirectory.'/page-*.png') ?: [];
        natsort($images);

        return array_values($images);
    }
}

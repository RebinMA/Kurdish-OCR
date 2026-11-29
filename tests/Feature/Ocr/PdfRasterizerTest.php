<?php

use App\Exceptions\OcrFailedException;
use App\Ocr\PdfRasterizer;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

it('rejects a PDF with more pages than allowed before rendering it', function () {
    Process::fake(['*pdfinfo*' => Process::result("Title: x\nPages:          51\n")]);

    expect(fn () => (new PdfRasterizer(dpi: 300, maxPages: 50, timeoutPerPage: 60))->rasterize('/tmp/a.pdf', '/tmp/out'))
        ->toThrow(OcrFailedException::class, 'The document has 51 pages; the maximum is 50.');

    Process::assertDidntRun(fn (PendingProcess $process) => $process->command[0] === 'pdftoppm');
});

it('rejects a file pdfinfo cannot read', function () {
    Process::fake(['*pdfinfo*' => Process::result('', 'Syntax Error: Couldn\'t read xref table', 1)]);

    expect(fn () => (new PdfRasterizer(dpi: 300, maxPages: 50, timeoutPerPage: 60))->pageCount('/tmp/a.pdf'))
        ->toThrow(OcrFailedException::class, 'The PDF could not be read.');
});

it('renders the pages with pdftoppm as an argument list', function () {
    Process::fake([
        '*pdfinfo*' => Process::result("Pages: 3\n"),
        '*pdftoppm*' => Process::result(),
    ]);

    (new PdfRasterizer(dpi: 200, maxPages: 50, timeoutPerPage: 60))->rasterize('/tmp/my letter.pdf', sys_get_temp_dir().'/ocr-raster');

    Process::assertRan(fn (PendingProcess $process) => $process->command === [
        'pdftoppm', '-r', '200', '-png', '-f', '1', '-l', '3', '/tmp/my letter.pdf', sys_get_temp_dir().'/ocr-raster/page',
    ]);
});

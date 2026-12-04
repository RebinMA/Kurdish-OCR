<?php

use App\Enums\OcrMode;
use App\Exceptions\OcrFailedException;
use App\Ocr\OcrOptions;
use App\Ocr\TesseractEngine;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

function tesseractEngine(?string $tessdataDir = null, bool $preserveInterwordSpaces = false): TesseractEngine
{
    return new TesseractEngine('tesseract', 'ckb', $tessdataDir, 60, 'ckb-v1.0', $preserveInterwordSpaces);
}

it('runs tesseract as an argument list with the mode\'s PSM and the tessdata dir', function () {
    Process::fake(['*' => Process::result('دەق')]);

    $result = tesseractEngine('/models')->recognize('/tmp/my image.png', new OcrOptions(mode: OcrMode::Line));

    expect(trim($result->text))->toBe('دەق')
        ->and($result->confidence)->toBeNull()
        ->and($result->modelVersion)->toBe('ckb-v1.0');
    Process::assertRanTimes(fn (PendingProcess $process) => true, 1);
    Process::assertRan(fn (PendingProcess $process) => $process->command === [
        'tesseract', '/tmp/my image.png', 'stdout', '-l', 'ckb', '--psm', '7', '--tessdata-dir', '/models',
    ] && $process->timeout === 60);
});

it('adds preserve_interword_spaces only when enabled', function () {
    Process::fake(['*' => Process::result('دەق')]);

    tesseractEngine(preserveInterwordSpaces: true)->recognize('/tmp/a.png', new OcrOptions(mode: OcrMode::Block));

    Process::assertRan(fn (PendingProcess $process) => $process->command === [
        'tesseract', '/tmp/a.png', 'stdout', '-l', 'ckb', '--psm', '6', '-c', 'preserve_interword_spaces=1',
    ]);
});

it('averages word confidence from a second TSV pass and keeps the text pass output', function () {
    $tsv = implode("\n", [
        "level\tpage_num\tblock_num\tpar_num\tline_num\tword_num\tleft\ttop\twidth\theight\tconf\ttext",
        "1\t1\t0\t0\t0\t0\t0\t0\t100\t40\t-1\t",
        "4\t1\t1\t1\t1\t0\t0\t0\t100\t40\t-1\t",
        "5\t1\t1\t1\t1\t1\t0\t0\t50\t40\t90.5\tکوێ",
        "5\t1\t1\t1\t1\t2\t50\t0\t50\t40\t80.0\tبەرم",
        "5\t1\t1\t1\t1\t3\t90\t0\t10\t40\t-1\t",
    ]);
    Process::fake(['*tsv*' => Process::result($tsv), '*' => Process::result('کوێ بەرم')]);

    $result = tesseractEngine()->recognize('/tmp/a.png', new OcrOptions(withConfidence: true));

    expect(trim($result->text))->toBe('کوێ بەرم')
        ->and($result->confidence)->toBe(85.3);
    Process::assertRan(fn (PendingProcess $process) => $process->command === [
        'tesseract', '/tmp/a.png', 'stdout', '-l', 'ckb', '--psm', '6', '-c', 'tessedit_create_tsv=1',
    ]);
});

it('throws a safe message when the language is missing', function () {
    Process::fake(['*' => Process::result('', "Error opening data file /opt/models/ckb.traineddata\nFailed loading language 'ckb'", 1)]);

    expect(fn () => tesseractEngine()->recognize('/tmp/a.png', new OcrOptions))
        ->toThrow(OcrFailedException::class, 'The OCR language [ckb] is not installed.');
});

it('throws a generic message without stderr when tesseract fails', function () {
    Process::fake(['*' => Process::result('', 'Segfault in /secret/path', 139)]);

    expect(fn () => tesseractEngine()->recognize('/tmp/a.png', new OcrOptions))
        ->toThrow(fn (OcrFailedException $exception) => expect($exception->getMessage())
            ->toBe('The OCR engine could not process the image.')
            ->not->toContain('/secret/path'));
});

it('reads the version and the installed languages', function () {
    Process::fake([
        '*--version*' => Process::result("tesseract 5.5.4\n leptonica-1.87.0\n"),
        '*--list-langs*' => Process::result("List of available languages in \"/models/\" (2):\nckb\neng\n"),
    ]);

    expect(tesseractEngine()->version())->toBe('5.5.4')
        ->and(tesseractEngine()->availableLanguages())->toBe(['ckb', 'eng']);
});

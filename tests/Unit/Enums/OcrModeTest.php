<?php

use App\Enums\OcrMode;

test('each mode maps to its Tesseract page segmentation mode', function (OcrMode $mode, int $psm) {
    expect($mode->psm())->toBe($psm);
})->with([
    'line' => [OcrMode::Line, 7],
    'block' => [OcrMode::Block, 6],
    'page' => [OcrMode::Page, 3],
]);

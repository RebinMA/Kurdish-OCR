<?php

use App\Ocr\SoraniNormalizer;

it('normalizes text to NFC', function () {
    $decomposed = "\u{0627}\u{0653}"; // alef + combining madda
    $composed = "\u{0622}";           // alef with madda above

    expect((new SoraniNormalizer)->normalize($decomposed))->toBe($composed);
});

it('maps Arabic yeh and alef maksura to Farsi yeh', function (string $input) {
    expect((new SoraniNormalizer)->normalize($input))->toBe("ب\u{06CC}ر");
})->with([
    'arabic yeh' => "ب\u{064A}ر",
    'alef maksura' => "ب\u{0649}ر",
]);

it('maps Arabic kaf to keheh', function () {
    expect((new SoraniNormalizer)->normalize("\u{0643}وێ"))->toBe("\u{06A9}وێ");
});

it('removes tatweel', function () {
    expect((new SoraniNormalizer)->normalize('بـــەرم'))->toBe('بەرم');
});

it('collapses repeated spaces and trims each line while keeping line breaks', function () {
    expect((new SoraniNormalizer)->normalize("  ئەم    ژینە  \n\tبۆ  کوێ \r\nبەرم"))
        ->toBe("ئەم ژینە\nبۆ کوێ\nبەرم");
});

it('keeps blank lines between paragraphs', function () {
    expect((new SoraniNormalizer)->normalize("یەکەم\n\nدووەم"))->toBe("یەکەم\n\nدووەم");
});

it('removes trailing empty lines and the form feed Tesseract appends', function () {
    expect((new SoraniNormalizer)->normalize("ئەم ژینە\n\n  \n\f"))->toBe('ئەم ژینە');
});

it('does not merge heh and ae', function () {
    $text = "\u{0647}\u{06D5}";

    expect((new SoraniNormalizer)->normalize($text))->toBe($text);
});

it('keeps zero-width non-joiners', function () {
    $text = "نوێ\u{200C}یە";

    expect((new SoraniNormalizer)->normalize($text))->toBe($text);
});

it('leaves already-clean text unchanged', function () {
    $text = "خەیاڵی ئەم ژینە نوێیە بۆ کوێ بەرم\nدێڕی دووەم";

    expect((new SoraniNormalizer)->normalize($text))->toBe($text);
});

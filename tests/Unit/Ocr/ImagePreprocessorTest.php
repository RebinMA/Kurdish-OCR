<?php

use App\Ocr\ImagePreprocessor;

beforeEach(function () {
    $this->tempDirectory = sys_get_temp_dir().'/ocr-preprocessor-'.uniqid();
    $this->preprocessor = new ImagePreprocessor($this->tempDirectory);
});

afterEach(function () {
    array_map(unlink(...), glob($this->tempDirectory.'/*') ?: []);
    @rmdir($this->tempDirectory);
});

function makePng(string $directory, int $width, int $height): string
{
    if (! is_dir($directory)) {
        mkdir($directory, 0755, true);
    }

    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
    $path = $directory.'/source-'.uniqid().'.png';
    imagepng($image, $path);

    return $path;
}

it('upscales a short image three times', function () {
    $output = $this->preprocessor->process(makePng($this->tempDirectory, 800, 40));

    expect(array_slice(getimagesize($output), 0, 2))->toBe([2400, 120]);
});

it('upscales a narrow image two times', function () {
    $output = $this->preprocessor->process(makePng($this->tempDirectory, 600, 200));

    expect(array_slice(getimagesize($output), 0, 2))->toBe([1200, 400]);
});

it('leaves a large image at its original size', function () {
    $output = $this->preprocessor->process(makePng($this->tempDirectory, 2000, 1500));

    expect(array_slice(getimagesize($output), 0, 2))->toBe([2000, 1500]);
});

it('converts the image to grayscale', function () {
    $output = $this->preprocessor->process(makePng($this->tempDirectory, 2000, 1500));

    $rgb = imagecolorsforindex($image = imagecreatefrompng($output), imagecolorat($image, 10, 10));

    expect($rgb['red'])->toBe($rgb['green'])->toBe($rgb['blue']);
});

it('returns null for a format GD cannot decode', function () {
    $path = $this->tempDirectory.'/not-an-image.tiff';
    mkdir($this->tempDirectory, 0755, true);
    file_put_contents($path, "II*\0garbage");

    expect($this->preprocessor->process($path))->toBeNull();
});

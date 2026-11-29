<?php

namespace App\Http\Requests;

use App\Enums\OcrMode;
use App\Ocr\OcrOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecognizeImageRequest extends FormRequest
{
    /**
     * Image types accepted for synchronous OCR, checked against the file contents.
     *
     * @var list<string>
     */
    public const array IMAGE_TYPES = ['png', 'jpg', 'jpeg', 'webp', 'tiff', 'bmp'];

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:'.implode(',', self::IMAGE_TYPES), 'max:'.$this->maxUploadKb()],
            'mode' => ['sometimes', Rule::enum(OcrMode::class)],
            'preprocess' => ['sometimes', 'boolean'],
            'include_confidence' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The OCR options described by this request, falling back to the configured defaults.
     */
    public function ocrOptions(): OcrOptions
    {
        return OcrOptions::fromConfig(
            mode: $this->enum('mode', OcrMode::class),
            preprocess: $this->has('preprocess') ? $this->boolean('preprocess') : null,
            withConfidence: $this->boolean('include_confidence'),
        );
    }

    /**
     * The upload limit in kilobytes.
     */
    protected function maxUploadKb(): int
    {
        return (int) config('ocr.max_upload_kb');
    }

    /**
     * Accept "true"/"false"/"yes"/"no" from multipart forms, which the boolean rule rejects.
     */
    protected function prepareForValidation(): void
    {
        foreach (['preprocess', 'include_confidence'] as $field) {
            if (! is_string($value = $this->input($field))) {
                continue;
            }

            $boolean = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($boolean !== null) {
                $this->merge([$field => $boolean]);
            }
        }
    }
}

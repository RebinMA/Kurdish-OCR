<?php

namespace App\Http\Requests;

use App\Enums\OcrMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', ['pdf', ...RecognizeImageRequest::IMAGE_TYPES]),
                'max:'.(int) config('ocr.max_upload_kb'),
            ],
            'mode' => ['sometimes', Rule::enum(OcrMode::class)],
        ];
    }

    /**
     * The requested mode, or the configured default.
     */
    public function mode(): OcrMode
    {
        return $this->enum('mode', OcrMode::class) ?? OcrMode::default();
    }
}

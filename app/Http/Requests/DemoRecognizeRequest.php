<?php

namespace App\Http\Requests;

/**
 * The public demo accepts the same fields as the API, with a smaller upload limit.
 */
class DemoRecognizeRequest extends RecognizeImageRequest
{
    protected function maxUploadKb(): int
    {
        return (int) config('ocr.demo_max_upload_kb');
    }
}

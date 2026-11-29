<?php

namespace Database\Factories;

use App\Models\OcrDocument;
use App\Models\OcrPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OcrPage>
 */
class OcrPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ocr_document_id' => OcrDocument::factory()->done(),
            'page_number' => 1,
            'text' => 'خەیاڵی ئەم ژینە نوێیە بۆ کوێ بەرم',
            'confidence' => null,
            'duration_ms' => fake()->numberBetween(100, 3000),
        ];
    }
}

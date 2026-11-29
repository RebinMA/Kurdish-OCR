<?php

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Enums\OcrMode;
use App\Models\OcrDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OcrDocument>
 */
class OcrDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => DocumentStatus::Queued,
            'original_name' => fake()->word().'.pdf',
            'mime' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1_000, 500_000),
            'path' => null,
            'mode' => OcrMode::Page,
            'model_version' => 'ckb-v1.0',
        ];
    }

    /**
     * A single image instead of a PDF.
     */
    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'original_name' => fake()->word().'.png',
            'mime' => 'image/png',
        ]);
    }

    /**
     * A successfully recognized document.
     */
    public function done(string $text = 'خەیاڵی ئەم ژینە نوێیە بۆ کوێ بەرم'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatus::Done,
            'page_count' => 1,
            'text' => $text,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }

    /**
     * A document whose processing failed.
     */
    public function failed(string $error = 'The OCR engine could not process the image.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatus::Failed,
            'error' => $error,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\UsageChannel;
use App\Models\OcrUsage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OcrUsage>
 */
class OcrUsageFactory extends Factory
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
            'channel' => UsageChannel::Api,
            'pages' => fake()->numberBetween(1, 5),
            'duration_ms' => fake()->numberBetween(100, 5000),
        ];
    }

    /**
     * An anonymous web demo run.
     */
    public function demo(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
            'channel' => UsageChannel::Demo,
            'pages' => 1,
            'ip' => fake()->ipv4(),
        ]);
    }
}

<?php

namespace App\Models;

use App\Enums\UsageChannel;
use Database\Factories\OcrUsageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One OCR run, for usage statistics. A null user is the public demo.
 *
 * @property int $id
 * @property int|null $user_id
 * @property UsageChannel $channel
 * @property int $pages
 * @property int $duration_ms
 * @property string|null $ip
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'channel', 'pages', 'duration_ms', 'ip'])]
class OcrUsage extends Model
{
    /** @use HasFactory<OcrUsageFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    /**
     * Record an API run for the given user.
     */
    public static function recordApi(User $user, int $pages, int $durationMs): self
    {
        return self::create([
            'user_id' => $user->id,
            'channel' => UsageChannel::Api,
            'pages' => $pages,
            'duration_ms' => $durationMs,
        ]);
    }

    /**
     * Record an anonymous web demo run.
     */
    public static function recordDemo(?string $ip, int $durationMs): self
    {
        return self::create([
            'channel' => UsageChannel::Demo,
            'pages' => 1,
            'duration_ms' => $durationMs,
            'ip' => $ip,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => UsageChannel::class,
            'pages' => 'integer',
            'duration_ms' => 'integer',
        ];
    }
}

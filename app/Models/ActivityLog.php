<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'type',
        'title',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ActivityLog $log) {
            $log->id ??= 'ACTIVITY_LOGS-' . strtoupper(Str::random(12));
        });
    }


    /**
     * Helper cepat untuk membuat activity log dari mana saja.
     */
    public static function log(
        ActivityType $type,
        string $title,
        ?string $message = null,
    ): static {
        return static::create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }
}

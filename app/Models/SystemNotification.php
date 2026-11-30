<?php

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SystemNotification extends Model
{
    protected $table = 'system_notifications';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'rental_id',
        'user_id',
        'title',
        'message',
        'type',
        'target_audience',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'type' => NotificationType::class,
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (SystemNotification $notification) {
            $notification->id ??= 'SYSTEM_NOTIFICATIONS-' . strtoupper(Str::random(12));
        });
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

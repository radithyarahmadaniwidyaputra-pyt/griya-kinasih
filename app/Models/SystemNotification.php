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
        'title',
        'message',
        'type',
    ];

    protected $casts = [
        'type' => NotificationType::class,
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
}

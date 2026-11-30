<?php

namespace App\Models;

use App\Enums\WaitingListStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WaitingList extends Model
{
    protected $table = 'waiting_lists';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'property_id',
        'status',
        'offered_at',
        'confirmation_deadline_at',
    ];

    protected $casts = [
        'status' => WaitingListStatus::class,
        'offered_at' => 'datetime',
        'confirmation_deadline_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (WaitingList $waitingList) {
            $waitingList->id ??= 'WAITING_LISTS-' . strtoupper(Str::random(12));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

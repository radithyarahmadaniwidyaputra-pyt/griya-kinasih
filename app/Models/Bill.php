<?php

namespace App\Models;

use App\Enums\BillStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Bill extends Model
{
    protected $table = 'bills';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'rental_id',
        'amount',
        'due_date',
        'status',
        'period_start',
        'period_end',
    ];

    protected $casts = [
        'status' => BillStatus::class,
        'due_date' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Bill $bill) {
            $bill->id ??= 'BILLS-' . strtoupper(Str::random(12));
        });
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

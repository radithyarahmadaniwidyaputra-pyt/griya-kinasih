<?php

namespace App\Models;

use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Property extends Model
{
    protected $table = 'properties';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
        'type',
        'price',
        'address',
        'description',
        'status',
        'unit',
        'occupied_unit',
        'duration',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'type' => PropertyType::class,
            'status' => PropertyStatus::class,
            'duration' => PropertyDuration::class,
            'unit' => 'integer',
            'occupied_unit' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Property $property) {
            $property->id ??= 'PROPERTIES-' . strtoupper(Str::random(12));
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(
            Facility::class,
            'property_facilities'
        )->using(PropertyFacility::class)->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PropertyReview::class);
    }

    public function topReview(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PropertyReview::class)->where('rating', 5)->latest();
    }
}

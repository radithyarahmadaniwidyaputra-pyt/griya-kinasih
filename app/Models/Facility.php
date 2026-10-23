<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Facility extends Model
{
    protected $table = 'facilities';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
    ];

    protected static function booted(): void
    {
        static::creating(function (Facility $facility) {
            $facility->id ??= 'FACILITIES-' . strtoupper(Str::random(12));
        });
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(
            Property::class,
            'property_facilities'
        )->using(PropertyFacility::class)->withTimestamps();
    }
}

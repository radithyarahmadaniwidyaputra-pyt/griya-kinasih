<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Str;

/**
 * Custom pivot model. Extends Pivot (bukan Model) supaya ketika
 * attach()/sync() dipanggil lewat relasi ->using(PropertyFacility::class),
 * event `creating` tetap berjalan dan kolom `id` (string) terisi.
 */
class PropertyFacility extends Pivot
{
    protected $table = 'property_facilities';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'property_id',
        'facility_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (PropertyFacility $propertyFacility) {
            $propertyFacility->id ??= 'PROPERTY_FACILITIES-'
                . strtoupper(Str::random(12));
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }
}

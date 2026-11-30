<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PropertyImage extends Model
{
    protected $table = 'property_images';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'property_id',
        'image_path',
    ];

    protected static function booted(): void
    {
        static::creating(function (PropertyImage $image) {
            $image->id ??= 'PROPERTY_IMAGES-' . strtoupper(Str::random(12));
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

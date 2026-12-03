<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Gallery extends Model
{
    protected $table = 'galleries';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'title',
        'caption',
        'image_path',
        'order',
        'is_active',
    ];

    protected $casts = [
        'order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Gallery $gallery) {
            $gallery->id ??= 'GALLERIES-' . strtoupper(Str::random(12));
        });
    }
}

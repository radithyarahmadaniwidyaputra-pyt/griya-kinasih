<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'phone_verified_at',
        'password',
        'role',
        'google_id',
        'avatar',
    ];

    protected $hidden = [
        'password',
    ];

    protected $attributes = [
        'role' => Role::USER->value,
    ];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'password' => 'hashed',
            'phone_verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->id ??= 'USERS-' . strtoupper(Str::random(12));
        });
    }

    public function rentals(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function waitingLists(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WaitingList::class);
    }

    public function propertyReviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PropertyReview::class);
    }

    public function systemNotifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SystemNotification::class);
    }

    public function whatsappVerifications(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WhatsappVerification::class);
    }

    public function isWhatsappVerified(): bool
    {
        return !empty($this->phone_number) && $this->phone_verified_at !== null;
    }
}

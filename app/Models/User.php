<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'phone', 'avatar_url', 'google_id', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_until' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (?string $url): ?string => $url
            ? $url.(str_contains($url, '?') ? '&' : '?').'v='.($this->updated_at?->timestamp ?? 0)
            : null);
    }

    public function photographerProfile(): HasOne
    {
        return $this->hasOne(PhotographerProfile::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(PhotographerPackage::class, 'photographer_id');
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class, 'photographer_id');
    }

    public function availabilitySlots(): HasMany
    {
        return $this->hasMany(AvailabilitySlot::class, 'photographer_id');
    }

    public function customerBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function photographerBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'photographer_id');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(PhotographerVerification::class, 'photographer_id');
    }

    public function photographerReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'photographer_id');
    }
}

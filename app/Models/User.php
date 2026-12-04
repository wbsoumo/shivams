<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'mobile',
        'password',
        'role',
        'shop_name',
        'business_type',
        'gst_number',
        'address',
        'city',
        'state',
        'pincode',
        'is_active',
        'price_access',
        'price_tier',
        'price_access_requested_at',
        'price_access_note',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'price_access' => 'boolean',
            'price_access_requested_at' => 'datetime',
        ];
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Determine whether the customer can view product prices under global rules.
     */
    public function canViewPrices(?string $visibilityMode = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $mode = $visibilityMode ?? SiteSetting::getValue('price_visibility_mode', 'category_toggle');

        return match ($mode) {
            'public' => true,
            'logged_in_only' => $this->is_active,
            'hidden_all' => false,
            'category_toggle' => ($this->is_active && $this->price_access)
                || PriceGroup::query()->where('price_visible', true)->exists(),
            default => $this->is_active && $this->price_access,
        };
    }

    /**
     * Human-readable price tier label for Admin UI.
     */
    public function getPriceTierLabelAttribute(): string
    {
        if (! $this->price_access) {
            return 'Hidden (OFF)';
        }

        return match ($this->price_tier) {
            'wp' => 'Wholesale (WP) Only',
            'rp' => 'Retail (RP) Only',
            'both' => 'Both (WP & RP)',
            default => 'System Default',
        };
    }

    /**
     * Orders placed by this user.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Active cart belonging to this user.
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Wholesale inquiries submitted by this user.
     */
    public function wholesaleInquiries(): HasMany
    {
        return $this->hasMany(WholesaleInquiry::class);
    }
}

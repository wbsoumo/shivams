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
        'profile_photo',
        'is_active',
        'block_login',
        'block_orders',
        'block_price_access',
        'block_profile_edit',
        'block_inquiry',
        'block_reason',
        'price_access',
        'price_tier',
        'stock_access',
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
            'block_login' => 'boolean',
            'block_orders' => 'boolean',
            'block_price_access' => 'boolean',
            'block_profile_edit' => 'boolean',
            'block_inquiry' => 'boolean',
            'price_access' => 'boolean',
            'stock_access' => 'boolean',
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

        if ($this->isPriceBlocked()) {
            return false;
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
     * Determine whether the customer can view exact stock quantities.
     */
    public function canViewStockQuantity(?string $visibilityMode = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if (! $this->is_active) {
            return false;
        }

        $mode = $visibilityMode ?? SiteSetting::getValue('stock_visibility_mode', 'approved_only');

        return match ($mode) {
            'public' => true,
            'logged_in_only' => true,
            default => (bool) $this->stock_access,
        };
    }

    public function isFullyBlocked(): bool
    {
        return ! $this->is_active;
    }

    public function isLoginBlocked(): bool
    {
        return ! $this->is_active || (bool) $this->block_login;
    }

    public function isOrderBlocked(): bool
    {
        return ! $this->is_active || (bool) $this->block_orders;
    }

    public function isPriceBlocked(): bool
    {
        return ! $this->is_active || (bool) $this->block_price_access;
    }

    public function isProfileEditBlocked(): bool
    {
        return ! $this->is_active || (bool) $this->block_profile_edit;
    }

    public function isInquiryBlocked(): bool
    {
        return ! $this->is_active || (bool) $this->block_inquiry;
    }

    public function hasAnyRestriction(): bool
    {
        return ! $this->is_active
            || (bool) $this->block_login
            || (bool) $this->block_orders
            || (bool) $this->block_price_access
            || (bool) $this->block_profile_edit
            || (bool) $this->block_inquiry;
    }

    /**
     * List active restriction labels for Admin and Customer display.
     *
     * @return list<string>
     */
    public function activeRestrictionLabels(): array
    {
        if (! $this->is_active) {
            return ['Full Account Block (Suspended)'];
        }

        $labels = [];
        if ($this->block_login) {
            $labels[] = 'Login Blocked';
        }
        if ($this->block_orders) {
            $labels[] = 'New Order Place Blocked';
        }
        if ($this->block_price_access) {
            $labels[] = 'Price Viewing Blocked';
        }
        if ($this->block_profile_edit) {
            $labels[] = 'Profile & Password Edit Blocked';
        }
        if ($this->block_inquiry) {
            $labels[] = 'Wholesale Inquiries Blocked';
        }

        return $labels;
    }

    /**
     * Build a clear, customer-facing explanation when a task is blocked.
     */
    public function blockMessage(string $actionLabel = 'this action'): string
    {
        $prefix = ! $this->is_active
            ? 'Your account has been suspended/blocked by Admin.'
            : 'Your account is restricted from '.$actionLabel.'.';

        $reason = trim((string) ($this->block_reason ?? ''));
        if ($reason !== '') {
            return $prefix.' Reason: '.$reason;
        }

        return $prefix." Please contact Shivam's support for assistance.";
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

    public function getProfilePhotoUrlAttribute(): ?string
    {
        if (empty($this->profile_photo)) {
            return null;
        }

        if (str_starts_with($this->profile_photo, 'http://') || str_starts_with($this->profile_photo, 'https://')) {
            return $this->profile_photo;
        }

        return asset(ltrim($this->profile_photo, '/'));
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

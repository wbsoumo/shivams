<?php

namespace App\Services;

use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;

class PricingVisibilityService
{
    /**
     * Determine whether prices are globally enabled for the given user (used for general notices/sorting).
     */
    public function canViewPrices(?User $user): bool
    {
        if ($user && $user->isAdmin()) {
            return true;
        }

        if ($user && $user->isPriceBlocked()) {
            return false;
        }

        $mode = SiteSetting::getValue('price_visibility_mode', 'category_toggle');

        return match ($mode) {
            'category_toggle' => ($user !== null && $user->is_active && $user->price_access)
                || PriceGroup::query()->where('price_visible', true)->exists(),
            'public' => true,
            'logged_in_only' => $user !== null && $user->is_active,
            'hidden_all' => false,
            default => $user !== null && $user->is_active && $user->price_access,
        };
    }

    /**
     * Resolve which price tier ('none', 'wp', 'rp', 'both') a user may see for a product.
     */
    public function getVisiblePriceTier(?User $user, Product $product): string
    {
        if ($user && $user->isAdmin()) {
            return 'both';
        }

        if ($user && $user->isPriceBlocked()) {
            return 'none';
        }

        $mode = SiteSetting::getValue('price_visibility_mode', 'category_toggle');

        $isVisible = match ($mode) {
            'category_toggle' => ($user !== null && $user->is_active && $user->price_access)
                || $product->isGroupPriceVisible(),
            'public' => true,
            'logged_in_only' => $user !== null && $user->is_active,
            'hidden_all' => false,
            default => $user !== null && $user->is_active && $user->price_access,
        };

        if (! $isVisible) {
            return 'none';
        }

        $systemTierMode = SiteSetting::getValue('system_price_tier_mode', 'per_customer');
        if (in_array($systemTierMode, ['wp', 'rp', 'both'], true)) {
            return $systemTierMode;
        }

        if ($user && $user->is_active && in_array($user->price_tier, ['wp', 'rp', 'both'], true)) {
            return $user->price_tier;
        }

        $defaultTier = SiteSetting::getValue('default_price_tier', 'both');

        return in_array($defaultTier, ['wp', 'rp', 'both'], true) ? $defaultTier : 'both';
    }

    /**
     * Determine whether any price for a specific product should be shown to the given user.
     */
    public function canViewProductPrice(?User $user, Product $product): bool
    {
        return $this->getVisiblePriceTier($user, $product) !== 'none';
    }

    /**
     * Get structured display data (WP / RP / Both) for a user viewing a product.
     *
     * @return array{
     *     visible: bool,
     *     tier: string,
     *     primary: float|null,
     *     secondary_rp: float|null,
     *     primary_label: string|null
     * }
     */
    public function getPriceDisplayData(?User $user, Product $product): array
    {
        $tier = $this->getVisiblePriceTier($user, $product);
        $wp = (float) $product->price;
        $rp = ($product->mrp !== null && (float) $product->mrp > 0) ? (float) $product->mrp : null;

        return match ($tier) {
            'none' => [
                'visible' => false,
                'tier' => 'none',
                'primary' => null,
                'secondary_rp' => null,
                'primary_label' => null,
            ],
            'rp' => [
                'visible' => true,
                'tier' => 'rp',
                'primary' => $rp ?? $wp,
                'secondary_rp' => null,
                'primary_label' => 'RP',
            ],
            'wp' => [
                'visible' => true,
                'tier' => 'wp',
                'primary' => $wp,
                'secondary_rp' => null,
                'primary_label' => 'WP',
            ],
            default => [
                'visible' => true,
                'tier' => 'both',
                'primary' => $wp,
                'secondary_rp' => $rp,
                'primary_label' => 'WP',
            ],
        };
    }

    /**
     * Resolve the effective unit price billed for cart/order calculations.
     */
    public function getEffectiveUnitPrice(?User $user, Product $product): ?float
    {
        $tier = $this->getVisiblePriceTier($user, $product);

        return match ($tier) {
            'none' => null,
            'rp' => $product->effective_retail_price,
            default => (float) $product->price,
        };
    }

    /**
     * Format price cleanly without trailing .00 (e.g. 699.00 -> "699", 699.50 -> "699.5").
     */
    public function formatCompactPrice(float $amount): string
    {
        $str = number_format($amount, 2, '.', '');

        return str_ends_with($str, '.00')
            ? substr($str, 0, -3)
            : rtrim(rtrim($str, '0'), '.');
    }

    /**
     * Determine whether exact product stock quantities should be shown to the given user.
     */
    public function canViewStockQuantity(?User $user): bool
    {
        if ($user && $user->isAdmin()) {
            return true;
        }

        $mode = SiteSetting::getValue('stock_visibility_mode', 'approved_only');

        return match ($mode) {
            'public' => true,
            'logged_in_only' => $user !== null && $user->is_active,
            default => $user !== null && $user->is_active && (bool) $user->stock_access,
        };
    }

    /**
     * Determine whether the given user can submit an order even when prices are hidden.
     */
    public function canPlaceOrders(?User $user): bool
    {
        if ($user === null || $user->isOrderBlocked()) {
            return false;
        }

        if ($this->canViewPrices($user)) {
            return true;
        }

        return SiteSetting::getValue('allow_orders_without_price_access', '1') === '1';
    }
}

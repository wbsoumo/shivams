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

        $mode = SiteSetting::getValue('price_visibility_mode', 'category_toggle');

        return match ($mode) {
            'category_toggle' => PriceGroup::query()->where('price_visible', true)->exists(),
            'public' => true,
            'logged_in_only' => $user !== null && $user->is_active,
            'hidden_all' => false,
            default => $user !== null && $user->is_active && $user->price_access,
        };
    }

    /**
     * Determine whether the price for a specific product should be shown to the given user.
     */
    public function canViewProductPrice(?User $user, Product $product): bool
    {
        if ($user && $user->isAdmin()) {
            return true;
        }

        $mode = SiteSetting::getValue('price_visibility_mode', 'category_toggle');

        return match ($mode) {
            'category_toggle' => $product->isGroupPriceVisible(),
            'public' => $product->priceGroup ? (bool) $product->priceGroup->price_visible : true,
            'logged_in_only' => $user !== null && $user->is_active && ($product->priceGroup ? (bool) $product->priceGroup->price_visible : true),
            'hidden_all' => false,
            default => $user !== null && $user->is_active && $user->price_access,
        };
    }

    /**
     * Determine whether the given user can submit an order even when prices are hidden.
     */
    public function canPlaceOrders(?User $user): bool
    {
        if ($user === null || ! $user->is_active) {
            return false;
        }

        if ($this->canViewPrices($user)) {
            return true;
        }

        return SiteSetting::getValue('allow_orders_without_price_access', '1') === '1';
    }
}

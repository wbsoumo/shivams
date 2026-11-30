<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\User;

class PricingVisibilityService
{
    /**
     * Determine whether the given user (or guest if null) can view product prices.
     */
    public function canViewPrices(?User $user): bool
    {
        if ($user && $user->isAdmin()) {
            return true;
        }

        $mode = SiteSetting::getValue('price_visibility_mode', 'approved_only');

        return match ($mode) {
            'public' => true,
            'logged_in_only' => $user !== null && $user->is_active,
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

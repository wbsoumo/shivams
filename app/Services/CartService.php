<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CartService
{
    /**
     * Whether Minimum Order Quantity (MOQ) enforcement & UI is enabled globally.
     */
    public function isMoqRequired(): bool
    {
        return SiteSetting::getValue('moq_required', '1') === '1';
    }

    /**
     * Effective MOQ for a product (1 when global MOQ requirement is disabled).
     */
    public function getEffectiveMoq(Product $product): int
    {
        return $this->isMoqRequired() ? max(1, (int) $product->min_order_qty) : 1;
    }

    /**
     * Retrieve or create the active Cart for the current user or session.
     */
    public function getCart(bool $create = false): ?Cart
    {
        $user = Auth::user();
        $sessionId = session()->getId();

        if ($user instanceof User) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
            if (! $cart && $create) {
                $cart = Cart::query()->create(['user_id' => $user->id]);
            }

            return $cart;
        }

        $cart = Cart::query()->where('session_id', $sessionId)->whereNull('user_id')->first();
        if (! $cart && $create) {
            $cart = Cart::query()->create(['session_id' => $sessionId]);
        }

        return $cart;
    }

    /**
     * Merge guest session cart items into the authenticated user's cart.
     */
    public function mergeSessionCartIntoUser(User $user, string $previousSessionId): void
    {
        $guestCart = Cart::query()
            ->where('session_id', $previousSessionId)
            ->whereNull('user_id')
            ->with('items')
            ->first();

        if (! $guestCart || $guestCart->items->isEmpty()) {
            return;
        }

        $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        foreach ($guestCart->items as $guestItem) {
            $existing = $userCart->items()->where('product_id', $guestItem->product_id)->first();
            if ($existing) {
                $existing->update(['quantity' => $existing->quantity + $guestItem->quantity]);
            } else {
                $userCart->items()->create([
                    'product_id' => $guestItem->product_id,
                    'quantity' => $guestItem->quantity,
                ]);
            }
        }

        $guestCart->delete();
    }

    /**
     * Add a product to the active cart.
     */
    public function addProduct(Product $product, int $quantity = 1): CartItem
    {
        $cart = $this->getCart(true);
        $qty = max(1, $quantity);
        $effectiveMoq = $this->getEffectiveMoq($product);

        $item = $cart->items()->where('product_id', $product->id)->first();
        if ($item) {
            $item->update(['quantity' => $item->quantity + $qty]);

            return $item->fresh();
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => max($qty, $effectiveMoq),
        ]);
    }

    /**
     * Count total line items in cart.
     */
    public function getItemCount(): int
    {
        $cart = $this->getCart(false);
        if (! $cart) {
            return 0;
        }

        return (int) $cart->items()
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->sum('quantity');
    }

    /**
     * Get distinct item count for header badge.
     */
    public function getDistinctCount(): int
    {
        $cart = $this->getCart(false);
        if (! $cart) {
            return 0;
        }

        return $cart->items()
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->count();
    }

    /**
     * Map active cart items keyed by product_id for inline product-card MOQ steppers.
     *
     * @return array<int, array{item_id: int, quantity: int}>
     */
    public function getProductQuantityMap(): array
    {
        $cart = $this->getCart(false);
        if (! $cart) {
            return [];
        }

        return $cart->items()
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->get(['id', 'product_id', 'quantity'])
            ->mapWithKeys(fn (CartItem $item): array => [
                $item->product_id => [
                    'item_id' => $item->id,
                    'quantity' => $item->quantity,
                ],
            ])
            ->all();
    }

    /**
     * Clear active cart.
     */
    public function clearCart(): void
    {
        $cart = $this->getCart(false);
        if ($cart) {
            $cart->items()->delete();
        }
    }
}

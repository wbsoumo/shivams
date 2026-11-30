<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(public CartService $cartService) {}

    /**
     * Display the active cart / order list.
     */
    public function index(): View
    {
        $cart = $this->cartService->getCart(false);
        $items = $cart
            ? $cart->items()->with('product.category')->whereHas('product', fn ($q) => $q->where('is_active', true))->get()
            : collect();

        return view('storefront.cart.index', [
            'cart' => $cart,
            'items' => $items,
        ]);
    }

    /**
     * Add an active product to the cart.
     */
    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $product = Product::query()->active()->findOrFail($validated['product_id']);
        $quantity = (int) ($validated['quantity'] ?? $product->min_order_qty);

        $this->cartService->addProduct($product, $quantity);
        $count = $this->cartService->getItemCount();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $product->name.' added to your order cart.',
                'cart_count' => $count,
            ]);
        }

        return back()->with('success', $product->name.' added to your order cart.');
    }

    /**
     * Update quantity of a cart item.
     */
    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->cartService->getCart(false);
        abort_unless($cart && $cartItem->cart_id === $cart->id, 403);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $cartItem->update(['quantity' => $validated['quantity']]);

        return back()->with('success', 'Order quantity updated.');
    }

    /**
     * Remove an item from the cart.
     */
    public function remove(CartItem $cartItem): RedirectResponse
    {
        $cart = $this->cartService->getCart(false);
        abort_unless($cart && $cartItem->cart_id === $cart->id, 403);

        $cartItem->delete();

        return back()->with('success', 'Product removed from your order cart.');
    }
}

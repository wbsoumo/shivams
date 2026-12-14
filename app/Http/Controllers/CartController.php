<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\PricingVisibilityService;
use App\Services\VisitorTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        public CartService $cartService,
        public PricingVisibilityService $pricingService,
        public VisitorTrackingService $visitorTracking
    ) {}

    /**
     * Display the active cart / order list.
     */
    public function index(): View
    {
        $cart = $this->cartService->getCart(false);
        $items = $cart
            ? $cart->items()->with(['product.category.priceGroup', 'product.priceGroup'])->whereHas('product', fn ($q) => $q->where('is_active', true))->get()
            : collect();

        foreach ($items as $item) {
            $moq = $item->product ? $this->cartService->getEffectiveMoq($item->product) : 1;
            if ($item->quantity < $moq) {
                $item->update(['quantity' => $moq]);
            }
        }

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
        $authUser = Auth::user();
        if ($authUser instanceof User && $authUser->isOrderBlocked()) {
            $message = $authUser->blockMessage('placing new orders');
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 403);
            }

            return back()->with('error', $message);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $product = Product::query()->active()->findOrFail($validated['product_id']);
        $moq = $this->cartService->getEffectiveMoq($product);
        $quantity = isset($validated['quantity']) ? max($moq, (int) $validated['quantity']) : $moq;

        $cartItem = $this->cartService->addProduct($product, $quantity);
        $count = $this->cartService->getItemCount();

        try {
            $this->visitorTracking->recordActivity(
                $request,
                'add_to_cart',
                'Added '.$quantity.'x '.$product->name,
                $product->id,
                $product->category_id,
                ['quantity' => $quantity]
            );
        } catch (\Throwable) {
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $product->name.' added to your order cart.',
                'product_id' => $product->id,
                'item_id' => $cartItem->id,
                'quantity' => $cartItem->quantity,
                'min_order_qty' => $moq,
                'update_url' => route('cart.update', $cartItem),
                'remove_url' => route('cart.remove', $cartItem),
                'cart_count' => $count,
            ]);
        }

        return back()->with('success', $product->name.' added to your order cart.');
    }

    /**
     * Update quantity of a cart item, enforcing the product's minimum order quantity (MOQ).
     */
    public function update(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        $cart = $this->cartService->getCart(false);
        abort_unless($cart && $cartItem->cart_id === $cart->id, 403);

        $cartItem->loadMissing('product');
        $product = $cartItem->product;
        $moq = $product ? $this->cartService->getEffectiveMoq($product) : 1;
        $unit = $product?->unit ?? 'Piece';

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:'.$moq, 'max:10000'],
        ], [
            'quantity.min' => 'Minimum order quantity (MOQ) for '.($product?->name ?? 'this product').' is '.$moq.' '.$unit.'.',
        ]);

        $cartItem->update(['quantity' => (int) $validated['quantity']]);

        if ($request->expectsJson()) {
            return response()->json($this->buildCartSummaryPayload($cart, 'Order quantity updated.', [
                'quantity' => $cartItem->quantity,
                'moq' => $moq,
                'line_total_formatted' => $this->formatProductLineTotal($product, $cartItem->quantity),
            ]));
        }

        return back()->with('success', 'Order quantity updated.');
    }

    /**
     * Remove an item from the cart.
     */
    public function remove(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        $cart = $this->cartService->getCart(false);
        abort_unless($cart && $cartItem->cart_id === $cart->id, 403);

        $cartItem->delete();

        if ($request->expectsJson()) {
            return response()->json($this->buildCartSummaryPayload($cart, 'Product removed from your order cart.', [
                'removed' => true,
            ]));
        }

        return back()->with('success', 'Product removed from your order cart.');
    }

    /**
     * Build live JSON cart totals payload after update or removal.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function buildCartSummaryPayload(Cart $cart, string $message, array $extra = []): array
    {
        $activeItems = $cart->items()
            ->with(['product.category.priceGroup', 'product.priceGroup'])
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->get();

        $user = Auth::user();
        $userModel = $user instanceof User ? $user : null;
        $currency = SiteSetting::getValue('currency_symbol', '₹') ?? '₹';

        $subtotal = 0.0;
        $totalQty = 0;
        $anyVisible = false;
        foreach ($activeItems as $item) {
            $totalQty += $item->quantity;
            if ($item->product) {
                $effectivePrice = $this->pricingService->getEffectiveUnitPrice($userModel, $item->product);
                if ($effectivePrice !== null) {
                    $anyVisible = true;
                    $subtotal += $effectivePrice * $item->quantity;
                }
            }
        }

        return array_merge([
            'ok' => true,
            'message' => $message,
            'subtotal_formatted' => $anyVisible ? $currency.number_format($subtotal, 2) : null,
            'total_quantity' => $totalQty,
            'cart_count' => $totalQty,
            'item_count' => $activeItems->count(),
        ], $extra);
    }

    private function formatProductLineTotal(?Product $product, int $quantity): ?string
    {
        if (! $product) {
            return null;
        }
        $user = Auth::user();
        $userModel = $user instanceof User ? $user : null;
        $effectivePrice = $this->pricingService->getEffectiveUnitPrice($userModel, $product);
        if ($effectivePrice === null) {
            return null;
        }
        $currency = SiteSetting::getValue('currency_symbol', '₹') ?? '₹';

        return $currency.number_format($effectivePrice * $quantity, 2);
    }
}

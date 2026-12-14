<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderPdfService;
use App\Services\PricingVisibilityService;
use App\Services\VisitorTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    public function __construct(
        public CartService $cartService,
        public PricingVisibilityService $pricingService,
        public OrderPdfService $pdfService,
        public VisitorTrackingService $visitorTracking
    ) {}

    /**
     * Show order checkout page (no online payment required).
     */
    public function checkout(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return redirect()->route('login')
                ->with('info', 'Please login or create an account to submit your order.');
        }

        if ($user->isOrderBlocked()) {
            return redirect()->route('account.dashboard')
                ->with('error', $user->blockMessage('placing new orders'));
        }

        if (! $this->pricingService->canPlaceOrders($user)) {
            return redirect()->route('cart.index')
                ->with('error', 'Ordering is currently restricted to price-approved accounts. Please request price access.');
        }

        $cart = $this->cartService->getCart(false);
        $items = $cart
            ? $cart->items()->with(['product.category.priceGroup', 'product.priceGroup'])->whereHas('product', fn ($q) => $q->where('is_active', true))->get()
            : collect();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your order cart is empty.');
        }

        return view('storefront.checkout.index', [
            'user' => $user,
            'items' => $items,
        ]);
    }

    /**
     * Submit the order, automatically generate Order PDF, and clear cart.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return redirect()->route('login')->with('error', 'Please login with an active account to place orders.');
        }
        if ($user->isOrderBlocked()) {
            return redirect()->route('account.dashboard')
                ->with('error', $user->blockMessage('placing new orders'));
        }
        if (! $this->pricingService->canPlaceOrders($user)) {
            return redirect()->route('login')->with('error', 'Please login with an active account to place orders.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'mobile' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'order_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $cart = $this->cartService->getCart(false);
        $items = $cart
            ? $cart->items()->with(['product.category.priceGroup', 'product.priceGroup'])->whereHas('product', fn ($q) => $q->where('is_active', true))->get()
            : collect();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your order cart is empty.');
        }

        $order = DB::transaction(function () use ($validated, $user, $items): Order {
            $totalQuantity = 0;
            $subtotal = 0.0;
            $anyItemPriceVisible = false;

            foreach ($items as $cartItem) {
                $product = $cartItem->product;
                $moq = $this->cartService->getEffectiveMoq($product);
                $qty = max($moq, (int) $cartItem->quantity);
                $totalQuantity += $qty;

                $effectiveUnitPrice = $this->pricingService->getEffectiveUnitPrice($user, $product);
                if ($effectiveUnitPrice !== null) {
                    $anyItemPriceVisible = true;
                    $subtotal += $effectiveUnitPrice * $qty;
                }
            }

            $orderNumber = 'SHV-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            while (Order::query()->where('order_number', $orderNumber)->exists()) {
                $orderNumber = 'SHV-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            }

            $gstEnabled = SiteSetting::getValue('gst_enabled', '1') === '1';
            $defaultGstPct = $gstEnabled ? round(max(0.0, min(100.0, (float) SiteSetting::getValue('default_gst_percent', '0'))), 2) : 0.0;
            $gstPercent = $anyItemPriceVisible ? $defaultGstPct : 0.0;
            $gstAmount = $anyItemPriceVisible ? round($subtotal * ($gstPercent / 100), 2) : 0.0;
            $grandTotal = round($subtotal + $gstAmount, 2);

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'customer_name' => $validated['customer_name'],
                'shop_name' => $validated['shop_name'] ?? null,
                'mobile' => $validated['mobile'],
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'order_notes' => $validated['order_notes'] ?? null,
                'price_authorized' => $anyItemPriceVisible,
                'total_items' => $items->count(),
                'total_quantity' => $totalQuantity,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'gst_percent' => $gstPercent,
                'gst_amount' => $gstAmount,
                'other_charges' => 0,
                'total_amount' => $grandTotal,
                'status' => 'Pending',
            ]);

            foreach ($items as $cartItem) {
                $product = $cartItem->product;
                $qty = max($this->cartService->getEffectiveMoq($product), (int) $cartItem->quantity);
                $effectiveUnitPrice = $this->pricingService->getEffectiveUnitPrice($user, $product);
                $itemPriceVisible = $effectiveUnitPrice !== null;
                $unitPrice = $itemPriceVisible ? $effectiveUnitPrice : 0.0;
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'category_name' => $product->category?->name ?? 'Other Accessories',
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'model_number' => $product->display_model_number,
                    'unit' => $product->unit,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $unitPrice * $qty,
                    'price_visible' => $itemPriceVisible,
                ]);
            }

            $this->cartService->clearCart();

            return $order;
        });

        // Automatically generate and store Order PDF upon order placement
        $this->pdfService->generateAndSave($order);

        try {
            $this->visitorTracking->recordActivity(
                $request,
                'order_placed',
                'Placed Order '.$order->order_number.' ('.$order->total_quantity.' pcs)',
                null,
                null,
                ['order_number' => $order->order_number, 'total_quantity' => $order->total_quantity]
            );
        } catch (\Throwable) {
        }

        return redirect()->route('orders.success', $order->order_number)
            ->with('success', 'Order '.$order->order_number.' submitted successfully!');
    }

    /**
     * Order confirmation & PDF download screen.
     */
    public function success(string $orderNumber): View
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with('items')
            ->firstOrFail();

        abort_unless($order->user_id === Auth::id() || (Auth::user()?->isAdmin() ?? false), 403);

        return view('storefront.checkout.success', [
            'order' => $order,
        ]);
    }

    /**
     * Download order PDF from success page.
     */
    public function downloadPdf(string $orderNumber): BinaryFileResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        abort_unless($order->user_id === Auth::id() || (Auth::user()?->isAdmin() ?? false), 403);

        $path = $this->pdfService->ensurePdfExists($order);

        return response()->download($path, $order->order_number.'.pdf');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SiteSetting;
use App\Services\OrderPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    public function __construct(public OrderPdfService $pdfService) {}

    /**
     * List all orders with search, status, and date filters.
     */
    public function index(Request $request): View
    {
        $query = Order::query()->with('user')->withCount('items');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('shop_name', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => Order::STATUSES,
        ]);
    }

    /**
     * Detailed order view.
     */
    public function show(Order $order): View
    {
        $order->load(['items.product', 'user']);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => Order::STATUSES,
            'globalGstEnabled' => SiteSetting::getValue('gst_enabled', '1') === '1',
        ]);
    }

    /**
     * Update full order details: item quantities, prices, price reveal, discount, GST, other charges, status, notes, and regenerate PDF.
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'reveal_all_prices' => ['nullable', 'boolean'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.price_visible' => ['nullable', 'boolean'],
        ]);

        $revealAll = $request->boolean('reveal_all_prices');
        $globalGstEnabled = SiteSetting::getValue('gst_enabled', '1') === '1';
        $orderGstEnabled = $globalGstEnabled && (
            $request->boolean('gst_toggle_submitted')
                ? $request->boolean('gst_enabled')
                : ($request->boolean('gst_enabled') || (float) ($validated['gst_percent'] ?? 0) > 0)
        );
        $discountAmount = round((float) ($validated['discount_amount'] ?? 0), 2);
        $gstPercent = $orderGstEnabled ? round((float) ($validated['gst_percent'] ?? 0), 2) : 0.0;
        $otherCharges = round((float) ($validated['other_charges'] ?? 0), 2);

        DB::transaction(function () use ($order, $validated, $revealAll, $discountAmount, $gstPercent, $otherCharges): void {
            $order->load('items.product');
            $itemsInput = $validated['items'] ?? [];

            $totalQuantity = 0;
            $subtotal = 0.0;
            $anyVisible = false;

            /** @var OrderItem $item */
            foreach ($order->items as $item) {
                $rowInput = $itemsInput[$item->id] ?? null;

                $qty = is_array($rowInput) && isset($rowInput['quantity'])
                    ? max(1, (int) $rowInput['quantity'])
                    : (int) $item->quantity;

                $itemVisible = $revealAll || (is_array($rowInput) && ! empty($rowInput['price_visible']));

                $unitPrice = is_array($rowInput) && array_key_exists('unit_price', $rowInput) && $rowInput['unit_price'] !== null && $rowInput['unit_price'] !== ''
                    ? round((float) $rowInput['unit_price'], 2)
                    : round((float) $item->unit_price, 2);

                // If revealed and price is still 0, fall back to current product catalog price when available
                if ($itemVisible && $unitPrice <= 0.0 && $item->product) {
                    $unitPrice = round((float) $item->product->price, 2);
                }

                $lineTotal = $itemVisible ? round($unitPrice * $qty, 2) : 0.0;

                $item->update([
                    'quantity' => $qty,
                    'unit_price' => $itemVisible ? $unitPrice : 0.0,
                    'line_total' => $lineTotal,
                    'price_visible' => $itemVisible,
                ]);

                $totalQuantity += $qty;
                if ($itemVisible) {
                    $anyVisible = true;
                    $subtotal += $lineTotal;
                }
            }

            $taxable = max(0.0, $subtotal - $discountAmount);
            $gstAmount = $anyVisible ? round($taxable * ($gstPercent / 100), 2) : 0.0;
            $grandTotal = $anyVisible ? round($taxable + $gstAmount + $otherCharges, 2) : 0.0;

            $order->update([
                'status' => $validated['status'],
                'admin_notes' => $validated['admin_notes'] ?? null,
                'price_authorized' => $anyVisible,
                'total_items' => $order->items->count(),
                'total_quantity' => $totalQuantity,
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discountAmount,
                'gst_percent' => $gstPercent,
                'gst_amount' => $gstAmount,
                'other_charges' => $otherCharges,
                'total_amount' => $grandTotal,
            ]);
        });

        $this->pdfService->generateAndSave($order->fresh());

        return back()->with('success', 'Order '.$order->order_number.' updated (prices, GST & totals saved) and PDF regenerated.');
    }

    /**
     * Update order status and optional admin notes.
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $order->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $order->admin_notes,
        ]);

        // Refresh stored PDF with updated status
        $this->pdfService->generateAndSave($order);

        return back()->with('success', 'Order '.$order->order_number.' status updated to '.$order->status.'.');
    }

    /**
     * Regenerate order PDF on demand from Admin Panel.
     */
    public function regeneratePdf(Order $order): RedirectResponse
    {
        $this->pdfService->generateAndSave($order->fresh());

        return back()->with('success', 'Order PDF regenerated for '.$order->order_number.'.');
    }

    /**
     * Download order PDF from Admin Panel.
     */
    public function downloadPdf(Order $order): BinaryFileResponse
    {
        $path = $this->pdfService->ensurePdfExists($order);

        return response()->download($path, $order->order_number.'.pdf');
    }
}

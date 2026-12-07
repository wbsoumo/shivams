<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * List registered customers/retailers/wholesalers with search, filters & summary KPIs.
     */
    public function index(Request $request): View
    {
        $query = User::query()
            ->where('role', 'customer')
            ->withCount('orders');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('shop_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%");
            });
        }

        if ($request->filled('filter')) {
            match ($request->input('filter')) {
                'price_approved' => $query->where('price_access', true),
                'price_pending' => $query->where('price_access', false)->whereNotNull('price_access_requested_at'),
                'price_hidden' => $query->where('price_access', false),
                'stock_approved' => $query->where('stock_access', true),
                'restricted' => $query->where(function ($q): void {
                    $q->where('is_active', false)
                        ->orWhere('block_login', true)
                        ->orWhere('block_orders', true)
                        ->orWhere('block_price_access', true)
                        ->orWhere('block_profile_edit', true)
                        ->orWhere('block_inquiry', true);
                }),
                'blocked' => $query->where('is_active', false),
                'active' => $query->where('is_active', true),
                default => null,
            };
        }

        $customers = $query->latest()->paginate(20)->withQueryString();

        $base = User::query()->where('role', 'customer');
        $stats = [
            'total' => (clone $base)->count(),
            'price_pending' => (clone $base)->where('price_access', false)->whereNotNull('price_access_requested_at')->count(),
            'price_approved' => (clone $base)->where('price_access', true)->count(),
            'restricted' => (clone $base)->where(function ($q): void {
                $q->where('is_active', false)
                    ->orWhere('block_login', true)
                    ->orWhere('block_orders', true)
                    ->orWhere('block_price_access', true)
                    ->orWhere('block_profile_edit', true)
                    ->orWhere('block_inquiry', true);
            })->count(),
        ];

        return view('admin.customers.index', [
            'customers' => $customers,
            'stats' => $stats,
        ]);
    }

    /**
     * View complete customer control center (permissions, restrictions, pricing & order history).
     */
    public function show(User $customer): View
    {
        abort_if($customer->isAdmin(), 404);

        $orders = $customer->orders()->withCount('items')->latest()->paginate(15);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
        ]);
    }

    /**
     * Edit customer form.
     */
    public function edit(User $customer): View
    {
        abort_if($customer->isAdmin(), 404);

        return view('admin.customers.edit', [
            'customer' => $customer,
        ]);
    }

    /**
     * Update customer details, pricing permissions & granular restrictions.
     */
    public function update(Request $request, User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:mobile', 'email', 'max:160', Rule::unique('users', 'email')->ignore($customer->id)],
            'mobile' => ['nullable', 'required_without:email', 'string', 'min:8', 'max:25', Rule::unique('users', 'mobile')->ignore($customer->id)],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'business_type' => ['nullable', 'in:retailer,wholesaler,individual,customer'],
            'gst_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'block_login' => ['nullable', 'boolean'],
            'block_orders' => ['nullable', 'boolean'],
            'block_price_access' => ['nullable', 'boolean'],
            'block_profile_edit' => ['nullable', 'boolean'],
            'block_inquiry' => ['nullable', 'boolean'],
            'block_reason' => ['nullable', 'string', 'max:1000'],
            'price_access' => ['nullable', 'boolean'],
            'price_tier' => ['nullable', Rule::in(['default', 'wp', 'rp', 'both'])],
            'stock_access' => ['nullable', 'boolean'],
            'price_access_note' => ['nullable', 'string', 'max:500'],
            'new_password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'mobile' => ! empty($validated['mobile']) ? trim($validated['mobile']) : null,
            'shop_name' => $validated['shop_name'] ?? null,
            'business_type' => $validated['business_type'] ?? ($customer->business_type ?: 'customer'),
            'gst_number' => $validated['gst_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'block_login' => $request->boolean('block_login'),
            'block_orders' => $request->boolean('block_orders'),
            'block_price_access' => $request->boolean('block_price_access'),
            'block_profile_edit' => $request->boolean('block_profile_edit'),
            'block_inquiry' => $request->boolean('block_inquiry'),
            'block_reason' => ! empty($validated['block_reason']) ? trim((string) $validated['block_reason']) : null,
            'price_access' => $request->boolean('price_access'),
            'price_tier' => $validated['price_tier'] ?? ($customer->price_tier ?: 'default'),
            'stock_access' => $request->boolean('stock_access'),
            'price_access_note' => $validated['price_access_note'] ?? null,
        ];

        if (! empty($validated['new_password'])) {
            $data['password'] = Hash::make($validated['new_password']);
        }

        $customer->update($data);

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'Customer details and restrictions updated successfully.');
    }

    /**
     * Toggle full account active/blocked status.
     */
    public function toggleActive(User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);
        $nextActive = ! $customer->is_active;
        $customer->update([
            'is_active' => $nextActive,
            'block_login' => $nextActive ? false : $customer->block_login,
        ]);

        return back()->with('success', $customer->name.' account is now '.($nextActive ? 'Active' : 'Fully Blocked').'.');
    }

    /**
     * Toggle customer Price Access ON or OFF.
     */
    public function togglePriceAccess(User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);
        $nextAccess = ! $customer->price_access;
        $customer->update([
            'price_access' => $nextAccess,
            'block_price_access' => $nextAccess ? false : $customer->block_price_access,
        ]);

        return back()->with('success', 'Price access for '.$customer->name.' turned '.($nextAccess ? 'ON' : 'OFF').'.');
    }

    /**
     * Toggle customer Stock Quantity Access ON or OFF.
     */
    public function toggleStockAccess(User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);
        $nextStockAccess = ! $customer->stock_access;
        $customer->update([
            'stock_access' => $nextStockAccess,
        ]);

        return back()->with('success', 'Stock quantity access for '.$customer->name.' turned '.($nextStockAccess ? 'ON' : 'OFF').'.');
    }

    /**
     * Set allowed price tier (OFF, System Default, WP only, RP only, or Both WP & RP).
     */
    public function updatePriceTier(Request $request, User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);

        $validated = $request->validate([
            'price_tier' => ['required', Rule::in(['off', 'default', 'wp', 'rp', 'both'])],
        ]);

        if ($validated['price_tier'] === 'off') {
            $customer->update([
                'price_access' => false,
            ]);

            return back()->with('success', 'Price access for '.$customer->name.' turned OFF.');
        }

        $customer->update([
            'price_access' => true,
            'price_tier' => $validated['price_tier'],
            'block_price_access' => false,
        ]);

        return back()->with('success', 'Price access for '.$customer->name.' set to '.$customer->fresh()->price_tier_label.'.');
    }

    /**
     * Apply granular task-level or full account blocks with an explicit reason.
     */
    public function updateRestrictions(Request $request, User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);

        $validated = $request->validate([
            'preset' => ['nullable', Rule::in(['unblock_all', 'full_block', 'login_only', 'orders_only', 'price_only', 'profile_only', 'custom'])],
            'full_block' => ['nullable', 'boolean'],
            'block_login' => ['nullable', 'boolean'],
            'block_orders' => ['nullable', 'boolean'],
            'block_price_access' => ['nullable', 'boolean'],
            'block_profile_edit' => ['nullable', 'boolean'],
            'block_inquiry' => ['nullable', 'boolean'],
            'block_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $preset = $validated['preset'] ?? 'custom';
        $reason = isset($validated['block_reason']) && trim((string) $validated['block_reason']) !== ''
            ? trim((string) $validated['block_reason'])
            : null;

        $payload = match ($preset) {
            'unblock_all' => [
                'is_active' => true,
                'block_login' => false,
                'block_orders' => false,
                'block_price_access' => false,
                'block_profile_edit' => false,
                'block_inquiry' => false,
                'block_reason' => null,
            ],
            'full_block' => [
                'is_active' => false,
                'block_login' => false,
                'block_orders' => false,
                'block_price_access' => false,
                'block_profile_edit' => false,
                'block_inquiry' => false,
                'block_reason' => $reason,
            ],
            'login_only' => [
                'is_active' => true,
                'block_login' => true,
                'block_orders' => false,
                'block_price_access' => false,
                'block_profile_edit' => false,
                'block_inquiry' => false,
                'block_reason' => $reason,
            ],
            'orders_only' => [
                'is_active' => true,
                'block_login' => false,
                'block_orders' => true,
                'block_price_access' => false,
                'block_profile_edit' => false,
                'block_inquiry' => false,
                'block_reason' => $reason,
            ],
            'price_only' => [
                'is_active' => true,
                'block_login' => false,
                'block_orders' => false,
                'block_price_access' => true,
                'block_profile_edit' => false,
                'block_inquiry' => false,
                'block_reason' => $reason,
            ],
            'profile_only' => [
                'is_active' => true,
                'block_login' => false,
                'block_orders' => false,
                'block_price_access' => false,
                'block_profile_edit' => true,
                'block_inquiry' => false,
                'block_reason' => $reason,
            ],
            default => [
                'is_active' => ! $request->boolean('full_block'),
                'block_login' => $request->boolean('block_login'),
                'block_orders' => $request->boolean('block_orders'),
                'block_price_access' => $request->boolean('block_price_access'),
                'block_profile_edit' => $request->boolean('block_profile_edit'),
                'block_inquiry' => $request->boolean('block_inquiry'),
                'block_reason' => $reason,
            ],
        };

        $customer->update($payload);

        $fresh = $customer->fresh();
        $msg = $fresh->hasAnyRestriction()
            ? 'Restrictions updated for '.$fresh->name.' ('.implode(', ', $fresh->activeRestrictionLabels()).').'
            : 'All restrictions cleared for '.$fresh->name.'. Account has full access.';

        return back()->with('success', $msg);
    }
}

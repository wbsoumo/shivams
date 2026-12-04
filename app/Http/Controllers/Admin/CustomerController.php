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
     * List registered customers/retailers/wholesalers with search and filters.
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
                'blocked' => $query->where('is_active', false),
                'active' => $query->where('is_active', true),
                default => null,
            };
        }

        $customers = $query->latest()->paginate(20)->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
        ]);
    }

    /**
     * View complete customer information & order history.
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
     * Update customer details & permissions.
     */
    public function update(Request $request, User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:mobile', 'email', 'max:160', Rule::unique('users', 'email')->ignore($customer->id)],
            'mobile' => ['nullable', 'required_without:email', 'string', 'min:8', 'max:25', Rule::unique('users', 'mobile')->ignore($customer->id)],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'business_type' => ['required', 'in:retailer,wholesaler,individual'],
            'gst_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
            'price_access' => ['nullable', 'boolean'],
            'price_tier' => ['nullable', Rule::in(['default', 'wp', 'rp', 'both'])],
            'price_access_note' => ['nullable', 'string', 'max:500'],
            'new_password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'mobile' => ! empty($validated['mobile']) ? trim($validated['mobile']) : null,
            'shop_name' => $validated['shop_name'] ?? null,
            'business_type' => $validated['business_type'],
            'gst_number' => $validated['gst_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'price_access' => $request->boolean('price_access'),
            'price_tier' => $validated['price_tier'] ?? ($customer->price_tier ?: 'default'),
            'price_access_note' => $validated['price_access_note'] ?? null,
        ];

        if (! empty($validated['new_password'])) {
            $data['password'] = Hash::make($validated['new_password']);
        }

        $customer->update($data);

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'Customer details updated successfully.');
    }

    /**
     * Toggle customer account active/blocked status.
     */
    public function toggleActive(User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);
        $customer->update(['is_active' => ! $customer->is_active]);

        return back()->with('success', $customer->name.' account is now '.($customer->is_active ? 'Active' : 'Blocked').'.');
    }

    /**
     * Toggle customer Price Access ON or OFF.
     */
    public function togglePriceAccess(User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);
        $customer->update(['price_access' => ! $customer->price_access]);

        return back()->with('success', 'Price access for '.$customer->name.' turned '.($customer->price_access ? 'ON' : 'OFF').'.');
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
        ]);

        return back()->with('success', 'Price access for '.$customer->name.' set to '.$customer->fresh()->price_tier_label.'.');
    }
}

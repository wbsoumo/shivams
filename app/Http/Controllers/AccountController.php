<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccountController extends Controller
{
    public function __construct(public OrderPdfService $pdfService) {}

    /**
     * Customer account overview & profile page.
     */
    public function dashboard(): View
    {
        $user = Auth::user();
        $recentOrders = $user->orders()->withCount('items')->latest()->limit(10)->get();

        return view('storefront.account.dashboard', [
            'user' => $user,
            'recentOrders' => $recentOrders,
        ]);
    }

    /**
     * Update customer profile details.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:mobile', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'mobile' => ['nullable', 'required_without:email', 'string', 'min:8', 'max:25', Rule::unique('users', 'mobile')->ignore($user->id)],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'business_type' => ['required', 'in:retailer,wholesaler,individual'],
            'gst_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile details updated successfully.');
    }

    /**
     * Update customer password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password does not match.']);
        }

        $user->update(['password' => $validated['password']]);

        return back()->with('success', 'Password changed successfully.');
    }

    /**
     * Customer submits a request to enable wholesale/retail price access.
     */
    public function requestPriceAccess(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'price_access_note' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update([
            'price_access_requested_at' => now(),
            'price_access_note' => $validated['price_access_note'] ?? $user->price_access_note,
        ]);

        return back()->with('success', 'Price access request submitted! Our admin team will review and enable your pricing shortly.');
    }

    /**
     * View a single customer order detail.
     */
    public function showOrder(Order $order): View
    {
        abort_unless($order->user_id === Auth::id(), 403);
        $order->load('items.product');

        return view('storefront.account.order-show', [
            'order' => $order,
        ]);
    }

    /**
     * Download order PDF for the authenticated owner.
     */
    public function downloadOrderPdf(Order $order): BinaryFileResponse
    {
        abort_unless($order->user_id === Auth::id(), 403);
        $path = $this->pdfService->ensurePdfExists($order);

        return response()->download($path, $order->order_number.'.pdf');
    }
}

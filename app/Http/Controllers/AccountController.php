<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PriceGroup;
use App\Models\SiteSetting;
use App\Services\MediaUploadService;
use App\Services\OrderPdfService;
use App\Services\PricingVisibilityService;
use Illuminate\Http\JsonResponse;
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
     * Customer account section-wise dashboard.
     */
    public function dashboard(Request $request, PricingVisibilityService $pricingService, string $section = 'overview'): View|JsonResponse
    {
        $user = Auth::user();
        $allowedSections = ['overview', 'orders', 'price-access', 'profile', 'security'];
        $candidate = (string) ($request->query('section') ?: $section);
        $activeSection = in_array($candidate, $allowedSections, true) ? $candidate : 'overview';

        $hasHiddenCategoryPrice = SiteSetting::getValue('price_visibility_mode', 'category_toggle') === 'category_toggle'
            && ! ($user->isAdmin() || ($user->is_active && $user->price_access))
            && PriceGroup::query()->active()->where('price_visible', false)->exists();

        $hasHiddenPrices = ! $pricingService->canViewPrices($user)
            || $hasHiddenCategoryPrice
            || $user->orders()->where('price_authorized', false)->exists()
            || $user->orders()->whereHas('items', fn ($iq) => $iq->where('price_visible', false))->exists();

        $orderStats = [
            'total_orders' => $user->orders()->count(),
            'total_quantity' => (int) $user->orders()->sum('total_quantity'),
            'pending_orders' => $user->orders()->whereIn('status', ['Pending', 'Confirmed', 'Processing', 'Shipped'])->count(),
            'delivered_orders' => $user->orders()->whereIn('status', ['Delivered', 'Completed'])->count(),
            'authorized_total' => (float) $user->orders()->where('price_authorized', true)->sum('total_amount'),
            'has_hidden_prices' => $hasHiddenPrices,
        ];

        $statusFilter = trim((string) $request->query('status', ''));

        $recentOrders = $activeSection === 'orders'
            ? $user->orders()
                ->withCount('items')
                ->when($statusFilter !== '' && $statusFilter !== 'all', function ($query) use ($statusFilter): void {
                    if ($statusFilter === 'quote_pending') {
                        $query->where('price_authorized', false);
                    } else {
                        $query->where('status', $statusFilter);
                    }
                })
                ->latest()
                ->paginate(12)
                ->withQueryString()
            : ($activeSection === 'overview'
                ? $user->orders()->withCount('items')->latest()->limit(3)->get()
                : collect());

        $currencySymbol = SiteSetting::getValue('currency_symbol', '₹') ?? '₹';

        if (($request->ajax() || $request->boolean('ajax')) && $activeSection === 'orders') {
            $html = view('storefront.account.partials.orders-list', [
                'recentOrders' => $recentOrders,
                'statusFilter' => $statusFilter !== '' ? $statusFilter : 'all',
                'currencySymbol' => $currencySymbol,
            ])->render();

            return response()->json([
                'ok' => true,
                'html' => $html,
                'count' => method_exists($recentOrders, 'total') ? $recentOrders->total() : $recentOrders->count(),
            ]);
        }

        return view('storefront.account.dashboard', [
            'user' => $user,
            'activeSection' => $activeSection,
            'recentOrders' => $recentOrders,
            'orderStats' => $orderStats,
            'statusFilter' => $statusFilter !== '' ? $statusFilter : 'all',
        ]);
    }

    /**
     * Update customer profile details and optional profile photo.
     */
    public function updateProfile(Request $request, MediaUploadService $uploadService): RedirectResponse
    {
        $user = Auth::user();
        if ($user->isProfileEditBlocked()) {
            return back()->with('error', $user->blockMessage('editing your profile'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:mobile', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'mobile' => ['nullable', 'required_without:email', 'string', 'min:8', 'max:25', Rule::unique('users', 'mobile')->ignore($user->id)],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'business_type' => ['nullable', 'in:retailer,wholesaler,individual,customer'],
            'gst_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_profile_photo' => ['nullable', 'boolean'],
        ]);

        unset($validated['profile_photo'], $validated['remove_profile_photo']);

        if ($request->boolean('remove_profile_photo')) {
            $uploadService->deleteIfCustom($user->profile_photo);
            $validated['profile_photo'] = null;
        } elseif ($request->hasFile('profile_photo')) {
            $validated['profile_photo'] = $uploadService->upload(
                $request->file('profile_photo'),
                'avatars',
                $user->profile_photo
            );
        }

        $user->update($validated);

        return back()->with('success', 'Profile details updated successfully.');
    }

    /**
     * Update customer password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user->isProfileEditBlocked()) {
            return back()->with('error', $user->blockMessage('changing your password'));
        }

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
        if ($user->isPriceBlocked()) {
            return back()->with('error', $user->blockMessage('viewing or requesting prices'));
        }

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

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(public CartService $cartService) {}

    /**
     * Show customer login page.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'account.dashboard');
        }

        return view('storefront.auth.login');
    }

    /**
     * Authenticate customer using email OR mobile number + password.
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($validated['login']);
        $previousSessionId = $request->session()->getId();

        $user = User::query()
            ->where('email', $login)
            ->orWhere('mobile', $login)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Invalid email/mobile number or password.']);
        }

        if ($user->isLoginBlocked()) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => $user->blockMessage('logging in')]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $this->cartService->mergeSessionCartIntoUser($user, $previousSessionId);

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('account.dashboard'))
            ->with('success', 'Welcome back, '.$user->name.'!');
    }

    /**
     * Show customer registration form.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('account.dashboard');
        }

        return view('storefront.auth.register');
    }

    /**
     * Register a new customer account using email OR mobile number.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'required_without:mobile', 'email', 'max:160', 'unique:users,email'],
            'mobile' => ['nullable', 'required_without:email', 'string', 'min:8', 'max:25', 'unique:users,mobile'],
            'shop_name' => ['nullable', 'string', 'max:160'],
            'business_type' => ['nullable', 'in:retailer,wholesaler,individual,customer'],
            'gst_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(6)],
            'request_price_access' => ['nullable', 'boolean'],
        ], [
            'email.required_without' => 'Please enter either an email address or a mobile number.',
            'mobile.required_without' => 'Please enter either a mobile number or an email address.',
        ]);

        $previousSessionId = $request->session()->getId();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'mobile' => ! empty($validated['mobile']) ? trim($validated['mobile']) : null,
            'shop_name' => $validated['shop_name'] ?? null,
            'business_type' => $validated['business_type'] ?? 'customer',
            'gst_number' => $validated['gst_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'password' => $validated['password'],
            'role' => 'customer',
            'is_active' => true,
            'price_access' => false,
            'stock_access' => false,
            'price_access_requested_at' => $request->boolean('request_price_access', true) ? now() : null,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->cartService->mergeSessionCartIntoUser($user, $previousSessionId);

        return redirect()->route('account.dashboard')
            ->with('success', 'Account created successfully! Admin will review and enable your wholesale price access shortly.');
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out.');
    }
}

@extends('layouts.storefront')

@section('title', "Shivam's Order Catalog — ".($siteSettings['site_name'] ?? "Shivam's"))
@section('canonical_url', route('order.categories'))

@section('content')
<div class="shv-order-catalog-page">
    <div class="shv-order-catalog-inner">
        <div class="text-center">
            <h1 class="shv-order-header-pill mb-0">
                <i class="fas fa-shopping-cart"></i>
                <span>SHIVAM'S ORDER CATALOG</span>
            </h1>
        </div>

        <div class="shv-order-banners-stack">
            @forelse($priceGroups as $index => $group)
                @php
                    $slugLower = strtolower($group->slug);
                    $theme = match (true) {
                        str_contains($slugLower, 'scheme') => 'purple',
                        str_contains($slugLower, 'battery') => 'gold',
                        default => match ($index % 3) {
                            1 => 'purple',
                            2 => 'gold',
                            default => 'red',
                        },
                    };

                    $subLabel = match ($theme) {
                        'purple' => 'Running Schemes',
                        'gold' => 'Battery',
                        default => 'ALL ACCESSORIES',
                    };

                    $iconClass = match ($theme) {
                        'purple' => 'fas fa-gift',
                        'gold' => 'fas fa-car-battery',
                        default => 'fas fa-shopping-cart',
                    };

                    $swooshColor = match ($theme) {
                        'purple' => '#9333EA',
                        'gold' => '#F59E0B',
                        default => '#DC2626',
                    };
                @endphp
                <a href="{{ route('collections.show', $group->slug) }}" class="shv-order-banner-btn theme-{{ $theme }}">
                    <span class="sr-only">{{ $group->name }}</span>

                    <div class="shv-order-banner-left">
                        <span class="shv-order-banner-icon" aria-hidden="true">
                            <i class="{{ $iconClass }}"></i>
                        </span>
                        <span class="shv-order-banner-divider" aria-hidden="true"></span>
                        <div>
                            <div class="shv-order-banner-brand">
                                {{ $theme === 'purple' ? "Shivam's" : "SHIVAM'S" }}
                            </div>
                            <div class="shv-order-banner-sub">{{ $subLabel }}</div>
                            <svg class="shv-order-banner-swoosh" viewBox="0 0 110 8" fill="none" aria-hidden="true">
                                <path d="M2 6 C 34 1, 74 1, 108 5" stroke="{{ $swooshColor }}" stroke-width="3.2" stroke-linecap="round" />
                            </svg>
                        </div>
                    </div>

                    <div class="shv-order-banner-corner" aria-hidden="true">
                        <div class="shv-order-corner-art">
                            @if($theme === 'red')
                                <!-- Angled White 25W Charger Graphic -->
                                <svg viewBox="0 0 64 64" width="60" height="60" fill="none">
                                    <g transform="rotate(16 32 32)">
                                        <rect x="24" y="6" width="4" height="10" rx="2" fill="#D1D5DB" />
                                        <rect x="36" y="6" width="4" height="10" rx="2" fill="#D1D5DB" />
                                        <rect x="16" y="15" width="32" height="36" rx="7" fill="#FFFFFF" stroke="#E5E7EB" stroke-width="1.5" />
                                        <text x="32" y="31" text-anchor="middle" fill="#111827" font-size="6.2" font-weight="800" font-family="sans-serif">SHIVAM'S</text>
                                        <text x="32" y="42" text-anchor="middle" fill="#D91E2A" font-size="7.5" font-weight="800" font-family="sans-serif">⚡25W</text>
                                    </g>
                                </svg>
                            @elseif($theme === 'purple')
                                <!-- Angled Discount % Tag Graphic -->
                                <svg viewBox="0 0 64 64" width="58" height="58" fill="none">
                                    <g transform="rotate(-14 32 32)">
                                        <path d="M16 20 L34 10 L52 24 L42 52 L16 44 Z" fill="#F3E8FF" stroke="#FFFFFF" stroke-width="2" />
                                        <circle cx="33" cy="18" r="3" fill="#7E22CE" />
                                        <text x="33" y="40" text-anchor="middle" fill="#7E22CE" font-size="20" font-weight="900" font-family="sans-serif">%</text>
                                    </g>
                                </svg>
                            @else
                                <!-- Glowing Green Lightning Battery Cell Graphic -->
                                <svg viewBox="0 0 64 64" width="56" height="56" fill="none">
                                    <g transform="rotate(14 32 32)">
                                        <rect x="26" y="7" width="12" height="5" rx="2" fill="#E5E7EB" />
                                        <rect x="18" y="12" width="28" height="44" rx="6" fill="#111827" stroke="#FDE68A" stroke-width="1.5" />
                                        <rect x="21" y="17" width="22" height="34" rx="4" fill="#22C55E" />
                                        <path d="M35 22 L26 35 H32 L29 46 L39 32 H33 Z" fill="#FEF08A" />
                                    </g>
                                </svg>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="text-center py-4 px-3 bg-white rounded-lg border shadow-sm">
                    <p class="mb-0 text-muted font-weight-bold">Catalog options are currently unavailable.</p>
                </div>
            @endforelse
        </div>

        <div class="shv-order-showcase">
            <img src="{{ asset('uploads/banners/order-catalog-showcase.png') }}" alt="Shivam's Complete Mobile Accessories Range">
        </div>
    </div>
</div>
@endsection

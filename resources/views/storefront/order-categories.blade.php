@extends('layouts.storefront')

@section('title', 'Select Category to Order — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-5">
    <div class="text-center mb-5">
        <span class="badge px-3 py-2 mb-2 text-white" style="background: var(--shv-red); font-weight: 700; letter-spacing: 0.06em;">
            SHIVAM'S ORDER CATALOG
        </span>
        <h1 class="h2 font-weight-bold mb-2">Choose a Category to Start Ordering</h1>
        <p class="text-muted mx-auto" style="max-width: 560px;">
            Select from our 3 dedicated product segments below to browse models, check availability, and add items directly to your order cart.
        </p>
    </div>

    <div class="row">
        @foreach($priceGroups as $group)
            <div class="col-md-4 mb-4">
                <a href="{{ route('collections.show', $group->slug) }}" class="card h-100 border-0 shadow-sm text-dark" style="border-radius: 20px; overflow: hidden; transition: transform 0.2s, box-shadow 0.2s;">
                    <div class="position-relative d-flex align-items-center justify-content-center" style="height: 200px; background: #F8FAFC; padding: 14px; overflow: hidden;">
                        <img src="{{ $group->image_url }}" alt="{{ $group->name }}" style="width: 100%; height: 100%; object-fit: contain; border-radius: 12px;">
                        <span class="position-absolute badge text-white px-3 py-1" style="top: 10px; right: 10px; background: var(--shv-red); font-size: 12px; font-weight: 800; border-radius: 999px; box-shadow: 0 4px 10px rgba(217,30,42,0.25);">
                            {{ $group->code }}
                        </span>
                    </div>
                    <div class="card-body p-4 d-flex flex-column">
                        <h2 class="h5 font-weight-bold mb-2" style="color: #111827;">{{ $group->name }}</h2>
                        <p class="small text-muted mb-4">{{ $group->description }}</p>

                        <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
                            <span class="small font-weight-bold text-muted">{{ $group->products_count }} Product(s)</span>
                            <span class="shv-btn-red py-2 px-3" style="font-size: 13px;">
                                Browse &amp; Order <i class="fas fa-arrow-right"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endsection

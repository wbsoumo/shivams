@extends('layouts.admin')

@section('title', 'Hero & Collection Banners')
@section('page_title', 'Hero & Collection Banners')

@section('page_actions')
    <a href="{{ route('admin.cms.banners.create') }}" class="btn btn-sm btn-shivam"><i class="fas fa-plus mr-1"></i> Add Banner Slide</a>
@endsection

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Order</th>
                        <th>Placement</th>
                        <th>Preview</th>
                        <th>Title &amp; Subtitle</th>
                        <th>CTA</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($banners as $banner)
                        <tr>
                            <td>{{ $banner->sort_order }}</td>
                            <td>
                                @if($banner->priceGroup)
                                    <span class="badge badge-info px-2 py-1">{{ $banner->priceGroup->name }}</span>
                                @else
                                    <span class="badge badge-dark px-2 py-1">Homepage Hero</span>
                                @endif
                            </td>
                            <td><img src="{{ $banner->image_url }}" alt="" style="height: 52px; border-radius: 6px;"></td>
                            <td>
                                <div class="text-muted small">{{ $banner->eyebrow }}</div>
                                <div class="font-weight-bold">{{ $banner->title }}</div>
                                <div class="text-muted">{{ $banner->subtitle }}</div>
                            </td>
                            <td>{{ $banner->cta_text }} &rarr; <code>{{ $banner->cta_link }}</code></td>
                            <td><span class="badge {{ $banner->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $banner->is_active ? 'Active' : 'Hidden' }}</span></td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.cms.banners.edit', $banner) }}" class="btn btn-xs btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.cms.banners.destroy', $banner) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this banner?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No banners added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'Reels Section')
@section('page_title', 'Instagram Reels & Video Showcase')

@section('page_actions')
    <a href="{{ route('admin.reels.create') }}" class="btn btn-sm btn-shivam"><i class="fas fa-plus mr-1"></i> Add Reel</a>
@endsection

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Order</th>
                        <th>Thumbnail</th>
                        <th>Title &amp; Caption</th>
                        <th>Source Type</th>
                        <th>Tagged Product</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reels as $reel)
                        <tr>
                            <td>{{ $reel->sort_order }}</td>
                            <td><img src="{{ $reel->thumbnail_url }}" alt="" style="width: 42px; height: 68px; object-fit: cover; border-radius: 6px;"></td>
                            <td>
                                <div class="font-weight-bold">{{ $reel->title }}</div>
                                <div class="text-muted">{{ $reel->caption }}</div>
                            </td>
                            <td><span class="badge badge-info">{{ strtoupper($reel->video_type) }}</span></td>
                            <td>{{ $reel->product ? $reel->product->sku.' — '.$reel->product->name : '—' }}</td>
                            <td><span class="badge {{ $reel->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $reel->is_active ? 'Active' : 'Hidden' }}</span></td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.reels.edit', $reel) }}" class="btn btn-xs btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.reels.destroy', $reel) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this reel?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No reels added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

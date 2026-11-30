@extends('layouts.admin')

@section('title', 'Wholesale Inquiries')
@section('page_title', 'Retailer & Wholesaler Inquiries')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Date</th>
                        <th>Name / Shop</th>
                        <th>Contact</th>
                        <th>Type / City</th>
                        <th>Message</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inquiries as $inq)
                        <tr>
                            <td>{{ $inq->created_at->format('d M Y, h:i A') }}</td>
                            <td>
                                <div class="font-weight-bold">{{ $inq->name }}</div>
                                <div class="text-muted">{{ $inq->shop_name }}</div>
                            </td>
                            <td>
                                <div>{{ $inq->mobile }}</div>
                                <div class="text-muted">{{ $inq->email }}</div>
                            </td>
                            <td>
                                <span class="badge badge-light border">{{ ucfirst($inq->business_type) }}</span>
                                <div class="text-muted">{{ $inq->city }}</div>
                            </td>
                            <td style="max-width: 280px;">{{ $inq->message }}</td>
                            <td>
                                <form action="{{ route('admin.cms.inquiries.status', $inq) }}" method="POST" class="d-flex" style="gap: 4px;">
                                    @csrf @method('PATCH')
                                    <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                                        @foreach(['new', 'contacted', 'converted', 'closed'] as $st)
                                            <option value="{{ $st }}" {{ $inq->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No wholesale inquiries submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($inquiries->hasPages())
            <div class="card-footer bg-white">{{ $inquiries->links() }}</div>
        @endif
    </div>
@endsection

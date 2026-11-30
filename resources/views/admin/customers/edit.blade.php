@extends('layouts.admin')

@section('title', 'Edit Customer')
@section('page_title', 'Edit Customer: '.$customer->name)

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger small"><ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <form action="{{ route('admin.customers.update', $customer) }}" method="POST" class="row">
                @csrf
                @method('PUT')

                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Full Name *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $customer->name) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Shop Name</label>
                    <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $customer->shop_name) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Business Type *</label>
                    <select name="business_type" class="form-control" required>
                        <option value="retailer" {{ old('business_type', $customer->business_type) === 'retailer' ? 'selected' : '' }}>Retailer</option>
                        <option value="wholesaler" {{ old('business_type', $customer->business_type) === 'wholesaler' ? 'selected' : '' }}>Wholesaler</option>
                        <option value="individual" {{ old('business_type', $customer->business_type) === 'individual' ? 'selected' : '' }}>Individual</option>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Mobile Number</label>
                    <input type="text" name="mobile" class="form-control" value="{{ old('mobile', $customer->mobile) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Email Address</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $customer->email) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">GST Number</label>
                    <input type="text" name="gst_number" class="form-control" value="{{ old('gst_number', $customer->gst_number) }}">
                </div>
                <div class="col-12 form-group">
                    <label class="small font-weight-bold">Address</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $customer->address) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">City</label>
                    <input type="text" name="city" class="form-control" value="{{ old('city', $customer->city) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">State</label>
                    <input type="text" name="state" class="form-control" value="{{ old('state', $customer->state) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Pincode</label>
                    <input type="text" name="pincode" class="form-control" value="{{ old('pincode', $customer->pincode) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Reset Password (Optional)</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep existing password">
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Price Access / Admin Note</label>
                    <input type="text" name="price_access_note" class="form-control" value="{{ old('price_access_note', $customer->price_access_note) }}">
                </div>
                <div class="col-12 form-group">
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="cust_active" name="is_active" value="1" {{ old('is_active', $customer->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label font-weight-bold" for="cust_active">Account Active</label>
                    </div>
                    <div class="form-check form-check-inline ml-3">
                        <input class="form-check-input" type="checkbox" id="cust_price" name="price_access" value="1" {{ old('price_access', $customer->price_access) ? 'checked' : '' }}>
                        <label class="form-check-label font-weight-bold text-danger" for="cust_price">Allow Wholesale Price Access (ON)</label>
                    </div>
                </div>
                <div class="col-12 border-top pt-3">
                    <button type="submit" class="btn btn-shivam px-4">Save Changes</button>
                    <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-light border ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

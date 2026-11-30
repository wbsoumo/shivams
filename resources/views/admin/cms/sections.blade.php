@extends('layouts.admin')

@section('title', 'Homepage Sections')
@section('page_title', 'Homepage Section Visibility, Ordering & Content')

@section('content')
    <div class="card card-shivam shadow-sm mb-4">
        <div class="card-header bg-white">
            <h3 class="card-title font-weight-bold">Section Order &amp; Visibility</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.cms.sections.order') }}" method="POST">
                @csrf
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-3 small">
                        <thead class="bg-light">
                            <tr>
                                <th>Section Key</th>
                                <th>Title</th>
                                <th style="width: 120px;">Sort Order</th>
                                <th style="width: 140px;">Visible on Site</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sections as $section)
                                <tr>
                                    <td><code>{{ $section->section_key }}</code></td>
                                    <td class="font-weight-bold">{{ $section->title }}</td>
                                    <td>
                                        <input type="number" name="orders[{{ $section->id }}]" value="{{ $section->sort_order }}" class="form-control form-control-sm">
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" name="actives[{{ $section->id }}]" value="1" {{ $section->is_active ? 'checked' : '' }}>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-shivam btn-sm px-4"><i class="fas fa-save mr-1"></i> Save Order &amp; Visibility</button>
            </form>
        </div>
    </div>

    <div class="row">
        @foreach($sections as $section)
            @php $c = $section->content ?? []; @endphp
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h3 class="card-title font-weight-bold">{{ $section->title }} <small class="text-muted">({{ $section->section_key }})</small></h3>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.cms.sections.update', $section) }}" method="POST" enctype="multipart/form-data" class="small">
                            @csrf
                            @method('PUT')
                            <div class="form-group">
                                <label class="font-weight-bold">Section Title</label>
                                <input type="text" name="title" class="form-control form-control-sm" value="{{ $section->title }}" required>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold">Subtitle</label>
                                <input type="text" name="subtitle" class="form-control form-control-sm" value="{{ $section->subtitle }}">
                            </div>

                            @if($section->section_key === 'retailer_banner')
                                <div class="row">
                                    <div class="col-4 form-group"><label>Prefix</label><input type="text" name="content[prefix_text]" class="form-control form-control-sm" value="{{ $c['prefix_text'] ?? 'Are You a' }}"></div>
                                    <div class="col-4 form-group"><label>Highlight 1</label><input type="text" name="content[highlight_one]" class="form-control form-control-sm" value="{{ $c['highlight_one'] ?? 'Retailer' }}"></div>
                                    <div class="col-4 form-group"><label>Highlight 2</label><input type="text" name="content[highlight_two]" class="form-control form-control-sm" value="{{ $c['highlight_two'] ?? 'Wholesaler?' }}"></div>
                                </div>
                                <div class="form-group"><label>Description</label><input type="text" name="content[description]" class="form-control form-control-sm" value="{{ $c['description'] ?? '' }}"></div>
                                <div class="row">
                                    <div class="col-6 form-group"><label>Button Text</label><input type="text" name="content[button_text]" class="form-control form-control-sm" value="{{ $c['button_text'] ?? 'Contact Now' }}"></div>
                                    <div class="col-6 form-group"><label>Button Link</label><input type="text" name="content[button_link]" class="form-control form-control-sm" value="{{ $c['button_link'] ?? '#wholesale-inquiry' }}"></div>
                                </div>
                                <div class="form-group">
                                    <label>Section Illustration Image</label>
                                    <input type="hidden" id="secImg{{ $section->id }}" name="selected_image" value="{{ $c['image'] ?? '' }}">
                                    <div class="mb-1">
                                        <button type="button" class="btn btn-xs btn-outline-danger" data-media-picker="1" data-mode="single" data-folder="banners" data-target-input="#secImg{{ $section->id }}" data-target-preview="#secPrev{{ $section->id }}">
                                            <i class="fas fa-images mr-1"></i> Choose or Upload
                                        </button>
                                    </div>
                                    <input type="file" name="image" class="form-control-file" accept="image/*">
                                    <img id="secPrev{{ $section->id }}" src="{{ !empty($c['image']) ? asset(ltrim($c['image'], '/')) : '' }}" alt="" class="mt-1 {{ !empty($c['image']) ? '' : 'd-none' }}" style="height: 50px; border-radius: 6px;">
                                </div>
                            @elseif($section->section_key === 'new_launches')
                                <div class="row">
                                    <div class="col-6 form-group"><label>Gold Word</label><input type="text" name="content[highlight_word]" class="form-control form-control-sm" value="{{ $c['highlight_word'] ?? 'New' }}"></div>
                                    <div class="col-6 form-group"><label>Rest Title</label><input type="text" name="content[rest_title]" class="form-control form-control-sm" value="{{ $c['rest_title'] ?? 'Launches' }}"></div>
                                </div>
                                <div class="form-group"><label>Description</label><input type="text" name="content[description]" class="form-control form-control-sm" value="{{ $c['description'] ?? '' }}"></div>
                                <div class="row">
                                    <div class="col-6 form-group"><label>Button Text</label><input type="text" name="content[button_text]" class="form-control form-control-sm" value="{{ $c['button_text'] ?? 'View All New Launches' }}"></div>
                                    <div class="col-6 form-group"><label>Button Link</label><input type="text" name="content[button_link]" class="form-control form-control-sm" value="{{ $c['button_link'] ?? '/products?new_launches=1' }}"></div>
                                </div>
                                <div class="form-group">
                                    <label>Banner Right Image</label>
                                    <input type="hidden" id="secImg{{ $section->id }}" name="selected_image" value="{{ $c['image'] ?? '' }}">
                                    <div class="mb-1">
                                        <button type="button" class="btn btn-xs btn-outline-danger" data-media-picker="1" data-mode="single" data-folder="banners" data-target-input="#secImg{{ $section->id }}" data-target-preview="#secPrev{{ $section->id }}">
                                            <i class="fas fa-images mr-1"></i> Choose or Upload
                                        </button>
                                    </div>
                                    <input type="file" name="image" class="form-control-file" accept="image/*">
                                    <img id="secPrev{{ $section->id }}" src="{{ !empty($c['image']) ? asset(ltrim($c['image'], '/')) : '' }}" alt="" class="mt-1 {{ !empty($c['image']) ? '' : 'd-none' }}" style="height: 50px; border-radius: 6px;">
                                </div>
                            @elseif($section->section_key === 'order_cta')
                                <div class="row">
                                    <div class="col-6 form-group"><label>CTA Text</label><input type="text" name="content[button_text]" class="form-control form-control-sm" value="{{ $c['button_text'] ?? 'Order Our Products Now' }}"></div>
                                    <div class="col-6 form-group"><label>CTA Link</label><input type="text" name="content[button_link]" class="form-control form-control-sm" value="{{ $c['button_link'] ?? '/products' }}"></div>
                                </div>
                            @elseif($section->section_key === 'benefits')
                                @php $bItems = $c['items'] ?? []; @endphp
                                <label class="font-weight-bold">4 Benefit Highlights</label>
                                <div class="row">
                                    @for($i = 0; $i < 4; $i++)
                                        <div class="col-6 mb-2">
                                            <input type="text" name="benefit_icons[]" class="form-control form-control-sm mb-1" value="{{ $bItems[$i]['icon'] ?? 'fa-check-circle' }}" placeholder="FontAwesome icon">
                                            <input type="text" name="benefit_titles[]" class="form-control form-control-sm" value="{{ $bItems[$i]['title'] ?? '' }}" placeholder="Benefit title">
                                        </div>
                                    @endfor
                                </div>
                            @endif

                            <button type="submit" class="btn btn-sm btn-dark">Update Section Content</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection

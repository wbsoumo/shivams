@extends('layouts.admin')

@section('title', 'Homepage Sections')
@section('page_title', 'Homepage Sections & Layout')
@section('page_subtitle', 'Control section visibility, display order & promotional copy across the storefront homepage')

@section('content')
    <div class="card mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-sort text-danger"></i> Section Order &amp; Visibility</h3>
        </div>
        <form action="{{ route('admin.cms.sections.order') }}" method="POST">
            @csrf
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Section Key</th>
                            <th>Title</th>
                            <th style="width: 150px;">Sort Order</th>
                            <th style="width: 140px;" class="text-center">Visible</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sections as $section)
                            <tr>
                                <td><code>{{ $section->section_key }}</code></td>
                                <td class="font-weight-bold">{{ $section->title }}</td>
                                <td>
                                    <input type="number" name="orders[{{ $section->id }}]" value="{{ $section->sort_order }}" class="form-control tabular-nums" style="max-width: 110px;">
                                </td>
                                <td class="text-center">
                                    <div class="custom-control custom-switch d-inline-block">
                                        <input type="checkbox" class="custom-control-input" id="secVis{{ $section->id }}" name="actives[{{ $section->id }}]" value="1" {{ $section->is_active ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="secVis{{ $section->id }}"></label>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button type="submit" class="btn btn-sm btn-shivam px-4"><i class="fas fa-save"></i> Save Order &amp; Visibility</button>
            </div>
        </form>
    </div>

    <div class="row">
        @foreach($sections as $section)
            @php $c = $section->content ?? []; @endphp
            <div class="col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title">{{ $section->title }}</h3>
                        <code>{{ $section->section_key }}</code>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.cms.sections.update', $section) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <div class="form-group">
                                <label>Section Title</label>
                                <input type="text" name="title" class="form-control" value="{{ $section->title }}" required>
                            </div>
                            <div class="form-group">
                                <label>Subtitle</label>
                                <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}">
                            </div>

                            @if($section->section_key === 'retailer_banner')
                                <div class="row">
                                    <div class="col-4 form-group"><label>Prefix</label><input type="text" name="content[prefix_text]" class="form-control" value="{{ $c['prefix_text'] ?? 'Are You a' }}"></div>
                                    <div class="col-4 form-group"><label>Highlight 1</label><input type="text" name="content[highlight_one]" class="form-control" value="{{ $c['highlight_one'] ?? 'Retailer' }}"></div>
                                    <div class="col-4 form-group"><label>Highlight 2</label><input type="text" name="content[highlight_two]" class="form-control" value="{{ $c['highlight_two'] ?? 'Wholesaler?' }}"></div>
                                </div>
                                <div class="form-group"><label>Description</label><input type="text" name="content[description]" class="form-control" value="{{ $c['description'] ?? '' }}"></div>
                                <div class="row">
                                    <div class="col-6 form-group"><label>Button Text</label><input type="text" name="content[button_text]" class="form-control" value="{{ $c['button_text'] ?? 'Contact Now' }}"></div>
                                    <div class="col-6 form-group"><label>Button Link</label><input type="text" name="content[button_link]" class="form-control" value="{{ $c['button_link'] ?? '#wholesale-inquiry' }}"></div>
                                </div>
                                <div class="form-group">
                                    <label>Section Illustration Image</label>
                                    <input type="hidden" id="secImg{{ $section->id }}" name="selected_image" value="{{ $c['image'] ?? '' }}">
                                    <div class="d-flex align-items-center mb-2" style="gap: 10px;">
                                        <img id="secPrev{{ $section->id }}" src="{{ !empty($c['image']) ? asset(ltrim($c['image'], '/')) : '' }}" alt="" class="rounded border bg-light {{ !empty($c['image']) ? '' : 'd-none' }}" style="height: 48px; width: 64px; object-fit: contain;">
                                        <button type="button" class="btn btn-xs btn-outline-danger" data-media-picker="1" data-mode="single" data-folder="banners" data-target-input="#secImg{{ $section->id }}" data-target-preview="#secPrev{{ $section->id }}">
                                            <i class="fas fa-images"></i> Choose or Upload
                                        </button>
                                    </div>
                                    <input type="file" name="image" class="form-control-file" accept="image/*">
                                </div>
                            @elseif($section->section_key === 'new_launches')
                                <div class="row">
                                    <div class="col-6 form-group"><label>Gold Word</label><input type="text" name="content[highlight_word]" class="form-control" value="{{ $c['highlight_word'] ?? 'New' }}"></div>
                                    <div class="col-6 form-group"><label>Rest Title</label><input type="text" name="content[rest_title]" class="form-control" value="{{ $c['rest_title'] ?? 'Launches' }}"></div>
                                </div>
                                <div class="form-group"><label>Description</label><input type="text" name="content[description]" class="form-control" value="{{ $c['description'] ?? '' }}"></div>
                                <div class="row">
                                    <div class="col-6 form-group"><label>Button Text</label><input type="text" name="content[button_text]" class="form-control" value="{{ $c['button_text'] ?? 'View All New Launches' }}"></div>
                                    <div class="col-6 form-group"><label>Button Link</label><input type="text" name="content[button_link]" class="form-control" value="{{ $c['button_link'] ?? '/products?new_launches=1' }}"></div>
                                </div>
                                <div class="form-group">
                                    <label>Banner Right Image</label>
                                    <input type="hidden" id="secImg{{ $section->id }}" name="selected_image" value="{{ $c['image'] ?? '' }}">
                                    <div class="d-flex align-items-center mb-2" style="gap: 10px;">
                                        <img id="secPrev{{ $section->id }}" src="{{ !empty($c['image']) ? asset(ltrim($c['image'], '/')) : '' }}" alt="" class="rounded border bg-light {{ !empty($c['image']) ? '' : 'd-none' }}" style="height: 48px; width: 64px; object-fit: contain;">
                                        <button type="button" class="btn btn-xs btn-outline-danger" data-media-picker="1" data-mode="single" data-folder="banners" data-target-input="#secImg{{ $section->id }}" data-target-preview="#secPrev{{ $section->id }}">
                                            <i class="fas fa-images"></i> Choose or Upload
                                        </button>
                                    </div>
                                    <input type="file" name="image" class="form-control-file" accept="image/*">
                                </div>
                            @elseif($section->section_key === 'order_cta')
                                <div class="row">
                                    <div class="col-6 form-group"><label>CTA Text</label><input type="text" name="content[button_text]" class="form-control" value="{{ $c['button_text'] ?? 'Order Our Products Now' }}"></div>
                                    <div class="col-6 form-group"><label>CTA Link</label><input type="text" name="content[button_link]" class="form-control" value="{{ $c['button_link'] ?? '/products' }}"></div>
                                </div>
                            @elseif($section->section_key === 'benefits')
                                @php $bItems = $c['items'] ?? []; @endphp
                                <label>4 Benefit Highlights</label>
                                <div class="row">
                                    @for($i = 0; $i < 4; $i++)
                                        <div class="col-md-6 form-group">
                                            <div class="input-group">
                                                <input type="text" name="benefit_icons[]" class="form-control" style="max-width: 130px;" value="{{ $bItems[$i]['icon'] ?? 'fa-check-circle' }}" placeholder="fa-icon">
                                                <input type="text" name="benefit_titles[]" class="form-control" value="{{ $bItems[$i]['title'] ?? '' }}" placeholder="Benefit title">
                                            </div>
                                        </div>
                                    @endfor
                                </div>
                            @endif

                            <button type="submit" class="btn btn-sm btn-dark">Update Content</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection

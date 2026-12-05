@extends('layouts.admin')

@section('title', 'Arrange Products')
@section('page_title', 'Arrange Product Display Order')
@section('page_subtitle', 'Drag and drop product cards into your desired order, then click Save Arrangement to apply everywhere on the storefront.')

@section('page_actions')
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">
        <i class="fas fa-arrow-left mr-1"></i> Back to Products
    </a>
    <a href="{{ route('home') }}#home-products" target="_blank" class="btn btn-sm btn-outline-dark">
        <i class="fas fa-external-link-alt mr-1"></i> View Storefront
    </a>
@endsection

@section('content')
    <style>
        .shv-arrange-toolbar {
            position: sticky;
            top: 8px;
            z-index: 25;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            padding: 12px 16px;
            box-shadow: 0 8px 20px rgba(17, 24, 39, 0.06);
        }

        .shv-arrange-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(225px, 1fr));
            gap: 14px;
        }

        .shv-arrange-card {
            background: #FFFFFF;
            border: 1.5px solid #E5E7EB;
            border-radius: 14px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            cursor: grab;
            user-select: none;
            transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease, opacity 0.14s ease;
            position: relative;
        }

        .shv-arrange-card:hover {
            border-color: #FCA5A5;
            box-shadow: 0 8px 18px rgba(17, 24, 39, 0.08);
        }

        .shv-arrange-card.is-dragging {
            opacity: 0.28;
            border-style: dashed;
            border-color: #D91E2A;
            background: #FDF1F2;
            pointer-events: none;
        }

        .shv-drag-ghost {
            position: fixed;
            z-index: 9999;
            pointer-events: none;
            opacity: 0.94;
            box-shadow: 0 18px 38px rgba(17, 24, 39, 0.22) !important;
            border-color: #D91E2A !important;
            transform: rotate(1.5deg) scale(1.03);
            transition: none !important;
            cursor: grabbing;
        }

        .shv-arrange-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .shv-arrange-handle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #6B7280;
            font-size: 12px;
            font-weight: 700;
            cursor: grab;
            touch-action: none;
        }

        .shv-arrange-pos {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 30px;
            height: 24px;
            padding: 0 8px;
            border-radius: 999px;
            background: #FDF1F2;
            border: 1px solid #F7C2CC;
            color: #B91C1C;
            font-size: 12px;
            font-weight: 800;
        }

        .shv-arrange-thumb {
            width: 100%;
            height: 118px;
            border-radius: 10px;
            background: #F6F7F9;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .shv-arrange-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            pointer-events: none;
        }

        .shv-arrange-title {
            font-size: 13px;
            font-weight: 700;
            color: #111827;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 33.8px;
        }

        .shv-arrange-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 4px;
            margin-top: auto;
            padding-top: 6px;
            border-top: 1px solid #F3F4F6;
        }
    </style>

    <form id="shvArrangeForm" action="{{ route('admin.products.arrange.save') }}" method="POST">
        @csrf

        <div class="shv-arrange-toolbar mb-3 d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
            <div class="d-flex flex-wrap align-items-center flex-fill" style="gap: 8px; max-width: 560px;">
                <input type="text" id="shvArrangeSearch" class="form-control form-control-sm" style="max-width: 240px;" placeholder="Filter cards by name, model, SKU...">
                <select id="shvArrangeCategoryFilter" class="form-control form-control-sm" style="max-width: 210px;">
                    <option value="">All Categories ({{ $products->count() }})</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <span class="small text-muted d-none d-sm-inline" id="shvArrangeCountLabel">{{ $products->count() }} products</span>
            </div>

            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <span id="shvArrangeUnsaved" class="badge badge-warning px-2 py-1 d-none">
                    <i class="fas fa-exclamation-circle mr-1"></i> Unsaved Changes
                </span>
                <button type="button" id="shvArrangeResetBtn" class="btn btn-sm btn-light border d-none">
                    <i class="fas fa-undo mr-1"></i> Reset
                </button>
                <button type="submit" id="shvArrangeSaveBtn" class="btn btn-sm btn-shivam px-3 font-weight-bold">
                    <i class="fas fa-save mr-1"></i> Save Arrangement
                </button>
            </div>
        </div>

        @if($products->isEmpty())
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    No products available to arrange yet.
                </div>
            </div>
        @else
            <div class="shv-arrange-grid" id="shvArrangeGrid">
                @foreach($products as $idx => $product)
                    <div class="shv-arrange-card"
                         data-product-id="{{ $product->id }}"
                         data-category-id="{{ $product->category_id ?? '' }}"
                         data-search="{{ strtolower($product->name.' '.$product->sku.' '.$product->display_model_number.' '.($product->category?->name ?? '')) }}">
                        <input type="hidden" name="ordered_ids[]" value="{{ $product->id }}">

                        <div class="shv-arrange-card-top">
                            <span class="shv-arrange-handle" data-drag-handle="1" title="Drag to reorder">
                                <i class="fas fa-grip-vertical text-danger"></i>
                                <span>Drag</span>
                            </span>
                            <span class="shv-arrange-pos tabular-nums">#{{ $idx + 1 }}</span>
                        </div>

                        <div class="shv-arrange-thumb">
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
                        </div>

                        <div>
                            <span class="badge border" style="background: #FDF1F2; border-color: #F7C2CC !important; color: #B91C1C; border-radius: 999px; font-size: 10px;">
                                {{ $product->display_model_number }}
                            </span>
                            @if(!$product->is_active)
                                <span class="badge badge-secondary" style="font-size: 10px;">Hidden</span>
                            @endif
                        </div>

                        <div class="shv-arrange-title" title="{{ $product->name }}">{{ $product->name }}</div>

                        <div class="d-flex justify-content-between align-items-center small text-muted">
                            <span>{{ $product->category?->name ?? 'Uncategorized' }}</span>
                            <span class="font-weight-bold text-danger tabular-nums">₹{{ number_format((float) $product->price, 0) }}</span>
                        </div>

                        <div class="shv-arrange-actions">
                            <button type="button" class="btn btn-xs btn-light border shv-move-btn" data-move="top" title="Move to #1 (First)">
                                <i class="fas fa-angle-double-up"></i> Top
                            </button>
                            <div class="btn-group">
                                <button type="button" class="btn btn-xs btn-light border shv-move-btn" data-move="up" title="Move Earlier">
                                    <i class="fas fa-arrow-left"></i>
                                </button>
                                <button type="button" class="btn btn-xs btn-light border shv-move-btn" data-move="down" title="Move Later">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const grid = document.getElementById('shvArrangeGrid');
            const form = document.getElementById('shvArrangeForm');
            if (!grid || !form) return;

            const searchInput = document.getElementById('shvArrangeSearch');
            const categorySelect = document.getElementById('shvArrangeCategoryFilter');
            const unsavedBadge = document.getElementById('shvArrangeUnsaved');
            const resetBtn = document.getElementById('shvArrangeResetBtn');
            const countLabel = document.getElementById('shvArrangeCountLabel');

            const initialOrder = Array.from(grid.children).map(el => el.dataset.productId);
            // Unified Mouse + Touch + Pen Drag & Drop via Pointer Events
            let candidateCard = null;
            let draggedCard = null;
            let dragGhost = null;
            let activePointerId = null;
            let startX = 0;
            let startY = 0;
            let offsetX = 0;
            let offsetY = 0;

            function syncPositionsAndOrder() {
                const cards = Array.from(grid.children);
                const currentOrder = [];
                cards.forEach((card, index) => {
                    currentOrder.push(card.dataset.productId);
                    const posBadge = card.querySelector('.shv-arrange-pos');
                    if (posBadge) {
                        posBadge.textContent = '#' + (index + 1);
                    }
                    const hiddenInput = card.querySelector('input[name="ordered_ids[]"]');
                    if (hiddenInput) {
                        hiddenInput.value = card.dataset.productId;
                    }
                });

                const dirty = currentOrder.some((id, idx) => id !== initialOrder[idx]);
                unsavedBadge?.classList.toggle('d-none', !dirty);
                resetBtn?.classList.toggle('d-none', !dirty);
            }

            function applyFilter() {
                const term = (searchInput?.value || '').trim().toLowerCase();
                const catId = categorySelect?.value || '';
                let visible = 0;

                Array.from(grid.children).forEach(card => {
                    const matchTerm = !term || (card.dataset.search || '').includes(term);
                    const matchCat = !catId || card.dataset.categoryId === catId;
                    const show = matchTerm && matchCat;
                    card.classList.toggle('d-none', !show);
                    if (show) visible++;
                });

                if (countLabel) {
                    countLabel.textContent = visible + ' product' + (visible === 1 ? '' : 's') + ' shown';
                }
            }

            searchInput?.addEventListener('input', applyFilter);
            categorySelect?.addEventListener('change', applyFilter);

            resetBtn?.addEventListener('click', function () {
                const byId = {};
                Array.from(grid.children).forEach(c => { byId[c.dataset.productId] = c; });
                initialOrder.forEach(id => {
                    if (byId[id]) grid.appendChild(byId[id]);
                });
                syncPositionsAndOrder();
            });

            // Quick Up / Down / Top buttons
            grid.addEventListener('click', function (e) {
                const btn = e.target.closest('.shv-move-btn');
                if (!btn) return;
                const card = btn.closest('.shv-arrange-card');
                if (!card) return;

                const dir = btn.dataset.move;
                if (dir === 'top') {
                    grid.prepend(card);
                } else if (dir === 'up') {
                    let prev = card.previousElementSibling;
                    while (prev && prev.classList.contains('d-none')) {
                        prev = prev.previousElementSibling;
                    }
                    if (prev) grid.insertBefore(card, prev);
                } else if (dir === 'down') {
                    let next = card.nextElementSibling;
                    while (next && next.classList.contains('d-none')) {
                        next = next.nextElementSibling;
                    }
                    if (next) grid.insertBefore(next, card);
                }

                syncPositionsAndOrder();
            });

            function moveRelativeToTarget(movingCard, targetCard) {
                const cards = Array.from(grid.children);
                const movingIdx = cards.indexOf(movingCard);
                const targetIdx = cards.indexOf(targetCard);
                if (movingIdx === -1 || targetIdx === -1 || movingIdx === targetIdx) return;

                if (movingIdx < targetIdx) {
                    grid.insertBefore(movingCard, targetCard.nextElementSibling);
                } else {
                    grid.insertBefore(movingCard, targetCard);
                }
                syncPositionsAndOrder();
            }

            grid.addEventListener('pointerdown', function (e) {
                if (e.button !== 0 && e.pointerType === 'mouse') return;
                if (e.target.closest('button, a, input, select')) return;
                const card = e.target.closest('.shv-arrange-card');
                if (!card) return;

                candidateCard = card;
                activePointerId = e.pointerId;
                startX = e.clientX;
                startY = e.clientY;
                const rect = card.getBoundingClientRect();
                offsetX = e.clientX - rect.left;
                offsetY = e.clientY - rect.top;
            });

            document.addEventListener('pointermove', function (e) {
                if (!candidateCard || e.pointerId !== activePointerId) return;

                if (!draggedCard) {
                    if (Math.hypot(e.clientX - startX, e.clientY - startY) < 6) return;
                    draggedCard = candidateCard;
                    const rect = draggedCard.getBoundingClientRect();
                    dragGhost = draggedCard.cloneNode(true);
                    dragGhost.classList.add('shv-drag-ghost');
                    dragGhost.style.width = rect.width + 'px';
                    dragGhost.style.height = rect.height + 'px';
                    dragGhost.style.left = (e.clientX - offsetX) + 'px';
                    dragGhost.style.top = (e.clientY - offsetY) + 'px';
                    document.body.appendChild(dragGhost);
                    draggedCard.classList.add('is-dragging');
                }

                if (dragGhost) {
                    dragGhost.style.left = (e.clientX - offsetX) + 'px';
                    dragGhost.style.top = (e.clientY - offsetY) + 'px';
                }

                const elBelow = document.elementFromPoint(e.clientX, e.clientY);
                const target = elBelow ? elBelow.closest('.shv-arrange-card') : null;
                if (target && target !== draggedCard && !target.classList.contains('d-none')) {
                    moveRelativeToTarget(draggedCard, target);
                }
            });

            function endPointerDrag(e) {
                if (!candidateCard) return;
                if (e && activePointerId !== null && e.pointerId !== undefined && e.pointerId !== activePointerId) return;

                if (dragGhost) {
                    dragGhost.remove();
                    dragGhost = null;
                }
                if (draggedCard) {
                    draggedCard.classList.remove('is-dragging');
                    draggedCard = null;
                    syncPositionsAndOrder();
                }
                candidateCard = null;
                activePointerId = null;
            }

            document.addEventListener('pointerup', endPointerDrag);
            document.addEventListener('pointercancel', endPointerDrag);
        });
    </script>
@endpush

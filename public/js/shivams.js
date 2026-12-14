document.addEventListener('DOMContentLoaded', function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function sameOriginUrl(rawUrl) {
        if (!rawUrl) return rawUrl;
        try {
            const parsed = new URL(rawUrl, window.location.origin);
            return parsed.pathname + parsed.search;
        } catch (e) {
            return rawUrl;
        }
    }

    // Mobile Drawer
    const drawer = document.getElementById('shvMobileDrawer');
    const backdrop = document.getElementById('shvDrawerBackdrop');
    const openDrawerBtn = document.getElementById('shvOpenDrawer');
    const closeDrawerBtn = document.getElementById('shvCloseDrawer');

    function toggleDrawer(open) {
        if (!drawer || !backdrop) return;
        drawer.classList.toggle('open', open);
        backdrop.classList.toggle('open', open);
    }

    if (openDrawerBtn) openDrawerBtn.addEventListener('click', () => toggleDrawer(true));
    if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', () => toggleDrawer(false));
    if (backdrop) backdrop.addEventListener('click', () => toggleDrawer(false));

    // Mobile Search Bar Toggle
    const mobileSearchBtn = document.getElementById('shvMobileSearchToggle');
    const mobileSearchBar = document.getElementById('shvMobileSearchBar');
    if (mobileSearchBtn && mobileSearchBar) {
        mobileSearchBtn.addEventListener('click', function () {
            mobileSearchBar.classList.toggle('open');
            const input = mobileSearchBar.querySelector('input');
            if (mobileSearchBar.classList.contains('open') && input) {
                input.focus();
            }
        });
    }

    // Live Search Suggestions
    const searchInput = document.getElementById('shvDesktopSearchInput');
    const searchDropdown = document.getElementById('shvSearchDropdown');
    let searchTimer = null;

    if (searchInput && searchDropdown) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const term = searchInput.value.trim();
            if (term.length < 2) {
                searchDropdown.style.display = 'none';
                searchDropdown.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(async function () {
                try {
                    const url = sameOriginUrl(searchInput.dataset.suggestionsUrl) + '?q=' + encodeURIComponent(term);
                    const res = await fetch(url);
                    const items = await res.json();
                    if (!Array.isArray(items) || items.length === 0) {
                        searchDropdown.style.display = 'none';
                        return;
                    }
                    searchDropdown.innerHTML = items.map(item => `
                        <a href="${item.url}" class="shv-search-item">
                            <img src="${item.image}" alt="">
                            <div>
                                <div style="font-weight:700;color:#111827;">${escapeHtml(item.name)}</div>
                                <div style="font-size:11px;color:#6B7280;">Model No: ${escapeHtml(item.model_number || item.sku)}</div>
                            </div>
                        </a>
                    `).join('');
                    searchDropdown.style.display = 'block';
                } catch (e) {
                    searchDropdown.style.display = 'none';
                }
            }, 220);
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
                searchDropdown.style.display = 'none';
            }
        });
    }

    // Reusable Carousel with 5s synced dot progress bar (Homepage Hero & Collection Banner Sliders)
    function initShvSlider(sliderRoot, trackEl, slidesList, dotsList, prevBtn, nextBtn) {
        if (!trackEl || !slidesList.length) return;
        const INTERVAL_MS = 5000;
        let currentSlide = 0;
        let slideTimer = null;

        function restartDotProgress() {
            dotsList.forEach((dot, i) => {
                const active = i === currentSlide;
                dot.classList.toggle('active', active);
                dot.classList.remove('is-loading');
                if (active) {
                    void dot.offsetWidth;
                    dot.classList.add('is-loading');
                }
            });
        }

        function scheduleNextSlide() {
            clearTimeout(slideTimer);
            if (slidesList.length <= 1) return;
            slideTimer = setTimeout(() => showSlide(currentSlide + 1), INTERVAL_MS);
        }

        function showSlide(index, smooth = true) {
            currentSlide = (index + slidesList.length) % slidesList.length;
            trackEl.scrollTo({
                left: currentSlide * trackEl.clientWidth,
                behavior: smooth ? 'smooth' : 'auto',
            });
            slidesList.forEach((s, i) => s.classList.toggle('active', i === currentSlide));
            restartDotProgress();
            scheduleNextSlide();
        }

        dotsList.forEach((dot, idx) => dot.addEventListener('click', () => showSlide(idx)));
        prevBtn?.addEventListener('click', () => showSlide(currentSlide - 1));
        nextBtn?.addEventListener('click', () => showSlide(currentSlide + 1));

        let scrollSyncTimer = null;
        trackEl.addEventListener('scroll', () => {
            if (trackEl.clientWidth <= 0) return;
            clearTimeout(scrollSyncTimer);
            scrollSyncTimer = setTimeout(() => {
                const snapped = Math.round(trackEl.scrollLeft / trackEl.clientWidth);
                if (snapped !== currentSlide && snapped >= 0 && snapped < slidesList.length) {
                    currentSlide = snapped;
                    slidesList.forEach((s, i) => s.classList.toggle('active', i === currentSlide));
                    restartDotProgress();
                    scheduleNextSlide();
                }
            }, 120);
        }, { passive: true });

        if (slidesList.length > 1) {
            restartDotProgress();
            scheduleNextSlide();
        }
    }

    initShvSlider(
        document,
        document.getElementById('shvHeroTrack'),
        document.querySelectorAll('#shvHeroTrack .shv-hero-slide'),
        document.querySelectorAll('#shvHeroDots .shv-carousel-dot'),
        document.getElementById('shvHeroPrev'),
        document.getElementById('shvHeroNext')
    );

    document.querySelectorAll('[data-shv-slider]').forEach((wrap) => {
        initShvSlider(
            wrap,
            wrap.querySelector('[data-shv-slider-track]'),
            wrap.querySelectorAll('[data-shv-slider-slide]'),
            wrap.querySelectorAll('[data-shv-slider-dots] .shv-carousel-dot'),
            wrap.querySelector('[data-shv-slider-prev]'),
            wrap.querySelector('[data-shv-slider-next]')
        );
    });

    // Custom Themed Dropdowns (replaces native OS <select> menus on storefront filters)
    const customDropdowns = [];
    document.querySelectorAll('select.shv-pill-select, select.shv-acct-filter-select').forEach(function (selectEl) {
        const wrap = selectEl.closest('.shv-pill-select-wrap, .shv-acct-filter-wrap');
        if (!wrap || wrap.dataset.shvCustomReady === '1') return;
        wrap.dataset.shvCustomReady = '1';

        const isAcctFilter = selectEl.classList.contains('shv-acct-filter-select');
        const ddTitle = selectEl.dataset.ddTitle || (isAcctFilter ? 'Filter Status' : 'Choose Option');

        wrap.classList.add('shv-custom-select-shell');
        if (isAcctFilter) {
            wrap.classList.add('is-compact-filter');
        }
        selectEl.classList.add('shv-sr-only-select');
        selectEl.tabIndex = -1;

        const triggerBtn = document.createElement('button');
        triggerBtn.type = 'button';
        triggerBtn.className = 'shv-custom-dd-trigger';
        triggerBtn.setAttribute('aria-haspopup', 'listbox');
        triggerBtn.setAttribute('aria-expanded', 'false');

        const labelSpan = document.createElement('span');
        labelSpan.className = 'shv-custom-dd-label';
        const caret = document.createElement('i');
        caret.className = 'fas fa-chevron-down shv-custom-dd-caret';
        caret.setAttribute('aria-hidden', 'true');
        triggerBtn.appendChild(labelSpan);
        triggerBtn.appendChild(caret);

        const menu = document.createElement('div');
        menu.className = 'shv-custom-dd-menu';
        menu.setAttribute('role', 'listbox');
        menu.setAttribute('aria-label', ddTitle);

        const menuHead = document.createElement('div');
        menuHead.className = 'shv-custom-dd-head';
        menuHead.textContent = ddTitle;
        menu.appendChild(menuHead);

        const list = document.createElement('div');
        list.className = 'shv-custom-dd-list';
        menu.appendChild(list);

        const optionButtons = [];
        Array.from(selectEl.options).forEach(function (opt) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'shv-custom-dd-option';
            btn.setAttribute('role', 'option');
            btn.dataset.value = opt.value;

            const textEl = document.createElement('span');
            textEl.className = 'shv-custom-dd-opt-text';
            textEl.textContent = opt.textContent.trim();

            const checkEl = document.createElement('span');
            checkEl.className = 'shv-custom-dd-check';
            checkEl.innerHTML = '<i class="fas fa-check"></i>';

            btn.appendChild(textEl);
            btn.appendChild(checkEl);
            list.appendChild(btn);
            optionButtons.push(btn);

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                const changed = selectEl.value !== opt.value;
                selectEl.value = opt.value;
                syncCustomDropdown();
                closeMenu();
                if (changed) {
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });

        wrap.appendChild(triggerBtn);
        wrap.appendChild(menu);

        function syncCustomDropdown() {
            const currentOpt = selectEl.options[selectEl.selectedIndex] || selectEl.options[0];
            labelSpan.textContent = currentOpt ? currentOpt.textContent.trim() : '';
            optionButtons.forEach(function (btn) {
                const selected = btn.dataset.value === selectEl.value;
                btn.classList.toggle('is-selected', selected);
                btn.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
        }

        function openMenu() {
            customDropdowns.forEach(function (entry) {
                if (entry.wrap !== wrap) entry.close();
            });
            wrap.classList.add('is-open');
            triggerBtn.setAttribute('aria-expanded', 'true');

            // Adjust horizontal placement if menu overflows viewport edges
            menu.classList.remove('align-right', 'align-left');
            const rect = menu.getBoundingClientRect();
            if (rect.right > window.innerWidth - 10) {
                menu.classList.add('align-right');
            } else if (rect.left < 10) {
                menu.classList.add('align-left');
            }
        }

        function closeMenu() {
            wrap.classList.remove('is-open');
            triggerBtn.setAttribute('aria-expanded', 'false');
        }

        triggerBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (wrap.classList.contains('is-open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        // Wrap icon click also toggles custom dropdown cleanly
        wrap.addEventListener('click', function (e) {
            if (e.target.closest('.shv-custom-dd-menu') || e.target.closest('.shv-custom-dd-trigger')) return;
            e.preventDefault();
            if (wrap.classList.contains('is-open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        selectEl.addEventListener('change', syncCustomDropdown);
        syncCustomDropdown();
        customDropdowns.push({ wrap, close: closeMenu });
    });

    if (customDropdowns.length) {
        document.addEventListener('click', function (e) {
            customDropdowns.forEach(function (entry) {
                if (!entry.wrap.contains(e.target)) {
                    entry.close();
                }
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                customDropdowns.forEach(function (entry) {
                    entry.close();
                });
            }
        });
    }

    // Mobile Checkout Step Toggle (Step 1: Delivery Details -> Step 2: Order Items)
    const checkoutForm = document.getElementById('shvCheckoutForm');
    const step1Pane = document.getElementById('shvCheckoutStep1');
    const step2Pane = document.getElementById('shvCheckoutStep2');
    const continueCheckoutBtn = document.getElementById('shvCheckoutContinueBtn');
    const backCheckoutBtn = document.getElementById('shvCheckoutBackBtn');

    if (checkoutForm && step1Pane && step2Pane) {
        function setCheckoutStep(step) {
            checkoutForm.dataset.checkoutStep = String(step);
            step1Pane.classList.toggle('is-step-active', step === 1);
            step2Pane.classList.toggle('is-step-active', step === 2);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        continueCheckoutBtn?.addEventListener('click', function () {
            const requiredInputs = step1Pane.querySelectorAll('input[required], textarea[required], select[required]');
            for (const input of requiredInputs) {
                if (!input.checkValidity()) {
                    input.reportValidity();
                    input.focus();
                    return;
                }
            }
            setCheckoutStep(2);
        });

        backCheckoutBtn?.addEventListener('click', function () {
            setCheckoutStep(1);
        });
    }

    // SHIVAMS ALL ACCESSORIES: Instant Zero-Reload Category Filter Dropdown
    const allAccCatSelect = document.getElementById('shvAllAccCategorySelect');
    const allAccBands = document.querySelectorAll('.shv-all-acc-band');
    const allAccCountEl = document.getElementById('shvAllAccVisibleCount');

    if (allAccCatSelect && allAccBands.length) {
        allAccCatSelect.addEventListener('change', function () {
            const chosen = allAccCatSelect.value || 'all';
            let visibleCount = 0;

            allAccBands.forEach((band) => {
                const match = chosen === 'all' || band.dataset.catSlug === chosen;
                band.classList.toggle('d-none', !match);
                if (match) {
                    visibleCount += parseInt(band.dataset.catCount || '0', 10);
                }
            });

            if (allAccCountEl) {
                allAccCountEl.textContent = visibleCount;
            }

            const url = new URL(window.location.href);
            if (chosen === 'all') {
                url.searchParams.delete('category');
            } else {
                url.searchParams.set('category', chosen);
            }
            window.history.replaceState({}, '', url.pathname + url.search);
        });
    }

    // Auth Password Visibility Eye Toggle
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.dataset.togglePw;
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = 'far ' + (isHidden ? 'fa-eye' : 'fa-eye-slash');
            }
        });
    });

    // AJAX Add-to-Cart + Inline MOQ Stepper (never reloads or scrolls page to top)
    function updateCartBadges(count) {
        if (count === undefined || count === null) return;
        document.querySelectorAll('.shv-cart-badge, [data-drawer-cart-count]').forEach(b => {
            b.textContent = count;
        });
    }

    function initAjaxCartBoxes(root) {
        (root || document).querySelectorAll('[data-ajax-cart-box]').forEach(function (box) {
            if (box.dataset.cartBound === '1') return;
            box.dataset.cartBound = '1';
            const form = box.querySelector('[data-ajax-cart-form]');
        const formQtyInput = form?.querySelector('input[name="quantity"]');
        const stepper = box.querySelector('[data-card-stepper]');
        const cartStatus = box.querySelector('[data-cart-status]');
        const qtyEl = box.querySelector('[data-step-qty]');
        const decBtn = box.querySelector('[data-step="dec"]');
        const incBtn = box.querySelector('[data-step="inc"]');
        const moq = Math.max(1, parseInt(box.dataset.moq || '1', 10));

        function clampQty(val) {
            const parsed = parseInt(val, 10);
            if (Number.isNaN(parsed)) return moq;
            return Math.max(moq, Math.min(10000, parsed));
        }

        function getStepperQty() {
            const raw = qtyEl && 'value' in qtyEl ? qtyEl.value : qtyEl?.textContent;
            return clampQty(raw || moq);
        }

        function syncStepper(qty) {
            const safeQty = clampQty(qty);
            if (qtyEl) {
                if ('value' in qtyEl) {
                    qtyEl.value = safeQty;
                } else {
                    qtyEl.textContent = safeQty;
                }
            }
            if (decBtn) {
                decBtn.disabled = false;
                const isAtMoq = safeQty <= moq;
                decBtn.title = isAtMoq ? ('Remove from cart (Min ' + moq + ')') : 'Decrease quantity';
                const icon = decBtn.querySelector('i');
                if (icon) {
                    icon.className = 'fas ' + (isAtMoq ? 'fa-trash-alt' : 'fa-minus');
                }
            }
        }

        async function removeFromCart() {
            const removeUrl = box.dataset.removeUrl;
            if (!removeUrl) return;

            if (decBtn) decBtn.disabled = true;
            try {
                const body = new FormData();
                body.append('_method', 'DELETE');

                const res = await fetch(sameOriginUrl(removeUrl), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: body,
                });

                if (res.ok) {
                    const data = await res.json();
                    box.dataset.updateUrl = '';
                    box.dataset.removeUrl = '';
                    if (formQtyInput) formQtyInput.value = moq;
                    if (stepper) stepper.classList.add('d-none');
                    if (cartStatus) cartStatus.classList.add('d-none');
                    form?.classList.remove('d-none');
                    updateCartBadges(data.cart_count ?? 0);
                }
            } catch (err) {
                // Keep UI reactive cleanly
            } finally {
                if (decBtn) decBtn.disabled = false;
            }
        }

        if (formQtyInput) {
            formQtyInput.addEventListener('change', function () {
                formQtyInput.value = clampQty(formQtyInput.value);
            });
        }

        if (form) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (formQtyInput) {
                    formQtyInput.value = clampQty(formQtyInput.value);
                }
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const res = await fetch(sameOriginUrl(form.getAttribute('action') || form.action), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                        },
                        body: new FormData(form),
                    });

                    const isJson = (res.headers.get('content-type') || '').includes('application/json');
                    if (!res.ok || !isJson) {
                        form.submit();
                        return;
                    }

                    const data = await res.json();
                    if (data.update_url) {
                        box.dataset.updateUrl = data.update_url;
                    }
                    if (data.remove_url) {
                        box.dataset.removeUrl = data.remove_url;
                    }
                    syncStepper(data.quantity || moq);
                    form.classList.add('d-none');
                    if (stepper) stepper.classList.remove('d-none');
                    if (cartStatus) cartStatus.classList.remove('d-none');
                    updateCartBadges(data.cart_count);
                } catch (err) {
                    form.submit();
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        async function updateInlineQty(nextQty) {
            const updateUrl = box.dataset.updateUrl;
            const target = Math.max(moq, Math.min(10000, parseInt(nextQty || moq, 10)));
            syncStepper(target);
            if (!updateUrl) return;

            try {
                const body = new FormData();
                body.append('_method', 'PATCH');
                body.append('quantity', String(target));

                const res = await fetch(sameOriginUrl(updateUrl), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: body,
                });

                if (res.ok) {
                    const data = await res.json();
                    syncStepper(data.quantity || target);
                    updateCartBadges(data.cart_count);
                }
            } catch (err) {
                // Keep UI reactive cleanly
            }
        }

        incBtn?.addEventListener('click', function () {
            updateInlineQty(getStepperQty() + 1);
        });

        decBtn?.addEventListener('click', function () {
            const current = getStepperQty();
            if (current <= moq) {
                removeFromCart();
                return;
            }
            updateInlineQty(current - 1);
        });

        if (qtyEl && 'value' in qtyEl) {
            qtyEl.addEventListener('change', function () {
                const raw = parseInt(qtyEl.value || '0', 10);
                if (!Number.isNaN(raw) && raw < moq) {
                    removeFromCart();
                    return;
                }
                updateInlineQty(clampQty(qtyEl.value));
            });
        }
        });
    }

    window.initShvAjaxCart = initAjaxCartBoxes;
    initAjaxCartBoxes(document);

    // Collapsible One-Line Partner With Shivam's Form
    const partnerToggle = document.getElementById('shvPartnerToggle');
    const partnerCard = partnerToggle?.closest('.shv-partner-card');
    if (partnerToggle && partnerCard) {
        partnerToggle.addEventListener('click', function () {
            const open = partnerCard.classList.toggle('is-open');
            partnerToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // KDM-Style 5/2-Card Reels Carousel & Inline MP4 Autoplay
    const reelsTrack = document.getElementById('shvReelsTrack');
    const reelPrev = document.getElementById('shvReelPrev');
    const reelNext = document.getElementById('shvReelNext');
    if (reelsTrack) {
        reelsTrack.querySelectorAll('video').forEach(v => {
            v.muted = true;
            v.play().catch(() => {});
        });

        function slideReels(direction) {
            const firstCard = reelsTrack.querySelector('.shv-reel-card');
            const step = firstCard ? Math.round(firstCard.getBoundingClientRect().width + 8) : 260;
            const maxScroll = Math.max(0, reelsTrack.scrollWidth - reelsTrack.clientWidth);
            if (maxScroll <= 6) return;

            if (direction > 0) {
                if (reelsTrack.scrollLeft + 16 >= maxScroll) {
                    reelsTrack.scrollTo({ left: 0, behavior: 'smooth' });
                } else {
                    const nextLeft = Math.min(maxScroll, reelsTrack.scrollLeft + step);
                    reelsTrack.scrollTo({ left: nextLeft, behavior: 'smooth' });
                }
            } else {
                if (reelsTrack.scrollLeft <= 16) {
                    reelsTrack.scrollTo({ left: maxScroll, behavior: 'smooth' });
                } else {
                    const prevLeft = Math.max(0, reelsTrack.scrollLeft - step);
                    reelsTrack.scrollTo({ left: prevLeft, behavior: 'smooth' });
                }
            }
        }

        reelNext?.addEventListener('click', () => slideReels(1));
        reelPrev?.addEventListener('click', () => slideReels(-1));

        let reelPaused = false;
        let reelResumeTimer = null;
        const pauseBriefly = () => {
            reelPaused = true;
            clearTimeout(reelResumeTimer);
            reelResumeTimer = setTimeout(() => { reelPaused = false; }, 3500);
        };

        reelsTrack.addEventListener('mouseenter', () => { reelPaused = true; });
        reelsTrack.addEventListener('mouseleave', () => { reelPaused = false; });
        reelsTrack.addEventListener('touchstart', () => { reelPaused = true; }, { passive: true });
        reelsTrack.addEventListener('touchend', pauseBriefly, { passive: true });
        reelsTrack.addEventListener('touchcancel', pauseBriefly, { passive: true });

        setInterval(function () {
            if (!reelPaused) {
                slideReels(1);
            }
        }, 3500);
    }

    const reelCards = document.querySelectorAll('[data-reel-trigger]');
    const reelModal = document.getElementById('shvReelModal');
    const reelBody = document.getElementById('shvReelModalBody');
    const reelTitle = document.getElementById('shvReelModalTitle');
    const reelCaption = document.getElementById('shvReelModalCaption');
    const reelExternalLink = document.getElementById('shvReelExternalLink');

    reelCards.forEach(card => {
        card.addEventListener('click', function () {
            const type = card.dataset.videoType;
            let source = card.dataset.videoSource || '';
            const originalUrl = card.dataset.videoOriginal;
            const title = card.dataset.reelTitle || '';
            const caption = card.dataset.reelCaption || '';

            if (type === 'youtube' && source && !source.includes('autoplay=')) {
                source += (source.includes('?') ? '&' : '?') + 'autoplay=1';
            }

            if (reelTitle) reelTitle.textContent = title;
            if (reelCaption) reelCaption.textContent = caption;
            if (reelExternalLink) {
                if (originalUrl) {
                    reelExternalLink.href = originalUrl;
                    reelExternalLink.style.display = 'inline-flex';
                } else {
                    reelExternalLink.style.display = 'none';
                }
            }

            if (reelBody) {
                if (type === 'upload' || type === 'mp4_url') {
                    reelBody.innerHTML = `<video src="${source}" controls autoplay playsinline style="width:100%;max-height:70vh;border-radius:12px;background:#000;"></video>`;
                } else if (source && (type === 'youtube' || type === 'instagram')) {
                    reelBody.innerHTML = `<iframe src="${source}" style="width:100%;height:460px;border:0;border-radius:12px;" allow="autoplay; encrypted-media" allowfullscreen></iframe>`;
                } else {
                    reelBody.innerHTML = `<div class="p-4 text-center text-white">Open video link below to view this reel.</div>`;
                }
            }

            if (reelModal && window.jQuery) {
                window.jQuery(reelModal).modal('show');
            }
        });
    });

    if (reelModal && window.jQuery) {
        window.jQuery(reelModal).on('hidden.bs.modal', function () {
            if (reelBody) reelBody.innerHTML = '';
        });
    }

    // Category Hexagon Continuous Infinite Loop
    const categoryTrack = document.getElementById('shvCategoryLoopTrack');
    if (categoryTrack && categoryTrack.children.length > 1) {
        const scrollSpeed = Math.max(0, parseFloat(categoryTrack.dataset.scrollSpeed ?? '22') || 0);
        if (scrollSpeed > 0) {
            const originals = Array.from(categoryTrack.children);
            const firstOriginal = originals[0];

            originals.forEach((card) => {
                const clone = card.cloneNode(true);
                clone.setAttribute('aria-hidden', 'true');
                clone.tabIndex = -1;
                categoryTrack.appendChild(clone);
            });

            const firstClone = categoryTrack.children[originals.length];
            const measureCycleWidth = () => {
                if (!firstClone || !firstOriginal) return 0;
                return Math.max(0, firstClone.offsetLeft - firstOriginal.offsetLeft);
            };

            let cycleWidth = measureCycleWidth();
            let guard = 0;
            while (cycleWidth > 0 && categoryTrack.scrollWidth < categoryTrack.clientWidth + cycleWidth + 40 && guard < 4) {
                originals.forEach((card) => {
                    const extra = card.cloneNode(true);
                    extra.setAttribute('aria-hidden', 'true');
                    extra.tabIndex = -1;
                    categoryTrack.appendChild(extra);
                });
                guard++;
            }

            let virtualX = categoryTrack.scrollLeft;
            let paused = false;
            let resumeTimer = null;
            let lastTs = null;

            const pauseLoop = () => {
                paused = true;
                clearTimeout(resumeTimer);
            };

            const scheduleResume = (delayMs = 800) => {
                clearTimeout(resumeTimer);
                resumeTimer = setTimeout(() => {
                    virtualX = categoryTrack.scrollLeft;
                    lastTs = null;
                    paused = false;
                }, delayMs);
            };

            categoryTrack.addEventListener('mouseenter', pauseLoop);
            categoryTrack.addEventListener('mouseleave', () => scheduleResume(200));
            categoryTrack.addEventListener('touchstart', pauseLoop, { passive: true });
            categoryTrack.addEventListener('touchend', () => scheduleResume(900), { passive: true });
            categoryTrack.addEventListener('touchcancel', () => scheduleResume(900), { passive: true });
            categoryTrack.addEventListener('wheel', () => {
                pauseLoop();
                scheduleResume(1000);
            }, { passive: true });

            window.addEventListener('resize', () => {
                cycleWidth = measureCycleWidth();
            });

            const tick = (ts) => {
                if (lastTs === null) lastTs = ts;
                const dt = Math.min(64, ts - lastTs);
                lastTs = ts;

                if (!paused && cycleWidth > 0) {
                    virtualX += (scrollSpeed * dt) / 1000;
                    if (virtualX >= cycleWidth) {
                        virtualX -= cycleWidth;
                    }
                    categoryTrack.scrollLeft = virtualX;
                }
                requestAnimationFrame(tick);
            };

            requestAnimationFrame(tick);
        }
    }

    // Live Storefront Visitor Heartbeat & Active Time Tracking
    const visitorPingUrl = document.querySelector('meta[name="visitor-ping-url"]')?.content || '';
    const analyticsViewId = document.querySelector('meta[name="analytics-view-id"]')?.content || '';
    if (visitorPingUrl) {
        let lastPingTick = Date.now();

        const collectDeltaSeconds = () => {
            const nowTick = Date.now();
            const delta = Math.max(0, Math.min(120, Math.round((nowTick - lastPingTick) / 1000)));
            lastPingTick = nowTick;
            return delta;
        };

        const sendVisitorPing = (extra = {}, useBeacon = false) => {
            const payload = new FormData();
            payload.append('_token', csrf);
            if (analyticsViewId) payload.append('view_id', analyticsViewId);
            payload.append('delta_seconds', String(extra.delta_seconds ?? collectDeltaSeconds()));
            if (extra.category_slug) payload.append('category_slug', extra.category_slug);

            if (useBeacon && navigator.sendBeacon) {
                navigator.sendBeacon(visitorPingUrl, payload);
                return;
            }

            fetch(visitorPingUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: payload,
                keepalive: true,
            }).catch(() => {});
        };

        window.shvTrackCategoryFilter = function (slug) {
            if (!slug || slug === 'all') return;
            sendVisitorPing({ category_slug: slug, delta_seconds: 0 }, false);
        };

        // Initial geo enrichment ping (0s delta)
        sendVisitorPing({ delta_seconds: 0 }, false);
        setInterval(function () {
            if (document.visibilityState && document.visibilityState !== 'visible') {
                lastPingTick = Date.now();
                return;
            }
            sendVisitorPing({}, false);
        }, 35000);

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') {
                sendVisitorPing({}, true);
            } else {
                lastPingTick = Date.now();
            }
        });
        window.addEventListener('pagehide', function () {
            sendVisitorPing({}, true);
        });
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
});

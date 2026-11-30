document.addEventListener('DOMContentLoaded', function () {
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
                    const url = searchInput.dataset.suggestionsUrl + '?q=' + encodeURIComponent(term);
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
                                <div style="font-size:11px;color:#6B7280;">SKU: ${escapeHtml(item.sku)}</div>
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

    // Hero Carousel
    const slides = document.querySelectorAll('.shv-hero-slide');
    const dots = document.querySelectorAll('.shv-carousel-dot');
    let currentSlide = 0;

    function showSlide(index) {
        if (slides.length === 0) return;
        currentSlide = (index + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('active', i === currentSlide));
        dots.forEach((d, i) => d.classList.toggle('active', i === currentSlide));
    }

    dots.forEach((dot, idx) => {
        dot.addEventListener('click', () => showSlide(idx));
    });

    if (slides.length > 1) {
        setInterval(() => showSlide(currentSlide + 1), 6000);
    }

    // Reels Modal Player
    const reelCards = document.querySelectorAll('[data-reel-trigger]');
    const reelModal = document.getElementById('shvReelModal');
    const reelBody = document.getElementById('shvReelModalBody');
    const reelTitle = document.getElementById('shvReelModalTitle');
    const reelCaption = document.getElementById('shvReelModalCaption');
    const reelExternalLink = document.getElementById('shvReelExternalLink');

    reelCards.forEach(card => {
        card.addEventListener('click', function () {
            const type = card.dataset.videoType;
            const source = card.dataset.videoSource;
            const originalUrl = card.dataset.videoOriginal;
            const title = card.dataset.reelTitle || '';
            const caption = card.dataset.reelCaption || '';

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

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
});

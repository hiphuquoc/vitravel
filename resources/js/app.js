import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

Alpine.plugin(collapse);

/**
 * Carousel dựa trên scroll-snap: prev/next cuộn theo bề rộng viewport của track.
 */
Alpine.data('carousel', () => ({
    canPrev: false,
    canNext: true,
    init() {
        this.$nextTick(() => this.update());
        this.$refs.track.addEventListener('scroll', () => this.update(), { passive: true });
    },
    update() {
        const t = this.$refs.track;
        this.canPrev = t.scrollLeft > 8;
        this.canNext = t.scrollLeft + t.clientWidth < t.scrollWidth - 8;
    },
    go(dir) {
        const t = this.$refs.track;
        t.scrollBy({ left: dir * t.clientWidth * 0.9, behavior: 'smooth' });
    },
}));

/**
 * Anchor tabs sticky (Tour Detail) + highlight mục đang xem.
 */
Alpine.data('scrollSpy', (ids = []) => ({
    active: ids[0] ?? null,
    init() {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((e) => {
                    if (e.isIntersecting) this.active = e.target.id;
                });
            },
            { rootMargin: '-30% 0px -60% 0px' }
        );
        ids.forEach((id) => {
            const el = document.getElementById(id);
            if (el) observer.observe(el);
        });
    },
}));

/**
 * Mục lục bài blog — clean: scroll-spy + FAB/drawer.
 * Nhận ids[] (cũ) hoặc { ids, labels, count }.
 */
Alpine.data('articleToc', (input = []) => {
    const config = Array.isArray(input) ? { ids: input } : (input || {});
    const ids = Array.isArray(config.ids) ? config.ids : [];
    const seedLabels = config.labels && typeof config.labels === 'object' ? config.labels : {};

    return {
        ids,
        labels: { ...seedLabels },
        active: ids[0] ?? null,
        open: true,
        drawer: false,
        fabVisible: false,
        _spy: null,
        _fabIo: null,

        get activeLabel() {
            return this.labels[this.active] || '';
        },

        headerOffset() {
            const header = document.querySelector('.site-header, header');
            const h = header ? header.getBoundingClientRect().height : 72;

            return Math.round(h + 16);
        },

        init() {
            const mobile = window.matchMedia('(max-width: 767px)').matches;
            this.open = ! mobile;

            this.ids.forEach((id) => {
                const el = document.getElementById(id);
                if (! el) return;
                if (! this.labels[id]) {
                    this.labels[id] = (el.textContent || '').trim();
                }
            });

            this.bindScrollSpy();
            this.bindFabObserver();
            this.$watch('active', () => this.scrollActiveIntoDrawer());
            this.$watch('drawer', (open) => {
                if (open) this.$nextTick(() => this.scrollActiveIntoDrawer());
            });
        },

        destroy() {
            this._spy?.disconnect();
            this._fabIo?.disconnect();
            document.body.classList.remove('is-toc-drawer-open');
        },

        bindScrollSpy() {
            if (! ('IntersectionObserver' in window) || this.ids.length === 0) return;

            const visible = new Map();
            this._spy = new IntersectionObserver(
                (entries) => {
                    entries.forEach((e) => {
                        if (e.isIntersecting) {
                            visible.set(e.target.id, e.boundingClientRect.top);
                        } else {
                            visible.delete(e.target.id);
                        }
                    });
                    if (visible.size === 0) return;
                    let bestId = this.active;
                    let bestDist = Infinity;
                    visible.forEach((top, id) => {
                        const dist = Math.abs(top - 120);
                        if (dist < bestDist) {
                            bestDist = dist;
                            bestId = id;
                        }
                    });
                    if (bestId) this.active = bestId;
                },
                { rootMargin: '-18% 0px -62% 0px', threshold: [0, 0.25, 1] },
            );

            this.ids.forEach((id) => {
                const el = document.getElementById(id);
                if (el) this._spy.observe(el);
            });
        },

        bindFabObserver() {
            this.$nextTick(() => {
                const toc = this.$refs.tocInline;
                if (! toc || ! ('IntersectionObserver' in window)) return;
                this._fabIo = new IntersectionObserver(
                    ([entry]) => {
                        this.fabVisible = ! entry.isIntersecting;
                    },
                    { root: null, threshold: 0, rootMargin: '-72px 0px 0px 0px' },
                );
                this._fabIo.observe(toc);
            });
        },

        toggleOpen() {
            this.open = ! this.open;
        },

        goTo(id) {
            const el = document.getElementById(id);
            if (! el) return;
            this.active = id;
            const top = window.scrollY + el.getBoundingClientRect().top - this.headerOffset();
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            this.closeDrawer();
            if (window.matchMedia('(max-width: 767px)').matches) {
                this.open = false;
            }
            history.replaceState(null, '', `#${id}`);
        },

        scrollActiveIntoDrawer() {
            if (! this.drawer || ! this.active) return;
            const root = this.$refs.drawerList;
            if (! root) return;
            const link = root.querySelector(`[data-toc-id="${CSS.escape(this.active)}"]`);
            if (! link) return;
            const linkTop = link.offsetTop;
            const mid = root.clientHeight / 2;
            root.scrollTo({ top: Math.max(0, linkTop - mid + link.offsetHeight / 2), behavior: 'smooth' });
        },

        openDrawer() {
            this.drawer = true;
            document.body.classList.add('is-toc-drawer-open');
            this.$nextTick(() => {
                this.$root.querySelector('.article-toc-drawer__close')?.focus();
                this.scrollActiveIntoDrawer();
            });
        },

        closeDrawer() {
            if (! this.drawer) return;
            this.drawer = false;
            document.body.classList.remove('is-toc-drawer-open');
        },
    };
});

/**
 * Stepper số khách (Customize Tour).
 */
Alpine.data('stepper', (initial = 0, min = 0, max = 30) => ({
    value: initial,
    dec() {
        this.value = Math.max(min, this.value - 1);
    },
    inc() {
        this.value = Math.min(max, this.value + 1);
    },
}));

/**
 * Custom select form — pattern adminCustomSelect (liendoan), single + search.
 * opts: { name?, value, label, options: [{value,label}], placeholder?, searchable?, required? }
 */
Alpine.data('formSelect', (opts = {}) => ({
    open: false,
    name: opts.name ?? '',
    value: opts.value ?? '',
    label: opts.label ?? '',
    placeholder: opts.placeholder ?? '- Lựa chọn -',
    options: Array.isArray(opts.options) ? opts.options : [],
    searchable: opts.searchable !== false,
    required: Boolean(opts.required),
    query: '',
    highlight: -1,
    filtered: [],

    init() {
        this.filtered = this.options.slice();
        if (! this.name) {
            this.name = this.$refs.hidden?.name || '';
        }
        this.syncValidity();
        this.$watch('value', () => this.syncValidity());
    },

    get hasValue() {
        return this.options.some((o) => String(o.value) === String(this.value));
    },

    get displayLabel() {
        if (this.hasValue && this.label) return this.label;
        if (this.label && this.label !== this.placeholder) return this.label;
        return this.placeholder;
    },

    syncValidity() {
        const el = this.$refs.hidden;
        if (! el || ! this.required) return;
        if (this.value === null || this.value === undefined || String(this.value) === '') {
            el.setCustomValidity('Vui lòng chọn một mục');
        } else {
            el.setCustomValidity('');
        }
    },

    toggle() {
        if (this.open) this.close();
        else this.openList();
    },

    onDisplayClick(e) {
        if (e.target.closest('.vt-select__dropdown')) return;
        this.toggle();
    },

    openList() {
        this.open = true;
        this.query = '';
        this.filtered = this.options.slice();
        const idx = this.filtered.findIndex((o) => String(o.value) === String(this.value));
        this.highlight = idx >= 0 ? idx : 0;
        this.$nextTick(() => {
            if (this.searchable) this.$refs.search?.focus();
        });
    },

    close() {
        this.open = false;
        this.query = '';
        this.filtered = this.options.slice();
        this.highlight = -1;
    },

    onSearch() {
        const q = (this.query || '').trim().toLowerCase();
        this.filtered = ! q
            ? this.options.slice()
            : this.options.filter((o) => String(o.label).toLowerCase().includes(q));
        this.highlight = this.filtered.length ? 0 : -1;
    },

    move(dir) {
        if (! this.open) {
            this.openList();
            return;
        }
        if (! this.filtered.length) return;
        const len = this.filtered.length;
        this.highlight = (this.highlight + dir + len) % len;
        this.$nextTick(() => {
            const opts = this.$root.querySelectorAll('.vt-select__option');
            opts[this.highlight]?.scrollIntoView({ block: 'nearest' });
        });
    },

    chooseHighlighted() {
        if (this.highlight < 0 || ! this.filtered[this.highlight]) return;
        this.select(this.filtered[this.highlight]);
    },

    select(opt) {
        this.value = String(opt?.value ?? '');
        this.label = String(opt?.label ?? '');
        this.close();
        const fieldName = this.name || this.$refs.hidden?.name || '';
        this.$dispatch('vt-select-change', {
            name: fieldName,
            value: this.value,
            label: this.label,
        });
    },
}));

/**
 * Hero slider trang chủ — first slide paint ngay (CSS bg), slide sau tải trì hoãn.
 */
Alpine.data('heroSlider', (total = 1) => ({
    active: 0,
    total: Math.max(1, Number(total) || 1),
    timer: null,
    loaded: {},

    init() {
        this.loaded[0] = true;
        this.applyBg(0);
        this.startAutoplay();
        const prefetch = () => {
            for (let i = 1; i < this.total; i += 1) this.ensureLoaded(i);
        };
        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(prefetch, { timeout: 2800 });
        } else {
            setTimeout(prefetch, 1800);
        }
    },

    startAutoplay() {
        if (this.total <= 1) return;
        this.stopAutoplay();
        this.timer = setInterval(() => this.goNext(), 6000);
    },

    stopAutoplay() {
        clearInterval(this.timer);
        this.timer = null;
    },

    goTo(i) {
        const next = ((i % this.total) + this.total) % this.total;
        this.ensureLoaded(next);
        this.active = next;
        this.stopAutoplay();
        this.startAutoplay();
    },

    goPrev() {
        this.goTo(this.active - 1);
    },

    goNext() {
        this.goTo(this.active + 1);
    },

    ensureLoaded(i) {
        if (this.loaded[i]) return;
        this.applyBg(i);
        this.loaded[i] = true;
    },

    applyBg(i) {
        const el = this.$root.querySelector(`[data-hero-slide="${i}"]`);
        if (! el) return;
        const media = el.querySelector('.hero-slide__media');
        if (! media || media.dataset.bgReady === '1') return;
        const desktop = media.getAttribute('data-bg') || '';
        const mobile = media.getAttribute('data-bg-mobile') || '';
        if (! desktop && ! mobile) return;
        if (desktop) media.style.setProperty('--hero-bg', `url("${desktop}")`);
        if (mobile) media.style.setProperty('--hero-bg-mobile', `url("${mobile}")`);
        media.classList.add('hero-slide__media--ready');
        media.dataset.bgReady = '1';
        // Warm decode without blocking LCP of slide 0
        if (i > 0 && desktop && typeof window.Image === 'function') {
            const img = new Image();
            img.decoding = 'async';
            img.src = desktop;
        }
    },
}));

/**
 * Form demo: chặn submit, hiển thị confirmation inline (chưa nối API).
 */
Alpine.data('demoForm', () => ({
    sent: false,
    submit() {
        this.sent = true;
        this.$nextTick(() => this.$root.querySelector('[data-confirm]')?.scrollIntoView({ block: 'center', behavior: 'smooth' }));
    },
}));

/**
 * Lightbox xem full media (video / ảnh) — dùng chung home showcase + trang thư viện.
 * Hỗ trợ lazy-load gallery chi tiết qua fetch (cùng pattern IntersectionObserver với listing).
 */
const mediaLightboxFactory = (input = []) => {
    const config = Array.isArray(input) ? { items: input } : (input || {});
    const seedItems = config.items ?? [];

    return {
        items: seedItems,
        galleryTotal: config.total ?? seedItems.length,
        fetchUrl: config.fetchUrl ?? null,
        entity: config.entity ?? null,
        entityId: config.entityId ?? null,
        fetchOffset: config.fetchOffset ?? seedItems.length,
        batchSize: config.batchSize ?? 24,
        prefetchMargin: config.prefetchMargin ?? 900,
        viewerPrefetchAhead: config.viewerPrefetchAhead ?? 8,
        hasMore: Boolean(config.hasMore),
        loadingMore: false,
        _isFetching: false,
        _galleryObserver: null,
        _galleryScrollHandler: null,
        playlist: [],
        drawerOpen: false,
        viewerActive: null,
        active: null,
        init() {
            if (! this.fetchUrl || ! this.hasMore) {
                return;
            }

            this.$watch('drawerOpen', (open) => {
                if (open) {
                    this.$nextTick(() => this.enableGalleryScrollLoad());
                } else {
                    this.disableGalleryScrollLoad();
                }
            });

            this.$watch('viewerActive', (idx) => {
                if (idx !== null && idx !== undefined) {
                    this.maybePrefetchFromViewer(idx);
                }
            });
        },
        get activeItem() {
            return this.viewerActive === null ? null : this.items[this.viewerActive] ?? null;
        },
        get activeLabel() {
            if (this.viewerActive === null || ! this.items.length) return '';
            const n = String(this.viewerActive + 1).padStart(2, '0');
            const total = String(this.galleryTotal || this.items.length).padStart(2, '0');

            return `${n} / ${total}`;
        },
        get visibleThumbnails() {
            if (! this.items.length) return [];
            const total = this.items.length;
            const current = this.viewerActive ?? 0;
            const windowSize = 13;
            const half = Math.floor(windowSize / 2);

            let start = Math.max(0, current - half);
            let end = Math.min(total, start + windowSize);
            if (end - start < windowSize) {
                start = Math.max(0, end - windowSize);
            }

            const result = [];
            for (let i = start; i < end; i++) {
                result.push({
                    index: i,
                    item: this.items[i],
                    isActive: i === current,
                });
            }

            return result;
        },
        galleryPrefetchRootMargin() {
            const px = Math.max(400, Number(this.prefetchMargin) || 900);

            return `${px}px 0px ${Math.round(px * 0.65)}px 0px`;
        },
        buildGalleryFetchUrl() {
            const url = new URL(this.fetchUrl, window.location.origin);
            if (this.entity) url.searchParams.set('entity', this.entity);
            if (this.entityId) url.searchParams.set('id', String(this.entityId));
            url.searchParams.set('offset', String(this.fetchOffset));
            url.searchParams.set('limit', String(this.batchSize));
            url.searchParams.set('is_append', '1');

            return url;
        },
        normalizeGalleryKey(item) {
            const raw = item?.full || item?.src || '';

            return String(raw).replace(/-(thumb|card|sm|md|lg|xl)(\.[a-z0-9]+)$/i, '$2');
        },
        appendGalleryItems(batch) {
            if (! Array.isArray(batch) || batch.length === 0) return;
            const seen = new Set(this.items.map((item) => this.normalizeGalleryKey(item)));
            batch.forEach((item) => {
                const key = this.normalizeGalleryKey(item);
                if (! key || seen.has(key)) return;
                seen.add(key);
                this.items.push(item);
            });
        },
        enableGalleryScrollLoad() {
            this.disableGalleryScrollLoad();
            const root = this.$refs.drawerScroll;
            const sentinel = this.$refs.gallerySentinel;
            if (! root || ! sentinel) return;

            const trigger = () => {
                if (this.canLoadMoreGallery()) {
                    this.loadNextGalleryBatch('SCROLL');
                }
            };

            if ('IntersectionObserver' in window) {
                this._galleryObserver = new IntersectionObserver((entries) => {
                    if (entries[0]?.isIntersecting) {
                        trigger();
                    }
                }, {
                    root,
                    rootMargin: this.galleryPrefetchRootMargin(),
                    threshold: 0,
                });
                this._galleryObserver.observe(sentinel);
            } else {
                this._galleryScrollHandler = () => {
                    const remaining = root.scrollHeight - (root.scrollTop + root.clientHeight);
                    if (remaining < 900) {
                        trigger();
                    }
                };
                root.addEventListener('scroll', this._galleryScrollHandler, { passive: true });
            }
        },
        disableGalleryScrollLoad() {
            if (this._galleryObserver) {
                this._galleryObserver.disconnect();
                this._galleryObserver = null;
            }
            const root = this.$refs.drawerScroll;
            if (root && this._galleryScrollHandler) {
                root.removeEventListener('scroll', this._galleryScrollHandler);
            }
            this._galleryScrollHandler = null;
        },
        canLoadMoreGallery() {
            return Boolean(this.fetchUrl) && this.hasMore && ! this._isFetching;
        },
        maybePrefetchFromViewer(idx) {
            if (! this.canLoadMoreGallery()) return;
            const remaining = this.items.length - 1 - Number(idx);
            if (remaining <= this.viewerPrefetchAhead) {
                this.loadNextGalleryBatch('VIEWER');
            }
        },
        async loadNextGalleryBatch(origin = 'SCROLL') {
            if (! this.canLoadMoreGallery()) return;

            this._isFetching = true;
            this.loadingMore = true;

            try {
                const res = await fetch(this.buildGalleryFetchUrl().toString(), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (! res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();

                this.appendGalleryItems(data.items ?? []);
                this.fetchOffset = data.next_offset ?? (this.fetchOffset + (data.items?.length ?? 0));
                this.galleryTotal = data.total ?? this.galleryTotal;
                this.hasMore = Boolean(data.has_more);

                await this.$nextTick();
                if (origin === 'VIEWER' && this.viewerActive !== null) {
                    this.maybePrefetchFromViewer(this.viewerActive);
                }
            } catch (err) {
                console.warn('[mediaLightbox] gallery fetch failed', err);
            } finally {
                this._isFetching = false;
                this.loadingMore = false;
            }
        },
        open(index = 0) {
            this.drawerOpen = true;
            this.viewerActive = null;
            this.active = null;
            document.body.classList.add('stay-room-lock');
            if (this.canLoadMoreGallery()) {
                this.$nextTick(() => this.enableGalleryScrollLoad());
            }
        },
        close() {
            this.drawerOpen = false;
            this.viewerActive = null;
            this.active = null;
            this.disableGalleryScrollLoad();
            document.body.classList.remove('stay-room-lock');
        },
        preloadViewerNeighbors(idx) {
            const indexes = [idx - 1, idx + 1, idx + 2];
            indexes.forEach((i) => {
                if (i < 0 || i >= this.items.length) return;
                const src = this.items[i]?.full || this.items[i]?.src;
                if (! src) return;
                const img = new Image();
                img.decoding = 'async';
                img.src = src;
            });
        },
        openViewer(index) {
            this.viewerActive = Number.isInteger(index) ? index : 0;
            this.active = this.viewerActive;
            this.preloadViewerNeighbors(this.viewerActive);
            this.maybePrefetchFromViewer(this.viewerActive);
        },
        closeViewer() {
            this.viewerActive = null;
            this.active = null;
        },
        selectViewer(idx) {
            this.viewerActive = idx;
            this.active = idx;
            this.preloadViewerNeighbors(idx);
            this.maybePrefetchFromViewer(idx);
        },
        prev() {
            if (! this.items.length) return;
            this.viewerActive = (this.viewerActive - 1 + this.items.length) % this.items.length;
            this.active = this.viewerActive;
            this.preloadViewerNeighbors(this.viewerActive);
            this.maybePrefetchFromViewer(this.viewerActive);
        },
        next() {
            if (! this.items.length) return;
            const atEnd = this.viewerActive >= this.items.length - 1;
            if (atEnd && this.canLoadMoreGallery()) {
                this.loadNextGalleryBatch('VIEWER').then(() => {
                    if (this.viewerActive < this.items.length - 1) {
                        this.viewerActive += 1;
                        this.active = this.viewerActive;
                        this.preloadViewerNeighbors(this.viewerActive);
                        this.maybePrefetchFromViewer(this.viewerActive);
                    }
                });

                return;
            }
            this.viewerActive = (this.viewerActive + 1) % this.items.length;
            this.active = this.viewerActive;
            this.preloadViewerNeighbors(this.viewerActive);
            this.maybePrefetchFromViewer(this.viewerActive);
        },
    };
};

Alpine.data('mediaLightbox', mediaLightboxFactory);
Alpine.data('videoGallery', mediaLightboxFactory);

/**
 * Điểm đến yêu thích — reveal khi section vào viewport.
 */
Alpine.data('destShowcase', () => ({
    inview: false,
    init() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.inview = true;
            return;
        }
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((e) => {
                    if (e.isIntersecting) {
                        this.inview = true;
                        observer.disconnect();
                    }
                });
            },
            { rootMargin: '0px 0px -12% 0px', threshold: 0.15 },
        );
        observer.observe(this.$el);
    },
}));

/**
 * Quick inquiry — teaser thu gọn, form letter trong modal.
 */
Alpine.data('quickInquiry', (opts = {}) => ({
    open: Boolean(opts.openOnLoad),
    init() {
        if (this.open) {
            document.documentElement.style.overflow = 'hidden';
            this.$nextTick(() => this.$refs.firstInput?.focus());
        }
    },
    openModal() {
        this.open = true;
        document.documentElement.style.overflow = 'hidden';
        this.$nextTick(() => this.$refs.firstInput?.focus());
    },
    closeModal() {
        this.open = false;
        document.documentElement.style.overflow = '';
    },
}));

/**
 * Blog comments — danh sách compact, form mở modal.
 */
Alpine.data('blogComments', (opts = {}) => ({
    open: Boolean(opts.openOnLoad),
    init() {
        if (this.open) {
            document.documentElement.style.overflow = 'hidden';
            this.$nextTick(() => this.$refs.firstInput?.focus());
        }
    },
    openModal() {
        this.open = true;
        document.documentElement.style.overflow = 'hidden';
        this.$nextTick(() => this.$refs.firstInput?.focus());
    },
    closeModal() {
        this.open = false;
        document.documentElement.style.overflow = '';
    },
}));

/**
 * Listing grid — skeleton → fetch HTML (tours/cruises filter + featured + related).
 * opts: {
 *   endpoint: string,
 *   params?: object,          // fixed query (type, exclude, limit…)
 *   filters?: {               // live filter groups { country: string[], duration: [], style: [] }
 *     country?: string[],
 *     duration?: string[],
 *     style?: string[],
 *   },
 *   syncUrl?: boolean,        // replaceState query on listing pages
 *   debounceMs?: number,
 * }
 */
Alpine.data('listingGrid', (opts = {}) => ({
    endpoint: opts.endpoint || '',
    fixedParams: opts.params || {},
    labelMap: opts.labelMap || {},
    // Context cố định của trang (country/category/type) — luôn gửi API, không clear
    lockedFilters: Object.fromEntries(
        Object.entries(opts.lockedFilters || opts.baseFilters || {}).map(([key, values]) => [
            key,
            [...(values || [])].map((v) => String(v)),
        ]),
    ),
    // Bộ lọc người dùng chọn thêm
    filters: Object.fromEntries(
        Object.entries(opts.filters || {}).map(([key, values]) => [
            key,
            [...(values || [])].map((v) => String(v)),
        ]),
    ),
    syncUrl: Boolean(opts.syncUrl),
    debounceMs: opts.debounceMs ?? 180,
    initialLimit: Number(opts.initialLimit || opts.skeletonCount || 5),
    eagerLimit: Number(opts.eagerLimit || 10),
    scrollLimit: Number(opts.scrollLimit || opts.batchLimit || 20),
    maxScrollAutoLoads: Number(opts.maxScrollAutoLoads || 2),
    scrollAutoCount: 0,
    cursor: opts.seeded ? (opts.seedCursor || null) : null,
    hasMore: Boolean(opts.seeded && opts.seedHasMore),
    loading: ! Boolean(opts.seeded),
    loadingMore: false,
    count: opts.seeded ? (opts.seedCount ?? null) : null,
    error: null,
    drawer: false,
    seededBoot: Boolean(opts.seeded),
    skeletonCount: Number(opts.skeletonCount || opts.initialLimit || 5),
    cardKind: String(opts.cardKind || 'tour'),
    deferUntilVisible: Boolean(opts.deferUntilVisible),
    deferRootMargin: String(opts.deferRootMargin || '400px'),

    // Dual Range Price Slider State
    priceMin: Number(opts.priceMin ?? 0),
    priceMax: Number(opts.priceMax ?? 10000000),
    priceStep: Number(opts.priceStep ?? 100000),
    selectedMinPrice: Number(opts.selectedMinPrice ?? opts.priceMin ?? 0),
    selectedMaxPrice: Number(opts.selectedMaxPrice ?? opts.priceMax ?? 10000000),
    sort: String(opts.sort || 'popular'),

    // Stage tracking & concurrency mutex
    stage: 'INITIAL',
    _isFetching: false,
    _fetchGen: 0,
    _sentinelObserver: null,
    _scrollHandler: null,
    _timer: null,
    _abort: null,
    _batchAbort: null,
    _loadedKeys: new Set(),
    _seedOpts: {
        count: opts.seedCount ?? null,
        cursor: opts.seedCursor || null,
        hasMore: Boolean(opts.seedHasMore),
    },

    /** Gộp locked + user filters (unique) theo từng group */
    mergedFilters() {
        const out = {};
        const keys = new Set([
            ...Object.keys(this.lockedFilters || {}),
            ...Object.keys(this.filters || {}),
        ]);
        keys.forEach((group) => {
            const seen = new Set();
            const vals = [];
            [...(this.lockedFilters[group] || []), ...(this.filters[group] || [])].forEach((v) => {
                const s = String(v);
                if (! s || seen.has(s)) return;
                seen.add(s);
                vals.push(s);
            });
            if (vals.length) out[group] = vals;
        });
        return out;
    },

    isLockedFilter(group, value) {
        const needle = String(value);
        return (this.lockedFilters[group] || []).some((v) => String(v) === needle);
    },

    get requireManualClick() {
        return this.scrollAutoCount >= this.maxScrollAutoLoads;
    },

    get loadedCount() {
        return this._loadedKeys.size;
    },

    get progressPercent() {
        if (! this.count || this.count <= 0) return 0;
        return Math.min(100, Math.round((this.loadedCount / this.count) * 100));
    },

    get remainingCount() {
        if (! this.count) return 0;
        return Math.max(0, this.count - this.loadedCount);
    },

    get isPriceFiltered() {
        return this.selectedMinPrice > this.priceMin || this.selectedMaxPrice < this.priceMax;
    },

    get priceRangeLabel() {
        if (! this.isPriceFiltered) return '';
        return `${this.formatMoneyVND(this.selectedMinPrice)} – ${this.formatMoneyVND(this.selectedMaxPrice)}`;
    },

    isPricePresetActive(min, max) {
        const lo = Number(min);
        const hi = max === null || max === undefined ? this.priceMax : Number(max);
        return this.selectedMinPrice === lo && this.selectedMaxPrice === hi;
    },

    formatMoneyVND(amount) {
        if (! amount && amount !== 0) return '0 đ';
        if (amount >= 1000000) {
            const tr = amount / 1000000;
            const str = tr % 1 === 0 ? tr.toString() : tr.toFixed(1).replace('.', ',');
            return `${str} triệu`;
        }
        if (amount >= 1000) {
            const k = amount / 1000;
            const str = k % 1 === 0 ? k.toString() : k.toFixed(0);
            return `${str}k đ`;
        }
        return new Intl.NumberFormat('vi-VN').format(amount) + ' đ';
    },

    formatFullVND(amount) {
        return new Intl.NumberFormat('vi-VN').format(amount || 0) + ' đ';
    },

    setPriceRange(min, max) {
        this.selectedMinPrice = Math.max(this.priceMin, Math.min(min, this.priceMax));
        this.selectedMaxPrice = Math.min(this.priceMax, Math.max(max, this.priceMin));
        if (this.filters.price_range) {
            this.filters.price_range = [];
        }
        this.scheduleFetch();
    },

    resetPriceRange() {
        this.selectedMinPrice = this.priceMin;
        this.selectedMaxPrice = this.priceMax;
        if (this.filters.price_range) {
            this.filters.price_range = [];
        }
        this.scheduleFetch();
    },

    setSort(value) {
        const next = String(value || 'popular');
        if (this.sort === next) return;
        this.sort = next;
        this.scheduleFetch();
    },

    get hasActiveFilters() {
        return Object.values(this.filters).some((vals) => Array.isArray(vals) && vals.length > 0) || this.isPriceFiltered;
    },

    get totalActiveFilterCount() {
        return Object.values(this.filters).reduce((acc, vals) => acc + (Array.isArray(vals) ? vals.length : 0), 0) + (this.isPriceFiltered ? 1 : 0);
    },

    activeFilterCount(group) {
        return (this.filters[group] || []).length + (this.lockedFilters[group] || []).length;
    },

    getFilterLabel(group, value) {
        const valStr = String(value);
        if (this.labelMap && this.labelMap[`${group}:${valStr}`]) {
            return this.labelMap[`${group}:${valStr}`];
        }
        if (this.labelMap && this.labelMap[valStr]) {
            return this.labelMap[valStr];
        }
        // Friendly fallback translations
        const fallbacks = {
            'resort': 'Resort & Nghỉ dưỡng',
            'hotel': 'Khách sạn',
            'villa': 'Biệt thự / Villa',
            'boutique': 'Boutique Hotel',
            'homestay': 'Homestay',
            'cabin': 'Cabin nghỉ dưỡng',
            'under_1m': 'Dưới 1 triệu',
            '1m_2m': '1 – 2 triệu',
            '2m_4m': '2 – 4 triệu',
            'above_4m': 'Trên 4 triệu',
            '5_star': '5 sao',
            '4_star': '4 sao',
            '3_star': '3 sao',
            'pool': 'Hồ bơi',
            'beach': 'Bãi biển riêng',
            'breakfast': 'Bao gồm bữa sáng',
            'spa': 'Spa & Massage',
            'gym': 'Phòng Gym',
            'shuttle': 'Đưa đón',
        };
        return fallbacks[valStr] || valStr;
    },

    init() {
        this.$watch('drawer', (open) => {
            document.documentElement.classList.toggle('filter-drawer-open', Boolean(open));
        });

        if (this.syncUrl) {
            const params = new URLSearchParams(window.location.search);
            if (params.has('min_price')) {
                const val = Number(params.get('min_price'));
                if (! isNaN(val)) this.selectedMinPrice = Math.max(this.priceMin, val);
            }
            if (params.has('max_price')) {
                const val = Number(params.get('max_price'));
                if (! isNaN(val)) this.selectedMaxPrice = Math.min(this.priceMax, val);
            }
            if (params.has('sort')) {
                const sort = String(params.get('sort') || '').trim();
                if (sort !== '') this.sort = sort;
            }
        }

        const isRelated = Boolean(
            this.endpoint.includes('related')
            || (this.fixedParams && (this.fixedParams.exclude || this.fixedParams.service_id || this.fixedParams.category_id))
        );
        const deferVisible = this.deferUntilVisible || isRelated;
        if (deferVisible && 'IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    observer.disconnect();
                    this.fetchInitialBatch();
                }
            }, { rootMargin: this.deferRootMargin || '400px' });
            observer.observe(this.$el);
            return;
        }
        if (deferVisible) {
            // Fallback: không IO → fetch sau frame (không chặn parse)
            requestAnimationFrame(() => this.fetchInitialBatch());
            return;
        }

        // SSR seed: hydrate sau khi refs sẵn sàng — không XHR đợt 1
        if (this.seededBoot) {
            this.$nextTick(() => {
                if (! this.hydrateFromSeed()) {
                    queueMicrotask(() => this.fetchInitialBatch());
                }
            });
            return;
        }

        // Fetch sớm (không chờ paint) — trang chrome đã SSR sẵn
        queueMicrotask(() => this.fetchInitialBatch());
    },

    hydrateFromSeed() {
        const host = this.$refs.results;
        const mount = host?.querySelector?.('[data-listing-mount]');
        if (! mount || ! mount.querySelector('[data-listing-item], [data-listing-container], .listing-empty')) {
            this.seededBoot = false;
            return false;
        }

        this.count = this._seedOpts.count;
        this.cursor = this._seedOpts.cursor;
        this.hasMore = Boolean(this._seedOpts.hasMore && this.cursor);
        this.loading = false;
        this._isFetching = false;
        this.error = null;
        this._loadedKeys.clear();

        mount.querySelectorAll('[data-listing-item]').forEach((el) => {
            const key = el.querySelector('a')?.getAttribute('href') || el.innerText;
            if (key) this._loadedKeys.add(key);
        });

        if (this.hasMore && this.cursor && this.eagerLimit > 0) {
            this.stage = 'EAGER';
            // Eager không chặn tương tác — sau frame đầu
            requestAnimationFrame(() => {
                setTimeout(() => this.loadNextBatch(this.eagerLimit, 'EAGER'), 0);
            });
        } else {
            this.stage = 'COMPLETED';
        }

        return true;
    },

    showSkeleton() {
        const host = this.$refs.results;
        if (! host) return;
        const tpl = this.$refs.skeletonTpl;
        const html = tpl?.innerHTML?.trim();
        if (html) {
            if (window.Alpine?.destroyTree) {
                const mount = host.querySelector('[data-listing-mount]');
                if (mount) window.Alpine.destroyTree(mount);
            }
            host.innerHTML = html;
            return;
        }
        // Fallback tối thiểu nếu thiếu template
        host.innerHTML = `<div class="site-stack" aria-hidden="true" data-listing-skeleton="wide">${
            Array.from({ length: this.skeletonCount }, () => '<div class="card listing-skeleton-card listing-skeleton-card--wide overflow-hidden"><div class="grid sm:grid-cols-[40%_1fr]"><div class="listing-skeleton__media listing-skeleton__media--wide listing-skeleton__shimmer"></div><div class="card-body flex flex-col gap-3"><div class="listing-skeleton__line listing-skeleton__line--title listing-skeleton__shimmer"></div><div class="listing-skeleton__line listing-skeleton__line--places listing-skeleton__shimmer"></div></div></div></div>').join('')
        }</div>`;
    },

    mountResultsHtml(html) {
        const host = this.$refs.results;
        if (! host) return;
        let mount = host.querySelector('[data-listing-mount]');
        if (! mount) {
            host.innerHTML = '';
            mount = document.createElement('div');
            mount.dataset.listingMount = '1';
            host.appendChild(mount);
        }
        if (window.Alpine?.destroyTree) {
            window.Alpine.destroyTree(mount);
        }
        mount.innerHTML = html || '';
        if (window.Alpine?.initTree) {
            window.Alpine.initTree(mount);
        }
        mount.querySelectorAll('[data-listing-item]').forEach((el) => {
            const key = el.querySelector('a')?.getAttribute('href') || el.innerText;
            if (key) this._loadedKeys.add(key);
        });
    },

    disableScrollTriggers() {
        if (this._sentinelObserver) {
            this._sentinelObserver.disconnect();
            this._sentinelObserver = null;
        }
        if (this._scrollHandler) {
            window.removeEventListener('scroll', this._scrollHandler);
            this._scrollHandler = null;
        }
    },

    enableScrollTriggers() {
        if (this.stage !== 'SCROLL_READY' || ! this.hasMore || this.requireManualClick) {
            this.disableScrollTriggers();
            return;
        }

        if ('IntersectionObserver' in window) {
            if (this._sentinelObserver) {
                this._sentinelObserver.disconnect();
            }
            this._sentinelObserver = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    if (this.canTriggerScrollLoad()) {
                        this.loadNextBatch(this.scrollLimit, 'SCROLL');
                    }
                }
            }, {
                rootMargin: '1200px 0px 800px 0px',
                threshold: 0,
            });

            this.$nextTick(() => {
                if (this.$refs.sentinel) {
                    this._sentinelObserver.observe(this.$refs.sentinel);
                }
            });
        }

        if (! this._scrollHandler) {
            this._scrollHandler = () => {
                if (! this.canTriggerScrollLoad()) return;
                const scrollY = window.scrollY || window.pageYOffset;
                const viewportHeight = window.innerHeight;
                const fullHeight = document.documentElement.scrollHeight;
                if (fullHeight - (scrollY + viewportHeight) < 1200) {
                    this.loadNextBatch(this.scrollLimit, 'SCROLL');
                }
            };
            window.addEventListener('scroll', this._scrollHandler, { passive: true });
        }
    },

    canTriggerScrollLoad() {
        return this.stage === 'SCROLL_READY'
            && ! this.requireManualClick
            && ! this._isFetching
            && ! this.loading
            && ! this.loadingMore
            && this.hasMore
            && Boolean(this.cursor);
    },

    loadMore() {
        if (this.loadingMore || this._isFetching || ! this.hasMore) return;
        this.loadNextBatch(this.scrollLimit, 'MANUAL');
    },

    toggleFilter(group, value) {
        const needle = String(value);
        // Không cho bỏ tiêu chí khóa của trang (country/category/type context)
        if (this.isLockedFilter(group, needle)) {
            return;
        }
        if (! this.filters[group]) {
            this.filters[group] = [];
        }
        const list = this.filters[group];
        const i = list.findIndex((v) => String(v) === needle);
        if (i >= 0) {
            list.splice(i, 1);
        } else {
            list.push(needle);
        }
        this.scheduleFetch();
    },

    clearFilter(group, value) {
        if (this.isLockedFilter(group, value)) return;
        if (! this.filters[group]) return;
        const needle = String(value);
        this.filters[group] = this.filters[group].filter((v) => String(v) !== needle);
        this.scheduleFetch();
    },

    clearGroup(group) {
        if (! this.filters[group]) return;
        this.filters[group] = [];
        this.scheduleFetch();
    },

    clearAllFilters() {
        Object.keys(this.filters).forEach((group) => {
            this.filters[group] = [];
        });
        this.selectedMinPrice = this.priceMin;
        this.selectedMaxPrice = this.priceMax;
        this.scheduleFetch();
    },

    isChecked(group, value) {
        const needle = String(value);
        if ((this.lockedFilters[group] || []).some((v) => String(v) === needle)) {
            return true;
        }
        return (this.filters[group] || []).some((v) => String(v) === needle);
    },

    scheduleFetch() {
        clearTimeout(this._timer);
        this._timer = setTimeout(() => this.fetchInitialBatch(), this.debounceMs);
    },

    buildQuery() {
        const q = new URLSearchParams();
        Object.entries(this.fixedParams).forEach(([k, v]) => {
            if (v === undefined || v === null || v === '') return;
            q.set(k, String(v));
        });

        Object.entries(this.mergedFilters()).forEach(([group, values]) => {
            values.forEach((v) => {
                q.append(`${group}[]`, v);
            });
        });

        if (this.isPriceFiltered) {
            if (this.selectedMinPrice > this.priceMin) {
                q.set('min_price', String(this.selectedMinPrice));
            }
            if (this.selectedMaxPrice < this.priceMax) {
                q.set('max_price', String(this.selectedMaxPrice));
            }
        }

        if (this.sort && this.sort !== 'popular') {
            q.set('sort', this.sort);
        }

        const locale = document.documentElement?.lang || '';
        if (locale && ! q.has('locale')) {
            q.set('locale', locale);
        }
        return q;
    },

    /**
     * GIAI ĐOẠN 1: Tải batch đầu (hoặc thay thế khi đổi lọc) — skeleton đồng bộ, không chặn chrome.
     */
    async fetchInitialBatch() {
        if (! this.endpoint) return;

        this.stage = 'INITIAL';
        this.scrollAutoCount = 0;
        this._fetchGen += 1;
        const gen = this._fetchGen;
        this._isFetching = true;
        this.loading = true;
        this.seededBoot = false;
        this.loadingMore = false;
        this.error = null;
        this.cursor = null;
        this.hasMore = false;
        this.count = null;
        this._loadedKeys.clear();
        this.disableScrollTriggers();
        this.showSkeleton();

        if (this._abort) this._abort.abort();
        if (this._batchAbort) this._batchAbort.abort();
        this._abort = new AbortController();
        this._batchAbort = null;

        const q = this.buildQuery();
        q.set('limit', String(this.initialLimit));
        q.set('is_append', '0');

        if (this.syncUrl) {
            const url = new URL(window.location.href);
            const filterParamNames = ['category', 'property_type', 'price_range', 'amenity', 'star', 'duration', 'style', 'type', 'country', 'q', 'min_price', 'max_price', 'sort'];
            [...url.searchParams.keys()].forEach((k) => {
                const cleanKey = k.replace(/\[\]$/, '');
                if (filterParamNames.includes(cleanKey)) {
                    url.searchParams.delete(k);
                }
            });
            // Chỉ sync filter người dùng — locked là context URL path
            Object.entries(this.filters).forEach(([group, values]) => {
                if (Array.isArray(values)) {
                    values.forEach((v) => {
                        const s = String(v).trim();
                        if (s !== '') {
                            url.searchParams.append(`${group}[]`, s);
                        }
                    });
                }
            });
            if (this.isPriceFiltered) {
                if (this.selectedMinPrice > this.priceMin) {
                    url.searchParams.set('min_price', String(this.selectedMinPrice));
                }
                if (this.selectedMaxPrice < this.priceMax) {
                    url.searchParams.set('max_price', String(this.selectedMaxPrice));
                }
            }
            if (this.sort && this.sort !== 'popular') {
                url.searchParams.set('sort', this.sort);
            }
            const qs = url.searchParams.toString();
            history.replaceState({}, '', url.pathname + (qs ? `?${qs}` : ''));
        }

        try {
            const res = await fetch(`${this.endpoint}?${q.toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: this._abort.signal,
                credentials: 'same-origin',
            });
            if (! res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();

            if (gen !== this._fetchGen) return;

            this.count = data.count ?? 0;
            this.hasMore = Boolean(data.has_more);
            this.cursor = data.next_cursor || data.cursor;

            this.mountResultsHtml(data.html || '');

            this.loading = false;
            this._isFetching = false;

            if (this.hasMore && this.cursor && this.eagerLimit > 0) {
                this.stage = 'EAGER';
                requestAnimationFrame(() => {
                    if (gen !== this._fetchGen) return;
                    setTimeout(() => this.loadNextBatch(this.eagerLimit, 'EAGER'), 0);
                });
            } else {
                this.stage = this.hasMore ? 'SCROLL_READY' : 'COMPLETED';
                if (this.stage === 'SCROLL_READY') {
                    this.$nextTick(() => this.enableScrollTriggers());
                }
            }
        } catch (e) {
            if (e?.name === 'AbortError') return;
            if (gen !== this._fetchGen) return;
            this.error = 'Không tải được danh sách. Thử lại.';
            console.error(e);
            this.loading = false;
            this._isFetching = false;
        }
    },

    /**
     * Tải đợt tiếp theo với cơ chế Khóa Tuần Tự (Mutex Guard) & Chống Trùng Lặp.
     */
    async loadNextBatch(limit = 20, origin = 'SCROLL') {
        if (this._isFetching || ! this.hasMore || ! this.endpoint || ! this.cursor) {
            return;
        }

        const gen = this._fetchGen;
        this._isFetching = true;
        this.loadingMore = true;
        this.error = null;

        if (origin === 'SCROLL') {
            this.scrollAutoCount++;
        }

        const currentCursor = this.cursor;
        const q = this.buildQuery();
        q.set('after', String(currentCursor));
        q.set('limit', String(limit));
        q.set('is_append', '1');

        if (this._batchAbort) this._batchAbort.abort();
        this._batchAbort = new AbortController();

        try {
            const res = await fetch(`${this.endpoint}?${q.toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: this._batchAbort.signal,
            });
            if (! res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();

            if (gen !== this._fetchGen) return;

            this.count = data.count ?? this.count;
            this.hasMore = Boolean(data.has_more);
            this.cursor = data.next_cursor || data.cursor;

            await this.$nextTick();
            if (gen !== this._fetchGen) return;

            if (this.$refs.results && data.html) {
                const host = this.$refs.results;
                const mount = host.querySelector('[data-listing-mount]') || host;
                const container = mount.querySelector('[data-listing-container]') || mount.querySelector('.site-stack, .grid') || mount;

                const temp = document.createElement('div');
                temp.innerHTML = data.html;

                const newNodes = Array.from(temp.children);
                newNodes.forEach((node) => {
                    const key = node.querySelector('a')?.getAttribute('href') || node.innerText;
                    if (! key || ! this._loadedKeys.has(key)) {
                        if (key) this._loadedKeys.add(key);
                        container.appendChild(node);
                        if (window.Alpine?.initTree) {
                            window.Alpine.initTree(node);
                        }
                    }
                });
            }

            if (origin === 'EAGER') {
                this.stage = this.hasMore ? 'SCROLL_READY' : 'COMPLETED';
            } else if (! this.hasMore) {
                this.stage = 'COMPLETED';
            }
        } catch (e) {
            if (e?.name === 'AbortError') return;
            console.error('Error loading next batch:', e);
        } finally {
            if (gen === this._fetchGen) {
                this.loadingMore = false;
                this._isFetching = false;

                if (this.requireManualClick) {
                    this.disableScrollTriggers();
                } else if (this.stage === 'SCROLL_READY' && this.hasMore) {
                    this.$nextTick(() => this.enableScrollTriggers());
                }
            }
        }
    },
}));

Alpine.data('stayRooms', (rooms = []) => ({
    rooms,
    open: false,
    index: 0,
    photo: 0,
    toast: {
        show: false,
        title: '',
        message: '',
        timer: null,
    },
    /** Random 1–5 mỗi lần tải trang (ổn định trong session trang; HTML cache vẫn được). */
    scarcityRolls: {},
    init() {
        (this.rooms || []).forEach((room, i) => {
            if (room?.scarcityActive) {
                this.scarcityRolls[i] = this.rollScarcity();
            }
        });
    },
    rollScarcity() {
        const min = 1;
        const max = 5;
        return min + Math.floor(Math.random() * (max - min + 1));
    },
    scarcityText(i) {
        const room = this.rooms[i];
        if (!room?.scarcityActive) return '';
        if (this.scarcityRolls[i] == null) {
            this.scarcityRolls[i] = this.rollScarcity();
        }
        const n = this.scarcityRolls[i];
        const tpl = room.scarcityTemplate || 'Chúng tôi còn {n} phòng';
        return String(tpl).replace(/\{n\}/g, String(n));
    },
    get room() {
        return this.rooms[this.index] || null;
    },
    get photoCount() {
        return this.room?.photos?.length || 0;
    },
    handleCardClick(event, i) {
        const target = event.target;
        if (target.closest('button, a, input, select, textarea, .stay-hprt__tip')) {
            return;
        }
        this.show(i);
    },
    show(i, photoIndex = 0) {
        this.index = i;
        this.photo = Number.isInteger(photoIndex) ? photoIndex : 0;
        this.open = true;
        document.body.classList.add('stay-room-lock');
        this.$nextTick(() => {
            this.$refs.roomClose?.focus();
            if (this.$refs.roomDetail) {
                this.$refs.roomDetail.scrollTop = 0;
            }
            const modalBody = document.querySelector('.stay-room-modal__detail');
            if (modalBody) {
                modalBody.scrollTop = 0;
            }
        });
    },
    close() {
        this.open = false;
        document.body.classList.remove('stay-room-lock');
    },
    bookRoom(roomName = '') {
        if (this.toast.timer) {
            clearTimeout(this.toast.timer);
        }
        this.toast.title = roomName ? `Đặt phòng: ${roomName}` : 'Tính năng đang hoàn thiện';
        this.toast.message = 'Hệ thống đặt phòng trực tuyến đang được nâng cấp. Vui lòng liên hệ hotline/Zalo của ViTravel để được hỗ trợ đặt giữ phòng ngay!';
        this.toast.show = true;
        this.toast.timer = setTimeout(() => {
            this.toast.show = false;
        }, 6000);
    },
    nextPhoto() {
        if (this.photoCount < 2) return;
        this.photo = (this.photo + 1) % this.photoCount;
    },
    prevPhoto() {
        if (this.photoCount < 2) return;
        this.photo = (this.photo - 1 + this.photoCount) % this.photoCount;
    },
    destroy() {
        document.body.classList.remove('stay-room-lock');
    },
}));

window.Alpine = Alpine;
Alpine.start();

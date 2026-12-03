@props([
    'title' => 'Thư viện hình ảnh',
])

<template x-teleport="body">
    <div>
        {{-- Drawer grid — thư viện ảnh --}}
        <div
            class="vt-gallery-drawer"
            x-show="drawerOpen && viewerActive === null"
            x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            role="dialog"
            aria-modal="true"
            aria-label="Thư viện hình ảnh"
            @keydown.escape.window="if (drawerOpen && viewerActive === null) close()"
        >
            <div class="vt-gallery-drawer__panel" @click.stop>
                <header class="vt-gallery-drawer__head">
                    <div class="vt-gallery-drawer__head-main">
                        <h3 class="vt-gallery-drawer__title">{{ $title }}</h3>
                        <span class="vt-gallery-drawer__count">
                            <span x-text="galleryTotal || items.length"></span> ảnh
                        </span>
                    </div>
                    <button
                        type="button"
                        class="vt-gallery-drawer__close"
                        @click="close()"
                        aria-label="Đóng thư viện"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="18" height="18" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </header>

                <div x-ref="drawerScroll" class="vt-gallery-drawer__body vt-scrollbar">
                    <template x-if="drawerOpen">
                        <div class="vt-gallery-drawer__grid">
                            <template x-for="(item, idx) in items" :key="'gallery-' + idx + '-' + (item.full || item.src || '')">
                                <button
                                    type="button"
                                    class="vt-gallery-drawer__card group"
                                    @click="openViewer(idx)"
                                    :aria-label="'Xem ảnh ' + (idx + 1)"
                                >
                                    <span class="vt-gallery-drawer__skeleton" aria-hidden="true"></span>
                                    <img
                                        :src="item.src"
                                        :srcset="item.srcset || null"
                                        :alt="item.title || item.caption || ''"
                                        loading="lazy"
                                        decoding="async"
                                        referrerpolicy="no-referrer"
                                        width="400"
                                        height="250"
                                        class="vt-gallery-drawer__thumb group-hover:scale-105"
                                        @load="$event.target.previousElementSibling.style.display = 'none'"
                                    />
                                    <span class="vt-gallery-drawer__card-overlay group-hover:opacity-100">
                                        <span class="vt-gallery-drawer__card-label" x-text="item.caption || item.title || 'Xem phóng to'"></span>
                                    </span>
                                </button>
                            </template>

                            <template x-if="loadingMore">
                                <div class="vt-gallery-drawer__loading" aria-live="polite">
                                    <span class="vt-gallery-drawer__spinner" aria-hidden="true"></span>
                                    Đang tải thêm ảnh…
                                </div>
                            </template>

                            <div
                                x-ref="gallerySentinel"
                                x-show="hasMore"
                                class="vt-gallery-drawer__sentinel"
                                aria-hidden="true"
                            ></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Fullscreen viewer — khung cố định, ảnh object-fit contain --}}
        <div
            class="vt-fullscreen-viewer"
            x-show="viewerActive !== null"
            x-cloak
            x-transition.opacity.duration.250ms
            @keydown.escape.window="closeViewer()"
            @keydown.arrow-left.window="if (viewerActive !== null) prev()"
            @keydown.arrow-right.window="if (viewerActive !== null) next()"
            role="dialog"
            aria-modal="true"
            aria-label="Xem ảnh phóng to"
        >
            <header class="vt-fullscreen-viewer__head">
                <div class="vt-fullscreen-viewer__head-main">
                    <button type="button" class="vt-fullscreen-viewer__back" @click="closeViewer()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                        <span>Tất cả ảnh</span>
                    </button>
                    <span
                        class="vt-fullscreen-viewer__caption"
                        x-text="activeItem?.caption || activeItem?.title || '{{ $title }}'"
                    ></span>
                </div>
                <div class="vt-fullscreen-viewer__head-actions">
                    <span class="vt-fullscreen-viewer__index" x-text="activeLabel"></span>
                    <button type="button" class="vt-fullscreen-viewer__close" @click="close()" aria-label="Đóng toàn bộ">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="16" height="16" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>
            </header>

            <main class="vt-fullscreen-viewer__stage">
                <button type="button" class="vt-fullscreen-viewer__nav vt-fullscreen-viewer__nav--prev" @click="prev()" aria-label="Ảnh trước">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="22" height="22" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>

                <div class="vt-fullscreen-viewer__frame" aria-live="polite">
                    <template x-if="viewerActive !== null && (activeItem?.full || activeItem?.src)">
                        <img
                            class="vt-fullscreen-viewer__img"
                            :key="'viewer-' + viewerActive"
                            :src="activeItem.full || activeItem.src"
                            :srcset="activeItem.fullSrcset || activeItem.srcset || null"
                            sizes="100vw"
                            :alt="activeItem.caption || activeItem.title || '{{ $title }}'"
                            decoding="async"
                            fetchpriority="high"
                            referrerpolicy="no-referrer"
                            width="1600"
                            height="1200"
                        />
                    </template>
                </div>

                <button type="button" class="vt-fullscreen-viewer__nav vt-fullscreen-viewer__nav--next" @click="next()" aria-label="Ảnh sau">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="22" height="22" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </main>

            <footer class="vt-fullscreen-viewer__foot">
                <div class="vt-fullscreen-viewer__thumbs vt-scrollbar">
                    <template x-for="thumb in visibleThumbnails" :key="'thumb-' + thumb.index">
                        <button
                            type="button"
                            class="vt-fullscreen-viewer__thumb"
                            :class="{ 'is-active': thumb.isActive }"
                            @click="selectViewer(thumb.index)"
                            :aria-label="'Chọn ảnh ' + (thumb.index + 1)"
                            :aria-current="thumb.isActive ? 'true' : 'false'"
                        >
                            <img
                                :src="thumb.item.src"
                                :alt="thumb.item.title || ''"
                                loading="lazy"
                                decoding="async"
                                referrerpolicy="no-referrer"
                                width="84"
                                height="56"
                            />
                            <span class="vt-fullscreen-viewer__thumb-num" x-text="thumb.index + 1"></span>
                        </button>
                    </template>
                </div>
            </footer>
        </div>
    </div>
</template>

@props([
    'items' => [], // [['id' =>, 'text' =>, 'level' => 2|3]]
])

@php
    $clean = static function (mixed $text): string {
        return trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    };

    $flat = [];
    foreach ($items as $entry) {
        if (! is_array($entry)) {
            continue;
        }
        $id = (string) ($entry['id'] ?? '');
        $text = $clean($entry['text'] ?? '');
        if ($id === '' || $text === '') {
            continue;
        }
        $flat[] = [
            'id' => $id,
            'text' => $text,
            'level' => ((int) ($entry['level'] ?? 2)) >= 3 ? 3 : 2,
        ];
    }

    $ids = array_column($flat, 'id');
    $labels = [];
    foreach ($flat as $entry) {
        $labels[$entry['id']] = $entry['text'];
    }
    $count = count($flat);
@endphp

@if ($count > 0)
<div
    class="article-toc-root"
    x-data="articleToc(@js([
        'ids' => $ids,
        'labels' => $labels,
        'count' => $count,
    ]))"
    @keydown.escape.window="closeDrawer()"
>
    <nav
        x-ref="tocInline"
        class="article-toc"
        aria-label="Mục lục bài viết"
    >
        <button
            type="button"
            class="article-toc__toggle"
            @click="toggleOpen()"
            :aria-expanded="open"
            aria-controls="article-toc-panel"
        >
            <span class="article-toc__toggle-icon" aria-hidden="true">
                <x-icon name="list" class="size-[1.05rem]" />
            </span>
            <span class="article-toc__toggle-title">Mục lục</span>
            <span class="article-toc__toggle-meta">{{ $count }} mục</span>
            <span class="article-toc__chevron" :class="open && 'is-open'" aria-hidden="true">
                <x-icon name="chevron-down" class="size-4" />
            </span>
        </button>

        <div
            id="article-toc-panel"
            class="article-toc__panel"
            x-show="open"
            x-collapse
            role="region"
            aria-label="Danh sách mục"
        >
            <ol class="article-toc__list vt-scrollbar">
                @foreach ($flat as $entry)
                    <li @class([
                        'article-toc__item',
                        'article-toc__item--sub' => $entry['level'] === 3,
                    ])>
                        <a
                            href="#{{ $entry['id'] }}"
                            class="article-toc__link"
                            :class="active === '{{ $entry['id'] }}' && 'is-active'"
                            data-toc-id="{{ $entry['id'] }}"
                            @click.prevent="goTo('{{ $entry['id'] }}')"
                        >
                            {{ $entry['text'] }}
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </nav>

    <button
        type="button"
        class="article-toc-fab"
        x-cloak
        x-show="fabVisible && !drawer"
        x-transition.opacity.duration.150ms
        @click="openDrawer()"
        aria-label="Mở mục lục"
        title="Mục lục"
    >
        <x-icon name="list" class="article-toc-fab__icon" />
        <span class="article-toc-fab__label">Mục lục</span>
    </button>

    <div
        class="article-toc-drawer"
        x-cloak
        x-show="drawer"
        role="dialog"
        aria-modal="true"
        aria-label="Mục lục bài viết"
    >
        <div
            class="article-toc-drawer__backdrop"
            @click="closeDrawer()"
            x-show="drawer"
            x-transition.opacity.duration.150ms
        ></div>

        <div
            class="article-toc-drawer__panel"
            x-show="drawer"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            @click.stop
        >
            <header class="article-toc-drawer__head">
                <div class="article-toc-drawer__head-main">
                    <span class="article-toc__toggle-icon" aria-hidden="true">
                        <x-icon name="list" class="size-[1.05rem]" />
                    </span>
                    <div class="min-w-0">
                        <p class="article-toc-drawer__title">Mục lục</p>
                        <p class="article-toc-drawer__subtitle">
                            <span class="article-toc__toggle-meta">{{ $count }} mục</span>
                            <span x-show="activeLabel" x-cloak> · <span x-text="activeLabel"></span></span>
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="article-toc-drawer__close"
                    @click="closeDrawer()"
                    aria-label="Đóng mục lục"
                >
                    <x-icon name="close" class="size-5" />
                </button>
            </header>

            <div class="article-toc-drawer__body vt-scrollbar" x-ref="drawerList">
                <ol class="article-toc__list article-toc__list--drawer">
                    @foreach ($flat as $entry)
                        <li @class([
                            'article-toc__item',
                            'article-toc__item--sub' => $entry['level'] === 3,
                        ])>
                            <a
                                href="#{{ $entry['id'] }}"
                                class="article-toc__link"
                                :class="active === '{{ $entry['id'] }}' && 'is-active'"
                                data-toc-id="{{ $entry['id'] }}"
                                @click.prevent="goTo('{{ $entry['id'] }}')"
                            >
                                {{ $entry['text'] }}
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</div>
@endif

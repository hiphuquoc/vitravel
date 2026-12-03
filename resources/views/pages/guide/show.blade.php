@extends('layouts.app')

@section('title', seo_page_title($article['title']))
@section('meta_description', $article['excerpt'])

@php
    $toc = collect($article['content'])
        ->filter(fn ($b) => in_array($b['type'], ['h2', 'h3']))
        ->map(fn ($b) => ['id' => $b['id'], 'text' => $b['text'], 'level' => $b['type'] === 'h2' ? 2 : 3])
        ->values()
        ->all();

    $comments = [
        ['name' => 'Thu Hằng', 'date' => '18/07/2026', 'content' => 'Bài viết rất chi tiết, mình đã đi theo gợi ý tháng 9 và đúng là lúa chín đẹp mê. Cảm ơn tác giả!'],
        ['name' => 'Hoàng Long', 'date' => '05/07/2026', 'content' => 'Cho mình hỏi cuối tháng 10 còn kịp mùa lúa không ạ?'],
    ];
@endphp

@section('content')
    <div class="blog-page-intro">
        <div class="container-site">
            <x-layout.breadcrumb :items="array_filter([
                ['label' => 'Cẩm nang du lịch', 'url' => locale_route('guide.index')],
                filled($article['countrySlug'] ?? '')
                    ? ['label' => 'Cẩm nang ' . $article['country'], 'url' => locale_route('guide.country', ['country' => $article['countrySlug']])]
                    : null,
                ['label' => $article['category']],
            ])" class="breadcrumb--page" />
        </div>

        <x-shared.detail-gallery
            :title="$article['title']"
            :cover-src="$article['imageDetail'] ?? $article['image'] ?? null"
            :cover-srcset="$article['imageDetailSrcset'] ?? $article['imageSrcset'] ?? null"
            :gallery="$article['gallery'] ?? []"
            :gallery-count="$article['galleryCount'] ?? 0"
            :show-title-card="false"
            entity-type="article"
            :entity-id="$article['id'] ?? null"
        />

        <div class="container-site">
            <header class="blog-article-head">
                <p class="blog-article-meta">
                    <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-3.5" /> Đăng ngày {{ $article['publishedAt'] }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="clock" class="size-3.5" /> Cập nhật {{ $article['updatedAt'] }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="eye" class="size-3.5" /> {{ number_format($article['views']) }} lượt xem</span>
                    <span class="inline-flex items-center gap-1.5"><x-icon name="user" class="size-3.5" /> {{ $article['author'] }}</span>
                </p>
                <h1 class="blog-page-title">{{ $article['title'] }}</h1>
            </header>

            <div class="blog-layout">
                @php
                    $commentErrors = $errors ?? session('errors');
                    $commentHasErrors = $commentErrors
                        ? $commentErrors->hasAny(['full_name', 'email', 'phone', 'content'])
                        : false;
                    $commentSuccess = session('success') === 'comment';
                @endphp
                <div
                    class="blog-main min-w-0"
                    x-data="blogComments({ openOnLoad: @js($commentHasErrors) })"
                    @keydown.escape.window="closeModal()"
                >
                    {{-- 1 card: mục lục + nội dung + đánh giá/chia sẻ --}}
                    <article class="blog-panel">
                        <x-blog.toc :items="$toc" />

                        <div class="blog-panel__body prose-travel">
                            @foreach ($article['content'] as $block)
                                @switch($block['type'])
                                    @case('p')
                                        <p>{!! blog_rich_text($block['text'] ?? '') !!}</p>
                                        @break

                                    @case('h2')
                                        <h2 id="{{ $block['id'] }}">{!! blog_rich_text($block['text'] ?? '') !!}</h2>
                                        @break

                                    @case('h3')
                                        <h3 id="{{ $block['id'] }}">{!! blog_rich_text($block['text'] ?? '') !!}</h3>
                                        @break

                                    @case('ul')
                                        <ul>
                                            @foreach ($block['items'] as $li)
                                                <li>{!! blog_rich_text($li) !!}</li>
                                            @endforeach
                                        </ul>
                                        @break

                                    @case('ol')
                                        <ol>
                                            @foreach ($block['items'] as $li)
                                                <li>{!! blog_rich_text($li) !!}</li>
                                            @endforeach
                                        </ol>
                                        @break

                                    @case('image')
                                        <figure class="blog-figure">
                                            @if (! empty($block['src']))
                                                <img
                                                    src="{{ $block['src'] }}"
                                                    alt="{{ $block['caption'] ?? $article['title'] }}"
                                                    class="blog-figure__img"
                                                    loading="lazy"
                                                    decoding="async"
                                                    width="1200"
                                                    height="800"
                                                />
                                            @else
                                                <x-ph class="aspect-[3/2] w-full" :label="$block['caption'] ?? null" icon-class="size-10" />
                                            @endif
                                            @if (! empty($block['caption']))
                                                <figcaption>{{ $block['caption'] }}</figcaption>
                                            @endif
                                        </figure>
                                        @break

                                    @case('html')
                                        <div class="blog-html-block">
                                            {!! blog_html_block($block['html'] ?? '') !!}
                                        </div>
                                        @break

                                    @case('links')
                                        <div class="blog-inline-links">
                                            <p class="mb-2 text-base font-bold text-primary-800">{{ $block['title'] }}</p>
                                            <ul class="list-none space-y-1.5 !pl-0">
                                                @foreach ($block['links'] as $link)
                                                    @php
                                                        $routeName = $link['route'][0] ?? null;
                                                        $routeParams = $link['route'][1] ?? [];
                                                        $href = ($routeName && $routeName !== '#')
                                                            ? route($routeName, is_array($routeParams) ? $routeParams : [])
                                                            : '#';
                                                    @endphp
                                                    <li class="!mb-0">
                                                        <a href="{{ $href }}" class="inline-flex items-center gap-1.5 text-base">
                                                            <x-icon name="arrow-right" class="size-3.5" /> {{ $link['label'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        @break
                                @endswitch
                            @endforeach
                        </div>

                        <footer class="blog-panel__foot blog-share-bar">
                            <div class="blog-share-bar__left">
                                <x-shared.rating :rating="$article['rating']" :count="$article['ratingCount']" />
                                @unless ($commentSuccess)
                                    <button
                                        type="button"
                                        class="blog-comment-cta"
                                        @click="openModal()"
                                        aria-haspopup="dialog"
                                    >
                                        <x-icon name="mail" class="size-4" />
                                        Viết bình luận
                                    </button>
                                @endunless
                            </div>
                            <div class="flex items-center gap-2" aria-label="Chia sẻ bài viết">
                                <span class="text-sm font-semibold text-ink-soft">Chia sẻ:</span>
                                @foreach (['facebook' => 'Facebook', 'twitter' => 'X (Twitter)', 'share' => 'Sao chép liên kết'] as $icon => $label)
                                    <button type="button"
                                        class="blog-share-bar__btn"
                                        aria-label="Chia sẻ qua {{ $label }}">
                                        <x-icon :name="$icon" class="size-4" />
                                    </button>
                                @endforeach
                            </div>
                        </footer>
                    </article>

                    {{-- 1 card: danh sách bình luận (form mở modal) --}}
                    <section class="blog-panel blog-comments" aria-label="Bình luận" id="binh-luan">
                        <header class="blog-panel__head blog-comments__head">
                            <h2 class="blog-panel__title">Bình luận ({{ count($comments) }})</h2>
                            @unless ($commentSuccess)
                                <button
                                    type="button"
                                    class="blog-comment-cta blog-comment-cta--ghost"
                                    @click="openModal()"
                                    aria-haspopup="dialog"
                                >
                                    <x-icon name="mail" class="size-4" />
                                    Viết bình luận
                                </button>
                            @endunless
                        </header>

                        @if ($commentSuccess)
                            <div class="blog-comments__success" role="status">
                                <x-icon name="check" class="size-5 text-primary-600" />
                                <p>Cảm ơn bạn! Bình luận đang chờ kiểm duyệt.</p>
                            </div>
                        @endif

                        @if (count($comments))
                            <div class="comment-list">
                                @foreach ($comments as $c)
                                    <article class="comment-item">
                                        <div class="comment-item__head">
                                            <x-ph class="size-9 rounded-full" icon="user" icon-class="size-4" :label="null" />
                                            <div>
                                                <p class="comment-item__name">{{ $c['name'] }}</p>
                                                <p class="comment-item__date">{{ $c['date'] }}</p>
                                            </div>
                                        </div>
                                        <p class="comment-item__body body-text">{{ $c['content'] }}</p>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="blog-comments__empty">
                                <p>Chưa có bình luận nào. Hãy là người đầu tiên chia sẻ cảm nhận.</p>
                                @unless ($commentSuccess)
                                    <button type="button" class="btn-primary-sm" @click="openModal()">
                                        <x-icon name="mail" class="size-4" /> Viết bình luận
                                    </button>
                                @endunless
                            </div>
                        @endif
                    </section>

                    <template x-teleport="body">
                        <div
                            class="blog-comment-modal"
                            x-cloak
                            x-show="open"
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="blog-comment-modal-title"
                        >
                            <div
                                class="blog-comment-modal__backdrop"
                                x-show="open"
                                x-transition.opacity.duration.200ms
                                @click="closeModal()"
                            ></div>

                            <div
                                class="blog-comment-modal__panel"
                                x-show="open"
                                x-transition:enter="transition ease-out duration-220"
                                x-transition:enter-start="opacity-0 translate-y-3 scale-[0.98]"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition ease-in duration-160"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
                                @click.stop
                            >
                                <header class="blog-comment-modal__head">
                                    <div class="min-w-0">
                                        <p class="blog-comment-modal__eyebrow">Góp ý bài viết</p>
                                        <h3 id="blog-comment-modal-title" class="blog-comment-modal__title">Viết bình luận</h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="blog-comment-modal__close"
                                        @click="closeModal()"
                                        aria-label="Đóng"
                                    >
                                        <x-icon name="close" class="size-5" />
                                    </button>
                                </header>

                                <form action="{{ route('leads.comment') }}" method="POST" class="blog-comment-modal__form">
                                    @csrf
                                    <input type="hidden" name="article_id" value="{{ $article['id'] ?? '' }}">
                                    <div class="form-grid form-grid--2">
                                        <div>
                                            <label for="cm-name" class="field-label field-required">Họ và tên</label>
                                            <input
                                                id="cm-name"
                                                name="full_name"
                                                type="text"
                                                required
                                                value="{{ old('full_name') }}"
                                                class="field-input"
                                                x-ref="firstInput"
                                                autocomplete="name"
                                            >
                                            @error('full_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label for="cm-email" class="field-label field-required">Email</label>
                                            <input
                                                id="cm-email"
                                                name="email"
                                                type="email"
                                                required
                                                value="{{ old('email') }}"
                                                class="field-input"
                                                autocomplete="email"
                                            >
                                            @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label for="cm-phone" class="field-label">Số điện thoại</label>
                                            <input
                                                id="cm-phone"
                                                name="phone"
                                                type="tel"
                                                value="{{ old('phone') }}"
                                                class="field-input"
                                                autocomplete="tel"
                                            >
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label for="cm-content" class="field-label field-required">Bình luận</label>
                                            <textarea
                                                id="cm-content"
                                                name="content"
                                                rows="5"
                                                required
                                                class="field-input resize-none"
                                            >{{ old('content') }}</textarea>
                                            @error('content')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                        </div>
                                        <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                                        <p class="text-xs text-muted sm:col-span-2">Bình luận sẽ hiển thị sau khi được kiểm duyệt.</p>
                                        <div class="blog-comment-modal__actions sm:col-span-2">
                                            <button type="button" class="btn-outline" @click="closeModal()">Huỷ</button>
                                            <button type="submit" class="btn-primary">
                                                <x-icon name="mail" class="size-4" /> Gửi bình luận
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </template>

                    <x-shared.faq :faqs="$article['faqs']" class="blog-follow" title="Câu hỏi liên quan" />

                    @if (count($related))
                        <section class="blog-follow" aria-label="Bài viết cùng chuyên mục">
                            <h2 class="section-title faq__title">Bài viết cùng chuyên mục</h2>
                            <div class="site-mt grid site-gap sm:grid-cols-2">
                                @foreach ($related as $r)
                                    <x-blog.card :article="$r" />
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                <x-blog.sidebar :categories="$categories" :keywords="$keywords"
                    :active-category="$article['categorySlug']" :content-tags="[]" />
            </div>
        </div>
    </div>

    {!! schema_ld(schema()->article($article, locale_route('guide.show', ['country' => $article['countrySlug'], 'slug' => $article['slug']]))) !!}
@endsection

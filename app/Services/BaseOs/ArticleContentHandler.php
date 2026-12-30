<?php

declare(strict_types=1);

namespace App\Services\BaseOs;

use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Language;
use App\Models\Project;
use App\Models\ProjectDomain;
use App\Models\SeoEntryTranslation;
use App\Services\HtmlCacheService;
use App\Services\MediaService;
use App\Services\SeoService;
use App\Support\ArticleHtmlToBlocks;
use App\Support\ProjectContext;
use App\Support\ProjectHostResolver;
use BaseOS\Connect\Contracts\ContentHandler;
use BaseOS\Connect\Exceptions\ReceiverException;
use BaseOS\Connect\Support\CredentialStore;
use BaseOS\Connect\Support\EnvWriter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * BaseOS Connect handler for the ViTravel multi-brand hub.
 *
 * Stock EloquentContentHandler maps title/slug/body onto Article columns that do not
 * exist (content lives in translations + SEO slug_full), and builds url() from APP_URL
 * → https://vitravel.net/{id}. This handler writes the real article graph and returns
 * an absolute URL on the brand production domain.
 */
final class ArticleContentHandler implements ContentHandler
{
    public function __construct(
        private readonly SeoService $seo,
        private readonly MediaService $media,
    ) {}

    public function upsert(array $data): array
    {
        $content = (array) ($data['content'] ?? []);
        $options = (array) ($data['options'] ?? []);
        $published = ($data['state'] ?? 'draft') === 'published';
        $remoteId = (string) ($data['remote_id'] ?? '');
        $contentId = (string) ($content['content_id'] ?? '');
        $locale = $this->resolveLocale($content);
        $project = $this->resolveProject($options, $content);

        return ProjectContext::run($project, function () use (
            $content, $options, $published, $remoteId, $contentId, $locale, $project
        ) {
            $this->forcePublicRoot($project);

            $article = DB::transaction(function () use (
                $content, $options, $published, $remoteId, $contentId, $locale, $project
            ) {
                $article = $this->findArticle($remoteId, $contentId) ?? new Article;

                $attrs = [
                    'project_id' => $project->id,
                    'status' => $published ? 'published' : 'draft',
                ];
                if ($published && empty($article->published_at)) {
                    $attrs['published_at'] = now();
                }
                if (! $published) {
                    $attrs['published_at'] = null;
                }

                $blogCategoryId = (int) ($options['blog_category_id'] ?? $content['meta']['blog_category_id'] ?? 0);
                if ($blogCategoryId > 0) {
                    $attrs['blog_category_id'] = $blogCategoryId;
                }

                if (Schema::hasColumn('articles', 'baseos_content_id') && $contentId !== '') {
                    $attrs['baseos_content_id'] = $contentId;
                }

                $article->fill($attrs)->save();

                $languageId = Language::idByCode($locale);
                if (! $languageId) {
                    throw new ReceiverException('post.invalid', 'Locale không hợp lệ: '.$locale);
                }

                $title = trim((string) ($content['title'] ?? ''));
                if ($title === '') {
                    throw new ReceiverException('post.invalid', 'Thiếu title.');
                }

                $blocks = ArticleHtmlToBlocks::convert((string) ($content['body_html'] ?? ''));
                ArticleTranslation::query()->updateOrCreate(
                    ['article_id' => $article->id, 'language_id' => $languageId],
                    [
                        'title' => $title,
                        'excerpt' => $this->nullableString($content['excerpt'] ?? null, 500),
                        // Guide show / ViewDataService kỳ vọng JSON array of blocks (p/h2/h3/ul…), không phải HTML thô.
                        'content' => $blocks === [] ? '' : (json_encode($blocks, JSON_UNESCAPED_UNICODE) ?: ''),
                    ],
                );

                $article->load(['blogCategory.translations', 'blogCategory.seoEntry']);
                $parentId = $this->resolveSeoParentId($article, $locale);

                $slugSource = trim((string) ($content['slug'] ?? ''));
                if ($slugSource === '') {
                    $slugSource = $title;
                }
                $slugSource = $this->cleanSlug($article, $slugSource, (int) $languageId, $parentId);
                $seo = (array) ($content['seo'] ?? []);

                $this->seo->syncSeo($article, $locale, [
                    'slug' => $slugSource,
                    'title' => $title,
                    'seo_title' => $seo['title'] ?? $title,
                    'seo_description' => $seo['description'] ?? ($content['excerpt'] ?? null),
                    'keywords' => is_array($seo['keywords'] ?? null)
                        ? implode(', ', $seo['keywords'])
                        : ($seo['keywords'] ?? null),
                    'status' => $published ? 'published' : 'draft',
                    'parent_id' => $parentId,
                    'published_at' => $published ? now() : null,
                ], 'article');

                $featuredUrl = (string) ($content['featured_media']['url'] ?? '');
                if ($featuredUrl !== '') {
                    $this->attachFeaturedFromUrl($article, $featuredUrl, $slugSource);
                }

                return $article->fresh(['seoEntry.translations', 'mediaAttachments.media']);
            });

            $bodyHtml = (string) ($content['body_html'] ?? '');
            $this->bustHtmlCache($article);

            return $this->snapshot(
                $article,
                $published ? 'published' : 'draft',
                $contentId !== '' ? $contentId : null,
                $locale,
                $project,
                [
                    'has_title' => true,
                    'has_body' => trim(strip_tags($bodyHtml)) !== '',
                    'has_featured' => filled($content['featured_media']['url'] ?? null)
                        && $article->mediaAttachments()->where('role', 'cover')->exists(),
                ],
            );
        });
    }

    /** @param  array<string, mixed>  $_data */
    public function schema(array $_data = []): array
    {
        return [
            'flavor' => 'laravel',
            'storage_profile' => 'custom_handler',
            'requires_tenant_default' => true,
            'handler' => class_basename(self::class),
            'model' => Article::class,
            'contract_writable' => [
                ['contract_field' => 'title', 'column' => 'article_translations.title', 'column_exists' => true],
                ['contract_field' => 'excerpt', 'column' => 'article_translations.excerpt', 'column_exists' => true],
                ['contract_field' => 'body_html', 'column' => 'article_translations.content', 'column_exists' => true],
                ['contract_field' => 'slug', 'column' => 'seo_entry_translations.slug_full', 'column_exists' => true],
                ['contract_field' => 'featured_media.url', 'column' => 'media_attachments.cover', 'column_exists' => true],
                ['contract_field' => 'meta.project_id', 'column' => 'articles.project_id', 'column_exists' => true],
            ],
            'suggested_field_map' => [],
            'suggested_defaults' => [
                'project_id' => '<ViTravel projects.id>',
            ],
            'notes' => [
                'Hub đa brand: bắt buộc defaults.project_id trên BaseOS Connect.',
                'Nội dung ghi translations (JSON blocks) + SEO slug_full; ảnh cover từ featured_media.url.',
            ],
        ];
    }

    public function setState(string $remoteId, string $state): array
    {
        $article = Article::withoutGlobalScope('project')->find($remoteId);
        if (! $article) {
            throw new ReceiverException('post.not_found', 'Bài không tồn tại.');
        }

        $project = $article->project_id
            ? Project::query()->find($article->project_id)
            : null;
        if (! $project) {
            throw new ReceiverException('post.invalid', 'Bài thiếu project_id.');
        }

        return ProjectContext::run($project, function () use ($article, $state, $project) {
            $this->forcePublicRoot($project);

            if ($state === 'trashed') {
                $article->delete();

                return $this->snapshot($article, 'trashed', $article->baseos_content_id ?? null, Language::defaultCode(), $project);
            }

            $published = $state === 'published';
            $article->forceFill([
                'status' => $published ? 'published' : 'draft',
                'published_at' => $published ? ($article->published_at ?? now()) : null,
            ])->save();

            $locale = Language::defaultCode();
            $entry = $article->seoEntry()->withoutGlobalScope('project')->first();
            if ($entry) {
                $languageId = Language::idByCode($locale);
                if ($languageId) {
                    $entry->translations()
                        ->where('language_id', $languageId)
                        ->update([
                            'status' => $published ? 'published' : 'draft',
                            'published_at' => $published ? now() : null,
                        ]);
                }
            }

            return $this->snapshot(
                $article->fresh(['seoEntry.translations']),
                $published ? 'published' : 'draft',
                $article->baseos_content_id ?? null,
                $locale,
                $project,
            );
        });
    }

    public function fetch(string $remoteId): array
    {
        $article = Article::withoutGlobalScope('project')->with(['seoEntry.translations', 'project'])->find($remoteId);
        if (! $article) {
            throw new ReceiverException('post.not_found', 'Bài không tồn tại.');
        }
        $project = $article->project ?? Project::query()->find($article->project_id);
        if (! $project) {
            throw new ReceiverException('post.invalid', 'Bài thiếu project.');
        }

        return ProjectContext::run($project, function () use ($article, $project) {
            $this->forcePublicRoot($project);
            $status = $article->status === 'published' ? 'published' : 'draft';

            return $this->snapshot($article, $status, $article->baseos_content_id ?? null, Language::defaultCode(), $project);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function find(array $data): array
    {
        $contentId = (string) ($data['content_id'] ?? '');
        if ($contentId === '' || ! Schema::hasColumn('articles', 'baseos_content_id')) {
            return ['found' => false];
        }

        $article = Article::withoutGlobalScope('project')
            ->with(['seoEntry.translations', 'project'])
            ->where('baseos_content_id', $contentId)
            ->first();
        if (! $article) {
            return ['found' => false];
        }

        $project = $article->project ?? Project::query()->find($article->project_id);
        if (! $project) {
            return ['found' => false];
        }

        return ProjectContext::run($project, function () use ($article, $project) {
            $this->forcePublicRoot($project);
            $snap = $this->snapshot(
                $article,
                $article->status === 'published' ? 'published' : 'draft',
                $article->baseos_content_id,
                Language::defaultCode(),
                $project,
            );
            $snap['found'] = true;

            return $snap;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolveUrl(array $data): array
    {
        $url = (string) ($data['url'] ?? '');
        if ($url === '') {
            return ['found' => false];
        }

        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        $slugFull = '/'.trim((string) $path, '/');
        if ($slugFull === '/') {
            return ['found' => false];
        }

        $slugVariants = array_values(array_unique([
            $slugFull,
            '/'.ltrim($slugFull, '/'),
            ltrim($slugFull, '/'),
        ]));

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $owner = $host !== '' ? \App\Support\ProjectHostResolver::findByHost($host) : null;
        $trans = SeoEntryTranslation::withoutGlobalScope('project')
            ->whereIn('slug_full', $slugVariants)
            ->when($owner, fn ($q) => $q->where('project_id', $owner->id))
            ->first();
        if (! $trans) {
            return ['found' => false];
        }

        $entry = $trans->seoEntry()->withoutGlobalScope('project')->first();
        if (! $entry || ! in_array((string) $entry->reference_type, ['article', Article::class], true)) {
            return ['found' => false];
        }

        $article = Article::withoutGlobalScope('project')
            ->with(['seoEntry.translations', 'project'])
            ->find($entry->reference_id);
        if (! $article) {
            return ['found' => false];
        }

        $project = $article->project ?? Project::query()->find($article->project_id);
        if (! $project) {
            return ['found' => false];
        }

        return ProjectContext::run($project, function () use ($article, $project) {
            $this->forcePublicRoot($project);
            $snap = $this->snapshot(
                $article,
                $article->status === 'published' ? 'published' : 'draft',
                $article->baseos_content_id ?? null,
                Language::defaultCode(),
                $project,
            );
            $snap['found'] = true;

            return $snap;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function rotateSecret(array $data): array
    {
        $new = (string) ($data['new_secret'] ?? '');
        if ($new === '' || strlen($new) < 16) {
            throw new ReceiverException('post.invalid', 'new_secret không hợp lệ.');
        }

        $connectionId = trim((string) ($data['_connection_id']
            ?? request()->attributes->get(CredentialStore::ATTR_CONNECTION_ID, '')
            ?? config('baseos-connect.connection_id', '')));

        /** @var CredentialStore $store */
        $store = app(CredentialStore::class);
        if ($connectionId !== '') {
            $store->put(
                $connectionId,
                $new,
                (string) config('baseos-connect.protocol', '2.1'),
                (string) config('baseos-connect.api_base', '') ?: null,
            );
        }
        if ($store->count() <= 1) {
            EnvWriter::put(base_path('.env'), ['BASEOS_CONNECT_SECRET' => $new]);
        }
        config(['baseos-connect.secret' => $new]);

        return ['ok' => true, 'rotated' => true];
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $content
     */
    private function resolveProject(array $options, array $content): Project
    {
        $projectId = (int) ($options['project_id']
            ?? $options['defaults']['project_id']
            ?? $content['meta']['project_id']
            ?? 0);

        if ($projectId > 0) {
            $project = Project::query()->active()->find($projectId);
            if ($project) {
                return $project;
            }
        }

        $host = strtolower((string) request()->getHost());
        $host = preg_replace('/:\d+$/', '', $host) ?: $host;
        if ($host !== '') {
            $domain = ProjectDomain::query()
                ->where('domain', $host)
                ->orWhere('domain', 'www.'.$host)
                ->orWhere('domain', preg_replace('/^www\./', '', $host))
                ->with('project')
                ->first();
            if ($domain?->project?->is_active) {
                return $domain->project;
            }

            $byPrimary = Project::query()->active()->where('primary_domain', $host)->first();
            if ($byPrimary) {
                return $byPrimary;
            }
        }

        throw new ReceiverException(
            'config.not_paired',
            'Thiếu project_id trong Connect defaults (BaseOS → Cấu hình đăng bài → Giá trị cố định: project_id=…).',
        );
    }

    private function findArticle(string $remoteId, string $contentId): ?Article
    {
        $q = Article::withoutGlobalScope('project');
        if ($contentId !== '' && Schema::hasColumn('articles', 'baseos_content_id')) {
            $found = (clone $q)->where('baseos_content_id', $contentId)->first();
            if ($found) {
                return $found;
            }
        }
        if ($remoteId !== '') {
            return (clone $q)->where('project_id', ProjectContext::id())->find($remoteId);
        }

        return null;
    }

    /** Bỏ hậu tố timestamp của slug nguồn; giữ slug đã có khi cập nhật. */
    private function cleanSlug(Article $article, string $source, int $languageId, ?int $parentId): string
    {
        $slug = Str::slug($source);
        $entryId = $article->seoEntry()->withoutGlobalScope('project')->value('id');
        if ($entryId) {
            $existing = (string) SeoEntryTranslation::withoutGlobalScope('project')
                ->where('seo_entry_id', $entryId)->where('language_id', $languageId)->value('slug');
            $bare = (string) preg_replace('/-\d{9,}$/', '', $slug);
            if ($existing !== '' && ($existing === $slug || preg_replace('/-\d{9,}$/', '', $existing) === $bare)) {
                return $existing;
            }
        }
        $bare = (string) preg_replace('/-\d{9,}$/', '', $slug);
        if ($bare === '' || $bare === $slug) {
            return $slug;
        }
        $prefix = $parentId ? (string) SeoEntryTranslation::withoutGlobalScope('project')
            ->where('seo_entry_id', $parentId)->where('language_id', $languageId)->value('slug_full') : '';
        $candidate = $bare;
        for ($i = 2; $i < 50; $i++) {
            $taken = SeoEntryTranslation::withoutGlobalScope('project')
                ->where('project_id', $article->project_id)
                ->where('language_id', $languageId)
                ->where('slug_full', rtrim($prefix, '/').'/'.$candidate)
                ->when($entryId, fn ($q) => $q->where('seo_entry_id', '!=', $entryId))
                ->exists();
            if (! $taken) {
                return $candidate;
            }
            $candidate = $bare.'-'.$i;
        }

        return $slug;
    }

    private function resolveSeoParentId(Article $article, string $locale): ?int
    {
        if ($article->blogCategory) {
            $cat = $article->blogCategory;
            $catSlug = $cat->translation($locale)?->slug
                ?? $cat->translation()?->slug
                ?? Str::slug((string) ($cat->translation($locale)?->name ?? 'category'));
            $catSeo = $this->seo->ensureSeoFor($cat, 'blog_category', $locale, [
                'slug' => $catSlug,
                'title' => $cat->translation($locale)?->name ?? $catSlug,
                'seo_title' => $cat->translation($locale)?->name ?? $catSlug,
                'status' => 'published',
                'parent_id' => $this->seo->ensureGuideHub($locale)->id,
            ]);

            return $catSeo->id;
        }

        return $this->seo->ensureGuideHub($locale)->id;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function resolveLocale(array $content): string
    {
        $locale = strtolower(trim((string) ($content['locale'] ?? '')));
        if ($locale !== '' && Language::idByCode($locale)) {
            return $locale;
        }

        return Language::defaultCode();
    }

    private function forcePublicRoot(Project $project): void
    {
        URL::forceRootUrl($this->publicBaseUrl($project));
    }

    private function publicBaseUrl(Project $project): string
    {
        $request = request();
        $reqHost = ProjectHostResolver::normalizeHost((string) $request->getHost());

        if (! ProjectHostResolver::enforcesCanonicalHost()
            && $reqHost !== ''
            && ProjectHostResolver::ownsHost($project, $reqHost)) {
            return rtrim($request->getSchemeAndHttpHost(), '/');
        }

        return ProjectHostResolver::canonicalBaseUrl($project);
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @param  array{has_title?: bool, has_body?: bool, has_featured?: bool, warnings?: list<string>}  $apply
     * @return array<string, mixed>
     */
    private function snapshot(
        Article $article,
        string $status,
        ?string $contentId,
        string $locale,
        Project $project,
        array $apply = [],
    ): array {
        $entry = $article->seoEntry()->withoutGlobalScope('project')->with('translations')->first();
        $languageId = Language::idByCode($locale);
        $trans = $languageId && $entry
            ? $entry->translations->firstWhere('language_id', $languageId)
            : null;

        $path = $trans && filled($trans->slug_full)
            ? seo_public_url($trans, $locale)
            : '/';

        if (! str_starts_with($path, 'http')) {
            $url = rtrim($this->publicBaseUrl($project), '/').'/'.ltrim($path, '/');
        } else {
            $url = $path;
        }

        $translation = $article->translationExact($locale) ?? $article->translation($locale);
        $hasTitle = filled($translation?->title);
        $rawContent = (string) ($translation?->content ?? '');
        $hasBody = $this->contentHasBody($rawContent);
        $hasFeatured = $article->mediaAttachments()->where('role', 'cover')->exists();

        return [
            'remote_id' => (string) $article->getKey(),
            'url' => $url,
            'status' => $status,
            'content_id' => $contentId,
            'modified_at' => optional($article->updated_at)->toIso8601String(),
            'found' => true,
            'apply' => array_merge([
                'storage_profile' => 'custom_handler',
                'has_title' => $hasTitle,
                'has_body' => $hasBody,
                'has_featured' => $hasFeatured,
                'warnings' => [],
            ], $apply),
        ];
    }

    private function attachFeaturedFromUrl(Article $article, string $url, string $slugHint): void
    {
        try {
            $response = Http::timeout(45)->withHeaders([
                'User-Agent' => 'BaseOS-Connect-ViTravel/1.0',
                'Accept' => 'image/*,*/*',
            ])->get($url);
            if (! $response->successful()) {
                return;
            }
            $binary = $response->body();
            if ($binary === '') {
                return;
            }

            $pathName = (string) (parse_url($url, PHP_URL_PATH) ?: 'cover.jpg');
            $basename = basename($pathName) ?: 'cover.jpg';
            if (! str_contains($basename, '.')) {
                $basename .= '.jpg';
            }
            $tmp = tempnam(sys_get_temp_dir(), 'bosimg');
            if ($tmp === false) {
                return;
            }
            file_put_contents($tmp, $binary);
            $file = new UploadedFile($tmp, $basename, $response->header('Content-Type') ?: null, null, true);

            $existing = $article->mediaAttachments()->where('role', 'cover')->with('media')->first();
            if ($existing) {
                $old = $existing->media;
                $existing->delete();
                if ($old) {
                    $this->media->deleteMediaIfOrphan($old);
                }
            }

            $media = $this->media->storeUploadedFile(
                $file,
                (string) config('media.articles', config('media.folder', 'vitravel/images')),
                null,
                Str::slug($slugHint) ?: null,
                'cover',
            );
            $article->mediaAttachments()->create([
                'media_id' => $media->id,
                'role' => 'cover',
                'sort' => 0,
            ]);
            @unlink($tmp);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function nullableString(mixed $value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }

        return mb_substr($s, 0, $max);
    }

    private function contentHasBody(string $raw): bool
    {
        $raw = trim($raw);
        if ($raw === '') {
            return false;
        }
        if ($raw[0] === '[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $block) {
                    if (! is_array($block)) {
                        continue;
                    }
                    $text = (string) ($block['text'] ?? '');
                    if ($text !== '' && trim(strip_tags($text)) !== '') {
                        return true;
                    }
                    foreach ((array) ($block['items'] ?? []) as $item) {
                        if (trim(strip_tags((string) $item)) !== '') {
                            return true;
                        }
                    }
                    if (filled($block['src'] ?? null)) {
                        return true;
                    }
                    $island = (string) ($block['html'] ?? '');
                    if (trim(strip_tags($island)) !== ''
                        || preg_match('/<(img|table|iframe|svg|video|pre)\b/i', $island)) {
                        return true;
                    }
                }

                return false;
            }
        }

        return trim(strip_tags($raw)) !== '';
    }

    private function bustHtmlCache(Article $article): void
    {
        try {
            $entry = $article->seoEntry()->withoutGlobalScope('project')->with('translations')->first();
            if (! $entry) {
                return;
            }
            $cache = app(HtmlCacheService::class);
            foreach (HtmlCacheService::keysForSeoEntry($entry) as $key) {
                $cache->clear($key);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

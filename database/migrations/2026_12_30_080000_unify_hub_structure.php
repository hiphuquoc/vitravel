<?php

use App\Models\Project;
use App\Support\ProjectHostResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Chuẩn hóa cấu trúc hub cố định và dọn dữ liệu SEO.
 * Mọi bản ghi bị xóa được lưu vào storage/app/migration-backups/.
 */
return new class extends Migration
{
    private const LEGACY_TABLES = [
        'tour_category' => 'tour_categories',
        'blog_category' => 'blog_categories',
        'article' => 'articles',
        'service_category' => 'service_categories',
        'service' => 'services',
        'team_member' => 'team_members',
        'package' => 'packages',
        'cruise_type' => 'cruise_types',
        'country' => 'countries',
        'static_page' => 'static_pages',
    ];

    /** @var array<string, list<array<string, mixed>>> */
    private array $backup = [];

    /** @var array<string, int> */
    private array $stats = [];

    public function up(): void
    {
        foreach (['projects', 'services', 'service_categories', 'static_pages', 'seo_entries', 'seo_entry_translations'] as $table) {
            if (! Schema::hasTable($table)) {
                return;
            }
        }
        if (! DB::table('projects')->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $this->detachLegacySeo();
            $this->mergeTransportHub();
            $this->completeNavigation();
            $this->repairPackageFaqs();
            $this->removeDuplicateArticles();
            $this->restoreParkedSlugs();
            $this->alignChildPaths();
            $this->cleanRedirects();
            $this->promoteProductionDomains();
            $this->writeBackup();
        });

        foreach ($this->stats as $key => $count) {
            echo "  {$key}: {$count}\n";
        }
    }

    public function down(): void
    {
        // Khôi phục thủ công từ storage/app/migration-backups/ nếu cần.
    }

    private function count(string $key, int $n = 1): void
    {
        if ($n > 0) {
            $this->stats[$key] = ($this->stats[$key] ?? 0) + $n;
        }
    }

    /** Sao lưu rồi xóa các dòng khớp điều kiện. */
    private function purge(string $table, \Illuminate\Database\Query\Builder $query): int
    {
        $rows = (clone $query)->get();
        if ($rows->isEmpty()) {
            return 0;
        }
        foreach ($rows as $row) {
            $this->backup[$table][] = (array) $row;
        }

        return $query->delete();
    }

    private function writeBackup(): void
    {
        if ($this->backup === [] || app()->runningUnitTests()) {
            return;
        }
        $dir = storage_path('app/migration-backups');
        File::ensureDirectoryExists($dir);
        $file = $dir.'/unify_hub_structure_'.date('Ymd_His').'.json';
        if (file_put_contents($file, json_encode($this->backup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false) {
            throw new RuntimeException('Không ghi được bản sao lưu migration.');
        }
    }

    private function dropSeoEntry(int $entryId): void
    {
        DB::table('seo_entries')->where('parent_id', $entryId)->update(['parent_id' => null]);
        $this->purge('seo_entry_translations', DB::table('seo_entry_translations')->where('seo_entry_id', $entryId));
        $this->purge('seo_entries', DB::table('seo_entries')->where('id', $entryId));
    }

    private function dropStaticPage(int $pageId): void
    {
        foreach (DB::table('seo_entries')->where('reference_type', 'static_page')->where('reference_id', $pageId)->pluck('id') as $id) {
            $this->dropSeoEntry((int) $id);
        }
        $this->purge('static_page_translations', DB::table('static_page_translations')->where('static_page_id', $pageId));
        $this->purge('static_pages', DB::table('static_pages')->where('id', $pageId));
    }

    /** SEO của bản ghi legacy (project_id NULL) bị gắn nhầm vào một dự án. */
    private function detachLegacySeo(): void
    {
        foreach (self::LEGACY_TABLES as $type => $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'project_id')) {
                continue;
            }
            $ids = DB::table('seo_entries as e')
                ->join($table.' as m', 'm.id', '=', 'e.reference_id')
                ->where('e.reference_type', $type)
                ->whereNotNull('e.project_id')
                ->whereNull('m.project_id')
                ->pluck('e.id');
            foreach ($ids->chunk(500) as $chunk) {
                $list = $chunk->all();
                foreach (DB::table('seo_entries')->whereIn('id', $list)->get(['id', 'project_id', 'parent_id']) as $row) {
                    $this->backup['seo_entries_detached'][] = (array) $row;
                }
                DB::table('seo_entry_translations')->whereIn('seo_entry_id', $list)->update(['project_id' => null]);
                DB::table('seo_entries')->whereIn('id', $list)->update(['project_id' => null]);
                $this->count('legacy_seo_detached', count($list));
            }
        }

        // Con legacy không treo dưới cha của dự án thật.
        $orphanParents = DB::table('seo_entries as c')
            ->join('seo_entries as p', 'p.id', '=', 'c.parent_id')
            ->whereNull('c.project_id')
            ->whereNotNull('p.project_id')
            ->pluck('c.id');
        if ($orphanParents->isNotEmpty()) {
            DB::table('seo_entries')->whereIn('id', $orphanParents->all())->update(['parent_id' => null]);
        }

        // Trang listing_faqs trùng: gỡ trang chỉ chứa FAQ legacy.
        if (! Schema::hasTable('faqs')) {
            return;
        }
        $groups = DB::table('static_pages')->whereNotNull('project_id')->where('template', 'listing_faqs')
            ->get(['id', 'project_id'])->groupBy('project_id');
        foreach ($groups as $projectId => $pages) {
            if ($pages->count() < 2) {
                continue;
            }
            $hasReal = fn (int $id): bool => DB::table('faqs')->where('faqable_type', 'static_page')
                ->where('faqable_id', $id)->where('project_id', $projectId)->exists();
            $real = $pages->filter(fn ($p) => $hasReal((int) $p->id));
            if ($real->isEmpty()) {
                continue;
            }
            foreach ($pages->diffKeys($real) as $page) {
                $this->backup['static_pages_detached'][] = (array) $page;
                DB::table('static_pages')->where('id', $page->id)->update(['project_id' => null]);
                $this->count('legacy_faq_page_detached');
            }
        }
    }

    private function mergeTransportHub(): void
    {
        $langs = DB::table('languages')->get(['id', 'code', 'is_default'])->keyBy('id');

        foreach (DB::table('projects')->pluck('id') as $projectId) {
            $projectId = (int) $projectId;
            $ferry = DB::table('static_pages')->where('project_id', $projectId)->where('template', 'ferries_hub')->orderBy('id')->first();
            $train = DB::table('static_pages')->where('project_id', $projectId)->where('template', 'trains_hub')->orderBy('id')->first();

            if ($ferry && $train) {
                $ferryUse = $this->clusterUsage($projectId, 'ferry');
                $trainUse = $this->clusterUsage($projectId, 'train');
                $keepFerry = $ferryUse > $trainUse
                    || ($ferryUse === $trainUse && $this->hubWeight($ferry) > $this->hubWeight($train));
                [$keep, $drop] = $keepFerry ? [$ferry, $train] : [$train, $ferry];
                $this->foldHub($projectId, $keep, $drop, $langs);
                $this->count($keepFerry ? 'hub_kept_ferry' : 'hub_kept_train');
            } elseif ($ferry) {
                $this->count('hub_renamed_ferry');
            }

            DB::table('static_pages')->where('project_id', $projectId)->where('template', 'ferries_hub')->update(['template' => 'trains_hub']);
            DB::table('seo_entries')->where('project_id', $projectId)->where('type', 'ferries_hub')->update(['type' => 'trains_hub']);
        }

        DB::table('static_pages')->where('template', 'ferries_hub')->update(['template' => 'trains_hub']);
        DB::table('seo_entries')->where('type', 'ferries_hub')->update(['type' => 'trains_hub']);

        foreach (DB::table('service_categories')->where('cluster', 'ferry')->get(['id', 'project_id', 'slug']) as $cat) {
            $slug = (string) $cat->slug;
            $taken = fn (string $s): bool => DB::table('service_categories')
                ->where('project_id', $cat->project_id)->where('cluster', 'train')->where('slug', $s)->exists();
            if ($taken($slug)) {
                $slug .= '-'.$cat->id;
            }
            DB::table('service_categories')->where('id', $cat->id)->update(['cluster' => 'train', 'slug' => $slug]);
            $this->count('service_categories_moved');
        }
        $this->count('services_moved', DB::table('services')->where('cluster', 'ferry')->update(['cluster' => 'train']));
    }

    private function clusterUsage(int $projectId, string $cluster): int
    {
        return DB::table('services')->where('project_id', $projectId)->where('cluster', $cluster)->count()
            + DB::table('service_categories')->where('project_id', $projectId)->where('cluster', $cluster)->count();
    }

    private function hubWeight(object $page): int
    {
        $weight = ($page->banner_media_id ? 10000 : 0) + ($page->cover_media_id ? 10000 : 0);
        foreach (DB::table('static_page_translations')->where('static_page_id', $page->id)->get() as $t) {
            $weight += strlen((string) ($t->body ?? '')) + strlen((string) ($t->seo_body ?? ''));
        }

        return $weight;
    }

    private function foldHub(int $projectId, object $keep, object $drop, \Illuminate\Support\Collection $langs): void
    {
        $media = [];
        foreach (['banner_media_id', 'cover_media_id'] as $col) {
            if (! $keep->{$col} && $drop->{$col}) {
                $media[$col] = $drop->{$col};
            }
        }
        if ($media !== []) {
            DB::table('static_pages')->where('id', $keep->id)->update($media);
        }

        $keepLangs = DB::table('static_page_translations')->where('static_page_id', $keep->id)->pluck('language_id')->all();
        DB::table('static_page_translations')->where('static_page_id', $drop->id)
            ->whereNotIn('language_id', $keepLangs ?: [0])->update(['static_page_id' => $keep->id]);

        if (Schema::hasTable('faqs')) {
            DB::table('faqs')->where('faqable_type', 'static_page')->where('faqable_id', $drop->id)->update(['faqable_id' => $keep->id]);
        }

        $keepSeo = DB::table('seo_entries')->where('reference_type', 'static_page')->where('reference_id', $keep->id)->first();
        $dropSeo = DB::table('seo_entries')->where('reference_type', 'static_page')->where('reference_id', $drop->id)->first();

        if ($keepSeo && $dropSeo) {
            $keepPaths = DB::table('seo_entry_translations')->where('seo_entry_id', $keepSeo->id)->pluck('slug_full', 'language_id');
            $dropPaths = DB::table('seo_entry_translations')->where('seo_entry_id', $dropSeo->id)->get()->keyBy('language_id');

            foreach ($dropPaths as $langId => $t) {
                if (! isset($keepPaths[$langId])) {
                    DB::table('seo_entry_translations')->where('id', $t->id)->update(['seo_entry_id' => $keepSeo->id]);
                    $keepPaths[$langId] = $t->slug_full;
                    unset($dropPaths[$langId]);
                }
            }

            foreach (DB::table('seo_entries')->where('parent_id', $dropSeo->id)->pluck('id') as $childId) {
                DB::table('seo_entries')->where('id', $childId)->update(['parent_id' => $keepSeo->id]);
                foreach ($dropPaths as $langId => $t) {
                    $this->repath((int) $childId, $projectId, (int) $langId, (string) $t->slug_full, (string) $keepPaths[$langId], $langs);
                }
            }

            $redirects = [];
            foreach ($dropPaths as $langId => $t) {
                $redirects[] = [(string) $t->slug_full, (string) $keepPaths[$langId], (int) $langId];
            }
            $this->dropStaticPage((int) $drop->id);
            foreach ($redirects as [$old, $new, $langId]) {
                $this->redirect($projectId, $old, $new, $langId, $langs);
            }

            return;
        }

        if ($dropSeo && ! $keepSeo) {
            DB::table('seo_entries')->where('id', $dropSeo->id)->update(['reference_id' => $keep->id]);
        }
        $this->dropStaticPage((int) $drop->id);
    }

    private function repath(int $entryId, int $projectId, int $langId, string $oldPrefix, string $newPrefix, \Illuminate\Support\Collection $langs): void
    {
        $t = DB::table('seo_entry_translations')->where('seo_entry_id', $entryId)->where('language_id', $langId)->first();
        if ($t && str_starts_with((string) $t->slug_full, rtrim($oldPrefix, '/').'/')) {
            $new = rtrim($newPrefix, '/').substr((string) $t->slug_full, strlen(rtrim($oldPrefix, '/')));
            if (! $this->slugTaken($projectId, $langId, $new)) {
                DB::table('seo_entry_translations')->where('id', $t->id)->update(['slug_full' => $new]);
                $this->redirect($projectId, (string) $t->slug_full, $new, $langId, $langs);
            }
        }
        foreach (DB::table('seo_entries')->where('parent_id', $entryId)->pluck('id') as $child) {
            $this->repath((int) $child, $projectId, $langId, $oldPrefix, $newPrefix, $langs);
        }
    }

    private function slugTaken(int $projectId, int $langId, string $path): bool
    {
        return DB::table('seo_entry_translations')->where('project_id', $projectId)
            ->where('language_id', $langId)->where('slug_full', $path)->exists();
    }

    private function redirect(int $projectId, string $old, string $new, int $langId, \Illuminate\Support\Collection $langs, string $stat = 'hub_redirects_added'): void
    {
        if (! Schema::hasTable('redirect_info') || $old === $new || str_starts_with(ltrim($old, '/'), '__')) {
            return;
        }
        $lang = $langs[$langId] ?? null;
        $prefix = $lang && ! $lang->is_default ? '/'.$lang->code : '';
        $from = $prefix.'/'.ltrim($old, '/');
        $to = $prefix.'/'.ltrim($new, '/');
        DB::table('redirect_info')->where('project_id', $projectId)->whereIn('url_old', [$from, $to])->delete();
        DB::table('redirect_info')->insert(['project_id' => $projectId, 'url_old' => $from, 'url_new' => $to]);
        DB::table('redirect_info')->where('project_id', $projectId)->where('url_new', $from)->update(['url_new' => $to]);
        $this->count($stat);
    }

    /** Mỗi dự án có menu tùy chỉnh đều có đủ 5 mục cụm dịch vụ. */
    private function completeNavigation(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }
        $langId = DB::table('languages')->where('is_default', 1)->value('id') ?? DB::table('languages')->min('id');
        $now = now();

        foreach (DB::table('navigation_items')->distinct()->pluck('project_id') as $projectId) {
            $items = DB::table('navigation_items')->where('project_id', $projectId)->where('zone', 'main')
                ->where('kind', 'service_cluster')->get();
            $ferry = $items->firstWhere('reference', 'ferry');
            if ($ferry) {
                $train = $items->firstWhere('reference', 'train');
                if ($train) {
                    $drop = ($ferry->is_active && ! $train->is_active) ? $train : $ferry;
                    $this->purge('navigation_item_translations', DB::table('navigation_item_translations')->where('navigation_item_id', $drop->id));
                    $this->purge('navigation_items', DB::table('navigation_items')->where('id', $drop->id));
                }
                DB::table('navigation_items')->where('project_id', $projectId)->where('kind', 'service_cluster')
                    ->where('reference', 'ferry')->update(['reference' => 'train', 'item_key' => 'svc_train']);
                $this->count('nav_renamed');
            }

            $present = DB::table('navigation_items')->where('project_id', $projectId)->where('zone', 'main')
                ->where('kind', 'service_cluster')->pluck('reference')->all();
            $sort = (int) DB::table('navigation_items')->where('project_id', $projectId)->where('zone', 'main')->max('sort');
            foreach ((array) config('services_catalog.clusters', []) as $code => $cfg) {
                if (in_array($code, $present, true)) {
                    continue;
                }
                $id = DB::table('navigation_items')->insertGetId([
                    'project_id' => $projectId,
                    'zone' => 'main',
                    'kind' => 'service_cluster',
                    'item_key' => 'svc_'.$code,
                    'reference' => $code,
                    'config' => json_encode(['show_in_main_bar' => true, 'category_slugs' => []]),
                    'sort' => ++$sort,
                    'is_active' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('navigation_item_translations')->insert([
                    'project_id' => $projectId,
                    'navigation_item_id' => $id,
                    'language_id' => $langId,
                    'label' => $cfg['nav_label'],
                    'lead_label' => 'Tất cả '.mb_strtolower((string) $cfg['nav_label']),
                    'meta' => $cfg['label'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $this->count('nav_added_hidden');
            }
        }
    }

    /** FAQ tour lưu sai morph type: giữ lần lưu mới nhất của mỗi tour. */
    private function repairPackageFaqs(): void
    {
        if (! Schema::hasTable('faqs') || ! Schema::hasTable('packages')) {
            return;
        }
        $legacy = 'App\\Models\\Package';
        $rows = DB::table('faqs')->where('faqable_type', $legacy)->orderBy('id')->get();
        if ($rows->isEmpty()) {
            return;
        }
        $packages = DB::table('packages')->whereIn('id', $rows->pluck('faqable_id')->unique()->all())->pluck('id')->flip();
        $drop = [];
        $keep = [];

        foreach ($rows->groupBy('faqable_id') as $packageId => $faqs) {
            $existing = DB::table('faqs')->where('faqable_type', 'package')->where('faqable_id', $packageId)->max('id');
            if (! isset($packages[$packageId]) || ($existing && $existing > $faqs->max('id'))) {
                array_push($drop, ...$faqs->pluck('id')->all());

                continue;
            }
            // Lần lưu cuối bắt đầu từ dòng sort=0 mới nhất.
            $start = $faqs->where('sort', 0)->max('id') ?? $faqs->min('id');
            foreach ($faqs as $faq) {
                if ($faq->id >= $start) {
                    $keep[] = $faq->id;
                } else {
                    $drop[] = $faq->id;
                }
            }
            if ($existing) {
                array_push($drop, ...DB::table('faqs')->where('faqable_type', 'package')->where('faqable_id', $packageId)->pluck('id')->all());
            }
        }

        foreach (array_chunk($drop, 500) as $chunk) {
            $this->purge('faq_translations', DB::table('faq_translations')->whereIn('faq_id', $chunk));
            $this->count('faq_duplicates_removed', $this->purge('faqs', DB::table('faqs')->whereIn('id', $chunk)));
        }
        foreach (array_chunk($keep, 500) as $chunk) {
            $this->count('faq_restored', DB::table('faqs')->whereIn('id', $chunk)->update(['faqable_type' => 'package']));
        }
    }

    /** Bài viết trùng hoàn toàn mà URL đã bị park. */
    private function removeDuplicateArticles(): void
    {
        if (! Schema::hasTable('articles') || ! Schema::hasTable('article_translations')) {
            return;
        }
        $entries = DB::table('seo_entries as e')
            ->join('seo_entry_translations as t', 't.seo_entry_id', '=', 'e.id')
            ->where('e.type', 'article')
            ->whereNotNull('e.project_id')
            ->where('t.slug_full', 'like', '/__orphaned-%')
            ->distinct()->get(['e.id', 'e.reference_id', 'e.project_id']);

        foreach ($entries as $entry) {
            $live = DB::table('seo_entry_translations')->where('seo_entry_id', $entry->id)
                ->where('slug_full', 'not like', '/__orphaned-%')->exists();
            if ($live) {
                continue;
            }
            $mine = $this->articleSignature((int) $entry->reference_id);
            if ($mine === null) {
                continue;
            }
            $first = DB::table('article_translations')->where('article_id', $entry->reference_id)->first();
            $candidates = DB::table('article_translations as t')
                ->join('articles as a', 'a.id', '=', 't.article_id')
                ->where('a.project_id', $entry->project_id)
                ->where('a.id', '!=', $entry->reference_id)
                ->where('t.language_id', $first->language_id)
                ->where('t.title', $first->title)
                ->pluck('a.id');
            $twin = null;
            foreach ($candidates as $cid) {
                $hasLive = DB::table('seo_entries as e')->join('seo_entry_translations as t', 't.seo_entry_id', '=', 'e.id')
                    ->where('e.type', 'article')->where('e.reference_id', $cid)
                    ->where('t.status', 'published')->where('t.slug_full', 'not like', '/__orphaned-%')->exists();
                if ($hasLive && $this->articleSignature((int) $cid) === $mine) {
                    $twin = (int) $cid;
                    break;
                }
            }
            if ($twin === null) {
                continue;
            }
            $id = (int) $entry->reference_id;
            if (Schema::hasTable('comments') && DB::table('comments')->where('article_id', $id)->exists()) {
                continue;
            }
            if (Schema::hasTable('media_attachments')) {
                $q = DB::table('media_attachments')->where('mediable_type', 'article')->where('mediable_id', $id);
                if ($q->exists()) {
                    if (DB::table('media_attachments')->where('mediable_type', 'article')->where('mediable_id', $twin)->exists()) {
                        continue;
                    }
                    $q->update(['mediable_id' => $twin]);
                }
            }
            if (Schema::hasTable('faqs')) {
                $faqIds = DB::table('faqs')->where('faqable_type', 'article')->where('faqable_id', $id)->pluck('id')->all();
                if ($faqIds !== []) {
                    if (DB::table('faqs')->where('faqable_type', 'article')->where('faqable_id', $twin)->exists()) {
                        $this->purge('faq_translations', DB::table('faq_translations')->whereIn('faq_id', $faqIds));
                        $this->purge('faqs', DB::table('faqs')->whereIn('id', $faqIds));
                    } else {
                        DB::table('faqs')->whereIn('id', $faqIds)->update(['faqable_id' => $twin]);
                    }
                }
            }
            foreach (['article_content_type_tag', 'article_keyword_tag', 'article_package', 'article_related', 'article_translations'] as $table) {
                if (Schema::hasTable($table)) {
                    $this->purge($table, DB::table($table)->where('article_id', $id));
                }
            }
            if (Schema::hasTable('article_related')) {
                $this->purge('article_related', DB::table('article_related')->where('related_article_id', $id));
            }
            $this->dropSeoEntry((int) $entry->id);
            $this->count('duplicate_articles_removed', $this->purge('articles', DB::table('articles')->where('id', $id)));
        }
    }

    private function articleSignature(int $id): ?string
    {
        $rows = DB::table('article_translations')->where('article_id', $id)->orderBy('language_id')
            ->get(['language_id', 'title', 'excerpt', 'content']);

        return $rows->isEmpty() ? null : md5(json_encode($rows->map(fn ($r) => (array) $r)->all()));
    }

    /** Khôi phục URL bị park của nội dung đang xuất bản. */
    private function restoreParkedSlugs(): void
    {
        $defaultLang = (int) (DB::table('languages')->where('is_default', 1)->value('id') ?? 1);
        $rows = DB::table('seo_entry_translations as t')
            ->join('seo_entries as e', 'e.id', '=', 't.seo_entry_id')
            ->whereNotNull('t.project_id')
            ->where('t.status', 'published')
            ->where('t.slug_full', 'like', '/__orphaned-%')
            ->orderBy('e.level')->orderBy('t.id')
            ->get(['t.id', 't.project_id', 't.language_id', 't.slug', 't.slug_full', 'e.id as entry_id', 'e.parent_id']);

        foreach ($rows as $row) {
            $projectId = (int) $row->project_id;
            $langId = (int) $row->language_id;
            $prefix = '';
            if ($row->parent_id) {
                $prefix = (string) DB::table('seo_entry_translations')->where('seo_entry_id', $row->parent_id)
                    ->where('language_id', $langId)->value('slug_full');
                if ($prefix === '' || str_starts_with($prefix, '/__')) {
                    continue;
                }
            }
            $slug = (string) $row->slug;
            $path = rtrim($prefix, '/').'/'.$slug;
            if ($this->slugTaken($projectId, $langId, $path)) {
                $alt = (string) DB::table('seo_entry_translations')->where('seo_entry_id', $row->entry_id)
                    ->where('language_id', $defaultLang)->value('slug');
                $slug = $alt !== '' && $alt !== $slug ? $alt : $slug.'-'.$row->entry_id;
                $path = rtrim($prefix, '/').'/'.$slug;
                if ($this->slugTaken($projectId, $langId, $path)) {
                    $slug .= '-'.$row->entry_id;
                    $path = rtrim($prefix, '/').'/'.$slug;
                }
                if ($this->slugTaken($projectId, $langId, $path)) {
                    continue;
                }
            }
            $this->backup['seo_slugs_restored'][] = (array) $row;
            DB::table('seo_entry_translations')->where('id', $row->id)->update(['slug' => $slug, 'slug_full' => $path]);
            $this->count('parked_slugs_restored');
        }
    }

    /** Đưa slug_full của trang con về đúng tiền tố của trang cha, kèm 301. */
    private function alignChildPaths(): void
    {
        $langs = DB::table('languages')->get(['id', 'code', 'is_default'])->keyBy('id');
        $defaultLang = (int) ($langs->firstWhere('is_default', 1)?->id ?? 1);
        for ($pass = 0; $pass < 4; $pass++) {
            $fixed = 0;
            $rows = DB::table('seo_entry_translations as t')
                ->join('seo_entries as e', 'e.id', '=', 't.seo_entry_id')
                ->join('seo_entry_translations as p', fn ($j) => $j->on('p.seo_entry_id', '=', 'e.parent_id')->on('p.language_id', '=', 't.language_id'))
                ->whereNotNull('t.project_id')
                ->where('t.status', 'published')
                ->orderBy('e.level')->orderBy('t.id')
                ->get(['t.id', 't.seo_entry_id', 't.project_id', 't.language_id', 't.slug', 't.slug_full', 'p.slug_full as parent_full']);
            foreach ($rows as $row) {
                $old = (string) $row->slug_full;
                $parent = rtrim((string) $row->parent_full, '/');
                if ($parent === '' || ! filled($row->slug) || str_starts_with($old, '/__') || str_starts_with($parent, '/__')) {
                    continue;
                }
                $slug = ltrim((string) $row->slug, '/');
                $new = $parent.'/'.$slug;
                if ($new === $old) {
                    continue;
                }
                if ($this->slugTaken((int) $row->project_id, (int) $row->language_id, $new)) {
                    $alt = (string) DB::table('seo_entry_translations')->where('seo_entry_id', $row->seo_entry_id)
                        ->where('language_id', $defaultLang)->value('slug');
                    $slug = $alt !== '' && $alt !== $slug ? $alt : $slug.'-'.$row->seo_entry_id;
                    $new = $parent.'/'.$slug;
                    if ($this->slugTaken((int) $row->project_id, (int) $row->language_id, $new)) {
                        $slug .= '-'.$row->seo_entry_id;
                        $new = $parent.'/'.$slug;
                    }
                    if ($this->slugTaken((int) $row->project_id, (int) $row->language_id, $new)) {
                        continue;
                    }
                }
                $this->backup['seo_paths_aligned'][] = (array) $row;
                DB::table('seo_entry_translations')->where('id', $row->id)->update(['slug' => $slug, 'slug_full' => $new]);
                $this->redirect((int) $row->project_id, $old, $new, (int) $row->language_id, $langs, 'path_redirects_added');
                $fixed++;
            }
            $this->count('seo_paths_aligned', $fixed);
            if ($fixed === 0) {
                break;
            }
        }
    }

    private function cleanRedirects(): void
    {
        if (! Schema::hasTable('redirect_info')) {
            return;
        }
        $this->count('redirects_parked_removed', $this->purge('redirect_info', DB::table('redirect_info')->where(function ($q): void {
            $q->where('url_old', 'like', '%__orphaned-%')->orWhere('url_new', 'like', '%__orphaned-%')
                ->orWhere('url_old', 'like', '%__trashed-%')->orWhere('url_new', 'like', '%__trashed-%')
                ->orWhereColumn('url_old', 'url_new');
        })));

        $langs = DB::table('languages')->where('is_default', 0)->pluck('id', 'code');
        $defaultLang = (int) (DB::table('languages')->where('is_default', 1)->value('id') ?? 1);

        foreach (DB::table('redirect_info')->whereNotNull('project_id')->distinct()->pluck('project_id') as $projectId) {
            $projectId = (int) $projectId;
            $rows = DB::table('redirect_info')->where('project_id', $projectId)->orderBy('id')->get();
            $byOld = [];
            $dupes = [];
            foreach ($rows as $r) {
                if (isset($byOld[$r->url_old])) {
                    $dupes[] = $byOld[$r->url_old]->id;
                }
                $byOld[$r->url_old] = $r;
            }
            foreach (array_chunk($dupes, 500) as $chunk) {
                $this->count('redirects_duplicate_removed', $this->purge('redirect_info', DB::table('redirect_info')->whereIn('id', $chunk)));
            }

            $live = [];
            foreach (DB::table('seo_entry_translations')->where('project_id', $projectId)->where('status', 'published')
                ->get(['language_id', 'slug_full']) as $t) {
                $live[$t->language_id.'|/'.ltrim((string) $t->slug_full, '/')] = true;
            }
            $isLive = function (string $path) use ($live, $langs, $defaultLang): bool {
                $parts = explode('/', trim($path, '/'), 2);
                if (isset($parts[1]) && isset($langs[$parts[0]])) {
                    return isset($live[$langs[$parts[0]].'|/'.$parts[1]]);
                }

                return isset($live[$defaultLang.'|/'.trim($path, '/')]);
            };

            foreach ($byOld as $old => $r) {
                $target = (string) $r->url_new;
                $seen = [$old => true];
                while (isset($byOld[$target]) && ! isset($seen[$target]) && ! $isLive($target)) {
                    $seen[$target] = true;
                    $target = (string) $byOld[$target]->url_new;
                }
                if ($target !== $r->url_new && ! isset($seen[$target])) {
                    $this->backup['redirects_flattened'][] = (array) $r;
                    DB::table('redirect_info')->where('id', $r->id)->update(['url_new' => $target]);
                    $this->count('redirects_flattened');
                }
            }
        }
    }

    /** Trên production, đặt domain thật làm primary thay cho .dev. */
    private function promoteProductionDomains(): void
    {
        if (! app()->environment('production') || ! Schema::hasTable('project_domains')) {
            return;
        }
        foreach (Project::query()->get() as $project) {
            $primary = (string) $project->primary_domain;
            if ($primary === '' || ! ProjectHostResolver::isDevHost($primary)) {
                continue;
            }
            $host = (string) parse_url(ProjectHostResolver::canonicalBaseUrl($project), PHP_URL_HOST);
            if ($host === '' || ProjectHostResolver::isDevHost($host)
                || ! DB::table('project_domains')->where('project_id', $project->id)->where('domain', $host)->exists()) {
                continue;
            }
            $this->backup['projects_primary_domain'][] = ['id' => $project->id, 'primary_domain' => $primary];
            DB::table('projects')->where('id', $project->id)->update(['primary_domain' => $host]);
            DB::table('project_domains')->where('project_id', $project->id)->update(['is_primary' => 0]);
            DB::table('project_domains')->where('project_id', $project->id)->where('domain', $host)->update(['is_primary' => 1]);
            $this->count('primary_domains_promoted');
        }
    }
};

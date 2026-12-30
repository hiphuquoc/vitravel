<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Language;
use App\Models\Project;
use App\Support\HubRegistry;
use App\Support\ProjectContext;
use App\Support\SchemaMemo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Xác định trang ở ngôn ngữ phụ có nội dung dịch thật hay chỉ có bản ghi SEO.
 * Trang chi tiết cần bản dịch của chính nó; hub và danh mục cần ít nhất một mục đã dịch.
 */
final class TranslatedContent
{
    /** @var array<int, array<int, array<string, true|array<int, true>>>|null> */
    private static array $memo = [];

    /**
     * language_id => [type => true | [reference_id => true]].
     * null khi schema không đủ để đánh giá.
     *
     * @return array<int, array<string, true|array<int, true>>>|null
     */
    public static function map(?int $projectId = null): ?array
    {
        $projectId ??= ProjectContext::id();
        if (! $projectId) {
            return null;
        }
        if (array_key_exists($projectId, self::$memo)) {
            return self::$memo[$projectId];
        }
        foreach (['packages', 'package_translations', 'services', 'service_translations', 'articles', 'article_translations'] as $table) {
            if (! SchemaMemo::hasTable($table)) {
                return self::$memo[$projectId] = null;
            }
        }

        $map = app()->runningInConsole()
            ? self::build($projectId)
            : Cache::remember('seo:translated:'.$projectId, 600, static fn (): array => self::build($projectId));

        return self::$memo[$projectId] = (array) $map;
    }

    public static function forget(int $projectId): void
    {
        unset(self::$memo[$projectId]);
        Cache::forget('seo:translated:'.$projectId);
    }

    /** Trang SEO có nội dung thật ở ngôn ngữ này. */
    public static function has(string $type, int $referenceId, int $languageId, ?int $projectId = null): bool
    {
        if ($languageId === (int) Language::idByCode(Language::defaultCode())) {
            return true;
        }
        $map = self::map($projectId);
        if ($map === null) {
            return true;
        }
        $types = $map[$languageId] ?? null;
        if ($types === null) {
            return false;
        }
        if ($type === 'static_page') {
            return true;
        }
        $set = $types[$type] ?? null;

        return $set === true || (is_array($set) && isset($set[$referenceId]));
    }

    /** @return array<int, array<string, true|array<int, true>>> */
    private static function build(int $projectId): array
    {
        $default = (int) Language::idByCode(Language::defaultCode());
        $project = ProjectContext::id() === $projectId ? ProjectContext::get() : Project::query()->find($projectId);
        $off = $project ? array_fill_keys(HubRegistry::disabled($project), true) : [];
        $map = [];

        $rows = static fn (string $table, string $trans, string $fk, array $cols) => DB::table($trans.' as t')
            ->join($table.' as m', 'm.id', '=', 't.'.$fk)
            ->where('m.project_id', $projectId)
            ->where('m.status', 'published')
            ->where('t.language_id', '!=', $default)
            ->whereNotNull('t.title')
            ->where('t.title', '!=', '')
            ->get(array_merge(['t.language_id as lang', 'm.id'], array_map(static fn ($c) => 'm.'.$c, $cols)));

        $packages = $rows('packages', 'package_translations', 'package_id', ['type', 'country_id', 'cruise_type']);
        $cruiseTypes = SchemaMemo::hasTable('cruise_types') && $packages->contains('type', 'cruise')
            ? DB::table('cruise_types')->where('project_id', $projectId)->pluck('id', 'slug')->all() : [];
        $packageIds = $packages->pluck('id')->unique()->values()->all();
        $countries = self::pivot('package_country', 'package_id', 'country_id', $packageIds);
        $categories = self::pivot('package_tour_category', 'package_id', 'tour_category_id', $packageIds);
        foreach ($packages as $r) {
            $lang = (int) $r->lang;
            $id = (int) $r->id;
            if ($r->type === 'cruise') {
                if (isset($off['cruises_hub'])) {
                    continue;
                }
                $map[$lang]['package_cruise'][$id] = true;
                $map[$lang]['cruises_hub'] = true;
                if (isset($cruiseTypes[(string) $r->cruise_type])) {
                    $map[$lang]['cruise_type'][(int) $cruiseTypes[(string) $r->cruise_type]] = true;
                }

                continue;
            }
            if (isset($off['tours_hub'])) {
                continue;
            }
            $map[$lang]['package_tour'][$id] = true;
            $map[$lang]['tours_hub'] = true;
            foreach (array_merge($countries[$id] ?? [], $r->country_id ? [(int) $r->country_id] : []) as $cid) {
                $map[$lang]['country'][$cid] = true;
            }
            foreach ($categories[$id] ?? [] as $cid) {
                $map[$lang]['tour_category'][$cid] = true;
            }
        }

        $services = $rows('services', 'service_translations', 'service_id', ['cluster', 'service_category_id']);
        $serviceCats = self::pivot('service_category_service', 'service_id', 'service_category_id', $services->pluck('id')->unique()->values()->all());
        foreach ($services as $r) {
            $hub = HubRegistry::hubForCluster((string) $r->cluster);
            if ($hub === null || isset($off[$hub])) {
                continue;
            }
            $lang = (int) $r->lang;
            $id = (int) $r->id;
            $map[$lang]['service'][$id] = true;
            $map[$lang][$hub] = true;
            foreach (array_merge($serviceCats[$id] ?? [], $r->service_category_id ? [(int) $r->service_category_id] : []) as $cid) {
                $map[$lang]['service_category'][$cid] = true;
            }
        }

        if (! isset($off['guide_hub'])) {
            foreach ($rows('articles', 'article_translations', 'article_id', ['blog_category_id']) as $r) {
                $lang = (int) $r->lang;
                $map[$lang]['article'][(int) $r->id] = true;
                $map[$lang]['guide_hub'] = true;
                if ($r->blog_category_id) {
                    $map[$lang]['blog_category'][(int) $r->blog_category_id] = true;
                }
            }
        }

        if ($map !== [] && ! isset($off['team_hub']) && SchemaMemo::hasTable('team_member_translations')) {
            $members = DB::table('team_member_translations as t')
                ->join('team_members as m', 'm.id', '=', 't.team_member_id')
                ->where('m.project_id', $projectId)
                ->where('m.is_active', 1)
                ->whereIn('t.language_id', array_keys($map))
                ->get(['t.language_id', 'm.id']);
            foreach ($members as $r) {
                $map[(int) $r->language_id]['team_member'][(int) $r->id] = true;
                $map[(int) $r->language_id]['team_hub'] = true;
            }
        }

        return $map;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, list<int>>
     */
    private static function pivot(string $table, string $from, string $to, array $ids): array
    {
        if ($ids === [] || ! SchemaMemo::hasTable($table)) {
            return [];
        }
        $out = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            foreach (DB::table($table)->whereIn($from, $chunk)->get([$from, $to]) as $r) {
                $out[(int) $r->{$from}][] = (int) $r->{$to};
            }
        }

        return $out;
    }
}

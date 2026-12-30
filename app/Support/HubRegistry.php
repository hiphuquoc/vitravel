<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Cấu trúc hub cố định dùng chung cho mọi dự án.
 * Hub tắt được lưu trong projects.config.disabled_hubs; dữ liệu của nhánh vẫn giữ nguyên.
 */
final class HubRegistry
{
    public const CONFIG_KEY = 'disabled_hubs';

    /** hub => loại SEO con thuộc nhánh */
    public const BRANCHES = [
        'tours_hub' => ['country', 'tour_category', 'package_tour'],
        'cruises_hub' => ['cruise_type', 'package_cruise'],
        'trains_hub' => ['service_category', 'service'],
        'flights_hub' => ['service_category', 'service'],
        'stays_hub' => ['service_category', 'service'],
        'experiences_hub' => ['service_category', 'service'],
        'extras_hub' => ['service_category', 'service'],
        'guide_hub' => ['blog_category', 'article'],
        'team_hub' => ['team_member'],
    ];

    private static bool $publicScope = false;

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::BRANCHES);
    }

    public static function normalizeCluster(?string $cluster): string
    {
        $cluster = trim((string) $cluster);

        return (string) config('services_catalog.legacy_clusters.'.$cluster, $cluster);
    }

    public static function normalizeHub(?string $hub): string
    {
        $hub = trim((string) $hub);

        return (string) config('services_catalog.legacy_hubs.'.$hub, $hub);
    }

    public static function hubForCluster(?string $cluster): ?string
    {
        $cluster = self::normalizeCluster($cluster);
        $hub = $cluster !== '' ? config("services_catalog.clusters.{$cluster}.hub_key") : null;

        return is_string($hub) ? $hub : null;
    }

    public static function clusterForHub(string $hub): ?string
    {
        $cluster = config('services_catalog.hub_to_cluster.'.$hub);

        return is_string($cluster) ? $cluster : null;
    }

    /** Hub sở hữu một trang SEO. */
    public static function hubForType(string $type, ?string $cluster = null): ?string
    {
        if (isset(self::BRANCHES[$type])) {
            return $type;
        }
        if ($type === 'service' || $type === 'service_category') {
            return self::hubForCluster($cluster);
        }
        foreach (self::BRANCHES as $hub => $children) {
            if (in_array($type, $children, true)) {
                return $hub;
            }
        }

        return null;
    }

    /** @return list<string> */
    public static function disabled(?Project $project = null): array
    {
        $project ??= ProjectContext::get();
        if (! $project) {
            return [];
        }
        $config = $project->config;
        $list = is_array($config) ? ($config[self::CONFIG_KEY] ?? []) : [];
        if (! is_array($list) || $list === []) {
            return [];
        }

        return array_values(array_intersect(self::keys(), array_map('strval', $list)));
    }

    public static function isEnabled(string $hub, ?Project $project = null): bool
    {
        return ! in_array($hub, self::disabled($project), true);
    }

    public static function isClusterEnabled(?string $cluster): bool
    {
        $hub = self::hubForCluster($cluster);

        return $hub === null || self::isEnabled($hub);
    }

    /** @return list<string> */
    public static function disabledClusters(?Project $project = null): array
    {
        $out = [];
        foreach (self::disabled($project) as $hub) {
            if ($cluster = self::clusterForHub($hub)) {
                $out[] = $cluster;
            }
        }

        return $out;
    }

    public static function setEnabled(Project $project, string $hub, bool $enabled): void
    {
        if (! isset(self::BRANCHES[$hub])) {
            throw new \InvalidArgumentException("Unknown hub: {$hub}");
        }
        $config = is_array($project->config) ? $project->config : [];
        $disabled = array_values(array_diff(self::disabled($project), [$hub]));
        if (! $enabled) {
            $disabled[] = $hub;
        }
        $disabled = array_values(array_intersect(self::keys(), $disabled));
        if ($disabled === []) {
            unset($config[self::CONFIG_KEY]);
        } else {
            $config[self::CONFIG_KEY] = $disabled;
        }
        $project->config = $config;
        $project->save();

        \App\Services\PageSeo::forgetIndexableLocales((int) $project->id);
        HtmlCacheInvalidator::invalidateProject($project);
        \App\Jobs\Sitemap\GenerateProjectSitemapJob::dispatch($project->id)->afterCommit();
    }

    /** Bật lọc nội dung của hub đã tắt cho request công khai. */
    public static function enablePublicScope(bool $on = true): void
    {
        self::$publicScope = $on;
    }

    public static function publicScopeEnabled(): bool
    {
        return self::$publicScope;
    }

    /**
     * Global scope ẩn bản ghi thuộc hub đã tắt trên trang công khai.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    public static function registerScope(string $model, string $hub, ?string $column = null, ?string $value = null): void
    {
        $model::addGlobalScope('hub_'.$hub, static function (Builder $builder) use ($hub, $column, $value): void {
            if (! self::$publicScope || self::isEnabled($hub)) {
                return;
            }
            $table = $builder->getModel()->getTable();
            if ($column === null) {
                $builder->whereRaw('1 = 0');
            } else {
                $builder->where($table.'.'.$column, '!=', $value);
            }
        });
    }

    /**
     * Các bản ghi SEO thuộc nhánh đã tắt: [type => [reference_id => true]] hoặc [type => true] cho cả loại.
     *
     * @return array<string, true|array<int, true>>
     */
    public static function disabledReferences(Project $project): array
    {
        $disabled = self::disabled($project);
        if ($disabled === []) {
            return [];
        }
        $out = [];
        foreach ($disabled as $hub) {
            $out[$hub] = true;
            if (self::clusterForHub($hub) !== null) {
                continue;
            }
            foreach (self::BRANCHES[$hub] as $type) {
                $out[$type] = true;
            }
        }
        $clusters = self::disabledClusters($project);
        if ($clusters !== []) {
            foreach (['service' => 'services', 'service_category' => 'service_categories'] as $type => $table) {
                if (! SchemaMemo::hasTable($table)) {
                    continue;
                }
                $ids = DB::table($table)->where('project_id', $project->id)->whereIn('cluster', $clusters)->pluck('id');
                $out[$type] = array_fill_keys($ids->map(fn ($v) => (int) $v)->all(), true);
            }
        }

        return $out;
    }

    /** @param  array<string, true|array<int, true>>  $refs */
    public static function isDisabledReference(array $refs, string $type, int $id): bool
    {
        $set = $refs[$type] ?? null;

        return $set === true || (is_array($set) && isset($set[$id]));
    }

    /** Số nội dung đang xuất bản của nhánh. */
    public static function contentCount(string $hub, int $projectId): int
    {
        $cluster = self::clusterForHub($hub);
        if ($cluster !== null) {
            return DB::table('services')->where('project_id', $projectId)->where('cluster', $cluster)->where('status', 'published')->count();
        }

        return match ($hub) {
            'tours_hub' => DB::table('packages')->where('project_id', $projectId)->where('type', 'tour')->where('status', 'published')->count(),
            'cruises_hub' => DB::table('packages')->where('project_id', $projectId)->where('type', 'cruise')->where('status', 'published')->count(),
            'guide_hub' => DB::table('articles')->where('project_id', $projectId)->where('status', 'published')->count(),
            'team_hub' => DB::table('team_members')->where('project_id', $projectId)->where('is_active', 1)->count(),
            default => 0,
        };
    }

    /**
     * @return list<array{key: string, label: string, cluster: ?string, enabled: bool}>
     */
    public static function summary(Project $project): array
    {
        $disabled = self::disabled($project);

        return array_map(static fn (string $hub): array => [
            'key' => $hub,
            'label' => (string) config("seo.hubs.{$hub}.default_title", $hub),
            'cluster' => self::clusterForHub($hub),
            'enabled' => ! in_array($hub, $disabled, true),
        ], self::keys());
    }
}

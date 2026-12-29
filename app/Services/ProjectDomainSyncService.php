<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\Sitemap\GenerateProjectSitemapJob;
use App\Models\Project;
use App\Models\ProjectDomain;
use App\Services\Sitemap\SitemapGenerator;
use App\Support\ProjectHostResolver;
use Illuminate\Support\Facades\Log;

/**
 * Đồng bộ sau khi domain của project thay đổi: ghi nhớ domain cũ,
 * xóa HTML cache và sinh lại sitemap.
 */
final class ProjectDomainSyncService
{
    public function __construct(
        private readonly HtmlCacheService $cache,
        private readonly SitemapGenerator $sitemap,
    ) {}

    /**
     * @return array{base: string, hosts: list<string>}
     */
    public function snapshot(Project $project): array
    {
        return [
            'base' => ProjectHostResolver::canonicalBaseUrl($project),
            'hosts' => ProjectHostResolver::collectProjectHosts($project),
        ];
    }

    /**
     * @param  array{base: string, hosts: list<string>}  $before
     * @return array{changed: bool, base: string, cache_cleared: int, sitemap: ?string}
     */
    public function sync(Project $project, array $before): array
    {
        $project->refresh();
        $this->normalizePrimaryFlag($project);

        $after = $this->snapshot($project);
        $removed = array_values(array_diff($before['hosts'], $after['hosts']));
        $added = array_values(array_diff($after['hosts'], $before['hosts']));

        $result = ['changed' => false, 'base' => $after['base'], 'cache_cleared' => 0, 'sitemap' => null];
        if ($removed === [] && $added === [] && $before['base'] === $after['base']) {
            return $result;
        }

        $this->rememberRetired($project, $removed, $after['hosts']);

        $result['changed'] = true;
        $result['cache_cleared'] = $this->cache->clearProject($project);

        try {
            if ($project->is_active && $this->sitemap->hasSitemap($project)) {
                if (config('queue.default') === 'sync') {
                    $this->sitemap->generateForProject($project);
                    $result['sitemap'] = 'generated';
                } else {
                    GenerateProjectSitemapJob::dispatch($project->id);
                    $result['sitemap'] = 'queued';
                }
            }
        } catch (\Throwable $e) {
            Log::warning('project.domain_sync_sitemap_failed', ['project' => $project->code, 'message' => $e->getMessage()]);
            $result['sitemap'] = 'failed';
        }

        return $result;
    }

    private function normalizePrimaryFlag(Project $project): void
    {
        $primary = (string) $project->primary_domain;
        if ($primary === '') {
            return;
        }

        ProjectDomain::query()->where('project_id', $project->id)->where('domain', '!=', $primary)->update(['is_primary' => false]);
        ProjectDomain::query()->where('project_id', $project->id)->where('domain', $primary)->update(['is_primary' => true]);
    }

    /**
     * @param  list<string>  $removed
     * @param  list<string>  $current
     */
    private function rememberRetired(Project $project, array $removed, array $current): void
    {
        $config = is_array($project->config) ? $project->config : [];
        $retired = array_values(array_diff(
            array_unique(array_merge((array) ($config['retired_domains'] ?? []), $removed)),
            $current,
        ));

        if ($retired === []) {
            unset($config['retired_domains']);
        } else {
            $config['retired_domains'] = $retired;
        }

        $project->config = $config;
        $project->save();
    }
}

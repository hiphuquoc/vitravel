<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\ProjectDomain;
use App\Services\ProjectDomainSyncService;
use App\Support\ProjectHostResolver;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Quản lý domain của một project (multi-domain: local + production).
 *
 * Ví dụ:
 *   php artisan project:domain hicatba --list
 *   php artisan project:domain hicatba --add=hicatba.dev --primary=hicatba.dev
 *   php artisan project:domain hicatba --add=hicatba.com
 *   php artisan project:domain hicatba --add=www.hicatba.com
 *   php artisan project:domain hicatba --primary=hicatba.com
 *   php artisan project:domain hicatba hicatba.com --set-primary   (shorthand)
 *   php artisan project:domain hicatba --remove=hicatba.dev
 */
class ProjectDomainCommand extends Command
{
    protected $signature = 'project:domain
        {code : Mã project (vd: hicatba)}
        {domain? : Domain (shorthand: tự --add; kèm --set-primary)}
        {--list : Liệt kê domain hiện có}
        {--add=* : Thêm một hoặc nhiều domain}
        {--remove=* : Xóa domain}
        {--retire=* : Ghi nhận domain cũ đã gỡ trước đây để thay link trong nội dung}
        {--set-primary : Đặt {domain} argument làm primary}
        {--primary= : Đặt domain này làm primary_domain}';

    protected $description = 'Thêm / xóa / liệt kê domain của project (local + production cùng lúc)';

    public function handle(ProjectDomainSyncService $sync): int
    {
        if (! Schema::hasTable('projects') || ! Schema::hasTable('project_domains')) {
            $this->error('Thiếu bảng projects / project_domains. Chạy migrate trước.');

            return self::FAILURE;
        }

        $code = trim((string) $this->argument('code'));
        $project = Project::query()->where('code', $code)->first();
        if (! $project) {
            $this->error("Không tìm thấy project code={$code}");

            return self::FAILURE;
        }

        $adds = array_values(array_filter(array_map(
            fn ($d) => $this->normalizeDomain((string) $d),
            (array) $this->option('add')
        )));
        $domainArg = $this->argument('domain');
        if (is_string($domainArg) && trim($domainArg) !== '') {
            $adds[] = $this->normalizeDomain($domainArg);
            $adds = array_values(array_unique($adds));
        }
        $removes = array_values(array_filter(array_map(
            fn ($d) => $this->normalizeDomain((string) $d),
            (array) $this->option('remove')
        )));
        $primaryOpt = $this->option('primary');
        $primary = null;
        if (is_string($primaryOpt) && trim($primaryOpt) !== '') {
            $primary = $this->normalizeDomain($primaryOpt);
        } elseif ($this->option('set-primary') && is_string($domainArg) && trim($domainArg) !== '') {
            $primary = $this->normalizeDomain($domainArg);
        }

        $didMutate = false;
        $before = $sync->snapshot($project);

        $retires = array_values(array_filter(array_map(
            fn ($d) => $this->normalizeDomain((string) $d),
            (array) $this->option('retire')
        )));
        if ($retires !== []) {
            $before['hosts'] = array_values(array_unique(array_merge($before['hosts'], $retires)));
            $removes = array_values(array_unique(array_merge($removes, $retires)));
            $didMutate = true;
            $this->info('Ghi nhận domain cũ: '.implode(', ', $retires));
        }

        foreach ($adds as $domain) {
            $owner = ProjectDomain::query()->where('domain', $domain)->where('project_id', '!=', $project->id)->first();
            if ($owner) {
                $other = Project::query()->find($owner->project_id);
                $this->error("Domain {$domain} đang gắn project ".($other?->code ?? '#'.$owner->project_id));

                return self::FAILURE;
            }
        }

        foreach ($removes as $domain) {
            $n = ProjectDomain::query()
                ->where('project_id', $project->id)
                ->where('domain', $domain)
                ->delete();
            if ($n > 0 || $project->primary_domain === $domain) {
                $this->warn("Đã xóa domain: {$domain}");
                $didMutate = true;
                if ($project->primary_domain === $domain) {
                    $project->primary_domain = null;
                }
            } else {
                $this->line("Domain không thuộc project (bỏ qua xóa): {$domain}");
            }
        }

        foreach ($adds as $i => $domain) {
            // Domain unique toàn hệ thống — nếu thuộc project khác thì báo lỗi
            $existing = ProjectDomain::query()->where('domain', $domain)->first();
            if ($existing && (int) $existing->project_id !== (int) $project->id) {
                $other = Project::query()->find($existing->project_id);
                $this->error("Domain {$domain} đang gắn project ".($other?->code ?? '#'.$existing->project_id));

                return self::FAILURE;
            }

            $isPrimary = ($primary !== null && $domain === $primary)
                || ($primary === null && $project->primary_domain === $domain)
                || ($primary === null && $i === 0 && ! $project->primary_domain && $adds !== []);

            ProjectDomain::query()->updateOrCreate(
                ['domain' => $domain],
                [
                    'project_id' => $project->id,
                    'is_primary' => $isPrimary,
                ]
            );
            $this->info("Đã thêm/cập nhật: {$domain}".($isPrimary ? ' (primary)' : ''));
            $didMutate = true;

            if ($isPrimary) {
                $project->primary_domain = $domain;
            }
        }

        if ($primary !== null) {
            $row = ProjectDomain::query()
                ->where('project_id', $project->id)
                ->where('domain', $primary)
                ->first();
            if (! $row) {
                $this->error("Không thể set primary: domain {$primary} chưa thuộc project. Dùng --add={$primary} --primary={$primary}");

                return self::FAILURE;
            }
            ProjectDomain::query()->where('project_id', $project->id)->update(['is_primary' => false]);
            $row->is_primary = true;
            $row->save();
            $project->primary_domain = $primary;
            $didMutate = true;
            $this->info("Primary domain → {$primary}");
        }

        if ($didMutate) {
            if (! $project->primary_domain) {
                $first = ProjectDomain::query()->where('project_id', $project->id)->orderByDesc('is_primary')->orderBy('id')->first();
                if ($first) {
                    $project->primary_domain = $first->domain;
                    $first->is_primary = true;
                    $first->save();
                }
            }
            $project->save();

            $result = $sync->sync($project, $before);
            $this->info("Domain chuẩn (canonical / sitemap): {$result['base']}");
            if ($result['changed']) {
                $this->line("Đã xóa {$result['cache_cleared']} file HTML cache.");
                match ($result['sitemap']) {
                    'generated' => $this->line('Đã sinh lại sitemap.'),
                    'queued' => $this->line('Đã xếp hàng sinh lại sitemap (cần queue worker).'),
                    'failed' => $this->warn("Sinh lại sitemap lỗi — chạy: php artisan sitemap:generate --project={$project->code}"),
                    default => null,
                };
            }
            if ($adds !== [] && $primary === null) {
                $canonicalHost = (string) parse_url($result['base'], PHP_URL_HOST);
                if (! in_array($canonicalHost, $adds, true)) {
                    $this->warn("Domain mới chưa phải domain chuẩn. Dùng --primary={$adds[0]} nếu muốn chuyển sang domain này.");
                }
            }
        }

        if ($this->option('list') || (! $adds && ! $removes && $primary === null)) {
            $this->listDomains($project->fresh(['domains']));
        }

        return self::SUCCESS;
    }

    private function normalizeDomain(string $raw): string
    {
        $d = strtolower(trim($raw));
        $d = preg_replace('#^https?://#', '', $d) ?: $d;
        $d = preg_replace('/:\d+$/', '', $d) ?: $d;
        $d = rtrim($d, '/');

        return $d;
    }

    private function listDomains(Project $project): void
    {
        $this->line("Project #{$project->id} {$project->code} — primary: ".($project->primary_domain ?: '(none)'));
        $this->line('Canonical: '.ProjectHostResolver::canonicalBaseUrl($project));
        $rows = $project->domains->map(fn (ProjectDomain $d) => [
            $d->domain,
            $d->is_primary ? 'yes' : '',
        ])->all();
        if ($rows === []) {
            $this->warn('Chưa có domain nào.');

            return;
        }
        $this->table(['domain', 'primary'], $rows);
    }
}

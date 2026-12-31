<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Project;
use App\Support\ProjectHostResolver;
use App\Services\Sitemap\SitemapGenerator;
use App\Services\Sitemap\SitemapXml;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class VerifySitemapCommand extends Command
{
    protected $signature = 'sitemap:verify
                            {--host= : Host giả lập (vd: vitravel.dev)}
                            {--project= : Kiểm tra project code cụ thể}';

    protected $description = 'Chẩn đoán sitemap: project resolve, đường dẫn file, route';

    public function handle(SitemapGenerator $generator): int
    {
        $diskName = (string) config('sitemap.disk', 'local');
        $disk = Storage::disk($diskName);

        $this->info('Disk: '.$diskName);
        try {
            $root = $disk->path('');
            $this->line('Root: '.$root);
            $writable = is_writable($root) || (is_dir($root) && is_writable($root));
            if (! is_dir($root)) {
                $this->warn('  Thư mục chưa tồn tại — sẽ tạo khi generate.');
            } elseif (! $writable) {
                $this->error('  Không ghi được! chown/chmod storage/app/sitemaps');
            }
        } catch (\Throwable $e) {
            $this->line('Root: (cloud disk)');
        }

        $host = $this->option('host') ? (string) $this->option('host') : null;
        if ($host) {
            $project = ProjectHostResolver::resolve($host);
            $this->newLine();
            $this->info("Host: {$host}");
            if ($project) {
                $this->line("→ Project #{$project->id} code={$project->code} primary={$project->primary_domain}");
                $this->checkProject($generator, $disk, $project);
            } else {
                $this->error('→ Không resolve được project từ host.');
            }
        }

        $code = $this->option('project') ? trim((string) $this->option('project')) : null;
        $query = Project::query()->active()->orderBy('id');
        if ($code) {
            $query->where('code', $code);
        }

        $this->newLine();
        $this->info('Projects:');
        foreach ($query->get() as $project) {
            $domains = $project->domains()->pluck('domain')->implode(', ');
            $canonical = $generator->resolveBaseUrl($project);
            $this->line("  {$project->code} (#{$project->id}) primary={$project->primary_domain} domains=[{$domains}]");
            $this->line("    canonical base URL → {$canonical}");
            if (! app()->environment('local') && ProjectHostResolver::isDevHost((string) parse_url($canonical, PHP_URL_HOST))) {
                $this->warn('    ⚠ Production đang dùng domain dev — thêm domain chính thức: php artisan project:domain '.$project->code.' --add=domain.com --primary=domain.com');
            }
            $this->checkProject($generator, $disk, $project);
            $this->auditCategoryCoverage($generator, $disk, $project);
        }

        $this->newLine();
        $this->comment('Nếu route OK nhưng browser 404 → nginx/apache chưa pass /sitemap/* vào index.php.');
        $this->comment('Nginx: location ~ ^/sitemap/ { try_files $uri /index.php?$query_string; }');
        $this->comment('Đổi domain chuẩn: php artisan project:domain {code} --add=domain.com --primary=domain.com');

        $this->newLine();
        $this->info('Routes (sitemap):');
        foreach (['sitemap', 'robots', 'sitemap.language', 'sitemap.language.file'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->line('  '.($route ? $route->uri() : $name.' (MISSING)'));
        }

        return self::SUCCESS;
    }

    private function checkProject(SitemapGenerator $generator, $disk, Project $project): void
    {
        $rel = $generator->projectRoot($project).'/sitemap.xml';
        $exists = $disk->exists($rel);
        $status = $exists ? '<fg=green>OK</>' : '<fg=red>MISSING</>';
        $this->line("  [{$status}] {$project->code} → {$rel}");
        if ($exists) {
            $size = $disk->size($rel);
            $this->line("       size={$size} bytes");
            $stored = SitemapXml::storedBaseUrl((string) $disk->get($rel));
            $expected = $generator->resolveBaseUrl($project);
            if ($stored !== null && rtrim($stored, '/') !== $expected) {
                $this->warn("       ⚠ File đang lưu {$stored}, domain chuẩn là {$expected}. Chạy: php artisan sitemap:generate --project={$project->code}");
            }
        } else {
            $this->line('       fix: php artisan sitemap:generate --project='.$project->code);
        }
    }

    private function auditCategoryCoverage(SitemapGenerator $generator, $disk, Project $project): void
    {
        $locale = 'vi';
        $indexPath = $generator->projectRoot($project).'/sitemap.xml';
        if (! $disk->exists($indexPath)) {
            return;
        }

        $xml = (string) $disk->get($indexPath);
        preg_match_all('#/sitemap/([a-z0-9_]+_'.preg_quote($locale, '#').'(?:_\d+)?)\.xml#', $xml, $matches);
        $found = [];
        foreach ($matches[1] ?? [] as $name) {
            if (preg_match('/^(.*)_'.preg_quote($locale, '/').'_(\d+)$/', $name, $m)) {
                $found[] = $m[1].'-'.$m[2];
            } elseif (str_ends_with($name, '_'.$locale)) {
                $found[] = substr($name, 0, -strlen('_'.$locale));
            }
        }
        // team_hub trùng /doi-ngu trong pages.xml nên được gộp vào pages.
        if (in_array('pages', $found, true) && in_array('/doi-ngu', array_column((array) config('sitemap.static_paths', []), 'path'), true)) {
            $found[] = 'team_hub-1';
        }

        $groups = [
            'Tour' => ['hub' => 'tours_hub', 'categories' => ['country', 'tour_category'], 'items' => ['package_tour']],
            'Du thuyền' => ['hub' => 'cruises_hub', 'categories' => ['cruise_type'], 'items' => ['package_cruise']],
            'Cẩm nang' => ['hub' => 'guide_hub', 'categories' => ['blog_category'], 'items' => ['article']],
            'Di chuyển' => ['hub' => 'trains_hub', 'categories' => ['service_category_train'], 'items' => ['service_train']],
            'Vé máy bay' => ['hub' => 'flights_hub', 'categories' => ['service_category_flight'], 'items' => ['service_flight']],
            'Lưu trú (KS)' => ['hub' => 'stays_hub', 'categories' => ['service_category_stay'], 'items' => ['service_stay']],
            'Vui chơi' => ['hub' => 'experiences_hub', 'categories' => ['service_category_experience'], 'items' => ['service_experience']],
            'Dịch vụ khác' => ['hub' => 'extras_hub', 'categories' => ['service_category_other'], 'items' => ['service_other']],
            'Đội ngũ' => ['hub' => 'team_hub', 'categories' => [], 'items' => ['team_member']],
        ];

        $this->line('    Coverage ('.$locale.'):');
        foreach ($groups as $label => $row) {
            $hub = $this->hasSitemapEntry($found, (string) $row['hub']) ? '✓' : '–';
            $cats = [];
            foreach ($row['categories'] as $cat) {
                $cats[] = $cat.($this->hasSitemapEntry($found, $cat) ? '✓' : '–');
            }
            $items = [];
            foreach ($row['items'] as $item) {
                $items[] = $item.($this->hasSitemapEntry($found, $item) ? '✓' : '–');
            }

            $this->line(sprintf(
                '      %-14s hub:%s  danh mục:[%s]  chi tiết:[%s]',
                $label,
                $hub,
                $cats === [] ? '–' : implode(', ', $cats),
                implode(', ', $items),
            ));
        }
    }

    /**
     * @param  list<string>  $found
     */
    private function hasSitemapEntry(array $found, string $prefix): bool
    {
        foreach ($found as $name) {
            if ($name === $prefix.'-1' || str_starts_with($name, $prefix.'-') || $name === $prefix) {
                return true;
            }
        }

        return false;
    }
}

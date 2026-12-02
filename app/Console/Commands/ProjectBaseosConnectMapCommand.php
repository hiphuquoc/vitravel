<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Xuất map project_id / code / domain để điền cấu hình BaseOS Connect
 * («Giá trị cố định» = project_id=… trên từng connection).
 *
 * Ví dụ:
 *   php artisan project:baseos-connect-map
 *   php artisan project:baseos-connect-map --format=markdown
 *   php artisan project:baseos-connect-map --format=json --write=storage/app/baseos-connect-map.json
 *   php artisan project:baseos-connect-map --format=defaults
 *   bash scripts/baseos-connect-map.sh
 */
class ProjectBaseosConnectMapCommand extends Command
{
    protected $signature = 'project:baseos-connect-map
        {--format=table : table|markdown|json|csv|defaults}
        {--write= : Ghi ra file (đường dẫn tuyệt đối hoặc relative từ base_path)}
        {--active-only : Chỉ project is_active=1}';

    protected $description = 'Xuất project_id / code / domain để cấu hình BaseOS Connect (Giá trị cố định)';

    public function handle(): int
    {
        if (! Schema::hasTable('projects')) {
            $this->error('Thiếu bảng projects. Chạy migrate trước.');

            return self::FAILURE;
        }

        $query = Project::query()->orderBy('id');
        if ($this->option('active-only')) {
            $query->active();
        }
        if (Schema::hasTable('project_domains')) {
            $query->with(['domains' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('domain')]);
        }

        $projects = $query->get();
        if ($projects->isEmpty()) {
            $this->warn('Chưa có project nào trong DB.');

            return self::SUCCESS;
        }

        $rows = $projects->map(function (Project $project): array {
            $domainRows = $project->relationLoaded('domains')
                ? $project->domains
                : collect();
            $domains = $domainRows->pluck('domain')->filter()->values()->all();
            $primary = (string) ($project->primary_domain
                ?: $domainRows->firstWhere('is_primary', true)?->domain
                ?: ($domains[0] ?? ''));
            $prodHint = $this->pickProdDomain($domains, $primary);

            return [
                'project_id' => (int) $project->id,
                'code' => (string) $project->code,
                'name' => (string) $project->name,
                'seed_profile' => (string) ($project->seed_profile ?: $project->code),
                'is_active' => (bool) $project->is_active,
                'primary_domain' => $primary,
                'prod_domain_hint' => $prodHint,
                'domains' => $domains,
                'defaults_text' => "project_id={$project->id}\nsource=baseos",
                'baseos_match_hint' => $prodHint !== ''
                    ? "Tạo/ghép BaseOS project domain_key ≈ {$prodHint}, rồi pair Connect; Giá trị cố định dán:\nproject_id={$project->id}\nsource=baseos"
                    : "Gắn primary_domain rồi pair BaseOS; Giá trị cố định: project_id={$project->id}",
            ];
        })->all();

        $format = strtolower(trim((string) $this->option('format'))) ?: 'table';
        $body = match ($format) {
            'json' => $this->renderJson($rows),
            'csv' => $this->renderCsv($rows),
            'markdown', 'md' => $this->renderMarkdown($rows),
            'defaults' => $this->renderDefaults($rows),
            default => null,
        };

        if ($format === 'table' || $body === null) {
            if ($body === null && ! in_array($format, ['table'], true)) {
                $this->warn("Format «{$format}» không hỗ trợ — dùng table.");
            }
            $this->renderTable($rows);
            $this->newLine();
            $this->line('Dán vào BaseOS → /app/connect → connection brand → «Giá trị cố định»:');
            $this->line('  project_id=<id>');
            $this->line('  source=baseos');
            $this->newLine();
            $this->comment('Xuất file: --format=markdown|json|csv|defaults --write=storage/app/baseos-connect-map.md');
        } else {
            $this->output->write($body);
            if (! str_ends_with($body, "\n")) {
                $this->newLine();
            }
        }

        $write = trim((string) ($this->option('write') ?: ''));
        if ($write !== '') {
            $path = str_starts_with($write, '/') ? $write : base_path($write);
            $payload = $body ?? $this->renderMarkdown($rows);
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $payload);
            $this->info('Đã ghi: '.$path);
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function renderTable(array $rows): void
    {
        $this->table(
            ['project_id', 'code', 'name', 'primary_domain', 'prod_hint', 'domains', 'active'],
            array_map(static fn (array $r): array => [
                $r['project_id'],
                $r['code'],
                $r['name'],
                $r['primary_domain'] ?: '—',
                $r['prod_domain_hint'] ?: '—',
                $r['domains'] === [] ? '—' : implode(', ', $r['domains']),
                $r['is_active'] ? 'yes' : 'no',
            ], $rows),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function renderMarkdown(array $rows): string
    {
        $lines = [
            '# BaseOS Connect — map project ViTravel',
            '',
            'Chạy trên VPS: `php artisan project:baseos-connect-map`',
            '',
            'Với mỗi brand trên BaseOS (`/app/connect` → Cấu hình đăng bài → **Giá trị cố định**), dán:',
            '',
            '```',
            'project_id=<id>',
            'source=baseos',
            '```',
            '',
            '| project_id | code | name | primary_domain | prod_hint | domains | defaults |',
            '|------------|------|------|----------------|-----------|---------|----------|',
        ];

        foreach ($rows as $r) {
            $domains = $r['domains'] === [] ? '—' : implode(', ', $r['domains']);
            $defaults = '`project_id='.$r['project_id'].'` + `source=baseos`';
            $lines[] = sprintf(
                '| %d | `%s` | %s | %s | %s | %s | %s |',
                $r['project_id'],
                $r['code'],
                str_replace('|', '/', (string) $r['name']),
                $r['primary_domain'] !== '' ? '`'.$r['primary_domain'].'`' : '—',
                $r['prod_domain_hint'] !== '' ? '`'.$r['prod_domain_hint'].'`' : '—',
                $domains,
                $defaults,
            );
        }

        $lines[] = '';
        $lines[] = '## Block defaults từng project';
        $lines[] = '';
        foreach ($rows as $r) {
            $lines[] = '### '.$r['code'].' (project_id='.$r['project_id'].')';
            $lines[] = '';
            $lines[] = '```';
            $lines[] = (string) $r['defaults_text'];
            $lines[] = '```';
            $lines[] = '';
            $lines[] = '- BaseOS domain gợi ý: `'.($r['prod_domain_hint'] ?: $r['primary_domain'] ?: '—').'`';
            $lines[] = '- Domains: '.($r['domains'] === [] ? '—' : implode(', ', $r['domains']));
            $lines[] = '';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function renderDefaults(array $rows): string
    {
        $chunks = [];
        foreach ($rows as $r) {
            $chunks[] = '# '.$r['code'].' | '.$r['name'].' | domain='.($r['prod_domain_hint'] ?: $r['primary_domain'] ?: '—');
            $chunks[] = (string) $r['defaults_text'];
            $chunks[] = '';
        }

        return implode("\n", $chunks);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function renderJson(array $rows): string
    {
        return json_encode([
            'generated_at' => now()->toIso8601String(),
            'app_url' => (string) config('app.url'),
            'projects' => $rows,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function renderCsv(array $rows): string
    {
        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return '';
        }
        fputcsv($fh, [
            'project_id',
            'code',
            'name',
            'seed_profile',
            'is_active',
            'primary_domain',
            'prod_domain_hint',
            'domains',
            'defaults_text',
        ]);
        foreach ($rows as $r) {
            fputcsv($fh, [
                $r['project_id'],
                $r['code'],
                $r['name'],
                $r['seed_profile'],
                $r['is_active'] ? 1 : 0,
                $r['primary_domain'],
                $r['prod_domain_hint'],
                implode('|', $r['domains']),
                str_replace("\n", '\\n', (string) $r['defaults_text']),
            ]);
        }
        rewind($fh);
        $csv = stream_get_contents($fh) ?: '';
        fclose($fh);

        return $csv;
    }

    /**
     * @param  list<string>  $domains
     */
    protected function pickProdDomain(array $domains, string $primary): string
    {
        $candidates = $domains !== [] ? $domains : ($primary !== '' ? [$primary] : []);
        foreach ($candidates as $domain) {
            $d = strtolower(trim($domain));
            if ($d === '' || str_starts_with($d, 'www.')) {
                continue;
            }
            if (str_ends_with($d, '.dev') || str_ends_with($d, '.test') || str_ends_with($d, '.local')) {
                continue;
            }

            return $d;
        }
        foreach ($candidates as $domain) {
            $d = strtolower(trim($domain));
            if ($d !== '' && ! str_starts_with($d, 'www.')) {
                return $d;
            }
        }

        return $primary;
    }
}

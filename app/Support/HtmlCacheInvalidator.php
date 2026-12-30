<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\HtmlCacheService;
use App\Services\PageSeo;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

/**
 * Vô hiệu HTML cache của project khi có lệnh ghi vào bảng nội dung.
 * Bắt cả Eloquent lẫn query builder. Dấu thời gian lưu ngoài thư mục cache.
 */
final class HtmlCacheInvalidator
{
    private const IGNORED = [
        'sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'job_batches',
        'personal_access_tokens', 'admin_api_tokens', 'ai_usage_logs', 'ai_system_prompts', 'users',
        'quick_inquiry_leads', 'contact_messages', 'custom_tour_requests',
        'stay_crawl_items', 'stay_crawl_jobs', 'migrations', 'password_reset_tokens',
        'telescope_entries', 'pulse_entries', 'pulse_values', 'pulse_aggregates',
    ];

    /** @var array<string, true> */
    private static array $pending = [];

    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered || ! config('html_cache.auto_invalidate', true)) {
            return;
        }
        self::$registered = true;

        DB::listen(static function (QueryExecuted $query): void {
            $sql = ltrim($query->sql);
            $head = strtolower(substr($sql, 0, 6));
            if (! in_array($head, ['insert', 'update', 'delete', 'replac'], true)) {
                return;
            }
            if (! preg_match('/^(?:insert(?:\s+ignore)?\s+into|replace\s+into|update|delete\s+from)\s+[`"]?([a-z0-9_]+)/i', $sql, $m)) {
                return;
            }
            $table = strtolower($m[1]);
            if (in_array($table, self::IGNORED, true) || str_ends_with($table, '_logs') || str_ends_with($table, '_log') || str_starts_with($table, 'stay_crawl')) {
                return;
            }
            // Bình luận mới chờ duyệt không ảnh hưởng trang public.
            if ($table === 'comments' && $head === 'insert') {
                return;
            }

            $project = ProjectContext::get();
            $namespace = $project ? HtmlCacheService::projectCacheNamespace((string) $project->code) : '_all';
            // Catalog lưu trú và cấu hình hệ thống dùng chung cho mọi project.
            if ($table === 'languages' || $table === 'projects' || $table === 'project_domains'
                || str_starts_with($table, 'stay_') || str_starts_with($table, 'currenc')) {
                $namespace = '_all';
            }
            self::$pending[$namespace] = true;
            if ($project && (str_starts_with($table, 'seo_entr') || in_array($table, ['packages', 'services', 'articles', 'package_country', 'package_tour_category',
                'service_category_service', 'countries', 'tour_categories', 'cruise_types', 'service_categories',
                'blog_categories', 'package_translations', 'service_translations', 'article_translations',
                'team_members', 'team_member_translations'], true))) {
                self::$pending['seo:'.$project->id] = true;
            }
        });

        app()->terminating(static fn () => self::flush());
        \Illuminate\Support\Facades\Queue::after(static fn () => self::flush());
        \Illuminate\Support\Facades\Queue::failing(static fn () => self::flush());
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Console\Events\CommandFinished::class, static fn () => self::flush());
    }

    public static function invalidateProject(\App\Models\Project $project): void
    {
        self::$pending[HtmlCacheService::projectCacheNamespace((string) $project->code)] = true;
        self::$pending['seo:'.$project->id] = true;
        self::flush();
    }

    public static function flush(): void
    {
        if (self::$pending === []) {
            return;
        }
        $pending = array_keys(self::$pending);
        self::$pending = [];

        $dir = self::dir();
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $now = (string) time();
        foreach ($pending as $key) {
            if (str_starts_with($key, 'seo:')) {
                try {
                    PageSeo::forgetIndexableLocales((int) substr($key, 4));
                } catch (\Throwable) {
                }

                continue;
            }
            @file_put_contents($dir.'/'.$key, $now, LOCK_EX);
        }
    }

    /** Thời điểm vô hiệu gần nhất của namespace. */
    public static function invalidatedAt(string $namespace): int
    {
        $dir = self::dir();
        $at = 0;
        foreach ([$namespace, '_all'] as $key) {
            $file = $dir.'/'.$key;
            if (is_file($file)) {
                $at = max($at, (int) @file_get_contents($file));
            }
        }

        return $at;
    }

    private static function dir(): string
    {
        return storage_path('framework/html-cache-stamps');
    }
}

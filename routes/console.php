<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('html-cache:clear {project? : Mã project, bỏ trống để xóa toàn bộ}', function (?string $project = null) {
    $cache = app(\App\Services\HtmlCacheService::class);
    if ($project !== null && $project !== '') {
        $model = \App\Models\Project::query()->where('code', $project)->first();
        if (! $model) {
            $this->error("Không tìm thấy project {$project}");

            return 1;
        }
        $count = $cache->clearProject($model);
    } else {
        $count = $cache->clearAll();
    }
    $this->info("Đã xóa {$count} file HTML cache.");

    return 0;
})->purpose('Xóa HTML cache của trang public');

Schedule::command('sitemap:generate')
    ->dailyAt('02:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sitemap-generate.log'));

Schedule::command('stay-catalog:drain-lists')
    ->everyMinute()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/stay-catalog-drain-lists.log'));

<?php

declare(strict_types=1);

namespace App\Support\Share;

use App\Models\Package;
use App\Support\HtmlCacheInvalidator;
use App\Support\ProjectContext;
use App\Services\HtmlCacheService;
use Illuminate\Support\Facades\Cache;

/**
 * Ảnh thuộc đúng project hiện tại khi bản ghi media chưa gắn vào slide hoặc tour.
 * Chỉ nhận file đọc được trên kho của project đó, không lấy ảnh project khác.
 */
final class OwnedShareImage
{
    public static function first(): string
    {
        $project = ProjectContext::get();
        if (! $project || app()->runningInConsole()) {
            return '';
        }
        $stamp = HtmlCacheInvalidator::invalidatedAt(HtmlCacheService::projectCacheNamespace((string) $project->code));

        return (string) Cache::remember('seo:owned_share:'.$project->id.':'.$stamp, 3600, static function () use ($project): string {
            foreach (self::candidates((string) $project->code, (string) ($project->media_prefix ?: 'projects/'.$project->code)) as $candidate) {
                $readable = ShareImage::from($candidate);
                if ($readable !== '' && ! str_contains($readable, 'crawler-gallery')) {
                    return $readable;
                }
            }

            return '';
        });
    }

    /** @return list<string> */
    private static function candidates(string $code, string $prefix): array
    {
        $bucket = trim((string) config('services.gcs.bucket', ''));
        $urls = [];
        foreach (Package::query()->published()->orderBy('sort')->limit(12)->get() as $package) {
            $cover = $package->coverUrl('lg');
            if (is_string($cover) && $cover !== '') {
                $urls[] = $cover;
            }
            $slug = self::packageSlug($package);
            if ($bucket !== '' && $slug !== '') {
                $folder = trim($prefix, '/');
                $urls[] = 'https://storage.googleapis.com/'.$bucket.'/'.$folder.'/'.$code.'/packages/'.$slug.'-cover.webp';
            }
        }

        return array_values(array_unique($urls));
    }

    private static function packageSlug(Package $package): string
    {
        $entry = $package->seoEntry()->with('translations')->first();
        foreach ($entry?->translations ?? [] as $translation) {
            $slug = strtolower(trim((string) ($translation->slug ?? '')));
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)+$/', $slug)) {
                return $slug;
            }
        }
        $code = strtolower(trim((string) ($package->code ?? '')));

        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)+$/', $code) && ! preg_match('/^[a-z]{1,4}[0-9]/', $code) ? $code : '';
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Sitemap\SitemapGenerator;
use App\Services\Sitemap\SitemapXml;
use App\Support\ProjectHostResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToCreateDirectory;

class SitemapController extends Controller
{
    public function __construct(private readonly SitemapGenerator $generator) {}

    public function index(): Response
    {
        return $this->serve('sitemap.xml');
    }

    public function language(string $language): RedirectResponse
    {
        return redirect('/sitemap.xml', 301);
    }

    public function languageFile(string $language, string $name): Response|RedirectResponse
    {
        $flat = $name === 'pages'
            ? 'pages_'.$language
            : (preg_replace('/-(\d+)$/', '_'.$language.'_$1', $name) ?: $name);
        if (! str_contains($flat, '_'.$language)) {
            $flat = $name.'_'.$language;
        }

        $project = ProjectHostResolver::resolveFromRequest(request());
        if ($project instanceof Project) {
            $disk = Storage::disk((string) config('sitemap.disk', 'sitemap'));
            $candidate = $this->generator->storagePathFor($project, 'sitemap/'.$flat.'.xml');
            if ($disk->exists($candidate)) {
                return redirect('/sitemap/'.$flat.'.xml', 301);
            }
        }

        return $this->serve('sitemap/'.$language.'/'.$name.'.xml');
    }

    public function leaf(string $file): Response
    {
        return $this->serve('sitemap/'.$file.'.xml');
    }

    public function robots(Request $request): Response
    {
        $project = ProjectHostResolver::resolveFromRequest($request);
        $base = $project instanceof Project
            ? ProjectHostResolver::baseUrlForRequest($project, $request)
            : rtrim($request->getSchemeAndHttpHost(), '/');
        $body = "User-agent: *\nDisallow: /currency/\nDisallow: /leads/\n\nSitemap: {$base}/sitemap.xml\n";

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age='.(int) config('sitemap.cache_max_age', 3600),
        ]);
    }

    private function serve(string $relativePath): Response
    {
        $project = ProjectHostResolver::resolveFromRequest(request());
        if (! $project instanceof Project) {
            abort(404, 'Sitemap: không resolve được project từ Host.');
        }

        $storagePath = $this->generator->storagePathFor($project, $relativePath);
        $disk = Storage::disk((string) config('sitemap.disk', 'sitemap'));
        $readDisk = $disk;
        $readPath = $storagePath;

        foreach ($this->generator->storagePathCandidates($project, $relativePath) as $candidate) {
            if ($disk->exists($candidate)) {
                $readPath = $candidate;
                $readDisk = $disk;
                break;
            }
        }

        if (! $readDisk->exists($readPath)) {
            foreach ($this->generator->storagePathCandidates($project, $relativePath) as $candidate) {
                $legacyDisk = Storage::disk('local');
                if ($legacyDisk->exists($candidate)) {
                    $readDisk = $legacyDisk;
                    $readPath = $candidate;
                    break;
                }
            }
        }

        if (! $readDisk->exists($readPath)) {
            $readDisk = $disk;
            $readPath = $storagePath;
        }

        if (! $readDisk->exists($readPath) && $relativePath === 'sitemap.xml' && config('sitemap.generate_on_miss', false)) {
            try {
                $lock = Cache::lock('sitemap:generate:'.$project->id, 120);
                if ($lock->get()) {
                    try {
                        $this->generator->generateForProject($project);
                    } finally {
                        $lock->release();
                    }
                }
            } catch (UnableToCreateDirectory|\RuntimeException $e) {
                Log::warning('sitemap.generate_on_miss_failed', ['message' => $e->getMessage()]);
            } catch (\Throwable $e) {
                Log::warning('sitemap.generate_on_miss_failed', ['message' => $e->getMessage()]);
            }

            foreach ($this->generator->storagePathCandidates($project, $relativePath) as $candidate) {
                if ($disk->exists($candidate)) {
                    $readDisk = $disk;
                    $readPath = $candidate;
                    break;
                }
            }
        }

        if (! $readDisk->exists($readPath)) {
            $hint = 'php artisan sitemap:generate --project='.$project->code;
            if (config('app.debug')) {
                abort(404, "Sitemap thiếu file [{$readPath}] — {$hint}");
            }
            abort(404);
        }

        // File trên đĩa có thể còn domain cũ — luôn xuất theo domain hiện tại.
        $content = SitemapXml::rebase(
            (string) $readDisk->get($readPath),
            ProjectHostResolver::baseUrlForRequest($project, request()),
        );
        $headers = [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age='.(int) config('sitemap.cache_max_age', 3600),
            'Vary' => 'Accept-Encoding',
            'X-Robots-Tag' => 'noindex, follow',
        ];

        return response($content, 200, $headers);
    }
}

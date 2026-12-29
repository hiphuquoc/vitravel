<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\ResolveProjectFromHost;
use App\Models\Project;
use App\Models\ProjectDomain;
use App\Services\HtmlCacheService;
use App\Services\Sitemap\SitemapGenerator;
use App\Services\Sitemap\SitemapXml;
use App\Support\ProjectContext;
use App\Support\ProjectHostResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectCanonicalHostTest extends TestCase
{
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('code');
            $t->string('name');
            $t->string('seed_profile')->nullable();
            $t->boolean('is_active')->default(true);
            $t->json('config')->nullable();
            $t->string('primary_domain')->nullable();
            $t->string('media_prefix')->nullable();
            $t->timestamps();
        });
        Schema::create('project_domains', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id');
            $t->string('domain')->unique();
            $t->boolean('is_primary')->default(false);
            $t->timestamps();
        });
        Schema::create('languages', function (Blueprint $t) {
            $t->id();
            $t->string('code');
            $t->boolean('is_active')->default(true);
            $t->boolean('is_default')->default(false);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });
        \Illuminate\Support\Facades\DB::table('languages')->insert(['code' => 'vi', 'is_default' => true]);

        config([
            'project.enforce_canonical_host' => true,
            'project.allow_public_query_override' => false,
            'sitemap.canonical_base_url' => '',
            'sitemap.prefer_non_www' => true,
            'app.url' => 'https://main.example.com',
            'html_cache.disk' => 'local',
        ]);
        Storage::fake('local');
        Storage::fake('sitemap');

        $this->project = Project::create(['code' => 'demo', 'name' => 'Demo', 'is_active' => true, 'primary_domain' => 'demo.dev']);
        foreach (['demo.dev', 'old.com', 'www.old.com', 'demo-dev.baseos.net'] as $d) {
            ProjectDomain::create(['project_id' => $this->project->id, 'domain' => $d, 'is_primary' => $d === 'demo.dev']);
        }
    }

    protected function tearDown(): void
    {
        ProjectContext::clear();
        parent::tearDown();
    }

    public function test_canonical_host_ranking(): void
    {
        $this->assertSame('https://old.com', ProjectHostResolver::canonicalBaseUrl($this->project));
        $this->assertSame('www.new.com', ProjectHostResolver::rankHostsForCanonical(['www.new.com', 'old.com'])[0]);
        $this->assertSame('new.com', ProjectHostResolver::rankHostsForCanonical(['www.new.com', 'old.com', 'new.com'])[0]);
        $this->assertTrue(ProjectHostResolver::isDevHost('phuquoc-dev.baseos.net'));
    }

    public function test_domain_change_syncs_sitemap_and_cache(): void
    {
        $sitemap = app(SitemapGenerator::class);
        Storage::disk('sitemap')->put('demo/sitemap.xml', SitemapXml::sitemapIndex([['loc' => 'https://old.com/sitemap/vi.xml']]));
        Storage::disk('sitemap')->put('demo/sitemap/vi/stale-9.xml', '<urlset/>');
        Storage::disk('local')->put('public/caches/demo/https-old.com/demo_home-vnd.html.gz', 'x');
        Storage::disk('local')->put('public/caches/other/https-x.com/other_home-vnd.html.gz', 'x');

        $this->artisan('project:domain', ['code' => 'demo', '--remove' => ['old.com', 'www.old.com'], '--add' => ['new.com'], '--primary' => 'new.com'])
            ->assertSuccessful();

        $this->project->refresh();
        $this->assertSame('https://new.com', $sitemap->resolveBaseUrl($this->project));
        $this->assertSame('https://new.com', SitemapXml::storedBaseUrl(Storage::disk('sitemap')->get('demo/sitemap.xml')));
        Storage::disk('sitemap')->assertMissing('demo/sitemap/vi/stale-9.xml');
        Storage::disk('local')->assertMissing('public/caches/demo/https-old.com/demo_home-vnd.html.gz');
        Storage::disk('local')->assertExists('public/caches/other/https-x.com/other_home-vnd.html.gz');
        $this->assertContains('old.com', $this->project->config['retired_domains']);

        $html = '<a href="https://www.old.com/a">x</a><a href="https://old.com.evil.org/">y</a><img src="https://main.example.com/storage/i.jpg">';
        $out = ProjectHostResolver::rewriteProjectUrls($html, $this->project, 'https://new.com');
        $this->assertStringContainsString('https://new.com/a', $out);
        $this->assertStringContainsString('https://old.com.evil.org/', $out);
        $this->assertStringContainsString('https://new.com/storage/i.jpg', $out);

        $json = json_encode(['u' => 'https://old.com/b']);
        $this->assertSame(['u' => 'https://new.com/b'], json_decode(ProjectHostResolver::rewriteProjectUrls($json, $this->project, 'https://new.com'), true));
    }

    public function test_served_sitemap_uses_current_domain(): void
    {
        Storage::disk('sitemap')->put('demo/sitemap.xml', SitemapXml::sitemapIndex([['loc' => 'https://stale.net/sitemap/vi.xml']]));

        $this->get('https://old.com/sitemap.xml')->assertOk()->assertSee('https://old.com/sitemap/vi.xml', false);
        $this->get('https://old.com/robots.txt')->assertOk()->assertSee('Sitemap: https://old.com/sitemap.xml', false);
    }

    public function test_alias_redirects_and_unknown_host_404(): void
    {
        $mw = new ResolveProjectFromHost;
        $res = $mw->handle(Request::create('https://www.old.com/tours?x=1'), fn () => response('ok'));
        $this->assertSame(301, $res->getStatusCode());
        $this->assertSame('https://old.com/tours?x=1', $res->headers->get('Location'));

        try {
            $mw->handle(Request::create('https://gone.com/'), fn () => response('ok'));
            $this->fail('Unknown host should 404');
        } catch (HttpResponseException $e) {
            $this->assertSame(404, $e->getResponse()->getStatusCode());
        }
    }

    public function test_html_cache_is_per_origin_and_clear_matches_suffixes(): void
    {
        ProjectContext::set($this->project);
        $cache = app(HtmlCacheService::class);
        (new \ReflectionProperty($cache, 'useHtmlCache'))->setValue($cache, true);

        $this->app->instance('request', $req = Request::create('https://old.com/tours'));
        $req->attributes->set('project_base_url', 'https://old.com');
        $cache->getOrRender('demo_tours-vnd', fn () => 'old');
        $cache->getOrRender('demo_tours-vnd-sp123', fn () => 'old');
        $cache->getOrRender('demo_tours-extra-vnd', fn () => 'keep');

        $req->attributes->set('project_base_url', 'https://new.com');
        $this->assertSame('new', $cache->getOrRender('demo_tours-vnd', fn () => 'new'));

        $cache->clear('demo_tours');
        $files = Storage::disk('local')->allFiles('public/caches');
        $this->assertCount(1, $files);
        $this->assertStringContainsString('demo_tours-extra-vnd', $files[0]);
    }
}

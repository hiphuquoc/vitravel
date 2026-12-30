<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Language;
use App\Models\Project;
use App\Services\InternalLinkResolver;
use App\Support\HtmlCompactor;
use App\Support\ProjectContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InternalLinkResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('code');
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->json('config')->nullable();
            $t->string('primary_domain')->nullable();
            $t->timestamps();
        });
        Schema::create('project_domains', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id');
            $t->string('domain');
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
        Schema::create('seo_entries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id');
            $t->string('type');
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
        });
        Schema::create('seo_entry_translations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('seo_entry_id');
            $t->unsignedBigInteger('language_id');
            $t->string('slug');
            $t->string('slug_full');
            $t->string('status')->default('published');
        });
        Schema::create('redirect_info', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id');
            $t->string('url_old');
            $t->string('url_new');
        });
        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->string('status');
        });

        DB::table('languages')->insert([
            ['id' => 1, 'code' => 'vi', 'is_default' => true, 'sort' => 0],
            ['id' => 2, 'code' => 'en', 'is_default' => false, 'sort' => 1],
        ]);
        Language::clearCache();

        $project = Project::create(['code' => 'demo', 'name' => 'Demo', 'is_active' => true, 'primary_domain' => 'demo.com']);
        DB::table('project_domains')->insert(['project_id' => $project->id, 'domain' => 'demo.com', 'is_primary' => true]);
        DB::table('articles')->insert([['id' => 1, 'status' => 'published'], ['id' => 2, 'status' => 'draft']]);

        $this->entry(1, 'tours_hub', null, [1 => '/tour-du-lich', 2 => '/tours']);
        $this->entry(2, 'country', 1, [1 => '/bai-sao-phu-quoc', 2 => '/tours/bai-sao']);
        $this->entry(3, 'guide_hub', null, [1 => '/cam-nang', 2 => '/cam-nang-du-lich']);
        $this->entry(4, 'article', 1, [1 => '/cam-nang/ngam-hoang-hon-dep-1798499955']);
        $this->entry(5, 'article', 2, [1 => '/cam-nang/bai-nhap-chua-dang']);
        DB::table('redirect_info')->insert([
            ['project_id' => 1, 'url_old' => '/a', 'url_new' => '/b'],
            ['project_id' => 1, 'url_old' => '/b', 'url_new' => '/bai-sao-phu-quoc'],
            ['project_id' => 1, 'url_old' => '/dead', 'url_new' => '/missing'],
        ]);

        ProjectContext::set($project);
        app()->setLocale('vi');
        $this->app->instance('request', $req = Request::create('https://demo.com/'));
        $req->attributes->set('project_base_url', 'https://demo.com');
    }

    protected function tearDown(): void
    {
        ProjectContext::clear();
        Language::clearCache();
        parent::tearDown();
    }

    /** @param  array<int, string>  $paths */
    private function entry(int $id, string $type, ?int $ref, array $paths): void
    {
        DB::table('seo_entries')->insert(['id' => $id, 'project_id' => 1, 'type' => $type, 'reference_id' => $ref]);
        foreach ($paths as $lang => $path) {
            DB::table('seo_entry_translations')->insert([
                'seo_entry_id' => $id, 'language_id' => $lang, 'slug' => basename($path), 'slug_full' => $path,
            ]);
        }
    }

    public function test_resolves_redirects_and_legacy_paths(): void
    {
        $r = new InternalLinkResolver;

        $this->assertSame('/bai-sao-phu-quoc', $r->resolve('/a'));
        $this->assertSame('/tour-du-lich', $r->resolve('/tours'));
        $this->assertSame('/bai-sao-phu-quoc', $r->resolve('/diem-den/bai-sao'));
        $this->assertSame('/cam-nang/ngam-hoang-hon-dep-1798499955', $r->resolve('/ngam-hoang-hon-dep'));
        $this->assertSame('https://demo.com/bai-sao-phu-quoc?x=1#y', $r->resolve('http://demo.com/a?x=1#y'));
        $this->assertSame('https://demo.com/bai-sao-phu-quoc', $r->resolve('https://demo.com/bai-sao-phu-quoc'));
        $this->assertSame('/en/tours/bai-sao', $r->resolve('/en/a'));
        $this->assertSame('/lien-he', $r->resolve('/lien-he'));
        $this->assertSame('https://other.org/a', $r->resolve('https://other.org/a'));
        $this->assertSame('/files/menu.pdf', $r->resolve('/files/menu.pdf'));
        $this->assertNull($r->resolve('/dead'));
        $this->assertNull($r->resolve('/cam-nang/bai-nhap-chua-dang'));
        $this->assertSame(['country', 1], $r->referenceFor('https://demo.com/bai-sao-phu-quoc'));
    }

    public function test_rewrites_html_links(): void
    {
        $r = new InternalLinkResolver;
        $html = '<p><a href="/a">A</a> <a class="x" href="/dead">B</a> <a href="#top">C</a></p>';

        $this->assertSame(
            '<p><a href="/bai-sao-phu-quoc">A</a> B <a href="#top">C</a></p>',
            $r->rewriteHtml($html, true),
        );
        $this->assertStringContainsString('href="/dead"', $r->rewriteHtml($html));

        app()->setLocale('en');
        $this->assertSame('/en/tours/bai-sao', $r->resolve('/a', true));
    }

    public function test_compactor_keeps_preformatted_blocks(): void
    {
        $html = "<div>\n    <p>a</p>\n\n    <pre>  x\n    y</pre>\n</div>";

        $this->assertSame("<div>\n<p>a</p>\n<pre>  x\n    y</pre>\n</div>", HtmlCompactor::compact($html));
    }
}

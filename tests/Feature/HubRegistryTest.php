<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\CheckRedirect;
use App\Models\Language;
use App\Models\Project;
use App\Models\Service;
use App\Support\HubRegistry;
use App\Support\ProjectContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HubRegistryTest extends TestCase
{
    private Project $project;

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
        foreach (['services', 'service_categories'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('project_id');
                $t->string('cluster');
                $t->string('status')->default('published');
            });
        }

        DB::table('languages')->insert(['id' => 1, 'code' => 'vi', 'is_default' => true]);
        Language::clearCache();

        $this->project = Project::create([
            'code' => 'demo', 'name' => 'Demo', 'is_active' => true,
            'primary_domain' => 'demo.com', 'config' => ['keep' => 1],
        ]);
        DB::table('services')->insert([
            ['id' => 1, 'project_id' => $this->project->id, 'cluster' => 'flight'],
            ['id' => 2, 'project_id' => $this->project->id, 'cluster' => 'stay'],
        ]);
        ProjectContext::set($this->project);
    }

    protected function tearDown(): void
    {
        HubRegistry::enablePublicScope(false);
        ProjectContext::clear();
        Language::clearCache();
        parent::tearDown();
    }

    public function test_every_hub_is_configured(): void
    {
        $this->assertCount(9, HubRegistry::keys());
        $this->assertEqualsCanonicalizing(HubRegistry::keys(), array_keys(config('seo.hubs')));
        foreach (config('services_catalog.clusters') as $cluster => $cfg) {
            $this->assertSame($cluster, HubRegistry::clusterForHub($cfg['hub_key']));
        }
        $this->assertSame('train', HubRegistry::normalizeCluster('ferry'));
        $this->assertSame('trains_hub', HubRegistry::normalizeHub('ferries_hub'));
    }

    public function test_disabling_a_hub_hides_its_branch_only_on_public_requests(): void
    {
        Queue::fake();
        $this->app->useStoragePath(sys_get_temp_dir().'/vt-hub-test');
        HubRegistry::setEnabled($this->project, 'flights_hub', false);

        $this->assertSame(['flights_hub'], HubRegistry::disabled($this->project->fresh()));
        $this->assertSame(1, $this->project->fresh()->config['keep']);
        $this->assertSame(2, Service::query()->count());

        HubRegistry::enablePublicScope();
        $this->assertSame([2], Service::query()->pluck('id')->map(fn ($id) => (int) $id)->all());
        HubRegistry::enablePublicScope(false);

        $refs = HubRegistry::disabledReferences($this->project);
        $this->assertTrue(HubRegistry::isDisabledReference($refs, 'service', 1));
        $this->assertFalse(HubRegistry::isDisabledReference($refs, 'service', 2));

        HubRegistry::setEnabled($this->project, 'flights_hub', true);
        $this->assertSame(['keep' => 1], $this->project->fresh()->config);
    }

    public function test_url_variants_redirect_to_the_canonical_path(): void
    {
        $cases = [
            '/lien-he/' => '/lien-he',
            '/Lien-He' => '/lien-he',
            '//lien-he' => '/lien-he',
            '/vi/lien-he?a=1' => '/lien-he?a=1',
            '/vi' => '/',
        ];
        foreach ($cases as $from => $to) {
            $request = Request::create('https://demo.com/'.ltrim($from, '/'));
            $request->server->set('REQUEST_URI', $from);
            $response = (new CheckRedirect)->handle($request, fn () => response('ok'));
            $this->assertSame(301, $response->getStatusCode(), $from);
            $this->assertSame($to, preg_replace('#^https?://[^/]+#', '', (string) $response->headers->get('Location')) ?: '/', $from);
        }

        $request = Request::create('https://demo.com/loginAdmin');
        $this->assertSame(200, (new CheckRedirect)->handle($request, fn () => response('ok'))->getStatusCode());
    }
}

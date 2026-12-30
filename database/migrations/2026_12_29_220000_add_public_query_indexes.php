<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, array{0: string, 1: list<string>}> */
    private array $indexes = [
        'idx_services_proj_cluster_status_sort' => ['services', ['project_id', 'cluster', 'status', 'sort', 'id']],
        'idx_services_proj_cat_status_sort' => ['services', ['project_id', 'service_category_id', 'status', 'sort', 'id']],
        'idx_service_options_service_price' => ['service_options', ['service_id', 'price_from']],
        'idx_packages_proj_type_status_sort' => ['packages', ['project_id', 'type', 'status', 'sort']],
        'idx_articles_proj_status_pub' => ['articles', ['project_id', 'status', 'published_at']],
        'idx_seo_entries_proj_type' => ['seo_entries', ['project_id', 'type']],
        'idx_seo_trans_proj_status_lang' => ['seo_entry_translations', ['project_id', 'status', 'language_id']],
        'idx_redirect_info_proj_old' => ['redirect_info', ['project_id', 'url_old']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $name => [$table, $columns]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumns($table, $columns) || Schema::hasIndex($table, $name)) {
                continue;
            }
            Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $name => [$table]) {
            if (Schema::hasTable($table) && Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
            }
        }
    }
};

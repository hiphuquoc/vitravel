<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles') || Schema::hasColumn('articles', 'baseos_content_id')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->string('baseos_content_id', 64)->nullable()->after('id');
            $table->unique('baseos_content_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles') || ! Schema::hasColumn('articles', 'baseos_content_id')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->dropUnique(['baseos_content_id']);
            $table->dropColumn('baseos_content_id');
        });
    }
};

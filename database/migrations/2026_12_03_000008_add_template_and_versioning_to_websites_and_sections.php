<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->string('template', 40)->default('modern_minimal')->after('status');
            $table->timestamp('last_generated_at')->nullable()->after('published_at');
            $table->unsignedInteger('generation_version')->default(0)->after('last_generated_at');
        });

        Schema::table('website_sections', function (Blueprint $table) {
            $table->json('source_fact_keys')->nullable()->after('content');
            $table->unsignedInteger('version')->default(1)->after('is_visible');
        });

        Schema::table('generation_runs', function (Blueprint $table) {
            $table->string('template', 40)->nullable()->after('status');
            $table->unsignedInteger('version')->default(1)->after('template');
        });
    }

    public function down(): void
    {
        Schema::table('generation_runs', function (Blueprint $table) {
            $table->dropColumn(['template', 'version']);
        });

        Schema::table('website_sections', function (Blueprint $table) {
            $table->dropColumn(['source_fact_keys', 'version']);
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn(['template', 'last_generated_at', 'generation_version']);
        });
    }
};


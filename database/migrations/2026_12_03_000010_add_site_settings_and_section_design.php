<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->json('site_settings')->nullable()->after('theme_config');
        });

        Schema::table('website_sections', function (Blueprint $table) {
            $table->json('settings')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('website_sections', function (Blueprint $table) {
            $table->dropColumn('settings');
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn('site_settings');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_sections', function (Blueprint $table) {
            $table->json('previous_content')->nullable()->after('content');
            $table->json('pending_ai_content')->nullable()->after('previous_content');
            $table->softDeletes()->after('last_generated_at');
        });
    }

    public function down(): void
    {
        Schema::table('website_sections', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['previous_content', 'pending_ai_content']);
        });
    }
};


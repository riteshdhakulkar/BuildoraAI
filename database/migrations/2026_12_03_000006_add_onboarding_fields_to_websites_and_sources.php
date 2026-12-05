<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->text('description')->nullable()->after('tagline');
            $table->string('address')->nullable()->after('description');
            $table->string('phone', 40)->nullable()->after('address');
            $table->string('email')->nullable()->after('phone');
            $table->string('linkedin_url')->nullable()->after('facebook_url');
            $table->string('official_website_url')->nullable()->after('linkedin_url');
        });

        Schema::table('website_sources', function (Blueprint $table) {
            $table->foreignId('uploaded_by')->nullable()->after('website_id')->constrained('users')->nullOnDelete();
            $table->string('original_filename')->nullable()->after('label');
            $table->string('storage_disk', 32)->default('public')->after('file_path');
        });
    }

    public function down(): void
    {
        Schema::table('website_sources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('uploaded_by');
            $table->dropColumn(['original_filename', 'storage_disk']);
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'address',
                'phone',
                'email',
                'linkedin_url',
                'official_website_url',
            ]);
        });
    }
};


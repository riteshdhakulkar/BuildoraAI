<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_sources', function (Blueprint $table) {
            $table->string('content_hash', 64)->nullable()->index()->after('file_size');
            $table->text('error_message')->nullable()->after('extraction_notes');
            $table->json('metadata')->nullable()->after('error_message');
            $table->timestamp('extracted_at')->nullable()->after('metadata');
        });

        Schema::table('business_facts', function (Blueprint $table) {
            $table->unsignedTinyInteger('confidence')->default(60)->after('verification_status');
            $table->json('conflicting_options')->nullable()->after('conflict_details');
            $table->timestamp('extracted_at')->nullable()->after('confirmed_at');
        });

        Schema::create('web_search_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->string('query');
            $table->string('title');
            $table->string('url', 500);
            $table->text('snippet')->nullable();
            $table->json('extracted_info')->nullable();
            $table->string('confirmation_status', 32)->default('pending')->index();
            $table->boolean('is_ambiguous')->default(false);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_search_results');

        Schema::table('business_facts', function (Blueprint $table) {
            $table->dropColumn(['confidence', 'conflicting_options', 'extracted_at']);
        });

        Schema::table('website_sources', function (Blueprint $table) {
            $table->dropColumn(['content_hash', 'error_message', 'metadata', 'extracted_at']);
        });
    }
};


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('fact_key')->index();
            $table->string('label');
            $table->text('value')->nullable();
            $table->string('source_reference')->nullable();
            $table->string('verification_status')->default('unverified')->index();
            $table->text('conflict_details')->nullable();
            $table->text('owner_note')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_facts');
    }
};


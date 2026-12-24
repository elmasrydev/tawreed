<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initiatives', function (Blueprint $table) {
            $table->id();
            $table->string('title_ar', 200);
            $table->string('title_en', 200)->nullable();
            $table->string('summary_ar', 400);
            $table->string('summary_en', 400)->nullable();
            $table->text('body_ar')->nullable();
            $table->text('body_en')->nullable();
            $table->json('image_paths')->nullable();
            $table->date('held_on')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'sort']);
        });

        Schema::create('initiative_supplier_profile', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiative_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_profile_id')->constrained()->cascadeOnDelete();

            $table->unique(['initiative_id', 'supplier_profile_id'], 'initiative_supplier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('initiative_supplier_profile');
        Schema::dropIfExists('initiatives');
    }
};

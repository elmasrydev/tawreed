<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title_ar', 160)->nullable();
            $table->string('title_en', 160)->nullable();
            $table->string('body_ar', 300)->nullable();
            $table->string('body_en', 300)->nullable();
            $table->string('button_label_ar', 60)->nullable();
            $table->string('button_label_en', 60)->nullable();
            $table->string('button_url', 500)->nullable();
            $table->string('image_path');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};

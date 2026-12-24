<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id');
            $table->unsignedInteger('page_views')->default(1);
            $table->timestamp('started_at');
            $table->timestamp('last_activity_at');

            $table->index(['visitor_id', 'last_activity_at']);
            $table->index(['started_at', 'visitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};

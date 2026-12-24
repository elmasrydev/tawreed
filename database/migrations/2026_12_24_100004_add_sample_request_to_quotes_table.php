<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('sample_status', 20)->nullable()->after('sample_availability');
            $table->timestamp('sample_requested_at')->nullable()->after('sample_status');
            $table->timestamp('sample_answered_at')->nullable()->after('sample_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn(['sample_status', 'sample_requested_at', 'sample_answered_at']);
        });
    }
};

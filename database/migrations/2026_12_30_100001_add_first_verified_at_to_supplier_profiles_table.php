<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_profiles', function (Blueprint $table) {
            $table->timestamp('first_verified_at')->nullable()->after('verified_at');
        });

        DB::table('supplier_profiles')->whereNotNull('verified_at')->update(['first_verified_at' => DB::raw('verified_at')]);
    }

    public function down(): void
    {
        Schema::table('supplier_profiles', function (Blueprint $table) {
            $table->dropColumn('first_verified_at');
        });
    }
};

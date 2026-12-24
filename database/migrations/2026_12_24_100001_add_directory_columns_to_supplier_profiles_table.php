<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_profiles', function (Blueprint $table) {
            $table->string('company_type', 20)->default('supplier')->after('company_name');
            $table->foreignId('governorate_id')->nullable()->after('company_type')->constrained()->nullOnDelete();
            $table->foreignId('industrial_zone_id')->nullable()->after('governorate_id')->constrained()->nullOnDelete();
            $table->timestamp('catalog_approved_at')->nullable()->after('verified_by');

            $table->index(['company_type', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::table('supplier_profiles', function (Blueprint $table) {
            $table->dropIndex(['company_type', 'verification_status']);
            $table->dropConstrainedForeignId('industrial_zone_id');
            $table->dropConstrainedForeignId('governorate_id');
            $table->dropColumn(['company_type', 'catalog_approved_at']);
        });
    }
};

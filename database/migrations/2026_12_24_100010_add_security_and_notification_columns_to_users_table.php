<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('role');
            $table->json('admin_permissions')->nullable()->after('is_super_admin');
            $table->json('muted_email_notifications')->nullable()->after('locale');
            $table->text('app_authentication_secret')->nullable()->after('password');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
        });

        // Every admin so far had the whole panel, so none of them loses access.
        DB::table('users')->where('role', 'admin')->update(['is_super_admin' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_super_admin', 'admin_permissions', 'muted_email_notifications',
                'app_authentication_secret', 'app_authentication_recovery_codes',
            ]);
        });
    }
};

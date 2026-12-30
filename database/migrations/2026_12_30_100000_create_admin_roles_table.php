<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every ability each section had before roles existed, so an admin who was
     * given a section keeps all of it.
     */
    private const FULL_ACCESS = [
        'suppliers' => ['view', 'edit', 'delete', 'approve', 'view_sensitive'],
        'users' => ['view', 'create', 'edit'],
        'rfqs' => ['view', 'delete'],
        'products' => ['view', 'approve'],
        'billing' => ['view', 'create', 'edit', 'delete', 'approve'],
        'catalogue' => ['view', 'create', 'edit', 'delete'],
        'content' => ['view', 'create', 'edit', 'delete'],
        'tenders' => ['view', 'create', 'edit', 'delete', 'approve', 'view_sensitive'],
        'moderation' => ['view', 'approve'],
        'reports' => ['view'],
    ];

    public function up(): void
    {
        Schema::create('admin_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 120)->unique();
            $table->string('name_en', 120)->unique();
            $table->json('permissions');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('admin_role_id')->nullable()->after('is_super_admin')->constrained()->restrictOnDelete();
        });

        // A proposed starting matrix; super admins can change it in the panel.
        $this->createRole('العمليات', 'Operations', [
            'suppliers' => ['view', 'edit', 'approve', 'view_sensitive'],
            'users' => ['view', 'create', 'edit'],
            'rfqs' => ['view'],
            'products' => ['view', 'approve'],
            'catalogue' => ['view', 'create', 'edit'],
            'content' => ['view', 'create', 'edit'],
            'tenders' => ['view', 'create', 'edit', 'approve', 'view_sensitive'],
            'moderation' => ['view', 'approve'],
            'reports' => ['view'],
        ]);
        $this->createRole('المالية', 'Finance', [
            'billing' => ['view', 'create', 'edit', 'approve'],
            'reports' => ['view'],
        ]);
        $this->createRole('عرض فقط', 'Read-Only', array_fill_keys(
            ['suppliers', 'users', 'rfqs', 'products', 'catalogue', 'content', 'tenders', 'moderation', 'reports'],
            ['view'],
        ));

        $this->moveSectionsToRoles();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('admin_permissions');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('admin_permissions')->nullable()->after('is_super_admin');
        });

        foreach (DB::table('admin_roles')->get() as $role) {
            DB::table('users')->where('admin_role_id', $role->id)->update([
                'admin_permissions' => json_encode(array_keys(json_decode($role->permissions, true))),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_role_id');
        });
        Schema::dropIfExists('admin_roles');
    }

    /**
     * Admins limited to some sections get a role with exactly those sections,
     * shared by everyone who had the same ones.
     */
    private function moveSectionsToRoles(): void
    {
        $roles = [];

        foreach (DB::table('users')->where('role', 'admin')->where('is_super_admin', false)->get(['id', 'admin_permissions']) as $admin) {
            $permissions = array_intersect_key(
                self::FULL_ACCESS,
                array_flip(json_decode($admin->admin_permissions ?? '[]', true) ?? []),
            );

            if ($permissions === []) {
                continue;
            }

            $key = implode(',', array_keys($permissions));
            $number = count($roles) + 1;
            $roles[$key] ??= $this->createRole("صلاحيات مخصصة {$number}", "Custom access {$number}", $permissions);

            DB::table('users')->where('id', $admin->id)->update(['admin_role_id' => $roles[$key]]);
        }
    }

    /**
     * @param  array<string, list<string>>  $permissions
     */
    private function createRole(string $nameAr, string $nameEn, array $permissions): int
    {
        return DB::table('admin_roles')->insertGetId([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'permissions' => json_encode($permissions),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};

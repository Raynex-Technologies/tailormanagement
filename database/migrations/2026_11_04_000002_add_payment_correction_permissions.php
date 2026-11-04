<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        foreach (['payments.correct', 'payments.void'] as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => $guard]);

            // Preserve the previous superadmin-only editing capability. Other
            // existing roles and their custom permission assignments stay intact.
            Role::query()->where('name', 'superadmin')->where('guard_name', $guard)
                ->first()?->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep permissions and administrator assignments if the schema is rolled back.
    }
};

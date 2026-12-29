<?php

namespace Database\Seeders;

use App\Services\StarterPagesService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $perm = Permission::firstOrCreate(['name' => 'pages.manage', 'guard_name' => 'web']);
        Role::whereIn('name', ['Super Admin', 'School Manager'])->each(fn ($r) => $r->givePermissionTo($perm));
        StarterPagesService::seedDefaults(1);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'people.view',
            'people.create', 
            'people.edit',
            'people.delete',
            'users.manage',
            'logs.view',
            'system.admin'
        ];
        
        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }
        
        // Create roles and assign permissions
        $adminRole = Role::create(['name' => 'admin']);
        $adminRole->givePermissionTo(Permission::all());
        
        $editorRole = Role::create(['name' => 'editor']);
        $editorRole->givePermissionTo([
            'people.view', 'people.create', 'people.edit'
        ]);
        
        $viewerRole = Role::create(['name' => 'viewer']);
        $viewerRole->givePermissionTo(['people.view']);
        
        // Create admin user if not exists
        $adminUser = User::firstOrCreate(
            ['email' => 'busrayesilyurtmehmetoglu@gmail.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
                'email_verified_at' => now()
            ]
        );
        $adminUser->assignRole('admin');
    }
} 
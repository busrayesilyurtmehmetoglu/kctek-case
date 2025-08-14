<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class TestPermissionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:permissions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the permission system';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Permission System...');
        
        // Test roles
        $this->info('Available Roles:');
        Role::all()->each(function ($role) {
            $this->line("- {$role->name}: " . $role->permissions->pluck('name')->implode(', '));
        });
        
        // Test permissions
        $this->info('Available Permissions:');
        Permission::all()->each(function ($permission) {
            $this->line("- {$permission->name}");
        });
        
        // Test users
        $this->info('Users and their roles:');
        User::with('roles')->get()->each(function ($user) {
            $this->line("- {$user->name} ({$user->email}): " . $user->getRoleNames()->implode(', '));
        });
        
        // Test admin user permissions
        $adminUser = User::where('email', 'busrayesilyurtmehmetoglu@gmail.com')->first();
        if ($adminUser) {
            $this->info('Admin user permissions:');
            $adminUser->getAllPermissions()->each(function ($permission) {
                $this->line("- {$permission->name}");
            });
        }
        
        $this->info('Permission system test completed!');
    }
} 
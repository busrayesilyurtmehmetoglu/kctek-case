<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class CreateTestUsersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create:test-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create test users with different roles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Creating test users...');
        
        // Create editor user
        $editorUser = User::firstOrCreate(
            ['email' => 'editor@qulak.com'],
            [
                'name' => 'Editor User',
                'password' => bcrypt('password'),
                'email_verified_at' => now()
            ]
        );
        $editorUser->assignRole('editor');
        $this->info('Editor user created: editor@qulak.com (password: password)');
        
        // Create viewer user
        $viewerUser = User::firstOrCreate(
            ['email' => 'viewer@qulak.com'],
            [
                'name' => 'Viewer User',
                'password' => bcrypt('password'),
                'email_verified_at' => now()
            ]
        );
        $viewerUser->assignRole('viewer');
        $this->info('Viewer user created: viewer@qulak.com (password: password)');
        
        $this->info('Test users created successfully!');
        $this->info('Admin: busrayesilyurtmehmetoglu@gmail.com (password: password)');
        $this->info('Editor: editor@gmail.com (password: password)');
        $this->info('Viewer: viewer@gmail.com (password: password)');
    }
} 
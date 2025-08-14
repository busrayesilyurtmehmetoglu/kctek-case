<?php

namespace Tests;

use App\Models\User;
use App\Models\People;
use App\Models\TwoFactorCode;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Database\Seeders\RolesAndPermissionsSeeder;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Set JWT secret for testing
        config(['jwt.secret' => 'test-secret-key-for-jwt-authentication-testing-purposes-only']);
        
        // Run migrations
        $this->artisan('migrate');
        
        // Clear cache
        $this->artisan('cache:clear');
        
        // Seed permissions and roles
        $this->seed(RolesAndPermissionsSeeder::class);
    }
    
    protected function createUserWithRole($role = 'admin')
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        
        return $user;
    }
    
    protected function getAuthHeaders($user = null)
    {
        if (!$user) {
            $user = $this->createUserWithRole();
        }
        
        $token = auth('api')->login($user);
        
        return [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
    }
    
    protected function createTwoFactorCode($user, $code = '123456', $type = 'email')
    {
        return TwoFactorCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'type' => $type,
            'expires_at' => now()->addMinutes(10)
        ]);
    }
    
    protected function storeTempToken($tempToken, $user, $jwtToken = 'fake-jwt-token', $type = 'email')
    {
        Cache::put('temp_token_' . $tempToken, [
            'user_id' => $user->id,
            'jwt_token' => $jwtToken,
            '2fa_type' => $type
        ], 600);
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\TwoFactorCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthenticationTest extends TestCase
{
    public function test_user_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123')
        ]);
        
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
            '2fa_type' => 'email'
        ]);
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'message',
                    'data' => [
                        'message',
                        'temp_token',
                        '2fa_required',
                        '2fa_type'
                    ]
                ]);
        
        // Check that 2FA code was created
        $this->assertDatabaseHas('two_factor_codes', [
            'user_id' => $user->id,
            'type' => 'email',
            'used' => false
        ]);
    }
    
    public function test_user_cannot_login_with_invalid_credentials()
    {
        $user = User::factory()->create();
        
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrongpassword'
        ]);
        
        $response->assertStatus(401)
                ->assertJson(['message' => 'Invalid credentials']);
    }
    
    public function test_user_can_complete_2fa_verification()
    {
        $user = User::factory()->create();
        
        // Create a 2FA code
        $code = $this->createTwoFactorCode($user, '123456', 'email');
        
        // Store temp token
        $this->storeTempToken('test123', $user);
        
        $response = $this->postJson('/api/v1/auth/verify-2fa', [
            'temp_token' => 'test123',
            'code' => '123456'
        ]);
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'message',
                    'data' => [
                        'access_token',
                        'token_type',
                        'expires_in',
                        'user'
                    ]
                ]);
    }
    
    public function test_user_cannot_verify_with_invalid_2fa_code()
    {
        $user = User::factory()->create();
        
        // Create a 2FA code
        $this->createTwoFactorCode($user, '123456', 'email');
        
        // Store temp token
        $this->storeTempToken('test123', $user);
        
        $response = $this->postJson('/api/v1/auth/verify-2fa', [
            'temp_token' => 'test123',
            'code' => '999999'
        ]);
        
        $response->assertStatus(401)
                ->assertJson(['message' => 'Invalid or expired 2FA code']);
    }
    
    public function test_user_cannot_verify_with_expired_temp_token()
    {
        $user = User::factory()->create();
        
        $response = $this->postJson('/api/v1/auth/verify-2fa', [
            'temp_token' => 'expired_token',
            'code' => '123456'
        ]);
        
        $response->assertStatus(401)
                ->assertJson(['message' => 'Invalid or expired token']);
    }
    
    public function test_user_can_logout()
    {
        $user = $this->createUserWithRole();
        
        $response = $this->postJson('/api/v1/auth/logout', [], $this->getAuthHeaders($user));
        
        $response->assertStatus(200)
                ->assertJson(['message' => 'Logout successful']);
    }
    
    public function test_user_can_refresh_token()
    {
        $user = $this->createUserWithRole();
        
        // For refresh token, we need to use a different approach
        // since it uses jwt.refresh middleware
        $token = auth('api')->login($user);
        
        $response = $this->postJson('/api/v1/auth/refresh', [], [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ]);
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'message',
                    'data' => [
                        'token',
                        'token_type',
                        'expires_in'
                    ]
                ]);
    }
    
    public function test_user_can_get_profile()
    {
        $user = $this->createUserWithRole();
        
        $response = $this->getJson('/api/v1/user/profile', $this->getAuthHeaders($user));
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'message',
                    'data' => [
                        'id',
                        'name',
                        'email',
                        'email_verified_at',
                        'created_at',
                        'updated_at',
                        'phone'
                    ]
                ]);
    }
    
    public function test_unauthenticated_user_cannot_access_protected_routes()
    {
        $response = $this->getJson('/api/v1/user/profile');
        
        $response->assertStatus(401);
    }
} 
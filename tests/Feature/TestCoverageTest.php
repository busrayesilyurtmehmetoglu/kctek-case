<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use App\Models\TwoFactorCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

class TestCoverageTest extends TestCase
{
    public function test_all_api_endpoints_are_tested()
    {
        // This test ensures that all major API endpoints are covered
        $admin = $this->createUserWithRole('admin');
        $editor = $this->createUserWithRole('editor');
        $viewer = $this->createUserWithRole('viewer');
        
        // Test all People API endpoints
        $this->testPeopleEndpoints($admin, $editor, $viewer);
        
        // Test all Authentication endpoints
        $this->testAuthenticationEndpoints();
        
        // Test all User Management endpoints
        $this->testUserManagementEndpoints($admin);
        
        // Test all Statistics endpoints
        $this->testStatisticsEndpoints($admin);
        
        // Test all Log endpoints
        $this->testLogEndpoints($admin);
    }
    
    private function testPeopleEndpoints($admin, $editor, $viewer)
    {
        $person = People::factory()->create();
        
        // GET /api/v1/people (index)
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // GET /api/v1/people/{id} (show)
        $response = $this->getJson("/api/v1/people/{$person->id}", $this->getAuthHeaders($viewer));
        $response->assertStatus(200);
        
        // POST /api/v1/people (store)
        $personData = [
            'first_name' => 'Coverage Test',
            'last_name' => 'Person',
            'email' => 'coverage@example.com',
            'age' => 30,
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($editor));
        $response->assertStatus(201);
        
        // PUT /api/v1/people/{id} (update)
        $updateData = ['first_name' => 'Updated Coverage'];
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $this->getAuthHeaders($editor));
        $response->assertStatus(200);
        
        // DELETE /api/v1/people/{id} (destroy)
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($admin));
        $response->assertStatus(200);
    }
    
    private function testAuthenticationEndpoints()
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123')
        ]);
        
        // POST /api/v1/auth/login
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
            '2fa_type' => 'email'
        ]);
        $response->assertStatus(200);
        
        // POST /api/v1/auth/verify-2fa
        $this->createTwoFactorCode($user, '123456', 'email');
        $this->storeTempToken('test123', $user);
        
        $response = $this->postJson('/api/v1/auth/verify-2fa', [
            'temp_token' => 'test123',
            'code' => '123456'
        ]);
        $response->assertStatus(200);
        
        // POST /api/v1/auth/logout
        $token = auth()->login($user);
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
        
        $response = $this->postJson('/api/v1/auth/logout', [], $headers);
        $response->assertStatus(200);
        
        // POST /api/v1/auth/refresh
        $token = auth()->login($user);
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
        
        $response = $this->postJson('/api/v1/auth/refresh', [], $headers);
        $response->assertStatus(200);
        
        // GET /api/v1/user/profile
        $response = $this->getJson('/api/v1/user/profile', $headers);
        $response->assertStatus(200);
    }
    
    private function testUserManagementEndpoints($admin)
    {
        // GET /api/v1/users
        $response = $this->getJson('/api/v1/users', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // GET /api/v1/users/{id}
        $user = User::factory()->create();
        $response = $this->getJson("/api/v1/users/{$user->id}", $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // POST /api/v1/users
        $userData = [
            'name' => 'Test User',
            'email' => 'testuser@example.com',
            'password' => 'password123',
            'role' => 'viewer'
        ];
        
        $response = $this->postJson('/api/v1/users', $userData, $this->getAuthHeaders($admin));
        $response->assertStatus(201);
        
        // PUT /api/v1/users/{id}
        $updateData = ['name' => 'Updated User'];
        $response = $this->putJson("/api/v1/users/{$user->id}", $updateData, $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // DELETE /api/v1/users/{id}
        $response = $this->deleteJson("/api/v1/users/{$user->id}", [], $this->getAuthHeaders($admin));
        $response->assertStatus(200);
    }
    
    private function testStatisticsEndpoints($admin)
    {
        // GET /api/v1/statistics
        $response = $this->getJson('/api/v1/statistics', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // GET /api/v1/statistics/people
        $response = $this->getJson('/api/v1/statistics/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // GET /api/v1/statistics/users
        $response = $this->getJson('/api/v1/statistics/users', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
    }
    
    private function testLogEndpoints($admin)
    {
        // GET /api/v1/logs
        $response = $this->getJson('/api/v1/logs', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // GET /api/v1/logs/api
        $response = $this->getJson('/api/v1/logs/api', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // GET /api/v1/logs/security
        $response = $this->getJson('/api/v1/logs/security', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
    }
    
    public function test_error_handling_coverage()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Test 404 errors
        $response = $this->getJson('/api/v1/people/99999', $this->getAuthHeaders($admin));
        $response->assertStatus(404);
        
        // Test 422 validation errors
        $response = $this->postJson('/api/v1/people', [], $this->getAuthHeaders($admin));
        $response->assertStatus(422);
        
        // Test 401 unauthorized
        $response = $this->getJson('/api/v1/people');
        $response->assertStatus(401);
        
        // Test 403 forbidden
        $viewer = $this->createUserWithRole('viewer');
        $person = People::factory()->create();
        
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($viewer));
        $response->assertStatus(403);
    }
    
    public function test_middleware_coverage()
    {
        // Test authentication middleware
        $response = $this->getJson('/api/v1/people');
        $response->assertStatus(401);
        
        // Test permission middleware
        $user = User::factory()->create();
        $token = auth()->login($user);
        
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
        
        $response = $this->getJson('/api/v1/people', $headers);
        $response->assertStatus(403);
        
        // Test cache middleware
        $admin = $this->createUserWithRole('admin');
        People::factory(5)->create();
        
        // First request should cache
        $response1 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response1->assertStatus(200);
        
        // Second request should use cache
        $response2 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response2->assertStatus(200);
        
        $this->assertEquals($response1->json(), $response2->json());
    }
    
    public function test_model_coverage()
    {
        // Test People model
        $person = People::factory()->create();
        $this->assertInstanceOf(People::class, $person);
        $this->assertNotEmpty($person->first_name);
        $this->assertNotEmpty($person->last_name);
        $this->assertNotEmpty($person->email);
        
        // Test User model
        $user = User::factory()->create();
        $this->assertInstanceOf(User::class, $user);
        $this->assertNotEmpty($user->name);
        $this->assertNotEmpty($user->email);
        
        // Test TwoFactorCode model
        $code = TwoFactorCode::factory()->create([
            'user_id' => $user->id,
            'code' => '123456',
            'type' => 'email'
        ]);
        $this->assertInstanceOf(TwoFactorCode::class, $code);
        $this->assertEquals('123456', $code->code);
        $this->assertEquals('email', $code->type);
    }
    
    public function test_service_coverage()
    {
        // Test TwoFactorService
        $user = User::factory()->create();
        $service = app(\App\Services\TwoFactorService::class);
        
        $code = $service->generateCode($user, 'email');
        $this->assertNotEmpty($code);
        $this->assertDatabaseHas('two_factor_codes', [
            'user_id' => $user->id,
            'type' => 'email'
        ]);
        
        // Test CacheService
        $cacheService = app(\App\Services\CacheService::class);
        $cacheService->set('test_key', 'test_value', 60);
        
        $this->assertTrue(Cache::has('test_key'));
        $this->assertEquals('test_value', Cache::get('test_key'));
    }
    
    public function test_command_coverage()
    {
        // Test cache clear command
        $this->artisan('cache:clear')->assertExitCode(0);
        
        // Test cache warm-up command
        $this->artisan('cache:warm-up')->assertExitCode(0);
        
        // Test cleanup expired 2FA codes command
        $this->artisan('2fa:cleanup')->assertExitCode(0);
        
        // Test performance test command
        $this->artisan('test:performance')->assertExitCode(0);
    }
    
    public function test_database_coverage()
    {
        // Test migrations
        $this->artisan('migrate:fresh')->assertExitCode(0);
        
        // Test seeders
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder'])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => 'CountrySeeder'])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => 'CitySeeder'])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => 'DistrictSeeder'])->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => 'PeopleSeeder'])->assertExitCode(0);
        
        // Verify seeded data
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        $this->assertDatabaseHas('roles', ['name' => 'editor']);
        $this->assertDatabaseHas('roles', ['name' => 'viewer']);
        
        $this->assertDatabaseHas('countries', ['name' => 'Turkey']);
        $this->assertDatabaseHas('cities', ['name' => 'Istanbul']);
    }
} 
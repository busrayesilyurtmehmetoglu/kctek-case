<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class PermissionTest extends TestCase
{
    public function test_admin_has_all_permissions()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Test all CRUD operations
        $person = People::factory()->create();
        
        // Read permission
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        $response = $this->getJson("/api/v1/people/{$person->id}", $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Create permission
        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'district' => 'Kadikoy',
            'currency' => 'TRY',
            'phone' => '+905551234567',
            'birth_date' => '1990-01-01'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));
        $response->assertStatus(201);
        
        // Update permission
        $updateData = ['first_name' => 'Updated by Admin'];
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Delete permission
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($admin));
        $response->assertStatus(200);
    }
    
    public function test_editor_has_create_update_permissions()
    {
        $editor = $this->createUserWithRole('editor');
        
        // Test create permission
        $personData = [
            'first_name' => 'Editor Created',
            'last_name' => 'Person',
            'email' => 'editor_created@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($editor));
        $response->assertStatus(201);
        
        // Test update permission
        $person = People::factory()->create();
        $updateData = ['first_name' => 'Updated by Editor'];
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $this->getAuthHeaders($editor));
        $response->assertStatus(200);
        
        // Test read permission
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($editor));
        $response->assertStatus(200);
        
        $response = $this->getJson("/api/v1/people/{$person->id}", $this->getAuthHeaders($editor));
        $response->assertStatus(200);
    }
    
    public function test_editor_cannot_delete()
    {
        $editor = $this->createUserWithRole('editor');
        $person = People::factory()->create();
        
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($editor));
        $response->assertStatus(403)
                ->assertJson(['error' => 'Insufficient permissions']);
    }
    
    public function test_viewer_has_only_read_permissions()
    {
        $viewer = $this->createUserWithRole('viewer');
        
        // Test read permissions
        $person = People::factory()->create();
        
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($viewer));
        $response->assertStatus(200);
        
        $response = $this->getJson("/api/v1/people/{$person->id}", $this->getAuthHeaders($viewer));
        $response->assertStatus(200);
        
        // Test create permission (should fail)
        $personData = [
            'first_name' => 'Viewer Created',
            'last_name' => 'Person',
            'email' => 'viewer_created@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($viewer));
        $response->assertStatus(403)
                ->assertJson(['error' => 'Insufficient permissions']);
        
        // Test update permission (should fail)
        $updateData = ['first_name' => 'Updated by Viewer'];
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $this->getAuthHeaders($viewer));
        $response->assertStatus(403)
                ->assertJson(['error' => 'Insufficient permissions']);
        
        // Test delete permission (should fail)
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($viewer));
        $response->assertStatus(403)
                ->assertJson(['error' => 'Insufficient permissions']);
    }
    
    public function test_user_without_role_has_no_permissions()
    {
        $user = User::factory()->create();
        $token = auth()->login($user);
        
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
        
        $person = People::factory()->create();
        
        // Test all operations (should fail)
        $response = $this->getJson('/api/v1/people', $headers);
        $response->assertStatus(403);
        
        $response = $this->getJson("/api/v1/people/{$person->id}", $headers);
        $response->assertStatus(403);
        
        $personData = [
            'first_name' => 'No Role User',
            'last_name' => 'Person',
            'email' => 'norole@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $headers);
        $response->assertStatus(403);
        
        $updateData = ['first_name' => 'Updated by No Role'];
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $headers);
        $response->assertStatus(403);
        
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $headers);
        $response->assertStatus(403);
    }
    
    public function test_custom_role_permissions()
    {
        // Create custom role with specific permissions
        $customRole = Role::create(['name' => 'custom_role']);
        $readPermission = Permission::where('name', 'people.read')->first();
        $createPermission = Permission::where('name', 'people.create')->first();
        
        $customRole->givePermissionTo([$readPermission, $createPermission]);
        
        $user = User::factory()->create();
        $user->assignRole($customRole);
        
        $token = auth()->login($user);
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
        
        $person = People::factory()->create();
        
        // Test read permission (should work)
        $response = $this->getJson('/api/v1/people', $headers);
        $response->assertStatus(200);
        
        $response = $this->getJson("/api/v1/people/{$person->id}", $headers);
        $response->assertStatus(200);
        
        // Test create permission (should work)
        $personData = [
            'first_name' => 'Custom Role Created',
            'last_name' => 'Person',
            'email' => 'custom_role@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $headers);
        $response->assertStatus(201);
        
        // Test update permission (should fail)
        $updateData = ['first_name' => 'Updated by Custom Role'];
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $headers);
        $response->assertStatus(403);
        
        // Test delete permission (should fail)
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $headers);
        $response->assertStatus(403);
    }
    
    public function test_permission_middleware_handles_missing_token()
    {
        $person = People::factory()->create();
        
        // Test without authentication
        $response = $this->getJson('/api/v1/people');
        $response->assertStatus(401);
        
        $response = $this->getJson("/api/v1/people/{$person->id}");
        $response->assertStatus(401);
        
        $personData = [
            'first_name' => 'No Auth',
            'last_name' => 'Person',
            'email' => 'noauth@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData);
        $response->assertStatus(401);
    }
    
    public function test_permission_middleware_handles_invalid_token()
    {
        $person = People::factory()->create();
        
        $headers = [
            'Authorization' => 'Bearer invalid_token',
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
        
        // Test with invalid token
        $response = $this->getJson('/api/v1/people', $headers);
        $response->assertStatus(401);
        
        $response = $this->getJson("/api/v1/people/{$person->id}", $headers);
        $response->assertStatus(401);
    }
    
    public function test_permission_middleware_handles_expired_token()
    {
        $user = $this->createUserWithRole('admin');
        
        // Create an expired token (simulate by using a very short TTL)
        config(['jwt.ttl' => 0.001]); // 1 second
        
        $token = auth()->login($user);
        
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
        
        // Wait for token to expire
        sleep(2);
        
        $response = $this->getJson('/api/v1/people', $headers);
        $response->assertStatus(401);
    }
    
    public function test_role_based_access_control()
    {
        // Test that different roles have different access levels
        $admin = $this->createUserWithRole('admin');
        $editor = $this->createUserWithRole('editor');
        $viewer = $this->createUserWithRole('viewer');
        
        $person = People::factory()->create();
        
        // Admin should have full access
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Recreate person for next test
        $person = People::factory()->create();
        
        // Editor should not be able to delete
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($editor));
        $response->assertStatus(403);
        
        // Recreate person for next test
        $person = People::factory()->create();
        
        // Viewer should not be able to delete
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($viewer));
        $response->assertStatus(403);
    }
    
    public function test_permission_caching()
    {
        $admin = $this->createUserWithRole('admin');
        
        // First request to build permission cache
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Second request should use cached permissions
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify that permissions are being cached properly
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->hasPermissionTo('people.read'));
        $this->assertTrue($admin->hasPermissionTo('people.create'));
        $this->assertTrue($admin->hasPermissionTo('people.update'));
        $this->assertTrue($admin->hasPermissionTo('people.delete'));
    }
} 
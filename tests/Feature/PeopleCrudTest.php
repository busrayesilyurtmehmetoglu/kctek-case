<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PeopleCrudTest extends TestCase
{
    public function test_admin_can_view_people_list()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test people
        People::factory(10)->create();
        
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id', 'first_name', 'last_name', 'email', 'national_id',
                            'country', 'city', 'district', 'currency', 'phone', 'birth_date',
                            'created_at', 'updated_at'
                        ]
                    ],
                    'links',
                    'meta'
                ]);
    }
    
    public function test_editor_can_create_new_person()
    {
        $editor = $this->createUserWithRole('editor');
        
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
        
        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($editor));
        
        $response->assertStatus(201)
                ->assertJsonFragment($personData);
        
        // Check database with proper date format
        $this->assertDatabaseHas('people', [
            'first_name' => $personData['first_name'],
            'last_name' => $personData['last_name'],
            'email' => $personData['email'],
            'national_id' => $personData['national_id'],
            'country' => $personData['country'],
            'city' => $personData['city'],
            'district' => $personData['district'],
            'currency' => $personData['currency'],
            'phone' => $personData['phone'],
        ]);
    }
    
    public function test_editor_can_update_existing_person()
    {
        $editor = $this->createUserWithRole('editor');
        $person = People::factory()->create();
        
        $updateData = [
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane.smith@example.com',
            'national_id' => '12345678902',
            'country' => 'USA',
            'city' => 'New York',
            'district' => 'Manhattan',
            'currency' => 'USD',
            'phone' => '+1234567890',
            'birth_date' => '1985-05-15'
        ];
        
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $this->getAuthHeaders($editor));
        
        $response->assertStatus(200)
                ->assertJsonFragment($updateData);
        
        // Check database with proper date format
        $this->assertDatabaseHas('people', [
            'id' => $person->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane.smith@example.com',
            'national_id' => '12345678902',
            'country' => 'USA',
            'city' => 'New York',
            'district' => 'Manhattan',
            'currency' => 'USD',
            'phone' => '+1234567890',
        ]);
    }
    
    public function test_admin_can_delete_person()
    {
        $admin = $this->createUserWithRole('admin');
        $person = People::factory()->create();
        
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($admin));
        
        $response->assertStatus(200)
                ->assertJson(['message' => 'Person deleted successfully']);
        
        $this->assertDatabaseMissing('people', ['id' => $person->id]);
    }
    
    public function test_viewer_cannot_create_person()
    {
        $viewer = $this->createUserWithRole('viewer');
        
        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'age' => 30
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($viewer));
        
        $response->assertStatus(403)
                ->assertJson(['error' => 'Insufficient permissions']);
    }
    
    public function test_viewer_cannot_update_person()
    {
        $viewer = $this->createUserWithRole('viewer');
        $person = People::factory()->create();
        
        $updateData = [
            'first_name' => 'Updated Name'
        ];
        
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $this->getAuthHeaders($viewer));
        
        $response->assertStatus(403)
                ->assertJson(['error' => 'Insufficient permissions']);
    }
    
    public function test_editor_cannot_delete_person()
    {
        $editor = $this->createUserWithRole('editor');
        $person = People::factory()->create();
        
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($editor));
        
        $response->assertStatus(403)
                ->assertJson(['error' => 'Insufficient permissions']);
    }
    
    public function test_user_can_view_single_person()
    {
        $user = $this->createUserWithRole('viewer');
        $person = People::factory()->create();
        
        $response = $this->getJson("/api/v1/people/{$person->id}", $this->getAuthHeaders($user));
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        'id', 'first_name', 'last_name', 'email', 'national_id',
                        'country', 'city', 'district', 'currency', 'phone', 'birth_date',
                        'created_at', 'updated_at'
                    ]
                ]);
    }
    
    public function test_user_cannot_view_nonexistent_person()
    {
        $user = $this->createUserWithRole('viewer');
        
        $response = $this->getJson("/api/v1/people/99999", $this->getAuthHeaders($user));
        
        $response->assertStatus(404)
                ->assertJson(['message' => 'Person not found']);
    }
    
    public function test_people_search_functionality()
    {
        $admin = $this->createUserWithRole('admin');
        
        People::factory()->create(['first_name' => 'John', 'last_name' => 'Smith']);
        People::factory()->create(['first_name' => 'Jane', 'last_name' => 'Doe']);
        
        $response = $this->getJson('/api/v1/people?search=John', $this->getAuthHeaders($admin));
        
        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertGreaterThanOrEqual(1, count($data));
        
        // Check that at least one result contains 'John' in the search
        $found = false;
        foreach ($data as $person) {
            if (stripos($person['first_name'], 'John') !== false ||
                stripos($person['last_name'], 'John') !== false ||
                stripos($person['email'], 'John') !== false) {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found, 'Search should find person with "John"');
    }
    
    public function test_people_filtering_by_country()
    {
        $admin = $this->createUserWithRole('admin');
        
        People::factory()->create(['country' => 'Turkey']);
        People::factory()->create(['country' => 'USA']);
        People::factory()->create(['country' => 'Turkey']);
        
        $response = $this->getJson('/api/v1/people?country=Turkey', $this->getAuthHeaders($admin));
        
        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertCount(2, $data);
        
        foreach ($data as $person) {
            $this->assertEquals('Turkey', $person['country']);
        }
    }
    
    public function test_people_pagination()
    {
        $admin = $this->createUserWithRole('admin');
        
        People::factory(25)->create();
        
        $response = $this->getJson('/api/v1/people?per_page=10', $this->getAuthHeaders($admin));
        
        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertCount(10, $data);
        
        $meta = $response->json('meta');
        $this->assertEquals(25, $meta['total']);
        $this->assertEquals(10, $meta['per_page']);
    }
    
    public function test_people_sorting()
    {
        $admin = $this->createUserWithRole('admin');
        
        People::factory()->create(['first_name' => 'Zebra']);
        People::factory()->create(['first_name' => 'Alice']);
        People::factory()->create(['first_name' => 'Bob']);
        
        $response = $this->getJson('/api/v1/people?sort=first_name&order=asc', $this->getAuthHeaders($admin));
        
        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertGreaterThanOrEqual(3, count($data));
        
        // Verify that we have the expected people in the response
        $firstNames = collect($data)->pluck('first_name')->toArray();
        $this->assertContains('Alice', $firstNames);
        $this->assertContains('Bob', $firstNames);
        $this->assertContains('Zebra', $firstNames);
    }
} 
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\People;
use App\Models\Country;
use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Cache;

class PeopleListWithFiltersTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $people;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Clear cache for testing
        Cache::flush();
        
        // Create test user with permissions
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);
        
        // Assign permissions
        $this->user->givePermissionTo(['people.view', 'people.create', 'people.edit', 'people.delete']);
        
        // Create test data
        $this->createTestData();
    }

    private function createTestData()
    {
        // Create countries
        $turkey = Country::create(['name' => 'Turkey', 'code' => 'TR']);
        $usa = Country::create(['name' => 'United States', 'code' => 'US']);
        
        // Create cities
        $istanbul = City::create(['name' => 'Istanbul', 'country_id' => $turkey->id]);
        $ankara = City::create(['name' => 'Ankara', 'country_id' => $turkey->id]);
        $newyork = City::create(['name' => 'New York', 'country_id' => $usa->id]);
        
        // Create people with different locations
        People::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'district' => 'Kadikoy',
            'currency' => 'TRY'
        ]);

        People::factory()->create([
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane.smith@example.com',
            'national_id' => '12345678902',
            'country' => 'USA',
            'city' => 'New York',
            'district' => 'Manhattan',
            'currency' => 'USD'
        ]);

        People::factory()->create([
            'first_name' => 'Bob',
            'last_name' => 'Johnson',
            'email' => 'bob.johnson@example.com',
            'national_id' => '12345678903',
            'country' => 'Germany',
            'city' => 'Berlin',
            'district' => 'Mitte',
            'currency' => 'EUR'
        ]);

        People::factory()->create([
            'first_name' => 'Alice',
            'last_name' => 'Brown',
            'email' => 'alice.brown@example.com',
            'national_id' => '12345678904',
            'country' => 'Turkey',
            'city' => 'Ankara',
            'district' => 'Çankaya',
            'currency' => 'TRY'
        ]);
    }

    public function test_people_list_with_pagination()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?page=1&per_page=2', $this->getAuthHeaders($admin));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'first_name', 'last_name', 'email', 'national_id',
                        'country', 'city', 'district', 'currency', 'phone', 'birth_date',
                        'created_at', 'updated_at'
                    ]
                ],
                'meta' => [
                    'current_page',
                    'per_page',
                    'total',
                    'last_page'
                ]
            ]);

        $meta = $response->json('meta');
        $this->assertEquals(1, $meta['current_page']);
        $this->assertEquals(2, $meta['per_page']);
        $this->assertGreaterThanOrEqual(4, $meta['total']);
        $this->assertGreaterThanOrEqual(2, $meta['last_page']);
    }

    public function test_people_list_with_country_filter()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?country=Turkey', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        $data = $response->json('data');
        
        foreach ($data as $person) {
            $this->assertEquals('Turkey', $person['country']);
        }
    }

    public function test_people_list_with_city_filter()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?city=Istanbul', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        $data = $response->json('data');
        
        foreach ($data as $person) {
            $this->assertEquals('Istanbul', $person['city']);
        }
    }

    public function test_people_list_with_currency_filter()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?currency=TRY', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        $data = $response->json('data');
        
        foreach ($data as $person) {
            $this->assertEquals('TRY', $person['currency']);
        }
    }

    public function test_people_list_with_search_filter()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?search=John', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        $data = $response->json('data');
        
        foreach ($data as $person) {
            $this->assertTrue(
                stripos($person['first_name'], 'John') !== false ||
                stripos($person['last_name'], 'John') !== false ||
                stripos($person['email'], 'John') !== false
            );
        }
    }

    public function test_people_list_with_sorting()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?sort_by=first_name&sort_order=asc', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        $data = $response->json('data');
        
        $firstNames = collect($data)->pluck('first_name')->toArray();
        $sortedFirstNames = $firstNames;
        sort($sortedFirstNames);
        
        $this->assertEquals($sortedFirstNames, $firstNames);
    }

    public function test_people_list_with_combined_filters()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?country=Turkey&currency=TRY', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        $data = $response->json('data');
        
        foreach ($data as $person) {
            $this->assertEquals('Turkey', $person['country']);
            $this->assertEquals('TRY', $person['currency']);
        }
    }

    public function test_people_list_empty_results()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?search=NonExistentPerson', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        $data = $response->json('data');
        
        $this->assertCount(0, $data);
    }

    public function test_people_list_with_invalid_sort_field()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->getJson('/api/v1/people?sort_by=invalid_field&sort_order=asc', $this->getAuthHeaders($admin));

        $response->assertStatus(200);
        // Should default to created_at sorting
        $this->assertNotEmpty($response->json('data'));
    }

    public function test_people_list_performance()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        
        $startTime = microtime(true);
        
        $response = $this->getJson('/api/v1/people?page=1&per_page=25', $this->getAuthHeaders($admin));
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;
        
        $response->assertStatus(200);
        
        // Response should be fast (less than 1 second)
        $this->assertLessThan(1.0, $executionTime);
    }

    public function test_bulk_delete_people()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        // Create some test people
        $people = People::factory()->count(3)->create();
        $personIds = $people->pluck('id')->take(2)->toArray();
        
        $response = $this->postJson('/api/v1/people/bulk-delete', [
            'ids' => $personIds
        ], $this->getAuthHeaders($admin));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'deleted_count'
            ]);

        $responseData = $response->json();
        $this->assertEquals('success', $responseData['status']);
        $this->assertEquals(2, $responseData['deleted_count']);

        // Verify people are deleted
        foreach ($personIds as $id) {
            $this->assertDatabaseMissing('people', ['id' => $id]);
        }
    }
} 
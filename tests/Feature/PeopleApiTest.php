<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class PeopleApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create permissions
        $permissions = ['people.view', 'people.create', 'people.edit', 'people.delete'];
        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }
        
        // Create user with permissions
        $this->user = User::factory()->create([
            'password' => bcrypt('password')
        ]);
        $this->user->givePermissionTo($permissions);
        
        // Acting as the user
        $this->actingAs($this->user);
    }

    public function test_can_get_people_list()
    {
        People::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/people');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id', 'first_name', 'last_name', 'full_name', 'email',
                            'age', 'national_id', 'country', 'city', 'district',
                            'currency', 'phone', 'birth_date', 'created_at', 'updated_at'
                        ]
                    ],
                    'links', 'meta'
                ]);
    }

    public function test_can_search_people()
    {
        $person = People::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com'
        ]);

        $response = $this->getJson('/api/v1/people/search?query=John');

        $response->assertStatus(200)
                ->assertJsonCount(1, 'data');
    }

    public function test_can_filter_people_by_country()
    {
        People::factory()->create(['country' => 'Turkey']);
        People::factory()->create(['country' => 'USA']);

        $response = $this->getJson('/api/v1/people?country=Turkey');

        $response->assertStatus(200)
                ->assertJsonCount(1, 'data');
    }

    public function test_can_filter_people_by_age_range()
    {
        People::factory()->create(['age' => 25]);
        People::factory()->create(['age' => 35]);
        People::factory()->create(['age' => 45]);

        $response = $this->getJson('/api/v1/people?min_age=30&max_age=40');

        $response->assertStatus(200)
                ->assertJsonCount(1, 'data');
    }

    public function test_can_sort_people()
    {
        People::factory()->create(['first_name' => 'Zebra']);
        People::factory()->create(['first_name' => 'Alice']);

        $response = $this->getJson('/api/v1/people?sort_by=first_name&sort_order=asc');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertEquals('Alice', $data[0]['first_name']);
    }

    public function test_can_create_person()
    {
        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'age' => 30,
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'district' => 'Kadikoy',
            'currency' => 'TRY',
            'phone' => '+905551234567',
            'birth_date' => '1993-01-01'
        ];

        $response = $this->postJson('/api/v1/people', $personData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'data' => [
                        'id', 'first_name', 'last_name', 'full_name', 'email',
                        'age', 'national_id', 'country', 'city', 'district',
                        'currency', 'phone', 'birth_date'
                    ],
                    'message'
                ]);

        $this->assertDatabaseHas('people', [
            'email' => 'john.doe@example.com',
            'first_name' => 'John'
        ]);
    }

    public function test_can_show_person()
    {
        $person = People::factory()->create();

        $response = $this->getJson("/api/v1/people/{$person->id}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        'id', 'first_name', 'last_name', 'full_name', 'email',
                        'age', 'national_id', 'country', 'city', 'district',
                        'currency', 'phone', 'birth_date'
                    ],
                    'message'
                ]);
    }

    public function test_can_update_person()
    {
        $person = People::factory()->create();

        $updateData = [
            'first_name' => 'Updated Name',
            'age' => 35
        ];

        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'data' => [
                        'first_name' => 'Updated Name',
                        'age' => 35
                    ]
                ]);

        $this->assertDatabaseHas('people', [
            'id' => $person->id,
            'first_name' => 'Updated Name',
            'age' => 35
        ]);
    }

    public function test_can_delete_person()
    {
        $person = People::factory()->create();

        $response = $this->deleteJson("/api/v1/people/{$person->id}");

        $response->assertStatus(200)
                ->assertJson(['message' => 'Person deleted successfully']);

        $this->assertDatabaseMissing('people', ['id' => $person->id]);
    }

    public function test_can_export_people_json()
    {
        People::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/people/export/json');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id', 'first_name', 'last_name', 'full_name', 'email',
                            'age', 'national_id', 'country', 'city', 'district',
                            'currency', 'phone', 'birth_date'
                        ]
                    ],
                    'message'
                ]);
    }

    public function test_can_export_people_csv()
    {
        People::factory()->count(3)->create();

        $response = $this->get('/api/v1/people/export/csv');

        $response->assertStatus(200)
                ->assertHeader('Content-Type', 'text/csv')
                ->assertHeader('Content-Disposition', 'attachment; filename="people_export.csv"');
    }

    public function test_can_get_people_statistics()
    {
        People::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/people/statistics');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'message',
                    'data' => [
                        'total_count',
                        'by_country',
                        'by_age_group',
                        'by_currency',
                        'average_age',
                        'recent_additions'
                    ]
                ]);
    }

    public function test_validation_errors_on_create()
    {
        $response = $this->postJson('/api/v1/people', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'age']);
    }

    public function test_validation_errors_on_update()
    {
        $person = People::factory()->create();

        $response = $this->putJson("/api/v1/people/{$person->id}", [
            'email' => 'invalid-email',
            'age' => 200
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['email', 'age']);
    }

    public function test_pagination_works()
    {
        People::factory()->count(30)->create();

        $response = $this->getJson('/api/v1/people?per_page=10');

        $response->assertStatus(200)
                ->assertJsonCount(10, 'data')
                ->assertJsonStructure([
                    'meta' => [
                        'current_page',
                        'last_page',
                        'per_page',
                        'total'
                    ]
                ]);
    }

    public function test_unauthorized_access_denied()
    {
        $userWithoutPermission = User::factory()->create([
            'password' => bcrypt('password')
        ]);
        
        $this->actingAs($userWithoutPermission);

        $response = $this->getJson('/api/v1/people');

        $response->assertStatus(403);
    }
} 
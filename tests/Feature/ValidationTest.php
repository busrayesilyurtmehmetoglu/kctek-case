<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ValidationTest extends TestCase
{
    public function test_required_fields_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->postJson('/api/v1/people', [], $this->getAuthHeaders($admin));

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'first_name', 'last_name', 'email'
            ]);
    }

    public function test_valid_person_creation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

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

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id', 'first_name', 'last_name', 'email', 'national_id',
                    'country', 'city', 'district', 'currency', 'phone', 'birth_date'
                ]
            ]);
    }
    
    public function test_email_uniqueness_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        // Create first person
        $personData1 = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $this->postJson('/api/v1/people', $personData1, $this->getAuthHeaders($admin));

        // Try to create second person with same email
        $personData2 = [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com', // Same email
            'national_id' => '12345678902',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $response = $this->postJson('/api/v1/people', $personData2, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_national_id_uniqueness_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        // Create first person
        $personData1 = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $this->postJson('/api/v1/people', $personData1, $this->getAuthHeaders($admin));

        // Try to create second person with same national_id
        $personData2 = [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane.doe@example.com',
            'national_id' => '12345678901', // Same national_id
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $response = $this->postJson('/api/v1/people', $personData2, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['national_id']);
    }

    public function test_string_length_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $personData = [
            'first_name' => str_repeat('a', 101), // Too long
            'last_name' => str_repeat('b', 101), // Too long
            'email' => 'test@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'last_name']);
    }

    public function test_email_format_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'invalid-email', // Invalid email format
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
    
    public function test_national_id_length_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => str_repeat('1', 51), // Too long (max 50)
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['national_id']);
    }
    
    public function test_phone_format_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'phone' => str_repeat('1', 21) // Too long (max 20)
        ];

        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['phone']);
    }
    
    public function test_currency_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'currency' => str_repeat('A', 11) // Too long (max 10)
        ];

        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['currency']);
    }
    
    public function test_multiple_validation_errors()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $personData = [
            'first_name' => '', // Empty required field
            'last_name' => '', // Empty required field
            'email' => 'invalid-email', // Invalid email format
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];

        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email']);
    }

    public function test_birth_date_validation()
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $personData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'birth_date' => 'invalid-date' // Invalid date format
        ];

        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($admin));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['birth_date']);
    }
} 
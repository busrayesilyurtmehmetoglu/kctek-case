<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

class CacheTest extends TestCase
{
    public function test_people_list_is_cached()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(10)->create();
        
        // Clear cache before test
        Cache::flush();
        
        // First request (cache miss)
        $response1 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response1->assertStatus(200);
        
        // Verify cache was created
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        
        // Second request (cache hit)
        $response2 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response2->assertStatus(200);
        
        // Both responses should be identical
        $this->assertEquals($response1->json(), $response2->json());
    }
    
    public function test_cache_invalidation_on_person_creation()
    {
        $editor = $this->createUserWithRole('editor');
        $admin = $this->createUserWithRole('admin');
        
        // Create initial data and cache
        People::factory(5)->create();
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify cache exists
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        
        // Create new person
        $personData = [
            'first_name' => 'New Person',
            'last_name' => 'Test',
            'email' => 'newperson@example.com',
            'age' => 25,
            'national_id' => '12345678901',
            'country' => 'Turkey',
            'city' => 'Istanbul'
        ];
        
        $response = $this->postJson('/api/v1/people', $personData, $this->getAuthHeaders($editor));
        $response->assertStatus(201);
        
        // Verify cache was invalidated
        $this->assertFalse(Cache::has('people_list_page_1_per_page_15'));
    }
    
    public function test_cache_invalidation_on_person_update()
    {
        $editor = $this->createUserWithRole('editor');
        $admin = $this->createUserWithRole('admin');
        
        // Create initial data and cache
        $person = People::factory()->create();
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify cache exists
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        
        // Update person
        $updateData = [
            'first_name' => 'Updated Name'
        ];
        
        $response = $this->putJson("/api/v1/people/{$person->id}", $updateData, $this->getAuthHeaders($editor));
        $response->assertStatus(200);
        
        // Verify cache was invalidated
        $this->assertFalse(Cache::has('people_list_page_1_per_page_15'));
    }
    
    public function test_cache_invalidation_on_person_deletion()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create initial data and cache
        $person = People::factory()->create();
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify cache exists
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        
        // Delete person
        $response = $this->deleteJson("/api/v1/people/{$person->id}", [], $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify cache was invalidated
        $this->assertFalse(Cache::has('people_list_page_1_per_page_15'));
    }
    
    public function test_cache_key_uniqueness()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(10)->create();
        
        // Clear cache
        Cache::flush();
        
        // Request with different parameters
        $response1 = $this->getJson('/api/v1/people?page=1&per_page=10', $this->getAuthHeaders($admin));
        $response2 = $this->getJson('/api/v1/people?page=2&per_page=10', $this->getAuthHeaders($admin));
        $response3 = $this->getJson('/api/v1/people?search=test', $this->getAuthHeaders($admin));
        
        $response1->assertStatus(200);
        $response2->assertStatus(200);
        $response3->assertStatus(200);
        
        // Verify different cache keys were created
        $this->assertTrue(Cache::has('people_list_page_1_per_page_10'));
        $this->assertTrue(Cache::has('people_list_page_2_per_page_10'));
        $this->assertTrue(Cache::has('people_list_search_test_page_1_per_page_15'));
    }
    
    public function test_cache_ttl_expiration()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(5)->create();
        
        // Clear cache
        Cache::flush();
        
        // Make request to create cache
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify cache exists
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        
        // Simulate cache expiration by manually removing it
        Cache::forget('people_list_page_1_per_page_15');
        
        // Verify cache is gone
        $this->assertFalse(Cache::has('people_list_page_1_per_page_15'));
        
        // Next request should recreate cache
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify cache was recreated
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
    }
    
    public function test_cache_clear_command()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data and cache
        People::factory(5)->create();
        $response = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response->assertStatus(200);
        
        // Verify cache exists
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        
        // Run cache clear command
        $this->artisan('cache:clear');
        
        // Verify cache was cleared
        $this->assertFalse(Cache::has('people_list_page_1_per_page_15'));
    }
    
    public function test_cache_warm_up()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(20)->create();
        
        // Clear cache
        Cache::flush();
        
        // Run cache warm-up command
        $this->artisan('cache:warm-up');
        
        // Verify cache was created for common queries
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        $this->assertTrue(Cache::has('people_list_page_2_per_page_15'));
    }
    
    public function test_cache_performance_improvement()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(100)->create();
        
        // Clear cache
        Cache::flush();
        
        // First request (cache miss) - measure time
        $startTime = microtime(true);
        $response1 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $firstRequestTime = (microtime(true) - $startTime) * 1000;
        
        $response1->assertStatus(200);
        
        // Second request (cache hit) - measure time
        $startTime = microtime(true);
        $response2 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $secondRequestTime = (microtime(true) - $startTime) * 1000;
        
        $response2->assertStatus(200);
        
        // Verify cached request is significantly faster
        $this->assertLessThan($firstRequestTime * 0.5, $secondRequestTime, 'Cached request should be at least 50% faster');
    }
    
    public function test_cache_with_different_user_roles()
    {
        $admin = $this->createUserWithRole('admin');
        $editor = $this->createUserWithRole('editor');
        $viewer = $this->createUserWithRole('viewer');
        
        // Create test data
        People::factory(10)->create();
        
        // Clear cache
        Cache::flush();
        
        // Request from different users
        $response1 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $response2 = $this->getJson('/api/v1/people', $this->getAuthHeaders($editor));
        $response3 = $this->getJson('/api/v1/people', $this->getAuthHeaders($viewer));
        
        $response1->assertStatus(200);
        $response2->assertStatus(200);
        $response3->assertStatus(200);
        
        // Verify cache exists (should be shared across users for public data)
        $this->assertTrue(Cache::has('people_list_page_1_per_page_15'));
        
        // All responses should be identical for the same data
        $this->assertEquals($response1->json(), $response2->json());
        $this->assertEquals($response2->json(), $response3->json());
    }
    
    public function test_cache_memory_usage()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create large dataset
        People::factory(1000)->create();
        
        // Clear cache
        Cache::flush();
        
        $memoryBefore = memory_get_usage();
        
        // Make multiple requests to build cache
        for ($i = 1; $i <= 5; $i++) {
            $this->getJson("/api/v1/people?page={$i}&per_page=100", $this->getAuthHeaders($admin));
        }
        
        $memoryAfter = memory_get_usage();
        $memoryUsed = $memoryAfter - $memoryBefore;
        
        // Verify memory usage is reasonable (less than 10MB for cache)
        $this->assertLessThan(10 * 1024 * 1024, $memoryUsed, 'Cache memory usage too high: ' . round($memoryUsed / 1024 / 1024, 2) . 'MB');
    }
} 
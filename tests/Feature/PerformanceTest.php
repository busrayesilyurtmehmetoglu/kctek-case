<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class PerformanceTest extends TestCase
{
    public function test_people_list_performance_with_large_dataset()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create 1000 test records
        People::factory(1000)->create();
        
        $startTime = microtime(true);
        
        $response = $this->getJson('/api/v1/people?per_page=25', $this->getAuthHeaders($admin));
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        
        $response->assertStatus(200);
        
        // Assert response time is under 500ms
        $this->assertLessThan(500, $executionTime, 'API response took too long: ' . $executionTime . 'ms');
    }
    
    public function test_search_performance()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data with specific search terms
        People::factory(100)->create(['first_name' => 'John']);
        People::factory(100)->create(['first_name' => 'Jane']);
        People::factory(100)->create(['first_name' => 'Bob']);
        
        $startTime = microtime(true);
        
        $response = $this->getJson('/api/v1/people?search=John', $this->getAuthHeaders($admin));
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;
        
        $response->assertStatus(200);
        
        // Assert search response time is under 1 second
        $this->assertLessThan(1000, $executionTime, 'Search took too long: ' . $executionTime . 'ms');
        
        $data = $response->json('data');
        $this->assertCount(100, $data);
    }
    
    public function test_filtering_performance()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data with specific countries
        People::factory(200)->create(['country' => 'Turkey']);
        People::factory(200)->create(['country' => 'USA']);
        People::factory(200)->create(['country' => 'Germany']);
        
        $startTime = microtime(true);
        
        $response = $this->getJson('/api/v1/people?country=Turkey', $this->getAuthHeaders($admin));
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;
        
        $response->assertStatus(200);
        
        // Assert filtering response time is under 500ms
        $this->assertLessThan(500, $executionTime, 'Filtering took too long: ' . $executionTime . 'ms');
        
        $data = $response->json('data');
        $this->assertCount(200, $data);
    }
    
    public function test_sorting_performance()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(500)->create();
        
        $startTime = microtime(true);
        
        $response = $this->getJson('/api/v1/people?sort=first_name&order=asc', $this->getAuthHeaders($admin));
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;
        
        $response->assertStatus(200);
        
        // Assert sorting response time is under 500ms
        $this->assertLessThan(500, $executionTime, 'Sorting took too long: ' . $executionTime . 'ms');
    }
    
    public function test_pagination_performance()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(2000)->create();
        
        $startTime = microtime(true);
        
        $response = $this->getJson('/api/v1/people?page=10&per_page=50', $this->getAuthHeaders($admin));
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;
        
        $response->assertStatus(200);
        
        // Assert pagination response time is under 500ms
        $this->assertLessThan(500, $executionTime, 'Pagination took too long: ' . $executionTime . 'ms');
        
        $data = $response->json('data');
        $this->assertCount(50, $data);
    }
    
    public function test_concurrent_requests_performance()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(100)->create();
        
        $startTime = microtime(true);
        
        // Simulate concurrent requests
        $responses = [];
        for ($i = 0; $i < 10; $i++) {
            $responses[] = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        }
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;
        
        // Assert all responses are successful
        foreach ($responses as $response) {
            $response->assertStatus(200);
        }
        
        // Assert total execution time is under 2 seconds
        $this->assertLessThan(2000, $executionTime, 'Concurrent requests took too long: ' . $executionTime . 'ms');
    }
    
    public function test_database_query_count()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(100)->create();
        
        // Enable query logging
        DB::enableQueryLog();
        
        $response = $this->getJson('/api/v1/people?per_page=25', $this->getAuthHeaders($admin));
        
        $queryCount = count(DB::getQueryLog());
        
        $response->assertStatus(200);
        
        // Assert query count is reasonable (should be 2-3 queries max)
        $this->assertLessThan(5, $queryCount, 'Too many database queries: ' . $queryCount);
        
        DB::disableQueryLog();
    }
    
    public function test_memory_usage()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(500)->create();
        
        $memoryBefore = memory_get_usage();
        
        $response = $this->getJson('/api/v1/people?per_page=100', $this->getAuthHeaders($admin));
        
        $memoryAfter = memory_get_usage();
        $memoryUsed = $memoryAfter - $memoryBefore;
        
        $response->assertStatus(200);
        
        // Assert memory usage is reasonable (less than 50MB)
        $this->assertLessThan(50 * 1024 * 1024, $memoryUsed, 'Memory usage too high: ' . round($memoryUsed / 1024 / 1024, 2) . 'MB');
    }
    
    public function test_cache_performance()
    {
        $admin = $this->createUserWithRole('admin');
        
        // Create test data
        People::factory(100)->create();
        
        // First request (cache miss)
        $startTime = microtime(true);
        $response1 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $firstRequestTime = (microtime(true) - $startTime) * 1000;
        
        // Second request (cache hit)
        $startTime = microtime(true);
        $response2 = $this->getJson('/api/v1/people', $this->getAuthHeaders($admin));
        $secondRequestTime = (microtime(true) - $startTime) * 1000;
        
        $response1->assertStatus(200);
        $response2->assertStatus(200);
        
        // Assert cached request is faster
        $this->assertLessThan($firstRequestTime, $secondRequestTime, 'Cached request should be faster');
    }
} 
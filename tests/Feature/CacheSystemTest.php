<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Services\CacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CacheSystemTest extends TestCase
{
    use RefreshDatabase;

    protected $cacheService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheService = new CacheService();
        
        // Clear all caches before each test
        Cache::flush();
    }

    /** @test */
    public function it_caches_people_list()
    {
        // Create test data
        People::factory()->count(5)->create();

        $filters = ['sort_by' => 'created_at', 'sort_order' => 'desc'];
        
        // First call should cache the result
        $result1 = $this->cacheService->getPeopleList($filters, 1, 25);
        
        // Second call should return cached result
        $result2 = $this->cacheService->getPeopleList($filters, 1, 25);
        
        $this->assertEquals($result1->total(), $result2->total());
        $this->assertEquals($result1->count(), $result2->count());
    }

    /** @test */
    public function it_caches_individual_person()
    {
        $person = People::factory()->create();

        // First call should cache the result
        $result1 = $this->cacheService->getPerson($person->id);
        
        // Second call should return cached result
        $result2 = $this->cacheService->getPerson($person->id);
        
        $this->assertEquals($result1->id, $result2->id);
        $this->assertEquals($result1->first_name, $result2->first_name);
    }

    /** @test */
    public function it_caches_statistics()
    {
        People::factory()->count(10)->create();

        // First call should cache the result
        $stats1 = $this->cacheService->getPeopleStats();
        
        // Second call should return cached result
        $stats2 = $this->cacheService->getPeopleStats();
        
        $this->assertEquals($stats1['total_count'], $stats2['total_count']);
        $this->assertEquals($stats1['average_age'], $stats2['average_age']);
    }

    /** @test */
    public function it_invalidates_cache_on_person_creation()
    {
        People::factory()->count(3)->create();
        
        $filters = ['sort_by' => 'created_at', 'sort_order' => 'desc'];
        
        // Cache the initial list
        $initialList = $this->cacheService->getPeopleList($filters, 1, 25);
        $initialCount = $initialList->total();
        
        // Create a new person
        People::factory()->create();
        
        // Get the list again (should not be cached due to invalidation)
        $newList = $this->cacheService->getPeopleList($filters, 1, 25);
        $newCount = $newList->total();
        
        $this->assertEquals($initialCount + 1, $newCount);
    }

    /** @test */
    public function it_invalidates_cache_on_person_update()
    {
        $person = People::factory()->create(['first_name' => 'John']);
        
        // Cache the person
        $cachedPerson = $this->cacheService->getPerson($person->id);
        $this->assertEquals('John', $cachedPerson->first_name);
        
        // Update the person
        $person->update(['first_name' => 'Jane']);
        
        // Get the person again (should not be cached due to invalidation)
        $updatedPerson = $this->cacheService->getPerson($person->id);
        $this->assertEquals('Jane', $updatedPerson->first_name);
    }

    /** @test */
    public function it_invalidates_cache_on_person_deletion()
    {
        $person = People::factory()->create();
        
        // Cache the person
        $cachedPerson = $this->cacheService->getPerson($person->id);
        $this->assertNotNull($cachedPerson);
        
        // Delete the person
        $person->delete();
        
        // Try to get the person again (should throw exception)
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->cacheService->getPerson($person->id);
    }

    /** @test */
    public function it_generates_unique_cache_keys()
    {
        $filters1 = ['sort_by' => 'created_at', 'sort_order' => 'desc'];
        $filters2 = ['sort_by' => 'first_name', 'sort_order' => 'asc'];
        
        $key1 = $this->invokeMethod($this->cacheService, 'generatePeopleListKey', [$filters1, 1, 25]);
        $key2 = $this->invokeMethod($this->cacheService, 'generatePeopleListKey', [$filters2, 1, 25]);
        
        $this->assertNotEquals($key1, $key2);
    }

    /** @test */
    public function it_handles_cache_miss_gracefully()
    {
        // Try to get a non-existent person
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->cacheService->getPerson(99999);
    }

    /** @test */
    public function it_clears_specific_cache_tags()
    {
        People::factory()->count(3)->create();
        
        // Cache some data
        $this->cacheService->getPeopleStats();
        $filters = ['sort_by' => 'created_at', 'sort_order' => 'desc'];
        $this->cacheService->getPeopleList($filters, 1, 25);
        
        // Clear people cache
        $this->cacheService->invalidatePeopleCache();
        
        // The cache should be cleared
        $this->assertFalse(Cache::tags(['people'])->has('people_detailed_stats'));
    }

    /**
     * Helper method to invoke private methods for testing
     */
    private function invokeMethod($object, $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);
        return $method->invokeArgs($object, $parameters);
    }
} 
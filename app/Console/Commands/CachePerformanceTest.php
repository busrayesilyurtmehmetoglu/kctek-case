<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;
use App\Models\People;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CachePerformanceTest extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'cache:performance-test {--iterations=10} {--clear-cache}';

    /**
     * The console command description.
     */
    protected $description = 'Test cache performance with and without caching';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $iterations = (int) $this->option('iterations');
        $clearCache = $this->option('clear-cache');
        
        if ($clearCache) {
            $this->info('Clearing all caches...');
            Cache::flush();
        }
        
        $this->info("Running performance test with {$iterations} iterations...");
        
        $cacheService = new CacheService();
        
        // Test 1: People list without cache
        $this->testPeopleListWithoutCache($iterations);
        
        // Test 2: People list with cache
        $this->testPeopleListWithCache($cacheService, $iterations);
        
        // Test 3: Individual person without cache
        $this->testPersonWithoutCache($iterations);
        
        // Test 4: Individual person with cache
        $this->testPersonWithCache($cacheService, $iterations);
        
        // Test 5: Statistics without cache
        $this->testStatsWithoutCache($iterations);
        
        // Test 6: Statistics with cache
        $this->testStatsWithCache($cacheService, $iterations);
        
        $this->info('Performance test completed!');
    }
    
    /**
     * Test people list without cache
     */
    private function testPeopleListWithoutCache($iterations)
    {
        $this->info('Testing people list without cache...');
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        for ($i = 0; $i < $iterations; $i++) {
            $people = People::with(['country', 'city', 'district'])
                ->orderBy('created_at', 'desc')
                ->paginate(25);
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        $duration = round($endTime - $startTime, 4);
        $memoryUsed = round(($endMemory - $startMemory) / 1024 / 1024, 2);
        $avgDuration = round($duration / $iterations, 4);
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Time', $duration . ' seconds'],
                ['Average Time', $avgDuration . ' seconds'],
                ['Memory Used', $memoryUsed . ' MB'],
                ['Iterations', $iterations],
            ]
        );
    }
    
    /**
     * Test people list with cache
     */
    private function testPeopleListWithCache(CacheService $cacheService, $iterations)
    {
        $this->info('Testing people list with cache...');
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        $filters = ['sort_by' => 'created_at', 'sort_order' => 'desc'];
        
        for ($i = 0; $i < $iterations; $i++) {
            $people = $cacheService->getPeopleList($filters, 1, 25);
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        $duration = round($endTime - $startTime, 4);
        $memoryUsed = round(($endMemory - $startMemory) / 1024 / 1024, 2);
        $avgDuration = round($duration / $iterations, 4);
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Time', $duration . ' seconds'],
                ['Average Time', $avgDuration . ' seconds'],
                ['Memory Used', $memoryUsed . ' MB'],
                ['Iterations', $iterations],
            ]
        );
    }
    
    /**
     * Test individual person without cache
     */
    private function testPersonWithoutCache($iterations)
    {
        $this->info('Testing individual person without cache...');
        
        $person = People::first();
        if (!$person) {
            $this->error('No people found in database');
            return;
        }
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        for ($i = 0; $i < $iterations; $i++) {
            $person = People::with(['country', 'city', 'district'])->find($person->id);
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        $duration = round($endTime - $startTime, 4);
        $memoryUsed = round(($endMemory - $startMemory) / 1024 / 1024, 2);
        $avgDuration = round($duration / $iterations, 4);
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Time', $duration . ' seconds'],
                ['Average Time', $avgDuration . ' seconds'],
                ['Memory Used', $memoryUsed . ' MB'],
                ['Iterations', $iterations],
            ]
        );
    }
    
    /**
     * Test individual person with cache
     */
    private function testPersonWithCache(CacheService $cacheService, $iterations)
    {
        $this->info('Testing individual person with cache...');
        
        $person = People::first();
        if (!$person) {
            $this->error('No people found in database');
            return;
        }
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        for ($i = 0; $i < $iterations; $i++) {
            $person = $cacheService->getPerson($person->id);
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        $duration = round($endTime - $startTime, 4);
        $memoryUsed = round(($endMemory - $startMemory) / 1024 / 1024, 2);
        $avgDuration = round($duration / $iterations, 4);
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Time', $duration . ' seconds'],
                ['Average Time', $avgDuration . ' seconds'],
                ['Memory Used', $memoryUsed . ' MB'],
                ['Iterations', $iterations],
            ]
        );
    }
    
    /**
     * Test statistics without cache
     */
    private function testStatsWithoutCache($iterations)
    {
        $this->info('Testing statistics without cache...');
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        for ($i = 0; $i < $iterations; $i++) {
            $stats = [
                'total_count' => People::count(),
                'by_country' => People::select('country', DB::raw('count(*) as count'))
                    ->whereNotNull('country')
                    ->groupBy('country')
                    ->orderBy('count', 'desc')
                    ->limit(10)
                    ->get(),
                'average_age' => round(People::avg('age'), 2),
            ];
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        $duration = round($endTime - $startTime, 4);
        $memoryUsed = round(($endMemory - $startMemory) / 1024 / 1024, 2);
        $avgDuration = round($duration / $iterations, 4);
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Time', $duration . ' seconds'],
                ['Average Time', $avgDuration . ' seconds'],
                ['Memory Used', $memoryUsed . ' MB'],
                ['Iterations', $iterations],
            ]
        );
    }
    
    /**
     * Test statistics with cache
     */
    private function testStatsWithCache(CacheService $cacheService, $iterations)
    {
        $this->info('Testing statistics with cache...');
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        for ($i = 0; $i < $iterations; $i++) {
            $stats = $cacheService->getPeopleStats();
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        $duration = round($endTime - $startTime, 4);
        $memoryUsed = round(($endMemory - $startMemory) / 1024 / 1024, 2);
        $avgDuration = round($duration / $iterations, 4);
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Time', $duration . ' seconds'],
                ['Average Time', $avgDuration . ' seconds'],
                ['Memory Used', $memoryUsed . ' MB'],
                ['Iterations', $iterations],
            ]
        );
    }
} 
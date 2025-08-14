<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\People;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class PerformanceTestCommand extends Command
{
    protected $signature = 'test:performance {--count=1000 : Number of test queries}';
    protected $description = 'Test database performance with large dataset';

    public function handle()
    {
        $count = (int) $this->option('count');
        $this->info("Starting performance test with {$count} queries...");

        // Test 1: Simple SELECT queries
        $this->testSimpleQueries($count);

        // Test 2: Search queries
        $this->testSearchQueries($count);

        // Test 3: Filtered queries
        $this->testFilteredQueries($count);

        // Test 4: Pagination queries
        $this->testPaginationQueries($count);

        // Test 5: Cache performance
        $this->testCachePerformance($count);

        $this->info('Performance test completed!');
    }

    private function testSimpleQueries($count)
    {
        $this->info('Testing simple SELECT queries...');
        $startTime = microtime(true);
        
        for ($i = 0; $i < $count; $i++) {
            $offset = rand(0, 1000000);
            People::offset($offset)->limit(10)->get();
        }
        
        $endTime = microtime(true);
        $duration = $endTime - $startTime;
        $avgTime = $duration / $count;
        
        $this->info("Simple queries: {$count} queries in {$duration}s (avg: {$avgTime}s per query)");
    }

    private function testSearchQueries($count)
    {
        $this->info('Testing search queries...');
        $startTime = microtime(true);
        
        $searchTerms = ['john', 'turkey', '25', 'try', 'istanbul'];
        
        for ($i = 0; $i < $count; $i++) {
            $term = $searchTerms[array_rand($searchTerms)];
            People::where('first_name', 'ilike', "%{$term}%")
                  ->orWhere('last_name', 'ilike', "%{$term}%")
                  ->orWhere('email', 'ilike', "%{$term}%")
                  ->limit(50)
                  ->get();
        }
        
        $endTime = microtime(true);
        $duration = $endTime - $startTime;
        $avgTime = $duration / $count;
        
        $this->info("Search queries: {$count} queries in {$duration}s (avg: {$avgTime}s per query)");
    }

    private function testFilteredQueries($count)
    {
        $this->info('Testing filtered queries...');
        $startTime = microtime(true);
        
        $filters = [
            ['country' => 'Turkey', 'min_age' => 25, 'max_age' => 35],
            ['country' => 'USA', 'currency' => 'USD'],
            ['city' => 'Istanbul', 'age' => 30],
            ['district' => 'Kadıköy', 'currency' => 'TRY'],
        ];
        
        for ($i = 0; $i < $count; $i++) {
            $filter = $filters[array_rand($filters)];
            $query = People::query();
            
            foreach ($filter as $key => $value) {
                if (str_contains($key, 'age')) {
                    if ($key === 'min_age') {
                        $query->where('age', '>=', $value);
                    } elseif ($key === 'max_age') {
                        $query->where('age', '<=', $value);
                    }
                } else {
                    $query->where($key, 'ilike', "%{$value}%");
                }
            }
            
            $query->limit(100)->get();
        }
        
        $endTime = microtime(true);
        $duration = $endTime - $startTime;
        $avgTime = $duration / $count;
        
        $this->info("Filtered queries: {$count} queries in {$duration}s (avg: {$avgTime}s per query)");
    }

    private function testPaginationQueries($count)
    {
        $this->info('Testing pagination queries...');
        $startTime = microtime(true);
        
        for ($i = 0; $i < $count; $i++) {
            $page = rand(1, 1000);
            $perPage = rand(10, 100);
            
            People::paginate($perPage, ['*'], 'page', $page);
        }
        
        $endTime = microtime(true);
        $duration = $endTime - $startTime;
        $avgTime = $duration / $count;
        
        $this->info("Pagination queries: {$count} queries in {$duration}s (avg: {$avgTime}s per query)");
    }

    private function testCachePerformance($count)
    {
        $this->info('Testing cache performance...');
        $startTime = microtime(true);
        
        for ($i = 0; $i < $count; $i++) {
            $cacheKey = "test_performance_{$i}";
            
            // Test cache hit
            $data = Cache::remember($cacheKey, 300, function() {
                return People::limit(10)->get();
            });
        }
        
        $endTime = microtime(true);
        $duration = $endTime - $startTime;
        $avgTime = $duration / $count;
        
        $this->info("Cache queries: {$count} queries in {$duration}s (avg: {$avgTime}s per query)");
    }
}

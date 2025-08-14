<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use App\Services\CacheService;

class ClearApiCache extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'cache:clear-api {--tags=} {--all} {--stats}';

    /**
     * The console command description.
     */
    protected $description = 'Clear API response cache and people related caches';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tags = $this->option('tags') ? explode(',', $this->option('tags')) : null;
        $all = $this->option('all');
        $stats = $this->option('stats');

        if ($stats) {
            $this->showCacheStats();
            return;
        }

        if ($all) {
            $this->clearAllCaches();
        } elseif ($tags) {
            $this->clearTaggedCaches($tags);
        } else {
            $this->clearDefaultCaches();
        }
    }

    /**
     * Clear all people related caches
     */
    private function clearAllCaches()
    {
        $this->info('Clearing all people related caches...');
        
        Cache::tags(['people'])->flush();
        Cache::tags(['people-list'])->flush();
        Cache::tags(['person'])->flush();
        Cache::tags(['stats'])->flush();
        
        // Clear specific cache keys
        Cache::forget('people_stats');
        Cache::forget('people_detailed_stats');
        
        // Clear API response cache
        $this->clearApiResponseCache();
        
        $this->info('All caches cleared successfully!');
    }

    /**
     * Clear tagged caches
     */
    private function clearTaggedCaches(array $tags)
    {
        $this->info('Clearing caches for tags: ' . implode(', ', $tags));
        
        foreach ($tags as $tag) {
            Cache::tags([$tag])->flush();
            $this->line("Cleared cache tag: {$tag}");
        }
        
        $this->info('Tagged caches cleared successfully!');
    }

    /**
     * Clear default caches
     */
    private function clearDefaultCaches()
    {
        $this->info('Clearing default people caches...');
        
        $cacheService = new CacheService();
        $cacheService->invalidatePeopleCache();
        
        $this->info('Default caches cleared successfully!');
    }

    /**
     * Clear API response cache
     */
    private function clearApiResponseCache()
    {
        $this->info('Clearing API response cache...');
        
        // Get all cache keys and filter for API responses
        $keys = Cache::get('cache_keys', []);
        
        foreach ($keys as $key) {
            if (str_starts_with($key, 'api.response.')) {
                Cache::forget($key);
            }
        }
        
        $this->line('API response cache cleared');
    }

    /**
     * Show cache statistics
     */
    private function showCacheStats()
    {
        $cacheService = new CacheService();
        $stats = $cacheService->getCacheStats();
        
        $this->info('Cache Statistics:');
        $this->table(
            ['Setting', 'Value'],
            [
                ['Cache Driver', $stats['cache_driver']],
                ['Redis Connection', $stats['redis_connection']],
                ['Cache Prefix', $stats['cache_prefix']],
            ]
        );
        
        $this->info('TTL Settings:');
        $this->table(
            ['Cache Type', 'TTL'],
            collect($stats['ttl_settings'])->map(function($ttl, $type) {
                return [$type, $ttl];
            })->toArray()
        );
    }
} 
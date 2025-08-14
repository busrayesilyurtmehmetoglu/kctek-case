<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;

class WarmUpCache extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'cache:warm-up {--force}';

    /**
     * The console command description.
     */
    protected $description = 'Warm up cache with frequently accessed data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');
        
        if (!$force && !$this->confirm('This will warm up the cache. Continue?')) {
            $this->info('Cache warming cancelled.');
            return;
        }

        $this->info('Starting cache warm-up...');
        
        $cacheService = new CacheService();
        
        try {
            $startTime = microtime(true);
            
            // Warm up cache
            $cacheService->warmUpCache();
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            $this->info("Cache warm-up completed successfully in {$duration} seconds!");
            
            // Show cache stats
            $this->showCacheStats($cacheService);
            
        } catch (\Exception $e) {
            $this->error('Cache warm-up failed: ' . $e->getMessage());
        }
    }

    /**
     * Show cache statistics after warm-up
     */
    private function showCacheStats(CacheService $cacheService)
    {
        $stats = $cacheService->getCacheStats();
        
        $this->info('Cache Configuration:');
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
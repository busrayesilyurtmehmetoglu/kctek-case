<?php

namespace App\Services;

use App\Models\People;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CacheService
{
    const CACHE_TTL = 3600; // 1 hour
    const PEOPLE_LIST_TTL = 900; // 15 minutes
    const STATS_TTL = 600; // 10 minutes
    const PERSON_TTL = 1800; // 30 minutes
    
    /**
     * Get people list with caching
     */
    public function getPeopleList($filters, $page, $perPage)
    {
        $cacheKey = $this->generatePeopleListKey($filters, $page, $perPage);
        
        return Cache::tags(['people', 'people-list'])->remember($cacheKey, self::PEOPLE_LIST_TTL, function() use ($filters, $page, $perPage) {
            $query = People::with(['country', 'city', 'district']);
            
            // Apply search filter
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('national_id', 'like', "%{$search}%")
                      ->orWhereHas('country', function ($countryQuery) use ($search) {
                          $countryQuery->where('name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('city', function ($cityQuery) use ($search) {
                          $cityQuery->where('name', 'like', "%{$search}%");
                      })
                      ->orWhereHas('district', function ($districtQuery) use ($search) {
                          $districtQuery->where('name', 'like', "%{$search}%");
                      });
                });
            }
            
            // Apply country filter
            if (isset($filters['country_id']) && !empty($filters['country_id'])) {
                $query->byCountry($filters['country_id']);
            }
            
            // Apply city filter
            if (isset($filters['city_id']) && !empty($filters['city_id'])) {
                $query->byCity($filters['city_id']);
            }
            
            // Apply district filter
            if (isset($filters['district_id']) && !empty($filters['district_id'])) {
                $query->byDistrict($filters['district_id']);
            }
            
            // Apply currency filter
            if (isset($filters['currency']) && !empty($filters['currency'])) {
                $query->byCurrency($filters['currency']);
            }
            
            // Apply birth date filters
            if (isset($filters['birth_date_from'])) {
                $query->where('birth_date', '>=', $filters['birth_date_from']);
            }
            
            if (isset($filters['birth_date_to'])) {
                $query->where('birth_date', '<=', $filters['birth_date_to']);
            }
            
            // Apply sorting
            $sortBy = $filters['sort_by'] ?? 'created_at';
            $sortOrder = $filters['sort_order'] ?? 'desc';
            
            $allowedSortFields = ['id', 'first_name', 'last_name', 'email', 'country_id', 'city_id', 'district_id', 'created_at', 'updated_at'];
            if (!in_array($sortBy, $allowedSortFields)) {
                $sortBy = 'created_at';
            }
            
            $query->orderBy($sortBy, $sortOrder);
            
            return $query->paginate($perPage, ['*'], 'page', $page);
        });
    }
    
    /**
     * Get individual person with caching
     */
    public function getPerson($id)
    {
        $cacheKey = "person.{$id}";
        
        return Cache::tags(['people', 'person'])->remember($cacheKey, self::PERSON_TTL, function() use ($id) {
            return People::with(['country', 'city', 'district'])->findOrFail($id);
        });
    }
    
    /**
     * Get people statistics with caching
     */
    public function getPeopleStats()
    {
        return Cache::tags(['people', 'stats'])->remember('people_dashboard_stats', self::STATS_TTL, function () {
            $now = now();
            $today = $now->startOfDay();
            $thisWeek = $now->startOfWeek();
            $thisMonth = $now->startOfMonth();
            
            return [
                'totalPeople' => People::count(),
                'todayAdded' => People::where('created_at', '>=', $today)->count(),
                'thisWeekAdded' => People::where('created_at', '>=', $thisWeek)->count(),
                'thisMonthAdded' => People::where('created_at', '>=', $thisMonth)->count(),
                // Additional stats for detailed view
                'by_country' => People::with('country')
                    ->select('country_id', DB::raw('count(*) as count'))
                    ->whereNotNull('country_id')
                    ->groupBy('country_id')
                    ->orderBy('count', 'desc')
                    ->limit(10)
                    ->get(),
                'by_currency' => People::select('currency', DB::raw('count(*) as count'))
                    ->whereNotNull('currency')
                    ->groupBy('currency')
                    ->orderBy('count', 'desc')
                    ->get(),
                'recent_additions' => People::orderBy('created_at', 'desc')->limit(5)->get(['id', 'first_name', 'last_name', 'created_at'])
            ];
        });
    }
    
    /**
     * Invalidate all people related caches
     */
    public function invalidatePeopleCache()
    {
        Cache::tags(['people'])->flush();
    }
    
    /**
     * Invalidate specific person cache
     */
    public function invalidatePersonCache($id)
    {
        Cache::tags(['person'])->flush();
        Cache::forget("person.{$id}");
    }
    
    /**
     * Invalidate people list cache
     */
    public function invalidatePeopleListCache()
    {
        Cache::tags(['people-list'])->flush();
    }
    
    /**
     * Invalidate statistics cache
     */
    public function invalidateStatsCache()
    {
        Cache::tags(['stats'])->flush();
        Cache::forget('people_detailed_stats');
        Cache::forget('people_stats');
    }
    
    /**
     * Generate cache key for people list
     */
    private function generatePeopleListKey($filters, $page, $perPage)
    {
        $filterString = http_build_query($filters);
        return "people.list." . md5($filterString . ".page.{$page}.per_page.{$perPage}");
    }
    
    /**
     * Cache API response
     */
    public function cacheApiResponse($key, $data, $ttl = self::CACHE_TTL)
    {
        Cache::put($key, $data, $ttl);
    }
    
    /**
     * Get cached API response
     */
    public function getCachedApiResponse($key)
    {
        return Cache::get($key);
    }
    
    /**
     * Warm up cache for frequently accessed data
     */
    public function warmUpCache()
    {
        // Warm up people list cache for common queries
        $commonFilters = [
            ['search' => '', 'sort_by' => 'created_at', 'sort_order' => 'desc'],
            ['sort_by' => 'first_name', 'sort_order' => 'asc'],
            ['sort_by' => 'birth_date', 'sort_order' => 'asc'],
        ];
        
        foreach ($commonFilters as $filters) {
            $this->getPeopleList($filters, 1, 25);
        }
        
        // Warm up statistics
        $this->getPeopleStats();
    }
    
    /**
     * Get cache statistics
     */
    public function getCacheStats()
    {
        return [
            'cache_driver' => config('cache.default'),
            'redis_connection' => config('cache.stores.redis.connection'),
            'cache_prefix' => config('cache.prefix'),
            'ttl_settings' => [
                'people_list' => self::PEOPLE_LIST_TTL . ' seconds',
                'person' => self::PERSON_TTL . ' seconds',
                'stats' => self::STATS_TTL . ' seconds',
                'default' => self::CACHE_TTL . ' seconds',
            ]
        ];
    }
} 
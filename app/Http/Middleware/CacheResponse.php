<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CacheResponse
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, $ttl = 300): Response
    {
        // Only cache GET requests
        if ($request->method() !== 'GET') {
            return $next($request);
        }

        // Skip caching for authenticated requests or specific paths
        if ($request->user() || $this->shouldSkipCache($request)) {
            return $next($request);
        }

        $cacheKey = $this->generateCacheKey($request);

        // Check if response is cached
        if (Cache::has($cacheKey)) {
            $cachedResponse = Cache::get($cacheKey);
            return response($cachedResponse['content'], $cachedResponse['status'])
                ->withHeaders($cachedResponse['headers']);
        }

        $response = $next($request);

        // Cache successful responses
        if ($response->getStatusCode() === 200) {
            $responseData = [
                'content' => $response->getContent(),
                'status' => $response->getStatusCode(),
                'headers' => $response->headers->all()
            ];

            Cache::put($cacheKey, $responseData, $ttl);
        }

        return $response;
    }

    /**
     * Generate cache key based on request
     */
    private function generateCacheKey(Request $request): string
    {
        $uri = $request->getUri();
        $query = $request->query();
        
        // Sort query parameters for consistent cache keys
        ksort($query);
        
        $queryString = http_build_query($query);
        $fullUrl = $uri . ($queryString ? "?{$queryString}" : '');
        
        return 'api.response.' . md5($fullUrl);
    }

    /**
     * Check if request should skip caching
     */
    private function shouldSkipCache(Request $request): bool
    {
        $skipPaths = [
            '/api/v1/people/export',
            '/api/v1/statistics',
            '/api/v1/people/search',
        ];

        foreach ($skipPaths as $path) {
            if (str_starts_with($request->path(), trim($path, '/'))) {
                return true;
            }
        }

        // Skip if cache-busting headers are present
        if ($request->header('Cache-Control') === 'no-cache' || 
            $request->header('Pragma') === 'no-cache') {
            return true;
        }

        return false;
    }
} 
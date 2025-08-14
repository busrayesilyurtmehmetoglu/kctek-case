<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class QueryLogMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Query sayacını sıfırla
        DB::enableQueryLog();
        
        $startTime = microtime(true);
        
        $response = $next($request);
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // milisaniye
        
        // Query log'unu al
        $queries = DB::getQueryLog();
        
        // Yavaş sorguları logla (100ms üzeri)
        if ($executionTime > 100) {
            Log::warning('Yavaş sorgu tespit edildi', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'execution_time' => round($executionTime, 2) . 'ms',
                'query_count' => count($queries),
                'queries' => array_map(function ($query) {
                    return [
                        'sql' => $query['query'],
                        'time' => $query['time'] ?? 'N/A',
                        'bindings' => $query['bindings'] ?? [],
                    ];
                }, $queries)
            ]);
        }
        
        // Debug modunda tüm sorguları göster
        if (config('app.debug')) {
            $totalQueryTime = array_sum(array_column($queries, 'time'));
            
            if (count($queries) > 0) {
                Log::info('Database Queries', [
                    'url' => $request->fullUrl(),
                    'total_queries' => count($queries),
                    'total_time' => round($totalQueryTime, 2) . 'ms',
                    'execution_time' => round($executionTime, 2) . 'ms',
                ]);
            }
        }
        
        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequests
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        $response = $next($request);
        
        $duration = microtime(true) - $startTime;
        $memoryUsed = memory_get_usage() - $startMemory;
        $peakMemory = memory_get_peak_usage();
        
        // Log API request details
        $logData = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => auth()->id(),
            'status_code' => $response->getStatusCode(),
            'duration' => round($duration * 1000, 2) . 'ms',
            'memory_used' => $this->formatBytes($memoryUsed),
            'peak_memory' => $this->formatBytes($peakMemory),
            'request_size' => $this->formatBytes($request->header('content-length', 0)),
            'response_size' => $this->formatBytes(strlen($response->getContent())),
        ];
        
        // Log to API channel
        Log::channel('api')->info('API Request', $logData);
        
        // Log slow requests as warnings
        if ($duration > 2.0) {
            Log::channel('performance')->warning('Slow API Request', [
                'url' => $request->fullUrl(),
                'duration' => round($duration, 2) . 's',
                'method' => $request->method(),
                'user_id' => auth()->id()
            ]);
        }
        
        // Log high memory usage
        if ($peakMemory > 50 * 1024 * 1024) { // 50MB
            Log::channel('performance')->warning('High Memory Usage', [
                'url' => $request->fullUrl(),
                'peak_memory' => $this->formatBytes($peakMemory),
                'method' => $request->method(),
                'user_id' => auth()->id()
            ]);
        }
        
        // Log errors
        if ($response->getStatusCode() >= 400) {
            Log::channel('api')->error('API Error', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'status_code' => $response->getStatusCode(),
                'user_id' => auth()->id(),
                'ip' => $request->ip()
            ]);
        }
        
        return $response;
    }
    
    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
} 
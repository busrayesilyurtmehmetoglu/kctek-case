<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SecurityLogging
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Log authentication attempts
        if ($request->is('api/v1/auth/login')) {
            Log::channel('security')->info('Login attempt', [
                'email' => $request->input('email'),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString()
            ]);
        }
        
        // Log registration attempts
        if ($request->is('api/v1/auth/register')) {
            Log::channel('security')->info('Registration attempt', [
                'email' => $request->input('email'),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString()
            ]);
        }
        
        // Log 2FA attempts
        if ($request->is('api/v1/auth/verify-2fa')) {
            Log::channel('security')->info('2FA verification attempt', [
                'user_id' => auth()->id(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString()
            ]);
        }
        
        $response = $next($request);
        
        // Log failed authentication
        if ($response->getStatusCode() === 401) {
            Log::channel('security')->warning('Unauthorized access attempt', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString()
            ]);
        }
        
        // Log forbidden access
        if ($response->getStatusCode() === 403) {
            Log::channel('security')->warning('Forbidden access attempt', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'user_id' => auth()->id(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString()
            ]);
        }
        
        // Log successful login
        if ($request->is('api/v1/auth/login') && $response->getStatusCode() === 200) {
            $responseData = json_decode($response->getContent(), true);
            if (isset($responseData['data']['user']['id'])) {
                Log::channel('security')->info('Successful login', [
                    'user_id' => $responseData['data']['user']['id'],
                    'email' => $request->input('email'),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'timestamp' => now()->toISOString()
                ]);
            }
        }
        
        // Log logout
        if ($request->is('api/v1/auth/logout') && $response->getStatusCode() === 200) {
            Log::channel('security')->info('User logout', [
                'user_id' => auth()->id(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toISOString()
            ]);
        }
        
        // Log sensitive operations
        $sensitiveOperations = [
            'api/v1/users' => 'User management',
            'api/v1/people' => 'People management',
            'api/v1/logs' => 'Log management'
        ];
        
        foreach ($sensitiveOperations as $path => $operation) {
            if (str_starts_with($request->path(), $path) && in_array($request->method(), ['POST', 'PUT', 'DELETE'])) {
                Log::channel('security')->info("Sensitive operation: {$operation}", [
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'user_id' => auth()->id(),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'timestamp' => now()->toISOString()
                ]);
                break;
            }
        }
        
        return $response;
    }
} 
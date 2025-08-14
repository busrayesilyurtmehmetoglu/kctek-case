<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// API Version 1
Route::prefix('v1')->group(function () {
    
    // Public routes (no authentication required)
    Route::post('/auth/login', [App\Http\Controllers\Api\V1\AuthController::class, 'login']);
    Route::post('/auth/register', [App\Http\Controllers\Api\V1\AuthController::class, 'register']);
    Route::post('/auth/verify-2fa', [App\Http\Controllers\Api\V1\AuthController::class, 'verify2FA']);
    Route::post('/auth/resend-2fa', [App\Http\Controllers\Api\V1\AuthController::class, 'resend2FA']);
    
    // Health check
    Route::get('/health', function () {
        return response()->json([
            'status' => 'success',
            'message' => 'Qulak Backend API is running',
            'version' => '1.0.0',
            'timestamp' => now()->toISOString()
        ]);
    });
    
    // Public reference data (no authentication required)
    Route::get('/countries', [App\Http\Controllers\Api\V1\CountryController::class, 'index']);
    Route::get('/cities', [App\Http\Controllers\Api\V1\CityController::class, 'index']);
    Route::get('/districts', [App\Http\Controllers\Api\V1\DistrictController::class, 'index']);
    
    // Protected routes (authentication required)
    Route::middleware(['jwt.auth', 'log.api', 'log.security'])->group(function () {
        
        // User profile
        Route::get('/user/profile', [App\Http\Controllers\Api\V1\UserController::class, 'profile']);
        Route::put('/user/profile', [App\Http\Controllers\Api\V1\UserController::class, 'updateProfile']);
        Route::put('/user/password', [App\Http\Controllers\Api\V1\UserController::class, 'updatePassword']);
        
        // People management with permissions - QU-9 CRUD API Endpoints
        Route::prefix('people')->middleware(['permission:people.view', 'cache.response:900'])->group(function () {
            Route::get('/', [App\Http\Controllers\Api\V1\PeopleController::class, 'index']);
            Route::get('/recent', [App\Http\Controllers\Api\V1\PeopleController::class, 'recentPeople']);
            Route::get('/search', [App\Http\Controllers\Api\V1\PeopleController::class, 'search']);
            Route::get('/statistics', [App\Http\Controllers\Api\V1\PeopleController::class, 'statistics']);
            Route::get('/export/{format?}', [App\Http\Controllers\Api\V1\PeopleController::class, 'export']);
            Route::get('/{people}', [App\Http\Controllers\Api\V1\PeopleController::class, 'show']);
        });
        
        Route::post('/people', [App\Http\Controllers\Api\V1\PeopleController::class, 'store'])
            ->middleware('permission:people.create');
        Route::put('/people/{people}', [App\Http\Controllers\Api\V1\PeopleController::class, 'update'])
            ->middleware('permission:people.edit');
        Route::delete('/people/{people}', [App\Http\Controllers\Api\V1\PeopleController::class, 'destroy'])
            ->middleware('permission:people.delete');
        Route::post('/people/bulk-delete', [App\Http\Controllers\Api\V1\PeopleController::class, 'bulkDelete'])
            ->middleware('permission:people.delete');
        
        // Statistics
        Route::get('/statistics', [App\Http\Controllers\Api\V1\StatisticsController::class, 'index']);
        
        // Admin only routes
        Route::middleware('permission:users.manage')->group(function () {
            Route::get('/users', [App\Http\Controllers\Api\V1\UserController::class, 'index']);
            Route::post('/users', [App\Http\Controllers\Api\V1\UserController::class, 'store']);
            Route::get('/users/{user}', [App\Http\Controllers\Api\V1\UserController::class, 'show']);
            Route::put('/users/{user}', [App\Http\Controllers\Api\V1\UserController::class, 'update']);
            Route::delete('/users/{user}', [App\Http\Controllers\Api\V1\UserController::class, 'destroy']);
        });
        
        // Logs management (admin only)
        Route::prefix('logs')->middleware(['permission:logs.view'])->group(function () {
            Route::get('/', [App\Http\Controllers\Api\V1\LogController::class, 'index']);
            Route::get('/statistics', [App\Http\Controllers\Api\V1\LogController::class, 'statistics']);
            Route::get('/search', [App\Http\Controllers\Api\V1\LogController::class, 'search']);
            Route::get('/{file}', [App\Http\Controllers\Api\V1\LogController::class, 'show']);
            Route::get('/{file}/download', [App\Http\Controllers\Api\V1\LogController::class, 'download']);
            Route::delete('/{file}', [App\Http\Controllers\Api\V1\LogController::class, 'clear']);
        });
        
        // Auth (protected)
        Route::post('/auth/logout', [App\Http\Controllers\Api\V1\AuthController::class, 'logout']);
        Route::get('/auth/me', [App\Http\Controllers\Api\V1\AuthController::class, 'me']);
    });
    
    // Refresh token (uses jwt.refresh middleware)
    Route::middleware('jwt.refresh')->group(function () {
        Route::post('/auth/refresh', [App\Http\Controllers\Api\V1\AuthController::class, 'refresh']);
    });
});

// Fallback for undefined routes
Route::fallback(function () {
    return response()->json([
        'status' => 'error',
        'message' => 'API endpoint not found',
        'available_versions' => ['v1']
    ], 404);
}); 
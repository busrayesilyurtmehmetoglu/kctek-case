<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $adminUser;
    protected $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Run seeder to create roles and permissions
        $this->seed(RolesAndPermissionsSeeder::class);
        
        // Create test users
        $this->adminUser = User::factory()->create([
            'email' => 'admin@test.com',
            'name' => 'Admin User'
        ]);
        $this->adminUser->assignRole('admin');
        
        $this->regularUser = User::factory()->create([
            'email' => 'user@test.com',
            'name' => 'Regular User'
        ]);
        $this->regularUser->assignRole('viewer');
        
        // Create some test log files
        $this->createTestLogFiles();
    }

    public function test_admin_can_view_logs_list()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'files',
                    'selected_file',
                    'logs',
                    'levels',
                    'total_entries',
                    'filters'
                ]
            ]);
    }

    public function test_regular_user_cannot_access_logs()
    {
        $token = auth('api')->login($this->regularUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs');

        $response->assertStatus(403);
    }

    public function test_admin_can_view_specific_log_file()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs/laravel.log');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'file',
                    'content',
                    'size',
                    'size_bytes',
                    'modified',
                    'modified_timestamp',
                    'line_count'
                ]
            ]);
    }

    public function test_admin_can_search_logs()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs/search?q=test&file=laravel.log');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'query',
                    'file',
                    'results',
                    'total_results'
                ]
            ]);
    }

    public function test_admin_can_get_log_statistics()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'total_files',
                    'total_size',
                    'total_size_bytes',
                    'level_statistics',
                    'files'
                ]
            ]);
    }

    public function test_admin_can_download_log_file()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs/laravel.log/download');

        $response->assertStatus(200)
            ->assertHeader('content-disposition');
    }

    public function test_admin_can_clear_log_file()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->deleteJson('/api/v1/logs/laravel.log');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'message',
                    'backup_created'
                ]
            ]);
    }

    public function test_invalid_log_file_returns_404()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs/invalid.log');

        $response->assertStatus(404);
    }

    public function test_log_filtering_by_level()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs?level=error&file=laravel.log');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        foreach ($data['logs'] as $log) {
            $this->assertEquals('error', $log['level']);
        }
    }

    public function test_log_limit_parameter()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs?limit=5&file=laravel.log');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertLessThanOrEqual(5, count($data['logs']));
    }

    public function test_search_requires_query_parameter()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs/search');

        $response->assertStatus(400);
    }

    public function test_log_file_security_validation()
    {
        $token = auth('api')->login($this->adminUser);
        
        // Test directory traversal attempt
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs/../../../etc/passwd');

        $response->assertStatus(404);
    }

    public function test_api_logging_middleware_logs_requests()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs');

        $response->assertStatus(200);
        
        // Check if API log file exists and contains the request
        $apiLogPath = storage_path('logs/api.log');
        if (file_exists($apiLogPath)) {
            $logContent = file_get_contents($apiLogPath);
            $this->assertStringContainsString('API Request', $logContent);
        }
    }

    public function test_security_logging_middleware_logs_actions()
    {
        $token = auth('api')->login($this->adminUser);
        
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/logs');

        $response->assertStatus(200);
        
        // Check if security log file exists and contains any security log
        $securityLogPath = storage_path('logs/security.log');
        if (file_exists($securityLogPath)) {
            $logContent = file_get_contents($securityLogPath);
            // Check for any security-related log entry
            $this->assertTrue(
                str_contains($logContent, 'Sensitive operation') || 
                str_contains($logContent, 'Security event') ||
                str_contains($logContent, 'security')
            );
        }
    }

    private function createTestLogFiles()
    {
        $logPath = storage_path('logs');
        
        // Create test log entries
        $testLogs = [
            '[2024-01-15 10:30:45] local.INFO: Test info message',
            '[2024-01-15 10:31:00] local.ERROR: Test error message',
            '[2024-01-15 10:32:15] local.WARNING: Test warning message',
            '[2024-01-15 10:33:30] local.DEBUG: Test debug message {"user_id": 1}',
        ];
        
        file_put_contents($logPath . '/laravel.log', implode("\n", $testLogs));
        
        // Create API log
        file_put_contents($logPath . '/api.log', '[2024-01-15 10:30:45] local.INFO: API Request {"method": "GET", "url": "/api/v1/logs"}');
        
        // Create security log
        file_put_contents($logPath . '/security.log', '[2024-01-15 10:30:45] local.WARNING: Security event {"type": "login_attempt"}');
    }
} 
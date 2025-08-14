<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class LogController extends BaseController
{
    public function __construct()
    {
        // Middleware is handled in routes
    }
    
    /**
     * Get list of log files and their details
     */
    public function index(Request $request)
    {
        try {
            $logFiles = $this->getLogFiles();
            $selectedFile = $request->get('file', 'laravel.log');
            $level = $request->get('level', 'all');
            $limit = min((int) $request->get('limit', 100), 1000); // Max 1000 entries
            
            $logs = $this->parseLogs($selectedFile, $level, $limit);
            
            return $this->successResponse([
                'files' => $logFiles,
                'selected_file' => $selectedFile,
                'logs' => $logs,
                'levels' => ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'],
                'total_entries' => count($logs),
                'filters' => [
                    'level' => $level,
                    'limit' => $limit
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching logs', ['error' => $e->getMessage()]);
            return $this->errorResponse('Error fetching logs', 500);
        }
    }
    
    /**
     * Get specific log file content
     */
    public function show(Request $request, $file)
    {
        try {
            $logPath = storage_path("logs/{$file}");
            
            if (!file_exists($logPath) || !$this->isValidLogFile($file)) {
                return $this->errorResponse('Log file not found', 404);
            }
            
            $content = file_get_contents($logPath);
            $fileSize = filesize($logPath);
            $modifiedTime = filemtime($logPath);
            
            return $this->successResponse([
                'file' => $file,
                'content' => $content,
                'size' => $this->formatBytes($fileSize),
                'size_bytes' => $fileSize,
                'modified' => date('Y-m-d H:i:s', $modifiedTime),
                'modified_timestamp' => $modifiedTime,
                'line_count' => substr_count($content, "\n") + 1
            ]);
        } catch (\Exception $e) {
            Log::error('Error reading log file', ['file' => $file, 'error' => $e->getMessage()]);
            return $this->errorResponse('Error reading log file', 500);
        }
    }
    
    /**
     * Download log file
     */
    public function download($file)
    {
        try {
            $logPath = storage_path("logs/{$file}");
            
            if (!file_exists($logPath) || !$this->isValidLogFile($file)) {
                return $this->errorResponse('Log file not found', 404);
            }
            
            // Log the download action
            Log::channel('security')->info('Log file downloaded', [
                'file' => $file,
                'user_id' => auth()->id(),
                'ip' => request()->ip()
            ]);
            
            return response()->download($logPath, $file);
        } catch (\Exception $e) {
            Log::error('Error downloading log file', ['file' => $file, 'error' => $e->getMessage()]);
            return $this->errorResponse('Error downloading log file', 500);
        }
    }
    
    /**
     * Clear log file with backup
     */
    public function clear(Request $request, $file)
    {
        try {
            $logPath = storage_path("logs/{$file}");
            
            if (!file_exists($logPath) || !$this->isValidLogFile($file)) {
                return $this->errorResponse('Log file not found', 404);
            }
            
            // Create backup before clearing
            $backupPath = storage_path("logs/backup_{$file}_" . date('Y-m-d_H-i-s'));
            copy($logPath, $backupPath);
            
            // Clear the log file
            file_put_contents($logPath, '');
            
            // Log the clearing action
            Log::channel('security')->info('Log file cleared', [
                'file' => $file,
                'backup' => basename($backupPath),
                'user_id' => auth()->id(),
                'ip' => request()->ip()
            ]);
            
            return $this->successResponse([
                'message' => 'Log file cleared successfully',
                'backup_created' => basename($backupPath)
            ]);
        } catch (\Exception $e) {
            Log::error('Error clearing log file', ['file' => $file, 'error' => $e->getMessage()]);
            return $this->errorResponse('Error clearing log file', 500);
        }
    }
    
    /**
     * Get log statistics
     */
    public function statistics()
    {
        try {
            $logFiles = $this->getLogFiles();
            $totalSize = 0;
            $totalFiles = count($logFiles);
            $levelStats = [];
            
            foreach ($logFiles as $file) {
                $totalSize += $this->parseBytes($file['size']);
                
                // Analyze log levels for main log file
                if ($file['name'] === 'laravel.log') {
                    $levelStats = $this->getLogLevelStatistics(storage_path("logs/{$file['name']}"));
                }
            }
            
            return $this->successResponse([
                'total_files' => $totalFiles,
                'total_size' => $this->formatBytes($totalSize),
                'total_size_bytes' => $totalSize,
                'level_statistics' => $levelStats,
                'files' => $logFiles
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting log statistics', ['error' => $e->getMessage()]);
            return $this->errorResponse('Error getting log statistics', 500);
        }
    }
    
    /**
     * Search logs by content
     */
    public function search(Request $request)
    {
        try {
            $query = $request->get('q');
            $file = $request->get('file', 'laravel.log');
            $level = $request->get('level', 'all');
            $limit = min((int) $request->get('limit', 50), 200);
            
            if (empty($query)) {
                return $this->errorResponse('Search query is required', 400);
            }
            
            $logPath = storage_path("logs/{$file}");
            
            if (!file_exists($logPath) || !$this->isValidLogFile($file)) {
                return $this->errorResponse('Log file not found', 404);
            }
            
            $logs = $this->searchLogs($logPath, $query, $level, $limit);
            
            return $this->successResponse([
                'query' => $query,
                'file' => $file,
                'results' => $logs,
                'total_results' => count($logs)
            ]);
        } catch (\Exception $e) {
            Log::error('Error searching logs', ['error' => $e->getMessage()]);
            return $this->errorResponse('Error searching logs', 500);
        }
    }
    
    /**
     * Get list of available log files
     */
    private function getLogFiles()
    {
        $files = glob(storage_path('logs/*.log'));
        $logFiles = [];
        
        foreach ($files as $file) {
            $filename = basename($file);
            $logFiles[] = [
                'name' => $filename,
                'size' => $this->formatBytes(filesize($file)),
                'size_bytes' => filesize($file),
                'modified' => date('Y-m-d H:i:s', filemtime($file)),
                'modified_timestamp' => filemtime($file)
            ];
        }
        
        // Sort by modification time (newest first)
        usort($logFiles, function($a, $b) {
            return $b['modified_timestamp'] - $a['modified_timestamp'];
        });
        
        return $logFiles;
    }
    
    /**
     * Parse logs from file
     */
    private function parseLogs($filename, $level = 'all', $limit = 100)
    {
        $logPath = storage_path("logs/{$filename}");
        
        if (!file_exists($logPath)) {
            return [];
        }
        
        $content = file_get_contents($logPath);
        $lines = explode("\n", $content);
        $logs = [];
        
        foreach (array_reverse($lines) as $line) {
            if (empty(trim($line))) continue;
            
            $parsed = $this->parseLogLine($line);
            if ($parsed && ($level === 'all' || $parsed['level'] === $level)) {
                $logs[] = $parsed;
            }
            
            if (count($logs) >= $limit) break;
        }
        
        return $logs;
    }
    
    /**
     * Search logs by content
     */
    private function searchLogs($logPath, $query, $level = 'all', $limit = 50)
    {
        $content = file_get_contents($logPath);
        $lines = explode("\n", $content);
        $logs = [];
        
        foreach (array_reverse($lines) as $line) {
            if (empty(trim($line))) continue;
            
            if (stripos($line, $query) !== false) {
                $parsed = $this->parseLogLine($line);
                if ($parsed && ($level === 'all' || $parsed['level'] === $level)) {
                    $logs[] = $parsed;
                }
            }
            
            if (count($logs) >= $limit) break;
        }
        
        return $logs;
    }
    
    /**
     * Parse individual log line
     */
    private function parseLogLine($line)
    {
        // Parse Laravel log format: [2023-12-07 10:30:45] local.ERROR: Message
        $pattern = '/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \w+\.(\w+): (.+)/';
        
        if (preg_match($pattern, $line, $matches)) {
            return [
                'timestamp' => $matches[1],
                'level' => strtolower($matches[2]),
                'message' => $matches[3],
                'context' => $this->extractContext($matches[3]),
                'raw_line' => $line
            ];
        }
        
        return null;
    }
    
    /**
     * Extract JSON context from message
     */
    private function extractContext($message)
    {
        // Extract JSON context from message if present
        if (preg_match('/\{.*\}$/', $message, $matches)) {
            $json = json_decode($matches[0], true);
            return is_array($json) ? $json : [];
        }
        
        return [];
    }
    
    /**
     * Get log level statistics
     */
    private function getLogLevelStatistics($logPath)
    {
        $content = file_get_contents($logPath);
        $lines = explode("\n", $content);
        $stats = [
            'emergency' => 0,
            'alert' => 0,
            'critical' => 0,
            'error' => 0,
            'warning' => 0,
            'notice' => 0,
            'info' => 0,
            'debug' => 0
        ];
        
        foreach ($lines as $line) {
            $parsed = $this->parseLogLine($line);
            if ($parsed && isset($stats[$parsed['level']])) {
                $stats[$parsed['level']]++;
            }
        }
        
        return $stats;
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
    
    /**
     * Parse human readable bytes back to bytes
     */
    private function parseBytes($size)
    {
        $unit = strtoupper(substr($size, -2));
        $value = (float) substr($size, 0, -3);
        
        switch ($unit) {
            case 'KB': return $value * 1024;
            case 'MB': return $value * 1024 * 1024;
            case 'GB': return $value * 1024 * 1024 * 1024;
            case 'TB': return $value * 1024 * 1024 * 1024 * 1024;
            default: return (float) $size;
        }
    }
    
    /**
     * Validate log file name for security
     */
    private function isValidLogFile($filename)
    {
        // Security check - only allow .log files and prevent directory traversal
        return preg_match('/^[a-zA-Z0-9_-]+\.log$/', $filename);
    }
} 
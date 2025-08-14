<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class RotateLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:rotate 
                            {--days=30 : Number of days to keep logs before rotation}
                            {--compress : Compress old log files}
                            {--cleanup : Remove old compressed files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rotate and compress old log files';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $logPath = storage_path('logs');
        $daysToKeep = $this->option('days');
        $shouldCompress = $this->option('compress');
        $shouldCleanup = $this->option('cleanup');
        
        $this->info("Starting log rotation process...");
        $this->info("Log path: {$logPath}");
        $this->info("Days to keep: {$daysToKeep}");
        
        if (!is_dir($logPath)) {
            $this->error("Log directory does not exist: {$logPath}");
            return 1;
        }
        
        $files = glob("{$logPath}/*.log");
        $rotatedCount = 0;
        $compressedCount = 0;
        $cleanedCount = 0;
        
        foreach ($files as $file) {
            $fileAge = time() - filemtime($file);
            $daysOld = floor($fileAge / (24 * 60 * 60));
            $filename = basename($file);
            
            if ($daysOld > $daysToKeep) {
                $this->info("Processing: {$filename} ({$daysOld} days old)");
                
                // Create backup before rotation
                $backupPath = "{$logPath}/backup_{$filename}_" . date('Y-m-d_H-i-s');
                if (copy($file, $backupPath)) {
                    $this->line("  ✓ Backup created: " . basename($backupPath));
                }
                
                if ($shouldCompress) {
                    // Compress the log file
                    $compressed = gzencode(file_get_contents($file));
                    $compressedPath = $file . '.gz';
                    
                    if (file_put_contents($compressedPath, $compressed)) {
                        $this->line("  ✓ Compressed: {$filename}.gz");
                        $compressedCount++;
                        
                        // Remove original file after successful compression
                        if (unlink($file)) {
                            $this->line("  ✓ Removed original: {$filename}");
                        }
                    } else {
                        $this->error("  ✗ Failed to compress: {$filename}");
                    }
                } else {
                    // Just clear the log file
                    if (file_put_contents($file, '')) {
                        $this->line("  ✓ Cleared: {$filename}");
                        $rotatedCount++;
                    } else {
                        $this->error("  ✗ Failed to clear: {$filename}");
                    }
                }
            }
        }
        
        // Cleanup old compressed files
        if ($shouldCleanup) {
            $this->info("Cleaning up old compressed files...");
            $compressedFiles = glob("{$logPath}/*.log.gz");
            
            foreach ($compressedFiles as $file) {
                $fileAge = time() - filemtime($file);
                $daysOld = floor($fileAge / (24 * 60 * 60));
                
                if ($daysOld > ($daysToKeep * 2)) { // Keep compressed files for 2x longer
                    if (unlink($file)) {
                        $this->line("  ✓ Removed old compressed: " . basename($file));
                        $cleanedCount++;
                    }
                }
            }
        }
        
        // Cleanup old backup files
        $backupFiles = glob("{$logPath}/backup_*.log_*");
        foreach ($backupFiles as $file) {
            $fileAge = time() - filemtime($file);
            $daysOld = floor($fileAge / (24 * 60 * 60));
            
            if ($daysOld > ($daysToKeep * 3)) { // Keep backups for 3x longer
                if (unlink($file)) {
                    $this->line("  ✓ Removed old backup: " . basename($file));
                    $cleanedCount++;
                }
            }
        }
        
        // Summary
        $this->newLine();
        $this->info("Log rotation completed!");
        $this->table(
            ['Action', 'Count'],
            [
                ['Rotated', $rotatedCount],
                ['Compressed', $compressedCount],
                ['Cleaned', $cleanedCount],
            ]
        );
        
        // Log the rotation
        Log::channel('api')->info('Log rotation completed', [
            'rotated_count' => $rotatedCount,
            'compressed_count' => $compressedCount,
            'cleaned_count' => $cleanedCount,
            'days_to_keep' => $daysToKeep
        ]);
        
        return 0;
    }
} 
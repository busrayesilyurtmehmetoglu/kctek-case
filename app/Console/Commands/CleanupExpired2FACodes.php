<?php

namespace App\Console\Commands;

use App\Services\TwoFactorService;
use Illuminate\Console\Command;

class CleanupExpired2FACodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = '2fa:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired and used 2FA codes';

    protected $twoFactorService;

    /**
     * Execute the console command.
     */
    public function handle(TwoFactorService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
        
        $this->info('Starting 2FA codes cleanup...');
        
        $deletedCount = $this->twoFactorService->cleanupExpiredCodes();
        
        $this->info("Cleanup completed. Deleted {$deletedCount} expired/used codes.");
        
        return Command::SUCCESS;
    }
}

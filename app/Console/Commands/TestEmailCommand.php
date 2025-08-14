<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Mail\TwoFactorCodeMail;

class TestEmailCommand extends Command
{
    protected $signature = 'test:email {email}';
    protected $description = 'Test email configuration';

    public function handle()
    {
        $email = $this->argument('email');
        
        $this->info("Testing email configuration for: {$email}");
        
        try {
            Mail::to($email)->send(new TwoFactorCodeMail('123456'));
            $this->info('✅ Email sent successfully!');
        } catch (\Exception $e) {
            $this->error('❌ Email failed: ' . $e->getMessage());
        }
    }
} 
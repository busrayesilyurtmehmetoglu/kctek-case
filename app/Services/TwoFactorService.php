<?php

namespace App\Services;

use App\Models\TwoFactorCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use App\Mail\TwoFactorCodeMail;

class TwoFactorService
{
    public function generateCode($user, $type = 'email')
    {
        // Rate limiting check - more flexible
        $rateLimitKey = "2fa_rate_limit_{$user->id}";
        $attempts = Cache::get($rateLimitKey, 0);
        
        if ($attempts >= 5) { // Increased from 3 to 5
            throw new \Exception('Too many 2FA code requests. Please wait 15 minutes before trying again.');
        }
        
        // Invalidate old codes
        TwoFactorCode::where('user_id', $user->id)
            ->where('type', $type)
            ->where('used', false)
            ->update(['used' => true]);
        
        // Generate new 6-digit code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        $twoFactorCode = TwoFactorCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'type' => $type,
            'expires_at' => now()->addMinutes(10), // 10 minutes expiry
        ]);
        
        // Increment rate limit counter with shorter expiry
        Cache::put($rateLimitKey, $attempts + 1, 900); // 15 minutes instead of 1 hour
        
        // Send the code
        if ($type === 'email') {
            $this->sendEmailCode($user, $code);
        } else {
            $this->sendSMSCode($user, $code);
        }
        
        return $twoFactorCode;
    }
    
    public function verifyCode($user, $code, $type = 'email')
    {
        $twoFactorCode = TwoFactorCode::where('user_id', $user->id)
            ->where('type', $type)
            ->where('used', false)
            ->orderBy('created_at', 'desc')
            ->first();
        
        if (!$twoFactorCode || !$twoFactorCode->isValid($code)) {
            return false;
        }
        
        // Mark as used
        $twoFactorCode->update(['used' => true]);
        
        return true;
    }
    
    private function sendEmailCode($user, $code)
    {
        try {
            Mail::to($user->email)->send(new TwoFactorCodeMail($code));
            \Log::info("2FA Code sent to {$user->email}: {$code}");
        } catch (\Exception $e) {
            \Log::error("Failed to send 2FA email to {$user->email}: " . $e->getMessage());
            throw new \Exception('Failed to send 2FA code. Please try again.');
        }
    }
    
    private function sendSMSCode($user, $code)
    {
        // Check if phone number exists
        if (!$user->phone) {
            throw new \Exception('Phone number not found for SMS 2FA');
        }
        
        // Using Twilio or similar SMS service
        // For now, we'll log the SMS code
        \Log::info("SMS 2FA Code for user {$user->id}: {$code}");
        
        // Uncomment below for actual Twilio integration
        /*
        $twilio = new \Twilio\Rest\Client(config('services.twilio.sid'), config('services.twilio.token'));
        
        $twilio->messages->create(
            $user->phone,
            [
                'from' => config('services.twilio.from'),
                'body' => "Your Qulak verification code is: {$code}. Valid for 10 minutes."
            ]
        );
        */
    }
    
    public function cleanupExpiredCodes()
    {
        return TwoFactorCode::where('expires_at', '<', now())
            ->orWhere('used', true)
            ->delete();
    }
} 
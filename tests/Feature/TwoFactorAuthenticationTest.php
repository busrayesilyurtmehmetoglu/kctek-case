<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\TwoFactorCode;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use App\Mail\TwoFactorCodeMail;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $twoFactorService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->twoFactorService = app(TwoFactorService::class);
        
        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'phone' => '+905551234567'
        ]);
        
        Mail::fake();
        
        // Clear any existing rate limiting
        Cache::forget("2fa_rate_limit_{$this->user->id}");
    }

    /** @test */
    public function it_can_generate_email_2fa_code()
    {
        $code = $this->twoFactorService->generateCode($this->user, 'email');
        
        $this->assertInstanceOf(TwoFactorCode::class, $code);
        $this->assertEquals($this->user->id, $code->user_id);
        $this->assertEquals('email', $code->type);
        $this->assertEquals(6, strlen($code->code));
        $this->assertFalse((bool) $code->used);
        
        Mail::assertQueued(TwoFactorCodeMail::class, function ($mail) {
            return $mail->hasTo($this->user->email);
        });
    }

    /** @test */
    public function it_can_generate_sms_2fa_code()
    {
        $code = $this->twoFactorService->generateCode($this->user, 'sms');
        
        $this->assertInstanceOf(TwoFactorCode::class, $code);
        $this->assertEquals($this->user->id, $code->user_id);
        $this->assertEquals('sms', $code->type);
        $this->assertEquals(6, strlen($code->code));
        $this->assertFalse((bool) $code->used);
    }

    /** @test */
    public function it_can_verify_valid_2fa_code()
    {
        $code = $this->twoFactorService->generateCode($this->user, 'email');
        
        $result = $this->twoFactorService->verifyCode($this->user, $code->code, 'email');
        
        $this->assertTrue($result);
        
        // Code should be marked as used
        $code->refresh();
        $this->assertTrue($code->used);
    }

    /** @test */
    public function it_rejects_invalid_2fa_code()
    {
        // Clear rate limiting for this test
        Cache::forget("2fa_rate_limit_{$this->user->id}");
        
        $this->twoFactorService->generateCode($this->user, 'email');
        
        $result = $this->twoFactorService->verifyCode($this->user, '123456', 'email');
        
        $this->assertFalse($result);
    }

    /** @test */
    public function it_rejects_expired_2fa_code()
    {
        $code = TwoFactorCode::create([
            'user_id' => $this->user->id,
            'code' => '123456',
            'type' => 'email',
            'expires_at' => now()->subMinutes(1), // Expired
            'used' => false
        ]);
        
        $result = $this->twoFactorService->verifyCode($this->user, '123456', 'email');
        
        $this->assertFalse($result);
    }

    /** @test */
    public function it_rejects_used_2fa_code()
    {
        $code = TwoFactorCode::create([
            'user_id' => $this->user->id,
            'code' => '123456',
            'type' => 'email',
            'expires_at' => now()->addMinutes(10),
            'used' => true
        ]);
        
        $result = $this->twoFactorService->verifyCode($this->user, '123456', 'email');
        
        $this->assertFalse($result);
    }

    /** @test */
    public function it_enforces_rate_limiting()
    {
        // Clear rate limiting for this test
        Cache::forget("2fa_rate_limit_{$this->user->id}");
        
        // Generate 3 codes (limit)
        for ($i = 0; $i < 3; $i++) {
            $this->twoFactorService->generateCode($this->user, 'email');
        }
        
        // 4th attempt should fail
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Too many 2FA code requests');
        
        $this->twoFactorService->generateCode($this->user, 'email');
    }

    /** @test */
    public function it_can_cleanup_expired_codes()
    {
        // Create expired code
        TwoFactorCode::create([
            'user_id' => $this->user->id,
            'code' => '123456',
            'type' => 'email',
            'expires_at' => now()->subMinutes(1),
            'used' => false
        ]);
        
        // Create used code
        TwoFactorCode::create([
            'user_id' => $this->user->id,
            'code' => '654321',
            'type' => 'email',
            'expires_at' => now()->addMinutes(10),
            'used' => true
        ]);
        
        $deletedCount = $this->twoFactorService->cleanupExpiredCodes();
        
        $this->assertEquals(2, $deletedCount);
        $this->assertEquals(0, TwoFactorCode::count());
    }

    /** @test */
    public function login_requires_2fa_verification()
    {
        // Clear rate limiting for this test
        Cache::forget("2fa_rate_limit_{$this->user->id}");
        
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password',
            '2fa_type' => 'email'
        ]);
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        'message',
                        'temp_token',
                        '2fa_required',
                        '2fa_type'
                    ]
                ]);
        
        $this->assertTrue($response->json('data.2fa_required'));
    }

    /** @test */
    public function it_can_verify_2fa_and_complete_login()
    {
        // Clear rate limiting for this test
        Cache::forget("2fa_rate_limit_{$this->user->id}");
        
        // First, login to get temp token
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password',
            '2fa_type' => 'email'
        ]);
        
        $tempToken = $loginResponse->json('data.temp_token');
        
        // Get the generated code from database
        $code = TwoFactorCode::where('user_id', $this->user->id)
                            ->where('type', 'email')
                            ->where('used', false)
                            ->first();
        
        $this->assertNotNull($code, '2FA code should be generated');
        
        // Verify 2FA
        $verifyResponse = $this->postJson('/api/v1/auth/verify-2fa', [
            'temp_token' => $tempToken,
            'code' => $code->code
        ]);
        
        $verifyResponse->assertStatus(200)
                      ->assertJsonStructure([
                          'data' => [
                              'access_token',
                              'token_type',
                              'expires_in',
                              'user'
                          ]
                      ]);
    }

    /** @test */
    public function it_can_resend_2fa_code()
    {
        // Clear rate limiting for this test
        Cache::forget("2fa_rate_limit_{$this->user->id}");
        
        // First, login to get temp token
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $this->user->email,
            'password' => 'password',
            '2fa_type' => 'email'
        ]);
        
        $tempToken = $loginResponse->json('data.temp_token');
        
        // Resend 2FA code
        $resendResponse = $this->postJson('/api/v1/auth/resend-2fa', [
            'temp_token' => $tempToken,
            '2fa_type' => 'email'
        ]);
        
        $resendResponse->assertStatus(200)
                      ->assertJson([
                          'data' => [
                              'message' => '2FA code resent'
                          ]
                      ]);
    }
} 
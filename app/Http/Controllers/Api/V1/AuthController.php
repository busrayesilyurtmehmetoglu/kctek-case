<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Http\Resources\UserResource;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends BaseController
{
    protected $twoFactorService;
    
    public function __construct(TwoFactorService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
    }

    /**
     * User login
     */
    public function login(Request $request)
    {
        \Log::info('Login attempt started', ['email' => $request->email]);
        
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            '2fa_type' => 'in:email,sms'
        ]);

        if ($validator->fails()) {
            \Log::error('Login validation failed', ['errors' => $validator->errors()]);
            return $this->validationErrorResponse($validator->errors());
        }

        $credentials = $request->only('email', 'password');

        // Manual authentication instead of Auth::attempt()
        $user = User::where('email', $credentials['email'])->first();
        
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            \Log::error('Login failed - invalid credentials', ['email' => $request->email]);
            return $this->unauthorizedResponse('Invalid credentials');
        }

        // Generate JWT token manually
        $token = JWTAuth::fromUser($user);
        
        $twoFactorType = $request->get('2fa_type', 'email');
        
        \Log::info('Login successful, generating 2FA code', [
            'user_id' => $user->id,
            'email' => $user->email,
            'jwt_token' => $token,
            '2fa_type' => $twoFactorType
        ]);
        
        try {
            // Generate and send 2FA code
            $this->twoFactorService->generateCode($user, $twoFactorType);
            
            // Store temporary token in cache
            $tempToken = Str::random(60);
            $cacheData = [
                'user_id' => $user->id,
                'jwt_token' => $token,
                '2fa_type' => $twoFactorType
            ];
            
            Cache::put("temp_token_{$tempToken}", $cacheData, 600); // 10 minutes
            
            \Log::info('2FA data cached successfully', [
                'temp_token' => $tempToken,
                'cache_data' => $cacheData
            ]);
            
            return $this->successResponse([
                'message' => '2FA code sent',
                'temp_token' => $tempToken,
                '2fa_required' => true,
                '2fa_type' => $twoFactorType
            ], '2FA code sent');
        } catch (\Exception $e) {
            \Log::error('2FA code generation failed', ['error' => $e->getMessage()]);
            return $this->errorResponse($e->getMessage());
        }
    }

    /**
     * Verify 2FA code
     */
    public function verify2FA(Request $request)
    {
        \Log::info('2FA verification started', ['request' => $request->all()]);
        
        $validator = Validator::make($request->all(), [
            'temp_token' => 'required|string',
            'code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            \Log::error('2FA validation failed', ['errors' => $validator->errors()]);
            return $this->validationErrorResponse($validator->errors());
        }

        $tempData = Cache::get("temp_token_{$request->temp_token}");
        \Log::info('Temp data retrieved', ['tempData' => $tempData]);
        
        if (!$tempData) {
            \Log::error('Invalid or expired temp token', ['temp_token' => $request->temp_token]);
            return $this->unauthorizedResponse('Invalid or expired token');
        }
        
        $user = User::find($tempData['user_id']);
        \Log::info('User found', ['user_id' => $user->id, 'email' => $user->email]);
        
        if (!$this->twoFactorService->verifyCode($user, $request->code, $tempData['2fa_type'])) {
            \Log::error('2FA code verification failed', ['code' => $request->code, 'user_id' => $user->id]);
            return $this->unauthorizedResponse('Invalid or expired 2FA code');
        }
        
        \Log::info('2FA code verified successfully', ['user_id' => $user->id]);
        
        // Clear temp token
        Cache::forget("temp_token_{$request->temp_token}");
        
        // Return final JWT token
        $response = $this->respondWithToken($tempData['jwt_token'], $user);
        \Log::info('2FA verification completed successfully', ['user_id' => $user->id]);
        
        return $response;
    }
    
    /**
     * Resend 2FA code
     */
    public function resend2FA(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'temp_token' => 'required|string',
            '2fa_type' => 'in:email,sms'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }
        
        $tempData = Cache::get("temp_token_{$request->temp_token}");
        
        if (!$tempData) {
            return $this->unauthorizedResponse('Invalid token');
        }
        
        $user = User::find($tempData['user_id']);
        $twoFactorType = $request->get('2fa_type', $tempData['2fa_type']);
        
        try {
            $this->twoFactorService->generateCode($user, $twoFactorType);
            
            return $this->successResponse([
                'message' => '2FA code resent'
            ], '2FA code resent');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage());
        }
    }
    
    /**
     * Respond with token
     */
    protected function respondWithToken($token, $user)
    {
        return $this->successResponse([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user' => new UserResource($user)
        ], 'Login successful');
    }

    /**
     * User registration
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = Auth::login($user);

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60
        ], 'Registration successful', 201);
    }

    /**
     * Refresh token
     */
    public function refresh()
    {
        try {
            $token = auth('api')->refresh();
            
            return $this->successResponse([
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60
            ], 'Token refreshed successfully');
        } catch (\Exception $e) {
            return $this->unauthorizedResponse('Token refresh failed');
        }
    }

    /**
     * User logout
     */
    public function logout()
    {
        try {
            Auth::logout();
            
            return $this->successResponse(null, 'Logout successful');
        } catch (\Exception $e) {
            return $this->errorResponse('Logout failed');
        }
    }

    /**
     * Get authenticated user
     */
    public function me()
    {
        $user = Auth::user();
        
        return $this->successResponse(
            new UserResource($user->load('roles', 'permissions')), 
            'User profile retrieved'
        );
    }
} 
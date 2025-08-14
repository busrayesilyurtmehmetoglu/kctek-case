<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Resources\UserResource;
use Spatie\Permission\Models\Role;

class UserController extends BaseController
{
    /**
     * Get user profile
     */
    public function profile()
    {
        $user = Auth::user();
        
        return $this->successResponse($user, 'User profile retrieved successfully');
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        
        $validationRules = [
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
        ];
        
        // Only validate email uniqueness if email is being changed
        if ($request->has('email') && $request->email !== $user->email) {
            $validationRules['email'] = 'sometimes|string|email|max:255|unique:users,email,' . $user->id;
        } else {
            $validationRules['email'] = 'sometimes|string|email|max:255';
        }
        
        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user->update($request->only(['name', 'email', 'phone']));

        return $this->successResponse($user, 'Profile updated successfully');
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8',
            'confirm_password' => 'required|same:new_password',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse('Current password is incorrect', 422);
        }

        $user->update(['password' => bcrypt($request->new_password)]);

        return $this->successResponse(null, 'Password updated successfully');
    }

    /**
     * Get all users (admin only)
     */
    public function index()
    {
        $users = User::with('roles', 'permissions')->paginate(15);
        
        return $this->successResponse(
            UserResource::collection($users),
            'Users retrieved successfully'
        );
    }

    /**
     * Get specific user (admin only)
     */
    public function show(User $user)
    {
        return $this->successResponse(
            new UserResource($user->load('roles', 'permissions')),
            'User retrieved successfully'
        );
    }

    /**
     * Create new user (admin only)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'roles' => 'sometimes|array',
            'roles.*' => 'string|exists:roles,name'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'email_verified_at' => now()
        ]);

        if ($request->has('roles')) {
            $user->assignRole($request->roles);
        }

        return $this->successResponse(
            new UserResource($user->load('roles', 'permissions')),
            'User created successfully'
        );
    }

    /**
     * Update user (admin only)
     */
    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'sometimes|string|min:8',
            'roles' => 'sometimes|array',
            'roles.*' => 'string|exists:roles,name'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $user->update($request->only(['name', 'email']));
        
        if ($request->has('password')) {
            $user->update(['password' => bcrypt($request->password)]);
        }

        if ($request->has('roles')) {
            $user->syncRoles($request->roles);
        }

        return $this->successResponse(
            new UserResource($user->load('roles', 'permissions')),
            'User updated successfully'
        );
    }

    /**
     * Delete user (admin only)
     */
    public function destroy(User $user)
    {
        $user->delete();

        return $this->successResponse(null, 'User deleted successfully');
    }
} 
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\ApiResponseResources;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\Reservation;

class UserController extends Controller
{
    // public function profile()
    // {
    //     $user = User::find(Auth::id());

    //     return new ApiResponseResources(true, 'Successfully displayed profile', $user);
    // }

    // /**
    //  * Update user profile
    //  */ 
    // public function updateProfile(Request $request)
    // {
    //     $messages = [
    //         'name.required' => 'Name is required',
    //         'name.min' => 'Name must be at least 3 characters',
    //         'name.max' => 'Name may not be greater than 100 characters',
    //         'phone_number.regex' => 'Invalid phone number format',
    //     ];

    //     $validator = Validator::make($request->all(), [
    //         'name' => 'required|min:3|max:100',
    //         'phone_number' => 'nullable|regex:/^[0-9+\-\s()]+$/',
    //         'address' => 'nullable|string|max:255',
    //     ], $messages);

    //     if ($validator->fails()) {
    //         return new ApiResponseResources(false, $validator->errors(), null, 422);
    //     }

    //     try {
    //         $user = Auth::user();
    //         $user->update($request->only(['name', 'phone_number', 'address']));

    //         return new ApiResponseResources(true, 'Profile updated successfully', $user);

    //     } catch (\Exception $e) {
    //         Log::error('Profile update failed: ' . $e->getMessage());
    //         return new ApiResponseResources(false, 'Profile update failed', null, 500);
    //     }
    // }

    // /**
    //  * ADMIN: Get all users (for admin)
    //  * GET /admin/users
    //  */
    // public function index(Request $request)
    // {
    //     try {
    //         $perPage = $request->get('per_page', 15);
    //         $users = User::withCount(['bookings', 'rewards'])
    //                     ->orderBy('created_at', 'desc')
    //                     ->paginate($perPage);

    //         return new ApiResponseResources(true, 'Users retrieved successfully', $users);

    //     } catch (\Exception $e) {
    //         Log::error('Failed to retrieve users: ' . $e->getMessage());
    //         return new ApiResponseResources(false, 'Failed to retrieve users', null, 500);
    //     }
    // }

    // /**
    //  * Store a newly created resource in storage.
    //  */
    // public function store(Request $request)
    // {
    //     //
    // }

    // /**
    //  * ADMIN: Get specific user details
    //  * GET /admin/users/{id}
    //  */
    // public function show(string $id)
    // {
    //     try {
    //         $user = User::with(['reservations', 'reviews'])->find($id);

    //         if (!$user) {
    //             return new ApiResponseResources(false, 'User not found', null, 404);
    //         }

    //         return new ApiResponseResources(true, 'User details retrieved successfully', $user);

    //     } catch (\Exception $e) {
    //         Log::error('Failed to retrieve user details: ' . $e->getMessage());
    //         return new ApiResponseResources(false, 'Failed to retrieve user details', null, 500);
    //     }
    // }

    // /**
    //  * ADMIN: Update user (basic info only)
    //  * PUT /admin/users/{id}
    //  */
    // public function update(Request $request, string $id)
    // {
    //     $messages = [
    //         'name.required' => 'Name is required',
    //         'name.min' => 'Name must be at least 3 characters',
    //         'name.max' => 'Name may not be greater than 100 characters',
    //         'role.in' => 'Invalid role',
    //         'phone_number.regex' => 'Invalid phone number format',
    //     ];

    //     $validator = Validator::make($request->all(), [
    //         'name' => 'required|min:3|max:100',
    //         'phone_number' => 'nullable|regex:/^[0-9+\-\s()]+$/',
    //         'address' => 'nullable|string|max:255',
    //         'role' => 'nullable|in:user,admin',
    //     ], $messages);

    //     if ($validator->fails()) {
    //         return new ApiResponseResources(false, $validator->errors(), null, 422);
    //     }

    //     try {
    //         $user = User::find($id);

    //         if (!$user) {
    //             return new ApiResponseResources(false, 'User not found', null, 404);
    //         }

    //         $user->update($request->only(['name', 'phone_number', 'address', 'role']));

    //         return new ApiResponseResources(true, 'User updated successfully', $user);

    //     } catch (\Exception $e) {
    //         Log::error('User update failed: ' . $e->getMessage());
    //         return new ApiResponseResources(false, 'User update failed', null, 500);
    //     }
    // }

    // /**
    //  * Remove the specified resource from storage.
    //  */
    // public function destroy(string $id)
    // {
    //     //
    // }
}

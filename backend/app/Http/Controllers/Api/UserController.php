<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UserController extends Controller
{
    /**
     * List all users (admin only)
     */
    public function index(Request $request)
    {
        $query = User::with('roles')
            ->orderBy('created_at', 'desc');

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('company', 'LIKE', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $users = $query->paginate($perPage);

        return $this->successResponse($users);
    }

    /**
     * Create a new user (admin only)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [
                'required',
                PasswordRule::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'company' => ['nullable', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'company' => $request->company,
            'job_title' => $request->job_title,
            'phone' => $request->phone,
            'is_active' => $request->get('is_active', true),
        ]);

        // Assign role
        $role = $request->get('role', 'user');
        $user->assignRole($role);

        return $this->successResponse(
            $user->load('roles'),
            'User created successfully',
            201
        );
    }

    /**
     * Get a specific user (admin only)
     */
    public function show($id)
    {
        $user = User::with(['roles', 'permissions'])->findOrFail($id);

        return $this->successResponse($user);
    }

    /**
     * Update a user (admin only)
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', 'unique:users,email,' . $id],
            'company' => ['nullable', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $user->update($request->only([
            'name',
            'email',
            'company',
            'job_title',
            'phone',
            'is_active',
        ]));

        // Update role if provided
        if ($request->has('role')) {
            $user->syncRoles([$request->role]);
        }

        return $this->successResponse(
            $user->fresh()->load('roles'),
            'User updated successfully'
        );
    }

    /**
     * Delete a user (admin only)
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return $this->errorResponse(
                'You cannot delete your own account',
                'DELETE_FORBIDDEN',
                403
            );
        }

        $user->delete();

        return $this->successResponse(null, 'User deleted successfully');
    }

    /**
     * Activate a user (admin only)
     */
    public function activate($id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => true]);

        return $this->successResponse($user->fresh(), 'User activated successfully');
    }

    /**
     * Deactivate a user (admin only)
     */
    public function deactivate($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return $this->errorResponse(
                'You cannot deactivate your own account',
                'DEACTIVATE_FORBIDDEN',
                403
            );
        }

        $user->update(['is_active' => false]);

        return $this->successResponse($user->fresh(), 'User deactivated successfully');
    }
}

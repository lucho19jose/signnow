<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Get user profile
     */
    public function show()
    {
        return response()->json(auth()->user());
    }

    /**
     * Update user profile
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'timezone' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:10',
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user
        ]);
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The provided password does not match your current password.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password'])
        ]);

        return response()->json([
            'message' => 'Password updated successfully'
        ]);
    }

    /**
     * Update user signature
     */
    public function updateSignature(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'signature_type' => 'required|in:text,image',
            'signature_text' => 'required_if:signature_type,text|string|max:255',
            'signature_image' => 'required_if:signature_type,image|file|mimes:png,jpg,jpeg|max:2048',
        ]);

        if ($validated['signature_type'] === 'text') {
            $user->update([
                'signature_text' => $validated['signature_text']
            ]);
        } else {
            $path = $request->file('signature_image')->store('signatures', 's3');
            $url = Storage::disk('s3')->url($path);

            $user->update([
                'signature_image_url' => $url
            ]);
        }

        return response()->json([
            'message' => 'Signature updated successfully',
            'user' => $user
        ]);
    }

    /**
     * Update user avatar
     */
    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|file|mimes:png,jpg,jpeg|max:2048',
        ]);

        $user = auth()->user();
        $path = $request->file('avatar')->store('avatars', 's3');
        $url = Storage::disk('s3')->url($path);

        $user->update([
            'avatar_url' => $url
        ]);

        return response()->json([
            'message' => 'Avatar updated successfully',
            'user' => $user
        ]);
    }

    /**
     * Get dashboard statistics
     */
    public function dashboardStats()
    {
        $userId = auth()->id();

        $stats = [
            'total_documents' => Document::where('created_by', $userId)->count(),
            'pending_documents' => Document::where('created_by', $userId)
                ->where('status', Document::STATUS_PENDING)
                ->count(),
            'completed_documents' => Document::where('created_by', $userId)
                ->where('status', Document::STATUS_COMPLETED)
                ->count(),
            'documents_awaiting_signature' => Document::whereHas('signers', function($q) use ($userId) {
                $q->where('email', auth()->user()->email)
                  ->where('status', '!=', 'completed');
            })->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Get recent documents
     */
    public function recentDocuments(Request $request)
    {
        $limit = $request->get('limit', 10);

        $documents = Document::where('created_by', auth()->id())
            ->with(['signers'])
            ->latest()
            ->limit($limit)
            ->get();

        return response()->json($documents);
    }
}

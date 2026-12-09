<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'regex:/^\+628\d{8,11}$/'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tiktok_url' => ['nullable', 'string', 'max:255', 'regex:/^https:\/\/(www\.)?tiktok\.com\/@[A-Za-z0-9._]{2,24}$/'],
            'instagram_url' => ['nullable', 'string', 'max:255', 'regex:/^https:\/\/(www\.)?instagram\.com\/[A-Za-z0-9._]{1,30}$/'],
            'facebook_url' => ['nullable', 'string', 'max:255', 'regex:/^https:\/\/(www\.)?facebook\.com\/[A-Za-z0-9.]{5,50}$/'],
        ], [
            'phone_number.regex' => 'Nomor HP tidak valid. Contoh: +6281234567890.',
            'tiktok_url.regex' => 'Format URL TikTok tidak valid.',
            'instagram_url.regex' => 'Format URL Instagram tidak valid.',
            'facebook_url.regex' => 'Format URL Facebook tidak valid.',
        ]);

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }

            $validated['profile_photo'] = $request->file('profile_photo')
                ->store('profile', 'public');
        }

        $data = array_filter($validated, fn ($value) => ! is_null($value));

        if (isset($data['email']) && $data['email'] !== $user->email) {
            $user->email_verified_at = null;
        }

        if (! empty($data)) {
            $user->update($data);
        }

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'data' => $user->fresh(),
        ], 200);
    }
}

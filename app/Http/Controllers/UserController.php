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
            'name'          => ['nullable', 'string', 'max:255'],
            'email'         => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number'  => ['nullable', 'string', 'max:20'],
            'birth_date'    => ['nullable', 'date', 'before:today'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }

            $validated['profile_photo'] = $request->file('profile_photo')
                ->store('profile', 'public');
        }

        $data = array_filter($validated, fn ($value) => !is_null($value));

        if (!empty($data)) {
            $user->update($data);
        }

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'data'    => $user->fresh(),
        ], 200);
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\VerifyEmailOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailOtpController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $user = $request->user();
        $code = (string) random_int(100000, 999999);

        $result = DB::transaction(function () use ($user, $code) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->email_verified_at) {
                return ['verified' => true];
            }

            $latest = EmailOtp::query()
                ->where('user_id', $lockedUser->id)
                ->latest('created_at')
                ->first();

            if ($latest && $latest->created_at->gt(now()->subSeconds(60))) {
                $elapsed = max(0, now()->getTimestamp() - $latest->created_at->getTimestamp());

                return ['cooldown' => max(1, 60 - $elapsed)];
            }

            EmailOtp::query()
                ->where('user_id', $lockedUser->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            EmailOtp::create([
                'user_id' => $lockedUser->id,
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes(5),
            ]);

            return ['user' => $lockedUser];
        });

        if (isset($result['verified'])) {
            return response()->json(['message' => 'Email Anda sudah terverifikasi.']);
        }

        if (isset($result['cooldown'])) {
            return response()->json([
                'message' => 'Tunggu sebelum meminta kode baru.',
                'retry_after' => $result['cooldown'],
            ], 429)->header('Retry-After', (string) $result['cooldown']);
        }

        Mail::to($result['user']->email)->queue(new VerifyEmailOtpMail($result['user'], $code));

        return response()->json(['message' => 'Kode verifikasi berhasil dikirim ke email Anda.']);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Masukkan kode verifikasi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 angka.',
        ]);

        $user = $request->user();

        $result = DB::transaction(function () use ($user, $validated) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->email_verified_at) {
                return ['verified' => $lockedUser];
            }

            $otp = EmailOtp::query()
                ->where('user_id', $lockedUser->id)
                ->whereNull('used_at')
                ->latest('created_at')
                ->lockForUpdate()
                ->first();

            if (! $otp || $otp->expires_at->isPast()) {
                return ['expired' => true];
            }

            if ($otp->attempts >= 5) {
                $otp->update(['used_at' => now()]);

                return ['locked' => true];
            }

            if (! Hash::check($validated['code'], $otp->code)) {
                $otp->increment('attempts');
                $remainingAttempts = max(0, 5 - $otp->attempts);

                return ['wrong' => true, 'remaining_attempts' => $remainingAttempts];
            }

            $otp->update(['used_at' => now()]);
            $lockedUser->forceFill(['email_verified_at' => now()])->save();

            return ['verified' => $lockedUser->fresh()->load('DeliveryAddress')];
        });

        if (isset($result['verified'])) {
            return response()->json([
                'message' => 'Email berhasil diverifikasi.',
                'data' => $result['verified'],
            ]);
        }

        if (isset($result['locked'])) {
            return response()->json([
                'message' => 'Terlalu banyak percobaan, kirim ulang kode.',
            ], 429);
        }

        if (isset($result['expired'])) {
            return response()->json([
                'message' => 'Kode kedaluwarsa, silakan kirim ulang.',
            ], 422);
        }

        return response()->json([
            'message' => 'Kode salah.',
            'remaining_attempts' => $result['remaining_attempts'],
        ], 422);
    }
}

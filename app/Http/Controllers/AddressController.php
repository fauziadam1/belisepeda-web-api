<?php

namespace App\Http\Controllers;

use App\Models\DeliveryAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $query = DeliveryAddress::where('user_id', $request->user()->id)->oldest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('label', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('full_address', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $addresses = $query->with('User')->latest()->get();

        return response()->json([
            'message' => 'Berhasil mengambil daftar alamat pengiriman',
            'data' => $addresses
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'recipient_name' => 'required|string|max:255',
            'phone_number' => 'required|string|min:10',
            'full_address' => 'required|string',
            'province' => 'nullable|string',
            'city' => 'nullable|string',
            'district' => 'nullable|string',
            'postal_code' => 'nullable|string',
            'address_note' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $userId = $request->user()->id;

        $address = DB::transaction(function () use ($validated, $userId) {
            $hasAddress = DeliveryAddress::where('user_id', $userId)
                ->exists();

            return DeliveryAddress::create([
                ...$validated,
                'user_id' => $userId,
                'isChoose' => !$hasAddress,
            ]);
        });

        return response()->json([
            'message' => 'Alamat pengiriman berhasil dibuat',
            'data' => $address,
        ], 201);
    }


    public function choose(Request $request, string $id)
    {
        $userId = $request->user()->id;

        $address = DB::transaction(function () use ($userId, $id) {
            $address = DeliveryAddress::where('user_id', $userId)
                ->where('id', $id)
                ->firstOrFail();

            DeliveryAddress::where('user_id', $userId)
                ->update(['isChoose' => false]);

            $address->update(['isChoose' => true]);

            return $address->fresh();
        });

        return response()->json([
            'message' => 'Alamat pengiriman berhasil dipilih',
            'data' => $address,
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        $userId = $request->user()->id;

        $result = DB::transaction(function () use ($userId, $id) {
            // Cari alamat milik user yang sedang login.
            $address = DeliveryAddress::where('user_id', $userId)
                ->where('id', $id)
                ->firstOrFail();

            // Simpan informasi sebelum alamat dihapus.
            $wasChosen = (bool) $address->isChoose;

            // Hitung total alamat milik user sebelum penghapusan.
            $totalAddresses = DeliveryAddress::where('user_id', $userId)
                ->count();

            // Hapus alamat.
            $address->delete();

            // Jika alamat terpilih dihapus dan sebelumnya ada
            // tepat 2 alamat, pilih otomatis alamat yang tersisa.
            if ($wasChosen && $totalAddresses === 2) {
                $remainingAddress = DeliveryAddress::where(
                    'user_id',
                    $userId
                )->first();

                if ($remainingAddress) {
                    $remainingAddress->update([
                        'isChoose' => true,
                    ]);
                }
            }

            return [
                'deleted_id' => $id,
                'auto_selected' => $wasChosen && $totalAddresses === 2,
            ];
        });

        return response()->json([
            'message' => 'Alamat pengiriman berhasil dihapus',
            'data' => $result,
        ]);
    }
}

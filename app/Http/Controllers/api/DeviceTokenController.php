<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    public function index(Request $request)
    {
        $tokens = DeviceToken::where('user_id', $request->user()->id)
            ->orderByDesc('is_active')
            ->orderByDesc('last_used_at')
            ->get();

        return response()->json($tokens);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'device_token' => ['required', 'string', 'max:255'],
            'device_type' => ['required', 'string', 'max:50'],
            'app_version' => ['nullable', 'string', 'max:50'],
        ]);

        $userId = $request->user()->id;

        $token = DeviceToken::updateOrCreate(
            [
                'user_id' => $userId,
                'device_token' => $data['device_token'],
            ],
            [
                'device_type' => $data['device_type'],
                'app_version' => $data['app_version'] ?? null,
                'last_used_at' => now(),
                'is_active' => true,
            ]
        );

        DeviceToken::where('user_id', $userId)
            ->where('id', '!=', $token->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        return response()->json($token, 201);
    }

    public function deactivate(Request $request, DeviceToken $deviceToken)
    {
        if ($deviceToken->user_id !== $request->user()->id) {
            abort(404);
        }

        $deviceToken->update(['is_active' => false]);

        return response()->json(['message' => 'Device token deactivated']);
    }
}

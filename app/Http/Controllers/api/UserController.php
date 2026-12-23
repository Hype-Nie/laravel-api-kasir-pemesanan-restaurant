<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(User::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', Rule::in(['customer', 'cashier'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'avatar' => ['nullable', 'image', 'mimes:png,jpeg,jpg,webp', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:png,jpeg,jpg,webp', 'max:2048'],
        ]);

        $avatarPath = $this->storeUserAvatar($request);
        if ($avatarPath !== null) {
            $data['avatar'] = $avatarPath;
        } else {
            unset($data['avatar'], $data['image']);
        }

        $data['password'] = Hash::make($data['password']);
        $data['role'] = $data['role'] ?? 'customer';

        $user = User::create($data);

        return response()->json($user, 201);
    }

    public function show(User $user)
    {
        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'min:6'],
            'role' => ['sometimes', 'required', Rule::in(['customer', 'cashier'])],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string'],
            'avatar' => ['sometimes', 'nullable', 'image', 'mimes:png,jpeg,jpg,webp', 'max:2048'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:png,jpeg,jpg,webp', 'max:2048'],
        ]);

        $avatarPath = $this->storeUserAvatar($request);
        if ($avatarPath !== null) {
            $data['avatar'] = $avatarPath;
        } else {
            unset($data['avatar'], $data['image']);
        }

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return response()->json($user);
    }

    public function destroy(User $user)
    {
        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }

    private function storeUserAvatar(Request $request): ?string
    {
        Log::info('User avatar upload check', [
            'method' => $request->method(),
            'content_type' => $request->header('Content-Type'),
            'has_avatar' => $request->hasFile('avatar'),
            'has_image' => $request->hasFile('image'),
            'file_keys' => array_keys($request->allFiles()),
        ]);

        $fileKey = null;
        if ($request->hasFile('avatar')) {
            $fileKey = 'avatar';
        } elseif ($request->hasFile('image')) {
            $fileKey = 'image';
        }

        if ($fileKey === null) {
            Log::warning('User avatar upload missing file', [
                'method' => $request->method(),
                'content_type' => $request->header('Content-Type'),
            ]);

            return null;
        }

        $file = $request->file($fileKey);
        if (! $file || ! $file->isValid()) {
            Log::warning('User avatar upload invalid file', [
                'file_key' => $fileKey,
                'is_valid' => $file?->isValid(),
                'error' => $file?->getError(),
            ]);

            return null;
        }
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid()->toString();
        if ($extension !== '') {
            $filename .= '.'.$extension;
        }

        $destination = public_path('assets/avatar_images');
        if (! File::exists($destination)) {
            File::makeDirectory($destination, 0755, true);
        }

        $file->move($destination, $filename);

        return 'assets/avatar_images/'.$filename;
    }
}

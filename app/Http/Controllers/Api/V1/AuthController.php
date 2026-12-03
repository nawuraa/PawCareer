<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Routing\Controller;

class AuthController extends Controller
{
    protected function userPayload(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return $user->only([
            'id',
            'name',
            'email',
            'role',
            'division_id',
            'is_active',
            'created_at',
            'updated_at',
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'api-login|' . strtolower($validated['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            abort(429, 'Terlalu banyak percobaan masuk ke API.');
        }

        if (! Auth::attempt($validated)) {
            RateLimiter::hit($throttleKey, 300);

            return response()->json([
                'message' => 'Email atau kata sandi tidak valid.',
            ], 401);
        }

        RateLimiter::clear($throttleKey);

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();

            return response()->json([
                'message' => 'Akun Anda telah dinonaktifkan.',
            ], 403);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Berhasil masuk.',
            'token' => $token,
            'user' => $this->userPayload($user),
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Berhasil keluar.',
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'applicant',
            'division_id' => null,
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Akun berhasil didaftarkan.',
            'token' => $token,
            'user' => $this->userPayload($user),
        ], 201);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register — buat akun baru (role selalu 'user').
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Hanya name/email/password yang masuk — field 'role' diabaikan.
        $user = User::create($request->validated());

        return (new UserResource($user))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * POST /api/auth/login — autentikasi, mengembalikan token JWT.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Guard 'api' (driver jwt) — gagal → 401, bukan 422.
        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $this->respondWithToken($token);
    }

    /**
     * POST /api/auth/logout — mencabut (blacklist) token aktif.
     *
     * Token yang sudah di-logout tidak dapat dipakai lagi (menjadi 401).
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'Berhasil logout. Token tidak dapat digunakan lagi.',
        ]);
    }

    /**
     * GET /api/auth/me — profil pengguna dari token aktif.
     */
    public function me(): UserResource
    {
        return new UserResource(auth('api')->user());
    }

    /**
     * Bentuk response login standar (token + masa berlaku + profil).
     */
    private function respondWithToken(string $token): JsonResponse
    {
        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
            'user' => new UserResource(auth('api')->user()),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MarketplaceImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'city' => ['nullable', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:120'],
            'role' => ['sometimes', Rule::in(['buyer', 'seller', 'both'])],
        ]);

        $user = User::query()->create([
            ...$validated,
            'role' => $validated['role'] ?? 'both',
        ]);

        return $this->authenticationResponse($request, $user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'emailOrPhone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $validated['emailOrPhone'])
            ->orWhere('phone', $validated['emailOrPhone'])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            $identifier = Str::lower(trim($validated['emailOrPhone']));
            Log::notice('marketplace.auth.failed', [
                'account_fingerprint' => hash_hmac('sha256', $identifier, (string) config('app.key')),
                'ip_fingerprint' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            ]);

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        return $this->authenticationResponse($request, $user);
    }

    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        return response()->json(['message' => 'Logged out.']);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:32',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'area' => ['sometimes', 'nullable', 'string', 'max:120'],
        ]);

        if (array_key_exists('avatar', $validated) && $validated['avatar'] !== null &&
            ! MarketplaceImage::isOwnedUpload($validated['avatar'], (int) $user->id, 'avatars')) {
            return response()->json([
                'message' => 'Choose a profile photo uploaded through this account.',
                'errors' => ['avatar' => ['Choose a profile photo uploaded through this account.']],
            ], 422);
        }

        $user->update($validated);

        return response()->json(['user' => $this->userPayload($user->refresh())]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'avatar' => MarketplaceImage::url($user->avatar),
            'city' => $user->city ?? '',
            'area' => $user->area ?? '',
            'rating' => $user->rating,
            'totalReviews' => $user->total_reviews,
            'memberSince' => $user->created_at->toISOString(),
            'isVerified' => $user->is_verified,
        ];
    }

    private function authenticationResponse(Request $request, User $user, int $status = 200): JsonResponse
    {
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            return response()->json(['user' => $this->userPayload($user)], $status);
        }

        return response()->json([
            'token' => $user->createToken('remarket-api')->plainTextToken,
            'tokenType' => 'Bearer',
            'user' => $this->userPayload($user),
        ], $status);
    }
}

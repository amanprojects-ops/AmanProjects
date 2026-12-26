<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Issue Sanctum Bearer token for the LeadHarvest Chrome Extension
     */
    public function token(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status'     => 'error',
                'error_code' => 'INVALID_CREDENTIALS',
                'message'    => 'The provided email or password is incorrect.',
            ], 401);
        }

        if (array_key_exists('is_active', $user->getAttributes()) && !$user->is_active) {
            return response()->json([
                'status'     => 'error',
                'error_code' => 'ACCOUNT_DISABLED',
                'message'    => 'Your account is deactivated. Please contact an administrator.',
            ], 403);
        }

        if (!$user->canAccessAdminPanel()) {
            return response()->json([
                'status'     => 'error',
                'error_code' => 'NO_ROLE_ASSIGNED',
                'message'    => 'No active role or permissions are assigned to this account yet.',
            ], 403);
        }

        $roles = $user->roles()->pluck('name')->values()->all();
        $permissions = $this->resolvePermissions($user);

        // Generate Sanctum token with scoped abilities for extension or mobile CRM
        $deviceName = $validated['device_name'] ?? 'LeadHarvest_Extension';
        $isMobileApp = str_starts_with(strtolower($deviceName), 'amanprojects_android') || str_contains(strtolower($deviceName), 'android');
        $abilities = $isMobileApp ? ['*'] : [
            'leads:sync',
            'leads:validate',
            'leads:read',
        ];
        $token = $user->createToken($deviceName, $abilities);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'token'      => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => now()->addYear()->toIso8601String(),
                'user'       => [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'email'       => $user->email,
                    'phone'       => $user->phone ?? null,
                    'is_active'   => (bool) ($user->is_active ?? true),
                    'roles'       => $roles,
                    'permissions' => $permissions,
                    'is_admin'    => $user->isAdmin(),
                ],
            ],
        ]);
    }

    /**
     * Return currently authenticated user profile
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'          => $user->id,
                'user_id'     => $user->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'phone'       => $user->phone ?? null,
                'is_active'   => (bool) ($user->is_active ?? true),
                'roles'       => $user->roles()->pluck('name')->values()->all(),
                'permissions' => $this->resolvePermissions($user),
                'is_admin'    => $user->isAdmin(),
            ],
        ]);
    }

    /**
     * Revoke current token
     */
    public function revoke(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Token successfully revoked.',
        ]);
    }

    private function resolvePermissions(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return ['all'];
        }

        return $user->roles()
            ->with('permissions:id,name')
            ->get()
            ->flatMap(fn ($role) => $role->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();
    }
}

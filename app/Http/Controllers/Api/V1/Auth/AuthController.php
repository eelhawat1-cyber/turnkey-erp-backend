<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::with(['roles.permissions', 'department'])
            ->where('email', $request->email)
            ->where('is_active', true)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->error('البريد الإلكتروني أو كلمة المرور غير صحيحة', 401);
        }

        $user->tokens()->where('name', 'api-token')->delete();
        $token = $user->createToken('api-token')->plainTextToken;
        $user->update(['last_login_at' => now()]);

        return $this->success([
            'token' => $token,
            'user'  => $this->formatUser($user),
        ], 'تم تسجيل الدخول بنجاح');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles.permissions', 'department']);
        return $this->success($this->formatUser($user));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return $this->success(null, 'تم تسجيل الخروج');
    }

    public function refreshToken(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();
        $token = $user->createToken('api-token')->plainTextToken;
        return $this->success(['token' => $token]);
    }

    private function formatUser(User $user): array
    {
        $permissions  = $user->roles
            ->flatMap(fn($role) => $role->permissions->pluck('name'))
            ->unique()->values()->toArray();

        $isSuperAdmin = $user->roles->contains('name', 'super_admin');

        return [
            'id'             => $user->id,
            'name'           => $user->name,
            'name_ar'        => $user->name_ar,
            'email'          => $user->email,
            'phone'          => $user->phone,
            'job_title'      => $user->job_title,
            'avatar'         => $user->avatar,
            'company_id'     => $user->company_id,
            'department'     => $user->department?->name,
            'roles'          => $user->roles->pluck('name'),
            'permissions'    => $isSuperAdmin ? ['*'] : $permissions,
            'is_super_admin' => $isSuperAdmin,
        ];
    }
}

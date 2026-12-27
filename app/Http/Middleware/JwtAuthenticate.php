<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticate
{
    public function __construct(private JwtService $jwtService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = (string) $request->header('Authorization', '');

        if (!str_starts_with($authHeader, 'Bearer ')) {
            return response()->json([
                'success' => false,
                'message' => 'មិនមាន Bearer Token ទេ',
                'code'    => 'TOKEN_MISSING',
            ], 401);
        }

        $token = trim(substr($authHeader, 7));
        $decoded = $this->jwtService->decodeToken($token);

        if (!$decoded || empty($decoded->sub)) {
            return response()->json([
                'success' => false,
                'message' => 'JWT Token មិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ',
                'code'    => 'TOKEN_INVALID',
            ], 401);
        }

        if (!empty($decoded->jti) && Cache::has('jwt_blacklist_' . $decoded->jti)) {
            return response()->json([
                'success' => false,
                'message' => 'Token នេះត្រូវបានចាកចេញ (Logout) រួចហើយ',
                'code'    => 'TOKEN_BLACKLISTED',
            ], 401);
        }

        $user = User::with('role:id,name')->find($decoded->sub);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញគណនីអ្នកប្រើប្រាស់ទេ',
                'code'    => 'USER_NOT_FOUND',
            ], 401);
        }

        $forcedAt = Cache::get('jwt_force_logout_user_' . $user->id);
        $issuedAt = (int) ($decoded->iat ?? 0);
        if ($forcedAt && $issuedAt <= (int) $forcedAt) {
            return response()->json([
                'success' => false,
                'message' => 'Session របស់អ្នកត្រូវបាន Admin បញ្ឈប់ (Force Logout)',
                'code'    => 'FORCE_LOGOUT',
            ], 401);
        }
        $activeJti = Cache::get('jwt_active_jti_user_' . $user->id);
        if ($activeJti && !empty($decoded->jti) && $decoded->jti !== $activeJti) {
            return response()->json([
                'success' => false,
                'message' => 'Session របស់អ្នកមិនត្រឹមត្រូវ សូមចូលគណនីម្តងទៀត',
                'code'    => 'FORCE_LOGOUT',
            ], 401);
        }

        $request->setUserResolver(fn() => $user);
        $request->attributes->set('jwt_payload', $decoded);

        return $next($request);
    }
}
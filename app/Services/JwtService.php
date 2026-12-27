<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class JwtService
{
    private string $secret;
    private int $ttl;

    public function __construct()
    {
        $rawSecret = (string) (
            config('services.jwt.secret')
            ?? config('jwt.secret')
            ?? config('app.key')
            ?? ''
        );

        if (str_starts_with($rawSecret, 'base64:')) {
            $decoded = base64_decode(substr($rawSecret, 7), true);
            $rawSecret = $decoded !== false ? $decoded : '';
        }

        if (strlen($rawSecret) < 32) {
            throw new RuntimeException('JWT signing key must be at least 32 bytes for HS256.');
        }

        $this->secret = $rawSecret;
        $this->ttl = (int) (config('services.jwt.ttl') ?? config('jwt.ttl') ?? 86400);
    }

    public function generateToken(User $user): string
    {
        $now = time();

        $payload = [
            'iss'  => config('app.url', 'http://127.0.0.1:8000'),
            'sub'  => $user->id,
            'jti'  => (string) Str::uuid(),
            'iat'  => $now,
            'exp'  => $now + $this->ttl,
            'user' => [
                'id'      => $user->id,
                'name'    => $user->name,
                'email'   => $user->email,
                'role_id' => $user->role_id,
                'role'    => $user->role?->name,
            ],
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function decodeToken(string $token): ?object
    {
        try {
            return JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (Throwable $e) {
            return null;
        }
    }

    public function isTokenRevoked(object $payload): bool
    {
        $userId = (int) ($payload->sub ?? 0);
        if ($userId <= 0) {
            return true;
        }

        // 1. ឆែក force logout timestamp តាម user
        $forcedAt = (int) Cache::get("jwt_force_logout_user_{$userId}", 0);
        $issuedAt = (int) ($payload->iat ?? 0);
        if ($forcedAt > 0 && $issuedAt <= $forcedAt) {
            return true;
        }

        // 2. ឆែក jti blacklist (បើមាន logout/revoke ជាលក្ខណៈ token)
        $jti = (string) ($payload->jti ?? '');
        if ($jti !== '' && Cache::has("jwt_blacklist_{$jti}")) {
            return true;
        }

        return false;
    }

    public function decodeAndValidate(string $token): ?object
    {
        $payload = $this->decodeToken($token);
        if (!$payload) {
            return null;
        }

        return $this->isTokenRevoked($payload) ? null : $payload;
    }
}
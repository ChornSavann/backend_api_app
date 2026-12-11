<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;
use Throwable;

class JwtService
{
    private string $secret;
    private int $ttl;

    public function __construct()
    {
        $rawSecret = (string) env('JWT_SECRET', config('app.key', 'default-jwt-secret-key'));
        if (str_starts_with($rawSecret, 'base64:')) {
            $decoded = base64_decode(substr($rawSecret, 7), true);
            $rawSecret = $decoded !== false ? $decoded : $rawSecret;
        }
        $this->secret = $rawSecret;
        $this->ttl = (int) env('JWT_TTL', 86400);
    }

    public function generateToken(User $user): string
    {
        $now = time();

        $payload = [
            'iss'  => config('app.url', 'http://127.0.0.1:8000'),
            'sub'  => $user->id,
            'jti'  => (string) Str::uuid(), // លេខសម្គាល់ Token តែមួយគត់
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
}
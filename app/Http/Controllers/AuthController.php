<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use App\Services\Interface\AuthServiceInterface;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\JsonResponse;
use App\Models\User;
use App\Models\AuthLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Services\JwtService;
use Illuminate\Support\Facades\Log;
use \Illuminate\Support\Facades\Auth;
use App\Services\ProductService;

class AuthController extends Controller
{
    protected AuthServiceInterface $authService;
    protected ProductService $productService;

    public function __construct(AuthServiceInterface $authService, ProductService $productService)
    {
        $this->authService = $authService;
        $this->productService = $productService;
    }


    public function index(): jsonResponse
    {
        $users = $this->authService->getAllUsers();

        return response()->json([
            'status' => 'success',
            'message' => 'បញ្ជីអ្នកប្រើប្រាស់ទាំងអស់',
            'count' => $users->count(),
            'data' => $users
        ], 200);
    }


    public function getProfile(Request $request): JsonResponse
    {
        $user = $request->user()?->load('role');

        return response()->json([
            'success' => true,
            'message' => 'Token is valid',
            'token' => $request->bearerToken(),
            'data' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'image' => $user->image,
                'image_url' => $user->image_url,
                'role_id' => $user->role_id,
                'role' => $user->role ? [
                    'id' => $user->role->id,
                    'name' => $user->role->name,
                    'description' => $user->role->description,
                ] : null,
            ] : null,
        ], 200);
    }
    public function userProfile(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        return response()->json([
            'success' => true,
            'message' => 'Token is valid',
            'token' => $token,
            'data' => $request->user(),
        ], 200);
    }

    public function createUser(Request $request): jsonResponse
    {

        $result = $this->authService->register(
            $request->all(),
            $request->file('image')
        );

        return response()->json([
            'status' => 'success',
            'token' => $result['token'],
            'user' => $result['user']
        ], 201);
    }


    public function adminForceLogout(int $id): JsonResponse
    {
        $result = $this->authService->forceLogoutUser($id);

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message']
        ], $result['status']);
    }


    public function deleteloge(int $id): JsonResponse
    {
        $result = $this->authService->deleteLog($id);

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message']
        ], $result['status']);
    }

    public function getLogs(): JsonResponse
    {
        $logs = $this->authService->getLogs();
        return response()->json([
            'success' => true,
            'message' => 'Auth logs retrieved successfully',
            'data' => $logs
        ], 200);
    }

    public function getLogDetail(int $id): jsonResponse
    {
        $log = $this->authService->getLogDetail($id);

        if (!$log) {
            return response()->json([
                'success' => false,
                'message' => 'Auth log not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Auth log detail retrieved successfully',
            'data' => $log
        ], 200);
    }

    private function sendTelegramAlert(string $rawChatIds, string $message): void
    {
        $token = env('TELEGRAM_BOT_TOKEN');
        $chatIds = array_values(array_filter(
            array_map('trim', explode(',', $rawChatIds)),
            fn($id) => $id !== ''
        ));

        if (!$token || empty($chatIds)) {
            return;
        }

        $http = Http::timeout(5);
        if (app()->isLocal()) {
            $http = $http->withoutVerifying();
        }

        foreach ($chatIds as $chatId) {
            try {
                $http->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id'    => $chatId,
                    'text'       => $message,
                    'parse_mode' => 'Markdown',
                ]);
            } catch (\Throwable $e) {
                Log::warning("Telegram alert failed for chat_id {$chatId}: " . $e->getMessage());
            }
        }
    }


    private function sendTelegramLoginAlert(User $user, Request $request, string $method = 'Credentials'): void
    {
        $loginChatIds = (string) env('TELEGRAM_LOGIN_CHAT_ID', '');
        if (trim($loginChatIds) === '') {
            return;
        }

        $escape = fn(string $v): string => str_replace(
            ['_', '*', '[', '`'],
            ['\_', '\*', '\[', '\`'],
            $v
        );

        $name     = $escape((string) ($user->name ?? 'User'));
        $email    = $escape((string) ($user->email ?? '-'));
        $role     = $escape((string) ($user->role?->name ?? $user->role_id ?? '-'));
        $ip       = $request->ip() ?? 'unknown';
        $location = $escape($this->getLocationFromIp($ip));
        $agent    = $escape(mb_strimwidth((string) ($request->userAgent() ?? 'unknown'), 0, 100, '...'));
        $time     = now()->setTimezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('Y-m-d H:i:s');

        $text = "🔐 *User Login Alert*\n"
            . "━━━━━━━━━━━━━━━\n"
            . "👤 *User:* {$name}\n"
            . "📧 *Email:* {$email}\n"
            . "🛡️ *Role:* {$role}\n"
            . "🔑 *Method:* {$method}\n"
            . "🌐 *IP:* `{$ip}`\n"
            . "📍 *Location:* {$location}\n"
            . "🕒 *Time:* `{$time}`\n"
            . "💻 *Device:* {$agent}";

        $this->sendTelegramAlert($loginChatIds, $text);
    }

    private function getLocationFromIp(string $ip): string
    {
        // បើជារត់លើ Localhost ឬ Private IP
        if (
            in_array($ip, ['127.0.0.1', '::1', 'unknown'], true) ||
            !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
        ) {
            return 'Localhost / Private Network';
        }

        return Cache::remember("ip_location_{$ip}", now()->addHours(12), function () use ($ip) {
            try {
                $response = Http::timeout(3)
                    ->get("http://ip-api.com/json/{$ip}?fields=status,country,regionName,city,isp");

                if ($response->successful() && $response->json('status') === 'success') {
                    $city    = $response->json('city');
                    $region  = $response->json('regionName');
                    $country = $response->json('country');
                    $isp     = $response->json('isp');

                    $parts = array_filter([$city, $region, $country]);
                    $loc = implode(', ', $parts);

                    return $isp ? "{$loc} ({$isp})" : ($loc ?: 'Unknown');
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to get IP location for {$ip}: " . $e->getMessage());
            }

            return 'Unknown';
        });
    }
    // public function login(Request $request)
    // {
    //     $request->validate([
    //         'email'    => 'required|string',
    //         'password' => 'required|string',
    //     ]);

    //     $loginInput = trim($request->email);

    //     $user = User::with('role:id,name')
    //         ->where(function ($q) use ($loginInput) {
    //             $q->where('email', $loginInput)
    //                 ->orWhere('name', $loginInput);
    //         })
    //         ->first();

    //     if (!$user || !Hash::check($request->password, $user->password)) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'អ៊ីមែល/ឈ្មោះ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវទេ',
    //         ], 401);
    //     }

    //     AuthLog::updateOrCreate(
    //         ['user_id' => $user->id],
    //         [
    //             'action'    => 'LOGIN',
    //             'timestamp' => now(),
    //         ]
    //     );

    //     $todayKey = 'low_stock_login_alert_' . now()->format('Y-m-d');

    //     // ផ្ញើតែម្តងប៉ុណ្ណោះពេលមានអ្នក Login ដំបូងប្រចាំថ្ងៃ
    //     if (!Cache::has($todayKey)) {
    //         try {
    //             $this->productService->getLowStockProducts(true);
    //             Cache::put($todayKey, true, now()->endOfDay());
    //         } catch (\Throwable $e) {
    //             Log::warning('Low stock login alert failed: ' . $e->getMessage());
    //         }
    //     }

    //     $this->sendTelegramLoginAlert($user, $request, 'Credentials');

    //     $jwtService = app(JwtService::class);
    //     $token = $jwtService->generateToken($user);

    //     return response()->json([
    //         'success'    => true,
    //         'token'      => $token,
    //         'token_type' => 'Bearer',
    //         'user'       => [
    //             'id'            => $user->id,
    //             'name'          => $user->name,
    //             'email'         => $user->email,
    //             'role_id'       => $user->role_id,
    //             'role'          => $user->role?->name,
    //             'image_url'     => $user->image_url ?? $user->image ?? '',
    //             'allowed_pages' => $user->allowed_pages,
    //         ],
    //     ]);
    // }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim($request->email);

        $user = User::with('role:id,name')
            ->where(function ($q) use ($loginInput) {
                $q->where('email', $loginInput)
                    ->orWhere('name', $loginInput);
            })
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'អ៊ីមែល/ឈ្មោះ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវទេ',
            ], 401);
        }

        // ✅ 1. ការពារការ Login ជាន់គ្នាលើ User តែមួយ
        $activeKey = 'jwt_active_jti_user_' . $user->id;
        if (Cache::has($activeKey)) {
            return response()->json([
                'success' => false,
                'message' => 'គណនីនេះកំពុងត្រូវបានប្រើប្រាស់នៅលើឧបករណ៍ផ្សេងហើយ។ សូមចាកចេញពីឧបករណ៍នោះជាមុនសិន ឬទាក់ទង Admin។',
                'code'    => 'ALREADY_LOGGED_IN',
            ], 403);
        }

        AuthLog::updateOrCreate(
            ['user_id' => $user->id],
            [
                'action'    => 'LOGIN',
                'timestamp' => now(),
            ]
        );

        $todayKey = 'low_stock_login_alert_' . now()->format('Y-m-d');
        if (!Cache::has($todayKey)) {
            try {
                $this->productService->getLowStockProducts(true);
                Cache::put($todayKey, true, now()->endOfDay());
            } catch (\Throwable $e) {
                Log::warning('Low stock login alert failed: ' . $e->getMessage());
            }
        }

        $this->sendTelegramLoginAlert($user, $request, 'Credentials');

        $jwtService = app(JwtService::class);
        $token = $jwtService->generateToken($user);
        $decoded = $jwtService->decodeToken($token);

        // ✅ 2. រក្សាទុក jti សម្រាប់ចាក់សោ Session
        if (!empty($decoded->jti)) {
            $ttlSeconds = max(1, (int) ($decoded->exp ?? time()) - time());
            Cache::put($activeKey, $decoded->jti, now()->addSeconds($ttlSeconds));
        }

        return response()->json([
            'success'    => true,
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role_id'       => $user->role_id,
                'role'          => $user->role?->name,
                'image_url'     => $user->image_url ?? $user->image ?? '',
                'allowed_pages' => $user->allowed_pages,
            ],
        ]);
    }



    public function googleLogin(Request $request)
    {
        $request->validate(['access_token' => 'required|string']);

        $http = Http::withToken($request->access_token);
        if (app()->isLocal()) {
            $http = $http->withoutVerifying();
        }

        $googleRes = $http->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if ($googleRes->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Google token មិនត្រឹមត្រូវ',
            ], 401);
        }

        $gUser = $googleRes->json();
        $email = $gUser['email'] ?? null;

        if (!$email) {
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញអ៊ីមែលពី Google ទេ',
            ], 422);
        }

        $user = User::where('email', $email)->first();
        $isNewUser = false;

        if (!$user) {
            $user = User::create([
                'email'    => $email,
                'name'     => $gUser['name'] ?? explode('@', $email)[0],
                'password' => bcrypt(Str::random(24)),
                'role_id'  => 2,
            ]);
            $isNewUser = true;
        }

        if ($isNewUser) {
            $otp = rand(100000, 999999);
            Cache::put('login_otp_' . $user->email, $otp, now()->addMinutes(5));

            Mail::raw("លេខកូដ OTP សម្រាប់ចុះឈ្មោះ/ចូលប្រព័ន្ធ POS របស់អ្នកគឺ៖ {$otp} (មានសុពលភាព ៥ នាទី)", function ($message) use ($user) {
                $message->to($user->email)
                    ->subject('លេខកូដផ្ទៀងផ្ទាត់ (OTP) - POS & Inventory');
            });

            return response()->json([
                'success'     => true,
                'require_otp' => true,
                'email'       => $user->email,
                'message'     => 'គណនីថ្មី! លេខកូដ OTP ត្រូវបានផ្ញើទៅអ៊ីមែល Google របស់អ្នកហើយ',
            ]);
        }

        // ✅ 1. ការពារការ Login ជាន់គ្នាលើ User តែមួយ
        $activeKey = 'jwt_active_jti_user_' . $user->id;
        if (Cache::has($activeKey)) {
            return response()->json([
                'success' => false,
                'message' => 'គណនីនេះកំពុងត្រូវបានប្រើប្រាស់នៅលើឧបករណ៍ផ្សេងហើយ។ សូមចាកចេញពីឧបករណ៍នោះជាមុនសិន ឬទាក់ទង Admin។',
                'code'    => 'ALREADY_LOGGED_IN',
            ], 403);
        }

        AuthLog::updateOrCreate(
            ['user_id' => $user->id],
            [
                'action'    => 'LOGIN',
                'timestamp' => now(),
            ]
        );

        $user->load('role');
        $this->sendTelegramLoginAlert($user, $request, 'Google OAuth');

        $jwtService = app(\App\Services\JwtService::class);
        $token = $jwtService->generateToken($user);
        $decoded = $jwtService->decodeToken($token);

        // ✅ 2. រក្សាទុក jti សម្រាប់ចាក់សោ Session
        if (!empty($decoded->jti)) {
            $ttlSeconds = max(1, (int) ($decoded->exp ?? time()) - time());
            Cache::put($activeKey, $decoded->jti, now()->addSeconds($ttlSeconds));
        }

        return response()->json([
            'success'     => true,
            'require_otp' => false,
            'token'       => $token,
            'token_type'  => 'Bearer',
            'user'        => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role_id'       => $user->role_id,
                'role'          => $user->role?->name,
                'image_url'     => $user->image_url ?? $user->image ?? '',
                'allowed_pages' => $user->allowed_pages,
            ],
            'message'     => 'ចូលប្រព័ន្ធបានជោគជ័យ',
        ]);
    }


    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|digits:6',
        ]);

        $email = strtolower(trim($request->email));
        $cachedOtp = Cache::get('login_otp_' . $email);

        if (!$cachedOtp || (string) $cachedOtp !== (string) $request->otp) {
            return response()->json([
                'success' => false,
                'message' => 'លេខកូដ OTP មិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ',
            ], 422);
        }

        $user = User::with('role:id,name')->where('email', $email)->firstOrFail();

        // ✅ 1. ការពារការ Login ជាន់គ្នាលើ User តែមួយ
        $activeKey = 'jwt_active_jti_user_' . $user->id;
        if (Cache::has($activeKey)) {
            return response()->json([
                'success' => false,
                'message' => 'គណនីនេះកំពុងត្រូវបានប្រើប្រាស់នៅលើឧបករណ៍ផ្សេងហើយ។ សូមចាកចេញពីឧបករណ៍នោះជាមុនសិន ឬទាក់ទង Admin។',
                'code'    => 'ALREADY_LOGGED_IN',
            ], 403);
        }

        Cache::forget('login_otp_' . $email);

        AuthLog::updateOrCreate(
            ['user_id' => $user->id],
            [
                'action'    => 'LOGIN',
                'timestamp' => now(),
            ]
        );

        // ✅ 2. ប្តូរពី Sanctum មកប្រើ JWT ឱ្យស្របជាមួយ jwt.auth middleware
        $jwtService = app(\App\Services\JwtService::class);
        $token = $jwtService->generateToken($user);
        $decoded = $jwtService->decodeToken($token);

        // ✅ 3. រក្សាទុក jti សម្រាប់ចាក់សោ Session
        if (!empty($decoded->jti)) {
            $ttlSeconds = max(1, (int) ($decoded->exp ?? time()) - time());
            Cache::put($activeKey, $decoded->jti, now()->addSeconds($ttlSeconds));
        }

        return response()->json([
            'success'    => true,
            'token'      => $token,
            'token_type' => 'Bearer',
            'user'       => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role_id'       => $user->role_id,
                'role'          => $user->role?->name,
                'image_url'     => $user->image_url ?? $user->image ?? '',
                'allowed_pages' => $user->allowed_pages,
            ],
            'message'    => 'ផ្ទៀងផ្ទាត់ OTP និងចូលប្រព័ន្ធបានជោគជ័យ',
        ]);
    }

    public function resendOtp(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញគណនីទេ'], 404);
        }

        $otp = rand(100000, 999999);
        Cache::put('login_otp_' . $user->email, $otp, now()->addMinutes(5));

        Mail::raw("លេខកូដ OTP ថ្មីរបស់អ្នកគឺ៖ {$otp} (មានសុពលភាព ៥ នាទី)", function ($message) use ($user) {
            $message->to($user->email)
                ->subject('លេខកូដ OTP ថ្មី - POS & Inventory');
        });

        return response()->json([
            'success' => true,
            'message' => 'បានផ្ញើលេខកូដ OTP ថ្មីទៅអ៊ីមែលរបស់អ្នកហើយ',
        ]);
    }


    public function sendResetOtp(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'មិនមានគណនីដែលប្រើអ៊ីមែលនេះទេ',
            ], 404);
        }

        $otp = rand(100000, 999999);
        Cache::put('reset_otp_' . $email, $otp, now()->addMinutes(5));
        Cache::forget('verified_reset_otp_' . $email);

        Mail::raw("លេខកូដ OTP សម្រាប់ប្ដូរពាក្យសម្ងាត់របស់អ្នកគឺ៖ {$otp} (មានសុពលភាព ៥ នាទី)", function ($message) use ($email) {
            $message->to($email)
                ->subject('លេខកូដ OTP ប្ដូរពាក្យសម្ងាត់ - POS & Inventory');
        });

        return response()->json([
            'success' => true,
            'email'   => $email,
            'message' => 'លេខកូដ OTP 6 ខ្ទង់ត្រូវបានផ្ញើទៅអ៊ីមែលរបស់អ្នកហើយ',
        ]);
    }


    public function verifyResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|digits:6',
        ]);

        $email = strtolower(trim($request->email));
        $otp   = trim($request->otp);

        $cachedOtp = Cache::get('reset_otp_' . $email);

        if (!$cachedOtp || (string) $cachedOtp !== (string) $otp) {
            return response()->json([
                'success' => false,
                'message' => 'លេខកូដ OTP មិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ',
            ], 422);
        }
        Cache::put('verified_reset_otp_' . $email, true, now()->addMinutes(10));
        Cache::forget('reset_otp_' . $email);

        return response()->json([
            'success' => true,
            'message' => 'ផ្ទៀងផ្ទាត់ OTP ជោគជ័យ សូមបញ្ចូលពាក្យសម្ងាត់ថ្មី',
        ]);
    }


    public function resetPasswordWithOtp(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $email = strtolower(trim($request->email));

        if (!Cache::get('verified_reset_otp_' . $email)) {
            return response()->json([
                'success' => false,
                'message' => 'សូមផ្ទៀងផ្ទាត់លេខកូដ OTP ជាមុនសិន',
            ], 422);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញគណនីទេ',
            ], 404);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        Cache::forget('verified_reset_otp_' . $email);
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'ពាក្យសម្ងាត់ថ្មីត្រូវបានរក្សាទុកជោគជ័យ',
        ]);
    }

    public function logout(Request $request)
    {
        $userId = null;
        $authHeader = (string) $request->header('Authorization', '');
        $token = str_starts_with($authHeader, 'Bearer ') ? trim(substr($authHeader, 7)) : '';

        if ($token !== '') {
            try {
                $jwtService = app(\App\Services\JwtService::class);
                $decoded = $jwtService->decodeToken($token);

                if ($decoded) {
                    $decodedArr = is_array($decoded) ? $decoded : (array) $decoded;
                    $jti = $decodedArr['jti'] ?? null;
                    $exp = $decodedArr['exp'] ?? null;
                    $sub = $decodedArr['sub'] ?? ($decodedArr['user_id'] ?? ($decodedArr['id'] ?? null));

                    if (!empty($jti)) {
                        $ttlSeconds = max(1, (int) ($exp ?? time()) - time());
                        Cache::put(
                            'jwt_blacklist_' . $jti,
                            true,
                            now()->addSeconds($ttlSeconds)
                        );
                    }

                    if (!empty($sub)) {
                        $userId = $sub;
                    }
                }
            } catch (\Throwable $e) {
            }

            if (!$userId && class_exists(\Laravel\Sanctum\PersonalAccessToken::class)) {
                $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
                if ($accessToken) {
                    $userId = $accessToken->tokenable_id;
                    $accessToken->delete();
                }
            }
        }


        if (!$userId) {
            $userId = $request->user()?->id ?? Auth::id();
        }

        if ($userId) {
            Cache::forget('jwt_active_jti_user_' . (int) $userId);

            AuthLog::updateOrCreate(
                ['user_id' => (int) $userId],
                [
                    'action'    => 'LOGOUT',
                    'timestamp' => now(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'ចាកចេញពីប្រព័ន្ធបានជោគជ័យ',
        ]);
    }



    public function refreshToken(Request $request)
    {
        $user = $request->user();
        $payload = $request->attributes->get('jwt_payload');

        if ($payload && !empty($payload->jti)) {
            $ttlSeconds = max(1, ($payload->exp ?? time()) - time());
            Cache::put(
                'jwt_blacklist_' . $payload->jti,
                true,
                now()->addSeconds($ttlSeconds)
            );
        }

        $jwtService = app(\App\Services\JwtService::class);
        $newToken = $jwtService->generateToken($user);
        $newDecoded = $jwtService->decodeToken($newToken);

        // ✅ 4. Update active_jti ទៅ Token ថ្មី កុំឱ្យ Session ខ្លួនឯងដាច់
        if (!empty($newDecoded->jti)) {
            $newTtl = max(1, (int) ($newDecoded->exp ?? time()) - time());
            Cache::put(
                'jwt_active_jti_user_' . $user->id,
                $newDecoded->jti,
                now()->addSeconds($newTtl)
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'បន្ត Token ថ្មីបានជោគជ័យ',
            'token'   => $newToken,
        ], 200);
    }

    public function adminForceLogoutUser(int $id)
    {
        $user = User::findOrFail($id);

        Cache::put("jwt_force_logout_user_{$user->id}", time(), now()->addDays(7));
        // ✅ 5. ដោះសោ active_jti ដើម្បីឱ្យ User Login ពី Device ថ្មីបានវិញ
        Cache::forget("jwt_active_jti_user_{$user->id}");

        if (class_exists(\App\Models\AuthLog::class)) {
            $latestLog = \App\Models\AuthLog::where('user_id', $user->id)
                ->latest('id')
                ->first();

            if ($latestLog) {
                $latestLog->update([
                    'action' => 'LOGOUT',
                ]);
            } else {
                \App\Models\AuthLog::create([
                    'user_id'   => $user->id,
                    'action'    => 'LOGOUT',
                    'timestamp' => now(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => "បានបង្ខំគណនី {$user->name} ចាកចេញពីប្រព័ន្ធដោយជោគជ័យ",
        ]);
    }



    public function loginLogs(Request $request)
    {
        $currentIp    = $request->ip();
        $currentAgent = $request->userAgent();

        $logs = AuthLog::with([
            'user' => function ($q) {
                $q->select('id', 'name', 'email', 'role_id')
                    ->with('role:id,name');
            },
        ])
            ->orderByDesc('timestamp')
            ->limit(50)
            ->get()
            ->map(function ($log) use ($currentIp, $currentAgent) {
                $agent = $log->user_agent ?? $currentAgent;

                return [
                    'id'         => $log->id,
                    'user_id'    => $log->user_id,
                    'name'       => $log->user?->name ?? 'User',
                    'email'      => $log->user?->email ?? '-',
                    'role'       => $log->user?->role?->name
                        ?? ($log->user?->role_id ? "Role #{$log->user->role_id}" : '-'),
                    'action'     => $log->action ?? 'LOGIN',
                    'ip_address' => $log->ip_address ?? $currentIp,
                    'user_agent' => $agent,
                    'device'     => $this->parseDeviceLabel($agent),
                    'timestamp'  => $log->timestamp,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    private function parseDeviceLabel(?string $agent): string
    {
        if (!$agent) {
            return 'Unknown Device';
        }

        $os = match (true) {
            stripos($agent, 'Windows') !== false => 'Windows',
            stripos($agent, 'Android') !== false => 'Android',
            stripos($agent, 'iPhone') !== false || stripos($agent, 'iPad') !== false => 'iOS',
            stripos($agent, 'Mac OS') !== false || stripos($agent, 'Macintosh') !== false => 'macOS',
            stripos($agent, 'Linux') !== false => 'Linux',
            default => 'Other OS',
        };

        $browser = match (true) {
            stripos($agent, 'Edg/') !== false => 'Edge',
            stripos($agent, 'OPR/') !== false || stripos($agent, 'Opera') !== false => 'Opera',
            stripos($agent, 'Chrome/') !== false => 'Chrome',
            stripos($agent, 'Firefox/') !== false => 'Firefox',
            stripos($agent, 'Safari/') !== false => 'Safari',
            default => 'Browser',
        };

        return "{$browser} · {$os}";
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use App\Models\ShiftCashMovement;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CashShiftController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = CashShift::with('user:id,name,email')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', strtolower($request->string('status')));
        }

        $shifts = $query->get();

        return response()->json([
            'status' => true,
            'data'   => $shifts,
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $resolved = $this->resolveAuthenticatedUser($request);
        if ($resolved['blacklisted'] ?? false) {
            return response()->json([
                'status'  => false,
                'message' => 'Token នេះត្រូវបានចាកចេញ (Logout) រួចហើយ',
            ], 401);
        }

        $user = $resolved['user'];

        $shift = CashShift::with('user:id,name,email')
            ->where('status', 'open')
            ->when($user?->id, fn($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->first()
            ?? CashShift::with('user:id,name,email')
            ->where('status', 'open')
            ->latest('id')
            ->first();

        if (!$shift) {
            return response()->json([
                'status' => true,
                'data'   => null,
            ]);
        }

        $this->recalculateShiftExpectedCash($shift);
        $shift->refresh()->load('user:id,name,email');

        return response()->json([
            'status' => true,
            'data'   => $this->formatShiftPayload($shift),
        ]);
    }

    // public function open(Request $request): JsonResponse
    // {
    //     $validated = $request->validate([
    //         'opening_cash' => ['required', 'numeric', 'min:0'],
    //         'note'         => ['nullable', 'string', 'max:500'],
    //     ]);

    //     $resolved = $this->resolveAuthenticatedUser($request);
    //     if ($resolved['blacklisted'] ?? false) {
    //         return response()->json([
    //             'status'  => false,
    //             'message' => 'Token នេះត្រូវបានចាកចេញ (Logout) រួចហើយ',
    //         ], 401);
    //     }

    //     $user = $resolved['user'];

    //     if (!$user || !$user->id) {
    //         return response()->json([
    //             'status'  => false,
    //             'message' => 'សូម Login ជាមុនសិន មុនពេលបើកបញ្ជី។',
    //         ], 401);
    //     }

    //     $existingOpen = CashShift::where('status', 'open')
    //         ->where('user_id', $user->id)
    //         ->first();

    //     if ($existingOpen) {
    //         return response()->json([
    //             'status'  => false,
    //             'message' => 'អ្នកកំពុងមានវេនបញ្ជីដែលមិនទាន់បិទនៅឡើយ។',
    //             'data'    => $this->formatShiftPayload($existingOpen),
    //         ], 422);
    //     }

    //     $now = now();
    //     $countToday = CashShift::whereDate('opened_at', $now->toDateString())->count() + 1;
    //     $shiftNumber = 'SHF-' . $now->format('Ymd') . '-' . str_pad((string) $countToday, 2, '0', STR_PAD_LEFT);
    //     $openingCash = round((float) $validated['opening_cash'], 2);

    //     $shift = CashShift::create([
    //         'shift_number'  => $shiftNumber,
    //         'user_id'       => $user->id,
    //         'store_id'      => $user->store_id ?? null,
    //         'opening_cash'  => $openingCash,
    //         'expected_cash' => $openingCash,
    //         'total_sales'   => 0,
    //         'cash_sales'    => 0,
    //         'khqr_sales'    => 0,
    //         'card_sales'    => 0,
    //         'orders_count'  => 0,
    //         'status'        => 'open',
    //         'note'          => $validated['note'] ?? null,
    //         'opened_at'     => $now,
    //     ]);

    //     $shift->load('user:id,name,email');

    //     return response()->json([
    //         'status'  => true,
    //         'message' => 'បើកបញ្ជីជោគជ័យ',
    //         'data'    => $this->formatShiftPayload($shift),
    //     ], 201);
    // }
    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:1'],
            'note'         => ['nullable', 'string', 'max:500'],
        ], [
            'opening_cash.required' => 'សូមបញ្ចូលចំនួនទឹកប្រាក់បើកបញ្ជី។',
            'opening_cash.numeric'  => 'ចំនួនទឹកប្រាក់ត្រូវតែជាលេខ។',
            'opening_cash.min'      => 'ចំនួនទឹកប្រាក់បើកបញ្ជីត្រូវតែចាប់ពី 1 ឡើងទៅ។',
        ]);

        $resolved = $this->resolveAuthenticatedUser($request);
        if ($resolved['blacklisted'] ?? false) {
            return response()->json([
                'status'  => false,
                'message' => 'Token នេះត្រូវបានចាកចេញ (Logout) រួចហើយ',
            ], 401);
        }

        $user = $resolved['user'];

        if (!$user || !$user->id) {
            return response()->json([
                'status'  => false,
                'message' => 'សូម Login ជាមុនសិន មុនពេលបើកបញ្ជី។',
            ], 401);
        }

        $existingOpen = CashShift::where('status', 'open')
            ->where('user_id', $user->id)
            ->first();

        if ($existingOpen) {
            return response()->json([
                'status'  => false,
                'message' => 'អ្នកកំពុងមានវេនបញ្ជីដែលមិនទាន់បិទនៅឡើយ។',
                'data'    => $this->formatShiftPayload($existingOpen),
            ], 422);
        }

        $now = now();
        $countToday = CashShift::whereDate('opened_at', $now->toDateString())->count() + 1;
        $shiftNumber = 'SHF-' . $now->format('Ymd') . '-' . str_pad((string) $countToday, 2, '0', STR_PAD_LEFT);
        $openingCash = round((float) $validated['opening_cash'], 2);

        $shift = CashShift::create([
            'shift_number'  => $shiftNumber,
            'user_id'       => $user->id,
            'store_id'      => $user->store_id ?? null,
            'opening_cash'  => $openingCash,
            'expected_cash' => $openingCash,
            'total_sales'   => 0,
            'cash_sales'    => 0,
            'khqr_sales'    => 0,
            'card_sales'    => 0,
            'orders_count'  => 0,
            'status'        => 'open',
            'note'          => $validated['note'] ?? null,
            'opened_at'     => $now,
        ]);

        $shift->load('user:id,name,email');

        return response()->json([
            'status'  => true,
            'message' => 'បើកបញ្ជីជោគជ័យ',
            'data'    => $this->formatShiftPayload($shift),
        ], 201);
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'note'         => ['nullable', 'string', 'max:500'],
        ]);

        $shift = CashShift::with('user:id,name,email')->findOrFail($id);

        if (strtolower((string) $shift->status) !== 'open') {
            return response()->json([
                'status'  => false,
                'message' => 'វេនបញ្ជីនេះត្រូវបានបិទរួចហើយ។',
            ], 422);
        }

        $closedAt = now();

        DB::transaction(function () use ($shift, $validated, $closedAt) {
            $this->recalculateShiftExpectedCash($shift);
            $shift->refresh();

            $expectedCash = (float) $shift->expected_cash;
            $closingCash  = round((float) $validated['closing_cash'], 2);
            $difference   = round($closingCash - $expectedCash, 2);

            $mergedNote = $shift->note;
            if (!empty($validated['note'])) {
                $mergedNote = $mergedNote
                    ? $mergedNote . ' | បិទវេន៖ ' . $validated['note']
                    : $validated['note'];
            }

            $shift->update([
                'expected_cash' => $expectedCash,
                'closing_cash'  => $closingCash,
                'difference'    => $difference,
                'status'        => 'closed',
                'note'          => $mergedNote,
                'closed_at'     => $closedAt,
            ]);
        });

        $shift->refresh()->load('user:id,name,email');

        return response()->json([
            'status'  => true,
            'message' => 'បិទបញ្ជីជោគជ័យ',
            'data'    => $this->formatShiftPayload($shift),
        ]);
    }

    public function cashMovement(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'type'   => ['required', 'in:in,out'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
            'note'   => ['nullable', 'string', 'max:500'],
        ]);

        $resolved = $this->resolveAuthenticatedUser($request);
        if ($resolved['blacklisted'] ?? false) {
            return response()->json([
                'status'  => false,
                'message' => 'Token នេះត្រូវបានចាកចេញ (Logout) រួចហើយ',
            ], 401);
        }

        $user = $resolved['user'];

        $shift = CashShift::with('user:id,name,email')->findOrFail($id);

        if (strtolower((string) $shift->status) !== 'open') {
            return response()->json([
                'status'  => false,
                'message' => 'មិនអាចកត់ Cash In/Out លើវេនដែលបិទរួចបានទេ។',
            ], 422);
        }

        $type   = strtolower((string) $validated['type']);
        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($shift, $user, $type, $amount, $validated) {
            ShiftCashMovement::create([
                'shift_id' => $shift->id,
                'user_id'  => $user?->id ?? $shift->user_id,
                'type'     => $type,
                'amount'   => $amount,
                'reason'   => trim((string) $validated['reason']),
                'note'     => isset($validated['note']) && trim((string) $validated['note']) !== ''
                    ? trim((string) $validated['note'])
                    : null,
            ]);

            $this->recalculateShiftExpectedCash($shift);
        });

        $shift->refresh()->load('user:id,name,email');

        return response()->json([
            'status'  => true,
            'message' => $type === 'in' ? 'កត់ Cash In ជោគជ័យ' : 'កត់ Cash Out ជោគជ័យ',
            'data'    => $this->formatShiftPayload($shift),
        ], 201);
    }


    private function resolveAuthenticatedUser(Request $request): array
    {
        $user = $request->user()
            ?? Auth::guard('sanctum')->user()
            ?? Auth::user();

        if ($user) {
            return ['user' => $user, 'blacklisted' => false];
        }

        $authHeader = (string) $request->header('Authorization', '');
        $token = str_starts_with($authHeader, 'Bearer ')
            ? trim(substr($authHeader, 7))
            : '';

        if ($token !== '' && class_exists(JwtService::class)) {
            try {
                $decoded = app(JwtService::class)->decodeToken($token);
                if ($decoded) {
                    $arr = is_array($decoded) ? $decoded : (array) $decoded;
                    $jti = $arr['jti'] ?? null;

                    if ($jti && Cache::has('jwt_blacklist_' . $jti)) {
                        return ['user' => null, 'blacklisted' => true];
                    }

                    $userId = $arr['sub'] ?? ($arr['user_id'] ?? ($arr['id'] ?? null));
                    if ($userId) {
                        $found = User::find((int) $userId);
                        if ($found) {
                            return ['user' => $found, 'blacklisted' => false];
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return ['user' => null, 'blacklisted' => false];
    }

    /**
     * គណនា expected_cash (និង difference បើមាន closing_cash) ឡើងវិញ
     */
    private function recalculateShiftExpectedCash(CashShift $shift): void
    {
        $openingCash = (float) $shift->opening_cash;
        $cashSales   = (float) $shift->cash_sales;

        $cashIn  = 0.0;
        $cashOut = 0.0;

        if (Schema::hasTable('shift_cash_movements')) {
            $cashIn  = (float) DB::table('shift_cash_movements')
                ->where('shift_id', $shift->id)
                ->where('type', 'in')
                ->sum('amount');

            $cashOut = (float) DB::table('shift_cash_movements')
                ->where('shift_id', $shift->id)
                ->where('type', 'out')
                ->sum('amount');
        }

        $expectedCash = max(0.0, round($openingCash + $cashSales + $cashIn - $cashOut, 2));

        $update = [
            'expected_cash' => $expectedCash,
        ];

        if ($shift->closing_cash !== null && Schema::hasColumn('cash_shifts', 'difference')) {
            $update['difference'] = round((float) $shift->closing_cash - $expectedCash, 2);
        }

        $shift->update($update);
    }

    private function formatShiftPayload(CashShift $shift): array
    {
        $cashInTotal  = 0.0;
        $cashOutTotal = 0.0;
        $movements    = [];

        if (Schema::hasTable('shift_cash_movements')) {
            $cashInTotal = round((float) DB::table('shift_cash_movements')
                ->where('shift_id', $shift->id)
                ->where('type', 'in')
                ->sum('amount'), 2);

            $cashOutTotal = round((float) DB::table('shift_cash_movements')
                ->where('shift_id', $shift->id)
                ->where('type', 'out')
                ->sum('amount'), 2);

            $movements = ShiftCashMovement::with('user:id,name')
                ->where('shift_id', $shift->id)
                ->orderByDesc('id')
                ->get()
                ->toArray();
        }

        $payload = $shift->toArray();
        $payload['cash_in_total']  = $cashInTotal;
        $payload['cash_out_total'] = $cashOutTotal;
        $payload['cash_movements'] = $movements;

        return $payload;
    }
}
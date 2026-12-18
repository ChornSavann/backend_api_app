<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Table;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramOrderController extends Controller
{
    private const CACHE_KEY = 'telegram_pending_holds_v1';
    private const LOCK_CACHE_KEY = 'telegram_table_locks_v1';
    private const LOCK_MINUTES = 1.2;


    private function getActiveLocks(): array
    {
        $locks = Cache::get(self::LOCK_CACHE_KEY, []);
        $now = now()->timestamp;
        $valid = [];

        foreach ($locks as $tblKey => $info) {
            if (($info['expires_at'] ?? 0) > $now) {
                $valid[$tblKey] = $info;
            }
        }

        if (count($valid) !== count($locks)) {
            Cache::put(self::LOCK_CACHE_KEY, $valid, now()->addHours(2));
        }

        return $valid;
    }
    public function unlockTable(Request $request): JsonResponse
    {
        $sessionId = trim((string) $request->input('session_id', ''));
        $tableName = strtolower(trim((string) $request->input('table_name', '')));

        if ($sessionId === '') {
            return response()->json(['message' => 'No session']);
        }

        $locks = $this->getActiveLocks();
        $changed = false;

        foreach ($locks as $k => $info) {
            $sameSession = ($info['session_id'] ?? '') === $sessionId;
            $sameTable   = $tableName === '' || $k === $tableName;
            if ($sameSession && $sameTable) {
                unset($locks[$k]);
                $changed = true;
            }
        }

        if ($changed) {
            Cache::put(self::LOCK_CACHE_KEY, $locks, now()->addHours(2));
        }

        return response()->json(['message' => 'Table unlocked']);
    }

    // public function menu(Request $request): JsonResponse
    // {
    //     $sessionId = trim((string) $request->query('session_id', ''));
    //     $holds = Cache::get(self::CACHE_KEY, []);
    //     $locks = $this->getActiveLocks();

    //     $heldTableNames = collect($holds)
    //         ->pluck('table_name')
    //         ->filter()
    //         ->map(fn($n) => strtolower(trim((string) $n)))
    //         ->all();

    //     $heldTableIds = collect($holds)
    //         ->pluck('table_id')
    //         ->filter()
    //         ->map(fn($id) => (string) $id)
    //         ->all();

    //     $tables = Table::query()
    //         ->orderBy('name')
    //         ->get()
    //         ->map(function ($tb) use ($heldTableNames, $heldTableIds, $locks, $sessionId) {
    //             $normName = strtolower(trim((string) $tb->name));

    //             $isHeld = in_array($normName, $heldTableNames, true)
    //                 || in_array((string) $tb->id, $heldTableIds, true);

    //             if ($isHeld) {
    //                 $tb->status = 'hold';
    //                 return $tb;
    //             }

    //             $lockInfo = $locks[$normName] ?? null;
    //             if ($lockInfo && ($lockInfo['session_id'] ?? '') !== $sessionId) {
    //                 $tb->status = 'hold';
    //                 $tb->locked_by_other = true;
    //             }

    //             return $tb;
    //         });

    //     $products = Product::query()
    //         ->where('stock_quantity', '>', 0)
    //         ->where(function ($q) {
    //             $q->whereNull('alert_quantity')
    //                 ->orWhereColumn('stock_quantity', '>=', 'alert_quantity');
    //         })
    //         ->orderBy('name')
    //         ->get();

    //     return response()->json([
    //         'tables'   => $tables,
    //         'products' => $products,
    //     ]);
    // }
    public function menu(Request $request): JsonResponse
    {
        $sessionId = trim((string) $request->query('session_id', ''));
        $holds = Cache::get(self::CACHE_KEY, []);
        $locks = $this->getActiveLocks();

        $heldTableNames = collect($holds)
            ->pluck('table_name')
            ->filter()
            ->map(fn($n) => strtolower(trim((string) $n)))
            ->all();

        $heldTableIds = collect($holds)
            ->pluck('table_id')
            ->filter()
            ->map(fn($id) => (string) $id)
            ->all();

        $tables = Table::query()
            ->orderBy('name')
            ->get()
            ->map(function ($tb) use ($heldTableNames, $heldTableIds, $locks, $sessionId) {
                $normName = strtolower(trim((string) $tb->name));

                $isHeld = in_array($normName, $heldTableNames, true)
                    || in_array((string) $tb->id, $heldTableIds, true);

                if ($isHeld) {
                    $tb->status = 'hold';
                    return $tb;
                }

                $lockInfo = $locks[$normName] ?? null;
                if ($lockInfo && ($lockInfo['session_id'] ?? '') !== $sessionId) {
                    $tb->status = 'hold';
                    $tb->locked_by_other = true;
                }

                return $tb;
            });

        $products = Product::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->where('stock_quantity', '>', 0)
            ->where(function ($q) {
                $q->whereNull('alert_quantity')
                    ->orWhereColumn('stock_quantity', '>=', 'alert_quantity');
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'tables'   => $tables,
            'products' => $products,
        ]);
    }


    public function lockTable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_name' => ['required', 'string', 'max:100'],
            'session_id' => ['required', 'string', 'max:100'],
        ]);

        $targetName = strtolower(trim($validated['table_name']));
        $sessionId  = trim($validated['session_id']);


        $holds = Cache::get(self::CACHE_KEY, []);
        foreach ($holds as $h) {
            if (strtolower(trim((string) ($h['table_name'] ?? ''))) === $targetName) {
                return response()->json([
                    'message' => "តុ {$validated['table_name']} ត្រូវបានគេ Hold រួចហើយ សូមជ្រើសតុផ្សេង!",
                ], 422);
            }
        }


        $table = Table::where('name', $validated['table_name'])->first();
        if ($table && in_array(strtolower((string) $table->status), ['occupied', 'reserved', 'hold'], true)) {
            return response()->json([
                'message' => "តុ {$table->name} កំពុងជាប់ភ្ញៀវ សូមជ្រើសតុផ្សេង!",
            ], 422);
        }

        return Cache::lock('tg_table_selection_mutex', 5)->block(3, function () use ($targetName, $sessionId, $validated) {
            $locks = $this->getActiveLocks();

            if (isset($locks[$targetName]) && ($locks[$targetName]['session_id'] ?? '') !== $sessionId) {
                return response()->json([
                    'message' => "តុ {$validated['table_name']} ទើបត្រូវបានភ្ញៀវផ្សេងជ្រើសរើសមុនបន្តិច!",
                ], 422);
            }


            foreach ($locks as $k => $info) {
                if (($info['session_id'] ?? '') === $sessionId && $k !== $targetName) {
                    unset($locks[$k]);
                }
            }


            $locks[$targetName] = [
                'session_id' => $sessionId,
                'table_name' => $validated['table_name'],
                'expires_at' => now()->addMinutes(self::LOCK_MINUTES)->timestamp,
            ];

            Cache::put(self::LOCK_CACHE_KEY, $locks, now()->addHours(2));

            return response()->json([
                'message'    => 'Table locked temporarily',
                'table_name' => $validated['table_name'],
            ]);
        });
    }


    public function storeHold(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id'            => ['nullable', 'string', 'max:100'],
            'order_number'          => ['required', 'string', 'max:50'],
            'table_id'              => ['nullable', 'integer'],
            'table_name'            => ['required', 'string', 'max:100'],
            'customer_name'         => ['nullable', 'string', 'max:120'],
            'customer_phone'        => ['nullable', 'string', 'max:40'],
            'note'                  => ['nullable', 'string', 'max:255'],
            'subtotal'              => ['required', 'numeric', 'min:0'],
            'total_amount'          => ['required', 'numeric', 'min:0'],
            'items'                 => ['required', 'array', 'min:1'],
            'items.*.product_id'    => ['required', 'integer', 'exists:products,id'],
            'items.*.product_name'  => ['required', 'string'],
            'items.*.unit_price'    => ['required', 'numeric', 'min:0'],
            'items.*.quantity'      => ['required', 'numeric', 'min:0.001'],
            'items.*.total_price'   => ['required', 'numeric', 'min:0'],
        ]);

        $holds = Cache::get(self::CACHE_KEY, []);
        $targetName = strtolower(trim($validated['table_name']));
        $sessionId  = trim((string) ($validated['session_id'] ?? ''));

        foreach ($holds as $h) {
            if (strtolower(trim((string) ($h['table_name'] ?? ''))) === $targetName) {
                return response()->json([
                    'message' => "តុ {$validated['table_name']} ត្រូវបានគេ Hold រួចហើយ សូមជ្រើសតុផ្សេង!",
                ], 422);
            }
        }


        $locks = $this->getActiveLocks();
        if (isset($locks[$targetName]) && ($locks[$targetName]['session_id'] ?? '') !== $sessionId) {
            return response()->json([
                'message' => "តុ {$validated['table_name']} កំពុងមានភ្ញៀវផ្សេងជ្រើសរើស!",
            ], 422);
        }

        $table = Table::where('name', $validated['table_name'])->first();
        if ($table && in_array(strtolower((string) $table->status), ['occupied', 'reserved', 'hold'], true)) {
            return response()->json([
                'message' => "តុ {$table->name} ត្រូវបានគេ Hold រួចហើយ សូមជ្រើសតុផ្សេង!",
            ], 422);
        }

        $orderNo = $validated['order_number'];
        $phone = ($validated['customer_phone'] ?? '') === '000000000'
            ? ''
            : ($validated['customer_phone'] ?? '');

        $holdData = [
            'id'             => $orderNo,
            'order_no'       => $orderNo,
            'order_number'   => $orderNo,
            'order_type'     => 'pos_hold',
            'table_id'       => $table?->id ?? $validated['table_id'] ?? null,
            'table_name'     => $table?->name ?? $validated['table_name'],
            'status'         => 'pending',
            'customer_name'  => !empty($validated['customer_name']) ? $validated['customer_name'] : 'Telegram Customer',
            'customer_phone' => $phone,
            'note'           => $validated['note'] ?? null,
            'subtotal'       => (float) $validated['subtotal'],
            'discount'       => 0,
            'total'          => (float) $validated['total_amount'],
            'created_at'     => now()->toISOString(),
            'items'          => collect($validated['items'])->map(fn($it) => [
                'id'    => (int) $it['product_id'],
                'name'  => $it['product_name'],
                'price' => (float) $it['unit_price'],
                'qty'   => (float) $it['quantity'],
            ])->values()->all(),
        ];

        $holds[$orderNo] = $holdData;
        Cache::put(self::CACHE_KEY, $holds, now()->addHours(24));

        if (isset($locks[$targetName])) {
            unset($locks[$targetName]);
            Cache::put(self::LOCK_CACHE_KEY, $locks, now()->addHours(2));
        }

        $this->sendTelegramOrderAlert($holdData);

        return response()->json([
            'message' => 'Order held in cache successfully',
            'data'    => $holdData,
        ], 201);
    }


    private function sendTelegramOrderAlert(array $holdData): void
    {
        $botToken = config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN');
        $chatId   = config('services.telegram.chat_id') ?: env('TELEGRAM_CHAT_ID');

        if (empty($botToken) || empty($chatId)) {
            return;
        }

        try {
            $esc = fn($text) => htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            $items = collect($holdData['items'] ?? []);
            $totalQty = $items->sum(fn($it) => (float) ($it['qty'] ?? 0));
            $totalQtyFormatted = rtrim(rtrim(number_format($totalQty, 3, '.', ''), '0'), '.');

            $itemsLines = $items->map(function ($it, $idx) use ($esc) {
                $qty = rtrim(rtrim(number_format((float) $it['qty'], 3, '.', ''), '0'), '.');
                $unitPrice = number_format((float) $it['price'], 2);
                $lineTotal = number_format((float) $it['price'] * (float) $it['qty'], 2);
                $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);

                return "<b>{$num}. {$esc($it['name'])}</b>\n"
                    . "     {$qty} × \${$unitPrice}  =  <b>\${$lineTotal}</b>";
            })->implode("\n\n");

            $phoneLine = !empty($holdData['customer_phone'])
                ? "📞 ទូរសព្ទ៖ <b>{$esc($holdData['customer_phone'])}</b>\n"
                : "";

            $rawNote = trim((string) ($holdData['note'] ?? ''));
            $hasCustomNote = $rawNote !== '' && $rawNote !== 'Ordered via Telegram Mini App';
            $noteLine = $hasCustomNote
                ? "📝 ចំណាំ៖ <b>{$esc($rawNote)}</b>\n"
                : "";

            $totalUsd = (float) ($holdData['total'] ?? 0);
            $totalFormatted = number_format($totalUsd, 2);
            $totalKhr = number_format(round(($totalUsd * 4100) / 100) * 100);
            $timeFormatted = now()->format('d/m/Y h:i A');

            $message = "🛎 <b>ការកម្ម៉ង់ថ្មី • MINI APP (HOLD)</b>\n"
                . "━━━━━━━━━━━━━━━\n"
                . "🪑 តុលេខ៖ <b>{$esc($holdData['table_name'])}</b>\n"
                . "🧾 វិក្កយបត្រ៖ <code>{$esc($holdData['order_no'])}</code>\n"
                . "👤 អតិថិជន៖ <b>{$esc($holdData['customer_name'])}</b>\n"
                . $phoneLine
                . $noteLine
                . "🕒 ម៉ោង៖ {$timeFormatted}\n"
                . "━━━━━━━━━━━━━━━\n"
                . "🛒 <b>បញ្ជីមុខទំនិញ ({$items->count()} មុខ • សរុប {$totalQtyFormatted})</b>\n\n"
                . "{$itemsLines}\n"
                . "━━━━━━━━━━━━━━━\n"
                . "💵 <b>សរុបរួម៖ \${$totalFormatted}</b> (≈ {$totalKhr} ៛)\n"
                . "⏳ <i>កំពុងរង់ចាំ Process នៅលើ POS</i>";

            $payload = [
                'chat_id'                  => $chatId,
                'text'                     => $message,
                'parse_mode'               => 'HTML',
                'disable_web_page_preview' => true,
            ];

            $frontendUrl = rtrim((string) config('app.frontend_url', 'https://frontend-react-app-tau.vercel.app'), '/');
            if (str_starts_with($frontendUrl, 'https://')) {
                $payload['reply_markup'] = json_encode([
                    'inline_keyboard' => [
                        [
                            [
                                'text' => '🖥 បើកផ្ទាំង POS ដើម្បីគិតលុយ',
                                'url'  => "{$frontendUrl}/pos",
                            ],
                        ],
                    ],
                ]);
            }

            Http::timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", $payload);
        } catch (\Throwable $e) {
            Log::warning('Telegram order alert failed: ' . $e->getMessage());
        }
    }


    public function listHolds(): JsonResponse
    {
        $holds = Cache::get(self::CACHE_KEY, []);

        return response()->json([
            'data' => array_values($holds),
        ]);
    }


    public function releaseHold(string $orderNumber): JsonResponse
    {
        $holds = Cache::get(self::CACHE_KEY, []);
        $released = $holds[$orderNumber] ?? null;

        if ($released) {
            unset($holds[$orderNumber]);
            Cache::put(self::CACHE_KEY, $holds, now()->addHours(24));

            $locks = $this->getActiveLocks();
            $targetName = strtolower(trim((string) ($released['table_name'] ?? '')));
            if ($targetName !== '' && isset($locks[$targetName])) {
                unset($locks[$targetName]);
                Cache::put(self::LOCK_CACHE_KEY, $locks, now()->addHours(2));
            }

            if (!empty($released['table_id'])) {
                Table::where('id', $released['table_id'])->update(['status' => 'available']);
            } elseif (!empty($released['table_name'])) {
                Table::where('name', $released['table_name'])->update(['status' => 'available']);
            }
        }

        return response()->json(['message' => 'Hold released from cache']);
    }
}
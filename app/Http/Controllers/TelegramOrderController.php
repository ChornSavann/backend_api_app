<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Table;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TelegramOrderController extends Controller
{
    private const CACHE_KEY = 'telegram_pending_holds_v1';

    // 1. ទាញ Tables និង Products (រួមបញ្ចូលស្ថានភាព Hold ពី Cache និងលាក់ទំនិញស្តុកទាបជាង stock_alert)
    public function menu(): JsonResponse
    {
        $holds = Cache::get(self::CACHE_KEY, []);

        // ប្រមូលឈ្មោះ និង ID តុដែលកំពុង Hold ក្នុង Cache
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
            ->map(function ($tb) use ($heldTableNames, $heldTableIds) {
                $isHeld = in_array(strtolower(trim((string) $tb->name)), $heldTableNames, true)
                    || in_array((string) $tb->id, $heldTableIds, true);

                if ($isHeld) {
                    $tb->status = 'hold';
                }
                return $tb;
            });

        // បង្ហាញតែទំនិញណាដែលមាន stock_quantity > 0 និង >= stock_alert
        $products = Product::query()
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

    // 2. Customer ចុច Send Order -> រក្សាទុកក្នុង Cache បណ្តោះអាសន្ន (មិនទាន់ចូល Database ទេ)
    public function storeHold(Request $request): JsonResponse
    {
        $validated = $request->validate([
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

        // ពិនិត្យក្នុង Cache ថាតើតុនេះមានភ្ញៀវផ្សេង Hold មុនហើយឬនៅ
        foreach ($holds as $h) {
            if (strtolower(trim((string) ($h['table_name'] ?? ''))) === $targetName) {
                return response()->json([
                    'message' => "តុ {$validated['table_name']} ត្រូវបានគេ Hold រួចហើយ សូមជ្រើសតុផ្សេង!",
                ], 422);
            }
        }

        // ពិនិត្យក្នុង DB ក្រែងលោតុកំពុងជាប់ភ្ញៀវ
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

        // រក្សាទុកក្នុង Cache រយៈពេល 24 ម៉ោង (មិនប៉ះពាល់ Table orders ក្នុង DB ឡើយ)
        $holds[$orderNo] = $holdData;
        Cache::put(self::CACHE_KEY, $holds, now()->addHours(24));

        return response()->json([
            'message' => 'Order held in cache successfully',
            'data'    => $holdData,
        ], 201);
    }

    // 3. Admin ទាញបញ្ជី Hold Orders ទាំងអស់ពី Cache មកបង្ហាញលើ POS
    public function listHolds(): JsonResponse
    {
        $holds = Cache::get(self::CACHE_KEY, []);

        return response()->json([
            'data' => array_values($holds),
        ]);
    }

    // 4. ពេល Admin ចុច Process គិតលុយនៅ POS ឬ Cancel -> លុបចេញពី Cache ភ្លាមៗ
    public function releaseHold(string $orderNumber): JsonResponse
    {
        $holds = Cache::get(self::CACHE_KEY, []);
        $released = $holds[$orderNumber] ?? null;

        if ($released) {
            unset($holds[$orderNumber]);
            Cache::put(self::CACHE_KEY, $holds, now()->addHours(24));

            // ធានាថាតុក្នុង DB មាន status = available
            if (!empty($released['table_id'])) {
                Table::where('id', $released['table_id'])->update(['status' => 'available']);
            } elseif (!empty($released['table_name'])) {
                Table::where('name', $released['table_name'])->update(['status' => 'available']);
            }
        }

        return response()->json(['message' => 'Hold released from cache']);
    }
}
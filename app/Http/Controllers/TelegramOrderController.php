<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Table;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramOrderController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    // 1. ទាញ Tables និង Products ដោយមិនបាច់ Auth Token
    public function menu(): JsonResponse
    {
        $tables = Table::query()->orderBy('name')->get();
        $products = Product::query()->orderBy('name')->get();

        return response()->json([
            'tables'   => $tables,
            'products' => $products,
        ]);
    }

    // 2. Customer ចុច Send Order -> ហៅ processOrder() ជា pos_hold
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

        // ការពារករណី table ត្រូវបានភ្ញៀវផ្សេង Hold មុន ១ វិនាទី
        $table = Table::where('name', $validated['table_name'])->first();
        if ($table && in_array(strtolower((string) $table->status), ['occupied', 'reserved'], true)) {
            return response()->json([
                'message' => "តុ {$table->name} ត្រូវបានគេ Hold រួចហើយ សូមជ្រើសតុផ្សេង!",
            ], 422);
        }

        $payload = [
            ...$validated,
            'table_id'       => $table?->id ?? $validated['table_id'] ?? null,
            'order_type'     => 'pos_hold',
            'payment_method' => 'HOLD',
            'user_id'        => User::query()->value('id') ?? 1,
        ];

        $order = $this->orderService->processOrder($payload);

        return response()->json([
            'message' => 'Order held successfully',
            'data'    => $order,
        ], 201);
    }

    // 3. Admin ទាញបញ្ជី Hold Orders ទាំងអស់ពី Database (ឆ្លង Device)
    public function listHolds(): JsonResponse
    {
        $holds = Order::with(['details', 'customer'])
            ->where(function ($q) {
                $q->where('order_type', 'pos_hold')
                    ->orWhere('status', 'hold');
            })
            ->whereNotIn('status', ['completed', 'paid', 'cancelled'])
            ->latest('id')
            ->get()
            ->map(function (Order $ord) {
                return [
                    'id'             => $ord->id,
                    'order_no'       => $ord->order_number,
                    'order_type'     => 'pos_hold',
                    'table_id'       => $ord->table_id,
                    'table_name'     => $ord->table_name,
                    'status'         => 'pending',
                    'customer_name'  => $ord->customer?->name ?? 'Telegram Customer',
                    'customer_phone' => $ord->customer?->phone === '000000000' ? '' : ($ord->customer?->phone ?? ''),
                    'subtotal'       => (float) $ord->subtotal,
                    'discount'       => (float) $ord->discount_amount,
                    'total'          => (float) $ord->total_amount,
                    'created_at'     => $ord->created_at?->toISOString(),
                    'items'          => $ord->details->map(fn($d) => [
                        'id'    => $d->product_id,
                        'name'  => $d->product_name,
                        'price' => (float) $d->unit_price,
                        'qty'   => (float) $d->quantity,
                    ])->values(),
                ];
            });

        return response()->json(['data' => $holds]);
    }

    // 4. ពេល Admin ចុច "បន្តគិតលុយនៅ POS" ឬលុប Hold Order -> ប្តូរស្ថានភាពតុទៅ available វិញ
    public function releaseHold(string $orderNumber): JsonResponse
    {
        $order = Order::where('order_number', $orderNumber)
            ->whereNotIn('status', ['completed', 'paid', 'cancelled'])
            ->first();

        if ($order) {
            $order->update(['status' => 'cancelled']);
            if ($order->table_id) {
                Table::where('id', $order->table_id)->update(['status' => 'available']);
            } elseif ($order->table_name) {
                Table::where('name', $order->table_name)->update(['status' => 'available']);
            }
        }

        return response()->json(['message' => 'Hold released']);
    }
}
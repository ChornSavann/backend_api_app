<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with('order')->orderByDesc('id');

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->string('payment_method'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $payments = $query->get();

        return response()->json([
            'status' => 'success',
            'data'   => $payments,
        ]);
    }

    /**
     * GET /api/payments/summary-today
     * សង្ខេបការទទួលប្រាក់ប្រចាំថ្ងៃ (Cash, KHQR/QR, Card, Bank Transfer)
     */
    public function summaryToday(Request $request): JsonResponse
    {
        $date = $request->input('date', now()->toDateString());

        $rows = DB::table('payments')
            ->leftJoin('orders', 'payments.order_id', '=', 'orders.id')
            ->where(function ($q) use ($date) {
                $q->whereDate('payments.created_at', $date)
                    ->orWhere(function ($q2) use ($date) {
                        $q2->whereNull('payments.created_at')
                            ->whereDate('orders.created_at', $date);
                    });
            })
            ->where(function ($q) {
                $q->whereNull('payments.status')
                    ->orWhereNotIn(DB::raw('LOWER(payments.status)'), ['failed', 'cancelled', 'canceled', 'refunded']);
            })
            ->select(
                'payments.payment_method',
                'payments.amount',
                'payments.change_amount'
            )
            ->get();

        $cash = 0.0;
        $qr = 0.0;
        $card = 0.0;
        $bankTransfer = 0.0;

        foreach ($rows as $row) {
            $method = strtolower(trim((string) ($row->payment_method ?? 'cash')));
            $rawAmount = (float) ($row->amount ?? 0);
            $change = (float) ($row->change_amount ?? 0);

            // សម្រាប់សាច់ប្រាក់ បើ amount រួមទាំងលុយអាប់ និង change_amount > 0 អាចកែតាម logic POS របស់អ្នក
            $netAmount = $method === 'cash' && $change > 0 && $rawAmount >= $change
                ? max(0.0, $rawAmount - $change)
                : $rawAmount;

            if (str_contains($method, 'khqr') || str_contains($method, 'bakong') || str_contains($method, 'qr')) {
                $qr += $netAmount;
            } elseif (str_contains($method, 'card') || str_contains($method, 'visa') || str_contains($method, 'master')) {
                $card += $netAmount;
            } elseif (str_contains($method, 'bank') || str_contains($method, 'transfer') || str_contains($method, 'aba') || str_contains($method, 'acleda')) {
                $bankTransfer += $netAmount;
            } else {
                $cash += $netAmount;
            }
        }

        $cash = round($cash, 2);
        $qr = round($qr, 2);
        $card = round($card, 2);
        $bankTransfer = round($bankTransfer, 2);
        $total = round($cash + $qr + $card + $bankTransfer, 2);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'date'          => $date,
                'cash'          => $cash,
                'qr'            => $qr,
                'khqr'          => $qr,
                'card'          => $card,
                'bank_transfer' => $bankTransfer,
                'total'         => $total,
            ],
        ]);
    }

    public function createPayWayCheckout(Request $request, $orderId)
    {
        $order = Order::findOrFail($orderId);

        $url        = config('services.payway.url');
        $merchantId = config('services.payway.merchant_id');
        $apiKey     = config('services.payway.api_key');

        $reqTime    = gmdate('YmdHis');
        $tranId     = (string) ($order->id . time());
        $amount     = number_format((float) $order->total_amount, 2, '.', '');
        $currency   = 'USD';
        $paymentOpt = $request->input('payment_option', 'abapay_khqr'); // abapay_khqr | abapay | cards
        $returnUrl  = base64_encode(config('services.payway.callback_url'));

        // return_params ដែលនឹងត្រឡប់មកវិញក្នុង Webhook Callback
        $returnParams = json_encode([
            'order_id'  => (string) $order->id,
            'amount'    => (float) $amount,
            'client_id' => (string) ($order->customer_id ?? '0'),
        ]);

        // បង្កើត hash (HMAC-SHA512 Base64) តាមលំដាប់របស់ ABA PayWay
        $b4hash = $reqTime . $merchantId . $tranId . $amount . $returnParams . $paymentOpt . $returnUrl . $currency;
        $hash   = base64_encode(hash_hmac('sha512', $b4hash, $apiKey, true));

        $payload = [
            'req_time'       => $reqTime,
            'merchant_id'    => $merchantId,
            'tran_id'        => $tranId,
            'amount'         => $amount,
            'currency'       => $currency,
            'payment_option' => $paymentOpt,
            'return_url'     => $returnUrl,
            'return_params'  => $returnParams,
            'hash'           => $hash,
        ];

        $response = Http::asMultipart()->post($url, $payload);

        return response()->json([
            'tran_id' => $tranId,
            'payway'  => $response->json(),
        ], $response->status());
    }
}
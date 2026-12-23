<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PaymentWebhookController extends Controller
{
    public function handleCallback(Request $request)
    {
        $payload = $request->all();
        Log::info('Payment Webhook Received:', $payload);

        $tranId      = $payload['tran_id'] ?? null;
        $status      = (string) ($payload['status'] ?? '');
        $bankRef     = $payload['bank_ref'] ?? null;
        $paymentType = $payload['payment_type'] ?? 'ABA Pay';
        $paidAmount  = (float) ($payload['payment_amount'] ?? $payload['total_amount'] ?? 0);
        $currency    = $payload['payment_currency'] ?? $payload['original_currency'] ?? 'USD';

        $returnParams = is_string($payload['return_params'] ?? null)
            ? json_decode($payload['return_params'], true)
            : ($payload['return_params'] ?? []);

        $orderId = $returnParams['order_id'] ?? null;

        if (!$tranId || !$orderId) {
            return response()->json([
                'message' => 'Missing tran_id or order_id',
            ], 400);
        }

        // ABA PayWay: status === "0" មានន័យថាទូទាត់ជោគជ័យ
        if ($status !== '0') {
            return response()->json([
                'message' => 'Payment not approved',
                'status'  => $status,
            ], 200);
        }

        // ការពារការកត់ត្រាស្ទួន (Idempotency)
        $alreadyProcessed = Payment::where('transaction_id', $tranId)
            ->where('status', 'success')
            ->exists();

        if ($alreadyProcessed) {
            return response()->json([
                'message' => 'Transaction already processed',
            ], 200);
        }

        DB::transaction(function () use ($orderId, $tranId, $bankRef, $paymentType, $paidAmount, $currency, $payload) {
            $order = Order::lockForUpdate()->find($orderId);

            if (!$order) {
                Log::warning("Payment callback: Order #{$orderId} not found for tran_id {$tranId}");
                return;
            }

            // 1. Update ឬ Create Payment
            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'transaction_id' => $tranId,
                    'bank_ref'       => $bankRef,
                    'payment_method' => $paymentType,
                    'amount'         => $paidAmount,
                    'currency'       => $currency,
                    'change_amount'  => 0,
                    'status'         => 'success',
                    'raw_response'   => $payload,
                    'paid_at'        => $payload['transaction_date'] ?? now(),
                ]
            );

            // 2. Update Order status
            $newOrderStatus = ($order->order_type === 'delivery') ? 'preparing' : 'completed';
            $order->update(['status' => $newOrderStatus]);

            // 3. Update Invoice status
            $invoice = Invoice::where('order_id', $order->id)->first();
            if ($invoice) {
                $invoice->update([
                    'status'         => 'paid',
                    'payment_method' => $paymentType,
                ]);
            }

            // 4. បូកចូល CashShift ដែលកំពុងបើក
            if (Schema::hasTable('cash_shifts')) {
                $activeShift = CashShift::where('status', 'open')
                    ->when($order->user_id, fn($q) => $q->where('user_id', $order->user_id))
                    ->latest('id')
                    ->first();

                if ($activeShift) {
                    $amt           = (float) $paidAmount;
                    $newTotalSales = round((float) $activeShift->total_sales + $amt, 2);
                    $newKhqrSales  = round((float) $activeShift->khqr_sales + $amt, 2);

                    $activeShift->update([
                        'total_sales'  => $newTotalSales,
                        'khqr_sales'   => $newKhqrSales,
                        'orders_count' => (int) $activeShift->orders_count + 1,
                    ]);

                    if (Schema::hasColumn('orders', 'shift_id') && !$order->shift_id) {
                        $order->update(['shift_id' => $activeShift->id]);
                    }
                    if ($invoice && Schema::hasColumn('invoices', 'shift_id') && !$invoice->shift_id) {
                        $invoice->update(['shift_id' => $activeShift->id]);
                    }
                }
            }
        });

        return response()->json(['status' => 'success'], 200);
    }
}
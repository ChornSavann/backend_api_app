<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use KHQR\BakongKHQR;
use KHQR\Helpers\KHQRData;
use KHQR\Models\IndividualInfo;

class BakongPaymentController extends Controller
{
    /**
     * 1. រក្សាទុក MD5 របស់ KHQR ដែលបានបង្កើត
     */
    public function saveKhqrMd5(Request $request, int $orderId)
    {
        $request->validate([
            'md5'            => ['required', 'string', 'regex:/^[a-fA-F0-9]{32}$/'],
            'amount'         => 'nullable|numeric|min:0',
            'currency'       => 'nullable|in:USD,KHR',
            'payment_method' => 'nullable|string|max:50',
        ]);

        $order = Order::findOrFail($orderId);
        $md5   = strtolower(trim((string) $request->md5));

        $payment = Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'transaction_id' => $md5,
                'payment_method' => $request->input('payment_method', 'Bakong KHQR'),
                'amount'         => $request->amount ?? $order->total_amount,
                'currency'       => strtoupper((string) $request->input('currency', 'USD')),
                'change_amount'  => 0,
                'status'         => 'pending',
            ]
        );

        return response()->json([
            'message' => 'KHQR saved successfully',
            'data'    => $payment,
        ]);
    }

    /**
     * 2. បង្កើត KHQR (EMVCo / Bakong Dynamic) តាមរយៈ Official Bakong KHQR SDK
     */
    public function generateKhqr(Request $request)
    {
        $request->validate([
            'amount'       => 'required|numeric|min:0.01',
            'currency'     => 'nullable|in:USD,KHR',
            'bill_no'      => 'nullable|string|max:25',
            'account_name' => 'nullable|string|max:100',
        ]);

        $accountId     = trim((string) (config('services.bakong.account_id') ?: env('BAKONG_ACCOUNT_ID', '')));
        $accountNumber = trim((string) (config('services.bakong.account_number') ?: env('BAKONG_ACCOUNT_NUMBER', '')));
        $acquiringBank = trim((string) (config('services.bakong.acquiring_bank') ?: env('BAKONG_ACQUIRING_BANK', '')));

        if ($accountId === '' || !str_contains($accountId, '@')) {
            return response()->json([
                'success' => false,
                'message' => 'BAKONG_ACCOUNT_ID is missing or invalid',
            ], 200);
        }

        $rawMerchantName = (string) ($request->input('account_name') ?: config('services.bakong.merchant_name') ?: env('BAKONG_MERCHANT_NAME', 'SAVANN CHORN'));
        $rawMerchantCity = (string) (config('services.bakong.merchant_city') ?: env('BAKONG_MERCHANT_CITY', 'Phnom Penh'));

        $merchantName = substr(trim(preg_replace('/[^\x20-\x7E]/', '', $rawMerchantName) ?: 'SAVANN CHORN'), 0, 25);
        $merchantCity = substr(trim(preg_replace('/[^\x20-\x7E]/', '', $rawMerchantCity) ?: 'Phnom Penh'), 0, 15);

        $currency     = strtoupper((string) $request->input('currency', 'USD'));
        $currencyEnum = $currency === 'KHR' ? KHQRData::CURRENCY_KHR : KHQRData::CURRENCY_USD;
        $amount       = $currency === 'KHR'
            ? (float) round((float) $request->amount)
            : (float) number_format((float) $request->amount, 2, '.', '');

        $billNo = substr(
            preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($request->input('bill_no') ?: 'POS' . time())) ?: 'POS01',
            0,
            25
        );

        $info = new IndividualInfo(
            bakongAccountID: $accountId,
            merchantName: $merchantName,
            merchantCity: $merchantCity,
            currency: $currencyEnum,
            amount: $amount,
        );

        if ($accountNumber !== '') {
            $info->accountInformation = $accountNumber;
        }
        if ($acquiringBank !== '') {
            $info->acquiringBank = $acquiringBank;
        }

        $info->billNumber = $billNo;

        $result = BakongKHQR::generateIndividual($info);
        $qr     = data_get($result, 'data.qr');
        $md5    = data_get($result, 'data.md5') ?: ($qr ? md5($qr) : null);

        if (!$qr) {
            return response()->json([
                'success' => false,
                'message' => data_get($result, 'status.message', 'Failed to generate KHQR'),
                'raw'     => $result,
            ], 200);
        }

        return response()->json([
            'success'        => true,
            'qr'             => $qr,
            'md5'            => $md5,
            'account_id'     => $accountId,
            'account_number' => $accountNumber,
            'acquiring_bank' => $acquiringBank,
            'amount'         => $currency === 'KHR' ? (string) (int) $amount : number_format($amount, 2, '.', ''),
            'currency'       => $currency,
        ]);
    }

    /**
     * 3a. បង្កើត ABA Dynamic KHQR ដោយរក្សា Tag 40 (abaP2P) ទុកដដែល + កែ Amount + គណនា CRC16 ថ្មី
     */
    public function generateAbaKhqr(Request $request)
    {
        $request->validate([
            'amount'   => 'required|numeric|min:0.01',
            'currency' => 'nullable|in:USD,KHR',
            'bill_no'  => 'nullable|string|max:25',
        ]);

        // ក្នុង generateAbaKhqr()
        $template = trim((string) config('services.templates.aba', ''));

        $result = $this->buildDynamicKhqrFromTemplate(
            $template,
            (float) $request->amount,
            (string) $request->input('currency', 'USD'),
            $request->filled('bill_no') ? (string) $request->input('bill_no') : null,
            '01'
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Missing or invalid ABA_KHQR_TEMPLATE',
            ], 200);
        }

        return response()->json([
            'success'        => true,
            'qr'             => $result['qr'],
            'md5'            => $result['md5'],
            'account_id'     => 'abaakhppxxx@abaa',
            'account_number' => '008389730',
            'acquiring_bank' => 'ABA Bank',
            'amount'         => $result['amount'],
            'currency'       => $result['currency'],
        ]);
    }

    /**
     * 3b. បង្កើត Wing Bank Dynamic KHQR ដោយរក្សា Tag 42 (WINGP2P) ទុកដដែល + កែ Amount + គណនា CRC16 ថ្មី
     */
    public function generateWingKhqr(Request $request)
    {
        $request->validate([
            'amount'   => 'required|numeric|min:0.01',
            'currency' => 'nullable|in:USD,KHR',
            'bill_no'  => 'nullable|string|max:25',
        ]);

        $template = trim((string) config('services.templates.wing', ''));

        $result = $this->buildDynamicKhqrFromTemplate(
            $template,
            (float) $request->amount,
            (string) $request->input('currency', 'USD'),
            $request->filled('bill_no') ? (string) $request->input('bill_no') : null,
            '07'
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Missing or invalid WING_KHQR_TEMPLATE',
            ], 200);
        }

        return response()->json([
            'success'        => true,
            'qr'             => $result['qr'],
            'md5'            => $result['md5'],
            'account_id'     => 'wing_khqr@wing',
            'account_number' => '102707491',
            'acquiring_bank' => 'Wing Bank',
            'amount'         => $result['amount'],
            'currency'       => $result['currency'],
        ]);
    }

    /**
     * 4. ឆែកស្ថានភាពការបង់ប្រាក់សម្រាប់ ABA, Wing, និង Bakong តាម MD5
     */
    // public function checkTransactionStatus(Request $request)
    // {
    //     $request->validate([
    //         'md5' => ['required', 'string', 'regex:/^[a-fA-F0-9]{32}$/'],
    //     ]);

    //     $md5 = strtolower(trim((string) $request->md5));

    //     // 1. ឆែកក្នុង Database មុនគេ (បើ confirm រួចហើយ)
    //     $existingPayment = Payment::where('transaction_id', $md5)->first();
    //     if ($existingPayment && $existingPayment->status === 'success') {
    //         return response()->json([
    //             'paid'           => true,
    //             'order_id'       => $existingPayment->order_id,
    //             'payment_method' => $existingPayment->payment_method,
    //             'message'        => 'Payment already confirmed',
    //             'data'           => [
    //                 'amount'   => (float) $existingPayment->amount,
    //                 'currency' => $existingPayment->currency ?? 'USD',
    //                 'hash'     => $existingPayment->bank_ref,
    //             ],
    //         ], 200);
    //     }

    //     // 2. ឆែកជាមួយ Bakong Open API
    //     $baseUrl = rtrim((string) (config('services.bakong.base_url') ?: env('BAKONG_BASE_URL', 'https://api-bakong.nbc.gov.kh')), '/');
    //     $token   = trim((string) (config('services.bakong.token') ?: env('BAKONG_TOKEN')));

    //     if ($token === '') {
    //         return response()->json([
    //             'paid'           => false,
    //             'upstream_error' => true,
    //             'message'        => 'BAKONG_TOKEN is not configured in .env',
    //         ], 200);
    //     }

    //     try {
    //         $response = Http::withToken($token)
    //             ->withoutVerifying()
    //             ->timeout(10)
    //             ->retry(1, 300, throw: false)
    //             ->acceptJson()
    //             ->asJson()
    //             ->post("{$baseUrl}/v1/check_transaction_by_md5", [
    //                 'md5' => $md5,
    //             ]);
    //     } catch (ConnectionException $e) {
    //         Log::warning('Bakong check_transaction_by_md5 connection timeout', [
    //             'md5'   => $md5,
    //             'error' => $e->getMessage(),
    //         ]);

    //         return response()->json([
    //             'paid'           => false,
    //             'upstream_error' => true,
    //             'status'         => 504,
    //             'message'        => 'Bakong API connection timeout',
    //         ], 200);
    //     }

    //     if (!$response->successful()) {
    //         $upstreamStatus = $response->status();
    //         $upstreamBody   = $response->json() ?? $response->body();
    //         Log::warning('Bakong check_transaction_by_md5 failed', [
    //             'md5'             => $md5,
    //             'upstream_status' => $upstreamStatus,
    //             'upstream_body'   => $upstreamBody,
    //         ]);

    //         if (in_array($upstreamStatus, [401, 403], true)) {
    //             return response()->json([
    //                 'paid'    => false,
    //                 'message' => 'Bakong token unauthorized or expired',
    //                 'error'   => $upstreamBody,
    //             ], $upstreamStatus);
    //         }

    //         return response()->json([
    //             'paid'           => false,
    //             'upstream_error' => true,
    //             'status'         => $upstreamStatus,
    //             'message'        => 'Bakong API temporarily unavailable',
    //             'error'          => $upstreamBody,
    //         ], 200);
    //     }

    //     $result = $response->json() ?? [];

    //     // ការពារកុំឱ្យ spam request ពេលអស់ Daily Limit (errorCode 17)
    //     if ((int) ($result['errorCode'] ?? 0) === 17) {
    //         return response()->json([
    //             'paid'           => false,
    //             'limit_exceeded' => true,
    //             'message'        => $result['responseMessage'] ?? 'Daily request limit exceeded',
    //             'raw'            => $result,
    //         ], 429);
    //     }

    //     if ((int) ($result['responseCode'] ?? -1) === 0 && !empty($result['data'])) {
    //         $txData        = is_array($result['data']) ? $result['data'] : [];
    //         $paidOrderId   = null;
    //         $paymentMethod = 'Bakong KHQR';

    //         DB::transaction(function () use ($md5, $txData, $result, &$paidOrderId, &$paymentMethod) {
    //             $payment = Payment::where('transaction_id', $md5)->lockForUpdate()->first();
    //             if (!$payment || $payment->status === 'success') {
    //                 return;
    //             }

    //             $paymentMethod = $payment->payment_method ?: 'Bakong KHQR';
    //             $paidAmount    = (float) ($txData['amount'] ?? $payment->amount);
    //             $currency      = strtoupper((string) ($txData['currency'] ?? $payment->currency ?? 'USD'));

    //             $payment->update([
    //                 'bank_ref'     => $txData['hash'] ?? $txData['externalRef'] ?? $payment->bank_ref,
    //                 'amount'       => $paidAmount,
    //                 'currency'     => $currency,
    //                 'status'       => 'success',
    //                 'raw_response' => $result,
    //                 'paid_at'      => now(),
    //             ]);

    //             $order = Order::lockForUpdate()->find($payment->order_id);
    //             if (!$order) {
    //                 return;
    //             }

    //             $paidOrderId    = $order->id;
    //             $newOrderStatus = ($order->order_type === 'delivery') ? 'preparing' : 'completed';
    //             $order->update(['status' => $newOrderStatus]);

    //             $invoice = Invoice::where('order_id', $order->id)->first();
    //             if ($invoice) {
    //                 $invoice->update([
    //                     'status'         => 'paid',
    //                     'payment_method' => $paymentMethod,
    //                 ]);
    //             }

    //             if (Schema::hasTable('cash_shifts')) {
    //                 $activeShift = CashShift::where('status', 'open')
    //                     ->when($order->user_id, fn($q) => $q->where('user_id', $order->user_id))
    //                     ->latest('id')
    //                     ->first();

    //                 if ($activeShift) {
    //                     $newTotalSales = round((float) $activeShift->total_sales + $paidAmount, 2);
    //                     $newKhqrSales  = round((float) $activeShift->khqr_sales + $paidAmount, 2);
    //                     $newExpected   = round((float) $activeShift->opening_cash + (float) $activeShift->cash_sales, 2);

    //                     $shiftUpdate = [
    //                         'total_sales'  => $newTotalSales,
    //                         'khqr_sales'   => $newKhqrSales,
    //                         'orders_count' => (int) $activeShift->orders_count + 1,
    //                     ];

    //                     if (Schema::hasColumn('cash_shifts', 'expected_cash')) {
    //                         $shiftUpdate['expected_cash'] = $newExpected;
    //                     }

    //                     $activeShift->update($shiftUpdate);

    //                     if (Schema::hasColumn('orders', 'shift_id') && !$order->shift_id) {
    //                         $order->update(['shift_id' => $activeShift->id]);
    //                     }
    //                     if ($invoice && Schema::hasColumn('invoices', 'shift_id') && !$invoice->shift_id) {
    //                         $invoice->update(['shift_id' => $activeShift->id]);
    //                     }
    //                 }
    //             }
    //         });

    //         return response()->json([
    //             'paid'           => true,
    //             'order_id'       => $paidOrderId,
    //             'payment_method' => $paymentMethod,
    //             'message'        => "Payment confirmed via {$paymentMethod}",
    //             'data'           => $txData,
    //         ], 200);
    //     }

    //     return response()->json([
    //         'paid'    => false,
    //         'message' => $result['responseMessage'] ?? 'Transaction not found / pending',
    //         'raw'     => $result,
    //     ], 200);
    // }

    public function checkTransactionStatus(Request $request)
    {
        $request->validate([
            'md5'      => ['required', 'string', 'regex:/^[a-fA-F0-9]{32}$/'],
            'order_id' => ['nullable', 'integer'],
        ]);

        $md5 = strtolower(trim((string) $request->md5));

        // 1. ឆែកក្នុង Database មុនគេ (បើ confirm រួចហើយ)
        $existingPayment = Payment::where('transaction_id', $md5)
            ->when($request->filled('order_id'), function ($q) use ($request) {
                $q->orWhere('order_id', (int) $request->order_id);
            })
            ->first();

        if ($existingPayment && $existingPayment->status === 'success') {
            Order::where('id', $existingPayment->order_id)
                ->where('status', '!=', 'completed')
                ->update(['status' => 'completed']);

            return response()->json([
                'paid'           => true,
                'order_id'       => $existingPayment->order_id,
                'payment_method' => $existingPayment->payment_method,
                'message'        => 'Payment already confirmed',
                'data'           => [
                    'amount'   => (float) $existingPayment->amount,
                    'currency' => $existingPayment->currency ?? 'USD',
                    'hash'     => $existingPayment->bank_ref,
                ],
            ], 200);
        }

        // 2. ឆែកជាមួយ Bakong Open API
        $baseUrl = rtrim((string) (config('services.bakong.base_url') ?: env('BAKONG_BASE_URL', 'https://api-bakong.nbc.gov.kh')), '/');
        $token   = trim((string) (config('services.bakong.token') ?: env('BAKONG_TOKEN')));

        if ($token === '') {
            return response()->json([
                'paid'           => false,
                'upstream_error' => true,
                'message'        => 'BAKONG_TOKEN is not configured in .env',
            ], 200);
        }

        try {
            $response = Http::withToken($token)
                ->withoutVerifying()
                ->timeout(10)
                ->retry(1, 300, throw: false)
                ->acceptJson()
                ->asJson()
                ->post("{$baseUrl}/v1/check_transaction_by_md5", [
                    'md5' => $md5,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Bakong check_transaction_by_md5 connection timeout', [
                'md5'   => $md5,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'paid'           => false,
                'upstream_error' => true,
                'status'         => 504,
                'message'        => 'Bakong API connection timeout',
            ], 200);
        }

        if (!$response->successful()) {
            $upstreamStatus = $response->status();
            $upstreamBody   = $response->json() ?? $response->body();
            Log::warning('Bakong check_transaction_by_md5 failed', [
                'md5'             => $md5,
                'upstream_status' => $upstreamStatus,
                'upstream_body'   => $upstreamBody,
            ]);

            if (in_array($upstreamStatus, [401, 403], true)) {
                return response()->json([
                    'paid'    => false,
                    'message' => 'Bakong token unauthorized or expired',
                    'error'   => $upstreamBody,
                ], $upstreamStatus);
            }

            return response()->json([
                'paid'           => false,
                'upstream_error' => true,
                'status'         => $upstreamStatus,
                'message'        => 'Bakong API temporarily unavailable',
                'error'          => $upstreamBody,
            ], 200);
        }

        $result = $response->json() ?? [];

        // ការពារកុំឱ្យ spam request ពេលអស់ Daily Limit (errorCode 17)
        if ((int) ($result['errorCode'] ?? 0) === 17) {
            return response()->json([
                'paid'           => false,
                'limit_exceeded' => true,
                'message'        => $result['responseMessage'] ?? 'Daily request limit exceeded',
                'raw'            => $result,
            ], 429);
        }

        if ((int) ($result['responseCode'] ?? -1) === 0 && !empty($result['data'])) {
            $txData        = is_array($result['data']) ? $result['data'] : [];
            $paidOrderId   = null;
            $paymentMethod = 'Bakong KHQR';

            DB::transaction(function () use ($request, $md5, $txData, $result, &$paidOrderId, &$paymentMethod) {
                $payment = Payment::where('transaction_id', $md5)
                    ->when($request->filled('order_id'), function ($q) use ($request) {
                        $q->orWhere('order_id', (int) $request->order_id);
                    })
                    ->lockForUpdate()
                    ->first();

                if (!$payment) {
                    Log::warning('Bakong paid but Payment record NOT FOUND in database', [
                        'md5'      => $md5,
                        'order_id' => $request->order_id,
                    ]);
                    return;
                }

                if ($payment->status === 'success') {
                    $paidOrderId = $payment->order_id;
                    Order::where('id', $payment->order_id)
                        ->where('status', '!=', 'completed')
                        ->update(['status' => 'completed']);
                    return;
                }

                $paymentMethod = $payment->payment_method ?: 'Bakong KHQR';
                $paidAmount    = (float) ($txData['amount'] ?? $payment->amount);
                $currency      = strtoupper((string) ($txData['currency'] ?? $payment->currency ?? 'USD'));

                $payment->update([
                    'transaction_id' => $md5,
                    'bank_ref'       => $txData['hash'] ?? $txData['externalRef'] ?? $payment->bank_ref,
                    'amount'         => $paidAmount,
                    'currency'       => $currency,
                    'status'         => 'success',
                    'raw_response'   => $result,
                    'paid_at'        => now(),
                ]);

                $order = Order::lockForUpdate()->find($payment->order_id);
                if (!$order) {
                    return;
                }

                $paidOrderId = $order->id;
                $order->update(['status' => 'completed']);

                $invoice = Invoice::where('order_id', $order->id)->first();
                if ($invoice) {
                    $invoice->update([
                        'status'         => 'paid',
                        'payment_method' => $paymentMethod,
                    ]);
                }

                if (Schema::hasTable('cash_shifts')) {
                    $activeShift = CashShift::where('status', 'open')
                        ->when($order->user_id, fn($q) => $q->where('user_id', $order->user_id))
                        ->latest('id')
                        ->first();

                    if ($activeShift) {
                        $newTotalSales = round((float) $activeShift->total_sales + $paidAmount, 2);
                        $newKhqrSales  = round((float) $activeShift->khqr_sales + $paidAmount, 2);
                        $newExpected   = round((float) $activeShift->opening_cash + (float) $activeShift->cash_sales, 2);

                        $shiftUpdate = [
                            'total_sales'  => $newTotalSales,
                            'khqr_sales'   => $newKhqrSales,
                            'orders_count' => (int) $activeShift->orders_count + 1,
                        ];

                        if (Schema::hasColumn('cash_shifts', 'expected_cash')) {
                            $shiftUpdate['expected_cash'] = $newExpected;
                        }

                        $activeShift->update($shiftUpdate);

                        if (Schema::hasColumn('orders', 'shift_id') && !$order->shift_id) {
                            $order->update(['shift_id' => $activeShift->id]);
                        }
                        if ($invoice && Schema::hasColumn('invoices', 'shift_id') && !$invoice->shift_id) {
                            $invoice->update(['shift_id' => $activeShift->id]);
                        }
                    }
                }
            });

            return response()->json([
                'paid'           => true,
                'order_id'       => $paidOrderId,
                'payment_method' => $paymentMethod,
                'message'        => "Payment confirmed via {$paymentMethod}",
                'data'           => $txData,
            ], 200);
        }

        return response()->json([
            'paid'    => false,
            'message' => $result['responseMessage'] ?? 'Transaction not found / pending',
            'raw'     => $result,
        ], 200);
    }

    /**
     * Helper: បង្កើត Dynamic KHQR ពី template EMVCo TLV
     */
    private function buildDynamicKhqrFromTemplate(
        string $template,
        float $amount,
        string $currency,
        ?string $billNo,
        string $billSubTag
    ): array {
        if ($template === '') {
            return ['success' => false];
        }

        $tags = $this->parseEmvTlv($template);
        if (empty($tags)) {
            return ['success' => false];
        }

        $currency     = strtoupper(trim($currency)) === 'KHR' ? 'KHR' : 'USD';
        $currencyCode = $currency === 'KHR' ? '116' : '840';
        $amountStr    = $currency === 'KHR'
            ? (string) (int) round($amount)
            : number_format($amount, 2, '.', '');

        $nowMs    = (int) round(microtime(true) * 1000);
        $expireMs = $nowMs + (30 * 60 * 1000);

        $tags['01'] = '12';
        $tags['53'] = $currencyCode;
        $tags['54'] = $amountStr;

        if ($billNo !== null && $billNo !== '') {
            $safeBill   = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $billNo) ?: 'POS01', 0, 25);
            $tags['62'] = $this->tlv($billSubTag, $safeBill);
        }

        $tags['99'] = $this->tlv('00', (string) $nowMs) . $this->tlv('01', (string) $expireMs);

        unset($tags['63']);
        ksort($tags, SORT_STRING);

        $payload = '';
        foreach ($tags as $id => $value) {
            $payload .= $this->tlv((string) $id, (string) $value);
        }

        $payload .= '6304';
        $qr       = $payload . $this->calculateCrc16($payload);

        return [
            'success'  => true,
            'qr'       => $qr,
            'md5'      => md5($qr),
            'amount'   => $amountStr,
            'currency' => $currency,
        ];
    }

    /**
     * Helper: Parse EMVCo TLV string ទៅជា array [tag => value]
     */
    private function parseEmvTlv(string $data): array
    {
        $tags   = [];
        $offset = 0;
        $length = strlen($data);

        while ($offset + 4 <= $length) {
            $tag = substr($data, $offset, 2);
            $len = (int) substr($data, $offset + 2, 2);

            if ($len < 0 || $offset + 4 + $len > $length) {
                break;
            }

            $tags[$tag] = substr($data, $offset + 4, $len);
            $offset    += 4 + $len;
        }

        return $tags;
    }

    /**
     * Helper: Build EMVCo TLV pair
     */
    private function tlv(string $id, string $value): string
    {
        return $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    /**
     * Helper: គណនា CRC16-CCITT (Polynomial 0x1021, Init 0xFFFF)
     */
    private function calculateCrc16(string $payload): string
    {
        $crc = 0xFFFF;
        $len = strlen($payload);

        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($payload[$i]) << 8;
            for ($j = 0; $j < 8; $j++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
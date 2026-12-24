<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Payment;
use App\Models\OrderDetail;
use App\Repositories\OrderRepository;
use App\Services\Interface\OrderServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Delivery;
use App\Models\Table;
use App\Models\CashShift;
use Illuminate\Support\Facades\Schema;
use Exception;

class OrderService implements OrderServiceInterface
{
    protected  OrderRepository $orderRepository;

    public function __construct(OrderRepository $orderRepository)
    {
        $this->orderRepository = $orderRepository;
    }

    public function getAllOrders()
    {
        return $this->orderRepository->getAllOrders();
    }

    public function getOrderById(int $id)
    {
        return $this->orderRepository->getOrderById($id);
    }

    public function createOrder(array $data): Order
    {
        return $this->orderRepository->createOrder($data);
    }

    public function createOrderDetail(array $data): void
    {
        $this->orderRepository->createOrderDetail($data);
    }

    public function createPayment(array $data): void
    {
        Payment::create([
            'order_id'       => $data['order_id'],
            'payment_method' => $data['payment_method'],
            'amount'         => $data['amount'],
            'change_amount'  => $data['change_amount'],
            'status'         => 'success',
        ]);
    }

    public function updateOrder(int $id, array $data)
    {
        return $this->orderRepository->updateOrder($id, $data);
    }

    public function deleteOrder(int $id)
    {
        return $this->orderRepository->deleteOrder($id);
    }


    // public function processOrder(array $data)
    // {
    //     return DB::transaction(function () use ($data) {

    //         $customer = null;
    //         if (!empty($data['customer_id'])) {
    //             $customer = Customer::find($data['customer_id']);
    //         }

    //         if (!$customer) {
    //             $customer = Customer::updateOrCreate(
    //                 [
    //                     'phone' => $data['customer_phone'] ?? '000000000',
    //                 ],
    //                 [
    //                     'name'    => $data['customer_name'] ?? 'Guest',
    //                     'email'   => $data['customer_email'] ?? ('guest_' . time() . '@example.com'),
    //                     'address' => $data['customer_address'] ?? null,
    //                     'points'  => $data['customer_point'] ?? 1,
    //                 ]
    //             );
    //         }

    //         // រកវេនបញ្ជី (CashShift) ដែលកំពុងបើករបស់ user_id បច្ចុប្បន្ន
    //         $activeShift = null;
    //         if (Schema::hasTable('cash_shifts')) {
    //             $activeShift = CashShift::where('status', 'open')
    //                 ->when(!empty($data['user_id']), fn($q) => $q->where('user_id', $data['user_id']))
    //                 ->latest('id')
    //                 ->first();
    //         }

    //         // ការពារសម្រាប់ App (គ្មាន table) និង Web (មាន table_id ឬ table_name)
    //         $tableId   = !empty($data['table_id']) ? (int) $data['table_id'] : null;
    //         $tableName = !empty($data['table_name']) ? trim((string) $data['table_name']) : null;

    //         // បើផ្ញើមកតែ table_name ពី Web ហើយមិនមាន table_id ព្យាយាមស្វែងរកក្នុង tables (បើមាន table នេះ)
    //         if (!$tableId && $tableName && Schema::hasTable('tables')) {
    //             $foundTable = Table::where('name', $tableName)->first();
    //             if ($foundTable) {
    //                 $tableId = $foundTable->id;
    //             }
    //         }

    //         $orderType     = $data['order_type'] ?? 'dine_in';
    //         $isHoldOrder   = in_array($orderType, ['pos_hold', 'hold'], true);
    //         $isUnpaidOrder = $isHoldOrder || ($orderType === 'delivery');

    //         $orderStatus   = $isHoldOrder ? 'hold' : (($orderType === 'delivery') ? 'pending' : 'completed');
    //         $invoiceStatus = $isUnpaidOrder ? 'unpaid' : 'paid';

    //         $orderPayload = [
    //             'order_number'    => $data['order_number'],
    //             'customer_id'     => $customer->id ?? null,
    //             'user_id'         => $data['user_id'] ?? null,
    //             'subtotal'        => $data['subtotal'],
    //             'discount_amount' => $data['discount_amount'] ?? 0.00,
    //             'tax_amount'      => $data['tax_amount'] ?? 0.00,
    //             'total_amount'    => $data['total_amount'],
    //             'order_type'      => $orderType,
    //             'status'          => $orderStatus,
    //         ];

    //         if ($activeShift && Schema::hasColumn('orders', 'shift_id') && !$isUnpaidOrder) {
    //             $orderPayload['shift_id'] = $activeShift->id;
    //         }

    //         // ដាក់ table_id / table_name តែពេល orders table មាន column ទាំងនោះ
    //         if (Schema::hasColumn('orders', 'table_id')) {
    //             $orderPayload['table_id'] = $tableId;
    //         }
    //         if (Schema::hasColumn('orders', 'table_name')) {
    //             $orderPayload['table_name'] = $tableName;
    //         }

    //         $order = Order::create($orderPayload);

    //         // បើមានតុពិតប្រាកដ (ពី Web / Telegram Mini App) Update ស្ថានភាពតុ
    //         if ($tableId && Schema::hasTable('tables') && Schema::hasColumn('tables', 'status')) {
    //             $tableModel = Table::find($tableId);
    //             if ($tableModel) {
    //                 $tableModel->status = (in_array($orderType, ['dine_in', 'pos_hold', 'hold'], true) && $orderStatus !== 'completed')
    //                     ? 'occupied'
    //                     : 'available';
    //                 $tableModel->save();
    //             }
    //         }

    //         if ($orderType === 'delivery') {
    //             $deliveryFee     = $data['delivery_fee'] ?? $data['amount'] ?? 0.00;
    //             $deliveryPartner = $data['delivery_partner'] ?? $data['note'] ?? 'Grab Express';

    //             Delivery::create([
    //                 'order_id'         => $order->id,
    //                 'pickup_address'   => $data['pickup_address'] ?? 'Store Address',
    //                 'delivery_address' => $data['delivery_address'] ?? $customer->address,
    //                 'delivery_fee'     => $deliveryFee,
    //                 'delivery_partner' => $deliveryPartner,
    //                 'receiver_name'    => $data['receiver_name'] ?? $customer->name,
    //                 'receiver_phone'   => $data['receiver_phone'] ?? $customer->phone,
    //                 'note'             => $data['note'] ?? null,
    //                 'store_lat'        => $data['store_lat'] ?? 11.5564,
    //                 'store_lng'        => $data['store_lng'] ?? 104.9282,
    //                 'customer_lat'     => $data['customer_lat'] ?? 11.5650,
    //                 'customer_lng'     => $data['customer_lng'] ?? 104.9150,
    //                 'status'           => 'pending',
    //             ]);
    //         }

    //         $invoicePayload = [
    //             'order_id'       => $order->id,
    //             'invoice_number' => 'INV-' . $data['order_number'],
    //             'user_id'        => $data['user_id'] ?? null,
    //             'subtotal'       => $data['subtotal'],
    //             'tax'            => $data['tax_amount'] ?? 0.00,
    //             'discount'       => $data['discount_amount'] ?? 0.00,
    //             'grand_total'    => $data['total_amount'],
    //             'payment_method' => $data['payment_method'] ?? ($isHoldOrder ? 'HOLD' : 'cash'),
    //             'status'         => $invoiceStatus,
    //         ];

    //         if ($activeShift && Schema::hasColumn('invoices', 'shift_id') && !$isUnpaidOrder) {
    //             $invoicePayload['shift_id'] = $activeShift->id;
    //         }

    //         $invoice = Invoice::create($invoicePayload);

    //         foreach ($data['items'] as $item) {
    //             OrderDetail::create([
    //                 'order_id'     => $order->id,
    //                 'product_id'   => $item['product_id'],
    //                 'product_name' => $item['product_name'] ?? (Product::find($item['product_id'])->name ?? 'Unknown'),
    //                 'unit_price'   => $item['unit_price'],
    //                 'quantity'     => $item['quantity'],
    //                 'total_price'  => $item['total_price'],
    //             ]);

    //             InvoiceItem::create([
    //                 'invoice_id'  => $invoice->id,
    //                 'product_id'  => $item['product_id'],
    //                 'quantity'    => $item['quantity'],
    //                 'unit_price'  => $item['unit_price'],
    //                 'total_price' => $item['total_price'],
    //             ]);

    //             // កាត់ស្តុកតែពេលមិនមែនជា Hold Order (ចាំ Admin គិតលុយនៅ POS សឹមកាត់ស្តុក)
    //             if (!$isHoldOrder) {
    //                 $product = Product::find($item['product_id']);
    //                 if ($product) {
    //                     $product->stock_quantity -= $item['quantity'];
    //                     $product->save();
    //                 }

    //                 StockMovement::create([
    //                     'product_id'   => $item['product_id'],
    //                     'user_id'      => $data['user_id'] ?? null,
    //                     'type'         => 'out',
    //                     'quantity'     => $item['quantity'],
    //                     'reference_no' => $data['order_number'],
    //                     'note'         => 'Sale via POS Order',
    //                 ]);
    //             }
    //         }

    //         $isPaidNow = !$isUnpaidOrder;
    //         if ($isPaidNow || isset($data['amount_paid'])) {
    //             Payment::create([
    //                 'order_id'       => $order->id,
    //                 'payment_method' => $data['payment_method'] ?? ($isHoldOrder ? 'HOLD' : 'cash'),
    //                 'amount'         => $data['amount_paid'] ?? 0,
    //                 'change_amount'  => $data['change_amount'] ?? 0,
    //                 'status'         => $isPaidNow ? 'success' : 'pending',
    //             ]);
    //         }

    //         // Update តួលេខលក់ទៅលើវេនបញ្ជីដែលកំពុងបើក (បើ order ត្រូវបានទូទាត់រួច)
    //         if ($activeShift && $isPaidNow) {
    //             $amt    = (float) ($data['total_amount'] ?? 0);
    //             $method = strtolower((string) ($data['payment_method'] ?? 'cash'));

    //             $cashAdd = 0.0;
    //             $khqrAdd = 0.0;
    //             $cardAdd = 0.0;

    //             if (str_contains($method, 'khqr') || str_contains($method, 'bakong') || str_contains($method, 'qr')) {
    //                 $khqrAdd = $amt;
    //             } elseif (str_contains($method, 'card') || str_contains($method, 'bank') || str_contains($method, 'transfer')) {
    //                 $cardAdd = $amt;
    //             } else {
    //                 $cashAdd = $amt;
    //             }

    //             $newTotalSales = round((float) $activeShift->total_sales + $amt, 2);
    //             $newCashSales  = round((float) $activeShift->cash_sales + $cashAdd, 2);
    //             $newKhqrSales  = round((float) $activeShift->khqr_sales + $khqrAdd, 2);
    //             $newCardSales  = round((float) $activeShift->card_sales + $cardAdd, 2);
    //             $newOrdersCnt  = (int) $activeShift->orders_count + 1;
    //             $newExpected   = round((float) $activeShift->opening_cash + $newCashSales, 2);

    //             $activeShift->update([
    //                 'total_sales'   => $newTotalSales,
    //                 'cash_sales'    => $newCashSales,
    //                 'khqr_sales'    => $newKhqrSales,
    //                 'card_sales'    => $newCardSales,
    //                 'orders_count'  => $newOrdersCnt,
    //                 'expected_cash' => $newExpected,
    //             ]);
    //         }

    //         $orderLoaded = $order->load(['details', 'payment', 'customer', 'delivery']);
    //         if ($orderType === 'delivery') {
    //             $delivery = $orderLoaded->delivery;
    //             if ($delivery) {
    //                 $this->sendDeliveryAlertToTelegram($orderLoaded, $delivery);
    //             }
    //         } else {
    //             $this->sendInvoiceToTelegram($orderLoaded, $invoice);
    //         }

    //         return $orderLoaded;
    //     });
    // }

    // public function processOrder(array $data)
    // {
    //     return DB::transaction(function () use ($data) {

    //         $customer = null;
    //         if (!empty($data['customer_id'])) {
    //             $customer = Customer::find($data['customer_id']);
    //         }

    //         if (!$customer) {
    //             $customer = Customer::updateOrCreate(
    //                 [
    //                     'phone' => $data['customer_phone'] ?? '000000000',
    //                 ],
    //                 [
    //                     'name'    => $data['customer_name'] ?? 'Guest',
    //                     'email'   => $data['customer_email'] ?? ('guest_' . time() . '@example.com'),
    //                     'address' => $data['customer_address'] ?? null,
    //                     'points'  => $data['customer_point'] ?? 1,
    //                 ]
    //             );
    //         }

    //         // រកវេនបញ្ជី (CashShift) ដែលកំពុងបើករបស់ user_id បច្ចុប្បន្ន
    //         $activeShift = null;
    //         if (Schema::hasTable('cash_shifts')) {
    //             $activeShift = CashShift::where('status', 'open')
    //                 ->when(!empty($data['user_id']), fn($q) => $q->where('user_id', $data['user_id']))
    //                 ->latest('id')
    //                 ->first();
    //         }

    //         // ការពារសម្រាប់ App (គ្មាន table) និង Web (មាន table_id ឬ table_name)
    //         $tableId   = !empty($data['table_id']) ? (int) $data['table_id'] : null;
    //         $tableName = !empty($data['table_name']) ? trim((string) $data['table_name']) : null;

    //         // បើផ្ញើមកតែ table_name ពី Web ហើយមិនមាន table_id ព្យាយាមស្វែងរកក្នុង tables (បើមាន table នេះ)
    //         if (!$tableId && $tableName && Schema::hasTable('tables')) {
    //             $foundTable = Table::where('name', $tableName)->first();
    //             if ($foundTable) {
    //                 $tableId = $foundTable->id;
    //             }
    //         }

    //         $orderType     = $data['order_type'] ?? 'dine_in';
    //         $paymentMethod = strtolower((string) ($data['payment_method'] ?? 'cash'));
    //         $isOnlinePay = str_contains($paymentMethod, 'aba')
    //             || str_contains($paymentMethod, 'wing')
    //             || str_contains($paymentMethod, 'khqr')
    //             || str_contains($paymentMethod, 'bakong')
    //             || str_contains($paymentMethod, 'qr')
    //             || str_contains($paymentMethod, 'payway');

    //         $isHoldOrder   = in_array($orderType, ['pos_hold', 'hold'], true);
    //         $isUnpaidOrder = $isHoldOrder || ($orderType === 'delivery') || $isOnlinePay;

    //         $orderStatus   = $isHoldOrder
    //             ? 'hold'
    //             : (($orderType === 'delivery' || $isOnlinePay) ? 'pending' : 'completed');
    //         $invoiceStatus = $isUnpaidOrder ? 'unpaid' : 'paid';

    //         $orderPayload = [
    //             'order_number'    => $data['order_number'],
    //             'customer_id'     => $customer->id ?? null,
    //             'user_id'         => $data['user_id'] ?? null,
    //             'subtotal'        => $data['subtotal'],
    //             'discount_amount' => $data['discount_amount'] ?? 0.00,
    //             'tax_amount'      => $data['tax_amount'] ?? 0.00,
    //             'total_amount'    => $data['total_amount'],
    //             'order_type'      => $orderType,
    //             'status'          => $orderStatus,
    //         ];

    //         if ($activeShift && Schema::hasColumn('orders', 'shift_id') && !$isUnpaidOrder) {
    //             $orderPayload['shift_id'] = $activeShift->id;
    //         }

    //         // ដាក់ table_id / table_name តែពេល orders table មាន column ទាំងនោះ
    //         if (Schema::hasColumn('orders', 'table_id')) {
    //             $orderPayload['table_id'] = $tableId;
    //         }
    //         if (Schema::hasColumn('orders', 'table_name')) {
    //             $orderPayload['table_name'] = $tableName;
    //         }

    //         $order = Order::create($orderPayload);

    //         // បើមានតុពិតប្រាកដ (ពី Web / Telegram Mini App) Update ស្ថានភាពតុ
    //         if ($tableId && Schema::hasTable('tables') && Schema::hasColumn('tables', 'status')) {
    //             $tableModel = Table::find($tableId);
    //             if ($tableModel) {
    //                 $tableModel->status = (in_array($orderType, ['dine_in', 'pos_hold', 'hold'], true) && $orderStatus !== 'completed')
    //                     ? 'occupied'
    //                     : 'available';
    //                 $tableModel->save();
    //             }
    //         }

    //         if ($orderType === 'delivery') {
    //             $deliveryFee     = $data['delivery_fee'] ?? $data['amount'] ?? 0.00;
    //             $deliveryPartner = $data['delivery_partner'] ?? $data['note'] ?? 'Grab Express';

    //             Delivery::create([
    //                 'order_id'         => $order->id,
    //                 'pickup_address'   => $data['pickup_address'] ?? 'Store Address',
    //                 'delivery_address' => $data['delivery_address'] ?? $customer->address,
    //                 'delivery_fee'     => $deliveryFee,
    //                 'delivery_partner' => $deliveryPartner,
    //                 'receiver_name'    => $data['receiver_name'] ?? $customer->name,
    //                 'receiver_phone'   => $data['receiver_phone'] ?? $customer->phone,
    //                 'note'             => $data['note'] ?? null,
    //                 'store_lat'        => $data['store_lat'] ?? 11.5564,
    //                 'store_lng'        => $data['store_lng'] ?? 104.9282,
    //                 'customer_lat'     => $data['customer_lat'] ?? 11.5650,
    //                 'customer_lng'     => $data['customer_lng'] ?? 104.9150,
    //                 'status'           => 'pending',
    //             ]);
    //         }

    //         $invoicePayload = [
    //             'order_id'       => $order->id,
    //             'invoice_number' => 'INV-' . $data['order_number'],
    //             'user_id'        => $data['user_id'] ?? null,
    //             'subtotal'       => $data['subtotal'],
    //             'tax'            => $data['tax_amount'] ?? 0.00,
    //             'discount'       => $data['discount_amount'] ?? 0.00,
    //             'grand_total'    => $data['total_amount'],
    //             'payment_method' => $data['payment_method'] ?? ($isHoldOrder ? 'HOLD' : 'cash'),
    //             'status'         => $invoiceStatus,
    //         ];

    //         if ($activeShift && Schema::hasColumn('invoices', 'shift_id') && !$isUnpaidOrder) {
    //             $invoicePayload['shift_id'] = $activeShift->id;
    //         }

    //         $invoice = Invoice::create($invoicePayload);

    //         foreach ($data['items'] as $item) {
    //             OrderDetail::create([
    //                 'order_id'     => $order->id,
    //                 'product_id'   => $item['product_id'],
    //                 'product_name' => $item['product_name'] ?? (Product::find($item['product_id'])->name ?? 'Unknown'),
    //                 'unit_price'   => $item['unit_price'],
    //                 'quantity'     => $item['quantity'],
    //                 'total_price'  => $item['total_price'],
    //             ]);

    //             InvoiceItem::create([
    //                 'invoice_id'  => $invoice->id,
    //                 'product_id'  => $item['product_id'],
    //                 'quantity'    => $item['quantity'],
    //                 'unit_price'  => $item['unit_price'],
    //                 'total_price' => $item['total_price'],
    //             ]);

    //             // កាត់ស្តុកតែពេលមិនមែនជា Hold Order (ចាំ Admin គិតលុយនៅ POS សឹមកាត់ស្តុក)
    //             if (!$isHoldOrder) {
    //                 $product = Product::find($item['product_id']);
    //                 if ($product) {
    //                     $product->stock_quantity -= $item['quantity'];
    //                     $product->save();
    //                 }

    //                 StockMovement::create([
    //                     'product_id'   => $item['product_id'],
    //                     'user_id'      => $data['user_id'] ?? null,
    //                     'type'         => 'out',
    //                     'quantity'     => $item['quantity'],
    //                     'reference_no' => $data['order_number'],
    //                     'note'         => 'Sale via POS Order',
    //                 ]);
    //             }
    //         }

    //         $isPaidNow = !$isUnpaidOrder;
    //         if ($isPaidNow || $isOnlinePay || isset($data['amount_paid'])) {
    //             $methodName = $data['payment_method'] ?? ($isHoldOrder ? 'HOLD' : 'cash');
    //             $txId       = $data['tran_id']
    //                 ?? $data['transaction_id']
    //                 ?? ($isPaidNow && strtolower((string) $methodName) === 'cash'
    //                     ? 'CASH-' . $order->id . '-' . now()->format('YmdHis')
    //                     : null);

    //             Payment::create([
    //                 'order_id'       => $order->id,
    //                 'transaction_id' => $txId,
    //                 'bank_ref'       => $data['bank_ref'] ?? null,
    //                 'payment_method' => $methodName,
    //                 'amount'         => $data['amount_paid'] ?? ($isOnlinePay ? $data['total_amount'] : 0),
    //                 'currency'       => $data['currency'] ?? 'USD',
    //                 'change_amount'  => $data['change_amount'] ?? 0,
    //                 'status'         => $isPaidNow ? 'success' : 'pending',
    //                 'paid_at'        => $isPaidNow ? now() : null,
    //             ]);
    //         }

    //         // Update តួលេខលក់ទៅលើវេនបញ្ជីដែលកំពុងបើក (បើ order ត្រូវបានទូទាត់រួច)
    //         if ($activeShift && $isPaidNow) {
    //             $amt    = (float) ($data['total_amount'] ?? 0);
    //             $method = $paymentMethod;

    //             $cashAdd = 0.0;
    //             $khqrAdd = 0.0;
    //             $cardAdd = 0.0;

    //             if (str_contains($method, 'khqr') || str_contains($method, 'bakong') || str_contains($method, 'qr')) {
    //                 $khqrAdd = $amt;
    //             } elseif (str_contains($method, 'card') || str_contains($method, 'bank') || str_contains($method, 'transfer')) {
    //                 $cardAdd = $amt;
    //             } else {
    //                 $cashAdd = $amt;
    //             }

    //             $newTotalSales = round((float) $activeShift->total_sales + $amt, 2);
    //             $newCashSales  = round((float) $activeShift->cash_sales + $cashAdd, 2);
    //             $newKhqrSales  = round((float) $activeShift->khqr_sales + $khqrAdd, 2);
    //             $newCardSales  = round((float) $activeShift->card_sales + $cardAdd, 2);
    //             $newOrdersCnt  = (int) $activeShift->orders_count + 1;
    //             $newExpected   = round((float) $activeShift->opening_cash + $newCashSales, 2);

    //             $activeShift->update([
    //                 'total_sales'   => $newTotalSales,
    //                 'cash_sales'    => $newCashSales,
    //                 'khqr_sales'    => $newKhqrSales,
    //                 'card_sales'    => $newCardSales,
    //                 'orders_count'  => $newOrdersCnt,
    //                 'expected_cash' => $newExpected,
    //             ]);
    //         }

    //         $orderLoaded = $order->load(['details', 'payment', 'customer', 'delivery']);
    //         if ($orderType === 'delivery') {
    //             $delivery = $orderLoaded->delivery;
    //             if ($delivery) {
    //                 $this->sendDeliveryAlertToTelegram($orderLoaded, $delivery);
    //             }
    //         } elseif ($isPaidNow) {
    //             $this->sendInvoiceToTelegram($orderLoaded, $invoice);
    //         }

    //         return $orderLoaded;
    //     });
    // }

    public function processOrder(array $data)
    {
        return DB::transaction(function () use ($data) {
            $customer    = $this->resolveCustomer($data);
            $activeShift = $this->resolveActiveShift($data);
            $tableId     = $this->resolveTableId($data);
            $state       = $this->buildOrderState($data);

            $order = $this->createOrderRecord($data, $customer, $activeShift, $tableId, $state);
            $this->updateTableStatus($data, $tableId, $state);
            $this->createDeliveryIfNeeded($data, $order, $customer);

            $invoice = $this->createInvoiceRecord($data, $order, $activeShift, $state);
            $this->syncOrderItemsAndStock($data, $order, $invoice, $state);
            $this->createPaymentRecord($data, $order, $state);
            $this->updateShiftSales($data, $activeShift, $state);

            $orderLoaded = $order->load(['details', 'payment', 'customer', 'delivery']);
            $this->dispatchOrderNotifications($orderLoaded, $invoice, $state);

            return $orderLoaded;
        });
    }

    private function resolveCustomer(array $data): Customer
    {
        if (!empty($data['customer_id'])) {
            $customer = Customer::find($data['customer_id']);
            if ($customer) {
                return $customer;
            }
        }

        return Customer::updateOrCreate(
            ['phone' => $data['customer_phone'] ?? '000000000'],
            [
                'name'    => $data['customer_name'] ?? 'Guest',
                'email'   => $data['customer_email'] ?? ('guest_' . time() . '@example.com'),
                'address' => $data['customer_address'] ?? null,
                'points'  => $data['customer_point'] ?? 1,
            ]
        );
    }

    private function resolveActiveShift(array $data): ?CashShift
    {
        if (!Schema::hasTable('cash_shifts')) {
            return null;
        }

        return CashShift::where('status', 'open')
            ->when(!empty($data['user_id']), fn($q) => $q->where('user_id', $data['user_id']))
            ->latest('id')
            ->first();
    }

    private function resolveTableId(array $data): ?int
    {
        $tableId   = !empty($data['table_id']) ? (int) $data['table_id'] : null;
        $tableName = !empty($data['table_name']) ? trim((string) $data['table_name']) : null;

        if (!$tableId && $tableName && Schema::hasTable('tables')) {
            $foundTable = Table::where('name', $tableName)->first();
            if ($foundTable) {
                $tableId = (int) $foundTable->id;
            }
        }

        return $tableId;
    }

    private function buildOrderState(array $data): array
    {
        $orderType     = $data['order_type'] ?? 'dine_in';
        $paymentMethod = strtolower((string) ($data['payment_method'] ?? 'cash'));

        $isOnlinePay = str_contains($paymentMethod, 'aba')
            || str_contains($paymentMethod, 'wing')
            || str_contains($paymentMethod, 'khqr')
            || str_contains($paymentMethod, 'bakong')
            || str_contains($paymentMethod, 'qr')
            || str_contains($paymentMethod, 'payway');

        // ឆែកថា Frontend បានបញ្ជាក់ការបង់ប្រាក់តាម Bakong/QR រួចហើយឬនៅ
        $isAlreadyPaid = (($data['status'] ?? null) === 'completed')
            || (!empty($data['transaction_id']) && !empty($data['bank_ref']));

        $isHoldOrder   = in_array($orderType, ['pos_hold', 'hold'], true);
        $isUnpaidOrder = !$isAlreadyPaid && ($isHoldOrder || ($orderType === 'delivery') || $isOnlinePay);

        $orderStatus = $isHoldOrder
            ? 'hold'
            : ($isAlreadyPaid
                ? 'completed'
                : (($orderType === 'delivery' || $isOnlinePay) ? 'pending' : 'completed'));

        return [
            'order_type'     => $orderType,
            'payment_method' => $paymentMethod,
            'is_online_pay'  => $isOnlinePay,
            'is_hold_order'  => $isHoldOrder,
            'is_unpaid'      => $isUnpaidOrder,
            'is_paid_now'    => !$isUnpaidOrder,
            'order_status'   => $orderStatus,
            'invoice_status' => $isUnpaidOrder ? 'unpaid' : 'paid',
        ];
    }

    private function createOrderRecord(
        array $data,
        Customer $customer,
        ?CashShift $activeShift,
        ?int $tableId,
        array $state
    ): Order {
        $tableName = !empty($data['table_name']) ? trim((string) $data['table_name']) : null;

        $payload = [
            'order_number'    => $data['order_number'],
            'customer_id'     => $customer->id,
            'user_id'         => $data['user_id'] ?? null,
            'subtotal'        => $data['subtotal'],
            'discount_amount' => $data['discount_amount'] ?? 0.00,
            'tax_amount'      => $data['tax_amount'] ?? 0.00,
            'total_amount'    => $data['total_amount'],
            'order_type'      => $state['order_type'],
            'status'          => $state['order_status'],
        ];

        if ($activeShift && Schema::hasColumn('orders', 'shift_id') && !$state['is_unpaid']) {
            $payload['shift_id'] = $activeShift->id;
        }
        if (Schema::hasColumn('orders', 'table_id')) {
            $payload['table_id'] = $tableId;
        }
        if (Schema::hasColumn('orders', 'table_name')) {
            $payload['table_name'] = $tableName;
        }

        return Order::create($payload);
    }

    private function updateTableStatus(array $data, ?int $tableId, array $state): void
    {
        if (!$tableId || !Schema::hasTable('tables') || !Schema::hasColumn('tables', 'status')) {
            return;
        }

        $tableModel = Table::find($tableId);
        if (!$tableModel) {
            return;
        }

        $orderType = $state['order_type'];
        $tableModel->status = (in_array($orderType, ['dine_in', 'pos_hold', 'hold'], true) && $state['order_status'] !== 'completed')
            ? 'occupied'
            : 'available';
        $tableModel->save();
    }

    private function createDeliveryIfNeeded(array $data, Order $order, Customer $customer): void
    {
        if (($data['order_type'] ?? 'dine_in') !== 'delivery') {
            return;
        }

        Delivery::create([
            'order_id'         => $order->id,
            'pickup_address'   => $data['pickup_address'] ?? 'Store Address',
            'delivery_address' => $data['delivery_address'] ?? $customer->address,
            'delivery_fee'     => $data['delivery_fee'] ?? $data['amount'] ?? 0.00,
            'delivery_partner' => $data['delivery_partner'] ?? $data['note'] ?? 'Grab Express',
            'receiver_name'    => $data['receiver_name'] ?? $customer->name,
            'receiver_phone'   => $data['receiver_phone'] ?? $customer->phone,
            'note'             => $data['note'] ?? null,
            'store_lat'        => $data['store_lat'] ?? 11.5564,
            'store_lng'        => $data['store_lng'] ?? 104.9282,
            'customer_lat'     => $data['customer_lat'] ?? 11.5650,
            'customer_lng'     => $data['customer_lng'] ?? 104.9150,
            'status'           => 'pending',
        ]);
    }

    private function createInvoiceRecord(array $data, Order $order, ?CashShift $activeShift, array $state): Invoice
    {
        $payload = [
            'order_id'       => $order->id,
            'invoice_number' => 'INV-' . $data['order_number'],
            'user_id'        => $data['user_id'] ?? null,
            'subtotal'       => $data['subtotal'],
            'tax'            => $data['tax_amount'] ?? 0.00,
            'discount'       => $data['discount_amount'] ?? 0.00,
            'grand_total'    => $data['total_amount'],
            'payment_method' => $data['payment_method'] ?? ($state['is_hold_order'] ? 'HOLD' : 'cash'),
            'status'         => $state['invoice_status'],
        ];

        if ($activeShift && Schema::hasColumn('invoices', 'shift_id') && !$state['is_unpaid']) {
            $payload['shift_id'] = $activeShift->id;
        }

        return Invoice::create($payload);
    }

    private function syncOrderItemsAndStock(array $data, Order $order, Invoice $invoice, array $state): void
    {
        $isHoldOrder = $state['is_hold_order'];

        foreach ($data['items'] as $item) {
            $product = Product::find($item['product_id']);

            OrderDetail::create([
                'order_id'     => $order->id,
                'product_id'   => $item['product_id'],
                'product_name' => $item['product_name'] ?? ($product->name ?? 'Unknown'),
                'unit_price'   => $item['unit_price'],
                'quantity'     => $item['quantity'],
                'total_price'  => $item['total_price'],
            ]);

            InvoiceItem::create([
                'invoice_id'  => $invoice->id,
                'product_id'  => $item['product_id'],
                'quantity'    => $item['quantity'],
                'unit_price'  => $item['unit_price'],
                'total_price' => $item['total_price'],
            ]);

            if (!$isHoldOrder) {
                if ($product) {
                    $product->stock_quantity -= $item['quantity'];
                    $product->save();
                }

                StockMovement::create([
                    'product_id'   => $item['product_id'],
                    'user_id'      => $data['user_id'] ?? null,
                    'type'         => 'out',
                    'quantity'     => $item['quantity'],
                    'reference_no' => $data['order_number'],
                    'note'         => 'Sale via POS Order',
                ]);
            }
        }
    }

    private function createPaymentRecord(array $data, Order $order, array $state): void
    {
        $isPaidNow   = $state['is_paid_now'];
        $isOnlinePay = $state['is_online_pay'];

        if (!$isPaidNow && !$isOnlinePay && !isset($data['amount_paid'])) {
            return;
        }

        $methodName = $data['payment_method'] ?? ($state['is_hold_order'] ? 'HOLD' : 'cash');
        $txId       = $data['tran_id']
            ?? $data['transaction_id']
            ?? ($isPaidNow && strtolower((string) $methodName) === 'cash'
                ? 'CASH-' . $order->id . '-' . now()->format('YmdHis')
                : null);

        Payment::create([
            'order_id'       => $order->id,
            'transaction_id' => $txId,
            'bank_ref'       => $data['bank_ref'] ?? null,
            'payment_method' => $methodName,
            'amount'         => $data['amount_paid'] ?? ($isOnlinePay ? $data['total_amount'] : 0),
            'currency'       => $data['currency'] ?? 'USD',
            'change_amount'  => $data['change_amount'] ?? 0,
            'status'         => $isPaidNow ? 'success' : 'pending',
            'paid_at'        => $isPaidNow ? now() : null,
        ]);
    }

    private function updateShiftSales(array $data, ?CashShift $activeShift, array $state): void
    {
        if (!$activeShift || !$state['is_paid_now']) {
            return;
        }

        $amt    = (float) ($data['total_amount'] ?? 0);
        $method = $state['payment_method'];

        $cashAdd = 0.0;
        $khqrAdd = 0.0;
        $cardAdd = 0.0;

        if (str_contains($method, 'khqr') || str_contains($method, 'bakong') || str_contains($method, 'qr')) {
            $khqrAdd = $amt;
        } elseif (str_contains($method, 'card') || str_contains($method, 'bank') || str_contains($method, 'transfer')) {
            $cardAdd = $amt;
        } else {
            $cashAdd = $amt;
        }

        $newCashSales = round((float) $activeShift->cash_sales + $cashAdd, 2);

        $activeShift->update([
            'total_sales'   => round((float) $activeShift->total_sales + $amt, 2),
            'cash_sales'    => $newCashSales,
            'khqr_sales'    => round((float) $activeShift->khqr_sales + $khqrAdd, 2),
            'card_sales'    => round((float) $activeShift->card_sales + $cardAdd, 2),
            'orders_count'  => (int) $activeShift->orders_count + 1,
            'expected_cash' => round((float) $activeShift->opening_cash + $newCashSales, 2),
        ]);
    }

    private function dispatchOrderNotifications(Order $orderLoaded, Invoice $invoice, array $state): void
    {
        if ($state['order_type'] === 'delivery') {
            if ($orderLoaded->delivery) {
                $this->sendDeliveryAlertToTelegram($orderLoaded, $orderLoaded->delivery);
            }
            return;
        }

        if ($state['is_paid_now']) {
            $this->sendInvoiceToTelegram($orderLoaded, $invoice);
        }
    }





    protected function sendDeliveryAlertToTelegram($order, $delivery)
    {
        $token = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if (!$token || !$chatId) {
            Log::warning("Telegram Token or Chat ID is missing.");
            return;
        }

        $cashierName  = $order->user->name ?? 'System Admin';
        $receiverName = $delivery->receiver_name ?? 'N/A';
        $receiverPhone = $delivery->receiver_phone ?? 'N/A';
        $deliveryAddress = $delivery->delivery_address ?? 'N/A';
        $deliveryPartner = $delivery->delivery_partner ?? 'Grab Express';
        $deliveryFee  = $delivery->delivery_fee ?? 0.00;
        $note         = $delivery->note ?? 'គ្មាន';
        $timeNow      = \Carbon\Carbon::now('Asia/Phnom_Penh')->format('d/m/Y | H:i:s');

        $message  = "🛵 <b>Khmer Store - ការបញ្ជាទិញដឹកជញ្ជូនថ្មី</b>\n";
        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "📦 <b>បញ្ជាទិញ :</b> <code>{$order->order_number}</code>\n";
        $message .= "👤 <b>អ្នកទទួល :</b> {$receiverName} ({$receiverPhone})\n";
        $message .= "📍 <b>អាសយដ្ឋាន :</b> {$deliveryAddress}\n";
        $message .= "🛵 <b>សេវាដឹក :</b> <code>{$deliveryPartner}</code>\n";
        $message .= "💵 <b>ថ្លៃដឹកជញ្ជូន :</b> \${$deliveryFee}\n";
        $message .= "👨‍💻 <b>អ្នកបង្កើត :</b> {$cashierName}\n";
        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "🛒 <b>បរិយាយទំនិញ :</b>\n";

        foreach ($order->details as $index => $item) {
            $no = $index + 1;
            $qty = floatval($item->quantity);

            $message .= "<b>{$no}. {$item->product_name}</b>\n";
            $message .= "   └ <i>{$qty}</i> x \${$item->unit_price} = <b>\${$item->total_price}</b>\n";
        }

        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "💰 <b>ទឹកប្រាក់សរុប (Grand Total):</b> \${$order->total_amount}\n";
        $message .= "📝 <b>ចំណាំ (Note):</b> {$note}\n";
        $message .= "⏳ <b>ស្ថានភាព :</b> <b>PENDING (រង់ចាំដឹកជញ្ជូន)</b>\n";
        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "🕒 <i>កាលបរិច្ឆេទ : {$timeNow}</i>";

        try {
            $response = Http::withoutVerifying()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id'    => $chatId,
                    'text'       => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->failed()) {
                Log::error("Telegram Delivery API Error: " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error("Telegram Delivery Exception: " . $e->getMessage());
        }
    }

    public function showInvoice(int $orderId)
    {
        return $this->orderRepository->showInvoice($orderId);
    }


    protected function createOrUpdateCustomer(array $data)
    {
        return Customer::updateOrCreate(
            [
                'phone' => $data['customer_phone'] ?? '000000000'
            ],
            [
                'name'    => $data['customer_name'] ?? 'Guest',
                'email'   => $data['customer_email'] ?? ('guest_' . time() . '@example.com'),
                'address' => $data['customer_address'] ?? null,
            ]
        );
    }

    protected function prepareOrderData(array $data, int  $customerId)
    {
        return [
            'order_number'    => $data['order_number'],
            'customer_id'     => $customerId,
            'user_id'         => $data['user_id'],
            'subtotal'        => $data['subtotal'],
            'discount_amount' => $data['discount_amount'] ?? 0.00,
            'tax_amount'      => $data['tax_amount'] ?? 0.00,
            'total_amount'    => $data['total_amount'],
            'status'          => 'completed',
        ];
    }

    protected function createInvoice(array $data, $order)
    {
        return Invoice::create([
            'invoice_number' => 'INV-' . $order->order_number,
            'user_id'        => $order->user_id,
            'subtotal'       => $order->subtotal,
            'tax'            => $order->tax_amount ?? 0.00,
            'discount'       => $order->discount_amount ?? 0.00,
            'grand_total'    => $order->total_amount,
            'payment_method' => $data['payment_method'],
            'status'         => 'paid',
        ]);
    }

    protected function updateStockAndMovement(array $item, int $userId, int $orderNumber)
    {
        $product = Product::findOrFail($item['product_id']);

        if ($product->stock_quantity < $item['quantity']) {
            throw new Exception("ផលិតផល {$product->name} មិនគ្រប់គ្រាន់ក្នុងស្តុកទេ។");
        }

        $product->decrement('stock_quantity', $item['quantity']);

        StockMovement::create([
            'product_id'   => $product->id,
            'user_id'      => $userId,
            'type'         => 'out',
            'quantity'     => $item['quantity'],
            'reference_no' => $orderNumber,
            'note'         => 'Sale via POS Order',
        ]);
    }



    protected function sendInvoiceToTelegram($order, $invoice)
    {
        $token = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        if (!$token || !$chatId) {
            Log::warning("Telegram Token or Chat ID is missing.");
            return;
        }

        $cashierName  = $order->user->name ?? 'System Admin';
        $amountPaid   = $order->payment->amount ?? 0.00;
        $changeAmount = $order->payment->change_amount ?? 0.00;
        $customerName = $order->customer->name ?? 'Guest';
        $customerPhone = $order->customer->phone ?? 'N/A';
        $paymentMethod = strtoupper($invoice->payment_method);
        $timeNow = \Carbon\Carbon::now('Asia/Phnom_Penh')->format('d/m/Y | H:i:s');


        $message  = "🏢 <b>Khmer Store - វិក្កយបត្រថ្មី</b>\n";
        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "📄 <b>វិក្កយបត្រ :</b> <code>{$invoice->invoice_number}</code>\n";
        $message .= "🛒 <b>បញ្ជាទិញ :</b> <code>{$order->order_number}</code>\n";
        $message .= "👤 <b>អតិថិជន :</b> {$customerName} ({$customerPhone})\n";
        $message .= " Cashier <b>អ្នកគិតលុយ :</b> {$cashierName}\n";
        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "📦 <b>បរិយាយទំនិញ :</b>\n";

        foreach ($order->details as $index => $item) {
            $no = $index + 1;
            $message .= "<b>{$no}. {$item->product_name}</b>\n";
            $message .= "    └ <i>{$item->quantity}</i> x \${$item->unit_price} = <b>\${$item->total_price}</b>\n";
        }

        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "💰 <b>សរុបទឹកប្រាក់ :</b> \${$invoice->grand_total}\n";
        $message .= "💵 <b>ប្រាក់បានទទួល :</b> \${$amountPaid}\n";
        if ($changeAmount > 0) {
            $message .= "🪙 <b>ប្រាក់អាប់ជូន :</b> \${$changeAmount}\n";
        }
        $message .= "💳 <b>ទូទាត់តាម :</b> <code>{$paymentMethod}</code>\n";
        $message .= "✅ <b>ស្ថានភាព :</b> <b>PAID (បានបង់ប្រាក់)</b>\n";
        $message .= "━━━━━━━━━━━━━━━━━━━\n";
        $message .= "🕒 <i>កាលបរិច្ឆេទ : {$timeNow}</i>";

        try {
            $response = Http::withoutVerifying()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id'    => $chatId,
                    'text'       => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->failed()) {
                Log::error("Telegram API Error: " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error("Telegram Exception: " . $e->getMessage());
        }
    }

    public function fetchDeliveryOrders()
    {
        return $this->orderRepository->getDeliveryOrders();
    }

    public function updateDeliveryStatusProcess(int $id, string $status)
    {
        $delivery = $this->orderRepository->findById($id);

        if (!$delivery) {
            return [
                'success' => false,
                'message' => 'រកមិនឃើញទិន្នន័យការដឹកជញ្ជូន (Delivery) នេះទេ។',
                'status' => 404
            ];
        }

        $delivery = $this->orderRepository->updateStatus($delivery, $status);

        if ($status === 'completed') {
            $order = $this->orderRepository->findOrderById($delivery->order_id);
            if ($order) {
                $this->orderRepository->updateOrderStatus($order, 'completed');
            }
        }

        return [
            'success' => true,
            'message' => 'Delivery status updated successfully.',
            'data' => $delivery,
            'status' => 200
        ];
    }


    // public function updateDeliveryStatusProcess(int $id, string $status)
    // {
    //     $delivery = $this->orderRepository->findById($id);

    //     if (!$delivery) {
    //         return [
    //             'success' => false,
    //             'message' => 'រកមិនឃើញទិន្នន័យការដឹកជញ្ជូន (Delivery) នេះទេ។',
    //             'status'  => 404,
    //         ];
    //     }

    //     $prevDeliveryStatus = strtolower((string) $delivery->status);
    //     $newStatus          = strtolower(trim($status));

    //     return DB::transaction(function () use ($delivery, $status, $newStatus, $prevDeliveryStatus) {
    //         $delivery = $this->orderRepository->updateStatus($delivery, $status);

    //         $order = $this->orderRepository->findOrderById($delivery->order_id);

    //         if ($order && Schema::hasTable('cash_shifts')) {
    //             $prevOrderStatus = strtolower((string) $order->status);

    //             // 1) ប្តូរទៅ 'completed' -> បូកចូលវេនបញ្ជី
    //             if ($newStatus === 'completed') {
    //                 $this->orderRepository->updateOrderStatus($order, 'completed');

    //                 $wasAlreadyCompleted = ($prevDeliveryStatus === 'completed' || $prevOrderStatus === 'completed');
    //                 if (!$wasAlreadyCompleted) {
    //                     $this->applyOrderToShift($order, $delivery, +1);
    //                 }
    //             }

    //             // 2) ប្តូរពី 'completed' ទៅ 'cancelled' -> ដកចេញពីវេនបញ្ជី
    //             if (in_array($newStatus, ['cancelled', 'canceled'], true)) {
    //                 $this->orderRepository->updateOrderStatus($order, 'cancelled');

    //                 $wasCompleted = ($prevDeliveryStatus === 'completed' || $prevOrderStatus === 'completed');
    //                 if ($wasCompleted) {
    //                     $this->applyOrderToShift($order, $delivery, -1);
    //                 }
    //             }
    //         } elseif ($order) {
    //             if ($newStatus === 'completed') {
    //                 $this->orderRepository->updateOrderStatus($order, 'completed');
    //             } elseif (in_array($newStatus, ['cancelled', 'canceled'], true)) {
    //                 $this->orderRepository->updateOrderStatus($order, 'cancelled');
    //             }
    //         }

    //         return [
    //             'success' => true,
    //             'message' => 'Delivery status updated successfully.',
    //             'data'    => $delivery,
    //             'status'  => 200,
    //         ];
    //     });
    // }

    // private function applyOrderToShift($order, $delivery, int $direction): void
    // {
    //     $shift = null;

    //     // ព្យាយាមរកវេនតាម shift_id របស់ order ជាមុន (បើមាន)
    //     if (Schema::hasColumn('orders', 'shift_id') && !empty($order->shift_id)) {
    //         $shift = CashShift::find($order->shift_id);
    //     }

    //     // បើគ្មាន យកវេន 'open' របស់ user_id នោះ ឬយកវេន 'open' ចុងក្រោយគេ
    //     if (!$shift) {
    //         $shift = CashShift::where('status', 'open')
    //             ->when(!empty($order->user_id), fn($q) => $q->where('user_id', $order->user_id))
    //             ->latest('id')
    //             ->first()
    //             ?? CashShift::where('status', 'open')->latest('id')->first();
    //     }

    //     if (!$shift) {
    //         return;
    //     }

    //     $amt = (float) ($order->total_amount ?? $order->total ?? 0);
    //     if ($amt <= 0 && $delivery && isset($delivery->delivery_fee)) {
    //         $amt = (float) $delivery->delivery_fee;
    //     }

    //     $method = 'cash';
    //     if (Schema::hasTable('payments')) {
    //         $payment = DB::table('payments')
    //             ->where('order_id', $order->id)
    //             ->latest('id')
    //             ->first();
    //         if ($payment && !empty($payment->payment_method)) {
    //             $method = strtolower((string) $payment->payment_method);
    //         }
    //     } elseif (Schema::hasTable('invoices')) {
    //         $invoice = DB::table('invoices')
    //             ->where('order_id', $order->id)
    //             ->latest('id')
    //             ->first();
    //         if ($invoice && !empty($invoice->payment_method)) {
    //             $method = strtolower((string) $invoice->payment_method);
    //         }
    //     }

    //     $cashDelta = 0.0;
    //     $khqrDelta = 0.0;
    //     $cardDelta = 0.0;

    //     if (str_contains($method, 'khqr') || str_contains($method, 'bakong') || str_contains($method, 'qr')) {
    //         $khqrDelta = $amt * $direction;
    //     } elseif (str_contains($method, 'card') || str_contains($method, 'bank') || str_contains($method, 'transfer')) {
    //         $cardDelta = $amt * $direction;
    //     } else {
    //         $cashDelta = $amt * $direction;
    //     }

    //     $newTotalSales = max(0.0, round((float) $shift->total_sales + ($amt * $direction), 2));
    //     $newCashSales  = max(0.0, round((float) $shift->cash_sales + $cashDelta, 2));
    //     $newKhqrSales  = max(0.0, round((float) $shift->khqr_sales + $khqrDelta, 2));
    //     $newCardSales  = max(0.0, round((float) $shift->card_sales + $cardDelta, 2));
    //     $newOrdersCnt  = max(0, (int) $shift->orders_count + $direction);
    //     $newExpected   = max(0.0, round((float) $shift->opening_cash + $newCashSales, 2));

    //     $updateData = [
    //         'total_sales'   => $newTotalSales,
    //         'cash_sales'    => $newCashSales,
    //         'khqr_sales'    => $newKhqrSales,
    //         'card_sales'    => $newCardSales,
    //         'orders_count'  => $newOrdersCnt,
    //         'expected_cash' => $newExpected,
    //     ];

    //     if ($shift->closing_cash !== null && Schema::hasColumn('cash_shifts', 'difference')) {
    //         $updateData['difference'] = round((float) $shift->closing_cash - $newExpected, 2);
    //     }

    //     $shift->update($updateData);
    // }

    public function completeDeliveryProcess(int $id, array $validatedData)
    {
        $order = $this->orderRepository->findOrderById($id);

        if (!$order) {
            return [
                'success' => false,
                'message' => 'រកមិនឃើញ Order នេះទេ',
                'status' => 404
            ];
        }
        $this->orderRepository->updateOrderStatus($order, $validatedData['status']);

        $payment = $this->orderRepository->updateOrCreatePayment($order->id, [
            'payment_method' => $validatedData['payment_method'],
            'amount' => $validatedData['amount_paid'],
            'change_amount' => $validatedData['change_amount'],
            'status' => $validatedData['status'],
        ]);

        return [
            'success' => true,
            'message' => 'ការទូទាត់ប្រាក់ និងកត់ត្រាការដឹកជញ្ជូនបានជោគជ័យ',
            'order' => $order,
            'payment' => $payment,
            'status' => 200
        ];
    }

    public function cancelDelivery(int $deliveryId)
    {
        $delivery = $this->orderRepository->findById($deliveryId);

        if (!$delivery) {
            return [
                'success' => false,
                'message' => 'រកមិនឃើញទិន្នន័យ Delivery នេះទេ',
                'status' => 404
            ];
        }

        DB::beginTransaction();
        try {
            // 1. Update Delivery Status មកជា cancelled
            $this->orderRepository->updateDeliveryStatus($delivery, 'cancelled');

            $order = $this->orderRepository->findOrderByDelivery($delivery);

            if ($order) {
                $customerId = $order->customer_id;
                $orderId = $order->id;

                // 2. ដាក់ Order Status មកជា cancelled
                $this->orderRepository->updateOrderOnCancel($order);

                // 3. បុក Stock ផលិតផលទំនិញចូលវិញ
                $this->orderRepository->restoreStock($order);

                // 4. លុប Customer
                $this->orderRepository->deleteCustomer($customerId);

                // 5. Update Order details មកជា 0
                $this->orderRepository->updateOrderDetails($orderId);

                // 6. Update Payments
                $this->orderRepository->updatePayments($orderId);

                // 7. Update Invoices
                $this->orderRepository->updateInvoices($orderId);

                // 8. Update InvoiceItems
                $this->orderRepository->updateInvoiceItems($orderId);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'បានបោះបង់ការដឹកជញ្ជូន និងកែប្រែទិន្នន័យ Order មកជា cancelled ជោគជ័យ',
                'status' => 200
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'មានបញ្ហា៖ ' . $e->getMessage(),
                'status' => 500
            ];
        }
    }
}
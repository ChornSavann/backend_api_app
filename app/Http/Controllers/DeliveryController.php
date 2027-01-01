<?php


namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeliveryController extends Controller
{

    // public function index(Request $request)
    // {
    //     $query = Delivery::with(['order', 'order.customer'])
    //         ->orderBy('created_at', 'desc');
    //     if ($request->filled('status') && $request->status !== 'all') {
    //         $query->where('status', $request->status);
    //     }
    //     if ($request->filled('search')) {
    //         $q = trim($request->search);
    //         $query->where(function ($sub) use ($q) {
    //             $sub->where('receiver_name', 'like', "%{$q}%")
    //                 ->orWhere('receiver_phone', 'like', "%{$q}%")
    //                 ->orWhere('delivery_address', 'like', "%{$q}%")
    //                 ->orWhere('delivery_partner', 'like', "%{$q}%")
    //                 ->orWhereHas('order', function ($oq) use ($q) {
    //                     $oq->where('order_number', 'like', "%{$q}%");
    //                 });
    //         });
    //     }

    //     $deliveries = $query->get();

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'ទាញយកបញ្ជីដឹកជញ្ជូនបានជោគជ័យ',
    //         'data' => $deliveries,
    //     ], 200);
    // }
    public function index(Request $request)
    {
        $query = Delivery::with(['order', 'order.customer'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('year') && $request->year !== 'all') {
            $query->whereYear('created_at', (int) $request->year);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $q = trim($request->search);
            $query->where(function ($sub) use ($q) {
                $sub->where('receiver_name', 'like', "%{$q}%")
                    ->orWhere('receiver_phone', 'like', "%{$q}%")
                    ->orWhere('delivery_address', 'like', "%{$q}%")
                    ->orWhere('delivery_partner', 'like', "%{$q}%")
                    ->orWhereHas('order', function ($oq) use ($q) {
                        $oq->where('order_number', 'like', "%{$q}%");
                    });
            });
        }

        $deliveries = $query->get();

        return response()->json([
            'status' => true,
            'message' => 'ទាញយកបញ្ជីដឹកជញ្ជូនបានជោគជ័យ',
            'data' => $deliveries,
        ], 200);
    }


    public function show(int $id)
    {
        $delivery = Delivery::with(['order', 'order.customer'])->find($id);

        if (!$delivery) {
            return response()->json([
                'status' => false,
                'message' => 'រកមិនឃើញទិន្នន័យដឹកជញ្ជូននេះទេ',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $delivery,
        ], 200);
    }


    public function updateStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    'pending',      // រង់ចាំ
                    'preparing',    // កំពុងរៀបចំ
                    'picked_up',    // អ្នកដឹកទទួលទំនិញរួច
                    'on_the_way',   // កំពុងដឹកជញ្ជូនតាមផ្លូវ
                    'delivered',    // ដឹកជញ្ជូនដល់ដៃអតិថិជនជោគជ័យ
                    'completed',    // បានបញ្ចប់
                    'cancelled',    // បានបោះបង់
                ]),
            ],
            'note' => ['nullable', 'string', 'max:500'],
            'delivery_partner' => ['nullable', 'string', 'max:255'],
        ]);

        $delivery = Delivery::find($id);

        if (!$delivery) {
            return response()->json([
                'status' => false,
                'message' => 'រកមិនឃើញទិន្នន័យដឹកជញ្ជូននេះទេ',
            ], 404);
        }

        return DB::transaction(function () use ($delivery, $validated) {
            $delivery->status = $validated['status'];

            if (array_key_exists('note', $validated) && $validated['note'] !== null) {
                $delivery->note = $validated['note'];
            }

            if (!empty($validated['delivery_partner'])) {
                $delivery->delivery_partner = $validated['delivery_partner'];
            }

            $delivery->save();
            if ($delivery->order_id) {
                $order = Order::find($delivery->order_id);
                if ($order && isset($order->status)) {
                    if (in_array($validated['status'], ['delivered', 'completed'])) {
                        $order->status = 'completed';
                        $order->save();
                    } elseif ($validated['status'] === 'cancelled') {
                        $order->status = 'cancelled';
                        $order->save();
                    }
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាពដឹកជញ្ជូនដោយជោគជ័យ!',
                'data' => $delivery->load(['order', 'order.customer']),
            ], 200);
        });
    }


    public function update(Request $request, int $id)
    {
        $delivery = Delivery::find($id);

        if (!$delivery) {
            return response()->json([
                'status' => false,
                'message' => 'រកមិនឃើញទិន្នន័យដឹកជញ្ជូននេះទេ',
            ], 404);
        }

        $validated = $request->validate([
            'pickup_address'   => ['sometimes', 'nullable', 'string', 'max:500'],
            'delivery_address' => ['sometimes', 'required', 'string', 'max:500'],
            'delivery_fee'     => ['sometimes', 'numeric', 'min:0'],
            'delivery_partner' => ['sometimes', 'nullable', 'string', 'max:255'],
            'receiver_name'    => ['sometimes', 'required', 'string', 'max:255'],
            'receiver_phone'   => ['sometimes', 'required', 'string', 'max:30'],
            'note'             => ['sometimes', 'nullable', 'string', 'max:500'],
            'status'           => ['sometimes', 'required', 'string', 'max:50'],
            'store_lat'        => ['sometimes', 'nullable', 'numeric'],
            'store_lng'        => ['sometimes', 'nullable', 'numeric'],
            'customer_lat'     => ['sometimes', 'nullable', 'numeric'],
            'customer_lng'     => ['sometimes', 'nullable', 'numeric'],
        ]);

        $delivery->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'បានកែប្រែព័ត៌មានដឹកជញ្ជូនដោយជោគជ័យ!',
            'data' => $delivery->fresh(['order', 'order.customer']),
        ], 200);
    }
}
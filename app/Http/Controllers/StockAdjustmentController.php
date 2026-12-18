<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    
    // public function getInventoryStatus(Request $request)
    // {
    //     $products = Product::with('category')
    //         ->select(
    //             'products.*',
    //             DB::raw('(SELECT COALESCE(SUM(quantity), 0) FROM order_details WHERE product_id = products.id) as total_sold')
    //         )
    //         ->orderByDesc('created_at')
    //         ->latest()
    //         ->get()
    //         ->map(function ($product) {
    //             $isNew = \Carbon\Carbon::parse($product->created_at)->greaterThan(now()->subDays(30));

    //             $stock = (int) $product->stock_quantity;
    //             $sold = (int) $product->total_sold;

    //             return [
    //                 'id'               => $product->id,
    //                 'name'             => $product->name,
    //                 'sku'              => $product->sku ?? 'N/A',
    //                 'category'         => $product->category->name ?? 'Uncategorized',
    //                 'stock_quantity'   => $stock, // សល់ក្នុងស្តុកបច្ចុប្បន្ន
    //                 'total_sold'       => $sold,  // លក់បានសរុប
    //                 'total_quantity'   => $stock + $sold, // 👈 បន្ថែមទឹកប្រាក់/ចំនួនសរុបទាំងអស់ (ទាំងនៅសល់ ទាំងលក់រួច)
    //                 'status_age'       => $isNew ? 'New (ទំនិញថ្មី)' : 'Old/Regular (ទំនិញចាស់)',
    //                 'image'            => $product->image ? asset($product->image) : null,
    //                 'created_at'       => $product->created_at,
    //             ];
    //         });

    //     return response()->json(['success' => true, 'data' => $products]);
    // }

    
    public function getInventoryStatus(Request $request)
    {
        $products = Product::with('category')
            ->select(
                'products.*',
                DB::raw('(SELECT COALESCE(SUM(quantity), 0) FROM order_details WHERE product_id = products.id) as total_sold')
            )
            ->latest()
            ->get()
            ->map(function ($product) {
                $isNew = $product->created_at
                    ? \Carbon\Carbon::parse($product->created_at)->greaterThan(now()->subDays(30))
                    : false;

                $stock = (float) ($product->stock_quantity ?? 0);
                $sold  = (float) ($product->total_sold ?? 0);

                return [
                    'id'             => $product->id,
                    'barcode'       =>$product->barcode,
                    'brand'         =>$product->brand->name??"Uncategorized",
                    'name'           => $product->name,
                    'sku'            => $product->sku ?? 'N/A',
                    'category'       => $product->category->name ?? 'Uncategorized',
                    'stock_quantity' => $stock,
                    'alert_quantity' => (float) ($product->alert_quantity ?? 0),
                    'total_sold'     => $sold,
                    'total_quantity' => $stock + $sold,
                    'status_age'     => $isNew ? 'New (ទំនិញថ្មី)' : 'Old/Regular (ទំនិញចាស់)',
                    'image'          => $product->image ? asset($product->image) : null,
                    'created_at'     => $product->created_at,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $products,
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer',
            'type'       => 'required|in:add,subtract,damage,new_stock,set',
            'reason'     => 'nullable|string',
        ]);

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($validated) {
                $product = \App\Models\Product::lockForUpdate()->find($validated['product_id']);

                // 🔍 ពិនិត្យមើលថាតើ database ប្រើ stock_quantity ឬ stock
                if ($validated['type'] === 'add' || $validated['type'] === 'new_stock') {
                    $product->stock_quantity += abs($validated['quantity']);
                } elseif ($validated['type'] === 'set') {
                    // 🎯 ករណីកែតម្រូវចំនួនស្តុកពិតប្រាកដ (មិនបូកជាន់គ្នា)
                    $product->stock_quantity = (int) $validated['quantity'];
                } else {
                    // ➖ ករណីដកស្តុកចេញ (subtract, damage)
                    $product->stock_quantity -= abs($validated['quantity']);
                    if ($product->stock_quantity < 0) {
                        $product->stock_quantity = 0;
                    }
                }
                $product->save();

                \App\Models\StockAdjustment::create([
                    'product_id' => $validated['product_id'],
                    'quantity'   => $validated['quantity'],
                    'type'       => $validated['type'],
                    'reason'     => $validated['reason'] ?? 'Adjusted via system',
                ]);
            });

            return response()->json(['success' => true, 'message' => 'កែសម្រួលស្តុកបានជោគជ័យ']);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Server Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
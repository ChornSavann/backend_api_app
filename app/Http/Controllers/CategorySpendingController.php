<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategorySpendingController extends Controller
{
    public function dailyByCategory(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $year = $request->input('year');
        $selectedYear = $year ? (int) $year : (int) now()->year;

        // ទាញយកបញ្ជីឆ្នាំដែលមានទិន្នន័យទិញចូល (purchases)
        $availableYears = DB::table('purchases')
            ->selectRaw('YEAR(created_at) as year')
            ->where(function ($q) {
                $q->whereNull('status')
                    ->orWhere('status', '!=', 'cancelled');
            })
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->filter()
            ->map(fn($y) => (int) $y)
            ->values()
            ->toArray();

        $currentYear = (int) now()->year;
        if (!in_array($currentYear, $availableYears, true)) {
            array_unshift($availableYears, $currentYear);
            rsort($availableYears);
        }

        $itemGrossExpr = 'COALESCE(purchase_items.total_price, purchase_items.quantity * purchase_items.unit_cost)';
        $purchaseNetExpr = 'COALESCE(purchases.total, COALESCE(purchases.subtotal, 0) - COALESCE(purchases.discount, 0) + COALESCE(purchases.tax, 0))';
        $purchaseBaseExpr = "NULLIF(COALESCE(purchases.subtotal, {$itemGrossExpr}), 0)";
        $ratioExpr = "CASE WHEN purchases.id IS NULL THEN 1 ELSE (({$purchaseNetExpr}) / {$purchaseBaseExpr}) END";

        // ១. ចំណាយប្រចាំថ្ងៃតាម Category (សម្រាប់ថ្ងៃ $date)
        $dailyRows = DB::table('category')
            ->leftJoin('products', 'products.category_id', '=', 'category.id')
            ->leftJoin('purchase_items', 'purchase_items.product_id', '=', 'products.id')
            ->leftJoin('purchases', function ($join) use ($date) {
                $join->on('purchases.id', '=', 'purchase_items.purchase_id')
                    ->whereDate('purchases.created_at', '=', $date)
                    ->where(function ($q) {
                        $q->whereNull('purchases.status')
                            ->orWhere('purchases.status', '!=', 'cancelled');
                    });
            })
            ->select(
                'category.id as category_id',
                DB::raw('COALESCE(SUM(CASE WHEN purchases.id IS NULL THEN 0 ELSE purchase_items.quantity END), 0) as daily_qty'),
                DB::raw("COALESCE(SUM(CASE WHEN purchases.id IS NULL THEN 0 ELSE ({$itemGrossExpr}) * ({$ratioExpr}) END), 0) as daily_spent")
            )
            ->groupBy('category.id')
            ->get()
            ->keyBy('category_id');

        // ២. ចំណាយសរុបតាមឆ្នាំដែលបានជ្រើសរើស ($selectedYear) តាម Category
        $overallRows = DB::table('category')
            ->leftJoin('products', 'products.category_id', '=', 'category.id')
            ->leftJoin('purchase_items', 'purchase_items.product_id', '=', 'products.id')
            ->leftJoin('purchases', function ($join) use ($selectedYear) {
                $join->on('purchases.id', '=', 'purchase_items.purchase_id')
                    ->whereYear('purchases.created_at', '=', $selectedYear)
                    ->where(function ($q) {
                        $q->whereNull('purchases.status')
                            ->orWhere('purchases.status', '!=', 'cancelled');
                    });
            })
            ->select(
                'category.id as category_id',
                'category.name as category_name',
                'category.image as category_image',
                DB::raw('COALESCE(SUM(CASE WHEN purchases.id IS NULL THEN 0 ELSE purchase_items.quantity END), 0) as overall_qty'),
                DB::raw("COALESCE(SUM(CASE WHEN purchases.id IS NULL THEN 0 ELSE ({$itemGrossExpr}) * ({$ratioExpr}) END), 0) as overall_spent")
            )
            ->groupBy('category.id', 'category.name', 'category.image')
            ->get();

        $merged = $overallRows->map(function ($row) use ($dailyRows) {
            $d = $dailyRows->get($row->category_id);
            return [
                'category_id'    => (int) $row->category_id,
                'category_name'  => $row->category_name,
                'category_image' => $row->category_image ? asset($row->category_image) : null,
                'total_qty'      => (float) ($d->daily_qty ?? 0),
                'total_spent'    => round((float) ($d->daily_spent ?? 0), 2),
                'overall_qty'    => (float) $row->overall_qty,
                'overall_spent'  => round((float) $row->overall_spent, 2),
            ];
        })->sortByDesc('total_spent')->values();

        $dailyTotal = round((float) $merged->sum('total_spent'), 2);
        $overallTotal = round((float) $merged->sum('overall_spent'), 2);

        return response()->json([
            'success'         => true,
            'date'            => $date,
            'year'            => $selectedYear,
            'available_years' => $availableYears,
            'daily_total'     => $dailyTotal,
            'overall_total'   => $overallTotal,
            'grand_total'     => $dailyTotal,
            'data'            => $merged,
        ]);
    }
}
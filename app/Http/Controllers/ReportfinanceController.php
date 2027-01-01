<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Customer;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;


class ReportfinanceController extends Controller
{

    public function getReportData(Request $request): JsonResponse
    {
        try {
            $totalSales = Order::sum('total_amount');
            $totalOrders = Order::count();
            $totalProducts = Product::count();
            $lowStockCount = Product::where('stock_quantity', '<=', 5)->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_sales' => $totalSales,
                    'total_orders' => $totalOrders,
                    'total_products' => $totalProducts,
                    'low_stock_count' => $lowStockCount,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function totalSalesReport(Request $request)
    {
        $sales = Order::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(total_amount) as total'),
            DB::raw('COUNT(*) as count')
        )
            ->groupBy('date')
            ->orderBy('date', 'DESC')
            ->get();

        return response()->json(['success' => true, 'data' => $sales]);
    }

    //នៅមិនទាន់ធ្វើ
    public function getReportSummary(Request $request)
    {
        return response()->json([
            'success' => true,
            'summary' => [
                'today_sales' => Order::whereDate('created_at', today())->sum('total_amount'),
                'month_sales' => Order::whereMonth('created_at', now()->month)->sum('total_amount'),
                'total_orders' => Order::count(),
            ]
        ]);
    }

    public function DailyReport(Request $request)
    {
        $date = $request->input('date', today());
        $orders = Order::whereDate('created_at', $date)
            ->with(['customer', 'store', 'details.product'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'date'    => $date,
            'total'   => $orders->sum('total_amount'),
            'data'    => $orders
        ]);
    }


    public function WeeklyReport(Request $request)
    {
        $orders = Order::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->with(['customer', 'details.product'])
            ->get();

        return response()->json([
            'success' => true,
            'total_sales' => $orders->sum('total_amount'),
            'total_orders' => $orders->count(),
            'data' => $orders
        ]);
    }


    public function MonthlyReport(Request $request)
    {
        $month = $request->input('month');
        $year = $request->input('year', now()->year);
        $orders = Order::whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->with(['customer', 'details.product'])
            ->get();

        return response()->json([
            'success' => true,
            'total_sales' => $orders->sum('total_amount'),
            'total_orders' => $orders->count(),
            'data' => $orders
        ]);
    }


    public function YearlyReport(Request $request)
    {
        $year = $request->input('year', now()->year);
        $orders = Order::whereYear('created_at', $year)->get();

        return response()->json([
            'success' => true,
            'year' => $year,
            'total' => $orders->sum('total_amount'),
            'data' => $orders
        ]);
    }


    public function saleReport(Request $request)
    {
        $year = $request->input('year');
        $selectedYear = $year ? (int) $year : null;

        $availableYears = Order::selectRaw('YEAR(created_at) as year')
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

        $query = Order::with(['customer', 'store', 'details.product'])
            ->orderBy('created_at', 'DESC');

        if ($selectedYear) {
            $query->whereYear('created_at', $selectedYear);
        }

        $sales = $query->get();

        return response()->json([
            'success'         => true,
            'year'            => $selectedYear,
            'available_years' => $availableYears,
            'data'            => $sales,
        ]);
    }

    
    
    public function historyReport(Request $request)
    {
        try {
            $perPage = (int) $request->input('per_page', 20);

            $query = Order::with(['customer', 'user', 'delivery'])
                ->orderBy('created_at', 'DESC');

            if ($request->filled('year') && $request->year !== 'all') {
                $query->whereYear('created_at', (int) $request->year);
            }

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            if ($request->filled('order_type') && $request->order_type !== 'all') {
                $query->where('order_type', $request->order_type);
            }

            if ($request->filled('search')) {
                $q = trim($request->search);
                $query->where(function ($sub) use ($q) {
                    $sub->where('order_number', 'like', "%{$q}%")
                        ->orWhere('id', $q)
                        ->orWhereHas('customer', function ($cq) use ($q) {
                            $cq->where('name', 'like', "%{$q}%")
                                ->orWhere('phone', 'like', "%{$q}%");
                        });
                });
            }

            $history = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data'    => $history,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading sales history: ' . $e->getMessage(),
            ], 500);
        }
    }


    public function invoiceDetails(int $id)
    {
        try {
            $order = Order::with(['customer', 'user', 'delivery'])->find($id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice not found',
                ], 404);
            }

            $details = [];
            if (method_exists($order, 'details')) {
                $order->load('details.product');
                $details = $order->details;
            } elseif (method_exists($order, 'items')) {
                $order->load('items.product');
                $details = $order->items;
            } elseif (method_exists($order, 'orderDetails')) {
                $order->load('orderDetails.product');
                $details = $order->orderDetails;
            }

            $data = $order->toArray();
            $data['details'] = $details;

            return response()->json([
                'success' => true,
                'data'    => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading invoice details: ' . $e->getMessage(),
            ], 500);
        }
    }


    //នៅមិនទាន់ធ្វើ
    public function lowStockReport(Request $request)
    {
        $products = Product::where('stock', '<=', 5)->get();
        return response()->json(['success' => true, 'data' => $products]);
    }
    //នៅមិនទាន់ធ្វើ
    public function topSellingProducts(Request $request)
    {
        $topProducts = DB::table('order_details')
            ->select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->groupBy('product_id')
            ->orderBy('total_sold', 'DESC')
            ->limit(10)
            ->get();

        return response()->json(['success' => true, 'data' => $topProducts]);
    }




    public function purchaseHistoryReport(Request $request)
    {
        $query = Purchase::with(['supplier', 'items.product']);

        if ($request->filled('year') && $request->year !== 'all') {
            $query->whereYear('created_at', (int) $request->year);
        }

        $purchases = $query->orderBy('created_at', 'DESC')->get();

        return response()->json([
            'success' => true,
            'data' => $purchases
        ]);
    }



    public function customerReport(Request $request)
    {
        $year = $request->input('year');
        $selectedYear = $year ? (int) $year : null;

        // ទាញយកបញ្ជីឆ្នាំដែលមានទិន្នន័យការកម្ម៉ង់ (orders)
        $availableYears = Order::selectRaw('YEAR(created_at) as year')
            ->where('status', '!=', 'cancelled')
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

        $orderFilter = function ($query) use ($selectedYear) {
            $query->where('status', '!=', 'cancelled');
            if ($selectedYear) {
                $query->whereYear('created_at', $selectedYear);
            }
        };

        $customers = Customer::with(['orders' => function ($query) use ($orderFilter) {
            $orderFilter($query);
            $query->with('details.product');
        }])
            ->withCount(['orders' => $orderFilter])
            ->withSum(['orders as total_spent' => $orderFilter], 'total_amount')
            ->orderBy('total_spent', 'DESC')
            ->get();

        return response()->json([
            'success'         => true,
            'year'            => $selectedYear,
            'available_years' => $availableYears,
            'data'            => $customers,
        ]);
    }


    public function getFinancialReport(Request $request)
    {
        $year      = $request->input('year', now()->year);
        $startDate = $request->input('start_date', $year . '-01-01');
        $endDate   = $request->input('end_date', $year . '-12-31');

        $incomeBreakdown   = $this->getIncomeBreakdown($startDate, $endDate);
        $expenseBreakdown  = $this->getExpenseBreakdown($startDate, $endDate);
        $expenseByCategory = $this->getExpenseByCategory($startDate, $endDate);


        $totalIncome      = collect($incomeBreakdown)->sum('total_amount');
        $generalExpenses  = collect($expenseBreakdown)->sum('total_amount');
        $purchaseExpenses = collect($expenseByCategory)->sum('total_amount');
        $totalExpense     = $purchaseExpenses + $generalExpenses;
        $netProfit        = $totalIncome - $totalExpense;

        return response()->json([
            'success' => true,
            'data'    => [
                'year'                => (int) $year,
                'total_income'        => number_format($totalIncome, 2, '.', ''),
                'total_expense'       => round($totalExpense, 2),
                'general_expenses'    => round($generalExpenses, 2),
                'purchase_expenses'   => number_format($purchaseExpenses, 2, '.', ''),
                'net_profit'          => round($netProfit, 2),
                'income_breakdown'    => $incomeBreakdown,
                'expense_breakdown'   => $expenseBreakdown,
                'expense_by_category' => $expenseByCategory,
            ],
        ]);
    }

    public function getIncomeBreakdown(?string $startDate = null, ?string $endDate = null): array
    {
        $query = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->join('category', 'products.category_id', '=', 'category.id')
            ->where('orders.status', 'completed')
            ->select(
                'category.name as category_name',
                'category.image',
                DB::raw('MONTH(orders.created_at) as month'),
                DB::raw('SUM(order_details.total_price) as total_amount')
            )
            ->groupBy(
                'category.id',
                'category.name',
                'category.image',
                DB::raw('MONTH(orders.created_at)')
            );

        if ($startDate && $endDate) {
            $query->whereBetween('orders.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        $breakdown = $query->get()->map(function ($item) {
            return [
                'category_name' => $item->category_name,
                'image'         => $item->image,
                'month'         => (int) $item->month,
                'total_amount'  => (float) $item->total_amount,
            ];
        })->toArray();

        $deliveryQuery = DB::table('deliveries')
            ->whereIn('status', ['success', 'completed'])
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(delivery_fee) as total_amount')
            )
            ->groupBy(DB::raw('MONTH(created_at)'));

        if ($startDate && $endDate) {
            $deliveryQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        foreach ($deliveryQuery->get() as $del) {
            if ((float) $del->total_amount > 0) {
                $breakdown[] = [
                    'category_name' => 'សេវាដឹកជញ្ជូន (Delivery Fee)',
                    'image'         => null,
                    'month'         => (int) $del->month,
                    'total_amount'  => (float) $del->total_amount,
                ];
            }
        }

        return $breakdown;
    }

    public function getExpenseBreakdown(?string $startDate = null, ?string $endDate = null): array
    {
        $expenseTable = (new Expense())->getTable();

        $query = DB::table($expenseTable)
            ->join('expense_types', $expenseTable . '.expense_type_id', '=', 'expense_types.id')
            ->select(
                'expense_types.name as expense_type_name',
                DB::raw("MONTH({$expenseTable}.created_at) as month"),
                DB::raw("SUM({$expenseTable}.amount) as total_amount")
            )
            ->groupBy(
                'expense_types.id',
                'expense_types.name',
                DB::raw("MONTH({$expenseTable}.created_at)")
            );

        if ($startDate && $endDate) {
            $query->whereBetween($expenseTable . '.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }

        return $query->get()->map(function ($item) {
            return [
                'month'        => (int) $item->month,
                'total_amount' => (float) $item->total_amount,
                'expense_type' => [
                    'name'  => $item->expense_type_name,
                    'image' => null,
                ],
            ];
        })->toArray();
    }


    public function getExpenseByCategory(?string $startDate = null, ?string $endDate = null): array
    {
        $detailTable = \Illuminate\Support\Facades\Schema::hasTable('purchase_details')
            ? 'purchase_details'
            : 'purchase_items';

        $hasTotalPrice = \Illuminate\Support\Facades\Schema::hasColumn($detailTable, 'total_price');
        $hasTotalCol   = \Illuminate\Support\Facades\Schema::hasColumn($detailTable, 'total');
        $hasQtyCol     = \Illuminate\Support\Facades\Schema::hasColumn($detailTable, 'quantity');
        $hasUnitCost   = \Illuminate\Support\Facades\Schema::hasColumn($detailTable, 'unit_cost');

        $grossParts = [];
        if ($hasTotalPrice) {
            $grossParts[] = "{$detailTable}.total_price";
        }
        if ($hasTotalCol) {
            $grossParts[] = "{$detailTable}.total";
        }
        if ($hasQtyCol && $hasUnitCost) {
            $grossParts[] = "({$detailTable}.quantity * {$detailTable}.unit_cost)";
        }
        $itemGrossExpr = !empty($grossParts)
            ? 'COALESCE(' . implode(', ', $grossParts) . ', 0)'
            : '0';

        $hasStatus   = \Illuminate\Support\Facades\Schema::hasColumn('purchases', 'status');
        $hasSubtotal = \Illuminate\Support\Facades\Schema::hasColumn('purchases', 'subtotal');
        $hasDiscount = \Illuminate\Support\Facades\Schema::hasColumn('purchases', 'discount');
        $hasTax      = \Illuminate\Support\Facades\Schema::hasColumn('purchases', 'tax');
        $hasTotal    = \Illuminate\Support\Facades\Schema::hasColumn('purchases', 'total');

        $fallbackNetParts = [];
        if ($hasSubtotal) {
            $expr = 'COALESCE(purchases.subtotal, 0)';
            if ($hasDiscount) {
                $expr .= ' - COALESCE(purchases.discount, 0)';
            }
            if ($hasTax) {
                $expr .= ' + COALESCE(purchases.tax, 0)';
            }
            $fallbackNetParts[] = $expr;
        }
        $fallbackNetParts[] = $itemGrossExpr;

        if ($hasTotal) {
            $purchaseNetExpr = 'COALESCE(purchases.total, ' . implode(', ', $fallbackNetParts) . ')';
        } else {
            $purchaseNetExpr = implode(', ', $fallbackNetParts);
        }

        $purchaseBaseExpr = $hasSubtotal
            ? "NULLIF(COALESCE(purchases.subtotal, {$itemGrossExpr}), 0)"
            : "NULLIF({$itemGrossExpr}, 0)";

        $ratioExpr = "COALESCE(({$purchaseNetExpr}) / ({$purchaseBaseExpr}), 1)";
        $netSpentExpr = "COALESCE(SUM(({$itemGrossExpr}) * ({$ratioExpr})), 0)";

        $query = DB::table($detailTable)
            ->join('purchases', "{$detailTable}.purchase_id", '=', 'purchases.id')
            ->join('products', "{$detailTable}.product_id", '=', 'products.id')
            ->join('category', 'products.category_id', '=', 'category.id')
            ->select(
                'category.name as category_name',
                'category.image',
                DB::raw('MONTH(purchases.created_at) as month'),
                DB::raw("{$netSpentExpr} as total_amount")
            )
            ->groupBy(
                'category.id',
                'category.name',
                'category.image',
                DB::raw('MONTH(purchases.created_at)')
            );

        if ($hasStatus) {
            $query->where(function ($q) {
                $q->whereNull('purchases.status')
                    ->orWhere('purchases.status', '!=', 'cancelled');
            });
        }

        if ($startDate && $endDate) {
            $query->whereBetween('purchases.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        } elseif ($startDate) {
            $query->where('purchases.created_at', '>=', $startDate . ' 00:00:00');
        } elseif ($endDate) {
            $query->where('purchases.created_at', '<=', $endDate . ' 23:59:59');
        }

        return $query->get()->map(function ($item) {
            return [
                'category_name' => $item->category_name,
                'image'         => $item->image,
                'month'         => (int) $item->month,
                'total_amount'  => number_format((float) $item->total_amount, 2, '.', ''),
            ];
        })->toArray();
    }

    public function getProductsByMonth(Request $request)
    {
        $month = $request->input('month', now()->month);
        $products = Product::whereMonth('created_at', $month)->get();

        return response()->json(['success' => true, 'data' => $products]);
    }


    public function getMonthlyGrowthReport(Request $request)
    {
        $growth = Order::select(
            DB::raw('MONTH(created_at) as month'),
            DB::raw('SUM(total_amount) as total')
        )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return response()->json(['success' => true, 'data' => $growth]);
    }


    public function getAllOrders(Request $request)
    {
        $orders = Order::with(['customer', 'user'])->orderBy('created_at', 'DESC')->get();
        return response()->json(['success' => true, 'data' => $orders]);
    }

    //នៅមិនទាន់ធ្វើ
    public function showInvoice(int $id)
    {
        $order = Order::with(['customer', 'details.product', 'user'])->find($id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញវិក្កយបត្រនេះទេ'], 404);
        }

        return response()->json(['success' => true, 'data' => $order]);
    }
    //នៅមិនទាន់ធ្វើ
    public function customerHistoryReport(int $customerId)
    {
        $customer = Customer::with('orders.items')->find($customerId);

        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញអតិថិជននេះទេ'], 404);
        }

        return response()->json(['success' => true, 'data' => $customer]);
    }


    public function purchaseHistoryReportbyid(int $purchaseId)
    {
        $purchase = Purchase::with(['supplier', 'items'])->find($purchaseId);

        if (!$purchase) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញប្រវត្តិទិញនេះទេ'], 404);
        }

        return response()->json(['success' => true, 'data' => $purchase]);
    }

    public function getReportById(int $id)
    {

        $order = Order::with(['customer', 'items'])->find($id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញទិន្នន័យនេះទេ'], 404);
        }

        return response()->json(['success' => true, 'data' => $order]);
    }





    public function getDashboardAnalytics(Request $request): JsonResponse
    {
        try {
            $now = Carbon::now();

            // ទាញយកបញ្ជីឆ្នាំដែលមានទិន្នន័យក្នុង table orders
            $availableYears = Order::selectRaw('DISTINCT YEAR(created_at) as year')
                ->whereNotNull('created_at')
                ->orderByDesc('year')
                ->pluck('year')
                ->map(fn($y) => (int) $y)
                ->toArray();

            if (!in_array($now->year, $availableYears, true)) {
                array_unshift($availableYears, $now->year);
            }

            // អាចផ្ញើ ?year=2026 ពី Frontend បាន បើមិនផ្ញើទេ វាយកឆ្នាំបច្ចុប្បន្ន (2027)
            $year = (int) $request->query('year', $now->year);

            $trend      = $this->getDashboardMonthlyTrends($year);
            $kpis       = $this->getDashboardKpiMetrics($now, $year, $trend);
            $cats       = $this->getDashboardCategoryBreakdown($year);
            $tops       = $this->getDashboardTopProducts($year);
            $rec        = $this->getDashboardRecentOrders($year);
            $collection = $this->getDashboardCollectionSummary($now);
            $stock      = $this->getDashboardStockSummary();

            $insights = $this->buildDashboardInsights(
                $kpis['raw']['sales_change'],
                $kpis['raw']['this_month_cust'],
                $kpis['raw']['cust_change'],
                $cats['items'],
                $tops
            );

            $comboLength = $now->year === $year ? $now->month : 12;

            return response()->json([
                'success' => true,
                'data'    => [
                    'year'               => $year,
                    'available_years'    => $availableYears,
                    'kpis'               => $kpis['formatted'],
                    'trend'              => [
                        'labels' => $trend['labels'],
                        'values' => $trend['sales'],
                    ],
                    'combo'              => [
                        'months' => array_slice($trend['labels'], 0, $comboLength),
                        'sales'  => array_slice($trend['sales'], 0, $comboLength),
                        'orders' => array_slice($trend['orders'], 0, $comboLength),
                    ],
                    'categories'         => $cats['items'],
                    'category_total'     => $cats['total'],
                    'this_month_sales'   => $kpis['raw']['this_month_sales'],
                    'top_products'       => $tops,
                    'recent_orders'      => $rec,
                    'collection_summary' => $collection,
                    'stock_summary'      => $stock,
                    'insights'           => $insights,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function calculatePercentageChange(float $current, float $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    // 1. បង្ហាញ Jan -> Dec នៃឆ្នាំដែលបានជ្រើសរើស
    private function getDashboardMonthlyTrends(int $year): array
    {
        $labels = [];
        $sales  = [];
        $orders = [];
        $cust   = [];
        $aov    = [];

        for ($mNum = 1; $mNum <= 12; $mNum++) {
            $mDate = Carbon::createFromDate($year, $mNum, 1);

            $mSale = (float) Order::where('status', '!=', 'cancelled')
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $mNum)
                ->sum('total_amount');

            $mOrd = (int) Order::where('status', '!=', 'cancelled')
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $mNum)
                ->count();

            $mCus = (int) Customer::whereYear('created_at', $year)
                ->whereMonth('created_at', $mNum)
                ->count();

            $labels[] = $mDate->format('M');
            $sales[]  = round($mSale, 2);
            $orders[] = $mOrd;
            $cust[]   = $mCus;
            $aov[]    = $mOrd > 0 ? round($mSale / $mOrd, 2) : 0;
        }

        return [
            'labels' => $labels,
            'sales'  => $sales,
            'orders' => $orders,
            'cust'   => $cust,
            'aov'    => $aov,
        ];
    }

    // 2. KPI សរុបក្នុងឆ្នាំដែលបានជ្រើសរើស
    private function getDashboardKpiMetrics(Carbon $now, int $year, array $trend): array
    {
        $thisMonthStart = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
        $lastMonthEnd   = $now->copy()->subMonth()->endOfMonth();

        $totalSales = (float) Order::where('status', '!=', 'cancelled')
            ->whereYear('created_at', $year)
            ->sum('total_amount');

        $totalOrders = (int) Order::where('status', '!=', 'cancelled')
            ->whereYear('created_at', $year)
            ->count();

        $totalCustomers = (int) Customer::whereYear('created_at', $year)->count();
        $avgOrderValue  = $totalOrders > 0 ? round($totalSales / $totalOrders, 2) : 0;

        $thisMonthSales = (float) Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $thisMonthStart)->sum('total_amount');
        $lastMonthSales = (float) Order::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->sum('total_amount');

        $thisMonthOrders = (int) Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $thisMonthStart)->count();
        $lastMonthOrders = (int) Order::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count();

        $thisMonthCust = (int) Customer::where('created_at', '>=', $thisMonthStart)->count();
        $lastMonthCust = (int) Customer::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count();

        $thisMonthAov = $thisMonthOrders > 0 ? ($thisMonthSales / $thisMonthOrders) : 0;
        $lastMonthAov = $lastMonthOrders > 0 ? ($lastMonthSales / $lastMonthOrders) : 0;

        $salesChange  = $this->calculatePercentageChange($thisMonthSales, $lastMonthSales);
        $ordersChange = $this->calculatePercentageChange((float) $thisMonthOrders, (float) $lastMonthOrders);
        $custChange   = $this->calculatePercentageChange((float) $thisMonthCust, (float) $lastMonthCust);
        $aovChange    = $this->calculatePercentageChange($thisMonthAov, $lastMonthAov);

        $sparkLength = $now->year === $year ? $now->month : 12;

        return [
            'formatted' => [
                'total_sales' => [
                    'target' => round($totalSales, 2),
                    'change' => $salesChange,
                    'spark'  => array_slice($trend['sales'], 0, $sparkLength),
                ],
                'total_orders' => [
                    'target' => $totalOrders,
                    'change' => $ordersChange,
                    'spark'  => array_slice($trend['orders'], 0, $sparkLength),
                ],
                'total_customers' => [
                    'target' => $totalCustomers,
                    'change' => $custChange,
                    'spark'  => array_slice($trend['cust'], 0, $sparkLength),
                ],
                'avg_order_value' => [
                    'target' => $avgOrderValue,
                    'change' => $aovChange,
                    'spark'  => array_slice($trend['aov'], 0, $sparkLength),
                ],
            ],
            'raw' => [
                'this_month_sales' => round($thisMonthSales, 2),
                'this_month_cust'  => $thisMonthCust,
                'sales_change'     => $salesChange,
                'cust_change'      => $custChange,
            ],
        ];
    }

    // 3. Sales by Category (តាមឆ្នាំ)
    private function getDashboardCategoryBreakdown(int $year): array
    {
        $palette = ['#0f766e', '#3b82f6', '#f59e0b', '#8b5cf6', '#84cc16', '#a3b5b2'];

        $rawCategories = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->leftJoin('category', 'products.category_id', '=', 'category.id')
            ->where('orders.status', '!=', 'cancelled')
            ->whereYear('orders.created_at', $year)
            ->select(
                DB::raw("COALESCE(category.name, 'Others') as name"),
                DB::raw('SUM(order_details.total_price) as amount')
            )
            ->groupBy('name')
            ->orderByDesc('amount')
            ->limit(6)
            ->get();

        $catTotalAmount = (float) $rawCategories->sum('amount');

        $items = $rawCategories->values()->map(function ($cat, $idx) use ($catTotalAmount, $palette) {
            $pct = $catTotalAmount > 0 ? round(((float) $cat->amount / $catTotalAmount) * 100, 1) : 0;
            return [
                'name'   => $cat->name,
                'amount' => round((float) $cat->amount, 2),
                'pct'    => $pct,
                'color'  => $palette[$idx % count($palette)],
            ];
        })->toArray();

        return [
            'items' => $items,
            'total' => round($catTotalAmount, 2),
        ];
    }

    // 4. Top 5 Products (តាមឆ្នាំ)
    private function getDashboardTopProducts(int $year): array
    {
        return DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->join('products', 'order_details.product_id', '=', 'products.id')
            ->where('orders.status', '!=', 'cancelled')
            ->whereYear('orders.created_at', $year)
            ->select(
                'products.name',
                DB::raw('SUM(order_details.total_price) as amount'),
                DB::raw('SUM(order_details.quantity) as qty')
            )
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('amount')
            ->limit(5)
            ->get()
            ->map(function ($p) {
                return [
                    'name'   => $p->name,
                    'amount' => round((float) $p->amount, 2),
                    'qty'    => (int) $p->qty,
                ];
            })->toArray();
    }

    // 5. Recent Orders (តាមឆ្នាំ)
    private function getDashboardRecentOrders(int $year): array
    {
        return Order::with('customer')
            ->whereYear('created_at', $year)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function ($o) {
                $customerName = $o->customer->name
                    ?? $o->customer->customer_name
                    ?? 'Walk-in';

                return [
                    'id'       => 'ORD-' . str_pad((string) $o->id, 6, '0', STR_PAD_LEFT),
                    'raw_id'   => $o->id,
                    'customer' => $customerName,
                    'total'    => (float) $o->total_amount,
                    'status'   => strtolower($o->status ?? 'completed'),
                ];
            })->toArray();
    }




    private function buildDashboardInsights(
        float $salesChange,
        int $thisMonthCust,
        float $custChange,
        array $categories,
        array $topProducts
    ): array {
        $topCatName  = $categories[0]['name'] ?? 'N/A';
        $topCatPct   = $categories[0]['pct'] ?? 0;
        $topProdName = $topProducts[0]['name'] ?? 'N/A';

        return [
            [
                'type' => 'sales',
                'tone' => 'teal',
                'text' => $salesChange >= 0
                    ? "Sales are up {$salesChange}% vs. last month."
                    : "Sales are down " . abs($salesChange) . "% vs. last month.",
            ],
            [
                'type' => 'category',
                'tone' => 'blue',
                'text' => "{$topCatName} leads with {$topCatPct}% of total sales.",
            ],
            [
                'type' => 'customer',
                'tone' => 'violet',
                'text' => "New customers: +{$thisMonthCust} ({$custChange}%) this month.",
            ],
            [
                'type' => 'product',
                'tone' => 'amber',
                'text' => "{$topProdName} is the best seller overall.",
            ],
        ];
    }


    private function getDashboardCollectionSummary(Carbon $now): array
    {
        $today = $now->toDateString();

        $rows = DB::table('payments')
            ->leftJoin('orders', 'payments.order_id', '=', 'orders.id')
            ->where(function ($q) use ($today) {
                $q->whereDate('payments.created_at', $today)
                    ->orWhere(function ($q2) use ($today) {
                        $q2->whereNull('payments.created_at')
                            ->whereDate('orders.created_at', $today);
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

            $netAmount = ($method === 'cash' && $change > 0 && $rawAmount >= $change)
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

        return [
            'cash'          => $cash,
            'qr'            => $qr,
            'khqr'          => $qr,
            'card'          => $card,
            'bank_transfer' => $bankTransfer,
            'total'         => $total,
        ];
    }

    private function getDashboardStockSummary(): array
    {
        $products = Product::select('id', 'stock_quantity', 'alert_quantity', 'cost_price')->get();

        // ទាញចំនួនដែលបានលក់ចេញសរុបតាម product_id (មិនរាប់ order cancelled)
        $soldByProduct = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('orders.status', '!=', 'cancelled')
            ->select('order_details.product_id', DB::raw('SUM(order_details.quantity) as sold_qty'))
            ->groupBy('order_details.product_id')
            ->pluck('sold_qty', 'product_id');

        $totalItems = $products->count();
        $lowStockCount = 0;
        $outOfStockCount = 0;
        $totalValue = 0.0;
        $totalSoldUnits = 0;

        foreach ($products as $p) {
            $qty = (float) ($p->stock_quantity ?? 0);
            $alertQty = (float) ($p->alert_quantity ?? 5);
            $price = (float) ($p->cost_price ?? 0);
            $sold = (int) ($soldByProduct[$p->id] ?? 0);

            $totalValue += max(0.0, $qty) * max(0.0, $price);
            $totalSoldUnits += $sold;

            if ($qty <= 0) {
                $outOfStockCount++;
            } elseif ($qty <= $alertQty) {
                $lowStockCount++;
            }
        }

        return [
            'total_items'        => $totalItems,
            'low_stock_count'    => $lowStockCount,
            'out_of_stock_count' => $outOfStockCount,
            'total_sold_units'   => $totalSoldUnits,
            'total_value'        => round($totalValue, 2),
        ];
    }
}
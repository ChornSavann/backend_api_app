public function purchaseHistoryReport(Request $request)
{
$purchases = Purchase::with(['supplier', 'items.product'])
->orderBy('created_at', 'DESC')
->get();

        return response()->json([
            'success' => true,
            'data' => $purchases
        ]);
    }



    // public function customerReport(Request $request)
    // {
    //     $customers = Customer::with(['orders' => function ($query) {
    //         $query->where('status', '!=', 'cancelled')
    //             ->with('details.product');
    //     }])
    //         ->withCount(['orders' => function ($query) {
    //             $query->where('status', '!=', 'cancelled');
    //         }])
    //         ->withSum(['orders as total_spent' => function ($query) {
    //             $query->where('status', '!=', 'cancelled');
    //         }], 'total_amount')
    //         ->orderBy('total_spent', 'DESC')
    //         ->get();

    //     return response()->json([
    //         'success' => true,
    //         'data' => $customers
    //     ]);
    // }

     // public function getDashboardAnalytics(Request $request): JsonResponse
    // {
    //     try {
    //         $now        = Carbon::now();
    //         $trend      = $this->getDashboardMonthlyTrends($now);
    //         $kpis       = $this->getDashboardKpiMetrics($now, $trend);
    //         $cats       = $this->getDashboardCategoryBreakdown();
    //         $tops       = $this->getDashboardTopProducts();
    //         $rec        = $this->getDashboardRecentOrders();
    //         $collection = $this->getDashboardCollectionSummary($now);
    //         $stock      = $this->getDashboardStockSummary();

    //         $insights = $this->buildDashboardInsights(
    //             $kpis['raw']['sales_change'],
    //             $kpis['raw']['this_month_cust'],
    //             $kpis['raw']['cust_change'],
    //             $cats['items'],
    //             $tops
    //         );

    //         return response()->json([
    //             'success' => true,
    //             'data'    => [
    //                 'kpis'               => $kpis['formatted'],
    //                 'trend'              => [
    //                     'labels' => $trend['labels'],
    //                     'values' => $trend['sales'],
    //                 ],
    //                 'combo'              => [
    //                     'months' => array_slice($trend['labels'], -7),
    //                     'sales'  => array_slice($trend['sales'], -7),
    //                     'orders' => array_slice($trend['orders'], -7),
    //                 ],
    //                 'categories'         => $cats['items'],
    //                 'category_total'     => $cats['total'],
    //                 'this_month_sales'   => $kpis['raw']['this_month_sales'],
    //                 'top_products'       => $tops,
    //                 'recent_orders'      => $rec,
    //                 'collection_summary' => $collection,
    //                 'stock_summary'      => $stock,
    //                 'insights'           => $insights,
    //             ],
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

    // private function calculatePercentageChange(float $current, float $previous): float
    // {
    //     if ($previous <= 0) {
    //         return $current > 0 ? 100.0 : 0.0;
    //     }
    //     return round((($current - $previous) / $previous) * 100, 1);
    // }


    // private function getDashboardMonthlyTrends(Carbon $now): array
    // {
    //     $labels = [];
    //     $sales  = [];
    //     $orders = [];
    //     $cust   = [];
    //     $aov    = [];

    //     for ($i = 11; $i >= 0; $i--) {
    //         $mDate = $now->copy()->startOfMonth()->subMonths($i);
    //         $mNum  = $mDate->month;
    //         $yNum  = $mDate->year;

    //         $mSale = (float) Order::where('status', '!=', 'cancelled')
    //             ->whereYear('created_at', $yNum)
    //             ->whereMonth('created_at', $mNum)
    //             ->sum('total_amount');

    //         $mOrd = (int) Order::where('status', '!=', 'cancelled')
    //             ->whereYear('created_at', $yNum)
    //             ->whereMonth('created_at', $mNum)
    //             ->count();

    //         $mCus = (int) Customer::whereYear('created_at', $yNum)
    //             ->whereMonth('created_at', $mNum)
    //             ->count();

    //         $labels[] = $mDate->format('M');
    //         $sales[]  = round($mSale, 2);
    //         $orders[] = $mOrd;
    //         $cust[]   = $mCus;
    //         $aov[]    = $mOrd > 0 ? round($mSale / $mOrd, 2) : 0;
    //     }

    //     return [
    //         'labels' => $labels,
    //         'sales'  => $sales,
    //         'orders' => $orders,
    //         'cust'   => $cust,
    //         'aov'    => $aov,
    //     ];
    // }

    // private function getDashboardKpiMetrics(Carbon $now, array $trend): array
    // {
    //     $thisMonthStart = $now->copy()->startOfMonth();
    //     $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
    //     $lastMonthEnd   = $now->copy()->subMonth()->endOfMonth();

    //     $totalSales     = (float) Order::where('status', '!=', 'cancelled')->sum('total_amount');
    //     $totalOrders    = (int) Order::where('status', '!=', 'cancelled')->count();
    //     $totalCustomers = (int) Customer::count();
    //     $avgOrderValue  = $totalOrders > 0 ? round($totalSales / $totalOrders, 2) : 0;

    //     $thisMonthSales = (float) Order::where('status', '!=', 'cancelled')
    //         ->where('created_at', '>=', $thisMonthStart)->sum('total_amount');
    //     $lastMonthSales = (float) Order::where('status', '!=', 'cancelled')
    //         ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->sum('total_amount');

    //     $thisMonthOrders = (int) Order::where('status', '!=', 'cancelled')
    //         ->where('created_at', '>=', $thisMonthStart)->count();
    //     $lastMonthOrders = (int) Order::where('status', '!=', 'cancelled')
    //         ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count();

    //     $thisMonthCust = (int) Customer::where('created_at', '>=', $thisMonthStart)->count();
    //     $lastMonthCust = (int) Customer::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count();

    //     $thisMonthAov = $thisMonthOrders > 0 ? ($thisMonthSales / $thisMonthOrders) : 0;
    //     $lastMonthAov = $lastMonthOrders > 0 ? ($lastMonthSales / $lastMonthOrders) : 0;

    //     $salesChange  = $this->calculatePercentageChange($thisMonthSales, $lastMonthSales);
    //     $ordersChange = $this->calculatePercentageChange((float) $thisMonthOrders, (float) $lastMonthOrders);
    //     $custChange   = $this->calculatePercentageChange((float) $thisMonthCust, (float) $lastMonthCust);
    //     $aovChange    = $this->calculatePercentageChange($thisMonthAov, $lastMonthAov);

    //     return [
    //         'formatted' => [
    //             'total_sales' => [
    //                 'target' => round($totalSales, 2),
    //                 'change' => $salesChange,
    //                 'spark'  => array_slice($trend['sales'], -8),
    //             ],
    //             'total_orders' => [
    //                 'target' => $totalOrders,
    //                 'change' => $ordersChange,
    //                 'spark'  => array_slice($trend['orders'], -8),
    //             ],
    //             'total_customers' => [
    //                 'target' => $totalCustomers,
    //                 'change' => $custChange,
    //                 'spark'  => array_slice($trend['cust'], -8),
    //             ],
    //             'avg_order_value' => [
    //                 'target' => $avgOrderValue,
    //                 'change' => $aovChange,
    //                 'spark'  => array_slice($trend['aov'], -8),
    //             ],
    //         ],
    //         'raw' => [
    //             'this_month_sales' => round($thisMonthSales, 2),
    //             'this_month_cust'  => $thisMonthCust,
    //             'sales_change'     => $salesChange,
    //             'cust_change'      => $custChange,
    //         ],
    //     ];
    // }

    // private function getDashboardCategoryBreakdown(): array
    // {
    //     $palette = ['#0f766e', '#3b82f6', '#f59e0b', '#8b5cf6', '#84cc16', '#a3b5b2'];

    //     $rawCategories = DB::table('order_details')
    //         ->join('orders', 'order_details.order_id', '=', 'orders.id')
    //         ->join('products', 'order_details.product_id', '=', 'products.id')
    //         ->leftJoin('category', 'products.category_id', '=', 'category.id')
    //         ->where('orders.status', '!=', 'cancelled')
    //         ->select(
    //             DB::raw("COALESCE(category.name, 'Others') as name"),
    //             DB::raw('SUM(order_details.total_price) as amount')
    //         )
    //         ->groupBy('name')
    //         ->orderByDesc('amount')
    //         ->limit(6)
    //         ->get();

    //     $catTotalAmount = (float) $rawCategories->sum('amount');

    //     $items = $rawCategories->values()->map(function ($cat, $idx) use ($catTotalAmount, $palette) {
    //         $pct = $catTotalAmount > 0 ? round(((float) $cat->amount / $catTotalAmount) * 100, 1) : 0;
    //         return [
    //             'name'   => $cat->name,
    //             'amount' => round((float) $cat->amount, 2),
    //             'pct'    => $pct,
    //             'color'  => $palette[$idx % count($palette)],
    //         ];
    //     })->toArray();

    //     return [
    //         'items' => $items,
    //         'total' => round($catTotalAmount, 2),
    //     ];
    // }

    // private function getDashboardTopProducts(): array
    // {
    //     return DB::table('order_details')
    //         ->join('orders', 'order_details.order_id', '=', 'orders.id')
    //         ->join('products', 'order_details.product_id', '=', 'products.id')
    //         ->where('orders.status', '!=', 'cancelled')
    //         ->select(
    //             'products.name',
    //             DB::raw('SUM(order_details.total_price) as amount'),
    //             DB::raw('SUM(order_details.quantity) as qty')
    //         )
    //         ->groupBy('products.id', 'products.name')
    //         ->orderByDesc('amount')
    //         ->limit(5)
    //         ->get()
    //         ->map(function ($p) {
    //             return [
    //                 'name'   => $p->name,
    //                 'amount' => round((float) $p->amount, 2),
    //                 'qty'    => (int) $p->qty,
    //             ];
    //         })->toArray();
    // }

    
    // private function getDashboardRecentOrders(): array
    // {
    //     return Order::with('customer')
    //         ->orderByDesc('created_at')
    //         ->limit(5)
    //         ->get()
    //         ->map(function ($o) {
    //             $customerName = $o->customer->name
    //                 ?? $o->customer->customer_name
    //                 ?? 'Walk-in';

    //             return [
    //                 'id'       => 'ORD-' . str_pad((string) $o->id, 6, '0', STR_PAD_LEFT),
    //                 'raw_id'   => $o->id,
    //                 'customer' => $customerName,
    //                 'total'    => (float) $o->total_amount,
    //                 'status'   => strtolower($o->status ?? 'completed'),
    //             ];
    //         })->toArray();
    // }

    // public function historyReport(Request $request)
    // {
    //     try {
    //         $perPage = (int) $request->input('per_page', 20);

    //         // ✅ កែពី ::orderBy មកជា ->orderBy និងទាញយក customer, user, delivery
    //         $query = Order::with(['customer', 'user', 'delivery'])
    //             ->orderBy('created_at', 'DESC');

    //         if ($request->filled('status') && $request->status !== 'all') {
    //             $query->where('status', $request->status);
    //         }

    //         if ($request->filled('order_type') && $request->order_type !== 'all') {
    //             $query->where('order_type', $request->order_type);
    //         }

    //         if ($request->filled('search')) {
    //             $q = trim($request->search);
    //             $query->where(function ($sub) use ($q) {
    //                 $sub->where('order_number', 'like', "%{$q}%")
    //                     ->orWhere('id', $q)
    //                     ->orWhereHas('customer', function ($cq) use ($q) {
    //                         $cq->where('name', 'like', "%{$q}%")
    //                             ->orWhere('phone', 'like', "%{$q}%");
    //                     });
    //             });
    //         }

    //         $history = $query->paginate($perPage);

    //         return response()->json([
    //             'success' => true,
    //             'data'    => $history,
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Error loading sales history: ' . $e->getMessage(),
    //         ], 500);
    //     }
    // }
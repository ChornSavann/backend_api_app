 <?php

    use Illuminate\Support\Facades\Route;
    use App\Http\Controllers\Categorycontroller;
    use App\Http\Controllers\ProductController;
    use App\Http\Controllers\BrandController;
    use App\Http\Controllers\UserController;
    use App\Http\Controllers\UnitsController;
    use App\Http\Controllers\CustomerController;
    use App\Http\Controllers\OrderController;
    use Illuminate\Foundation\Auth\EmailVerificationRequest;
    use App\Http\Controllers\FavoriteController;
    use App\Http\Controllers\PurchaseController;
    use App\Http\Controllers\SupplierController;
    use App\Http\Controllers\ReportController;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Http;
    use App\Http\Controllers\AuthController;
    use App\Http\Controllers\StoreController;
    use App\Http\Controllers\ExpenseTypeController;
    use App\Http\Controllers\RoleController;
    use App\Http\Controllers\PermissionController;
    use App\Http\Controllers\ProductpromotionController;
    use App\Http\Controllers\ExpireProductController;
    use App\Http\Controllers\TelegramAuthController;
    use App\Http\Controllers\ReportfinanceController;
    use App\Http\Controllers\VendorInvoiceController;
    use App\Http\Controllers\StockAdjustmentController;
    use App\Http\Controllers\DeliveryController;
    use App\Http\Controllers\TableController;
    use App\Http\Controllers\CashShiftController;
    use App\Http\Controllers\PaymentController;
    use App\Http\Controllers\CategorySpendingController;
    use App\Http\Controllers\SettingController;
    use App\Http\Controllers\BankController;
    use App\Http\Controllers\TelegramOrderController;
    use App\Http\Controllers\HR\DepartmentController;
    use App\Http\Controllers\HR\PositionController;
    use App\Http\Controllers\HR\EmployeeController;
    use App\Http\Controllers\HR\ShiftController;
    use App\Http\Controllers\HR\AttendanceLogController;
    use App\Http\Controllers\HR\LeaveBalanceController;
    use App\Http\Controllers\HR\LeaveRequestController;
    use App\Http\Controllers\HR\PublicHolidayController;
    use App\Http\Controllers\HR\TelegramHrController;
    use App\Http\Controllers\Api\BackupController;
    use App\Http\Controllers\PaymentWebhookController;
    use App\Http\Controllers\BakongPaymentController;

    Route::post('/telegram/login', [TelegramAuthController::class, 'verifyAndLogin']);
    Route::middleware('jwt.auth')->group(function () {
        Route::get('/me', function (\Illuminate\Http\Request $request) {
            $user = $request->user()->load('role:id,name');
            return response()->json([
                'success' => true,
                'user'    => [
                    'id'        => $user->id,
                    'name'      => $user->name,
                    'phone'     => $user->phone,
                    'email'     => $user->email,
                    'role_id'   => $user->role_id,
                    'role'      => $user->role?->name,
                    'image_url' => $user->image_url ?? $user->image ?? '',
                ],
            ]);
        });

        // ✅ Endpoint សម្រាប់ ProfilePage ទាញព័ត៌មាន user ពេញលេញ (រួមទាំង phone)
        Route::get('/profile', [AuthController::class, 'getProfile']);
        Route::get('/user-profile', [AuthController::class, 'getProfile']);
    });

    Route::post('/bakong/generate-qr', [BakongPaymentController::class, 'generateKhqr']);
    Route::post('/bakong/generate-aba-qr', [BakongPaymentController::class, 'generateAbaKhqr']);
    Route::post('/bakong/generate-wing-qr', [BakongPaymentController::class, 'generateWingKhqr']);
    Route::post('/bakong/check-status', [BakongPaymentController::class, 'checkTransactionStatus']);
    Route::post('/orders/{orderId}/bakong-md5', [BakongPaymentController::class, 'saveKhqrMd5']);

    // Route::middleware('jwt.auth')->post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/users/{id}/force-logoutuser', [AuthController::class, 'adminForceLogoutUser']);
    Route::middleware('jwt.auth')->post('/refresh-token', [AuthController::class, 'refreshToken']);
    Route::post('/login-user', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/auth/google', [AuthController::class, 'googleLogin']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/forgot-password/send-otp', [AuthController::class, 'sendResetOtp']);
    Route::post('/forgot-password/verify-otp', [AuthController::class, 'verifyResetOtp']);
    Route::post('/forgot-password/reset', [AuthController::class, 'resetPasswordWithOtp']);
    Route::get('/auth/users', [AuthController::class, 'index']);
    Route::get('/auth/alert-logs', [AuthController::class, 'loginLogs']);
    Route::post('/auth/create-user', [AuthController::class, 'createUser']);

    Route::get('/auth-logs', [AuthController::class, 'getLogs']);
    Route::get('/auth-logs/{id}', [AuthController::class, 'getLogDetail']);
    Route::post('/users/{id}/force-logout', [AuthController::class, 'adminForceLogout']);
    Route::delete('/auth-logs/{id}', [AuthController::class, 'deleteloge']);


    // Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    //     return $request->user();
    // });
    // 🚀 User Management & Auth Routes
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/getuser', [UserController::class, 'getUser']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::post('/register', [UserController::class, 'store']);
    Route::post('/createuser', [UserController::class, 'createuser']);
    Route::put('/users/{id}/permissions', [UserController::class, 'updatePermissions']);
    Route::post('/users/{id}', [UserController::class, 'update']);
    Route::post('/updateuser/{id}', [UserController::class, 'updateuser']);


    // ទាញយកបញ្ជី Roles ទាំងអស់
    Route::get('/roles', [RoleController::class, 'index']);
    Route::get('rolepermission', [RoleController::class, 'rolewithpermission']);
    Route::get('/roles/{id}', [RoleController::class, 'show']);
    Route::post('/roles/create', [RoleController::class, 'store']);
    Route::post('/roles/{id}', [RoleController::class, 'update']);
    Route::delete('/roles/{id}', [RoleController::class, 'destroy']);

    // កំណត់ Role ឱ្យ User/Employee
    Route::post('/employees/{id}/assign-role', [RoleController::class, 'assignRole']);
    Route::get('/roles/{id}/permissions', [RoleController::class, 'getrolewithpermissions']);


    Route::prefix('permissions')->group(function () {
        Route::get('/', [PermissionController::class, 'index']);
        Route::post('/', [PermissionController::class, 'store']);
        Route::post('/assign/{id}', [PermissionController::class, 'assignPermissionToRole']);
        Route::get('/{id}', [PermissionController::class, 'show']);
        Route::get('/{id}/edit', [PermissionController::class, 'edit']);
        Route::post('/{id}', [PermissionController::class, 'update']);
        Route::delete('/{id}', [PermissionController::class, 'destroy']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/createrole', [RoleController::class, 'createrole']);
        Route::get('/roles/{id}', [RoleController::class, 'show']);
        Route::put('/updaterole/{id}', [RoleController::class, 'updaterole']);
        Route::delete('/roles/{id}', [RoleController::class, 'delete']);
    });

    Route::get('/categories', [Categorycontroller::class, 'index']);
    Route::get('/categories/{id}', [Categorycontroller::class, 'show']);
    Route::post('/categories', [Categorycontroller::class, 'store']);
    Route::post('/categories/{id}', [Categorycontroller::class, 'update']);
    Route::delete('/categories/{id}', [Categorycontroller::class, 'destroy']);

    Route::get('/products/count', [ProductController::class, 'getProductCount']);
    Route::get('/products/low-stock', [ProductController::class, 'lowStockProducts']);
    Route::get('/products/lowstock', [ProductController::class, 'lowstock']);
    Route::get('/products/min-qty', [ProductController::class, 'getproductMinQty']);
    // Route::get("/product/low",[ProductController::class,'getlowStockProducts']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/pos', [ProductController::class, 'posProduct']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::post('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);

    Route::get('/products/category/{category_id}', [ProductController::class, 'getCategorybyId']);
    Route::get('/products/brand/{brand_id}', [ProductController::class, 'getProductsByBrandId']);
    Route::get('/products/barcode/{barcode}', [ProductController::class, 'getByBarcode']);

    //promotion
    Route::get('/product-promotions', [\App\Http\Controllers\ProductpromotionController::class, 'index']);
    Route::get('/product-promotions/products', [\App\Http\Controllers\ProductpromotionController::class, 'getallproduct']);
    Route::post('/product-promotions', [\App\Http\Controllers\ProductpromotionController::class, 'store']);
    Route::get('/product-promotions/{id}', [\App\Http\Controllers\ProductpromotionController::class, 'show']);
    Route::post('/product-promotions/{id}', [\App\Http\Controllers\ProductpromotionController::class, 'update']);
    Route::delete('/product-promotions/{id}', [\App\Http\Controllers\ProductpromotionController::class, 'destroy']);
    Route::post('/product-promotions/{id}/update-active', [ProductpromotionController::class, 'updateActive']);
    //Expire product
    Route::get('/expire-products/index', [ExpireProductController::class, 'index']);
    Route::get('/expire-products', [ExpireProductController::class, 'getExpiringProductsFromTable']);
    Route::post('/expire-products', [ExpireProductController::class, 'storeExpireProduct']);
    Route::get('/expire-products/{id}', [ExpireProductController::class, 'show']);
    Route::post('/expire-products/{id}', [ExpireProductController::class, 'update']);
    Route::get('/products-available-expire', [ExpireProductController::class, 'getAvailableProductsForExpire']);
    Route::delete('/expire-products/{id}', [ExpireProductController::class, 'destroy']);

    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/brands/{id}', [BrandController::class, 'show']);
    Route::post('/brands', [BrandController::class, 'store']);
    Route::get('/brands-edit/{id}', [BrandController::class, 'edit']);
    Route::post('/brands/{id}', [BrandController::class, 'update']);
    Route::delete('/brands/{id}', [BrandController::class, 'destroy']);
    //expense-types
    Route::prefix('expense-types')->group(function () {
        Route::get('/', [ExpenseTypeController::class, 'index']);
        Route::post('/create', [ExpenseTypeController::class, 'store']);
        Route::get('/{id}', [ExpenseTypeController::class, 'show']);
        Route::post('/update/{id}', [ExpenseTypeController::class, 'update']);
        Route::delete('/delete/{id}', [ExpenseTypeController::class, 'destroy']);
    });

    //expense
    Route::prefix('expenses')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExpenseController::class, 'index']);
        Route::get('/expense-types', [\App\Http\Controllers\ExpenseController::class, 'getAllExpensetype']);
        Route::post('/create', [\App\Http\Controllers\ExpenseController::class, 'store']);
        Route::get('/{id}', [\App\Http\Controllers\ExpenseController::class, 'show']);
        Route::post('/update/{id}', [\App\Http\Controllers\ExpenseController::class, 'update']);
        Route::delete('/delete/{id}', [\App\Http\Controllers\ExpenseController::class, 'destroy']);
    });
    //units
    Route::get('/units', [\App\Http\Controllers\UnitsController::class, 'index']);
    Route::post('/units', [\App\Http\Controllers\UnitsController::class, 'store']);
    Route::get('/units/{id}', [\App\Http\Controllers\UnitsController::class, 'show']);
    Route::get('/units/{id}/edit', [\App\Http\Controllers\UnitsController::class, 'edit']);
    Route::post('/units/{id}', [\App\Http\Controllers\UnitsController::class, 'update']);
    Route::delete('/units/{id}', [\App\Http\Controllers\UnitsController::class, 'destroy']);
    //customers
    Route::get('/customers', [\App\Http\Controllers\CustomerController::class, 'index']);
    Route::post('/customers', [\App\Http\Controllers\CustomerController::class, 'store']);
    Route::get('/customers/phone/{phone}', [CustomerController::class, 'getCustomerByPhone']);
    Route::get('/customers/search', [CustomerController::class, 'search']);
    Route::get('/customers/{id}', [\App\Http\Controllers\CustomerController::class, 'show']);
    Route::get('/customers/{id}/edit', [\App\Http\Controllers\CustomerController::class, 'edit']);
    Route::post('/customers/{id}', [\App\Http\Controllers\CustomerController::class, 'update']);
    Route::delete('/customers/{id}', [\App\Http\Controllers\CustomerController::class, 'destroy']);
    Route::get('/customers/{id}/order', [CustomerController::class, 'getCustomerOrders']);
    //Delivery
    Route::prefix('deliveries')->group(function () {
        Route::get('/', [DeliveryController::class, 'index']);
        Route::get('/{id}', [DeliveryController::class, 'show']);
        Route::put('/{id}', [DeliveryController::class, 'update']);
        Route::patch('/{id}/status', [DeliveryController::class, 'updateStatus']);
        Route::put('/{id}/status', [DeliveryController::class, 'updateStatus']);
    });
    //orders
    Route::get('/orders', [\App\Http\Controllers\OrderController::class, 'index']);
    Route::post('/payments/callback', [PaymentWebhookController::class, 'handleCallback']);
    Route::get('/orders/delivery-orders', [OrderController::class, 'getDeliveryOrders']);
    Route::post('/orders', [\App\Http\Controllers\OrderController::class, 'store']);
    Route::patch('/orders/deliveries/{id}/status', [OrderController::class, 'updateDeliveryStatus']);
    Route::post('/orders/{id}/complete-delivery', [OrderController::class, 'completeDelivery']);
    Route::post('/orders/cancel-order/{id}', [OrderController::class, 'updateDeliveryPaymentAndStatus']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::get('/orders/{id}/edit', [\App\Http\Controllers\OrderController::class, 'edit']);
    Route::post('/orders/{id}', [\App\Http\Controllers\OrderController::class, 'update']);
    Route::delete('/orders/{id}', [\App\Http\Controllers\OrderController::class, 'destroy']);

    Route::get('/orders/{id}/invoice', [OrderController::class, 'showInvoice']);

    //purchases
    Route::get('/purchases', [\App\Http\Controllers\PurchaseController::class, 'index']);
    Route::post('/purchases', [\App\Http\Controllers\PurchaseController::class, 'store']);
    Route::get('/purchases/{id}', [\App\Http\Controllers\PurchaseController::class, 'show']);
    Route::get('/purchases/{id}/edit', [\App\Http\Controllers\PurchaseController::class, 'edit']);
    Route::post('/purchases/{id}', [\App\Http\Controllers\PurchaseController::class, 'update']);
    Route::delete('/purchases/{id}', [\App\Http\Controllers\PurchaseController::class, 'destroy']);
    //suppliers
    Route::get('/suppliers', [\App\Http\Controllers\SupplierController::class, 'index']);
    Route::post('/suppliers', [\App\Http\Controllers\SupplierController::class, 'store']);
    Route::get('/suppliers/{id}', [\App\Http\Controllers\SupplierController::class, 'show']);
    Route::get('/suppliers/{id}/edit', [\App\Http\Controllers\SupplierController::class, 'edit']);
    Route::post('/suppliers/{id}', [\App\Http\Controllers\SupplierController::class, 'update']);
    Route::delete('/suppliers/{id}', [\App\Http\Controllers\SupplierController::class, 'destroy']);



    //Users
    // Route::middleware('auth:sanctum')->put('/profile/change-password', [UserController::class, 'changePassword']);
    Route::middleware('jwt.auth')->group(function () {
        Route::put('/profile/change-password', [UserController::class, 'changePassword']);
        Route::post('/profile/change-password', [UserController::class, 'changePassword']);
    });
    Route::post('/forgot-password', [UserController::class, 'forgotPassword']);
    Route::post('/update-password', [UserController::class, 'updatePassword']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
    Route::post('/login', [UserController::class, 'login']);
    // Route::post('/auth/google', [UserController::class, 'handleGoogleApiLogin']);
    //store
    Route::prefix('store')->group(function () {
        Route::get('/', [StoreController::class, 'index']);
        Route::post('/create', [StoreController::class, 'store']);
        Route::get('/edit/{id}', [StoreController::class, 'edit']);
        Route::post('/update/{id}', [StoreController::class, 'update']);
        Route::delete('/destroy/{id}', [StoreController::class, 'destroy']);
    });


    //Chart bot testing
    Route::get('/test-telegram', function () {
        $token = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');

        $response = Http::withoutVerifying()
            ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chatId,
                'text'       => "សាកល្បងការផ្ញើសារទៅ Telegram! \nTime: " . now()->format('Y-m-d H:i:s'),
            ]);

        return $response->json();
    });


    //report
    Route::prefix('reports')->group(function () {
        Route::get('/', [ReportController::class, 'getReportData']);
        Route::get('/total-sales', [ReportController::class, 'totalSalesReport']);
        Route::get('/summary', [ReportController::class, 'getReportSummary']);
        Route::get('/daily', [ReportController::class, 'DailyReport']);
        route::get('/weekly', [ReportController::class, 'WeeklyReport']);
        Route::get('/monthly', [ReportController::class, 'MonthlyReport']);
        Route::get('/yearly', [ReportController::class, 'YearlyReport']);
        Route::get('/sales', [ReportController::class, 'saleReport']);
        Route::get('/history', [ReportController::class, 'historyReport']);
        Route::get('/sales', [ReportController::class, 'saleReport']);
        Route::get('/history', [ReportController::class, 'historyReport']);
        Route::get('customers/history', [ReportController::class, 'getAllcustomers']);
        Route::get('/low-stock', [ReportController::class, 'lowStockReport']);
        Route::get('/top-selling', [ReportController::class, 'topSellingProducts']);
        Route::get('/purchases', [ReportController::class, 'purchaseHistoryReport']);
        Route::get('/customers', [ReportController::class, 'getAllcustomers']);
        Route::get('/financial', [ReportController::class, 'getFinancialReport']);
        Route::get('/monthly-products', [ReportController::class, 'getProductsByMonth']);
        Route::get('/monthly-growth', [ReportController::class, 'getMonthlyGrowthReport']);
        Route::get('/orders', [ReportController::class, 'getAllOrders']);
        Route::get('/orders/{id}/invoice', [ReportController::class, 'showInvoice']);
        Route::get('/customers/{customerId}/history', [ReportController::class, 'customerHistoryReport']);
        Route::get('/purchases/{purchaseId}', [ReportController::class, 'purchaseHistoryReportbyid']);
        Route::get('/{id}', [ReportController::class, 'getReportById']);
    });


    Route::prefix('reportsfinance')->group(function () {
        // 🟢 1. General & Summaries
        Route::get('/', [ReportfinanceController::class, 'getReportData']);
        Route::get('/summary', [ReportfinanceController::class, 'getReportSummary']);
        Route::get('/total-sales', [ReportfinanceController::class, 'totalSalesReport']);
        Route::get('/financial', [ReportfinanceController::class, 'getFinancialReport']);
        Route::get('/profit-loss', [ReportfinanceController::class, 'getFinancialReport']);

        // 🟢 2. Periodic Reports (Daily, Weekly, Monthly, Yearly)
        Route::get('/daily', [ReportfinanceController::class, 'DailyReport']);
        Route::get('/weekly', [ReportfinanceController::class, 'WeeklyReport']);
        Route::get('/monthly', [ReportfinanceController::class, 'MonthlyReport']);
        Route::get('/yearly', [ReportfinanceController::class, 'YearlyReport']);

        // 🟢 3. Sales & History
        Route::get('/sales', [ReportfinanceController::class, 'saleReport']);
        Route::get('/history-report', [ReportfinanceController::class, 'historyReport']);


        // 🟢 4. Products & Stock Reports
        Route::get('/low-stock', [ReportfinanceController::class, 'lowStockReport']);
        Route::get('/top-selling', [ReportfinanceController::class, 'topSellingProducts']);
        Route::get('/monthly-products', [ReportfinanceController::class, 'getProductsByMonth']);
        Route::get('/monthly-growth', [ReportfinanceController::class, 'getMonthlyGrowthReport']);
        Route::get('/dashboard', [ReportfinanceController::class, 'getDashboardAnalytics']);
        // 🟢 5. Purchases Reports
        Route::get('/purchases', [ReportfinanceController::class, 'purchaseHistoryReport']);
        Route::get('/purchases/{purchaseId}', [ReportfinanceController::class, 'purchaseHistoryReportbyid']);

        // 🟢 6. Customers Reports
        Route::get('/customers', [ReportfinanceController::class, 'getAllcustomers']);
        Route::get('/customers-report', [ReportfinanceController::class, 'customerReport']);
        Route::get('/customers/{customerId}/history', [ReportfinanceController::class, 'customerHistoryReport']);

        // 🟢 7. Orders & Invoices
        Route::get('/orders', [ReportfinanceController::class, 'getAllOrders']);
        // Route::get('/invoices/{id}', [ReportfinanceController::class, 'showInvoice']);
        Route::get('/invoices/{id}', [ReportFinanceController::class, 'invoiceDetails']);

        // ⚠️ បញ្ជាក់៖ Parameter Route (/{id}) ត្រូវដាក់នៅខាងក្រោមគេបង្អស់ ដើម្បីការពារកុំឱ្យច្រឡំជាមួយ URL ផ្សេងៗ
        Route::get('/{id}', [ReportfinanceController::class, 'getReportById']);
    });

    Route::apiResource('vendor-invoices', VendorInvoiceController::class);

    // 📦 Routes សម្រាប់ Stock Adjustment & Inventory Status
    Route::get('/stock-adjustments-status', [StockAdjustmentController::class, 'getInventoryStatus']);
    Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store']);

    Route::apiResource('tables', TableController::class);


    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/settings', [SettingController::class, 'index']);
        Route::put('/settings', [SettingController::class, 'update']);
    });

    Route::get('/shifts', [CashShiftController::class, 'index']);
    Route::get('/shifts/current', [CashShiftController::class, 'current']);
    Route::post('/shifts/open', [CashShiftController::class, 'open']);
    Route::post('/shifts/{id}/close', [CashShiftController::class, 'close']);
    Route::post('/shifts/{id}/cash-movement', [CashShiftController::class, 'cashMovement']);


    Route::prefix('/payments')->group(function () {
        Route::get('/', [PaymentController::class, 'index']);
        Route::get('/summary-today', [PaymentController::class, 'summaryToday']);
    });

    Route::get("/category-spending", [CategorySpendingController::class, 'dailyByCategory']);

    Route::middleware('jwt.auth')->prefix('/bank-accounts')->group(function () {
        Route::get('/', [BankController::class, 'index']);
        Route::post('/', [BankController::class, 'store']);
        Route::get('/{bank}', [BankController::class, 'show']);
        Route::put('/{bank}', [BankController::class, 'update']);
        Route::patch('/{bank}/toggle-status', [BankController::class, 'toggleStatus']);
        Route::patch('/{bank}/set-default', [BankController::class, 'setDefault']);
        Route::delete('/{id}', [BankController::class, 'destroy']);
    });

    Route::prefix('/public/tg-orders')->group(function () {
        Route::get('/menu', [TelegramOrderController::class, 'menu']);
        Route::post('/', [TelegramOrderController::class, 'storeHold']);
        Route::get('/holds', [TelegramOrderController::class, 'listHolds']);
        Route::post('/{orderNumber}/complete-hold', [TelegramOrderController::class, 'releaseHold']);
        Route::post('/lock-table', [TelegramOrderController::class, 'lockTable']);
        Route::post('/unlock-table', [TelegramOrderController::class, 'unlockTable']);
    });

    Route::prefix('hr')->middleware('jwt.auth')->group(function () {
        Route::apiResource('departments', DepartmentController::class);
        Route::apiResource('positions', PositionController::class);
        Route::apiResource('employees', EmployeeController::class);
        Route::apiResource('shifts', ShiftController::class);
    });

    Route::prefix('hr')->group(function () {
        Route::get('attendance-logs', [AttendanceLogController::class, 'index']);
        Route::post('attendance-logs', [AttendanceLogController::class, 'store']);
        Route::post('attendance-logs/check-in', [AttendanceLogController::class, 'checkIn']);
        Route::post('attendance-logs/check-out', [AttendanceLogController::class, 'checkOut']);
        Route::put('attendance-logs/{id}', [AttendanceLogController::class, 'update']);
        Route::delete('attendance-logs/{id}', [AttendanceLogController::class, 'destroy']);
    });

    Route::prefix('hr')->group(function () {
        // Leave Balances
        Route::get('leave-balances', [LeaveBalanceController::class, 'index']);
        Route::post('leave-balances', [LeaveBalanceController::class, 'store']);
        Route::put('leave-balances/{id}', [LeaveBalanceController::class, 'update']);
        Route::delete('leave-balances/{id}', [LeaveBalanceController::class, 'destroy']);

        // Leave Requests
        Route::get('leave-requests', [LeaveRequestController::class, 'index']);
        Route::post('leave-requests', [LeaveRequestController::class, 'store']);
        Route::put('leave-requests/{id}', [LeaveRequestController::class, 'update']);
        Route::post('leave-requests/{id}/approve', [LeaveRequestController::class, 'approve']);
        Route::post('leave-requests/{id}/reject', [LeaveRequestController::class, 'reject']);
        Route::delete('leave-requests/{id}', [LeaveRequestController::class, 'destroy']);
    });

    Route::prefix('hr')->group(function () {
        // Public Holidays (PH)
        Route::get('public-holidays', [PublicHolidayController::class, 'index']);
        Route::post('public-holidays', [PublicHolidayController::class, 'store']);
        Route::put('public-holidays/{id}', [PublicHolidayController::class, 'update']);
        Route::delete('public-holidays/{id}', [PublicHolidayController::class, 'destroy']);
    });


    Route::prefix('telegram')->group(function () {
        Route::post('/webhook', [TelegramHrController::class, 'webhook']);
        Route::get('/me', [TelegramHrController::class, 'me']);
        Route::post('/check-in', [TelegramHrController::class, 'checkIn']);
        Route::post('/check-out', [TelegramHrController::class, 'checkOut']);
        Route::post('/leave-request', [TelegramHrController::class, 'requestLeave']);
    });




    Route::middleware('jwt.auth')->prefix('backup')->group(function () {
        Route::get('/download', [BackupController::class, 'download']);
        Route::post('/restore', [BackupController::class, 'restore']);
    });
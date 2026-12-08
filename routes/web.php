<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OutgoingProductController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('home')
        : redirect()->route('login');
});

Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('register', [RegisterController::class, 'register']);

Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    Route::redirect('dashboard', '/home');
    Route::post('/account/password', [LoginController::class, 'updatePassword'])->name('account.password');

    Route::resource('categories', CategoryController::class)->except(['create', 'show']);
    Route::get('/apiCategories', [CategoryController::class, 'apiCategories'])->name('api.categories');
    Route::get('/exportCategoriesAll', [CategoryController::class, 'exportCategoriesAll'])->name('exportPDF.categoriesAll');
    Route::get('/exportCategoriesAllExcel', [CategoryController::class, 'exportExcel'])->name('exportExcel.categoriesAll');

    Route::resource('customers', CustomerController::class)->except(['create', 'show']);
    Route::get('/apiCustomers', [CustomerController::class, 'apiCustomers'])->name('api.customers');
    Route::post('/importCustomers', [CustomerController::class, 'ImportExcel'])->name('import.customers');
    Route::get('/exportCustomersAll', [CustomerController::class, 'exportCustomersAll'])->name('exportPDF.customersAll');
    Route::get('/exportCustomersAllExcel', [CustomerController::class, 'exportExcel'])->name('exportExcel.customersAll');

    Route::resource('sales', SaleController::class)->except(['create', 'show']);
    Route::get('/apiSales', [SaleController::class, 'apiSales'])->name('api.sales');
    Route::post('/importSales', [SaleController::class, 'ImportExcel'])->name('import.sales');
    Route::get('/exportSalesAll', [SaleController::class, 'exportSalesAll'])->name('exportPDF.salesAll');
    Route::get('/exportSalesAllExcel', [SaleController::class, 'exportExcel'])->name('exportExcel.salesAll');

    Route::resource('suppliers', SupplierController::class)->except(['create', 'show']);
    Route::get('/apiSuppliers', [SupplierController::class, 'apiSuppliers'])->name('api.suppliers');
    Route::post('/importSuppliers', [SupplierController::class, 'ImportExcel'])->name('import.suppliers');
    Route::get('/exportSuppliersAll', [SupplierController::class, 'exportSuppliersAll'])->name('exportPDF.suppliersAll');
    Route::get('/exportSuppliersAllExcel', [SupplierController::class, 'exportExcel'])->name('exportExcel.suppliersAll');

    Route::resource('products', ProductController::class)->except(['create']);
    Route::get('/apiProducts', [ProductController::class, 'apiProducts'])->name('api.products');
    Route::get('/exportProductsAll', [ProductController::class, 'exportProductsAll'])->name('exportPDF.productsAll');
    Route::get('/exportProductsAllExcel', [ProductController::class, 'exportExcel'])->name('exportExcel.productsAll');

    Route::resource('purchases', PurchaseController::class)->except(['create', 'show']);
    Route::get('/apiPurchases', [PurchaseController::class, 'apiPurchases'])->name('api.purchases');
    Route::get('/exportPurchasesAll', [PurchaseController::class, 'exportPurchasesAll'])->name('exportPDF.purchasesAll');
    Route::get('/exportPurchasesAllExcel', [PurchaseController::class, 'exportExcel'])->name('exportExcel.purchasesAll');
    Route::get('/exportPurchase/{id}', [PurchaseController::class, 'exportPurchase'])->name('exportPDF.purchase');

    Route::resource('outgoing', OutgoingProductController::class)->except(['create', 'show']);
    Route::get('/apiOutgoing', [OutgoingProductController::class, 'apiOutgoing'])->name('api.outgoing');
    Route::get('/exportOutgoingAll', [OutgoingProductController::class, 'exportOutgoingAll'])->name('exportPDF.outgoingAll');
    Route::get('/exportOutgoingAllExcel', [OutgoingProductController::class, 'exportExcel'])->name('exportExcel.outgoingAll');
    Route::get('/exportOutgoing/{id}', [OutgoingProductController::class, 'exportOutgoing'])->name('exportPDF.outgoing');

    Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stockMovements.index');
    Route::get('/apiStockMovements', [StockMovementController::class, 'apiMovements'])->name('api.stockMovements');
    Route::post('/stock-movements/adjust', [StockMovementController::class, 'adjust'])->name('stockMovements.adjust');
    Route::get('/exportStockMovementsAll', [StockMovementController::class, 'exportPdf'])->name('exportPDF.stockMovementsAll');
    Route::get('/exportStockMovementsAllExcel', [StockMovementController::class, 'exportExcel'])->name('exportExcel.stockMovementsAll');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
    Route::get('/api/search', [ReportController::class, 'globalSearch'])->name('api.globalSearch');

    Route::resource('user', UserController::class)->except(['create', 'show']);
    Route::get('/apiUser', [UserController::class, 'apiUsers'])->name('api.users');
});

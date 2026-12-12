<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/clear-cache', function () {
        Artisan::call('cache:clear');
        Artisan::call('route:clear');

        return "Cache cleared successfully";
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/pending', [OrderController::class, 'pending'])->name('orders.pending');
    Route::get('/orders/complete', [OrderController::class, 'complete'])->name('orders.complete');
    Route::get('/orders/delivered', [OrderController::class, 'delivered'])->name('orders.delivered');
    Route::get('/orders/pending-amount-order', [OrderController::class, 'pendingAmountOrder'])->name('orders.pendingAmountOrder');
    Route::get('/order/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/order/store', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/order/{id}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::post('/order/{id}', [OrderController::class, 'update'])->name('orders.update');
    Route::delete('/order/{id}', [OrderController::class, 'delete'])->name('orders.delete');
    Route::delete('/order/item/{id}', [OrderController::class, 'deleteItem'])->name('orders.item.delete');
    Route::get('/print/{id}', [OrderController::class, 'print'])->name('orders.print');

    // users 
    Route::get('/user', [UserController::class, 'index'])->name('user.index');
    Route::get('/user/create', [UserController::class, 'create'])->name('user.create');
    Route::post('/user/store', [UserController::class, 'store'])->name('user.store');
    Route::get('/user/{id}/edit', [UserController::class, 'edit'])->name('user.edit');
    Route::post('/user/{id}', [UserController::class, 'update'])->name('user.update');
    Route::delete('/user/{id}', [UserController::class, 'destroy'])->name('user.delete');
    Route::post('/user/{id}/toggle', [UserController::class, 'toggle'])->name('user.toggle');


    // customers 
    Route::get('/customer', [CustomerController::class, 'index'])->name('customer.index');
    Route::get('/customer/create', [CustomerController::class, 'create'])->name('customer.create');
    Route::post('/customer/store', [CustomerController::class, 'store'])->name('customer.store');
    Route::get('/customer/{id}/edit', [CustomerController::class, 'edit'])->name('customer.edit');
    Route::post('/customer/{id}', [CustomerController::class, 'update'])->name('customer.update');
    Route::delete('/customer/{id}', [CustomerController::class, 'destroy'])->name('customer.delete');

    //customer orders
    Route::get('/customer/orders/{id}', [CustomerController::class, 'orders'])->name('customer.order');
    Route::get('/customer/order/{id}/create', [CustomerController::class, 'orderCreate'])->name('customer.orders.create');
    Route::post('/customer/order/store', [CustomerController::class, 'orderStore'])->name('customer.orders.store');
    Route::get('/customer/order/{customerId}/{orderId}/edit', [CustomerController::class, 'orderEdit'])->name('customer.orders.edit');
    Route::post('/customer/order/{id}', [CustomerController::class, 'orderUpdate'])->name('customer.orders.update');
    Route::delete('/delete-customer-order/{id}', [CustomerController::class, 'orderDelete'])->name('customer.orders.delete');
    Route::delete('/delete-customer-order-item/{id}', [CustomerController::class, 'orderItemDelete'])->name('customer.orders.item.delete');
    Route::post('/customer-order-payment', [CustomerController::class, 'orderPayment'])->name('customer.orders.payment');

    // particular / items master
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::post('/items/store', [ItemController::class, 'store'])->name('items.store');
    Route::post('/items/quick-store', [ItemController::class, 'quickStore'])->name('items.quickStore');
    Route::post('/items/import-from-orders', [ItemController::class, 'importFromOrders'])->name('items.import');
    Route::post('/items/bulk', [ItemController::class, 'bulk'])->name('items.bulk');
    Route::get('/items/{id}/edit',[ItemController::class, 'edit'])->name('items.edit');
    Route::post('/items/{id}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/items/{id}', [ItemController::class, 'destroy'])->name('items.delete');
    Route::post('/items/{id}/restore', [ItemController::class, 'restore'])->name('items.restore');
    Route::post('/items/{id}/toggle', [ItemController::class, 'toggle'])->name('items.toggle');

    // expenses
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/export', [ExpenseController::class, 'export'])->name('expenses.export');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses/store', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{id}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::post('/expenses/{id}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{id}', [ExpenseController::class, 'delete'])->name('expenses.delete');

    // sale 
    Route::get('/sale', [SaleController::class, 'index'])->name('sale.index');
    Route::get('/sale/create', [SaleController::class, 'create'])->name('sale.create');
    Route::post('/sale/store', [SaleController::class, 'store'])->name('sale.store');
    Route::get('/sale/{id}/edit', [SaleController::class, 'edit'])->name('sale.edit');
    Route::post('/sale/{id}', [SaleController::class, 'update'])->name('sale.update');
    Route::delete('/sale/{id}', [SaleController::class, 'delete'])->name('sale.delete');

    // report 
    Route::get('/report', [ReportController::class, 'index'])->name('report.index');
    Route::get('/report/export', [ReportController::class, 'export'])->name('report.export');
    Route::get('/report/online-payment', [ReportController::class, 'onlinePayment'])->name('report.onlinePayment');
    Route::get('/report/online-payment/export', [ReportController::class, 'onlinePaymentExport'])->name('report.onlinePayment.export');
    Route::get('/report/items', [ItemReportController::class, 'index'])->name('report.items');
    Route::get('/report/items/export', [ItemReportController::class, 'export'])->name('report.items.export');

    // suppliers 
    Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.index');
    Route::get('/supplier/create', [SupplierController::class, 'create'])->name('supplier.create');
    Route::post('/supplier/store', [SupplierController::class, 'store'])->name('supplier.store');
    Route::get('/supplier/{id}/edit', [SupplierController::class, 'edit'])->name('supplier.edit');
    Route::post('/supplier/{id}', [SupplierController::class, 'update'])->name('supplier.update');
    Route::delete('/supplier/{id}', [SupplierController::class, 'destroy'])->name('supplier.delete');

    //supplier items
    Route::get('/supplier/items/{id}', [SupplierController::class, 'items'])->name('supplier.item');
    Route::get('/supplier/items/{id}/create', [SupplierController::class, 'itemCreate'])->name('supplier.item.create');
    Route::post('/supplier/items/store', [SupplierController::class, 'itemStore'])->name('supplier.item.store');
    Route::get('/supplier/items/{guid}/edit/{itemGuid}', [SupplierController::class, 'itemEdit'])->name('supplier.item.edit');
    Route::post('/supplier/item/{itemId}', [SupplierController::class, 'itemUpdate'])->name('supplier.item.update');
    Route::delete('/supplier/item/delete/{id}', [SupplierController::class, 'itemDelete'])->name('supplier.item.delete');
    Route::delete('/supplier/item/detail/delete/{id}', [SupplierController::class, 'itemDetailDelete'])->name('supplier.item.detail.delete');
    Route::post('/supplier-item-payment', [SupplierController::class, 'itemPayment'])->name('supplier.item.payment');
    Route::get('/supplier/items/{id}/export', [SupplierController::class, 'itemsExport'])->name('supplier.item.export');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');

    Route::get('/change-password', [ProfileController::class, 'changePassword'])->name('profile.changePassword');
    Route::post('/change-password', [ProfileController::class, 'changePasswordProcess'])->name('profile.changePasswordProcess');
    // Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

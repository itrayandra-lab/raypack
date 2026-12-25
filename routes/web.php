<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryOrderController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PickController;
use App\Http\Controllers\PoCustomerController;
use App\Http\Controllers\PoSupplierController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/search', SearchController::class)->name('search');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Tombol "+" dokumen turunan. Harus di atas rute {model} supaya "create" tidak dibaca sebagai id.
    Route::get('po-customers/create', [PickController::class, 'order'])->middleware('can:quotations.manage')->name('po-customers.pick');
    Route::get('delivery-orders/create', [PickController::class, 'shipment'])->middleware('can:delivery.manage')->name('delivery-orders.pick');
    Route::get('invoices/create', [PickController::class, 'invoice'])->middleware('can:invoices.create')->name('invoices.pick');
    Route::get('stock/adjust', [PickController::class, 'stock'])->middleware('can:stock.adjust')->name('stock.pick');

    // Master data
    Route::middleware('can:customers.manage')->group(function () {
        Route::resource('customers', CustomerController::class);
    });
    Route::middleware('can:suppliers.manage')->group(function () {
        Route::resource('suppliers', SupplierController::class)->except('show');
    });
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::middleware('can:products.manage')->group(function () {
        Route::resource('products', ProductController::class)->except(['index', 'show']);
    });

    // Stok
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('stock/{product}', [StockController::class, 'show'])->name('stock.show');
    Route::post('stock/{product}', [StockController::class, 'adjust'])->middleware('can:stock.adjust')->name('stock.adjust');

    // Quotation (Sales) dan persetujuan (Owner)
    Route::middleware('can:quotations.manage')->group(function () {
        Route::get('quotations', [QuotationController::class, 'index'])->name('quotations.index');
        Route::get('quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
        Route::get('quotations/previous-price', [QuotationController::class, 'previousPrice'])->name('quotations.previous-price');
        Route::post('quotations', [QuotationController::class, 'store'])->name('quotations.store');
        Route::get('quotations/{quotation}/edit', [QuotationController::class, 'edit'])->name('quotations.edit');
        Route::put('quotations/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
        Route::delete('quotations/{quotation}', [QuotationController::class, 'destroy'])->name('quotations.destroy');
        Route::post('quotations/{quotation}/send', [QuotationController::class, 'send'])->name('quotations.send');
        Route::post('quotations/{quotation}/revise', [QuotationController::class, 'revise'])->name('quotations.revise');
        Route::get('quotations/{quotation}/convert', [QuotationController::class, 'convertForm'])->name('quotations.convert.form');
        Route::post('quotations/{quotation}/convert', [QuotationController::class, 'convert'])->name('quotations.convert');
        Route::post('quotations/{quotation}/approve', [QuotationController::class, 'approve'])->name('quotations.approve');
    });
    Route::get('quotations/{quotation}', [QuotationController::class, 'show'])->middleware('can:quotations.view')->name('quotations.show');
    Route::get('quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->middleware('can:quotations.manage')->name('quotations.pdf');
    Route::middleware('can:quotations.reject')->group(function () {
        Route::post('quotations/{quotation}/reject', [QuotationController::class, 'reject'])->name('quotations.reject');
    });

    // PO Customer (Sales Order)
    Route::get('po-customers', [PoCustomerController::class, 'index'])->name('po-customers.index');
    Route::get('po-customers/{poCustomer}', [PoCustomerController::class, 'show'])->name('po-customers.show');
    Route::get('po-customers/{poCustomer}/attachment', [PoCustomerController::class, 'attachment'])->middleware('can:po-customers.file')->name('po-customers.attachment');
    Route::post('po-customers/{poCustomer}/cancel', [PoCustomerController::class, 'cancel'])->middleware('can:po-customers.cancel')->name('po-customers.cancel');

    // PO Supplier (Purchase Order)
    Route::middleware('can:po-suppliers.manage')->get('po-suppliers/create/{poCustomer?}', [PoSupplierController::class, 'create'])->name('po-suppliers.create');
    Route::middleware('can:po-suppliers.view')->group(function () {
        Route::get('po-suppliers', [PoSupplierController::class, 'index'])->name('po-suppliers.index');
        Route::get('po-suppliers/{poSupplier}', [PoSupplierController::class, 'show'])->name('po-suppliers.show');
    });
    Route::middleware('can:po-suppliers.manage')->group(function () {
        Route::post('po-suppliers', [PoSupplierController::class, 'store'])->name('po-suppliers.store');
        Route::post('po-suppliers/{poSupplier}/receive', [PoSupplierController::class, 'receive'])->name('po-suppliers.receive');
        Route::post('po-suppliers/{poSupplier}/cancel', [PoSupplierController::class, 'cancel'])->name('po-suppliers.cancel');
        Route::post('po-suppliers/{poSupplier}/order', [PoSupplierController::class, 'order'])->name('po-suppliers.order');
    });
    Route::middleware('can:po-suppliers.pay')->group(function () {
        Route::post('po-suppliers/{poSupplier}/payments', [PoSupplierController::class, 'pay'])->name('po-suppliers.pay');
        Route::post('po-suppliers/{poSupplier}/payments/{payment}/void', [PoSupplierController::class, 'voidPayment'])->name('po-suppliers.payments.void');
    });
    Route::get('po-suppliers/{poSupplier}/pdf', [PoSupplierController::class, 'pdf'])->middleware('can:po-suppliers.manage')->name('po-suppliers.pdf');

    // Surat Jalan
    Route::middleware('can:delivery.manage')->group(function () {
        Route::get('delivery-orders/create/{poCustomer}', [DeliveryOrderController::class, 'create'])->name('delivery-orders.create');
        Route::post('delivery-orders/{poCustomer}', [DeliveryOrderController::class, 'store'])->name('delivery-orders.store');
        Route::delete('delivery-orders/{deliveryOrder}', [DeliveryOrderController::class, 'destroy'])->name('delivery-orders.destroy');
        Route::post('delivery-orders/{deliveryOrder}/status', [DeliveryOrderController::class, 'updateStatus'])->name('delivery-orders.status');
    });
    Route::get('delivery-orders', [DeliveryOrderController::class, 'index'])->middleware('can:delivery.view')->name('delivery-orders.index');
    Route::get('delivery-orders/{deliveryOrder}', [DeliveryOrderController::class, 'show'])->middleware('can:delivery.view')->name('delivery-orders.show');
    Route::get('delivery-orders/{deliveryOrder}/pdf', [DeliveryOrderController::class, 'pdf'])->middleware('can:delivery.manage')->name('delivery-orders.pdf');

    // Invoice
    Route::middleware('can:invoices.create')->group(function () {
        Route::get('invoices/create/{poCustomer}', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('invoices/{poCustomer}', [InvoiceController::class, 'store'])->name('invoices.store');
    });
    Route::get('invoices', [InvoiceController::class, 'index'])->middleware('can:invoices.view')->name('invoices.index');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->middleware('can:invoices.view')->name('invoices.show');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->middleware('can:invoices.view')->name('invoices.pdf');
    Route::middleware('can:invoices.manage')->group(function () {
        Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
        Route::post('invoices/{invoice}/verify', [InvoiceController::class, 'verify'])->name('invoices.verify');
        Route::post('invoices/{invoice}/payment', [InvoiceController::class, 'payment'])->name('invoices.payment');
        Route::post('invoices/{invoice}/payments/{payment}/void', [InvoiceController::class, 'voidPayment'])->name('invoices.payments.void');
        Route::post('invoices/{invoice}/jis', [InvoiceController::class, 'jis'])->name('invoices.jis');
        Route::post('invoices/{invoice}/charges', [InvoiceController::class, 'addCharge'])->name('invoices.charges.store');
        Route::delete('invoices/{invoice}/charges/{charge}', [InvoiceController::class, 'removeCharge'])->name('invoices.charges.destroy');
    });

    // Laporan (Owner & Finance)
    Route::middleware('can:reports.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('profit', [ReportController::class, 'profit'])->name('profit');
        Route::get('jis', [ReportController::class, 'jis'])->name('jis');
        Route::get('zizah', [ReportController::class, 'zizah'])->name('zizah');
        Route::get('receivables', [ReportController::class, 'receivables'])->name('receivables');
        Route::get('payables', [ReportController::class, 'payables'])->name('payables');
    });

    // Pengaturan JIS & margin standar (Owner)
    Route::middleware('can:admin')->group(function () {
        Route::get('access', [AccessController::class, 'edit'])->name('access.edit');
        Route::put('access', [AccessController::class, 'update'])->name('access.update');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::resource('users', UserController::class)->except('show');
        Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
    });
});

<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryOrderController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PoCustomerController;
use App\Http\Controllers\PoSupplierController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Master data
    Route::middleware('role:owner|sales')->group(function () {
        Route::resource('customers', CustomerController::class)->except('show');
    });
    Route::middleware('role:owner|purchasing')->group(function () {
        Route::resource('suppliers', SupplierController::class)->except('show');
    });
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::middleware('role:owner|purchasing')->group(function () {
        Route::resource('products', ProductController::class)->except(['index', 'show']);
    });

    // Quotation (Sales) dan persetujuan (Owner)
    Route::middleware('role:owner|sales')->group(function () {
        Route::get('quotations', [QuotationController::class, 'index'])->name('quotations.index');
        Route::get('quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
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
    Route::get('quotations/{quotation}', [QuotationController::class, 'show'])->middleware('role:owner|sales|finance')->name('quotations.show');
    Route::get('quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->middleware('role:owner|sales')->name('quotations.pdf');
    Route::middleware('role:owner')->group(function () {
        Route::post('quotations/{quotation}/reject', [QuotationController::class, 'reject'])->name('quotations.reject');
    });

    // PO Customer (Sales Order)
    Route::get('po-customers', [PoCustomerController::class, 'index'])->name('po-customers.index');
    Route::get('po-customers/{poCustomer}', [PoCustomerController::class, 'show'])->name('po-customers.show');

    // PO Supplier (Purchase Order)
    Route::middleware('role:owner|purchasing')->get('po-suppliers/create/{poCustomer?}', [PoSupplierController::class, 'create'])->name('po-suppliers.create');
    Route::middleware('role:owner|purchasing|finance')->group(function () {
        Route::get('po-suppliers', [PoSupplierController::class, 'index'])->name('po-suppliers.index');
        Route::get('po-suppliers/{poSupplier}', [PoSupplierController::class, 'show'])->name('po-suppliers.show');
    });
    Route::middleware('role:owner|purchasing')->group(function () {
        Route::post('po-suppliers', [PoSupplierController::class, 'store'])->name('po-suppliers.store');
        Route::post('po-suppliers/{poSupplier}/receive', [PoSupplierController::class, 'receive'])->name('po-suppliers.receive');
        Route::post('po-suppliers/{poSupplier}/order', [PoSupplierController::class, 'order'])->name('po-suppliers.order');
    });
    Route::get('po-suppliers/{poSupplier}/pdf', [PoSupplierController::class, 'pdf'])->middleware('role:owner|purchasing')->name('po-suppliers.pdf');

    // Surat Jalan
    Route::middleware('role:owner|sales')->group(function () {
        Route::get('delivery-orders/create/{poCustomer}', [DeliveryOrderController::class, 'create'])->name('delivery-orders.create');
        Route::post('delivery-orders/{poCustomer}', [DeliveryOrderController::class, 'store'])->name('delivery-orders.store');
        Route::post('delivery-orders/{deliveryOrder}/status', [DeliveryOrderController::class, 'updateStatus'])->name('delivery-orders.status');
    });
    Route::get('delivery-orders', [DeliveryOrderController::class, 'index'])->middleware('role:owner|sales|finance')->name('delivery-orders.index');
    Route::get('delivery-orders/{deliveryOrder}', [DeliveryOrderController::class, 'show'])->middleware('role:owner|sales|finance')->name('delivery-orders.show');
    Route::get('delivery-orders/{deliveryOrder}/pdf', [DeliveryOrderController::class, 'pdf'])->middleware('role:owner|sales')->name('delivery-orders.pdf');

    // Invoice
    Route::middleware('role:owner|sales')->group(function () {
        Route::get('invoices/create/{poCustomer}', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('invoices/{poCustomer}', [InvoiceController::class, 'store'])->name('invoices.store');
    });
    Route::get('invoices', [InvoiceController::class, 'index'])->middleware('role:owner|sales|finance')->name('invoices.index');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->middleware('role:owner|sales|finance')->name('invoices.show');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->middleware('role:owner|sales|finance')->name('invoices.pdf');
    Route::middleware('role:owner|finance')->group(function () {
        Route::post('invoices/{invoice}/verify', [InvoiceController::class, 'verify'])->name('invoices.verify');
        Route::post('invoices/{invoice}/payment', [InvoiceController::class, 'payment'])->name('invoices.payment');
        Route::post('invoices/{invoice}/jis', [InvoiceController::class, 'jis'])->name('invoices.jis');
    });

    // Laporan (Owner & Finance)
    Route::middleware('role:owner|finance')->prefix('reports')->name('reports.')->group(function () {
        Route::get('profit', [ReportController::class, 'profit'])->name('profit');
        Route::get('jis', [ReportController::class, 'jis'])->name('jis');
        Route::get('zizah', [ReportController::class, 'zizah'])->name('zizah');
    });

    // Pengaturan JIS & margin standar (Owner)
    Route::middleware('role:owner')->group(function () {
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});

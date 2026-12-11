<?php

use App\Http\Controllers\Admin\AI\CustomAiController;
use App\Http\Controllers\Admin\AI\ScanQrController;
use App\Http\Controllers\Admin\CRM\BrandController;
use App\Http\Controllers\Admin\CRM\CustomerAddressController;
use App\Http\Controllers\Admin\CRM\CustomerContactController;
use App\Http\Controllers\Admin\CRM\CustomerController;
use App\Http\Controllers\Admin\Costing\HppCalculationController;
use App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController;
use App\Http\Controllers\Admin\DeliveryNote\FeedbackController;
use App\Http\Controllers\Admin\DeliveryNote\MonitorController;
use App\Http\Controllers\Admin\DeliveryNote\SuratJalanController;
use App\Http\Controllers\Admin\Finance\CashFlowController;
use App\Http\Controllers\Admin\Finance\ConverterController;
use App\Http\Controllers\Admin\Finance\InvoiceController;
use App\Http\Controllers\Admin\Finance\PoChangeRequestController;
use App\Http\Controllers\Admin\Finance\PoProdukController;
use App\Http\Controllers\Admin\Finance\PoSignoffController;
use App\Http\Controllers\Admin\Finance\PurchaseOrderController;
use App\Http\Controllers\Admin\Finance\PurchaseOrderPdfController;
use App\Http\Controllers\Admin\Finance\PurchaseOrderRequestController;
use App\Http\Controllers\Admin\Finance\RawHargaController;
use App\Http\Controllers\Admin\Finance\SalesOrderController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LogisticsLab\IngredientFunctionController;
use App\Http\Controllers\Admin\LogisticsLab\IngredientInciMapController;
use App\Http\Controllers\Admin\LogisticsLab\IngredientMasterController;
use App\Http\Controllers\Admin\LogisticsLab\IngredientsTechnicalController;
use App\Http\Controllers\Admin\LogisticsLab\MaterialController;
use App\Http\Controllers\Admin\LogisticsLab\PackagingTypeController;
use App\Http\Controllers\Admin\LogisticsLab\PenerimaanBarangController;
use App\Http\Controllers\Admin\LogisticsLab\ResourceMachineController;
use App\Http\Controllers\Admin\LogisticsLab\SupplierController;
use App\Http\Controllers\Admin\LogisticsLab\UomController;
use App\Http\Controllers\Admin\LogisticsLab\WarehouseController;
use App\Http\Controllers\Admin\Marketing\BpomController;
use App\Http\Controllers\Admin\Marketing\GuidanceController;
use App\Http\Controllers\Admin\Halal\HalalController;
use App\Http\Controllers\Admin\Marketing\SampleRequestController as MarketingSampleRequestController;
use App\Http\Controllers\Admin\MasterData\AttributeController;
use App\Http\Controllers\Admin\MasterData\AttributeGroupController;
use App\Http\Controllers\Admin\MasterData\BankAccountController;
use App\Http\Controllers\Admin\MasterData\BankController;
use App\Http\Controllers\Admin\MasterData\CompanyController;
use App\Http\Controllers\Admin\MasterData\DivisionController;
use App\Http\Controllers\Admin\MasterData\EmployeeController;
use App\Http\Controllers\Admin\MasterData\EmployeeInventoryController;
use App\Http\Controllers\Admin\MasterData\PackagingMasterController;
use App\Http\Controllers\Admin\MasterData\ProductController;
use App\Http\Controllers\Admin\McpAccessController;
use App\Http\Controllers\Admin\Messaging\ContextualMessageController;
use App\Http\Controllers\Admin\Ppic\KopBatchRecordController;
use App\Http\Controllers\Admin\Ppic\MixingController;
use App\Http\Controllers\Admin\Ppic\FillingController;
use App\Http\Controllers\Admin\Ppic\FillingQcCheckController;
use App\Http\Controllers\Admin\Ppic\PpicFormulaRevisionController;
use App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController;
use App\Http\Controllers\Admin\Ppic\PpicPackagingCheckController;
use App\Http\Controllers\Admin\Ppic\PenimbanganController;
use App\Http\Controllers\Admin\Ppic\ProduksiController;
use App\Http\Controllers\Admin\Ppic\RuahanQcController;
use App\Http\Controllers\Admin\PreDevelopment\PrototypeRequestController;
use App\Http\Controllers\Admin\PreDevelopment\SampleRequestController as AdminSampleRequestController;
use App\Http\Controllers\Admin\Purchasing\ProcurementOrderController;
use App\Http\Controllers\Admin\Purchasing\ProcurementOrderPdfController;
use App\Http\Controllers\Admin\Purchasing\PurchaseRequestController;
use App\Http\Controllers\Admin\Registration\FormulationIncinameController;
use App\Http\Controllers\Admin\Registration\HkiController;
use App\Http\Controllers\Admin\Registration\TrackingNotificationController;
use App\Http\Controllers\Admin\Report\SampleRequestReportController;
use App\Http\Controllers\Admin\RnD\FormulaController;
use App\Http\Controllers\Admin\RnD\FormulaDetailController;
use App\Http\Controllers\Admin\RnD\CustomerRequestPriceFormulaController;
use App\Http\Controllers\Admin\RnD\FormulaProcedureController;
use App\Http\Controllers\Admin\RnD\FormulaSpecificationController;
use App\Http\Controllers\Admin\RnD\FormulationVerificationController;
use App\Http\Controllers\Admin\RnD\MonitoringRnDController;
use App\Http\Controllers\Admin\RnD\ProcedureController;
use App\Http\Controllers\Admin\RnD\StabilityDetailController;
use App\Http\Controllers\Admin\RnD\StabilityFileController;
use App\Http\Controllers\Admin\RnD\StabilityHeaderController;
use App\Http\Controllers\Admin\RnD\ProductApprovalController;
use App\Http\Controllers\Admin\RnD\ProductApprovalPrintController;
use App\Http\Controllers\Admin\RnD\ProductCategoryController;
use App\Http\Controllers\Admin\RnD\SampleRequestController as RndSampleRequestController;
use App\Http\Controllers\Admin\RnD\ExpiredProductController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\TestingNotificationController;
use App\Http\Controllers\Admin\UploadImageEditor;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\Warehouse\GudangBBController;
use App\Http\Controllers\Admin\Warehouse\GudangBKController;
use App\Http\Controllers\Admin\Warehouse\GudangPJController;
use App\Http\Controllers\Admin\Warehouse\GudangRuahanController;
use App\Http\Controllers\Admin\Warehouse\PenerimaanDariPoController;
use App\Http\Controllers\Admin\Warehouse\PpicBookingController;
use App\Http\Controllers\Admin\Warehouse\QcController;
use App\Http\Controllers\Admin\Warehouse\ReturBarangController;
use App\Http\Controllers\Admin\Warehouse\ReturBarangKemasanController;
use App\Http\Controllers\Admin\Warehouse\StockMovementController;
use App\Http\Controllers\Admin\Warehouse\StokAwalController;
use App\Http\Controllers\Admin\Ppic\BulkStockController;
use App\Http\Controllers\Admin\Qc\CoaProdukJadiController;
use App\Http\Controllers\Admin\Qc\QcSpecificationController;
use App\Http\Controllers\Admin\Ppic\SekunderController;
use App\Http\Controllers\Admin\Ppic\SekunderLabelController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Client\InterfaceController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Public\EmployeeInventoryController as PublicEmployeeInventoryController;
use App\Http\Controllers\Public\GuidancePublicController;
use App\Http\Controllers\Public\InvoiceUploadController;
use App\Http\Controllers\Public\StabilityShareController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;





Route::get('/', [LoginController::class , 'showLoginForm']);
Route::get('/pending', [InterfaceController::class , 'pending']);

Route::get('/verify/{code?}', [VerificationController::class , 'verify'])->name('verification.verify');
Route::get('/verify/{code}/print', [VerificationController::class , 'printPdf'])->name('verification.print');

# Public Customer Sign for Product Approval
Route::get('/approval/{approval}/customer-sign/{token}', [ProductApprovalController::class , 'customerSignPage'])->name('public.product-approval.customer-sign');
Route::post('/approval/{approval}/customer-sign/{token}', [ProductApprovalController::class , 'customerSignSubmit'])->name('public.product-approval.customer-sign.submit');

# Public Customer Sign for Purchase Order
Route::post('/po/{po}/customer-sign/{token}',           [PoSignoffController::class, 'customerSignSubmit'])->name('public.po.customer-sign.submit');
Route::get('/po/{po}/customer-sign/{token}',            [PoSignoffController::class, 'customerSignPage'])->name('public.po.customer-sign');

# Public Surat Jalan: terima + tanda tangan penerima via kode verifikasi (tanpa login)
Route::get('/s/sj/{code}',        [SuratJalanController::class, 'publicPage'])->name('public.surat-jalan.receive');
Route::post('/s/sj/{code}/sign',  [SuratJalanController::class, 'publicSign'])->name('public.surat-jalan.sign')->middleware('throttle:10,1');
Route::get('/q/{token}', [\App\Http\Controllers\Admin\Costing\QuotationController::class, 'publicPage'])->name('public.quotation');
Route::post('/q/{token}/items/{item}/feedback', [\App\Http\Controllers\Admin\Costing\QuotationController::class, 'publicFeedback'])->name('public.quotation.feedback')->middleware('throttle:30,1');
Route::post('/s/sj/{code}/compress-photo', [SuratJalanController::class, 'compressReceiverPhoto'])
    ->name('public.surat-jalan.receive-compress-photo')
    ->middleware('throttle:20,1');

# Public Surat Jalan: konfirmasi driver via kode verifikasi (tanpa login, QR tetap)
Route::get('/s/sjd/{code}',       [SuratJalanController::class, 'publicDriverPage'])->name('public.surat-jalan.driver');
Route::post('/s/sjd/{code}/sign', [SuratJalanController::class, 'publicDriverSign'])->name('public.surat-jalan.driver-sign');
Route::post('/s/sjd/{code}/compress-photo', [SuratJalanController::class, 'compressPhoto'])
    ->name('public.surat-jalan.driver-compress-photo')
    ->middleware('throttle:20,1');

# Public Surat Jalan: tanda tangan Gudang / QC via QR masing-masing (tanpa login)
Route::get('/s/sj-{role}/{code}',       [SuratJalanController::class, 'publicRolePage'])->name('public.surat-jalan.role-sign');
Route::post('/s/sj-{role}/{code}/sign', [SuratJalanController::class, 'publicRoleSign'])->name('public.surat-jalan.role-sign-submit')->middleware('throttle:10,1');
Route::post('/s/sj-{role}/{code}/compress-photo', [SuratJalanController::class, 'compressRolePhoto'])
    ->name('public.surat-jalan.role-compress-photo')
    ->middleware('throttle:20,1');

# Public Surat Jalan: daftar nama karyawan untuk dropdown (rate limited)
Route::get('/s/sj-{role}/{code}/employees', [SuratJalanController::class, 'employeeNames'])
    ->name('public.surat-jalan.employee-names')
    ->middleware('throttle:public-employee-names');

# Public Invoice Upload Bukti Pembayaran
Route::get('/invoice/{invoiceId}/upload-payment/{token}',   [InvoiceUploadController::class, 'show'])->name('public.invoice.upload');
Route::post('/invoice/{invoiceId}/upload-payment/{token}',  [InvoiceUploadController::class, 'submit'])->name('public.invoice.upload.submit');

# Public Stability Test: lihat + upload file via token share (tanpa login, tanpa hapus)
Route::get('/s/stab/{token}',         [StabilityShareController::class, 'show'])->name('public.stability.share');
Route::post('/s/stab/{token}/upload', [StabilityShareController::class, 'upload'])->name('public.stability.share.upload')->middleware('throttle:20,1');
Route::post('/s/stab/{token}/compress', [StabilityShareController::class, 'compress'])->name('public.stability.share.compress')->middleware('throttle:40,1');
Route::post('/s/stab/{token}/rotate', [StabilityShareController::class, 'rotateImage'])->name('public.stability.share.rotate')->middleware('throttle:40,1');

# Public Dus Sekunder: scan QR label dus tanpa login (1 URL untuk internal & eksternal).
# Login → redirect ke portal (/portal/ppic/sekunder-label/dus/{uuid}); tanpa login → halaman verifikasi publik (live dari ERP).
Route::get('/s/dus/{uuid}', [\App\Http\Controllers\Admin\Ppic\ScanController::class, 'showByUuid'])->name('public.dus.show');

# Language Switcher
Route::get('/language/{locale}', [LanguageController::class , 'switch'])->name('language.switch');

# Public Guidance
Route::prefix('guidance')->name('public.guidance.')->group(function () {
    Route::get('{token}',                               [GuidancePublicController::class, 'show'])->name('show');
    Route::post('{token}/update',                       [GuidancePublicController::class, 'update'])->name('update');
    Route::post('{token}/upload-image',                 [GuidancePublicController::class, 'uploadImage'])->name('upload-image');
    Route::get('{token}/pdf',                           [GuidancePublicController::class, 'printPdf'])->name('pdf');
});

# Public Employee Inventory (tanpa login)
Route::get('/inventaris-karyawan', [PublicEmployeeInventoryController::class, 'create'])->name('public.employee-inventory.create');
Route::post('/inventaris-karyawan', [PublicEmployeeInventoryController::class, 'store'])->name('public.employee-inventory.store')->middleware('throttle:20,1');

# Auth
Route::group(['prefix' => 'portal', 'controller' => LoginController::class], function () {
    Route::get('/login', 'showLoginForm')->name('login');
    Route::post('/login', 'login')->name('portal.login.submit')->middleware('throttle:10,1');
    Route::post('/logout', 'logout')->name('portal.logout');
    Route::get('/auth/google', 'redirectToGoogle')->name('google.login');
    Route::get('/auth/google/callback', 'handleGoogleCallback')->name('google.callback');
});

# Portal
Route::group(['prefix' => 'portal', 'middleware' => ['auth']], function () {

    Route::get('home', [HomeController::class , 'index'])->name('admin.dashboard')->middleware('permission:view dashboard');
    Route::post('notifications/clear-all', [HomeController::class , 'clearAllNotifications'])->name('notifications.clear-all');
    Route::delete('notifications/delete-all', [HomeController::class , 'deleteAllNotifications'])->name('notifications.delete-all');
    Route::get('notifications/load-more', [HomeController::class , 'loadMoreNotifications'])->name('notifications.load-more');
    Route::post('notifications/test-broadcast', [HomeController::class , 'testBroadcast'])->name('notifications.test-broadcast');

    Route::get('testing-notification', [TestingNotificationController::class, 'index'])->name('testing-notification.index');
    Route::post('testing-notification/send', [TestingNotificationController::class, 'send'])->name('testing-notification.send');

    # Image Handler
    Route::group(['prefix' => 'image', 'controller' => UploadImageEditor::class], function () {
        Route::post('upload-image', 'uploadImage')->name('uploadImage');
        Route::post('delete-image', 'deleteImage')->name('deleteImage');
    });

    # MCP Akses (daftar token akses MCP / OAuth)
    Route::get('mcp-access', [McpAccessController::class, 'index'])
        ->name('mcp-access.index')
        ->middleware('permission:view mcp access');
    Route::post('mcp-access/{token}/revoke', [McpAccessController::class, 'revoke'])
        ->name('mcp-access.revoke')
        ->middleware('permission:revoke mcp access');

    # User management
    Route::group(['prefix' => 'users', 'controller' => UserController::class], function () {
        Route::get('/', 'index')->name('users.index')->middleware('permission:view users');
        Route::get('/create', 'create')->name('users.create')->middleware('permission:create users');
        Route::post('/', 'store')->name('users.store')->middleware('permission:create users');
        Route::get('/{user}/edit', 'edit')->name('users.edit')->middleware('permission:edit users');
        Route::put('/{id}', 'update')->name('users.update')->middleware('permission:edit users');
        Route::delete('/{user}', 'destroy')->name('users.destroy')->middleware('permission:delete users');
        Route::get('/employee/{id}', 'getEmployeeData')->name('users.employee.data');
        Route::get('/{user}/companies', 'manageCompanies')->name('users.companies')->middleware('permission:edit users');
        Route::post('/{user}/companies', 'updateCompanies')->name('users.companies.update')->middleware('permission:edit users');
        Route::post('/switch-company', 'switchCompany')->name('users.switch.company');
        Route::get('profil', 'profil')->name('users.profil');
        Route::put('profil/update', 'profilUpdate')->name('users.profilUpdate');
        Route::put('profil/avatar', 'updateAvatar')->name('users.avatar.update');
        Route::put('profil/signature', 'updateSignature')->name('users.signature.update');
    });

    # Notifications
    Route::post('/notifications/{id}/mark-as-read', [NotificationController::class , 'markAsRead'])->name('notifications.mark-as-read');

    # Users search (for share modal)
    Route::get('/users/search', [App\Http\Controllers\Admin\UserController::class, 'search'])->name('users.search');

    # Role management
    Route::group(['prefix' => 'roles', 'controller' => RolePermissionController::class , 'middleware' => ['auth', 'permission:manage roles']], function () {
        Route::get('/', 'indexRoles')->name('roles.index');
        Route::get('/create', 'createRole')->name('roles.create');
        Route::post('/', 'storeRole')->name('roles.store');
        Route::get('/{role}/edit', 'editRole')->name('roles.edit');
        Route::put('/{role}', 'updateRole')->name('roles.update');
        Route::delete('/{role}', 'destroyRole')->name('roles.destroy');
        Route::get('/{role}/ai', 'editAi')->name('roles.ai');
        Route::post('/{role}/ai', 'updateAi')->name('roles.ai.update');
    });

    # Permission management
    Route::group(['prefix' => 'permissions', 'controller' => RolePermissionController::class , 'middleware' => ['auth', 'permission:manage permissions']], function () {
        Route::get('/', 'indexPermissions')->name('permissions.index');
        Route::get('/export', 'export')->name('permissions.export');
        Route::get('/template/download', 'downloadTemplate')->name('permissions.download-template');
        Route::post('/import', 'import')->name('permissions.import');
        Route::get('/import/instructions', 'getImportInstructions')->name('permissions.import.instructions');
        Route::get('/create', 'createPermission')->name('permissions.create');
        Route::post('/', 'storePermission')->name('permissions.store');
        Route::get('/{permission}/edit', 'editPermission')->name('permissions.edit');
        Route::put('/{permission}', 'updatePermission')->name('permissions.update');
        Route::delete('/{permission}', 'destroyPermission')->name('permissions.destroy');
    });

    # Company management
    Route::resource('companies', CompanyController::class)->middleware('permission:view companies');
    Route::get('companies-template/download', [CompanyController::class , 'downloadTemplate'])->name('companies.template.download');
    Route::post('companies-import/process', [CompanyController::class , 'import'])->name('companies.import');
    Route::get('companies-import/instructions', [CompanyController::class , 'getImportInstructions'])->name('companies.import.instructions');

    # Bank management - API only (no view index)
    Route::get('banks/list', [BankController::class , 'list'])->name('banks.list');
    Route::get('banks/{id}', [BankController::class , 'show'])->name('banks.show');
    Route::post('banks', [BankController::class , 'store'])->name('banks.store');
    Route::put('banks/{id}', [BankController::class , 'update'])->name('banks.update');
    Route::delete('banks/{id}', [BankController::class , 'destroy'])->name('banks.destroy');

    # Bank Account management (global - dipakai dari menu company, karyawan, supplier, customer)
    Route::get('bank-accounts', [BankAccountController::class , 'index'])->name('bank-accounts.index');
    Route::post('bank-accounts', [BankAccountController::class , 'store'])->name('bank-accounts.store');
    Route::put('bank-accounts/{id}', [BankAccountController::class , 'update'])->name('bank-accounts.update');
    Route::delete('bank-accounts/{id}', [BankAccountController::class , 'destroy'])->name('bank-accounts.destroy');

    # Division management
    Route::resource('divisions', DivisionController::class)->middleware('permission:view divisions');
    Route::get('divisions-template/download', [DivisionController::class , 'downloadTemplate'])->name('divisions.template.download');
    Route::post('divisions-import/process', [DivisionController::class , 'import'])->name('divisions.import');
    Route::get('divisions-import/instructions', [DivisionController::class , 'getImportInstructions'])->name('divisions.import.instructions');

    # Employee management
    Route::resource('employees', EmployeeController::class)->middleware('permission:view employees');
    Route::get('employees/template/download', [EmployeeController::class , 'downloadTemplate'])->name('employees.template.download');
    Route::post('employees/import', [EmployeeController::class , 'import'])->name('employees.import');
    Route::get('employees/import/instructions', [EmployeeController::class , 'getImportInstructions'])->name('employees.import.instructions');

    # Employee inventory management
    Route::get('employee-inventories', [EmployeeInventoryController::class, 'index'])->name('employee-inventories.index')->middleware('permission:view employees');
    Route::get('employee-inventories/{employeeInventory}', [EmployeeInventoryController::class, 'show'])->name('employee-inventories.show')->middleware('permission:view employees');
    Route::delete('employee-inventories/{employeeInventory}', [EmployeeInventoryController::class, 'destroy'])->name('employee-inventories.destroy')->middleware('permission:delete employees');

    # Product management
    Route::resource('products', ProductController::class)->middleware('permission:view products');
    Route::get('products-search-formulations', [ProductController::class , 'searchFormulations'])->name('products.search-formulations');
    Route::get('products-search-brands-by-customer', [ProductController::class , 'searchBrandsByCustomer'])->name('products.search-brands-by-customer');
    Route::get('products-search-categories', [ProductController::class , 'searchCategories'])->name('products.search-categories');
    Route::post('products-store-category', [ProductController::class , 'storeCategory'])->name('products.store-category');
    Route::post('products-store-brand', [ProductController::class , 'storeBrand'])->name('products.store-brand');
    Route::get('products-search-uoms', [ProductController::class , 'searchUoms'])->name('products.search-uoms');
    Route::get('products/{product}/monitoring', [ProductController::class , 'monitoring'])->name('products.monitoring');
    Route::get('products/{product}/monitoring/{step}', [ProductController::class , 'monitoringDetail'])->name('products.monitoring-detail');
    Route::get('products/{product}/monitoring-purchase-orders', [ProductController::class , 'monitoringPurchaseOrders'])->name('products.monitoring-purchase-orders');
    Route::get('products/{product}/monitoring-purchase-orders/{po}/invoices', [ProductController::class , 'monitoringPurchaseOrderInvoices'])->name('products.monitoring-po-invoices');
    Route::get('products/{product}/monitoring-product-history/{type}', [ProductController::class , 'monitoringProductHistory'])->name('products.monitoring-product-history');
    Route::post('products-store-uom', [ProductController::class , 'storeUom'])->name('products.store-uom');
    Route::post('products/{product}/restore', [ProductController::class , 'restore'])->name('products.restore');
    Route::get('products-get-bpom-by-formula', [ProductController::class , 'getBpomByFormula'])->name('products.get-bpom-by-formula');
    Route::post('products-quick-store', [ProductController::class , 'quickStore'])->name('products.quick-store');
    Route::get('products-search-existing', [ProductController::class , 'searchExisting'])->name('products.search-existing');

    # Attribute Management
    Route::resource('attribute-groups', AttributeGroupController::class)->middleware('permission:view attribute groups');
    Route::get('attribute-groups-export', [AttributeGroupController::class , 'export'])->name('attribute-groups.export');
    Route::get('attribute-groups-template', [AttributeGroupController::class , 'downloadTemplate'])->name('attribute-groups.template');
    Route::post('attribute-groups-import', [AttributeGroupController::class , 'import'])->name('attribute-groups.import');
    Route::resource('attributes', AttributeController::class)->middleware('permission:view attributes');

    # CRM management
    // Harus sebelum resource agar tidak tertangkap route customers/{customer}.
    Route::get('customers/code-preview', [CustomerController::class, 'codePreview'])->name('customers.code-preview')->middleware('permission:view customers');
    Route::resource('customers', CustomerController::class)->middleware('permission:view customers');
    Route::get('customers/template/download', [CustomerController::class , 'downloadTemplate'])->name('customers.template.download');
    Route::post('customers/import', [CustomerController::class , 'import'])->name('customers.import');
    Route::get('customers/import/instructions', [CustomerController::class , 'getImportInstructions'])->name('customers.import.instructions');
    Route::get('customers/by-company', [CustomerController::class , 'getByCompany'])->name('customers.by-company');

    Route::get('customer-addresses', [CustomerAddressController::class, 'index'])->name('customer-addresses.index');
    Route::post('customer-addresses', [CustomerAddressController::class, 'store'])->name('customer-addresses.store');
    Route::put('customer-addresses/{id}', [CustomerAddressController::class, 'update'])->name('customer-addresses.update');
    Route::delete('customer-addresses/{id}', [CustomerAddressController::class, 'destroy'])->name('customer-addresses.destroy');

    Route::resource('customer-contacts', CustomerContactController::class)->middleware('permission:view customer contacts');
    Route::get('customer-contacts/template/download', [CustomerContactController::class , 'downloadTemplate'])->name('customer-contacts.template.download');
    Route::post('customer-contacts/import', [CustomerContactController::class , 'import'])->name('customer-contacts.import');
    Route::get('customer-contacts/import/instructions', [CustomerContactController::class , 'getImportInstructions'])->name('customer-contacts.import.instructions');
    Route::get('customer-contacts/brands/{customerId}', [CustomerContactController::class, 'getBrandsByCustomer'])->name('customer-contacts.brands');
    Route::get('customer-contacts/{id}/brands', [CustomerContactController::class, 'getContactBrands'])->name('customer-contacts.contact-brands');

    Route::resource('brands', BrandController::class)->middleware('permission:view brands');
    Route::get('brands/template/download', [BrandController::class , 'downloadTemplate'])->name('brands.template.download');
    Route::post('brands/import', [BrandController::class , 'import'])->name('brands.import');
    Route::get('brands/import/instructions', [BrandController::class , 'getImportInstructions'])->name('brands.import.instructions');
    Route::get('brands/{brand}/customers', [BrandController::class, 'getCustomers'])->name('brands.customers.get');
    Route::post('brands/{brand}/customers', [BrandController::class, 'syncCustomers'])->name('brands.customers.sync');

    # R&D management
    Route::get('product-categories/create', [ProductCategoryController::class , 'create'])->name('product-categories.create')->middleware('permission:create product categories');
    Route::group(['middleware' => 'permission:view product categories'], function () {
        Route::get('product-categories', [ProductCategoryController::class , 'index'])->name('product-categories.index');
        Route::get('product-categories/{productCategory}', [ProductCategoryController::class , 'show'])->name('product-categories.show');
        Route::get('product-categories/template/download', [ProductCategoryController::class , 'downloadTemplate'])->name('product-categories.template.download')->middleware('permission:export product categories');
        Route::get('product-categories/import/instructions', [ProductCategoryController::class , 'getImportInstructions'])->name('product-categories.import.instructions')->middleware('permission:import product categories');
    });
    Route::post('product-categories', [ProductCategoryController::class , 'store'])->name('product-categories.store')->middleware('permission:create product categories');
    Route::get('product-categories/{productCategory}/edit', [ProductCategoryController::class , 'edit'])->name('product-categories.edit')->middleware('permission:edit product categories');
    Route::put('product-categories/{productCategory}', [ProductCategoryController::class , 'update'])->name('product-categories.update')->middleware('permission:edit product categories');
    Route::delete('product-categories/{productCategory}', [ProductCategoryController::class , 'destroy'])->name('product-categories.destroy')->middleware('permission:delete product categories');
    Route::post('product-categories/import', [ProductCategoryController::class , 'import'])->name('product-categories.import')->middleware('permission:import product categories');

    # Sample Request Monitoring (Admin & Divisi Lain)
    Route::group(['middleware' => 'permission:monitoring all sample requests'], function () {
        Route::get('sample-requests/status-counts', [AdminSampleRequestController::class , 'getStatusCounts'])->name('sample-requests.status-counts');
        Route::get('sample-requests', [AdminSampleRequestController::class , 'index'])->name('sample-requests.index');
        Route::get('sample-requests/{sampleRequest}', [AdminSampleRequestController::class , 'show'])->name('sample-requests.show');
    });
    Route::get('sample-requests/create', [AdminSampleRequestController::class , 'create'])->name('sample-requests.create');
    Route::post('sample-requests', [AdminSampleRequestController::class , 'store'])->name('sample-requests.store');
    Route::get('sample-requests/{sampleRequest}/edit', [AdminSampleRequestController::class , 'edit'])->name('sample-requests.edit');
    Route::put('sample-requests/{sampleRequest}', [AdminSampleRequestController::class , 'update'])->name('sample-requests.update');
    Route::delete('sample-requests/{sampleRequest}', [AdminSampleRequestController::class , 'destroy'])->name('sample-requests.destroy');

    # Prototype Requests
    Route::get('prototype-requests/status-counts', [PrototypeRequestController::class, 'getStatusCounts'])->name('prototype-requests.status-counts');
    Route::post('prototype-requests/send-rnd-confirmation', [PrototypeRequestController::class, 'sendRndConfirmation'])->name('prototype-requests.send-rnd-confirmation')->middleware('permission:view prototype requests');
    Route::get('prototype-requests/rnd-history', [PrototypeRequestController::class, 'rndHistory'])->name('prototype-requests.rnd-history')->middleware('permission:view prototype requests');
    Route::resource('prototype-requests', PrototypeRequestController::class);
    Route::post('prototype-requests/{prototype_request}/update-status', [PrototypeRequestController::class, 'updateStatus'])->name('prototype-requests.update-status');

    # Purchasing - Purchase Request
    Route::get('purchase-requests/status-counts', [PurchaseRequestController::class, 'getStatusCounts'])->name('purchase-requests.status-counts')->middleware('permission:view purchase requests');
    Route::get('purchase-requests/search-items', [PurchaseRequestController::class, 'searchItems'])->name('purchase-requests.search-items')->middleware('permission:view purchase requests');
    Route::get('purchase-requests/pending-ids', [PurchaseRequestController::class, 'getPendingItemIds'])->name('purchase-requests.pending-ids')->middleware('permission:approve purchase requests');
    Route::get('purchase-requests/selected-items-detail', [PurchaseRequestController::class, 'getSelectedItemDetails'])->name('purchase-requests.selected-items-detail')->middleware('permission:approve purchase requests');
    Route::get('purchase-requests/{purchase_request}/items-detail', [PurchaseRequestController::class, 'itemsDetail'])->name('purchase-requests.items-detail')->middleware('permission:view purchase requests');
    Route::post('purchase-requests/{purchase_request}/review-items', [PurchaseRequestController::class, 'reviewItems'])->name('purchase-requests.review-items')->middleware('permission:approve purchase requests');
    Route::post('purchase-requests/review-item/{item}', [PurchaseRequestController::class, 'reviewSingleItem'])->name('purchase-requests.review-single-item')->middleware('permission:approve purchase requests');
    Route::post('purchase-requests/review-selected', [PurchaseRequestController::class, 'reviewSelectedItems'])->name('purchase-requests.review-selected')->middleware('permission:approve purchase requests');
    Route::post('purchase-requests/warehouse-check/{item}', [PurchaseRequestController::class, 'warehouseCheckItem'])->name('purchase-requests.warehouse-check')->middleware('permission:warehouse check purchase requests');
    Route::put('purchase-requests/item/{item}', [PurchaseRequestController::class, 'updateItem'])->name('purchase-requests.update-item')->middleware('permission:edit purchase requests');
    Route::delete('purchase-requests/item/{item}', [PurchaseRequestController::class, 'destroyItem'])->name('purchase-requests.destroy-item')->middleware('permission:delete purchase requests');
    Route::resource('purchase-requests', PurchaseRequestController::class)->middleware('permission:view purchase requests');
    Route::post('purchase-requests/{purchase_request}/submit', [PurchaseRequestController::class, 'submit'])->name('purchase-requests.submit')->middleware('permission:view purchase requests');
    Route::post('purchase-requests/{purchase_request}/approve', [PurchaseRequestController::class, 'approve'])->name('purchase-requests.approve')->middleware('permission:approve purchase requests');
    Route::post('purchase-requests/{purchase_request}/reject', [PurchaseRequestController::class, 'reject'])->name('purchase-requests.reject')->middleware('permission:approve purchase requests');

    # Purchasing - Procurement Order
    Route::get('procurement-orders/search-pr-items', [ProcurementOrderController::class, 'searchPrItems'])->name('procurement-orders.search-pr-items')->middleware('permission:view procurement orders');
    Route::get('procurement-orders/search-master-items', [ProcurementOrderController::class, 'searchMasterItems'])->name('procurement-orders.search-master-items')->middleware('permission:view procurement orders');
    Route::get('procurement-orders/get-rate', [ProcurementOrderController::class, 'getRate'])->name('procurement-orders.get-rate');
    Route::get('procurement-orders/converters', [ProcurementOrderController::class, 'getConverters'])->name('procurement-orders.converters');
    Route::patch('procurement-orders/{procurementOrder}/status', [ProcurementOrderController::class, 'updateStatus'])->name('procurement-orders.update-status')->middleware('permission:edit procurement orders');
    Route::post('procurement-orders/{procurementOrder}/delivery', [ProcurementOrderController::class, 'updateDelivery'])->name('procurement-orders.update-delivery')->middleware('permission:edit procurement orders');
    Route::post('procurement-orders/{procurementOrder}/charge-in', [ProcurementOrderController::class, 'storeChargeIn'])->name('procurement-orders.charge-in.store')->middleware('permission:edit procurement orders');
    Route::get('procurement-orders/{procurementOrder}/charge-in', [ProcurementOrderController::class, 'getChargeIn'])->name('procurement-orders.charge-in.get')->middleware('permission:view procurement orders');
    Route::delete('procurement-orders/{procurementOrder}/charge-in/{cost}', [ProcurementOrderController::class, 'destroyChargeIn'])->name('procurement-orders.charge-in.destroy')->middleware('permission:edit procurement orders');
    Route::get('procurement-orders/export/excel', [ProcurementOrderController::class, 'exportExcel'])->name('procurement-orders.export-excel');
    Route::get('procurement-orders/{procurementOrder}/pdf', [ProcurementOrderPdfController::class, 'preview'])->name('procurement-orders.pdf');
    Route::delete('procurement-orders/{procurementOrder}/force-destroy', [ProcurementOrderController::class, 'forceDestroy'])->name('procurement-orders.force-destroy')->middleware('permission:delete procurement orders');
    Route::resource('procurement-orders', ProcurementOrderController::class)->middleware('permission:view procurement orders');

    # Marketing Sample Request (Khusus Marketing)
    Route::group(['prefix' => 'marketing/sample-requests', 'as' => 'marketing.sample-requests.', 'middleware' => 'permission:view marketing sample requests'], function () {
        Route::get('/', [MarketingSampleRequestController::class , 'index'])->name('index');
        Route::get('/status-counts', [MarketingSampleRequestController::class , 'getStatusCounts'])->name('status-counts');
        Route::get('/export-excel', [MarketingSampleRequestController::class , 'exportExcel'])->name('export-excel');
        Route::get('/create', [MarketingSampleRequestController::class , 'create'])->name('create');
        Route::post('/store-packaging', [MarketingSampleRequestController::class , 'storePackaging'])->name('store-packaging');
        Route::get('/show/{id}', [MarketingSampleRequestController::class , 'show'])->name('show');
        Route::post('/', [MarketingSampleRequestController::class , 'store'])->name('store');
        Route::get('/{id}/edit', [MarketingSampleRequestController::class , 'edit'])->name('edit');
        Route::put('/{id}', [MarketingSampleRequestController::class , 'update'])->name('update');
        Route::delete('/{id}', [MarketingSampleRequestController::class , 'destroy'])->name('destroy');
        Route::post('/{id}/submit-review', [MarketingSampleRequestController::class , 'submitForReview'])->name('submit-review');
    });

    # RND Sample Request (Khusus RND)
    Route::group(['prefix' => 'rnd/sample-requests', 'as' => 'rnd.sample-requests.', 'middleware' => 'permission:view rnd sample requests'], function () {
        Route::get('/', [RndSampleRequestController::class , 'index'])->name('index');
        Route::get('/status-counts', [RndSampleRequestController::class , 'getStatusCounts'])->name('status-counts');
        Route::get('/create', [RndSampleRequestController::class , 'create'])->name('create');
        Route::get('/{id}', [RndSampleRequestController::class , 'show'])->name('show');
        Route::post('/', [RndSampleRequestController::class , 'store'])->name('store');
        Route::get('/{id}/edit', [RndSampleRequestController::class , 'edit'])->name('edit');
        Route::put('/{id}', [RndSampleRequestController::class , 'update'])->name('update');
        Route::delete('/{id}', [RndSampleRequestController::class , 'destroy'])->name('destroy');
        Route::post('/{id}/process-review', [RndSampleRequestController::class , 'processReview'])->name('process-review');
        Route::post('/create-packaging', [RndSampleRequestController::class , 'createPackaging'])->name('create-packaging');
        Route::get('/search-packaging', [RndSampleRequestController::class , 'searchPackaging'])->name('search-packaging');
    });

    # Contextual Messaging (web session auth)
    Route::prefix('messaging/context')->name('messaging.context.')->group(function () {
        Route::get ('messages',              [ContextualMessageController::class, 'messages'])->name('messages');
        Route::post('send',                  [ContextualMessageController::class, 'send'])->name('send');
        Route::put ('messages/{id}',         [ContextualMessageController::class, 'update'])->name('update');
        Route::delete('messages/{id}',       [ContextualMessageController::class, 'delete'])->name('delete');
        Route::get ('messages/{id}/reads',   [ContextualMessageController::class, 'reads'])->name('reads');
    });

    Route::get('discussion', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'index'])->name('discussion.index');
    Route::get('discussion/contacts', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'contacts'])->name('discussion.contacts');
    Route::get('discussion/users-by-division', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'usersByDivision'])->name('discussion.users-by-division');
    Route::get('discussion/conversations', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'conversations'])->name('discussion.conversations');
    Route::post('discussion/conversations', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'startConversation'])->name('discussion.conversations.store');
    Route::get('discussion/conversations/{id}', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'showConversation'])->name('discussion.conversations.show');
    Route::post('discussion/conversations/{id}/messages', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'sendMessage'])->name('discussion.conversations.messages.send');
    Route::post('discussion/conversations/{id}/read', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'markAsRead'])->name('discussion.conversations.read');
    Route::get('discussion/conversations/{id}/search', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'searchMessages'])->name('discussion.conversations.search');
    Route::delete('discussion/messages/{id}', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'deleteMessage'])->name('discussion.messages.delete');
    Route::post('discussion/action-request', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'sendActionRequest'])->name('discussion.action-request.send');
    Route::post('discussion/action-request/resolve', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'resolveAction'])->name('discussion.action-request.resolve');
    Route::get('discussion/action-request/status', [\App\Http\Controllers\Admin\Messaging\DiscussionController::class, 'actionRequestStatus'])->name('discussion.action-request.status');

    # Chat action
    Route::get('chat-actions/t_purchase_request/{action}/form', [\App\Http\Controllers\Api\ChatActionPurchaseRequestController::class, 'form'])->name('chat-actions.t-purchase-request.form');
    Route::post('chat-actions/t_purchase_request/{action}/execute', [\App\Http\Controllers\Api\ChatActionPurchaseRequestController::class, 'execute'])->name('chat-actions.t-purchase-request.execute');

    # Formulation management (RnD)
    Route::prefix('formulas/crp')->name('formulas-crp.')->group(function () {
        Route::get('/', [CustomerRequestPriceFormulaController::class, 'index'])
            ->name('index')->middleware('permission:view customer request price formulas');
        Route::get('/reviews', [CustomerRequestPriceFormulaController::class, 'reviewIndex'])
            ->name('reviews.index')->middleware('permission:view review customer request price formulas');
        Route::post('/reviews/{feedback}', [CustomerRequestPriceFormulaController::class, 'reviewFormula'])
            ->name('review')->middleware('permission:review customer request price formulas');
        Route::post('/reviews/{feedback}/cancel', [CustomerRequestPriceFormulaController::class, 'cancelReview'])
            ->name('review-cancel')->middleware('permission:cancel review customer request price formulas');
        Route::get('/create', [FormulaController::class, 'createCustomerRequestPrice'])
            ->name('create')->middleware('permission:create customer request price formulas');
        Route::post('/', [FormulaController::class, 'storeCustomerRequestPrice'])
            ->name('store')->middleware('permission:create customer request price formulas');
        Route::post('/{formula}/review-request', [CustomerRequestPriceFormulaController::class, 'requestReview'])
            ->name('review-request')->middleware('permission:request review customer request price formulas');
        Route::delete('/{formula}', [CustomerRequestPriceFormulaController::class, 'destroy'])
            ->name('destroy')->middleware('permission:delete customer request price formulas');
        // Harus setelah /create dan /reviews supaya tidak tertangkap parameter {formula}.
        Route::get('/{formula}', [FormulaController::class, 'showCustomerRequestPrice'])
            ->name('show')->middleware('permission:view customer request price formulas');
    });

    Route::group(['middleware' => 'permission:view formulas'], function () {
        Route::get('formulas', [FormulaController::class , 'index'])->name('formulas.index');
        Route::get('formulas/status-counts', [FormulaController::class , 'getStatusCounts'])->name('formulas.status-counts');
        Route::get('formulas-detailed-data', [FormulaController::class , 'getDetailedData'])->name('formulas.detailed-data');
    });
    Route::get('formulas/search-ingredients', [FormulaController::class , 'searchIngredients'])->name('formulas.search-ingredients');
    Route::get('formulas-pending-requests', [FormulaController::class , 'pendingSampleRequests'])->name('formulas.pending-requests')->middleware('permission:view pending requests');
    Route::get('formulas/{id}/print', [FormulaController::class , 'print'])->name('formulas.print')->middleware('permission:view formulas|view customer request price formulas');
    Route::get('formulas/create', [FormulaController::class , 'create'])->name('formulas.create');
    Route::get('formulas/request-number-preview', [FormulaController::class , 'requestNumberPreview'])->name('formulas.request-number-preview');
    Route::post('formulas', [FormulaController::class , 'store'])->name('formulas.store');
    Route::get('formulas/{formula}/edit', [FormulaController::class , 'edit'])->name('formulas.edit');
    Route::group(['middleware' => 'permission:view formulas|view customer request price formulas'], function () {
        Route::get('formulas/{formula}', [FormulaController::class , 'show'])->name('formulas.show');
    });
    Route::get('formulas/{formula}/ingredient-history', [FormulaController::class , 'ingredientHistory'])->name('formulas.ingredient-history')->middleware('permission:view formula ingredient history');
    Route::get('formulas/{formula}/material-check-history', [FormulaController::class , 'materialCheckHistory'])->name('formulas.material-check-history')->middleware('permission:view formula ingredient history');
    Route::put('formulas/{formula}', [FormulaController::class , 'update'])->name('formulas.update');
    Route::delete('formulas/{formula}', [FormulaController::class , 'destroy'])->name('formulas.destroy');
    Route::get('formulas-from-request/{id}', [FormulaController::class , 'createFromRequest'])->name('formulas.create-from-request')->middleware('permission:create formulasi request');
    Route::post('formulas/{id}/create-trial', [FormulaController::class , 'createTrial'])->name('formulas.create-trial')->middleware('permission:create trial');
    Route::get('formulas/sample-request/{id}/detail', [FormulaController::class , 'getSampleRequestDetail'])->name('formulas.sample-request.detail');
    Route::get('formulas/{id}/details', [FormulaController::class , 'getFormulaDetails'])->name('formulas.details')->middleware('permission:view formulas|view customer request price formulas');
    Route::post('formulas/{id}/import-composition', [FormulaController::class , 'importComposition'])->name('formulas.import-composition')->middleware('permission:edit formulas');

    # Formula Details management
    Route::post('formula-details', [FormulaDetailController::class , 'store'])->name('formula-details.store');
    Route::put('formula-details/{formulaDetail}', [FormulaDetailController::class , 'update'])->name('formula-details.update');
    Route::delete('formula-details/batch-delete', [FormulaDetailController::class , 'batchDestroy'])->name('formula-details.batch-destroy');
    Route::delete('formula-details/{formulaDetail}', [FormulaDetailController::class , 'destroy'])->name('formula-details.destroy');
    Route::get('formula-details/{formulaDetail}/check-booking', [FormulaDetailController::class , 'checkBooking'])->name('formula-details.check-booking');
    Route::post('formula-details/{formulaId}/recalculate', [FormulaDetailController::class , 'recalculate'])->name('formula-details.recalculate');
    Route::get('formula-details/suppliers/{ingredientId}', [FormulaDetailController::class , 'getSuppliersByIngredient'])->name('formula-details.suppliers');

    # Formula Specifications management
    Route::group(['middleware' => 'permission:view formula specifications'], function () {
        Route::get('formula-specifications', [FormulaSpecificationController::class , 'index'])->name('formula-specifications.index');
        Route::get('formula-specifications/status-counts', [FormulaSpecificationController::class , 'getStatusCounts'])->name('formula-specifications.status-counts');
        Route::get('formula-specifications/search-formulas', [FormulaSpecificationController::class , 'searchFormulas'])->name('formula-specifications.search-formulas');
        Route::get('formula-specifications/get-by-formula', [FormulaSpecificationController::class , 'getSpecificationByFormula'])->name('formula-specifications.get-by-formula');
    });
    Route::get('formula-specifications/create', [FormulaSpecificationController::class , 'create'])->name('formula-specifications.create')->middleware('permission:create formula specifications');
    Route::group(['middleware' => 'permission:view formula specifications'], function () {
        Route::get('formula-specifications/{specification}', [FormulaSpecificationController::class , 'show'])->name('formula-specifications.show');
    });
    Route::post('formula-specifications', [FormulaSpecificationController::class , 'store'])->name('formula-specifications.store')->middleware('permission:create formula specifications');
    Route::get('formula-specifications/{specification}/edit', [FormulaSpecificationController::class , 'edit'])->name('formula-specifications.edit')->middleware('permission:edit formula specifications');
    Route::put('formula-specifications/{specification}', [FormulaSpecificationController::class , 'update'])->name('formula-specifications.update')->middleware('permission:edit formula specifications');
    Route::delete('formula-specifications/{specification}', [FormulaSpecificationController::class , 'destroy'])->name('formula-specifications.destroy')->middleware('permission:delete formula specifications');

    # Formula Procedures management
    Route::group(['prefix' => 'formula/{formulaId}/procedures', 'as' => 'formula.procedures.', 'middleware' => 'permission:view procedures'], function () {
        Route::get('/', [FormulaProcedureController::class , 'index'])->name('index');
        Route::get('/{id}', [FormulaProcedureController::class , 'show'])->name('show');
        Route::post('/', [FormulaProcedureController::class , 'store'])->name('store');
        Route::put('/{id}', [FormulaProcedureController::class , 'update'])->name('update');
        Route::delete('/{id}', [FormulaProcedureController::class , 'destroy'])->name('destroy');
        Route::post('/reorder', [FormulaProcedureController::class , 'reorder'])->name('reorder');
    });

    # Procedures management
    Route::get('procedures', [ProcedureController::class , 'index'])->name('procedures.index')->middleware('permission:view procedures');
    Route::get('procedures/create', [ProcedureController::class , 'create'])->name('procedures.create');
    Route::get('procedures/{procedure}/print', [ProcedureController::class , 'print'])->name('procedures.print')->middleware('permission:view procedures');
    Route::get('procedures/{procedure}', [ProcedureController::class , 'show'])->name('procedures.show')->middleware('permission:view procedures');
    Route::get('procedures-formula-info/{id}', [ProcedureController::class , 'getFormulaInfo'])->name('procedures.formula-info');
    Route::get('procedures-get-by-formula/{id}', [ProcedureController::class , 'getByFormula'])->name('procedures.get-by-formula');
    Route::post('procedures', [ProcedureController::class , 'store'])->name('procedures.store');
    Route::get('procedures/{procedure}/edit', [ProcedureController::class , 'edit'])->name('procedures.edit');
    Route::put('procedures/{procedure}', [ProcedureController::class , 'update'])->name('procedures.update');
    Route::delete('procedures/{procedure}', [ProcedureController::class , 'destroy'])->name('procedures.destroy');

    # Stability Header management (RnD)
    Route::get('stability-headers', [StabilityHeaderController::class , 'index'])->name('stability-headers.index')->middleware('permission:view stability');
    Route::get('stability-headers/create', [StabilityHeaderController::class , 'create'])->name('stability-headers.create');
    Route::get('stability-headers/search-employees', [StabilityHeaderController::class , 'searchEmployees'])->name('stability-headers.search-employees');
    Route::get('stability-headers/status-counts', [StabilityHeaderController::class , 'getStatusCounts'])->name('stability-headers.status-counts')->middleware('permission:view stability');
    Route::get('stability-headers/jadwal', [StabilityHeaderController::class , 'jadwal'])->name('stability-headers.jadwal')->middleware('permission:view stability');
    Route::get('stability-headers/jadwal/preview', [StabilityHeaderController::class , 'jadwalPreview'])->name('stability-headers.jadwal-preview')->middleware('permission:view stability');
    Route::get('stability-headers/jadwal/pdf', [StabilityHeaderController::class , 'jadwalPdf'])->name('stability-headers.jadwal-pdf')->middleware('permission:view stability');
    Route::get('stability-headers/template',[StabilityHeaderController::class , 'template'])->name('stability-headers.template')->middleware('permission:view stability');
    Route::get('stability-headers/export', [StabilityHeaderController::class , 'export'])->name('stability-headers.export')->middleware('permission:export stability');
    Route::post('stability-headers/import', [StabilityHeaderController::class , 'import'])->name('stability-headers.import')->middleware('permission:import stability');
    Route::get('stability-headers/{stabilityHeader}/print', [StabilityHeaderController::class , 'printPdf'])->name('stability-headers.print')->middleware('permission:view stability');
    Route::get('stability-headers/{stabilityHeader}', [StabilityHeaderController::class , 'show'])->name('stability-headers.show')->middleware('permission:view stability');
    Route::get('stability-headers/{stabilityHeader}/edit', [StabilityHeaderController::class , 'edit'])->name('stability-headers.edit')->middleware('permission:edit stability');
    Route::put('stability-headers/{stabilityHeader}', [StabilityHeaderController::class , 'update'])->name('stability-headers.update')->middleware('permission:edit stability');
    Route::get('stability-headers-formula-info/{id}', [StabilityHeaderController::class , 'getFormulaInfo'])->name('stability-headers.formula-info');
    Route::post('stability-headers', [StabilityHeaderController::class , 'store'])->name('stability-headers.store');
    Route::delete('stability-headers/{stabilityHeader}', [StabilityHeaderController::class , 'destroy'])->name('stability-headers.destroy');
    Route::get('stability-headers/{stabilityHeader}/cek-sesuaikan-tanggal', [StabilityHeaderController::class , 'cekSesuaikanTanggal'])->name('stability-headers.cek-sesuaikan-tanggal')->middleware('permission:edit stability');
    Route::post('stability-headers/{stabilityHeader}/sesuaikan-tanggal', [StabilityHeaderController::class , 'sesuaikanTanggal'])->name('stability-headers.sesuaikan-tanggal')->middleware('permission:edit stability');

    # Stability Detail management (RnD)
    Route::post('stability-details', [StabilityDetailController::class , 'store'])->name('stability-details.store');
    Route::post('stability-details/duplicate', [StabilityDetailController::class , 'duplicate'])->name('stability-details.duplicate');
    Route::post('stability-details/delete-selected', [StabilityDetailController::class , 'destroySelected'])->name('stability-details.destroy-selected');
    Route::get('stability-details/import-sources', [StabilityDetailController::class , 'importSources'])->name('stability-details.import-sources');
    Route::get('stability-details/import-source/{stabilityHeader}', [StabilityDetailController::class , 'importSourceDetails'])->name('stability-details.import-source');
    Route::post('stability-details/import', [StabilityDetailController::class , 'importDetails'])->name('stability-details.import');
    Route::get('stability-details/{stabilityDetail}', [StabilityDetailController::class , 'show'])->name('stability-details.show');

    # Stability Detail AJAX endpoints (POST only to avoid method override issues)
    Route::post('stability-details/{stabilityDetail}/update-ajax', [StabilityDetailController::class , 'updateAjax'])->name('stability-details.update-ajax');
    Route::post('stability-details/{stabilityDetail}/delete-ajax', [StabilityDetailController::class , 'destroyAjax'])->name('stability-details.destroy-ajax');

    # Stability Detail files (RnD)
    Route::post('stability-files/upload', [StabilityFileController::class , 'upload'])->name('stability-files.upload')->middleware('permission:view stability');
    Route::post('stability-files/compress-image', [StabilityFileController::class , 'compressImage'])->name('stability-files.compress-image')->middleware('permission:view stability');
    Route::get('stability-files/import-sources', [StabilityFileController::class , 'importSources'])->name('stability-files.import-sources')->middleware('permission:view stability');
    Route::get('stability-files/import-source/{stabilityHeader}', [StabilityFileController::class , 'importSourceFiles'])->name('stability-files.import-source')->middleware('permission:view stability');
    Route::post('stability-files/import', [StabilityFileController::class , 'importFiles'])->name('stability-files.import')->middleware('permission:view stability');
    Route::delete('stability-files/{stabilityFile}', [StabilityFileController::class , 'destroy'])->name('stability-files.destroy')->middleware('permission:view stability');
    Route::post('stability-files/{stabilityFile}/update', [StabilityFileController::class , 'update'])->name('stability-files.update')->middleware('permission:view stability');
    Route::post('stability-files/{stabilityFile}/print-visible', [StabilityFileController::class , 'updatePrintVisible'])->name('stability-files.print-visible')->middleware('permission:view stability');
    Route::post('stability-files/{stabilityFile}/rotate', [StabilityFileController::class , 'rotateImage'])->name('stability-files.rotate')->middleware('permission:view stability');

    # Stability Share Link (generate / revoke)
    Route::post('stability-files/share', [StabilityFileController::class , 'share'])->name('stability-files.share')->middleware('permission:view stability');
    Route::post('stability-files/share-revoke', [StabilityFileController::class , 'revokeShare'])->name('stability-files.share-revoke')->middleware('permission:view stability');

    # Product Approval System
    Route::prefix('product-approvals')->name('product-approvals.')->group(function () {
        Route::get('/', [ProductApprovalController::class , 'index'])->name('index')->middleware('permission:view product approvals');
        Route::get('/create', [ProductApprovalController::class , 'create'])->name('create')->middleware('permission:create product approvals');
        Route::post('/', [ProductApprovalController::class , 'store'])->name('store')->middleware('permission:create product approvals');
        Route::get('/{approval}', [ProductApprovalController::class , 'show'])->name('show')->middleware('permission:view product approvals');
        Route::get('/{approval}/edit', [ProductApprovalController::class , 'edit'])->name('edit')->middleware('permission:edit product approvals');
        Route::get('/{approval}/print', [ProductApprovalPrintController::class , 'print'])->name('print')->middleware('permission:view product approvals');
        Route::put('/{approval}', [ProductApprovalController::class , 'update'])->name('update')->middleware('permission:edit product approvals');
        Route::delete('/{approval}', [ProductApprovalController::class , 'destroy'])->name('destroy')->middleware('permission:delete product approvals');
        Route::post('/{approval}/attachments', [ProductApprovalController::class , 'uploadAttachment'])->name('attachments.upload');
        Route::delete('/{approval}/attachments/{attachment}', [ProductApprovalController::class , 'deleteAttachment'])->name('attachments.delete');
        Route::post('/{approval}/signoffs/{signoff}/sign', [ProductApprovalController::class , 'signApproval'])->name('signoffs.sign');
        Route::get('/{approval}/generate-customer-link', [ProductApprovalController::class , 'generateCustomerSignLink'])->name('generate-customer-link');
        Route::post('/{approval}/rnd-note', [ProductApprovalController::class , 'updateRndNote'])->name('rnd-note.update');
    });

    Route::get('api/formula/{formula}/specification', [ProductApprovalController::class, 'getFormulaSpecification']);
    Route::get('api/sample-request/{sampleRequest}/formulas', [ProductApprovalController::class, 'getFormulasBySampleRequest']);
    Route::get('api/customers-with-approved-samples', [ProductApprovalController::class, 'getCustomersWithApprovedSamples']);
    Route::get('api/customer/{customer}/brands-with-approved-samples', [ProductApprovalController::class, 'getBrandsWithApprovedSamples']);
    Route::get('api/sample-request/{sampleRequest}/formulas-received-list', [ProductApprovalController::class, 'getSampleRequestsWithReceivedFormulas']);
    Route::get('api/customer/{customer}/sample-requests-with-formulas', [ProductApprovalController::class, 'getSampleRequestsByCustomer']);
    Route::get('api/customer/{customer}/formulas', [ProductApprovalController::class, 'getFormulasByCustomer']);
    Route::get('api/sample-request/{sampleRequest}/formulas-received', [ProductApprovalController::class, 'getFormulasReceived']);

    # Expired Product
    Route::prefix('expired-products')->name('expired-products.')->controller(ExpiredProductController::class)->group(function () {
        Route::get('/', 'index')->name('index')->middleware('permission:view rnd expired products');
        Route::get('/export', 'export')->name('export')->middleware('permission:view rnd expired products');
        Route::post('/import', 'import')->name('import')->middleware('permission:edit rnd expired products');
        Route::post('/{item}', 'update')->name('update')->middleware('permission:edit rnd expired products');
    });

    # Delivery Note System (Sampel)
    Route::prefix('delivery-note-sample')->name('delivery-note.')->group(function () {
        Route::get('/create', [DeliveryNoteController::class , 'create'])->name('create');
        Route::group(['middleware' => 'permission:view delivery notes'], function () {
            Route::get('/', [DeliveryNoteController::class , 'index'])->name('index');
            Route::get('/search-formula', [DeliveryNoteController::class , 'searchFormula'])->name('search-formula');
            Route::get('/search-uom', [DeliveryNoteController::class , 'searchUom'])->name('search-uom');
            Route::get('/get-customer-data', [DeliveryNoteController::class , 'getCustomerData'])->name('get-customer-data');
            Route::get('/status-counts', [DeliveryNoteController::class , 'getStatusCounts'])->name('status-counts');
            Route::get('/{id}', [DeliveryNoteController::class , 'show'])->name('show');
            Route::get('/print/{id}', [DeliveryNoteController::class , 'print'])->name('print')->middleware('permission:print delivery notes');
        });
        Route::post('/',                    [DeliveryNoteController::class , 'store'])->name('store');
        Route::get('/{id}/edit',            [DeliveryNoteController::class , 'edit'])->name('edit');
        Route::put('/{id}',                 [DeliveryNoteController::class , 'update'])->name('update');
        Route::delete('/{id}',              [DeliveryNoteController::class , 'destroy'])->name('destroy');
        Route::post('/store-uom',           [DeliveryNoteController::class , 'storeUom'])->name('store-uom');
        Route::post('/update-status/{id}',  [DeliveryNoteController::class , 'updateStatus'])->name('update-status');
        Route::post('/{id}/approve',        [DeliveryNoteController::class , 'approve'])->name('approve')->middleware('permission:create trial');

        # Feedback Sample
            Route::prefix('feedback')->name('feedback.')->group(function () {
            Route::group(['middleware' => 'permission:view sample feedback'], function () {
                Route::get('/list',                 [FeedbackController::class , 'index'])->name('index');
                Route::get('/status-counts',        [FeedbackController::class , 'getStatusCounts'])->name('status-counts');
                Route::get('/export-excel',         [FeedbackController::class , 'exportExcel'])->name('export-excel');
                Route::get('/search-formulas-release', [FeedbackController::class , 'searchFormulasRelease'])->name('search-formulas-release');
                Route::get('/{id}',                 [FeedbackController::class , 'show'])->name('show');
            });
            Route::post('/update-item-status/{id}', [FeedbackController::class , 'updateStatus'])->name('update-item-status');
            Route::post('/replace-formula', [FeedbackController::class , 'replaceFormula'])->name('replace-formula')->middleware('permission:view sample feedback');
        });

        # Monitoring
        Route::prefix('monitor')->name('monitor.')->group(function () {
            Route::group(['middleware' => 'permission:view delivery monitoring'], function () {
                Route::get('/list',          [MonitorController::class , 'index'])->name('index');
                Route::get('/status-counts', [MonitorController::class , 'getStatusCounts'])->name('status-counts');
                Route::get('/{id}',          [MonitorController::class , 'show'])->name('show');
            });
        });

    });

    # Surat Jalan Pengiriman (universal, berbasis PO)
    Route::prefix('delivery-note')->name('surat-jalan.')->group(function () {
        Route::get('/create', [SuratJalanController::class, 'create'])->name('create')->middleware('permission:create surat jalan');
        Route::group(['middleware' => 'permission:view surat jalan'], function () {
            Route::get('/', [SuratJalanController::class, 'index'])->name('index');
            Route::get('/generate-number', [SuratJalanController::class, 'generateNumber'])->name('generate-number');
            Route::get('/search-po', [SuratJalanController::class, 'searchPo'])->name('search-po');
            Route::get('/get-po-detail', [SuratJalanController::class, 'getPoDetail'])->name('get-po-detail');
            Route::get('/check-po', [SuratJalanController::class, 'checkPo'])->name('check-po');
            Route::get('/get-addresses', [SuratJalanController::class, 'getAddresses'])->name('get-addresses');
            Route::get('/search-items', [SuratJalanController::class, 'searchItems'])->name('search-items');
            Route::get('/search-manual-items', [SuratJalanController::class, 'searchManualItems'])->name('search-manual-items');
            Route::get('/search-users', [SuratJalanController::class, 'searchUsers'])->name('search-users');
            Route::get('/batch-data', [SuratJalanController::class, 'getBatchData'])->name('batch-data');
            Route::get('/get-productions', [SuratJalanController::class, 'getProductions'])->name('get-productions');
            Route::post('/store-stock', [SuratJalanController::class, 'storeStock'])->name('store-stock')->middleware('permission:create surat jalan');
            Route::get('/print/{delivery}', [SuratJalanController::class, 'print'])->name('print')->middleware('permission:print surat jalan');
            Route::get('/{delivery}/edit', [SuratJalanController::class, 'edit'])->name('edit')->middleware('permission:edit surat jalan');
            Route::get('/{delivery}', [SuratJalanController::class, 'show'])->name('show');
        });
        Route::post('/', [SuratJalanController::class, 'store'])->name('store')->middleware('permission:create surat jalan');
        Route::put('/{delivery}', [SuratJalanController::class, 'update'])->name('update')->middleware('permission:edit surat jalan');
        Route::delete('/{delivery}', [SuratJalanController::class, 'destroy'])->name('destroy')->middleware('permission:delete surat jalan');
        Route::post('/{delivery}/sign/{role}', [SuratJalanController::class, 'sign'])->name('sign')->middleware('permission:edit surat jalan');
        Route::post('/{delivery}/resi', [SuratJalanController::class, 'uploadResi'])->name('upload-resi')->middleware('permission:upload resi surat jalan');
        Route::post('/{delivery}/set-status', [SuratJalanController::class, 'setStatus'])->name('set-status')->middleware('permission:edit surat jalan');
    });

    # PO Change Requests (edit dengan approval)
    Route::prefix('po-change-requests')->name('po-change-requests.')->group(function () {
        Route::get  ('/',               [PoChangeRequestController::class, 'index'])  ->name('index');
        Route::post ('/',               [PoChangeRequestController::class, 'store'])  ->name('store');
        Route::post ('/approve-all',    [PoChangeRequestController::class, 'approveAll'])->name('approve-all');
        Route::get  ('/{id}',           [PoChangeRequestController::class, 'show'])   ->name('show');
        Route::post ('/{id}/approve',   [PoChangeRequestController::class, 'approve'])->name('approve');
        Route::post ('/{id}/reject',    [PoChangeRequestController::class, 'reject']) ->name('reject');
    });

    #PO
    Route::group(['prefix' => 'purchase-orders-in', 'as' => 'purchase-orders-in.'], function () {
        Route::get('get-products',              [PurchaseOrderController::class , 'getProducts'])->name('get-products');
        Route::get('get-products-by-customer', [PurchaseOrderController::class , 'getProductsByCustomer'])->name('get-products-by-customer');
        Route::get('get-brands-by-customer',    [PurchaseOrderController::class , 'getBrandsByCustomer'])->name('get-brands-by-customer');
        Route::get('search-products',          [PurchaseOrderController::class , 'searchProducts'])->name('search-products');
        Route::get('data-products-picker',     [PurchaseOrderController::class , 'dataProductsPicker'])->name('data-products-picker');
        Route::get('search-formulas',           [PurchaseOrderController::class , 'searchFormulas'])->name('search-formulas');
        Route::get('get-price',                [PurchaseOrderController::class , 'getPrice'])->name('get-price');
        Route::get('generate-number',           [PurchaseOrderController::class , 'generateNumber'])->name('generate-number');
        Route::get('{id}/pdf',                  [PurchaseOrderPdfController::class, 'preview'])->name('pdf');
        Route::get('{id}/pdf2',                 [PurchaseOrderPdfController::class, 'preview_2'])->name('pdf2');

        Route::post('{id}/confirm',     [PurchaseOrderController::class , 'confirm'])->name('confirm');
        Route::post('{id}/set-pending', [PurchaseOrderController::class , 'setPending'])->name('set-pending');
        Route::post('{id}/process',     [PurchaseOrderController::class , 'processOrder'])->name('process');
        Route::post('{id}/complete',    [PurchaseOrderController::class , 'completeOrder'])->name('complete');
        Route::post('{id}/send',        [PurchaseOrderController::class , 'send'])->name('send');
        Route::post('{id}/reject',      [PurchaseOrderController::class , 'reject'])->name('reject');
        Route::get('export/excel',       [PurchaseOrderController::class , 'exportExcel'])->name('export-excel');
        Route::get('search/pos',         [PurchaseOrderController::class , 'searchPo'])->name('search-pos');
        Route::get('search/customers',   [PurchaseOrderController::class , 'searchCustomers'])->name('search-customers');
        Route::post('{id}/cancel',      [PurchaseOrderController::class , 'cancelPO'])->name('cancel');
        Route::post('{id}/update-note', [PurchaseOrderController::class , 'updateNote'])->name('update-note');

        // Signoffs
        Route::post('{poId}/signoffs/{signoffId}/sign',     [PoSignoffController::class, 'sign'])->name('signoffs.sign');
        Route::get('{poId}/generate-customer-link',         [PoSignoffController::class, 'generateCustomerLink'])->name('generate-customer-link');

        Route::post('requests/store',       [PurchaseOrderRequestController::class , 'storeRequest'])->name('requests.store');
        Route::post('{id}/approve-finance', [PurchaseOrderRequestController::class , 'approveFinance'])->name('approve-finance');
        Route::post('{id}/reject-finance',  [PurchaseOrderRequestController::class , 'rejectFinance'])->name('reject-finance');

        Route::resource('/', PurchaseOrderController::class)->parameters(['' => 'purchase_order'])->middleware('permission:view purchase orders in');
    });

    Route::get('po-produk', [PoProdukController::class, 'index'])->name('po-produk.index')->middleware('permission:view po product');

    Route::group(['prefix' => 'purchase-orders-out', 'as' => 'purchase-orders-out.'], function () {
        Route::get('get-products',          [PurchaseOrderController::class , 'getProducts'])->name('get-products');
        Route::get('search-formulas',       [PurchaseOrderController::class , 'searchFormulas'])->name('search-formulas');
        Route::get('generate-number',       [PurchaseOrderController::class , 'generateNumber'])->name('generate-number');

        Route::post('{id}/confirm',         [PurchaseOrderController::class , 'confirm'])->name('confirm');
        Route::post('{id}/set-pending',     [PurchaseOrderController::class , 'setPending'])->name('set-pending');
        Route::post('{id}/process',         [PurchaseOrderController::class , 'processOrder'])->name('process');
        Route::post('{id}/complete',        [PurchaseOrderController::class , 'completeOrder'])->name('complete');
        Route::post('{id}/send',            [PurchaseOrderController::class , 'send'])->name('send');
        Route::post('{id}/reject',          [PurchaseOrderController::class , 'reject'])->name('reject');
        Route::post('{id}/cancel',          [PurchaseOrderController::class , 'cancelPO'])->name('cancel');

        Route::post('requests/store',       [PurchaseOrderRequestController::class , 'storeRequest'])->name('requests.store');
        Route::post('{id}/approve-finance', [PurchaseOrderRequestController::class , 'approveFinance'])->name('approve-finance');
        Route::post('{id}/reject-finance',  [PurchaseOrderRequestController::class , 'rejectFinance'])->name('reject-finance');

        Route::resource('/', PurchaseOrderController::class)->parameters(['' => 'purchase_order'])->middleware('permission:view purchase orders out');
    });
    # Invoices
    Route::group(['prefix' => 'invoices', 'as' => 'invoices.'], function () {
        Route::get('create',                            [InvoiceController::class, 'create'])->name('create');
        Route::get('purchase-orders',                   [InvoiceController::class, 'purchaseOrderOptions'])->name('purchase-orders');
        Route::get('preview-no',                        [InvoiceController::class, 'previewInvoiceNo'])->name('preview-no');
        Route::get('used-numbers',                      [InvoiceController::class, 'usedInvoiceNumbers'])->name('used-numbers');
        Route::get('check-no',                          [InvoiceController::class, 'checkInvoiceNo'])->name('check-no');
        Route::post('generate-from-po/{po}',            [InvoiceController::class, 'generateFromPO'])->name('generate-from-po');
        Route::post('{invoice}/convert',                [InvoiceController::class, 'convertProforma'])->name('convert-proforma');
        Route::post('{invoice}/upload-payment',         [InvoiceController::class, 'uploadPaymentProof'])->name('upload-payment');
        Route::post('payment-logs/{id}/verify',         [InvoiceController::class, 'verifyPayment'])->name('verify-payment');
        Route::put('payment-logs/{id}',                  [InvoiceController::class, 'updatePaymentLog'])->name('update-payment-log');
        Route::delete('payment-logs/{id}',               [InvoiceController::class, 'deletePaymentLog'])->name('delete-payment-log');
        Route::get('bank-accounts',                     [InvoiceController::class, 'getBankAccounts'])->name('bank-accounts');
        Route::get('bank-accounts-by-company/{companyId}', [InvoiceController::class, 'getBankAccountsByCompany'])->name('bank-accounts-by-company');
        Route::get('{invoice}/export-pdf',              [InvoiceController::class, 'exportPdf'])->name('export-pdf');
        Route::get('export/excel',                     [InvoiceController::class, 'exportExcel'])->name('export-excel');
        Route::get('search/invoices',                 [InvoiceController::class, 'searchInvoices'])->name('search-invoices');
        Route::get('search/pos',                      [InvoiceController::class, 'searchPos'])->name('search-pos');
        Route::get('search/customers',                [InvoiceController::class, 'searchCustomers'])->name('search-customers');
        Route::post('{invoice}/generate-upload-link',   [InvoiceController::class, 'generateUploadLink'])->name('generate-upload-link');
        Route::post('{invoice}/sign',                   [InvoiceController::class, 'signInvoice'])->name('sign');
        Route::get('payment-logs/{id}/receipt/pdf',     [InvoiceController::class, 'receiptPrintPdf'])->name('receipt-print-pdf');
        Route::post('payment-logs/{id}/receipt/create',   [InvoiceController::class, 'receiptCreateOrGet'])->name('receipt-create-or-get');
        Route::put('receipts/{receipt}',                 [InvoiceController::class, 'updateReceipt'])->name('receipt-update');

        Route::resource('/', InvoiceController::class)->parameters(['' => 'invoice'])->except(['create'])->middleware('permission:view invoices');
    });

    # Cash Flow
    Route::group(['prefix' => 'cash-flows', 'as' => 'cash-flows.'], function () {
        Route::get('/', [CashFlowController::class, 'index'])->name('index')->middleware('permission:view cash flows');
        Route::get('create', [CashFlowController::class, 'create'])->name('create')->middleware('permission:create cash flows');
        Route::post('/', [CashFlowController::class, 'store'])->name('store')->middleware('permission:create cash flows');
        Route::get('{cashFlow}/edit', [CashFlowController::class, 'edit'])->name('edit')->middleware('permission:edit cash flows');
        Route::put('{cashFlow}', [CashFlowController::class, 'update'])->name('update')->middleware('permission:edit cash flows');
        Route::patch('{cashFlow}/cancel', [CashFlowController::class, 'cancel'])->name('cancel')->middleware('permission:cancel cash flows');
        Route::patch('{cashFlow}/verify', [CashFlowController::class, 'verify'])->name('verify')->middleware('permission:verify cash flows');
        Route::get('{cashFlow}', [CashFlowController::class, 'show'])->name('show')->middleware('permission:view cash flows');
    });

    # Prices (Raw Harga)
    Route::group(['prefix' => 'prices', 'as' => 'prices.'], function () {
        Route::get('/', [RawHargaController::class, 'index'])->name('index')->middleware('permission:view raw prices');
        Route::get('get-data', [RawHargaController::class, 'getData'])->name('get-data')->middleware('permission:view raw prices');
        Route::get('currency-options', [RawHargaController::class, 'getCurrencyOptions'])->name('currency-options')->middleware('permission:view raw prices');
        Route::post('import', [RawHargaController::class, 'importExcel'])->name('import')->middleware('permission:create raw prices');
        Route::get('template/{contextType}', [RawHargaController::class, 'template'])->name('template')->middleware('permission:view raw prices');
        Route::get('export', [RawHargaController::class, 'export'])->name('export')->middleware('permission:view raw prices');
        Route::get('{contextType}/{contextId}', [RawHargaController::class, 'show'])->name('show')->middleware('permission:view raw prices');
        Route::post('{contextType}/{contextId}', [RawHargaController::class, 'store'])->name('store')->middleware('permission:create raw prices');
        Route::put('{contextType}/{contextId}/{price}', [RawHargaController::class, 'update'])->name('update')->middleware('permission:edit raw prices');
        Route::delete('{contextType}/{contextId}/{price}', [RawHargaController::class, 'destroy'])->name('destroy')->middleware('permission:delete raw prices');
        Route::get('get-context-options', [RawHargaController::class, 'getContextOptions'])->name('context-options')->middleware('permission:view raw prices');
    });

    # Marketing Routes
    Route::prefix('marketing')->name('marketing.')->group(function () {
        Route::get('bpom/create',                       [BpomController::class , 'create'])->name('bpom.create');
        Route::get('bpom-po-prefill',                   [BpomController::class , 'poPrefill'])->name('bpom.po-prefill');
        Route::group(['middleware' => 'permission:view bpom'], function () {
            Route::get('bpom',                      [BpomController::class , 'index'])->name('bpom.index');
            Route::get('bpom/{bpom}',               [BpomController::class , 'show'])->name('bpom.show');
            Route::get('bpom-search-formula',       [BpomController::class , 'searchFormula'])->name('bpom.search-formula');
            Route::get('bpom-brands-by-customer',   [BpomController::class , 'getBrandsByCustomer'])->name('bpom.brands-by-customer');
            Route::get('bpom-generate-code',        [BpomController::class , 'generateCode'])->name('bpom.generate-code');
            Route::get('bpom-formula-details',      [BpomController::class , 'getFormulaDetails'])->name('bpom.formula-details');
            Route::get('bpom/{id}/products',        [BpomController::class , 'getProducts'])->name('bpom.get-products');
        });
        Route::get('bpom-product-nettos',               [BpomController::class , 'searchBpomProducts'])->name('bpom.product-nettos');
        Route::post('bpom',                             [BpomController::class , 'store'])->name('bpom.store');
        Route::post('bpom-store-product',               [BpomController::class , 'storeProduct'])->name('bpom.store-product');
        Route::put('bpom-update-product/{id}',          [BpomController::class , 'updateProduct'])->name('bpom.update-product');
        Route::delete('bpom-delete-product/{id}',       [BpomController::class , 'deleteProduct'])->name('bpom.delete-product');
        Route::get('bpom/{bpom}/edit',                  [BpomController::class , 'edit'])->name('bpom.edit');
        Route::put('bpom/{bpom}',                       [BpomController::class , 'update'])->name('bpom.update');
        Route::delete('bpom/{bpom}',                    [BpomController::class , 'destroy'])->name('bpom.destroy');

        # Guidance Kemasan
        Route::group(['middleware' => 'permission:view guidance'], function () {
            Route::get('guidance',                          [GuidanceController::class, 'index'])->name('guidance.index');
            Route::get('guidance/create',                   [GuidanceController::class, 'create'])->name('guidance.create');
            Route::get('guidance/create/upload',            [GuidanceController::class, 'createUpload'])->name('guidance.create.upload');
            Route::get('guidance/{guidance}',               [GuidanceController::class, 'show'])->name('guidance.show');
            Route::get('guidance/{guidance}/edit',          [GuidanceController::class, 'edit'])->name('guidance.edit');
            Route::get('guidance/{guidance}/edit/upload',   [GuidanceController::class, 'editUpload'])->name('guidance.edit.upload');
            Route::get('guidance/{guidance}/pdf',           [GuidanceController::class, 'printPdf'])->name('guidance.pdf');
            Route::get('guidance/{guidance}/download-file', [GuidanceController::class, 'downloadFile'])->name('guidance.download-file');
        });
        Route::post('guidance',                             [GuidanceController::class, 'store'])->name('guidance.store')->middleware('permission:create guidance');
        Route::post('guidance/upload',                      [GuidanceController::class, 'storeUpload'])->name('guidance.store-upload')->middleware('permission:create guidance');
        Route::put('guidance/{guidance}',                   [GuidanceController::class, 'update'])->name('guidance.update')->middleware('permission:edit guidance');
        Route::put('guidance/{guidance}/upload',            [GuidanceController::class, 'updateUpload'])->name('guidance.update-upload')->middleware('permission:edit guidance');
        Route::delete('guidance/{guidance}',                [GuidanceController::class, 'destroy'])->name('guidance.destroy')->middleware('permission:delete guidance');
        Route::get('guidance/products-by-brand/{brandId}',  [GuidanceController::class, 'getProductsByBrand'])->name('guidance.products-by-brand');
        Route::get('guidance/customers-by-brand/{brandId}', [GuidanceController::class, 'getCustomersByBrand'])->name('guidance.customers-by-brand');
        Route::get('guidance/variants-by-product/{productId}', [GuidanceController::class, 'getVariantsByProduct'])->name('guidance.variants-by-product');
        Route::get('guidance/doc-number/{brandId}',         [GuidanceController::class, 'getDocNumber'])->name('guidance.doc-number');
        Route::post('guidance/{guidance}/share',            [GuidanceController::class, 'share'])->name('guidance.share')->middleware('permission:view guidance');
    });

    # Halal Produk & BB
    Route::prefix('halal')->name('halal.')->middleware('permission:view halal')->group(function () {
        Route::get('/',                                  [HalalController::class, 'index'])->name('index');
        Route::get('products-data',                      [HalalController::class, 'dataProducts'])->name('products-data');
        Route::get('ingredients-data',                   [HalalController::class, 'dataIngredients'])->name('ingredients-data');
        Route::get('product/{product}',                  [HalalController::class, 'productDoc'])->name('product-doc');
        Route::post('product/{product}',                 [HalalController::class, 'updateProductDoc'])->name('update-product-doc')->middleware('permission:update halal produk');
        Route::get('ingredient/{ingredient}',            [HalalController::class, 'ingredientDoc'])->name('ingredient-doc');
        Route::post('ingredient/{ingredient}',           [HalalController::class, 'updateIngredientDoc'])->name('update-ingredient-doc')->middleware('permission:update halal bahan baku');
        Route::get('formulasi-data',                     [HalalController::class, 'dataFormulasi'])->name('formulasi-data');
        Route::get('formulasi/{product}',                [HalalController::class, 'formulasiDetail'])->name('formulasi-detail');
    });

    # Logistics & Lab management
    Route::group(['middleware' => 'permission:view ingredient master'], function () {
        Route::get('ingredient-master',                         [IngredientMasterController::class , 'index'])->name('ingredient-master.index');
        Route::get('ingredient-master/download-template',       [IngredientMasterController::class , 'downloadTemplate'])->name('ingredient-master.download-template')->middleware('permission:export ingredient master');
    });

    Route::resource('ingredient-master', IngredientMasterController::class)->middleware('permission:view ingredient master');
    Route::get('ingredient-master/download-template',           [IngredientMasterController::class , 'downloadTemplate'])->name('ingredient-master.download-template');
    Route::post('ingredient-master/import',                     [IngredientMasterController::class , 'import'])->name('ingredient-master.import');
    Route::post('ingredient-master/{id}/create-inci',           [IngredientMasterController::class , 'createInci'])->name('ingredient-master.create-inci');
    Route::post('ingredient-master/import-inci',                [IngredientMasterController::class , 'importInci'])->name('ingredient-master.import-inci');
    Route::post('ingredient-master/confirm-inci',               [IngredientMasterController::class , 'confirmInci'])->name('ingredient-master.confirm-inci');
    Route::get('ingredient-master/download-inci-template',      [IngredientMasterController::class , 'downloadInciTemplate'])->name('ingredient-master.download-inci-template');

    Route::delete('ingredient-inci-map/{ingredient_inci_map}',  [IngredientInciMapController::class , 'destroy'])->name('ingredient-inci-map.destroy');

    Route::resource('ingredient-functions', IngredientFunctionController::class)->middleware('permission:view ingredient functions');
    Route::get('ingredient-functions/template/download',        [IngredientFunctionController::class , 'downloadTemplate'])->name('ingredient-functions.template.download');
    Route::post('ingredient-functions/import',                  [IngredientFunctionController::class , 'import'])->name('ingredient-functions.import');
    Route::get('ingredient-functions/import/instructions',      [IngredientFunctionController::class , 'getImportInstructions'])->name('ingredient-functions.import.instructions');

    Route::get('suppliers/download-template',                   [SupplierController::class , 'downloadTemplate'])->name('suppliers.download-template');
    Route::post('suppliers/import',                             [SupplierController::class , 'import'])->name('suppliers.import');
    Route::resource('suppliers', SupplierController::class)->middleware('permission:view suppliers');

    Route::resource('warehouses', WarehouseController::class)->middleware('permission:view warehouses');

    # Penerimaan Barang / Goods Receipt
    Route::resource('penerimaan-barang', PenerimaanBarangController::class);
    Route::post('penerimaan-barang/{penerimaan_barang}/confirm', [PenerimaanBarangController::class, 'confirm'])->name('penerimaan-barang.confirm');

    Route::resource('resource-machines', ResourceMachineController::class)->middleware('permission:view resource machines');
    Route::get('resource-machines/template/download',   [ResourceMachineController::class , 'downloadTemplate'])->name('resource-machines.download-template');
    Route::post('resource-machines/import',             [ResourceMachineController::class , 'import'])->name('resource-machines.import');
    Route::get('resource-machines/import/instructions', [ResourceMachineController::class , 'getImportInstructions'])->name('resource-machines.import.instructions');

    Route::resource('ingredients-technical', IngredientsTechnicalController::class)->middleware('permission:view ingredients technical');
    Route::get('ingredients-technical/api/search', [IngredientsTechnicalController::class, 'searchIngredients'])->name('ingredients-technical.api.search');
    Route::get('ingredients-technical/{ingredient}/breakdown', [IngredientsTechnicalController::class, 'breakdown'])->name('ingredients-technical.breakdown');
    Route::post('ingredients-technical/{ingredient}/breakdown', [IngredientsTechnicalController::class, 'storeBreakdown'])->name('ingredients-technical.breakdown.store');
    Route::get('ingredients-technical/{ingredientsTechnical}/coa-files', [IngredientsTechnicalController::class, 'getCoaFiles'])->name('ingredients-technical.coa-files')->middleware('permission:view ingredients technical');
    Route::get('ingredients-technical/{ingredientsTechnical}/coa-download', [IngredientsTechnicalController::class, 'downloadCoa'])->name('ingredients-technical.coa-download')->middleware('permission:view ingredients technical');
    Route::resource('packaging-types', PackagingTypeController::class)->middleware('permission:view packaging types');
    Route::post('packaging-types/{id}/restore',      [PackagingTypeController::class , 'restore'])->name('packaging-types.restore')->middleware('permission:delete packaging types');
    Route::get('packaging-types/{id}/toggle',        [PackagingTypeController::class , 'toggleActive'])->name('packaging-types.toggle-active')->middleware('permission:delete packaging types');
    Route::post('packaging-types/{id}/update-type',     [PackagingTypeController::class , 'updateType'])->name('packaging-types.update-type')->middleware('permission:edit packaging types');
    Route::get('packaging-types/template/download',     [PackagingTypeController::class , 'downloadTemplate'])->name('packaging-types.download-template');
    Route::post('packaging-types/import',               [PackagingTypeController::class , 'import'])->name('packaging-types.import');
    Route::get('packaging-types/import/instructions',   [PackagingTypeController::class , 'getImportInstructions'])->name('packaging-types.import.instructions');

    # Packaging Master
    Route::resource('packaging-master', PackagingMasterController::class);

    # Material management
    Route::get('materials-dt',              [MaterialController::class , 'index'])->name('materials.dt')->middleware('permission:view materials|create packaging types|edit packaging types');
    Route::get('materials',                 [MaterialController::class , 'index'])->name('materials.index')->middleware('permission:view materials');
    Route::get('materials/{material}',      [MaterialController::class , 'show'])->name('materials.show')->middleware('permission:view materials');
    Route::get('materials-list',            [MaterialController::class , 'list'])->name('materials.list');
    Route::resource('materials', MaterialController::class)->except(['index', 'show']);

    # UOM management  
    Route::get('uoms',          [UomController::class , 'index'])->name('uoms.index')->middleware('permission:view uoms');
    Route::get('uoms/{uom}',    [UomController::class , 'show'])->name('uoms.show')->middleware('permission:view uoms');
    Route::get('uoms-list',     [UomController::class , 'list'])->name('uoms.list');
    Route::resource('uoms', UomController::class)->except(['index', 'show']);

    # Registration Module (Tracking/Notif)
    Route::group(['prefix' => 'registration', 'as' => 'registration.'], function () {
        Route::middleware('can:view tracking notifications')->group(function () {
            Route::get('tracking-notification',                     [TrackingNotificationController::class , 'index'])->name('tracking-notification.index');
            Route::get('tracking-notification/{id}',                [TrackingNotificationController::class , 'show'])->name('tracking-notification.show');
            Route::get('tracking-notification/{id}/items',          [TrackingNotificationController::class , 'getItems'])->name('tracking-notification.items');
        });

        Route::middleware('can:edit tracking notifications')->group(function () {
            Route::post('tracking-notification/update-status',      [TrackingNotificationController::class , 'updateStatus'])->name('tracking-notification.update-status');
            Route::post('tracking-notification/{id}/update-detail', [TrackingNotificationController::class , 'updateDetail'])->name('tracking-notification.update-detail');
        });

        Route::middleware('can:view formulation inciname')->group(function () {
            Route::get('formulation-inciname',                      [FormulationIncinameController::class , 'index'])->name('formulation-inciname.index');
            Route::get('formulation-inciname/search-formula',       [FormulationIncinameController::class , 'searchFormula'])->name('formulation-inciname.search-formula');
            Route::get('formulation-inciname/simulasi',             [FormulationIncinameController::class , 'simulasi'])->name('formulation-inciname.simulasi');
            Route::get('formulation-inciname/simulasi/{id}',        [FormulationIncinameController::class , 'simulasi'])->name('formulation-inciname.simulasi.show');
            Route::get('formulation-inciname/simulasi/{id}/data',   [FormulationIncinameController::class , 'simulasiData'])->name('formulation-inciname.simulasi.data');
            Route::get('formulation-inciname/{id}',                 [FormulationIncinameController::class , 'show'])->name('formulation-inciname.show');
            Route::get('formulation-inciname/{id}/print',           [FormulationIncinameController::class , 'print'])->name('formulation-inciname.print');
        });

        # Registrasi HKI
        Route::get('hki/brands-by-customer', [HkiController::class, 'brandsByCustomer'])
            ->name('hki.brands-by-customer')
            ->middleware('permission:create hki');

        Route::post('hki/brands', [BrandController::class, 'store'])
            ->name('hki.brands.store')
            ->middleware('permission:create hki');

        Route::get('hki/search-customers', [HkiController::class, 'searchCustomers'])
            ->name('hki.search-customers')
            ->middleware('permission:create hki|edit hki');

        Route::get('hki/create', [HkiController::class, 'create'])
            ->name('hki.create')
            ->middleware('permission:create hki');

        Route::get('hki', [HkiController::class, 'index'])
            ->name('hki.index')
            ->middleware('permission:view hki');

        Route::post('hki', [HkiController::class, 'store'])
            ->name('hki.store')
            ->middleware('permission:create hki');

        Route::get('hki/{id}/edit', [HkiController::class, 'edit'])
            ->name('hki.edit')
            ->middleware('permission:edit hki');

        Route::put('hki/{id}', [HkiController::class, 'update'])
            ->name('hki.update')
            ->middleware('permission:edit hki');

        Route::delete('hki/{id}', [HkiController::class, 'destroy'])
            ->name('hki.destroy')
            ->middleware('permission:delete hki');

        Route::get('hki/{id}', [HkiController::class, 'show'])
            ->name('hki.show')
            ->middleware('permission:view hki');
    });

    # Formulation Verification (RnD)
    Route::middleware('permission:view formulation verification')->group(function () {
        Route::get('formulation-verification',                      [FormulationVerificationController::class , 'index'])->name('formulation-verification.index');
        Route::get('formulation-verification/{id}',                 [FormulationVerificationController::class , 'show'])->name('formulation-verification.show');
    });

    Route::middleware('permission:update formulation verification')->group(function () {
        Route::post('formulation-verification/update-status',       [FormulationVerificationController::class , 'updateStatus'])->name('formulation-verification.update-status');
        Route::post('formulation-verification/{id}/update-detail',  [FormulationVerificationController::class , 'updateDetail'])->name('formulation-verification.update-detail');
        Route::post('formulation-verification/{id}/rollback',       [FormulationVerificationController::class , 'rollbackFormula'])->name('formulation-verification.rollback');
    });

    Route::get('formulation-verification-search-formulas',          [FormulationVerificationController::class , 'searchFormulas'])->name('formulation-verification.search-formulas');

    # Monitoring
    Route::middleware('permission:monitoring formulas')->group(function () {
        Route::get('monitoring-rnd',                        [MonitoringRnDController::class , 'index'])->name('monitoring-rnd.index');
        Route::get('monitoring-rnd/{id}',                   [MonitoringRnDController::class , 'show'])->name('monitoring-rnd.show');
        Route::get('monitoring-rnd/ingredient-detail/{id}', [MonitoringRnDController::class , 'ingredientDetail'])->name('monitoring-rnd.ingredient-detail');
    });

    # PO Change Requests (edit dengan approval)
    Route::prefix('po-change-requests')->name('po-change-requests.')->group(function () {
        Route::get  ('/',               [PoChangeRequestController::class, 'index'])  ->name('index');
        Route::post ('/',               [PoChangeRequestController::class, 'store'])  ->name('store');
        Route::post ('/approve-all',    [PoChangeRequestController::class, 'approveAll'])->name('approve-all');
        Route::get  ('/{id}',           [PoChangeRequestController::class, 'show'])   ->name('show');
        Route::post ('/{id}/approve',   [PoChangeRequestController::class, 'approve'])->name('approve');
        Route::post ('/{id}/reject',    [PoChangeRequestController::class, 'reject']) ->name('reject');
    });

    Route::group(['prefix' => 'purchase-orders-out', 'as' => 'purchase-orders-out.'], function () {
        Route::get('get-products',          [PurchaseOrderController::class , 'getProducts'])->name('get-products');
        Route::get('search-formulas',       [PurchaseOrderController::class , 'searchFormulas'])->name('search-formulas');
        Route::get('generate-number',       [PurchaseOrderController::class , 'generateNumber'])->name('generate-number');

        Route::post('{id}/confirm',         [PurchaseOrderController::class , 'confirm'])->name('confirm');
        Route::post('{id}/set-pending',     [PurchaseOrderController::class , 'setPending'])->name('set-pending');
        Route::post('{id}/process',         [PurchaseOrderController::class , 'processOrder'])->name('process');
        Route::post('{id}/complete',        [PurchaseOrderController::class , 'completeOrder'])->name('complete');
        Route::post('{id}/send',            [PurchaseOrderController::class , 'send'])->name('send');
        Route::post('{id}/reject',          [PurchaseOrderController::class , 'reject'])->name('reject');
        Route::post('{id}/cancel',          [PurchaseOrderController::class , 'cancelPO'])->name('cancel');

        Route::post('requests/store',       [PurchaseOrderRequestController::class , 'storeRequest'])->name('requests.store');
        Route::post('{id}/approve-finance', [PurchaseOrderRequestController::class , 'approveFinance'])->name('approve-finance');
        Route::post('{id}/reject-finance',  [PurchaseOrderRequestController::class , 'rejectFinance'])->name('reject-finance');

        Route::resource('/', PurchaseOrderController::class)->parameters(['' => 'purchase_order'])->middleware('permission:view purchase orders out');
    });

    # Currency Converter
    Route::get('converters/get-rate',           [ConverterController::class , 'getRate'])->name('converters.get-rate');
    Route::get('converters',                    [ConverterController::class , 'index'])->name('converters.index')->middleware('permission:view converters');
    Route::get('converters/create',             [ConverterController::class , 'create'])->name('converters.create')->middleware('permission:create converters');
    Route::post('converters',                   [ConverterController::class , 'store'])->name('converters.store')->middleware('permission:create converters');
    Route::get('converters/{converter}',        [ConverterController::class , 'show'])->name('converters.show')->middleware('permission:view converters');
    Route::get('converters/{converter}/edit',   [ConverterController::class , 'edit'])->name('converters.edit')->middleware('permission:edit converters');
    Route::put('converters/{converter}',        [ConverterController::class , 'update'])->name('converters.update')->middleware('permission:edit converters');
    Route::delete('converters/{converter}',     [ConverterController::class , 'destroy'])->name('converters.destroy')->middleware('permission:delete converters');

    # AI ERP - Custom Prompt
    Route::resource('custom-ai', CustomAiController::class);

    # AI ERP - Scan QR
    Route::get('scan-qr', [ScanQrController::class, 'index'])->name('scan-qr.index');

    # Report
    Route::prefix('report')->name('report.')->group(function () {
        Route::get('sample-request', [SampleRequestReportController::class, 'index'])->name('sample-request.index');
        Route::get('sample-request/export-excel', [SampleRequestReportController::class, 'exportExcel'])->name('sample-request.export-excel');
        Route::get('sample-request/search-filter-options', [SampleRequestReportController::class, 'searchFilterOptions'])->name('sample-request.search-filter-options');
        Route::get('formulasi', [\App\Http\Controllers\Admin\Report\FormulaReportController::class, 'index'])->name('formulasi.index');
        Route::get('formulasi/export-excel', [\App\Http\Controllers\Admin\Report\FormulaReportController::class, 'exportExcel'])->name('formulasi.export-excel');
        Route::get('formulasi/search-customers', [\App\Http\Controllers\Admin\Report\FormulaReportController::class, 'searchCustomers'])->name('formulasi.search-customers');
        Route::get('formulasi/search-companies', [\App\Http\Controllers\Admin\Report\FormulaReportController::class, 'searchCompanies'])->name('formulasi.search-companies');
        Route::get('feedback-sample', [\App\Http\Controllers\Admin\Report\FeedbackReportController::class, 'index'])->name('feedback-sample.index');
        Route::get('feedback-sample/export-excel', [\App\Http\Controllers\Admin\Report\FeedbackReportController::class, 'exportExcel'])->name('feedback-sample.export-excel');
        Route::get('feedback-sample/search-customers', [\App\Http\Controllers\Admin\Report\FeedbackReportController::class, 'searchCustomers'])->name('feedback-sample.search-customers');
        Route::get('feedback-sample/search-filter-options', [\App\Http\Controllers\Admin\Report\FeedbackReportController::class, 'searchFilterOptions'])->name('feedback-sample.search-filter-options');
        Route::get('purchase-order', [\App\Http\Controllers\Admin\Report\PurchaseOrderReportController::class, 'index'])->name('purchase-order.index');
        Route::get('purchase-order/export-excel', [\App\Http\Controllers\Admin\Report\PurchaseOrderReportController::class, 'exportExcel'])->name('purchase-order.export-excel');
        Route::get('purchase-order/search-customers', [\App\Http\Controllers\Admin\Report\PurchaseOrderReportController::class, 'searchCustomers'])->name('purchase-order.search-customers');
        Route::get('purchase-order/search-filter-options', [\App\Http\Controllers\Admin\Report\PurchaseOrderReportController::class, 'searchFilterOptions'])->name('purchase-order.search-filter-options');
        Route::get('invoice', [\App\Http\Controllers\Admin\Report\InvoiceReportController::class, 'index'])->name('invoice.index');
        Route::get('invoice/export-excel', [\App\Http\Controllers\Admin\Report\InvoiceReportController::class, 'exportExcel'])->name('invoice.export-excel');
        Route::get('invoice/export-list', [\App\Http\Controllers\Admin\Report\InvoiceReportController::class, 'exportListExcel'])->name('invoice.export-list');
        Route::get('invoice/rekap-detail', [\App\Http\Controllers\Admin\Report\InvoiceReportController::class, 'rekapDetail'])->name('invoice.rekap-detail');
        Route::get('invoice/invoice-detail', [\App\Http\Controllers\Admin\Report\InvoiceReportController::class, 'rekapInvoiceDetail'])->name('invoice.invoice-detail');
        Route::get('invoice/search-customers', [\App\Http\Controllers\Admin\Report\InvoiceReportController::class, 'searchCustomers'])->name('invoice.search-customers');
        Route::get('registrasi', [\App\Http\Controllers\Admin\Report\RegistrasiReportController::class, 'index'])->name('registrasi.index');
        Route::get('registrasi/export-excel', [\App\Http\Controllers\Admin\Report\RegistrasiReportController::class, 'exportExcel'])->name('registrasi.export-excel');
        Route::get('registrasi/search-customers', [\App\Http\Controllers\Admin\Report\RegistrasiReportController::class, 'searchCustomers'])->name('registrasi.search-customers');
        Route::get('registrasi/search-brands', [\App\Http\Controllers\Admin\Report\RegistrasiReportController::class, 'searchBrands'])->name('registrasi.search-brands');
        Route::get('purchasing', [\App\Http\Controllers\Admin\Report\PembelianReportController::class, 'index'])->name('purchasing.index')->middleware('permission:view report purchasing');
        Route::get('purchasing/export-excel', [\App\Http\Controllers\Admin\Report\PembelianReportController::class, 'exportExcel'])->name('purchasing.export-excel')->middleware('permission:export report purchasing');
        Route::get('purchasing/search-suppliers', [\App\Http\Controllers\Admin\Report\PembelianReportController::class, 'searchSuppliers'])->name('purchasing.search-suppliers')->middleware('permission:view report purchasing');
        Route::get('bahan-baku', [\App\Http\Controllers\Admin\Report\BahanBakuReportController::class, 'index'])->name('bahan-baku.index')->middleware('permission:view report wh-ing');
        Route::get('bahan-baku/export-excel', [\App\Http\Controllers\Admin\Report\BahanBakuReportController::class, 'exportExcel'])->name('bahan-baku.export-excel')->middleware('permission:export report wh-ing');

        Route::get('bahan-baku/print-pdf', [\App\Http\Controllers\Admin\Report\BahanBakuReportController::class, 'printPdf'])->name('bahan-baku.print-pdf')->middleware('permission:view report wh-ing');
        Route::get('bahan-baku/charts', [\App\Http\Controllers\Admin\Report\BahanBakuReportController::class, 'charts'])->name('bahan-baku.charts')->middleware('permission:view report wh-ing');
        Route::get('bahan-baku/charts-movement', [\App\Http\Controllers\Admin\Report\BahanBakuReportController::class, 'chartsMovement'])->name('bahan-baku.charts-movement')->middleware('permission:view report wh-ing');
        Route::get('bahan-baku/charts-fast-moving', [\App\Http\Controllers\Admin\Report\BahanBakuReportController::class, 'chartsFastMoving'])->name('bahan-baku.charts-fast-moving')->middleware('permission:view report wh-ing');
        Route::get('bahan-baku/search-items', [\App\Http\Controllers\Admin\Report\BahanBakuReportController::class, 'searchItems'])->name('bahan-baku.search-items')->middleware('permission:view report wh-ing');

        # Report Gudang PK (Bahan Pengemas) — sama seperti Report Gudang BB
        Route::get('packaging', [\App\Http\Controllers\Admin\Report\PackagingReportController::class, 'index'])->name('packaging.index')->middleware('permission:view report wh-pk');
        Route::get('packaging/export-excel', [\App\Http\Controllers\Admin\Report\PackagingReportController::class, 'exportExcel'])->name('packaging.export-excel')->middleware('permission:export report wh-pk');
        Route::get('packaging/print-pdf', [\App\Http\Controllers\Admin\Report\PackagingReportController::class, 'printPdf'])->name('packaging.print-pdf')->middleware('permission:view report wh-pk');
        Route::get('packaging/charts', [\App\Http\Controllers\Admin\Report\PackagingReportController::class, 'charts'])->name('packaging.charts')->middleware('permission:view report wh-pk');
        Route::get('packaging/search-items', [\App\Http\Controllers\Admin\Report\PackagingReportController::class, 'searchItems'])->name('packaging.search-items')->middleware('permission:view report wh-pk');

        # Report Produksi — rekap batch produksi PPIC
        Route::get('produksi', [\App\Http\Controllers\Admin\Report\ProductionReportController::class, 'index'])->name('produksi.index')->middleware('permission:view report produksi');
        Route::get('produksi/export-excel', [\App\Http\Controllers\Admin\Report\ProductionReportController::class, 'exportExcel'])->name('produksi.export-excel')->middleware('permission:export report produksi');
        Route::get('produksi/print-pdf', [\App\Http\Controllers\Admin\Report\ProductionReportController::class, 'printPdf'])->name('produksi.print-pdf')->middleware('permission:view report produksi');
        Route::get('produksi/charts', [\App\Http\Controllers\Admin\Report\ProductionReportController::class, 'charts'])->name('produksi.charts')->middleware('permission:view report produksi');
        Route::get('produksi/search-products', [\App\Http\Controllers\Admin\Report\ProductionReportController::class, 'searchProducts'])->name('produksi.search-products')->middleware('permission:view report produksi');

        # Report Stability Test
        Route::get('stabtest', [\App\Http\Controllers\Admin\Report\StabTestReportController::class, 'index'])->name('stabtest.index')->middleware('permission:view report stabtest');
        Route::get('stabtest/export-excel', [\App\Http\Controllers\Admin\Report\StabTestReportController::class, 'exportExcel'])->name('stabtest.export-excel')->middleware('permission:export report stabtest');
    });

    # Warehouse Management — Gudang Bahan Baku
    Route::group([
        'prefix' => 'warehouse/raw-material',
        'as'     => 'warehouse.gudang-bb.',
        'controller' => GudangBBController::class,
    ], function () {
        Route::get('/pembelian',        'pembelian')->name('pembelian')->middleware('permission:wh-ing.purchase.view');
        Route::get('/pembelian/{itemId}',   'showPembelianItem')->name('show-pembelian')->middleware('permission:wh-ing.purchase.view');
        Route::get('/',                 'index')->name('index')->middleware('permission:wh-ing.stock.view');
        Route::get('/create',           'create')->name('create')->middleware('permission:wh-ing.stock.create');
        Route::post('/',                'store')->name('store')->middleware('permission:wh-ing.stock.create');
        Route::get('/pengeluaran',      'pengeluaran')->name('pengeluaran')->middleware('permission:wh-ing.stock.release');
        Route::get('/pengeluaran/create', 'createPengeluaran')->name('pengeluaran.create')->middleware('permission:wh-ing.stock.release');
        Route::post('/pengeluaran',     'storePengeluaran')->name('pengeluaran.store')->middleware('permission:wh-ing.stock.release');
        Route::get('/pengeluaran/{movement}/edit', 'editPengeluaran')->name('pengeluaran.edit')->middleware('permission:wh-ing.stock.release');
        Route::put('/pengeluaran/{movement}', 'updatePengeluaran')->name('pengeluaran.update')->middleware('permission:wh-ing.stock.release');
        Route::delete('/pengeluaran/{movement}', 'destroyPengeluaran')->name('pengeluaran.destroy')->middleware('permission:wh-ing.stock.release');
        Route::post('/keluar',          'prosesKeluar')->name('keluar')->middleware('permission:wh-ing.stock.release');
        Route::post('/booking-releases/detail/{id}/cancel-release', 'cancelRelease')->name('booking-releases.cancel-release')->middleware('permission:wh-ing.stock.release');
        Route::post('/cancel-booking/{id}', 'cancelBooking')->name('cancel-booking')->middleware('permission:wh-ing.booking.cancel');
        Route::get('/api/search-ingredient-masters', 'searchIngredientMasters')->name('search-ingredient-masters');
        Route::get('/api/search-ingredients-technical', 'searchIngredientsTechnical')->name('search-ingredients-technical');
        Route::get('/api/suppliers-by-ingredient', 'getSuppliersByIngredient')->name('suppliers-by-ingredient');
        Route::get('/api/reserves-by-stock', 'getReservesByStock')->name('api.reserves-by-stock');
        Route::post('/api/preview-batch',   'previewBatch')->name('preview-batch');
        Route::get('/api/search-batches',   'searchBatches')->name('search-batches');
        Route::get('/api/search-ingredient-usage', [PpicMaterialCheckController::class, 'searchIngredientUsage'])->name('api.search-ingredient-usage');
        Route::post('/api/cancel-booking', 'cancelBookingReserve')->name('api.cancel-booking');
        Route::get('/booking-releases',            'bookingReleases')->name('booking-releases')->middleware('permission:wh-ing.stock.view');
        Route::get('/booking-releases/count-pending', 'countPendingBooking')->name('booking-releases.count-pending')->middleware('permission:wh-ing.stock.view');
        Route::get('/booking-releases/detail/{id}', 'bookingReleaseDetail')->name('booking-releases.detail')->middleware('permission:wh-ing.stock.view');
        Route::get('/booking-releases/material-check-data', 'bookingReleasesMaterialCheck')->name('booking-releases.material-check-data')->middleware('permission:wh-ing.stock.view');
        Route::get('/booking-releases/material-check-detail/{id}', 'bookingReleaseMcDetail')->name('booking-releases.material-check-detail')->middleware('permission:wh-ing.stock.view');
        Route::get('/stock-condition',              'stockCondition')->name('stock-condition')->middleware('permission:wh-ing.stock.view');
        Route::get('/stock-condition/batch-detail', 'getItemBatchDetails')->name('stock-condition.batch-detail');
        Route::get('/print-label-batch',            'printLabelBatch')->name('print-label-batch')->middleware('permission:wh-ing.stock.view');
        Route::get('/export-movements/{stock}',     'exportMovements')->name('export-movements')->middleware('permission:wh-ing.stock.view');
        Route::post('/{stock}/restore',     'restore')->name('restore')->middleware('permission:wh-ing.stock.restore');
        Route::get('/{stock}',              'show')->name('show')->middleware('permission:wh-ing.stock.view');
        Route::get('/{stock}/edit',     'edit')->name('edit')->middleware('permission:wh-ing.stock.edit');
        Route::put('/{stock}',          'update')->name('update')->middleware('permission:wh-ing.stock.edit');
        Route::delete('/{stock}',       'destroy')->name('destroy')->middleware('permission:wh-ing.stock.delete');
    });

    # Penerimaan Barang dari PO
    Route::group([
        'prefix' => 'warehouse/penerimaan-po',
        'as'     => 'warehouse.penerimaan-po.',
        'controller' => PenerimaanDariPoController::class,
    ], function () {
        Route::get('/generate-batch-codes', 'generateBatchCodes')->name('generate-batch-codes');
        Route::get('/create',              'create')->name('create');
        Route::post('/',                   'store')->name('store');
        Route::get('/{penerimaanPo}/edit-batch', 'editBatch')->name('edit-batch');
        Route::put('/{penerimaanPo}/batch',      'updateBatch')->name('update-batch');
        Route::get('/{penerimaanPo}',            'show')->name('show');
        Route::delete('/{penerimaanPo}',         'destroy')->name('destroy');
        Route::delete('/item/{poItemId}/all',    'destroyAllForItem')->name('destroy-all-for-item');
    });

    # Retur Barang ke Supplier
    Route::group([
        'prefix' => 'warehouse/retur-barang',
        'as'     => 'warehouse.retur-barang.',
        'controller' => ReturBarangController::class,
    ], function () {
        Route::get('/',                     'index')->name('index')->middleware('permission:wh-ing.return.view');
        Route::get('/create',               'create')->name('create')->middleware('permission:wh-ing.return.create');
        Route::post('/',                    'store')->name('store')->middleware('permission:wh-ing.return.create');
        Route::get('/api/po-items',         'getPoItems')->name('po-items');
        // Keputusan supplier atas retur + PO pengganti
        Route::post('/{returBarang}/resolutions',  'storeResolution')->name('resolutions.store')->middleware('permission:edit procurement orders');
        Route::delete('/resolutions/{resolution}', 'destroyResolution')->name('resolutions.destroy')->middleware('permission:edit procurement orders');
        Route::post('/{returBarang}/replacements', 'storeReplacement')->name('replacements.store')->middleware('permission:create procurement orders');
        Route::get('/{returBarang}',        'show')->name('show')->middleware('permission:wh-ing.return.view');
        Route::delete('/{returBarang}',     'destroy')->name('destroy')->middleware('permission:wh-ing.return.delete');
    });

    # Warehouse Management — Gudang Bahan Pengemas
    Route::group([
        'prefix' => 'warehouse/packaging',
        'as'     => 'warehouse.gudang-bk.',
        'controller' => GudangBKController::class,
    ], function () {
        Route::get('/pembelian',                    'pembelian')->name('pembelian')->middleware('permission:wh-bk.purchase.view');
        Route::get('/pembelian/{itemId}',           'showPembelianItem')->name('show-pembelian')->middleware('permission:wh-bk.purchase.view');
        Route::get('/suppliers-by-packaging',       'getSuppliersByPackaging')->name('suppliers-by-packaging');
        Route::post('/api/preview-batch',           'previewBatch')->name('preview-batch');
        Route::get('/',                             'index')->name('index')->middleware('permission:wh-bk.stock.view');
        Route::get('/create',                       'create')->name('create')->middleware('permission:wh-bk.stock.create');
        Route::post('/',                            'store')->name('store')->middleware('permission:wh-bk.stock.create');
        Route::get('/pengeluaran',                  'pengeluaran')->name('pengeluaran')->middleware('permission:wh-bk.stock.release');
        Route::get('/pengeluaran/create',           'createPengeluaran')->name('pengeluaran.create')->middleware('permission:wh-bk.stock.release');
        Route::post('/pengeluaran',                 'storePengeluaran')->name('pengeluaran.store')->middleware('permission:wh-bk.stock.release');
        Route::get('/pengeluaran/{movement}/edit',  'editPengeluaran')->name('pengeluaran.edit')->middleware('permission:wh-bk.stock.release');
        Route::put('/pengeluaran/{movement}',       'updatePengeluaran')->name('pengeluaran.update')->middleware('permission:wh-bk.stock.release');
        Route::delete('/pengeluaran/{movement}',    'destroyPengeluaran')->name('pengeluaran.destroy')->middleware('permission:wh-bk.stock.release');
        Route::post('/keluar',                      'prosesKeluar')->name('keluar')->middleware('permission:wh-bk.stock.release');
        Route::get('/stock-condition',                      'stockCondition')->name('stock-condition')->middleware('permission:wh-bk.stock.view');
        Route::get('/stock-condition/batch-detail',         'getItemBatchDetails')->name('stock-condition.batch-detail');
        Route::get('/print-label-batch',                    'printLabelBatch')->name('print-label-batch')->middleware('permission:wh-bk.stock.view');
        Route::get('/api/search-batches',            'searchBatches')->name('search-batches');
        Route::get('/api/search-packaging-types',    'searchPackagingTypes')->name('search-packaging-types');
        Route::get('/api/reserves-by-stock',        'getReservesByStock')->name('api.reserves-by-stock');
        Route::get('/booking-releases',                      'bookingReleases')->name('booking-releases')->middleware('permission:wh-bk.stock.view');
        Route::get('/booking-releases/detail/{id}',          'bookingReleaseDetail')->name('booking-releases.detail')->middleware('permission:wh-bk.stock.view');
        Route::post('/booking-releases/detail/{id}/cancel-release', 'cancelRelease')->name('booking-releases.cancel-release')->middleware('permission:wh-bk.stock.release');
        Route::get('/booking-releases/print/{id?}',          'printBookingReleases')->name('print-booking-releases')->middleware('permission:wh-bk.stock.view');
        Route::get('/{stock}',                              'show')->name('show')->middleware('permission:wh-bk.stock.view');
        Route::get('/{stock}/edit',                 'edit')->name('edit')->middleware('permission:wh-bk.stock.edit');
        Route::put('/{stock}',                      'update')->name('update')->middleware('permission:wh-bk.stock.edit');
        Route::delete('/{stock}',                   'destroy')->name('destroy')->middleware('permission:wh-bk.stock.delete');
    });

    # Stock Bulk (dari hasil mixing)
    Route::group([
        'prefix' => 'warehouse-bulk',
        'as'     => 'warehouse.bulk-stock.',
        'controller' => BulkStockController::class,
    ], function () {
        Route::get('/', 'index')->name('index')->middleware('permission:ppic.produksi.view');
        Route::get('/{stock}', 'show')->name('show')->middleware('permission:ppic.produksi.view');
    });

    # Retur Barang Kemasan ke Supplier
    Route::group([
        'prefix' => 'warehouse/retur-barang-kemasan',
        'as'     => 'warehouse.retur-barang-kemasan.',
        'controller' => ReturBarangKemasanController::class,
    ], function () {
    Route::get('/',                     'index')->name('index')->middleware('permission:wh-bk.return.view');
    Route::get('/create',               'create')->name('create')->middleware('permission:wh-bk.return.create');
    Route::post('/',                    'store')->name('store')->middleware('permission:wh-bk.return.create');
    Route::get('/api/po-items',         'getPoItems')->name('po-items');
    // Keputusan supplier atas retur + PO pengganti (sama dengan modul BB)
    Route::post('/{returBarang}/resolutions',  'storeResolution')->name('resolutions.store')->middleware('permission:edit procurement orders');
    Route::delete('/resolutions/{resolution}', 'destroyResolution')->name('resolutions.destroy')->middleware('permission:edit procurement orders');
    Route::post('/{returBarang}/replacements', 'storeReplacement')->name('replacements.store')->middleware('permission:create procurement orders');
    Route::get('/{returBarang}',        'show')->name('show')->middleware('permission:wh-bk.return.view');
    Route::delete('/{returBarang}',     'destroy')->name('destroy')->middleware('permission:wh-bk.return.delete');
    });

    # Warehouse Management — Gudang Produk Jadi
    Route::group([
        'prefix' => 'warehouse/finish-good',
        'as'     => 'warehouse.gudang-pj.',
        'controller' => GudangPJController::class,
    ], function () {
        Route::get('/',                              'index')->name('index')->middleware('permission:gudang-pj.stock.view');
        Route::get('/create',                        'create')->name('create')->middleware('permission:gudang-pj.stock.create');
        Route::get('/api/search-products',           'searchProducts')->name('search-products')->middleware('permission:gudang-pj.stock.create');
        Route::post('/api/preview-batch',            'previewBatch')->name('preview-batch')->middleware('permission:gudang-pj.stock.create');
        Route::post('/',                             'store')->name('store')->middleware('permission:gudang-pj.stock.create');
        Route::get('/pengeluaran',                   'pengeluaran')->name('pengeluaran')->middleware('permission:gudang-pj.release');
        Route::get('/pengeluaran/{movement}/edit',  'editPengeluaran')->name('pengeluaran.edit')->middleware('permission:gudang-pj.release.edit');
        Route::put('/pengeluaran/{movement}',       'updatePengeluaran')->name('pengeluaran.update')->middleware('permission:gudang-pj.release.edit');
        Route::delete('/pengeluaran/{movement}',    'destroyPengeluaran')->name('pengeluaran.destroy')->middleware('permission:gudang-pj.release.delete');
        Route::post('/keluar',                       'prosesKeluar')->name('keluar')->middleware('permission:gudang-pj.release');
        Route::get('/{stock}/boxes-dus',             'getBoxesDus')->name('boxes-dus')->middleware('permission:gudang-pj.release');
        Route::get('/keluar-dus/{stock}',            'pengeluaranDus')->name('keluar-dus.page')->middleware('permission:gudang-pj.release');
        Route::post('/keluar-dus',                   'prosesKeluarDus')->name('keluar-dus')->middleware('permission:gudang-pj.release');
        Route::get('/retur-dus/{stock}',             'returDus')->name('retur-dus.page')->middleware('permission:gudang-pj.release');
        Route::post('/retur-dus',                    'prosesReturDus')->name('retur-dus')->middleware('permission:gudang-pj.release');
        Route::post('/keluar-tanpa-dus',             'prosesKeluarTanpaDus')->name('keluar-tanpa-dus')->middleware('permission:gudang-pj.release');
        Route::get('/receiving',                     'receiving')->name('receiving')->middleware('permission:gudang-pj.receiving.view');
        Route::get('/receiving/{item}',              'receivingDetail')->name('receiving.detail')->middleware('permission:gudang-pj.receiving.view');
        Route::post('/receiving/terima-box/{box}',   'terimaBox')->name('receiving.terima-box')->middleware('permission:gudang-pj.receiving.receive');
        Route::post('/receiving/terima-batch',       'terimaBatch')->name('receiving.terima-batch')->middleware('permission:gudang-pj.receiving.receive');
        Route::get('/{stock}',                       'show')->name('show')->middleware('permission:gudang-pj.stock.view');
        Route::get('/{stock}/edit',                  'edit')->name('edit')->middleware('permission:gudang-pj.stock.edit');
        Route::put('/{stock}',                       'update')->name('update')->middleware('permission:gudang-pj.stock.edit');
        Route::delete('/{stock}',                    'destroy')->name('destroy')->middleware('permission:gudang-pj.stock.delete');
    });

    # Warehouse Management — Gudang Ruahan
    Route::group([
        'prefix' => 'warehouse/bulk',
        'as'     => 'warehouse.gudang-ruahan.',
        'controller' => GudangRuahanController::class,
    ], function () {
        Route::get('/',                            'index')->name('index');
        Route::get('/create',                      'create')->name('create');
        Route::post('/',                           'store')->name('store');
        Route::get('/pengeluaran',                 'pengeluaran')->name('pengeluaran');
        Route::post('/keluar',                     'prosesKeluar')->name('keluar');
        Route::get('/api/reserves-by-stock',       'getReservesByStock')->name('api.reserves-by-stock');
        Route::get('/edit-pengeluaran/{movement}', 'editPengeluaran')->name('pengeluaran.edit');
        Route::put('/edit-pengeluaran/{movement}', 'updatePengeluaran')->name('pengeluaran.update');
        Route::delete('/pengeluaran/{movement}',   'destroyPengeluaran')->name('pengeluaran.destroy');
        Route::get('/{stock}',                     'show')->name('show');
    });

    # Warehouse Management — Quality Control
    Route::group([
        'prefix' => 'warehouse/qc',
        'as'     => 'warehouse.qc.',
        'controller' => QcController::class,
    ], function () {
        Route::get('/bahan-baku',       'antrian')->name('bahan-baku')->middleware('permission:qc.bahan-baku.view');
        Route::get('/kemasan',          'antrian')->name('kemasan')->middleware('permission:qc.kemasan.view');
        // QC produk jadi: antrian dari batch produksi (PPIC > Produksi), bukan dari stok gudang.
        Route::get('/finish-goods',     [\App\Http\Controllers\Admin\Warehouse\QcProdukJadiController::class, 'index'])->name('produk-jadi')->middleware('permission:qc.produk-jadi.view');
        Route::get('/finish-goods/proses/{item}/{poItem}', [\App\Http\Controllers\Admin\Warehouse\QcProdukJadiController::class, 'proses'])->name('pj.proses')->middleware('permission:qc.process');
        Route::post('/finish-goods/update/{item}/{poItem}', [\App\Http\Controllers\Admin\Warehouse\QcProdukJadiController::class, 'update'])->name('pj.update')->middleware('permission:qc.process');
        Route::get('/finish-goods/detail/{item}/{poItem}', [\App\Http\Controllers\Admin\Warehouse\QcProdukJadiController::class, 'detail'])->name('pj.detail')->middleware('permission:qc.produk-jadi.view');
        Route::get('/finish-goods/pdf/{item}/{poItem}', [\App\Http\Controllers\Admin\Warehouse\QcProdukJadiController::class, 'pdf'])->name('pj.pdf')->middleware('permission:qc.produk-jadi.view');
        Route::get('/proses/{stock}',   'prosesQc')->name('proses')->middleware('permission:qc.process');
        Route::get('/detail/{stock}',   'detail')->name('detail')->middleware('permission:qc.bahan-baku.view|qc.kemasan.view');
        Route::post('/update/{stock}',  'updateQc')->name('update')->middleware('permission:qc.process');
        Route::delete('/photo/{photo}', 'destroyPhoto')->name('photo.destroy')->middleware('permission:qc.process');
        Route::get('/proses/{stock}/pdf', 'pdf')->name('pdf')->middleware('permission:qc.bahan-baku.view|qc.kemasan.view');
        Route::get('/riwayat',          'riwayat')->name('riwayat')->middleware('permission:qc.bahan-baku.view|qc.kemasan.view');
    });

    # Warehouse Management — PPIC Booking
    Route::group([
        'prefix' => 'warehouse/ppic',
        'as'     => 'warehouse.ppic.',
        'controller' => PpicBookingController::class,
    ], function () {
        Route::get('/booking',                      'index')->name('booking');
        Route::post('/booking',                     'store')->name('booking.store');
        Route::post('/booking/{reserve}/cancel',    'cancel')->name('booking.cancel');
    });

    # Warehouse Management — Riwayat Pergerakan Stok
    Route::get('warehouse/stock-movement', [StockMovementController::class, 'index'])
        ->name('warehouse.stock-movement.index');

    # Warehouse Management — Stok Awal
    Route::get('warehouse/initial-stock/create', [StokAwalController::class, 'create'])
        ->name('warehouse.stok-awal.create');
    Route::post('warehouse/initial-stock', [StokAwalController::class, 'store'])
        ->name('warehouse.stok-awal.store');

    # PPIC Material Requirement Check
    Route::prefix('ppic')->name('ppic.')->group(function () {
        Route::prefix('material-check')->name('material-check.')->group(function () {
            Route::get('/', [PpicMaterialCheckController::class, 'index'])->name('index')->middleware('permission:ppic.material-check.view');
            Route::get('/create', [PpicMaterialCheckController::class, 'create'])->name('create')->middleware('permission:ppic.material-check.create');
            Route::get('/get-formula-spec/{formulaId}', [PpicMaterialCheckController::class, 'getFormulaSpec'])->name('get-formula-spec');
            Route::get('/repeat-orders', [PpicMaterialCheckController::class, 'getRepeatOrders'])->name('repeat-orders');
            Route::get('/calculate-preview', [PpicMaterialCheckController::class, 'calculatePreview'])->name('calculate-preview');
            Route::post('/store', [PpicMaterialCheckController::class, 'store'])->name('store');
            Route::get('/get-pr-progress', [PpicMaterialCheckController::class, 'getPrProgress'])->name('get-pr-progress');
            Route::get('/get-batches', [PpicMaterialCheckController::class, 'getBatches'])->name('get-batches');
            Route::get('/get-batches-cascade', [PpicMaterialCheckController::class, 'getBatchesForCascade'])->name('get-batches-cascade');
            Route::get('/get-ingredient-masters', [PpicMaterialCheckController::class, 'getIngredientMasters'])->name('get-ingredient-masters');
            Route::get('/search-ingredient-usage', [PpicMaterialCheckController::class, 'searchIngredientUsage'])->name('search-ingredient-usage');
            Route::get('/history', [PpicMaterialCheckController::class, 'history'])->name('history')->middleware('permission:ppic.material-check.view');
            Route::get('/history-status-counts', [PpicMaterialCheckController::class, 'getHistoryStatusCounts'])->name('history-status-counts')->middleware('permission:ppic.material-check.view');
            Route::get('/calculator-print', [PpicMaterialCheckController::class, 'calculatorPrint'])->name('calculator-print')->middleware('permission:ppic.material-check.view');
            Route::get('/{check}/sync-stock-data', [PpicMaterialCheckController::class, 'syncStockData'])->name('sync-stock-data')->middleware('permission:ppic.material-check.view');
            Route::post('/{check}/sync-stock', [PpicMaterialCheckController::class, 'syncStock'])->name('sync-stock')->middleware('permission:ppic.material-check.manage');
            Route::get('/{check}/history', [PpicMaterialCheckController::class, 'getDetailHistory'])->name('detail-history')->middleware('permission:ppic.material-check.view');
            Route::get('/{check}', [PpicMaterialCheckController::class, 'show'])->name('show')->middleware('permission:ppic.material-check.view');
            Route::post('/{check}/update-notes', [PpicMaterialCheckController::class, 'updateNotes'])->name('update-notes')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/update', [PpicMaterialCheckController::class, 'update'])->name('update')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/create-purchase-request', [PpicMaterialCheckController::class, 'createPurchaseRequest'])->name('create-purchase-request')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/cancel-purchase-request', [PpicMaterialCheckController::class, 'cancelPurchaseRequest'])->name('cancel-purchase-request')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/booking-multi', [PpicMaterialCheckController::class, 'bookingMulti'])->name('booking-multi')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/cancel-booking', [PpicMaterialCheckController::class, 'cancelBooking'])->name('cancel-booking')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/bulk-purchase-request', [PpicMaterialCheckController::class, 'bulkCreatePurchaseRequest'])->name('bulk-purchase-request')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/bulk-booking', [PpicMaterialCheckController::class, 'bulkBooking'])->name('bulk-booking')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/bulk-cancel-purchase-request', [PpicMaterialCheckController::class, 'bulkCancelPurchaseRequest'])->name('bulk-cancel-purchase-request')->middleware('permission:ppic.material-check.manage');
            Route::post('/{check}/bulk-cancel-booking', [PpicMaterialCheckController::class, 'bulkCancelBooking'])->name('bulk-cancel-booking')->middleware('permission:ppic.material-check.manage');
            Route::get('/{check}/get-suppliers', [PpicMaterialCheckController::class, 'getSuppliers'])->name('get-suppliers');
            Route::delete('/{check}', [PpicMaterialCheckController::class, 'destroy'])->name('destroy')->middleware('permission:ppic.material-check.manage');
            Route::post('/remind-rnd', [PpicMaterialCheckController::class, 'remindRnd'])->name('remind-rnd');
            Route::post('/update-status-po', [PpicMaterialCheckController::class, 'updateStatusPo'])->name('update-status-po')->middleware('permission:ppic.material-check.update-status-po');
            Route::post('/{item}/toggle-pin', [PpicMaterialCheckController::class, 'togglePin'])->name('toggle-pin')->middleware('permission:ppic.material-check.manage');
        });

        # PPIC Packaging Check
        Route::prefix('packaging-check')->name('packaging-check.')->group(function () {
            Route::get('/', [PpicPackagingCheckController::class, 'index'])->name('index')->middleware('permission:ppic.packaging-check.view');
            Route::get('/history', [PpicPackagingCheckController::class, 'history'])->name('history')->middleware('permission:ppic.packaging-check.view');
            Route::get('/create', [PpicPackagingCheckController::class, 'create'])->name('create')->middleware('permission:ppic.packaging-check.create');
            Route::get('/search-packaging-types', [PpicPackagingCheckController::class, 'searchPackagingTypes'])->name('search-packaging-types');
            Route::get('/calculate-preview', [PpicPackagingCheckController::class, 'calculatePreview'])->name('calculate-preview');
            Route::get('/calculator-print', [PpicPackagingCheckController::class, 'calculatorPrint'])->name('calculator-print')->middleware('permission:ppic.packaging-check.view');
            Route::post('/', [PpicPackagingCheckController::class, 'store'])->name('store')->middleware('permission:ppic.packaging-check.create');

            // jangan sentuh duulu dibawha ini 
            
            Route::get('/get-batches', [PpicPackagingCheckController::class, 'getBatches'])->name('get-batches');
            // Route::get('/get-stock-uom', [PpicPackagingCheckController::class, 'getStockUom'])->name('get-stock-uom');
            Route::get('/get-batches-cascade', [PpicPackagingCheckController::class, 'getBatchesForCascade'])->name('get-batches-cascade');
            Route::get('/get-pr-progress', [PpicPackagingCheckController::class, 'getPrProgress'])->name('get-pr-progress');
            Route::get('/get-suppliers', [PpicPackagingCheckController::class, 'getSuppliers'])->name('get-suppliers');
            Route::get('/history-status-counts', [PpicPackagingCheckController::class, 'historyStatusCounts'])->name('history-status-counts')->middleware('permission:ppic.packaging-check.view');
            Route::get('/get-packaging-masters', [PpicPackagingCheckController::class, 'getPackagingMasters'])->name('get-packaging-masters');
            Route::get('/search-packaging-usage', [PpicPackagingCheckController::class, 'searchPackagingUsage'])->name('search-packaging-usage')->middleware('permission:ppic.packaging-check.view');

            Route::get('/calculate-show-preview', [PpicPackagingCheckController::class, 'calculateShowPreview'])->name('calculate-show-preview')->middleware('permission:ppic.packaging-check.view');
            Route::get('/{check}', [PpicPackagingCheckController::class, 'show'])->name('show')->middleware('permission:ppic.packaging-check.view');
            Route::get('/{check}/edit', [PpicPackagingCheckController::class, 'edit'])->name('edit')->middleware('permission:ppic.packaging-check.manage');
            Route::put('/{check}', [PpicPackagingCheckController::class, 'update'])->name('update')->middleware('permission:ppic.packaging-check.manage');
            Route::delete('/{check}', [PpicPackagingCheckController::class, 'destroy'])->name('destroy')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/create-purchase-request', [PpicPackagingCheckController::class, 'createPurchaseRequest'])->name('create-purchase-request')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/bulk-purchase-request', [PpicPackagingCheckController::class, 'bulkCreatePurchaseRequest'])->name('bulk-purchase-request')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/cancel-purchase-request', [PpicPackagingCheckController::class, 'cancelPurchaseRequest'])->name('cancel-purchase-request')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/bulk-cancel-purchase-request', [PpicPackagingCheckController::class, 'bulkCancelPurchaseRequest'])->name('bulk-cancel-purchase-request')->middleware('permission:ppic.packaging-check.manage');
            // Route::post('/{check}/update-supplier', [PpicPackagingCheckController::class, 'updateSupplier'])->name('update-supplier')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/booking', [PpicPackagingCheckController::class, 'booking'])->name('booking')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/booking-multi', [PpicPackagingCheckController::class, 'bookingMulti'])->name('booking-multi')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/cancel-booking', [PpicPackagingCheckController::class, 'cancelBooking'])->name('cancel-booking')->middleware('permission:ppic.packaging-check.cancel-booking');
            Route::post('/{check}/bulk-cancel-booking', [PpicPackagingCheckController::class, 'bulkCancelBooking'])->name('bulk-cancel-booking')->middleware('permission:ppic.packaging-check.cancel-booking');
            Route::post('/{check}/bulk-booking', [PpicPackagingCheckController::class, 'bulkBooking'])->name('bulk-booking')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/{check}/update-notes', [PpicPackagingCheckController::class, 'updateNotes'])->name('update-notes')->middleware('permission:ppic.packaging-check.manage');
            Route::post('/update-status-po', [PpicMaterialCheckController::class, 'updateStatusPo'])->name('update-status-po')->middleware('permission:ppic.material-check.update-status-po');
        });


        # Produksi
        Route::prefix('produksi')->name('produksi.')->group(function () {
            Route::get('/', [ProduksiController::class, 'index'])->name('index')->middleware('permission:ppic.produksi.view');
            Route::get('/create', [ProduksiController::class, 'create'])->name('create')->middleware('permission:ppic.produksi.create');
            Route::get('/create/{check}', [ProduksiController::class, 'createWithCheck'])->name('create.with-check')->middleware('permission:ppic.produksi.create');
            Route::get('/sample/create', [ProduksiController::class, 'sampleCreate'])->name('sample-create')->middleware('permission:ppic.produksi.create');
            Route::get('/sample/{production}/edit', [ProduksiController::class, 'sampleEdit'])->name('sample-edit')->middleware('permission:ppic.produksi.update');
            Route::post('/', [ProduksiController::class, 'store'])->name('store')->middleware('permission:ppic.produksi.create');
            Route::post('/calculate-batches', [ProduksiController::class, 'calculateBatches'])->name('calculate-batches')->middleware('permission:ppic.produksi.create');
            Route::get('/item/{item}/show', [ProduksiController::class, 'showItem'])->name('show-item')->middleware('permission:ppic.produksi.view');
            Route::put('/item/{item}/update', [ProduksiController::class, 'updateItem'])->name('update-item')->middleware('permission:ppic.produksi.update');
            Route::delete('/item/{item}/destroy', [ProduksiController::class, 'destroyItem'])->name('destroy-item')->middleware('permission:ppic.produksi.update');
            Route::get('/print-rencana', [ProduksiController::class, 'printRencana'])->name('print-rencana')->middleware('permission:ppic.produksi.view');
            Route::get('/print-batch', [ProduksiController::class, 'printBatch'])->name('print-batch');
            Route::get('/print-catatan-pengolahan-batch', [ProduksiController::class, 'printCatatanPengolahanBatch'])->name('print-catatan-pengolahan-batch')->middleware('permission:ppic.produksi.view');
            Route::get('/print-catatan-pengolahan-batch/v2', [ProduksiController::class, 'printCatatanPengolahanBatchV2'])->name('print-catatan-pengolahan-batch-v2')->middleware('permission:ppic.produksi.view');
            Route::get('/print-pemeriksaan-kesiapan-sarana', [ProduksiController::class, 'printPemeriksaanKesiapanBatch'])->name('print-pemeriksaan-kesiapan-sarana')->middleware('permission:ppic.produksi.view');
            Route::get('/print-catatan-pengkajian-batch', [ProduksiController::class, 'printCatatanPengkajianBatch'])->name('print-catatan-pengkajian-batch')->middleware('permission:ppic.produksi.view');
            Route::get('/print-catatan-inspeksi-jalur-pengemasan', [ProduksiController::class, 'printCatatanInspeksiJalurPengemasan'])->name('print-catatan-inspeksi-jalur-pengemasan')->middleware('permission:ppic.produksi.view');
            Route::get('/print-catatan-pengemasan-batch', [ProduksiController::class, 'printCatatanPengemasanBatch'])->name('print-catatan-pengemasan-batch')->middleware('permission:ppic.produksi.view');
            Route::get('/calculate-production', [ProduksiController::class, 'calculateProduction'])->name('calculate-production')->middleware('permission:ppic.produksi.view');
            Route::get('/calculate-production-preview', [ProduksiController::class, 'calculateProductionPreview'])->name('calculate-production-preview')->middleware('permission:ppic.produksi.view');
            Route::get('/calculate-ingredient-antara', [ProduksiController::class, 'calculateIngredientAntara'])->name('calculate-ingredient-antara')->middleware('permission:ppic.produksi.view');
            Route::get('/api/calculate-ingredient-antara', [ProduksiController::class, 'apiCalculateIngredientAntara'])->name('api.calculate-ingredient-antara')->middleware('permission:ppic.produksi.view');
            Route::get('/print-ingredient-antara', [ProduksiController::class, 'printIngredientAntara'])->name('print-ingredient-antara')->middleware('permission:ppic.produksi.view');
            Route::get('/print-catatan-pengolahan-batch-calculator', [ProduksiController::class, 'printCatatanPengolahanBatchCalculator'])->name('print-catatan-pengolahan-batch-calculator')->middleware('permission:ppic.produksi.view');
            Route::get('/print-catatan-pengolahan-sample-calculator', [ProduksiController::class, 'printCatatanPengolahanSampleCalculator'])->name('print-catatan-pengolahan-sample-calculator')->middleware('permission:ppic.produksi.view');
            Route::get('/print-catatan-pengolahan-sample', [ProduksiController::class, 'printCatatanPengolahanSampleList'])->name('print-catatan-pengolahan-sample')->middleware('permission:ppic.produksi.view');
            Route::post('/calculate-production-history', [ProduksiController::class, 'storeProductionCalculationHistory'])->name('calculate-production-history')->middleware('permission:ppic.produksi.view');
            Route::get('/api/checks', [ProduksiController::class, 'apiChecks'])->name('api.checks')->middleware('permission:ppic.produksi.view');
            Route::get('/api/batch-options', [ProduksiController::class, 'batchOptions'])->name('api.batch-options')->middleware('permission:ppic.produksi.view');
            Route::get('/api/packaging-options', [ProduksiController::class, 'packagingOptions'])->name('api.packaging-options')->middleware('permission:ppic.produksi.view');
            Route::get('/api/guidance-list', [ProduksiController::class, 'apiGuidanceList'])->name('api.guidance-list')->middleware('permission:ppic.produksi.view');
            Route::get('/guidance-preview/{id}', [ProduksiController::class, 'guidancePreview'])->name('guidance-preview')->middleware('permission:ppic.produksi.view');
            Route::post('/{item}/update-packaging', [ProduksiController::class, 'updatePackaging'])->name('update-packaging')->middleware('permission:ppic.produksi.update');
            Route::get('/penimbangan/{item}/proses', [PenimbanganController::class, 'proses'])->name('penimbangan.proses')->middleware('permission:ppic.produksi.view');
            Route::post('/penimbangan/{item}/selesai', [PenimbanganController::class, 'finish'])->name('penimbangan.finish')->middleware('permission:ppic.produksi.update');
            Route::post('/penimbangan/{item}/pending', [PenimbanganController::class, 'pending'])->name('penimbangan.pending')->middleware('permission:ppic.produksi.update');
            Route::post('/penimbangan/{item}/lanjut-proses', [PenimbanganController::class, 'lanjutProses'])->name('penimbangan.lanjut-proses')->middleware('permission:ppic.produksi.update');
            Route::post('/penimbangan/{item}/tandai-ditimbang', [PenimbanganController::class, 'tandaiDitimbang'])->name('penimbangan.tandai')->middleware('permission:ppic.produksi.update');
            Route::post('/penimbangan/{item}/update-notes', [PenimbanganController::class, 'updateNotes'])->name('penimbangan.update-notes')->middleware('permission:ppic.produksi.update');
            Route::post('/penimbangan/{item}/update-batch', [PenimbanganController::class, 'updateBatch'])->name('penimbangan.update-batch')->middleware('permission:ppic.produksi.update');

            # From development
            Route::post('/{production}/remove-po-item', [ProduksiController::class, 'removePoItem'])->name('remove-po-item')->middleware('permission:ppic.produksi.update');
            Route::post('/{production}/replace-po-items', [ProduksiController::class, 'replacePoItems'])->name('replace-po-items')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/update-rencana', [ProduksiController::class, 'updateRencana'])->name('update-rencana')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/update-notes', [ProduksiController::class, 'updateNotes'])->name('update-notes')->middleware('permission:ppic.produksi.update');
            Route::get('/{production}/show', [ProduksiController::class, 'show'])->name('show')->middleware('permission:ppic.produksi.view');
            Route::get('/{production}/edit', [ProduksiController::class, 'edit'])->name('edit')->middleware('permission:ppic.produksi.update');
            Route::put('/{production}/update', [ProduksiController::class, 'update'])->name('update')->middleware('permission:ppic.produksi.update');
        });

        # Penimbangan
        Route::prefix('penimbangan')->name('penimbangan.')->group(function () {
            Route::get('/', [ProduksiController::class, 'penimbangan'])->name('index')->middleware('permission:ppic.produksi.view');
            Route::get('/{item}', [PenimbanganController::class, 'detail'])->name('detail')->middleware('permission:ppic.produksi.view');
        });

        # Penimbangan QC
        Route::prefix('penimbangan-qc')->name('penimbangan.qc.')->controller(PenimbanganController::class)->group(function () {
            Route::get('/', 'qcIndex')->name('index')->middleware('permission:ppic.produksi.view');
            Route::get('/{item}', 'qcDetail')->name('detail')->middleware('permission:ppic.produksi.view');
            Route::post('/{item}', 'qcUpdate')->name('update')->middleware('permission:ppic.produksi.update');
        });

        # Mixing
        Route::prefix('mixing')->name('mixing.')->controller(MixingController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('permission:ppic.produksi.view');
            Route::get('/{item}', 'show')->name('show')->middleware('permission:ppic.produksi.view');
            Route::get('/{item}/detail', 'detail')->name('detail')->middleware('permission:ppic.produksi.view');
            Route::get('/{item}/edit', 'edit')->name('edit')->middleware('permission:ppic.produksi.view');
            Route::post('/{item}/start', 'start')->name('start')->middleware('permission:ppic.produksi.create');
            Route::post('/{item}/check-bahan-baku', 'checkBahanBaku')->name('check-bahan-baku')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/track-procedure', 'trackProcedure')->name('track-procedure')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/tambah-bahan-baku', 'tambahBahanBaku')->name('tambah-bahan-baku')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/hapus-bahan-baku/{tambahanBahanBaku}', 'hapusBahanBaku')->name('hapus-bahan-baku')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/tambah-prosedur', 'tambahProsedur')->name('tambah-prosedur')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/hapus-prosedur/{tambahanProsedur}', 'hapusProsedur')->name('hapus-prosedur')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/simpan-catatan', 'simpanCatatan')->name('simpan-catatan')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/hapus-catatan/{catatan}', 'hapusCatatan')->name('hapus-catatan')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/simpan-proses', 'simpanProses')->name('simpan-proses')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/pending', 'pending')->name('pending')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/lanjut-perbaikan', 'lanjutPerbaikan')->name('lanjut-perbaikan')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/advance-step', 'advanceStep')->name('advance-step')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/selesai', 'selesai')->name('selesai')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/qc-store', 'qcStore')->name('qc-store')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/kirim-gudang-ruahan', 'kirimGudangRuahan')->name('kirim-gudang-ruahan')->middleware('permission:ppic.produksi.update');
        });

        Route::prefix('mixing-qc')->name('mixing-qc.')->controller(MixingController::class)->middleware('permission:ppic.produksi.view')->group(function () {
            Route::get('/', 'qcIndex')->name('index');
            Route::get('/{item}/check', 'qcCheck')->name('check')->middleware('permission:ppic.produksi.update');
            Route::get('/{item}', 'qcShow')->name('show');
        });

        Route::prefix('ruahan-qc')->name('ruahan-qc.')->controller(RuahanQcController::class)->middleware('permission:qc.ruahan.view|qc.ruahan.process|qc.ruahan.create|qc.ruahan.edit|qc.ruahan.import|qc.ruahan.export')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/batch', 'batchDetail')->name('batch-detail');
            Route::get('/batch/pdf', 'batchPdf')->name('batch-pdf')->middleware('permission:qc.ruahan.view|qc.ruahan.process|qc.ruahan.export');
            Route::get('/api/specification', 'specification')->name('api.specification');
            Route::get('/api/batches', 'apiBatches')->name('api.batches');
            Route::get('/export', 'export')->name('export')->middleware('permission:qc.ruahan.process|qc.ruahan.export');
            Route::get('/template', 'template')->name('template')->middleware('permission:qc.ruahan.process|qc.ruahan.import');
            Route::post('/import', 'import')->name('import')->middleware('permission:qc.ruahan.process|qc.ruahan.import');
            Route::get('/create', 'create')->name('create')->middleware('permission:qc.ruahan.process|qc.ruahan.create');
            Route::post('/', 'store')->name('store')->middleware('permission:qc.ruahan.process|qc.ruahan.create');
            Route::get('/{ruahanQc}/edit', 'edit')->name('edit')->middleware('permission:qc.ruahan.process|qc.ruahan.edit');
            Route::put('/{ruahanQc}', 'update')->name('update')->middleware('permission:qc.ruahan.process|qc.ruahan.edit');
            Route::get('/{ruahanQc}/recheck', 'recheck')->name('recheck')->middleware('permission:qc.ruahan.process|qc.ruahan.edit');
            Route::put('/{ruahanQc}/recheck', 'storeRecheck')->name('recheck-store')->middleware('permission:qc.ruahan.process|qc.ruahan.edit');
            Route::delete('/{ruahanQc}', 'destroy')->name('destroy')->middleware('permission:qc.ruahan.process|qc.ruahan.edit');
            Route::delete('/{ruahanQc}/round', 'destroyRound')->name('round-destroy')->middleware('permission:qc.ruahan.process|qc.ruahan.edit');
            Route::get('/{ruahanQc}/pdf', 'pdf')->name('pdf')->middleware('permission:qc.ruahan.view|qc.ruahan.process|qc.ruahan.export');
            Route::get('/{ruahanQc}', 'show')->name('show');
        });

        # Filling
        Route::prefix('filling')->name('filling.')->controller(FillingController::class)->middleware('permission:ppic.produksi.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{item}/process', 'edit')->name('process')->middleware('permission:ppic.produksi.update');
            Route::get('/{item}/edit', 'edit')->name('edit')->middleware('permission:ppic.produksi.update');
            Route::put('/{item}/update', 'update')->name('update')->middleware('permission:ppic.produksi.update');
            Route::get('/{item}', 'show')->name('show');
            Route::get('/{item}/detail', 'detail')->name('detail');
            Route::get('/{item}/qc', 'qcShow')->name('qc-show');
            Route::post('/{item}/setup', 'setupStore')->name('setup')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/mulai', 'mulaiFilling')->name('mulai')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/step3', 'step3Store')->name('step3')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/advance-step', 'advanceStep')->name('advance-step')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/pending', 'pending')->name('pending')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/lanjut-proses', 'lanjutProses')->name('lanjut-proses')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/handover', 'handoverStore')->name('handover')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/handover/{handoverId}/terima', 'handoverUpdate')->name('handover.terima')->middleware('permission:ppic.produksi.update');
            Route::delete('/{item}/handover/{handoverId}', 'handoverDestroy')->name('handover.destroy')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/handover/{handoverId}/edit', 'handoverEdit')->name('handover.edit')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/selesai', 'selesai')->name('selesai')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/qc-store', 'qcStore')->name('qc-store')->middleware('permission:ppic.produksi.update');
            Route::get('/api/batch-ruahan', 'apiBatchRuahan')->name('api.batch-ruahan');
            Route::get('/api/kemasan-stock', 'apiKemasanStock')->name('api.kemasan-stock');
            Route::post('/{item}/checklist-toggle', 'apiChecklistToggle')->name('api.checklist-toggle')->middleware('permission:ppic.produksi.update');
        });

        # Sekunder
        Route::prefix('sekunder')->name('sekunder.')->controller(SekunderController::class)->middleware('permission:ppic.produksi.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/receiving', 'receiving')->name('receiving');
            Route::get('/packing-result', 'packingResult')->name('packing-result');
            Route::get('/packing-result/{box}/detail', 'packingResultDetail')->name('packing-result.detail');
            Route::post('/packing-result/{box}/qc-update', 'updateBoxQcStatus')->name('packing-result.qc-update')->middleware('permission:ppic.produksi.update');
            Route::get('/{item}', 'detail')->name('detail');
            Route::get('/{item}/process', 'show')->name('show');
            Route::get('/{item}/edit', 'edit')->name('edit')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/mulai', 'mulai')->name('mulai')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/pending', 'pending')->name('pending')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/lanjut-proses', 'lanjutProses')->name('lanjut-proses')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/update', 'update')->name('update')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/selesai', 'selesai')->name('selesai')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/kirim-gudang-produk-jadi', 'kirimGudangProdukJadi')->name('kirim-gudang-produk-jadi')->middleware('permission:ppic.produksi.update');
            Route::get('/{item}/box', 'boxGen')->name('box');
            Route::get('/{item}/boxes', 'boxes')->name('boxes');
            Route::get('/{item}/boxes/available', 'availableBoxes')->name('boxes.available');
            Route::get('/{item}/boxes/printable', 'printableBoxes')->name('boxes.printable');
            Route::post('/{item}/box', 'storeBox')->name('box.store')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/box/save', 'saveLabels')->name('box.save')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}/box/{box}/update-qty', 'updateBoxQty')->name('box.update-qty')->middleware('permission:ppic.produksi.update');
            Route::delete('/{item}/box/{box}', 'destroyBox')->name('box.destroy')->middleware('permission:ppic.produksi.update');
            Route::get('/{item}/print-label', 'printLabel')->name('print-label')->middleware('permission:ppic.produksi.update');
        });

        # Sekunder Label (halaman ringkas operator: input batch -> label terisi -> kirim GPJ)
        # Permission spesifik modul (lihat permission.md no. 103-109); role dipasang manual.
        Route::prefix('sekunder-label')->name('sekunder-label.')->controller(SekunderLabelController::class)->group(function () {
            # Detail dus via scan QR (portal) — boleh dipasang juga untuk role QC / Gudang PJ
            Route::get('/dus/{uuid}', 'showDus')->name('dus')->middleware('permission:ppic.sekunder-label.box-detail');
            Route::get('/', 'index')->name('index')->middleware('permission:ppic.sekunder-label.view');
            Route::get('/lookup', 'lookup')->name('lookup')->middleware('permission:ppic.sekunder-label.view|ppic.sekunder-label.create');
            Route::get('/batches', 'batches')->name('batches')->middleware('permission:ppic.sekunder-label.view|ppic.sekunder-label.create');
            Route::get('/create', 'create')->name('create')->middleware('permission:ppic.sekunder-label.create');
            Route::post('/save', 'save')->name('save')->middleware('permission:ppic.sekunder-label.create|ppic.sekunder-label.edit');
            Route::post('/kirim', 'kirim')->name('kirim')->middleware('permission:ppic.sekunder-label.send');
            Route::post('/merge-dus', 'mergeDus')->name('merge-dus')->middleware('permission:ppic.sekunder-label.edit');
            Route::delete('/dus/{box}', 'destroyBox')->name('destroy-box')->middleware('permission:ppic.sekunder-label.view|ppic.sekunder-label.create|ppic.sekunder-label.edit|ppic.sekunder-label.delete');
            Route::post('/{box}/tarik-kembali','tarikKembali')->name('tarik-kembali')->middleware('permission:ppic.sekunder-label.edit');
            Route::get('/{item}/edit', 'edit')->name('edit')->middleware('permission:ppic.sekunder-label.edit');
            Route::put('/{item}', 'update')->name('update')->middleware('permission:ppic.sekunder-label.edit');
            Route::delete('/{item}', 'destroy')->name('destroy')->middleware('permission:ppic.sekunder-label.delete');
            Route::get('/{item}', 'show')->name('show')->middleware('permission:ppic.sekunder-label.view');
            Route::get('/{item}/print-label', 'print')->name('print-label')->middleware('permission:ppic.sekunder-label.print');
        });

        # Scan QR
        Route::prefix('scan')->name('scan.')->controller(\App\Http\Controllers\Admin\Ppic\ScanController::class)->group(function () {
            Route::get('/{uuid}', 'showByUuid')->name('show');
            Route::post('/{uuid}/qc', 'qcAction')->name('qc')->middleware('auth');
            Route::post('/{uuid}/gudang/terima', 'gudangTerima')->name('gudang.terima')->middleware('permission:gudang-pj.receiving.receive');
            Route::post('/{uuid}/gudang/keluarkan', 'gudangKeluarkan')->name('gudang.keluarkan')->middleware('permission:gudang-pj.release');
        });
        Route::prefix('qc-filling')->name('filling.qc-check.')->controller(FillingQcCheckController::class)->middleware('permission:ppic.produksi.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{item}', 'show')->name('show');
            Route::get('/{item}/qc-check', 'qcCheck')->name('qc-check')->middleware('permission:ppic.produksi.update');
            Route::post('/{item}', 'store')->name('store')->middleware('permission:ppic.produksi.update');
        });

        # Revisi Formulasi
        Route::prefix('formula-revision')->name('formula-revision.')->group(function () {
            Route::get('/', [PpicFormulaRevisionController::class, 'index'])->name('index')->middleware('permission:ppic.formula-revision.view');
            Route::post('/', [PpicFormulaRevisionController::class, 'store'])->name('store')->middleware('permission:ppic.formula-revision.create');
            Route::post('/{revision}/process', [PpicFormulaRevisionController::class, 'process'])->name('process')->middleware('permission:ppic.formula-revision.process');
            Route::post('/{revision}/complete', [PpicFormulaRevisionController::class, 'complete'])->name('complete')->middleware('permission:ppic.formula-revision.complete');
            Route::post('/{revision}/reject', [PpicFormulaRevisionController::class, 'reject'])->name('reject')->middleware('permission:ppic.formula-revision.reject');
            Route::get('/checks', [PpicFormulaRevisionController::class, 'getChecks'])->name('checks')->middleware('permission:ppic.formula-revision.view');
            Route::get('/checks/{check}/ingredients', [PpicFormulaRevisionController::class, 'getCheckIngredients'])->name('checks.ingredients')->middleware('permission:ppic.formula-revision.view');
            Route::get('/formulas-release', [PpicFormulaRevisionController::class, 'getFormulasRelease'])->name('formulas-release')->middleware('permission:ppic.formula-revision.view');
            Route::get('/{revision}', [PpicFormulaRevisionController::class, 'show'])->name('show')->middleware('permission:ppic.formula-revision.view');
        });
    });

    # Product Costing
    Route::prefix('costing')->name('costing.')->group(function () {
        Route::prefix('price-requests')->name('price-requests.')->controller(\App\Http\Controllers\Admin\Costing\PriceRequestController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('permission:view price requests|create price requests');
            Route::post('/', 'store')->name('store')->middleware('permission:create price requests');
            // Harus sebelum /{priceRequest} agar tidak tertangkap sebagai model binding.
            Route::get('/quotation-search', 'searchQuotations')->name('quotation-search')->middleware('permission:view quotations|create quotations|edit quotations|approve quotations');
            Route::post('/{priceRequest}/quotation', 'attachQuotation')->name('attach-quotation')->middleware('permission:view quotations|create quotations|edit quotations|approve quotations');
            Route::get('/{priceRequest}', 'show')->name('show')->middleware('permission:view price requests');
            Route::delete('/{priceRequest}', 'destroy')->name('destroy')->middleware('permission:delete price requests');
        });
        Route::prefix('quotations')->name('quotations.')->controller(\App\Http\Controllers\Admin\Costing\QuotationController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('permission:view quotations|create quotations|edit quotations|approve quotations');
            Route::get('/create', 'create')->name('create')->middleware('permission:create quotations');
            Route::get('/hpp-rows/{hppCalculation}', 'hppRows')->name('hpp-rows')->middleware('permission:create quotations');
            Route::post('/', 'store')->name('store')->middleware('permission:create quotations');
            Route::get('/{quotation}', 'show')->name('show')->middleware('permission:view quotations|create quotations|edit quotations|approve quotations');
            Route::get('/{quotation}/pdf', 'pdf')->name('pdf')->middleware('permission:view quotations|create quotations|edit quotations|approve quotations');
            Route::get('/{quotation}/edit', 'edit')->name('edit')->middleware('permission:edit quotations');
            Route::put('/{quotation}', 'update')->name('update')->middleware('permission:edit quotations');
            Route::post('/{quotation}/items', 'addItem')->name('items.store')->middleware('permission:edit quotations');
            Route::put('/{quotation}/rows', 'updateRows')->name('rows.update')->middleware('permission:edit quotations');
            Route::delete('/{quotation}/items/{item}', 'removeItem')->name('items.destroy')->middleware('permission:edit quotations');
            Route::post('/{quotation}/share', 'share')->name('share')->middleware('permission:edit quotations');
            Route::post('/{quotation}/approve', 'approve')->name('approve')->middleware('permission:approve quotations');
            Route::post('/{quotation}/revise', 'revise')->name('revise')->middleware('permission:create quotations');
            Route::delete('/{quotation}', 'destroy')->name('destroy')->middleware('permission:delete quotations');
        });

        Route::get('hpp-calculations', [HppCalculationController::class, 'index'])
            ->name('hpp-calculations.index')->middleware('permission:view hpp calculations|create hpp calculations');
        Route::get('hpp-calculations/create', [HppCalculationController::class, 'create'])
            ->name('hpp-calculations.create')->middleware('permission:create hpp calculations');
        Route::get('formulas/search', [HppCalculationController::class, 'searchFormulas'])
            ->name('formula-search')->middleware('permission:create hpp calculations');
        Route::get('customers/search', [HppCalculationController::class, 'searchCustomers'])
            ->name('customer-search')->middleware('permission:create hpp calculations|edit hpp calculations|create price requests');
        Route::get('formulas/{formula}/items', [HppCalculationController::class, 'formulaItems'])
            ->name('formula-items')->middleware('permission:create hpp calculations');
        Route::post('hpp-calculations', [HppCalculationController::class, 'store'])
            ->name('hpp-calculations.store')->middleware('permission:create hpp calculations');
        Route::get('hpp-calculations/{hppCalculation}/edit', [HppCalculationController::class, 'edit'])
            ->name('hpp-calculations.edit')->middleware('permission:edit hpp calculations');
        Route::put('hpp-calculations/{hppCalculation}', [HppCalculationController::class, 'update'])
            ->name('hpp-calculations.update')->middleware('permission:edit hpp calculations');
        Route::delete('hpp-calculations/{hppCalculation}', [HppCalculationController::class, 'destroy'])
            ->name('hpp-calculations.destroy')->middleware('permission:delete hpp calculations');
        Route::get('hpp-calculations/{hppCalculation}/export/{format}', [HppCalculationController::class, 'export'])
            ->name('hpp-calculations.export')->middleware('permission:view hpp calculations');
        Route::post('hpp-calculations/{hppCalculation}/approve', [HppCalculationController::class, 'approve'])
            ->name('hpp-calculations.approve')->middleware('permission:approve hpp calculations');
        Route::get('hpp-calculations/{hppCalculation}', [HppCalculationController::class, 'show'])
            ->name('hpp-calculations.show')->middleware('permission:view hpp calculations');
        Route::get('parameters', [HppCalculationController::class, 'parameters'])
            ->name('parameters.index')->middleware('permission:manage costing parameters');
        Route::post('parameters', [HppCalculationController::class, 'storeParameter'])
            ->name('parameters.store')->middleware('permission:manage costing parameters');
        Route::put('parameters/{costingParameter}', [HppCalculationController::class, 'updateParameter'])
            ->name('parameters.update')->middleware('permission:manage costing parameters');
        Route::delete('parameters/{costingParameter}', [HppCalculationController::class, 'destroyParameter'])
            ->name('parameters.destroy')->middleware('permission:manage costing parameters');
    });

    # Quality Control
    Route::prefix('qc')->name('qc.')->group(function () {

        Route::prefix('coa-finished-goods')->name('coa-finished-goods.')->controller(CoaProdukJadiController::class)->group(function () {
            Route::get('/', 'index')->name('index')->middleware('permission:coa.produkjadi.view');
            Route::get('/create', 'create')->name('create')->middleware('permission:coa.produkjadi.process');
            Route::post('/', 'store')->name('store')->middleware('permission:coa.produkjadi.process');
            Route::get('/batch/{item}', 'batchData')->name('batch-data')->middleware('permission:coa.produkjadi.view');
            Route::get('/{coaProdukJadi}', 'show')->name('show')->middleware('permission:coa.produkjadi.view');
            Route::get('/{coaProdukJadi}/print', 'print')->name('print')->middleware('permission:coa.produkjadi.view');
            Route::get('/{coaProdukJadi}/edit', 'edit')->name('edit')->middleware('permission:coa.produkjadi.process');
            Route::put('/{coaProdukJadi}', 'update')->name('update')->middleware('permission:coa.produkjadi.process');
        });

        # Spesifikasi QC (bahan baku, bahan pengemas, ruahan, produk jadi). Permission dicek per jenis di controller.
        Route::prefix('specifications/{slug}')
            ->where(['slug' => 'raw-material|packaging|bulk|finished-goods'])
            ->name('specifications.')
            ->controller(QcSpecificationController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{specification}/pdf', 'pdf')->name('pdf');
                Route::get('/{specification}', 'show')->name('show');
                Route::get('/{specification}/edit', 'edit')->name('edit');
                Route::put('/{specification}', 'update')->name('update');
                Route::delete('/{specification}', 'destroy')->name('destroy');
            });

        # Redirect URL lama (Indonesia) ke URL baru (Inggris)
        Route::redirect('coa-produk-jadi', '/portal/qc/coa-finished-goods', 301);
        Route::redirect('coa-produk-jadi/{any}', '/portal/qc/coa-finished-goods/{any}', 301)->where('any', '.*');

        Route::resource('kop-batch-records', KopBatchRecordController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->middleware('permission:view kop-batch-record');
    });
});

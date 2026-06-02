<?php

use App\Http\Controllers\Admin\AI\CustomAiController;

# Auth & Base Controllers
use App\Http\Controllers\Admin\CRM\BrandController;
use App\Http\Controllers\Admin\CRM\CustomerContactController;
use App\Http\Controllers\Admin\CRM\CustomerController;
use App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController;
use App\Http\Controllers\Admin\DeliveryNote\FeedbackController;
use App\Http\Controllers\Admin\DeliveryNote\MonitorController;
use App\Http\Controllers\Admin\Finance\ConverterController;
use App\Http\Controllers\Admin\Finance\InvoiceController;
use App\Http\Controllers\Admin\Finance\PoChangeRequestController;
use App\Http\Controllers\Admin\Finance\PurchaseOrderController;
use App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController;

# Master Data Controllers
use App\Http\Controllers\Admin\Finance\PoSignoffController;
use App\Http\Controllers\Admin\Finance\PurchaseOrderPdfController;
use App\Http\Controllers\Admin\Finance\PurchaseOrderRequestController;
use App\Http\Controllers\Admin\Finance\SalesOrderController;

# CRM Controllers
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\LogisticsLab\IngredientFunctionController;
use App\Http\Controllers\Admin\LogisticsLab\IngredientInciMapController;

# RnD & Pre-Development Controllers (Aliased for uniqueness)
use App\Http\Controllers\Admin\LogisticsLab\IngredientMasterController;
use App\Http\Controllers\Admin\LogisticsLab\IngredientsTechnicalController;
use App\Http\Controllers\Admin\LogisticsLab\MaterialController;
use App\Http\Controllers\Admin\LogisticsLab\PackagingTypeController;
use App\Http\Controllers\Admin\LogisticsLab\PenerimaanBarangController;
use App\Http\Controllers\Admin\LogisticsLab\ResourceMachineController;
use App\Http\Controllers\Admin\LogisticsLab\SupplierController;
use App\Http\Controllers\Admin\LogisticsLab\UomController;
use App\Http\Controllers\Admin\LogisticsLab\WarehouseController;

# Delivery Note Controllers
use App\Http\Controllers\Admin\Marketing\BpomController;
use App\Http\Controllers\Admin\Marketing\SampleRequestController as MarketingSampleRequestController;
use App\Http\Controllers\Admin\MasterData\AttributeController;
use App\Http\Controllers\Admin\MasterData\AttributeGroupController;

# Marketing Controllers
use App\Http\Controllers\Admin\MasterData\CompanyController;

# Logistics & Lab Controllers
use App\Http\Controllers\Admin\MasterData\DivisionController;
use App\Http\Controllers\Admin\MasterData\EmployeeController;
use App\Http\Controllers\Admin\MasterData\ProductController;
use App\Http\Controllers\Admin\PreDevelopment\PrototypeRequestController;
use App\Http\Controllers\Admin\PreDevelopment\SampleRequestController as AdminSampleRequestController;
use App\Http\Controllers\Admin\Purchasing\PurchaseRequestController;
use App\Http\Controllers\Admin\Registration\FormulationIncinameController;
use App\Http\Controllers\Admin\Registration\TrackingNotificationController;
use App\Http\Controllers\Admin\RnD\FormulaController;
use App\Http\Controllers\Admin\RnD\FormulaDetailController;
use App\Http\Controllers\Admin\RnD\FormulaProcedureController;
use App\Http\Controllers\Admin\RnD\FormulaSpecificationController;
use App\Http\Controllers\Admin\RnD\FormulationVerificationController;
use App\Http\Controllers\Admin\RnD\MonitoringRnDController;
use App\Http\Controllers\Admin\RnD\ProcedureController;
use App\Http\Controllers\Admin\RnD\ProductApprovalController;
use App\Http\Controllers\Admin\RnD\ProductApprovalPrintController;
use App\Http\Controllers\Admin\RnD\ProductCategoryController;
use App\Http\Controllers\Admin\RnD\SampleRequestController as RndSampleRequestController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UploadImageEditor;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Client\InterfaceController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;




Route::get('/', [LoginController::class , 'showLoginForm']);
Route::get('/pending', [InterfaceController::class , 'pending']);

Route::get('/verify/{code?}', [VerificationController::class , 'verify'])->name('verification.verify');
Route::get('/verify/{code}/print', [VerificationController::class , 'printPdf'])->name('verification.print');

// Public Customer Sign for Product Approval
Route::get('/approval/{approval}/customer-sign/{token}', [ProductApprovalController::class , 'customerSignPage'])->name('public.product-approval.customer-sign');
Route::post('/approval/{approval}/customer-sign/{token}', [ProductApprovalController::class , 'customerSignSubmit'])->name('public.product-approval.customer-sign.submit');

// Public Customer Sign for Purchase Order
Route::get('/po/{po}/customer-sign/{token}', [\App\Http\Controllers\Admin\Finance\PoSignoffController::class, 'customerSignPage'])->name('public.po.customer-sign');
Route::post('/po/{po}/customer-sign/{token}', [\App\Http\Controllers\Admin\Finance\PoSignoffController::class, 'customerSignSubmit'])->name('public.po.customer-sign.submit');

// Public Invoice Upload Bukti Pembayaran
Route::get('/invoice/{invoiceId}/upload-payment/{token}', [\App\Http\Controllers\Public\InvoiceUploadController::class, 'show'])->name('public.invoice.upload');
Route::post('/invoice/{invoiceId}/upload-payment/{token}', [\App\Http\Controllers\Public\InvoiceUploadController::class, 'submit'])->name('public.invoice.upload.submit');

// Language Switcher
Route::get('/language/{locale}', [LanguageController::class , 'switch'])->name('language.switch');

# Auth
Route::group(['prefix' => 'portal', 'controller' => LoginController::class], function () {
    Route::get('/login', 'showLoginForm')->name('login');
    Route::post('/login', 'login')->name('portal.login.submit');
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

    Route::get('test-topbar', function () {
            return view('test_topbar');
        }
        );

        # Image Handler
        Route::group(['prefix' => 'image', 'controller' => UploadImageEditor::class], function () {
            Route::post('upload-image', 'uploadImage')->name('uploadImage');
            Route::post('delete-image', 'deleteImage')->name('deleteImage');
        }
        );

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
        }
        );

        # Notifications
        Route::post('/notifications/{id}/mark-as-read', [\App\Http\Controllers\NotificationController::class , 'markAsRead'])->name('notifications.mark-as-read');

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
        }
        );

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
        }
        );

        # Company management
        Route::resource('companies', CompanyController::class)->middleware('permission:view companies');
        Route::get('companies-template/download', [CompanyController::class , 'downloadTemplate'])->name('companies.template.download');
        Route::post('companies-import/process', [CompanyController::class , 'import'])->name('companies.import');
        Route::get('companies-import/instructions', [CompanyController::class , 'getImportInstructions'])->name('companies.import.instructions');

        # Bank management - API only (no view index)
        Route::get('banks/list', [\App\Http\Controllers\Admin\MasterData\BankController::class , 'list'])->name('banks.list');
        Route::get('banks/{id}', [\App\Http\Controllers\Admin\MasterData\BankController::class , 'show'])->name('banks.show');
        Route::post('banks', [\App\Http\Controllers\Admin\MasterData\BankController::class , 'store'])->name('banks.store');
        Route::put('banks/{id}', [\App\Http\Controllers\Admin\MasterData\BankController::class , 'update'])->name('banks.update');
        Route::delete('banks/{id}', [\App\Http\Controllers\Admin\MasterData\BankController::class , 'destroy'])->name('banks.destroy');

        # Bank Account management (global - dipakai dari menu company, karyawan, supplier, customer)
        Route::get('bank-accounts', [\App\Http\Controllers\Admin\MasterData\BankAccountController::class , 'index'])->name('bank-accounts.index');
        Route::post('bank-accounts', [\App\Http\Controllers\Admin\MasterData\BankAccountController::class , 'store'])->name('bank-accounts.store');
        Route::put('bank-accounts/{id}', [\App\Http\Controllers\Admin\MasterData\BankAccountController::class , 'update'])->name('bank-accounts.update');
        Route::delete('bank-accounts/{id}', [\App\Http\Controllers\Admin\MasterData\BankAccountController::class , 'destroy'])->name('bank-accounts.destroy');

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
        Route::post('products-store-uom', [ProductController::class , 'storeUom'])->name('products.store-uom');

        # Attribute Management
        Route::resource('attribute-groups', AttributeGroupController::class)->middleware('permission:view attribute groups');
        Route::get('attribute-groups-export', [AttributeGroupController::class , 'export'])->name('attribute-groups.export');
        Route::get('attribute-groups-template', [AttributeGroupController::class , 'downloadTemplate'])->name('attribute-groups.template');
        Route::post('attribute-groups-import', [AttributeGroupController::class , 'import'])->name('attribute-groups.import');
        Route::resource('attributes', AttributeController::class)->middleware('permission:view attributes');

        # CRM management
        Route::resource('customers', CustomerController::class)->middleware('permission:view customers');
        Route::get('customers/template/download', [CustomerController::class , 'downloadTemplate'])->name('customers.template.download');
        Route::post('customers/import', [CustomerController::class , 'import'])->name('customers.import');
        Route::get('customers/import/instructions', [CustomerController::class , 'getImportInstructions'])->name('customers.import.instructions');
        Route::get('customers/by-company', [CustomerController::class , 'getByCompany'])->name('customers.by-company');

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
        }
        );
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
        }
        );
        Route::get('sample-requests/create', [AdminSampleRequestController::class , 'create'])->name('sample-requests.create');
        Route::post('sample-requests', [AdminSampleRequestController::class , 'store'])->name('sample-requests.store');
        Route::get('sample-requests/{sampleRequest}/edit', [AdminSampleRequestController::class , 'edit'])->name('sample-requests.edit');
        Route::put('sample-requests/{sampleRequest}', [AdminSampleRequestController::class , 'update'])->name('sample-requests.update');
        Route::delete('sample-requests/{sampleRequest}', [AdminSampleRequestController::class , 'destroy'])->name('sample-requests.destroy');

        # \t
        Route::get('prototype-requests/status-counts', [PrototypeRequestController::class, 'getStatusCounts'])->name('prototype-requests.status-counts');
        Route::resource('prototype-requests', PrototypeRequestController::class);
        Route::post('prototype-requests/{prototype_request}/update-status', [PrototypeRequestController::class, 'updateStatus'])->name('prototype-requests.update-status');

        # Purchasing - Purchase Request
        Route::get('purchase-requests/status-counts', [PurchaseRequestController::class, 'getStatusCounts'])->name('purchase-requests.status-counts')->middleware('permission:view purchase requests');
        Route::get('purchase-requests/search-items', [PurchaseRequestController::class, 'searchItems'])->name('purchase-requests.search-items')->middleware('permission:view purchase requests');
        Route::get('purchase-requests/{purchase_request}/items-detail', [PurchaseRequestController::class, 'itemsDetail'])->name('purchase-requests.items-detail')->middleware('permission:view purchase requests');
        Route::post('purchase-requests/{purchase_request}/review-items', [PurchaseRequestController::class, 'reviewItems'])->name('purchase-requests.review-items')->middleware('permission:approve purchase requests');
        Route::post('purchase-requests/review-item/{item}', [PurchaseRequestController::class, 'reviewSingleItem'])->name('purchase-requests.review-single-item')->middleware('permission:approve purchase requests');
        Route::put('purchase-requests/item/{item}', [PurchaseRequestController::class, 'updateItem'])->name('purchase-requests.update-item')->middleware('permission:edit purchase requests');
        Route::delete('purchase-requests/item/{item}', [PurchaseRequestController::class, 'destroyItem'])->name('purchase-requests.destroy-item')->middleware('permission:delete purchase requests');
        Route::resource('purchase-requests', PurchaseRequestController::class)->middleware('permission:view purchase requests');
        Route::post('purchase-requests/{purchase_request}/submit', [PurchaseRequestController::class, 'submit'])->name('purchase-requests.submit')->middleware('permission:view purchase requests');
        Route::post('purchase-requests/{purchase_request}/approve', [PurchaseRequestController::class, 'approve'])->name('purchase-requests.approve')->middleware('permission:approve purchase requests');
        Route::post('purchase-requests/{purchase_request}/reject', [PurchaseRequestController::class, 'reject'])->name('purchase-requests.reject')->middleware('permission:approve purchase requests');

        # Purchasing - Procurement Order
        Route::get('procurement-orders/search-pr-items', [\App\Http\Controllers\Admin\Purchasing\ProcurementOrderController::class, 'searchPrItems'])->name('procurement-orders.search-pr-items')->middleware('permission:view procurement orders');
        Route::get('procurement-orders/search-master-items', [\App\Http\Controllers\Admin\Purchasing\ProcurementOrderController::class, 'searchMasterItems'])->name('procurement-orders.search-master-items')->middleware('permission:view procurement orders');
        Route::get('procurement-orders/get-rate', [\App\Http\Controllers\Admin\Purchasing\ProcurementOrderController::class, 'getRate'])->name('procurement-orders.get-rate');
        Route::get('procurement-orders/converters', [\App\Http\Controllers\Admin\Purchasing\ProcurementOrderController::class, 'getConverters'])->name('procurement-orders.converters');
        Route::patch('procurement-orders/{procurementOrder}/status', [\App\Http\Controllers\Admin\Purchasing\ProcurementOrderController::class, 'updateStatus'])->name('procurement-orders.update-status')->middleware('permission:edit procurement orders');
        Route::post('procurement-orders/{procurementOrder}/delivery', [\App\Http\Controllers\Admin\Purchasing\ProcurementOrderController::class, 'updateDelivery'])->name('procurement-orders.update-delivery')->middleware('permission:edit procurement orders');
        Route::resource('procurement-orders', \App\Http\Controllers\Admin\Purchasing\ProcurementOrderController::class)->middleware('permission:view procurement orders');
        Route::get('procurement-orders/{procurementOrder}/pdf', [\App\Http\Controllers\Admin\Purchasing\ProcurementOrderPdfController::class, 'preview'])->name('procurement-orders.pdf');

        # Marketing Sample Request (Khusus Marketing)
        Route::group(['prefix' => 'marketing/sample-requests', 'as' => 'marketing.sample-requests.', 'middleware' => 'permission:view marketing sample requests'], function () {
            Route::get('/', [MarketingSampleRequestController::class , 'index'])->name('index');
            Route::get('/status-counts', [MarketingSampleRequestController::class , 'getStatusCounts'])->name('status-counts');
            Route::get('/create', [MarketingSampleRequestController::class , 'create'])->name('create');
            Route::post('/store-packaging', [MarketingSampleRequestController::class , 'storePackaging'])->name('store-packaging');
            Route::get('/show/{id}', [MarketingSampleRequestController::class , 'show'])->name('show');
            Route::post('/', [MarketingSampleRequestController::class , 'store'])->name('store');
            Route::get('/{id}/edit', [MarketingSampleRequestController::class , 'edit'])->name('edit');
            Route::put('/{id}', [MarketingSampleRequestController::class , 'update'])->name('update');
            Route::delete('/{id}', [MarketingSampleRequestController::class , 'destroy'])->name('destroy');
            Route::post('/{id}/submit-review', [MarketingSampleRequestController::class , 'submitForReview'])->name('submit-review');
        }
        );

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
        }
        );

        # Contextual Messaging (web session auth)
        Route::prefix('messaging/context')->name('messaging.context.')->group(function () {
            Route::get ('messages',              [\App\Http\Controllers\Admin\Messaging\ContextualMessageController::class, 'messages'])->name('messages');
            Route::post('send',                  [\App\Http\Controllers\Admin\Messaging\ContextualMessageController::class, 'send'])->name('send');
            Route::put ('messages/{id}',         [\App\Http\Controllers\Admin\Messaging\ContextualMessageController::class, 'update'])->name('update');
            Route::delete('messages/{id}',       [\App\Http\Controllers\Admin\Messaging\ContextualMessageController::class, 'delete'])->name('delete');
            Route::get ('messages/{id}/reads',   [\App\Http\Controllers\Admin\Messaging\ContextualMessageController::class, 'reads'])->name('reads');
        });

        # Formulation management (RnD)
        Route::group(['middleware' => 'permission:view formulas'], function () {
            Route::get('formulas', [FormulaController::class , 'index'])->name('formulas.index');
            Route::get('formulas/status-counts', [FormulaController::class , 'getStatusCounts'])->name('formulas.status-counts');
            Route::get('formulas-detailed-data', [FormulaController::class , 'getDetailedData'])->name('formulas.detailed-data');
        }
        );
        Route::get('formulas-pending-requests', [FormulaController::class , 'pendingSampleRequests'])->name('formulas.pending-requests')->middleware('permission:view pending requests');
        Route::get('formulas/{id}/print', [FormulaController::class , 'print'])->name('formulas.print')->middleware('permission:view formulas');
        Route::get('formulas/create', [FormulaController::class , 'create'])->name('formulas.create');
        Route::post('formulas', [FormulaController::class , 'store'])->name('formulas.store');
        Route::get('formulas/{formula}/edit', [FormulaController::class , 'edit'])->name('formulas.edit');
        Route::group(['middleware' => 'permission:view formulas'], function () {
            Route::get('formulas/{formula}', [FormulaController::class , 'show'])->name('formulas.show');
        }
        );
        Route::put('formulas/{formula}', [FormulaController::class , 'update'])->name('formulas.update');
        Route::delete('formulas/{formula}', [FormulaController::class , 'destroy'])->name('formulas.destroy');
        Route::get('formulas-from-request/{id}', [FormulaController::class , 'createFromRequest'])->name('formulas.create-from-request')->middleware('permission:create formulasi request');
        Route::get('formulas/{id}/create-trial', [FormulaController::class , 'createTrial'])->name('formulas.create-trial')->middleware('permission:create trial');
        Route::get('formulas/sample-request/{id}/detail', [FormulaController::class , 'getSampleRequestDetail'])->name('formulas.sample-request.detail');
        Route::get('formulas/{id}/details', [FormulaController::class , 'getFormulaDetails'])->name('formulas.details')->middleware('permission:view formulas');
        Route::post('formulas/{id}/import-composition', [FormulaController::class , 'importComposition'])->name('formulas.import-composition')->middleware('permission:edit formulas');

        # Formula Details management
        Route::post('formula-details', [FormulaDetailController::class , 'store'])->name('formula-details.store');
        Route::put('formula-details/{formulaDetail}', [FormulaDetailController::class , 'update'])->name('formula-details.update');
        Route::delete('formula-details/{formulaDetail}', [FormulaDetailController::class , 'destroy'])->name('formula-details.destroy');
        Route::post('formula-details/{formulaId}/recalculate', [FormulaDetailController::class , 'recalculate'])->name('formula-details.recalculate');
        Route::get('formula-details/suppliers/{ingredientId}', [FormulaDetailController::class , 'getSuppliersByIngredient'])->name('formula-details.suppliers');

        # Formula Specifications management
        Route::group(['middleware' => 'permission:view formula specifications'], function () {
            Route::get('formula-specifications', [FormulaSpecificationController::class , 'index'])->name('formula-specifications.index');
            Route::get('formula-specifications/status-counts', [FormulaSpecificationController::class , 'getStatusCounts'])->name('formula-specifications.status-counts');
            Route::get('formula-specifications/search-formulas', [FormulaSpecificationController::class , 'searchFormulas'])->name('formula-specifications.search-formulas');
            Route::get('formula-specifications/get-by-formula', [FormulaSpecificationController::class , 'getSpecificationByFormula'])->name('formula-specifications.get-by-formula');
        }
        );
        Route::get('formula-specifications/create', [FormulaSpecificationController::class , 'create'])->name('formula-specifications.create')->middleware('permission:create formula specifications');
        Route::group(['middleware' => 'permission:view formula specifications'], function () {
            Route::get('formula-specifications/{specification}', [FormulaSpecificationController::class , 'show'])->name('formula-specifications.show');
        }
        );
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
        }
        );

        # Procedures management
        Route::get('procedures', [ProcedureController::class , 'index'])->name('procedures.index')->middleware('permission:view procedures');
        Route::get('procedures/create', [ProcedureController::class , 'create'])->name('procedures.create');
        Route::get('procedures/{procedure}/print', [ProcedureController::class , 'print'])->name('procedures.print')->middleware('permission:view procedures');
        Route::get('procedures/{procedure}', [ProcedureController::class , 'show'])->name('procedures.show')->middleware('permission:view procedures');
        Route::get('procedures-formula-info/{id}', [ProcedureController::class , 'getFormulaInfo'])->name('procedures.formula-info');
        Route::post('procedures', [ProcedureController::class , 'store'])->name('procedures.store');
        Route::get('procedures/{procedure}/edit', [ProcedureController::class , 'edit'])->name('procedures.edit');
        Route::put('procedures/{procedure}', [ProcedureController::class , 'update'])->name('procedures.update');
        Route::delete('procedures/{procedure}', [ProcedureController::class , 'destroy'])->name('procedures.destroy');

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
        }
        );

        Route::get('api/formula/{formula}/specification', [ProductApprovalController::class, 'getFormulaSpecification']);
        Route::get('api/sample-request/{sampleRequest}/formulas', [ProductApprovalController::class, 'getFormulasBySampleRequest']);
        Route::get('api/customers-with-approved-samples', [ProductApprovalController::class, 'getCustomersWithApprovedSamples']);
        Route::get('api/customer/{customer}/brands-with-approved-samples', [ProductApprovalController::class, 'getBrandsWithApprovedSamples']);
        Route::get('api/sample-request/{sampleRequest}/formulas-received-list', [ProductApprovalController::class, 'getSampleRequestsWithReceivedFormulas']);
        Route::get('api/customer/{customer}/sample-requests-with-formulas', [ProductApprovalController::class, 'getSampleRequestsByCustomer']);
        Route::get('api/customer/{customer}/formulas', [ProductApprovalController::class, 'getFormulasByCustomer']);
        Route::get('api/sample-request/{sampleRequest}/formulas-received', [ProductApprovalController::class, 'getFormulasReceived']);

        # Delivery Note System
        Route::prefix('delivery-note')->name('delivery-note.')->group(function () {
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
                    Route::get('/{id}',                 [FeedbackController::class , 'show'])->name('show');
                });
                Route::post('/update-item-status/{id}', [FeedbackController::class , 'updateStatus'])->name('update-item-status');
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

        # Marketing Routes
        Route::prefix('marketing')->name('marketing.')->group(function () {
            Route::get('bpom/create',                       [BpomController::class , 'create'])->name('bpom.create');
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

        // Keep only destroy route for deleting INCI from ingredient master detail page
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
        Route::resource('packaging-types', PackagingTypeController::class)->middleware('permission:view packaging types');
        Route::get('packaging-types/template/download',     [PackagingTypeController::class , 'downloadTemplate'])->name('packaging-types.download-template');
        Route::post('packaging-types/import',               [PackagingTypeController::class , 'import'])->name('packaging-types.import');
        Route::get('packaging-types/import/instructions',   [PackagingTypeController::class , 'getImportInstructions'])->name('packaging-types.import.instructions');

        # Packaging Master
        Route::resource('packaging-master', \App\Http\Controllers\Admin\MasterData\PackagingMasterController::class);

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
                Route::get('formulation-inciname/{id}',                 [FormulationIncinameController::class , 'show'])->name('formulation-inciname.show');
                Route::get('formulation-inciname/{id}/print',           [FormulationIncinameController::class , 'print'])->name('formulation-inciname.print');
            });
        });

        # Formulation Verification (RnD)
        Route::middleware('permission:view formulation verification')->group(function () {
            Route::get('formulation-verification',                      [FormulationVerificationController::class , 'index'])->name('formulation-verification.index');
            Route::get('formulation-verification/{id}',                 [FormulationVerificationController::class , 'show'])->name('formulation-verification.show');
        });

        Route::middleware('permission:update formulation verification')->group(function () {
            Route::post('formulation-verification/update-status',       [FormulationVerificationController::class , 'updateStatus'])->name('formulation-verification.update-status');
            Route::post('formulation-verification/{id}/update-detail',  [FormulationVerificationController::class , 'updateDetail'])->name('formulation-verification.update-detail');
        });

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

        #PO
        Route::group(['prefix' => 'purchase-orders-in', 'as' => 'purchase-orders-in.'], function () {
            Route::get('get-products',              [PurchaseOrderController::class , 'getProducts'])->name('get-products');
            Route::get('get-brands-by-customer',    [PurchaseOrderController::class , 'getBrandsByCustomer'])->name('get-brands-by-customer');
            Route::get('search-formulas',           [PurchaseOrderController::class , 'searchFormulas'])->name('search-formulas');
            Route::get('generate-number',           [PurchaseOrderController::class , 'generateNumber'])->name('generate-number');
            Route::get('{id}/pdf',                  [PurchaseOrderPdfController::class, 'preview'])->name('pdf');
            Route::get('{id}/pdf2',                 [PurchaseOrderPdfController::class, 'preview_2'])->name('pdf2');

            Route::post('{id}/confirm',     [PurchaseOrderController::class , 'confirm'])->name('confirm');
            Route::post('{id}/set-pending', [PurchaseOrderController::class , 'setPending'])->name('set-pending');
            Route::post('{id}/process',     [PurchaseOrderController::class , 'processOrder'])->name('process');
            Route::post('{id}/complete',    [PurchaseOrderController::class , 'completeOrder'])->name('complete');
            Route::post('{id}/send',        [PurchaseOrderController::class , 'send'])->name('send');
            Route::post('{id}/reject',      [PurchaseOrderController::class , 'reject'])->name('reject');
            Route::post('{id}/cancel',      [PurchaseOrderController::class , 'cancelPO'])->name('cancel');

            // Signoffs
            Route::post('{poId}/signoffs/{signoffId}/sign',     [PoSignoffController::class, 'sign'])->name('signoffs.sign');
            Route::get('{poId}/generate-customer-link',         [PoSignoffController::class, 'generateCustomerLink'])->name('generate-customer-link');

            Route::post('requests/store',       [PurchaseOrderRequestController::class , 'storeRequest'])->name('requests.store');
            Route::post('{id}/approve-finance', [PurchaseOrderRequestController::class , 'approveFinance'])->name('approve-finance');
            Route::post('{id}/reject-finance',  [PurchaseOrderRequestController::class , 'rejectFinance'])->name('reject-finance');

            Route::resource('/', PurchaseOrderController::class)->parameters(['' => 'purchase_order'])->middleware('permission:view purchase orders in');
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


        # Invoices
        Route::group(['prefix' => 'invoices', 'as' => 'invoices.'], function () {
            Route::get('create',                            [InvoiceController::class, 'create'])->name('create');
            Route::post('generate-from-po/{po}',            [InvoiceController::class, 'generateFromPO'])->name('generate-from-po');
            Route::post('{invoice}/convert',                [InvoiceController::class, 'convertProforma'])->name('convert-proforma');
            Route::post('{invoice}/upload-payment',         [InvoiceController::class, 'uploadPaymentProof'])->name('upload-payment');
            Route::post('payment-logs/{id}/verify',         [InvoiceController::class, 'verifyPayment'])->name('verify-payment');
            Route::put('payment-logs/{id}',                  [InvoiceController::class, 'updatePaymentLog'])->name('update-payment-log');
            Route::delete('payment-logs/{id}',               [InvoiceController::class, 'deletePaymentLog'])->name('delete-payment-log');
            Route::get('bank-accounts',                     [InvoiceController::class, 'getBankAccounts'])->name('bank-accounts');
            Route::get('bank-accounts-by-company/{companyId}', [InvoiceController::class, 'getBankAccountsByCompany'])->name('bank-accounts-by-company');
            Route::get('bank-accounts-by-company/{companyId}', [InvoiceController::class, 'getBankAccountsByCompany'])->name('bank-accounts-by-company');
            Route::get('{invoice}/export-pdf',              [InvoiceController::class, 'exportPdf'])->name('export-pdf');
            Route::get('export/excel',                     [InvoiceController::class, 'exportExcel'])->name('export-excel');
            Route::post('{invoice}/generate-upload-link',   [InvoiceController::class, 'generateUploadLink'])->name('generate-upload-link');
            Route::post('{invoice}/sign',                   [InvoiceController::class, 'signInvoice'])->name('sign');

            Route::resource('/', InvoiceController::class)->parameters(['' => 'invoice'])->except(['create'])->middleware('permission:view purchase orders in');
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

        # Report
        Route::prefix('report')->name('report.')->group(function () {
            Route::get('sample-request', [\App\Http\Controllers\Admin\Report\SampleRequestReportController::class, 'index'])->name('sample-request.index');
        });

        # Warehouse Management — Gudang Bahan Baku
        Route::group([
            'prefix' => 'warehouse/raw-material',
            'as'     => 'warehouse.gudang-bb.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\GudangBBController::class,
        ], function () {
            Route::get('/pembelian',        'pembelian')->name('pembelian');
            Route::get('/pembelian/{itemId}',   'showPembelianItem')->name('show-pembelian');
            Route::get('/',                 'index')->name('index');
            Route::get('/create',           'create')->name('create');
            Route::post('/',                'store')->name('store');
            Route::get('/pengeluaran',      'pengeluaran')->name('pengeluaran');
            Route::get('/pengeluaran/create', 'createPengeluaran')->name('pengeluaran.create');
            Route::post('/pengeluaran',     'storePengeluaran')->name('pengeluaran.store');
            Route::post('/keluar',          'prosesKeluar')->name('keluar');
            Route::post('/cancel-booking/{id}', 'cancelBooking')->name('cancel-booking');
            Route::get('/api/suppliers-by-ingredient', 'getSuppliersByIngredient')->name('suppliers-by-ingredient');
            Route::get('/api/reserves-by-stock', 'getReservesByStock')->name('api.reserves-by-stock');
            Route::get('/{stock}',          'show')->name('show');
            Route::get('/{stock}/edit',     'edit')->name('edit');
            Route::put('/{stock}',          'update')->name('update');
            Route::delete('/{stock}',       'destroy')->name('destroy');
        });

        # Penerimaan Barang dari PO (hanya form create, tidak ada halaman list)
        Route::group([
            'prefix' => 'warehouse/penerimaan-po',
            'as'     => 'warehouse.penerimaan-po.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\PenerimaanDariPoController::class,
        ], function () {
            Route::get('/create',       'create')->name('create');
            Route::post('/',            'store')->name('store');
        });

        # Retur Barang ke Supplier
        Route::group([
            'prefix' => 'warehouse/retur-barang',
            'as'     => 'warehouse.retur-barang.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\ReturBarangController::class,
        ], function () {
            Route::get('/',                     'index')->name('index');
            Route::get('/create',               'create')->name('create');
            Route::post('/',                    'store')->name('store');
            Route::get('/api/po-items',         'getPoItems')->name('po-items');
            Route::get('/{returBarang}',        'show')->name('show');
            Route::delete('/{returBarang}',     'destroy')->name('destroy');
        });

        # Warehouse Management — Gudang Bahan Pengemas
        Route::group([
            'prefix' => 'warehouse/packaging',
            'as'     => 'warehouse.gudang-bk.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\GudangBKController::class,
        ], function () {
            Route::get('/pembelian',                    'pembelian')->name('pembelian');
            Route::get('/pembelian/{id}',               'showPembelianItem')->name('show-pembelian');
            Route::get('/suppliers-by-packaging',       'getSuppliersByPackaging')->name('suppliers-by-packaging');
            Route::get('/',                             'index')->name('index');
            Route::get('/create',                       'create')->name('create');
            Route::post('/',                            'store')->name('store');
Route::get('/pengeluaran',                  'pengeluaran')->name('pengeluaran');
             Route::get('/pengeluaran/create',            'createPengeluaran')->name('pengeluaran.create');
             Route::post('/pengeluaran',                  'storePengeluaran')->name('pengeluaran.store');
             Route::post('/keluar',                      'prosesKeluar')->name('keluar');
             Route::get('/api/reserves-by-stock',        'getReservesByStock')->name('api.reserves-by-stock');
             Route::get('/{stock}',                      'show')->name('show');
            Route::get('/{stock}/edit',                 'edit')->name('edit');
            Route::put('/{stock}',                      'update')->name('update');
            Route::delete('/{stock}',                   'destroy')->name('destroy');
        });

        # Retur Barang Kemasan ke Supplier
        Route::group([
            'prefix' => 'warehouse/retur-barang-kemasan',
            'as'     => 'warehouse.retur-barang-kemasan.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\ReturBarangKemasanController::class,
        ], function () {
            Route::get('/',                     'index')->name('index');
            Route::get('/create',               'create')->name('create');
            Route::post('/',                    'store')->name('store');
            Route::get('/api/po-items',         'getPoItems')->name('po-items');
            Route::get('/{returBarang}',        'show')->name('show');
            Route::delete('/{returBarang}',     'destroy')->name('destroy');
        });

        # Warehouse Management — Gudang Produk Jadi
        Route::group([
            'prefix' => 'warehouse/finish-good',
            'as'     => 'warehouse.gudang-pj.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\GudangPJController::class,
        ], function () {
            Route::get('/',                 'index')->name('index');
            Route::get('/create',           'create')->name('create');
            Route::post('/',                'store')->name('store');
            Route::get('/pengeluaran',      'pengeluaran')->name('pengeluaran');
            Route::post('/keluar',          'prosesKeluar')->name('keluar');
            Route::get('/{stock}',          'show')->name('show');
            Route::get('/{stock}/edit',     'edit')->name('edit');
            Route::put('/{stock}',          'update')->name('update');
            Route::delete('/{stock}',       'destroy')->name('destroy');
        });

        # Warehouse Management — Quality Control
        Route::group([
            'prefix' => 'warehouse/qc',
            'as'     => 'warehouse.qc.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\QcController::class,
        ], function () {
            Route::get('/antrian',          'antrian')->name('antrian');
            Route::get('/proses/{stock}',   'prosesQc')->name('proses');
            Route::post('/update/{stock}',  'updateQc')->name('update');
            Route::get('/riwayat',          'riwayat')->name('riwayat');
        });

        # Warehouse Management — PPIC Booking
        Route::group([
            'prefix' => 'warehouse/ppic',
            'as'     => 'warehouse.ppic.',
            'controller' => \App\Http\Controllers\Admin\Warehouse\PpicBookingController::class,
        ], function () {
            Route::get('/booking',                      'index')->name('booking');
            Route::post('/booking',                     'store')->name('booking.store');
            Route::post('/booking/{reserve}/cancel',    'cancel')->name('booking.cancel');
        });

        # Warehouse Management — Riwayat Pergerakan Stok
        Route::get('warehouse/stock-movement', [\App\Http\Controllers\Admin\Warehouse\StockMovementController::class, 'index'])
            ->name('warehouse.stock-movement.index');

        # Warehouse Management — Stok Awal
        Route::get('warehouse/initial-stock/create', [\App\Http\Controllers\Admin\Warehouse\StokAwalController::class, 'create'])
            ->name('warehouse.stok-awal.create');
        Route::post('warehouse/initial-stock', [\App\Http\Controllers\Admin\Warehouse\StokAwalController::class, 'store'])
            ->name('warehouse.stok-awal.store');

        # PPIC Material Requirement Check
        Route::prefix('ppic')->name('ppic.')->group(function () {
            Route::prefix('material-check')->name('material-check.')->group(function () {
                // ── Static routes (HARUS di atas /{check} agar tidak tertangkap sebagai parameter) ──
                Route::get('/', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'index'])->name('index');
                Route::get('/history', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'history'])->name('history');
                Route::get('/create', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'create'])->name('create');
                Route::get('/get-batches', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'getBatches'])->name('get-batches');
                Route::get('/get-stock-uom', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'getStockUom'])->name('get-stock-uom');
                Route::get('/get-pr-progress', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'getPrProgress'])->name('get-pr-progress');
                Route::post('/', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'store'])->name('store');

                // ── Dynamic routes dengan {check} ──
                Route::get('/{check}', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'show'])->name('show');
                Route::post('/{check}/refresh-stock', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'refreshStock'])->name('refresh-stock');
                Route::post('/{check}/create-purchase-request', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'createPurchaseRequest'])->name('create-purchase-request');
                Route::post('/{check}/bulk-purchase-request', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'bulkCreatePurchaseRequest'])->name('bulk-purchase-request');
                Route::post('/{check}/update-ingredient', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'updateIngredient'])->name('update-ingredient');
                Route::post('/{check}/rnd-approval', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'rndApproval'])->name('rnd-approval');
                Route::get('/{check}/get-suppliers', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'getSuppliers'])->name('get-suppliers');
                Route::post('/{check}/booking', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'booking'])->name('booking');
                Route::post('/{check}/booking-multi', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'bookingMulti'])->name('booking-multi');
                Route::post('/{check}/cancel-booking', [\App\Http\Controllers\Admin\Ppic\PpicMaterialCheckController::class, 'cancelBooking'])->name('cancel-booking');
            });

            // Produksi
            Route::prefix('produksi')->name('produksi.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'create'])->name('create');
                Route::get('/create/{check}', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'createWithCheck'])->name('create.with-check');
                Route::post('/', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'store'])->name('store');
                Route::get('/item/{item}/show', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'showItem'])->name('show-item');
                Route::get('/{production}/show', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'show'])->name('show');
                Route::put('/item/{item}/update', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'updateItem'])->name('update-item');
                Route::post('/{item}/update-rencana', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'updateRencana'])->name('update-rencana');
                Route::get('/print-rencana', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'printRencana'])->name('print-rencana');
                Route::get('/print-batch', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'printBatch'])->name('print-batch');
                Route::get('/api/checks', [\App\Http\Controllers\Admin\Ppic\ProduksiController::class, 'apiChecks'])->name('api.checks');
            });

            // Revisi Formulasi
            Route::prefix('formula-revision')->name('formula-revision.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\Ppic\PpicFormulaRevisionController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\Admin\Ppic\PpicFormulaRevisionController::class, 'store'])->name('store');
                Route::post('/{revision}/process', [\App\Http\Controllers\Admin\Ppic\PpicFormulaRevisionController::class, 'process'])->name('process');
                Route::post('/{revision}/complete', [\App\Http\Controllers\Admin\Ppic\PpicFormulaRevisionController::class, 'complete'])->name('complete');
                Route::post('/{revision}/reject', [\App\Http\Controllers\Admin\Ppic\PpicFormulaRevisionController::class, 'reject'])->name('reject');
            });
        });
    });
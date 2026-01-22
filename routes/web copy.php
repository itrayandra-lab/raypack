<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\UploadImageEditor;
use App\Http\Controllers\Client\InterfaceController;
use App\Http\Controllers\Admin\RolePermissionController;

Route::get('/', [LoginController::class, 'showLoginForm']);
Route::get('/pending', [InterfaceController::class, 'pending']);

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

    Route::get('home', [HomeController::class, 'index'])->name('admin.dashboard');

    # Image Handler
    Route::group(['prefix' => 'image', 'controller' => UploadImageEditor::class], function () {
        Route::post('upload-image', 'uploadImage')->name('uploadImage');
        Route::post('delete-image', 'deleteImage')->name('deleteImage');
    });

    # User management
    Route::group(['prefix' => 'users', 'controller' => UserController::class], function () {
        Route::get('/', 'index')->name('users.index')->middleware('permission:view users');
        Route::get('/create', 'create')->name('users.create')->middleware('permission:create users');
        Route::post('/', 'store')->name('users.store')->middleware('permission:create users');
        Route::get('/{user}/edit', 'edit')->name('users.edit')->middleware('permission:edit users');
        Route::put('/{id}', 'update')->name('users.update')->middleware('permission:edit users');
        Route::delete('/{user}', 'destroy')->name('users.destroy')->middleware('permission:delete users');
        Route::get('/employee/{id}', 'getEmployeeData')->name('users.employee.data');
        Route::get('profil', 'profil')->name('users.profil');
        Route::put('profil/update', 'profilUpdate')->name('users.profilUpdate');
    });

    # Role management
    Route::group(['prefix' => 'roles', 'controller' => RolePermissionController::class, 'middleware' => ['auth', 'permission:manage roles']], function () {
        Route::get('/', 'indexRoles')->name('roles.index');
        Route::get('/create', 'createRole')->name('roles.create');
        Route::post('/', 'storeRole')->name('roles.store');
        Route::get('/{role}/edit', 'editRole')->name('roles.edit');
        Route::put('/{role}', 'updateRole')->name('roles.update');
        Route::delete('/{role}', 'destroyRole')->name('roles.destroy');
    });

    # Permission management
    Route::group(['prefix' => 'permissions', 'controller' => RolePermissionController::class, 'middleware' => ['auth', 'permission:manage permissions']], function () {
        Route::get('/', 'indexPermissions')->name('permissions.index');
        Route::get('/create', 'createPermission')->name('permissions.create');
        Route::post('/', 'storePermission')->name('permissions.store');
        Route::get('/{permission}/edit', 'editPermission')->name('permissions.edit');
        Route::put('/{permission}', 'updatePermission')->name('permissions.update');
        Route::delete('/{permission}', 'destroyPermission')->name('permissions.destroy');
    });

    # Company management
    Route::resource('companies', \App\Http\Controllers\Admin\MasterData\CompanyController::class);
    Route::get('companies-template/download', [\App\Http\Controllers\Admin\MasterData\CompanyController::class, 'downloadTemplate'])->name('companies.template.download');
    Route::post('companies-import/process', [\App\Http\Controllers\Admin\MasterData\CompanyController::class, 'import'])->name('companies.import');
    Route::get('companies-import/instructions', [\App\Http\Controllers\Admin\MasterData\CompanyController::class, 'getImportInstructions'])->name('companies.import.instructions');
    
    # Division management
    Route::resource('divisions', \App\Http\Controllers\Admin\MasterData\DivisionController::class);
    Route::get('divisions-template/download', [\App\Http\Controllers\Admin\MasterData\DivisionController::class, 'downloadTemplate'])->name('divisions.template.download');
    Route::post('divisions-import/process', [\App\Http\Controllers\Admin\MasterData\DivisionController::class, 'import'])->name('divisions.import');
    Route::get('divisions-import/instructions', [\App\Http\Controllers\Admin\MasterData\DivisionController::class, 'getImportInstructions'])->name('divisions.import.instructions');
    
    # Employee management
    Route::resource('employees', \App\Http\Controllers\Admin\MasterData\EmployeeController::class);
    Route::get('employees/template/download', [\App\Http\Controllers\Admin\MasterData\EmployeeController::class, 'downloadTemplate'])->name('employees.template.download');
    Route::post('employees/import', [\App\Http\Controllers\Admin\MasterData\EmployeeController::class, 'import'])->name('employees.import');
    Route::get('employees/import/instructions', [\App\Http\Controllers\Admin\MasterData\EmployeeController::class, 'getImportInstructions'])->name('employees.import.instructions');
    
    # CRM management
    Route::resource('customers', \App\Http\Controllers\Admin\CRM\CustomerController::class);
    Route::get('customers/template/download', [\App\Http\Controllers\Admin\CRM\CustomerController::class, 'downloadTemplate'])->name('customers.template.download');
    Route::post('customers/import', [\App\Http\Controllers\Admin\CRM\CustomerController::class, 'import'])->name('customers.import');
    Route::get('customers/import/instructions', [\App\Http\Controllers\Admin\CRM\CustomerController::class, 'getImportInstructions'])->name('customers.import.instructions');
    Route::resource('customer-contacts', \App\Http\Controllers\Admin\CRM\CustomerContactController::class);
    Route::get('customer-contacts/template/download', [\App\Http\Controllers\Admin\CRM\CustomerContactController::class, 'downloadTemplate'])->name('customer-contacts.template.download');
    Route::post('customer-contacts/import', [\App\Http\Controllers\Admin\CRM\CustomerContactController::class, 'import'])->name('customer-contacts.import');
    Route::get('customer-contacts/import/instructions', [\App\Http\Controllers\Admin\CRM\CustomerContactController::class, 'getImportInstructions'])->name('customer-contacts.import.instructions');
    Route::resource('brands', \App\Http\Controllers\Admin\CRM\BrandController::class);
    Route::get('brands/template/download', [\App\Http\Controllers\Admin\CRM\BrandController::class, 'downloadTemplate'])->name('brands.template.download');
    Route::post('brands/import', [\App\Http\Controllers\Admin\CRM\BrandController::class, 'import'])->name('brands.import');
    Route::get('brands/import/instructions', [\App\Http\Controllers\Admin\CRM\BrandController::class, 'getImportInstructions'])->name('brands.import.instructions');
    
    # R&D management
    Route::resource('product-categories', \App\Http\Controllers\Admin\RnD\ProductCategoryController::class);
    Route::get('product-categories/template/download', [\App\Http\Controllers\Admin\RnD\ProductCategoryController::class, 'downloadTemplate'])->name('product-categories.template.download');
    Route::post('product-categories/import', [\App\Http\Controllers\Admin\RnD\ProductCategoryController::class, 'import'])->name('product-categories.import');
    Route::get('product-categories/import/instructions', [\App\Http\Controllers\Admin\RnD\ProductCategoryController::class, 'getImportInstructions'])->name('product-categories.import.instructions');
    
    # Sample Request Monitoring (Admin & Divisi Lain)
    Route::get('sample-requests/status-counts', [\App\Http\Controllers\Admin\PreDevelopment\SampleRequestController::class, 'getStatusCounts'])->name('sample-requests.status-counts');
    Route::resource('sample-requests', \App\Http\Controllers\Admin\PreDevelopment\SampleRequestController::class);

    # Marketing Sample Request (Khusus Marketing)
    Route::group(['prefix' => 'marketing/sample-requests', 'as' => 'marketing.sample-requests.'], function () {
        Route::get('/', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'index'])->name('index');
        Route::get('/status-counts', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'getStatusCounts'])->name('status-counts');
        Route::get('/create', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'store'])->name('store');
        Route::get('/{id}', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/submit-review', [\App\Http\Controllers\Admin\Marketing\SampleRequestController::class, 'submitForReview'])->name('submit-review');
    });

    # RND Sample Request (Khusus RND)
    Route::group(['prefix' => 'rnd/sample-requests', 'as' => 'rnd.sample-requests.'], function () {
        Route::get('/', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'index'])->name('index');
        Route::get('/status-counts', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'getStatusCounts'])->name('status-counts');
        Route::get('/create', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'store'])->name('store');
        Route::get('/{id}', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'destroy'])->name('destroy');
        Route::get('/{id}/review', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'review'])->name('review');
        Route::post('/{id}/process-review', [\App\Http\Controllers\Admin\RnD\SampleRequestController::class, 'processReview'])->name('process-review');
    });

    # Formulation management (RnD)
    Route::resource('formulas', \App\Http\Controllers\Admin\RnD\FormulaController::class);
    Route::get('formulas-pending-requests', [\App\Http\Controllers\Admin\RnD\FormulaController::class, 'pendingSampleRequests'])->name('formulas.pending-requests');
    Route::get('formulas-from-request/{id}', [\App\Http\Controllers\Admin\RnD\FormulaController::class, 'createFromRequest'])->name('formulas.create-from-request');
    Route::get('formulas/{id}/create-trial', [\App\Http\Controllers\Admin\RnD\FormulaController::class, 'createTrial'])->name('formulas.create-trial');
    Route::get('formulas-detailed-data', [\App\Http\Controllers\Admin\RnD\FormulaController::class, 'getDetailedData'])->name('formulas.detailed-data');
    
    # Formula Details management
    Route::resource('formula-details', \App\Http\Controllers\Admin\RnD\FormulaDetailController::class)->only(['store', 'update', 'destroy']);
    Route::post('formula-details/{formulaId}/recalculate', [\App\Http\Controllers\Admin\RnD\FormulaDetailController::class, 'recalculate'])->name('formula-details.recalculate');
    Route::get('formula-details/suppliers/{ingredientId}', [\App\Http\Controllers\Admin\RnD\FormulaDetailController::class, 'getSuppliersByIngredient'])->name('formula-details.suppliers');

    # Formula Procedures management (Old - contextual access)
    Route::group(['prefix' => 'formula/{formulaId}/procedures', 'as' => 'formula.procedures.'], function () {
        Route::get('/', [\App\Http\Controllers\Admin\RnD\FormulaProcedureController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\RnD\FormulaProcedureController::class, 'store'])->name('store');
        Route::get('/{id}', [\App\Http\Controllers\Admin\RnD\FormulaProcedureController::class, 'show'])->name('show');
        Route::put('/{id}', [\App\Http\Controllers\Admin\RnD\FormulaProcedureController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\RnD\FormulaProcedureController::class, 'destroy'])->name('destroy');
        Route::post('/reorder', [\App\Http\Controllers\Admin\RnD\FormulaProcedureController::class, 'reorder'])->name('reorder');
    });

    # Procedures management (New - standalone menu)
    Route::resource('procedures', \App\Http\Controllers\Admin\RnD\ProcedureController::class);
    Route::get('procedures-formula-info/{id}', [\App\Http\Controllers\Admin\RnD\ProcedureController::class, 'getFormulaInfo'])->name('procedures.formula-info');

    # Delivery Note System (New Structure)
    Route::prefix('delivery-note')->name('delivery-note.')->group(function () {

        Route::get('/search-formula', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'searchFormula'])->name('search-formula');
        Route::get('/search-uom', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'searchUom'])->name('search-uom');
        Route::get('/get-customer-data', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'getCustomerData'])->name('get-customer-data');
        Route::get('/status-counts', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'getStatusCounts'])->name('status-counts');
        Route::post('/store-uom', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'storeUom'])->name('store-uom');
        Route::get('/print/{id}', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'print'])->name('print');
        Route::post('/update-status/{id}', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'updateStatus'])->name('update-status');
        
        Route::get('/', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'destroy'])->name('destroy');
        Route::get('/{id}', [\App\Http\Controllers\Admin\DeliveryNote\DeliveryNoteController::class, 'show'])->name('show');
        
        # Feedback Sample (MKT Only)
        Route::prefix('feedback')->name('feedback.')->group(function () {
            Route::get('/list', [\App\Http\Controllers\Admin\DeliveryNote\FeedbackController::class, 'index'])->name('index');
            Route::get('/status-counts', [\App\Http\Controllers\Admin\DeliveryNote\FeedbackController::class, 'getStatusCounts'])->name('status-counts');
            Route::post('/update-status/{id}', [\App\Http\Controllers\Admin\DeliveryNote\FeedbackController::class, 'updateStatus'])->name('update-status');
            Route::get('/{id}', [\App\Http\Controllers\Admin\DeliveryNote\FeedbackController::class, 'show'])->name('show');
        });
        
        # Monitoring (All Divisions)
        Route::prefix('monitor')->name('monitor.')->group(function () {
            Route::get('/list', [\App\Http\Controllers\Admin\DeliveryNote\MonitorController::class, 'index'])->name('index');
            Route::get('/status-counts', [\App\Http\Controllers\Admin\DeliveryNote\MonitorController::class, 'getStatusCounts'])->name('status-counts');
            Route::get('/{id}', [\App\Http\Controllers\Admin\DeliveryNote\MonitorController::class, 'show'])->name('show');
        });
    });

    # Marketing Routes
    Route::prefix('marketing')->name('marketing.')->group(function () {
        Route::resource('sample-acc-bpom', \App\Http\Controllers\Admin\Marketing\SampleAccBpomController::class);
        Route::get('sample-acc-bpom-search-formula', [\App\Http\Controllers\Admin\Marketing\SampleAccBpomController::class, 'searchFormula'])->name('sample-acc-bpom.search-formula');
    });

    # Logistics & Lab management
    Route::get('ingredient-master/download-template', [\App\Http\Controllers\Admin\LogisticsLab\IngredientMasterController::class, 'downloadTemplate'])->name('ingredient-master.download-template');
    Route::post('ingredient-master/import', [\App\Http\Controllers\Admin\LogisticsLab\IngredientMasterController::class, 'import'])->name('ingredient-master.import');
    Route::post('ingredient-master/link-inci', [\App\Http\Controllers\Admin\LogisticsLab\IngredientMasterController::class, 'linkInciMap'])->name('ingredient-master.link-inci');
    Route::delete('ingredient-master/{ingredientId}/unlink-inci/{inciMapId}', [\App\Http\Controllers\Admin\LogisticsLab\IngredientMasterController::class, 'unlinkInciMap'])->name('ingredient-master.unlink-inci');
    Route::resource('ingredient-master', \App\Http\Controllers\Admin\LogisticsLab\IngredientMasterController::class);
    Route::get('ingredient-inci-map/download-template', [\App\Http\Controllers\Admin\LogisticsLab\IngredientInciMapController::class, 'downloadTemplate'])->name('ingredient-inci-map.download-template');
    Route::post('ingredient-inci-map/import', [\App\Http\Controllers\Admin\LogisticsLab\IngredientInciMapController::class, 'import'])->name('ingredient-inci-map.import');
    Route::resource('ingredient-inci-map', \App\Http\Controllers\Admin\LogisticsLab\IngredientInciMapController::class);
    Route::resource('ingredient-functions', \App\Http\Controllers\Admin\LogisticsLab\IngredientFunctionController::class);
    Route::get('ingredient-functions/template/download', [\App\Http\Controllers\Admin\LogisticsLab\IngredientFunctionController::class, 'downloadTemplate'])->name('ingredient-functions.template.download');
    Route::post('ingredient-functions/import', [\App\Http\Controllers\Admin\LogisticsLab\IngredientFunctionController::class, 'import'])->name('ingredient-functions.import');
    Route::get('ingredient-functions/import/instructions', [\App\Http\Controllers\Admin\LogisticsLab\IngredientFunctionController::class, 'getImportInstructions'])->name('ingredient-functions.import.instructions');
    Route::get('suppliers/download-template', [\App\Http\Controllers\Admin\LogisticsLab\SupplierController::class, 'downloadTemplate'])->name('suppliers.download-template');
    Route::post('suppliers/import', [\App\Http\Controllers\Admin\LogisticsLab\SupplierController::class, 'import'])->name('suppliers.import');
    Route::resource('suppliers', \App\Http\Controllers\Admin\LogisticsLab\SupplierController::class);
    Route::resource('warehouses', \App\Http\Controllers\Admin\LogisticsLab\WarehouseController::class);
    Route::get('resource-machines/template/download', [\App\Http\Controllers\Admin\LogisticsLab\ResourceMachineController::class, 'downloadTemplate'])->name('resource-machines.download-template');
    Route::post('resource-machines/import', [\App\Http\Controllers\Admin\LogisticsLab\ResourceMachineController::class, 'import'])->name('resource-machines.import');
    Route::get('resource-machines/import/instructions', [\App\Http\Controllers\Admin\LogisticsLab\ResourceMachineController::class, 'getImportInstructions'])->name('resource-machines.import.instructions');
    Route::resource('resource-machines', \App\Http\Controllers\Admin\LogisticsLab\ResourceMachineController::class);
    Route::resource('ingredients-technical', \App\Http\Controllers\Admin\LogisticsLab\IngredientsTechnicalController::class);
    Route::get('packaging-types/template/download', [\App\Http\Controllers\Admin\LogisticsLab\PackagingTypeController::class, 'downloadTemplate'])->name('packaging-types.download-template');
    Route::post('packaging-types/import', [\App\Http\Controllers\Admin\LogisticsLab\PackagingTypeController::class, 'import'])->name('packaging-types.import');
    Route::get('packaging-types/import/instructions', [\App\Http\Controllers\Admin\LogisticsLab\PackagingTypeController::class, 'getImportInstructions'])->name('packaging-types.import.instructions');
    Route::resource('packaging-types', \App\Http\Controllers\Admin\LogisticsLab\PackagingTypeController::class);
    
    # Material management (no menu, inline access only)
    Route::resource('materials', \App\Http\Controllers\Admin\LogisticsLab\MaterialController::class);
    Route::get('materials-list', [\App\Http\Controllers\Admin\LogisticsLab\MaterialController::class, 'list'])->name('materials.list');
    
    # UOM management (no menu, inline access only)
    Route::resource('uoms', \App\Http\Controllers\Admin\LogisticsLab\UomController::class);
    Route::get('uoms-list', [\App\Http\Controllers\Admin\LogisticsLab\UomController::class, 'list'])->name('uoms.list');
});




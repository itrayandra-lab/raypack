<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PicController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\PpicController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\BrandsController;
use App\Http\Controllers\Admin\MachineController;
use App\Http\Controllers\Admin\UploadImageEditor;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\PackagingsController;
use App\Http\Controllers\Client\InterfaceController;
use App\Http\Controllers\Admin\RawMaterialController;
use App\Http\Controllers\Admin\RequestSampleController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\CategoryProductController;
use App\Http\Controllers\Admin\CompaniesController;
use App\Http\Controllers\Admin\DeliveryNoteController;
use App\Http\Controllers\Admin\EmployeesController;
use App\Http\Controllers\Admin\FormulationController;
use App\Http\Controllers\Admin\FunctionMaterialController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RawMaterialDetailController;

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
        Route::post('/', 'store')->name('users.store')->middleware('permission:create users');
        Route::get('/{user}/edit', 'edit')->name('users.edit')->middleware('permission:edit users');
        Route::put('/{id}', 'update')->name('users.update')->middleware('permission:edit users');
        Route::delete('/{user}', 'destroy')->name('users.destroy')->middleware('permission:delete users');
        Route::post('/{id}/connect-employee', 'connectEmployee')->name('users.connect-employee');
        Route::delete('/{id}/disconnect-employee', 'disconnectEmployee')->name('users.disconnect-employee');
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

    # Company
    Route::group(['prefix' => 'companies', 'controller' => CompaniesController::class], function () {
        Route::get('/', 'index')->name('companies.index')->middleware('permission:view companies');
        Route::get('/autocomplete', 'autocomplete')->name('companies.autocomplete')->middleware('permission:view companies');
        Route::post('/', 'store')->name('companies.store')->middleware('permission:create companies');
        Route::get('/{user}/edit', 'edit')->name('companies.edit')->middleware('permission:edit companies');
        Route::put('/{id}', 'update')->name('companies.update')->middleware('permission:edit companies');
        Route::delete('/{id}', 'destroy')->name('companies.destroy')->middleware('permission:delete companies');
        Route::post('/import', 'import')->name('companies.import')->middleware('permission:import companies');
    });

    # Employee
    Route::group(['prefix' => 'employee', 'controller' => EmployeesController::class], function () {
        Route::get('/', 'index')->name('employee.index')->middleware('permission:view employee');
        Route::get('/autocomplete-company', 'autocompleteCompany')->name('employee.autocomplete-company')->middleware('permission:view employee');
        Route::post('/', 'store')->name('employee.store')->middleware('permission:create employee');
        Route::get('/{user}/edit', 'edit')->name('employee.edit')->middleware('permission:edit employee');
        Route::put('/{id}', 'update')->name('employee.update')->middleware('permission:edit employee');
        Route::delete('/{id}', 'destroy')->name('employee.destroy')->middleware('permission:delete employee');
        Route::post('/import', 'import')->name('employee.import')->middleware('permission:import employee');
    });

    # Material
    Route::group(['prefix' => 'material', 'controller' => RawMaterialController::class], function () {
        Route::get('/', 'index')->name('material.index')->middleware('permission:view material');
        Route::get('/create', 'create')->name('material.create')->middleware('permission:create material');
        Route::post('/', 'store')->name('material.store')->middleware('permission:create material');
        Route::get('/{user}/edit', 'edit')->name('material.edit')->middleware('permission:edit material');
        Route::put('/{id}', 'update')->name('material.update')->middleware('permission:edit material');
        Route::delete('/{id}', 'destroy')->name('material.destroy')->middleware('permission:delete material');
        Route::get('/template', 'downloadTemplate')->name('material.template');
        Route::post('/import', 'import')->name('material.import');

        Route::get('/view/mix/{rawMaterial}', 'mix')->name('material.mix');
        Route::post('/mix/{id}', 'mixStore')->name('material.mix.store');
        Route::get('/material/search', 'search')->name('material.search');
    });

    # Func Material
    Route::group(['prefix' => 'funcmaterial', 'controller' => FunctionMaterialController::class], function () {
        Route::get('/', 'index')->name('funcmaterial.index')->middleware('permission:view funcmaterial');
        Route::post('/', 'store')->name('funcmaterial.store')->middleware('permission:create funcmaterial');
        Route::get('/{user}/edit', 'edit')->name('funcmaterial.edit')->middleware('permission:edit funcmaterial');
        Route::put('/{id}', 'update')->name('funcmaterial.update')->middleware('permission:edit funcmaterial');
        Route::delete('/{id}', 'destroy')->name('funcmaterial.destroy')->middleware('permission:delete funcmaterial');
        Route::post('/import', 'import')->name('funcmaterial.import')->middleware('permission:import funcmaterial');
    });

    # Supplier
    Route::group(['prefix' => 'supplier', 'controller' => SupplierController::class], function () {
        Route::get('/', 'index')->name('supplier.index')->middleware('permission:view supplier');
        Route::get('/autocomplete', 'autocomplete')->name('supplier.autocomplete')->middleware('permission:view supplier');
        Route::post('/', 'store')->name('supplier.store')->middleware('permission:create supplier');
        Route::get('/{user}/edit', 'edit')->name('supplier.edit')->middleware('permission:edit supplier');
        Route::get('/{id}/show', 'show')->name('supplier.show');
        Route::put('/{id}', 'update')->name('supplier.update')->middleware('permission:edit supplier');
        Route::delete('/{id}', 'destroy')->name('supplier.destroy')->middleware('permission:delete supplier');
        Route::post('/import', 'import')->name('supplier.import')->middleware('permission:import supplier');
    });

    # Brand
    Route::group(['prefix' => 'brands', 'controller' => BrandsController::class], function () {
        Route::get('/', 'index')->name('brands.index')->middleware('permission:view brands');
        Route::get('/autocomplete', 'autocomplete')->name('brands.autocomplete')->middleware('permission:view brands');
        Route::post('/', 'store')->name('brands.store')->middleware('permission:create brands');
        Route::get('/{brands}/edit', 'edit')->name('brands.edit')->middleware('permission:edit brands');
        Route::put('/{brands}', 'update')->name('brands.update')->middleware('permission:edit brands');
        Route::delete('/{brands}', 'destroy')->name('brands.destroy')->middleware('permission:delete brands');
        Route::post('/import', 'import')->name('brands.import')->middleware('permission:import brands');
        Route::get('/customers', 'customers')->name('brands.customers');
        Route::get('/get-by-customer/{id}', 'getByCustomer')->name('brands.get-by-customer');
    });


    # Machine
    Route::group(['prefix' => 'machine', 'controller' => MachineController::class], function () {
        Route::get('/', 'index')->name('machine.index')->middleware('permission:view machine');
        Route::get('/autocomplete', 'autocomplete')->name('machine.autocomplete')->middleware('permission:view machine');
        Route::post('/', 'store')->name('machine.store')->middleware('permission:create machine');
        Route::get('/{user}/edit', 'edit')->name('machine.edit')->middleware('permission:edit machine');
        Route::put('/{id}', 'update')->name('machine.update')->middleware('permission:edit machine');
        Route::delete('/{id}', 'destroy')->name('machine.destroy')->middleware('permission:delete machine');
    });


    # PIC
    Route::group(['prefix' => 'pic', 'controller' => PicController::class], function () {
        Route::get('/', 'index')->name('pic.index')->middleware('permission:view pic');
        Route::get('/autocomplete', 'autocomplete')->name('pic.autocomplete')->middleware('permission:view pic');
        Route::post('/', 'store')->name('pic.store')->middleware('permission:create pic');
        Route::get('/{user}/edit', 'edit')->name('pic.edit')->middleware('permission:edit pic');
        Route::put('/{id}', 'update')->name('pic.update')->middleware('permission:edit pic');
        Route::delete('/{id}', 'destroy')->name('pic.destroy')->middleware('permission:delete pic');
        Route::post('/import', 'import')->name('pic.import')->middleware('permission:import pic');
    });

    # Customer
    Route::group(['prefix' => 'customer', 'controller' => CustomerController::class], function () {
        Route::get('/', 'index')->name('customer.index')->middleware('permission:view customer');
        Route::get('/autocomplete', 'autocomplete')->name('customer.autocomplete')->middleware('permission:view customer');
        Route::post('/', 'store')->name('customer.store')->middleware('permission:create customer');
        Route::get('/{user}/edit', 'edit')->name('customer.edit')->middleware('permission:edit customer');
        Route::put('/{id}', 'update')->name('customer.update')->middleware('permission:edit customer');
        Route::get('/{id}', 'show')->name('customer.show')->middleware('permission:view customer');
        Route::delete('/{id}', 'destroy')->name('customer.destroy')->middleware('permission:delete customer');
        Route::post('/import', 'import')->name('customer.import')->middleware('permission:import customer');
        #Bank routes
        Route::get('/{customerId}/bank/add', 'addBank')->name('customer.bank.add');
        Route::post('/{customerId}/bank', 'storeBank')->name('customer.bank.store');
        Route::get('/bank/{id}/edit', 'editBank')->name('customer.bank.edit');
        Route::put('/bank/{id}', 'updateBank')->name('customer.bank.update');
        #PIC routes
        Route::get('/{customerId}/pic/add', 'addPic')->name('customer.pic.add');
        Route::post('/{customerId}/pic', 'storePic')->name('customer.pic.store');
        Route::get('/pic/{id}/edit', 'editPic')->name('customer.pic.edit');
        Route::put('/pic/{id}', 'updatePic')->name('customer.pic.update');
    });


    # Category Product
    Route::group(['prefix' => 'catproduct', 'controller' => CategoryProductController::class], function () {
        Route::get('/', 'index')->name('catproduct.index')->middleware('permission:view catproduct');
        Route::get('/autocomplete', 'autocomplete')->name('catproduct.autocomplete')->middleware('permission:view catproduct');
        Route::post('/', 'store')->name('catproduct.store')->middleware('permission:create catproduct');
        Route::get('/{user}/edit', 'edit')->name('catproduct.edit')->middleware('permission:edit catproduct');
        Route::put('/{id}', 'update')->name('catproduct.update')->middleware('permission:edit catproduct');
        Route::delete('/{id}', 'destroy')->name('catproduct.destroy')->middleware('permission:delete catproduct');
        Route::post('/import', 'import')->name('catproduct.import')->middleware('permission:import catproduct');
    });

    Route::group(['prefix' => 'packagings', 'controller' => PackagingsController::class], function () {
        Route::get('/', 'index')->name('packagings.index')->middleware('permission:view packagings');
        Route::get('/autocomplete', 'autocomplete')->name('packagings.autocomplete')->middleware('permission:view packagings');
        Route::post('/', 'store')->name('packagings.store')->middleware('permission:create packagings');
        Route::get('/{id}/edit', 'edit')->name('packagings.edit')->middleware('permission:edit packagings');
        Route::put('/{id}', 'update')->name('packagings.update')->middleware('permission:edit packagings');
        Route::delete('/{id}', 'destroy')->name('packagings.destroy')->middleware('permission:delete packagings');
        Route::post('/{id}/restore', 'restore')->name('packagings.restore')->middleware('permission:delete packagings');
        Route::post('/import', 'import')->name('packagings.import')->middleware('permission:import packagings');
    });


    #---------------------- Role Marketing ----------------------#
    #preorder / request sample
    Route::group(['prefix' => 'request-samples', 'controller' => RequestSampleController::class], function () {
        Route::get('/', 'index')->name('request-samples.index')->middleware('permission:view request sample');
        Route::get('/create', 'create')->name('request-samples.create')->middleware('permission:create request sample');
        Route::post('/', 'store')->name('request-samples.store')->middleware('permission:create request sample');
        Route::get('/{id}', 'show')->name('request-samples.show')->middleware('permission:show request sample');
        Route::get('/{id}/edit', 'edit')->name('request-samples.edit')->middleware('permission:edit request sample');
        Route::put('/{id}', 'update')->name('request-samples.update')->middleware('permission:edit request sample');
        Route::delete('/{id}', 'destroy')->name('request-samples.destroy')->middleware('permission:delete request sample');
    });

    #delivery note
    Route::group(['prefix' => 'sales/delivery-note', 'as' => 'sales-delivery-note.', 'controller' => DeliveryNoteController::class], function () {
        Route::get('/', 'indexMarketing')->name('index')->middleware('permission:view delivery-note-sales');
        Route::get('/create', 'create')->name('create')->middleware('permission:create delivery-note-sales');
        Route::get('/{delivery_note}/edit', 'edit')->name('edit')->middleware('permission:edit delivery-note-sales');
        Route::get('/{delivery_note}/show', 'showFeedbackSales')->name('show')->middleware('permission:show delivery-note-sales');
    });

    # Product
    Route::group(['prefix' => 'product', 'controller' => ProductController::class], function () {
        Route::get('/', 'index')->name('product.index')->middleware('permission:view product');
        Route::get('/create', 'create')->name('product.create')->middleware('permission:create product');
        Route::post('/', 'store')->name('product.store')->middleware('permission:create product');
        Route::get('/{id}/edit', 'edit')->name('product.edit')->middleware('permission:edit product');
        Route::put('/{id}', 'update')->name('product.update')->middleware('permission:edit product');
        Route::delete('/{id}', 'destroy')->name('product.destroy')->middleware('permission:delete product');
        Route::get('/brands', 'getBrands')->name('product.brands')->middleware('permission:view product');
        Route::get('/formulations', 'getFormulations')->name('product.formulations')->middleware('permission:view product');
    });



    #---------------------- Role RND ----------------------#
    #preorder / request sample
    Route::group(['prefix' => 'rnd/request-samples', 'controller' => RequestSampleController::class], function () {
        Route::get('/list-rnd', 'listRnd')->name('request-samples.listRnd')->middleware('permission:listRnd request sample');
        Route::get('/{id}/check', 'check')->name('request-samples.check')->middleware('permission:check request sample');
        Route::put('/{id}/update-status', 'updateStatus')->name('request-samples.update-status')->middleware('permission:update status request sample');
    });
    #formulation
    Route::group(['prefix' => 'rnd/formulation', 'controller' => FormulationController::class], function () {
        Route::get('/list', 'index')->name('formulation.index')->middleware('permission:view formulation');
        Route::get('/{request_id}/create', 'create')->name('formulation.create')->middleware('permission:create formulation');
        Route::get('/checkRawMaterialDetail', 'checkRawMaterialDetail')->name('checkRawMaterialDetail');
        Route::post('/{request_id}/store', 'store')->name('formulation.store')->middleware('permission:create formulation');
        Route::get('/{request_id}/show', 'show')->name('formulation.show')->middleware('permission:show formulation');

        #detail
        Route::get('details/data/by-request/{request_id}', 'getDetailsData')->name('formulation.details.data.by_request'); 
        Route::get('details/get/{detail_id}', 'getDetail')->name('formulation.details.get');
        Route::post('details/update/{detail_id}', 'updateDetail')->name('formulation.details.update');
        Route::delete('details/destroy/{detail_id}', 'destroyDetail')->name('formulation.details.destroy');
        Route::post('details/get/formulation', 'getDetailFormulation')->name('formulation.details.get');
    });
    #delivery note
    Route::group(['prefix' => 'rnd/delivery-note', 'as' => 'rnd-delivery-note.', 'controller' => DeliveryNoteController::class], function () {
        Route::get('/', 'indexRnd')->name('index')->middleware('permission:view delivery-note-rnd');
        Route::get('/create', 'create')->name('create')->middleware('permission:create delivery-note-rnd');
        Route::post('/store', 'store')->name('store');
        Route::get('/{delivery_note}/edit', 'edit')->name('edit')->middleware('permission:edit delivery-note-rnd');
        Route::get('/{delivery_note}/show', 'showFeedbackRnd')->name('show')->middleware('permission:show delivery-note-rnd');
        Route::put('/{delivery_note}', 'update')->name('update');

        Route::delete('/{delivery_note}', 'destroy')->name('destroy')->middleware('permission:delete delivery-note');
        Route::get('/{delivery_note}/print', 'print')->name('print')->middleware('permission:print delivery-note');
        Route::get('/customers/{customer}/formulations','getFormulationsByCustomer')->name('customer-formulations');
        Route::put('/{delivery_note}/feedback/update', 'feedbackUpdate')->name('feedbackUpdate');
    });
  

    # Detail Material
    Route::group(['prefix' => 'materialdetail', 'controller' => RawMaterialDetailController::class], function () {
        Route::get('/', 'index')->name('materialdetail.index')->middleware('permission:view materialdetail');
        Route::get('/create', 'create')->name('materialdetail.create')->middleware('permission:create materialdetail');
        Route::post('/', 'store')->name('materialdetail.store')->middleware('permission:create materialdetail');
        Route::get('/{materialdetail}', 'show')->name('materialdetail.show')->middleware('permission:view materialdetail');
        Route::get('/{materialdetail}/edit', 'edit')->name('materialdetail.edit')->middleware('permission:edit materialdetail');
        Route::put('/{materialdetail}', 'update')->name('materialdetail.update')->middleware('permission:edit materialdetail');
        Route::delete('/{materialdetail}', 'destroy')->name('materialdetail.destroy')->middleware('permission:delete materialdetail');

        #Routes for Select2 Ajax Search
        Route::get('/select/suppliers', 'searchSuppliers')->name('materialdetail.search.suppliers');
        Route::get('/select/raw-materials', 'searchRawMaterials')->name('materialdetail.search.raw_materials');
        Route::get('/select/function-materials', 'searchFunctionMaterials')->name('materialdetail.search.function_materials');
        Route::get('/materialdetail/get-raw-material-details', 'getRawMaterialDetails')->name('materialdetail.get_raw_material_details');
    });



    #------------------------------- PPIC ROLE -------------------------------#
    # PPIC PO
    Route::group(['prefix' => 'ppic', 'as' => 'ppic.', 'controller' => PpicController::class], function () {
        Route::get('/list_po', 'list_po')->name('list_po.index')->middleware('permission:ppic view po');
        Route::post('/sync_data_po', 'list_po')->name('sync_data');
        Route::get('/batch', 'batch')->name('batch_po.index')->middleware('permission:ppic view batch');
        Route::get('/formulation', 'formulation')->name('formulation');
        Route::post('/save_batch', 'save_batch')->name('save_batch');
        Route::post('/batch/generate-number', 'generateNumber')->name('batch.generate-number');
        Route::post('/batch/delete-number', 'deleteNumber')->name('batch.delete-number');
        Route::get('/weighing', 'weighing')->name('weighing.index')->middleware('permission:ppic weighing');
        Route::post('/batch/search', 'CodeBatchFetch')->name('batch_search');
    });
});




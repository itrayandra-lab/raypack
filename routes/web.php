<?php

use App\Http\Controllers\Admin\BrandsController;
use App\Http\Controllers\Admin\FunctionMaterialController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\RawMaterialController;
use App\Http\Controllers\Admin\RawMaterialDetailController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UploadImageEditor;
use App\Http\Controllers\Client\InterfaceController;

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

    # Material
    Route::group(['prefix' => 'material', 'controller' => RawMaterialController::class], function () {
        Route::get('/', 'index')->name('material.index')->middleware('permission:view material');
        Route::post('/', 'store')->name('material.store')->middleware('permission:create material');
        Route::get('/{user}/edit', 'edit')->name('material.edit')->middleware('permission:edit material');
        Route::put('/{id}', 'update')->name('material.update')->middleware('permission:edit material');
        Route::delete('/{id}', 'destroy')->name('material.destroy')->middleware('permission:delete material');
        Route::post('/import', 'import')->name('material.import')->middleware('permission:import material');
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
        Route::put('/{id}', 'update')->name('supplier.update')->middleware('permission:edit supplier');
        Route::delete('/{id}', 'destroy')->name('supplier.destroy')->middleware('permission:delete supplier');
        Route::post('/import', 'import')->name('supplier.import')->middleware('permission:import supplier');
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

        // Routes for Select2 Ajax Search
        Route::get('/select/suppliers', 'searchSuppliers')->name('materialdetail.search.suppliers');
        Route::get('/select/raw-materials', 'searchRawMaterials')->name('materialdetail.search.raw_materials');
        Route::get('/select/function-materials', 'searchFunctionMaterials')->name('materialdetail.search.function_materials');
    });


    # Brand
    Route::group(['prefix' => 'brands', 'controller' => BrandsController::class], function () {
        Route::get('/', 'index')->name('brands.index')->middleware('permission:view brands');
        Route::get('/autocomplete', 'autocomplete')->name('brands.autocomplete')->middleware('permission:view brands');
        Route::post('/', 'store')->name('brands.store')->middleware('permission:create brands');
        Route::get('/{user}/edit', 'edit')->name('brands.edit')->middleware('permission:edit brands');
        Route::put('/{id}', 'update')->name('brands.update')->middleware('permission:edit brands');
        Route::delete('/{id}', 'destroy')->name('brands.destroy')->middleware('permission:delete brands');
        Route::post('/import', 'import')->name('brands.import')->middleware('permission:import brands');
    });
});




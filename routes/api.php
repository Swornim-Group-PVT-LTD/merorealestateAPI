<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\ApplicationFormController;
use App\Http\Controllers\CarouselController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MenuCategoryController;
use App\Http\Controllers\MenuSubCategoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->prefix('Login')->group(function () {
    Route::post('login', 'login')->middleware('throttle:10,1,login:');
    Route::put('change-password', 'changePassword')->middleware('throttle:5,1,change-password:');
    Route::post('Forgot-password', 'forgotPassword')->middleware('throttle:3,1,forgot-password:');
    Route::post('reset-password', 'resetPassword')->middleware('throttle:5,1,reset-password:');
});

Route::get('Agent/AgentsList', [AgentController::class, 'index']);
Route::get('Caruosel/CaruoselList', [CarouselController::class, 'index']);
Route::get('MenuCategory/CategoryList', [MenuCategoryController::class, 'index']);
Route::controller(MenuSubCategoryController::class)->prefix('MenuSubCategory')->group(function () {
    Route::get('SubCategoryList', 'index');
    Route::get('SubCategoryListWithCategoryID', 'byCategory');
});
Route::controller(ProductController::class)->prefix('Product')->group(function () {
    Route::get('ProductList', 'index');
    Route::post('FilterProductList', 'filter');
    Route::get('ProductListWithCategoryID', 'byCategory');
    Route::get('ProductListWithSubCategoryID', 'bySubCategory');
    Route::get('PropertyStatusList', 'statuses');
    Route::get('UpdateProduct', 'show');
});
Route::post('Lead/CreateLead', [LeadController::class, 'store'])->middleware('throttle:10,1,lead:');
Route::post('ApplicationForm/FormSubmit', [ApplicationFormController::class, 'store'])->middleware('throttle:10,1,application:');

Route::middleware(['auth:sanctum', 'estate.admin:edit-agent'])->controller(AgentController::class)->prefix('Agent')->group(function () {
    Route::get('ManageAgents', 'manage');
    Route::get('UpdateAgents', 'show');
    Route::post('UpdateAgents', 'update');
});
Route::post('Product/CreateProduct', [ProductController::class, 'store'])
    ->middleware(['auth:sanctum', 'estate.admin:publish-property']);

Route::middleware(['auth:sanctum', 'estate.admin'])->group(function () {
    Route::apiResource('User', UserController::class)->parameters(['User' => 'id']);
    Route::post('Account', [UserController::class, 'register']);

    Route::controller(AgentController::class)->prefix('Agent')->group(function () {
        Route::post('CreateAgent', 'store');
    });
    Route::controller(CarouselController::class)->prefix('Caruosel')->group(function () {
        Route::post('UploadCaruoselImage', 'store');
        Route::get('CaruoselInfoUpdate', 'show');
        Route::post('CaruoselInfoUpdate', 'update');
    });
    Route::controller(LeadController::class)->prefix('Lead')->group(function () {
        Route::get('leadList', 'index');
        Route::get('UpdateLead', 'show');
        Route::post('UpdateLead', 'update');
    });
    Route::controller(MenuCategoryController::class)->prefix('MenuCategory')->group(function () {
        Route::post('CreateMenuCategory', 'store');
        Route::get('UpdateMenuCategory', 'show');
        Route::post('UpdateMenuCategory', 'update');
    });
    Route::controller(MenuSubCategoryController::class)->prefix('MenuSubCategory')->group(function () {
        Route::post('CreateSubMenuCategory', 'store');
        Route::get('UpdateSubMenuCategory', 'show');
        Route::post('UpdateSubCategory', 'update');
    });
    Route::controller(ProductController::class)->prefix('Product')->group(function () {
        Route::post('UpdateProductDes', 'update');
        Route::post('DeleteProduct', 'destroy');
    });
    Route::controller(ApplicationFormController::class)->prefix('ApplicationForm')->group(function () {
        Route::get('ApplicationFormList', 'index');
        Route::post('FilterApplicationFormList', 'filter');
        Route::get('UpdateApplicationForm', 'show');
        Route::post('UpdateApplicationForm', 'update');
    });
});

<?php

use SbscPackage\Finance\Http\Controllers\v1\General\GeneralController;
use SbscPackage\Finance\Http\Controllers\v1\General\CategoryController;
use SbscPackage\Finance\Http\Controllers\v1\General\SubCategoryController;
use SbscPackage\Finance\Http\Controllers\v1\General\SectorController;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::group(["prefix" => "v1/Finance"], function () {
    /** Cache */
    Route::get('/clear-cache', function () {
        Artisan::call('optimize:clear');
        return "Invetory Cache is cleared";
    });


    Route::group(['prefix' => 'guest', "namespace" => "v1\General", 'middleware' => ["auth:api"]], function () {
        
        Route::group(['prefix' => 'general'], function () {
            // Route::post('/all_Finance_paginated', [GeneralController::class, 'allFinanceProductPaginated']);
            // Route::get('/all_Finance', [GeneralController::class, 'allFinanceProductNotPaginated']);
            // Route::get('/all_categories', [GeneralController::class, 'allCategoriesNotPaginated']);
            // Route::get('/all_subcategories', [GeneralController::class, 'allSubCategoriesNotPaginated']);
            // Route::get('/subcategories_by_category_id/{id}', [GeneralController::class, 'allSubCategoriesByCategoryIDNotPaginated']);
            // Route::get('/all_measurements', [GeneralController::class, 'allMeasurementNotPaginated']);
            // Route::get('/all_customers', [GeneralController::class, 'getAllCustomers']);
            // Route::get('/all_staff', [GeneralController::class, 'getAllStaff']);
            // Route::get('/all_departments', [GeneralController::class, 'getAllDepartments']);
            // Route::get('/all_sectors', [GeneralController::class, 'getAllSectors']);
            // Route::get('/sector/{id}', [GeneralController::class, 'sectorById']);
            // Route::get('/all_orders', [GeneralController::class, 'getAllOrders']);
            // Route::get('/all_sectors', [GeneralController::class, 'allSectorsNotPaginated']);
            // Route::get('/all_divisions', [GeneralController::class, 'allDivisionsNotPaginated']);
            // Route::get('/all_vendors', [GeneralController::class, 'allVendorsNotPaginated']);
        });

        
    });

    Route::group(['prefix' => 'financeofficer', "namespace" => "v1\FinanceOfficer", 'middleware' => ["auth:api", "financeofficer"]], function () {

        Route::group(['prefix' => 'overview'], function () {
            // Route::post('/dashboardstats', [QcOfficerOverviewController::class, 'dashboardStats']);
        });

        Route::group(['prefix' => 'mir_requests'], function () {
            // Route::post('/index', [QcOfficerMIRController::class, 'index']);
            // Route::get('/{id}', [QcOfficerMIRController::class, 'show']);
            // Route::post('/report/raise/{mir_id}', [QcOfficerMIRController::class, 'raiseMIRReport']);
            // Route::post('/report/all', [QcOfficerMIRController::class, 'allReportLog']);
            // Route::get('/report/show/{id}', [QcOfficerMIRController::class, 'showMIRReport']);
            // Route::get('/report/download/{id}', [QcOfficerMIRController::class, 'downloadMIRReport']);
            // Route::get('/report/reviewed/download/{id}', [QcOfficerMIRController::class, 'downloadMIRReportReviewed']);
            // Route::get('/form/download/{id}', [QcOfficerMIRController::class, 'downloadMIRForm']);
            // Route::get('/vendor/download/{id}', [QcOfficerMIRController::class, 'downloadVendorInvoice']);
        });
    });


   

});

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\CompanyController as FinanceOfficerCompanyController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\LocalisationController as FinanceOfficerLocalisationController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\CurrencyController as FinanceOfficerCurrencyController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\SectionController as FinanceOfficerSectionController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\DefaultSettingsController as FinanceOfficerDefaultSettingsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\TaxesController as FinanceOfficerTaxesController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\InvoiceSettingsController as FinanceOfficerInvoiceSettingsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\ReceiptSettingsController as FinanceOfficerReceiptSettingsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\PurchaseReturnSettingsController as FinanceOfficerPurchaseReturnSettingsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\SalesReturnSettingsController as FinanceOfficerSalesReturnSettingsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\DebitNoteSettingsController as FinanceOfficerDebitNoteSettingsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Configuration\CreditNoteSettingsController as FinanceOfficerCreditNoteSettingsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Accounting\ChartOfAccountController as FinanceOfficerChartOfAccountController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Accounting\JournalEntryController as FinanceOfficerJournalEntryController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Banking\BankController as FinanceOfficerBankController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Banking\TransactionController as FinanceOfficerTransactionController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Banking\TransferController as FinanceOfficerTransferController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Banking\AccountReconciliationController as FinanceOfficerAccountReconciliationController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Inventory\TransferGoodsController as FinanceOfficerTransferGoodsController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Inventory\PurchaseReturnController as FinanceOfficerPurchaseReturnController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Inventory\SalesReturnController as FinanceOfficerSalesReturnController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Inventory\InventoryAdjustmentController as FinanceOfficerInventoryAdjustmentController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Inventory\StockTransferController as FinanceOfficerStockTransferController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Budget\BudgetController as FinanceOfficerBudgetController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales\CustomerController as FinanceOfficerCustomerController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales\SalesOrderController as FinanceOfficerSalesOrderController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales\SalesInvoiceController as FinanceOfficerSalesInvoiceController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales\FinanceReceiptController as FinanceOfficerFinanceReceiptController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Sales\FinanceSalesReturnController as FinanceOfficerFinanceSalesReturnController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases\VendorController as FinanceOfficerVendorController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases\PurchaseOrderController as FinanceOfficerPurchaseOrderController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases\PurchaseInvoiceController as FinanceOfficerPurchaseInvoiceController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases\PaymentAdviceController as FinanceOfficerPaymentAdviceController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Purchases\PurchasePaymentInvoiceController as FinanceOfficerPurchasePaymentInvoiceController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Payroll\PayrollController as FinanceOfficerPayrollController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\InventoryAdjustmentApproval\PackagingController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\InventoryAdjustmentApproval\RenewableController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report\CustomerReportController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report\InventoryReportController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report\PayrollReportController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report\PurchaseReportController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report\ReportController;
use Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Dashboard\FinanceDashboardController;
use Damoscky\AccountingFinance\Http\Controllers\v1\GeneralController;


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

Route::group(["prefix" => "v1/finance"], function () {
    /** Cache */
    Route::get('/clear-cache', function () {
        Artisan::call('optimize:clear');
        return "Finance Cache is cleared";
    });

    Route::group(['prefix' => 'guest', "namespace" => "v1\General", 'middleware' => ["auth:api"]], function () {
        
        Route::group(['prefix' => 'general'], function () {
            // Route::post('/all_Finance_paginated', [GeneralController::class, 'allFinanceProductPaginated']);
            Route::get('/all_products', [GeneralController::class, 'inventoryProducts']);
            Route::get('/all_product_categories', [GeneralController::class, 'inventoryProductCategories']);
        });
//test
        
    });

    Route::group(['prefix' => 'financeofficer', "namespace" => "v1\FinanceOfficer", 'middleware' => ["auth:api", "financeofficer"]], function () {

        Route::group(['prefix' => 'dashboard'], function () {
            // Route::post('/dashboardstats', [QcOfficerOverviewController::class, 'dashboardStats']);
        });

        Route::group(['prefix' => 'sales'], function () {
            Route::group(['prefix' => 'customer'], function () {
                Route::post('/all_customers', [FinanceOfficerCustomerController::class, 'allCustomers']);
                Route::get('/single_customer/{id}', [FinanceOfficerCustomerController::class, 'singleCustomer']);
            });

            Route::group(['prefix' => 'salesorder'], function () {
                Route::post('/stats', [FinanceOfficerSalesOrderController::class, 'stats']);
                Route::post('/all/orders', [FinanceOfficerSalesOrderController::class, 'allOrders']);
                Route::get('/all/orders/no-pagination', [FinanceOfficerSalesOrderController::class, 'allOrdersNotPaginate']);
                Route::get('/single/order/{id}', [FinanceOfficerSalesOrderController::class, 'singleOrder']);
            });

            Route::group(['prefix' => 'salesinvoice'], function () {
                Route::post('/index', [FinanceOfficerSalesInvoiceController::class, 'allSalesInvoices']);
                Route::get('/customers', [FinanceOfficerSalesInvoiceController::class, 'allCustomerNotPaginated']);
                Route::get('/customer/{id}', [FinanceOfficerSalesInvoiceController::class, 'singleCustomer']);
                Route::get('/email/customer/{id}', [FinanceOfficerSalesInvoiceController::class, 'sendInvoiceViaEmail']);
                Route::get('/single/{id}', [FinanceOfficerSalesInvoiceController::class, 'show']);
                Route::get('/not-paginated', [FinanceOfficerSalesInvoiceController::class, 'allSalesInvoicesNotPaginated']);
                Route::post('/create', [FinanceOfficerSalesInvoiceController::class, 'createSalesInvoice']);
                Route::put('/update/{id}', [FinanceOfficerSalesInvoiceController::class, 'updateSalesInvoice']);
                Route::put('/update_status/{id}', [FinanceOfficerSalesInvoiceController::class, 'updateSalesInvoiceStatus']);
            });

            Route::group(['prefix' => 'receipt'], function () {
                Route::post('/index', [FinanceOfficerFinanceReceiptController::class, 'index']);
                Route::post('/create', [FinanceOfficerFinanceReceiptController::class, 'createReceipt']);
                Route::post('/by-me', [FinanceOfficerFinanceReceiptController::class, 'allReceiptsByMe']);
                Route::post('/by-others', [FinanceOfficerFinanceReceiptController::class, 'allReceiptsByOthers']);
                Route::get('/{id}', [FinanceOfficerFinanceReceiptController::class, 'show']);
            });

            Route::group(['prefix' => 'salesreturn'], function () {
                Route::get('/stats', [FinanceOfficerFinanceSalesReturnController::class, 'dashboardStats']);
                Route::post('/all', [FinanceOfficerFinanceSalesReturnController::class, 'allSalesReturnFinance']);
                Route::post('/all_new', [FinanceOfficerFinanceSalesReturnController::class, 'allSalesReturn']);
                Route::post('/create_sales_return', [FinanceOfficerFinanceSalesReturnController::class, 'createSalesReturn']);
                Route::get('/{id}', [FinanceOfficerFinanceSalesReturnController::class, 'show']);
                Route::get('/instore/{id}', [FinanceOfficerFinanceSalesReturnController::class, 'showInstore']);
            });

            Route::group(['prefix' => 'creditnote'], function () {
                Route::get('/generate_id', [FinanceOfficerFinanceSalesReturnController::class, 'generateCreditNoteID']);
                Route::get('/stats', [FinanceOfficerFinanceSalesReturnController::class, 'dashboardStatsCreditNote']);
                Route::post('/all', [FinanceOfficerFinanceSalesReturnController::class, 'allCreditNotes']);
                Route::post('/create_credit_note', [FinanceOfficerFinanceSalesReturnController::class, 'createCreditNote']);
                Route::get('/{id}', [FinanceOfficerFinanceSalesReturnController::class, 'showCreditNote']);
                Route::get('/preview/{id}', [FinanceOfficerFinanceSalesReturnController::class, 'previewCreditNote']);
                Route::get('/download/{id}', [FinanceOfficerFinanceSalesReturnController::class, 'downloadCreditNote']);
            });
        });

        Route::group(['prefix' => 'accounting'], function () {

            Route::group(['prefix' => 'chartofaccount'], function () {
                Route::post('/all', [FinanceOfficerChartOfAccountController::class, 'allChartOfAccount']);
                Route::get('/not-paginated', [FinanceOfficerChartOfAccountController::class, 'allChatOfAccountNotPaginated']);
                Route::get('/sub-categories', [FinanceOfficerChartOfAccountController::class, 'allSubCategoriesNotPaginated']);
                Route::get('/categories', [FinanceOfficerChartOfAccountController::class, 'allCategoriesNotPaginated']);
                Route::get('/types', [FinanceOfficerChartOfAccountController::class, 'allTypesNotPaginated']);
                Route::post('/create', [FinanceOfficerChartOfAccountController::class, 'store']);
                Route::put('/update/{id}', [FinanceOfficerChartOfAccountController::class, 'update']);
                Route::put('/activate/{id}', [FinanceOfficerChartOfAccountController::class, 'activate']);
                Route::put('/deactivate/{id}', [FinanceOfficerChartOfAccountController::class, 'deactivate']);
                Route::delete('/delete/{id}', [FinanceOfficerChartOfAccountController::class, 'delete']);
                Route::get('/view/{id}', [FinanceOfficerChartOfAccountController::class, 'show']);
                Route::get('/all-account-asset', [FinanceOfficerChartOfAccountController::class, 'accountAsset']);
                Route::get('/all-account-liability', [FinanceOfficerChartOfAccountController::class, 'accountLiability']);
                Route::get('/all-account-equity', [FinanceOfficerChartOfAccountController::class, 'accountEquity']);
                Route::get('/all-account-income', [FinanceOfficerChartOfAccountController::class, 'accountIncome']);
                Route::get('/all-account-expense', [FinanceOfficerChartOfAccountController::class, 'accountExpense']);
            });

            Route::group(['prefix' => 'journalentry'], function () {
                Route::post('/all', [FinanceOfficerJournalEntryController::class, 'allJournalEntries']);
                Route::post('/accountentries/all', [FinanceOfficerJournalEntryController::class, 'allAccountEntries']);
                Route::get('/view/{id}', [FinanceOfficerJournalEntryController::class, 'show']);
                Route::post('/create', [FinanceOfficerJournalEntryController::class, 'createJournalEntry']);
                Route::put('/update/{id}', [FinanceOfficerJournalEntryController::class, 'updateJournalEntry']);
                Route::delete('/delete/{id}', [FinanceOfficerJournalEntryController::class, 'deleteJournalEntry']);
                Route::delete('/accountentry/delete/{id}', [FinanceOfficerJournalEntryController::class, 'deleteAccountEntry']);
                Route::put('/publish/{id}', [FinanceOfficerJournalEntryController::class, 'publishJournalEntry']);
                Route::put('/savedraft/{id}', [FinanceOfficerJournalEntryController::class, 'saveDraft']);
            });
        });

        Route::group(['prefix' => 'banking'], function () {

            Route::group(['prefix' => 'bank'], function () {
                Route::post('/', [FinanceOfficerBankController::class, 'index']);
                Route::get('/all', [FinanceOfficerBankController::class, 'allBanksNotPaginated']);
                Route::get('/view/{id}', [FinanceOfficerBankController::class, 'show']);
                Route::post('/create', [FinanceOfficerBankController::class, 'store']);
                Route::put('/update/{id}', [FinanceOfficerBankController::class, 'update']);
                Route::put('/activate/{id}', [FinanceOfficerBankController::class, 'activate']);
                Route::put('/deactivate/{id}', [FinanceOfficerBankController::class, 'deactivate']);
                Route::delete('/delete/{id}', [FinanceOfficerBankController::class, 'delete']);
            });

            Route::group(['prefix' => 'transactions'], function () {
                // Route::get('/stats', [FinanceOfficerTransactionController::class, 'dashboardStats']);
                Route::post('/index', [FinanceOfficerTransactionController::class, 'allFinanceTransactions']);
                Route::get('/show_transaction/{id}', [FinanceOfficerTransactionController::class, 'singleTransaction']);
                Route::get('/groups_not_paginated', [FinanceOfficerTransactionController::class, 'allFinanceTransactionGroupsNotPaginated']);
                Route::get('/stats', [FinanceOfficerTransactionController::class, 'finacialTransactionStats']);
                Route::post('/all_groups', [FinanceOfficerTransactionController::class, 'allFinanceTransactionGroups']);
                Route::post('/all_groups/not_grouped', [FinanceOfficerTransactionController::class, 'allFinanceTransactionGroupsV2']);
                Route::post('/create', [FinanceOfficerTransactionController::class, 'createFinanceTransaction']);
                Route::get('/show/{id}', [FinanceOfficerTransactionController::class, 'viewFinanceTransactionGroup']);
                Route::put('/update/{id}', [FinanceOfficerTransactionController::class, 'updateFinanceTransactionGroup']);
                Route::put('/update_transaction/{id}', [FinanceOfficerTransactionController::class, 'updateFinanceTransaction']);
                Route::delete('/delete/{id}', [FinanceOfficerTransactionController::class, 'deleteFinanceTransactionGroup']);
                Route::delete('/single/delete/{id}', [FinanceOfficerTransactionController::class, 'deleteSingleFinanceTransaction']);
                Route::get('/export-transaction-template', [FinanceOfficerTransactionController::class, 'downloadTemplate']);
                Route::put('/publish/{id}', [FinanceOfficerTransactionController::class, 'publishTransaction']);
                Route::put('/savedraft/{id}', [FinanceOfficerTransactionController::class, 'saveDraft']);
                // Route::post('/upload-transaction', [FinanceOfficerTransactionController::class, 'importTransaction']);
            });

            Route::group(['prefix' => 'transfers'], function () {
                Route::post('/all_transfers', [FinanceOfficerTransferController::class, 'allAccountTransfers']);
                Route::post('/create', [FinanceOfficerTransferController::class, 'createTransfer']);
                Route::get('/show/{id}', [FinanceOfficerTransferController::class, 'show']);
                Route::put('/update/{id}', [FinanceOfficerTransferController::class, 'updateTransfer']);
                Route::delete('/delete/{id}', [FinanceOfficerTransferController::class, 'deleteTransfer']);
            });

            Route::group(['prefix' => 'reconciliation'], function () {
                Route::get('/stats', [FinanceOfficerAccountReconciliationController::class, 'dashboardStats']);
                Route::post('/all_reconciliation', [FinanceOfficerAccountReconciliationController::class, 'allAccountReconciliation']);
                Route::post('/all_statements', [FinanceOfficerAccountReconciliationController::class, 'allBankStatements']);
                Route::get('/export-banktemplate', [FinanceOfficerAccountReconciliationController::class, 'getDownload']);
                Route::post('/upload-bankstatement', [FinanceOfficerAccountReconciliationController::class, 'uploadBankStatement']);
                Route::post('/reconcile', [FinanceOfficerAccountReconciliationController::class, 'reconcileBankStatement']);
                Route::get('/show/{id}', [FinanceOfficerAccountReconciliationController::class, 'singleReconcilaition']);
                Route::get('/download-reconciliation-report/{id}', [FinanceOfficerAccountReconciliationController::class, 'downloadReconciliationReport']);
            });
        });

        Route::group(['prefix' => 'inventory'], function () {

            Route::group(['prefix' => 'transfergoods'], function () {
                Route::post('/index', [FinanceOfficerTransferGoodsController::class, 'index']);
                Route::get('/view/{id}', [FinanceOfficerTransferGoodsController::class, 'show']);
            });

            Route::group(['prefix' => 'stocktransfer'], function () {
                Route::post('/index', [FinanceOfficerStockTransferController::class, 'index']);
                Route::get('/view/{id}', [FinanceOfficerStockTransferController::class, 'show']);
            });

            Route::group(['prefix' => 'salesreturn'], function () {
                Route::post('/index', [FinanceOfficerSalesReturnController::class, 'index']);
                Route::get('/view/{id}', [FinanceOfficerSalesReturnController::class, 'show']);
            });

            Route::group(['prefix' => 'purchasereturn'], function () {
                Route::post('/index', [FinanceOfficerPurchaseReturnController::class, 'index']);
                Route::get('/view/{id}', [FinanceOfficerPurchaseReturnController::class, 'show']);
            });

            Route::group(['prefix' => 'adjustment'], function () {
                Route::post('/index', [FinanceOfficerInventoryAdjustmentController::class, 'index']);
                Route::get('/view/{id}', [FinanceOfficerInventoryAdjustmentController::class, 'show']);
            });

        });

        Route::group(['prefix' => 'purchases'], function () {
            Route::group(['prefix' => 'vendors'], function () {
                Route::post('/index', [FinanceOfficerVendorController::class, 'index']);
                Route::get('/not-paginated', [FinanceOfficerVendorController::class, 'allVendorsNotPaginated']);
                Route::get('/view/{id}', [FinanceOfficerVendorController::class, 'show']);
            });

            Route::group(['prefix' => 'order'], function () {
                Route::post('/index', [FinanceOfficerPurchaseOrderController::class, 'index']);
                Route::get('/view/{id}', [FinanceOfficerPurchaseOrderController::class, 'show']);
            });

            Route::group(['prefix' => 'invoice'], function () {
                Route::post('/index', [FinanceOfficerPurchaseInvoiceController::class, 'index']);
                Route::get('/view/{id}', [FinanceOfficerPurchaseInvoiceController::class, 'show']);
            });

            Route::group(['prefix' => 'payment/advice'], function () {
                Route::post('/all', [FinanceOfficerPaymentAdviceController::class, 'allRemittances']);
                Route::post('/create', [FinanceOfficerPaymentAdviceController::class, 'store']);
            });

            Route::group(['prefix' => 'payment'], function () {
                Route::post('/create', [FinanceOfficerPurchasePaymentInvoiceController::class, 'store']);
                Route::post('/index', [FinanceOfficerPurchasePaymentInvoiceController::class, 'index']);
                Route::get('/all-invoices', [FinanceOfficerPurchasePaymentInvoiceController::class, 'allPaymentInvoiceNotPaginated']);
            });
        });

        //Payroll Routes
        Route::group(['prefix' => 'payroll'], function () {

            Route::post('/index', [FinanceOfficerPayrollController::class, 'index']);
            Route::post('/employee', [FinanceOfficerPayrollController::class, 'employeePayrollDetails']);
            Route::get('/employee/{id}', [FinanceOfficerPayrollController::class, 'singleEmployeePayrollDetails']);

        });

        //Budget Routes
        Route::group(['prefix' => 'budgets'], function () {
            Route::post('/', [FinanceOfficerBudgetController::class, 'index']);
            Route::get('/categories', [FinanceOfficerBudgetController::class, 'allBudgetCategoriesNotPaginated']);
            Route::post('/validate_budget_category', [FinanceOfficerBudgetController::class, 'validateBudgetRequirement']);
            Route::get('/{id}', [FinanceOfficerBudgetController::class, 'viewBudget']);
            Route::get('/category/{id}', [FinanceOfficerBudgetController::class, 'viewBudgetCategory']);
            Route::get('/category/statistics/{id}', [FinanceOfficerBudgetController::class, 'viewBudgetCategoryStatistics']);
            Route::get('/income/accounts', [FinanceOfficerBudgetController::class, 'getAllIncomeChartOfAccount']);
            Route::get('/expense/accounts', [FinanceOfficerBudgetController::class, 'getAllExpenseChartOfAccount']);
            Route::get('/sales/accounts', [FinanceOfficerBudgetController::class, 'getAllSalesChartOfAccount']);
            Route::get('/expense-except-cogs/accounts', [FinanceOfficerBudgetController::class, 'accountExpenseExceptCOGSAndIncomeTax']);
            Route::get('/income-tax/accounts', [FinanceOfficerBudgetController::class, 'getAllIncomeTaxExpenseChartOfAccount']);
            Route::get('/cost-of-sales/accounts', [FinanceOfficerBudgetController::class, 'getAllCostOfSalesChartOfAccount']);
            Route::post('/create', [FinanceOfficerBudgetController::class, 'createBudget']);
            Route::put('/update/{id}', [FinanceOfficerBudgetController::class, 'updateBudget']);
            Route::delete('/delete/{id}', [FinanceOfficerBudgetController::class, 'deleteBudget']);
            Route::delete('/delete/category/{id}', [FinanceOfficerBudgetController::class, 'deleteBudgetCategory']);
        });


        Route::group(['prefix' => 'configuration'], function () {

            Route::group(['prefix' => 'company'], function () {
                Route::post('/all', [FinanceOfficerCompanyController::class, 'all']);
                Route::get('/not_paginated', [FinanceOfficerCompanyController::class, 'allNotPaginated']);
                Route::post('/create', [FinanceOfficerCompanyController::class, 'create']);
                Route::put('/update/{id}', [FinanceOfficerCompanyController::class, 'update']);
                Route::get('/show/{id}', [FinanceOfficerCompanyController::class, 'show']);
                Route::delete('/delete/{id}', [FinanceOfficerCompanyController::class, 'delete']);
                Route::put('/activate/{id}', [FinanceOfficerCompanyController::class, 'activate']);
                Route::put('/deactivate/{id}', [FinanceOfficerCompanyController::class, 'deactivate']);
            });

            Route::group(['prefix' => 'sections'], function () {
                Route::post('/all', [FinanceOfficerSectionController::class, 'all']);
                Route::get('/not_paginated', [FinanceOfficerSectionController::class, 'allNotPaginated']);
                Route::post('/create', [FinanceOfficerSectionController::class, 'create']);
                Route::put('/update/{id}', [FinanceOfficerSectionController::class, 'update']);
                Route::get('/show/{id}', [FinanceOfficerSectionController::class, 'show']);
                Route::delete('/delete/{id}', [FinanceOfficerSectionController::class, 'delete']);
                Route::put('/activate/{id}', [FinanceOfficerSectionController::class, 'activate']);
                Route::put('/deactivate/{id}', [FinanceOfficerSectionController::class, 'deactivate']);
            });

            Route::group(['prefix' => 'localisation'], function () {
                Route::get('/index', [FinanceOfficerLocalisationController::class, 'index']);
                Route::post('/create', [FinanceOfficerLocalisationController::class, 'create']);
            });

            Route::group(['prefix' => 'defaultsetting'], function () {
                Route::get('/index', [FinanceOfficerDefaultSettingsController::class, 'index']);
                Route::post('/create', [FinanceOfficerDefaultSettingsController::class, 'create']);
            });

            Route::group(['prefix' => 'currency'], function () {
                Route::post('/all', [FinanceOfficerCurrencyController::class, 'all']);
                Route::post('/create', [FinanceOfficerCurrencyController::class, 'create']);
                Route::put('/update/{id}', [FinanceOfficerCurrencyController::class, 'update']);
                Route::get('/not_paginated', [FinanceOfficerCurrencyController::class, 'allNotPaginated']);
                Route::get('/show/{id}', [FinanceOfficerCurrencyController::class, 'show']);
                Route::delete('/delete/{id}', [FinanceOfficerCurrencyController::class, 'delete']);
                Route::put('/activate/{id}', [FinanceOfficerCurrencyController::class, 'activate']);
                Route::put('/deactivate/{id}', [FinanceOfficerCurrencyController::class, 'deactivate']);
            });

            Route::group(['prefix' => 'taxes'], function () {
                Route::post('/all', [FinanceOfficerTaxesController::class, 'all']);
                Route::post('/create', [FinanceOfficerTaxesController::class, 'create']);
                Route::put('/update/{id}', [FinanceOfficerTaxesController::class, 'update']);
                Route::get('/not_paginated', [FinanceOfficerTaxesController::class, 'allNotPaginated']);
                Route::get('/show/{id}', [FinanceOfficerTaxesController::class, 'show']);
                Route::delete('/delete/{id}', [FinanceOfficerTaxesController::class, 'delete']);
                Route::put('/activate/{id}', [FinanceOfficerTaxesController::class, 'activate']);
                Route::put('/deactivate/{id}', [FinanceOfficerTaxesController::class, 'deactivate']);
            });

            Route::group(['prefix' => 'invoice'], function () {
                Route::get('/index', [FinanceOfficerInvoiceSettingsController::class, 'index']);
                Route::post('/create', [FinanceOfficerInvoiceSettingsController::class, 'create']);
            });

            Route::group(['prefix' => 'purchasereturn'], function () {
                Route::get('/index', [FinanceOfficerPurchaseReturnSettingsController::class, 'index']);
                Route::post('/create', [FinanceOfficerPurchaseReturnSettingsController::class, 'create']);
            });

            Route::group(['prefix' => 'salesreturn'], function () {
                Route::get('/index', [FinanceOfficerSalesReturnSettingsController::class, 'index']);
                Route::post('/create', [FinanceOfficerSalesReturnSettingsController::class, 'create']);
            });

            Route::group(['prefix' => 'debitnote'], function () {
                Route::get('/index', [FinanceOfficerDebitNoteSettingsController::class, 'index']);
                Route::post('/create', [FinanceOfficerDebitNoteSettingsController::class, 'create']);
            });

            Route::group(['prefix' => 'creditnote'], function () {
                Route::get('/index', [FinanceOfficerCreditNoteSettingsController::class, 'index']);
                Route::post('/create', [FinanceOfficerCreditNoteSettingsController::class, 'create']);
            });

            Route::group(['prefix' => 'receipt'], function () {
                Route::get('/index', [FinanceOfficerReceiptSettingsController::class, 'index']);
                Route::post('/create', [FinanceOfficerReceiptSettingsController::class, 'create']);
            });
        });
        
         // Inventory Adjustment Approval
        Route::group(['prefix' => 'inventoryadjustmentapproval'], function () {

            // Renewable
            Route::group(['prefix' => 'renewable'], function () {
                Route::post('/', [RenewableController::class, 'index']);
                Route::get('/{id}', [RenewableController::class, 'show']);
                Route::get('/stats/index', [RenewableController::class, 'stats']);
                Route::put('/approve/{id}', [RenewableController::class, 'approve']);
                Route::put('/decline/{id}', [RenewableController::class, 'decline']);
            });

            // Packaging
            Route::group(['prefix' => 'packaging'], function () {
                Route::post('/', [PackagingController::class, 'index']);
                Route::get('/{id}', [PackagingController::class, 'show']);
                Route::get('/stats/index', [PackagingController::class, 'stats']);
                Route::put('/approve/{id}', [PackagingController::class, 'approve']);
                Route::put('/decline/{id}', [PackagingController::class, 'decline']);
            });
        });

        // Reports
        Route::group(['prefix' => 'report'], function () {

            // Financial Report List
            Route::group(['prefix' => 'financial_position'], function () {
                Route::post('/', [ReportController::class, 'statementOfFinancialPosition']);
                Route::post('/profit_or_loss', [ReportController::class, 'profitOrLoss']);
                Route::post('/profit_or_loss/by_profitCenter', [ReportController::class, 'profitOrLossByProfitCenter']);
                Route::post('/profit_or_loss/by_year', [ReportController::class, 'profitOrLossByYearToYear']);
                Route::post('/profit_or_loss/by_location', [ReportController::class, 'profitOrLossByLocation']);
                Route::post('/profit_or_loss/by_quarter', [ReportController::class, 'profitOrLossByQuarter']);
                Route::post('/trial_balance', [ReportController::class, 'trialBalance']);
                Route::post('/general_ledger', [ReportController::class, 'generalLedger']);
                Route::post('/cash_flow', [ReportController::class, 'statementOfCashFlow']);
                Route::post('/age_receivables', [ReportController::class, 'ageReceivables']);
                Route::post('/journal_entries', [ReportController::class, 'juornalEntries']);
            });

             // Customer Report
            Route::group(['prefix' => 'customer'], function () {
                Route::post('/balance_summary', [CustomerReportController::class, 'balanceSummary']);
                Route::post('/list', [CustomerReportController::class, 'customerList']);
                Route::post('/sales_order', [CustomerReportController::class, 'salesOrder']);
                Route::post('/invoice', [CustomerReportController::class, 'invoice']);
                Route::post('/ageing_analysis', [CustomerReportController::class, 'ageingAnalysis']);
                Route::post('/unpaid_invoices', [CustomerReportController::class, 'customerUnpaidInvoice']);
                Route::post('/sales_by_customer', [CustomerReportController::class, 'salesByCustomer']);
                Route::post('/sales_by_location', [CustomerReportController::class, 'salesByLocation']);
                Route::post('/sales_by_product', [CustomerReportController::class, 'salesByProduct']);
                Route::post('/sales_by/profit_center', [CustomerReportController::class, 'salesByProfitCenter']);
            });

            // Purchase Report
            Route::group(['prefix' => 'purchase'], function () {
                Route::post('/balance_summary', [PurchaseReportController::class, 'balanceSummary']);
                Route::post('/unpaid_bills', [PurchaseReportController::class, 'unpaidBills']);
                Route::post('/ageing_analysis', [PurchaseReportController::class, 'ageingAnalysis']);
                Route::post('/by_category', [PurchaseReportController::class, 'byCategory']);
                Route::post('/by_product', [PurchaseReportController::class, 'byProduct']);
                Route::post('/supplier_information', [PurchaseReportController::class, 'supplierInformation']);
                Route::post('/supplier_ledger', [PurchaseReportController::class, 'supplierLedger']);
            });

            // Inventory Report
            Route::group(['prefix' => 'inventory'], function () {
                Route::post('/product_list', [InventoryReportController::class, 'productList']);
                Route::post('/activity_report', [InventoryReportController::class, 'activityReport']);
                Route::post('/product/list_code', [InventoryReportController::class, 'productListCode']);
            });

            // Payroll Report
            Route::group(['prefix' => 'payroll'], function () {
                Route::post('/pyament_smmary', [PayrollReportController::class, 'paymentSummary']);
                Route::post('/staff_record', [PayrollReportController::class, 'staffRecord']);
            });
        });

         // Dashboard
        Route::group(['prefix' => 'dashboard'], function () {
            Route::post('/sales/overview', [FinanceDashboardController::class, 'salesOverview']);
            Route::post('/sales/receiveable', [FinanceDashboardController::class, 'salesReceivable']);
            Route::post('/supplier/analytics', [FinanceDashboardController::class, 'supplierAnalytics']);
            Route::post('/working_capital/analytics', [FinanceDashboardController::class, 'workingCapitalAnalytics']);
            Route::post('/payroll/overview', [FinanceDashboardController::class, 'payrollOverview']);
            Route::post('/customer/payment_overview', [FinanceDashboardController::class, 'paymentOverviewCustomer']);
            Route::post('/vendor/payment_overview', [FinanceDashboardController::class, 'vendorPaymentOverview']);
            Route::post('/profile', [FinanceDashboardController::class, 'dashboardProfile']);
            Route::post('/settings/create', [FinanceDashboardController::class, 'createDashboardSetting']);
        });
    });
});

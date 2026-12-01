<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\Report;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\GeneralLedgerExport;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\JournalEntryExport;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\ProfitAndLossByLocationExport;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\ProfitAndLossExport;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\ProfitAndLossExportByQuarter;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\ProfitAndLossExportByYear;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\StatementOfFinancialPositionExport;
use Damoscky\AccountingFinance\Exports\Report\FinancialPosition\TrialBalanceExport;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountType;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use Damoscky\AccountingFinance\Models\Sales\FinSalesInvoice;

class ReportController extends BaseController
{
    // Statement Of Financial Position Report
    public function statementOfFinancialPosition(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            // $custom = $request->custom;
            $custom = $request->start_date === null ? true : false;
            $currentDate = Carbon::now()->format('d/M/Y');

            if (!$custom) {
                $accountTypes = FinAccountType::where("slug", "asset")
                    ->orWhere("slug", "liability")
                    ->orWhere("slug", "equity")
                    ->with(['accountCategories.accountSubCategories.accountChartOfAccount.accountEntries' => function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $lQStartDate = $cloneStartDate->subMonth(3);
                        $lQEndDate = $cloneEndDate->subMonth(3);

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                            ->orWhereBetween(DB::raw('DATE(date)'), [$lQStartDate, $lQEndDate])
                            ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                    }])
                    ->get();

                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);

                $cloneStartDate = clone $startDate;
                $cloneEndDate = clone $endDate;

                $lQStartDate = $cloneStartDate->subMonth(3);
                $lQEndDate = $cloneEndDate->subMonth(3);

                $pYstartDate = $cloneStartDate->subYear();
                $pYendDate = $cloneEndDate->subYear();

                $balanceSheet = [];
                if (!is_null($accountTypes)) {
                    foreach ($accountTypes as $accountType) {

                        $accountTypeData = [
                            'id' => $accountType->id,
                            'name' => $accountType->name,
                            'slug' => $accountType->slug,
                            'totalCyBalance' => 0,
                            'totalLqBalance' => 0,
                            'totalPyBalance' => 0,
                            'movement' => 0,
                            'accountCategories' => [],
                            // 'totalAssetCyBalance' => 0, // Initialize the asset totals
                            // 'totalAssetLqBalance' => 0,
                            // 'totalAssetPyBalance' => 0,
                            // 'totalEquityCyBalance' => 0, // Initialize the equity totals
                            // 'totalEquityLqBalance' => 0,
                            // 'totalEquityPyBalance' => 0,
                            // 'totalLiabilityCyBalance' => 0, // Initialize the liability totals
                            // 'totalLiabilityLqBalance' => 0,
                            // 'totalLiabilityPyBalance' => 0,
                        ];

                        foreach ($accountType->accountCategories as $accountCategory) {
                            $accountCategoryData = [
                                'id' => $accountCategory->id,
                                'name' => $accountCategory->name,
                                'slug' => $accountCategory->slug,
                                'totalCyBalance' => 0,
                                'totalLqBalance' => 0,
                                'totalPyBalance' => 0,
                                'movement' => 0,
                                'accountSubCategories' => [],
                            ];

                            foreach ($accountCategory->accountSubCategories as $accountSubCategory) {
                                $accountSubCategoryData = [
                                    'id' => $accountSubCategory->id,
                                    'name' => $accountSubCategory->name,
                                    'slug' => $accountSubCategory->slug,
                                    'cyBalance' => 0,
                                    'lqBalance' => 0,
                                    'pyBalance' => 0,
                                    'movement' => 0,
                                ];

                                foreach ($accountSubCategory->accountChartOfAccount as $account) {
                                    $cyAccountBalance = 0;
                                    $lqAccountBalance = 0;
                                    $pyAccountBalance = 0;
                                    $movement = 0;

                                    $totalEquityCyBalance = 0;
                                    $totalEquityLqBalance = 0;
                                    $totalEquityPyBalance = 0;
                                    $totalLiabilityCyBalance = 0;
                                    $totalLiabilityLqBalance = 0;
                                    $totalLiabilityPyBalance = 0;

                                    $openingBalance = $account->whereNotNull('balance_date')
                                        ->where('balance_date', '<', $request->start_date)
                                        ->select('opening_balance')
                                        ->sum('opening_balance');

                                    foreach ($account->accountEntries as $accountEntry) {
                                        $entryDate = Carbon::parse($accountEntry->date);
                                        $creditAmount = $accountEntry->credit_amount;
                                        $debitAmount = $accountEntry->debit_amount;
                                        $accountBalance = $debitAmount - $creditAmount;



                                        if ($entryDate->between(Carbon::parse($request->start_date), Carbon::parse($request->end_date))) {
                                            $cyAccountBalance += $accountBalance;
                                        } else if ($entryDate->between(Carbon::parse($lQStartDate), Carbon::parse($lQEndDate))) {
                                            $lqAccountBalance += $accountBalance;
                                        } else {
                                            $pyAccountBalance += $accountBalance;
                                        }
                                    }

                                    $movement = $cyAccountBalance - $pyAccountBalance;
                                    // $accountSubCategoryData['creditAmount'] = $creditAmount;
                                    // $accountSubCategoryData['debitAmount'] = $debitAmount;
                                    $accountSubCategoryData['movement'] += $movement;

                                    $accountSubCategoryData['cyBalance'] += $cyAccountBalance;
                                    $accountSubCategoryData['lqBalance'] += $lqAccountBalance;
                                    $accountSubCategoryData['pyBalance'] += $pyAccountBalance;
                                }

                                $accountCategoryData['accountSubCategories'][] = $accountSubCategoryData;
                                $accountCategoryData['totalCyBalance'] += $accountSubCategoryData['cyBalance'];
                                $accountCategoryData['totalLqBalance'] += $accountSubCategoryData['lqBalance'];
                                $accountCategoryData['totalPyBalance'] += $accountSubCategoryData['pyBalance'];
                                $accountCategoryData['movement'] += $accountSubCategoryData['movement'];
                            }

                            $accountTypeData['accountCategories'][] = $accountCategoryData;
                            $accountTypeData['totalCyBalance'] += $accountCategoryData['totalCyBalance'];
                            $accountTypeData['totalLqBalance'] += $accountCategoryData['totalLqBalance'];
                            $accountTypeData['totalPyBalance'] += $accountCategoryData['totalPyBalance'];
                            $accountTypeData['movement'] += $accountCategoryData['movement'];
                        }

                        $balanceSheet[] = $accountTypeData;
                    }
                }
            } else {
                $accountTypes = FinAccountType::where("slug", "asset")
                    ->orWhere("slug", "liability")
                    ->orWhere("slug", "equity")
                    ->with(['accountCategories.accountSubCategories.accountChartOfAccount.accountEntries' => function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $lQStartDate = $cloneStartDate->subMonth(3);
                        $lQEndDate = $cloneEndDate->subMonth(3);

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                    }])
                    ->get();

                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);

                $cloneStartDate = clone $startDate;
                $cloneEndDate = clone $endDate;

                $lQStartDate = $cloneStartDate->subMonth(3);
                $lQEndDate = $cloneEndDate->subMonth(3);

                $pYstartDate = $cloneStartDate->subYear();
                $pYendDate = $cloneEndDate->subYear();

                $balanceSheet = [];
                if (!is_null($accountTypes)) {
                    foreach ($accountTypes as $accountType) {

                        $accountTypeData = [
                            'id' => $accountType->id,
                            'name' => $accountType->name,
                            'slug' => $accountType->slug,
                            'totalCyBalance' => 0,
                            'totalLqBalance' => 0,
                            'totalPyBalance' => 0,
                            'movement' => 0,
                            'accountCategories' => [],
                            // 'totalAssetCyBalance' => 0, // Initialize the asset totals
                            // 'totalAssetLqBalance' => 0,
                            // 'totalAssetPyBalance' => 0,
                            // 'totalEquityCyBalance' => 0, // Initialize the equity totals
                            // 'totalEquityLqBalance' => 0,
                            // 'totalEquityPyBalance' => 0,
                            // 'totalLiabilityCyBalance' => 0, // Initialize the liability totals
                            // 'totalLiabilityLqBalance' => 0,
                            // 'totalLiabilityPyBalance' => 0,
                        ];

                        foreach ($accountType->accountCategories as $accountCategory) {
                            $accountCategoryData = [
                                'id' => $accountCategory->id,
                                'name' => $accountCategory->name,
                                'slug' => $accountCategory->slug,
                                'totalCyBalance' => 0,
                                'totalLqBalance' => 0,
                                'totalPyBalance' => 0,
                                'movement' => 0,
                                'accountSubCategories' => [],
                            ];

                            foreach ($accountCategory->accountSubCategories as $accountSubCategory) {
                                $accountSubCategoryData = [
                                    'id' => $accountSubCategory->id,
                                    'name' => $accountSubCategory->name,
                                    'slug' => $accountSubCategory->slug,
                                    'cyBalance' => 0,
                                    'lqBalance' => 0,
                                    'pyBalance' => 0,
                                    'movement' => 0,
                                ];
                                foreach ($accountSubCategory->accountChartOfAccount as $account) {
                                    $cyAccountBalance = 0;
                                    $lqAccountBalance = 0;
                                    $pyAccountBalance = 0;
                                    $movement = 0;
                                    // $openingBalance = $account->whereNotNull('balance_date')
                                    //     ->where('balance_date', '<', $request->start_date)
                                    //     ->select('opening_balance')
                                    //     ->sum('opening_balance');

                                    foreach ($account->accountEntries as $accountEntry) {
                                        $entryDate = Carbon::parse($accountEntry->date);
                                        $creditAmount = $accountEntry->credit_amount;
                                        $debitAmount = $accountEntry->debit_amount;
                                        $accountBalance = $debitAmount - $creditAmount;

                                        if ($entryDate->between(Carbon::parse($request->start_date), Carbon::parse($request->end_date))) {
                                            $cyAccountBalance += $accountBalance;
                                        } else if ($entryDate->between(Carbon::parse($lQStartDate), Carbon::parse($lQEndDate))) {
                                            $lqAccountBalance += $accountBalance;
                                        } else {
                                            $pyAccountBalance += $accountBalance;
                                        }

                                        // if ($entryDate->between(Carbon::parse($request->start_date), Carbon::parse($request->end_date))) {
                                        //     $cyAccountBalance += $accountBalance;
                                        // } else {
                                        //     $pyAccountBalance = 0;
                                        // }
                                    }

                                    $movement = $cyAccountBalance - $pyAccountBalance;
                                    // $accountSubCategoryData['creditAmount'] = $creditAmount;
                                    // $accountSubCategoryData['debitAmount'] = $debitAmount;
                                    $accountSubCategoryData['movement'] += $movement;

                                    $accountSubCategoryData['cyBalance'] += $cyAccountBalance;
                                    $accountSubCategoryData['lqBalance'] += $lqAccountBalance;
                                    $accountSubCategoryData['pyBalance'] += $pyAccountBalance;
                                }

                                $accountCategoryData['accountSubCategories'][] = $accountSubCategoryData;
                                $accountCategoryData['totalCyBalance'] += $accountSubCategoryData['cyBalance'];
                                $accountCategoryData['totalLqBalance'] += $accountSubCategoryData['lqBalance'];
                                $accountCategoryData['totalPyBalance'] += $accountSubCategoryData['pyBalance'];
                                $accountCategoryData['movement'] += $accountSubCategoryData['movement'];
                            }



                            $accountTypeData['accountCategories'][] = $accountCategoryData;
                            $accountTypeData['totalCyBalance'] += $accountCategoryData['totalCyBalance'];
                            $accountTypeData['totalLqBalance'] += $accountCategoryData['totalLqBalance'];
                            $accountTypeData['totalPyBalance'] += $accountCategoryData['totalPyBalance'];
                            $accountTypeData['movement'] += $accountCategoryData['movement'];
                        }

                        $balanceSheet[] = $accountTypeData;
                    }
                }
            }

            // $totalAssetCy = $balanceSheet[0]['totalCyBalance'] ?? 0;
            // $totalAssetLq = $balanceSheet[0]['totalLqBalance'] ?? 0;
            // $totalAssetPy = $balanceSheet[0]['totalPyBalance'] ?? 0;
            // $totalLiabilityCy = $balanceSheet[1]['totalCyBalance'] ?? 0;
            // $totalLiabilityLq = $balanceSheet[1]['totalLqBalance'] ?? 0;
            // $totalLiabilityPy = $balanceSheet[1]['totalPyBalance'] ?? 0;
            // $totalEquityCy = $balanceSheet[2]['totalCyBalance'] ?? 0;
            // $totalEquityLq = $balanceSheet[2]['totalLqBalance'] ?? 0;
            // $totalEquityPy = $balanceSheet[2]['totalPyBalance'] ?? 0;

            $record = [
                'custom' => $custom,
                'balanceSheet' => $balanceSheet,

                // 'totalAssetCy' => $totalAssetCy,
                // 'totalAssetLq' => $totalAssetLq,
                // 'totalAssetPy' => $totalAssetPy,
                // 'totalLiabilityCy' => $totalLiabilityCy,
                // 'totalLiabilityLq' => $totalLiabilityLq,
                // 'totalLiabilityPy' => $totalLiabilityPy,
                // 'totalEquityCy' => $totalEquityCy,
                // 'totalEquityLq' => $totalEquityLq,
                // 'totalEquityPy' => $totalEquityPy,

                // 'equityLiabilityCyTotal' => $totalLiabilityCy + $totalEquityCy,
                // 'equityLiabilityLqTotal' => $totalLiabilityLq + $totalEquityLq,
                // 'equityLiabilityPyTotal' => $totalLiabilityPy + $totalEquityPy,
                'previousEquityLiabilityTotal' => $custom ? null : 0,
                'currentDate' => $currentDate,
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),
                'runAtYear' => Carbon::parse($request->end_date)->format('Y'),
                'lastQuarterStartDate' => $custom ? null : Carbon::parse($request->start_date)->subMonth(3)->format('d/M/Y'),
                'lastQuarterEndDate' => $custom ? null : Carbon::parse($request->end_date)->subMonth(3)->format('d/M/Y'),
                'previousStartDate' => $custom ? null : Carbon::parse($request->start_date)->subYear()->format('d/M/Y'),
                'previousEndDate' => $custom ? null : Carbon::parse($request->end_date)->subYear()->format('d/M/Y'),
            ];


            if ($export === "pdf") {
                $viewName = !$custom ? 'reports.balancesheet_levelone_cy_py' : 'reports.balancesheet_levelone_cy_py';
                $pdf = Pdf::loadView($viewName, ['data' => $record, 'runAt' => $currentDate]);
                $filename = 'balancesheet.pdf';
                return $pdf->download($filename);
            } elseif ($export === "excel") {
                if ($custom) {
                    return Excel::download(new StatementOfFinancialPositionExport($record), 'statementoffinancialpositionreport.xlsx');
                } else {
                    return Excel::download(new StatementOfFinancialPositionExport($record), 'statementoffinancialpositionreport.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function profitOrLoss(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            $custom = $request->custom;
            $currentDate = Carbon::now()->format('d/M/Y');


            if (!$custom) {
                /****
                 * 
                 * Total Sales For CY and PY
                 */

                $chartOfAccounts = FinChartOfAccount::with(['accountCategory', 'accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                }])
                    ->get();

                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                $pYStartDate = $startDate->copy()->subYear();
                $pYEndDate = $endDate->copy()->subYear();

                $totalRevenueCYDebitAmount = 0;
                $totalRevenueCYCreditAmount = 0;
                $totalRevenuePYDebitAmount = 0;
                $totalRevenuePYCreditAmount = 0;

                $totalCOGSCYDebitAmount = 0;
                $totalCOGSCYCreditAmount = 0;
                $totalCOGSPYDebitAmount = 0;
                $totalCOGSPYCreditAmount = 0;

                $totalOtherIncomeCYDebitAmount = 0;
                $totalOtherIncomeCYCreditAmount = 0;
                $totalOtherIncomePYDebitAmount = 0;
                $totalOtherIncomePYCreditAmount = 0;

                $totalOperatingExpensesCYDebitAmount = 0;
                $totalOperatingExpensesCYCreditAmount = 0;
                $totalOperatingExpensesPYDebitAmount = 0;
                $totalOperatingExpensesPYCreditAmount = 0;

                $totalIncomeTaxExpensesCYDebitAmount = 0;
                $totalIncomeTaxExpensesCYCreditAmount = 0;
                $totalIncomeTaxExpensesPYDebitAmount = 0;
                $totalIncomeTaxExpensesPYCreditAmount = 0;

                $totalRevenueCYAmount = 0;
                $totalRevenuePYAmount = 0;
                $revenueCYAmount = 0;
                $revenuePYAmount = 0;

                $totalCogsCYAmount = 0;
                $totalCogsPYAmount = 0;
                $cogsCYAmount = 0;
                $cogsPYAmount = 0;

                $totalOtherIncomeCYAmount = 0;
                $totalOtherIncomePYAmount = 0;
                $otherIncomeCYAmount = 0;
                $otherIncomePYAmount = 0;

                $totalOperatingExpenseCYAmount = 0;
                $totalOperatingExpensePYAmount = 0;
                $otherIncomeCYAmount = 0;
                $operatingExpensesPYAmount = 0;

                $totalIncomeTaxExpenseCYAmount = 0;
                $totalIncomeTaxExpensePYAmount = 0;
                $incomeTaxExpensesCYAmount = 0;
                $incomeTaxExpensesPYAmount = 0;

                $salesAccount = [];
                $costOfSaleAccounnt = [];
                $operatingExpense = [];
                $otherIncome = [];
                $incomeTaxExpense = [];
                foreach ($chartOfAccounts as $account) {
                    $accountID = $account->id;
                    // return $chartOfAccounts;
                    if ($account->subCategory->slug == 'sales') {
                        foreach ($account->accountEntries as $entry) {

                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalRevenueCYDebitAmount += $entry->debit_amount;
                                $totalRevenueCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalRevenuePYDebitAmount += $entry->debit_amount;
                                $totalRevenuePYCreditAmount += $entry->credit_amount;
                            }
                        }

                        $overallRevenueAccountType = "asset";
                        list($entryTypeCY, $closingDebitCY, $closingCreditCY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueCYDebitAmount, $totalRevenueCYCreditAmount);
                        list($entryTypePY, $closingDebitPY, $closingCreditPY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenuePYDebitAmount, $totalRevenuePYCreditAmount);

                        $revenueCYAmount = max($closingDebitCY, $closingCreditCY);
                        $revenuePYAmount = max($closingDebitPY, $closingCreditPY);

                        $salesAccount[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $revenueCYAmount,
                            'totalPy' => $revenuePYAmount,
                        ];
                    } elseif ($account->subCategory->slug == 'cost-of-sales') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalCOGSCYDebitAmount += $entry->debit_amount;
                                $totalCOGSCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalCOGSPYDebitAmount += $entry->debit_amount;
                                $totalCOGSPYCreditAmount += $entry->credit_amount;
                            }
                        }
                        /**
                         * COGS
                         */
                        $overallCOGSAccountType = "expense";
                        list($entryTypeCY, $closingCOGSDebitCY, $closingCOGSCreditCY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSCYDebitAmount, $totalCOGSCYCreditAmount);


                        list($entryTypePY, $closingCOGSDebitPY, $closingCOGSCreditPY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSPYDebitAmount, $totalCOGSPYCreditAmount);

                        $cogsCYAmount = max($closingCOGSDebitCY, $closingCOGSCreditCY);
                        $cogsPYAmount = max($closingCOGSDebitPY, $closingCOGSCreditPY);

                        $costOfSaleAccounnt[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $cogsCYAmount,
                            'totalPy' => $cogsPYAmount,
                        ];
                    } elseif ($account->subCategory->slug == 'other-income') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOtherIncomeCYDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalOtherIncomePYDebitAmount += $entry->debit_amount;
                                $totalOtherIncomePYCreditAmount += $entry->credit_amount;
                            }
                        }
                        /**
                         * Other Income
                         */
                        $overallOtherIncomeAccountType = "revenue";
                        list($entryTypeCY, $closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeCYDebitAmount, $totalOtherIncomeCYCreditAmount);

                        list($entryTypePY, $closingOtherIncomeDebitPY, $closingOtherIncomeCreditPY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomePYDebitAmount, $totalOtherIncomePYCreditAmount);

                        $otherIncomeCYAmount = max($closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY);
                        $otherIncomePYAmount = max($closingOtherIncomeDebitPY, $closingOtherIncomeCreditPY);

                        $otherIncome[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $otherIncomeCYAmount,
                            'totalPy' => $otherIncomePYAmount,
                        ];
                    } elseif ($account->accountCategory->slug == 'operating-expenses') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOperatingExpensesCYDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalOperatingExpensesPYDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        }
                        /**
                         * Operating Expenses
                         */
                        $overallOperatingExpensesAccountType = "expense";
                        list($entryTypeCY, $closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesCYDebitAmount, $totalOperatingExpensesCYCreditAmount);

                        list($entryTypePY, $closingOperatingExpensesDebitPY, $closingOperatingExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesPYDebitAmount, $totalOperatingExpensesPYCreditAmount);

                        $operatingExpensesCYAmount = max($closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY);
                        $operatingExpensesPYAmount = max($closingOperatingExpensesDebitPY, $closingOperatingExpensesCreditPY);

                        $operatingExpense[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $operatingExpensesCYAmount,
                            'totalPy' => $operatingExpensesPYAmount,
                        ];
                    } elseif ($account->subCategory->slug == 'income-tax-expense') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalIncomeTaxExpensesCYDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalIncomeTaxExpensesPYDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        }
                        /**
                         * Income Tax Expense
                         */
                        $overallIncomeTaxExpensesAccountType = "expense";
                        list($entryTypeCY, $closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesCYDebitAmount, $totalIncomeTaxExpensesCYCreditAmount);

                        list($entryTypePY, $closingIncomeTaxExpensesDebitPY, $closingIncomeTaxExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesPYDebitAmount, $totalIncomeTaxExpensesPYCreditAmount);

                        $incomeTaxExpensesCYAmount = max($closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY);
                        $incomeTaxExpensesPYAmount = max($closingIncomeTaxExpensesDebitPY, $closingIncomeTaxExpensesCreditPY);

                        $incomeTaxExpense[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $incomeTaxExpensesCYAmount,
                            'totalPy' => $incomeTaxExpensesPYAmount,
                        ];
                    }

                    // Year Totals
                    $totalRevenueCYAmount += $revenueCYAmount;
                    $totalRevenuePYAmount += $revenuePYAmount;

                    $totalCogsCYAmount += $cogsCYAmount;
                    $totalCogsPYAmount += $cogsPYAmount;

                    $totalOtherIncomeCYAmount += $otherIncomeCYAmount;
                    $totalOtherIncomePYAmount += $otherIncomePYAmount;

                    $totalOperatingExpenseCYAmount += $operatingExpensesPYAmount;
                    $totalOperatingExpensePYAmount += $operatingExpensesPYAmount;

                    $totalIncomeTaxExpenseCYAmount += $incomeTaxExpensesCYAmount;
                    $totalIncomeTaxExpensePYAmount += $incomeTaxExpensesPYAmount;
                }

                /**
                 * Gross Profit
                 */

                $grossProfitCY = $revenueCYAmount - $cogsCYAmount;
                $grossProfitPY = $revenuePYAmount - $cogsPYAmount;

                /**
                 * Operating Expenses
                 */

                $operatingProfitCY = $grossProfitCY - $operatingExpensesCYAmount;
                $operatingProfitPY = $grossProfitPY - $operatingExpensesPYAmount;

                $profitOrLossBeforeTaxCY = $operatingProfitCY;
                $profitOrLossBeforeTaxPY = $operatingProfitPY;

                /**
                 * Income Tax Expense
                 */

                $profitOrLossAfterTaxCY = $profitOrLossBeforeTaxCY - $incomeTaxExpensesCYAmount;
                $profitOrLossAfterTaxPY = $profitOrLossBeforeTaxPY - $incomeTaxExpensesPYAmount;
            }

            $data = [
                [
                    'is_bold' => false,
                    'key' => "sales",
                    'name' => "Revenue",
                    'account' => $salesAccount,
                    'totalCY' => $totalRevenueCYAmount,
                    'totalPY' => $totalRevenuePYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "cost-of-sales",
                    'name' => "Cost of Sales",
                    'account' => $costOfSaleAccounnt,
                    'totalCY' => $totalCogsCYAmount,
                    'totalPY' => $totalCogsPYAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Gross Profit",
                    'totalCY' => $grossProfitCY,
                    'totalPY' => $grossProfitPY,
                ],
                [
                    'is_bold' => false,
                    'key' => "other-income",
                    'name' => "Other Income",
                    'account' => $otherIncome,
                    'totalCY' => $totalOtherIncomeCYAmount,
                    'totalPY' => $totalOtherIncomePYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "operating-expenses",
                    'name' => "Operating Expenses",
                    'account' => $operatingExpense,
                    'totalCY' => $totalOperatingExpenseCYAmount,
                    'totalPY' => $totalOperatingExpensePYAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Operating Profit",
                    'totalCY' => $operatingProfitCY,
                    'totalPY' => $operatingProfitPY,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Profit / (loss) before tax",
                    'totalCY' => $profitOrLossBeforeTaxCY,
                    'totalPY' => $profitOrLossBeforeTaxPY,
                ],
                [
                    'is_bold' => true,
                    'key' => "income-tax-expense",
                    'name' => "Income Tax Expense",
                    'account' => $incomeTaxExpense,
                    'totalCY' => $totalIncomeTaxExpenseCYAmount,
                    'totalPY' => $totalIncomeTaxExpensePYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "",
                    'name' => "Profit / (loss) after tax",
                    'totalCY' => $profitOrLossAfterTaxCY,
                    'totalPY' => $profitOrLossAfterTaxPY,
                ],
            ];

            $data2 = [
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'startDatePY' => Carbon::parse($request->start_date)->subYear()->format('d/M/Y'),
                'endDatePY' => Carbon::parse($request->end_date)->subYear()->format('d/M/Y'),

                'startDateLQ' => Carbon::parse($request->start_date)->subMonth(3)->format('d/M/Y'),
                'endDateLQ' => Carbon::parse($request->end_date)->subMonth(3)->format('d/M/Y'),

                'today' => Carbon::now()->format('d/M/Y'),
                'custom' => $custom
            ];

            $finalData = [

                'data' => $data,

                'data2' => $data2,

            ];

            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new ProfitAndLossExport($finalData), 'profitorLoss.xlsx');
                } else {
                    return Excel::download(new ProfitAndLossExport($finalData), 'profitorLoss.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $finalData, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function profitOrLossByYearToYear(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            $custom = $request->custom;
            $currentDate = Carbon::now()->format('d/M/Y');


            if (!$custom) {
                /****
                 * 
                 * Total Sales For CY and PY
                 */

                $chartOfAccounts = FinChartOfAccount::with(['accountCategory', 'accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    // Calculate year one start and end dates
                    $yearOneStartDate = $startDate->copy()->startOfYear();
                    $yearOneEndDate = $yearOneStartDate->copy()->endOfYear();

                    // Calculate year two start and end dates
                    $yearTwoStartDate = $yearOneStartDate->copy()->addYear();
                    $yearTwoEndDate = $yearTwoStartDate->copy()->endOfYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$yearOneStartDate, $yearOneEndDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$yearTwoStartDate, $yearTwoEndDate]);
                }])
                    ->get();

                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);

                $yearOneStartDate = $startDate->copy()->startOfYear();
                $yearOneEndDate = $yearOneStartDate->copy()->endOfYear();

                $yearTwoStartDate = $yearOneStartDate->copy()->addYear();
                $yearTwoEndDate = $yearTwoStartDate->copy()->endOfYear();

                $totalRevenueCYDebitAmount = 0;
                $totalRevenueCYCreditAmount = 0;
                $totalRevenueYODebitAmount = 0;
                $totalRevenueYOCreditAmount = 0;
                $totalRevenueYTDebitAmount = 0;
                $totalRevenueYTCreditAmount = 0;

                $totalCOGSCYDebitAmount = 0;
                $totalCOGSCYCreditAmount = 0;
                $totalCOGSYODebitAmount = 0;
                $totalCOGSYOCreditAmount = 0;
                $totalCOGSYTDebitAmount = 0;
                $totalCOGSYTCreditAmount = 0;

                $totalOtherIncomeCYDebitAmount = 0;
                $totalOtherIncomeCYCreditAmount = 0;
                $totalOtherIncomeYODebitAmount = 0;
                $totalOtherIncomeYOCreditAmount = 0;
                $totalOtherIncomeYTDebitAmount = 0;
                $totalOtherIncomeYTCreditAmount = 0;

                $totalOperatingExpensesCYDebitAmount = 0;
                $totalOperatingExpensesCYCreditAmount = 0;
                $totalOperatingExpensesYODebitAmount = 0;
                $totalOperatingExpensesYOCreditAmount = 0;
                $totalOperatingExpensesYTDebitAmount = 0;
                $totalOperatingExpensesYTCreditAmount = 0;

                $totalIncomeTaxExpensesCYDebitAmount = 0;
                $totalIncomeTaxExpensesCYCreditAmount = 0;
                $totalIncomeTaxExpensesYODebitAmount = 0;
                $totalIncomeTaxExpensesYOCreditAmount = 0;
                $totalIncomeTaxExpensesYTDebitAmount = 0;
                $totalIncomeTaxExpensesYTCreditAmount = 0;

                foreach ($chartOfAccounts as $account) {
                    foreach ($account->accountEntries as $entry) {
                        $entryDate = Carbon::parse($entry->date);

                        if ($account->subCategory->slug == 'sales') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalRevenueCYDebitAmount += $entry->debit_amount;
                                $totalRevenueCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearOneStartDate, $yearOneEndDate)) {
                                // Previous Year Totals
                                $totalRevenueYODebitAmount += $entry->debit_amount;
                                $totalRevenueYOCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearTwoStartDate, $yearTwoEndDate)) {
                                // Previous Year Totals
                                $totalRevenueYTDebitAmount += $entry->debit_amount;
                                $totalRevenueYTCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'cost-of-sales') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalCOGSCYDebitAmount += $entry->debit_amount;
                                $totalCOGSCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearOneStartDate, $yearOneEndDate)) {
                                // Previous Year Totals
                                $totalCOGSYODebitAmount += $entry->debit_amount;
                                $totalCOGSYOCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearTwoStartDate, $yearTwoEndDate)) {
                                // Previous Year Totals
                                $totalCOGSYTDebitAmount += $entry->debit_amount;
                                $totalCOGSYTCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'other-income') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOtherIncomeCYDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearOneStartDate, $yearOneEndDate)) {
                                // Previous Year Totals
                                $totalOtherIncomeYODebitAmount += $entry->debit_amount;
                                $totalOtherIncomeYOCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearTwoStartDate, $yearTwoEndDate)) {
                                // Previous Year Totals
                                $totalOtherIncomeYTDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeYTCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->accountCategory->slug == 'operating-expenses') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOperatingExpensesCYDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearOneStartDate, $yearOneEndDate)) {
                                // Previous Year Totals
                                $totalOperatingExpensesYODebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesYOCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearTwoStartDate, $yearTwoStartDate)) {
                                // Previous Year Totals
                                $totalOperatingExpensesYTDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesYTCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'income-tax-expense') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalIncomeTaxExpensesCYDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearOneStartDate, $yearOneEndDate)) {
                                // Previous Year Totals
                                $totalIncomeTaxExpensesYODebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesYOCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($yearTwoStartDate, $yearTwoStartDate)) {
                                // Previous Year Totals
                                $totalIncomeTaxExpensesYTDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesYTCreditAmount += $entry->credit_amount;
                            }
                        }
                    }
                }


                /**
                 * Revenue
                 */
                $overallRevenueAccountType = "asset";
                list($entryTypeCY, $closingRevenueDebitCY, $closingRevenueCreditCY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueCYDebitAmount, $totalRevenueCYCreditAmount);

                list($entryTypeYO, $closingRevenueDebitYO, $closingRevenueCreditYO) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueYODebitAmount, $totalRevenueYOCreditAmount);

                list($entryTypeYT, $closingRevenueDebitYT, $closingRevenueCreditYT) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueYODebitAmount, $totalRevenueYOCreditAmount);

                $revenueCYAmount = max($closingRevenueDebitCY, $closingRevenueCreditCY);
                $revenueYOAmount = max($closingRevenueDebitYO, $closingRevenueCreditYO);
                $revenueYTAmount = max($closingRevenueDebitYT, $closingRevenueCreditYO);


                /**
                 * COGS
                 */
                $overallCOGSAccountType = "expense";
                list($entryTypeCY, $closingCOGSDebitCY, $closingCOGSCreditCY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSCYDebitAmount, $totalCOGSCYCreditAmount);

                list($entryTypeYO, $closingCOGSDebitYO, $closingCOGSCreditYO) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSYODebitAmount, $totalCOGSYOCreditAmount);

                list($entryTypePY, $closingCOGSDebitYT, $closingCOGSCreditYT) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSYTDebitAmount, $totalCOGSYTCreditAmount);

                $cogsCYAmount = max($closingCOGSDebitCY, $closingCOGSCreditCY);
                $cogsYOAmount = max($closingCOGSDebitYO, $closingCOGSCreditYO);
                $cogsYTAmount = max($closingCOGSDebitYT, $closingCOGSCreditYT);

                $grossProfitCY = $revenueCYAmount - $cogsCYAmount;
                $grossProfitYO = $revenueYOAmount - $cogsYOAmount;
                $grossProfitYT = $revenueYTAmount - $cogsYTAmount;

                /**
                 * Other Income
                 */
                $overallOtherIncomeAccountType = "revenue";
                list($entryTypeCY, $closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeCYDebitAmount, $totalOtherIncomeCYCreditAmount);

                list($entryTypeYO, $closingOtherIncomeDebitYO, $closingOtherIncomeCreditYO) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeYODebitAmount, $totalOtherIncomeYTCreditAmount);

                list($entryTypeYT, $closingOtherIncomeDebitYT, $closingOtherIncomeCreditYT) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeYTDebitAmount, $totalOtherIncomeYTCreditAmount);

                $otherIncomeCYAmount = max($closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY);
                $otherIncomeYOAmount = max($closingOtherIncomeDebitYO, $closingOtherIncomeCreditYO);
                $otherIncomeYTAmount = max($closingOtherIncomeDebitYT, $closingOtherIncomeCreditYT);


                /**
                 * Operating Expenses
                 */
                $overallOperatingExpensesAccountType = "expense";
                list($entryTypeCY, $closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesCYDebitAmount, $totalOperatingExpensesCYCreditAmount);

                list($entryTypeYO, $closingOperatingExpensesDebitYO, $closingOperatingExpensesCreditYO) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesYODebitAmount, $totalOperatingExpensesYOCreditAmount);

                list($entryTypeYT, $closingOperatingExpensesDebitYT, $closingOperatingExpensesCreditYT) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesYTDebitAmount, $totalOperatingExpensesYTCreditAmount);

                $operatingExpensesCYAmount = max($closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY);
                $operatingExpensesYOAmount = max($closingOperatingExpensesDebitYO, $closingOperatingExpensesCreditYO);
                $operatingExpensesYTAmount = max($closingOperatingExpensesDebitYT, $closingOperatingExpensesCreditYT);

                $operatingProfitCY = $grossProfitCY - $operatingExpensesCYAmount;
                $operatingProfitYO = $grossProfitYO - $operatingExpensesYOAmount;
                $operatingProfitYT = $grossProfitYT - $operatingExpensesYTAmount;

                $profitOrLossBeforeTaxCY = $operatingProfitCY;
                $profitOrLossBeforeTaxYO = $operatingProfitYO;
                $profitOrLossBeforeTaxYT = $operatingProfitYT;

                /**
                 * Income Tax Expense
                 */
                $overallIncomeTaxExpensesAccountType = "expense";
                list($entryTypeCY, $closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesCYDebitAmount, $totalIncomeTaxExpensesCYCreditAmount);

                list($entryTypeYO, $closingIncomeTaxExpensesDebitYO, $closingIncomeTaxExpensesCreditYO) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesYODebitAmount, $totalIncomeTaxExpensesYOCreditAmount);

                list($entryTypeYT, $closingIncomeTaxExpensesDebitYT, $closingIncomeTaxExpensesCreditYT) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesYTDebitAmount, $totalIncomeTaxExpensesYTCreditAmount);

                $incomeTaxExpensesCYAmount = max($closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY);
                $incomeTaxExpensesYOAmount = max($closingIncomeTaxExpensesDebitYO, $closingIncomeTaxExpensesCreditYO);
                $incomeTaxExpensesYTAmount = max($closingIncomeTaxExpensesDebitYT, $closingIncomeTaxExpensesCreditYT);

                $profitOrLossAfterTaxCY = $profitOrLossBeforeTaxCY - $incomeTaxExpensesCYAmount;
                $profitOrLossAfterTaxYO = $profitOrLossBeforeTaxYO - $incomeTaxExpensesYOAmount;
                $profitOrLossAfterTaxYT = $profitOrLossBeforeTaxYT - $incomeTaxExpensesYTAmount;
            }


            $data = [
                [
                    'is_bold' => false,
                    'key' => "sales",
                    'name' => "Revenue",
                    'totalCY' => $revenueCYAmount,
                    'totalYO' => $revenueYOAmount,
                    'totalYT' => $revenueYTAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "cost-of-sales",
                    'name' => "Cost of Sales",
                    'totalCY' => $cogsCYAmount,
                    'totalYO' => $cogsYOAmount,
                    'totalYT' => $cogsYTAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Gross Profit",
                    'totalCY' => $grossProfitCY,
                    'totalYO' => $grossProfitYO,
                    'totalYT' => $grossProfitYT,
                ],
                [
                    'is_bold' => false,
                    'key' => "other-income",
                    'name' => "Other Income",
                    'totalCY' => $otherIncomeCYAmount,
                    'totalYO' => $otherIncomeYOAmount,
                    'totalYT' => $otherIncomeYTAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "operating-expenses",
                    'name' => "Operating Expenses",
                    'totalCY' => $operatingExpensesCYAmount,
                    'totalYO' => $operatingExpensesYOAmount,
                    'totalYT' => $operatingExpensesYTAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Operating Profit",
                    'totalCY' => $operatingProfitCY,
                    'totalYO' => $operatingProfitYO,
                    'totalYT' => $operatingProfitYT,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Profit / (loss) before tax",
                    'totalCY' => $profitOrLossBeforeTaxCY,
                    'totalYO' => $profitOrLossBeforeTaxYO,
                    'totalYT' => $profitOrLossBeforeTaxYT,
                ],
                [
                    'is_bold' => true,
                    'key' => "income-tax-expense",
                    'name' => "Income Tax Expense",
                    'totalCY' => $incomeTaxExpensesCYAmount,
                    'totalYO' => $incomeTaxExpensesYOAmount,
                    'totalYT' => $incomeTaxExpensesYTAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "",
                    'name' => "Profit / (loss) after tax",
                    'totalCY' => $profitOrLossAfterTaxCY,
                    'totalYO' => $profitOrLossAfterTaxYO,
                    'totalYT' => $profitOrLossAfterTaxYT,
                ]
            ];

            $data2 = [
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'startDateYO' => Carbon::parse($request->start_date)->startOfYear()->format('d/M/Y'),
                'endDateYO' => Carbon::parse($request->start_date)->endOfYear()->format('d/M/Y'),

                'startDateYT' => Carbon::parse($request->start_date)->addYear()->format('d/M/Y'),
                'endDateYT' => Carbon::parse($request->start_date)->endOfYear()->format('d/M/Y'),

                'today' => Carbon::now()->format('d/M/Y'),
                'custom' => $custom
            ];

            $finalData = [

                'data' => $data,

                'data2' => $data2,

            ];

            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new ProfitAndLossExportByYear($finalData), 'proftiandlossreportbyyear.xlsx');
                } else {
                    return Excel::download(new ProfitAndLossExportByYear($finalData), 'proftiandlossreportbyyear.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $finalData, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function profitOrLossByLocation(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            $custom = $request->custom;
            $currentDate = Carbon::now()->format('d/M/Y');
            $locationIDs = $request->locationID;
            $profitCenters = [];

            if (!$custom) {
                /****
                 * 
                 * Total Sales For CY and PY
                 */

                $chartOfAccounts = FinChartOfAccount::with(['accountCategory', 'accountType', 'subCategory', 'accountEntries.profitCenter:id,name,sectionID', 'accountEntries' => function ($query) use ($request, $locationIDs) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->where(function ($q) use ($startDate, $endDate, $pYstartDate, $pYendDate, $locationIDs) {
                        $q->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                            ->whereIn('profit_center_id', $locationIDs);
                    })->orWhere(function ($q) use ($pYstartDate, $pYendDate, $locationIDs) {
                        $q->whereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate])
                            ->whereIn('profit_center_id', $locationIDs);
                    });
                }])->get();

                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);

                $totalRevenueCYDebitAmount = 0;
                $totalRevenueCYCreditAmount = 0;

                $totalCOGSCYDebitAmount = 0;
                $totalCOGSCYCreditAmount = 0;

                $totalOtherIncomeCYDebitAmount = 0;
                $totalOtherIncomeCYCreditAmount = 0;

                $totalOperatingExpensesCYDebitAmount = 0;
                $totalOperatingExpensesCYCreditAmount = 0;

                $totalIncomeTaxExpensesCYDebitAmount = 0;
                $totalIncomeTaxExpensesCYCreditAmount = 0;

                foreach ($chartOfAccounts as $account) {

                    foreach ($account->accountEntries as $entry) {
                        // Check if the entry has a profit center
                        if ($entry->profitCenter) {
                            $profitCenterId = $entry->profitCenter->sectionID;
                            $profitCenterName = $entry->profitCenter->name;
                        } else {
                            // Handle the case when the profit center is null
                            $profitCenterId = null;
                            $profitCenterName = "--";
                        }
                        // Store profit center information in an array
                        $profitCenters[$profitCenterId] = $profitCenterName;

                        $entryDate = Carbon::parse($entry->date);

                        if ($account->subCategory->slug == 'sales') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalRevenueCYDebitAmount += $entry->debit_amount;
                                $totalRevenueCYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'cost-of-sales') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalCOGSCYDebitAmount += $entry->debit_amount;
                                $totalCOGSCYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'other-income') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOtherIncomeCYDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeCYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->accountCategory->slug == 'operating-expenses') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOperatingExpensesCYDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesCYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'income-tax-expense') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalIncomeTaxExpensesCYDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesCYCreditAmount += $entry->credit_amount;
                            }
                        }
                    }
                }


                /**
                 * Revenue
                 */
                $overallRevenueAccountType = "asset";
                list($entryTypeCY, $closingRevenueDebitCY, $closingRevenueCreditCY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueCYDebitAmount, $totalRevenueCYCreditAmount);

                $revenueCYAmount = max($closingRevenueDebitCY, $closingRevenueCreditCY);


                /**
                 * COGS
                 */
                $overallCOGSAccountType = "expense";
                list($entryTypeCY, $closingCOGSDebitCY, $closingCOGSCreditCY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSCYDebitAmount, $totalCOGSCYCreditAmount);

                $cogsCYAmount = max($closingCOGSDebitCY, $closingCOGSCreditCY);
                $grossProfitCY = $revenueCYAmount - $cogsCYAmount;

                /**
                 * Other Income
                 */
                $overallOtherIncomeAccountType = "revenue";
                list($entryTypeCY, $closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeCYDebitAmount, $totalOtherIncomeCYCreditAmount);

                $otherIncomeCYAmount = max($closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY);


                /**
                 * Operating Expenses
                 */
                $overallOperatingExpensesAccountType = "expense";
                list($entryTypeCY, $closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesCYDebitAmount, $totalOperatingExpensesCYCreditAmount);

                $operatingExpensesCYAmount = max($closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY);

                $operatingProfitCY = $grossProfitCY - $operatingExpensesCYAmount;

                $profitOrLossBeforeTaxCY = $operatingProfitCY;

                /**
                 * Income Tax Expense
                 */
                $overallIncomeTaxExpensesAccountType = "expense";
                list($entryTypeCY, $closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesCYDebitAmount, $totalIncomeTaxExpensesCYCreditAmount);

                $incomeTaxExpensesCYAmount = max($closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY);

                $profitOrLossAfterTaxCY = $profitOrLossBeforeTaxCY - $incomeTaxExpensesCYAmount;
            }

            $data = [];

            foreach ($profitCenters as $profitCenterId => $profitCenterName) {

                $data[] = [
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "sales",
                        'name' => "Revenue",
                        'totalCY' => $revenueCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "cost-of-sales",
                        'name' => "Cost of Sales",
                        'totalCY' => $cogsCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "",
                        'name' => "Gross Profit",
                        'totalCY' => $grossProfitCY
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "other-income",
                        'name' => "Other Income",
                        'totalCY' => $otherIncomeCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "operating-expenses",
                        'name' => "Operating Expenses",
                        'totalCY' => $operatingExpensesCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "",
                        'name' => "Operating Profit",
                        'totalCY' => $operatingProfitCY
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "",
                        'name' => "Profit / (loss) before tax",
                        'totalCY' => $profitOrLossBeforeTaxCY
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => true,
                        'key' => "income-tax-expense",
                        'name' => "Income Tax Expense",
                        'totalCY' => $incomeTaxExpensesCYAmount
                    ],
                    [
                        'profit_center_id' => $profitCenterId,
                        'profit_center_name' => $profitCenterName,
                        'is_bold' => false,
                        'key' => "",
                        'name' => "Profit / (loss) after tax",
                        'totalCY' => $profitOrLossAfterTaxCY
                    ]
                ];
            }

            $data2 = [
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'startDatePY' => Carbon::parse($request->start_date)->subYear()->format('d/M/Y'),
                'endDatePY' => Carbon::parse($request->end_date)->subYear()->format('d/M/Y'),

                'startDateLQ' => Carbon::parse($request->start_date)->subMonth(3)->format('d/M/Y'),
                'endDateLQ' => Carbon::parse($request->end_date)->subMonth(3)->format('d/M/Y'),

                'today' => Carbon::now()->format('d/M/Y'),
                'custom' => $custom
            ];

            $finalData = [

                'data' => $data,

                'data2' => $data2,

            ];

            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new ProfitAndLossByLocationExport($data), 'pandlbylocation.xlsx');
                } else {
                    return Excel::download(new ProfitAndLossByLocationExport($data), 'pandlbylocation.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $finalData, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function profitOrLossByProfitCenter(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            $custom = $request->custom;
            $currentDate = Carbon::now()->format('d/M/Y');

            if (!$custom) {
                /****
                 * 
                 * Total Sales For CY and PY
                 */

                $chartOfAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'sales')
                        ->orWhere('slug', 'cost-of-sales')
                        ->orWhere('slug', 'other-income');
                })->whereHas('accountType', function ($query) {
                    $query->where('slug', 'expense');
                })->whereHas('accountEntries', function ($query) {
                    $query->whereNotNull('profit_center_id');
                })
                    ->with(['accountCategory', 'accountType', 'subCategory', 'accountEntries.profitCenter:id,name', 'accountEntries' => function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate]);
                    }])
                    ->get();

                $finalData = [];

                // Initialize an array to store all profit centers
                $allProfitCenters = [];

                $getProcenters = FinSection::select('id', 'name')->get();
                // Iterate over the chart of accounts
                foreach ($getProcenters as $getProcenter) {
                    // Iterate over the account entries for this chart of account
                    // Collect all unique profit centers
                    $allProfitCenters[$getProcenter->id] = $getProcenter->name;
                }
                // Convert the array of profit centers into an array of profit center names
                $profitCentersArray = array_values($allProfitCenters);

                // Extract keys and values into separate arrays
                $profitCenterIds = array_keys($allProfitCenters);
                $profitCenterNames = array_values($allProfitCenters);

                // Combine keys and values into an array of key-value pairs
                $profitCentersArray = array_map(function ($id, $name) {
                    return ['id' => $id, 'name' => $name];
                }, $profitCenterIds, $profitCenterNames);

                // Iterate over the chart of accounts again
                foreach ($chartOfAccounts as $chartOfAccount) {
                    // $subCategoryName = $chartOfAccount->subCategory->name;
                    $subCategorySlug = $chartOfAccount->subCategory->slug;
                    $accountTypeSlug = $chartOfAccount->accountType->slug;
                    // $accountName = $chartOfAccount->name; // Assuming you have an account name property
                    $accountSlug = $chartOfAccount->slug; // Assuming you have an account name property

                    // Initialize the subcategory if not already initialized
                    if (!isset($finalData[$subCategorySlug])) {
                        $finalData[$subCategorySlug] = [];
                    }

                    // Initialize the account if not already initialized
                    if (!isset($finalData[$subCategorySlug][$accountSlug])) {
                        $finalData[$subCategorySlug][$accountSlug] = [];
                    }

                    // Iterate over all profit centers
                    foreach ($profitCentersArray as $profitCenter) {
                        $profitCenterId = $profitCenter['id'];
                        $profitCenterName = $profitCenter['name'];
                        // Initialize the profit center entry if not already initialized
                        if (!isset($finalData[$subCategorySlug][$accountSlug][$profitCenterId])) {
                            // array_push($finalData, $profitCenterName);
                            // return $finalData;
                            $finalData[$subCategorySlug][$accountSlug][] = [
                                'profitCenterId' => $profitCenterId,
                                'total' => 0,
                                'name' => $profitCenterName, // Set the profit center name
                            ];
                        }
                    }

                    $totalDebitAmount = 0;
                    $totalCreditAmount = 0;

                    // Iterate over the account entries for this chart of account
                    foreach ($chartOfAccount->accountEntries as $accountEntry) {
                        $profitCenterName = $accountEntry->profit_center_id;
                        $totalDebitAmount += $accountEntry->debit_amount;
                        $totalCreditAmount += $accountEntry->credit_amount;

                        list($entryType, $closingRevenueDebitCY, $closingRevenueCreditCY) = $this->determineCreditOrDebitAccountType($accountTypeSlug, $totalDebitAmount, $totalCreditAmount);

                        $totalAmount = max($closingRevenueDebitCY, $closingRevenueCreditCY);

                        // Update total amount for this profit center
                        $finalData[$subCategorySlug][$accountSlug][$profitCenterName]['total'] += $totalAmount;
                    }
                }
            }

            $finalData2 = [

                'data' => $finalData,

                // 'data2' => $data2,

            ];

            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new ProfitAndLossReportExport($data), 'pandl.xlsx');
                } else {
                    return Excel::download(new ProfitAndLossReportExport($data), 'pandl.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $finalData2, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function profitOrLossByQuarter(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            $custom = $request->custom;
            $currentDate = Carbon::now()->format('d/M/Y');


            if (!$custom) {
                /****
                 * 
                 * Total Sales For CY and PY
                 */

                $chartOfAccounts = FinChartOfAccount::with(['accountCategory', 'accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    // $endDate = Carbon::parse($request->end_date);

                    $query->whereYear('date', $startDate);
                }])
                    ->get();

                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);

                // First Quarter
                $firstQStartDate = $startDate->copy()->startOfQuarter();
                $firstQEndDate = $startDate->copy()->endOfQuarter();

                // Second Quarter
                $sQStartDate = $startDate->copy()->subQuarter()->startOfQuarter();
                $sQEndDate = $startDate->copy()->subQuarter()->endOfQuarter();

                // Third Quarter
                $tQStartDate = $startDate->copy()->subQuarter(2)->startOfQuarter();
                $tQEndDate = $startDate->copy()->subQuarter(2)->endOfQuarter();

                // Fourth Quarter
                $fourthQStartDate = $startDate->copy()->subQuarter(3)->startOfQuarter();
                $fourthQEndDate = $startDate->copy()->subQuarter(3)->endOfQuarter();

                $totalRevenueCYDebitAmount = 0;
                $totalRevenueCYCreditAmount = 0;
                $totalRevenueFirstQDebitAmount = 0;
                $totalRevenueFirstQCreditAmount = 0;
                $totalRevenueSQDebitAmount = 0;
                $totalRevenueSQCreditAmount = 0;
                $totalRevenueTQDebitAmount = 0;
                $totalRevenueTQCreditAmount = 0;
                $totalRevenuesFourthQDebitAmount = 0;
                $totalRevenuesFourthQCreditAmount = 0;

                $totalCOGSCYDebitAmount = 0;
                $totalCOGSCYCreditAmount = 0;
                $totalCOGSFirstQDebitAmount = 0;
                $totalCOGSFirstQCreditAmount = 0;
                $totalCOGSSQDebitAmount = 0;
                $totalCOGSSQCreditAmount = 0;
                $totalCOGSTQDebitAmount = 0;
                $totalCOGSTQCreditAmount = 0;
                $totalCOGSFourthQDebitAmount = 0;
                $totalCOGSFourthQCreditAmount = 0;

                $totalOtherIncomeCYDebitAmount = 0;
                $totalOtherIncomeCYCreditAmount = 0;
                $totalOtherIncomeFirstQDebitAmount = 0;
                $totalOtherIncomeFirstQCreditAmount = 0;
                $totalOtherIncomeSQDebitAmount = 0;
                $totalOtherIncomeSQCreditAmount = 0;
                $totalOtherIncomeTQDebitAmount = 0;
                $totalOtherIncomeTQCreditAmount = 0;
                $totalOtherIncomeFourthQDebitAmount = 0;
                $totalOtherIncomeFourthQCreditAmount = 0;

                $totalOperatingExpensesCYDebitAmount = 0;
                $totalOperatingExpensesCYCreditAmount = 0;
                $totalOperatingExpensesFirstQDebitAmount = 0;
                $totalOperatingExpensesFirstQCreditAmount = 0;
                $totalOperatingExpensesSQDebitAmount = 0;
                $totalOperatingExpensesSQCreditAmount = 0;
                $totalOperatingExpensesTQDebitAmount = 0;
                $totalOperatingExpensesTQCreditAmount = 0;
                $totalOperatingExpensesFourthQDebitAmount = 0;
                $totalOperatingExpensesFourthQCreditAmount = 0;

                $totalIncomeTaxExpensesCYDebitAmount = 0;
                $totalIncomeTaxExpensesCYCreditAmount = 0;
                $totalIncomeTaxExpensesFirstQDebitAmount = 0;
                $totalIncomeTaxExpensesFirstQCreditAmount = 0;
                $totalIncomeTaxExpensesSQDebitAmount = 0;
                $totalIncomeTaxExpensesSQCreditAmount = 0;
                $totalIncomeTaxExpensesTQDebitAmount = 0;
                $totalIncomeTaxExpensesTQCreditAmount = 0;
                $totalIncomeTaxExpensesFourthQDebitAmount = 0;
                $totalIncomeTaxExpensesFourthQCreditAmount = 0;

                $revenueCYAmount = 0;
                $revenueFirstQAmount = 0;
                $revenueSQAmount = 0;
                $revenueTQAmount = 0;
                $revenueFourthQAmount = 0;

                $totalRevenueCYAmount = 0;
                $totalRevenueFirstQAmount = 0;
                $totalRevenueSQAmount = 0;
                $totalRevenueTQAmount = 0;
                $totalRevenueFourthQAmount = 0;

                $cogsCYAmount = 0;
                $cogsFirstQAmount = 0;
                $cogsSQAmount = 0;
                $cogsTQAmount = 0;
                $cogsFourthQAmount = 0;

                $totalCogsCYAmount = 0;
                $totalCogsFirstQAmount = 0;
                $totalCogsSQAmount = 0;
                $totalCogsTQAmount = 0;
                $totalCogsFourthQAmount = 0;

                $totalOtherIncomeCYAmount = 0;
                $totalOtherIncomeFirstQAmount = 0;
                $totalOtherIncomeSQAmount = 0;
                $totalOtherIncomeTQAmount = 0;
                $totalOtherIncomeFourthQAmount = 0;

                $otherIncomeCYAmount = 0;
                $otherIncomeFirstQAmount = 0;
                $otherIncomeSQAmount = 0;
                $otherIncomeTQAmount = 0;
                $otherIncomeFourthQAmount = 0;

                $totalOperatingExpenseCYAmount = 0;
                $totalOperatingExpenseFirstQAmount = 0;
                $totalOperatingExpenseSQAmount = 0;
                $totalOperatingExpenseTQAmount = 0;
                $totalOperatingExpenseFourthQAmount = 0;

                $operatingExpensesCYAmount = 0;
                $operatingExpensesFirstQAmount = 0;
                $operatingExpensesSQAmount = 0;
                $operatingExpensesTQAmount = 0;
                $operatingExpensesFourthQAmount = 0;

                $incomeTaxExpensesCYAmount = 0;
                $incomeTaxExpensesFirstQAmount = 0;
                $incomeTaxExpensesSQAmount = 0;
                $incomeTaxExpensesTQAmount = 0;
                $incomeTaxExpensesFourthQAmount = 0;

                $totalIncomeTaxExpenseCYAmount = 0;
                $totalIncomeTaxExpenseFirstQAmount = 0;
                $totalIncomeTaxExpenseSQAmount = 0;
                $totalIncomeTaxExpenseTQAmount = 0;
                $totalIncomeTaxExpenseFourthQAmount = 0;

                $salesAccount = [];
                $costOfSaleAccounnt = [];
                $otherIncome = [];
                $operatingExpense = [];
                $incomeTaxExpense = [];

                foreach ($chartOfAccounts as $account) {
                    $accountID = $account->id;
                    // return $chartOfAccounts;
                    if ($account->subCategory->slug == 'sales') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalRevenueCYDebitAmount += $entry->debit_amount;
                                $totalRevenueCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($firstQStartDate, $firstQEndDate)) {
                                // First Quarter Totals
                                $totalRevenueFirstQDebitAmount += $entry->debit_amount;
                                $totalRevenueFirstQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($sQStartDate, $sQEndDate)) {
                                // Second Quarter Totals
                                $totalRevenueSQDebitAmount += $entry->debit_amount;
                                $totalRevenueSQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($tQStartDate, $tQEndDate)) {
                                // Third Quarter Totals
                                $totalRevenueTQDebitAmount += $entry->debit_amount;
                                $totalRevenueTQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($fourthQStartDate, $fourthQEndDate)) {
                                // Fourth Quarter Totals
                                $totalRevenuesFourthQDebitAmount += $entry->debit_amount;
                                $totalRevenuesFourthQCreditAmount += $entry->credit_amount;
                            }
                        }

                        /**
                         * Revenue
                         */
                        $overallRevenueAccountType = "asset";
                        list($entryTypeCY, $closingRevenueDebitCY, $closingRevenueCreditCY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueCYDebitAmount, $totalRevenueCYCreditAmount);

                        list($entryTypeFirstQ, $closingRevenueDebitFirstQ, $closingRevenueCreditFirstQ) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueFirstQDebitAmount, $totalRevenueFirstQCreditAmount);

                        list($entryTypeSQ, $closingRevenueDebitSQ, $closingRevenueCreditSQ) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueSQDebitAmount, $totalRevenueSQCreditAmount);

                        list($entryTypeTQ, $closingRevenueDebitTQ, $closingRevenueCreditTQ) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueTQDebitAmount, $totalRevenueTQCreditAmount);

                        list($entryTypeFourthQ, $closingRevenueDebitFourthQ, $closingRevenueCreditFourthQ) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenuesFourthQDebitAmount, $totalRevenuesFourthQCreditAmount);

                        $revenueCYAmount = max($closingRevenueDebitCY, $closingRevenueCreditCY);
                        $revenueFirstQAmount = max($closingRevenueDebitFirstQ, $closingRevenueCreditFirstQ);
                        $revenueSQAmount = max($closingRevenueDebitSQ, $closingRevenueCreditSQ);
                        $revenueTQAmount = max($closingRevenueDebitTQ, $closingRevenueCreditTQ);
                        $revenueFourthQAmount = max($closingRevenueDebitFourthQ, $closingRevenueCreditFourthQ);

                        $salesAccount[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $revenueCYAmount,
                            'totalFirstQ' => $revenueFirstQAmount,
                            'totalSQ' => $revenueSQAmount,
                            'totalTQ' => $revenueTQAmount,
                            'totalFourthQ' => $revenueFourthQAmount,
                        ];
                    } elseif ($account->subCategory->slug == 'cost-of-sales') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalCOGSCYDebitAmount += $entry->debit_amount;
                                $totalCOGSCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($firstQStartDate, $firstQEndDate)) {
                                // First Quarter Totals
                                $totalCOGSFirstQDebitAmount += $entry->debit_amount;
                                $totalCOGSFirstQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($sQStartDate, $sQEndDate)) {
                                // Second Quarter Totals
                                $totalCOGSSQDebitAmount += $entry->debit_amount;
                                $totalCOGSSQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($tQStartDate, $tQEndDate)) {
                                // Third Quarter Totals
                                $totalCOGSTQDebitAmount += $entry->debit_amount;
                                $totalCOGSTQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($fourthQStartDate, $fourthQEndDate)) {
                                // Fourth Quarter Totals
                                $totalCOGSFourthQDebitAmount += $entry->debit_amount;
                                $totalCOGSFourthQCreditAmount += $entry->credit_amount;
                            }
                        }

                        /**
                         * COGS
                         */
                        $overallCOGSAccountType = "expense";
                        list($entryTypeCY, $closingCOGSDebitCY, $closingCOGSCreditCY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSCYDebitAmount, $totalCOGSCYCreditAmount);

                        list($entryTypeFirstQ, $closingCOGSDebitFirstQ, $closingCOGSCreditFirstQ) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSFirstQDebitAmount, $totalCOGSFirstQCreditAmount);

                        list($entryTypeSQ, $closingCOGSDebitSQ, $closingCOGSCreditSQ) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSSQDebitAmount, $totalCOGSSQCreditAmount);

                        list($entryTypeTQ, $closingCOGSDebitTQ, $closingCOGSCreditTQ) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSTQDebitAmount, $totalCOGSTQCreditAmount);

                        list($entryTypeFourthQ, $closingCOGSDebitFourthQ, $closingCOGSCreditFourthQ) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSFourthQDebitAmount, $totalCOGSFourthQCreditAmount);

                        $cogsCYAmount = max($closingCOGSDebitCY, $closingCOGSCreditCY);
                        $cogsFirstQAmount = max($closingCOGSDebitFirstQ, $closingCOGSCreditFirstQ);
                        $cogsSQAmount = max($closingCOGSDebitSQ, $closingCOGSCreditSQ);
                        $cogsTQAmount = max($closingCOGSDebitTQ, $closingCOGSCreditTQ);
                        $cogsFourthQAmount = max($closingCOGSDebitFourthQ, $closingCOGSCreditFourthQ);

                        $costOfSaleAccounnt[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $cogsCYAmount,
                            'totalFirstQ' => $cogsFirstQAmount,
                            'totalSQ' => $cogsSQAmount,
                            'totalTQ' => $cogsTQAmount,
                            'totalFourthQ' => $cogsFourthQAmount,
                        ];
                    } elseif ($account->subCategory->slug == 'other-income') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOtherIncomeCYDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($firstQStartDate, $firstQEndDate)) {
                                // First Quarter Totals
                                $totalOtherIncomeFirstQDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeFirstQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($sQStartDate, $sQEndDate)) {
                                // Second Quarter Totals
                                $totalOtherIncomeSQDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeSQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($tQStartDate, $tQEndDate)) {
                                // Third Quarter Totals
                                $totalOtherIncomeTQDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeTQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($fourthQStartDate, $fourthQEndDate)) {
                                // Fourth Quarter Totals
                                $totalOtherIncomeFourthQDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeFourthQCreditAmount += $entry->credit_amount;
                            }
                        }

                        /**
                         * Other Income
                         */
                        $overallOtherIncomeAccountType = "revenue";
                        list($entryTypeCY, $closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeCYDebitAmount, $totalOtherIncomeCYCreditAmount);

                        list($entryTypeFirstQ, $closingOtherIncomeDebitFirstQ, $closingOtherIncomeCreditFirstQ) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeFirstQDebitAmount, $totalOtherIncomeFirstQCreditAmount);

                        list($entryTypeSQ, $closingOtherIncomeDebitSQ, $closingOtherIncomeCreditSQ) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeSQDebitAmount, $totalOtherIncomeSQCreditAmount);

                        list($entryTypeTQ, $closingOtherIncomeDebitTQ, $closingOtherIncomeCreditTQ) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeTQDebitAmount, $totalOtherIncomeTQCreditAmount);

                        list($entryTypeFourthQ, $closingOtherIncomeDebitFourthQ, $closingOtherIncomeCreditFourthQ) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeFourthQDebitAmount, $totalOtherIncomeFourthQCreditAmount);

                        $otherIncomeCYAmount = max($closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY);
                        $otherIncomeFirstQAmount = max($closingOtherIncomeDebitFirstQ, $closingOtherIncomeCreditFirstQ);
                        $otherIncomeSQAmount = max($closingOtherIncomeDebitSQ, $closingOtherIncomeCreditSQ);
                        $otherIncomeTQAmount = max($closingOtherIncomeDebitTQ, $closingOtherIncomeCreditTQ);
                        $otherIncomeFourthQAmount = max($closingOtherIncomeDebitFourthQ, $closingOtherIncomeCreditFourthQ);

                        $otherIncome[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $otherIncomeCYAmount,
                            'totalFirstQ' => $otherIncomeFirstQAmount,
                            'totalSQ' => $otherIncomeSQAmount,
                            'totalTQ' => $otherIncomeTQAmount,
                            'totalFourthQ' => $otherIncomeFourthQAmount,
                        ];
                    } elseif ($account->accountCategory->slug == 'operating-expenses') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOperatingExpensesCYDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($firstQStartDate, $firstQEndDate)) {
                                // First Quarter Totals
                                $totalOperatingExpensesFirstQDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesFirstQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($sQStartDate, $sQEndDate)) {
                                // Second Quarter Totals
                                $totalOperatingExpensesSQDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesSQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($tQStartDate, $tQEndDate)) {
                                // Third Quarter Totals
                                $totalOperatingExpensesTQDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesTQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($fourthQStartDate, $fourthQEndDate)) {
                                // Fourth Quarter Totals
                                $totalOperatingExpensesFourthQDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesFourthQCreditAmount += $entry->credit_amount;
                            }
                        }

                        /**
                         * Operating Expenses
                         */
                        $overallOperatingExpensesAccountType = "expense";
                        list($entryTypeCY, $closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesCYDebitAmount, $totalOperatingExpensesCYCreditAmount);

                        list($entryTypeFirstQ, $closingOperatingExpensesDebitFirstQ, $closingOperatingExpensesCreditFirstQ) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesFirstQDebitAmount, $totalOperatingExpensesFirstQCreditAmount);

                        list($entryTypeSQ, $closingOperatingExpensesDebitSQ, $closingOperatingExpensesCreditSQ) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesSQDebitAmount, $totalOperatingExpensesSQCreditAmount);

                        list($entryTypeTQ, $closingOperatingExpensesDebitTQ, $closingOperatingExpensesCreditTQ) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesTQDebitAmount, $totalOperatingExpensesTQCreditAmount);

                        list($entryTypeFourthQ, $closingOperatingExpensesDebitFourthQ, $closingOperatingExpensesCreditFourthQ) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesFourthQDebitAmount, $totalOperatingExpensesFourthQCreditAmount);

                        $operatingExpensesCYAmount = max($closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY);
                        $operatingExpensesFirstQAmount = max($closingOperatingExpensesDebitFirstQ, $closingOperatingExpensesCreditFirstQ);
                        $operatingExpensesSQAmount = max($closingOperatingExpensesDebitSQ, $closingOperatingExpensesCreditSQ);
                        $operatingExpensesTQAmount = max($closingOperatingExpensesDebitTQ, $closingOperatingExpensesCreditTQ);
                        $operatingExpensesFourthQAmount = max($closingOperatingExpensesDebitFourthQ, $closingOperatingExpensesCreditFourthQ);

                        $operatingExpense[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $operatingExpensesCYAmount,
                            'totalFirstQ' => $operatingExpensesFirstQAmount,
                            'totalSQ' => $operatingExpensesSQAmount,
                            'totalTQ' => $operatingExpensesTQAmount,
                            'totalFourthQ' => $operatingExpensesTQAmount,
                        ];
                    } elseif ($account->subCategory->slug == 'income-tax-expense') {
                        foreach ($account->accountEntries as $entry) {
                            $entryDate = Carbon::parse($entry->date);
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalIncomeTaxExpensesCYDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($firstQStartDate, $firstQEndDate)) {
                                // First Quarter Totals
                                $totalIncomeTaxExpensesFirstQDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesFirstQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($sQStartDate, $sQEndDate)) {
                                // Second Quarter Totals
                                $totalIncomeTaxExpensesSQDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesSQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($tQStartDate, $tQEndDate)) {
                                // Third Quarter Totals
                                $totalIncomeTaxExpensesTQDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesTQCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($fourthQStartDate, $fourthQEndDate)) {
                                // Fourth Quarter Totals
                                $totalIncomeTaxExpensesFourthQDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesFourthQCreditAmount += $entry->credit_amount;
                            }
                        }

                        /**
                         * Income Tax Expense
                         */
                        $overallIncomeTaxExpensesAccountType = "expense";
                        list($entryTypeCY, $closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesCYDebitAmount, $totalIncomeTaxExpensesCYCreditAmount);

                        list($entryTypeFirstQ, $closingIncomeTaxExpensesDebitFirstQ, $closingIncomeTaxExpensesCreditFirstQ) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesFirstQDebitAmount, $totalIncomeTaxExpensesFirstQCreditAmount);

                        list($entryTypeSQ, $closingIncomeTaxExpensesDebitSQ, $closingIncomeTaxExpensesCreditSQ) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesSQDebitAmount, $totalIncomeTaxExpensesSQCreditAmount);

                        list($entryTypeTQ, $closingIncomeTaxExpensesDebitTQ, $closingIncomeTaxExpensesCreditTQ) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesTQDebitAmount, $totalIncomeTaxExpensesTQCreditAmount);

                        list($entryTypeFourthQ, $closingIncomeTaxExpensesDebitFourthQ, $closingIncomeTaxExpensesCreditFourthQ) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesFourthQDebitAmount, $totalIncomeTaxExpensesFourthQCreditAmount);

                        $incomeTaxExpensesCYAmount = max($closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY);
                        $incomeTaxExpensesFirstQAmount = max($closingIncomeTaxExpensesDebitFirstQ, $closingIncomeTaxExpensesCreditFirstQ);
                        $incomeTaxExpensesSQAmount = max($closingIncomeTaxExpensesDebitSQ, $closingIncomeTaxExpensesCreditSQ);
                        $incomeTaxExpensesTQAmount = max($closingIncomeTaxExpensesDebitTQ, $closingIncomeTaxExpensesCreditTQ);
                        $incomeTaxExpensesFourthQAmount = max($closingIncomeTaxExpensesDebitFourthQ, $closingIncomeTaxExpensesCreditFourthQ);

                        $incomeTaxExpense[] = [
                            "accountID" => $accountID,
                            'accountName' => $account->name,
                            'totalCy' => $incomeTaxExpensesCYAmount,
                            'totalFirstQ' => $incomeTaxExpensesFirstQAmount,
                            'totalSQ' => $incomeTaxExpensesSQAmount,
                            'totalTQ' => $incomeTaxExpensesTQAmount,
                            'totalFourthQ' => $incomeTaxExpensesFourthQAmount,
                        ];
                    }

                    // Year Totals
                    $totalRevenueCYAmount += $revenueCYAmount;
                    $totalRevenueFirstQAmount += $revenueFirstQAmount;
                    $totalRevenueSQAmount += $revenueSQAmount;
                    $totalRevenueTQAmount += $revenueTQAmount;
                    $totalRevenueFourthQAmount += $revenueFourthQAmount;

                    $totalCogsCYAmount += $cogsCYAmount;
                    $totalCogsFirstQAmount += $cogsFirstQAmount;
                    $totalCogsSQAmount += $cogsSQAmount;
                    $totalCogsTQAmount += $cogsTQAmount;
                    $totalCogsFourthQAmount += $cogsFourthQAmount;

                    $totalOtherIncomeCYAmount += $otherIncomeCYAmount;
                    $totalOtherIncomeFirstQAmount += $otherIncomeFirstQAmount;
                    $totalOtherIncomeSQAmount += $otherIncomeSQAmount;
                    $totalOtherIncomeTQAmount += $otherIncomeTQAmount;
                    $totalOtherIncomeFourthQAmount += $otherIncomeFourthQAmount;

                    $totalOperatingExpenseCYAmount += $operatingExpensesCYAmount;
                    $totalOperatingExpenseFirstQAmount += $operatingExpensesFirstQAmount;
                    $totalOperatingExpenseSQAmount += $operatingExpensesSQAmount;
                    $totalOperatingExpenseTQAmount += $operatingExpensesTQAmount;
                    $totalOperatingExpenseFourthQAmount += $operatingExpensesFourthQAmount;

                    $totalIncomeTaxExpenseCYAmount += $incomeTaxExpensesCYAmount;
                    $totalIncomeTaxExpenseFirstQAmount += $incomeTaxExpensesFirstQAmount;
                    $totalIncomeTaxExpenseSQAmount += $incomeTaxExpensesSQAmount;
                    $totalIncomeTaxExpenseTQAmount += $incomeTaxExpensesTQAmount;
                    $totalIncomeTaxExpenseFourthQAmount += $incomeTaxExpensesFourthQAmount;
                }

                $grossProfitCY = $revenueCYAmount - $cogsCYAmount;
                $grossProfitFirstQ = $revenueFirstQAmount - $cogsFirstQAmount;
                $grossProfitSQ = $revenueSQAmount - $cogsSQAmount;
                $grossProfitTQ = $revenueTQAmount - $cogsTQAmount;
                $grossProfitFourthQ = $revenueFourthQAmount - $cogsFourthQAmount;

                $operatingProfitCY = $grossProfitCY - $operatingExpensesCYAmount;
                $operatingProfitFirstQ = $grossProfitFirstQ - $operatingExpensesFirstQAmount;
                $operatingProfitSQ = $grossProfitSQ - $operatingExpensesSQAmount;
                $operatingProfitTQ = $grossProfitTQ - $operatingExpensesTQAmount;
                $operatingProfitFourthQ = $grossProfitFourthQ - $operatingExpensesFourthQAmount;

                $profitOrLossBeforeTaxCY = $operatingProfitCY;
                $profitOrLossBeforeTaxFirstQ = $operatingProfitFirstQ;
                $profitOrLossBeforeTaxSQ = $operatingProfitSQ;
                $profitOrLossBeforeTaxTQ = $operatingProfitTQ;
                $profitOrLossBeforeTaxFourthQ = $operatingProfitFourthQ;

                $profitOrLossAfterTaxCY = $profitOrLossBeforeTaxCY - $incomeTaxExpensesCYAmount;
                $profitOrLossAfterTaxFirstQ = $profitOrLossBeforeTaxFirstQ - $incomeTaxExpensesFirstQAmount;
                $profitOrLossAfterTaxSQ = $profitOrLossBeforeTaxSQ - $incomeTaxExpensesSQAmount;
                $profitOrLossAfterTaxTQ = $profitOrLossBeforeTaxTQ - $incomeTaxExpensesTQAmount;
                $profitOrLossAfterTaxFourthQ = $profitOrLossBeforeTaxFourthQ - $incomeTaxExpensesFourthQAmount;
            }

            $data = [
                [
                    'is_bold' => false,
                    'key' => "sales",
                    'name' => "Revenue",
                    'account' => $salesAccount,
                    'totalCY' => $totalRevenueCYAmount,
                    'totalFirstQ' => $revenueFirstQAmount,
                    'totalSQ' => $revenueSQAmount,
                    'totalTQ' => $revenueTQAmount,
                    'totalFourthQ' => $revenueFourthQAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "cost-of-sales",
                    'name' => "Cost of Sales",
                    'account' => $costOfSaleAccounnt,
                    'totalCY' => $totalCogsCYAmount,
                    'totalFirstQ' => $totalCogsFirstQAmount,
                    'totalSQ' => $totalCogsSQAmount,
                    'totalTQ' => $totalCogsTQAmount,
                    'totalFourthQ' => $totalCogsFourthQAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Gross Profit",
                    'totalCY' => $grossProfitCY,
                    'totalFirstQ' => $grossProfitFirstQ,
                    'totalSQ' => $grossProfitSQ,
                    'totalTQ' => $grossProfitTQ,
                    'totalFourthQ' => $grossProfitFourthQ,
                ],
                [
                    'is_bold' => false,
                    'key' => "other-income",
                    'name' => "Other Income",
                    'account' => $otherIncome,
                    'totalCY' => $totalOtherIncomeCYAmount,
                    'totalFirstQ' => $totalOtherIncomeFirstQAmount,
                    'totalSQ' => $totalOtherIncomeSQAmount,
                    'totalTQ' => $totalOtherIncomeTQAmount,
                    'totalFourthQ' => $totalOtherIncomeFourthQAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "operating-expenses",
                    'name' => "Operating Expenses",
                    'account' => $operatingExpense,
                    'totalCY' => $totalOperatingExpenseCYAmount,
                    'totalFirstQ' => $totalOperatingExpenseFirstQAmount,
                    'totalSQ' => $totalOperatingExpenseSQAmount,
                    'totalTQ' => $totalOperatingExpenseTQAmount,
                    'totalFourthQ' => $totalOperatingExpenseFourthQAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Operating Profit",
                    'totalCY' => $operatingProfitCY,
                    'totalFirstQ' => $operatingProfitFirstQ,
                    'totalSQ' => $operatingProfitSQ,
                    'totalTQ' => $operatingProfitSQ,
                    'totalFourthQ' => $operatingProfitFourthQ,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Profit / (loss) before tax",
                    'totalCY' => $profitOrLossBeforeTaxCY,
                    'totalFirstQ' => $profitOrLossBeforeTaxFirstQ,
                    'totalSQ' => $profitOrLossBeforeTaxSQ,
                    'totalTQ' => $profitOrLossBeforeTaxTQ,
                    'totalFourthQ' => $profitOrLossBeforeTaxFourthQ,
                ],
                [
                    'is_bold' => true,
                    'key' => "income-tax-expense",
                    'name' => "Income Tax Expense",
                    'account' => $incomeTaxExpense,
                    'totalCY' => $totalIncomeTaxExpenseCYAmount,
                    'totalFirstQ' => $totalIncomeTaxExpenseFirstQAmount,
                    'totalSQ' => $totalIncomeTaxExpenseSQAmount,
                    'totalTQ' => $totalIncomeTaxExpenseTQAmount,
                    'totalFourthQ' => $totalIncomeTaxExpenseFourthQAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "",
                    'name' => "Profit / (loss) after tax",
                    'totalCY' => $profitOrLossAfterTaxCY,
                    'totalFirstQ' => $profitOrLossAfterTaxFirstQ,
                    'totalSQ' => $profitOrLossAfterTaxSQ,
                    'totalTQ' => $profitOrLossAfterTaxTQ,
                    'totalFourthQ' => $profitOrLossAfterTaxFourthQ,
                ]
            ];

            $data2 = [
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),

                // First Quarter
                'firstQStartDate' => Carbon::parse($request->start_date)->startOfQuarter()->format('d/M/Y'),
                'firstQEndDate' => Carbon::parse($request->start_date)->endOfQuarter()->format('d/M/Y'),

                // Second Quarter
                'sQStartDate' => Carbon::parse($request->start_date)->subQuarter()->startOfQuarter()->format('d/M/Y'),
                'sQEndDate' => Carbon::parse($request->start_date)->subQuarter()->endOfQuarter()->format('d/M/Y'),

                // Third Quarter
                'tQStartDate' => Carbon::parse($request->start_date)->subQuarter(2)->startOfQuarter()->format('d/M/Y'),
                'tQEndDate' => Carbon::parse($request->start_date)->subQuarter(2)->endOfQuarter()->format('d/M/Y'),

                // Fourth Quarter
                'fourthQStartDate' => Carbon::parse($request->start_date)->subQuarter(3)->startOfQuarter()->format('d/M/Y'),
                'fourthQEndDate' => Carbon::parse($request->start_date)->subQuarter(3)->endOfQuarter()->format('d/M/Y'),

                'today' => Carbon::now()->format('d/M/Y'),
                'custom' => $custom
            ];

            $finalData = [

                'data' => $data,

                'data2' => $data2,

            ];

            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new ProfitAndLossExportByQuarter($finalData), 'profitandlossbyquarter.xlsx');
                } else {
                    return Excel::download(new ProfitAndLossExportByQuarter($finalData), 'profitandlossbyquarter.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $finalData, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function profitAndLossGroupbyCategory(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            $custom = $request->custom;
            $currentDate = Carbon::now()->format('d/M/Y');


            if (!$custom) {
                /****
                 * 
                 * Total Sales For CY and PY
                 */

                $chartOfAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'sales')
                        ->orWhere('slug', 'cost-of-sales')
                        ->orWhere('slug', 'other-income')
                        ->orWhere('slug', 'occupancy-expenses')
                        ->orWhere('slug', 'selling-promotional-expense')
                        ->orWhere('slug', 'personnel-expenses')
                        ->orWhere('slug', 'administrative-expenses')
                        ->orWhere('slug', 'finance-cost')
                        ->orWhere('slug', 'income-tax-expense');
                })
                    ->with(['accountCategory', 'accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                            ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                    }])
                    ->get();

                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                $pYStartDate = $startDate->copy()->subYear();
                $pYEndDate = $endDate->copy()->subYear();


                $totalRevenueCYDebitAmount = 0;
                $totalRevenueCYCreditAmount = 0;
                $totalRevenuePYDebitAmount = 0;
                $totalRevenuePYCreditAmount = 0;
                $totalCOGSCYDebitAmount = 0;
                $totalCOGSCYCreditAmount = 0;
                $totalCOGSPYDebitAmount = 0;
                $totalCOGSPYCreditAmount = 0;
                $totalOtherIncomeCYDebitAmount = 0;
                $totalOtherIncomeCYCreditAmount = 0;
                $totalOtherIncomePYDebitAmount = 0;
                $totalOtherIncomePYCreditAmount = 0;
                $totalOccupancyExpensesCYDebitAmount = 0;
                $totalOccupancyExpensesCYCreditAmount = 0;
                $totalOccupancyExpensesPYDebitAmount = 0;
                $totalOccupancyExpensesPYCreditAmount = 0;
                $totalSellingPromotionalExpensesCYDebitAmount = 0;
                $totalSellingPromotionalExpensesCYCreditAmount = 0;
                $totalSellingPromotionalExpensesPYDebitAmount = 0;
                $totalSellingPromotionalExpensesPYCreditAmount = 0;
                $totalPersonnelExpensesCYDebitAmount = 0;
                $totalPersonnelExpensesCYCreditAmount = 0;
                $totalPersonnelExpensesPYDebitAmount = 0;
                $totalPersonnelExpensesPYCreditAmount = 0;
                $totalAdministrativeExpensesCYDebitAmount = 0;
                $totalAdministrativeExpensesCYCreditAmount = 0;
                $totalAdministrativeExpensesPYDebitAmount = 0;
                $totalAdministrativeExpensesPYCreditAmount = 0;
                $totalFinanceCostCYDebitAmount = 0;
                $totalFinanceCostCYCreditAmount = 0;
                $totalFinanceCostPYDebitAmount = 0;
                $totalFinanceCostPYCreditAmount = 0;
                $totalIncomeTaxExpensesCYDebitAmount = 0;
                $totalIncomeTaxExpensesCYCreditAmount = 0;
                $totalIncomeTaxExpensesPYDebitAmount = 0;
                $totalIncomeTaxExpensesPYCreditAmount = 0;
                $totalOperatingExpensesCYDebitAmount = 0;
                $totalOperatingExpensesCYCreditAmount = 0;
                $totalOperatingExpensesPYDebitAmount = 0;
                $totalOperatingExpensesPYCreditAmount = 0;

                foreach ($chartOfAccounts as $account) {
                    foreach ($account->accountEntries as $entry) {
                        $entryDate = Carbon::parse($entry->date);

                        if ($account->subCategory->slug == 'sales') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalRevenueCYDebitAmount += $entry->debit_amount;
                                $totalRevenueCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalRevenuePYDebitAmount += $entry->debit_amount;
                                $totalRevenuePYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'cost-of-sales') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalCOGSCYDebitAmount += $entry->debit_amount;
                                $totalCOGSCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalCOGSPYDebitAmount += $entry->debit_amount;
                                $totalCOGSPYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'other-income') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOtherIncomeCYDebitAmount += $entry->debit_amount;
                                $totalOtherIncomeCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalOtherIncomePYDebitAmount += $entry->debit_amount;
                                $totalOtherIncomePYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'occupancy-expenses') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOccupancyExpensesCYDebitAmount += $entry->debit_amount;
                                $totalOccupancyExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalOccupancyExpensesPYDebitAmount += $entry->debit_amount;
                                $totalOccupancyExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'selling-promotional-expense') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalSellingPromotionalExpensesCYDebitAmount += $entry->debit_amount;
                                $totalSellingPromotionalExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalSellingPromotionalExpensesPYDebitAmount += $entry->debit_amount;
                                $totalSellingPromotionalExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'personnel-expenses') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalPersonnelExpensesCYDebitAmount += $entry->debit_amount;
                                $totalPersonnelExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalPersonnelExpensesPYDebitAmount += $entry->debit_amount;
                                $totalPersonnelExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'administrative-expenses') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalAdministrativeExpensesCYDebitAmount += $entry->debit_amount;
                                $totalAdministrativeExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalAdministrativeExpensesPYDebitAmount += $entry->debit_amount;
                                $totalAdministrativeExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'operating-expenses') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalOperatingExpensesCYDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalOperatingExpensesPYDebitAmount += $entry->debit_amount;
                                $totalOperatingExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'finance-cost') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalFinanceCostCYDebitAmount += $entry->debit_amount;
                                $totalFinanceCostCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalFinanceCostPYDebitAmount += $entry->debit_amount;
                                $totalFinanceCostPYCreditAmount += $entry->credit_amount;
                            }
                        } elseif ($account->subCategory->slug == 'income-tax-expense') {
                            if ($entryDate->between($startDate, $endDate)) {
                                // Current Year Totals
                                $totalIncomeTaxExpensesCYDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesCYCreditAmount += $entry->credit_amount;
                            } elseif ($entryDate->between($pYStartDate, $pYEndDate)) {
                                // Previous Year Totals
                                $totalIncomeTaxExpensesPYDebitAmount += $entry->debit_amount;
                                $totalIncomeTaxExpensesPYCreditAmount += $entry->credit_amount;
                            }
                        }
                    }
                }


                /**
                 * Revenue
                 */
                $overallRevenueAccountType = "asset";
                list($entryTypeCY, $closingRevenueDebitCY, $closingRevenueCreditCY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenueCYDebitAmount, $totalRevenueCYCreditAmount);
                list($entryTypePY, $closingRevenueDebitPY, $closingRevenueCreditPY) = $this->determineCreditOrDebitAccountType($overallRevenueAccountType, $totalRevenuePYDebitAmount, $totalRevenuePYCreditAmount);
                $revenueCYAmount = max($closingRevenueDebitCY, $closingRevenueCreditCY);
                $revenuePYAmount = max($closingRevenueDebitPY, $closingRevenueCreditPY);


                /**
                 * COGS
                 */
                $overallCOGSAccountType = "expense";
                list($entryTypeCY, $closingCOGSDebitCY, $closingCOGSCreditCY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSCYDebitAmount, $totalCOGSCYCreditAmount);
                list($entryTypePY, $closingCOGSDebitPY, $closingCOGSCreditPY) = $this->determineCreditOrDebitAccountType($overallCOGSAccountType, $totalCOGSPYDebitAmount, $totalCOGSPYCreditAmount);
                $cogsCYAmount = max($closingCOGSDebitCY, $closingCOGSCreditCY);
                $cogsPYAmount = max($closingCOGSDebitPY, $closingCOGSCreditPY);

                $grossProfitCY = $revenueCYAmount - $cogsCYAmount;
                $grossProfitPY = $revenuePYAmount - $cogsPYAmount;

                /**
                 * Other Income
                 */
                $overallOtherIncomeAccountType = "revenue";
                list($entryTypeCY, $closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomeCYDebitAmount, $totalOtherIncomeCYCreditAmount);
                list($entryTypePY, $closingOtherIncomeDebitPY, $closingOtherIncomeCreditPY) = $this->determineCreditOrDebitAccountType($overallOtherIncomeAccountType, $totalOtherIncomePYDebitAmount, $totalOtherIncomePYCreditAmount);
                $otherIncomeCYAmount = max($closingOtherIncomeDebitCY, $closingOtherIncomeCreditCY);
                $otherIncomePYAmount = max($closingOtherIncomeDebitPY, $closingOtherIncomeCreditPY);


                /**
                 * Occupancy Expenses
                 */
                $overallOccupancyExpensesAccountType = "expense";
                list($entryTypeCY, $closingOccupancyExpensesDebitCY, $closingOccupancyExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallOccupancyExpensesAccountType, $totalOccupancyExpensesCYDebitAmount, $totalOccupancyExpensesCYCreditAmount);
                list($entryTypePY, $closingOccupancyExpensesDebitPY, $closingOccupancyExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallOccupancyExpensesAccountType, $totalOccupancyExpensesPYDebitAmount, $totalOccupancyExpensesPYCreditAmount);
                $occupancyExpensesCYAmount = max($closingOccupancyExpensesDebitCY, $closingOccupancyExpensesCreditCY);
                $occupancyExpensesPYAmount = max($closingOccupancyExpensesDebitPY, $closingOccupancyExpensesCreditPY);


                /**
                 * Selling Expenses
                 */
                $overallSellingExpensesAccountType = "expense";
                list($entryTypeCY, $closingSellingExpensesDebitCY, $closingSellingExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallSellingExpensesAccountType, $totalSellingPromotionalExpensesCYDebitAmount, $totalSellingPromotionalExpensesCYCreditAmount);
                list($entryTypePY, $closingSellingExpensesDebitPY, $closingSellingExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallSellingExpensesAccountType, $totalSellingPromotionalExpensesPYDebitAmount, $totalSellingPromotionalExpensesPYCreditAmount);
                $sellingExpensesCYAmount = max($closingSellingExpensesDebitCY, $closingSellingExpensesCreditCY);
                $sellingExpensesPYAmount = max($closingSellingExpensesDebitPY, $closingSellingExpensesCreditPY);


                /**
                 * Personnel Expenses
                 */
                $overallPersonnelExpensesAccountType = "expense";
                list($entryTypeCY, $closingPersonnelExpensesDebitCY, $closingPersonnelExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallPersonnelExpensesAccountType, $totalPersonnelExpensesCYDebitAmount, $totalPersonnelExpensesCYCreditAmount);
                list($entryTypePY, $closingPersonnelExpensesDebitPY, $closingPersonnelExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallPersonnelExpensesAccountType, $totalPersonnelExpensesPYDebitAmount, $totalPersonnelExpensesPYCreditAmount);
                $personnelExpensesCYAmount = max($closingPersonnelExpensesDebitCY, $closingPersonnelExpensesCreditCY);
                $personnelExpensesPYAmount = max($closingPersonnelExpensesDebitPY, $closingPersonnelExpensesCreditPY);


                /**
                 * Administrative Expenses
                 */
                $overallAdministrativeExpensesAccountType = "expense";
                list($entryTypeCY, $closingAdministrativeExpensesDebitCY, $closingAdministrativeExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallAdministrativeExpensesAccountType, $totalAdministrativeExpensesCYDebitAmount, $totalAdministrativeExpensesCYCreditAmount);
                list($entryTypePY, $closingAdministrativeExpensesDebitPY, $closingAdministrativeExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallAdministrativeExpensesAccountType, $totalAdministrativeExpensesPYDebitAmount, $totalAdministrativeExpensesPYCreditAmount);
                $administrativeExpensesCYAmount = max($closingAdministrativeExpensesDebitCY, $closingAdministrativeExpensesCreditCY);
                $administrativeExpensesPYAmount = max($closingAdministrativeExpensesDebitPY, $closingAdministrativeExpensesCreditPY);


                /**
                 * Operating Expenses
                 */
                $overallOperatingExpensesAccountType = "expense";
                list($entryTypeCY, $closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesCYDebitAmount, $totalOperatingExpensesCYCreditAmount);
                list($entryTypePY, $closingOperatingExpensesDebitPY, $closingOperatingExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallOperatingExpensesAccountType, $totalOperatingExpensesPYDebitAmount, $totalOperatingExpensesPYCreditAmount);
                $operatingExpensesCYAmount = max($closingOperatingExpensesDebitCY, $closingOperatingExpensesCreditCY);
                $operatingExpensesPYAmount = max($closingOperatingExpensesDebitPY, $closingOperatingExpensesCreditPY);


                $operatingProfitCY = $grossProfitCY - ($occupancyExpensesCYAmount + $occupancyExpensesCYAmount + $sellingExpensesCYAmount + $personnelExpensesCYAmount + $administrativeExpensesCYAmount);
                $operatingProfitPY = $grossProfitPY - ($occupancyExpensesPYAmount + $occupancyExpensesPYAmount + $sellingExpensesPYAmount + $personnelExpensesPYAmount + $administrativeExpensesPYAmount);


                /**
                 * Finance Cost
                 */
                $overallFinanceCostAccountType = "expense";
                list($entryTypeCY, $closingFinanceCostDebitCY, $closingFinanceCostCreditCY) = $this->determineCreditOrDebitAccountType($overallFinanceCostAccountType, $totalFinanceCostCYDebitAmount, $totalFinanceCostCYCreditAmount);
                list($entryTypePY, $closingFinanceCostDebitPY, $closingFinanceCostCreditPY) = $this->determineCreditOrDebitAccountType($overallFinanceCostAccountType, $totalFinanceCostPYDebitAmount, $totalFinanceCostPYCreditAmount);
                $financeCostCYAmount = max($closingFinanceCostDebitCY, $closingFinanceCostCreditCY);
                $financeCostPYAmount = max($closingFinanceCostDebitPY, $closingFinanceCostCreditPY);


                $profitOrLossBeforeTaxCY = $operatingProfitCY - $financeCostCYAmount;
                $profitOrLossBeforeTaxPY = $operatingProfitPY - $financeCostPYAmount;


                /**
                 * Income Tax Expense
                 */
                $overallIncomeTaxExpensesAccountType = "expense";
                list($entryTypeCY, $closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesCYDebitAmount, $totalIncomeTaxExpensesCYCreditAmount);
                list($entryTypePY, $closingIncomeTaxExpensesDebitPY, $closingIncomeTaxExpensesCreditPY) = $this->determineCreditOrDebitAccountType($overallIncomeTaxExpensesAccountType, $totalIncomeTaxExpensesPYDebitAmount, $totalIncomeTaxExpensesPYCreditAmount);
                $incomeTaxExpensesCYAmount = max($closingIncomeTaxExpensesDebitCY, $closingIncomeTaxExpensesCreditCY);
                $incomeTaxExpensesPYAmount = max($closingIncomeTaxExpensesDebitPY, $closingIncomeTaxExpensesCreditPY);


                $profitOrLossAfterTaxCY = $profitOrLossBeforeTaxCY - $incomeTaxExpensesCYAmount;
                $profitOrLossAfterTaxPY = $profitOrLossBeforeTaxPY - $incomeTaxExpensesPYAmount;

                $otherComprehensiveIncomeCY = 0.00;
                $otherComprehensiveIncomePY = 0.00;

                $totalComprehensiveIncomeCY = $profitOrLossAfterTaxCY + $otherComprehensiveIncomeCY;
                $totalComprehensiveIncomePY = $profitOrLossAfterTaxPY + $otherComprehensiveIncomePY;
            }


            $data = [
                [
                    'is_bold' => false,
                    'key' => "sales",
                    'name' => "Revenue",
                    'totalCY' => $revenueCYAmount,
                    'totalPY' => $revenuePYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "cost-of-sales",
                    'name' => "Cost of Sales",
                    'totalCY' => $cogsCYAmount,
                    'totalPY' => $cogsPYAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Gross Profit",
                    'totalCY' => $grossProfitCY,
                    'totalPY' => $grossProfitPY,
                ],
                [
                    'is_bold' => false,
                    'key' => "other-income",
                    'name' => "Other Income",
                    'totalCY' => $otherIncomeCYAmount,
                    'totalPY' => $otherIncomePYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "occupancy-expenses",
                    'name' => "Occupancy Expenses",
                    'totalCY' => $occupancyExpensesCYAmount,
                    'totalPY' => $occupancyExpensesPYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "selling-promotional-expense",
                    'name' => "Selling & Promotional Expense",
                    'totalCY' => $sellingExpensesCYAmount,
                    'totalPY' => $sellingExpensesPYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "personnel-expense",
                    'name' => "Personnel Expense",
                    'totalCY' => $personnelExpensesCYAmount,
                    'totalPY' => $personnelExpensesPYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "administrative-expenses",
                    'name' => "Administrative Expense",
                    'totalCY' => $administrativeExpensesCYAmount,
                    'totalPY' => $administrativeExpensesPYAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Operating Profit",
                    'totalCY' => $operatingProfitCY,
                    'totalPY' => $operatingProfitPY,
                ],
                [
                    'is_bold' => false,
                    'key' => "finance-cost",
                    'name' => "Finance Cost",
                    'totalCY' => $financeCostCYAmount,
                    'totalPY' => $financeCostPYAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Net Finance Cost",
                    'totalCY' => $financeCostCYAmount,
                    'totalPY' => $financeCostPYAmount,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Profit / (loss) before tax",
                    'totalCY' => $profitOrLossBeforeTaxCY,
                    'totalPY' => $profitOrLossBeforeTaxPY,
                ],
                [
                    'is_bold' => true,
                    'key' => "income-tax-expense",
                    'name' => "Income Tax Expense",
                    'totalCY' => $incomeTaxExpensesCYAmount,
                    'totalPY' => $incomeTaxExpensesPYAmount,
                ],
                [
                    'is_bold' => false,
                    'key' => "",
                    'name' => "Profit / (loss) after tax",
                    'totalCY' => $profitOrLossAfterTaxCY,
                    'totalPY' => $profitOrLossAfterTaxPY,
                ],
                [
                    'key' => "",
                    'name' => "Other Comprehensive Income",
                    'totalCY' => $otherComprehensiveIncomeCY,
                    'totalPY' => $otherComprehensiveIncomePY,
                ],
                [
                    'is_bold' => true,
                    'key' => "",
                    'name' => "Total Comprehensive Income",
                    'totalCY' => $totalComprehensiveIncomeCY,
                    'totalPY' => $totalComprehensiveIncomePY,
                ]
            ];

            $data2 = [
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'startDatePY' => Carbon::parse($request->start_date)->subYear()->format('d/M/Y'),
                'endDatePY' => Carbon::parse($request->end_date)->subYear()->format('d/M/Y'),
                'today' => Carbon::now()->format('d/M/Y'),
                'custom' => $custom
            ];

            $finalData = [

                'data' => $data,

                'data2' => $data2,

            ];

            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.pandl', ['data' => $data]);
                    $filename = 'pandl.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new ProfitAndLossReportExport($data), 'pandl.xlsx');
                } else {
                    return Excel::download(new ProfitAndLossReportExport($data), 'pandl.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $finalData, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function profitAndLossGroupCategoryBreakdown(Request $request)
    {
        try {
            $export = $request->export; //pdf, excel
            $custom = $request->custom;
            $key = $request->key;
            $currentDate = Carbon::now()->format('d/M/Y');

            $chartOfAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) use ($key) {
                $query->where('slug', $key);
            })
                ->with(['accountCategory.accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                }])
                ->get();

            $startDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);
            $pYStartDate = $startDate->copy()->subYear();
            $pYEndDate = $endDate->copy()->subYear();

            $profitOrLoss = [];
            $cyDebitBalance = 0;
            $cyCreditBalance = 0;
            $pyDebitBalance = 0;
            $pyCreditBalance = 0;
            $totalSumCY = 0;
            $totalSumPY = 0;

            if (!is_null($chartOfAccounts)) {
                foreach ($chartOfAccounts as $account) {
                    $cyDebitBalance = $account->accountEntries
                        ->whereBetween('date', [$startDate, $endDate])
                        ->sum('debit_amount');

                    $cyCreditBalance = $account->accountEntries
                        ->whereBetween('date', [$startDate, $endDate])
                        ->sum('credit_amount');

                    $pyDebitBalance = $account->accountEntries
                        ->whereBetween('date', [$pYStartDate, $pYEndDate])
                        ->sum('debit_amount');

                    $pyCreditBalance = $account->accountEntries
                        ->whereBetween('date', [$pYStartDate, $pYEndDate])
                        ->sum('credit_amount');


                    [
                        $entryType, $cyDebit, $cyCredit
                    ] = $this->determineCreditOrDebitAccount($account, $cyDebitBalance, $cyCreditBalance);
                    [
                        $entryType, $pyDebit, $pyCredit
                    ] = $this->determineCreditOrDebitAccount($account, $pyDebitBalance, $pyCreditBalance);

                    $accountCYAmount = max($cyDebit, $cyCredit);
                    $accountPYAmount = max($pyDebit, $pyCredit);

                    $account->accountCYAmount = $accountCYAmount; // Set this to the calculated CY amount for this account
                    $account->accountPYAmount = $accountPYAmount;

                    // Update the totals
                    $totalSumCY += $accountCYAmount;
                    $totalSumPY += $accountPYAmount;

                    $accountData = [
                        'id' => $account->id,
                        'name' => $account->name,
                        'cy' => $accountCYAmount,
                        'py' => $accountPYAmount,
                        // 'entryType' => $entryType,
                    ];

                    $profitOrLoss[] = $accountData;
                }
            }

            $response = [
                'profitOrLoss' => $profitOrLoss,
                'totalSumCY' => $totalSumCY,
                'totalSumPY' => $totalSumPY,
            ];

            $data2 = [
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'startDatePY' => Carbon::parse($request->start_date)->subYear()->format('d/M/Y'),
                'endDatePY' => Carbon::parse($request->end_date)->subYear()->format('d/M/Y'),
                'today' => Carbon::now()->format('d/M/Y'),
                'custom' => $custom
            ];

            $finalData = [

                'data' => $response,

                'data2' => $data2,

            ];

            return JsonResponser::send(false, 'Record(s) retrieved successfully', $finalData, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    private function determineCreditOrDebitAccountType($accountType, $closingDebit, $closingCredit)
    {
        $typeMapping = [
            "expense" => "debit",
            "asset" => "debit",
            "liability" => "credit",
            "equity" => "credit",
            "income" => "credit", //or revenue
        ];

        if (isset($typeMapping[$accountType])) {
            $entryType = $typeMapping[$accountType];
            if ($entryType === "debit") {
                // If entry type is debit
                if ($closingDebit > $closingCredit) {
                    $closingDebit -= $closingCredit;
                    $closingCredit = 0.00;
                } elseif ($closingCredit > $closingDebit) {
                    $closingCredit -= $closingDebit;
                    $closingDebit = 0.00;
                }
            } else {
                // If entry type is credit
                if (
                    $closingCredit > $closingDebit
                ) {
                    $closingCredit -= $closingDebit;
                    $closingDebit = 0.00;
                } elseif ($closingDebit > $closingCredit) {
                    $closingDebit -= $closingCredit;
                    $closingCredit = 0.00;
                }
            }
        } else {
            $entryType = "unknown";
            $closingCredit = 0.00;
            $closingDebit = 0.00;
        }

        return [$entryType, $closingDebit, $closingCredit];
    }


    public function trialBalance(Request $request)
    {
        $export = $request->export; //pdf, excel
        $custom = $request->start_date === null ? true : false; //i.e if only end date is sent
        $currentDate = Carbon::now()->format('d/M/Y');
        $searchParam = $request->search_param;


        try {
            //if start date and end date is sent
            if (!$custom) {
                $chartOfAccounts = FinChartOfAccount::with(['accountCategory.accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                }])
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->orderBy("account_category_id")
                    ->orderBy("name")
                    ->paginate(10);

                $trialBalance = [];
                $totalOpeningCreditAmount = 0;
                $totalOpeningDebitAmount = 0;

                $totalClosingCreditAmount = 0;
                $totalClosingDebitAmount = 0;

                if (!is_null($chartOfAccounts)) {
                    foreach ($chartOfAccounts as $account) {

                        $originalAccount = clone $account;

                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $openingCreditBalance = $account->accountEntries
                            ->where('date', '<', $request->start_date)
                            ->sum('credit_amount');

                        $openingDebitBalance = $account->accountEntries
                            ->where('date', '<', $request->start_date)
                            ->sum('debit_amount');

                        //Determine Opening Debit or Credit Leg
                        [$entryType, $openingDebit, $openingCredit] = $this->determineCreditOrDebitAccount($account, $openingDebitBalance, $openingCreditBalance);



                        $closingCreditBalance = $openingCreditBalance + $originalAccount->accountEntries
                            ->where('date', '>', $request->start_date)
                            ->where('date', '<=', $request->end_date)
                            ->sum('credit_amount');


                        $closingDebitBalance = $openingDebitBalance + $originalAccount->accountEntries
                            ->where('date', '>', $request->start_date)
                            ->where('date', '<=', $request->end_date)
                            ->sum('debit_amount');


                        // $creditMovement = $closingCreditBalance - $openingCreditBalance;
                        // $debitMovement = $closingDebitBalance - $openingDebitBalance;

                        //Determine Closing Debit or Credit Leg
                        [$entryType, $closingDebit, $closingCredit] = $this->determineCreditOrDebitAccount($account, $closingDebitBalance, $closingCreditBalance);

                        $creditMovement = $closingCredit - $openingCredit;
                        $debitMovement = $closingDebit - $openingDebit;


                        $accountData = [
                            'id' => $account->id,
                            'reference_code' => $account->reference_code,
                            'name' => $account->name,
                            'description' => $account->description,
                            'category' => $account->accountCategory->name,
                            'type' => $account->accountCategory->accountType->name,
                            'subcategory' => $account->subCategory->name,

                            'openingCreditBalance' => $openingCredit, //$openingCreditBalance,
                            'openingDebitBalance' => $openingDebit, //$openingDebitBalance,

                            'creditMovement' => $creditMovement,
                            'debitMovement' => $debitMovement,

                            'closingCreditBalance' => $closingCredit, // $closingCreditBalance,
                            'closingDebitBalance' => $closingDebit, //$closingDebitBalance,
                        ];

                        $trialBalance[] = $accountData;

                        $totalOpeningCreditAmount += $openingCreditBalance;
                        $totalOpeningDebitAmount += $openingDebitBalance;

                        $totalClosingCreditAmount += $closingCreditBalance;
                        $totalClosingDebitAmount += $closingDebitBalance;
                    }
                }
            } else {
                $chartOfAccounts = FinChartOfAccount::with(['accountCategory.accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $endDate = Carbon::parse($request->end_date);

                    $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                }])
                    ->when(
                        $searchParam,
                        function ($query) use ($searchParam) {
                            return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                        }
                    )
                    ->orderBy("account_category_id")
                    ->orderBy("name")
                    ->paginate(10);

                $trialBalance = [];
                $totalOpeningCreditAmount = 0;
                $totalOpeningDebitAmount = 0;

                $totalClosingCreditAmount = 0;
                $totalClosingDebitAmount = 0;

                if (!is_null($chartOfAccounts)) {
                    foreach ($chartOfAccounts as $account) {
                        $originalAccount = clone $account;

                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);


                        $openingCreditBalance = 0;

                        $openingDebitBalance = 0;


                        $closingCreditBalance = $openingCreditBalance + $originalAccount->accountEntries
                            ->where('date', '<=', $endDate)
                            ->sum('credit_amount');


                        $closingDebitBalance = $openingDebitBalance + $originalAccount->accountEntries
                            ->where('date', '<=', $endDate)
                            ->sum('debit_amount');

                        $creditMovement = $closingCreditBalance;
                        $debitMovement = $closingDebitBalance;

                        //Determine Debit or Credit Leg
                        [
                            $entryType, $closingDebit, $closingCredit
                        ] = $this->determineCreditOrDebitAccount($account, $closingDebitBalance, $closingCreditBalance);


                        $accountData = [
                            'id' => $account->id,
                            'reference_code' => $account->reference_code,
                            'name' => $account->name,
                            'description' => $account->description,
                            'category' => $account->accountCategory->name,
                            'type' => $account->accountCategory->accountType->name,
                            'subcategory' => $account->subCategory->name,

                            'openingCreditBalance' => $openingCreditBalance,
                            'openingDebitBalance' => $openingDebitBalance,

                            'creditMovement' => $creditMovement,
                            'debitMovement' => $debitMovement,


                            'closingCreditBalance' => $closingCredit, // $closingCreditBalance,
                            'closingDebitBalance' => $closingDebit, //$closingDebitBalance,
                        ];

                        $trialBalance[] = $accountData;

                        $totalOpeningCreditAmount += $openingCreditBalance;
                        $totalOpeningDebitAmount += $openingDebitBalance;

                        $totalClosingCreditAmount += $closingCreditBalance;
                        $totalClosingDebitAmount += $closingDebitBalance;
                    }
                }
            }

            $response = [
                'custom' => $custom,
                'trialBalance' => $trialBalance,

                'totalOpeningCreditAmount' => $totalOpeningCreditAmount,
                'totalOpeningDebitAmount' => $totalOpeningDebitAmount,
                'totalClosingCreditAmount' => $totalClosingCreditAmount,
                'totalClosingDebitAmount' => $totalClosingDebitAmount,
                'start_date' => $custom ? null : Carbon::parse($request->start_date)->format('d/M/Y'),
                'end_date' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'currentDate' => $currentDate,
            ];

            if ($export === "pdf") {
                $pdf = Pdf::loadView('reports.trialbalance', ['data' => $response]);
                $filename = 'trialbalance.pdf';
                return $pdf->download($filename);
            } elseif ($export === "excel") {
                return Excel::download(new TrialBalanceExport($response), 'trialbalance.xlsx');
            }

            return JsonResponser::send(false, 'Trial balance retrieved successfully', $response, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function generalLedger(Request $request)
    {
        $export = $request->export; //pdf, excel
        $custom = $request->start_date === null ? true : false; //i.e if only end date is sent
        $currentDate = Carbon::now()->format('d/M/Y');
        $searchParam = $request->search_param;


        try {
            //if start date and end date is sent
            if (!$custom) {
                $chartOfAccounts = FinChartOfAccount::with(['accountCategory.accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                }])
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->orderBy("account_category_id")
                    ->orderBy("name")
                    ->paginate(10);

                $generalLedger = [];
                $totalOpeningCreditAmount = 0;
                $totalOpeningDebitAmount = 0;

                $totalClosingCreditAmount = 0;
                $totalClosingDebitAmount = 0;
                $totalBalance = 0;

                if (!is_null($chartOfAccounts)) {
                    foreach ($chartOfAccounts as $account) {

                        $originalAccount = clone $account;

                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $openingCreditBalance = $account->accountEntries
                            ->where('date', '<', $request->start_date)
                            ->sum('credit_amount');

                        $openingDebitBalance = $account->accountEntries
                            ->where('date', '<', $request->start_date)
                            ->sum('debit_amount');

                        //Determine Opening Debit or Credit Leg
                        [$entryType, $openingDebit, $openingCredit] = $this->determineCreditOrDebitAccount($account, $openingDebitBalance, $openingCreditBalance);



                        $closingCreditBalance = $openingCreditBalance + $originalAccount->accountEntries
                            ->where('date', '>', $request->start_date)
                            ->where('date', '<=', $request->end_date)
                            ->sum('credit_amount');


                        $closingDebitBalance = $openingDebitBalance + $originalAccount->accountEntries
                            ->where('date', '>', $request->start_date)
                            ->where('date', '<=', $request->end_date)
                            ->sum('debit_amount');


                        // $creditMovement = $closingCreditBalance - $openingCreditBalance;
                        // $debitMovement = $closingDebitBalance - $openingDebitBalance;

                        //Determine Closing Debit or Credit Leg
                        [$entryType, $closingDebit, $closingCredit] = $this->determineCreditOrDebitAccount($account, $closingDebitBalance, $closingCreditBalance);

                        $creditMovement = $closingCredit - $openingCredit;
                        $debitMovement = $closingDebit - $openingDebit;


                        $accountData = [
                            'id' => $account->id,
                            'reference_code' => $account->reference_code,
                            'name' => $account->name,
                            'description' => $account->description,
                            'date' => Carbon::parse($account->balance_date)->format('F j, Y'),
                            'category' => $account->accountCategory->name,
                            'type' => $account->accountCategory->accountType->name,
                            'subcategory' => $account->subCategory->name,

                            'openingCreditBalance' => $openingCredit, //$openingCreditBalance,
                            'openingDebitBalance' => $openingDebit, //$openingDebitBalance,

                            'creditMovement' => $creditMovement,
                            'debitMovement' => $debitMovement,

                            'closingCreditBalance' => $closingCredit, // $closingCreditBalance,
                            'closingDebitBalance' => $closingDebit, //$closingDebitBalance,

                            'totalBalance' => $openingCreditBalance + $closingCreditBalance, //$totalBalance,
                        ];

                        $generalLedger[] = $accountData;

                        $totalOpeningCreditAmount += $openingCreditBalance;
                        $totalOpeningDebitAmount += $openingDebitBalance;

                        $totalClosingCreditAmount += $closingCreditBalance;
                        $totalClosingDebitAmount += $closingDebitBalance;
                    }
                }
            } else {
                $chartOfAccounts = FinChartOfAccount::with(['accountCategory.accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $endDate = Carbon::parse($request->end_date);

                    $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                }])
                    ->when(
                        $searchParam,
                        function ($query) use ($searchParam) {
                            return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                        }
                    )
                    ->orderBy("account_category_id")
                    ->orderBy("name")
                    ->paginate(10);

                $generalLedger = [];
                $totalOpeningCreditAmount = 0;
                $totalOpeningDebitAmount = 0;

                $totalClosingCreditAmount = 0;
                $totalClosingDebitAmount = 0;
                $totalBalance = 0;

                if (!is_null($chartOfAccounts)) {
                    foreach ($chartOfAccounts as $account) {
                        $originalAccount = clone $account;

                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);


                        $openingCreditBalance = 0;

                        $openingDebitBalance = 0;


                        $closingCreditBalance = $openingCreditBalance + $originalAccount->accountEntries
                            ->where('date', '<=', $endDate)
                            ->sum('credit_amount');


                        $closingDebitBalance = $openingDebitBalance + $originalAccount->accountEntries
                            ->where('date', '<=', $endDate)
                            ->sum('debit_amount');

                        $creditMovement = $closingCreditBalance;
                        $debitMovement = $closingDebitBalance;

                        //Determine Debit or Credit Leg
                        [
                            $entryType, $closingDebit, $closingCredit
                        ] = $this->determineCreditOrDebitAccount($account, $closingDebitBalance, $closingCreditBalance);

                        $accountData = [
                            'id' => $account->id,
                            'reference_code' => $account->reference_code,
                            'name' => $account->name,
                            'description' => $account->description,
                            'date' => Carbon::parse($account->balance_date)->format('F j, Y'),
                            'category' => $account->accountCategory->name,
                            'type' => $account->accountCategory->accountType->name,
                            'subcategory' => $account->subCategory->name,

                            'openingCreditBalance' => $openingCreditBalance,
                            'openingDebitBalance' => $openingDebitBalance,

                            'creditMovement' => $creditMovement,
                            'debitMovement' => $debitMovement,


                            'closingCreditBalance' => $closingCredit, // $closingCreditBalance,
                            'closingDebitBalance' => $closingDebit, //$closingDebitBalance,

                            'totalBalance' => $openingCreditBalance + $closingCreditBalance, //$totalBalance,
                        ];

                        $generalLedger[] = $accountData;

                        $totalOpeningCreditAmount += $openingCreditBalance;
                        $totalOpeningDebitAmount += $openingDebitBalance;

                        $totalClosingCreditAmount += $closingCreditBalance;
                        $totalClosingDebitAmount += $closingDebitBalance;
                        $totalBalance += $totalClosingCreditAmount + $totalClosingDebitAmount;
                    }
                }
            }

            $response = [
                'custom' => $custom,
                'generalLedger' => $generalLedger,

                'totalOpeningCreditAmount' => $totalOpeningCreditAmount,
                'totalOpeningDebitAmount' => $totalOpeningDebitAmount,
                'totalClosingCreditAmount' => $totalClosingCreditAmount,
                'totalClosingDebitAmount' => $totalClosingDebitAmount,
                'start_date' => $custom ? null : Carbon::parse($request->start_date)->format('d/M/Y'),
                'end_date' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'currentDate' => $currentDate,
            ];

            if ($export === "pdf") {
                $pdf = Pdf::loadView('reports.trialbalance', ['data' => $response]);
                $filename = 'trialbalance.pdf';
                return $pdf->download($filename);
            } elseif ($export === "excel") {
                return Excel::download(new GeneralLedgerExport($response), 'generalledger.xlsx');
            }

            return JsonResponser::send(false, 'Trial balance retrieved successfully', $response, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function getTrialBalanceMajorRunAtDate(Request $request)
    {
        $export = $request->export; //pdf, excel
        $custom = $request->start_date === null ? true : false; //i.e if only end date is sent
        $currentDate = Carbon::now()->format('d/M/Y');
        $searchParam = $request->search_param;


        try {
            //if start date and end date is sent
            if (!$custom) {
                $chartOfAccounts = FinChartOfAccount::with(['accountCategory.accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                }])
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->orderBy("account_category_id")
                    ->orderBy("name")
                    ->get();

                $trialBalance = [];
                $totalOpeningCreditAmount = 0;
                $totalOpeningDebitAmount = 0;

                $totalClosingCreditAmount = 0;
                $totalClosingDebitAmount = 0;

                if (!is_null($chartOfAccounts)) {
                    foreach ($chartOfAccounts as $account) {

                        $originalAccount = clone $account;

                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $openingCreditBalance = $account->accountEntries
                            ->where('date', '<', $request->start_date)
                            ->sum('credit_amount');

                        $openingDebitBalance = $account->accountEntries
                            ->where('date', '<', $request->start_date)
                            ->sum('debit_amount');

                        //Determine Opening Debit or Credit Leg
                        [$entryType, $openingDebit, $openingCredit] = $this->determineCreditOrDebitAccount($account, $openingDebitBalance, $openingCreditBalance);



                        $closingCreditBalance = $openingCreditBalance + $originalAccount->accountEntries
                            ->where('date', '>', $request->start_date)
                            ->where('date', '<=', $request->end_date)
                            ->sum('credit_amount');


                        $closingDebitBalance = $openingDebitBalance + $originalAccount->accountEntries
                            ->where('date', '>', $request->start_date)
                            ->where('date', '<=', $request->end_date)
                            ->sum('debit_amount');


                        // $creditMovement = $closingCreditBalance - $openingCreditBalance;
                        // $debitMovement = $closingDebitBalance - $openingDebitBalance;

                        //Determine Closing Debit or Credit Leg
                        [$entryType, $closingDebit, $closingCredit] = $this->determineCreditOrDebitAccount($account, $closingDebitBalance, $closingCreditBalance);

                        $creditMovement = $closingCredit - $openingCredit;
                        $debitMovement = $closingDebit - $openingDebit;


                        $accountData = [
                            'id' => $account->id,
                            'name' => $account->name,
                            'category' => $account->accountCategory->name,
                            'type' => $account->accountCategory->accountType->name,
                            'subcategory' => $account->subCategory->name,

                            'openingCreditBalance' => $openingCredit, //$openingCreditBalance,
                            'openingDebitBalance' => $openingDebit, //$openingDebitBalance,

                            'creditMovement' => $creditMovement,
                            'debitMovement' => $debitMovement,

                            'closingCreditBalance' => $closingCredit, // $closingCreditBalance,
                            'closingDebitBalance' => $closingDebit, //$closingDebitBalance,
                        ];

                        $trialBalance[] = $accountData;

                        $totalOpeningCreditAmount += $openingCreditBalance;
                        $totalOpeningDebitAmount += $openingDebitBalance;

                        $totalClosingCreditAmount += $closingCreditBalance;
                        $totalClosingDebitAmount += $closingDebitBalance;
                    }
                }
            } else {
                $chartOfAccounts = FinChartOfAccount::with(['accountCategory.accountType', 'subCategory', 'accountEntries' => function ($query) use ($request) {
                    $endDate = Carbon::parse($request->end_date);

                    $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                }])
                    ->when(
                        $searchParam,
                        function ($query) use ($searchParam) {
                            return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                        }
                    )
                    ->orderBy("account_category_id")
                    ->orderBy("name")
                    ->get();

                $trialBalance = [];
                $totalOpeningCreditAmount = 0;
                $totalOpeningDebitAmount = 0;

                $totalClosingCreditAmount = 0;
                $totalClosingDebitAmount = 0;

                if (!is_null($chartOfAccounts)) {
                    foreach ($chartOfAccounts as $account) {
                        $originalAccount = clone $account;

                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);


                        $openingCreditBalance = 0;

                        $openingDebitBalance = 0;


                        $closingCreditBalance = $openingCreditBalance + $originalAccount->accountEntries
                            ->where('date', '<=', $endDate)
                            ->sum('credit_amount');


                        $closingDebitBalance = $openingDebitBalance + $originalAccount->accountEntries
                            ->where('date', '<=', $endDate)
                            ->sum('debit_amount');

                        $creditMovement = $closingCreditBalance;
                        $debitMovement = $closingDebitBalance;

                        //Determine Debit or Credit Leg
                        [
                            $entryType, $closingDebit, $closingCredit
                        ] = $this->determineCreditOrDebitAccount($account, $closingDebitBalance, $closingCreditBalance);


                        $accountData = [
                            'id' => $account->id,
                            'name' => $account->name,
                            'category' => $account->accountCategory->name,
                            'type' => $account->accountCategory->accountType->name,
                            'subcategory' => $account->subCategory->name,

                            'openingCreditBalance' => $openingCreditBalance,
                            'openingDebitBalance' => $openingDebitBalance,

                            'creditMovement' => $creditMovement,
                            'debitMovement' => $debitMovement,


                            'closingCreditBalance' => $closingCredit, // $closingCreditBalance,
                            'closingDebitBalance' => $closingDebit, //$closingDebitBalance,

                            // 'closingCreditBalance' => $closingCreditBalance,
                            // 'closingDebitBalance' => $closingDebitBalance,
                        ];

                        $trialBalance[] = $accountData;

                        $totalOpeningCreditAmount += $openingCreditBalance;
                        $totalOpeningDebitAmount += $openingDebitBalance;

                        $totalClosingCreditAmount += $closingCreditBalance;
                        $totalClosingDebitAmount += $closingDebitBalance;
                    }
                }
            }

            $response = [
                'custom' => $custom,
                'trialBalance' => $trialBalance,

                'totalOpeningCreditAmount' => $totalOpeningCreditAmount,
                'totalOpeningDebitAmount' => $totalOpeningDebitAmount,
                'totalClosingCreditAmount' => $totalClosingCreditAmount,
                'totalClosingDebitAmount' => $totalClosingDebitAmount,
                'start_date' => $custom ? null : Carbon::parse($request->start_date)->format('d/M/Y'),
                'end_date' => Carbon::parse($request->end_date)->format('d/M/Y'),

                'currentDate' => $currentDate,
            ];

            if ($export === "pdf") {
                $pdf = Pdf::loadView('reports.trialbalance', ['data' => $response]);
                $filename = 'trialbalance.pdf';
                return $pdf->download($filename);
            } elseif ($export === "excel") {
                return Excel::download(new TrialBalanceReportExport($response), 'trialbalance.xlsx');
            }

            return JsonResponser::send(false, 'Trial balance retrieved successfully', $response, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }


    private function determineCreditOrDebitAccount($account, $closingDebit, $closingCredit)
    {
        //check account type

        //              Entry	Increase	Decrease
        //Expenses	    Debit	Debit	Credit
        //Asset	        Debit	Debit	credit
        //Liabilities	Credit	Credit	debit
        //Equity	    Credit	Credit	debit
        //Revenue	    Credit	Credit	debit
        //Cost of sales	Debit	Debit	Debit	

        //Example
        /**
         * Access Bank Mpower is has an Asset Type which is always a Debit Account
         * 
         * Access bank Mpower	        3,000,000	Debit
         * Payment for shopping bags	500000	Credit
         * Balance	2,500,000	Debit (It will fall under the debit side)
         * 
         * If Credit is more than the Debit
         * it will fall under credit side
         * 
         */

        $typeMapping = [
            "expense" => "debit",
            "asset" => "debit",
            "liability" => "credit",
            "equity" => "credit",
            "income" => "credit", //or revenue
        ];

        $type = $account->accountType->slug;
        if (isset($typeMapping[$type])) {
            $entryType = $typeMapping[$type];
            if ($entryType === "debit") {
                // If entry type is debit
                if ($closingDebit > $closingCredit) {
                    $closingDebit -= $closingCredit;
                    $closingCredit = 0.00;
                } elseif ($closingCredit > $closingDebit) {
                    $closingCredit -= $closingDebit;
                    $closingDebit = 0.00;
                }
            } else {
                // If entry type is credit
                if (
                    $closingCredit > $closingDebit
                ) {
                    $closingCredit -= $closingDebit;
                    $closingDebit = 0.00;
                } elseif ($closingDebit > $closingCredit) {
                    $closingDebit -= $closingCredit;
                    $closingCredit = 0.00;
                }
            }
        } else {
            $entryType = "unknown";
            $closingCredit = 0.00;
            $closingDebit = 0.00;
        }

        return [$entryType, $closingDebit, $closingCredit];
    }


    public function statementOfCashFlow(Request $request)
    {
        try {
            $export = $request->export;
            $searchParam = $request->searchParam;

            $custom = $request->start_date === null ? true : false;
            $currentDate = Carbon::now()->format('d/M/Y');

            if (!$custom) {
                $incomeAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })
                    ->whereHas('accountEntries', function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate]);
                    })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();

                // dd($incomeAccounts);

                $totalIncomeBalanceCurrentYear = 0;
                $totalIncomeBalancePreviousYear = 0;

                foreach ($incomeAccounts as $account) {
                    $originalAccount = clone $account;

                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();


                    $incomeAccountBalanceCurrentYear = $account->accountEntries
                        ->whereBetween('date', [$startDate, $endDate])
                        ->sum('debit_amount');

                    $incomeAccountBalancePreviousYear = $originalAccount->accountEntries
                        ->whereBetween('date', [$pYstartDate, $pYendDate])
                        ->sum('debit_amount');

                    $movement = $incomeAccountBalanceCurrentYear - $incomeAccountBalancePreviousYear;

                    $incomeAccountBalanceCY = $incomeAccountBalanceCurrentYear;
                    $account->incomeAccountBalanceCY = $incomeAccountBalanceCY;

                    $incomeAccountBalancePY = $incomeAccountBalancePreviousYear;
                    $account->incomeAccountBalancePY = $incomeAccountBalancePY;



                    $totalIncomeBalanceCurrentYear += $incomeAccountBalanceCurrentYear;
                    $totalIncomeBalancePreviousYear += $incomeAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                    $account->totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;
                }




                $expenseAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })->whereHas('accountEntries', function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();



                $totalExpenseBalanceCurrentYear = 0;
                $totalExpenseBalancePreviousYear = 0;

                foreach ($expenseAccounts as $account) {
                    $originalAccount = clone $account;

                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();


                    $expenseAccountBalanceCurrentYear = $account->accountEntries
                        ->whereBetween('date', [$startDate, $endDate])
                        ->sum('credit_amount');

                    $expenseAccountBalancePreviousYear = $originalAccount->accountEntries
                        ->whereBetween('date', [$cloneStartDate, $cloneEndDate])
                        ->sum('credit_amount');

                    $movement = $expenseAccountBalanceCurrentYear - $expenseAccountBalancePreviousYear;

                    $expenseAccountBalanceCY = $expenseAccountBalanceCurrentYear;
                    $account->expenseAccountBalanceCY = $expenseAccountBalanceCY;

                    $expenseAccountBalancePY = $expenseAccountBalancePreviousYear;
                    $account->expenseAccountBalancePY = $expenseAccountBalancePY;


                    $totalExpenseBalanceCurrentYear += $expenseAccountBalanceCurrentYear;
                    $totalExpenseBalancePreviousYear += $expenseAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                    $account->totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;
                }


                $totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                $totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;

                $totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                $totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;

                $netCashFlowCY = $totalIncomeBalanceCurrentYear - $totalExpenseBalanceCurrentYear;
                $netCashFlowPY = $totalIncomeBalancePreviousYear - $totalExpenseBalancePreviousYear;
            } else {
                $incomeAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })
                    ->whereHas('accountEntries', function ($query) use ($request) {
                        $endDate = Carbon::parse($request->end_date);
                        $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                    })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();

                $totalIncomeBalanceCurrentYear = 0;
                $totalIncomeBalancePreviousYear = 0;

                foreach ($incomeAccounts as $account) {
                    $originalAccount = clone $account;

                    $endDate = Carbon::parse($request->end_date);

                    $incomeAccountBalanceCurrentYear = $originalAccount->accountEntries
                        ->where('date', '<=', $request->end_date)
                        ->sum('debit_amount');

                    $incomeAccountBalancePreviousYear = 0;

                    $movement = $incomeAccountBalanceCurrentYear - $incomeAccountBalancePreviousYear;

                    $incomeAccountBalanceCY = $incomeAccountBalanceCurrentYear;
                    $account->incomeAccountBalanceCY = $incomeAccountBalanceCY;

                    $incomeAccountBalancePY = $incomeAccountBalancePreviousYear;
                    $account->incomeAccountBalancePY = $incomeAccountBalancePY;



                    $totalIncomeBalanceCurrentYear += $incomeAccountBalanceCurrentYear;
                    $totalIncomeBalancePreviousYear += $incomeAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                    $account->totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;
                }




                $expenseAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })->whereHas('accountEntries', function ($query) use ($request) {
                    $endDate = Carbon::parse($request->end_date);
                    return $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();



                $totalExpenseBalanceCurrentYear = 0;
                $totalExpenseBalancePreviousYear = 0;

                foreach ($expenseAccounts as $account) {
                    $originalAccount = clone $account;

                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $expenseAccountBalanceCurrentYear = $account->accountEntries
                        ->where('date', '<=', $request->end_date)
                        ->sum('credit_amount');

                    $expenseAccountBalancePreviousYear = 0;

                    $movement = $expenseAccountBalanceCurrentYear - $expenseAccountBalancePreviousYear;

                    $expenseAccountBalanceCY = $expenseAccountBalanceCurrentYear;
                    $account->expenseAccountBalanceCY = $expenseAccountBalanceCY;

                    $expenseAccountBalancePY = $expenseAccountBalancePreviousYear;
                    $account->expenseAccountBalancePY = $expenseAccountBalancePY;


                    $totalExpenseBalanceCurrentYear += $expenseAccountBalanceCurrentYear;
                    $totalExpenseBalancePreviousYear += $expenseAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                    $account->totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;
                }


                $totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                $totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;

                $totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                $totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;

                $netCashFlowCY = $totalIncomeBalanceCurrentYear - $totalExpenseBalanceCurrentYear;
                $netCashFlowPY = $totalIncomeBalancePreviousYear - $totalExpenseBalancePreviousYear;
            }

            $record = [
                'custom' => $custom,
                'incomeAccounts' => $incomeAccounts,
                'expenseAccounts' => $expenseAccounts,
                'totalIncomeBalanceCurrentYear' => $totalIncomeBalanceCurrentYear,
                'totalIncomeBalancePreviousYear' => $totalIncomeBalancePreviousYear,
                'totalExpenseBalanceCurrentYear' => $totalExpenseBalanceCurrentYear,
                'totalExpenseBalancePreviousYear' => $totalExpenseBalancePreviousYear,
                'netCashFlowCY' => $netCashFlowCY ?? null,
                'netCashFlowPY' => $netCashFlowPY ?? null,
                'currentDate' => $currentDate,
                'startDate' => $custom ? null : Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),
                'previousStartDate' => $custom ? null : Carbon::parse($request->start_date)->subYear()->format('d/M/Y'),
                'previousEndDate' => $custom ? null : Carbon::parse($request->end_date)->subYear()->format('d/M/Y'),
            ];



            $today = Carbon::today()->toDateString();
            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.cashflow', ['data' => $record, 'runAt' => $today]);
                    $filename = 'cashflow.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.cashflow', ['data' => $record, 'runAt' => $today]);
                    $filename = 'cashflow.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new CashFlowReportExport($record), 'cashflow.xlsx');
                } else {
                    return Excel::download(new CashFlowReportExport($record), 'cashflow.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function getCashflowMajorRunAtDate(Request $request)
    {
        try {
            $export = $request->export;
            $searchParam = $request->searchParam;

            $custom = $request->start_date === null ? true : false;
            $currentDate = Carbon::now()->format('d/M/Y');

            if (!$custom) {
                $incomeAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })
                    ->whereHas('accountEntries', function ($query) use ($request) {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);

                        $cloneStartDate = clone $startDate;
                        $cloneEndDate = clone $endDate;

                        $pYstartDate = $cloneStartDate->subYear();
                        $pYendDate = $cloneEndDate->subYear();

                        $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                            ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                    })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();

                $totalIncomeBalanceCurrentYear = 0;
                $totalIncomeBalancePreviousYear = 0;

                foreach ($incomeAccounts as $account) {
                    $originalAccount = clone $account;

                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();


                    $incomeAccountBalanceCurrentYear = $account->accountEntries
                        ->whereBetween('date', [$startDate, $endDate])
                        ->sum('debit_amount');

                    $incomeAccountBalancePreviousYear = $originalAccount->accountEntries
                        ->whereBetween('date', [$pYstartDate, $pYendDate])
                        ->sum('debit_amount');

                    $movement = $incomeAccountBalanceCurrentYear - $incomeAccountBalancePreviousYear;

                    $incomeAccountBalanceCY = $incomeAccountBalanceCurrentYear;
                    $account->incomeAccountBalanceCY = $incomeAccountBalanceCY;

                    $incomeAccountBalancePY = $incomeAccountBalancePreviousYear;
                    $account->incomeAccountBalancePY = $incomeAccountBalancePY;



                    $totalIncomeBalanceCurrentYear += $incomeAccountBalanceCurrentYear;
                    $totalIncomeBalancePreviousYear += $incomeAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                    $account->totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;
                }




                $expenseAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })->whereHas('accountEntries', function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();

                    $query->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->orWhereBetween(DB::raw('DATE(date)'), [$pYstartDate, $pYendDate]);
                })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();



                $totalExpenseBalanceCurrentYear = 0;
                $totalExpenseBalancePreviousYear = 0;

                foreach ($expenseAccounts as $account) {
                    $originalAccount = clone $account;

                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $cloneStartDate = clone $startDate;
                    $cloneEndDate = clone $endDate;

                    $pYstartDate = $cloneStartDate->subYear();
                    $pYendDate = $cloneEndDate->subYear();


                    $expenseAccountBalanceCurrentYear = $account->accountEntries
                        ->whereBetween('date', [$startDate, $endDate])
                        ->sum('credit_amount');

                    $expenseAccountBalancePreviousYear = $originalAccount->accountEntries
                        ->whereBetween('date', [$cloneStartDate, $cloneEndDate])
                        ->sum('credit_amount');

                    $movement = $expenseAccountBalanceCurrentYear - $expenseAccountBalancePreviousYear;

                    $expenseAccountBalanceCY = $expenseAccountBalanceCurrentYear;
                    $account->expenseAccountBalanceCY = $expenseAccountBalanceCY;

                    $expenseAccountBalancePY = $expenseAccountBalancePreviousYear;
                    $account->expenseAccountBalancePY = $expenseAccountBalancePY;


                    $totalExpenseBalanceCurrentYear += $expenseAccountBalanceCurrentYear;
                    $totalExpenseBalancePreviousYear += $expenseAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                    $account->totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;
                }


                $totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                $totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;

                $totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                $totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;

                $netCashFlowCY = $totalIncomeBalanceCurrentYear - $totalExpenseBalanceCurrentYear;
                $netCashFlowPY = $totalIncomeBalancePreviousYear - $totalExpenseBalancePreviousYear;
            } else {
                $incomeAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })
                    ->whereHas('accountEntries', function ($query) use ($request) {
                        $endDate = Carbon::parse($request->end_date);
                        $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                    })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();

                $totalIncomeBalanceCurrentYear = 0;
                $totalIncomeBalancePreviousYear = 0;

                foreach ($incomeAccounts as $account) {
                    $originalAccount = clone $account;

                    $endDate = Carbon::parse($request->end_date);

                    $incomeAccountBalanceCurrentYear = $originalAccount->accountEntries
                        ->where('date', '<=', $request->end_date)
                        ->sum('debit_amount');

                    $incomeAccountBalancePreviousYear = 0;

                    $movement = $incomeAccountBalanceCurrentYear - $incomeAccountBalancePreviousYear;

                    $incomeAccountBalanceCY = $incomeAccountBalanceCurrentYear;
                    $account->incomeAccountBalanceCY = $incomeAccountBalanceCY;

                    $incomeAccountBalancePY = $incomeAccountBalancePreviousYear;
                    $account->incomeAccountBalancePY = $incomeAccountBalancePY;



                    $totalIncomeBalanceCurrentYear += $incomeAccountBalanceCurrentYear;
                    $totalIncomeBalancePreviousYear += $incomeAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                    $account->totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;
                }




                $expenseAccounts = FinChartOfAccount::whereHas('subCategory', function ($query) {
                    $query->where('slug', 'cash-and-bank');
                })->whereHas('accountEntries', function ($query) use ($request) {
                    $endDate = Carbon::parse($request->end_date);
                    return $query->where(DB::raw('DATE(date)'), '<=', $endDate);
                })
                    ->when($searchParam, function ($query) use ($searchParam) {
                        return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                    })
                    ->get();



                $totalExpenseBalanceCurrentYear = 0;
                $totalExpenseBalancePreviousYear = 0;

                foreach ($expenseAccounts as $account) {
                    $originalAccount = clone $account;

                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $expenseAccountBalanceCurrentYear = $account->accountEntries
                        ->where('date', '<=', $request->end_date)
                        ->sum('credit_amount');

                    $expenseAccountBalancePreviousYear = 0;

                    $movement = $expenseAccountBalanceCurrentYear - $expenseAccountBalancePreviousYear;

                    $expenseAccountBalanceCY = $expenseAccountBalanceCurrentYear;
                    $account->expenseAccountBalanceCY = $expenseAccountBalanceCY;

                    $expenseAccountBalancePY = $expenseAccountBalancePreviousYear;
                    $account->expenseAccountBalancePY = $expenseAccountBalancePY;


                    $totalExpenseBalanceCurrentYear += $expenseAccountBalanceCurrentYear;
                    $totalExpenseBalancePreviousYear += $expenseAccountBalancePreviousYear;

                    $account->movement = $movement;
                    $account->totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                    $account->totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;
                }


                $totalExpenseBalanceCurrentYear = $totalExpenseBalanceCurrentYear;
                $totalExpenseBalancePreviousYear = $totalExpenseBalancePreviousYear;

                $totalIncomeBalanceCurrentYear = $totalIncomeBalanceCurrentYear;
                $totalIncomeBalancePreviousYear = $totalIncomeBalancePreviousYear;

                $netCashFlowCY = $totalIncomeBalanceCurrentYear - $totalExpenseBalanceCurrentYear;
                $netCashFlowPY = $totalIncomeBalancePreviousYear - $totalExpenseBalancePreviousYear;
            }

            $record = [
                'custom' => $custom,
                'incomeAccounts' => $incomeAccounts,
                'expenseAccounts' => $expenseAccounts,
                'totalIncomeBalanceCurrentYear' => $totalIncomeBalanceCurrentYear,
                'totalIncomeBalancePreviousYear' => $totalIncomeBalancePreviousYear,
                'totalExpenseBalanceCurrentYear' => $totalExpenseBalanceCurrentYear,
                'totalExpenseBalancePreviousYear' => $totalExpenseBalancePreviousYear,
                'netCashFlowCY' => $netCashFlowCY ?? null,
                'netCashFlowPY' => $netCashFlowPY ?? null,
                'currentDate' => $currentDate,
                'startDate' => $custom ? null : Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),
                'previousStartDate' => $custom ? null : Carbon::parse($request->start_date)->subYear()->format('d/M/Y'),
                'previousEndDate' => $custom ? null : Carbon::parse($request->end_date)->subYear()->format('d/M/Y'),
            ];



            $today = Carbon::today()->toDateString();
            if ($export === "pdf") {
                if (!$custom) {
                    $pdf = Pdf::loadView('reports.cashflow', ['data' => $record, 'runAt' => $today]);
                    $filename = 'cashflow.pdf';
                    return $pdf->download($filename);
                } else {
                    $pdf = Pdf::loadView('reports.cashflow', ['data' => $record, 'runAt' => $today]);
                    $filename = 'cashflow.pdf';
                    return $pdf->download($filename);
                }
            } elseif ($export === "excel") {
                if (!$custom) {
                    return Excel::download(new CashFlowReportExport($record), 'cashflow.xlsx');
                } else {
                    return Excel::download(new CashFlowReportExport($record), 'cashflow.xlsx');
                }
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

    public function ageReceivables(Request $request)
    {
        try {

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $query = FinSalesInvoice::when($dateSearchParams, function ($query) use ($request) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
                return $query->whereBetween(DB::raw('DATE(due_date)'), [$startDate, $endDate]);
            });

            $invoices = $query->with('customer')->get();

            $filteredInvoices = $invoices->filter(function ($invoice) {
                $dueDate = Carbon::parse($invoice->due_date);
                $today = Carbon::now();
                $daysDifference = $dueDate->diffInDays($today);

                if ($daysDifference >= 0 && $daysDifference <= 30) {
                    $invoice->{"zero_thirty"} = $invoice->amount_due;
                    return true;
                } elseif ($daysDifference >= 31 && $daysDifference <= 60) {
                    $invoice->{"thirtyone_sixty"} = $invoice->amount_due;
                    return true;
                } elseif ($daysDifference >= 61 && $daysDifference <= 90) {
                    $invoice->{"sixtyone_ninety"} = $invoice->amount_due;
                    return true;
                } elseif ($daysDifference > 120) {
                    $invoice->{"greaterthan_onetwenty"} = $invoice->amount_due;
                    return true;
                }

                return false;
            });

            if (isset($request->export)) {
                $exportData = $filteredInvoices->toArray();  // Convert to array for export
                return Excel::download(new JournalEntryExport($exportData), 'journalenteryreport.xlsx');
            } else {
                // Paginate the filtered results manually
                $perPage = 10;
                $page = $request->get('page', 1);
                $paginatedInvoices = $filteredInvoices->slice(($page - 1) * $perPage, $perPage)->values();
                $paginatedResponse = new \Illuminate\Pagination\LengthAwarePaginator(
                    $paginatedInvoices,
                    $filteredInvoices->count(),
                    $perPage,
                    $page,
                    ['path' => $request->url(), 'query' => $request->query()]
                );

                return JsonResponser::send(false, "Record(s) found successfully", $paginatedResponse, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function juornalEntries(Request $request)
    {
        try {
            $sort_by = $request->sort_by;
            $search_param = $request->search_param;
            $status = $request->status;

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;

            $record = FinAccountEntry::whereNotNull('journal_entry_id')
                ->when($search_param, function ($query) use ($search_param) {
                    return $query->where('type', 'LIKE', '%' . $search_param);
                })->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })->when($sort_by === "date_ascending", function ($query) {
                    return $query->orderBy('created_at', 'ASC');
                })->when($sort_by === "date_descending", function ($query) {
                    return $query->orderBy('created_at', 'DESC');
                })
                ->when($status, function ($query) use ($status) {
                    return $query->whereRelation('paymentAdvice', 'share_status', $status);
                })
                ->with('journalEntry');

            if (is_null($record)) {
                return JsonResponser::send(false, "Record not found", null, 200);
            }

            if (isset($request->export)) {
                $record = $record->get();
                return Excel::download(new JournalEntryExport($record), 'journalenteryreport.xlsx');
            } else {
                $record = $record->orderBy('id', 'DESC')->paginate(10);
                return JsonResponser::send(false, "Record(s) found successfully", $record, 200);
            }
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }
}

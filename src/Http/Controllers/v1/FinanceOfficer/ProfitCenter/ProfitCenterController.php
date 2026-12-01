<?php

namespace Damoscky\AccountingFinance\Http\Controllers\v1\FinanceOfficer\ProfitCenter;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use Damoscky\AccountingFinance\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Helpers\UserMgtHelper;
use Damoscky\AccountingFinance\Models\Accounting\FinChartOfAccount;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;
use Damoscky\AccountingFinance\Responser\JsonResponser;
use Damoscky\AccountingFinance\Exports\ProfitCenter\ProfitCenterGeneralReportExport;
use Damoscky\AccountingFinance\Models\Accounting\FinAccountEntry;

class ProfitCenterController extends BaseController
{
    public function allProfitCentersNotPaginated()
    {
        try {
            $allProfitCenter = FinSection::select('id', 'sectionID', 'name')->get();
            if ($allProfitCenter->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $allProfitCenter->count() . ' Records(s) Available', $allProfitCenter);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function allProfitCenters(Request $request)
    {
        $searchParam = $request->search_param;
        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
        $dateFilter = $request->date_filter;
        $export = $request->export;
        (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;


        if ($dateFilter === "1day") {
            $carbonDateFilter = Carbon::now()->subdays(1);
        } elseif ($dateFilter == "7days") {
            $carbonDateFilter = Carbon::now()->subdays(7);
        } elseif ($dateFilter == "30days") {
            $carbonDateFilter = Carbon::now()->subdays(30);
        } elseif ($dateFilter == "3months") {
            $carbonDateFilter = Carbon::now()->subMonth(3);
        } elseif ($dateFilter == "12months") {
            $carbonDateFilter = Carbon::now()->subMonth(12);
        } else {
            $carbonDateFilter = false;
        }

        try {
            $allProfitCenters = FinSection::when($searchParam, function ($query) use ($searchParam) {
                return $query->where('name', 'LIKE', '%' . $searchParam . '%')
                    ->orWhere("sectionID", $searchParam);
            })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($dateSearchParams, function ($query) use ($request) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);
                    return $query->whereBetween(DB::raw('DATE(created_at)'), [$startDate, $endDate]);
                })
                ->when($alphabetically, function ($query) {
                    $query->orderBy('name', 'ASC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                });

            $allProfitCenters = $export ? $allProfitCenters->get() : $allProfitCenters->paginate(20);

            $totals = array_fill_keys([
                'sales', 'sales-return', 'discounts', 'vat-payable',

                'cost-of-goods-sold', 'freight-costs', 'local-freight-stock-movement-costs',
                'stock-handling-apportioned', 'inventory-write-offs-write-downs',

                'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance',

                'stock-handling-apportioned'
            ], 0);



            $accounts = FinChartOfAccount::whereIn('slug', [
                'sales', 'sales-return', 'discounts', 'vat-payable',

                'cost-of-goods-sold', 'freight-costs', 'local-freight-stock-movement-costs',
                'inventory-write-offs-write-downs',

                'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance'
            ])->get();


            $allProfitCenters->each(function ($profitCenter) use ($request, $accounts, $totals) {
                $accountBalances = array_fill_keys(array_keys($totals), 0);

                $totalOperatingExpenses = 0;

                foreach ($accounts as $account) {
                    if (is_null($request->start_date) && is_null($request->end_date)) {
                        $startDate = Carbon::now('UTC')->startOfYear();
                        $endDate = Carbon::now();
                    } else {
                        $startDate = Carbon::parse($request->start_date);
                        $endDate = Carbon::parse($request->end_date);
                    }

                    $debitAmount = 0;
                    $creditAmount = 0;

                    foreach ($account->accountEntries()->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])->where('profit_center_id', $profitCenter->id)->get() as $entry) {
                        $debitAmount += $entry->debit_amount;
                        $creditAmount += $entry->credit_amount;
                    }

                    $accountBalance = $this->determineAmountForEachAccount($account, $debitAmount, $creditAmount);
                    $accountBalances[$account->slug] += $accountBalance;


                    if (in_array($account->slug, [
                        'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                        'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                        'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                        'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                        'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                        'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                        'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                        'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance'
                    ])) {
                        $totalOperatingExpenses += $accountBalance;
                    }
                }

                $salesWithSalesReturnAndDiscount = $accountBalances['sales'] + $accountBalances['sales-return'] + $accountBalances['discounts'];

                $netSales = $salesWithSalesReturnAndDiscount - $accountBalances['vat-payable'];
                $costOfSales = $accountBalances['cost-of-goods-sold'] + $accountBalances['freight-costs'] + $accountBalances['local-freight-stock-movement-costs'] + $accountBalances['inventory-write-offs-write-downs'];
                $grossProfit = $netSales - ($costOfSales + $totalOperatingExpenses);

                // foreach ($totals as $key => $value) {
                //     $totals[$key] += $accountBalances[$key];
                // }

                $profitCenter->revenue_total = $netSales;
                $profitCenter->expense_total = ($costOfSales + $totalOperatingExpenses);
                $profitCenter->profitLoss = $grossProfit;
                $profitCenter->profitcenterID = $profitCenter->abbreviation;
            });

            if ($allProfitCenters->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            if ($export) {
                return $this->profitCenterRunAtDate($request);
                // return Excel::download(new ProfitCenterReportExport($allProfitCenters), 'profitcenterreportdata.xlsx');
            }

            return JsonResponser::send(false, $allProfitCenters->count() . ' Record(s) Available', $allProfitCenters);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function stats(Request $request)
    {
        try {

            (!is_null($request->start_date) && !is_null($request->end_date)) ? $dateSearchParams = true : $dateSearchParams = false;
            $dateFilter = $request->date_filter;


            if ($dateFilter === "1day") {
                $carbonDateFilter = Carbon::now()->subdays(1);
            } elseif ($dateFilter == "7days") {
                $carbonDateFilter = Carbon::now()->subdays(7);
            } elseif ($dateFilter == "30days") {
                $carbonDateFilter = Carbon::now()->subdays(30);
            } elseif ($dateFilter == "3months") {
                $carbonDateFilter = Carbon::now()->subMonth(3);
            } elseif ($dateFilter == "12months") {
                $carbonDateFilter = Carbon::now()->subMonth(12);
            } elseif ($dateFilter == "ytd") {
                $carbonDateFilter = Carbon::now('UTC')->startOfYear();
            } elseif ($dateFilter == "inception") {
                $inceptionDate = FinAccountEntry::orderBy('created_at')->value('created_at');
                $carbonDateFilter = $inceptionDate ? Carbon::parse($inceptionDate) : false;
            } else {
                $carbonDateFilter = false;
            }


            if (is_null($request->start_date) && is_null($request->end_date)) {
                $startDate = Carbon::now('UTC')->startOfYear();
                $endDate = Carbon::now();
            }
            if ($carbonDateFilter) {
                $startDate = $carbonDateFilter;
                $endDate = Carbon::now();
            }
            if ($dateSearchParams) {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
            }


            // if (is_null($request->start_date) && is_null($request->end_date)) {
            //     $startDate = Carbon::now('UTC')->startOfYear();
            //     $endDate = Carbon::now();
            // } else {
            //     $startDate = Carbon::parse($request->start_date);
            //     $endDate = Carbon::parse($request->end_date);
            // }

            $totals = array_fill_keys([
                'sales', 'sales-return', 'discounts', 'vat-payable',
                'cost-of-goods-sold', 'freight-costs', 'local-freight-stock-movement-costs',
                'stock-handling-apportioned', 'inventory-write-offs-write-downs',

                'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance'
            ], 0);

            $accounts = FinChartOfAccount::whereIn('slug', [
                'sales', 'sales-return', 'discounts', 'vat-payable',
                'cost-of-goods-sold', 'local-freight-stock-movement-costs',
                'inventory-write-offs-write-downs',

                'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance'
            ])->get();

            $profitCenters = FinSection::all();

            $profitCenterData = [];
            $totalNetSales = 0;
            $totalCostOfSales = 0;
            $totalGrossProfit = 0;

            foreach ($profitCenters as $profitCenter) {
                $accountBalances = array_fill_keys(array_keys($totals), 0);

                $totalOperatingExpenses = 0;
                foreach ($accounts as $account) {
                    $debitAmount = 0;
                    $creditAmount = 0;

                    $entries = $account->accountEntries()
                        ->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])
                        ->where('profit_center_id', $profitCenter->id)
                        ->get();

                    foreach ($entries as $entry) {
                        $debitAmount += $entry->debit_amount;
                        $creditAmount += $entry->credit_amount;
                    }

                    $accountBalance = $this->determineAmountForEachAccount($account, $debitAmount, $creditAmount);
                    $accountBalances[$account->slug] += $accountBalance;


                    if (in_array($account->slug, [
                        'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                        'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                        'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                        'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                        'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                        'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                        'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                        'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance'
                    ])) {
                        $totalOperatingExpenses += $accountBalance;
                    }
                }

                $salesWithSalesReturnAndDiscount = $accountBalances['sales'] + $accountBalances['sales-return'] + $accountBalances['discounts'];
                $netSales = $salesWithSalesReturnAndDiscount - $accountBalances['vat-payable'];
                $costOfSales = $accountBalances['cost-of-goods-sold'] + $accountBalances['freight-costs'] + $accountBalances['local-freight-stock-movement-costs'] + $accountBalances['inventory-write-offs-write-downs'];

                // + $totalOperatingExpenses;

                $grossProfit = $netSales - $costOfSales;

                $profitCenterData[] = [
                    'id' => $profitCenter->id,
                    'name' => $profitCenter->name,
                    'storeID' => $profitCenter->abbreviation,
                    'netSales' => $netSales,
                    'costOfSales' => $costOfSales,
                    'grossProfit' => $grossProfit,
                ];

                $totalNetSales += $netSales;
                $totalCostOfSales += $costOfSales;
                $totalGrossProfit += $grossProfit;
            }

            // Sort by netSales and get top 5
            usort($profitCenterData, function ($a, $b) {
                return $b['netSales'] <=> $a['netSales'];
            });
            $top5NetSales = array_slice($profitCenterData, 0, 5);

            // Sort by costOfSales and get top 5
            usort($profitCenterData, function ($a, $b) {
                return $b['costOfSales'] <=> $a['costOfSales'];
            });
            $top5CostOfSales = array_slice($profitCenterData, 0, 5);

            // $top5CostOfSalesFormatted = array_map(function($item) {
            //     return [
            //         'profit_center_id' => $item['id'],
            //         'total_cost' => $item['costOfSales'],
            //         'profitcenter' => ['name' => $item['name']]
            //     ];
            // }, $top5CostOfSales);


            // $top5netSalesSalesFormatted = array_map(function($item) {
            //     return [
            //         'profit_center_id' => $item['id'],
            //         'total_revenue' => $item['netSales'],
            //         'profitcenter' => ['name' => $item['name']]
            //     ];
            // }, $top5NetSales);

            $data = [
                'revenue' => $totalNetSales,
                'cost' => $totalCostOfSales,
                'expenses' => $totalCostOfSales,
                'profitLoss' => $totalGrossProfit,
                'topcost' => $top5CostOfSales,
                'toprevenue' => $top5NetSales,
            ];

            return JsonResponser::send(false, 'Record(s) found successfully', $data, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error!', $error->getMessage(), 500);
        }
    }

    private function determineAmountForEachAccount($account, $closingDebit, $closingCredit)
    {
        //check account type

        //              Entry	Increase	Decrease
        //Expenses	    Debit	Debit	Credit
        //Asset	        Debit	Debit	credit
        //Liabilities	Credit	Credit	debit
        //Equity	    Credit	Credit	debit
        //Revenue	    Credit	Credit	debit
        //Cost of sales	Debit	Debit	Debit	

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
                $closingDebit -= $closingCredit;
                $mainBalance = $closingDebit;
            } else {
                // If entry type is credit
                $closingCredit -= $closingDebit;
                $mainBalance = $closingCredit;
            }
        } else {
            $entryType = "unknown";
            $mainBalance = 0.00;
        }

        return $mainBalance;
    }

    public function profitCenterRunAtDate(Request $request)
    {
        try {
            $export = true; //$request->export;

            if (is_null($request->start_date) && is_null($request->end_date)) {
                $startDate = Carbon::now('UTC')->startOfYear();
                $endDate = Carbon::now();
            } else {
                $startDate = Carbon::parse($request->start_date);
                $endDate = Carbon::parse($request->end_date);
            }

            // return $request;

            $profitCenters = FinSection::all();
            $profitCentersData = [];


            $totalSalesFromICG = 0;
            $totalSalesReturn = 0;
            $totalDiscounts = 0;
            $totalVatPayable = 0;
            $totalCostOfGoodsSold = 0;
            $totalStockFreight = 0;
            $totalLocalFreightStockMovementCosts = 0;
            $totalStockHandlingApportioned = 0;
            $totalInventoryWriteOffsWriteDowns = 0;
            $totalInventoryWriteOffsWriteDownsApportioned = 0;
            $totalRent = 0;
            $totalServiceCharges = 0;
            $totalUtilities = 0;
            $totalSalariesWagesOtherAllowances = 0;
            $totalEmployersContributionToPension = 0;
            $totalTaxPaye = 0;
            $totalEmployeeMedicalExpenses = 0;
            $totalOtherEmployeeBenefits = 0;
            $totalEmployeeGiftsWelfare = 0;
            $totalEmployeeRecruitmentCosts = 0;
            $totalPersonnelSharedCostApportionment = 0;
            $totalEmployeeUniform = 0;
            $totalStaffCost = 0;
            $totalExhibitionsAndActivations = 0;
            $totalGiftsAndSamples = 0;
            $totalDeliveryOrderFulfilmentCosts = 0;
            $totalShoppingBags = 0;
            $totalAdvertisingAndMarketing = 0;
            $totalSellingPromotionalSharedCostApportionment = 0;
            $totalRepairsAndMaintenance = 0;
            $totalWebsiteMaintenance = 0;
            $totalDirectorsFees = 0;
            $totalAuditFees = 0;
            $totalProfessionalFees = 0;
            $totalGeneralWelfare = 0;
            $totalGeneralInsurance = 0;
            $totalTransportTravelling = 0;
            $totalBankCharges = 0;
            $totalPrintingStationeries = 0;
            $totalPostage = 0;
            $totalTelecommunication = 0;
            $totalBdPersonnelExpenses = 0;
            $totalOfficeSupplies = 0;
            $totalInternetConnectionHosting = 0;
            $totalCleaningCostsServices = 0;
            $totalRoyalties = 0;
            $totalPermitsAndLicenses = 0;
            $totalOtherAdministrativeExpenses = 0;
            $totalDepreciationExpense = 0;
            $totalAmortisationExpense = 0;
            $totalTotalAdminSharedCostApportionment = 0;
            $totalSundryIncome = 0;
            $totalInterestsOnShortTermDeposits = 0;
            $totalProfitOnDisposalOfAssets = 0;
            $totalOtherIncomeForAccount = 0;
            $totalUnrealisedExchangeGain = 0;
            $totalRealisedExchangeGain = 0;
            $totalHeadofficeApportionedIncome = 0;
            $totalDepreciationAmortisationApportioned = 0;
            $totalInterestOnInterestBearingLoans = 0;

            $totalEbitda = 0;
            $totalEbitOverOperatingProfit = 0;
            $totalSales = 0;
            $totalNetSales = 0;
            $totalCostOfSales = 0;
            $totalGrossProfit = 0;
            $totaltotalOccupancyExpenses = 0;
            $totalmargin = 0;
            $totaltotalPersonalExpenses = 0;
            $totaltotalSellingAndPromotionalExpenses = 0;
            $totaltotalAdminExpenses = 0;
            $totaltotalOperatingExpensesExcludingHO = 0;
            $totalsoho = 0;
            $totalinterestExpenses = 0;
            $totalpbt = 0;
            $totaltax = 0;
            $totalpat = 0;
            $totalsalesGrowth = 0;
            $totalgrossMargin = 0;
            $totalebitdaMargin = 0;
            $totaloperatingMargin = 0;
            $totalgivenOperatingProfitMargin = 0;
            $totaloccupancyExpensesPercentage = 0;
            $totalhqAllocationMargin = 0;
            $totalnetMargin = 0;
            $totaltotalOperatingExpenses = 0;
            $totaltotalSumForAllProfitCenterSales = 0;


            $totalOperatingExpensesHO = 0;
            $totalSumForAllProfitCenterSales = 0;
            $totalSumForAllProfitCenterSales2 = 0;


            $totals = array_fill_keys([
                'sales', 'sales-return', 'discounts', 'vat-payable',
                'cost-of-goods-sold', 'freight-costs', 'local-freight-stock-movement-costs',
                'inventory-write-offs-write-downs',

                'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance',

                'depreciation-expense', 'amortisation-expense',
                'other-income', 'profit-on-disposal-of-assets', 'unrealised-exchange-gain', 'realised-exchange-gain', 'interest-on-interest-bearing-loans', 'interests-on-short-term-deposits',

                'stock-handling-apportioned', 'inventory-write-offs-write-downs-apportioned', 'personnel-shared-cost-apportionment', 'selling-promotional-shared-cost-apportionment',
                'bd-personnel-expenses', 'total-admin-shared-cost-apportionment', 'headoffice-apportioned-income', 'depreciation-amortisation-apportioned', 'interest-charges-apportioned'
            ], 0);

            $accounts = FinChartOfAccount::whereIn('slug', [
                'sales', 'sales-return', 'discounts', 'vat-payable',
                'cost-of-goods-sold', 'freight-costs', 'local-freight-stock-movement-costs',
                'inventory-write-offs-write-downs',

                'rent', 'service-charges', 'utilities', 'staff-cost', 'salaries-wages-other-allowances', 'employers-contribution-to-pension',
                'employee-medical-expenses', 'employee-uniform', 'employee-gifts-welfare', 'employee-recruitment-costs', 'other-employee-benefits',
                'selling-and-distribution-expenses', 'sales-promotions', 'sales-commission', 'exhibitions-and-activations', 'gifts-and-samples',
                'customer-loyalty-costs', 'advertising-and-marketing', 'delivery-order-fulfilment-costs', 'shopping-bags',
                'repairs-and-maintenance', 'directors-fees', 'audit-fees', 'professional-fees', 'general-welfare',
                'general-insurance', 'transport-travelling', 'bank-charges', 'printing-stationeries', 'postage',
                'telecommunication', 'office-supplies', 'internet-connection-hosting', 'cleaning-costs-services',
                'royalties', 'permits-and-licenses', 'other-administrative-expenses', 'website-software-maintenance',

                'depreciation-expense', 'amortisation-expense',
                'other-income', 'profit-on-disposal-of-assets', 'unrealised-exchange-gain', 'realised-exchange-gain', 'interest-on-interest-bearing-loans', 'interests-on-short-term-deposits'
            ])->get();

            foreach ($profitCenters as $profitCenter) {
                $accountBalances = array_fill_keys(array_keys($totals), 0);

                foreach ($accounts as $account) {
                    $startDate = Carbon::parse($request->start_date);
                    $endDate = Carbon::parse($request->end_date);

                    $debitAmount = 0;
                    $creditAmount = 0;

                    foreach ($account->accountEntries()->whereBetween(DB::raw('DATE(date)'), [$startDate, $endDate])->where('profit_center_id', $profitCenter->id)->get() as $entry) {
                        $debitAmount += $entry->debit_amount;
                        $creditAmount += $entry->credit_amount;
                    }

                    $accountBalance = $this->determineAmountForEachAccount($account, $debitAmount, $creditAmount);

                    if ($account->slug !== null) {
                        if (in_array($account->slug, ['sales', 'sales-return', 'discounts'])) {
                            $totalSumForAllProfitCenterSales += $accountBalance;
                        }
                        $accountBalances[$account->slug] += $accountBalance;
                    }
                }

                $totalSalesFromICG += $accountBalances['sales'];
                $salesWithSalesReturnAndDiscount = $accountBalances['sales'] + $accountBalances['sales-return'] + $accountBalances['discounts'];
                $totalSumForAllProfitCenterSales2 += $salesWithSalesReturnAndDiscount;

                $netSales = $salesWithSalesReturnAndDiscount - $accountBalances['vat-payable'];
                $costOfSales = $accountBalances['cost-of-goods-sold'] + $accountBalances['freight-costs'] + $accountBalances['local-freight-stock-movement-costs'] + $accountBalances['inventory-write-offs-write-downs'];
                $grossProfit = $netSales - $costOfSales;
                $totalOccupancyExpenses = $accountBalances['rent'] + $accountBalances['service-charges'] + $accountBalances['utilities'];
                $margin = $netSales != 0.00 ? ($grossProfit / $netSales) * 100 : 0;
                $totalPersonalExpenses = $accountBalances['salaries-wages-other-allowances'] + $accountBalances['employers-contribution-to-pension'] + $accountBalances['employee-medical-expenses'] + $accountBalances['other-employee-benefits'] + $accountBalances['employee-gifts-welfare'] + $accountBalances['employee-recruitment-costs']  + $accountBalances['employee-uniform'] + $accountBalances['staff-cost'];
                $totalSellingAndPromotionalExpenses = $accountBalances['selling-and-distribution-expenses'] + $accountBalances['sales-promotions'] + $accountBalances['sales-commission'] + $accountBalances['exhibitions-and-activations'] + $accountBalances['gifts-and-samples'] + $accountBalances['customer-loyalty-costs'] + $accountBalances['delivery-order-fulfilment-costs'] + $accountBalances['shopping-bags'] + $accountBalances['advertising-and-marketing'] + $accountBalances['website-software-maintenance'];
                $totalAdminExpenses = $accountBalances['repairs-and-maintenance'] + $accountBalances['directors-fees'] + $accountBalances['audit-fees'] + $accountBalances['professional-fees'] + $accountBalances['general-welfare'] + $accountBalances['general-insurance'] + $accountBalances['transport-travelling'] + $accountBalances['bank-charges'] + $accountBalances['printing-stationeries'] + $accountBalances['postage'] + $accountBalances['telecommunication'] + $accountBalances['office-supplies'] + $accountBalances['internet-connection-hosting'] + $accountBalances['cleaning-costs-services'] + $accountBalances['royalties'] + $accountBalances['permits-and-licenses'] + $accountBalances['other-administrative-expenses'];
                $totalOperatingExpensesExcludingHO = $totalOccupancyExpenses + $totalPersonalExpenses + $totalSellingAndPromotionalExpenses + $totalAdminExpenses;

                if ($profitCenter->abbreviation == 'PRLHO') {
                    $totalOperatingExpensesHO += $totalOperatingExpensesExcludingHO;
                }

                $totalOtherIncome = $accountBalances['other-income'] + $accountBalances['interests-on-short-term-deposits'] + $accountBalances['profit-on-disposal-of-assets'] + $accountBalances['unrealised-exchange-gain'] + $accountBalances['realised-exchange-gain'];
                $ebitda = ($grossProfit - $totalOperatingExpensesExcludingHO) + $totalOtherIncome;
                $ebitOverOperatingProfit = $ebitda - $accountBalances['depreciation-expense'] - $accountBalances['amortisation-expense'];



                $interestExpenses = $accountBalances['interest-on-interest-bearing-loans'] + $accountBalances['interests-on-short-term-deposits']; //+ apportioned







                $pbt = $ebitOverOperatingProfit - $interestExpenses;

                $tax = $pbt * 0.16; //16%
                $pat = $pbt - $tax;
                $grossMargin = $netSales != 0 ? ($grossProfit / $netSales) * 100 : 0;
                $ebitdaMargin = $netSales != 0 ? ($ebitda / $netSales)  * 100 : 0;
                $operatingMargin = $netSales != 0 ? ($ebitOverOperatingProfit / $netSales) * 100 : 0;
                $givenOperatingProfitMargin =  $netSales != 0 ? ($ebitda / $netSales) * 100 : 0;
                $occupancyExpensesPercentage = $netSales != 0 ? ($totalOccupancyExpenses / $netSales) * 100 : 0;
                $netMargin = $netSales != 0 ? ($pat / $netSales) * 100 : 0;

                /**
                 * Total Cost Centers
                 */
                foreach ($totals as $key => $value) {
                    $totals[$key] += $accountBalances[$key];
                }

                $totalEbitda += $ebitda;
                $totalEbitOverOperatingProfit += $ebitOverOperatingProfit;
                $totalSales += $salesWithSalesReturnAndDiscount;
                $totalNetSales += $netSales;
                $totalCostOfSales += $costOfSales;
                $totalGrossProfit += $grossProfit;
                $totaltotalOccupancyExpenses += $totalOccupancyExpenses;
                $totaltotalPersonalExpenses += $totalPersonalExpenses;
                $totaltotalSellingAndPromotionalExpenses += $totalSellingAndPromotionalExpenses;
                $totaltotalAdminExpenses += $totalAdminExpenses;

                $totaltotalOperatingExpensesExcludingHO += $totalOperatingExpensesExcludingHO; // recalculate. add all minus head office

                $totaltotalSumForAllProfitCenterSales += $totalSumForAllProfitCenterSales;
                $totalinterestExpenses += $interestExpenses;
                $totalpbt += $pbt;
                $totaltax += $tax;
                $totalpat += $pat;
                $totalgrossMargin += $grossMargin;
                $totalebitdaMargin += $ebitdaMargin;
                $totaloperatingMargin += $operatingMargin;
                // $totalgivenOperatingProfitMargin += $givenOperatingProfitMargin;
                $totaloccupancyExpensesPercentage += $occupancyExpensesPercentage;

                $totalnetMargin += $netMargin;


                $profitCenterData = [
                    'id' => $profitCenter->id,
                    'name' => $profitCenter->name,
                    'abbreviation' => $profitCenter->abbreviation,
                    'accountBalances' => $accountBalances,
                    'salesWithSalesReturnAndDiscount' => $salesWithSalesReturnAndDiscount,
                    'netSales' => $netSales,
                    'costOfSales' => $costOfSales,
                    'grossProfit' => $grossProfit,
                    'totalOccupancyExpenses' => $totalOccupancyExpenses,
                    'totalPersonalExpenses' => $totalPersonalExpenses,
                    'totalSellingAndPromotionalExpenses' => $totalSellingAndPromotionalExpenses,
                    'totalAdminExpenses' => $totalAdminExpenses,
                    'totalOperatingExpensesExcludingHO' => $totalOperatingExpensesExcludingHO,
                    'totalOperatingExpensesHO' => $totalOperatingExpensesHO,
                    'margin' => $margin,
                    'totalOtherIncome' => $totalOtherIncome,
                    'ebitda' => $ebitda,
                    'ebitOverOperatingProfit' => $ebitOverOperatingProfit,
                    'interestExpenses' => $interestExpenses,
                    'pbt' => $pbt,
                    'tax' => $tax,
                    'pat' => $pat,
                    'grossMargin' => $grossMargin,
                    'ebitdaMargin' => $ebitdaMargin,
                    'operatingMargin' => $operatingMargin,
                    'givenOperatingProfitMargin' => $givenOperatingProfitMargin,
                    'occupancyExpensesPercentage' => $occupancyExpensesPercentage,
                    'netMargin' => $netMargin,
                ];

                $profitCentersData[] = $profitCenterData;
            }

            foreach ($profitCentersData as &$profitCenterData) {
                $totalSalesForProfitCenter = $profitCenterData['accountBalances']['sales'];
                $soho = $totalSumForAllProfitCenterSales != 0.00 ? ($totalSalesForProfitCenter / $totalSumForAllProfitCenterSales) * $totalOperatingExpensesHO : 0;
                $totalOperatingExpenses = $totalOperatingExpensesExcludingHO + $soho;
                $hqAllocationMargin = $totalNetSales != 0.00 ? $profitCenterData['netSales'] / $totalNetSales : 0;

                $profitCenterData['soho'] = $soho;
                $profitCenterData['totalOperatingExpenses'] = $totalOperatingExpenses;
                $profitCenterData['hqAllocationMargin'] = $hqAllocationMargin;

                // $profitCenterData['totalOperatingExpensesHOTest'] = $totalOperatingExpensesHO;
                // $profitCenterData['totalSumForAllProfitCenterSalesTest'] = $totalSumForAllProfitCenterSales;

                $totalhqAllocationMargin += $profitCenterData['hqAllocationMargin'];
                $totaltotalOperatingExpenses += $profitCenterData['totalOperatingExpenses'];
            }

            $totalmargin = $totalNetSales != 0.00 ? ($totalGrossProfit / $totalNetSales) * 100 : 0.00;

            $totals2 = [
                'totalSumForAllProfitCenterSales' => $totalSumForAllProfitCenterSales2,
                'totalSalesFromICG' => $totalSalesFromICG,
                'totalSalesReturn' => $totalSalesReturn,
                'totalDiscounts' => $totalDiscounts,
                'totalVatPayable' => $totalVatPayable,
                'totalCostOfGoodsSold' => $totalCostOfGoodsSold,
                'totalStockFreight' => $totalStockFreight,
                'totalLocalFreightStockMovementCosts' => $totalLocalFreightStockMovementCosts,
                'totalStockHandlingApportioned' => $totalStockHandlingApportioned,
                'totalInventoryWriteOffsWriteDowns' => $totalInventoryWriteOffsWriteDowns,
                'totalInventoryWriteOffsWriteDownsApportioned' => $totalInventoryWriteOffsWriteDownsApportioned,
                'totalRent' => $totalRent,
                'totalServiceCharges' => $totalServiceCharges,
                'totalUtilities' => $totalUtilities,
                'totalSalariesWagesOtherAllowances' => $totalSalariesWagesOtherAllowances,
                'totalEmployersContributionToPension' => $totalEmployersContributionToPension,
                'totalTaxPaye' => $totalTaxPaye,
                'totalEmployeeMedicalExpenses' => $totalEmployeeMedicalExpenses,
                'totalOtherEmployeeBenefits' => $totalOtherEmployeeBenefits,
                'totalEmployeeGiftsWelfare' => $totalEmployeeGiftsWelfare,
                'totalEmployeeRecruitmentCosts' => $totalEmployeeRecruitmentCosts,
                'totalPersonnelSharedCostApportionment' => $totalPersonnelSharedCostApportionment,
                'totalEmployeeUniform' => $totalEmployeeUniform,
                'totalStaffCost' => $totalStaffCost,
                'totalExhibitionsAndActivations' => $totalExhibitionsAndActivations,
                'totalGiftsAndSamples' => $totalGiftsAndSamples,
                'totalDeliveryOrderFulfilmentCosts' => $totalDeliveryOrderFulfilmentCosts,
                'totalShoppingBags' => $totalShoppingBags,
                'totalWebsiteMaintenance' => $totalWebsiteMaintenance,
                'totalAdvertisingAndMarketing' => $totalAdvertisingAndMarketing,
                'totalSellingPromotionalSharedCostApportionment' => $totalSellingPromotionalSharedCostApportionment,
                'totalRepairsAndMaintenance' => $totalRepairsAndMaintenance,
                'totalDirectorsFees' => $totalDirectorsFees,
                'totalProfessionalFees' => $totalProfessionalFees,
                'totalAuditFees' => $totalAuditFees,
                'totalGeneralWelfare' => $totalGeneralWelfare,
                'totalGeneralInsurance' => $totalGeneralInsurance,
                'totalTransportTravelling' => $totalTransportTravelling,
                'totalBankCharges' => $totalBankCharges,
                'totalPrintingStationeries' => $totalPrintingStationeries,
                'totalPostage' => $totalPostage,
                'totalTelecommunication' => $totalTelecommunication,
                'totalBdPersonnelExpenses' => $totalBdPersonnelExpenses,
                'totalOfficeSupplies' => $totalOfficeSupplies,
                'totalInternetConnectionHosting' => $totalInternetConnectionHosting,
                'totalCleaningCostsServices' => $totalCleaningCostsServices,
                'totalRoyalties' => $totalRoyalties,
                'totalPermitsAndLicenses' => $totalPermitsAndLicenses,
                'totalOtherAdministrativeExpenses' => $totalOtherAdministrativeExpenses,
                'totaltotalOperatingExpensesExcludingHO' => $totaltotalOperatingExpensesExcludingHO,
                'totalDepreciationExpense' => $totalDepreciationExpense,
                'totalAmortisationExpense' => $totalAmortisationExpense,
                'totalTotalAdminSharedCostApportionment' => $totalTotalAdminSharedCostApportionment,
                'totalSundryIncome' => $totalSundryIncome,
                'totalInterestsOnShortTermDeposits' => $totalInterestsOnShortTermDeposits,
                'totalProfitOnDisposalOfAssets' => $totalProfitOnDisposalOfAssets,
                'totalOtherIncomeForAccount' => $totalOtherIncomeForAccount,
                'totalUnrealisedExchangeGain' => $totalUnrealisedExchangeGain,
                'totalRealisedExchangeGain' => $totalRealisedExchangeGain,
                'totalHeadofficeApportionedIncome' => $totalHeadofficeApportionedIncome,
                'totalDepreciationAmortisationApportioned' => $totalDepreciationAmortisationApportioned,
                'totalInterestOnInterestBearingLoans' => $totalInterestOnInterestBearingLoans,

                'totalSales' => $totalSales,
                'totalNetSales' => $totalNetSales,
                'totalCostOfSales' => $totalCostOfSales,
                'totalGrossProfit' => $totalGrossProfit,
                'totaltotalOccupancyExpenses' => $totaltotalOccupancyExpenses,
                'totalOperatingExpensesHO' => $totalOperatingExpensesHO,


                'totalmargin' => $totalmargin,
                'totalEbitda' => $totalEbitda,
                'totalEbitOverOperatingProfit' => $totalEbitOverOperatingProfit,


                'totaltotalPersonalExpenses' => $totaltotalPersonalExpenses,
                'totaltotalSellingAndPromotionalExpenses' => $totaltotalSellingAndPromotionalExpenses,
                'totaltotalAdminExpenses' => $totaltotalAdminExpenses,
                'totaltotalOperatingExpensesExcludingHO' => $totaltotalOperatingExpensesExcludingHO, // recalculate. add all minus head office
                'totaltotalOperatingExpensesHO' => $totalOperatingExpensesHO,
                'totaltotalSumForAllSales' => $totalSumForAllProfitCenterSales,
                'totalsoho' => $totalsoho,
                'totaltotalOperatingExpenses' => $totaltotalOperatingExpenses,
                'totalinterestExpenses' => $totalinterestExpenses,
                'totalpbt' => $totalpbt,
                'totaltax' => $totaltax,
                'totalpat' => $totalpat,
                'totalsalesGrowth' => $totalsalesGrowth,
                'totalgrossMargin' => $totalgrossMargin,
                'totalebitdaMargin' => $totalebitdaMargin,
                'totaloperatingMargin' => $totaloperatingMargin,
                'totalgivenOperatingProfitMargin' => $totalgivenOperatingProfitMargin,
                'totaloccupancyExpensesPercentage' => $totaloccupancyExpensesPercentage,
                'totalhqAllocationMargin' => $totalhqAllocationMargin,
                'totalnetMargin' => $totalnetMargin,
            ];

            $data = [
                'startDate' => Carbon::parse($request->start_date)->format('d/M/Y'),
                'endDate' => Carbon::parse($request->end_date)->format('d/M/Y'),
                'profitCentersData' => $profitCentersData,
                'totals' => $totals,
                'totals2' => $totals2,
            ];

            $currentMaxExecutionTime = ini_get('max_execution_time');
            $currentMemory = ini_get('memory_limit');
            // Set a new maximum execution time for the export process (e.g., 60 seconds)
            ini_set('max_execution_time', 120);
            ini_set('memory_limit', '8192M');

            if ($export) {
                // profitcentergeneralreport.blade
                // ExportProfitCenterReport::dispatch($data, auth()->user());
                // return JsonResponser::send(false, 'Export has been dispatched and you will receive an email once the export is complete.', null);

                return Excel::download(new ProfitCenterGeneralReportExport($data), 'profitcentergeneralreport.xlsx');


                // return Excel::download(new ProfitCenterGeneralReportExportNumberFormat($data), 'profitcentergeneralreport.xlsx');
            }

            // Reset the maximum execution time back to its original value
            ini_set('memory_limit', $currentMemory);
            ini_set('max_execution_time', $currentMaxExecutionTime);

            return JsonResponser::send(false, 'Record(s) found successfully', $data, 200);
        } catch (\Throwable $th) {
            logger($th);
            return JsonResponser::send(true, 'Internal server error!', $th->getMessage(), 500);
        }
    }

}
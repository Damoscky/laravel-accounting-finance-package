<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Budget;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Budget\Exports\BudgetReportExport;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Finance\Models\Accounting\FinChartOfAccount;
use SbscPackage\Finance\Models\Budget\FinBudget;
use SbscPackage\Finance\Models\Budget\FinBudgetCategory;
use SbscPackage\Finance\Responser\JsonResponser;

class BudgetController extends BaseController
{

    //Fetch All Budgets
    public function index(Request $request)
    {
        $searchParam = $request->search_param;
        $budgetYearSearchParam = $request->budget_year;
        $alphabetically = $request->alphabetically;
        $dateOldToNew = $request->date_old_to_new;
        $dateNewToOld = $request->date_new_to_old;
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
        } else {
            $carbonDateFilter = false;
        }

        try {
            $chartOfAccounts = FinChartOfAccount::with('budgets', 'accountEntries')
                ->when($searchParam, function ($query) use ($searchParam) {
                    return $query->where('name', 'LIKE', '%' . $searchParam . '%');
                })
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('category_name', 'ASC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                })
                ->paginate(10);

                $chartOfAccounts->each(function ($chartOfAccount) {
                    $actualSpent = $chartOfAccount->accountEntries->sum('debit_amount');
                    $budgetedAmount = $chartOfAccount->budgets->sum('amount');
                    $variance = $actualSpent - $budgetedAmount;

                    $chartOfAccount->actual_spent = $actualSpent;
                    $chartOfAccount->budgeted_amount = $budgetedAmount;
                    $chartOfAccount->variance = $variance;
                });

            // return $chartOfAccounts;

            $allBudget = FinBudgetCategory::with('budgets')
                ->when($budgetYearSearchParam, function ($query) use ($budgetYearSearchParam) {
                    return $query->where('year', $budgetYearSearchParam);
                })
                ->where('category_name', 'LIKE', '%' . $searchParam . '%')
                ->when($carbonDateFilter, function ($query) use ($carbonDateFilter) {
                    return $query->where('created_at', '>=', $carbonDateFilter);
                })
                ->when($alphabetically, function ($query) {
                    return $query->orderBy('category_name', 'ASC');
                })
                ->when($dateOldToNew, function ($query) {
                    return $query->orderBy('id', 'asc');
                })
                ->when($dateNewToOld, function ($query) {
                    return $query->orderBy('id', 'desc');
                });

            
            $allBudget = isset($export) ? $allBudget->get() : $allBudget->paginate(10);


            $allBudget->each(function ($budgetCategory) {
                if ($budgetCategory->is_draft) {
                    $budgetCategory->actual_spent = 0;
                    $budgetCategory->budgeted_amount = 0;
                    $budgetCategory->variance = 0;
                } else {
                    $budgetCategory->actual_spent = 0; // Initialize the values
                    $budgetCategory->budgeted_amount = 0;
                    $budgetCategory->variance = 0;
            
                    $budgetCategory->budgets->each(function ($budget) use ($budgetCategory) {
                        $actualSpent = $budget->financeAccountEntries->sum('debit_amount');
                        $budgetCategory->actual_spent += $actualSpent; // Accumulate values
                    });
            
                    $budgetCategory->budgeted_amount = $budgetCategory->budgets->sum('amount');
                    $budgetCategory->variance = $budgetCategory->actual_spent - $budgetCategory->budgeted_amount;
                }
            });
            

            if ($allBudget->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 400);
            }

            if($request->export){
                return Excel::download(new BudgetReportExport($allBudget), 'budgetreportdata.xlsx');
            }

            return JsonResponser::send(false, $allBudget->count() . ' Record(s) Available', $allBudget);

        } catch (\Throwable $error) {
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }

    }

    // Fetch All Budget No Pagination
    public function allBudgetCategoriesNotPaginated(Request $request)
    {
        try{
            $allBudget = FinBudgetCategory::get();
            if ($allBudget->isEmpty()) {
                return JsonResponser::send(true, "Record not found.", null, 200);
            }

            return JsonResponser::send(false, $allBudget->count() . ' Records(s) Available', $allBudget);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    //Create Budget Category
    public function createBudget(Request $request)
    {
         $validateRules = $this->validateCreateBudgetRequest($request);
        if ($validateRules->fails()) {
             return JsonResponser::send(true, $validateRules->errors()->first(), $validateRules->errors()->all(), 400);
        }
    
        $userInstance = UserMgtHelper::userInstance();
        $userId = $userInstance->id;

        try {
            DB::beginTransaction();

            $budgetCategory = FinBudgetCategory::create([
                'category_name' => $request->category_name,
                'year' => $request->year,
                'is_manual' => $request->is_manual,
                'slug' => Str::slug($request->category_name),
                'is_draft' => $request->is_published == 1 ? 0 : 1,
                'is_published' => $request->is_published,
                'description' => $request->description,
                'totalSales' => $request->totalSales,
                'totalCostofSales' => $request->totalCostofSales,
                'grossProfit' => $request->grossProfit,
                'totalOtherIncome' => $request->totalOtherIncome,
                'totalExpenses' => $request->totalExpenses,
                'netBeforeTax' => $request->netBeforeTax,
                'totalIncomeTax' => $request->totalIncomeTax,
                'netAfterTax' => $request->netAfterTax,
                'created_by' => $userId,
            ]);

            foreach($request->budgetEntries as $key => $bugetEntry){
                $budget = FinBudget::create([
                    'budget_category_id' => $budgetCategory->id,
                    'account_id' =>  $bugetEntry['account_id'],
                    'january'  =>  $bugetEntry['january'],
                    'february' =>   $bugetEntry['february'],
                    'march' => $bugetEntry['march'],
                    'april' => $bugetEntry['april'],
                    'may' => $bugetEntry['may'],
                    'june' => $bugetEntry['june'],
                    'july' => $bugetEntry['july'],
                    'august' => $bugetEntry['august'],
                    'september' => $bugetEntry['september'],
                    'october' => $bugetEntry['october'],
                    'november' => $bugetEntry['november'],
                    'december' => $bugetEntry['december'],
                    'total' => $bugetEntry['total'],
                    'staff_id' => $userId,
                ]);
            }

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $budgetCategory->id,
                'action_type' => "Models\FinBudget",
                'action' => 'Create',
                'log_name' => "Fin Budget created Successfully",
                'description' => "Fin Budget created successfully by {$userInstance->lastname} {$userInstance->firstname}",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, 'Financial Budget created successfully', $budget, 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            logger($th);
            return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

    public function show($id)
    {
        try {
            $budget = FinBudget::with('category')->find($id);
            if (!$budget) {
                return JsonResponser::send(true, 'Record Not Found', null, 200);
            }

            return JsonResponser::send(false, 'Record(s) found successully!', $budget, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function updateBudget(Request $request, $id)
    {
        try {
            $record = FinBudgetCategory::find($id);
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            $userInstance = UserMgtHelper::userInstance();
            $userId = $userInstance->id;

            DB::beginTransaction();

            $budgetCategoryUpdate = $record->update([
                'category_name' => $request->category_name,
                'year' => $request->year,
                'is_manual' => $request->is_manual,
                'slug' => Str::slug($request->category_name),
                'is_draft' => $request->is_published == 1 ? 0 : 1,
                'is_published' => $request->is_published,
                'description' => $request->description,
                'totalSales' => $request->totalSales,
                'totalCostofSales' => $request->totalCostofSales,
                'grossProfit' => $request->grossProfit,
                'totalOtherIncome' => $request->totalOtherIncome,
                'totalExpenses' => $request->totalExpenses,
                'netBeforeTax' => $request->netBeforeTax,
                'totalIncomeTax' => $request->totalIncomeTax,
                'netAfterTax' => $request->netAfterTax,
                'created_by' => $userId,
            ]);

            foreach($request->budgetEntries as $key => $bugetEntry){
                if (isset($bugetEntry['id'])) {
                    $singleBudget = FinBudget::find($bugetEntry['id']);
                    if($singleBudget){
                        $singleBudget->update([
                            'budget_category_id' => $record->id,
                            'account_id' => $bugetEntry['account_id'], 
                            'january' => $bugetEntry['january'],
                            'february' => $bugetEntry['february'],
                            'march' => $bugetEntry['march'],
                            'april' => $bugetEntry['april'],
                            'may' => $bugetEntry['may'],
                            'june' => $bugetEntry['june'],
                            'july' => $bugetEntry['july'],
                            'august' => $bugetEntry['august'],
                            'september' => $bugetEntry['september'],
                            'october' => $bugetEntry['october'],
                            'november' => $bugetEntry['november'],
                            'december' => $bugetEntry['december'],
                            'total' => $bugetEntry['total'],
                            'staff_id' => $userId,
                        ]);
                    }else{
                        return JsonResponser::send(true, 'Record Not Found', null, 200);
                    }
                }else{
                    $budget = FinBudget::create([
                        'budget_category_id' => $record->id,
                        'account_id' =>  $bugetEntry['account_id'],
                        'january'  =>  $bugetEntry['january'],
                        'february' =>   $bugetEntry['february'],
                        'march' => $bugetEntry['march'],
                        'april' => $bugetEntry['april'],
                        'may' => $bugetEntry['may'],
                        'june' => $bugetEntry['june'],
                        'july' => $bugetEntry['july'],
                        'august' => $bugetEntry['august'],
                        'september' => $bugetEntry['september'],
                        'october' => $bugetEntry['october'],
                        'november' => $bugetEntry['november'],
                        'december' => $bugetEntry['december'],
                        'total' => $bugetEntry['total'],
                        'staff_id' => $userId,
                    ]);
                }
            }

            $dataToLog = [
                'causer_id' => $userInstance->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinBudget",
                'action' => 'Update',
                'log_name' => "FinBudget updated successfully",
                'description' => "{$userInstance->firstname} {$userInstance->lastname} updated Budget successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Budget updated successfully", $record, 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function deleteBudgetCategory(Request $request, $id)
    {
        try {
            $record = FinBudgetCategory::where('id', $id)->first();
            if(is_null($record)){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            //delete all budgets for that category
            $allBudgets = FinBudget::where("budget_category_id", $record->id)->get();
            if($allBudgets->isEmpty()){
                return JsonResponser::send(true, 'Record not found', null, 200);
            }

            $allBudgets->each(function ($budget) {
                $budget->delete();
            });

            $user = auth()->user();

            $record->delete();

            $dataToLog = [
                'causer_id' => $user->id,
                'action_id' => $record->id,
                'action_type' => "Models\FinBudget",
                'log_name' => "FinBudget deleted successfully",
                'description' => "{$user->firstname} {$user->lastname} deleted Budget successfully",
            ];

            ProcessAuditLog::storeAuditLog($dataToLog);
            DB::commit();
            return JsonResponser::send(false, "Budget deleted successfully", [], 200);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    private function validateCreateBudgetRequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'budgetEntries' => 'required|array',
                'budgetEntries.*.account_id' => 'required|exists:fin_chart_of_accounts,id',

                'totalSales' => 'required',
                'totalCostofSales' => 'required',
                'grossProfit' => 'required',
                'totalOtherIncome' => 'required',
                'totalExpenses' => 'required',
                'netBeforeTax' => 'required',
                'totalIncomeTax' => 'required',
                'netAfterTax' => 'required',
            ];
        } else {
            $rules = [
                'budgetEntries' => 'required|array',
                'budgetEntries.*.account_id' => 'required|exists:fin_chart_of_accounts,id',

                'totalSales' => 'required',
                'totalCostofSales' => 'required',
                'grossProfit' => 'required',
                'totalOtherIncome' => 'required',
                'totalExpenses' => 'required',
                'netBeforeTax' => 'required',
                'totalIncomeTax' => 'required',
                'netAfterTax' => 'required',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }

    //View Budget
    public function viewBudget($id)
    {
        try {
            $budget = FinBudget::with('category')->find($id);
            if (!$budget) {
                return JsonResponser::send(true, 'Record Not Found', null, 200);
            }

            return JsonResponser::send(false, 'Record(s) found successully!', $budget, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }


    private function validateBudgetRequirementRequest(Request $request)
    {
        if ($request->isMethod('put')) {
            $rules = [
                'category_name' => 'required|string',
                'year' => 'required|integer',
                'is_manual' => 'nullable|boolean',
                'is_published' => 'required|boolean',
                'description' => 'nullable|string',
            ];
        }else{
            $rules =  [
                'category_name' => 'required|string',
                'year' => 'required|integer',
                'is_manual' => 'nullable|boolean',
                'is_published' => 'required|boolean',
                'description' => 'nullable|string',
            ];
        }

        $validate = Validator::make($request->all(), $rules);
        return $validate;
    }

    public function validateBudgetRequirement(Request $request)
    {
        try {
            $validateRules = $this->validateBudgetRequirementRequest($request);
            if ($validateRules->fails()) {
                return JsonResponser::send(true, $validateRules->errors()->first(), $validateRules->errors()->all(), 400);
            }
            return JsonResponser::send(false, "Create Budget Category validated successfully", $request, 200);
        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }

    public function getAllIncomeChartOfAccount()
    {
        try {
            // $records = FinChartOfAccount::with('accountType')->get();

            $records = FinChartOfAccount::whereHas('accountType', function ($query) {
                $query->where('name', 'Income');
            })->get();

            if(is_null($records)){
                return JsonResponser::send(true, "Record not found", [], 400);
            }
            return JsonResponser::send(false, "Record found sucessfully", $records, 200);
        } catch (\Throwable $error) {
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }

    public function getAllExpenseChartOfAccount()
    {
        try {

            $records = FinChartOfAccount::whereHas('accountType', function ($query) {
                $query->where('slug', 'expense');
            })->get();
            return JsonResponser::send(false, "Record found sucessfully", $records, 200);
        } catch (\Throwable $error) {
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }


    public function getAllSalesChartOfAccount()
    {
        try {

            $records = FinChartOfAccount::whereHas('subCategory', function ($query) {
                $query->where('slug', 'sales');
            })->get();
            return JsonResponser::send(false, "Record found sucessfully", $records, 200);
        } catch (\Throwable $error) {
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }

    public function getAllIncomeTaxExpenseChartOfAccount()
    {
        try {

            $records = FinChartOfAccount::whereHas('subCategory', function ($query) {
                $query->where('slug', 'income-tax-expense');
            })->get();
            return JsonResponser::send(false, "Record found sucessfully", $records, 200);
        } catch (\Throwable $error) {
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }


    public function accountExpenseExceptCOGSAndIncomeTax()
    {
        try {

            $otherExpense = FinChartOfAccount::whereHas('subCategory', function ($query) {
                $query->where('slug', '!=', 'operating-expenses');
            })
            ->whereHas('accountCategory', function ($query) {
                $query->where('slug', 'operating-expenses');
            })
            ->get();

            return JsonResponser::send(false, "Record(s) found successfully", $otherExpense, 200);

        } catch (\Throwable $error) {
            logger($error);
            return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
        }
    }

    public function getAllCostOfSalesChartOfAccount()
    {
        try {

            $records = FinChartOfAccount::whereHas('subCategory', function ($query) {
                $query->where('slug', 'cost-of-sales');
            })->get();
            return JsonResponser::send(false, "Record found sucessfully", $records, 200);
        } catch (\Throwable $error) {
            return JsonResponser::send(true, $error->getMessage(), null, 500);
        }
    }

     //View Budget Category
     public function viewBudgetCategory($id)
     {
         try {
             $budgetCategory = FinBudgetCategory::with('budgets', 'budgets.chartOfAccount')->find($id);
             if (is_null($budgetCategory)) {
                 return JsonResponser::send(true, 'Record Not Found', null, 200);
             }
 
             return JsonResponser::send(false, 'Record(s) found successully!', $budgetCategory, 200);
         } catch (\Throwable $error) {
             logger($error);
             return JsonResponser::send(true, 'Internal server error', $error->getMessage(), 500);
         }
     }


}
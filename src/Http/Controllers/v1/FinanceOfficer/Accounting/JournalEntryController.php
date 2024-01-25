<?php

namespace SbscPackage\Finance\Http\Controllers\v1\FinanceOfficer\Accounting;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller as BaseController;
use Maatwebsite\Excel\Facades\Excel;
use SbscPackage\Finance\Exports\Accounting\JournalEntryExport;
use SbscPackage\Finance\Helpers\ProcessAuditLog;
use SbscPackage\Finance\Helpers\UserMgtHelper;
use SbscPackage\Finance\Models\Accounting\FinJournalEntry;
use SbscPackage\Finance\Responser\JsonResponser;

class JournalEntryController extends BaseController
{

    // All Journal Entries
    public function allJournalEntries(Request $request)
    {
        $searchParams = $request->search_param;
        $oldToNewSearchParams = $request->date_old_to_new;
        $newToOldSearchParams = $request->date_new_to_old;
        $export = $request->export;

        try {
            $record = FinJournalEntry::with("accountEntries", "accountEntries.account", "accountEntries.profitCenter")
                ->when($searchParams, function ($query, $searchParams) use ($request) {
                    return $query->whereHas('accountEntries', function($query) use ($searchParams) {
                        return $query->where('credit_amount', $searchParams)
                            ->orWhere('debit_amount', $searchParams);  
                    })
                    ->orwhereHas('accountEntries.accountSubcategory', function($query) use ($searchParams) {
                        return $query->where('name', 'LIKE', '%' . $searchParams . '%')
                            ->orWhere('ref_code', 'LIKE', '%' . $searchParams . '%');  
                    });
                })->when($oldToNewSearchParams, function ($query) {
                    return $query->orderBy('id', 'ASC');
                })->when($newToOldSearchParams, function ($query) {
                    return $query->orderBy('id', 'DESC');
                })->orderBy('created_at', 'DESC')->paginate(10);

            if ($record->isEmpty()) {
                return JsonResponser::send(true, 'Record not found', null, 200);
            }
            
            $record->each(function ($entry) {
                $entry->credit_amount_sum = $entry->accountEntries->sum('credit_amount');
                $entry->debit_amount_sum = $entry->accountEntries->sum('debit_amount');
                $entry->total_amount = $entry->credit_amount_sum + $entry->debit_amount_sum;
            });

            if ($export) {
                return Excel::download(new JournalEntryExport($record), 'journalentryreportdata.xlsx');
            }

            return JsonResponser::send(false, 'Record(s) found successfully', $record, 200);
        } catch (\Throwable $th) {
            logger($th);
         return JsonResponser::send(true, $th->getMessage(), [], 500);
        }
    }

}
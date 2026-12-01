<?php

namespace Damoscky\AccountingFinance\Jobs;

use App\Helpers\ProcessAuditLog;
use Damoscky\AccountingFinance\Mail\Finance\FinPaymentAdviceInvoiceEmail;
use App\Models\Finance\Invoice;
use App\Models\Finance\InvoiceHistory;
use App\Models\Finance\InvoiceProduct;
use App\Models\Inventory\InventoryProduct;
use App\Models\User;
use App\Responser\JsonResponser;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendRemittanceInvoiceEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $data;
    public $attachments;
    public $recipients;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data, $attachments, $recipients)
    {
        $this->data = $data;
        $this->attachments = $attachments;
        $this->recipients = $recipients;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        foreach ($this->recipients as $recipient) {
            Mail::to($recipient)
                ->send(new RemittanceInvoiceEmail($this->data, $this->attachments));
        }
    }
}

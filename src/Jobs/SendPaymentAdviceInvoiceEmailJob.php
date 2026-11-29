<?php

namespace Damoscky\AccountingFinance\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Damoscky\AccountingFinance\Mail\PaymentAdviceInvoiceMail;

class SendPaymentAdviceInvoiceEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $data;
    protected $proofOfPaymentKeyUrl;
    protected $emails;

    /**
     * Create a new job instance.
     *
     * @param $data
     * @param $proofOfPaymentKeyUrl
     * @param $emails
     */
    public function __construct($data, $proofOfPaymentKeyUrl, $emails)
    {
        $this->data = $data;
        $this->proofOfPaymentKeyUrl = $proofOfPaymentKeyUrl;
        $this->emails = $emails;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        foreach ($this->emails as $email) {
            Mail::to($email)->send(new PaymentAdviceInvoiceMail($this->data, $this->proofOfPaymentKeyUrl));
        }
        
    }
}

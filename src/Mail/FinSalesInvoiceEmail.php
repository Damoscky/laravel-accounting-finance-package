<?php

namespace Damoscky\AccountingFinance\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FinSalesInvoiceEmail extends Mailable
{
    use Queueable, SerializesModels;

    protected $data;

    /**
     * Create a new message instance.
     *
     * @param $data
     * @param $proofOfPaymentKeyUrl
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $data = $this->data;
        
        return $this->view('financeofficer.salesinvoice.sales_invoice_email')
        ->subject(env('APP_NAME').' - '.'Financial Sales Invoice')
        ->attach($data, [
            'as' => 'salesinvoice.pdf',
            'mime' => 'application/pdf',
        ]);
    }
}

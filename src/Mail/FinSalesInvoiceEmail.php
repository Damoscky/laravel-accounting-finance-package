<?php

namespace SbscPackage\Finance\Mail;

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
        return $this->view('email.sales_invoice_email')
        ->subject(env('APP_NAME').' - '.'Financial Sales Invoice')
        ->with([
            'data' => $this->data,
        ]);
    }
}

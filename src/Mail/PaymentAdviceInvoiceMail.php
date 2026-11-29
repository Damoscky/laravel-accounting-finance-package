<?php

namespace Damoscky\AccountingFinance\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentAdviceInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    protected $data;
    protected $proofOfPaymentKeyUrl;

    /**
     * Create a new message instance.
     *
     * @param $data
     * @param $proofOfPaymentKeyUrl
     */
    public function __construct($data, $proofOfPaymentKeyUrl)
    {
        $this->data = $data;
        $this->proofOfPaymentKeyUrl = $proofOfPaymentKeyUrl;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->view('email.payment_advice_invoice')
                    ->with([
                        'data' => $this->data,
                        'proofOfPaymentKeyUrl' => $this->proofOfPaymentKeyUrl
                    ])
                    ->subject('Your Remittance Invoice')
                    ->attach($this->proofOfPaymentKeyUrl);
    }
}

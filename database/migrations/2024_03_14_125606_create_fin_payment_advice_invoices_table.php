<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinPaymentAdviceInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fin_payment_advice_invoices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('payment_advice_id');
            $table->unsignedBigInteger('purchase_invoice_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->double('invoice_amount', 15, 2)->default(0.00);
            $table->double('amount_due', 15, 2)->default(0.00);
            $table->double('amount_to_be_paid', 15, 2)->default(0.00);
            $table->foreign('payment_advice_id')->references('id')->on('fin_payment_advices')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_payment_advice_invoices');
    }
};

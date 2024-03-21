<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinPaymentAdvicesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fin_payment_advices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('remittance_adviceId')->nullable();
            $table->date('issued_date')->nullable();
            $table->mediumText('comment')->nullable();
            $table->longText('file')->nullable();
            $table->mediumText('other_documents')->nullable();
            $table->mediumText('signature')->nullable();
            $table->text('emails')->nullable();
            $table->string('share_status')->default('Draft')->comment("Draft, Sent, Approval Pending");
            $table->string('purchase_invoice_type')->default('Single')->comment("Single, Multiple, Advance Payment");
            $table->double('total_outstanding', 15, 2)->default(0.00);
            $table->double('value', 15, 2)->default(0.00);
            $table->integer('total_invoice_selected')->default(1);

            $table->mediumText('proof_of_payment')->nullable();
            $table->double('naira_equivalent', 15, 2)->default(0.00);
            $table->double('currency_amount', 15, 2)->default(0.00);
            
            //In cases of advance payment, bank_id transactionID, paymentID, payment_method, description are needed
            $table->string('transactionID')->nullable();
            $table->text('paymentID')->nullable();
            $table->string('payment_method')->nullable()->comment("Cash, Bank Deposit, Cheque, Card, Transfer");
            $table->text('description')->nullable();
            $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');            
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_payment_advices');
    }
};

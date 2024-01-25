<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fin_receipt_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('receipt_id');
            $table->unsignedBigInteger('staff_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->string('receiptID')->nullable();
            $table->date('issued_date')->nullable();
            $table->mediumText('comment')->nullable();
            $table->text('shipping_address')->nullable();
            $table->text('billing_address')->nullable();
            $table->longText('file')->nullable();
            $table->mediumText('signature')->nullable();
            $table->longText('email')->nullable();
            $table->string('share_status')->default('Draft')->comment("Draft, Sent, Approval Pending");
            $table->string('type')->default('Single')->comment("Single, Multiple, Advance Payment");
            $table->double('value', 20, 2)->default(0.00);
            $table->double('balance', 20, 2)->default(0.00);
            $table->mediumText('proof_of_payment')->nullable();

            //In cases of advance payment, bank_id transactionID, paymentID, payment_method, description are needed
            $table->string('transactionID')->nullable();
            $table->text('paymentID')->nullable();
            $table->string('payment_method')->nullable()->comment("Cash, Bank Deposit, Cheque, Card, Transfer");
            $table->text('description')->nullable();
            
            $table->foreign('invoice_id')->references('id')->on('fin_sales_invoices')->onDelete('cascade');
            $table->foreign('receipt_id')->references('id')->on('fin_receipts')->onDelete('cascade');
            $table->foreign('section_id')->references('id')->on('fin_sections')->onDelete('cascade');
            $table->foreign('bank_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_receipt_histories');
    }
};

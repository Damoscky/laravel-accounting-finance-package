<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinSalesReceiptsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fin_sales_receipts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('fin_section_id')->nullable();
            $table->unsignedBigInteger('fin_chart_of_account_id')->nullable();
            $table->string('receipt_Id')->nullable();
            $table->date('issued_date')->nullable();
            $table->mediumText('comment')->nullable();
            $table->longText('file')->nullable();
            $table->mediumText('other_documents')->nullable();
            $table->mediumText('signature')->nullable();
            $table->text('emails')->nullable();
            $table->string('base_currency')->nullable();
            $table->string('transaction_currency')->nullable();

            $table->string('share_status')->default('Draft')->comment("Draft, Sent, Approval Pending");
            $table->string('receipt_invoice_type')->default('Single')->comment("Single, Multiple, Advance Payment");
            
            $table->double('value', 15, 2)->default(0.00);
            $table->integer('total_invoice_selected')->default(1);

            $table->mediumText('proof_of_payment')->nullable();
            $table->double('naira_equivalent', 15, 2)->default(0.00);
            $table->double('currency_amount', 15, 2)->default(0.00);
            
            //In cases of advance payment, bank_id transactionID, paymentID, payment_method, description are needed
            $table->string('transactionId')->nullable();
            $table->text('paymentId')->nullable();
            $table->string('payment_method')->nullable()->comment("Cash, Bank Deposit, Cheque, Card, Transfer");
            $table->foreign('fin_section_id')->references('id')->on('fin_sections')->onDelete('set null');
            $table->foreign('fin_chart_of_account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('set null');
            $table->foreign('customer_id')->references('id')->on('institutions')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');            
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_sales_receipts');
    }
};

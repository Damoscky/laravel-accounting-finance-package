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
        Schema::create('fin_purchase_invoice_payments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('purchase_invoice_id')->nullable();
            $table->unsignedBigInteger('profit_center_id')->nullable();
            $table->unsignedBigInteger('purchase_invoice_payment_group_id');
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedBigInteger('bank_id');
            $table->string('transactionID')->nullable();
            $table->text('paymentID')->nullable();
            $table->string('payment_method')->nullable()->comment("Cash, Bank Deposit, Cheque, Card, Transfer");
            $table->string('status')->default('Not Overdue')->comment("Not Overdue, Overdue");
            $table->string('payment_status')->default('Paid')->comment("Unpaid, Paid, Partial Payment, Bad Debt");
            
            $table->double('invoice_amount', 15, 2)->default(0.00);
            $table->double('amount_paid', 15, 2)->default(0.00);
            $table->double('amount_due', 15, 2)->default(0.00);
            $table->double('amount_to_pay', 15, 2)->default(0.00);
            $table->mediumText('proof_of_payment')->nullable();

            // $table->foreign('purchase_invoice_payment_group_id')->references('id')->on('fin_purchase_invoice_payment_groups')->onDelete('cascade');
            $table->foreign('purchase_invoice_id')->references('id')->on('procurement_vendor_payments')->onDelete('cascade');
            $table->foreign('profit_center_id')->references('id')->on('fin_sections')->onDelete('cascade');
            $table->foreign('bank_id')->references('id')->on('fin_banks')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('set null');
            $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_purchase_invoice_payments');
    }
};

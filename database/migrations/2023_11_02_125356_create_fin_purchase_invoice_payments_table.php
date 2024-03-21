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
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('staff_id');
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable()->comment("still an account");
            $table->string('transactionID')->nullable();
            $table->text('paymentID')->nullable();
            $table->string('payment_method')->nullable()->comment("Cash, Bank Deposit, Cheque, Card, Transfer");
            $table->text('description')->nullable();
            $table->double('sub_total', 15, 2)->default(0.00);
            $table->double('shipping_charge', 15, 2)->default(0.00);
            $table->double('order_amount', 15, 2)->default(0.00);
            $table->string('status')->default('Not Overdue')->comment("Not Overdue, Overdue");
            $table->string('payment_status')->default('Unpaid')->comment("Unpaid, Paid, Partial Payment, Bad Debt");
            $table->double('amount_paid', 15, 2)->default(0.00);
            $table->double('amount_due', 15, 2)->default(0.00);
            $table->mediumText('proof_of_payment')->nullable();
            $table->mediumText('other_documents')->nullable();
            $table->mediumText('reason')->nullable();
            $table->foreign('purchase_invoice_id')->references('id')->on('procurement_details_vendors')->onDelete('cascade');
            $table->foreign('profit_center_id')->references('id')->on('fin_profit_centers')->onDelete('cascade');
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('bank_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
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

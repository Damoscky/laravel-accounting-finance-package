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
        Schema::create('fin_sales_invoice_payments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('profit_center_id')->nullable();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('staff_id');
            // $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unsignedBigInteger('account_id')->nullable();

            $table->string('transactionID')->nullable();
            $table->text('paymentID')->nullable();
            $table->string('payment_method')->nullable()->comment("Cash, Bank Deposit, Cheque, Card, Transfer");
            $table->text('description')->nullable();

            $table->double('sub_total', 20, 2)->default(0.00);
            $table->double('shipping_charge', 20, 2)->default(0.00);
            $table->double('amount_billable', 20, 2)->default(0.00);
            $table->string('status')->default('Not Overdue')->comment("Not Overdue, Overdue");
            $table->string('payment_status')->default('Unpaid')->comment("Unpaid, Paid, Partial Payment, Bad Debt");
            $table->double('amount_paid', 20, 2)->default(0.00);
            $table->double('amount_due', 20, 2)->default(0.00);
            $table->mediumText('proof_of_payment')->nullable();
            $table->mediumText('reason')->nullable();
            $table->foreign('invoice_id')->references('id')->on('fin_sales_invoices')->onDelete('cascade');
            $table->foreign('profit_center_id')->references('id')->on('fin_profit_centers')->onDelete('cascade');
            // $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('bank_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            // $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            // $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_sales_invoice_payments');
    }
};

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
        Schema::create('fin_sales_invoice_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('profit_center_id');
            $table->unsignedBigInteger('staff_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('account_id')->nullable();
            $table->string('invoiceID')->nullable();
            $table->date('issued_date')->nullable();
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();
            $table->string('share_status')->default('Draft')->comment("Draft, Sent, Approval Pending");
            $table->double('amount_billable', 15, 2)->default(0.00);
            $table->string('status')->default('Not Overdue')->comment("Not Overdue, Overdue");
            $table->string('payment_status')->default('Unpaid')->comment("Unpaid, Paid, Partial Payment, Bad Debt");
            $table->double('amount_paid', 15, 2)->default(0.00);
            $table->double('amount_due', 15, 2)->default(0.00);
            $table->double('naira_equivalent', 15, 2)->default(0.00);
            $table->double('currency_default', 3, 2)->default(1.00);
            $table->double('currency_amount', 15, 2)->default(0.00);
            $table->double('shipping_charge', 15, 2)->default(0.00);
            $table->double('transaction_value', 15, 2)->default(0.00);
            $table->mediumText('reason')->nullable(); 
            $table->string('is_recurring')->nullable()->default("false");
            $table->string('is_voided')->nullable()->default("false");
            $table->string('reoccurring_option')->default('none')->comment("none, 1day, 7days, 14days, 30days, 365days, custom");
            $table->double('reoccurring_figure', 15, 2)->default(0.00);
            $table->date('reoccurring_start_date')->nullable();
            $table->date('reoccurring_schedule_date')->nullable();
            $table->date('reoccurring_due_date')->nullable();
            $table->text('shipping_address')->nullable();
            $table->text('billing_address')->nullable();
            $table->longText('file')->nullable();
            $table->mediumText('signature')->nullable();
            $table->longText('email')->nullable();
            $table->foreign('profit_center_id')->references('id')->on('fin_profit_centers')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('fin_sales_invoices')->onDelete('cascade');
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
        Schema::dropIfExists('fin_sales_invoice_histories');
    }
};

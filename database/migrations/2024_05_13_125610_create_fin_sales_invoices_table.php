<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinSalesInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fin_sales_invoices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('sales_order_id')->nullable();
            $table->unsignedBigInteger('fin_section_id')->nullable();
            $table->unsignedBigInteger('fin_chart_of_account_id')->nullable();
            $table->string('sales_InvoiceId')->nullable();
            $table->date('issued_date')->nullable();
            $table->date('due_date')->nullable();
            $table->text('comment')->nullable();
            $table->string('base_currency')->nullable();
            $table->string('transaction_currency')->nullable();
            $table->longText('file')->nullable();
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->decimal('amount_due', 15, 2)->default(0.00);
            $table->decimal('sub_total', 15, 2)->default(0.00);
            $table->decimal('shipping_charge', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->mediumText('other_documents')->nullable();
            $table->mediumText('signature')->nullable();
            $table->text('emails')->nullable();
            $table->string('status')->default('Draft')->comment("Draft, Sent, Approval Pending, Paid");
            $table->text('paymentId')->nullable();
            $table->string('repeat_option')->nullable();
            $table->date('recurring_start_date')->nullable();
            $table->date('recurring_end_date')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->string('payment_method')->nullable()->comment("Cash, Bank Deposit, Cheque, Card, Transfer");

            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('institutions')->onDelete('cascade');
            $table->foreign('sales_order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->foreign('fin_section_id')->references('id')->on('fin_sections')->onDelete('set null');
            $table->foreign('fin_chart_of_account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('set null');
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_sales_invoices');
    }
};

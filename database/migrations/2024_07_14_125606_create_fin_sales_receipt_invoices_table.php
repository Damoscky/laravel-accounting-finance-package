<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinSalesReceiptInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fin_sales_receipt_invoices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('sales_receipt_id');
            $table->unsignedBigInteger('sales_invoice_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->double('invoice_amount', 15, 2)->default(0.00);
            $table->double('amount_due', 15, 2)->default(0.00);
            $table->double('amount_to_be_paid', 15, 2)->default(0.00);
            $table->foreign('sales_receipt_id')->references('id')->on('fin_sales_receipts')->onDelete('cascade');
            $table->foreign('sales_invoice_id')->references('id')->on('fin_sales_invoices')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_sales_receipt_invoices');
    }
};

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
        Schema::create('fin_receipt_invoices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('receipt_id');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('staff_id');
            $table->foreign('receipt_id')->references('id')->on('fin_receipts')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('fin_sales_invoices')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_receipt_invoices');
    }
};

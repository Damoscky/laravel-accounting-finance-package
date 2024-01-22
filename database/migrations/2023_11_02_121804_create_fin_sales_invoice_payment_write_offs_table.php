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
        Schema::create('fin_sales_invoice_payment_write_offs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('inventory_id');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('invoice_payment_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('staff_id');
            $table->string('operating_expense')->default('Bad Debt');
            // $table->foreign('inventory_id')->references('id')->on('inventories')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('fin_sales_invoices')->onDelete('cascade');
            $table->foreign('invoice_payment_id')->references('id')->on('fin_sales_invoice_payments')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            // $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->text('reason');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_sales_invoice_payment_write_offs');
    }
};

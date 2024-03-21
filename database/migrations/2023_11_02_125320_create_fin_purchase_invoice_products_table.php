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
        Schema::create('fin_purchase_invoice_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('inventory_id');
            $table->unsignedBigInteger('purchase_invoice_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->bigInteger('quantity')->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->decimal('sum_total', 15, 2)->default(0.00);
            $table->decimal('vat', 5, 2)->default(0.00);
            $table->longText('email')->nullable();
            $table->unsignedBigInteger('staff_id');
            $table->foreign('inventory_id')->references('id')->on('inventory_products')->onDelete('cascade');            
            $table->foreign('purchase_invoice_id')->references('id')->on('procurement_details_vendors')->onDelete('cascade');            
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade'); 
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_purchase_invoice_products');
    }
};

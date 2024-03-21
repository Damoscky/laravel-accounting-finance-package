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
        Schema::create('fin_remittance_advice_invoices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('remittance_advice_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('purchase_invoice_id');
            $table->unsignedBigInteger('staff_id');
            $table->foreign('purchase_invoice_id')->references('id')->on('procurement_details_vendors')->onDelete('cascade');            
            $table->foreign('remittance_advice_id')->references('id')->on('fin_remittance_advice')->onDelete('cascade');            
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
        Schema::dropIfExists('fin_remittance_advice_invoices');
    }
};

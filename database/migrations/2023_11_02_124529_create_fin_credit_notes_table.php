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
        Schema::create('fin_credit_notes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('sales_return_id');
            $table->unsignedBigInteger('staff_id');
            $table->string('creditNoteID')->nullable();
            $table->double('amount', 15,2)->nullable();
            $table->string('approval_status')->nullable()->default("Pending")->comment("Pending, Approved");
            $table->string('is_issued')->default("false")->comment("true, false");
            $table->foreign('invoice_id')->references('id')->on('fin_sales_invoices')->onDelete('cascade');
            $table->foreign('sales_return_id')->references('id')->on('sales_returns')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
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
        Schema::dropIfExists('fin_credit_notes');
    }
};

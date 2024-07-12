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
        Schema::create('fin_reconciliation_mains', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id');
            $table->string('reconciliationID')->nullable();
            $table->string('reconciledEntriesCount')->nullable();
            $table->string('discrepanciesCount')->nullable();
            $table->string('bankstatementWithdrawalsCount')->nullable();
            $table->string('bankstatementWithdrawalsAmountSum')->nullable();
            $table->string('bankstatementLodgmentsCount')->nullable();
            $table->string('bankstatementLodgmentsAmountSum')->nullable();
            $table->string('bankTransactionIncomeCount')->nullable();
            $table->string('bankTransactionIncomeSumAmount')->nullable();
            $table->string('bankTransactionExpenseCount')->nullable();
            $table->string('bankTransactionExpenseSumAmount')->nullable();
            $table->string('differenceCreditAmount')->nullable();
            $table->string('differenceDebitAmount')->nullable();
            $table->string('noDualReflectionEntriesCount')->nullable();
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_reconciliation_mains');
    }
};

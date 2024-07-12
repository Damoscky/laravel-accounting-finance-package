<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReconciliationBankStatementDiscrepanciesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('fin_reconciliation_bank_stmt_discrepancies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('reconciliation_id');
            $table->string('transaction_id');
            $table->string('transaction_date')->nullable();
            $table->string('referenceID')->nullable();
            $table->string('value_date')->nullable();
            $table->string('withdrawals')->nullable();
            $table->string('lodgments')->nullable();
            $table->foreign('reconciliation_id')->references('id')->on('fin_reconciliation_mains')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('fin_reconciliation_bank_stmt_discrepancies');
    }
}

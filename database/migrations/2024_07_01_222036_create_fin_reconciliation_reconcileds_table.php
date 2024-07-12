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
        Schema::create('fin_reconciliation_reconcileds', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('reconciliation_id');
            $table->string('bank_transaction_id')->nullable();
            $table->string('transaction_date')->nullable();
            $table->string('reference_id')->nullable();
            $table->string('value_date')->nullable();
            $table->string('withdrawals')->nullable();
            $table->string('lodgments')->nullable();

            $table->string('account_transaction_id')->nullable();
            $table->string('account_id')->nullable();
            $table->string('profit_center_id')->nullable();
            $table->string('type')->nullable();
            $table->foreign('reconciliation_id')->references('id')->on('fin_reconciliation_mains')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_reconciliation_reconcileds');
    }
};

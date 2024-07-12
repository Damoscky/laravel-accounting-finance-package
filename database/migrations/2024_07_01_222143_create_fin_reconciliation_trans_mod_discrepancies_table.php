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
        Schema::create('fin_reconciliation_trans_mod_discrepancies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('reconciliation_id');
            $table->unsignedBigInteger('transaction_id');
            $table->string('transaction_date')->nullable();
            $table->string('reference_id')->nullable();
            $table->string('type')->nullable();
            $table->string('amount')->nullable();
            $table->foreign('reconciliation_id')->references('id')->on('fin_reconciliation_mains')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_reconciliation_trans_mod_discrepancies');
    }
};

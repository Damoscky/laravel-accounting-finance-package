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
        Schema::create('fin_account_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('profit_center_id')->nullable();
            $table->unsignedBigInteger('transaction_group_id')->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->date('transaction_date');
            $table->string('transactionID')->nullable();
            $table->string('referenceID')->nullable();
            $table->string('mainBank')->nullable()->comment("true, false");
            $table->integer('tag')->nullable();
            $table->string('type')->nullable()->comment('expense', 'income');
            $table->string('category')->nullable()->comment('deposit', 'transfer', 'others',);
            $table->double('amount', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->text('mode_of_payment')->nullable()->comment('cash', 'bank transfer', 'credit/debit card', 'cheque');
            $table->foreign('account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade'); 
            $table->foreign('profit_center_id')->references('id')->on('fin_sections')->onDelete('cascade'); 
            $table->foreign('transaction_group_id')->references('id')->on('fin_transaction_groups')->onDelete('cascade'); 
            $table->foreign('journal_entry_id')->references('id')->on('fin_journal_entries')->onDelete('cascade'); 
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_account_transactions');
    }
};

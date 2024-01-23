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
        Schema::create('fin_account_entries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('journal_entry_id');
            $table->unsignedBigInteger('profit_center_id');
            $table->unsignedBigInteger('staff_id');
            $table->date('date')->nullable();
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->string('type')->nullable();
            $table->double('credit_amount', 20, 2)->nullable();
            $table->double('debit_amount', 20, 2)->nullable();
            $table->foreign('journal_entry_id')->references('id')->on('finance_journal_entries')->onDelete('cascade');
            $table->foreign('profit_center_id')->references('id')->on('profit_centers')->onDelete('cascade');
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_account_entries');
    }
};

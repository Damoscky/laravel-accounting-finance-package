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
        Schema::create('fin_profit_center_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('profit_center_id');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->string('type')->nullable()->comment('expense', 'cost', 'revenue', 'sales');
            $table->double('amount', 20, 2)->default(0.00);
            $table->date('date');
            $table->foreign('account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('profit_center_id')->references('id')->on('fin_profit_centers')->onDelete('cascade');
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
        Schema::dropIfExists('fin_profit_center_transactions');
    }
};

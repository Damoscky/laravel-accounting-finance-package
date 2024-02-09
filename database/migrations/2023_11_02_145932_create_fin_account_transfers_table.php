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
        Schema::create('fin_account_transfers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('journal_entry_id');
            $table->unsignedBigInteger('from_account_id'); //single account in chart of account
            $table->unsignedBigInteger('to_account_id'); //single account in chart of account
            $table->unsignedBigInteger('staff_id');
            $table->unsignedBigInteger('profit_center_id')->nullable();
            $table->string('transferID')->nullable();
            $table->date('transaction_date')->nullable();
            $table->double('amount', 15, 2)->default(0.00);
            $table->text('description')->nullable();
            $table->string('referenceID')->nullable();
            $table->string('is_complete')->default("true")->nullable();
            $table->foreign('from_account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('to_account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('journal_entry_id')->references('id')->on('fin_journal_entries')->onDelete('cascade');
            $table->foreign('profit_center_id')->references('id')->on('fin_sections')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_account_transfers');
    }
};

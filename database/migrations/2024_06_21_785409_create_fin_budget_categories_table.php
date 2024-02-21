<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinBudgetCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('fin_budget_categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('category_name')->nullable();
            $table->year('year')->nullable();
            $table->boolean('is_manual')->default(true)->nullable();
            $table->boolean('is_draft')->default(true)->nullable();
            $table->boolean('is_published')->default(false)->nullable();
            $table->string('slug');
            $table->mediumText('description')->nullable();
            $table->double('totalSales', 15, 2)->default(0.00)->nullable();
            $table->double('totalCostofSales', 15, 2)->default(0.00)->nullable();
            $table->double('grossProfit', 15, 2)->default(0.00)->nullable();
            $table->double('totalOtherIncome', 15, 2)->default(0.00)->nullable();
            $table->double('totalExpenses', 15, 2)->default(0.00)->nullable();
            $table->double('netBeforeTax', 15, 2)->default(0.00)->nullable();
            $table->double('totalIncomeTax', 15, 2)->default(0.00)->nullable();
            $table->double('netAfterTax', 15, 2)->default(0.00)->nullable();
            $table->boolean('is_active')->nullable()->default(true);
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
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
        Schema::dropIfExists('fin_budget_categories');
    }
}

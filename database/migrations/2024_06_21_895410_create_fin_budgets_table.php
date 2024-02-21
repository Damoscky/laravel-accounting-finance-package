<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinBudgetsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('fin_budgets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('budget_category_id')->nullable();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->double('january', 15, 2)->default(0.00)->nullable();
            $table->double('february', 15, 2)->default(0.00)->nullable();
            $table->double('march', 15, 2)->default(0.00)->nullable();
            $table->double('april', 15, 2)->default(0.00)->nullable();
            $table->double('may', 15, 2)->default(0.00)->nullable();
            $table->double('june', 15, 2)->default(0.00)->nullable();
            $table->double('july', 15, 2)->default(0.00)->nullable();
            $table->double('august', 15, 2)->default(0.00)->nullable();
            $table->double('september', 15, 2)->default(0.00)->nullable();
            $table->double('october', 15, 2)->default(0.00)->nullable();
            $table->double('november', 15, 2)->default(0.00)->nullable();
            $table->double('december', 15, 2)->default(0.00)->nullable();
            $table->double('total', 15, 2)->default(0.00)->nullable();

            $table->foreign('account_id')->references('id')->on('fin_chart_of_accounts')->onDelete('cascade');
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('budget_category_id')->references('id')->on('fin_budget_categories')->onDelete('cascade');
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
        Schema::dropIfExists('fin_budgets');
    }
}

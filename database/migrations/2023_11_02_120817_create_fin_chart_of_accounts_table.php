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
        Schema::create('fin_chart_of_accounts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('account_type_id');
            $table->unsignedBigInteger('account_category_id');
            $table->unsignedBigInteger('account_sub_category_id');
            $table->unsignedBigInteger('edited_by')->nullable();
            $table->string('name');
            $table->string('account_number')->unique();
            $table->string('reference_code')->unique();
            $table->text('description')->nullable();
            $table->date('balance_date')->nullable();
            $table->string('slug')->nullable();
            $table->string('currency')->nullable();
            $table->double('opening_balance', 20, 2);
            $table->double('balance', 20, 2)->default(0.00)->nullable();
            $table->string('is_active')->default("true");
            $table->string('is_hidden')->default("false")->nullable();
            $table->string('is_default')->default("false")->nullable();
            $table->foreign('account_type_id')->references('id')->on('fin_account_types')->onDelete('cascade');   
            $table->foreign('account_category_id')->references('id')->on('fin_account_categories')->onDelete('cascade');   
            $table->foreign('account_sub_category_id')->references('id')->on('fin_account_sub_categories')->onDelete('cascade');
            $table->unsignedBigInteger('company_id');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_chart_of_accounts');
    }
};

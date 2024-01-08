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
        Schema::create('fin_account_sub_categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('account_type_id');
            $table->unsignedBigInteger('account_category_id');
            $table->unsignedBigInteger('company_id');
            $table->string('name');
            $table->integer('ref_code')->nullable();
            $table->text('description')->nullable();
            $table->text('slug')->nullable();
            $table->foreign('account_type_id')->references('id')->on('fin_account_types')->onDelete('cascade');
            $table->foreign('account_category_id')->references('id')->on('fin_account_categories')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->string('is_default')->default("false")->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_account_sub_categories');
    }
};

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
        Schema::create('fin_profit_centers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('profitcenterID')->nullable();
            $table->text('address')->nullable();
            $table->foreign('section_id')->references('id')->on('fin_sections')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_profit_centers');
    }
};

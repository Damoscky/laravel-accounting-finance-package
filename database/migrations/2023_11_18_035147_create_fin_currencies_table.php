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
        Schema::create('fin_currencies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('rate_name')->nullable();
            $table->string('precision')->nullable();
            $table->string('symbol')->nullable();
            $table->string('symbol_position')->nullable();
            $table->string('decimal_mark')->nullable();
            $table->string('thousands_separator')->nullable();
            $table->boolean('automated_configuration')->default(true);
            $table->boolean('manual_rate')->default(true);
            $table->decimal('currency', 15, 2)->default(0.00);
            $table->string('currency_rate')->nullable();
            $table->string('is_active')->default("True");
            $table->foreign('staff_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_currencies');
    }
};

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
        Schema::create('fin_default_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('account')->nullable();
            $table->string('currency')->nullable();
            $table->string('income_catgory')->nullable();
            $table->string('expense_category')->nullable();
            $table->string('tax')->nullable();
            $table->string('language')->nullable();
            $table->string('record_per_page')->nullable();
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
        Schema::dropIfExists('fin_default_settings');
    }
};

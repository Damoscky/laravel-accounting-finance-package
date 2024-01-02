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
        Schema::create('fin_companies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('companyID')->nullable();
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('email')->nullable();
            $table->string('tax_number')->nullable();
            $table->string('currency')->nullable();
            $table->string('symbol')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('tag_line')->nullable();
            $table->string('rc_number')->nullable();
            $table->string('address')->nullable();
            $table->mediumText('logo')->nullable();
            $table->string('status')->default("Active");
            $table->string('is_default')->default("False");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_companies');
    }
};

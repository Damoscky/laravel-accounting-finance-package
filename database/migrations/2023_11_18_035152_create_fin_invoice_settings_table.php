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
        Schema::create('fin_invoice_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('number_prefix')->nullable();
            $table->string('number_digit')->nullable();
            $table->string('next_number')->nullable();
            $table->string('payment_terms')->nullable();
            $table->string('title')->nullable();
            $table->string('subheading')->nullable();
            $table->string('address')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('email_address')->nullable();
            $table->text('terms_condition')->nullable();
            $table->text('footer')->nullable();
            $table->text('template')->default("Default")->comment("Default, Classic, Modern");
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
        Schema::dropIfExists('fin_invoice_settings');
    }
};

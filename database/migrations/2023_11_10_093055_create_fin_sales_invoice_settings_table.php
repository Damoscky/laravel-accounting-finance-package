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
        Schema::create('fin_sales_invoice_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('invoice_prefix')->nullable();
            $table->integer('number_digit')->nullable();
            $table->integer('number_prefix')->nullable();
            $table->string('payment_term')->nullable();
            $table->string('invoice_title')->nullable();
            $table->string('invoice_subheading')->nullable();
            $table->text('invoice_notes')->nullable();
            $table->text('invoice_footer')->nullable();
            $table->string('item_name')->nullable();
            $table->boolean('hide_item_name')->default(false);
            $table->string('price_name')->nullable();
            $table->boolean('hide_price_name')->default(false);
            $table->string('quantity_name')->nullable();
            $table->boolean('hide_quantity_name')->default(false);
            $table->boolean('hide_item_description')->default(false);
            $table->boolean('vendor_invoice_reminder')->default(true);
            $table->string('template')->nullable();
            $table->boolean('hide_amount')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_sales_invoice_settings');
    }
};

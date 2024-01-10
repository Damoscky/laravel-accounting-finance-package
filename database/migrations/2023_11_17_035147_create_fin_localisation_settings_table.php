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
        Schema::create('fin_localisation_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->text('fiscal_year_start')->nullable()->comment("DD Month");
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('year_denotes')->nullable()->comment("Start, End");
            $table->string('timezone')->nullable();
            $table->string('date_format')->nullable()->comment("MM DD YYYY, YYYY MM DD, DD MM YYYY, DD Mon YYYY, DD Month YYYY");
            $table->string('date_separator')->nullable()->comment("Comma, Dash, Dot, Slash, Space");
            $table->string('percent_position')->nullable()->comment("Before Number, After Number");
            $table->string('discount_location')->nullable()->comment("Line, Total, Line and Total, Disabled");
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
        Schema::dropIfExists('fin_localisation_settings');
    }
};

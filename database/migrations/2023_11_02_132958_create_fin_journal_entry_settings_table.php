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
        Schema::create('fin_journal_entry_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('issued_by');
            $table->unsignedBigInteger('journal_entry_id');
            $table->unsignedBigInteger('company_id');
            $table->boolean('is_recurring')->nullable()->default(false);
            $table->string('reoccurring_option')->default('none')->comment("none, 1day, 7days, 14days, 30days, 365days, custom");
            $table->integer('reoccurring_figure')->nullable();
            $table->string('reoccurring_period')->nullable()->comment("days, months, years");
            $table->date('reoccurring_start_date')->nullable();
            $table->date('reoccurring_schedule_date')->nullable();
            $table->date('reoccurring_due_date')->nullable();
            $table->boolean('is_draft')->nullable()->default(false);
            $table->boolean('is_published')->nullable()->default(false);   
            $table->foreign('issued_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('journal_entry_id')->references('id')->on('fin_journal_entries')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('fin_companies')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fin_journal_entry_settings');
    }
};

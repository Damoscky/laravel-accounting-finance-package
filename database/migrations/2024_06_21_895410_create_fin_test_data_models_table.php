<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFinTestDataModelsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('fin_test_data_models', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->double('july', 15, 2)->default(0.00)->nullable();
            $table->double('august', 15, 2)->default(0.00)->nullable();
            $table->double('september', 15, 2)->default(0.00)->nullable();
            $table->double('october', 15, 2)->default(0.00)->nullable();
            $table->double('november', 15, 2)->default(0.00)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('fin_test_data_models');
    }
}

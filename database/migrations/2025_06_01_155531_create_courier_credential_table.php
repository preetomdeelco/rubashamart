<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('courier_credential', function (Blueprint $table) {
            $table->id();
            $table->string('api_key')->comment('For Pathao: client_id');
            $table->string('secret_key')->comment('For Pathao: client_secret');
            $table->string('content_type')->nullable();
            $table->string('courier_name');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('grant_type')->nullable();
            $table->unsignedTinyInteger('status')->default(0)->comment('0 = Inactive, 1 = Active');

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
        Schema::dropIfExists('courier_credential');
    }

};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserNftsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_nfts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nft_id')->references('id')->on('nft_assets');
            $table->foreignId('user_id')->references('id')->on('users');
            $table->string('quantity',255)->nullable();
            $table->string('amount',255)->nullable();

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
        Schema::dropIfExists('user_nfts');
    }
}

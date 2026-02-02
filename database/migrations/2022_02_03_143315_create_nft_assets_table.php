<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNftAssetsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nft_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->references('id')->on('collections');
            $table->string('name',255);
            $table->longText('description')->nullable();
            $table->Text('image');
            $table->Text('market_link');
            $table->longText('json_log')->nullable();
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
        Schema::dropIfExists('nft_assets');
    }
}

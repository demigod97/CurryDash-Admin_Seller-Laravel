<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('carts', function (Blueprint $table) {
            // Change the item_id column to be nullable
            $table->foreignId('item_id')->nullable()->change();
        });
    }

    public function down()
    {
        // This is the reverse action: make it not nullable again.
        Schema::table('carts', function (Blueprint $table) {
            $table->foreignId('item_id')->nullable(false)->change();
        });
    }
};
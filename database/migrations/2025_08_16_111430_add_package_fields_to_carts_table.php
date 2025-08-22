<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('carts', function (Blueprint $table) {
            // Can be NULL, for regular food items
            $table->foreignId('package_id')->nullable()->after('item_id'); 
            // Will store the JSON of all selected options and their details
            $table->text('options')->nullable()->after('variation');
        });
    }

    public function down()
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropColumn('package_id');
            $table->dropColumn('options');
        });
    }
};

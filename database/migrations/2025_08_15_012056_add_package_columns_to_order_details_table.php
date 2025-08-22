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
        Schema::table('order_details', function (Blueprint $table) {
            $table->foreignId('package_id')->nullable()->after('food_id')->index();
            $table->boolean('is_package')->default(false)->after('package_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            if (Schema::hasColumn('order_details', 'is_package')) {
                $table->dropColumn('is_package');
            }
            if (Schema::hasColumn('order_details', 'package_id')) {
                $table->dropColumn('package_id');
            }
        });
    }
};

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
        Schema::table('packages', function (Blueprint $table) {
            // The new column to store a JSON array of all image paths.
            // Using `text` is flexible; we'll ensure it's JSON in the controller.
            $table->text('images')->nullable()->after('image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            // This is how to safely remove the column if we ever need to undo.
            if (Schema::hasColumn('packages', 'images')) {
                $table->dropColumn('images');
            }
        });
    }
};

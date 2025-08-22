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
        Schema::create('package_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->index();
            $table->string('group_title', 191);
            $table->unsignedInteger('min_choices')->default(0);
            $table->unsignedInteger('max_choices')->default(1);
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_configurations');
    }
};

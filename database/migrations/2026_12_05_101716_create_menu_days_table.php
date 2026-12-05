<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_days', function (Blueprint $table) {
            $table->id();
            $table->date('service_date')->unique();
            $table->string('main_dish')->nullable();
            $table->string('side_dish')->nullable();
            $table->string('vegetable_dish')->nullable();
            $table->string('dessert')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_days');
    }
};

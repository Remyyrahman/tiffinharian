<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiffin_containers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('current_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('status')->default('available');
            $table->unsignedTinyInteger('tier_count')->default(3);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiffin_containers');
    }
};

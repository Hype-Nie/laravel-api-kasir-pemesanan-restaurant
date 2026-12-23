<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->onDelete('cascade');
            $table->foreignId('addon_id')->constrained()->onDelete('cascade');
            $table->decimal('addon_price', 12, 2);
            $table->timestamps();

            $table->unique(['cart_id', 'addon_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_addons');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('public_reference', 20)->unique();
            $table->string('customer_name', 100);
            $table->string('phone', 30);
            $table->enum('order_type', ['pickup', 'dine_in']);
            $table->string('table_number', 20)->nullable();
            $table->text('note')->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->enum('status', ['new', 'accepted', 'preparing', 'ready', 'completed', 'cancelled'])->default('new')->index();
            $table->timestamp('ordered_at')->index();
            $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name_snapshot', 120);
            $table->decimal('unit_price_snapshot', 10, 2);
            $table->unsignedTinyInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};

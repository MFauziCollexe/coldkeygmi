<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumable_stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('item_key', 30)->unique();
            $table->string('name', 80);
            $table->unsignedBigInteger('total_in')->default(0);
            $table->unsignedBigInteger('total_out')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('consumable_stock_items')->insert([
            ['item_key' => 'label', 'name' => 'Label', 'total_in' => 0, 'total_out' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['item_key' => 'ribbon', 'name' => 'Ribbon', 'total_in' => 0, 'total_out' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::create('consumable_stock_orders', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('order_type', 20)->index();
            $table->date('order_date')->index();
            $table->unsignedInteger('label_qty')->default(0);
            $table->unsignedInteger('ribbon_qty')->default(0);
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('consumable_stock_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('consumable_stock_items')->restrictOnDelete();
            $table->date('used_at')->index();
            $table->unsignedInteger('quantity');
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumable_stock_usages');
        Schema::dropIfExists('consumable_stock_orders');
        Schema::dropIfExists('consumable_stock_items');
    }
};

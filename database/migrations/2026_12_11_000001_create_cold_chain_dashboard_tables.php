<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cold_chain_activities', function (Blueprint $table) {
            $table->id();
            $table->date('activity_date');
            $table->string('activity_type', 16);
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('vehicle_number', 100)->nullable();
            $table->string('driver', 150)->nullable();
            $table->time('loading_start')->nullable();
            $table->time('loading_finish')->nullable();
            $table->string('destination')->nullable();
            $table->string('loading_status', 32);
            $table->string('doc_scan_status', 32)->default('pending');
            $table->unsignedInteger('pallet_count');
            $table->decimal('net_weight_kg', 14, 3);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['activity_date', 'activity_type']);
            $table->index(['customer_id', 'activity_date']);
        });

        Schema::create('cold_chain_repack_shifts', function (Blueprint $table) {
            $table->id();
            $table->date('shift_date');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('job');
            $table->string('item');
            $table->unsignedTinyInteger('shift_number');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('pic');
            $table->string('status', 32);
            $table->string('doc_scan_status', 32)->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shift_date', 'shift_number']);
            $table->index(['customer_id', 'shift_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cold_chain_repack_shifts');
        Schema::dropIfExists('cold_chain_activities');
    }
};

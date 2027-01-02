<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_warehouse_inspection_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('integration_request_id')->nullable();
            $table->string('document_number', 100);
            $table->json('instruction_payload');
            $table->string('status', 20)->default('OPEN');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('integration_request_id', 'ewi_sessions_request_fk')->references('id')->on('external_warehouse_integration_requests')->nullOnDelete();
            $table->foreign('created_by', 'ewi_sessions_created_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('completed_by', 'ewi_sessions_completed_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->index(['document_number', 'status'], 'ewi_sessions_document_status_idx');
        });

        Schema::create('external_warehouse_inspection_pallets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('inspection_session_id');
            $table->string('pallet_number', 50);
            $table->decimal('capacity_kg', 12, 2);
            $table->decimal('current_weight_kg', 12, 2)->default(0);
            $table->string('status', 20)->default('OPEN');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('finished_by')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('inspection_session_id', 'ewi_pallets_session_fk')->references('id')->on('external_warehouse_inspection_sessions')->cascadeOnDelete();
            $table->foreign('created_by', 'ewi_pallets_created_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('finished_by', 'ewi_pallets_finished_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->unique('pallet_number', 'ewi_pallets_number_unique');
            $table->index(['inspection_session_id', 'status'], 'ewi_pallets_session_status_idx');
        });

        Schema::create('external_warehouse_inspection_scans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('inspection_session_id');
            $table->unsignedBigInteger('pallet_id');
            $table->string('barcode', 50);
            $table->string('sku', 100);
            $table->string('item_description', 255);
            $table->string('batch_no', 50)->nullable();
            $table->date('expiry_date');
            $table->date('prod_date');
            $table->integer('qty_pack')->default(1);
            $table->decimal('weight_kg', 10, 2);
            $table->string('status', 20)->default('MATCH');
            $table->unsignedBigInteger('scanned_by')->nullable();
            $table->timestamp('scanned_at');
            $table->timestamps();

            $table->foreign('inspection_session_id', 'ewi_scans_session_fk')->references('id')->on('external_warehouse_inspection_sessions')->cascadeOnDelete();
            $table->foreign('pallet_id', 'ewi_scans_pallet_fk')->references('id')->on('external_warehouse_inspection_pallets')->cascadeOnDelete();
            $table->foreign('scanned_by', 'ewi_scans_scanned_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->unique(['inspection_session_id', 'barcode'], 'ewi_scans_session_barcode_unique');
            $table->index(['pallet_id', 'scanned_at'], 'ewi_scans_pallet_scanned_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_warehouse_inspection_scans');
        Schema::dropIfExists('external_warehouse_inspection_pallets');
        Schema::dropIfExists('external_warehouse_inspection_sessions');
    }
};

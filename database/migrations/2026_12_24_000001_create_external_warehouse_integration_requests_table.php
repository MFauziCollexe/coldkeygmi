<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('external_warehouse_integration_requests')) {
            Schema::table('external_warehouse_integration_requests', function (Blueprint $table): void {
                $table->index(['contract_type', 'received_at'], 'ewi_contract_received_idx');
                $table->index(['validation_status', 'received_at'], 'ewi_validation_received_idx');
            });

            return;
        }

        Schema::create('external_warehouse_integration_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('contract_type', 10);
            $table->string('request_id')->nullable();
            $table->string('document_number')->nullable();
            $table->string('validation_status', 20);
            $table->unsignedSmallInteger('http_status');
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->json('payload');
            $table->json('response_payload');
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['contract_type', 'received_at'], 'ewi_contract_received_idx');
            $table->index(['validation_status', 'received_at'], 'ewi_validation_received_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_warehouse_integration_requests');
    }
};

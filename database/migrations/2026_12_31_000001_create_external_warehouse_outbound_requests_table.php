<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_warehouse_outbound_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('contract_type', 10);
            $table->string('request_id')->unique();
            $table->string('document_number')->nullable();
            $table->text('target_url');
            $table->string('status', 20);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->json('payload');
            $table->json('response_payload')->nullable();
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->index(['contract_type', 'sent_at']);
            $table->index(['status', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_warehouse_outbound_requests');
    }
};

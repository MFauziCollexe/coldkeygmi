<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_warehouse_integration_requests', function (Blueprint $table): void {
            $table->unique('request_id', 'ewi_request_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('external_warehouse_integration_requests', function (Blueprint $table): void {
            $table->dropUnique('ewi_request_id_unique');
        });
    }
};

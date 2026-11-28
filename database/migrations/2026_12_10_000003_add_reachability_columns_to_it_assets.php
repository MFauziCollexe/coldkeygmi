<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('it_assets', function (Blueprint $table) {
            $table->string('reachability_status', 10)->default('unknown')->index();
            $table->unsignedSmallInteger('ping_latency_ms')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('it_assets', function (Blueprint $table) {
            $table->dropIndex(['reachability_status']);
            $table->dropColumn([
                'reachability_status',
                'ping_latency_ms',
                'last_checked_at',
                'last_seen_at',
            ]);
        });
    }
};

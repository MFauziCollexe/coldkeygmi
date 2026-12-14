<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cold_chain_activities', function (Blueprint $table) {
            $table->string('container_number', 100)->nullable()->after('vehicle_number');
            $table->dateTime('arrival_time')->nullable()->after('loading_finish');
            $table->dateTime('start_process')->nullable()->after('arrival_time');
        });
    }

    public function down(): void
    {
        Schema::table('cold_chain_activities', function (Blueprint $table) {
            $table->dropColumn(['container_number', 'arrival_time', 'start_process']);
        });
    }
};

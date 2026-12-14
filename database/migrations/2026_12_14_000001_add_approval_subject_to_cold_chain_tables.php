<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cold_chain_activities', function (Blueprint $table) {
            $table->string('approval_subject')->nullable()->after('remarks');
        });

        Schema::table('cold_chain_repack_shifts', function (Blueprint $table) {
            $table->string('approval_subject')->nullable()->after('customer_name');
        });
    }

    public function down(): void
    {
        Schema::table('cold_chain_activities', function (Blueprint $table) {
            $table->dropColumn('approval_subject');
        });

        Schema::table('cold_chain_repack_shifts', function (Blueprint $table) {
            $table->dropColumn('approval_subject');
        });
    }
};

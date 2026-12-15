<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cold_chain_activities', function (Blueprint $table) {
            $table->string('change_plan', 20)->nullable()->after('approval_subject');
        });
    }

    public function down(): void
    {
        Schema::table('cold_chain_activities', function (Blueprint $table) {
            $table->dropColumn('change_plan');
        });
    }
};

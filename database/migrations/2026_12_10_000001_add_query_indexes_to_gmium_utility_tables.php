<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listriks', function (Blueprint $table) {
            $table->index(['lokasi', 'tanggal', 'jam', 'id'], 'listriks_lokasi_tanggal_jam_id_index');
        });

        Schema::table('pdams', function (Blueprint $table) {
            $table->index(['tanggal', 'id'], 'pdams_tanggal_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('pdams', function (Blueprint $table) {
            $table->dropIndex('pdams_tanggal_id_index');
        });

        Schema::table('listriks', function (Blueprint $table) {
            $table->dropIndex('listriks_lokasi_tanggal_jam_id_index');
        });
    }
};

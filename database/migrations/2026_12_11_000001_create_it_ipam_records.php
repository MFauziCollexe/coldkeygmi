<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_ipam_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vlan_id')->constrained('it_asset_vlans')->cascadeOnDelete();
            $table->string('ip_address', 45);
            $table->string('status', 20)->default('available')->index();
            $table->foreignId('category_id')->nullable()->constrained('it_asset_categories')->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('it_assets')->nullOnDelete();
            $table->string('hostname', 255)->nullable();
            $table->string('pic', 255)->nullable();
            $table->string('mac_address', 45)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['vlan_id', 'ip_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_ipam_records');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_asset_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('asset_code_prefix', 30)->unique();
            $table->string('name', 120)->unique();
            $table->unsignedTinyInteger('depreciation_years')->default(4);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('it_asset_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120)->unique();
            $table->string('floor_zone', 80);
            $table->string('pic_area_label', 120)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('it_asset_vlans', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('vlan_id')->unique();
            $table->string('segment_name', 120);
            $table->string('subnet_cidr', 43)->unique();
            $table->string('gateway_ip', 45);
            $table->string('dhcp_start_ip', 45)->nullable();
            $table->string('dhcp_end_ip', 45)->nullable();
            $table->string('purpose', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_asset_vlans');
        Schema::dropIfExists('it_asset_locations');
        Schema::dropIfExists('it_asset_categories');
    }
};

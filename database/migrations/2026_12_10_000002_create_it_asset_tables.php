<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 40)->unique();
            $table->foreignId('category_id')->constrained('it_asset_categories')->restrictOnDelete();
            $table->string('name', 255);
            $table->text('specification');
            $table->string('serial_number', 120)->unique();
            $table->date('acquired_at');
            $table->date('warranty_until')->nullable();
            $table->foreignId('location_id')->constrained('it_asset_locations')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('ip_address', 45)->nullable()->unique();
            $table->foreignId('vlan_id')->nullable()->constrained('it_asset_vlans')->restrictOnDelete();
            $table->string('condition', 80)->default('Baik / Normal');
            $table->string('status', 30)->default('available')->index();
            $table->timestamps();
        });

        Schema::create('it_asset_mutations', function (Blueprint $table) {
            $table->id();
            $table->string('document_number', 40)->unique();
            $table->foreignId('asset_id')->constrained('it_assets')->restrictOnDelete();
            $table->string('mutation_type', 30)->index();
            $table->date('mutation_date')->index();
            $table->foreignId('source_location_id')->nullable()->constrained('it_asset_locations')->nullOnDelete();
            $table->string('source_location_name', 120);
            $table->foreignId('source_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('source_pic_name', 160);
            $table->foreignId('target_location_id')->nullable()->constrained('it_asset_locations')->nullOnDelete();
            $table->string('target_location_name', 120);
            $table->foreignId('target_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('target_pic_name', 160);
            $table->string('condition', 80);
            $table->string('previous_status', 30);
            $table->string('new_status', 30);
            $table->text('reason');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_asset_mutations');
        Schema::dropIfExists('it_assets');
    }
};

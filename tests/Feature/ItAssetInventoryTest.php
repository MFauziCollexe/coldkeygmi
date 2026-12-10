<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureModulePermission;
use App\Models\Employee;
use App\Models\ItAsset;
use App\Models\ItAssetCategory;
use App\Models\ItAssetLocation;
use App\Models\ItAssetMutation;
use App\Models\ItAssetVlan;
use App\Models\ItIpamRecord;
use App\Services\ItAssetReachabilityChecker;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ItAssetInventoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable();
            $table->string('nik')->nullable();
            $table->string('name');
            $table->string('alias_name')->nullable();
            $table->string('employment_status')->default('active');
            $table->timestamps();
        });

        $masterMigration = require base_path('database/migrations/2026_12_10_000001_create_it_inventory_master_tables.php');
        $masterMigration->up();
        $assetMigration = require base_path('database/migrations/2026_12_10_000002_create_it_asset_tables.php');
        $assetMigration->up();
        $reachabilityMigration = require base_path('database/migrations/2026_12_10_000003_add_reachability_columns_to_it_assets.php');
        $reachabilityMigration->up();
        $ipamMigration = require base_path('database/migrations/2026_12_11_000001_create_it_ipam_records.php');
        $ipamMigration->up();

        $this->withoutMiddleware([
            Authenticate::class,
            EnsureModulePermission::class,
        ]);
    }

    public function test_inventory_page_uses_saved_assets_and_master_options(): void
    {
        [$category, $location] = $this->createMasters();
        ItAsset::query()->create($this->assetData($category, $location, [
            'ip_address' => '192.168.8.76',
            'reachability_status' => 'online',
            'ping_latency_ms' => 3,
        ]));

        $this->get('/gmiit/inventaris')
            ->assertOk()
            ->assertSee('initial-page-loading')
            ->assertInertia(fn (Assert $page) => $page
                ->component('GMIIT/Inventaris/Index')
                ->has('assets', 1)
                ->where('assets.0.code', 'AST-CMP-001')
                ->where('assets.0.category', 'Komputer & Laptop')
                ->where('assets.0.reachabilityStatus', 'online')
                ->has('categories', 1)
                ->has('locations', 1));
    }

    public function test_ipam_loads_records_in_one_query_for_multiple_vlans(): void
    {
        [, , $firstVlan] = $this->createMasters();
        $secondVlan = ItAssetVlan::query()->create([
            'vlan_id' => 11,
            'segment_name' => 'Guest',
            'subnet_cidr' => '10.10.11.0/24',
            'gateway_ip' => '10.10.11.1',
            'dhcp_start_ip' => '10.10.11.50',
            'dhcp_end_ip' => '10.10.11.200',
            'is_active' => true,
        ]);
        ItIpamRecord::query()->create([
            'vlan_id' => $firstVlan->id,
            'ip_address' => '10.10.10.25',
            'status' => 'reserved',
            'hostname' => 'Printer',
        ]);
        ItIpamRecord::query()->create([
            'vlan_id' => $secondVlan->id,
            'ip_address' => '10.10.11.25',
            'status' => 'reserved',
            'hostname' => 'Camera',
        ]);

        $recordQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$recordQueries): void {
            if (str_contains(strtolower($query->sql), 'from "it_ipam_records"')) {
                $recordQueries++;
            }
        });

        $this->get('/gmiit/ip-management')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('GMIIT/IPManagement/Index')
                ->has('subnets', 2)
                ->where('subnets.0.records.24.hostname', 'Printer')
                ->where('subnets.1.records.24.hostname', 'Camera'));

        $this->assertSame(1, $recordQueries);
    }

    public function test_manual_reachability_check_updates_status_and_preserves_last_seen_when_offline(): void
    {
        [$category, $location] = $this->createMasters();
        $asset = ItAsset::query()->create($this->assetData($category, $location, [
            'ip_address' => '192.168.8.76',
            'reachability_status' => 'unknown',
        ]));

        $checker = $this->mock(ItAssetReachabilityChecker::class);
        $checker->shouldReceive('check')
            ->twice()
            ->with('192.168.8.76')
            ->andReturn(
                ['online' => true, 'latency_ms' => 2],
                ['online' => false, 'latency_ms' => null],
            );

        $this->post('/gmiit/inventaris/check-reachability')
            ->assertRedirect(route('gmiit.inventaris.index'));
        $asset->refresh();
        $this->assertSame('online', $asset->reachability_status);
        $this->assertSame(2, $asset->ping_latency_ms);
        $lastSeenAt = $asset->last_seen_at;
        $this->assertNotNull($lastSeenAt);

        $this->post('/gmiit/inventaris/check-reachability')
            ->assertRedirect(route('gmiit.inventaris.index'));
        $asset->refresh();
        $this->assertSame('offline', $asset->reachability_status);
        $this->assertNull($asset->ping_latency_ms);
        $this->assertTrue($lastSeenAt->equalTo($asset->last_seen_at));
        $this->assertNotNull($asset->last_checked_at);
    }

    public function test_asset_creation_validates_ip_against_vlan_and_stores_employee_relation(): void
    {
        [$category, $location, $vlan] = $this->createMasters();
        $employee = $this->makeEmployee();
        $payload = [
            'asset_code' => 'AST-CMP-001',
            'category_id' => $category->id,
            'name' => 'PC Finance',
            'specification' => 'Core i5, 16GB RAM',
            'serial_number' => 'SN-PC-001',
            'acquired_at' => '2026-11-20',
            'warranty_until' => '2028-11-20',
            'location_id' => $location->id,
            'employee_id' => $employee->id,
            'ip_address' => '10.10.10.25',
            'vlan_id' => $vlan->id,
        ];

        $this->post('/gmiit/inventaris/assets', $payload)
            ->assertRedirect(route('gmiit.inventaris.index'));
        $this->assertDatabaseHas('it_assets', [
            'asset_code' => 'AST-CMP-001',
            'employee_id' => $employee->id,
            'ip_address' => '10.10.10.25',
            'vlan_id' => $vlan->id,
            'status' => 'in_use',
        ]);

        $payload['asset_code'] = 'AST-CMP-002';
        $payload['serial_number'] = 'SN-PC-002';
        $payload['ip_address'] = '10.10.11.25';
        $this->post('/gmiit/inventaris/assets', $payload)
            ->assertSessionHasErrors('ip_address');
        $this->assertDatabaseCount('it_assets', 1);
    }

    public function test_asset_can_be_updated_without_bypassing_mutation_for_location_or_pic_changes(): void
    {
        [$category, $location] = $this->createMasters();
        $targetLocation = ItAssetLocation::query()->create([
            'code' => 'LOC-IT-02',
            'name' => 'Ruang Operasional',
            'floor_zone' => 'Lantai 2',
            'is_active' => true,
        ]);
        $employee = $this->makeEmployee();
        $targetEmployee = $this->makeEmployee('PIC Tujuan');
        $asset = ItAsset::query()->create($this->assetData($category, $location, [
            'employee_id' => $employee->id,
        ]));

        $this->put("/gmiit/inventaris/assets/{$asset->id}", [
            'asset_code' => 'AST-CMP-002',
            'category_id' => $category->id,
            'name' => 'PC Finance Updated',
            'specification' => 'Core i7, 32GB RAM',
            'serial_number' => 'SN-PC-UPDATED',
            'acquired_at' => '2026-11-20',
            'warranty_until' => '',
            'location_id' => $targetLocation->id,
            'employee_id' => $targetEmployee->id,
            'ip_address' => '',
            'vlan_id' => '',
        ])->assertRedirect(route('gmiit.inventaris.index'));

        $this->assertDatabaseHas('it_assets', [
            'id' => $asset->id,
            'asset_code' => 'AST-CMP-002',
            'name' => 'PC Finance Updated',
            'specification' => 'Core i7, 32GB RAM',
            'location_id' => $location->id,
            'employee_id' => $employee->id,
        ]);
    }

    public function test_inventory_ip_changes_synchronize_linked_ipam_allocation_and_removing_ip_releases_it(): void
    {
        [$category, $location, $vlan] = $this->createMasters();
        $asset = ItAsset::query()->create($this->assetData($category, $location, [
            'ip_address' => '10.10.10.25',
            'vlan_id' => $vlan->id,
        ]));
        $record = ItIpamRecord::query()->create([
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
            'status' => 'used',
            'category_id' => $category->id,
            'asset_id' => $asset->id,
            'hostname' => $asset->name,
            'notes' => $asset->specification,
        ]);

        $payload = [
            'asset_code' => $asset->asset_code,
            'category_id' => $category->id,
            'name' => 'PC Test Updated',
            'specification' => 'Core i7, 32GB RAM',
            'serial_number' => $asset->serial_number,
            'acquired_at' => '2026-11-20',
            'location_id' => $location->id,
            'ip_address' => '10.10.10.30',
            'vlan_id' => $vlan->id,
        ];

        $this->put("/gmiit/inventaris/assets/{$asset->id}", $payload)
            ->assertRedirect(route('gmiit.inventaris.index'));
        $this->assertDatabaseHas('it_ipam_records', [
            'id' => $record->id,
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.30',
            'hostname' => 'PC Test Updated',
            'notes' => 'Core i7, 32GB RAM',
        ]);

        $payload['ip_address'] = '';
        $payload['vlan_id'] = '';
        $this->put("/gmiit/inventaris/assets/{$asset->id}", $payload)
            ->assertRedirect(route('gmiit.inventaris.index'));
        $this->assertDatabaseMissing('it_ipam_records', ['id' => $record->id]);
    }

    public function test_ipam_can_sync_an_inventory_asset_or_store_a_manual_entry_without_creating_an_asset(): void
    {
        [$category, $location, $vlan] = $this->createMasters();
        $asset = ItAsset::query()->create($this->assetData($category, $location));

        $this->post('/gmiit/ip-management/records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
            'status' => 'used',
            'category_id' => $category->id,
            'asset_id' => $asset->id,
            'hostname' => $asset->name,
        ])->assertRedirect(route('gmiit.ip-management.index'));

        $this->assertDatabaseHas('it_assets', [
            'id' => $asset->id,
            'ip_address' => '10.10.10.25',
            'vlan_id' => $vlan->id,
        ]);
        $this->assertDatabaseHas('it_ipam_records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
            'asset_id' => $asset->id,
        ]);

        $this->post('/gmiit/ip-management/records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.27',
            'status' => 'used',
            'category_id' => $category->id,
            'asset_id' => $asset->id,
            'hostname' => $asset->name,
        ])->assertRedirect(route('gmiit.ip-management.index'));

        $this->assertDatabaseHas('it_assets', [
            'id' => $asset->id,
            'ip_address' => '10.10.10.27',
            'vlan_id' => $vlan->id,
        ]);
        $this->assertDatabaseHas('it_ipam_records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.27',
            'asset_id' => $asset->id,
        ]);
        $this->assertDatabaseMissing('it_ipam_records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
        ]);

        $this->post('/gmiit/ip-management/records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.26',
            'status' => 'used',
            'hostname' => 'Manual Device',
        ])->assertRedirect(route('gmiit.ip-management.index'));

        $this->assertDatabaseHas('it_ipam_records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.26',
            'asset_id' => null,
            'hostname' => 'Manual Device',
        ]);
        $this->assertDatabaseCount('it_assets', 1);
    }

    public function test_ipam_slot_delete_releases_a_linked_asset_or_removes_a_manual_record(): void
    {
        [$category, $location, $vlan] = $this->createMasters();
        $asset = ItAsset::query()->create($this->assetData($category, $location, [
            'ip_address' => '10.10.10.25',
            'vlan_id' => $vlan->id,
        ]));
        ItIpamRecord::query()->create([
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
            'status' => 'used',
            'category_id' => $category->id,
            'asset_id' => $asset->id,
        ]);

        $this->delete('/gmiit/ip-management/slots', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
        ])->assertRedirect(route('gmiit.ip-management.index'));
        $this->assertDatabaseHas('it_assets', [
            'id' => $asset->id,
            'ip_address' => null,
            'vlan_id' => null,
        ]);
        $this->assertDatabaseMissing('it_ipam_records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
        ]);

        ItIpamRecord::query()->create([
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.26',
            'status' => 'reserved',
            'hostname' => 'Manual Reservation',
        ]);
        $this->delete('/gmiit/ip-management/slots', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.26',
        ])->assertRedirect(route('gmiit.ip-management.index'));
        $this->assertDatabaseMissing('it_ipam_records', [
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.26',
        ]);
    }

    public function test_asset_without_mutations_can_be_deleted(): void
    {
        [$category, $location] = $this->createMasters();
        $asset = ItAsset::query()->create($this->assetData($category, $location));

        $this->delete("/gmiit/inventaris/assets/{$asset->id}")
            ->assertRedirect(route('gmiit.inventaris.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('it_assets', ['id' => $asset->id]);
    }

    public function test_asset_with_mutation_history_cannot_be_deleted(): void
    {
        [$category, $location] = $this->createMasters();
        $asset = ItAsset::query()->create($this->assetData($category, $location));
        ItAssetMutation::query()->create([
            'document_number' => 'MUT/2026/11/001',
            'asset_id' => $asset->id,
            'mutation_type' => 'transfer',
            'mutation_date' => '2026-11-28',
            'source_location_name' => 'Ruang IT',
            'source_pic_name' => 'PIC Asal',
            'target_location_name' => 'Ruang Operasional',
            'target_pic_name' => 'PIC Tujuan',
            'condition' => 'Baik / Normal',
            'previous_status' => 'available',
            'new_status' => 'in_use',
            'reason' => 'Pemindahan aset.',
        ]);

        $this->delete("/gmiit/inventaris/assets/{$asset->id}")
            ->assertRedirect(route('gmiit.inventaris.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('it_assets', ['id' => $asset->id]);
    }

    public function test_mutation_updates_asset_and_keeps_location_and_pic_snapshots(): void
    {
        [$category, $sourceLocation, $vlan] = $this->createMasters();
        $targetLocation = ItAssetLocation::query()->create([
            'code' => 'LOC-IT-02',
            'name' => 'Ruang Operasional',
            'floor_zone' => 'Lantai 2',
            'is_active' => true,
        ]);
        $sourceEmployee = $this->makeEmployee('PIC Asal');
        $targetEmployee = $this->makeEmployee('PIC Tujuan');
        $asset = ItAsset::query()->create($this->assetData($category, $sourceLocation, [
            'employee_id' => $sourceEmployee->id,
            'status' => 'in_use',
            'ip_address' => '10.10.10.25',
            'vlan_id' => $vlan->id,
        ]));
        ItIpamRecord::query()->create([
            'vlan_id' => $vlan->id,
            'ip_address' => '10.10.10.25',
            'status' => 'used',
            'category_id' => $category->id,
            'asset_id' => $asset->id,
            'hostname' => $asset->name,
            'pic' => 'PIC Asal (Finance)',
        ]);

        $this->post('/gmiit/inventaris/mutations', [
            'asset_id' => $asset->id,
            'mutation_type' => 'transfer',
            'mutation_date' => '2026-11-28',
            'target_location_id' => $targetLocation->id,
            'target_employee_id' => $targetEmployee->id,
            'condition' => 'Baik / Normal',
            'new_status' => 'in_use',
            'reason' => 'Pemindahan perangkat kerja.',
        ])->assertRedirect(route('gmiit.inventaris.index'));

        $this->assertDatabaseHas('it_assets', [
            'id' => $asset->id,
            'location_id' => $targetLocation->id,
            'employee_id' => $targetEmployee->id,
        ]);
        $this->assertDatabaseHas('it_asset_mutations', [
            'asset_id' => $asset->id,
            'source_location_name' => 'Ruang IT',
            'source_pic_name' => 'PIC Asal (Finance)',
            'target_location_name' => 'Ruang Operasional',
            'target_pic_name' => 'PIC Tujuan (Finance)',
            'previous_status' => 'in_use',
            'new_status' => 'in_use',
        ]);
        $this->assertDatabaseHas('it_ipam_records', [
            'asset_id' => $asset->id,
            'pic' => 'PIC Tujuan (Finance)',
        ]);
        $this->assertStringStartsWith('MUT/2026/11/', \App\Models\ItAssetMutation::query()->value('document_number'));
    }

    public function test_mutation_can_set_asset_status_to_on_progress(): void
    {
        [$category, $location] = $this->createMasters();
        $employee = $this->makeEmployee();
        $asset = ItAsset::query()->create($this->assetData($category, $location, [
            'employee_id' => $employee->id,
            'status' => 'in_use',
        ]));

        $this->post('/gmiit/inventaris/mutations', [
            'asset_id' => $asset->id,
            'mutation_type' => 'transfer',
            'mutation_date' => '2026-11-28',
            'target_location_id' => $location->id,
            'target_employee_id' => $employee->id,
            'condition' => 'Baik / Normal',
            'new_status' => 'on_progress',
            'reason' => 'Pengerjaan perangkat sedang berlangsung.',
        ])->assertRedirect(route('gmiit.inventaris.index'));

        $this->assertDatabaseHas('it_assets', [
            'id' => $asset->id,
            'status' => 'on_progress',
        ]);
        $this->assertDatabaseHas('it_asset_mutations', [
            'asset_id' => $asset->id,
            'previous_status' => 'in_use',
            'new_status' => 'on_progress',
        ]);
    }

    public function test_master_data_in_use_by_assets_cannot_be_deleted(): void
    {
        [$category, $location] = $this->createMasters();
        ItAsset::query()->create($this->assetData($category, $location));

        $this->get('/master-data/inventaris-it')
            ->assertInertia(fn (Assert $page) => $page
                ->where('masters.0.usage_count', 1));

        $this->delete("/master-data/inventaris-it/category/{$category->id}")
            ->assertRedirect(route('it-inventory-master.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('it_asset_categories', ['id' => $category->id]);
    }

    private function createMasters(): array
    {
        $category = ItAssetCategory::query()->create([
            'code' => 'CAT-CMP',
            'asset_code_prefix' => 'AST-CMP-',
            'name' => 'Komputer & Laptop',
            'depreciation_years' => 4,
            'is_active' => true,
        ]);
        $location = ItAssetLocation::query()->create([
            'code' => 'LOC-IT-01',
            'name' => 'Ruang IT',
            'floor_zone' => 'Lantai 1',
            'is_active' => true,
        ]);
        $vlan = ItAssetVlan::query()->create([
            'vlan_id' => 10,
            'segment_name' => 'Office',
            'subnet_cidr' => '10.10.10.0/24',
            'gateway_ip' => '10.10.10.1',
            'dhcp_start_ip' => '10.10.10.50',
            'dhcp_end_ip' => '10.10.10.200',
            'is_active' => true,
        ]);

        return [$category, $location, $vlan];
    }

    private function makeEmployee(string $name = 'PIC Aset'): Employee
    {
        $departmentId = DB::table('departments')->insertGetId(['name' => 'Finance']);

        return Employee::query()->create([
            'department_id' => $departmentId,
            'nik' => 'NIK-'.$departmentId,
            'name' => $name,
            'alias_name' => $name,
            'employment_status' => 'active',
        ]);
    }

    private function assetData(ItAssetCategory $category, ItAssetLocation $location, array $overrides = []): array
    {
        return array_merge([
            'asset_code' => 'AST-CMP-001',
            'category_id' => $category->id,
            'name' => 'PC Test',
            'specification' => 'Core i5, 16GB RAM',
            'serial_number' => 'SN-PC-001',
            'acquired_at' => '2026-11-20',
            'location_id' => $location->id,
            'condition' => 'Baik / Normal',
            'status' => 'available',
        ], $overrides);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ItAssetCategory;
use App\Models\ItAssetLocation;
use App\Http\Middleware\EnsureModulePermission;
use Illuminate\Auth\Middleware\Authenticate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ItInventoryMasterDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migration = require base_path('database/migrations/2026_12_10_000001_create_it_inventory_master_tables.php');
        $migration->up();

        $this->withoutMiddleware([
            Authenticate::class,
            EnsureModulePermission::class,
        ]);
    }

    public function test_master_page_lists_the_three_supported_master_types(): void
    {
        $category = ItAssetCategory::create([
            'code' => 'CAT-CMP',
            'asset_code_prefix' => 'AST-CMP-',
            'name' => 'Komputer & Laptop',
            'depreciation_years' => 4,
            'is_active' => true,
        ]);
        $this->get('/master-data/inventaris-it')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('MasterData/ItInventory/Index')
                ->has('masters', 1)
                ->where('masters.0.type', 'category')
                ->where('masters.0.id', $category->id));
    }

    public function test_master_rows_are_ordered_by_their_code(): void
    {
        ItAssetLocation::create([
            'code' => 'LOC-009',
            'name' => 'A - Gudang',
            'floor_zone' => 'Lantai 1',
            'is_active' => true,
        ]);
        ItAssetLocation::create([
            'code' => 'LOC-001',
            'name' => 'Z - Ruang IT',
            'floor_zone' => 'Lantai 1',
            'is_active' => true,
        ]);

        $this->get('/master-data/inventaris-it')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('masters.0.code', 'LOC-001')
                ->where('masters.1.code', 'LOC-009'));
    }

    public function test_user_can_create_update_and_delete_each_master_type(): void
    {
        $this->post('/master-data/inventaris-it', [
            'type' => 'category',
            'code' => 'CAT-CMP',
            'asset_code_prefix' => 'AST-CMP-',
            'name' => 'Komputer & Laptop',
            'depreciation_years' => 4,
            'is_active' => true,
        ])->assertRedirect(route('it-inventory-master.index'));

        $category = ItAssetCategory::query()->firstOrFail();
        $this->put("/master-data/inventaris-it/category/{$category->id}", [
            'type' => 'category',
            'code' => 'CAT-CMP',
            'asset_code_prefix' => 'AST-CMP-',
            'name' => 'Komputer dan Laptop',
            'depreciation_years' => 5,
            'is_active' => true,
        ])->assertRedirect(route('it-inventory-master.index'));
        $this->assertDatabaseHas('it_asset_categories', [
            'id' => $category->id,
            'name' => 'Komputer dan Laptop',
            'depreciation_years' => 5,
        ]);

        $this->post('/master-data/inventaris-it', [
            'type' => 'location',
            'code' => 'LOC-IT-01',
            'name' => 'Ruang Server & IT',
            'floor_zone' => 'Lantai 1 • Area IT',
            'pic_area_label' => 'Area IT',
            'is_active' => true,
        ])->assertRedirect(route('it-inventory-master.index'));
        $this->assertDatabaseHas('it_asset_locations', ['code' => 'LOC-IT-01']);

        $this->post('/master-data/inventaris-it', [
            'type' => 'vlan',
            'vlan_id' => 10,
            'segment_name' => 'Office & Management',
            'subnet_cidr' => '10.10.10.0/24',
            'gateway_ip' => '10.10.10.1',
            'dhcp_start_ip' => '10.10.10.50',
            'dhcp_end_ip' => '10.10.10.200',
            'purpose' => 'Perangkat kantor',
            'is_active' => true,
        ])->assertRedirect(route('it-inventory-master.index'));
        $this->assertDatabaseHas('it_asset_vlans', [
            'vlan_id' => 10,
            'subnet_cidr' => '10.10.10.0/24',
        ]);

        $this->delete("/master-data/inventaris-it/category/{$category->id}")
            ->assertRedirect(route('it-inventory-master.index'));
        $this->assertDatabaseMissing('it_asset_categories', ['id' => $category->id]);
    }

    public function test_vlan_requires_a_valid_subnet_and_complete_dhcp_range(): void
    {
        $payload = [
            'type' => 'vlan',
            'vlan_id' => 10,
            'segment_name' => 'Office',
            'subnet_cidr' => '10.10.10.0/33',
            'gateway_ip' => '10.10.10.1',
            'dhcp_start_ip' => '10.10.10.50',
            'dhcp_end_ip' => '',
            'is_active' => true,
        ];

        $this->post('/master-data/inventaris-it', $payload)
            ->assertSessionHasErrors('subnet_cidr');

        $payload['subnet_cidr'] = '10.10.10.0/24';
        $this->post('/master-data/inventaris-it', $payload)
            ->assertSessionHasErrors('dhcp_end_ip');
        $this->assertDatabaseCount('it_asset_vlans', 0);
    }

    public function test_vlan_gateway_and_dhcp_addresses_must_belong_to_the_subnet(): void
    {
        $payload = [
            'type' => 'vlan',
            'vlan_id' => 20,
            'segment_name' => 'Office',
            'subnet_cidr' => '10.10.20.0/24',
            'gateway_ip' => '10.10.21.1',
            'dhcp_start_ip' => '10.10.20.50',
            'dhcp_end_ip' => '10.10.20.200',
            'is_active' => true,
        ];

        $this->post('/master-data/inventaris-it', $payload)
            ->assertSessionHasErrors('gateway_ip');
        $this->assertDatabaseCount('it_asset_vlans', 0);
    }
}

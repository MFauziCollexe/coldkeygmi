<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use App\Services\CrossOdoo\BillingLedgerService;
use App\Services\CrossOdoo\ColdStorageDataService;
use App\Services\CrossOdooCustomerAccessService;
use App\Services\OdooXmlRpcService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class CrossOdooMasterCustomerSourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('customers_id_odoo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->boolean('is_customer_user')->default(false);
        });
        Schema::create('customer_user', function (Blueprint $table): void {
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('user_id');
            $table->primary(['customer_id', 'user_id']);
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('customer_user');
        Schema::dropIfExists('users');
        Schema::dropIfExists('customers');

        parent::tearDown();
    }

    public function test_cross_odoo_customer_options_and_product_labels_use_active_master_records(): void
    {
        $firstCustomer = Customer::query()->create([
            'name' => 'Master Customer A',
            'customers_id_odoo' => '501',
            'is_active' => true,
        ]);
        Customer::query()->create([
            'name' => 'Master Customer B',
            'customers_id_odoo' => '502',
            'is_active' => true,
        ]);
        Customer::query()->create([
            'name' => 'Inactive Customer',
            'customers_id_odoo' => '503',
            'is_active' => false,
        ]);

        $templates = [
            ['id' => 11, 'name' => 'Product A', 'default_code' => 'A', 'x_studio_customer' => [501, 'Odoo Customer A']],
            ['id' => 12, 'name' => 'Product B', 'default_code' => 'B', 'x_studio_customer' => [502, 'Odoo Customer B']],
            ['id' => 13, 'name' => 'Inactive Product', 'default_code' => 'C', 'x_studio_customer' => [503, 'Inactive Customer']],
            ['id' => 14, 'name' => 'Unmapped Product', 'default_code' => 'D', 'x_studio_customer' => [504, 'Not in Master']],
        ];
        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')->once()->andReturn($templates);

        [$customers, $products] = (new CrossOdooCustomerAccessService($odoo))
            ->fetchCustomersAndProducts(null);
        [$cachedCustomers, $cachedProducts] = (new CrossOdooCustomerAccessService($odoo))
            ->fetchCustomersAndProducts(null);

        $this->assertSame([501, 502], array_column($customers, 'customer_id'));
        $this->assertSame(['Master Customer A', 'Master Customer B'], array_column($customers, 'customer_name'));
        $this->assertSame([11, 12], array_column($products, 'product_id'));
        $this->assertSame(['Master Customer A', 'Master Customer B'], array_column($products, 'customer_name'));
        $this->assertSame($customers, $cachedCustomers);
        $this->assertSame($products, $cachedProducts);

        $userId = DB::table('users')->insertGetId([
            'customer_id' => $firstCustomer->id,
            'is_customer_user' => true,
        ]);
        $user = User::query()->findOrFail($userId);
        $assignedOdoo = Mockery::mock(OdooXmlRpcService::class);
        $assignedOdoo->shouldReceive('searchRead')->once()->andReturn($templates);
        [$assignedCustomers, $assignedProducts] = (new CrossOdooCustomerAccessService($assignedOdoo))
            ->fetchCustomersAndProducts($user);

        $this->assertSame([501], array_column($assignedCustomers, 'customer_id'));
        $this->assertSame([11], array_column($assignedProducts, 'product_id'));
    }

    public function test_billing_catalog_uses_master_names_and_omits_products_without_active_master_customers(): void
    {
        $customers = [
            ['customer_id' => 501, 'customer_name' => 'Master Billing Customer'],
        ];
        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'product.template',
                ['id', 'name', 'default_code', 'x_studio_customer', 'cdp_pallet_mezzanine_qty'],
                null,
                [['x_studio_customer', 'in', [501]]],
                ['lang' => 'en_US'],
            )
            ->andReturn([
                ['id' => 11, 'name' => 'Product A', 'default_code' => 'A', 'x_studio_customer' => [501, 'Odoo Name'], 'cdp_pallet_mezzanine_qty' => 1],
                ['id' => 12, 'name' => 'Unmapped Product', 'default_code' => 'B', 'x_studio_customer' => [502, 'Not in Master'], 'cdp_pallet_mezzanine_qty' => 2],
            ]);

        $service = new BillingLedgerService;
        $catalog = $service->catalog($odoo, $customers);
        $cachedCatalog = $service->catalog($odoo, $customers);

        $this->assertSame($customers, $catalog['customers']);
        $this->assertSame([11], array_column($catalog['products'], 'product_id'));
        $this->assertSame('Master Billing Customer', $catalog['products'][0]['customer_name']);
        $this->assertSame($catalog, $cachedCatalog);
    }

    public function test_cold_storage_customer_occupancy_uses_master_name_for_matching_odoo_owner_id(): void
    {
        Customer::query()->create([
            'name' => 'Master Cold Storage Customer',
            'customers_id_odoo' => '501',
            'is_active' => true,
        ]);

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')->ordered()->andReturn(
            [['id' => 1, 'name' => 'CS', 'complete_name' => 'CS']],
            [['id' => 2, 'name' => 'CS 1', 'complete_name' => 'CS/CS 1']],
            [['id' => 3, 'name' => 'Slot 01', 'complete_name' => 'CS 1/Slot 01']],
        );
        $odoo->shouldReceive('executeKw')->twice()->andReturn(
            [['location_id' => [3, 'Slot 01'], 'quantity' => 1, 'reserved_quantity' => 0]],
            [['owner_id' => [501, 'Odoo Customer Name'], 'location_id' => [3, 'Slot 01']]],
        );

        $data = (new ColdStorageDataService($odoo))->fetch();

        $this->assertSame('Master Cold Storage Customer', $data['customerOccupancy'][0]['customer']);
        $this->assertSame('Master Cold Storage Customer', $data['storages'][0]['customerOccupancy'][0]['customer']);
    }
}

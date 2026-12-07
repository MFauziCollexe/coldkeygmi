<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use App\Services\CrossOdooCustomerAccessService;
use App\Services\OdooCustomerSyncService;
use App\Services\OdooXmlRpcService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SyncOdooCustomersCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->boolean('is_customer_user')->default(false);
        });
        Schema::create('customer_user', function (Blueprint $table): void {
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('user_id');
            $table->primary(['customer_id', 'user_id']);
        });
        (require base_path('database/migrations/2026_03_01_000004_create_customers_table.php'))->up();
        (require base_path('database/migrations/2026_03_01_000005_add_detail_fields_to_customers_table.php'))->up();
        (require base_path('database/migrations/2026_08_15_000002_add_customers_id_odoo_to_customers_table.php'))->up();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('customer_user');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_sync_mirrors_odoo_customer_set_and_clears_stale_odoo_fields(): void
    {
        $existing = Customer::query()->create([
            'customer_type' => 'company',
            'name' => 'Old Odoo Name',
            'code' => 'MANUAL-CODE',
            'email' => 'manual@example.test',
            'phone' => '000',
            'customers_id_odoo' => '501',
            'is_active' => true,
        ]);
        Customer::query()->create([
            'customer_type' => 'company',
            'name' => 'Stale Odoo Customer',
            'customers_id_odoo' => '503',
            'is_active' => true,
        ]);
        Customer::query()->create([
            'customer_type' => 'company',
            'name' => 'Customer Without Odoo ID',
            'is_active' => true,
        ]);

        $partners = [
            [
                'id' => 501,
                'name' => 'Updated Odoo Name',
                'ref' => false,
                'company_type' => 'company',
                'is_company' => true,
                'street' => false,
                'street2' => false,
                'city' => 'Jakarta',
                'state_id' => [10, 'DKI Jakarta'],
                'country_id' => [1, 'Indonesia'],
                'zip' => false,
                'phone' => '021123456',
                'mobile' => false,
                'email' => false,
                'website' => false,
                'active' => true,
            ],
            [
                'id' => 502,
                'name' => 'New Individual Customer',
                'ref' => 'C-502',
                'company_type' => 'person',
                'is_company' => false,
                'street' => 'Jl. Contoh',
                'street2' => false,
                'city' => 'Bandung',
                'state_id' => false,
                'country_id' => [1, 'Indonesia'],
                'zip' => '40000',
                'phone' => false,
                'mobile' => '08123456789',
                'email' => false,
                'website' => false,
                'active' => false,
            ],
        ];

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->twice()
            ->with(
                'res.partner',
                ['id', 'name', 'ref', 'company_type', 'is_company', 'street', 'street2', 'city', 'state_id', 'country_id', 'zip', 'phone', 'mobile', 'email', 'website', 'active'],
                null,
                [['customer_rank', '>', 0]],
                ['active_test' => false],
            )
            ->andReturn($partners);
        $this->instance(OdooXmlRpcService::class, $odoo);

        $this->artisan('customers:sync-odoo')->assertExitCode(0);
        $this->artisan('customers:sync-odoo')->assertExitCode(0);

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('customers', [
            'id' => $existing->id,
            'name' => 'Updated Odoo Name',
            'code' => null,
            'email' => null,
            'phone' => '021123456',
            'city' => 'Jakarta',
            'customers_id_odoo' => '501',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('customers', [
            'name' => 'New Individual Customer',
            'customer_type' => 'individual',
            'customers_id_odoo' => '502',
            'is_active' => false,
        ]);
        $this->assertDatabaseMissing('customers', ['customers_id_odoo' => '503']);
        $this->assertDatabaseMissing('customers', ['name' => 'Customer Without Odoo ID']);
    }

    public function test_empty_odoo_result_does_not_delete_existing_master_customers(): void
    {
        Customer::query()->create([
            'customer_type' => 'company',
            'name' => 'Existing Customer',
            'customers_id_odoo' => '501',
            'is_active' => true,
        ]);

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')->once()->andReturn([]);
        $sync = new OdooCustomerSyncService($odoo);

        try {
            $sync->sync();
            $this->fail('An empty Odoo result must abort the refresh.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('returned no customer partners', $exception->getMessage());
        }

        $this->assertDatabaseHas('customers', [
            'name' => 'Existing Customer',
            'customers_id_odoo' => '501',
        ]);
    }

    public function test_refresh_removes_stale_assignments_and_respects_customer_user_type(): void
    {
        Customer::query()->create([
            'customer_type' => 'company',
            'name' => 'Current Odoo Customer',
            'customers_id_odoo' => '501',
            'is_active' => true,
        ]);
        $stale = Customer::query()->create([
            'customer_type' => 'company',
            'name' => 'Assigned Stale Customer',
            'customers_id_odoo' => '503',
            'is_active' => true,
        ]);
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Stale-only User', 'customer_id' => $stale->id, 'is_customer_user' => true],
            ['id' => 2, 'name' => 'Multi-customer User', 'customer_id' => $stale->id, 'is_customer_user' => true],
            ['id' => 3, 'name' => 'Internal User', 'customer_id' => null, 'is_customer_user' => false],
        ]);
        DB::table('customer_user')->insert([
            ['customer_id' => $stale->id, 'user_id' => 1],
            ['customer_id' => $stale->id, 'user_id' => 2],
            ['customer_id' => Customer::query()->where('customers_id_odoo', '501')->value('id'), 'user_id' => 2],
            ['customer_id' => Customer::query()->where('customers_id_odoo', '501')->value('id'), 'user_id' => 3],
        ]);

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')->once()->andReturn([
            ['id' => 501, 'name' => 'Updated Odoo Name'],
            ['id' => 502, 'name' => 'Another Odoo Customer'],
        ]);
        $sync = new OdooCustomerSyncService($odoo);

        $counts = $sync->sync();

        $this->assertSame(1, $counts['deleted']);
        $this->assertDatabaseMissing('customers', ['customers_id_odoo' => '503']);
        $this->assertDatabaseMissing('customer_user', ['customer_id' => $stale->id]);
        $this->assertDatabaseHas('customer_user', [
            'customer_id' => Customer::query()->where('customers_id_odoo', '501')->value('id'),
            'user_id' => 2,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => 1,
            'customer_id' => null,
            'is_customer_user' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => 2,
            'customer_id' => null,
            'is_customer_user' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => 3,
            'is_customer_user' => false,
        ]);

        $access = new CrossOdooCustomerAccessService(Mockery::mock(OdooXmlRpcService::class));
        $this->assertSame([], $access->accessibleCustomers(User::query()->findOrFail(1)));
        $this->assertSame(
            [501],
            array_column($access->accessibleCustomers(User::query()->findOrFail(2)), 'customer_id')
        );
        $this->assertSame(
            [502, 501],
            array_column($access->accessibleCustomers(User::query()->findOrFail(3)), 'customer_id')
        );
    }
}

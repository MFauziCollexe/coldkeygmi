<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ColdChainActivity;
use App\Models\ColdChainRepackShift;
use App\Models\User;
use App\Services\OdooApprovalActivitySyncService;
use App\Services\OdooXmlRpcService;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class ColdChainDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->boolean('is_customer_user')->default(false);
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
        });
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('customers_id_odoo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
        });
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->boolean('is_manager')->default(false);
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->string('name')->nullable();
            $table->string('nik')->nullable();
            $table->string('employment_status')->nullable();
        });
        Schema::create('module_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('module_key');
        });
        Schema::create('customer_user', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('user_id');
            $table->primary(['customer_id', 'user_id']);
        });

        $migration = require base_path('database/migrations/2026_12_11_000001_create_cold_chain_dashboard_tables.php');
        $migration->up();
        $remarksMigration = require base_path('database/migrations/2026_12_11_000002_add_remarks_to_cold_chain_activities_table.php');
        $remarksMigration->up();
        $approvalFieldsMigration = require base_path('database/migrations/2026_12_14_000001_add_approval_subject_to_cold_chain_tables.php');
        $approvalFieldsMigration->up();
        $odooFieldsMigration = require base_path('database/migrations/2026_12_14_000002_add_odoo_fields_to_cold_chain_activities.php');
        $odooFieldsMigration->up();
        $endProcessMigration = require base_path('database/migrations/2026_12_14_000003_add_end_process_to_cold_chain_activities.php');
        $endProcessMigration->up();
        $changePlanMigration = require base_path('database/migrations/2026_12_15_000001_add_change_plan_to_cold_chain_activities_table.php');
        $changePlanMigration->up();

        $this->withoutMiddleware(Authenticate::class);
        $admin = (new User())->forceFill([
            'name' => 'Dashboard Admin',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);
        $this->actingAs($admin);
    }

    public function test_dashboard_lists_active_master_customers_and_saved_schedule_for_selected_date(): void
    {
        $activeCustomer = Customer::query()->create(['name' => 'Customer Aktif', 'is_active' => true]);
        Customer::query()->create(['name' => 'Customer Nonaktif', 'is_active' => false]);

        $this->get('/dashboard?date=2026-12-03')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('customers', 1)
                ->where('customers.0.id', $activeCustomer->id)
                ->where('customers.0.name', 'Customer Aktif')
                ->where('activities', [])
                ->where('repackShifts', [])
                ->where('dashboardAccess.view', true)
                ->where('dashboardAccess.viewRepackSchedule', true)
                ->where('dashboardAccess.manageActivities', true)
                ->where('filters.date', '2026-12-03'));
    }

    public function test_customer_dashboard_only_shows_assigned_customer_transactions(): void
    {
        $assignedCustomer = Customer::query()->create(['name' => 'Citra Rasa Makmur Investindo', 'is_active' => true]);
        $otherCustomer = Customer::query()->create(['name' => 'Pangan Lestari', 'is_active' => true]);
        $assignedActivity = ColdChainActivity::query()->create([
            'activity_date' => '2026-12-15',
            'activity_type' => 'inbound',
            'customer_id' => $assignedCustomer->id,
            'customer_name' => $assignedCustomer->name,
            'loading_status' => 'belum_merapat',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ]);
        $otherActivity = ColdChainActivity::query()->create([
            'activity_date' => '2026-12-15',
            'activity_type' => 'outbound',
            'customer_id' => $otherCustomer->id,
            'customer_name' => $otherCustomer->name,
            'loading_status' => 'belum_merapat',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ]);
        ColdChainRepackShift::query()->create([
            'shift_date' => '2026-12-15',
            'customer_id' => $assignedCustomer->id,
            'customer_name' => $assignedCustomer->name,
            'job' => 'Re-pack',
            'item' => 'Assigned item',
            'shift_number' => 1,
            'start_time' => '07:00',
            'end_time' => '19:00',
            'pic' => 'PIC',
            'status' => 'waiting',
            'doc_scan_status' => 'pending',
        ]);
        ColdChainRepackShift::query()->create([
            'shift_date' => '2026-12-15',
            'customer_id' => $otherCustomer->id,
            'customer_name' => $otherCustomer->name,
            'job' => 'Re-pack',
            'item' => 'Other customer item',
            'shift_number' => 2,
            'start_time' => '07:00',
            'end_time' => '19:00',
            'pic' => 'PIC',
            'status' => 'waiting',
            'doc_scan_status' => 'pending',
        ]);
        $customerUser = (new User())->forceFill([
            'name' => 'Citra Customer User',
            'email' => 'citra@example.com',
            'customer_id' => $assignedCustomer->id,
            'is_customer_user' => true,
            'is_admin' => true,
        ]);
        User::withoutEvents(fn () => $customerUser->save());
        $customerUser->customers()->attach($assignedCustomer->id);
        $this->actingAs($customerUser);

        $this->get('/dashboard?date=2026-12-15')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('customers', 1)
                ->where('customers.0.id', $assignedCustomer->id)
                ->has('activities', 1)
                ->where('activities.0.id', $assignedActivity->id)
                ->where('activities.0.customerName', $assignedCustomer->name)
                ->has('repackShifts', 1)
                ->where('repackShifts.0.customerName', $assignedCustomer->name));

        $this->getJson('/dashboard/cold-chain-activities/refresh?date=2026-12-15')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assignedActivity->id);

        $this->put("/dashboard/cold-chain-activities/{$otherActivity->id}", [])
            ->assertNotFound();
    }

    public function test_activity_refresh_endpoint_returns_current_values_without_legacy_fallback_for_approval_records(): void
    {
        $customer = Customer::query()->create(['name' => 'Customer Approval', 'is_active' => true]);
        ColdChainActivity::query()->create([
            'activity_date' => '2026-12-03',
            'activity_type' => 'inbound',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'approval_subject' => 'REQ/IN/00123',
            'start_process' => '2026-12-03 09:00:00',
            'end_process' => '2026-12-03 10:00:00',
            'loading_status' => 'loading',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ]);

        $this->getJson('/dashboard/cold-chain-activities/refresh?date=2026-12-03')
            ->assertOk()
            ->assertJsonPath('data.0.approvalSubject', 'REQ/IN/00123')
            ->assertJsonPath('data.0.loadingStart', null)
            ->assertJsonPath('data.0.loadingFinish', null)
            ->assertJsonPath('data.0.loadingStatus', 'waiting_loading');
    }

    public function test_approval_subject_endpoint_can_force_refresh_its_cached_options(): void
    {
        Cache::put('dashboard:odoo-approval-subjects:v3', [
            ['approvalSubject' => 'REQ/OUT/01760'],
        ]);

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'approval.request',
                [
                    'name',
                    'partner_id',
                    'x_studio_vehicle_plate_number',
                    'ns_container_code',
                    'x_studio_driver',
                    'x_studio_arrival_departure_time',
                    'x_studio_start_process_1',
                    'x_studio_end_process',
                ],
                null,
                [],
            )
            ->andReturn([
                ['name' => 'REQ/IN/01760', 'partner_id' => false],
            ]);
        $this->app->instance(OdooXmlRpcService::class, $odoo);

        $this->getJson('/dashboard/approval-subjects?refresh=1')
            ->assertOk()
            ->assertJsonPath('data.0.approvalSubject', 'REQ/IN/01760');
    }

    public function test_customer_approval_subject_options_are_limited_to_assigned_customer(): void
    {
        $assignedCustomer = Customer::query()->create([
            'name' => 'Citra Rasa Makmur Investindo',
            'customers_id_odoo' => '101',
            'is_active' => true,
        ]);
        Customer::query()->create([
            'name' => 'Pangan Lestari',
            'customers_id_odoo' => '202',
            'is_active' => true,
        ]);
        $customerUser = (new User())->forceFill([
            'name' => 'Citra Customer User',
            'email' => 'citra-approvals@example.com',
            'customer_id' => $assignedCustomer->id,
            'is_customer_user' => true,
            'is_admin' => true,
        ]);
        User::withoutEvents(fn () => $customerUser->save());
        $customerUser->customers()->attach($assignedCustomer->id);
        $this->actingAs($customerUser);

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->andReturn([
                ['name' => 'REQ/IN/001', 'partner_id' => [101, 'Citra Rasa Makmur Investindo']],
                ['name' => 'REQ/IN/002', 'partner_id' => [202, 'Pangan Lestari']],
            ]);
        $this->app->instance(OdooXmlRpcService::class, $odoo);

        $this->getJson('/dashboard/approval-subjects?refresh=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.approvalSubject', 'REQ/IN/001');
    }

    public function test_loading_status_comes_from_approval_subject_process_times(): void
    {
        $customer = Customer::query()->create(['name' => 'Customer Approval', 'is_active' => true]);
        $approvalActivities = [
            [
                'approval_subject' => 'REQ/WAITING',
                'loading_start' => null,
                'loading_finish' => null,
                'expected_status' => 'waiting_loading',
            ],
            [
                'approval_subject' => 'REQ/LOADING',
                'loading_start' => '09:00:00',
                'loading_finish' => null,
                'expected_status' => 'loading',
            ],
            [
                'approval_subject' => 'REQ/DONE',
                'loading_start' => '09:00:00',
                'loading_finish' => '10:00:00',
                'expected_status' => 'done',
            ],
        ];

        foreach ($approvalActivities as $approvalActivity) {
            ColdChainActivity::query()->create([
                'activity_date' => '2026-12-03',
                'activity_type' => 'inbound',
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'approval_subject' => $approvalActivity['approval_subject'],
                'loading_start' => $approvalActivity['loading_start'],
                'loading_finish' => $approvalActivity['loading_finish'],
                'loading_status' => 'belum_merapat',
                'doc_scan_status' => 'pending',
                'pallet_count' => 1,
                'net_weight_kg' => 100,
            ]);
        }
        ColdChainActivity::query()->create([
            'activity_date' => '2026-12-03',
            'activity_type' => 'inbound',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'approval_subject' => null,
            'loading_status' => 'waiting_loading',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ]);

        $response = $this->getJson('/dashboard/cold-chain-activities/refresh?date=2026-12-03')
            ->assertOk();

        foreach ($approvalActivities as $index => $approvalActivity) {
            $response->assertJsonPath("data.{$index}.approvalSubject", $approvalActivity['approval_subject'])
                ->assertJsonPath("data.{$index}.loadingStatus", $approvalActivity['expected_status']);
        }
        $response->assertJsonPath('data.3.approvalSubject', null)
            ->assertJsonPath('data.3.loadingStatus', 'belum_merapat');
    }

    public function test_approval_activity_sync_updates_linked_fields_and_is_idempotent(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);
        $oldCustomer = Customer::query()->create([
            'name' => 'Old Customer',
            'customers_id_odoo' => '7',
            'is_active' => true,
        ]);
        $matchedCustomer = Customer::query()->create([
            'name' => 'Current Customer',
            'customers_id_odoo' => '42',
            'is_active' => true,
        ]);
        $activity = ColdChainActivity::query()->create([
            'activity_date' => '2026-12-14',
            'activity_type' => 'inbound',
            'customer_id' => $oldCustomer->id,
            'customer_name' => $oldCustomer->name,
            'vehicle_number' => 'OLD PLATE',
            'container_number' => 'OLD CONTAINER',
            'driver' => 'Old Driver',
            'approval_subject' => 'REQ/IN/00123',
            'loading_status' => 'loading',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ]);

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->twice()
            ->with(
                'approval.request',
                [
                    'name',
                    'partner_id',
                    'x_studio_vehicle_plate_number',
                    'ns_container_code',
                    'x_studio_driver',
                    'x_studio_arrival_departure_time',
                    'x_studio_start_process_1',
                    'x_studio_end_process',
                ],
                null,
                [['name', 'in', ['REQ/IN/00123']]],
            )
            ->andReturn([
                [
                    'name' => 'REQ/IN/00123',
                    'partner_id' => [42, 'Current Customer'],
                    'x_studio_vehicle_plate_number' => 'B 1234 ABC',
                    'ns_container_code' => 'CONT-001',
                    'x_studio_driver' => 'Current Driver',
                    'x_studio_arrival_departure_time' => '2026-12-13 19:40:11',
                    'x_studio_start_process_1' => '2026-12-14 03:13:11',
                    'x_studio_end_process' => '2026-12-14 06:11:13',
                ],
            ]);
        $this->app->instance(OdooXmlRpcService::class, $odoo);

        $sync = app(OdooApprovalActivitySyncService::class);
        $this->assertSame(['matched' => 1, 'updated' => 1], $sync->sync());
        $this->assertSame(['matched' => 1, 'updated' => 0], $sync->sync());

        $activity->refresh();
        $this->assertSame($matchedCustomer->id, $activity->customer_id);
        $this->assertSame('Current Customer', $activity->customer_name);
        $this->assertSame('B 1234 ABC', $activity->vehicle_number);
        $this->assertSame('CONT-001', $activity->container_number);
        $this->assertSame('Current Driver', $activity->driver);
        $this->assertSame('2026-12-14 02:40:11', $activity->arrival_time->format('Y-m-d H:i:s'));
        $this->assertSame('10:13:11', $activity->loading_start);
        $this->assertSame('13:11:13', $activity->loading_finish);
    }

    public function test_inbound_outbound_activity_uses_master_customer_and_stores_manual_fields(): void
    {
        $customer = Customer::query()->create(['name' => 'PT Customer Master', 'is_active' => true]);

        $this->post('/dashboard/cold-chain-activities', [
            'activity_date' => '2026-12-03',
            'activity_type' => 'outbound',
            'loading_status' => 'belum_merapat',
            'customer_id' => $customer->id,
            'vehicle_number' => 'B 1234 ABC',
            'driver' => 'Driver Satu',
            'loading_start' => '07:00',
            'loading_finish' => '08:00',
            'destination' => 'Outlet Contoh',
            'doc_scan_status' => 'pending',
            'pallet_count' => 12,
            'net_weight_kg' => 9600.125,
        ])
            ->assertRedirect(route('dashboard', ['date' => '2026-12-03']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cold_chain_activities', [
            'activity_date' => '2026-12-03',
            'activity_type' => 'outbound',
            'customer_id' => $customer->id,
            'customer_name' => 'PT Customer Master',
            'vehicle_number' => 'B 1234 ABC',
            'destination' => 'Outlet Contoh',
            'pallet_count' => 12,
            'net_weight_kg' => 9600.125,
        ]);

        $this->get('/dashboard?date=2026-12-03')
            ->assertInertia(fn (Assert $page) => $page
                ->has('activities', 1)
                ->where('activities.0.customerName', 'PT Customer Master')
                ->where('activities.0.customerId', $customer->id)
                ->where('activities.0.destination', 'Outlet Contoh')
                ->where('activities.0.loadingStart', '07:00'));
    }

    public function test_inbound_outbound_activity_can_be_updated(): void
    {
        $originalCustomer = Customer::query()->create(['name' => 'Customer Awal', 'is_active' => true]);
        $updatedCustomer = Customer::query()->create(['name' => 'Customer Baru', 'is_active' => true]);
        $activity = ColdChainActivity::query()->create([
            'activity_date' => '2026-12-03',
            'activity_type' => 'outbound',
            'customer_id' => $originalCustomer->id,
            'customer_name' => $originalCustomer->name,
            'loading_status' => 'belum_merapat',
            'doc_scan_status' => 'pending',
            'pallet_count' => 3,
            'net_weight_kg' => 900,
        ]);

        $this->put("/dashboard/cold-chain-activities/{$activity->id}", [
            'activity_date' => '2026-12-03',
            'activity_type' => 'inbound',
            'loading_status' => 'loading',
            'customer_id' => $updatedCustomer->id,
            'vehicle_number' => 'B 5678 DEF',
            'driver' => 'Driver Baru',
            'loading_start' => '09:00',
            'loading_finish' => '10:00',
            'destination' => null,
            'doc_scan_status' => 'done_scan_upload',
            'pallet_count' => 4,
            'net_weight_kg' => 1200,
        ])
            ->assertRedirect(route('dashboard', ['date' => '2026-12-03']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cold_chain_activities', [
            'id' => $activity->id,
            'activity_type' => 'inbound',
            'customer_id' => $updatedCustomer->id,
            'customer_name' => 'Customer Baru',
            'vehicle_number' => 'B 5678 DEF',
            'loading_status' => 'loading',
            'doc_scan_status' => 'done_scan_upload',
        ]);
    }

    public function test_activity_marked_next_day_is_saved_under_the_next_date(): void
    {
        $customer = Customer::query()->create(['name' => 'Customer Next Day', 'is_active' => true]);
        $activity = ColdChainActivity::query()->create([
            'activity_date' => '2026-12-15',
            'activity_type' => 'outbound',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'loading_status' => 'belum_merapat',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ]);

        $this->put("/dashboard/cold-chain-activities/{$activity->id}", [
            'activity_date' => '2026-12-16',
            'activity_type' => 'outbound',
            'loading_status' => 'next_day',
            'customer_id' => $customer->id,
            'destination' => 'PBS',
            'change_plan' => 'next_day',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ])
            ->assertRedirect(route('dashboard', ['date' => '2026-12-16']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cold_chain_activities', [
            'id' => $activity->id,
            'activity_date' => '2026-12-16',
            'change_plan' => 'next_day',
            'loading_status' => 'next_day',
        ]);

        $this->getJson('/dashboard/cold-chain-activities/refresh?date=2026-12-16')
            ->assertOk()
            ->assertJsonPath('data.0.id', $activity->id)
            ->assertJsonPath('data.0.loadingStatus', 'next_day');
    }

    public function test_inbound_outbound_activity_can_be_deleted(): void
    {
        $customer = Customer::query()->create(['name' => 'Customer Hapus', 'is_active' => true]);
        $activity = ColdChainActivity::query()->create([
            'activity_date' => '2026-12-03',
            'activity_type' => 'inbound',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'loading_status' => 'loading',
            'doc_scan_status' => 'pending',
            'pallet_count' => 2,
            'net_weight_kg' => 500,
        ]);

        $this->delete("/dashboard/cold-chain-activities/{$activity->id}")
            ->assertRedirect(route('dashboard', ['date' => '2026-12-03']));

        $this->assertDatabaseMissing('cold_chain_activities', ['id' => $activity->id]);
    }

    public function test_inbound_activity_does_not_require_an_outbound_destination(): void
    {
        $customer = Customer::query()->create(['name' => 'PT Customer Inbound', 'is_active' => true]);

        $this->post('/dashboard/cold-chain-activities', [
            'activity_date' => '2026-12-03',
            'activity_type' => 'inbound',
            'loading_status' => 'loading',
            'customer_id' => $customer->id,
            'remarks' => 'Periksa kondisi barang saat diterima.',
            'doc_scan_status' => 'pending',
            'pallet_count' => 4,
            'net_weight_kg' => 1200,
        ])
            ->assertRedirect(route('dashboard', ['date' => '2026-12-03']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cold_chain_activities', [
            'activity_type' => 'inbound',
            'customer_name' => 'PT Customer Inbound',
            'destination' => null,
            'remarks' => 'Periksa kondisi barang saat diterima.',
        ]);

        $this->get('/dashboard?date=2026-12-03')
            ->assertInertia(fn (Assert $page) => $page
                ->where('activities.0.remarks', 'Periksa kondisi barang saat diterima.'));
    }

    public function test_activity_rejects_customer_not_active_in_master_data(): void
    {
        $customer = Customer::query()->create(['name' => 'Customer Nonaktif', 'is_active' => false]);

        $this->from('/dashboard')->post('/dashboard/cold-chain-activities', [
            'activity_date' => '2026-12-03',
            'activity_type' => 'inbound',
            'loading_status' => 'loading',
            'customer_id' => $customer->id,
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ])->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('cold_chain_activities', 0);
    }

    public function test_repack_shift_uses_master_customer_and_saves_schedule(): void
    {
        $customer = Customer::query()->create(['name' => 'Citra Rasa Makmur Investindo', 'is_active' => true]);
        $otherCustomer = Customer::query()->create(['name' => 'Customer Lain', 'is_active' => true]);

        $this->post('/dashboard/repack-shifts', [
            'shift_date' => '2026-12-03',
            'customer_id' => $otherCustomer->id,
            'job' => 'Re-pack',
            'item' => 'LOADED CRUNCH',
            'shift_number' => 1,
            'start_time' => '07:00',
            'end_time' => '19:00',
            'pic' => 'EKO + YOGA',
            'status' => 'in_progress',
            'doc_scan_status' => 'pending',
        ])
            ->assertRedirect(route('dashboard', ['date' => '2026-12-03']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cold_chain_repack_shifts', [
            'shift_date' => '2026-12-03',
            'customer_id' => $customer->id,
            'customer_name' => 'Citra Rasa Makmur Investindo',
            'item' => 'LOADED CRUNCH',
            'shift_number' => 1,
            'status' => 'in_progress',
        ]);

        $this->get('/dashboard?date=2026-12-03')
            ->assertInertia(fn (Assert $page) => $page
                ->has('repackShifts', 1)
                ->where('repackShifts.0.customerName', 'Citra Rasa Makmur Investindo')
                ->where('repackShifts.0.startTime', '07:00')
                ->where('repackShifts.0.status', 'in_progress'));
    }

    public function test_repack_shift_can_be_updated_and_deleted(): void
    {
        $originalCustomer = Customer::query()->create(['name' => 'Customer Awal', 'is_active' => true]);
        $updatedCustomer = Customer::query()->create(['name' => 'Customer Baru', 'is_active' => true]);
        $shift = ColdChainRepackShift::query()->create([
            'shift_date' => '2026-12-03',
            'customer_id' => $originalCustomer->id,
            'customer_name' => $originalCustomer->name,
            'job' => 'Re-pack',
            'item' => 'Item Lama',
            'shift_number' => 1,
            'start_time' => '07:00',
            'end_time' => '19:00',
            'pic' => 'PIC Awal',
            'status' => 'waiting',
            'doc_scan_status' => 'pending',
        ]);

        $this->put("/dashboard/repack-shifts/{$shift->id}", [
            'shift_date' => '2026-12-04',
            'customer_id' => $updatedCustomer->id,
            'job' => 'Re-pack',
            'item' => 'Item Baru',
            'shift_number' => 2,
            'start_time' => '08:00',
            'end_time' => '20:00',
            'pic' => 'PIC Baru',
            'status' => 'in_progress',
            'doc_scan_status' => 'done_scan_upload',
        ])
            ->assertRedirect(route('dashboard', ['date' => '2026-12-04']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cold_chain_repack_shifts', [
            'id' => $shift->id,
            'customer_id' => $originalCustomer->id,
            'customer_name' => $originalCustomer->name,
            'shift_date' => '2026-12-04',
            'item' => 'Item Baru',
            'status' => 'in_progress',
        ]);

        $this->delete("/dashboard/repack-shifts/{$shift->id}")
            ->assertRedirect(route('dashboard', ['date' => '2026-12-04']));
        $this->assertDatabaseMissing('cold_chain_repack_shifts', ['id' => $shift->id]);
    }

    public function test_dashboard_is_blank_and_denies_writes_without_view_access(): void
    {
        $customer = Customer::query()->create(['name' => 'Private Customer', 'is_active' => true]);
        ColdChainActivity::query()->create([
            'activity_date' => '2026-12-03',
            'activity_type' => 'inbound',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'loading_status' => 'loading',
            'doc_scan_status' => 'pending',
            'pallet_count' => 1,
            'net_weight_kg' => 100,
        ]);
        $user = (new User())->forceFill([
            'name' => 'No Dashboard Access',
            'email' => 'other@example.com',
            'is_admin' => false,
        ]);
        $this->actingAs($user);

        $this->get('/dashboard?date=2026-12-03')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboardAccess.view', false)
                ->where('dashboardAccess.viewRepackSchedule', false)
                ->where('dashboardAccess.createInbound', false)
                ->where('customers', [])
                ->where('activities', [])
                ->where('repackShifts', []));

        $this->post('/dashboard/cold-chain-activities', [])
            ->assertForbidden();
        $this->post('/dashboard/repack-shifts', [])
            ->assertForbidden();

        $allowedUser = (new User())->forceFill([
            'name' => 'Fauzi',
            'email' => 'fauzi.mukhammad@gmail.com',
            'is_admin' => false,
        ]);
        $this->actingAs($allowedUser);

        $this->get('/dashboard?date=2026-12-03')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboardAccess.view', true)
                ->where('dashboardAccess.viewRepackSchedule', true)
                ->where('dashboardAccess.createOutbound', true));
    }
}

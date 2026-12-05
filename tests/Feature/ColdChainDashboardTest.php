<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ColdChainActivity;
use App\Models\ColdChainRepackShift;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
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
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
        });
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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

        $migration = require base_path('database/migrations/2026_12_11_000001_create_cold_chain_dashboard_tables.php');
        $migration->up();
        $remarksMigration = require base_path('database/migrations/2026_12_11_000002_add_remarks_to_cold_chain_activities_table.php');
        $remarksMigration->up();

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
        $customer = Customer::query()->create(['name' => 'PT Customer Repack', 'is_active' => true]);

        $this->post('/dashboard/repack-shifts', [
            'shift_date' => '2026-12-03',
            'customer_id' => $customer->id,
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
            'customer_name' => 'PT Customer Repack',
            'item' => 'LOADED CRUNCH',
            'shift_number' => 1,
            'status' => 'in_progress',
        ]);

        $this->get('/dashboard?date=2026-12-03')
            ->assertInertia(fn (Assert $page) => $page
                ->has('repackShifts', 1)
                ->where('repackShifts.0.customerName', 'PT Customer Repack')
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
            'customer_id' => $updatedCustomer->id,
            'customer_name' => $updatedCustomer->name,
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

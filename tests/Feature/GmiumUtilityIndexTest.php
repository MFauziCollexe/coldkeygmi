<?php

namespace Tests\Feature;

use App\Models\Listrik;
use App\Models\Pdam;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GmiumUtilityIndexTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            $table->unsignedBigInteger('department_id')->nullable();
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

        Schema::create('listriks', function (Blueprint $table) {
            $table->id();
            $table->string('lokasi');
            $table->date('tanggal');
            $table->time('jam');
            $table->decimal('lbp', 14, 4);
            $table->decimal('wbp', 14, 4)->nullable();
            $table->decimal('total', 14, 4)->nullable();
            $table->decimal('kvarh', 14, 4)->nullable();
            $table->string('foto_path')->nullable();
            $table->string('foto_path_2')->nullable();
            $table->string('foto_path_3')->nullable();
            $table->string('foto_path_4')->nullable();
            $table->timestamps();
        });

        Schema::create('pdams', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->time('jam_1')->nullable();
            $table->decimal('meter_1', 14, 4)->nullable();
            $table->time('jam_2')->nullable();
            $table->decimal('meter_2', 14, 4)->nullable();
            $table->string('foto_path_1')->nullable();
            $table->string('foto_path_2')->nullable();
            $table->timestamps();
        });

        $migration = require base_path('database/migrations/2026_12_10_000001_add_query_indexes_to_gmium_utility_tables.php');
        $migration->up();

        $admin = (new User)->forceFill([
            'name' => 'Utility Admin',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);
        $this->actingAs($admin);
        $this->withoutMiddleware(Authenticate::class);
    }

    public function test_monthly_utility_pages_use_indexes_and_return_only_the_requested_month(): void
    {
        Listrik::query()->create([
            'lokasi' => 'GMI',
            'tanggal' => '2026-02-10',
            'jam' => '08:00',
            'lbp' => 100,
        ]);
        Listrik::query()->create([
            'lokasi' => 'GMI',
            'tanggal' => '2026-01-31',
            'jam' => '08:00',
            'lbp' => 90,
        ]);
        Listrik::query()->create([
            'lokasi' => 'CRMI',
            'tanggal' => '2026-02-11',
            'jam' => '08:00',
            'lbp' => 80,
        ]);
        Pdam::query()->create([
            'tanggal' => '2026-02-10',
            'meter_1' => 100,
        ]);
        Pdam::query()->create([
            'tanggal' => '2026-01-31',
            'meter_1' => 90,
        ]);

        $this->get('/gmium/listrik?bulan=2026-02&lokasi=GMI')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('records.data', 1)
                ->where('records.data.0.tanggal', '2026-02-10')
                ->where('filters.lokasi', 'GMI'));

        $this->get('/gmisl/pdam?bulan=2026-02')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('records.data', 1)
                ->where('records.data.0.tanggal', '2026-02-10'));

        $listrikIndexes = array_column(Schema::getIndexes('listriks'), 'columns');
        $pdamIndexes = array_column(Schema::getIndexes('pdams'), 'columns');

        $this->assertContains(['lokasi', 'tanggal', 'jam', 'id'], $listrikIndexes);
        $this->assertContains(['tanggal', 'id'], $pdamIndexes);
    }
}

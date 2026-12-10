<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureModulePermission;
use App\Models\ConsumableStockItem;
use App\Models\ConsumableStockUsage;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConsumableStockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $migration = require base_path('database/migrations/2026_12_12_000001_create_consumable_stock_tables.php');
        $migration->up();

        $this->withoutMiddleware([
            Authenticate::class,
            EnsureModulePermission::class,
        ]);
    }

    public function test_stock_summary_is_calculated_from_opening_orders_purchases_and_usage(): void
    {
        $this->post('/gmiit/stok-consumable-it/orders', [
            'name' => 'Saldo Awal',
            'order_type' => 'opening',
            'order_date' => '2026-11-01',
            'label_qty' => 35,
            'ribbon_qty' => 17,
        ])->assertRedirect(route('gmiit.consumable-stock.index'));

        $this->post('/gmiit/stok-consumable-it/orders', [
            'name' => 'Order Baru',
            'order_type' => 'purchase',
            'order_date' => '2026-12-01',
            'label_qty' => 72,
            'ribbon_qty' => 36,
        ])->assertRedirect(route('gmiit.consumable-stock.index'));

        $ribbon = ConsumableStockItem::query()->where('item_key', 'ribbon')->firstOrFail();
        $this->post('/gmiit/stok-consumable-it/usages', [
            'item_id' => $ribbon->id,
            'used_at' => '2026-12-02',
            'quantity' => 5,
            'note' => 'Operasional barcode',
        ])->assertRedirect(route('gmiit.consumable-stock.index'));

        $orderAggregateQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$orderAggregateQueries): void {
            if (str_contains(strtolower($query->sql), 'sum(label_qty)')) {
                $orderAggregateQueries++;
            }
        });

        $this->get('/gmiit/stok-consumable-it')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('GMIIT/ConsumableStock/Index')
                ->has('stock', 2)
                ->where('stock.0.key', 'label')
                ->where('stock.0.oldStock', 35)
                ->where('stock.0.newStock', 72)
                ->where('stock.0.remaining', 107)
                ->where('stock.1.key', 'ribbon')
                ->where('stock.1.oldStock', 17)
                ->where('stock.1.newStock', 36)
                ->where('stock.1.used', 5)
                ->where('stock.1.remaining', 48)
                ->has('orders', 2)
                ->has('usages', 1));

        $this->assertSame(1, $orderAggregateQueries);
    }

    public function test_usage_cannot_exceed_balance_and_deleting_usage_restores_stock(): void
    {
        $this->post('/gmiit/stok-consumable-it/orders', [
            'name' => 'Saldo Awal',
            'order_type' => 'opening',
            'order_date' => '2026-11-01',
            'label_qty' => 3,
            'ribbon_qty' => 0,
        ])->assertRedirect(route('gmiit.consumable-stock.index'));

        $label = ConsumableStockItem::query()->where('item_key', 'label')->firstOrFail();
        $payload = [
            'item_id' => $label->id,
            'used_at' => '2026-12-02',
            'quantity' => 4,
            'note' => 'Pemakaian melebihi saldo',
        ];

        $this->post('/gmiit/stok-consumable-it/usages', $payload)
            ->assertSessionHasErrors('quantity');
        $this->assertSame(0, $label->fresh()->total_out);
        $this->assertDatabaseCount('consumable_stock_usages', 0);

        $payload['quantity'] = 3;
        $this->post('/gmiit/stok-consumable-it/usages', $payload)
            ->assertRedirect(route('gmiit.consumable-stock.index'));
        $usage = ConsumableStockUsage::query()->firstOrFail();
        $this->assertSame(3, $label->fresh()->total_out);

        $this->delete("/gmiit/stok-consumable-it/usages/{$usage->id}")
            ->assertRedirect(route('gmiit.consumable-stock.index'));

        $this->assertSame(0, $label->fresh()->total_out);
        $this->assertDatabaseCount('consumable_stock_usages', 0);
    }

    public function test_order_requires_a_nonzero_quantity(): void
    {
        $this->post('/gmiit/stok-consumable-it/orders', [
            'name' => 'Order Kosong',
            'order_type' => 'purchase',
            'order_date' => '2026-12-01',
            'label_qty' => 0,
            'ribbon_qty' => 0,
        ])->assertSessionHasErrors('label_qty');

        $this->assertDatabaseCount('consumable_stock_orders', 0);
    }
}

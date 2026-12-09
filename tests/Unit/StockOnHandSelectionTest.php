<?php

namespace Tests\Unit;

use App\Http\Controllers\CrossOdoo\StockOnHandController;
use App\Services\OdooXmlRpcService;
use Illuminate\Http\Request;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

class StockOnHandSelectionTest extends TestCase
{
    public function test_all_item_selection_includes_every_product_for_the_selected_customer(): void
    {
        $controller = new StockOnHandController;
        $method = new ReflectionMethod($controller, 'resolveSelection');
        $method->setAccessible(true);

        $selection = $method->invoke(
            $controller,
            Request::create('/', 'GET', ['customer_id' => 10, 'product_id' => [0]]),
            [['customer_id' => 10, 'customer_name' => 'Customer A']],
            [
                ['product_id' => 101, 'customer_id' => 10, 'product_name' => 'Product A'],
                ['product_id' => 102, 'customer_id' => 10, 'product_name' => 'Product B'],
                ['product_id' => 201, 'customer_id' => 20, 'product_name' => 'Other customer product'],
            ],
        );

        $this->assertSame([], $selection['selectedProductIds']);
        $this->assertNull($selection['selectedProductId']);
        $this->assertSame('All Item', $selection['productName']);
    }

    public function test_single_product_selection_remains_scoped_to_the_customer(): void
    {
        $controller = new StockOnHandController;
        $method = new ReflectionMethod($controller, 'resolveSelection');
        $method->setAccessible(true);

        $selection = $method->invoke(
            $controller,
            Request::create('/', 'GET', ['customer_id' => 10, 'product_id' => [102]]),
            [['customer_id' => 10, 'customer_name' => 'Customer A']],
            [
                ['product_id' => 101, 'customer_id' => 10, 'product_name' => 'Product A'],
                ['product_id' => 102, 'customer_id' => 10, 'product_name' => 'Product B'],
                ['product_id' => 201, 'customer_id' => 20, 'product_name' => 'Other customer product'],
            ],
        );

        $this->assertSame([102], $selection['selectedProductIds']);
        $this->assertSame(102, $selection['selectedProductId']);
        $this->assertSame('Product B', $selection['productName']);
    }

    public function test_all_item_soh_fetches_products_templates_and_quants_in_batches(): void
    {
        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with('product.product', ['id', 'product_tmpl_id'], null, [['product_tmpl_id', 'in', [101, 102]]])
            ->andReturn([
                ['id' => 1001, 'product_tmpl_id' => [101, 'Product A']],
                ['id' => 1002, 'product_tmpl_id' => [102, 'Product B']],
            ]);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'product.template',
                ['id', 'default_code', 'name', 'weight', 'uom_id'],
                null,
                [['id', 'in', [101, 102]]],
                ['lang' => 'en_US'],
            )
            ->andReturn([
                ['id' => 101, 'default_code' => 'A', 'name' => 'Product A', 'weight' => 1, 'uom_id' => false],
                ['id' => 102, 'default_code' => 'B', 'name' => 'Product B', 'weight' => 1, 'uom_id' => false],
            ]);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'stock.quant',
                ['id', 'product_id', 'lot_id', 'location_id', 'package_id', 'quantity', 'reserved_quantity', 'ns_weight', 'owner_id', 'ns_plate_number'],
                null,
                [
                    ['location_id.usage', 'in', ['internal', 'transit']],
                    ['quantity', '>', 0],
                    ['product_id', 'in', [1001, 1002]],
                    '|',
                    ['owner_id', '=', false],
                    ['owner_id', '=', 10],
                ],
            )
            ->andReturn([]);

        $controller = new StockOnHandController;
        $method = new ReflectionMethod($controller, 'computeGroupedRowsForProducts');
        $method->setAccessible(true);

        $rows = $method->invoke(
            $controller,
            $odoo,
            [
                ['product_id' => 101, 'customer_id' => 10],
                ['product_id' => 102, 'customer_id' => 10],
            ],
            10,
            '2026-12-09',
            'Customer A',
        );

        $this->assertSame([], $rows);
    }

    public function test_soh_history_is_limited_to_lots_present_in_current_quants(): void
    {
        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'stock.move.line',
                ['id', 'product_id', 'lot_id', 'reference', 'picking_id', 'location_id', 'location_dest_id', 'picking_type_id'],
                null,
                [
                    ['state', '=', 'done'],
                    ['product_id', 'in', [1001, 1002]],
                    ['date', '>=', '2024-01-01 00:00:00'],
                    ['lot_id', 'in', [31, 32]],
                ],
            )
            ->andReturn([]);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'stock.move.line',
                ['id', 'product_id', 'lot_id', 'reference', 'picking_id', 'location_id', 'location_dest_id', 'picking_type_id'],
                null,
                [
                    ['state', '=', 'done'],
                    ['product_id', 'in', [1002]],
                    ['date', '>=', '2024-01-01 00:00:00'],
                    ['lot_id', '=', false],
                ],
            )
            ->andReturn([]);

        $controller = new StockOnHandController;
        $method = new ReflectionMethod($controller, 'fetchMovementHistory');
        $method->setAccessible(true);

        $history = $method->invoke($controller, $odoo, [1001, 1002], [31, 32], [1002]);

        $this->assertSame(['preferences' => [], 'sourceDocs' => [], 'nopols' => []], $history);
    }
}

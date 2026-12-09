<?php

namespace Tests\Unit;

use App\Http\Controllers\CrossOdoo\RekapInboundController;
use App\Http\Controllers\CrossOdoo\RekapOutboundController;
use App\Services\OdooXmlRpcService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

class RekapMovementTypeTest extends TestCase
{
    #[DataProvider('regularMovementTypes')]
    public function test_recap_keeps_only_regular_inbound_and_outbound(string $controllerClass, string $label, string $expectedDirection): void
    {
        $controller = new $controllerClass;
        $method = new ReflectionMethod($controller, 'movementDirection');
        $method->setAccessible(true);

        $this->assertSame(
            $expectedDirection,
            $method->invoke($controller, ['picking_type_id' => [1, $label]])
        );
    }

    public static function regularMovementTypes(): array
    {
        return [
            'inbound receipts' => [RekapInboundController::class, 'Receipts', 'in'],
            'prefixed inbound receipts' => [RekapInboundController::class, 'WH: Receipts', 'in'],
            'outbound delivery orders' => [RekapOutboundController::class, 'Delivery Orders', 'out'],
            'prefixed outbound delivery orders' => [RekapOutboundController::class, 'WH: Delivery Orders', 'out'],
        ];
    }

    #[DataProvider('excludedMovementTypes')]
    public function test_recap_excludes_returns_and_other_movement_types(string $controllerClass, string $label): void
    {
        $controller = new $controllerClass;
        $method = new ReflectionMethod($controller, 'movementDirection');
        $method->setAccessible(true);

        $this->assertNull(
            $method->invoke($controller, ['picking_type_id' => [1, $label]])
        );
    }

    public static function excludedMovementTypes(): array
    {
        return [
            'inbound return' => [RekapInboundController::class, 'Return Receipts'],
            'outbound return' => [RekapOutboundController::class, 'Return Receipts'],
            'repack inbound' => [RekapInboundController::class, 'Repack Inbound'],
            'repack outbound' => [RekapOutboundController::class, 'Repack Outbound'],
            'adjustment inbound' => [RekapInboundController::class, 'Adjustment Inbound'],
            'adjustment outbound' => [RekapOutboundController::class, 'Adjustment Outbound'],
            'credit note' => [RekapInboundController::class, 'Credit Note'],
            'other type containing receipts' => [RekapInboundController::class, 'Custom Receipts Adjustment'],
            'other type with inbound locations' => [RekapInboundController::class, 'Internal Transfer'],
        ];
    }

    public function test_recap_uses_actual_line_quantity_before_global_move_fallback(): void
    {
        $controller = new RekapInboundController;
        $method = new ReflectionMethod($controller, 'resolveActualQuantity');
        $method->setAccessible(true);

        $this->assertSame(
            ['quantity' => 3.0, 'source' => 'Aktual mutasi: stock.move.line.quantity', 'available' => true, 'fallback_allocated' => false],
            $method->invoke($controller, ['quantity' => 3, 'move_id' => [5, 'MOVE/5']], [5 => 8.0], [5 => 3.0], false)
        );
        $this->assertSame(
            ['quantity' => 5.0, 'source' => 'Fallback global: sisa stock.move.quantity setelah aktual per baris dikurangkan; dialokasikan satu kali per mutasi', 'available' => true, 'fallback_allocated' => true],
            $method->invoke($controller, ['move_id' => [5, 'MOVE/5']], [5 => 8.0], [5 => 3.0], false)
        );
        $this->assertSame(
            ['quantity' => 0.0, 'source' => 'Fallback global: sisa stock.move.quantity setelah aktual per baris dikurangkan; dialokasikan satu kali per mutasi', 'available' => true, 'fallback_allocated' => false],
            $method->invoke($controller, ['move_id' => [5, 'MOVE/5']], [5 => 8.0], [5 => 3.0], true)
        );
        $this->assertSame(
            ['quantity' => null, 'source' => 'Kuantitas aktual dan fallback global tidak tersedia; kuantitas demand tidak digunakan', 'available' => false, 'fallback_allocated' => false],
            $method->invoke($controller, ['product_uom_qty' => 10], [], [], false)
        );
    }

    public function test_outbound_delivery_address_child_uses_the_odoo_child_field(): void
    {
        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'stock.picking',
                ['id', 'name', 'origin', 'partner_id', 'x_studio_no_kendaraan', 'ns_partner_child_id'],
                null,
                [['id', 'in', [3577]]],
            )
            ->andReturn([[
                'id' => 3577,
                'name' => 'GMI/DO/03577',
                'partner_id' => [10, 'PT ONE SUITE TECHNOLOGIES'],
                'ns_partner_child_id' => [11, 'PT ONE SUITE TECHNOLOGIES, CV. KATUFIS'],
            ]]);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with('res.partner', ['id', 'ref', 'name'], null, [['id', 'in', [10]]])
            ->andReturn([['id' => 10, 'ref' => 'OS01', 'name' => 'PT ONE SUITE TECHNOLOGIES']]);

        $controller = new RekapOutboundController;
        $method = new ReflectionMethod($controller, 'fetchPickings');
        $method->setAccessible(true);
        $pickings = $method->invoke($controller, $odoo, [3577]);

        $this->assertSame('PT ONE SUITE TECHNOLOGIES', $pickings['_partners'][10]['name']);
        $this->assertSame('PT ONE SUITE TECHNOLOGIES, CV. KATUFIS', $pickings[3577]['delivery_address_child']);
    }

    public function test_outbound_all_items_fetches_variants_and_move_lines_in_batches(): void
    {
        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with('product.product', ['id'], null, [['product_tmpl_id', 'in', [11, 12]]])
            ->andReturn([['id' => 101], ['id' => 102]]);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'stock.move.line',
                ['id', 'date', 'quantity', 'ns_actual_weight', 'product_id', 'lot_id', 'owner_id', 'picking_id', 'move_id', 'product_uom_id', 'reference', 'picking_type_id', 'location_id', 'location_dest_id'],
                null,
                [
                    ['state', '=', 'done'],
                    ['product_id', 'in', [101, 102]],
                    ['date', '>=', '2026-01-01 00:00:00'],
                    ['date', '<=', '2026-01-31 23:59:59'],
                ],
            )
            ->andReturn([]);

        $controller = new RekapOutboundController;
        $method = new ReflectionMethod($controller, 'buildAllRows');
        $method->setAccessible(true);

        $rows = $method->invoke(
            $controller,
            $odoo,
            [],
            501,
            [
                ['product_id' => 11, 'customer_id' => 501],
                ['product_id' => 12, 'customer_id' => 501],
            ],
            '2026-01-01',
            '2026-01-31',
        );

        $this->assertSame([], $rows);
    }

    public function test_inbound_all_items_fetches_variants_and_move_lines_in_batches(): void
    {
        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with('product.product', ['id'], null, [['product_tmpl_id', 'in', [11, 12]]])
            ->andReturn([['id' => 101], ['id' => 102]]);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
                'stock.move.line',
                ['id', 'date', 'quantity', 'ns_actual_weight', 'product_id', 'lot_id', 'owner_id', 'picking_id', 'move_id', 'product_uom_id', 'reference', 'picking_type_id', 'location_id', 'location_dest_id'],
                null,
                [
                    ['state', '=', 'done'],
                    ['product_id', 'in', [101, 102]],
                    ['date', '>=', '2026-01-01 00:00:00'],
                    ['date', '<=', '2026-01-31 23:59:59'],
                ],
            )
            ->andReturn([]);

        $controller = new RekapInboundController;
        $method = new ReflectionMethod($controller, 'buildAllRows');
        $method->setAccessible(true);

        $rows = $method->invoke(
            $controller,
            $odoo,
            [],
            501,
            [
                ['product_id' => 11, 'customer_id' => 501],
                ['product_id' => 12, 'customer_id' => 501],
            ],
            '2026-01-01',
            '2026-01-31',
        );

        $this->assertSame([], $rows);
    }
}

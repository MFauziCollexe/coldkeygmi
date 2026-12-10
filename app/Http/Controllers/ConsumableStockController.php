<?php

namespace App\Http\Controllers;

use App\Models\ConsumableStockItem;
use App\Models\ConsumableStockOrder;
use App\Models\ConsumableStockUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ConsumableStockController extends Controller
{
    public function index()
    {
        $items = ConsumableStockItem::query()
            ->orderBy('id')
            ->get(['id', 'item_key', 'name', 'total_in', 'total_out']);
        $orderTotals = ConsumableStockOrder::query()
            ->selectRaw('order_type, SUM(label_qty) as label_qty, SUM(ribbon_qty) as ribbon_qty')
            ->groupBy('order_type')
            ->get()
            ->keyBy('order_type');
        $orders = ConsumableStockOrder::query()
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get(['id', 'name', 'order_type', 'order_date', 'label_qty', 'ribbon_qty', 'note'])
            ->map(fn (ConsumableStockOrder $order) => [
                'id' => $order->id,
                'name' => $order->name,
                'type' => $order->order_type,
                'date' => $order->order_date->toDateString(),
                'labelQty' => $order->label_qty,
                'ribbonQty' => $order->ribbon_qty,
                'note' => $order->note,
            ]);

        $usages = ConsumableStockUsage::query()
            ->with('item:id,name,item_key')
            ->orderByDesc('used_at')
            ->orderByDesc('id')
            ->get(['id', 'item_id', 'used_at', 'quantity', 'note'])
            ->map(fn (ConsumableStockUsage $usage) => [
                'id' => $usage->id,
                'itemId' => $usage->item_id,
                'type' => $usage->item->item_key,
                'itemName' => $usage->item->name,
                'date' => $usage->used_at->toDateString(),
                'quantity' => $usage->quantity,
                'note' => $usage->note,
            ]);

        $stock = $items->map(function (ConsumableStockItem $item) use ($orderTotals) {
            $quantityColumn = $item->item_key === 'label' ? 'label_qty' : 'ribbon_qty';
            $oldStock = (int) ($orderTotals->get('opening')?->{$quantityColumn} ?? 0);
            $newStock = (int) ($orderTotals->get('purchase')?->{$quantityColumn} ?? 0);
            $total = $oldStock + $newStock;
            $remaining = $item->total_in - $item->total_out;

            return [
                'id' => $item->id,
                'key' => $item->item_key,
                'name' => $item->name,
                'oldStock' => $oldStock,
                'newStock' => $newStock,
                'total' => $total,
                'used' => $item->total_out,
                'remaining' => $remaining,
                'availability' => $total > 0 ? (int) round(($remaining / $total) * 100) : 0,
            ];
        })->values();

        return Inertia::render('GMIIT/ConsumableStock/Index', [
            'stock' => $stock,
            'orders' => $orders,
            'usages' => $usages,
        ]);
    }

    public function storeOrder(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'order_type' => ['required', Rule::in(['opening', 'purchase'])],
            'order_date' => ['required', 'date'],
            'label_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'ribbon_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['label_qty'] = (int) $data['label_qty'];
        $data['ribbon_qty'] = (int) $data['ribbon_qty'];

        if ($data['label_qty'] === 0 && $data['ribbon_qty'] === 0) {
            throw ValidationException::withMessages([
                'label_qty' => 'Masukkan jumlah Label atau Ribbon yang lebih dari 0.',
            ]);
        }

        DB::transaction(function () use ($data, $request): void {
            ConsumableStockOrder::query()->create([
                ...$data,
                'recorded_by' => $request->user()?->id,
            ]);

            foreach (['label' => 'label_qty', 'ribbon' => 'ribbon_qty'] as $key => $quantityField) {
                if ($data[$quantityField] === 0) {
                    continue;
                }

                $item = ConsumableStockItem::query()
                    ->where('item_key', $key)
                    ->lockForUpdate()
                    ->firstOrFail();
                $item->increment('total_in', $data[$quantityField]);
            }
        });

        return redirect()->route('gmiit.consumable-stock.index')
            ->with('success', 'Order stok berhasil dicatat.');
    }

    public function storeUsage(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', Rule::exists('consumable_stock_items', 'id')],
            'used_at' => ['required', 'date'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $item = ConsumableStockItem::query()
                ->whereKey($data['item_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $remaining = $item->total_in - $item->total_out;

            if ($data['quantity'] > $remaining) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah pemakaian melebihi sisa stok {$item->name} ({$remaining} roll).",
                ]);
            }

            $item->increment('total_out', $data['quantity']);
            ConsumableStockUsage::query()->create([
                ...$data,
                'recorded_by' => $request->user()?->id,
            ]);
        });

        return redirect()->route('gmiit.consumable-stock.index')
            ->with('success', 'Pemakaian stok berhasil dicatat.');
    }

    public function destroyUsage(ConsumableStockUsage $usage)
    {
        DB::transaction(function () use ($usage): void {
            $item = ConsumableStockItem::query()
                ->whereKey($usage->item_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedUsage = ConsumableStockUsage::query()
                ->whereKey($usage->id)
                ->lockForUpdate()
                ->firstOrFail();
            $item->decrement('total_out', $lockedUsage->quantity);
            $lockedUsage->delete();
        });

        return redirect()->route('gmiit.consumable-stock.index')
            ->with('success', 'Catatan pemakaian dihapus dan stok dikembalikan.');
    }
}

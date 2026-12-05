<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\OdooCustomerSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use RuntimeException;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('customer_type')) {
            $query->where('customer_type', $request->customer_type);
        }

        $customers = $query->orderBy('name')->paginate(10)->withQueryString();

        $customers->getCollection()->transform(function ($item) {
            $item->logo_image_url = $item->logo_image ? Storage::url($item->logo_image) : null;

            return $item;
        });

        return Inertia::render('MasterData/Customer/Index', [
            'customers' => $customers,
            'filters' => $request->only(['search', 'customer_type', 'page']),
        ]);
    }

    public function refresh(OdooCustomerSyncService $sync)
    {
        try {
            $counts = $sync->sync();
        } catch (RuntimeException $exception) {
            return redirect()->route('customers.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('customers.index')
            ->with('success', sprintf(
                'Refresh selesai: %d customer baru, %d diperbarui, %d tetap, %d dihapus agar sama dengan Odoo.',
                $counts['created'],
                $counts['updated'],
                $counts['unchanged'],
                $counts['deleted'],
            ));
    }
}

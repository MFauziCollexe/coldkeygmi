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
        $customers = Customer::query()
            ->select(['id', 'name', 'customer_type', 'phone', 'email', 'logo_image'])
            ->orderBy('name')
            ->get()
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'customer_type' => $customer->customer_type,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'logo_image_url' => $customer->logo_image ? Storage::url($customer->logo_image) : null,
            ])
            ->values();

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

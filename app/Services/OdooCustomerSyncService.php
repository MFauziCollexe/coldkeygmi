<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OdooCustomerSyncService
{
    private const FIELDS = [
        'id',
        'name',
        'ref',
        'company_type',
        'is_company',
        'street',
        'street2',
        'city',
        'state_id',
        'country_id',
        'zip',
        'phone',
        'mobile',
        'email',
        'website',
        'active',
    ];

    public function __construct(private OdooXmlRpcService $odoo)
    {
    }

    /**
     * @return array{created: int, updated: int, unchanged: int, deleted: int}
     */
    public function sync(): array
    {
        $partners = $this->odoo->searchRead(
            'res.partner',
            self::FIELDS,
            null,
            [['customer_rank', '>', 0]],
            ['active_test' => false],
        );

        if ($partners === []) {
            throw new RuntimeException('Odoo returned no customer partners; customer master data was not changed.');
        }

        $customers = [];
        $seenOdooIds = [];

        foreach ($partners as $partner) {
            $odooId = filter_var($partner['id'] ?? null, FILTER_VALIDATE_INT);
            $name = $this->nullableText($partner['name'] ?? null);

            if (! is_int($odooId) || $odooId <= 0 || $name === null) {
                throw new RuntimeException('Odoo returned a customer partner with a missing ID or name; customer master data was not changed.');
            }

            if (isset($seenOdooIds[$odooId])) {
                throw new RuntimeException("Odoo returned customer partner ID {$odooId} more than once.");
            }

            $seenOdooIds[$odooId] = true;
            $customers[] = [
                'odooId' => (string) $odooId,
                'name' => $name,
                'customerType' => $this->customerType($partner),
                'code' => $this->nullableText($partner['ref'] ?? null),
                'addressLine1' => $this->nullableText($partner['street'] ?? null),
                'addressLine2' => $this->nullableText($partner['street2'] ?? null),
                'city' => $this->nullableText($partner['city'] ?? null),
                'state' => $this->manyToOneName($partner['state_id'] ?? null),
                'country' => $this->manyToOneName($partner['country_id'] ?? null),
                'zip' => $this->nullableText($partner['zip'] ?? null),
                'phone' => $this->nullableText($partner['phone'] ?? null),
                'mobile' => $this->nullableText($partner['mobile'] ?? null),
                'email' => $this->nullableText($partner['email'] ?? null),
                'website' => $this->nullableText($partner['website'] ?? null),
                'isActive' => (bool) ($partner['active'] ?? true),
            ];
        }

        $counts = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'deleted' => 0];

        DB::transaction(function () use ($customers, $seenOdooIds, &$counts): void {
            $duplicateOdooIds = Customer::query()
                ->whereNotNull('customers_id_odoo')
                ->select('customers_id_odoo')
                ->groupBy('customers_id_odoo')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('customers_id_odoo');

            if ($duplicateOdooIds->isNotEmpty()) {
                throw new RuntimeException('Customer master contains duplicate Odoo IDs; no refresh was applied.');
            }

            foreach ($customers as $customerData) {
                $customer = Customer::query()
                    ->where('customers_id_odoo', $customerData['odooId'])
                    ->first();
                $isNew = $customer === null;
                $customer ??= new Customer;

                $customer->fill([
                    'name' => $customerData['name'],
                    'customer_type' => $customerData['customerType'],
                    'is_active' => $customerData['isActive'],
                    'customers_id_odoo' => $customerData['odooId'],
                    'code' => $customerData['code'],
                    'address_line_1' => $customerData['addressLine1'],
                    'address_line_2' => $customerData['addressLine2'],
                    'city' => $customerData['city'],
                    'state' => $customerData['state'],
                    'country' => $customerData['country'],
                    'zip' => $customerData['zip'],
                    'phone' => $customerData['phone'],
                    'mobile' => $customerData['mobile'],
                    'email' => $customerData['email'],
                    'website' => $customerData['website'],
                ]);
                $changed = $customer->isDirty();
                $customer->save();

                if ($isNew) {
                    $counts['created']++;
                } elseif ($changed) {
                    $counts['updated']++;
                } else {
                    $counts['unchanged']++;
                }
            }

            $staleCustomers = Customer::query()
                ->where(function ($query) use ($seenOdooIds): void {
                    $query->whereNull('customers_id_odoo')
                        ->orWhereNotIn('customers_id_odoo', array_keys($seenOdooIds));
                });
            $staleCustomerIds = (clone $staleCustomers)->pluck('id');

            if ($staleCustomerIds->isNotEmpty()) {
                $hasAssignments = Schema::hasTable('customer_user')
                    && DB::table('customer_user')->whereIn('customer_id', $staleCustomerIds)->exists();
                $hasLegacyAssignments = Schema::hasTable('users')
                    && Schema::hasColumn('users', 'customer_id')
                    && DB::table('users')->whereIn('customer_id', $staleCustomerIds)->exists();

                if ($hasAssignments || $hasLegacyAssignments) {
                    throw new RuntimeException('Stale customers are still assigned to users. Reassign those users before refreshing the master.');
                }
            }

            $counts['deleted'] = $staleCustomers->count();
            $staleCustomers->delete();
        });

        return $counts;
    }

    private function customerType(array $partner): string
    {
        if (isset($partner['company_type']) && $partner['company_type'] !== false) {
            return $partner['company_type'] === 'person' ? 'individual' : 'company';
        }

        return (bool) ($partner['is_company'] ?? false) ? 'company' : 'individual';
    }

    private function nullableText(mixed $value): ?string
    {
        if ($value === false || $value === null || trim((string) $value) === '') {
            return null;
        }

        return trim((string) $value);
    }

    private function manyToOneName(mixed $value): ?string
    {
        return is_array($value) && isset($value[1])
            ? $this->nullableText($value[1])
            : null;
    }
}

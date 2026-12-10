<?php

namespace App\Services\CrossOdoo;

use App\Services\OdooXmlRpcService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class BillingLedgerService
{
    /**
     * @param  array<int, array{customer_id: int, customer_name: string}>  $customers
     * @return array{customers: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>}
     */
    public function catalog(OdooXmlRpcService $odoo, array $customers): array
    {
        $customerNamesById = [];
        foreach ($customers as $customer) {
            $customerId = filter_var($customer['customer_id'] ?? null, FILTER_VALIDATE_INT);
            if (is_int($customerId) && $customerId > 0) {
                $customerNamesById[$customerId] = (string) $customer['customer_name'];
            }
        }

        $customerIds = array_keys($customerNamesById);
        sort($customerIds, SORT_NUMERIC);
        $templates = $customerIds === []
            ? []
            : Cache::remember(
                'cross-odoo:billing-product-templates:v1:'.hash('sha256', implode(',', $customerIds)),
                now()->addMinutes(5),
                fn () => $odoo->searchRead(
                    'product.template',
                    ['id', 'name', 'default_code', 'x_studio_customer', 'cdp_pallet_mezzanine_qty'],
                    null,
                    [['x_studio_customer', 'in', $customerIds]],
                    ['lang' => 'en_US'],
                ),
            );

        $customers = [];
        $products = [];

        foreach ($customerNamesById as $customerId => $customerName) {
            $customers[] = [
                'customer_id' => $customerId,
                'customer_name' => $customerName,
            ];
        }

        foreach ($templates as $template) {
            $customer = $template['x_studio_customer'] ?? null;
            $customerId = is_array($customer) && isset($customer[0])
                ? filter_var($customer[0], FILTER_VALIDATE_INT)
                : false;
            if (! is_int($customerId) || ! isset($customerNamesById[$customerId])) {
                continue;
            }

            $customerName = $customerNamesById[$customerId];
            $products[] = [
                'product_id' => (int) $template['id'],
                'default_code' => ($template['default_code'] ?? false) !== false
                    ? (string) $template['default_code']
                    : null,
                'product_name' => (string) $template['name'],
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'pallet_qty' => is_numeric($template['cdp_pallet_mezzanine_qty'] ?? null)
                    && (float) $template['cdp_pallet_mezzanine_qty'] > 0
                        ? (float) $template['cdp_pallet_mezzanine_qty']
                        : null,
            ];
        }

        $customers = array_values($customers);
        usort($customers, fn ($a, $b) => strcmp($a['customer_name'], $b['customer_name']));
        usort($products, fn ($a, $b) => strcmp(
            $a['customer_name'].'|'.$a['product_name'],
            $b['customer_name'].'|'.$b['product_name'],
        ));

        return compact('customers', 'products');
    }

    /**
     * @param  array<int, array<string, mixed>>  $products
     * @return array{selectedCustomerId: int|null, selectedProductId: int|null, customerName: string|null, productName: string|null}
     */
    public function resolveSelection(?int $customerId, ?int $productId, array $customers, array $products): array
    {
        $selectedCustomerId = $customerId ?: ($customers[0]['customer_id'] ?? null);
        $customerProducts = array_values(array_filter(
            $products,
            fn ($product) => (int) $product['customer_id'] === (int) $selectedCustomerId,
        ));
        $selectedProduct = null;
        foreach ($customerProducts as $product) {
            if ($productId !== null && (int) $product['product_id'] === $productId) {
                $selectedProduct = $product;
                break;
            }
        }
        $selectedProduct ??= $customerProducts[0] ?? null;

        $customerName = null;
        foreach ($customers as $customer) {
            if ((int) $customer['customer_id'] === (int) $selectedCustomerId) {
                $customerName = (string) $customer['customer_name'];
                break;
            }
        }

        return [
            'selectedCustomerId' => $selectedCustomerId,
            'selectedProductId' => $selectedProduct['product_id'] ?? null,
            'customerName' => $customerName ?? ($customers[0]['customer_name'] ?? null),
            'productName' => $selectedProduct['product_name'] ?? null,
        ];
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, totalRows: int, dailySummaries: array<string, array<string, float>>}
     */
    public function ledger(
        OdooXmlRpcService $odoo,
        int $templateId,
        int $customerId,
        string $startDate,
        string $endDate,
    ): array {
        if ($startDate > $endDate) {
            throw new InvalidArgumentException('Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
        }

        $variantRows = $odoo->searchRead('product.product', ['id'], null, [['product_tmpl_id', '=', $templateId]]);
        $variantIds = array_map(fn ($row) => (int) $row['id'], $variantRows);
        if ($variantIds === []) {
            return ['rows' => [], 'totalRows' => 0, 'dailySummaries' => []];
        }

        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $endExclusive = CarbonImmutable::parse($endDate)->addDay()->startOfDay();
        $domain = [
            ['state', '=', 'done'],
            ['product_id', 'in', $variantIds],
            ['date', '<', $endExclusive->format('Y-m-d H:i:s')],
            '|',
            ['owner_id', '=', false],
            ['owner_id', '=', $customerId],
        ];
        $lines = $odoo->searchRead(
            'stock.move.line',
            ['id', 'date', 'quantity', 'product_id', 'owner_id', 'location_id', 'location_dest_id', 'picking_type_id', 'result_package_id', 'package_id', 'lot_id', 'reference', 'picking_id'],
            null,
            $domain,
        );

        $locationMap = $this->fetchLocationMap($odoo, $lines);
        $pickingTypes = $this->fetchPickingTypes($odoo, $lines);
        $lineDetails = $this->fetchLineDetails($odoo, $lines, $templateId, $customerId, $pickingTypes, $locationMap);
        $deliveryPlan = $this->planDeliveryNotes($lines, $pickingTypes, $locationMap, $lineDetails);
        $opening = [];
        $openingDetails = [];
        $latestDetailsByLocation = [];
        $daily = [];

        foreach ($lines as $line) {
            $transactionDate = CarbonImmutable::parse((string) ($line['date'] ?? ''));
            $date = $transactionDate->format('Y-m-d');
            $time = $transactionDate->format('Y-m-d H:i:s');
            $lineId = (int) ($line['id'] ?? 0);
            $date = $deliveryPlan['lineDates'][$lineId] ?? $date;
            $time = $deliveryPlan['lineTimes'][$lineId] ?? $time;
            $source = $this->locationGroup($line['location_id'] ?? false, $locationMap);
            $destination = $this->locationGroup($line['location_dest_id'] ?? false, $locationMap);
            $details = $lineDetails[$lineId] ?? [];
            if ($details !== []) {
                if ($source !== null) {
                    $latestDetailsByLocation[$source] ??= [$details];
                }
                if ($destination !== null) {
                    $latestDetailsByLocation[$destination] ??= [$details];
                }
            }
            $movement = $this->classify($line, $pickingTypes, $locationMap);
            if ($movement === null) {
                continue;
            }

            $quantity = (float) ($line['quantity'] ?? 0);
            if ($quantity == 0.0) {
                continue;
            }

            $isBeforeRange = $date < $startDate;
            if ($isBeforeRange) {
                $this->applyBalance(
                    $opening,
                    $movement,
                    $source,
                    $destination,
                    $quantity,
                    $details,
                    $openingDetails,
                );

                continue;
            }
            if ($date > $endDate) {
                continue;
            }

            $this->applyVisibleMovement(
                $daily,
                $date,
                $movement,
                $source,
                $destination,
                $quantity,
                $time,
                $deliveryPlan['hiddenLines'][$lineId] ?? false ? [] : $details,
                $deliveryPlan['hiddenLines'][$lineId] ?? false,
            );
        }

        $rows = [];
        $dailySummaries = [];
        $running = $opening;
        $runningDetails = array_replace($latestDetailsByLocation, $openingDetails);
        $historicalDetailsByLocation = [];
        foreach ($lines as $line) {
            $details = $lineDetails[(int) ($line['id'] ?? 0)] ?? [];
            if ($details === []) {
                continue;
            }
            foreach (['location_id', 'location_dest_id'] as $field) {
                $reference = $line[$field] ?? false;
                if (! is_array($reference) || ! isset($reference[0])) {
                    continue;
                }
                $normalized = $this->locationGroup($reference, $locationMap);
                if ($normalized !== null) {
                    $historicalDetailsByLocation[$normalized] ??= [$details];
                }
                if (isset($reference[1]) && $reference[1] !== '') {
                    $historicalDetailsByLocation[(string) $reference[1]] ??= [$details];
                }
            }
        }
        ksort($daily);

        for ($cursor = $start; $cursor < $endExclusive; $cursor = $cursor->addDay()) {
            $dateKey = $cursor->format('Y-m-d');
            $dateMovements = $daily[$dateKey] ?? [];
            $summary = [
                'opening' => array_sum($running),
                'in' => array_sum(array_map(fn ($movement) => (float) ($movement['billing_in'] ?? 0.0), $dateMovements)),
                'out' => array_sum(array_map(fn ($movement) => (float) ($movement['billing_out'] ?? 0.0), $dateMovements)),
                'adjust' => array_sum(array_map(fn ($movement) => (float) ($movement['billing_adjust'] ?? 0.0), $dateMovements)),
                'closing' => 0.0,
            ];
            $dateRows = [];
            $hasCustomerOutbound = array_sum(array_map(
                fn ($movement) => (float) ($movement['billing_out'] ?? 0.0),
                $dateMovements,
            )) > 0.0;
            $locations = array_values(array_unique(array_merge(
                array_keys($running),
                array_keys($dateMovements),
            )));
            foreach ($locations as $location) {
                $openingBalance = (float) ($running[$location] ?? 0.0);
                $movement = array_merge(
                    ['in' => 0.0, 'out' => 0.0, 'internal' => 0.0, 'balance' => 0.0, 'details' => [], 'transactions' => []],
                    $dateMovements[$location] ?? [],
                );
                $closingBalance = $openingBalance + $movement['balance'];
                $hasMovement = $movement['in'] != 0.0 || $movement['out'] != 0.0;
                $hasCarryForward = ! $hasMovement && $closingBalance != 0.0;
                $isBuffer = $this->isBufferLocation($location);
                $isDeliveryLocation = $this->isOutputLocation($location)
                    || (float) ($movement['billing_out'] ?? 0.0) > 0.0;
                $rowDetails = $movement['details'] !== []
                    ? $movement['details']
                    : ($runningDetails[$location] ?? ($historicalDetailsByLocation[$location] ?? []));
                if ($hasMovement) {
                    $transactionBalance = $openingBalance;
                    usort($movement['transactions'], fn ($left, $right) => strcmp($left['time'], $right['time']));
                    if ($hasCustomerOutbound && $isDeliveryLocation) {
                        $totalIn = array_sum(array_column($movement['transactions'], 'in'));
                        $totalOut = array_sum(array_column($movement['transactions'], 'out'));
                        $allDetails = [];
                        $times = [];
                        foreach ($movement['transactions'] as $transaction) {
                            $times[] = $transaction['time'];
                            if (($transaction['details'] ?? []) !== []) {
                                $allDetails[] = $transaction['details'];
                            }
                        }
                        $dateRows[] = $this->makeLedgerRow(
                            $dateKey,
                            array_values(array_unique($times)),
                            $openingBalance,
                            $location,
                            $totalIn,
                            $totalOut,
                            $closingBalance,
                            $allDetails !== [] ? $allDetails : $rowDetails,
                        );
                        $running[$location] = $closingBalance;

                        continue;
                    }
                    foreach ($movement['transactions'] as $transaction) {
                        $transactionOpening = $transactionBalance;
                        $transactionClosing = $transactionOpening + $transaction['in'] - $transaction['out'];
                        $transactionDetails = ($transaction['details'] ?? []) !== []
                            ? [$transaction['details']]
                            : $rowDetails;
                        $dateRows[] = $this->makeLedgerRow(
                            $dateKey,
                            [$transaction['time']],
                            $isBuffer ? 0.0 : $transactionOpening,
                            $location,
                            $transaction['in'],
                            $transaction['out'],
                            $isBuffer ? 0.0 : $transactionClosing,
                            $transactionDetails,
                        );
                        $transactionBalance = $transactionClosing;
                    }
                } elseif ($hasCarryForward) {
                    $dateRows[] = $this->makeLedgerRow(
                        $dateKey,
                        [],
                        $isBuffer ? 0.0 : $openingBalance,
                        $location,
                        0.0,
                        0.0,
                        $isBuffer ? 0.0 : $closingBalance,
                        $rowDetails,
                    );
                }
                if ($movement['details'] !== []) {
                    $runningDetails[$location] ??= $movement['details'];
                }
                $running[$location] = $closingBalance;
            }
            $stagingRows = $deliveryPlan['stagingRows'][$dateKey] ?? [];
            if ($stagingRows !== []) {
                $dateRows = array_merge(array_map(
                    fn (array $staging) => $this->makeLedgerRow(
                        $dateKey,
                        [$staging['time']],
                        0.0,
                        $staging['location'],
                        0.0,
                        $staging['quantity'],
                        0.0,
                        [$staging['details']],
                    ),
                    $stagingRows,
                ), $dateRows);
            }
            $summary['closing'] = array_sum($running);
            $dailySummaries[$dateKey] = $summary;
            $dateRows = array_values(array_filter(
                $dateRows,
                fn (array $row) => ! str_contains(
                    preg_replace('/[^a-z]/', '', strtolower((string) ($row['Location'] ?? ''))),
                    'partnerscustomers',
                ) && ! str_contains(
                    preg_replace('/[^a-z]/', '', strtolower((string) ($row['To'] ?? ''))),
                    'partnerscustomers',
                ),
            ));
            $rows = array_merge($rows, $dateRows);
        }

        return ['rows' => $rows, 'totalRows' => count($rows), 'dailySummaries' => $dailySummaries];
    }

    /**
     * @param  array<int, int>  $templateIds
     * @return array{rows: array<int, array<string, mixed>>, totalRows: int, dailySummaries: array<string, array<string, float>>, productDailySummaries: array<string, array<int, array<string, float>>>}
     */
    public function ledgers(
        OdooXmlRpcService $odoo,
        array $templateIds,
        int $customerId,
        string $startDate,
        string $endDate,
    ): array {
        $rows = [];
        $dailySummaries = [];
        $productDailySummaries = [];

        foreach ($templateIds as $templateId) {
            $ledger = $this->ledger($odoo, $templateId, $customerId, $startDate, $endDate);
            foreach ($ledger['rows'] as $row) {
                $row['product_id'] = $templateId;
                $rows[] = $row;
            }

            foreach ($ledger['dailySummaries'] as $date => $summary) {
                $productDailySummaries[$date][$templateId] = $summary;
                foreach (['opening', 'in', 'out', 'adjust', 'closing'] as $key) {
                    $dailySummaries[$date][$key] = ($dailySummaries[$date][$key] ?? 0.0)
                        + (float) ($summary[$key] ?? 0);
                }
            }
        }

        usort($rows, static function (array $left, array $right): int {
            $dateComparison = strcmp((string) ($left['Date'] ?? ''), (string) ($right['Date'] ?? ''));
            if ($dateComparison !== 0) {
                return $dateComparison;
            }

            return strcmp(
                (string) (($left['Times'][0] ?? '')),
                (string) (($right['Times'][0] ?? '')),
            );
        });

        return [
            'rows' => $rows,
            'totalRows' => count($rows),
            'dailySummaries' => $dailySummaries,
            'productDailySummaries' => $productDailySummaries,
        ];
    }

    /** @param array<int, array<string, mixed>> $lines */
    private function fetchLocationMap(OdooXmlRpcService $odoo, array $lines): array
    {
        $ids = [];
        foreach ($lines as $line) {
            foreach (['location_id', 'location_dest_id'] as $field) {
                $ref = $line[$field] ?? false;
                if (is_array($ref) && isset($ref[0])) {
                    $ids[(int) $ref[0]] = true;
                }
            }
        }
        if ($ids === []) {
            return [];
        }

        $locations = $odoo->searchRead(
            'stock.location',
            ['id', 'name', 'complete_name', 'location_id', 'usage'],
            null,
            [['id', 'in', array_keys($ids)]],
            ['active_test' => false],
        );
        $map = [];
        foreach ($locations as $location) {
            $map[(int) $location['id']] = [
                'name' => (string) ($location['name'] ?? ''),
                'complete_name' => (string) ($location['complete_name'] ?? $location['name'] ?? ''),
                'parent_id' => is_array($location['location_id'] ?? false) ? (int) $location['location_id'][0] : null,
                'usage' => (string) ($location['usage'] ?? ''),
            ];
        }

        return $map;
    }

    /** @param array<int, array<string, mixed>> $lines */
    private function fetchPickingTypes(OdooXmlRpcService $odoo, array $lines): array
    {
        $ids = [];
        foreach ($lines as $line) {
            $ref = $line['picking_type_id'] ?? false;
            if (is_array($ref) && isset($ref[0])) {
                $ids[(int) $ref[0]] = true;
            }
        }
        if ($ids === []) {
            return [];
        }
        $types = $odoo->searchRead('stock.picking.type', ['id', 'code', 'sequence_code', 'name'], null, [['id', 'in', array_keys($ids)]]);
        $map = [];
        foreach ($types as $type) {
            $map[(int) $type['id']] = [
                'code' => strtolower((string) ($type['code'] ?? '')),
                'sequence_code' => strtoupper((string) ($type['sequence_code'] ?? '')),
                'name' => strtoupper((string) ($type['name'] ?? '')),
            ];
        }

        return $map;
    }

    /** @param array<int, array<string, mixed>> $lines */
    private function fetchLineDetails(OdooXmlRpcService $odoo, array $lines, int $templateId, int $customerId, array $pickingTypes, array $locationMap): array
    {
        $pickingIds = [];
        $lotIds = [];
        foreach ($lines as $line) {
            $picking = $line['picking_id'] ?? false;
            if (is_array($picking) && isset($picking[0])) {
                $pickingIds[(int) $picking[0]] = true;
            }
            $lot = $line['lot_id'] ?? false;
            if (is_array($lot) && isset($lot[0])) {
                $lotIds[(int) $lot[0]] = true;
            }
        }

        $pickings = $pickingIds === [] ? [] : $odoo->searchRead(
            'stock.picking',
            ['id', 'origin'],
            null,
            [['id', 'in', array_keys($pickingIds)]],
        );
        $pickingMap = [];
        foreach ($pickings as $picking) {
            $pickingMap[(int) $picking['id']] = ($picking['origin'] ?? false) ?: null;
        }

        $lots = $lotIds === [] ? [] : $odoo->searchRead(
            'stock.lot',
            ['id', 'expiration_date'],
            null,
            [['id', 'in', array_keys($lotIds)]],
        );
        $lotMap = [];
        foreach ($lots as $lot) {
            $lotMap[(int) $lot['id']] = ($lot['expiration_date'] ?? false) ?: null;
        }

        $templates = $odoo->searchRead(
            'product.template',
            ['id', 'default_code', 'name'],
            1,
            [['id', '=', $templateId]],
        );
        $template = $templates[0] ?? [];
        $defaultCode = ($template['default_code'] ?? false) ?: null;
        $productName = ($template['name'] ?? false) ?: null;
        $owners = $odoo->searchRead('res.partner', ['id', 'name'], 1, [['id', '=', $customerId]]);
        $defaultOwner = $owners[0]['name'] ?? (string) $customerId;
        $putawayDestinationByPackage = [];
        foreach ($lines as $line) {
            if ($this->classify($line, $pickingTypes, $locationMap) !== 'internal') {
                continue;
            }
            $source = $this->locationGroup($line['location_id'] ?? false, $locationMap);
            if ($source === null || ! $this->isBufferLocation($source)) {
                continue;
            }
            $packageId = $this->packageId($line);
            $destinationGroup = $this->locationGroup($line['location_dest_id'] ?? false, $locationMap);
            if ($packageId !== null && $destinationGroup !== null) {
                $putawayDestinationByPackage[$packageId] = $destinationGroup;
            }
        }
        $details = [];

        foreach ($lines as $line) {
            $owner = $line['owner_id'] ?? false;
            $picking = $line['picking_id'] ?? false;
            $lot = $line['lot_id'] ?? false;
            $pickingType = $line['picking_type_id'] ?? false;
            $destinationPackage = $line['result_package_id'] ?? ($line['package_id'] ?? false);
            $destination = $line['location_dest_id'] ?? false;
            $lotId = is_array($lot) && isset($lot[0]) ? (int) $lot[0] : null;
            $pickingId = is_array($picking) && isset($picking[0]) ? (int) $picking[0] : null;
            $pickingTypeId = is_array($pickingType) && isset($pickingType[0]) ? (int) $pickingType[0] : null;
            $packageId = $this->packageId($line);
            $destinationGroup = $this->locationGroup($destination, $locationMap);
            $movement = $this->classify($line, $pickingTypes, $locationMap);
            $isBufferInbound = $movement === 'in'
                && $destinationGroup !== null
                && $this->isBufferLocation($destinationGroup);
            $to = $isBufferInbound && $packageId !== null
                ? ($putawayDestinationByPackage[$packageId] ?? null)
                : null;
            $to ??= is_array($destination) && isset($destination[0])
                ? ($locationMap[(int) $destination[0]]['complete_name'] ?? ($destination[1] ?? null))
                : null;
            $details[(int) ($line['id'] ?? 0)] = [
                'Owner' => is_array($owner) ? ($owner[1] ?? null) : $defaultOwner,
                'Transaksi' => $movement === 'adjustment_in' || $movement === 'adjustment_out'
                    ? 'INVENTORY ADJUSTMENT'
                    : ($pickingTypeId !== null ? ($pickingTypes[$pickingTypeId]['name'] ?? null) : null),
                'Destination package' => is_array($destinationPackage) ? ($destinationPackage[1] ?? null) : null,
                'Kode barang' => $defaultCode,
                'Nama barang' => $productName,
                'Source Document' => $pickingId !== null ? ($pickingMap[$pickingId] ?? null) : null,
                'Expired' => $lotId !== null ? ($lotMap[$lotId] ?? null) : null,
                'To' => $to,
            ];
        }

        return $details;
    }

    private function classify(array $line, array $pickingTypes, array $locationMap = []): ?string
    {
        $sourceId = is_array($line['location_id'] ?? null) ? (int) $line['location_id'][0] : null;
        $destinationId = is_array($line['location_dest_id'] ?? null) ? (int) $line['location_dest_id'][0] : null;
        $sourceUsage = $sourceId !== null ? ($locationMap[$sourceId]['usage'] ?? null) : null;
        $destinationUsage = $destinationId !== null ? ($locationMap[$destinationId]['usage'] ?? null) : null;
        if ($sourceUsage === 'inventory' && $destinationUsage === 'internal') {
            return 'adjustment_in';
        }
        if ($sourceUsage === 'internal' && $destinationUsage === 'inventory') {
            return 'adjustment_out';
        }

        $ref = $line['picking_type_id'] ?? false;
        $type = is_array($ref) ? ($pickingTypes[(int) ($ref[0] ?? 0)] ?? []) : [];
        $code = $type['code'] ?? '';
        $sequence = $type['sequence_code'] ?? '';
        $name = $type['name'] ?? '';
        if ($code === 'incoming'
            || $sequence === 'GR'
            || in_array($sequence, ['IN', 'INCOMING'], true)
            || str_contains($name, 'RECEIPT')
            || str_contains($name, 'INBOUND')) {
            return 'in';
        }
        if ($sequence === 'PICK' || str_contains($name, 'PICKING')) {
            return 'internal';
        }
        if ($code === 'outgoing'
            || $sequence === 'DO'
            || in_array($sequence, ['OUT', 'OUTGOING'], true)
            || str_contains($name, 'DELIVERY')
            || str_contains($name, 'OUTBOUND')) {
            return 'out';
        }
        if ($code === 'internal'
            || in_array($sequence, ['INT', 'JOIN'], true)
            || str_contains($name, 'INTERNAL')
            || str_contains($name, 'JOIN PALLET')) {
            return 'internal';
        }

        return null;
    }

    private function locationGroup($reference, array $locationMap): ?string
    {
        if (! is_array($reference) || ! isset($reference[0])) {
            return null;
        }
        $id = (int) $reference[0];

        return $locationMap[$id]['complete_name'] ?? (string) ($reference[1] ?? $id);
    }

    private function applyBalance(array &$balances, string $movement, ?string $source, ?string $destination, float $quantity, array $details = [], array &$balanceDetails = []): void
    {
        if ($movement === 'in' && $destination !== null) {
            $balances[$destination] = ($balances[$destination] ?? 0.0) + $quantity;
            if ($details !== []) {
                $balanceDetails[$destination] ??= [$details];
            }
        } elseif ($movement === 'out' && $source !== null) {
            $balances[$source] = ($balances[$source] ?? 0.0) - $quantity;
            if ($details !== []) {
                $balanceDetails[$source] ??= [$details];
            }
        } elseif ($movement === 'adjustment_in' && $destination !== null) {
            $balances[$destination] = ($balances[$destination] ?? 0.0) + $quantity;
            if ($details !== []) {
                $balanceDetails[$destination] ??= [$details];
            }
        } elseif ($movement === 'adjustment_out' && $source !== null) {
            $balances[$source] = ($balances[$source] ?? 0.0) - $quantity;
            if ($details !== []) {
                $balanceDetails[$source] ??= [$details];
            }
        } elseif ($movement === 'internal') {
            if ($source !== null) {
                $balances[$source] = ($balances[$source] ?? 0.0) - $quantity;
                if ($details !== []) {
                    $balanceDetails[$source] ??= [$details];
                }
            }
            if ($destination !== null) {
                $balances[$destination] = ($balances[$destination] ?? 0.0) + $quantity;
                if ($details !== []) {
                    $balanceDetails[$destination] ??= [$details];
                }
            }
        }
    }

    private function applyVisibleMovement(array &$daily, string $date, string $movement, ?string $source, ?string $destination, float $quantity, string $time, array $details = [], bool $hideSourceTransaction = false): void
    {
        if ($movement === 'in' && $destination !== null) {
            $daily[$date][$destination]['balance'] = ($daily[$date][$destination]['balance'] ?? 0.0) + $quantity;
            $daily[$date][$destination]['billing_in'] = ($daily[$date][$destination]['billing_in'] ?? 0.0) + $quantity;
            if ($details !== []) {
                $daily[$date][$destination]['details'][] = $details;
            }
            $daily[$date][$destination]['in'] = ($daily[$date][$destination]['in'] ?? 0.0) + $quantity;
            $daily[$date][$destination]['times'][] = $time;
            $daily[$date][$destination]['transactions'][] = ['time' => $time, 'in' => $quantity, 'out' => 0.0, 'details' => $details];
        } elseif ($movement === 'adjustment_in' && $destination !== null) {
            $daily[$date][$destination]['balance'] = ($daily[$date][$destination]['balance'] ?? 0.0) + $quantity;
            $daily[$date][$destination]['billing_adjust'] = ($daily[$date][$destination]['billing_adjust'] ?? 0.0) + $quantity;
            $daily[$date][$destination]['in'] = ($daily[$date][$destination]['in'] ?? 0.0) + $quantity;
            $daily[$date][$destination]['times'][] = $time;
            $daily[$date][$destination]['transactions'][] = ['time' => $time, 'in' => $quantity, 'out' => 0.0, 'details' => $details];
            if ($details !== []) {
                $daily[$date][$destination]['details'][] = $details;
            }
        } elseif ($movement === 'adjustment_out' && $source !== null) {
            $daily[$date][$source]['balance'] = ($daily[$date][$source]['balance'] ?? 0.0) - $quantity;
            $daily[$date][$source]['billing_adjust'] = ($daily[$date][$source]['billing_adjust'] ?? 0.0) - $quantity;
            $daily[$date][$source]['out'] = ($daily[$date][$source]['out'] ?? 0.0) + $quantity;
            $daily[$date][$source]['times'][] = $time;
            $daily[$date][$source]['transactions'][] = ['time' => $time, 'in' => 0.0, 'out' => $quantity, 'details' => $details];
            if ($details !== []) {
                $daily[$date][$source]['details'][] = $details;
            }
        } elseif ($movement === 'out' && $source !== null) {
            $daily[$date][$source]['balance'] = ($daily[$date][$source]['balance'] ?? 0.0) - $quantity;
            $daily[$date][$source]['billing_out'] = ($daily[$date][$source]['billing_out'] ?? 0.0) + $quantity;
            if ($details !== []) {
                $daily[$date][$source]['details'][] = $details;
            }
            $daily[$date][$source]['out'] = ($daily[$date][$source]['out'] ?? 0.0) + $quantity;
            $daily[$date][$source]['times'][] = $time;
            $daily[$date][$source]['transactions'][] = ['time' => $time, 'in' => 0.0, 'out' => $quantity, 'details' => $details];
        } elseif ($movement === 'internal') {
            if ($source !== null) {
                $daily[$date][$source]['balance'] = ($daily[$date][$source]['balance'] ?? 0.0) - $quantity;
                $daily[$date][$source]['internal'] = ($daily[$date][$source]['internal'] ?? 0.0) - $quantity;
                if ($details !== []) {
                    $daily[$date][$source]['details'][] = $details;
                }
                if (! $hideSourceTransaction && ! $this->isBufferLocation($source)) {
                    $daily[$date][$source]['out'] = ($daily[$date][$source]['out'] ?? 0.0) + $quantity;
                    $daily[$date][$source]['times'][] = $time;
                    $daily[$date][$source]['transactions'][] = ['time' => $time, 'in' => 0.0, 'out' => $quantity, 'details' => $details];
                }
            }
            if ($destination !== null) {
                $daily[$date][$destination]['balance'] = ($daily[$date][$destination]['balance'] ?? 0.0) + $quantity;
                $daily[$date][$destination]['internal'] = ($daily[$date][$destination]['internal'] ?? 0.0) + $quantity;
                if ($details !== []) {
                    $daily[$date][$destination]['details'][] = $details;
                }
                $daily[$date][$destination]['in'] = ($daily[$date][$destination]['in'] ?? 0.0) + $quantity;
                $daily[$date][$destination]['times'][] = $time;
            }
        }
    }

    private function applySilentInternalMovement(
        array &$daily,
        string $date,
        ?string $source,
        ?string $destination,
        float $quantity,
        array $details,
    ): void {
        if ($source !== null) {
            $daily[$date][$source]['balance'] = ($daily[$date][$source]['balance'] ?? 0.0) - $quantity;
            if ($details !== []) {
                $daily[$date][$source]['details'][] = $details;
            }
        }
        if ($destination !== null) {
            $daily[$date][$destination]['balance'] = ($daily[$date][$destination]['balance'] ?? 0.0) + $quantity;
            if ($details !== []) {
                $daily[$date][$destination]['details'][] = $details;
            }
        }
    }

    private function aggregateDetailValues(array $details, string $key): ?string
    {
        $values = [];
        foreach ($details as $detail) {
            $value = $detail[$key] ?? null;
            if ($value !== null && $value !== '' && ! in_array((string) $value, $values, true)) {
                $values[] = (string) $value;
            }
        }

        return $values === [] ? null : implode(', ', $values);
    }

    private function makeLedgerRow(
        string $date,
        array $times,
        float $opening,
        string $location,
        float $in,
        float $out,
        float $closing,
        array $details,
    ): array {
        return [
            'Date' => $date,
            'Times' => $times,
            'Saldo Awal' => $opening,
            'Location' => $location,
            'In' => $in,
            'Out' => $out,
            'Saldo Akhir' => $closing,
            'Owner' => $this->aggregateDetailValues($details, 'Owner'),
            'Transaksi' => $this->aggregateDetailValues($details, 'Transaksi'),
            'Destination package' => $this->aggregateDetailValues($details, 'Destination package'),
            'Kode barang' => $this->aggregateDetailValues($details, 'Kode barang'),
            'Nama barang' => $this->aggregateDetailValues($details, 'Nama barang'),
            'Source Document' => $this->aggregateDetailValues($details, 'Source Document'),
            'Expired' => $this->aggregateDetailValues($details, 'Expired'),
            'To' => $this->aggregateDetailValues($details, 'To'),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<int, array<string, mixed>>  $lineDetails
     * @return array{lineDates: array<int, string>, lineTimes: array<int, string>, hiddenLines: array<int, bool>, stagingRows: array<string, array<int, array<string, mixed>>>}
     */
    private function planDeliveryNotes(array $lines, array $pickingTypes, array $locationMap, array $lineDetails): array
    {
        $staging = [];
        $deliveries = [];

        foreach ($lines as $line) {
            $movement = $this->classify($line, $pickingTypes, $locationMap);
            if ($movement === null) {
                continue;
            }
            $quantity = (float) ($line['quantity'] ?? 0);
            if ($quantity == 0.0) {
                continue;
            }
            $lineId = (int) ($line['id'] ?? 0);
            $time = CarbonImmutable::parse((string) ($line['date'] ?? ''))->format('Y-m-d H:i:s');
            $source = $this->locationGroup($line['location_id'] ?? false, $locationMap);
            $destination = $this->locationGroup($line['location_dest_id'] ?? false, $locationMap);

            if ($movement === 'internal' && $destination !== null && $this->isOutputLocation($destination)) {
                $staging[] = [
                    'id' => $lineId,
                    'time' => $time,
                    'location' => (string) $source,
                    'quantity' => $quantity,
                ];

                continue;
            }

            if ($movement !== 'out' || $source === null || ! $this->isOutputLocation($source)) {
                continue;
            }

            $picking = $line['picking_id'] ?? false;
            $key = (is_array($picking) && isset($picking[0])) ? 'p'.(int) $picking[0] : 'd'.$time;
            if (! isset($deliveries[$key])) {
                $deliveries[$key] = [
                    'date' => substr($time, 0, 10),
                    'time' => $time,
                    'name' => is_array($picking) ? (string) ($picking[1] ?? '') : '',
                    'output' => $source,
                    'lines' => [],
                    'quantity' => 0.0,
                ];
            }
            $deliveries[$key]['lines'][] = $lineId;
            $deliveries[$key]['quantity'] += $quantity;
            if (strcmp($time, $deliveries[$key]['time']) < 0) {
                $deliveries[$key]['time'] = $time;
            }
        }

        usort($staging, fn (array $left, array $right) => strcmp($left['time'], $right['time']));
        uasort($deliveries, fn (array $left, array $right) => strcmp($left['time'], $right['time']));

        $lineDates = [];
        $lineTimes = [];
        $hiddenLines = [];
        $stagingRows = [];
        $cursor = 0;

        foreach ($deliveries as $delivery) {
            $remaining = $delivery['quantity'];
            $racks = [];
            $rackDetails = [];
            $consumedDetails = [];

            while ($remaining > 0.0 && isset($staging[$cursor])) {
                $entry = $staging[$cursor];
                if (strcmp($entry['time'], $delivery['time']) > 0) {
                    break;
                }
                $take = min($entry['quantity'], $remaining);
                $racks[$entry['location']] = ($racks[$entry['location']] ?? 0.0) + $take;
                $entryDetails = $lineDetails[$entry['id']] ?? [];
                $consumedDetails[] = $entryDetails;
                $rackDetails[$entry['location']][] = $entryDetails;
                $remaining -= $take;

                if ($take < $entry['quantity']) {
                    break;
                }

                $hiddenLines[$entry['id']] = true;
                $lineDates[$entry['id']] = $delivery['date'];
                unset($staging[$cursor]);
                $cursor++;
            }

            $deliveryDate = $delivery['date'];
            foreach ($delivery['lines'] as $lineId) {
                $lineDates[$lineId] = $deliveryDate;
                $lineTimes[$lineId] = $deliveryDate.' 00:00:00';
            }

            if ($racks === []) {
                continue;
            }

            $consumedDetails = array_values(array_filter($consumedDetails));

            foreach ($racks as $location => $quantity) {
                $rackSpecificDetails = array_values(array_filter($rackDetails[$location] ?? []));
                $stagingRows[$delivery['date']][] = [
                    'time' => $delivery['time'],
                    'location' => $location,
                    'quantity' => $quantity,
                    'details' => [
                        'Owner' => $this->aggregateDetailValues($rackSpecificDetails, 'Owner'),
                        'Transaksi' => 'PUTAWAY',
                        'Destination package' => $this->aggregateDetailValues($rackSpecificDetails, 'Destination package'),
                        'Kode barang' => $this->aggregateDetailValues($rackSpecificDetails, 'Kode barang'),
                        'Nama barang' => $this->aggregateDetailValues($rackSpecificDetails, 'Nama barang'),
                        'Source Document' => $delivery['name'] !== '' ? $delivery['name'] : null,
                        'Expired' => $this->aggregateDetailValues($rackSpecificDetails, 'Expired'),
                        'To' => $delivery['output'],
                    ],
                ];
            }
        }

        return [
            'lineDates' => $lineDates,
            'lineTimes' => $lineTimes,
            'hiddenLines' => $hiddenLines,
            'stagingRows' => $stagingRows,
        ];
    }

    private function formatQuantity(float $quantity): string
    {
        $formatted = rtrim(rtrim(number_format($quantity, 2, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    private function packageId(array $line): ?int
    {
        foreach (['result_package_id', 'package_id'] as $field) {
            $reference = $line[$field] ?? false;
            if (is_array($reference) && isset($reference[0])) {
                return (int) $reference[0];
            }
        }

        return null;
    }

    private function isBufferLocation(string $location): bool
    {
        $parts = preg_split('/\s*\/\s*/', strtolower(trim($location)));
        $leaf = (string) end($parts);

        return $leaf === 'input';
    }

    private function isOutputLocation(string $location): bool
    {
        $parts = preg_split('/\s*\/\s*/', strtolower(trim($location)));
        $leaf = (string) end($parts);

        return $leaf === 'output';
    }
}

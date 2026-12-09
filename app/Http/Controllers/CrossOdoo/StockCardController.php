<?php

namespace App\Http\Controllers\CrossOdoo;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CrossOdooCustomerAccessService;
use App\Services\OdooXmlRpcService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockCardController extends Controller
{
    private const ODOO_READ_PAGE_SIZE = 500;

    private const OPENING_BALANCE_START_DATE = '2026-08-17';

    private const IN_PATTERNS = ['RECEIPTS', 'REPACK INBOUND', 'ADJUSTMENT INBOUND', 'CREDIT NOTE'];

    private const OUT_PATTERNS = ['DELIVERY ORDERS', 'RETURN RECEIPTS', 'REPACK OUTBOUND', 'ADJUSTMENT OUTBOUND'];

    private const EXCLUDE_PATTERNS = ['INTERNAL TRANSFER', 'PICKING', 'PUTAWAY'];

    private const DISPLAY_EXCLUDE_PATTERNS = ['RETURN', 'REPACK', 'ADJUSTMENT', 'CREDIT NOTE'];

    public function index(Request $request): Response
    {
        $filtersApplied = $request->boolean('filters_applied');
        [$customers, $products] = $this->fetchCustomersAndProducts($request->user());

        $selection = $this->resolveSelection($request, $customers, $products);
        $selectedCustomerId = $selection['selectedCustomerId'];
        $selectedProductIds = $selection['selectedProductIds'];
        $customerName = $selection['customerName'];
        $productName = $selection['productName'];

        $period = $request->input('period');
        if (! is_string($period) || ! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = now()->format('Y-m');
        }
        $startDate = $period.'-01';
        $endDate = Carbon::parse($period.'-01')->endOfMonth()->toDateString();
        $openingStartDate = $startDate > self::OPENING_BALANCE_START_DATE
            ? self::OPENING_BALANCE_START_DATE
            : null;

        $openingBalance = 0.0;
        $formattedRows = [];
        $totalRows = 0;
        $totalIn = 0.0;
        $totalOut = 0.0;
        $finalSaldo = 0.0;
        $openingBalanceKg = 0.0;
        $totalInKg = 0.0;
        $totalOutKg = 0.0;
        $finalSaldoKg = 0.0;
        $allItems = count($selectedProductIds) !== 1;

        if ($filtersApplied && $selectedCustomerId !== null) {
            $odoo = app(OdooXmlRpcService::class);

            $result = $this->buildStockRows($odoo, $selectedProductIds, (int) $selectedCustomerId, $products, $openingStartDate, $startDate, $endDate);

            $allRows = $result['rows'];
            $openingBalance = $result['openingBalance'];
            $openingBalanceKg = $result['openingBalanceKg'];
            $totalIn = $result['totalIn'];
            $totalOut = $result['totalOut'];
            $finalSaldo = $result['finalSaldo'];
            $totalInKg = $result['totalInKg'];
            $totalOutKg = $result['totalOutKg'];
            $finalSaldoKg = $result['finalSaldoKg'];
            $totalRows = count($allRows);

            $formattedRows = array_map(fn ($row) => [
                'transaction_date' => $row['date'] ?? null,
                'operation_type' => $row['operation_type'] ?? null,
                'trans' => $row['trans'] ?? null,
                'source_document' => $row['source_document'] ?? null,
                'nopol' => $row['nopol'] ?? null,
                'location_details' => $row['location_details'] ?? [],
                'kd_barang' => $row['kd_barang'] ?? null,
                'nm_barang' => $row['nm_barang'] ?? null,
                'qty_in' => array_key_exists('qty_in', $row) && $row['qty_in'] !== null ? (float) $row['qty_in'] : null,
                'qty_out' => array_key_exists('qty_out', $row) && $row['qty_out'] !== null ? (float) $row['qty_out'] : null,
                'saldo' => (float) ($row['saldo'] ?? 0),
                'qty_in_kg' => array_key_exists('qty_in_kg', $row) && $row['qty_in_kg'] !== null ? (float) $row['qty_in_kg'] : null,
                'qty_out_kg' => array_key_exists('qty_out_kg', $row) && $row['qty_out_kg'] !== null ? (float) $row['qty_out_kg'] : null,
                'saldo_kg' => (float) ($row['saldo_kg'] ?? 0),
                'item_start' => ! empty($row['item_start']),
                'item_subtotal' => ! empty($row['item_subtotal']),
            ], $allRows);
        }

        return Inertia::render('GMISL/CrossOdoo/StockCard/Index', [
            'rows' => $formattedRows,
            'customers' => $customers,
            'products' => $products,
            'filtersApplied' => $filtersApplied,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedProductId' => count($selectedProductIds) === 1 ? $selectedProductIds[0] : null,
            'selectedProductIds' => $selectedProductIds,
            'period' => $period,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'allItems' => $allItems,
            'customerName' => $customerName,
            'productName' => $productName,
            'openingBalance' => $openingBalance,
            'openingBalanceKg' => $openingBalanceKg,
            'totalRows' => $totalRows,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'finalSaldo' => $finalSaldo,
            'totalInKg' => $totalInKg,
            'totalOutKg' => $totalOutKg,
            'finalSaldoKg' => $finalSaldoKg,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filtersApplied = $request->boolean('filters_applied');
        [$customers, $products] = $this->fetchCustomersAndProducts($request->user());

        $selection = $this->resolveSelection($request, $customers, $products);
        $selectedProductIds = $selection['selectedProductIds'];
        $selectedCustomerId = $selection['selectedCustomerId'];

        $period = $request->input('period');
        if (! is_string($period) || ! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = now()->format('Y-m');
        }
        $startDate = $period.'-01';
        $endDate = Carbon::parse($period.'-01')->endOfMonth()->toDateString();
        $openingStartDate = $startDate > self::OPENING_BALANCE_START_DATE
            ? self::OPENING_BALANCE_START_DATE
            : null;

        $headers = ['TANGGAL', 'OPERATION TYPE', 'TRANSAKSI', 'SOURCE DOCUMENTS', 'NOPOL', 'KD BARANG', 'NM BARANG', 'QTY IN', 'QTY OUT', 'SALDO', 'QTY IN KG', 'QTY OUT KG', 'SALDO KG'];
        $data = [];

        if ($filtersApplied && $selectedCustomerId !== null) {
            $odoo = app(OdooXmlRpcService::class);

            $result = $this->buildStockRows($odoo, $selectedProductIds, (int) $selectedCustomerId, $products, $openingStartDate, $startDate, $endDate);

            if (count($selectedProductIds) === 1) {
                $data[] = [$startDate, '-', 'Saldo Awal', '-', '-', '-', '-', '', '', (float) $result['openingBalance'], '', '', (float) $result['openingBalanceKg']];

                foreach ($result['rows'] as $row) {
                    $data[] = [
                        $row['date'],
                        $row['operation_type'],
                        $row['trans'],
                        $row['source_document'],
                        $row['nopol'],
                        $row['kd_barang'],
                        $row['nm_barang'],
                        $row['qty_in'] !== null ? (float) $row['qty_in'] : '',
                        $row['qty_out'] !== null ? (float) $row['qty_out'] : '',
                        (float) $row['saldo'],
                        $row['qty_in_kg'] !== null ? (float) $row['qty_in_kg'] : '',
                        $row['qty_out_kg'] !== null ? (float) $row['qty_out_kg'] : '',
                        (float) $row['saldo_kg'],
                    ];
                }
            } else {
                foreach ($result['rows'] as $row) {
                    if (! empty($row['item_subtotal'])) {
                        continue;
                    }

                    $data[] = [
                        $row['date'] ?? '-',
                        $row['operation_type'] ?? '-',
                        $row['trans'] ?? '-',
                        $row['source_document'] ?? '-',
                        $row['nopol'] ?? '-',
                        $row['kd_barang'] ?? '-',
                        $row['nm_barang'] ?? '-',
                        array_key_exists('qty_in', $row) && $row['qty_in'] !== null ? (float) $row['qty_in'] : '',
                        array_key_exists('qty_out', $row) && $row['qty_out'] !== null ? (float) $row['qty_out'] : '',
                        (float) ($row['saldo'] ?? 0),
                        array_key_exists('qty_in_kg', $row) && $row['qty_in_kg'] !== null ? (float) $row['qty_in_kg'] : '',
                        array_key_exists('qty_out_kg', $row) && $row['qty_out_kg'] !== null ? (float) $row['qty_out_kg'] : '',
                        (float) ($row['saldo_kg'] ?? 0),
                    ];
                }
            }
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $this->populateExportSheet($sheet, $headers, $data);

        $safePart = $selection['productName'] ?? 'product';
        $safePart = preg_replace('/[^A-Za-z0-9\-_]+/', '_', (string) $safePart);
        $filename = 'stock_card_'.($safePart !== '' ? $safePart : 'product').'_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $data
     */
    private function populateExportSheet(Worksheet $sheet, array $headers, array $data): void
    {
        $sheet->fromArray($headers, null, 'A1', true);
        $sheet->fromArray($data, null, 'A2', true);
    }

    /**
     * @param  array<int, array<string, mixed>>  $customers
     * @param  array<int, array<string, mixed>>  $products
     * @return array{selectedCustomerId: int|null, selectedProductId: int|null, selectedProductIds: array<int, int>, customerName: string|null, productName: string|null}
     */
    private function resolveSelection(Request $request, array $customers, array $products): array
    {
        $selectedCustomerId = CrossOdooCustomerAccessService::resolveCustomerId($request->input('customer_id'), $customers);

        $selectedCustomerProducts = array_values(array_filter(
            $products,
            fn ($product) => (int) $product['customer_id'] === (int) $selectedCustomerId
        ));

        $requestedProductIds = $request->input('product_id', []);
        $requestedProductIds = is_array($requestedProductIds) ? $requestedProductIds : [$requestedProductIds];
        $requestedProductIds = array_values(array_unique(array_filter(
            array_map('intval', $requestedProductIds),
            fn ($id) => $id > 0
        )));
        $selectedProducts = array_values(array_filter(
            $selectedCustomerProducts,
            fn ($product) => in_array((int) $product['product_id'], $requestedProductIds, true)
        ));
        $selectedProductIds = array_map(fn ($product) => (int) $product['product_id'], $selectedProducts);
        $selectedProductId = count($selectedProductIds) === 1 ? $selectedProductIds[0] : null;
        $productName = $selectedProducts
            ? implode(', ', array_map(fn ($product) => $product['product_name'], $selectedProducts))
            : 'All Item';

        $selectedCustomerName = null;
        foreach ($customers as $customer) {
            if ((int) $customer['customer_id'] === (int) $selectedCustomerId) {
                $selectedCustomerName = $customer['customer_name'];
                break;
            }
        }
        $customerName = $selectedCustomerName ?? ($customers[0]['customer_name'] ?? null);

        return [
            'selectedCustomerId' => $selectedCustomerId,
            'selectedProductId' => $selectedProductId,
            'selectedProductIds' => $selectedProductIds,
            'customerName' => $customerName,
            'productName' => $productName,
        ];
    }

    /**
     * @param  array<int, int>  $variantIds
     * @return array{allRows: array<int, array<string, mixed>>, openingBalance: float, openingBalanceKg: float, totalIn: float, totalOut: float, finalSaldo: float, totalInKg: float, totalOutKg: float, finalSaldoKg: float}
     */
    private function computeAllRows(OdooXmlRpcService $odoo, array $variantIds, int $customerId, ?string $openingStartDate, string $startDate, string $endDate): array
    {
        $openingBalance = 0.0;
        $totalIn = 0.0;
        $totalOut = 0.0;
        $finalSaldo = 0.0;
        $openingBalanceKg = 0.0;
        $totalInKg = 0.0;
        $totalOutKg = 0.0;
        $balanceInKg = 0.0;
        $balanceOutKg = 0.0;
        $finalSaldoKg = 0.0;
        $allRows = [];

        if ($variantIds !== []) {
            $opening = $this->fetchOpeningBalance($odoo, $variantIds, $openingStartDate, $startDate);
            $openingBalance = $opening['quantity'];

            $groups = $this->fetchTransactionGroups($odoo, $variantIds, $startDate, $endDate);
            if ($startDate < self::OPENING_BALANCE_START_DATE) {
                $neurusoftGroup = $this->fetchNeurusoftOpeningGroup($odoo, $variantIds, $endDate);
                if ($neurusoftGroup !== null) {
                    $openingBalance += $neurusoftGroup['balance_delta'];
                }
            }
            $groups = $this->sortGroups($groups);

            foreach ($groups as $group) {
                $balanceInKg += (float) ($group['qty_in_kg'] ?? 0);
                $balanceOutKg += (float) ($group['qty_out_kg'] ?? 0);
                if (! empty($group['displayable'])) {
                    $totalIn += (float) ($group['qty_in'] ?? 0);
                    $totalOut += (float) ($group['qty_out'] ?? 0);
                    $totalInKg += (float) ($group['qty_in_kg'] ?? 0);
                    $totalOutKg += (float) ($group['qty_out_kg'] ?? 0);
                }
            }

            $sohWeightKg = $this->fetchSohWeightKg($odoo, $variantIds, $customerId);
            $openingBalanceKg = $sohWeightKg - ($balanceInKg - $balanceOutKg);

            $running = $openingBalance;
            $runningKg = $openingBalanceKg;
            foreach ($groups as $group) {
                $running += $group['balance_delta'] ?? ($group['qty_in'] - $group['qty_out']);
                $runningKg += $group['balance_delta_kg'] ?? ($group['qty_in_kg'] - $group['qty_out_kg']);
                if (empty($group['displayable'])) {
                    continue;
                }
                $group['saldo'] = $running;
                $group['saldo_kg'] = $runningKg;
                $allRows[] = $group;
            }

            $finalSaldo = $running;
            $finalSaldoKg = $runningKg;
        }

        return [
            'allRows' => $allRows,
            'openingBalance' => $openingBalance,
            'openingBalanceKg' => $openingBalanceKg,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'finalSaldo' => $finalSaldo,
            'totalInKg' => $totalInKg,
            'totalOutKg' => $totalOutKg,
            'finalSaldoKg' => $finalSaldoKg,
        ];
    }

    /**
     * Susun baris tampilan stock card.
     *
     * - Product tunggal: baris transaksi berisi info kd/nm barang product tsb.
     * - All Item (null): setiap item tampil berurutan dengan baris Saldo Awal item,
     *   baris-baris transaksinya, lalu baris Subtotal (QTY IN/OUT, saldo akhir item).
     *
     * @param  array<int, array<string, mixed>>  $products
     * @return array{rows: array<int, array<string, mixed>>, openingBalance: float, openingBalanceKg: float, totalIn: float, totalOut: float, finalSaldo: float, totalInKg: float, totalOutKg: float, finalSaldoKg: float}
     */
    private function buildStockRows(
        OdooXmlRpcService $odoo,
        array $selectedProductIds,
        int $selectedCustomerId,
        array $products,
        ?string $openingStartDate,
        string $startDate,
        string $endDate,
    ): array {
        $totals = [
            'rows' => [],
            'openingBalance' => 0.0,
            'openingBalanceKg' => 0.0,
            'totalIn' => 0.0,
            'totalOut' => 0.0,
            'finalSaldo' => 0.0,
            'totalInKg' => 0.0,
            'totalOutKg' => 0.0,
            'finalSaldoKg' => 0.0,
        ];

        if (count($selectedProductIds) === 1) {
            $selectedProductId = $selectedProductIds[0];
            $product = null;
            foreach ($products as $entry) {
                if ((int) $entry['product_id'] === $selectedProductId) {
                    $product = $entry;
                    break;
                }
            }

            $variantIds = $this->productVariantIds($odoo, $selectedProductId);
            $computed = $this->computeAllRows($odoo, $variantIds, $selectedCustomerId, $openingStartDate, $startDate, $endDate);

            $kd = $product['default_code'] ?? null;
            $nm = $product['product_name'] ?? null;

            foreach ($computed['allRows'] as $row) {
                $row['kd_barang'] = $kd;
                $row['nm_barang'] = $nm;
                $row['item_start'] = false;
                $row['item_subtotal'] = false;
                $totals['rows'][] = $row;
            }

            $totals['openingBalance'] = $computed['openingBalance'];
            $totals['openingBalanceKg'] = $computed['openingBalanceKg'];
            $totals['totalIn'] = $computed['totalIn'];
            $totals['totalOut'] = $computed['totalOut'];
            $totals['finalSaldo'] = $computed['finalSaldo'];
            $totals['totalInKg'] = $computed['totalInKg'];
            $totals['totalOutKg'] = $computed['totalOutKg'];
            $totals['finalSaldoKg'] = $computed['finalSaldoKg'];

            return $totals;
        }

        $productsToProcess = array_values(array_filter(
            $products,
            fn ($product) => (int) $product['customer_id'] === $selectedCustomerId
                && ($selectedProductIds === [] || in_array((int) $product['product_id'], $selectedProductIds, true))
        ));

        return $this->buildStockRowsForAllItems(
            $odoo,
            $productsToProcess,
            $selectedCustomerId,
            $openingStartDate,
            $startDate,
            $endDate,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $products
     * @return array{rows: array<int, array<string, mixed>>, openingBalance: float, openingBalanceKg: float, totalIn: float, totalOut: float, finalSaldo: float, totalInKg: float, totalOutKg: float, finalSaldoKg: float}
     */
    private function buildStockRowsForAllItems(
        OdooXmlRpcService $odoo,
        array $products,
        int $customerId,
        ?string $openingStartDate,
        string $startDate,
        string $endDate,
    ): array {
        $totals = [
            'rows' => [],
            'openingBalance' => 0.0,
            'openingBalanceKg' => 0.0,
            'totalIn' => 0.0,
            'totalOut' => 0.0,
            'finalSaldo' => 0.0,
            'totalInKg' => 0.0,
            'totalOutKg' => 0.0,
            'finalSaldoKg' => 0.0,
        ];
        $templateIds = array_values(array_unique(array_map(
            fn ($product) => (int) $product['product_id'],
            $products,
        )));
        if ($templateIds === []) {
            return $totals;
        }

        $variants = $odoo->searchRead(
            'product.product',
            ['id', 'product_tmpl_id'],
            null,
            [['product_tmpl_id', 'in', $templateIds]],
        );
        $variantIds = [];
        $templateIdByVariantId = [];
        $variantIdsByTemplate = [];
        foreach ($variants as $variant) {
            $template = $variant['product_tmpl_id'] ?? false;
            if (! is_array($template) || ! isset($template[0])) {
                continue;
            }

            $variantId = (int) $variant['id'];
            $templateId = (int) $template[0];
            $variantIds[] = $variantId;
            $templateIdByVariantId[$variantId] = $templateId;
            $variantIdsByTemplate[$templateId][] = $variantId;
        }
        if ($variantIds === []) {
            return $totals;
        }

        $productWeights = $this->fetchProductWeights($odoo, $variantIds);
        $openingBalances = $this->fetchOpeningBalancesByTemplate(
            $odoo,
            $variantIds,
            $templateIdByVariantId,
            $openingStartDate,
            $startDate,
            $productWeights,
        );
        $sohWeights = $this->fetchSohWeightsByTemplate($odoo, $variantIds, $templateIdByVariantId, $customerId);
        $groups = $this->fetchTransactionGroups(
            $odoo,
            $variantIds,
            $startDate,
            $endDate,
            $templateIdByVariantId,
        );
        $neurusoftOpeningGroups = $startDate < self::OPENING_BALANCE_START_DATE
            ? $this->fetchNeurusoftOpeningGroupsByTemplate($odoo, $variantIds, $templateIdByVariantId, $endDate)
            : [];
        $groupsByTemplate = [];
        foreach ($groups as $group) {
            $templateId = $group['_template_id'] ?? null;
            if ($templateId !== null) {
                $groupsByTemplate[(int) $templateId][] = $group;
            }
        }

        foreach ($products as $product) {
            $templateId = (int) $product['product_id'];
            if (empty($variantIdsByTemplate[$templateId])) {
                continue;
            }

            $openingBalance = (float) ($openingBalances[$templateId]['quantity'] ?? 0.0)
                + (float) ($neurusoftOpeningGroups[$templateId]['balance_delta'] ?? 0.0);
            $productGroups = $groupsByTemplate[$templateId] ?? [];
            $productGroups = $this->sortGroups($productGroups);

            $balanceInKg = 0.0;
            $balanceOutKg = 0.0;
            $totalIn = 0.0;
            $totalOut = 0.0;
            $totalInKg = 0.0;
            $totalOutKg = 0.0;
            foreach ($productGroups as $group) {
                $balanceInKg += (float) ($group['qty_in_kg'] ?? 0.0);
                $balanceOutKg += (float) ($group['qty_out_kg'] ?? 0.0);
                if (! empty($group['displayable'])) {
                    $totalIn += (float) ($group['qty_in'] ?? 0.0);
                    $totalOut += (float) ($group['qty_out'] ?? 0.0);
                    $totalInKg += (float) ($group['qty_in_kg'] ?? 0.0);
                    $totalOutKg += (float) ($group['qty_out_kg'] ?? 0.0);
                }
            }

            $openingBalanceKg = (float) ($sohWeights[$templateId] ?? 0.0) - ($balanceInKg - $balanceOutKg);
            $running = $openingBalance;
            $runningKg = $openingBalanceKg;
            $allRows = [];
            foreach ($productGroups as $group) {
                $running += $group['balance_delta'] ?? ($group['qty_in'] - $group['qty_out']);
                $runningKg += $group['balance_delta_kg'] ?? ($group['qty_in_kg'] - $group['qty_out_kg']);
                if (empty($group['displayable'])) {
                    continue;
                }
                $group['saldo'] = $running;
                $group['saldo_kg'] = $runningKg;
                $allRows[] = $group;
            }

            if ($allRows === [] && $openingBalance == 0.0 && $openingBalanceKg == 0.0) {
                continue;
            }

            $code = $product['default_code'] ?? null;
            $name = $product['product_name'] ?? null;
            $totals['rows'][] = [
                'date' => $startDate,
                'operation_type' => 'Saldo Awal',
                'trans' => '-',
                'source_document' => '-',
                'nopol' => '-',
                'kd_barang' => $code,
                'nm_barang' => $name,
                'qty_in' => null,
                'qty_out' => null,
                'saldo' => $openingBalance,
                'qty_in_kg' => null,
                'qty_out_kg' => null,
                'saldo_kg' => $openingBalanceKg,
                'item_start' => true,
                'item_subtotal' => false,
            ];

            foreach ($allRows as $row) {
                $row['kd_barang'] = $code;
                $row['nm_barang'] = $name;
                $row['item_start'] = false;
                $row['item_subtotal'] = false;
                $totals['rows'][] = $row;
            }

            $totals['rows'][] = [
                'date' => null,
                'operation_type' => null,
                'trans' => 'Subtotal',
                'source_document' => '-',
                'nopol' => '-',
                'kd_barang' => $code,
                'nm_barang' => $name,
                'qty_in' => $totalIn,
                'qty_out' => $totalOut,
                'saldo' => $running,
                'qty_in_kg' => $totalInKg,
                'qty_out_kg' => $totalOutKg,
                'saldo_kg' => $runningKg,
                'item_start' => false,
                'item_subtotal' => true,
            ];

            $totals['openingBalance'] += $openingBalance;
            $totals['openingBalanceKg'] += $openingBalanceKg;
            $totals['totalIn'] += $totalIn;
            $totals['totalOut'] += $totalOut;
            $totals['finalSaldo'] += $running;
            $totals['totalInKg'] += $totalInKg;
            $totals['totalOutKg'] += $totalOutKg;
            $totals['finalSaldoKg'] += $runningKg;
        }

        return $totals;
    }

    /**
     * Ambil daftar customer dan product langsung dari Odoo (via XML-RPC).
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private function fetchCustomersAndProducts(?User $user): array
    {
        return app(CrossOdooCustomerAccessService::class)->fetchCustomersAndProducts($user);
    }

    /**
     * @return array<int, int>
     */
    private function productVariantIds(OdooXmlRpcService $odoo, int $templateId): array
    {
        $variants = $odoo->searchRead(
            'product.product',
            ['id'],
            null,
            [['product_tmpl_id', '=', $templateId]],
        );

        return array_map(fn ($variant) => (int) $variant['id'], $variants);
    }

    /**
     * @param  array<int, int>  $variantIds
     */
    private function fetchOpeningBalance(
        OdooXmlRpcService $odoo,
        array $variantIds,
        ?string $openingStartDate,
        string $startDate,
    ): array {
        $domain = [
            ['state', '=', 'done'],
            ['product_id', 'in', $variantIds],
            ['date', '<', $startDate.' 00:00:00'],
        ];

        if ($openingStartDate !== null) {
            $domain[] = ['date', '>=', $openingStartDate.' 00:00:00'];
        }

        $productWeights = $this->fetchProductWeights($odoo, $variantIds);
        $balance = 0.0;
        $weightBalance = 0.0;

        foreach ($this->searchReadPages(
            $odoo,
            'stock.move.line',
            ['quantity', 'product_id', 'ns_actual_weight', 'reference', 'picking_type_id', 'location_id', 'location_dest_id'],
            $domain,
        ) as $lines) {
            $locationUsages = $this->fetchLocationUsages($odoo, $lines);

            foreach ($lines as $line) {
                $reference = ($line['reference'] ?? false) !== false
                    ? strtoupper((string) $line['reference'])
                    : '';

                if ($this->isNeurusoftResetMovement($reference)) {
                    continue;
                }

                $direction = $this->movementDirection($line, $locationUsages);

                if ($direction === 'in') {
                    $balance += (float) $line['quantity'];
                    $weightBalance += $this->lineWeightKg($line, $productWeights);
                } elseif ($direction === 'out') {
                    $balance -= (float) $line['quantity'];
                    $weightBalance -= $this->lineWeightKg($line, $productWeights);
                } elseif ($this->isNeurusoftOpeningMovement($reference)) {
                    $balance += (float) $line['quantity'];
                    $weightBalance += $this->lineWeightKg($line, $productWeights);
                }
            }
        }

        return ['quantity' => $balance, 'weight' => $weightBalance];
    }

    /**
     * @param  array<int, int>  $variantIds
     * @param  array<int, int>  $templateIdByVariantId
     * @param  array<int, float>  $productWeights
     * @return array<int, array{quantity: float, weight: float}>
     */
    private function fetchOpeningBalancesByTemplate(
        OdooXmlRpcService $odoo,
        array $variantIds,
        array $templateIdByVariantId,
        ?string $openingStartDate,
        string $startDate,
        array $productWeights,
    ): array {
        $templateIds = array_values(array_unique(array_values($templateIdByVariantId)));
        $balances = array_fill_keys($templateIds, ['quantity' => 0.0, 'weight' => 0.0]);
        $domain = [
            ['state', '=', 'done'],
            ['product_id', 'in', $variantIds],
            ['date', '<', $startDate.' 00:00:00'],
        ];
        if ($openingStartDate !== null) {
            $domain[] = ['date', '>=', $openingStartDate.' 00:00:00'];
        }

        foreach ($this->searchReadPages(
            $odoo,
            'stock.move.line',
            ['quantity', 'product_id', 'ns_actual_weight', 'reference', 'picking_type_id', 'location_id', 'location_dest_id'],
            $domain,
        ) as $lines) {
            $locationUsages = $this->fetchLocationUsages($odoo, $lines);

            foreach ($lines as $line) {
                $product = $line['product_id'] ?? false;
                $productId = is_array($product) ? (int) ($product[0] ?? 0) : 0;
                $templateId = $templateIdByVariantId[$productId] ?? null;
                if ($templateId === null) {
                    continue;
                }

                $reference = ($line['reference'] ?? false) !== false
                    ? strtoupper((string) $line['reference'])
                    : '';
                if ($this->isNeurusoftResetMovement($reference)) {
                    continue;
                }

                $direction = $this->movementDirection($line, $locationUsages);
                $quantity = (float) ($line['quantity'] ?? 0);
                $weight = $this->lineWeightKg($line, $productWeights);
                if ($direction === 'in') {
                    $balances[$templateId]['quantity'] += $quantity;
                    $balances[$templateId]['weight'] += $weight;
                } elseif ($direction === 'out') {
                    $balances[$templateId]['quantity'] -= $quantity;
                    $balances[$templateId]['weight'] -= $weight;
                } elseif ($this->isNeurusoftOpeningMovement($reference)) {
                    $balances[$templateId]['quantity'] += $quantity;
                    $balances[$templateId]['weight'] += $weight;
                }
            }
        }

        return $balances;
    }

    /**
     * @param  array<int, int>  $variantIds
     * @return array<int, float>
     */
    private function fetchProductWeights(OdooXmlRpcService $odoo, array $variantIds): array
    {
        $products = $odoo->searchRead(
            'product.product',
            ['id', 'weight'],
            null,
            [['id', 'in', $variantIds]],
        );

        $weights = [];
        foreach ($products as $product) {
            $weights[(int) $product['id']] = (float) ($product['weight'] ?? 0);
        }

        return $weights;
    }

    /**
     * Bobot on-hand (KG) dari stock.quant (field ns_weight), logika sama
     * dengan kolom QTY SOH (KG) pada modul SOH.
     *
     * @param  array<int, int>  $variantIds
     */
    private function fetchSohWeightKg(OdooXmlRpcService $odoo, array $variantIds, int $customerId): float
    {
        $quants = $odoo->searchRead(
            'stock.quant',
            ['ns_weight'],
            null,
            [
                ['location_id.usage', 'in', ['internal', 'transit']],
                ['quantity', '>', 0],
                ['product_id', 'in', $variantIds],
                '|',
                ['owner_id', '=', false],
                ['owner_id', '=', $customerId],
            ],
        );

        $total = 0.0;
        foreach ($quants as $quant) {
            $total += (float) ($quant['ns_weight'] ?? 0.0);
        }

        return $total;
    }

    /**
     * @param  array<int, int>  $variantIds
     * @param  array<int, int>  $templateIdByVariantId
     * @return array<int, float>
     */
    private function fetchSohWeightsByTemplate(
        OdooXmlRpcService $odoo,
        array $variantIds,
        array $templateIdByVariantId,
        int $customerId,
    ): array {
        $quants = $odoo->searchRead(
            'stock.quant',
            ['product_id', 'ns_weight'],
            null,
            [
                ['location_id.usage', 'in', ['internal', 'transit']],
                ['quantity', '>', 0],
                ['product_id', 'in', $variantIds],
                '|',
                ['owner_id', '=', false],
                ['owner_id', '=', $customerId],
            ],
        );

        $weights = [];
        foreach ($quants as $quant) {
            $product = $quant['product_id'] ?? false;
            $productId = is_array($product) ? (int) ($product[0] ?? 0) : 0;
            $templateId = $templateIdByVariantId[$productId] ?? null;
            if ($templateId !== null) {
                $weights[$templateId] = ($weights[$templateId] ?? 0.0) + (float) ($quant['ns_weight'] ?? 0.0);
            }
        }

        return $weights;
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  array<int, float>  $productWeights
     */
    private function lineWeightKg(array $line, array $productWeights): float
    {
        $product = $line['product_id'] ?? false;
        $productId = is_array($product) ? (int) ($product[0] ?? 0) : 0;
        $productWeight = $productWeights[$productId] ?? 0.0;

        if ($productWeight > 0) {
            return abs((float) ($line['quantity'] ?? 0)) * $productWeight;
        }

        return abs((float) ($line['ns_actual_weight'] ?? 0));
    }

    /**
     * @param  array<int, int>  $variantIds
     * @return array<string, mixed>|null
     */
    private function fetchNeurusoftOpeningGroup(OdooXmlRpcService $odoo, array $variantIds, string $endDate): ?array
    {
        $balanceDelta = 0.0;
        $balanceDeltaKg = 0.0;
        $found = false;

        foreach ($this->searchReadPages(
            $odoo,
            'stock.move.line',
            ['date', 'quantity', 'reference', 'picking_type_id', 'location_id', 'location_dest_id'],
            [
                ['state', '=', 'done'],
                ['product_id', 'in', $variantIds],
                ['date', '>=', self::OPENING_BALANCE_START_DATE.' 00:00:00'],
                ['date', '<=', $endDate.' 23:59:59'],
            ],
        ) as $lines) {
            $locationUsages = $this->fetchLocationUsages($odoo, $lines);

            foreach ($lines as $line) {
                $reference = ($line['reference'] ?? false) !== false
                    ? strtoupper((string) $line['reference'])
                    : '';

                if (! $this->isNeurusoftOpeningMovement($reference)) {
                    continue;
                }

                $found = true;
                $direction = $this->movementDirection($line, $locationUsages);
                $quantity = (float) $line['quantity'];
                $weight = abs((float) ($line['ns_actual_weight'] ?? 0));

                if ($direction === 'in') {
                    $balanceDelta += $quantity;
                    $balanceDeltaKg += $weight;
                } elseif ($direction === 'out') {
                    $balanceDelta -= $quantity;
                    $balanceDeltaKg -= $weight;
                }
            }
        }

        if (! $found) {
            return null;
        }

        return [
            'date' => self::OPENING_BALANCE_START_DATE,
            'trans' => 'SALDO AWAL NEUROSOFT',
            'source_document' => null,
            'expired' => null,
            'qty_in' => null,
            'qty_out' => null,
            'balance_delta' => $balanceDelta,
            'balance_delta_kg' => $balanceDeltaKg,
        ];
    }

    /**
     * @param  array<int, int>  $variantIds
     * @param  array<int, int>  $templateIdByVariantId
     * @return array<int, array{balance_delta: float, balance_delta_kg: float}>
     */
    private function fetchNeurusoftOpeningGroupsByTemplate(
        OdooXmlRpcService $odoo,
        array $variantIds,
        array $templateIdByVariantId,
        string $endDate,
    ): array {
        $groups = [];
        foreach ($this->searchReadPages(
            $odoo,
            'stock.move.line',
            ['date', 'quantity', 'ns_actual_weight', 'reference', 'picking_type_id', 'location_id', 'location_dest_id', 'product_id'],
            [
                ['state', '=', 'done'],
                ['product_id', 'in', $variantIds],
                ['date', '>=', self::OPENING_BALANCE_START_DATE.' 00:00:00'],
                ['date', '<=', $endDate.' 23:59:59'],
            ],
        ) as $lines) {
            $locationUsages = $this->fetchLocationUsages($odoo, $lines);
            foreach ($lines as $line) {
                $reference = ($line['reference'] ?? false) !== false
                    ? strtoupper((string) $line['reference'])
                    : '';
                if (! $this->isNeurusoftOpeningMovement($reference)) {
                    continue;
                }

                $product = $line['product_id'] ?? false;
                $productId = is_array($product) ? (int) ($product[0] ?? 0) : 0;
                $templateId = $templateIdByVariantId[$productId] ?? null;
                if ($templateId === null) {
                    continue;
                }

                $groups[$templateId] ??= ['balance_delta' => 0.0, 'balance_delta_kg' => 0.0];
                $direction = $this->movementDirection($line, $locationUsages);
                $quantity = (float) ($line['quantity'] ?? 0);
                $weight = abs((float) ($line['ns_actual_weight'] ?? 0));
                if ($direction === 'in') {
                    $groups[$templateId]['balance_delta'] += $quantity;
                    $groups[$templateId]['balance_delta_kg'] += $weight;
                } elseif ($direction === 'out') {
                    $groups[$templateId]['balance_delta'] -= $quantity;
                    $groups[$templateId]['balance_delta_kg'] -= $weight;
                }
            }
        }

        return $groups;
    }

    private function isNeurusoftOpeningMovement(string $reference): bool
    {
        return str_contains($reference, 'PRODUCT QUANTITY UPDATED')
            || str_contains($reference, 'UPDATE QTY KILOGRAM')
            || str_contains($reference, 'UPDATE KILOGRAM STOK AWAL')
            || str_contains($reference, 'SALDO AWAL');
    }

    private function isNeurusoftResetMovement(string $reference): bool
    {
        return str_contains($reference, 'SALDO AWAL');
    }

    private function isWeightAdjustmentMovement(string $reference): bool
    {
        return str_contains($reference, 'UPDATE KILOGRAM NON STANDARD')
            || str_contains($reference, 'ADJUST WEIGHT KILOGRAM STANDARD');
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  array<int, int>  $variantIds
     * @return array<int, array<string, mixed>>
     */
    private function fetchTransactionGroups(
        OdooXmlRpcService $odoo,
        array $variantIds,
        string $startDate,
        string $endDate,
        array $templateIdByVariantId = [],
    ): array {
        $groups = [];
        foreach ($this->searchReadPages(
            $odoo,
            'stock.move.line',
            ['id', 'date', 'quantity', 'ns_actual_weight', 'reference', 'picking_type_id', 'picking_id', 'product_id', 'product_uom_id', 'lot_id', 'location_id', 'location_dest_id', 'package_id', 'result_package_id'],
            [
                ['state', '=', 'done'],
                ['product_id', 'in', $variantIds],
                ['date', '>=', $startDate.' 00:00:00'],
                ['date', '<=', $endDate.' 23:59:59'],
            ],
        ) as $lines) {
            $locationUsages = $this->fetchLocationUsages($odoo, $lines);
            $previousColdStorageMoves = $this->fetchPreviousColdStorageMoves($odoo, $lines, $variantIds, $endDate);
            $lotExpirations = $previousColdStorageMoves['lot_expirations'] ?? [];

            $pickingIds = [];
            foreach ($lines as $line) {
                $picking = $line['picking_id'] ?? false;
                if (is_array($picking) && isset($picking[0])) {
                    $pickingIds[(int) $picking[0]] = true;
                }
            }

            $pickingInfos = $this->fetchPickingInfos($odoo, array_keys($pickingIds));

            foreach ($lines as $line) {
                $date = (string) ($line['date'] ?? '');
                $label = $this->pickingTypeLabel($line['picking_type_id'] ?? false);
                if (! $this->hasDisplayableOperationType($label)) {
                    continue;
                }

                $reference = ($line['reference'] ?? false) !== false
                    ? strtoupper((string) $line['reference'])
                    : '';

                if (str_contains($reference, 'PRODUCT QUANTITY CONFIRMED')) {
                    continue;
                }

                if ($this->isWeightAdjustmentMovement($reference)) {
                    continue;
                }

                $direction = $this->movementDirection($line, $locationUsages);
                $inbound = $direction === 'in';
                $outbound = $direction === 'out';

                if ($this->isNeurusoftOpeningMovement($reference)) {
                    continue;
                }

                if (! $inbound && ! $outbound) {
                    continue;
                }

                $trans = ($line['reference'] ?? false) !== false ? (string) $line['reference'] : null;

                $picking = $line['picking_id'] ?? false;
                $pickingId = is_array($picking) ? (int) $picking[0] : null;
                $pickingInfo = $pickingId !== null ? ($pickingInfos[$pickingId] ?? null) : null;
                $source = $pickingInfo !== null ? $pickingInfo['origin'] : null;
                $plate = $pickingInfo !== null ? $pickingInfo['plate'] : null;
                $displayable = $this->isRegularInOutLabel($label);
                $product = $line['product_id'] ?? false;
                $productId = is_array($product) ? (int) ($product[0] ?? 0) : 0;
                $templateId = $templateIdByVariantId[$productId] ?? null;

                $key = $date.'|'.$label.'|'.$direction.'|'.($trans ?? '').'|'.($source ?? '');
                if ($templateId !== null) {
                    $key .= '|'.$templateId;
                }

                if (! isset($groups[$key])) {
                    $groups[$key] = [
                        'date' => $date,
                        'operation_type' => $label,
                        'trans' => $trans,
                        'source_document' => $source,
                        'displayable' => $displayable,
                        'nopol' => null,
                        'location_details' => [],
                        'qty_in' => 0.0,
                        'qty_out' => 0.0,
                        'qty_in_kg' => 0.0,
                        'qty_out_kg' => 0.0,
                    ];
                    if ($templateId !== null) {
                        $groups[$key]['_template_id'] = $templateId;
                    }
                }

                if ($groups[$key]['nopol'] === null && $plate !== null && $plate !== '') {
                    $groups[$key]['nopol'] = $plate;
                }

                $actualWeight = abs((float) ($line['ns_actual_weight'] ?? 0));
                $estimatedSources = $outbound
                    ? $this->previousColdStorageSources($line, $previousColdStorageMoves)
                    : [];

                if ($estimatedSources !== []) {
                    foreach ($estimatedSources as $source) {
                        $detailKey = 'estimated:'.$source['id'];
                        if (! isset($groups[$key]['location_details'][$detailKey])) {
                            $groups[$key]['location_details'][$detailKey] = [
                                'location' => $source['location'],
                                'lot_serial_number' => $source['lot_serial_number'],
                                'uom' => $source['uom'],
                                'expiration_date' => $source['expiration_date'],
                                'destination_location' => $source['destination'],
                                'source_package' => $source['source_package'],
                                'destination_package' => $source['destination_package'],
                                'qty_in' => 0.0,
                                'qty_out' => $source['quantity'],
                                'qty_in_kg' => 0.0,
                                'qty_out_kg' => $source['weight'],
                                'tracking' => 'Perkiraan berdasarkan lot',
                                'source_date' => $source['date'],
                                'source_move_id' => $source['id'],
                                'route' => $source['route'],
                                'reference' => $source['reference'],
                            ];
                        }
                    }
                } else {
                    $this->addLocationDetail(
                        $groups[$key],
                        $line,
                        $inbound,
                        (float) $line['quantity'],
                        $actualWeight,
                        $this->relationDisplayName($line['product_uom_id'] ?? false),
                        $this->lotExpirationDate($line['lot_id'] ?? false, $lotExpirations),
                    );
                }

                if ($inbound) {
                    $groups[$key]['qty_in'] += (float) $line['quantity'];
                    $groups[$key]['qty_in_kg'] += $actualWeight;
                }

                if ($outbound) {
                    $groups[$key]['qty_out'] += (float) $line['quantity'];
                    $groups[$key]['qty_out_kg'] += $actualWeight;
                }
            }
        }

        foreach ($groups as &$group) {
            $group['location_details'] = array_values($group['location_details']);
        }
        unset($group);

        return array_values($groups);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<int, int>  $variantIds
     * @return array{moves: array<string, array<int, array{id: int, location_id: int, location: string, destination_id: int, destination: string, source_package: string|null, destination_package: string|null, source_package_id: int|null, destination_package_id: int|null, lot_serial_number: string|null, uom: string|null, expiration_date: string|null, quantity: float, weight: float, reference: string|null, date: string}>>, locations: array<int, array{name: string, usage: string}>, lot_expirations: array<int, string|null>}
     */
    private function fetchPreviousColdStorageMoves(OdooXmlRpcService $odoo, array $lines, array $variantIds, string $endDate): array
    {
        $lotIds = [];
        foreach ($lines as $line) {
            $lot = $line['lot_id'] ?? false;
            if (is_array($lot) && isset($lot[0])) {
                $lotIds[(int) $lot[0]] = true;
            }
        }

        if ($lotIds === []) {
            return ['moves' => [], 'locations' => [], 'lot_expirations' => []];
        }

        $lots = $odoo->searchRead(
            'stock.lot',
            ['id', 'expiration_date'],
            null,
            [['id', 'in', array_keys($lotIds)]],
        );
        $lotExpirations = [];
        foreach ($lots as $lot) {
            $expiration = $lot['expiration_date'] ?? false;
            $lotExpirations[(int) $lot['id']] = ($expiration !== false && $expiration !== null && $expiration !== '')
                ? (string) $expiration
                : null;
        }

        $moves = [];
        $locationNames = [];
        foreach ($this->searchReadPages(
            $odoo,
            'stock.move.line',
            ['id', 'date', 'quantity', 'ns_actual_weight', 'product_id', 'product_uom_id', 'lot_id', 'reference', 'location_id', 'location_dest_id', 'package_id', 'result_package_id'],
            [
                ['state', '=', 'done'],
                ['product_id', 'in', $variantIds],
                ['lot_id', 'in', array_keys($lotIds)],
                ['date', '<=', $endDate.' 23:59:59'],
            ],
        ) as $previousLines) {
            $locationIds = [];
            foreach ($previousLines as $previousLine) {
                foreach (['location_id', 'location_dest_id'] as $field) {
                    $location = $previousLine[$field] ?? false;
                    if (is_array($location) && isset($location[0])) {
                        $locationIds[(int) $location[0]] = true;
                    }
                }
            }

            $locations = $locationIds === [] ? [] : $odoo->searchRead(
                'stock.location',
                ['id', 'complete_name', 'usage'],
                null,
                [['id', 'in', array_keys($locationIds)]],
                ['active_test' => false],
            );
            foreach ($locations as $location) {
                $locationNames[(int) $location['id']] = [
                    'name' => (string) ($location['complete_name'] ?? $location['name'] ?? ''),
                    'usage' => (string) ($location['usage'] ?? ''),
                ];
            }

            foreach ($previousLines as $previousLine) {
                $product = $previousLine['product_id'] ?? false;
                $lot = $previousLine['lot_id'] ?? false;
                $destination = $previousLine['location_dest_id'] ?? false;
                $source = $previousLine['location_id'] ?? false;
                if (! is_array($product) || ! isset($product[0]) || ! is_array($lot) || ! isset($lot[0])
                    || ! is_array($destination) || ! isset($destination[0]) || ! is_array($source) || ! isset($source[0])) {
                    continue;
                }

                $key = (int) $product[0].'|'.(int) $lot[0].'|'.(int) $destination[0];
                $moves[$key][] = [
                    'id' => (int) ($previousLine['id'] ?? 0),
                    'location_id' => (int) $source[0],
                    'location' => $locationNames[(int) $source[0]]['name'] ?? (string) ($source[1] ?? ''),
                    'destination_id' => (int) $destination[0],
                    'destination' => $locationNames[(int) $destination[0]]['name'] ?? (string) ($destination[1] ?? ''),
                    'source_package' => $this->relationDisplayName($previousLine['package_id'] ?? false),
                    'destination_package' => $this->relationDisplayName($previousLine['result_package_id'] ?? false),
                    'source_package_id' => $this->relationId($previousLine['package_id'] ?? false),
                    'destination_package_id' => $this->relationId($previousLine['result_package_id'] ?? false),
                    'lot_serial_number' => $this->relationDisplayName($previousLine['lot_id'] ?? false),
                    'uom' => $this->relationDisplayName($previousLine['product_uom_id'] ?? false),
                    'expiration_date' => $this->lotExpirationDate($previousLine['lot_id'] ?? false, $lotExpirations),
                    'quantity' => abs((float) ($previousLine['quantity'] ?? 0)),
                    'weight' => abs((float) ($previousLine['ns_actual_weight'] ?? 0)),
                    'reference' => ($previousLine['reference'] ?? false) !== false ? (string) $previousLine['reference'] : null,
                    'date' => (string) ($previousLine['date'] ?? ''),
                ];
            }
        }

        return ['moves' => $moves, 'locations' => $locationNames, 'lot_expirations' => $lotExpirations];
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  array{moves: array<string, array<int, array{id: int, location_id: int, location: string, destination_id: int, destination: string, source_package: string|null, destination_package: string|null, source_package_id: int|null, destination_package_id: int|null, lot_serial_number: string|null, uom: string|null, expiration_date: string|null, quantity: float, weight: float, reference: string|null, date: string}>>, locations: array<int, array{name: string, usage: string}>, lot_expirations: array<int, string|null>}  $previousMoves
     * @return array<int, array{id: int, location_id: int, location: string, date: string, route: string, destination: string, source_package: string|null, destination_package: string|null, lot_serial_number: string|null, uom: string|null, expiration_date: string|null, quantity: float, weight: float, reference: string|null}>
     */
    private function previousColdStorageSources(array $line, array $previousMoves): array
    {
        $product = $line['product_id'] ?? false;
        $lot = $line['lot_id'] ?? false;
        $destination = $line['location_id'] ?? false;
        if (! is_array($product) || ! isset($product[0]) || ! is_array($lot) || ! isset($lot[0])
            || ! is_array($destination) || ! isset($destination[0])) {
            return [];
        }

        $moves = $previousMoves['moves'] ?? [];
        $locations = $previousMoves['locations'] ?? [];
        $lineDate = (string) ($line['date'] ?? '');
        $lineId = (int) ($line['id'] ?? 0);
        $linePackageId = $this->relationId($line['package_id'] ?? false);
        $lineQuantity = abs((float) ($line['quantity'] ?? 0));
        $trace = function (
            int $targetLocationId,
            string $beforeDate,
            int $beforeId,
            ?int $expectedPackageId,
            float $expectedQuantity,
            array $route,
            int $depth,
        ) use (&$trace, $moves, $locations, $product, $lot): array {
            if ($depth >= 12) {
                return [];
            }

            $key = (int) $product[0].'|'.(int) $lot[0].'|'.$targetLocationId;
            $eligible = array_values(array_filter(
                $moves[$key] ?? [],
                fn (array $candidate): bool => $candidate['date'] < $beforeDate
                    || ($candidate['date'] === $beforeDate && $candidate['id'] < $beforeId),
            ));

            if ($eligible === []) {
                return [];
            }

            $eligible = $this->rankPreviousMoves($eligible, $expectedPackageId, $expectedQuantity);
            $sources = [];

            foreach ($eligible as $candidate) {
                $sourceName = $candidate['location'];
                $nextRoute = [$sourceName, ...$route];
                if (preg_match('/(^|\/)CS(?:\s+\d+)?(\/|$)/i', $sourceName) === 1) {
                    $sources[] = [
                        'id' => $candidate['id'],
                        'location_id' => $candidate['location_id'],
                        'location' => $sourceName,
                        'date' => $candidate['date'],
                        'route' => implode(' → ', $nextRoute),
                        'destination' => $candidate['destination'],
                        'source_package' => $candidate['source_package'],
                        'destination_package' => $candidate['destination_package'],
                        'source_package_id' => $candidate['source_package_id'] ?? null,
                        'destination_package_id' => $candidate['destination_package_id'] ?? null,
                        'lot_serial_number' => $candidate['lot_serial_number'],
                        'uom' => $candidate['uom'],
                        'expiration_date' => $candidate['expiration_date'],
                        'quantity' => $candidate['quantity'],
                        'weight' => $candidate['weight'],
                        'reference' => $candidate['reference'],
                    ];

                    continue;
                }

                if (($locations[$candidate['location_id']]['usage'] ?? '') === 'internal') {
                    $sources = array_merge(
                        $sources,
                        $trace(
                            $candidate['location_id'],
                            $candidate['date'],
                            $candidate['id'],
                            $candidate['source_package_id'] ?? null,
                            $candidate['quantity'],
                            $nextRoute,
                            $depth + 1,
                        ),
                    );
                }
            }

            return $sources;
        };

        $currentLocationName = (string) ($destination[1] ?? '');

        return $trace(
            (int) $destination[0],
            $lineDate,
            $lineId,
            $linePackageId,
            $lineQuantity,
            [$currentLocationName],
            0,
        );
    }

    /**
     * Prefer source moves matching both the package and quantity; fall back to
     * package, then quantity, before using the latest same-lot movement.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array<string, mixed>>
     */
    private function rankPreviousMoves(array $candidates, ?int $packageId, float $quantity): array
    {
        $samePackage = $packageId !== null
            ? array_values(array_filter(
                $candidates,
                fn (array $candidate): bool => ($candidate['destination_package_id'] ?? null) === $packageId,
            ))
            : [];
        $pool = $samePackage !== [] ? $samePackage : $candidates;

        $sameQuantity = array_values(array_filter(
            $pool,
            fn (array $candidate): bool => abs($candidate['quantity'] - $quantity) < 0.000001,
        ));
        if ($sameQuantity !== []) {
            $pool = $sameQuantity;
        }

        usort($pool, fn (array $a, array $b): int => strcmp($b['date'], $a['date']) ?: ($b['id'] <=> $a['id']));
        $latest = $pool[0];

        return array_values(array_filter(
            $pool,
            fn (array $candidate): bool => $candidate['date'] === $latest['date'] && $candidate['id'] === $latest['id'],
        ));
    }

    /**
     * @param  array<string, mixed>  $group
     */
    private function addLocationDetail(array &$group, array $line, bool $inbound, float $quantity, float $weight, ?string $uom, ?string $expirationDate): void
    {
        $location = $line['location_id'] ?? false;
        $locationId = is_array($location) && isset($location[0]) ? (int) $location[0] : null;
        $locationName = is_array($location) && isset($location[1]) ? (string) $location[1] : '-';
        $destination = $line['location_dest_id'] ?? false;
        $key = $locationId !== null ? (string) $locationId : 'unknown';

        if (! isset($group['location_details'][$key])) {
            $group['location_details'][$key] = [
                'location' => $locationName,
                'lot_serial_number' => $this->relationDisplayName($line['lot_id'] ?? false),
                'uom' => $uom,
                'expiration_date' => $expirationDate,
                'destination_location' => is_array($destination) ? (string) ($destination[1] ?? '-') : '-',
                'source_package' => $this->relationDisplayName($line['package_id'] ?? false),
                'destination_package' => $this->relationDisplayName($line['result_package_id'] ?? false),
                'qty_in' => 0.0,
                'qty_out' => 0.0,
                'qty_in_kg' => 0.0,
                'qty_out_kg' => 0.0,
                'tracking' => 'Lokasi pada transaksi',
                'source_date' => null,
                'source_move_id' => null,
                'route' => null,
                'reference' => ($line['reference'] ?? false) !== false ? (string) $line['reference'] : null,
            ];
        }

        $direction = $inbound ? 'in' : 'out';
        $group['location_details'][$key]['qty_'.$direction] += $quantity;
        $group['location_details'][$key]['qty_'.$direction.'_kg'] += $weight;
    }

    private function relationDisplayName(mixed $relation): ?string
    {
        return is_array($relation) && isset($relation[1]) && $relation[1] !== ''
            ? (string) $relation[1]
            : null;
    }

    private function relationId(mixed $relation): ?int
    {
        return is_array($relation) && isset($relation[0]) ? (int) $relation[0] : null;
    }

    /**
     * @param  array<int, string|null>  $lotExpirations
     */
    private function lotExpirationDate(mixed $lot, array $lotExpirations): ?string
    {
        $lotId = is_array($lot) && isset($lot[0]) ? (int) $lot[0] : null;
        $expiration = $lotId !== null ? ($lotExpirations[$lotId] ?? null) : null;

        return is_string($expiration) && $expiration !== '' ? substr($expiration, 0, 10) : null;
    }

    /**
     * @param  array<int, mixed>  $fields
     * @param  array<int, mixed>  $domain
     * @param  array<string, mixed>  $context
     * @return \Generator<int, array<int, array<string, mixed>>>
     */
    private function searchReadPages(
        OdooXmlRpcService $odoo,
        string $model,
        array $fields,
        array $domain,
        array $context = [],
    ): \Generator {
        $offset = 0;
        do {
            $records = $odoo->searchRead(
                $model,
                $fields,
                self::ODOO_READ_PAGE_SIZE,
                $domain,
                $context,
                $offset,
            );
            $count = count($records);
            if ($count === 0) {
                return;
            }

            yield $records;
            $offset += $count;
        } while ($count === self::ODOO_READ_PAGE_SIZE);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, string>
     */
    private function fetchLocationUsages(OdooXmlRpcService $odoo, array $lines): array
    {
        $locationIds = [];

        foreach ($lines as $line) {
            foreach (['location_id', 'location_dest_id'] as $field) {
                $location = $line[$field] ?? false;

                if (is_array($location) && isset($location[0])) {
                    $locationIds[(int) $location[0]] = true;
                }
            }
        }

        if ($locationIds === []) {
            return [];
        }

        $locations = $odoo->searchRead(
            'stock.location',
            ['id', 'usage'],
            null,
            [['id', 'in', array_keys($locationIds)]],
            ['active_test' => false],
        );

        $usages = [];
        foreach ($locations as $location) {
            $usages[(int) $location['id']] = (string) ($location['usage'] ?? '');
        }

        return $usages;
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  array<int, string>  $locationUsages
     */
    private function movementDirection(array $line, array $locationUsages): ?string
    {
        $label = $this->pickingTypeLabel($line['picking_type_id'] ?? false);

        if ($label !== null && $this->isExcludedLabel($label)) {
            return null;
        }

        $source = $line['location_id'] ?? false;
        $destination = $line['location_dest_id'] ?? false;
        $sourceUsage = is_array($source) ? ($locationUsages[(int) ($source[0] ?? 0)] ?? null) : null;
        $destinationUsage = is_array($destination) ? ($locationUsages[(int) ($destination[0] ?? 0)] ?? null) : null;

        if ($sourceUsage !== null && $destinationUsage !== null) {
            if ($sourceUsage !== 'internal' && $destinationUsage === 'internal') {
                return 'in';
            }

            if ($sourceUsage === 'internal' && $destinationUsage !== 'internal') {
                return 'out';
            }

            return null;
        }

        if ($label !== null && $this->isOutboundLabel($label)) {
            return 'out';
        }

        if ($label !== null && $this->isInboundLabel($label)) {
            return 'in';
        }

        return null;
    }

    /**
     * @param  array<int, int>  $pickingIds
     * @return array<int, array{origin: string|null, plate: string|null}>
     */
    private function fetchPickingInfos(OdooXmlRpcService $odoo, array $pickingIds): array
    {
        if ($pickingIds === []) {
            return [];
        }

        $pickings = $odoo->searchRead(
            'stock.picking',
            ['id', 'origin', 'x_studio_no_kendaraan'],
            null,
            [['id', 'in', $pickingIds]],
        );

        $map = [];

        foreach ($pickings as $picking) {
            $origin = $picking['origin'] ?? false;
            $plate = $picking['x_studio_no_kendaraan'] ?? false;

            $map[(int) $picking['id']] = [
                'origin' => ($origin !== false && $origin !== null && $origin !== '')
                    ? (string) $origin
                    : null,
                'plate' => ($plate !== false && $plate !== null && $plate !== '')
                    ? (string) $plate
                    : null,
            ];
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     * @return array<int, array<string, mixed>>
     */
    private function sortGroups(array $groups): array
    {
        usort($groups, function ($a, $b) {
            return $this->compareNullable((string) $a['date'], (string) $b['date'])
                ?: $this->compareNullable($a['trans'], $b['trans']);
        });

        return $groups;
    }

    private function compareNullable(?string $a, ?string $b): int
    {
        if ($a === $b) {
            return 0;
        }

        if ($a === null) {
            return 1;
        }

        if ($b === null) {
            return -1;
        }

        return strcmp($a, $b);
    }

    /**
     * @param  mixed  $pickingType  Hasil many2one Odoo: [id, name] atau false.
     */
    private function pickingTypeLabel($pickingType): ?string
    {
        if (! is_array($pickingType) || ! isset($pickingType[1])) {
            return null;
        }

        $name = trim((string) $pickingType[1]);
        $colon = strrpos($name, ':');

        if ($colon !== false) {
            $name = trim(substr($name, $colon + 1));
        }

        return strtoupper($name);
    }

    private function hasDisplayableOperationType(?string $label): bool
    {
        return $label !== null
            && trim($label) !== ''
            && trim($label) !== '-';
    }

    private function isInboundLabel(string $label): bool
    {
        return $this->containsAnyPattern($label, self::IN_PATTERNS);
    }

    private function isOutboundLabel(string $label): bool
    {
        return $this->containsAnyPattern($label, self::OUT_PATTERNS);
    }

    private function isRegularInOutLabel(?string $label): bool
    {
        if ($label === null || $label === '' || $this->containsAnyPattern($label, self::DISPLAY_EXCLUDE_PATTERNS)) {
            return false;
        }

        return $this->containsAnyPattern($label, ['RECEIPTS', 'DELIVERY ORDERS']);
    }

    private function containsAnyPattern(string $label, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (str_contains($label, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function isExcludedLabel(string $label): bool
    {
        foreach (self::EXCLUDE_PATTERNS as $pattern) {
            if (str_contains($label, $pattern)) {
                return true;
            }
        }

        return false;
    }
}

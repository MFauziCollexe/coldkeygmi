<?php

namespace App\Services\CrossOdoo;

use App\Services\OdooXmlRpcService;
use Carbon\CarbonImmutable;
use RuntimeException;

class ColdStorageLocationExportService
{
    private const STORAGE_CATEGORIES = [
        'Damage',
        'Dummy',
        'In-Transit',
        'Pickslot',
        'Quarantine',
        'Receipt',
        'Reserve',
        'Return',
        'Spill',
        'Storage',
    ];

    public function __construct(private OdooXmlRpcService $odoo) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchRows(?string $historicalDate = null): array
    {
        [$locationsById, $quants, $optionalListFields, $productWeights] = $this->fetchCurrentQuantRecords(
            $historicalDate !== null,
        );

        if ($historicalDate === null) {
            return $this->buildRows($quants, $locationsById, $optionalListFields);
        }

        return $this->buildHistoricalRows(
            $historicalDate,
            $quants,
            $locationsById,
            $optionalListFields,
            $productWeights,
        );
    }

    /**
     * @return array{0: array<int, array{name: string, storageCategory: string}>, 1: array<int, array<string, mixed>>, 2: array<string, string>, 3: array<int, float>}
     */
    private function fetchCurrentQuantRecords(bool $fetchProductWeights = false): array
    {
        $categories = $this->odoo->searchRead(
            'stock.storage.category',
            ['id', 'name'],
            null,
            [['name', 'in', self::STORAGE_CATEGORIES]],
            ['lang' => 'en_US'],
        );
        $categoryIds = [];
        $categoryNames = [];

        foreach ($categories as $category) {
            $categoryId = (int) ($category['id'] ?? 0);
            $categoryName = (string) ($category['name'] ?? '');
            if ($categoryId > 0 && in_array($categoryName, self::STORAGE_CATEGORIES, true)) {
                $categoryIds[] = $categoryId;
                $categoryNames[$categoryId] = $categoryName;
            }
        }

        $missingCategories = array_values(array_diff(self::STORAGE_CATEGORIES, $categoryNames));
        if ($missingCategories !== []) {
            throw new RuntimeException('Storage Category tidak ditemukan di Odoo: '.implode(', ', $missingCategories));
        }

        $locations = $this->odoo->searchRead(
            'stock.location',
            ['id', 'name', 'complete_name', 'storage_category_id'],
            null,
            [['storage_category_id', 'in', $categoryIds]],
            ['lang' => 'en_US'],
        );
        $locationsById = [];
        foreach ($locations as $location) {
            $locationId = (int) ($location['id'] ?? 0);
            $category = $location['storage_category_id'] ?? false;
            if ($locationId > 0 && is_array($category) && isset($category[0])) {
                $locationsById[$locationId] = [
                    'name' => (string) ($location['complete_name'] ?? $location['name'] ?? ''),
                    'storageCategory' => $categoryNames[(int) $category[0]] ?? (string) ($category[1] ?? ''),
                ];
            }
        }

        if ($locationsById === []) {
            return [$locationsById, [], [], []];
        }

        $quantFieldsMetadata = $this->odoo->executeKw(
            'stock.quant',
            'fields_get',
            [],
            ['attributes' => ['string', 'type']],
        );
        $optionalListFields = [];
        foreach (is_array($quantFieldsMetadata) ? $quantFieldsMetadata : [] as $fieldName => $metadata) {
            $label = strtolower((string) ($metadata['string'] ?? ''));
            if ($label === 'reference') {
                $optionalListFields['Reference'] = (string) $fieldName;
            } elseif ($label === 'source document') {
                $optionalListFields['Source Document'] = (string) $fieldName;
            }
        }

        $quantFields = [
            'create_date',
            'location_id',
            'product_id',
            'package_id',
            'lot_id',
            'quantity',
            'reserved_quantity',
            'product_uom_id',
            'owner_id',
            'ns_plate_number',
            'ns_weight',
            ...array_values($optionalListFields),
        ];
        $quants = $this->odoo->searchRead(
            'stock.quant',
            $quantFields,
            null,
            [
                ['location_id', 'in', array_keys($locationsById)],
                ['quantity', '>', 0],
            ],
            ['lang' => 'en_US'],
        );

        $productWeights = [];
        if ($fetchProductWeights) {
            $productIds = [];
            foreach ($quants as $quant) {
                $productId = $this->relationId($quant['product_id'] ?? false);
                if ($productId > 0) {
                    $productIds[$productId] = $productId;
                }
            }
            if ($productIds !== []) {
                $productRows = $this->odoo->searchRead(
                    'product.product',
                    ['id', 'weight'],
                    null,
                    [['id', 'in', array_values($productIds)]],
                    ['lang' => 'en_US'],
                );
                foreach ($productRows as $product) {
                    $productId = (int) ($product['id'] ?? 0);
                    if ($productId > 0) {
                        $productWeights[$productId] = (float) ($product['weight'] ?? 0);
                    }
                }
            }
        }

        return [$locationsById, $quants, $optionalListFields, $productWeights];
    }

    /**
     * @param  array<int, array<string, mixed>>  $quants
     * @param  array<int, array{name: string, storageCategory: string}>  $locationsById
     * @param  array<string, string>  $optionalListFields
     * @param  array<int, float>  $productWeights
     * @return array<int, array<string, mixed>>
     */
    private function buildRows(array $quants, array $locationsById, array $optionalListFields): array
    {
        $rows = [];
        foreach ($quants as $quant) {
            $location = $quant['location_id'] ?? false;
            $locationId = is_array($location) && isset($location[0]) ? (int) $location[0] : 0;
            $locationData = $locationsById[$locationId] ?? null;
            if ($locationData === null) {
                continue;
            }

            $rows[] = [
                'Location' => $locationData['name'],
                'Product' => $this->relationName($quant['product_id'] ?? false),
                'Package' => $this->relationName($quant['package_id'] ?? false),
                'Lot/Serial Number' => $this->relationName($quant['lot_id'] ?? false),
                'Owner' => $this->relationName($quant['owner_id'] ?? false),
                'Plate Number' => $this->displayValue($quant['ns_plate_number'] ?? false),
                'Reference' => $this->displayValue($quant[$optionalListFields['Reference'] ?? ''] ?? false),
                'Source Document' => $this->displayValue($quant[$optionalListFields['Source Document'] ?? ''] ?? false),
                'On Hand Quantity' => (float) ($quant['quantity'] ?? 0),
                'Reserved Quantity' => (float) ($quant['reserved_quantity'] ?? 0),
                'Available Quantity' => (float) ($quant['quantity'] ?? 0) - (float) ($quant['reserved_quantity'] ?? 0),
                'Qty Kilogram' => (float) ($quant['ns_weight'] ?? 0),
                'Unit' => $this->relationName($quant['product_uom_id'] ?? false),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $currentQuants
     * @param  array<int, array{name: string, storageCategory: string}>  $locationsById
     * @param  array<string, string>  $optionalListFields
     * @return array<int, array<string, mixed>>
     */
    private function buildHistoricalRows(
        string $historicalDate,
        array $currentQuants,
        array $locationsById,
        array $optionalListFields,
        array $productWeights,
    ): array
    {
        $cutoffUtc = CarbonImmutable::parse($historicalDate.' 00:00:00', 'Asia/Jakarta')
            ->addDay()
            ->utc()
            ->format('Y-m-d H:i:s');
        $currentQuants = array_values(array_filter(
            $currentQuants,
            static function (array $quant) use ($cutoffUtc): bool {
                $createDate = (string) ($quant['create_date'] ?? '');
                if ($createDate === '') {
                    return true;
                }

                return $createDate <= $cutoffUtc;
            },
        ));
        $currentRows = $this->buildRows($currentQuants, $locationsById, $optionalListFields);
        $currentRowByKey = [];
        $currentQuantityByKey = [];
        $currentWeightByKey = [];
        $unitWeightByKey = [];
        $currentKeysByBaseKey = [];
        foreach ($currentQuants as $index => $quant) {
            $key = $this->quantKey($quant);
            if ($key !== null) {
                $currentRowByKey[$key] = $currentRows[$index] ?? null;
                $quantity = (float) ($quant['quantity'] ?? 0);
                $weight = (float) ($quant['ns_weight'] ?? 0);
                $productId = $this->relationId($quant['product_id'] ?? false);
                $currentQuantityByKey[$key] = $quantity;
                $currentWeightByKey[$key] = $weight;
                $unitWeightByKey[$key] = $quantity > 0 && $weight > 0
                    ? $weight / $quantity
                    : ($productWeights[$productId] ?? 0.0);
                $baseKey = $this->quantBaseKey($quant);
                if ($baseKey !== null) {
                    $currentKeysByBaseKey[$baseKey][$key] = true;
                }
            }
        }

        $moveFieldsMetadata = $this->odoo->executeKw(
            'stock.move.line',
            'fields_get',
            [],
            ['attributes' => ['string', 'type']],
        );
        $quantityField = isset($moveFieldsMetadata['quantity']) ? 'quantity'
            : (isset($moveFieldsMetadata['qty_done']) ? 'qty_done' : null);
        if ($quantityField === null) {
            throw new RuntimeException('Field quantity/qty_done tidak ditemukan pada stock.move.line.');
        }
        $hasState = isset($moveFieldsMetadata['state']);
        $moveFields = [
            'date',
            'location_id',
            'location_dest_id',
            'product_id',
            'lot_id',
            'package_id',
            'result_package_id',
            'owner_id',
            'product_uom_id',
            'reference',
            'origin',
            $quantityField,
        ];
        if ($hasState) {
            $moveFields[] = 'state';
        }
        $domain = [['date', '>', $cutoffUtc]];
        if ($hasState) {
            $domain[] = ['state', '=', 'done'];
        }
        $moveLines = $this->odoo->searchRead(
            'stock.move.line',
            $moveFields,
            null,
            $domain,
            ['lang' => 'en_US'],
        );

        $historicalQuantityByKey = $currentQuantityByKey;
        $metadataByKey = [];
        foreach ($moveLines as $moveLine) {
            $qty = (float) ($moveLine[$quantityField] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $sourceKey = $this->moveKey($moveLine, false, $currentKeysByBaseKey);
            $destinationKey = $this->moveKey($moveLine, true, $currentKeysByBaseKey);
            if ($sourceKey !== null) {
                $historicalQuantityByKey[$sourceKey] = ($historicalQuantityByKey[$sourceKey] ?? 0) + $qty;
                $metadataByKey[$sourceKey] ??= $this->moveMetadata($moveLine, false, $locationsById);
                $unitWeightByKey[$sourceKey] ??= $productWeights[$this->relationId($moveLine['product_id'] ?? false)] ?? 0.0;
            }
            if ($destinationKey !== null && $destinationKey !== $sourceKey) {
                $historicalQuantityByKey[$destinationKey] = ($historicalQuantityByKey[$destinationKey] ?? 0) - $qty;
                $metadataByKey[$destinationKey] ??= $this->moveMetadata($moveLine, true, $locationsById);
                $unitWeightByKey[$destinationKey] ??= $productWeights[$this->relationId($moveLine['product_id'] ?? false)] ?? 0.0;
            }
        }

        $rows = [];
        foreach ($historicalQuantityByKey as $key => $quantity) {
            if ($quantity <= 0) {
                continue;
            }
            $currentRow = $currentRowByKey[$key] ?? null;
            $metadata = $currentRow !== null ? null : ($metadataByKey[$key] ?? null);
            if ($currentRow === null && $metadata === null) {
                continue;
            }
            $rows[] = [
                'Location' => $currentRow['Location'] ?? ($metadata['Location'] ?? ''),
                'Product' => $currentRow['Product'] ?? ($metadata['Product'] ?? ''),
                'Package' => $currentRow['Package'] ?? ($metadata['Package'] ?? ''),
                'Lot/Serial Number' => $currentRow['Lot/Serial Number'] ?? ($metadata['Lot/Serial Number'] ?? ''),
                'Owner' => $currentRow['Owner'] ?? ($metadata['Owner'] ?? ''),
                'Plate Number' => '',
                'Reference' => $currentRow['Reference'] ?? ($metadata['Reference'] ?? ''),
                'Source Document' => $currentRow['Source Document'] ?? ($metadata['Source Document'] ?? ''),
                'On Hand Quantity' => $quantity,
                'Reserved Quantity' => 0.0,
                'Available Quantity' => $quantity,
                'Qty Kilogram' => $quantity * ($unitWeightByKey[$key] ?? 0.0),
                'Unit' => $currentRow['Unit'] ?? ($metadata['Unit'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $quant
     */
    private function quantKey(array $quant): ?string
    {
        return $this->key(
            $this->relationId($quant['location_id'] ?? false),
            $this->relationId($quant['product_id'] ?? false),
            $this->relationId($quant['package_id'] ?? false),
            $this->relationId($quant['lot_id'] ?? false),
            $this->relationId($quant['owner_id'] ?? false),
        );
    }

    /**
     * @param  array<string, mixed>  $quant
     */
    private function quantBaseKey(array $quant): ?string
    {
        return $this->key(
            $this->relationId($quant['location_id'] ?? false),
            $this->relationId($quant['product_id'] ?? false),
            $this->relationId($quant['package_id'] ?? false),
            $this->relationId($quant['lot_id'] ?? false),
            0,
        );
    }

    /**
     * @param  array<string, mixed>  $moveLine
     * @return string|null
     */
    private function moveKey(
        array $moveLine,
        bool $destination,
        array $currentKeysByBaseKey,
    ): ?string
    {
        $location = $destination ? ($moveLine['location_dest_id'] ?? false) : ($moveLine['location_id'] ?? false);
        $package = $destination
            ? $this->destinationPackage($moveLine)
            : ($moveLine['package_id'] ?? false);

        $ownerId = $this->relationId($moveLine['owner_id'] ?? false);
        $baseKey = $this->key(
            $this->relationId($location),
            $this->relationId($moveLine['product_id'] ?? false),
            $this->relationId($package),
            $this->relationId($moveLine['lot_id'] ?? false),
            0,
        );
        if ($ownerId === 0 && $baseKey !== null) {
            $ownerKeys = array_keys($currentKeysByBaseKey[$baseKey] ?? []);
            if (count($ownerKeys) === 1) {
                return $ownerKeys[0];
            }
        }

        return $this->key(
            $this->relationId($location),
            $this->relationId($moveLine['product_id'] ?? false),
            $this->relationId($package),
            $this->relationId($moveLine['lot_id'] ?? false),
            $ownerId,
        );
    }

    private function key(int $locationId, int $productId, int $packageId, int $lotId, int $ownerId): ?string
    {
        if ($locationId <= 0 || $productId <= 0) {
            return null;
        }

        return implode('|', [$locationId, $productId, $packageId, $lotId, $ownerId]);
    }

    /**
     * @param  array<string, mixed>  $moveLine
     * @param  array<int, array{name: string, storageCategory: string}>  $locationsById
     * @return array<string, string>
     */
    private function moveMetadata(array $moveLine, bool $destination, array $locationsById): array
    {
        $location = $destination ? ($moveLine['location_dest_id'] ?? false) : ($moveLine['location_id'] ?? false);
        $package = $destination
            ? $this->destinationPackage($moveLine)
            : ($moveLine['package_id'] ?? false);
        $locationId = $this->relationId($location);

        return [
            'Location' => $locationsById[$locationId]['name'] ?? '',
            'Product' => $this->relationName($moveLine['product_id'] ?? false),
            'Package' => $this->relationName($package),
            'Lot/Serial Number' => $this->relationName($moveLine['lot_id'] ?? false),
            'Owner' => $this->relationName($moveLine['owner_id'] ?? false),
            'Reference' => $this->displayValue($moveLine['reference'] ?? false),
            'Source Document' => $this->displayValue($moveLine['origin'] ?? false),
            'Unit' => $this->relationName($moveLine['product_uom_id'] ?? false),
        ];
    }

    private function relationId(mixed $value): int
    {
        return is_array($value) && isset($value[0]) ? (int) $value[0] : 0;
    }

    /**
     * @param  array<string, mixed>  $moveLine
     */
    private function destinationPackage(array $moveLine): mixed
    {
        $resultPackage = $moveLine['result_package_id'] ?? false;
        if (is_array($resultPackage) && isset($resultPackage[0])) {
            return $resultPackage;
        }

        return $moveLine['package_id'] ?? false;
    }

    private function relationName(mixed $value): string
    {
        return is_array($value) && isset($value[1]) ? (string) $value[1] : '';
    }

    private function displayValue(mixed $value): string
    {
        if (is_array($value)) {
            return $this->relationName($value);
        }

        return is_scalar($value) && $value !== false ? (string) $value : '';
    }
}

<?php

namespace App\Http\Controllers\CrossOdoo;

use App\Http\Controllers\Controller;
use App\Models\ExternalWarehouseIntegrationRequest;
use App\Services\OdooXmlRpcService;
use App\Services\ExternalWarehouseSecurityVerifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ExternalWarehouseIntegrationController extends Controller
{
    public function receiveWarehouseInstruction(
        Request $request,
        ExternalWarehouseSecurityVerifier $security,
    ): JsonResponse
    {
        $securityError = $security->verify($request);
        if ($securityError !== null) {
            $this->storeInboundRequest($request, '4.1', $request->all(), 'UNAUTHORIZED', $securityError, $security);

            return $securityError;
        }

        $requestIdError = $this->requireRequestId($request, '4.1', $security);
        if ($requestIdError !== null) {
            return $requestIdError;
        }

        $idempotencyResponse = $this->idempotencyResponse($request, $security);
        if ($idempotencyResponse !== null) {
            return $idempotencyResponse;
        }

        $validator = Validator::make($request->all(), [
            'document_no' => ['required', 'string', 'max:100'],
            'delivery_date' => ['required', 'date'],
            'seal_no' => ['nullable', 'string', 'max:50'],
            'total_qty_pack' => ['required', 'integer', 'min:0'],
            'total_weight_kg' => ['required', 'numeric', 'min:0'],
            'transporter' => ['nullable', 'string', 'max:100'],
            'truck_no' => ['required', 'string', 'max:50'],
            'warehouse' => ['required', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barcode' => ['required', 'string', 'max:50'],
            'items.*.batch_no' => ['nullable', 'string', 'max:50'],
            'items.*.expiry_date' => ['required', 'date_format:Y-m-d'],
            'items.*.item_description' => ['required', 'string', 'max:255'],
            'items.*.prod_date' => ['required', 'date_format:Y-m-d'],
            'items.*.qty_pack' => ['required', 'integer', 'min:0'],
            'items.*.sku' => ['required', 'string', 'max:100'],
            'items.*.weight_kg' => ['required', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            $response = $this->integrationError(
                'INVALID_PAYLOAD',
                'Warehouse instruction payload is invalid.',
                $validator->errors()->first(),
            );
            $raceResponse = $this->storeInboundRequest(
                $request,
                '4.1',
                $request->all(),
                'INVALID',
                $response,
                $security,
            );
            if ($raceResponse !== null) {
                return $raceResponse;
            }

            return $response;
        }

        $payload = $validator->validated();

        $response = $this->integrationSuccess(
            'Warehouse instruction staged successfully.',
            [
                'document_no' => $payload['document_no'],
                'total_items' => count($payload['items']),
                'total_qty_pack' => $payload['total_qty_pack'],
                'total_weight_kg' => $payload['total_weight_kg'],
                'status' => 'RECEIVED',
            ],
        );
        $raceResponse = $this->storeInboundRequest(
            $request,
            '4.1',
            $request->all(),
            'VALID',
            $response,
            $security,
        );
        if ($raceResponse !== null) {
            return $raceResponse;
        }

        return $response;
    }

    public function receiveCustomerInstruction(
        Request $request,
        ExternalWarehouseSecurityVerifier $security,
    ): JsonResponse
    {
        $securityError = $security->verify($request);
        if ($securityError !== null) {
            $this->storeInboundRequest($request, '4.3', $request->all(), 'UNAUTHORIZED', $securityError, $security);

            return $securityError;
        }

        $requestIdError = $this->requireRequestId($request, '4.3', $security);
        if ($requestIdError !== null) {
            return $requestIdError;
        }

        $idempotencyResponse = $this->idempotencyResponse($request, $security);
        if ($idempotencyResponse !== null) {
            return $idempotencyResponse;
        }

        $validator = Validator::make($request->all(), [
            'CUST_CODE' => ['required', 'string', 'max:4'],
            'WHS_CODE' => ['required', 'string', 'max:3'],
            'DOC_NO' => ['required', 'string', 'max:20'],
            'DOC_DATE' => ['required', 'date_format:Y-m-d'],
            'REQUIRED_DATE' => ['nullable', 'date_format:Y-m-d'],
            'STORE_ORDER_NO' => ['nullable', 'string', 'max:20'],
            'STORE_CODE' => ['required', 'string', 'max:10'],
            'ADDRESS_1' => ['nullable', 'string', 'max:50'],
            'ADDRESS_2' => ['nullable', 'string', 'max:50'],
            'DESCRIPTION' => ['nullable', 'string', 'max:20'],
            'STORE_NAME' => ['nullable', 'string', 'max:35'],
            'DETAIL' => ['required', 'array', 'min:1'],
            'DETAIL.*.PRODUCT_CODE' => ['required', 'string', 'max:16'],
            'DETAIL.*.PRODUCT_NAME' => ['nullable', 'string', 'max:50'],
            'DETAIL.*.SO_QTY' => ['required', 'numeric', 'min:0'],
            'DETAIL.*.SO_KG' => ['required', 'numeric', 'min:0'],
            'DETAIL.*.QTY_UNIT' => ['nullable', 'string', 'max:10'],
            'DETAIL.*.BATCH' => ['nullable', 'string', 'max:20'],
        ]);

        if ($validator->fails()) {
            $response = $this->integrationError(
                'INVALID_PAYLOAD',
                'Customer instruction payload is invalid.',
                $validator->errors()->first(),
            );
            $raceResponse = $this->storeInboundRequest(
                $request,
                '4.3',
                $request->all(),
                'INVALID',
                $response,
                $security,
            );
            if ($raceResponse !== null) {
                return $raceResponse;
            }

            return $response;
        }

        $payload = $validator->validated();

        $response = $this->integrationSuccess(
            'Customer instruction staged successfully.',
            [
                'doc_no' => $payload['DOC_NO'],
                'total_items' => count($payload['DETAIL']),
                'status' => 'RECEIVED',
            ],
        );
        $raceResponse = $this->storeInboundRequest(
            $request,
            '4.3',
            $request->all(),
            'VALID',
            $response,
            $security,
        );
        if ($raceResponse !== null) {
            return $raceResponse;
        }

        return $response;
    }

    public function index(): Response
    {
        return Inertia::render('GMISL/CrossOdoo/ExternalWarehouseIntegration/Index', [
            'requests' => $this->recentInboundRequests(),
        ]);
    }

    public function requestLogs(): JsonResponse
    {
        return response()->json([
            'requests' => $this->recentInboundRequests(),
        ]);
    }

    public function connectStaging(): JsonResponse
    {
        $url = (string) config('services.odoo.url_staging');
        $db = (string) config('services.odoo.db_staging');

        if ($url === '' || $db === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ODOO_URL_STAGGING / ODOO_DB_STAGGING belum diisi di .env.',
            ], 422);
        }

        try {
            $odoo = new OdooXmlRpcService(url: $url, db: $db);

            return response()->json([
                'ok' => true,
                'message' => "Berhasil konek ke Odoo staging (DB: {$db}, UID: {$odoo->uid()}).",
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal konek ke Odoo staging: '.$e->getMessage(),
            ], 500);
        }
    }

    public function createGr(): JsonResponse
    {
        $url = (string) config('services.odoo.url_staging');
        $db = (string) config('services.odoo.db_staging');

        if ($url === '' || $db === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ODOO_URL_STAGGING / ODOO_DB_STAGGING belum diisi di .env.',
            ], 422);
        }

        try {
            $odoo = new OdooXmlRpcService(url: $url, db: $db);

            $types = $odoo->searchRead('stock.picking.type', ['id', 'default_location_src_id', 'default_location_dest_id'], 1, [['code', '=', 'incoming'], ['sequence_code', '=', 'GR']]);
            $pickingType = $types[0] ?? null;
            $pickingTypeId = (int) ($pickingType['id'] ?? 0);
            if ($pickingTypeId <= 0) {
                return response()->json(['ok' => false, 'message' => 'Picking type Receipt (GR) tidak ditemukan di Odoo staging.'], 422);
            }
            $srcLocationId = is_array($pickingType['default_location_src_id'] ?? null) ? (int) $pickingType['default_location_src_id'][0] : 4;
            $destLocationId = is_array($pickingType['default_location_dest_id'] ?? null) ? (int) $pickingType['default_location_dest_id'][0] : 9;

            $partners = $odoo->searchRead('res.partner', ['id', 'name'], 1, [['id', '=', 560], ['name', '=', 'PT MASUYA GRAHA TRIKENCANA (MLG)']]);
            $partnerId = (int) ($partners[0]['id'] ?? 0);
            if ($partnerId <= 0) {
                $partners = $odoo->searchRead('res.partner', ['id'], 1, [['name', '=', 'PT MASUYA GRAHA TRIKENCANA (MLG)']]);
                $partnerId = (int) ($partners[0]['id'] ?? 0);
            }
            if ($partnerId <= 0) {
                return response()->json(['ok' => false, 'message' => 'Customer PT MASUYA GRAHA TRIKENCANA (MLG) tidak ditemukan di Odoo staging.'], 422);
            }

            $products = $odoo->searchRead('product.product', ['id', 'name', 'default_code', 'uom_id'], null, [['default_code', 'in', ['F0576M - MLG', 'F0577M - MLG']]]);
            $byCode = [];
            foreach ($products as $p) {
                $byCode[(string) ($p['default_code'] ?? '')] = $p;
            }
            $pOriginal = $byCode['F0576M - MLG'] ?? null;
            $pSalted = $byCode['F0577M - MLG'] ?? null;
            if (! $pOriginal || ! $pSalted) {
                return response()->json(['ok' => false, 'message' => 'Produk HYGREEN EDAMAME (MLG) tidak ditemukan di Odoo staging.'], 422);
            }

            $lines = [
                ['product' => $pOriginal, 'demand' => 17.0, 'qty' => 17.0, 'actualKg' => 183.26, 'packageName' => 'MASUYA PACKAGE - 330'],
                ['product' => $pSalted, 'demand' => 11.0, 'qty' => 11.0, 'actualKg' => 118.58, 'packageName' => 'MASUYA PACKAGE - 332'],
            ];

            $pickingId = $odoo->executeKw('stock.picking', 'create', [[
                'picking_type_id' => $pickingTypeId,
                'partner_id' => $partnerId,
                'owner_id' => $partnerId,
                'origin' => 'MG01 IN 22122026 MALANG - '.now()->format('YmdHis'),
                'scheduled_date' => '2026-12-22 10:21:12',
                'x_studio_no_kendaraan' => 'L 8416 VI',
                'move_type' => 'direct',
                'location_id' => $srcLocationId,
                'location_dest_id' => $destLocationId,
            ]]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $uomId = is_array($product['uom_id'] ?? null) ? (int) $product['uom_id'][0] : 46;
                $productId = (int) $product['id'];
                $productName = (string) ($product['name'] ?? '');
                $desc = preg_replace('/^\[[^\]]+\]\s*/', '', $productName) ?: $productName;

                $moveId = $odoo->executeKw('stock.move', 'create', [[
                    'name' => $productName,
                    'product_id' => $productId,
                    'product_uom' => $uomId,
                    'product_uom_qty' => $line['demand'],
                    'description_picking' => $desc,
                    'picking_id' => (int) $pickingId,
                    'picking_type_id' => $pickingTypeId,
                    'location_id' => $srcLocationId,
                    'location_dest_id' => $destLocationId,
                ]]);

                $package = $odoo->searchRead('stock.quant.package', ['id'], 1, [['name', '=', $line['packageName']]]);
                $packageId = (int) ($package[0]['id'] ?? 0);

                $moveLineVals = [
                    'picking_id' => (int) $pickingId,
                    'move_id' => (int) $moveId,
                    'product_id' => $productId,
                    'product_uom_id' => $uomId,
                    'location_id' => $srcLocationId,
                    'location_dest_id' => $destLocationId,
                    'quantity' => $line['qty'],
                    'qty_done' => $line['qty'],
                    'ns_actual_weight' => $line['actualKg'],
                    'ns_quantity_in_out' => $line['qty'],
                    'x_studio_total_in_sack' => 0,
                    'owner_id' => $partnerId,
                    'expiration_date' => '2026-12-22 10:21:12',
                ];
                if ($packageId > 0) {
                    $moveLineVals['result_package_id'] = $packageId;
                }

                $odoo->executeKw('stock.move.line', 'create', [[$moveLineVals]]);
            }

            $odoo->executeKw('stock.picking', 'action_confirm', [[(int) $pickingId]]);

            $record = $odoo->searchRead('stock.picking', ['id', 'name', 'state'], 1, [['id', '=', (int) $pickingId]]);
            $name = (string) ($record[0]['name'] ?? ('#'.$pickingId));
            $state = (string) ($record[0]['state'] ?? '');

            return response()->json([
                'ok' => true,
                'message' => "GR berhasil dibuat di Odoo staging: {$name} (ID: {$pickingId}, state: {$state}).",
                'id' => (int) $pickingId,
                'name' => $name,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal membuat GR di Odoo staging: '.$e->getMessage(),
            ], 500);
        }
    }

    private function integrationSuccess(string $message, array $data): JsonResponse
    {
        return response()->json([
            'status' => 'SUCCESS',
            'code' => 201,
            'error_code' => '',
            'message' => $message,
            'data' => $data,
            'timestamp' => now()->timezone('Asia/Jakarta')->toIso8601String(),
        ], 201);
    }

    private function integrationError(string $errorCode, string $message, string $detail): JsonResponse
    {
        return response()->json([
            'status' => 'ERROR',
            'code' => 400,
            'error_code' => $errorCode,
            'message' => "{$message} {$detail}",
            'timestamp' => now()->timezone('Asia/Jakarta')->toIso8601String(),
        ], 400);
    }

    private function requireRequestId(
        Request $request,
        string $contractType,
        ExternalWarehouseSecurityVerifier $security,
    ): ?JsonResponse {
        if (trim((string) $request->header('X-Request-ID')) !== '') {
            return null;
        }

        $response = $this->integrationError(
            'INVALID_REQUEST_ID',
            'X-Request-ID is required for idempotency.',
            '',
        );
        $this->storeInboundRequest($request, $contractType, $request->all(), 'INVALID', $response, $security);

        return $response;
    }

    private function idempotencyResponse(
        Request $request,
        ExternalWarehouseSecurityVerifier $security,
    ): ?JsonResponse {
        $requestId = trim((string) $request->header('X-Request-ID'));
        $existing = ExternalWarehouseIntegrationRequest::query()
            ->where('request_id', $requestId)
            ->first();

        if ($existing === null) {
            return null;
        }

        if (! $this->payloadsMatch($request->all(), $existing->payload, $security)) {
            return $this->integrationConflict(
                'REQUEST_ID_CONFLICT',
                'X-Request-ID was already used with a different payload.',
            );
        }

        return response()->json($existing->response_payload, $existing->http_status);
    }

    private function integrationConflict(string $errorCode, string $message): JsonResponse
    {
        return response()->json([
            'status' => 'ERROR',
            'code' => 409,
            'error_code' => $errorCode,
            'message' => $message,
            'timestamp' => now()->timezone('Asia/Jakarta')->toIso8601String(),
        ], 409);
    }

    private function storeInboundRequest(
        Request $request,
        string $contractType,
        array $payload,
        string $validationStatus,
        JsonResponse $response,
        ExternalWarehouseSecurityVerifier $security,
    ): ?JsonResponse {
        $responsePayload = json_decode($response->getContent(), true);
        if (! is_array($responsePayload)) {
            $responsePayload = [];
        }

        $attributes = [
            'contract_type' => $contractType,
            'request_id' => trim((string) $request->header('X-Request-ID')) ?: null,
            'document_number' => $contractType === '4.1'
                ? ($payload['document_no'] ?? null)
                : ($payload['DOC_NO'] ?? null),
            'validation_status' => $validationStatus,
            'http_status' => $response->getStatusCode(),
            'error_code' => $responsePayload['error_code'] ?? null,
            'error_message' => $responsePayload['message'] ?? null,
            'payload' => $payload,
            'response_payload' => $responsePayload,
            'received_at' => now(),
        ];

        try {
            ExternalWarehouseIntegrationRequest::create($attributes);

            return null;
        } catch (QueryException $exception) {
            $existing = ExternalWarehouseIntegrationRequest::query()
                ->where('request_id', $attributes['request_id'])
                ->first();

            if ($existing === null) {
                throw $exception;
            }

            if (! $this->payloadsMatch($payload, $existing->payload, $security)) {
                return $this->integrationConflict(
                    'REQUEST_ID_CONFLICT',
                    'X-Request-ID was already used with a different payload.',
                );
            }

            return response()->json($existing->response_payload, $existing->http_status);
        }
    }

    private function payloadsMatch(
        array $incomingPayload,
        array $storedPayload,
        ExternalWarehouseSecurityVerifier $security,
    ): bool {
        return $security->canonicalJson($incomingPayload)
            === $security->canonicalJson($storedPayload);
    }

    private function recentInboundRequests(): array
    {
        return ExternalWarehouseIntegrationRequest::query()
            ->latest('received_at')
            ->limit(100)
            ->get()
            ->map(fn (ExternalWarehouseIntegrationRequest $request): array => [
                'id' => $request->id,
                'contract_type' => $request->contract_type,
                'request_id' => $request->request_id,
                'document_number' => $request->document_number,
                'validation_status' => $request->validation_status,
                'http_status' => $request->http_status,
                'error_code' => $request->error_code,
                'error_message' => $request->error_message,
                'payload' => $request->payload,
                'response_payload' => $request->response_payload,
                'received_at' => $request->received_at?->toIso8601String(),
            ])
            ->all();
    }
}
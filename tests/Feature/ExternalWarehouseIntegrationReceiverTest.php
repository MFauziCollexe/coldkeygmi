<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExternalWarehouseIntegrationReceiverTest extends TestCase
{
    private string $publicKey;
    private string $secretKey;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('external_warehouse_integration_requests');
        Schema::create('external_warehouse_integration_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('contract_type', 10);
            $table->string('request_id')->nullable();
            $table->string('document_number')->nullable();
            $table->string('validation_status', 20);
            $table->unsignedSmallInteger('http_status');
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->json('payload');
            $table->json('response_payload');
            $table->timestamp('received_at');
            $table->timestamps();
            $table->unique('request_id', 'ewi_request_id_unique');
        });

        $keyPair = sodium_crypto_sign_keypair();
        $this->publicKey = sodium_crypto_sign_publickey($keyPair);
        $this->secretKey = sodium_crypto_sign_secretkey($keyPair);
        config()->set('services.external_warehouse.public_keys', [
            'customer-wms-test' => base64_encode($this->publicKey),
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('external_warehouse_integration_requests');
        parent::tearDown();
    }

    public function test_receives_warehouse_instruction_payload_from_section_4_1(): void
    {
        $payload = [
            'document_no' => 'PGL-1099',
            'delivery_date' => '2026-12-12T21:21:21+07:00',
            'seal_no' => '11390',
            'total_qty_pack' => 1,
            'total_weight_kg' => 25,
            'transporter' => '',
            'truck_no' => 'B9331UEX',
            'warehouse' => 'EXTERNAL',
            'items' => [
                [
                    'barcode' => '09416027',
                    'batch_no' => '-',
                    'expiry_date' => '2027-11-10',
                    'item_description' => 'Ayam Karkas Parent',
                    'prod_date' => '2026-11-10',
                    'qty_pack' => 1,
                    'sku' => 'EBA0732560200',
                    'weight_kg' => 25,
                ],
            ],
        ];
        $response = $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-pgl-1099',
        );

        $response
            ->assertCreated()
            ->assertJsonPath('status', 'SUCCESS')
            ->assertJsonPath('data.document_no', 'PGL-1099')
            ->assertJsonPath('data.total_items', 1)
            ->assertJsonPath('data.status', 'RECEIVED');

        $this->assertDatabaseHas('external_warehouse_integration_requests', [
            'contract_type' => '4.1',
            'document_number' => 'PGL-1099',
            'validation_status' => 'VALID',
            'http_status' => 201,
        ]);
    }

    public function test_receives_customer_instruction_payload_from_section_4_3(): void
    {
        $payload = [
            'CUST_CODE' => 'E034',
            'WHS_CODE' => '190',
            'DOC_NO' => 'PGL-1093',
            'DOC_DATE' => '2026-11-20',
            'REQUIRED_DATE' => '2026-11-20',
            'STORE_ORDER_NO' => 'PGL-1093',
            'STORE_CODE' => 'EBA0001',
            'ADDRESS_1' => '',
            'ADDRESS_2' => '',
            'DESCRIPTION' => 'OUTLET EFRAN 1',
            'DETAIL' => [
                [
                    'PRODUCT_CODE' => 'EBA0250010400',
                    'PRODUCT_NAME' => 'AYMKRK09-10 FS MJ00',
                    'SO_QTY' => 5,
                    'SO_KG' => 5,
                    'QTY_UNIT' => 'BAG',
                    'BATCH' => '',
                ],
            ],
        ];
        $response = $this->signedPostJson(
            '/api/integrasi/v1/customer-instructions',
            $payload,
            'req-pgl-1093',
        );

        $response
            ->assertCreated()
            ->assertJsonPath('status', 'SUCCESS')
            ->assertJsonPath('data.doc_no', 'PGL-1093')
            ->assertJsonPath('data.total_items', 1)
            ->assertJsonPath('data.status', 'RECEIVED');

        $this->assertDatabaseHas('external_warehouse_integration_requests', [
            'contract_type' => '4.3',
            'document_number' => 'PGL-1093',
            'validation_status' => 'VALID',
            'http_status' => 201,
        ]);
    }

    public function test_rejects_invalid_warehouse_instruction_payload(): void
    {
        $payload = [
            'document_no' => '',
            'items' => [],
        ];
        $response = $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-invalid-1099',
        );

        $response
            ->assertBadRequest()
            ->assertJsonPath('status', 'ERROR')
            ->assertJsonPath('code', 400)
            ->assertJsonPath('error_code', 'INVALID_PAYLOAD');

        $this->assertDatabaseHas('external_warehouse_integration_requests', [
            'contract_type' => '4.1',
            'validation_status' => 'INVALID',
            'http_status' => 400,
        ]);
    }

    public function test_rejects_missing_security_headers(): void
    {
        $response = $this->postJson('/api/integrasi/v1/external-warehouse-instructions', [
            'document_no' => 'PGL-1099',
        ]);

        $response
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'MISSING_SECURITY_HEADERS');
    }

    public function test_rejects_unknown_key_id(): void
    {
        $payload = $this->warehousePayload();
        $response = $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-unknown-key',
            'unknown-key',
        );

        $response
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'UNKNOWN_KEY_ID');
    }

    public function test_rejects_stale_timestamp(): void
    {
        $payload = $this->warehousePayload();
        $response = $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-stale',
            'customer-wms-test',
            time() - 301,
        );

        $response
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'TIMESTAMP_OUTSIDE_WINDOW');
    }

    public function test_rejects_invalid_signature(): void
    {
        $payload = $this->warehousePayload();
        $response = $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-invalid-signature',
            'customer-wms-test',
            time(),
            base64_encode(str_repeat("\0", SODIUM_CRYPTO_SIGN_BYTES)),
        );

        $response
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'INVALID_SIGNATURE');
    }

    public function test_duplicate_request_id_returns_existing_response(): void
    {
        $payload = $this->warehousePayload();
        $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-idempotent',
        )->assertCreated();

        $response = $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-idempotent',
        );

        $response
            ->assertCreated()
            ->assertJsonPath('data.document_no', 'PGL-1099');

        $this->assertDatabaseCount('external_warehouse_integration_requests', 1);
    }

    public function test_duplicate_request_id_with_different_payload_returns_conflict(): void
    {
        $payload = $this->warehousePayload();
        $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-conflict',
        )->assertCreated();

        $payload['document_no'] = 'PGL-9999';
        $response = $this->signedPostJson(
            '/api/integrasi/v1/external-warehouse-instructions',
            $payload,
            'req-conflict',
        );

        $response
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'REQUEST_ID_CONFLICT');

        $this->assertDatabaseCount('external_warehouse_integration_requests', 1);
    }

    private function signedPostJson(
        string $uri,
        array $payload,
        string $requestId,
        string $keyId = 'customer-wms-test',
        ?int $timestamp = null,
        ?string $signature = null,
    ) {
        $timestamp ??= time();
        $canonicalBody = $this->canonicalJson($payload);
        $canonicalRequest = implode("\n", [
            'POST',
            parse_url($uri, PHP_URL_PATH),
            (string) $timestamp,
            $canonicalBody,
        ]);
        $signature ??= base64_encode(sodium_crypto_sign_detached($canonicalRequest, $this->secretKey));

        return $this
            ->withHeaders([
                'X-Key-ID' => $keyId,
                'X-Timestamp' => (string) $timestamp,
                'X-Signature' => $signature,
                'X-Request-ID' => $requestId,
            ])
            ->postJson($uri, $payload);
    }

    private function canonicalJson(array $payload): string
    {
        $sort = function (mixed $value) use (&$sort): mixed {
            if (is_array($value)) {
                $sorted = [];
                foreach ($value as $key => $item) {
                    $sorted[$key] = $sort($item);
                }
                ksort($sorted, SORT_STRING);

                return $sorted;
            }

            return $value;
        };

        return json_encode(
            $sort($payload),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    private function warehousePayload(): array
    {
        return [
            'document_no' => 'PGL-1099',
            'delivery_date' => '2026-12-12T21:21:21+07:00',
            'seal_no' => '11390',
            'total_qty_pack' => 1,
            'total_weight_kg' => 25,
            'transporter' => '',
            'truck_no' => 'B9331UEX',
            'warehouse' => 'EXTERNAL',
            'items' => [
                [
                    'barcode' => '09416027',
                    'batch_no' => '-',
                    'expiry_date' => '2027-11-10',
                    'item_description' => 'Ayam Karkas Parent',
                    'prod_date' => '2026-11-10',
                    'qty_pack' => 1,
                    'sku' => 'EBA0732560200',
                    'weight_kg' => 25,
                ],
            ],
        ];
    }
}

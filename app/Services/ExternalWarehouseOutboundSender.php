<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;
use SodiumException;

class ExternalWarehouseOutboundSender
{
    public function __construct(private ExternalWarehouseSecurityVerifier $security)
    {
    }

    public function send(string $contractType, array $payload, string $requestId): array
    {
        $path = match ($contractType) {
            '4.2' => '/api/integrasi/v1/inbound-confirmations',
            '4.4' => '/api/integrasi/v1/outbound-orders',
            default => throw new RuntimeException('Unsupported outbound contract.'),
        };

        $baseUrl = rtrim((string) config('services.external_warehouse.eba_base_url'), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('EXTERNAL_WAREHOUSE_EBA_BASE_URL is not configured.');
        }

        $keyId = trim((string) config('services.external_warehouse.key_id'));
        if ($keyId === '') {
            throw new RuntimeException('EXTERNAL_WAREHOUSE_KEY_ID is not configured.');
        }

        $privateKey = $this->decodePrivateKey((string) config('services.external_warehouse.private_key'));
        if ($privateKey === null) {
            throw new RuntimeException('EXTERNAL_WAREHOUSE_PRIVATE_KEY is invalid.');
        }

        $timestamp = (string) time();
        $canonicalBody = $this->security->canonicalJson($payload);
        $canonicalRequest = implode("\n", ['POST', $path, $timestamp, $canonicalBody]);

        try {
            $signature = base64_encode(sodium_crypto_sign_detached($canonicalRequest, $privateKey));
        } catch (SodiumException $exception) {
            throw new RuntimeException('Ed25519 signing failed.', 0, $exception);
        }

        $targetUrl = $baseUrl.$path;
        $response = Http::timeout(30)
            ->acceptJson()
            ->withHeaders([
                'Content-Type' => 'application/json; charset=utf-8',
                'X-Key-ID' => $keyId,
                'X-Timestamp' => $timestamp,
                'X-Signature' => $signature,
                'X-Request-ID' => $requestId,
            ])
            ->post($targetUrl, $payload);

        $responsePayload = $response->json();
        if (! is_array($responsePayload)) {
            $responsePayload = [];
        }

        return [
            'target_url' => $targetUrl,
            'http_status' => $response->status(),
            'response_payload' => $responsePayload,
            'error_code' => $responsePayload['error_code'] ?? null,
            'error_message' => $responsePayload['message'] ?? null,
            'status' => $response->successful() ? 'SUCCESS' : 'FAILED',
        ];
    }

    private function decodePrivateKey(string $configuredKey): ?string
    {
        $configuredKey = trim($configuredKey);
        $decoded = base64_decode($configuredKey, true);
        if ($decoded === false) {
            return null;
        }

        if (strlen($decoded) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            return $decoded;
        }

        if (strlen($decoded) !== SODIUM_CRYPTO_SIGN_SEEDBYTES) {
            return null;
        }

        try {
            return sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($decoded));
        } catch (SodiumException) {
            return null;
        }
    }
}

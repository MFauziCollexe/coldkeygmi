<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;
use SodiumException;
use stdClass;

class ExternalWarehouseSecurityVerifier
{
    public function verify(Request $request): ?JsonResponse
    {
        $keyId = trim((string) $request->header('X-Key-ID'));
        $timestamp = trim((string) $request->header('X-Timestamp'));
        $signature = trim((string) $request->header('X-Signature'));

        if ($keyId === '' || $timestamp === '' || $signature === '') {
            return $this->unauthorized('MISSING_SECURITY_HEADERS', 'Required security headers are missing.');
        }

        if (! ctype_digit($timestamp)) {
            return $this->unauthorized('INVALID_TIMESTAMP', 'X-Timestamp must be a Unix timestamp.');
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return $this->unauthorized('TIMESTAMP_OUTSIDE_WINDOW', 'X-Timestamp is outside the allowed 300-second window.');
        }

        $publicKeys = config('services.external_warehouse.public_keys', []);
        if (! is_array($publicKeys) || ! isset($publicKeys[$keyId])) {
            return $this->unauthorized('UNKNOWN_KEY_ID', 'X-Key-ID is not registered.');
        }

        $publicKey = $this->decodePublicKey((string) $publicKeys[$keyId]);
        if ($publicKey === null) {
            return $this->unauthorized('INVALID_PUBLIC_KEY', 'The registered public key is invalid.');
        }

        $signatureBytes = base64_decode($signature, true);
        if ($signatureBytes === false || strlen($signatureBytes) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return $this->unauthorized('INVALID_SIGNATURE', 'X-Signature is not a valid Ed25519 signature.');
        }

        try {
            $canonicalRequest = implode("\n", [
                strtoupper($request->method()),
                $request->getPathInfo(),
                $timestamp,
                $this->canonicalJson($request->getContent()),
            ]);
        } catch (JsonException) {
            return $this->unauthorized('INVALID_CANONICAL_BODY', 'Request body is not valid JSON.');
        }

        try {
            $verified = sodium_crypto_sign_verify_detached($signatureBytes, $canonicalRequest, $publicKey);
        } catch (SodiumException) {
            return $this->unauthorized('INVALID_SIGNATURE', 'Ed25519 signature verification failed.');
        }

        if (! $verified) {
            return $this->unauthorized('INVALID_SIGNATURE', 'Ed25519 signature verification failed.');
        }

        return null;
    }

    public function canonicalJson(string|array $value): string
    {
        if (is_string($value)) {
            try {
                $value = json_decode($value, false, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw $exception;
            }
        }

        return $this->encodeCanonicalValue($value);
    }

    private function encodeCanonicalValue(mixed $value): string
    {
        if ($value instanceof stdClass) {
            $properties = get_object_vars($value);
            uksort($properties, fn (string $left, string $right): int => strcmp(
                mb_convert_encoding($left, 'UTF-16BE', 'UTF-8'),
                mb_convert_encoding($right, 'UTF-16BE', 'UTF-8'),
            ));

            $parts = [];
            foreach ($properties as $key => $propertyValue) {
                $parts[] = json_encode($key, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
                    . ':'
                    . $this->encodeCanonicalValue($propertyValue);
            }

            return '{'.implode(',', $parts).'}';
        }

        if (is_array($value)) {
            return '['.implode(',', array_map(
                fn (mixed $item): string => $this->encodeCanonicalValue($item),
                array_values($value),
            )).']';
        }

        return json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    private function decodePublicKey(string $configuredKey): ?string
    {
        $configuredKey = trim($configuredKey);
        $decoded = base64_decode($configuredKey, true);
        if ($decoded !== false && strlen($decoded) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return $decoded;
        }

        if (! str_contains($configuredKey, '-----BEGIN')) {
            return null;
        }

        $pemPayload = preg_replace('/-----BEGIN [^-]+-----|-----END [^-]+-----|\s/', '', $configuredKey);
        if (! is_string($pemPayload)) {
            return null;
        }

        $der = base64_decode($pemPayload, true);
        if ($der === false) {
            return null;
        }

        if (strlen($der) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return $der;
        }

        $publicKey = substr($der, -SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES);
        return strlen($publicKey) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ? $publicKey : null;
    }

    private function unauthorized(string $errorCode, string $message): JsonResponse
    {
        return response()->json([
            'status' => 'ERROR',
            'code' => 401,
            'error_code' => $errorCode,
            'message' => $message,
            'timestamp' => now()->timezone('Asia/Jakarta')->toIso8601String(),
        ], 401);
    }
}

<?php

namespace App\Http\Controllers\CrossOdoo;

use App\Http\Controllers\Controller;
use App\Models\ExternalWarehouseOutboundRequest;
use App\Services\ExternalWarehouseOutboundSender;
use App\Services\ExternalWarehouseSecurityVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ExternalWarehouseOutboundController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('GMISL/CrossOdoo/ExternalWarehouseIntegration/Outbound', [
            'requests' => $this->recentOutboundRequests(),
        ]);
    }

    public function requestLogs(): JsonResponse
    {
        return response()->json(['requests' => $this->recentOutboundRequests()]);
    }

    public function send(
        Request $request,
        ExternalWarehouseOutboundSender $sender,
        ExternalWarehouseSecurityVerifier $security,
    ): JsonResponse {
        $validator = Validator::make($request->all(), [
            'contract_type' => ['required', 'in:4.2,4.4'],
            'request_id' => ['required', 'string', 'max:255'],
            'payload' => ['required', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'ERROR',
                'code' => 400,
                'error_code' => 'INVALID_PAYLOAD',
                'message' => $validator->errors()->first(),
            ], 400);
        }

        $contractType = (string) $validator->validated()['contract_type'];
        $requestId = trim((string) $validator->validated()['request_id']);
        $payload = (array) $validator->validated()['payload'];

        $existing = ExternalWarehouseOutboundRequest::query()
            ->where('request_id', $requestId)
            ->first();
        if ($existing !== null) {
            if ($security->canonicalJson($payload) !== $security->canonicalJson($existing->payload)) {
                return response()->json([
                    'status' => 'ERROR',
                    'code' => 409,
                    'error_code' => 'REQUEST_ID_CONFLICT',
                    'message' => 'X-Request-ID was already used with a different payload.',
                ], 409);
            }

            return response()->json([
                'status' => $existing->status,
                'code' => $existing->http_status,
                'error_code' => $existing->error_code,
                'message' => $existing->error_message,
                'data' => $existing->response_payload,
                'request_id' => $existing->request_id,
                'existing' => true,
            ], $existing->http_status ?: 200);
        }

        try {
            $result = $sender->send($contractType, $payload, $requestId);
            $record = ExternalWarehouseOutboundRequest::create([
                'contract_type' => $contractType,
                'request_id' => $requestId,
                'document_number' => $contractType === '4.2'
                    ? ($payload['gr_number'] ?? $payload['customer_ref'] ?? null)
                    : ($payload['dn_number'] ?? $payload['customer_ref'] ?? null),
                'target_url' => $result['target_url'],
                'status' => $result['status'],
                'http_status' => $result['http_status'],
                'error_code' => $result['error_code'],
                'error_message' => $result['error_message'],
                'payload' => $payload,
                'response_payload' => $result['response_payload'],
                'sent_at' => now(),
            ]);

            return response()->json([
                'status' => $record->status,
                'code' => $record->http_status,
                'error_code' => $record->error_code,
                'message' => $record->error_message,
                'data' => $record->response_payload,
                'request_id' => $record->request_id,
                'existing' => false,
            ], $record->http_status ?: 200);
        } catch (Throwable $exception) {
            ExternalWarehouseOutboundRequest::create([
                'contract_type' => $contractType,
                'request_id' => $requestId,
                'document_number' => $contractType === '4.2'
                    ? ($payload['gr_number'] ?? $payload['customer_ref'] ?? null)
                    : ($payload['dn_number'] ?? $payload['customer_ref'] ?? null),
                'target_url' => (string) config('services.external_warehouse.eba_base_url'),
                'status' => 'FAILED',
                'http_status' => null,
                'error_code' => 'OUTBOUND_SEND_FAILED',
                'error_message' => $exception->getMessage(),
                'payload' => $payload,
                'response_payload' => null,
                'sent_at' => now(),
            ]);

            return response()->json([
                'status' => 'ERROR',
                'code' => 500,
                'error_code' => 'OUTBOUND_SEND_FAILED',
                'message' => $exception->getMessage(),
            ], 500);
        }
    }

    private function recentOutboundRequests(): array
    {
        return ExternalWarehouseOutboundRequest::query()
            ->latest('sent_at')
            ->limit(100)
            ->get()
            ->map(fn (ExternalWarehouseOutboundRequest $request): array => [
                'id' => $request->id,
                'contract_type' => $request->contract_type,
                'request_id' => $request->request_id,
                'document_number' => $request->document_number,
                'target_url' => $request->target_url,
                'status' => $request->status,
                'http_status' => $request->http_status,
                'error_code' => $request->error_code,
                'error_message' => $request->error_message,
                'payload' => $request->payload,
                'response_payload' => $request->response_payload,
                'sent_at' => $request->sent_at?->toIso8601String(),
            ])
            ->all();
    }
}

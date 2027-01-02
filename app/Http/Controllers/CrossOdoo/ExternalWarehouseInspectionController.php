<?php

namespace App\Http\Controllers\CrossOdoo;

use App\Http\Controllers\Controller;
use App\Models\ExternalWarehouseInspectionPallet;
use App\Models\ExternalWarehouseInspectionScan;
use App\Models\ExternalWarehouseInspectionSession;
use App\Models\ExternalWarehouseIntegrationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExternalWarehouseInspectionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('GMISL/CrossOdoo/ExternalWarehouseIntegration/Inspection', [
            'instructions' => $this->instructionRows(),
            'sessions' => $this->sessionRows(),
        ]);
    }

    public function instructionLogs(): JsonResponse
    {
        return response()->json(['instructions' => $this->instructionRows()]);
    }

    public function sessionLogs(): JsonResponse
    {
        return response()->json(['sessions' => $this->sessionRows()]);
    }

    public function start(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'integration_request_id' => ['required', 'integer', 'exists:external_warehouse_integration_requests,id'],
        ])->validate();

        $integrationRequest = ExternalWarehouseIntegrationRequest::query()
            ->whereKey($validated['integration_request_id'])
            ->where('contract_type', '4.1')
            ->where('validation_status', 'VALID')
            ->firstOrFail();

        $payload = $integrationRequest->payload ?? [];
        if (! is_array($payload) || ! isset($payload['items']) || ! is_array($payload['items'])) {
            throw ValidationException::withMessages(['integration_request_id' => 'Instruksi 4.1 tidak memiliki items yang valid.']);
        }

        $existing = ExternalWarehouseInspectionSession::query()
            ->where('integration_request_id', $integrationRequest->id)
            ->where('status', 'OPEN')
            ->first();
        if ($existing !== null) {
            return response()->json(['session' => $this->sessionData($existing)]);
        }

        $session = ExternalWarehouseInspectionSession::create([
            'integration_request_id' => $integrationRequest->id,
            'document_number' => (string) ($payload['document_no'] ?? $integrationRequest->document_number ?? ''),
            'instruction_payload' => $payload,
            'status' => 'OPEN',
            'created_by' => auth()->id(),
        ]);

        return response()->json(['session' => $this->sessionData($session)], 201);
    }

    public function show(ExternalWarehouseInspectionSession $session): JsonResponse
    {
        return response()->json(['session' => $this->sessionData($session)]);
    }

    public function preview4_2(ExternalWarehouseInspectionSession $session): JsonResponse
    {
        if ($session->status !== 'CLOSED') {
            throw ValidationException::withMessages(['session' => 'Selesaikan pemeriksaan sebelum generate preview 4.2.']);
        }

        $scans = $session->scans()->orderBy('scanned_at')->get();
        if ($scans->isEmpty()) {
            throw ValidationException::withMessages(['session' => 'Belum ada barcode accepted yang discan.']);
        }

        $instruction = $session->instruction_payload ?? [];
        $receivedAt = $session->completed_at ?? $session->created_at ?? now();
        $receivedDate = $receivedAt->copy()->timezone('Asia/Jakarta')->toIso8601String();
        $items = $scans->map(fn (ExternalWarehouseInspectionScan $scan): array => [
            'barcode' => $scan->barcode,
            'batch_no' => $scan->batch_no,
            'expiry_date' => $scan->expiry_date?->toDateString(),
            'item_description' => $scan->item_description,
            'location' => 'TEMP-LOCATION',
            'prod_date' => $scan->prod_date?->toDateString(),
            'qty_pack' => 1,
            'sku' => $scan->sku,
            'weight_kg' => (float) $scan->weight_kg,
        ])->all();

        $payload = [
            'customer_ref' => $session->document_number,
            'gr_number' => 'GR-TEMP-'.$session->id,
            'items' => $items,
            'received_date' => $receivedDate,
            'seal_no' => $instruction['seal_no'] ?? null,
            'total_qty_pack' => count($items),
            'total_weight_kg' => (float) $scans->sum('weight_kg'),
            'transporter' => $instruction['transporter'] ?? null,
            'truck_no' => $instruction['truck_no'] ?? null,
            'warehouse' => 'TEMP-WAREHOUSE',
        ];

        return response()->json([
            'payload' => $payload,
            'defaults' => [
                'gr_number' => 'GR-TEMP-'.$session->id,
                'received_date' => $receivedDate,
                'warehouse' => 'TEMP-WAREHOUSE',
                'items[].location' => 'TEMP-LOCATION',
            ],
        ]);
    }

    public function createPallet(Request $request, ExternalWarehouseInspectionSession $session): JsonResponse
    {
        if ($session->status !== 'OPEN') {
            throw ValidationException::withMessages(['session' => 'Sesi pemeriksaan sudah selesai.']);
        }

        $validated = Validator::make($request->all(), [
            'capacity_kg' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
        ])->validate();

        if ($session->pallets()->whereIn('status', ['OPEN', 'FULL'])->exists()) {
            throw ValidationException::withMessages(['pallet' => 'Finish pallet aktif terlebih dahulu.']);
        }

        $pallet = DB::transaction(function () use ($session, $validated): ExternalWarehouseInspectionPallet {
            $palletNumber = 'PAL-'.$session->id.'-'.now()->format('YmdHis').'-'.random_int(10, 99);
            return ExternalWarehouseInspectionPallet::create([
                'inspection_session_id' => $session->id,
                'pallet_number' => $palletNumber,
                'capacity_kg' => $validated['capacity_kg'],
                'current_weight_kg' => 0,
                'status' => 'OPEN',
                'created_by' => auth()->id(),
            ]);
        });

        return response()->json(['pallet' => $this->palletData($pallet)], 201);
    }

    public function scan(Request $request, ExternalWarehouseInspectionSession $session): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'pallet_id' => ['required', 'integer', 'exists:external_warehouse_inspection_pallets,id'],
            'barcode' => ['required', 'string', 'max:50'],
        ])->validate();

        $pallet = ExternalWarehouseInspectionPallet::query()
            ->whereKey($validated['pallet_id'])
            ->where('inspection_session_id', $session->id)
            ->firstOrFail();
        if (! in_array($pallet->status, ['OPEN', 'FULL'], true)) {
            throw ValidationException::withMessages(['pallet' => 'Pallet sudah ditutup.']);
        }
        if ($pallet->status === 'FULL') {
            throw ValidationException::withMessages(['barcode' => 'Pallet sudah penuh. Finish pallet lalu buat pallet baru.']);
        }

        $barcode = trim($validated['barcode']);
        if ($session->scans()->where('barcode', $barcode)->exists()) {
            throw ValidationException::withMessages(['barcode' => 'Barcode sudah pernah discan pada sesi ini.']);
        }

        $item = collect($session->instruction_payload['items'] ?? [])
            ->first(fn ($row): bool => (string) ($row['barcode'] ?? '') === $barcode);
        if (! is_array($item)) {
            throw ValidationException::withMessages(['barcode' => 'Barcode tidak ditemukan dalam instruksi 4.1.']);
        }

        $weight = (float) ($item['weight_kg'] ?? 0);
        $newWeight = (float) $pallet->current_weight_kg + $weight;
        if ($newWeight > (float) $pallet->capacity_kg) {
            throw ValidationException::withMessages([
                'barcode' => "Scan akan membuat pallet {$newWeight} KG melebihi kapasitas {$pallet->capacity_kg} KG.",
            ]);
        }

        $scan = DB::transaction(function () use ($session, $pallet, $barcode, $item, $weight, $newWeight): ExternalWarehouseInspectionScan {
            $scan = ExternalWarehouseInspectionScan::create([
                'inspection_session_id' => $session->id,
                'pallet_id' => $pallet->id,
                'barcode' => $barcode,
                'sku' => (string) ($item['sku'] ?? ''),
                'item_description' => (string) ($item['item_description'] ?? ''),
                'batch_no' => $item['batch_no'] ?? null,
                'expiry_date' => (string) ($item['expiry_date'] ?? ''),
                'prod_date' => (string) ($item['prod_date'] ?? ''),
                'qty_pack' => (int) ($item['qty_pack'] ?? 1),
                'weight_kg' => $weight,
                'status' => 'MATCH',
                'scanned_by' => auth()->id(),
                'scanned_at' => now(),
            ]);
            $pallet->update([
                'current_weight_kg' => $newWeight,
                'status' => abs($newWeight - (float) $pallet->capacity_kg) < 0.001 ? 'FULL' : 'OPEN',
            ]);
            return $scan;
        });

        return response()->json([
            'scan' => $this->scanData($scan),
            'pallet' => $this->palletData($pallet->fresh()),
        ], 201);
    }

    public function finishPallet(ExternalWarehouseInspectionSession $session, ExternalWarehouseInspectionPallet $pallet): JsonResponse
    {
        if ($pallet->inspection_session_id !== $session->id) {
            abort(404);
        }
        if (! in_array($pallet->status, ['OPEN', 'FULL'], true)) {
            throw ValidationException::withMessages(['pallet' => 'Pallet sudah ditutup.']);
        }
        if ((float) $pallet->current_weight_kg <= 0) {
            throw ValidationException::withMessages(['pallet' => 'Pallet kosong tidak dapat ditutup.']);
        }

        $pallet->update([
            'status' => 'CLOSED',
            'finished_by' => auth()->id(),
            'finished_at' => now(),
        ]);
        return response()->json(['pallet' => $this->palletData($pallet->fresh())]);
    }

    public function complete(Request $request, ExternalWarehouseInspectionSession $session): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'confirmed_missing_reviewed' => ['required', 'boolean'],
        ])->validate();
        if (! $validated['confirmed_missing_reviewed']) {
            throw ValidationException::withMessages(['confirmed_missing_reviewed' => 'Konfirmasi daftar missing terlebih dahulu.']);
        }
        if ($session->pallets()->whereIn('status', ['OPEN', 'FULL'])->exists()) {
            throw ValidationException::withMessages(['session' => 'Finish pallet aktif terlebih dahulu.']);
        }

        $session->update([
            'status' => 'CLOSED',
            'completed_by' => auth()->id(),
            'completed_at' => now(),
        ]);
        return response()->json(['session' => $this->sessionData($session->fresh())]);
    }

    private function instructionRows(): array
    {
        return ExternalWarehouseIntegrationRequest::query()
            ->where('contract_type', '4.1')
            ->where('validation_status', 'VALID')
            ->latest('received_at')
            ->limit(100)
            ->get()
            ->map(fn (ExternalWarehouseIntegrationRequest $request): array => [
                'id' => $request->id,
                'document_number' => $request->document_number,
                'request_id' => $request->request_id,
                'received_at' => $request->received_at?->toIso8601String(),
                'items' => $request->payload['items'] ?? [],
            ])
            ->all();
    }

    private function sessionRows(): array
    {
        return ExternalWarehouseInspectionSession::query()
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (ExternalWarehouseInspectionSession $session): array => $this->sessionData($session))
            ->all();
    }

    private function sessionData(ExternalWarehouseInspectionSession $session): array
    {
        $session->loadMissing(['pallets.scans']);
        $scannedBarcodes = $session->scans()->pluck('barcode')->all();
        $items = $session->instruction_payload['items'] ?? [];
        $missing = collect($items)
            ->filter(fn ($item): bool => ! in_array((string) ($item['barcode'] ?? ''), $scannedBarcodes, true))
            ->values()
            ->all();

        return [
            'id' => $session->id,
            'document_number' => $session->document_number,
            'status' => $session->status,
            'instruction_payload' => $session->instruction_payload,
            'missing_items' => $missing,
            'pallets' => $session->pallets->map(fn (ExternalWarehouseInspectionPallet $pallet): array => $this->palletData($pallet))->all(),
            'created_at' => $session->created_at?->toIso8601String(),
            'completed_at' => $session->completed_at?->toIso8601String(),
        ];
    }

    private function palletData(ExternalWarehouseInspectionPallet $pallet): array
    {
        $pallet->loadMissing('scans');
        return [
            'id' => $pallet->id,
            'pallet_number' => $pallet->pallet_number,
            'capacity_kg' => (float) $pallet->capacity_kg,
            'current_weight_kg' => (float) $pallet->current_weight_kg,
            'status' => $pallet->status,
            'scans' => $pallet->scans->map(fn (ExternalWarehouseInspectionScan $scan): array => $this->scanData($scan))->all(),
            'finished_at' => $pallet->finished_at?->toIso8601String(),
        ];
    }

    private function scanData(ExternalWarehouseInspectionScan $scan): array
    {
        return [
            'id' => $scan->id,
            'barcode' => $scan->barcode,
            'sku' => $scan->sku,
            'item_description' => $scan->item_description,
            'batch_no' => $scan->batch_no,
            'expiry_date' => $scan->expiry_date?->toDateString(),
            'prod_date' => $scan->prod_date?->toDateString(),
            'qty_pack' => $scan->qty_pack,
            'weight_kg' => (float) $scan->weight_kg,
            'status' => $scan->status,
            'scanned_at' => $scan->scanned_at?->toIso8601String(),
        ];
    }
}

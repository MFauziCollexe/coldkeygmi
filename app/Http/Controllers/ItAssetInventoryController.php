<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ItAsset;
use App\Models\ItAssetCategory;
use App\Models\ItAssetLocation;
use App\Models\ItAssetMutation;
use App\Models\ItAssetVlan;
use App\Models\ItIpamRecord;
use App\Services\ItAssetReachabilityChecker;
use App\Support\Ipv4Subnet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ItAssetInventoryController extends Controller
{
    private const STATUSES = ['in_use', 'on_progress', 'available', 'maintenance', 'retired'];

    private const CONDITIONS = ['Baik / Normal', 'Rusak Ringan (Servis)', 'Rusak Berat'];

    private const MUTATION_TYPES = ['new_placement', 'transfer', 'return', 'maintenance'];

    public function index()
    {
        $assets = ItAsset::query()
            ->select([
                'id', 'asset_code', 'category_id', 'name', 'specification', 'serial_number',
                'acquired_at', 'warranty_until', 'location_id', 'employee_id', 'ip_address',
                'vlan_id', 'condition', 'status', 'reachability_status', 'ping_latency_ms',
                'last_checked_at',
            ])
            ->with([
                'category:id,name',
                'location:id,name',
                'employee:id,name,alias_name,department_id',
                'employee.department:id,name',
                'vlan:id,vlan_id,segment_name',
            ])
            ->withCount('mutations')
            ->orderBy('asset_code')
            ->get()
            ->map(fn (ItAsset $asset) => $this->assetRow($asset))
            ->values();

        $mutations = ItAssetMutation::query()
            ->with('asset:id,asset_code,name')
            ->orderByDesc('mutation_date')
            ->orderByDesc('id')
            ->get([
                'id', 'document_number', 'asset_id', 'mutation_type', 'mutation_date',
                'source_location_name', 'source_pic_name', 'target_location_name',
                'target_pic_name', 'condition', 'reason',
            ])
            ->map(fn (ItAssetMutation $mutation) => $this->mutationRow($mutation))
            ->values();

        $employees = Employee::query()
            ->with('department:id,name')
            ->where('employment_status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'alias_name', 'nik', 'department_id'])
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'label' => $this->employeeLabel($employee),
            ])
            ->values();

        return Inertia::render('GMIIT/Inventaris/Index', [
            'assets' => $assets,
            'mutations' => $mutations,
            'categories' => ItAssetCategory::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'asset_code_prefix']),
            'locations' => ItAssetLocation::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'vlans' => ItAssetVlan::query()
                ->where('is_active', true)
                ->orderBy('vlan_id')
                ->get(['id', 'vlan_id', 'segment_name', 'subnet_cidr']),
            'employees' => $employees,
        ]);
    }

    public function storeAsset(Request $request)
    {
        $data = $request->validate([
            'asset_code' => ['required', 'string', 'max:40', Rule::unique('it_assets', 'asset_code')],
            'category_id' => ['required', Rule::exists('it_asset_categories', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:255'],
            'specification' => ['required', 'string', 'max:2000'],
            'serial_number' => ['required', 'string', 'max:120', Rule::unique('it_assets', 'serial_number')],
            'acquired_at' => ['required', 'date'],
            'warranty_until' => ['nullable', 'date', 'after_or_equal:acquired_at'],
            'location_id' => ['required', Rule::exists('it_asset_locations', 'id')->where('is_active', true)],
            'employee_id' => [
                'nullable',
                Rule::exists('employees', 'id')->where('employment_status', 'active'),
            ],
            'ip_address' => ['nullable', 'ipv4', Rule::unique('it_assets', 'ip_address')],
            'vlan_id' => [
                'nullable',
                'required_with:ip_address',
                Rule::exists('it_asset_vlans', 'id')->where('is_active', true),
            ],
        ]);

        $this->validateAssetIp($data);

        ItAsset::query()->create([
            'asset_code' => $data['asset_code'],
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'specification' => $data['specification'],
            'serial_number' => $data['serial_number'],
            'acquired_at' => $data['acquired_at'],
            'warranty_until' => $data['warranty_until'] ?? null,
            'location_id' => $data['location_id'],
            'employee_id' => $data['employee_id'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
            'vlan_id' => $data['vlan_id'] ?? null,
            'condition' => self::CONDITIONS[0],
            'status' => empty($data['employee_id']) ? 'available' : 'in_use',
        ]);

        return redirect()->route('gmiit.inventaris.index')
            ->with('success', 'Aset berhasil disimpan.');
    }

    public function updateAsset(Request $request, ItAsset $asset)
    {
        $data = $request->validate([
            'asset_code' => ['required', 'string', 'max:40', Rule::unique('it_assets', 'asset_code')->ignore($asset->id)],
            'category_id' => [
                'required',
                Rule::exists('it_asset_categories', 'id')->where(function ($query) use ($asset) {
                    $query->where('is_active', true)->orWhere('id', $asset->category_id);
                }),
            ],
            'name' => ['required', 'string', 'max:255'],
            'specification' => ['required', 'string', 'max:2000'],
            'serial_number' => ['required', 'string', 'max:120', Rule::unique('it_assets', 'serial_number')->ignore($asset->id)],
            'acquired_at' => ['required', 'date'],
            'warranty_until' => ['nullable', 'date', 'after_or_equal:acquired_at'],
            'ip_address' => ['nullable', 'ipv4', Rule::unique('it_assets', 'ip_address')->ignore($asset->id)],
            'vlan_id' => [
                'nullable',
                'required_with:ip_address',
                Rule::exists('it_asset_vlans', 'id')->where(function ($query) use ($asset) {
                    $query->where('is_active', true)->orWhere('id', $asset->vlan_id);
                }),
            ],
        ]);

        $this->validateAssetIp($data);

        $ipAddress = $data['ip_address'] ?? null;
        $linkedIpamRecord = ItIpamRecord::query()->where('asset_id', $asset->id)->first();
        if ($ipAddress !== null) {
            $ipamAddressQuery = ItIpamRecord::query()
                ->where('vlan_id', $data['vlan_id'])
                ->where('ip_address', $ipAddress);
            if ($linkedIpamRecord) {
                $ipamAddressQuery->where('id', '!=', $linkedIpamRecord->id);
            }
            if ($ipamAddressQuery->exists()) {
                throw ValidationException::withMessages([
                    'ip_address' => 'Alamat IP tersebut sudah memiliki alokasi IPAM. Pilih IP lain atau ubah alokasi tersebut terlebih dahulu.',
                ]);
            }
        }

        $updates = [
            'asset_code' => $data['asset_code'],
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'specification' => $data['specification'],
            'serial_number' => $data['serial_number'],
            'acquired_at' => $data['acquired_at'],
            'warranty_until' => $data['warranty_until'] ?? null,
            'ip_address' => $ipAddress,
            'vlan_id' => $data['vlan_id'] ?? null,
        ];

        if ($asset->ip_address !== $ipAddress) {
            $updates += [
                'reachability_status' => 'unknown',
                'ping_latency_ms' => null,
                'last_checked_at' => null,
            ];
        }

        DB::transaction(function () use ($asset, $updates, $ipAddress): void {
            $asset->update($updates);

            $linkedRecord = ItIpamRecord::query()
                ->where('asset_id', $asset->id)
                ->first();

            if (! $linkedRecord) {
                return;
            }

            if ($ipAddress === null) {
                $linkedRecord->delete();

                return;
            }

            $asset->refresh();
            $linkedRecord->update([
                'vlan_id' => $asset->vlan_id,
                'ip_address' => $asset->ip_address,
                'category_id' => $asset->category_id,
                'hostname' => $asset->name,
                'pic' => $this->assetPicLabel($asset),
                'notes' => $asset->specification,
            ]);
        });

        return redirect()->route('gmiit.inventaris.index')
            ->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroyAsset(ItAsset $asset)
    {
        if ($asset->mutations()->exists()) {
            return redirect()->route('gmiit.inventaris.index')
                ->with('error', 'Aset memiliki riwayat mutasi dan tidak dapat dihapus.');
        }

        $asset->delete();

        return redirect()->route('gmiit.inventaris.index')
            ->with('success', 'Aset berhasil dihapus.');
    }

    public function checkReachability(ItAssetReachabilityChecker $checker)
    {
        $checked = 0;
        $online = 0;

        ItAsset::query()
            ->whereNotNull('ip_address')
            ->where('ip_address', '!=', '')
            ->where('status', '!=', 'retired')
            ->orderBy('id')
            ->chunkById(25, function ($assets) use ($checker, &$checked, &$online): void {
                foreach ($assets as $asset) {
                    $result = $checker->check($asset->ip_address);
                    $checkedAt = now();
                    $isOnline = $result['online'];

                    $asset->forceFill([
                        'reachability_status' => $isOnline ? 'online' : 'offline',
                        'ping_latency_ms' => $isOnline ? $result['latency_ms'] : null,
                        'last_checked_at' => $checkedAt,
                        'last_seen_at' => $isOnline ? $checkedAt : $asset->last_seen_at,
                    ])->save();

                    $checked++;
                    $online += $isOnline ? 1 : 0;
                }
            });

        $message = $checked === 0
            ? 'Tidak ada aset aktif dengan alamat IP untuk diperiksa.'
            : "Pemeriksaan selesai: {$online} online, ".($checked - $online).' tidak merespons ping.';

        return redirect()->route('gmiit.inventaris.index')->with('success', $message);
    }

    public function storeMutation(Request $request)
    {
        $mutationType = (string) $request->input('mutation_type');
        $requiresEmployee = in_array($mutationType, ['new_placement', 'transfer'], true);

        $data = $request->validate([
            'asset_id' => ['required', Rule::exists('it_assets', 'id')],
            'mutation_type' => ['required', Rule::in(self::MUTATION_TYPES)],
            'mutation_date' => ['required', 'date'],
            'target_location_id' => ['required', Rule::exists('it_asset_locations', 'id')->where('is_active', true)],
            'target_employee_id' => [
                Rule::requiredIf($requiresEmployee),
                'nullable',
                Rule::exists('employees', 'id')->where('employment_status', 'active'),
            ],
            'condition' => ['required', Rule::in(self::CONDITIONS)],
            'new_status' => ['required', Rule::in(self::STATUSES)],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $mutation = DB::transaction(function () use ($data, $request) {
            $asset = ItAsset::query()
                ->with(['location:id,name', 'employee.department:id,name'])
                ->lockForUpdate()
                ->findOrFail($data['asset_id']);
            $targetLocation = ItAssetLocation::query()->findOrFail($data['target_location_id']);
            $targetEmployeeId = in_array($data['mutation_type'], ['return', 'maintenance'], true)
                ? null
                : ($data['target_employee_id'] ?? null);
            $targetEmployee = $targetEmployeeId
                ? Employee::query()->with('department:id,name')->findOrFail($targetEmployeeId)
                : null;
            $targetPicName = $this->employeeLabel($targetEmployee)
                ?? ($data['mutation_type'] === 'return' ? 'Stok Gudang IT' : 'Teknisi IT (Vendor Servis)');

            $mutation = ItAssetMutation::query()->create([
                'document_number' => 'TMP-'.Str::uuid(),
                'asset_id' => $asset->id,
                'mutation_type' => $data['mutation_type'],
                'mutation_date' => $data['mutation_date'],
                'source_location_id' => $asset->location_id,
                'source_location_name' => $asset->location->name,
                'source_employee_id' => $asset->employee_id,
                'source_pic_name' => $this->assetPicLabel($asset),
                'target_location_id' => $targetLocation->id,
                'target_location_name' => $targetLocation->name,
                'target_employee_id' => $targetEmployeeId,
                'target_pic_name' => $targetPicName,
                'condition' => $data['condition'],
                'previous_status' => $asset->status,
                'new_status' => $data['new_status'],
                'reason' => $data['reason'],
                'recorded_by' => $request->user()?->getAuthIdentifier(),
            ]);

            $date = $data['mutation_date'];
            $mutation->update([
                'document_number' => sprintf('MUT/%s/%03d', date('Y/m', strtotime($date)), $mutation->id),
            ]);

            $asset->update([
                'location_id' => $targetLocation->id,
                'employee_id' => $targetEmployeeId,
                'condition' => $data['condition'],
                'status' => $data['new_status'],
            ]);
            ItIpamRecord::query()
                ->where('asset_id', $asset->id)
                ->update(['pic' => $targetPicName]);

            return $mutation;
        });

        return redirect()->route('gmiit.inventaris.index')
            ->with('success', "Mutasi {$mutation->document_number} berhasil dicatat.");
    }

    private function assetRow(ItAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'code' => $asset->asset_code,
            'name' => $asset->name,
            'categoryId' => $asset->category_id,
            'category' => $asset->category->name,
            'serial' => $asset->serial_number,
            'specification' => $asset->specification,
            'locationId' => $asset->location_id,
            'location' => $asset->location->name,
            'employeeId' => $asset->employee_id,
            'pic' => $this->assetPicLabel($asset),
            'vlanId' => $asset->vlan_id,
            'condition' => $asset->condition,
            'status' => $asset->status,
            'mutationCount' => $asset->mutations_count,
            'acquiredAt' => $asset->acquired_at?->format('Y-m-d'),
            'warrantyUntil' => $asset->warranty_until?->format('Y-m-d'),
            'ipAddress' => $asset->ip_address,
            'vlanName' => $asset->vlan
                ? "VLAN {$asset->vlan->vlan_id} · {$asset->vlan->segment_name}"
                : null,
            'reachabilityStatus' => $asset->reachability_status,
            'pingLatencyMs' => $asset->ping_latency_ms,
            'lastCheckedAt' => $asset->last_checked_at?->toIso8601String(),
        ];
    }

    private function validateAssetIp(array $data): void
    {
        if (empty($data['ip_address'])) {
            return;
        }

        $vlan = ItAssetVlan::query()->findOrFail($data['vlan_id']);
        if (! Ipv4Subnet::containsUsableAddress($vlan->subnet_cidr, $data['ip_address'])) {
            throw ValidationException::withMessages([
                'ip_address' => 'Alamat IP harus berada di dalam subnet VLAN dan bukan alamat network/broadcast.',
            ]);
        }
    }

    private function mutationRow(ItAssetMutation $mutation): array
    {
        return [
            'id' => $mutation->id,
            'document' => $mutation->document_number,
            'date' => $mutation->mutation_date?->format('Y-m-d'),
            'assetCode' => $mutation->asset->asset_code,
            'assetName' => $mutation->asset->name,
            'type' => $mutation->mutation_type,
            'sourceLocation' => $mutation->source_location_name,
            'sourcePic' => $mutation->source_pic_name,
            'targetLocation' => $mutation->target_location_name,
            'targetPic' => $mutation->target_pic_name,
            'condition' => $mutation->condition,
            'reason' => $mutation->reason,
        ];
    }

    private function assetPicLabel(ItAsset $asset): string
    {
        return $this->employeeLabel($asset->employee)
            ?? match ($asset->status) {
                'available' => 'Stok Gudang IT',
                'maintenance' => 'Teknisi IT (Vendor Servis)',
                default => 'Tidak ditetapkan',
            };
    }

    private function employeeLabel(?Employee $employee): ?string
    {
        if (! $employee) {
            return null;
        }

        $label = $employee->alias_name ?: $employee->name;
        if ($employee->department?->name) {
            $label .= " ({$employee->department->name})";
        }

        return $label;
    }
}

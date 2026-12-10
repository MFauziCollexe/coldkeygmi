<?php

namespace App\Http\Controllers;

use App\Models\ItAsset;
use App\Models\ItAssetCategory;
use App\Models\ItAssetVlan;
use App\Models\ItIpamRecord;
use App\Support\Ipv4Subnet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ItIpamController extends Controller
{
    public function index()
    {
        $vlans = ItAssetVlan::query()
            ->where('is_active', true)
            ->orderBy('vlan_id')
            ->get(['id', 'vlan_id', 'segment_name', 'subnet_cidr', 'gateway_ip']);
        $vlanIds = $vlans->modelKeys();
        $recordsByVlan = ItIpamRecord::query()
            ->with(['category:id,name'])
            ->whereIn('vlan_id', $vlanIds)
            ->get(['id', 'vlan_id', 'ip_address', 'status', 'category_id', 'asset_id', 'hostname', 'pic', 'mac_address', 'notes'])
            ->groupBy('vlan_id')
            ->map(fn ($records) => $records->keyBy('ip_address'));
        $assetsByVlan = ItAsset::query()
            ->with(['category:id,name', 'employee:id,name'])
            ->whereIn('vlan_id', $vlanIds)
            ->whereNotNull('ip_address')
            ->get(['id', 'vlan_id', 'ip_address', 'category_id', 'employee_id', 'name', 'specification', 'reachability_status'])
            ->groupBy('vlan_id')
            ->map(fn ($assets) => $assets->keyBy('ip_address'));

        $vlans = $vlans->map(function (ItAssetVlan $vlan) use ($recordsByVlan, $assetsByVlan) {
            $prefix = explode('/', $vlan->subnet_cidr)[0];
            $parts = explode('.', $prefix);
            $networkPrefix = count($parts) === 4 ? implode('.', array_slice($parts, 0, 3)) : $prefix;

            $records = [];
            $storedByIp = $recordsByVlan->get($vlan->id, collect());
            $assetsByIp = $assetsByVlan->get($vlan->id, collect());

            for ($host = 1; $host <= 254; $host++) {
                $ip = $networkPrefix.'.'.$host;
                $asset = $assetsByIp->get($ip);
                $record = $storedByIp->get($ip);

                $status = 'available';
                $category = null;
                $assetId = null;
                $hostname = null;
                $pic = null;
                $macAddress = null;
                $notes = null;
                $recordId = null;

                if ($ip === $vlan->gateway_ip) {
                    $status = 'reserved';
                    $hostname = 'Gateway';
                    $notes = 'Gateway VLAN';
                }

                if ($asset) {
                    $status = 'used';
                    $category = $asset->category ? ['id' => $asset->category_id, 'name' => $asset->category->name] : null;
                    $assetId = $asset->id;
                    $hostname = $asset->name;
                    $pic = $asset->employee?->name;
                    $notes = $asset->specification;
                }

                if ($record) {
                    $status = $record->status;
                    $category = $record->category ? ['id' => $record->category_id, 'name' => $record->category->name] : $category;
                    $assetId = $record->asset_id ?? $assetId;
                    $hostname = $record->hostname ?: $hostname;
                    $pic = $record->pic ?: $pic;
                    $macAddress = $record->mac_address;
                    $notes = $record->notes ?: $notes;
                    $recordId = $record->id;
                }

                $records[] = [
                    'id' => $recordId,
                    'ip' => $ip,
                    'status' => $status,
                    'category' => $category,
                    'assetId' => $assetId,
                    'hostname' => $hostname,
                    'pic' => $pic,
                    'macAddress' => $macAddress,
                    'notes' => $notes,
                    'reachabilityStatus' => $asset?->reachability_status,
                ];
            }

            return [
                'id' => $vlan->id,
                'vlanId' => $vlan->vlan_id,
                'name' => $vlan->segment_name,
                'cidr' => $vlan->subnet_cidr,
                'gateway' => $vlan->gateway_ip,
                'records' => $records,
            ];
        });

        $assets = ItAsset::query()
            ->with(['category:id,name', 'location:id,name', 'employee:id,name'])
            ->orderBy('asset_code')
            ->get()
            ->map(fn (ItAsset $asset) => [
                'id' => $asset->id,
                'code' => $asset->asset_code,
                'name' => $asset->name,
                'ipAddress' => $asset->ip_address,
                'categoryId' => $asset->category_id,
                'category' => $asset->category?->name,
                'pic' => $asset->employee?->name,
                'vlanId' => $asset->vlan_id,
                'status' => $asset->status,
            ]);

        return Inertia::render('GMIIT/IPManagement/Index', [
            'subnets' => $vlans,
            'categories' => ItAssetCategory::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'assets' => $assets,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'vlan_id' => ['required', Rule::exists('it_asset_vlans', 'id')->where('is_active', true)],
            'ip_address' => ['required', 'ipv4'],
            'status' => ['required', Rule::in(['available', 'used', 'reserved'])],
            'category_id' => ['nullable', Rule::exists('it_asset_categories', 'id')->where('is_active', true)],
            'asset_id' => ['nullable', Rule::exists('it_assets', 'id')],
            'hostname' => ['nullable', 'string', 'max:255'],
            'pic' => ['nullable', 'string', 'max:255'],
            'mac_address' => ['nullable', 'string', 'max:45'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $vlan = ItAssetVlan::query()->findOrFail($data['vlan_id']);
        if (! Ipv4Subnet::containsUsableAddress($vlan->subnet_cidr, $data['ip_address'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'ip_address' => 'Alamat IP tidak berada dalam subnet yang dipilih.',
            ]);
        }

        DB::transaction(function () use ($data, $vlan): void {
            $existingRecord = ItIpamRecord::query()
                ->where('vlan_id', $vlan->id)
                ->where('ip_address', $data['ip_address'])
                ->first();
            $assetAtAddress = ItAsset::query()
                ->where('vlan_id', $vlan->id)
                ->where('ip_address', $data['ip_address'])
                ->first();
            $previousAssetId = $existingRecord?->asset_id ?? $assetAtAddress?->id;

            if ($data['status'] === 'used' && empty($data['asset_id']) && $assetAtAddress) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'asset_id' => 'Alamat IP ini sudah terhubung ke aset Inventaris IT. Pilih aset tersebut agar datanya tetap tersinkron.',
                ]);
            }

            if ($data['status'] !== 'used') {
                if ($previousAssetId) {
                    ItAsset::query()->whereKey($previousAssetId)->update([
                        'ip_address' => null,
                        'vlan_id' => null,
                        'reachability_status' => 'unknown',
                        'ping_latency_ms' => null,
                        'last_checked_at' => null,
                    ]);
                }

                $data['asset_id'] = null;
                if ($data['status'] === 'available') {
                    $data = array_merge($data, [
                        'category_id' => null,
                        'hostname' => null,
                        'pic' => null,
                        'mac_address' => null,
                        'notes' => null,
                    ]);
                }
            }

            if (! empty($data['asset_id'])) {
                $asset = ItAsset::query()->findOrFail($data['asset_id']);
                $linkedRecord = ItIpamRecord::query()->where('asset_id', $asset->id)->first();
                if (
                    $existingRecord
                    && $existingRecord->id !== $linkedRecord?->id
                    && $existingRecord->status !== 'available'
                    && $existingRecord->asset_id === null
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'ip_address' => 'Alamat IP ini sedang digunakan atau direservasi secara manual di IPAM.',
                    ]);
                }

                if ($previousAssetId && $previousAssetId !== $asset->id) {
                    ItAsset::query()->whereKey($previousAssetId)->update([
                        'ip_address' => null,
                        'vlan_id' => null,
                        'reachability_status' => 'unknown',
                        'ping_latency_ms' => null,
                        'last_checked_at' => null,
                    ]);
                }
                if ($asset->ip_address !== $data['ip_address']) {
                    $asset->update(['ip_address' => $data['ip_address'], 'vlan_id' => $vlan->id]);
                }
                $data['category_id'] = $data['category_id'] ?? $asset->category_id;

                if ($linkedRecord && ((int) $linkedRecord->vlan_id !== (int) $vlan->id || $linkedRecord->ip_address !== $data['ip_address'])) {
                    if ($existingRecord && $existingRecord->id !== $linkedRecord->id) {
                        $existingRecord->delete();
                    }

                    $linkedRecord->update(array_merge($data, [
                        'vlan_id' => $vlan->id,
                        'asset_id' => $asset->id,
                    ]));

                    return;
                }
            }

            ItIpamRecord::query()->updateOrCreate(
                ['vlan_id' => $vlan->id, 'ip_address' => $data['ip_address']],
                array_merge($data, ['asset_id' => $data['asset_id'] ?? null])
            );
        });

        return redirect()->route('gmiit.ip-management.index')
            ->with('success', 'Data alamat IP berhasil disimpan.');
    }

    public function destroy(ItIpamRecord $record)
    {
        if ($record->asset_id) {
            ItAsset::query()
                ->whereKey($record->asset_id)
                ->update([
                    'ip_address' => null,
                    'vlan_id' => null,
                    'reachability_status' => 'unknown',
                    'ping_latency_ms' => null,
                    'last_checked_at' => null,
                ]);
        }

        $record->delete();

        return redirect()->route('gmiit.ip-management.index')
            ->with('success', 'Data IPAM pada slot ini dikembalikan menjadi tersedia.');
    }

    public function destroySlot(Request $request)
    {
        $data = $request->validate([
            'vlan_id' => ['required', Rule::exists('it_asset_vlans', 'id')],
            'ip_address' => ['required', 'ipv4'],
        ]);
        $vlan = ItAssetVlan::query()->findOrFail($data['vlan_id']);

        if ($vlan->gateway_ip === $data['ip_address']) {
            return redirect()->route('gmiit.ip-management.index')
                ->with('error', 'Gateway VLAN tidak dapat dihapus dari alokasi IP.');
        }

        if (! Ipv4Subnet::containsUsableAddress($vlan->subnet_cidr, $data['ip_address'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'ip_address' => 'Alamat IP tidak berada dalam subnet yang dipilih.',
            ]);
        }

        DB::transaction(function () use ($data, $vlan): void {
            $record = ItIpamRecord::query()
                ->where('vlan_id', $vlan->id)
                ->where('ip_address', $data['ip_address'])
                ->lockForUpdate()
                ->first();
            $assetQuery = ItAsset::query()->lockForUpdate();
            if ($record?->asset_id) {
                $assetQuery->whereKey($record->asset_id);
            } else {
                $assetQuery->where('vlan_id', $vlan->id)
                    ->where('ip_address', $data['ip_address']);
            }
            $asset = $assetQuery->first();

            if ($asset && (int) $asset->vlan_id === (int) $vlan->id && $asset->ip_address === $data['ip_address']) {
                $asset->update([
                    'ip_address' => null,
                    'vlan_id' => null,
                    'reachability_status' => 'unknown',
                    'ping_latency_ms' => null,
                    'last_checked_at' => null,
                ]);
            }

            $record?->delete();
        });

        return redirect()->route('gmiit.ip-management.index')
            ->with('success', 'Alokasi IP berhasil dihapus.');
    }
}

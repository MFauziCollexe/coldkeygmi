<?php

namespace App\Http\Controllers;

use App\Models\ItAssetCategory;
use App\Models\ItAssetLocation;
use App\Models\ItAssetVlan;
use App\Support\Ipv4Subnet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ItInventoryMasterDataController extends Controller
{
    private const TYPES = ['category', 'location', 'vlan'];

    public function index()
    {
        $masters = collect();

        foreach ([
            'category' => ItAssetCategory::query()
                ->select(['id', 'code', 'asset_code_prefix', 'name', 'depreciation_years', 'is_active'])
                ->orderBy('code')
                ->get(),
            'location' => ItAssetLocation::query()
                ->select(['id', 'code', 'name', 'floor_zone', 'pic_area_label', 'is_active'])
                ->orderBy('code')
                ->get(),
            'vlan' => ItAssetVlan::query()
                ->select([
                    'id', 'vlan_id', 'segment_name', 'subnet_cidr', 'gateway_ip',
                    'dhcp_start_ip', 'dhcp_end_ip', 'purpose', 'is_active',
                ])
                ->orderBy('vlan_id')
                ->get(),
        ] as $type => $records) {
            foreach ($records as $record) {
                $masters->push($this->toMasterRow($type, $record));
            }
        }

        return Inertia::render('MasterData/ItInventory/Index', [
            'masters' => $masters->values(),
        ]);
    }

    public function store(Request $request)
    {
        $type = (string) $request->input('type');
        abort_unless(in_array($type, self::TYPES, true), 404);

        $data = $request->validate($this->rulesFor($type));
        if ($type === 'vlan') {
            $this->validateVlanNetwork($data);
        }
        unset($data['type']);

        $model = $this->modelFor($type);
        $model::create($data);

        return redirect()->route('it-inventory-master.index')
            ->with('success', 'Master data berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, int $id)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $model = $this->modelFor($type);
        $record = $model::query()->findOrFail($id);
        $data = $request->validate($this->rulesFor($type, $record));
        if ($type === 'vlan') {
            $this->validateVlanNetwork($data);
        }
        unset($data['type']);

        $record->update($data);

        return redirect()->route('it-inventory-master.index')
            ->with('success', 'Master data berhasil diperbarui.');
    }

    public function destroy(string $type, int $id)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $model = $this->modelFor($type);
        $record = $model::query()->findOrFail($id);
        $usageCount = $this->usageCount($record);
        if ($usageCount > 0) {
            return redirect()->route('it-inventory-master.index')
                ->with('error', "Master data masih digunakan oleh {$usageCount} aset dan tidak dapat dihapus.");
        }

        $record->delete();

        return redirect()->route('it-inventory-master.index')
            ->with('success', 'Master data berhasil dihapus.');
    }

    private function rulesFor(string $type, ?Model $record = null): array
    {
        $rules = [
            'type' => ['required', Rule::in([$type])],
            'is_active' => ['required', 'boolean'],
        ];

        if ($type === 'category') {
            return array_merge($rules, [
                'code' => ['required', 'string', 'max:40', $this->uniqueRule('it_asset_categories', 'code', $record)],
                'asset_code_prefix' => ['required', 'string', 'max:30', $this->uniqueRule('it_asset_categories', 'asset_code_prefix', $record)],
                'name' => ['required', 'string', 'max:120', $this->uniqueRule('it_asset_categories', 'name', $record)],
                'depreciation_years' => ['required', 'integer', 'between:1,50'],
            ]);
        }

        if ($type === 'location') {
            return array_merge($rules, [
                'code' => ['required', 'string', 'max:40', $this->uniqueRule('it_asset_locations', 'code', $record)],
                'name' => ['required', 'string', 'max:120', $this->uniqueRule('it_asset_locations', 'name', $record)],
                'floor_zone' => ['required', 'string', 'max:80'],
                'pic_area_label' => ['nullable', 'string', 'max:120'],
            ]);
        }

        return array_merge($rules, [
            'vlan_id' => ['required', 'integer', 'between:1,4094', $this->uniqueRule('it_asset_vlans', 'vlan_id', $record)],
            'segment_name' => ['required', 'string', 'max:120'],
            'subnet_cidr' => [
                'required',
                'string',
                'max:43',
                'regex:/^(?:(?:25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])\\.){3}(?:25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])\\/(?:[0-9]|[12][0-9]|3[0-2])$/',
                $this->uniqueRule('it_asset_vlans', 'subnet_cidr', $record),
            ],
            'gateway_ip' => ['required', 'ipv4'],
            'dhcp_start_ip' => ['nullable', 'ipv4'],
            'dhcp_end_ip' => ['nullable', 'ipv4'],
            'purpose' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function validateVlanNetwork(array $data): void
    {
        if (!Ipv4Subnet::isNetworkAddress($data['subnet_cidr'])) {
            throw ValidationException::withMessages([
                'subnet_cidr' => 'Masukkan alamat network, bukan alamat host, untuk subnet CIDR.',
            ]);
        }

        $start = $data['dhcp_start_ip'] ?? null;
        $end = $data['dhcp_end_ip'] ?? null;

        if ((bool) $start !== (bool) $end) {
            $field = $start ? 'dhcp_end_ip' : 'dhcp_start_ip';
            throw ValidationException::withMessages([
                $field => 'Isi kedua alamat awal dan akhir DHCP, atau kosongkan keduanya.',
            ]);
        }

        foreach ([
            'gateway_ip' => $data['gateway_ip'],
            'dhcp_start_ip' => $start,
            'dhcp_end_ip' => $end,
        ] as $field => $ip) {
            if (!$ip) {
                continue;
            }

            if (!Ipv4Subnet::containsUsableAddress($data['subnet_cidr'], $ip)) {
                throw ValidationException::withMessages([
                    $field => 'Alamat harus berada di dalam subnet dan bukan alamat network/broadcast.',
                ]);
            }
        }

        if ($start && ip2long($start) > ip2long($end)) {
            throw ValidationException::withMessages([
                'dhcp_end_ip' => 'Alamat akhir DHCP harus sama dengan atau lebih besar dari alamat awal.',
            ]);
        }

        if ($start && ip2long($data['gateway_ip']) >= ip2long($start) && ip2long($data['gateway_ip']) <= ip2long($end)) {
            throw ValidationException::withMessages([
                'gateway_ip' => 'Gateway tidak boleh berada di dalam rentang DHCP.',
            ]);
        }
    }

    private function uniqueRule(string $table, string $column, ?Model $record)
    {
        $rule = Rule::unique($table, $column);

        return $record ? $rule->ignore($record->getKey()) : $rule;
    }

    private function modelFor(string $type): string
    {
        return match ($type) {
            'category' => ItAssetCategory::class,
            'location' => ItAssetLocation::class,
            'vlan' => ItAssetVlan::class,
            default => abort(404),
        };
    }

    private function usageCount(Model $record): int
    {
        if (!Schema::hasTable('it_assets')) {
            return 0;
        }

        return $record->assets()->count();
    }

    private function toMasterRow(string $type, Model $record): array
    {
        if ($type === 'category') {
            $details = "{$record->asset_code_prefix} • {$record->depreciation_years} tahun penyusutan";
            $form = $record->only(['code', 'asset_code_prefix', 'name', 'depreciation_years', 'is_active']);
            $code = $record->code;
            $name = $record->name;
        } elseif ($type === 'location') {
            $details = $record->floor_zone;
            if ($record->pic_area_label) {
                $details .= " • PIC Area: {$record->pic_area_label}";
            }
            $form = $record->only(['code', 'name', 'floor_zone', 'pic_area_label', 'is_active']);
            $code = $record->code;
            $name = $record->name;
        } else {
            $details = "{$record->subnet_cidr} • Gateway: {$record->gateway_ip}";
            if ($record->dhcp_start_ip && $record->dhcp_end_ip) {
                $details .= " • DHCP: {$record->dhcp_start_ip} - {$record->dhcp_end_ip}";
            }
            $form = $record->only([
                'vlan_id',
                'segment_name',
                'subnet_cidr',
                'gateway_ip',
                'dhcp_start_ip',
                'dhcp_end_ip',
                'purpose',
                'is_active',
            ]);
            $code = "VLAN {$record->vlan_id}";
            $name = $record->segment_name;
        }

        return [
            'id' => $record->getKey(),
            'type' => $type,
            'type_label' => match ($type) {
                'category' => 'Kategori Aset',
                'location' => 'Lokasi/Ruangan',
                default => 'VLAN/Subnet',
            },
            'code' => $code,
            'name' => $name,
            'details' => $details,
            'usage_count' => $this->usageCount($record),
            'is_active' => (bool) $record->is_active,
            'form' => $form,
        ];
    }
}

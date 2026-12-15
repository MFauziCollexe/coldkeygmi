<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\ModulePermission;
use App\Models\Position;
use App\Models\User;
use App\Support\AccessRuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccessRuleController extends Controller
{
    public function index(AccessRuleService $accessRules): Response
    {
        return Inertia::render('ControlPanel/AccessRules', [
            'modules' => $accessRules->modules(),
            'defaultModules' => $accessRules->defaultModules(),
            'overrideMeta' => $accessRules->overrideMeta(),
            'auditTrail' => $accessRules->auditTrail(),
            'departmentCodes' => Department::query()
                ->active()
                ->orderBy('code')
                ->get(['code', 'name'])
                ->map(fn (Department $department) => [
                    'code' => (string) $department->code,
                    'name' => (string) $department->name,
                ])
                ->values()
                ->all(),
            'positionCodes' => Position::query()
                ->active()
                ->orderBy('code')
                ->get(['code', 'name'])
                ->map(fn (Position $position) => [
                    'code' => (string) $position->code,
                    'name' => (string) $position->name,
                ])
                ->values()
                ->all(),
            'registeredUsers' => User::query()
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'status'])
                ->map(fn (User $user) => [
                    'id' => (int) $user->id,
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'status' => (string) $user->status,
                ])
                ->all(),
            'sessionTimeoutExemptUserIds' => ModulePermission::query()
                ->whereIn('module_key', [
                    User::SESSION_TIMEOUT_EXEMPT_PERMISSION,
                    str_replace('.', '_', User::SESSION_TIMEOUT_EXEMPT_PERMISSION),
                ])
                ->distinct()
                ->pluck('user_id')
                ->map(fn ($userId): int => (int) $userId)
                ->values()
                ->all(),
        ]);
    }

    public function saveSessionTimeoutExemptions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_ids' => ['present', 'array'],
            'user_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);
        $userIds = array_values(array_unique(array_map('intval', $data['user_ids'])));
        $permissionKeys = [
            User::SESSION_TIMEOUT_EXEMPT_PERMISSION,
            str_replace('.', '_', User::SESSION_TIMEOUT_EXEMPT_PERMISSION),
        ];

        DB::transaction(function () use ($permissionKeys, $userIds): void {
            ModulePermission::query()->whereIn('module_key', $permissionKeys)->delete();

            foreach ($userIds as $userId) {
                ModulePermission::query()->create([
                    'user_id' => $userId,
                    'module_key' => User::SESSION_TIMEOUT_EXEMPT_PERMISSION,
                ]);
            }
        });

        return redirect()->route('control.access-rules')
            ->with('success', 'Pengecualian logout otomatis berhasil disimpan.');
    }

    public function save(Request $request, AccessRuleService $accessRules): RedirectResponse
    {
        $beforeModules = $accessRules->modules();
        $beforeOverrides = $accessRules->overrideModules();
        $data = $request->validate([
            'modules' => ['required', 'array'],
        ]);

        foreach ($data['modules'] as $moduleKey => $config) {
            if (!is_array($config)) {
                continue;
            }

            foreach ([['scopes', 'scope'], ['abilities', 'ability'], ['settings', 'setting'], ['template_permissions', 'template permission']] as [$section, $label]) {
                if (!isset($config[$section]) || !is_array($config[$section])) {
                    continue;
                }

                foreach ($config[$section] as $itemKey => $item) {
                    if (!is_string($itemKey) || trim($itemKey) === '') {
                        throw ValidationException::withMessages([
                            'modules' => "Module \"{$moduleKey}\" memiliki {$label} dengan key kosong. Perbaiki di editor sebelum menyimpan.",
                        ]);
                    }
                }
            }
        }

        $modules = collect($data['modules'])
            ->filter(fn ($config, $moduleKey) => is_string($moduleKey) && trim($moduleKey) !== '' && is_array($config))
            ->map(function (array $config) {
                $nextConfig = [];

                if (isset($config['scopes']) && is_array($config['scopes'])) {
                    $nextConfig['scopes'] = collect($config['scopes'])
                        ->filter(fn ($scopeConfig, $scopeKey) => is_string($scopeKey) && trim($scopeKey) !== '' && is_array($scopeConfig))
                        ->map(fn ($scopeConfig) => $scopeConfig)
                        ->all();
                }

                if (isset($config['abilities']) && is_array($config['abilities'])) {
                    $nextConfig['abilities'] = collect($config['abilities'])
                        ->filter(fn ($abilityConfig, $abilityKey) => is_string($abilityKey) && trim($abilityKey) !== '' && is_array($abilityConfig))
                        ->map(fn ($abilityConfig) => $abilityConfig)
                        ->all();
                }

                if (isset($config['settings']) && is_array($config['settings'])) {
                    $nextConfig['settings'] = collect($config['settings'])
                        ->filter(fn ($settingValue, $settingKey) => is_string($settingKey) && trim($settingKey) !== '')
                        ->map(function ($settingValue, string $settingKey) {
                            if ($settingKey === 'late_tolerance_minutes') {
                                return max(0, (int) $settingValue);
                            }

                            return is_bool($settingValue) || is_int($settingValue) || is_float($settingValue) || is_string($settingValue) || $settingValue === null
                                ? $settingValue
                                : (string) json_encode($settingValue, JSON_UNESCAPED_SLASHES);
                        })
                        ->all();
                }

                if (isset($config['template_permissions']) && is_array($config['template_permissions'])) {
                    $nextConfig['template_permissions'] = collect($config['template_permissions'])
                        ->filter(fn ($templateConfig, $templateKey) => is_string($templateKey) && trim($templateKey) !== '' && is_array($templateConfig))
                        ->map(function (array $templateConfig) {
                            return collect($templateConfig)
                                ->filter(fn ($rules, $actionKey) => is_string($actionKey) && trim($actionKey) !== '' && is_array($rules))
                                ->map(fn ($rules) => array_values(array_filter($rules, fn ($rule) => is_array($rule) || is_string($rule))))
                                ->all();
                        })
                        ->all();
                }

                return $nextConfig;
            })
            ->all();

        $accessRules->saveOverrides($modules);
        $accessRules->logAudit(
            $request->user(),
            'save',
            $beforeModules,
            $accessRules->modules(),
            $beforeOverrides,
            $accessRules->overrideModules()
        );

        return redirect()->route('control.access-rules')->with('success', 'Access rule overrides berhasil disimpan.');
    }

    public function reset(Request $request, AccessRuleService $accessRules): RedirectResponse
    {
        $beforeModules = $accessRules->modules();
        $beforeOverrides = $accessRules->overrideModules();
        $accessRules->resetOverrides();
        $accessRules->logAudit(
            $request->user(),
            'reset',
            $beforeModules,
            $accessRules->modules(),
            $beforeOverrides,
            $accessRules->overrideModules()
        );

        return redirect()->route('control.access-rules')->with('success', 'Access rule overrides berhasil direset ke default.');
    }

    public function rollback(Request $request, AccessRuleService $accessRules): RedirectResponse
    {
        $data = $request->validate([
            'audit_id' => ['required', 'string'],
        ]);

        $beforeModules = $accessRules->modules();
        $beforeOverrides = $accessRules->overrideModules();

        if (!$accessRules->rollbackToAudit($data['audit_id'])) {
            return redirect()->route('control.access-rules')->with('error', 'Audit trail tidak ditemukan atau belum punya snapshot rollback.');
        }

        $accessRules->logAudit(
            $request->user(),
            'rollback',
            $beforeModules,
            $accessRules->modules(),
            $beforeOverrides,
            $accessRules->overrideModules()
        );

        return redirect()->route('control.access-rules')->with('success', 'Access rule berhasil dikembalikan ke versi audit terpilih.');
    }
}

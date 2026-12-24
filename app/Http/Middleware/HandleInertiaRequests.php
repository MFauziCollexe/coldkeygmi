<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Support\AccessRuleService;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        // In local dev with Vite HMR (`public/hot` present), asset version can churn and cause
        // Inertia to respond 409 (Conflict) to force a reload. Returning null disables the
        // version check so navigation doesn't get stuck on 409s while developing.
        if (app()->environment('local') && file_exists(public_path('hot'))) {
            return null;
        }

        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'login_as_url' => fn () => $request->session()->get('login_as_url'),
            ],
            'auth' => [
                'user' => fn () => $this->sharedUser($user),
                'is_admin' => fn () => $user ? $user->isAdmin() : false,
                // This list is for menu visibility only; secure every action with backend middleware or policies.
                'module_permissions' => fn () => $user
                    ? $user->modulePermissions()->distinct()->pluck('module_key')->values()->all()
                    : [],
                'impersonation' => fn () => $request->session()->get('impersonation'),
                'hr_access' => fn () => $this->sharedHrAccess($user),
                'hide_navbar' => fn () => $user
                    ? app(AccessRuleService::class)->allows($user, 'cold_chain_dashboard', 'hide_navbar')
                    : false,
                'session_timeout_exempt' => fn () => $user
                    ? $user->hasModulePermission(\App\Models\User::SESSION_TIMEOUT_EXEMPT_PERMISSION)
                    : false,
                'session_heartbeat_url' => fn () => $user ? route('session.heartbeat') : null,
                'notifications' => fn () => $this->sharedNotifications($user),
            ],
            'roster_config' => fn () => [
                'schedules' => [
                    'office' => [
                        'default_hours' => config('roster.schedules.office.default_hours'),
                        'force_off_days' => config('roster.schedules.office.force_off_days'),
                    ],
                ],
            ],
        ];
    }

    protected function sharedNotifications($user): array
    {
        if (!$user) {
            return [
                'items' => [],
                'unread_count' => 0,
            ];
        }

        $notifications = $user->notifications()
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($notification) => [
                'id' => $notification->id,
                'data' => $notification->data,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ]);

        return [
            'items' => $notifications->values()->all(),
            'unread_count' => $user->unreadNotifications()->count(),
        ];
    }

    protected function sharedUser($user): ?array
    {
        if (!$user) {
            return null;
        }

        $user->loadMissing([
            'position:id,name,code',
            'department:id,name,code',
            'employee:id,user_id,alias_name,name',
        ]);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'alias_name' => $user->employee?->alias_name ?: $user->employee?->name,
            'email' => $user->email,
            'position' => $user->position ? [
                'id' => $user->position->id,
                'name' => $user->position->name,
                'code' => $user->position->code,
            ] : null,
            'department' => $user->department ? [
                'id' => $user->department->id,
                'name' => $user->department->name,
                'code' => $user->department->code,
            ] : null,
        ];
    }

    protected function sharedHrAccess($user): array
    {
        if (!$user) {
            return [
                'attendance_log' => false,
                'overtime' => false,
            ];
        }

        $canViewAllHrData = app(AccessRuleService::class)->canViewAllHrData($user);
        $hasEmployeeProfile = $user->employee()->exists();

        return [
            'attendance_log' => $canViewAllHrData || $hasEmployeeProfile,
            'overtime' => $canViewAllHrData || $hasEmployeeProfile,
        ];
    }
}

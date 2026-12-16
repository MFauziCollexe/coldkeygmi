<?php

namespace App\Http\Controllers;

use App\Models\ColdChainActivity;
use App\Models\ColdChainRepackShift;
use App\Models\Customer;
use App\Models\User;
use App\Services\OdooApprovalSubjectService;
use App\Support\AccessRuleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use RuntimeException;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $accessRules = app(AccessRuleService::class);
        $user = $request->user();
        $customerIds = $this->assignedCustomerIds($user);
        $canViewDashboard = $accessRules->allows($user, 'cold_chain_dashboard', 'view');
        $dashboardAccess = [
            'view' => $canViewDashboard,
            'createInbound' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'create_inbound'),
            'createOutbound' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'create_outbound'),
            'createRepack' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'create_repack'),
            'manageActivities' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'manage_activities'),
            'manageRepackShifts' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'manage_repack_shifts'),
            'viewRepackSchedule' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'view_repack_schedule'),
            'hideSearch' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'hide_search'),
            'hideActivityFilter' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'hide_activity_filter'),
            'hideStatusFilter' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'hide_status_filter'),
        ];

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $date = $validated['date'] ?? now()->toDateString();

        if (!$canViewDashboard) {
            return Inertia::render('Dashboard', [
                'customers' => [],
                'activities' => [],
                'repackShifts' => [],
                'dashboardAccess' => $dashboardAccess,
                'filters' => ['date' => $date],
                'approvalSubjectsUrl' => route('dashboard.approval-subjects'),
                'activityRefreshUrl' => route('dashboard.cold-chain-activities.refresh'),
            ]);
        }

        $activities = $this->activitiesForDate($date, $customerIds);

        $repackShifts = $dashboardAccess['viewRepackSchedule']
            ? ColdChainRepackShift::query()
                ->whereDate('shift_date', $date)
                ->when($customerIds !== null, fn ($query) => $query->whereIn('customer_id', $customerIds))
                ->orderBy('shift_number')
                ->orderBy('id')
                ->get()
                ->map(fn (ColdChainRepackShift $shift) => [
                    'id' => $shift->id,
                    'shiftDate' => $shift->shift_date->toDateString(),
                    'customerId' => $shift->customer_id,
                    'customerName' => $shift->customer_name,
                    'approvalSubject' => $shift->approval_subject,
                    'job' => $shift->job,
                    'item' => $shift->item,
                    'shiftNumber' => $shift->shift_number,
                    'startTime' => $this->formatTime($shift->start_time),
                    'endTime' => $this->formatTime($shift->end_time),
                    'pic' => $shift->pic,
                    'status' => $shift->status,
                    'docScanStatus' => $shift->doc_scan_status,
                ])
            : collect();

        return Inertia::render('Dashboard', [
            'customers' => Customer::query()
                ->where('is_active', true)
                ->when($customerIds !== null, fn ($query) => $query->whereIn('id', $customerIds))
                ->orderBy('name')
                ->get(['id', 'name', 'customers_id_odoo'])
                ->map(fn (Customer $customer) => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'odooId' => $customer->customers_id_odoo,
                ]),
            'activities' => $activities,
            'repackShifts' => $repackShifts,
            'dashboardAccess' => $dashboardAccess,
            'filters' => ['date' => $date],
            'approvalSubjectsUrl' => route('dashboard.approval-subjects'),
            'activityRefreshUrl' => route('dashboard.cold-chain-activities.refresh'),
        ]);
    }

    public function refreshActivities(Request $request)
    {
        $this->ensureDashboardView($request);
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $date = $validated['date'] ?? now()->toDateString();

        return response()->json([
            'data' => $this->activitiesForDate($date, $this->assignedCustomerIds($request->user())),
        ]);
    }

    public function approvalSubjects(Request $request)
    {
        $this->ensureDashboardView($request);

        try {
            $approvalSubjects = app(OdooApprovalSubjectService::class);
            $customerIds = $this->assignedCustomerIds($request->user());
            $options = $request->boolean('refresh')
                ? $approvalSubjects->refreshOptions()
                : $approvalSubjects->options();

            if ($customerIds !== null) {
                $odooCustomerIds = Customer::query()
                    ->whereIn('id', $customerIds)
                    ->whereNotNull('customers_id_odoo')
                    ->pluck('customers_id_odoo')
                    ->map(static fn ($id): string => trim((string) $id))
                    ->filter()
                    ->all();
                $options = array_values(array_filter(
                    $options,
                    static fn (array $option): bool => $option['contactId'] !== null
                        && in_array((string) $option['contactId'], $odooCustomerIds, true),
                ));
            }

            return response()->json([
                'data' => $options,
            ]);
        } catch (RuntimeException $exception) {
            Log::error('Failed to load Odoo approval subjects for Dashboard.', [
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'Approval Subject dari Odoo tidak dapat dimuat. Silakan coba lagi.',
            ], 503);
        }
    }

    public function storeActivity(Request $request)
    {
        $this->ensureDashboardView($request);
        $data = $this->validateActivity($request);
        $data = $this->normalizeActivityDateTime($data);
        $this->ensureDashboardAbility($request, 'create_' . $data['activity_type']);

        $customer = $this->findAccessibleCustomer($request->user(), (int) $data['customer_id']);

        ColdChainActivity::query()->create([
            ...$data,
            'customer_name' => $customer->name,
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('dashboard', ['date' => $data['activity_date']])
            ->with('success', 'Aktivitas Inbound/Outbound berhasil dicatat.');
    }

    public function updateActivity(Request $request, ColdChainActivity $activity)
    {
        $this->ensureDashboardAbility($request, 'manage_activities');
        $this->ensureActivityBelongsToUser($request->user(), $activity);
        $data = $this->validateActivity($request);
        $data = $this->normalizeActivityDateTime($data);

        $customer = $this->findAccessibleCustomer($request->user(), (int) $data['customer_id']);

        $activity->update([
            ...$data,
            'customer_name' => $customer->name,
        ]);

        return redirect()->route('dashboard', ['date' => $data['activity_date']]);
    }

    public function destroyActivity(Request $request, ColdChainActivity $activity)
    {
        $this->ensureDashboardAbility($request, 'manage_activities');
        $this->ensureActivityBelongsToUser($request->user(), $activity);
        $date = $activity->activity_date->toDateString();
        $activity->delete();

        return redirect()->route('dashboard', ['date' => $date]);
    }

    private function validateActivity(Request $request): array
    {
        $data = $request->validate([
            'activity_date' => ['required', 'date_format:Y-m-d'],
            'activity_type' => ['required', Rule::in(['inbound', 'outbound'])],
            'loading_status' => ['required', Rule::in(['belum_merapat', 'waiting_loading', 'loading', 'done', 'cancel', 'next_day'])],
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('is_active', true)],
            'vehicle_number' => ['nullable', 'string', 'max:100'],
            'container_number' => ['nullable', 'string', 'max:100'],
            'driver' => ['nullable', 'string', 'max:150'],
            'loading_start' => ['nullable', 'date_format:H:i'],
            'loading_finish' => ['nullable', 'date_format:H:i'],
            'arrival_time' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'destination' => ['nullable', 'required_if:activity_type,outbound', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'approval_subject' => ['nullable', 'string', 'max:255'],
            'change_plan' => ['nullable', Rule::in(['cancel', 'next_day'])],
            'doc_scan_status' => ['required', Rule::in(['pending', 'done_scan_upload'])],
            'pallet_count' => ['required', 'integer', 'min:0'],
            'net_weight_kg' => ['required', 'numeric', 'min:0', 'max:99999999999'],
        ]);

        $data['loading_status'] = $this->resolveLoadingStatus(
            $data['approval_subject'] ?? null,
            $data['loading_start'] ?? null,
            $data['loading_finish'] ?? null,
            $data['loading_status'],
        );

        return $data;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function activitiesForDate(string $date, ?array $customerIds = null): array
    {
        return ColdChainActivity::query()
            ->whereDate('activity_date', $date)
            ->when($customerIds !== null, fn ($query) => $query->whereIn('customer_id', $customerIds))
            ->orderByRaw("CASE WHEN activity_type = 'outbound' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get()
            ->map(fn (ColdChainActivity $activity) => $this->activityData($activity))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function activityData(ColdChainActivity $activity): array
    {
        $hasApprovalSubject = trim((string) $activity->approval_subject) !== '';
        $loadingStart = $this->formatTime($activity->loading_start);
        $loadingFinish = $this->formatTime($activity->loading_finish);

        if (!$hasApprovalSubject) {
            $loadingStart ??= $this->formatTime($activity->start_process);
            $loadingFinish ??= $this->formatTime($activity->end_process);
        }

        $loadingStatus = $this->resolveLoadingStatus(
            $activity->approval_subject,
            $loadingStart,
            $loadingFinish,
            $activity->loading_status,
        );

        return [
            'id' => $activity->id,
            'activityDate' => $activity->activity_date->toDateString(),
            'activityType' => $activity->activity_type,
            'customerId' => $activity->customer_id,
            'customerName' => $activity->customer_name,
            'vehicleNumber' => $activity->vehicle_number,
            'containerNumber' => $activity->container_number,
            'driver' => $activity->driver,
            'loadingStart' => $loadingStart,
            'loadingFinish' => $loadingFinish,
            'arrivalTime' => $this->formatDateTime($activity->arrival_time),
            'destination' => $activity->destination,
            'remarks' => $activity->remarks,
            'approvalSubject' => $activity->approval_subject,
            'loadingStatus' => $loadingStatus,
            'changePlan' => $activity->change_plan,
            'docScanStatus' => $activity->doc_scan_status,
            'palletCount' => $activity->pallet_count,
            'netWeightKg' => (float) $activity->net_weight_kg,
        ];
    }

    public function storeRepackShift(Request $request)
    {
        $this->ensureDashboardAbility($request, 'create_repack');
        $data = $this->validateRepackShift($request);

        $customer = Customer::query()
            ->where('is_active', true)
            ->whereRaw('LOWER(name) = ?', ['citra rasa makmur investindo'])
            ->firstOrFail();
        $customer = $this->findAccessibleCustomer($request->user(), (int) $customer->id);
        $data['customer_id'] = $customer->id;
        unset($data['approval_subject']);

        ColdChainRepackShift::query()->create([
            ...$data,
            'customer_name' => $customer->name,
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('dashboard', ['date' => $data['shift_date']])
            ->with('success', 'Jadwal Re-pack berhasil dicatat.');
    }

    public function updateRepackShift(Request $request, ColdChainRepackShift $shift)
    {
        $this->ensureDashboardAbility($request, 'manage_repack_shifts');
        $this->ensureCustomerRecordBelongsToUser($request->user(), $shift->customer_id);
        $data = $this->validateRepackShift($request);
        $data['customer_id'] = $shift->customer_id;
        unset($data['approval_subject']);

        $shift->update([
            ...$data,
            'customer_name' => $shift->customer_name,
        ]);

        return redirect()->route('dashboard', ['date' => $data['shift_date']]);
    }

    public function destroyRepackShift(Request $request, ColdChainRepackShift $shift)
    {
        $this->ensureDashboardAbility($request, 'manage_repack_shifts');
        $this->ensureCustomerRecordBelongsToUser($request->user(), $shift->customer_id);
        $date = $shift->shift_date->toDateString();
        $shift->delete();

        return redirect()->route('dashboard', ['date' => $date]);
    }

    private function validateRepackShift(Request $request): array
    {
        return $request->validate([
            'shift_date' => ['required', 'date_format:Y-m-d'],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('is_active', true)],
            'job' => ['required', 'string', 'max:100'],
            'item' => ['required', 'string', 'max:255'],
            'shift_number' => ['required', 'integer', 'min:1', 'max:3'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'pic' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['waiting', 'in_progress', 'done'])],
            'doc_scan_status' => ['required', Rule::in(['pending', 'done_scan_upload'])],
        ]);
    }

    private function ensureDashboardAbility(Request $request, string $ability): void
    {
        $this->ensureDashboardView($request);
        abort_unless(
            app(AccessRuleService::class)->allows($request->user(), 'cold_chain_dashboard', $ability),
            403
        );
    }

    private function ensureDashboardView(Request $request): void
    {
        abort_unless(
            app(AccessRuleService::class)->allows($request->user(), 'cold_chain_dashboard', 'view'),
            403
        );
    }

    /**
     * A null result means the user is not customer-scoped; an empty array means no assigned customers.
     *
     * @return array<int, int>|null
     */
    private function assignedCustomerIds(?User $user): ?array
    {
        if (!$user || !$user->is_customer_user) {
            return null;
        }

        $customerIds = $user->customers()->pluck('customers.id')->map(static fn ($id): int => (int) $id)->all();
        if ($customerIds === [] && $user->customer_id !== null) {
            $customerIds[] = (int) $user->customer_id;
        }

        return array_values(array_unique($customerIds));
    }

    private function findAccessibleCustomer(User $user, int $customerId): Customer
    {
        $customerIds = $this->assignedCustomerIds($user);

        return Customer::query()
            ->where('is_active', true)
            ->when($customerIds !== null, fn ($query) => $query->whereIn('id', $customerIds))
            ->findOrFail($customerId);
    }

    private function ensureActivityBelongsToUser(User $user, ColdChainActivity $activity): void
    {
        $this->ensureCustomerRecordBelongsToUser($user, $activity->customer_id);
    }

    private function ensureCustomerRecordBelongsToUser(User $user, ?int $customerId): void
    {
        $customerIds = $this->assignedCustomerIds($user);
        abort_unless(
            $customerIds === null || ($customerId !== null && in_array((int) $customerId, $customerIds, true)),
            404,
        );
    }
    private function formatTime(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i');
        }

        return is_string($value) && trim($value) !== '' ? substr($value, 0, 5) : null;
    }

    private function resolveLoadingStatus(?string $approvalSubject, ?string $loadingStart, ?string $loadingFinish, string $currentStatus): string
    {
        if (in_array($currentStatus, ['cancel', 'next_day'], true)) {
            return $currentStatus;
        }

        if (trim((string) $approvalSubject) === '') {
            return $currentStatus === 'waiting_loading' ? 'belum_merapat' : $currentStatus;
        }

        if ($loadingStart !== null && $loadingFinish !== null) {
            return 'done';
        }

        return $loadingStart !== null ? 'loading' : 'waiting_loading';
    }

    private function formatDateTime(mixed $value): ?string
    {
        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d\TH:i') : null;
    }

    private function normalizeActivityDateTime(array $data): array
    {
        if (isset($data['arrival_time']) && $data['arrival_time'] !== '') {
            $data['arrival_time'] = str_replace('T', ' ', $data['arrival_time']) . ':00';
        }

        return $data;
    }
}

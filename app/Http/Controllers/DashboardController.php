<?php

namespace App\Http\Controllers;

use App\Models\ColdChainActivity;
use App\Models\ColdChainRepackShift;
use App\Models\Customer;
use App\Support\AccessRuleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $accessRules = app(AccessRuleService::class);
        $user = $request->user();
        $canViewDashboard = $accessRules->allows($user, 'cold_chain_dashboard', 'view');
        $dashboardAccess = [
            'view' => $canViewDashboard,
            'createInbound' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'create_inbound'),
            'createOutbound' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'create_outbound'),
            'createRepack' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'create_repack'),
            'manageActivities' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'manage_activities'),
            'manageRepackShifts' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'manage_repack_shifts'),
            'viewRepackSchedule' => $canViewDashboard && $accessRules->allows($user, 'cold_chain_dashboard', 'view_repack_schedule'),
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
            ]);
        }

        $activities = ColdChainActivity::query()
            ->whereDate('activity_date', $date)
            ->orderByRaw("CASE WHEN activity_type = 'outbound' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get()
            ->map(fn (ColdChainActivity $activity) => [
                'id' => $activity->id,
                'activityDate' => $activity->activity_date->toDateString(),
                'activityType' => $activity->activity_type,
                'customerId' => $activity->customer_id,
                'customerName' => $activity->customer_name,
                'vehicleNumber' => $activity->vehicle_number,
                'driver' => $activity->driver,
                'loadingStart' => $this->formatTime($activity->loading_start),
                'loadingFinish' => $this->formatTime($activity->loading_finish),
                'destination' => $activity->destination,
                'remarks' => $activity->remarks,
                'loadingStatus' => $activity->loading_status,
                'docScanStatus' => $activity->doc_scan_status,
                'palletCount' => $activity->pallet_count,
                'netWeightKg' => (float) $activity->net_weight_kg,
            ]);

        $repackShifts = $dashboardAccess['viewRepackSchedule']
            ? ColdChainRepackShift::query()
                ->whereDate('shift_date', $date)
                ->orderBy('shift_number')
                ->orderBy('id')
                ->get()
                ->map(fn (ColdChainRepackShift $shift) => [
                    'id' => $shift->id,
                    'shiftDate' => $shift->shift_date->toDateString(),
                    'customerId' => $shift->customer_id,
                    'customerName' => $shift->customer_name,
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
                ->orderBy('name')
                ->get(['id', 'name']),
            'activities' => $activities,
            'repackShifts' => $repackShifts,
            'dashboardAccess' => $dashboardAccess,
            'filters' => ['date' => $date],
        ]);
    }

    public function storeActivity(Request $request)
    {
        $this->ensureDashboardView($request);
        $data = $this->validateActivity($request);
        $this->ensureDashboardAbility($request, 'create_' . $data['activity_type']);

        $customer = Customer::query()
            ->where('is_active', true)
            ->findOrFail($data['customer_id']);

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
        $data = $this->validateActivity($request);

        $customer = Customer::query()
            ->where('is_active', true)
            ->findOrFail($data['customer_id']);

        $activity->update([
            ...$data,
            'customer_name' => $customer->name,
        ]);

        return redirect()->route('dashboard', ['date' => $data['activity_date']]);
    }

    public function destroyActivity(Request $request, ColdChainActivity $activity)
    {
        $this->ensureDashboardAbility($request, 'manage_activities');
        $date = $activity->activity_date->toDateString();
        $activity->delete();

        return redirect()->route('dashboard', ['date' => $date]);
    }

    private function validateActivity(Request $request): array
    {
        return $request->validate([
            'activity_date' => ['required', 'date_format:Y-m-d'],
            'activity_type' => ['required', Rule::in(['inbound', 'outbound'])],
            'loading_status' => ['required', Rule::in(['belum_merapat', 'waiting_loading', 'loading', 'done'])],
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('is_active', true)],
            'vehicle_number' => ['nullable', 'string', 'max:100'],
            'driver' => ['nullable', 'string', 'max:150'],
            'loading_start' => ['nullable', 'date_format:H:i'],
            'loading_finish' => ['nullable', 'date_format:H:i'],
            'destination' => ['nullable', 'required_if:activity_type,outbound', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'doc_scan_status' => ['required', Rule::in(['pending', 'done_scan_upload'])],
            'pallet_count' => ['required', 'integer', 'min:0'],
            'net_weight_kg' => ['required', 'numeric', 'min:0', 'max:99999999999'],
        ]);
    }

    public function storeRepackShift(Request $request)
    {
        $this->ensureDashboardAbility($request, 'create_repack');
        $data = $this->validateRepackShift($request);

        $customer = Customer::query()
            ->where('is_active', true)
            ->findOrFail($data['customer_id']);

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
        $data = $this->validateRepackShift($request);

        $customer = Customer::query()
            ->where('is_active', true)
            ->findOrFail($data['customer_id']);

        $shift->update([
            ...$data,
            'customer_name' => $customer->name,
        ]);

        return redirect()->route('dashboard', ['date' => $data['shift_date']]);
    }

    public function destroyRepackShift(Request $request, ColdChainRepackShift $shift)
    {
        $this->ensureDashboardAbility($request, 'manage_repack_shifts');
        $date = $shift->shift_date->toDateString();
        $shift->delete();

        return redirect()->route('dashboard', ['date' => $date]);
    }

    private function validateRepackShift(Request $request): array
    {
        return $request->validate([
            'shift_date' => ['required', 'date_format:Y-m-d'],
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('is_active', true)],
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

    private function formatTime(?string $value): ?string
    {
        return $value !== null ? substr($value, 0, 5) : null;
    }
}

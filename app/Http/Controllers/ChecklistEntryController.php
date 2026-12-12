<?php

namespace App\Http\Controllers;

use App\Models\AttendanceHoliday;
use App\Models\ChecklistHeader;
use App\Models\ChecklistMedia;
use App\Models\ChecklistState;
use App\Models\ChecklistTemplate;
use App\Models\Employee;
use App\Models\LeavePermission;
use App\Support\AccessRuleService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use setasign\Fpdi\Fpdi;

class ChecklistEntryController extends Controller
{
    private const CHECKLIST_MODULE = 'gmiic.checklist';

    protected function accessRules(): AccessRuleService
    {
        return app(AccessRuleService::class);
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $selectedTemplate = $request->string('template')->toString();
        $selectedDate = $request->string('date')->toString();

        if ($selectedDate === '') {
            $selectedDate = now()->format('Y-m-d');
        }

        $checklistTemplatePermissions = $this->getChecklistTemplatePermissions($user);
        $checklistAbilities = $this->resolveChecklistAbilities($request);
        $settings = $this->resolveChecklistSettings();
        $entries = $this->getChecklistEntries($user, 15, $selectedTemplate, $selectedDate, $checklistTemplatePermissions);

        return Inertia::render('GMIIC/Checklist/Index', [
            'checklistAbilities' => $checklistAbilities,
            'checklistSettings' => $settings,
            'entries' => $entries,
            'checklistTemplatePermissions' => $checklistTemplatePermissions,
            'selectedChecklist' => $selectedTemplate,
            'selectedDate' => $selectedDate,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $checklistTemplatePermissions = $this->getChecklistTemplatePermissions($user);
        $selectedTemplate = $request->string('template')->toString();
        if ($selectedTemplate !== '' && !$this->canAccessChecklistTemplate($user, $selectedTemplate, 'view')) {
            abort(403, 'Template checklist ini berada di luar akses Anda.');
        }

        $entryId = $request->string('entry_id')->toString();
        $employees = collect();
        $leaveDatesByNik = [];
        $holidayDates = collect();

        if ($selectedTemplate === 'personal_hygiene_karyawan') {
            $employees = Employee::query()
                ->select(['id', 'user_id', 'position_id', 'nik', 'name', 'gender'])
                ->with([
                    'position:id,name',
                    'user:id,position_id',
                    'user.position:id,name',
                ])
                ->when(Schema::hasColumn('employees', 'employment_status'), function ($query) {
                    $query->where('employment_status', 'active');
                })
                ->orderBy('name')
                ->get();

            $employeeNikById = $employees
                ->filter(fn (Employee $employee) => !empty($employee->nik))
                ->mapWithKeys(fn (Employee $employee) => [$employee->id => $employee->nik]);

            $employeeNikByUserId = $employees
                ->filter(fn (Employee $employee) => !empty($employee->nik) && !empty($employee->user_id))
                ->mapWithKeys(fn (Employee $employee) => [$employee->user_id => $employee->nik]);

            $leaveDatesByNik = LeavePermission::query()
                ->where('status', 'approved')
                ->where('type', 'cuti')
                ->get(['employee_id', 'user_id', 'start_date', 'end_date'])
                ->reduce(function ($carry, LeavePermission $leave) use ($employeeNikById, $employeeNikByUserId) {
                    $nik = $employeeNikById->get($leave->employee_id) ?: $employeeNikByUserId->get($leave->user_id);
                    if (!$nik || !$leave->start_date || !$leave->end_date) {
                        return $carry;
                    }

                    $cursor = Carbon::parse($leave->start_date)->startOfDay();
                    $end = Carbon::parse($leave->end_date)->startOfDay();

                    while ($cursor->lte($end)) {
                        $carry[$nik] = $carry[$nik] ?? [];
                        $carry[$nik][] = $cursor->format('Y-m-d');
                        $cursor->addDay();
                    }

                    return $carry;
                }, []);

            $holidayDates = AttendanceHoliday::query()
                ->orderBy('holiday_date')
                ->pluck('holiday_date')
                ->map(fn ($date) => Carbon::parse($date)->format('Y-m-d'))
                ->values();
        }

        $previousKotakP3KMonthReference = null;
        $previousFireSafetyMonthReference = null;
        if ($entryId === '' && $selectedTemplate === 'kotak_p3k') {
            $referenceMonth = now()->startOfMonth();
            $previousMonthEntries = $this->getSavedChecklistEntries($user, null, 'kotak_p3k')
                ->filter(function (array $entry) use ($referenceMonth) {
                    $year = trim((string) data_get($entry, 'form.year', ''));

                    return $year === '' || $year === $referenceMonth->format('Y');
                })
                ->all();
            $previousKotakP3KMonthReference = $this->buildPreviousKotakP3KMonthReference(
                $previousMonthEntries,
                $referenceMonth,
            );
        }
        if ($entryId === '' && $selectedTemplate === 'apar_smoke_detector_fire_alarm') {
            $referenceMonth = now()->startOfMonth();
            $previousMonthEntries = $this->getSavedChecklistEntries($user, null, 'apar_smoke_detector_fire_alarm')
                ->filter(function (array $entry) use ($referenceMonth) {
                    $year = trim((string) data_get($entry, 'form.year', ''));

                    return $year === '' || $year === $referenceMonth->format('Y');
                })
                ->all();
            $previousFireSafetyMonthReference = $this->buildPreviousFireSafetyMonthReference(
                $previousMonthEntries,
                $referenceMonth,
            );
        }

        return Inertia::render('GMIIC/Checklist/Create', [
            'selectedTemplate' => $selectedTemplate,
            'entryId' => $entryId,
            'savedEntry' => $entryId !== '' ? $this->findChecklistEntry($entryId, $user, true) : null,
            'previousKotakP3KMonthReference' => $previousKotakP3KMonthReference,
            'previousFireSafetyMonthReference' => $previousFireSafetyMonthReference,
            'existingEntries' => $selectedTemplate !== ''
                ? $this->getChecklistEntries($user, null, $selectedTemplate, '', $checklistTemplatePermissions)
                : [],
            'checklistTemplatePermissions' => $checklistTemplatePermissions,
            'checklistAbilities' => $this->resolveChecklistAbilities($request),
            'checklistSettings' => $this->resolveChecklistSettings(),
            'holidayDates' => $holidayDates,
            'leaveDatesByNik' => collect($leaveDatesByNik)
                ->map(fn ($dates) => array_values(array_unique($dates)))
                ->all(),
            'employees' => $employees
                ->map(function (Employee $employee) {
                    $positionName = $employee->position?->name ?: $employee->user?->position?->name;

                    return [
                        'id' => $employee->id,
                        'nik' => $employee->nik,
                        'name' => $employee->name,
                        'gender' => $employee->gender,
                        'bagian' => $positionName,
                        'position' => $positionName,
                    ];
                })
                ->values(),
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'entry' => ['required', 'array'],
            'approval_action' => ['sometimes', 'boolean'],
        ]);

        $entry = $this->normalizeEntryPayload($payload['entry']);
        $existingEntry = $this->findChecklistEntry($entry['id'], $request->user(), false);
        $requiresWorkflowAuthorization = $this->requiresWorkflowAuthorization($existingEntry, $entry);
        $this->authorizeChecklistTemplate($request->user(), $entry['template_id'], 'view');

        if ((bool) ($payload['approval_action'] ?? false) || $requiresWorkflowAuthorization) {
            $this->authorizeChecklistTemplate($request->user(), $entry['template_id'], 'approve');
        }

        if (
            ((bool) ($payload['approval_action'] ?? false) || $requiresWorkflowAuthorization)
            && $entry['template_id'] === 'kotak_p3k'
        ) {
            $this->ensureKotakP3KMonthComplete($entry);
        }

        if ($requiresWorkflowAuthorization) {
            $this->ensureQrRequirementSatisfied($entry);
        }

        $savedEntry = DB::transaction(fn () => $this->persistEntry($entry, $request));

        return response()->json([
            'message' => 'Checklist berhasil disimpan.',
            'entry' => $savedEntry,
        ]);
    }

    public function updateQrBypass(Request $request): JsonResponse
    {
        $accessRules = $this->accessRules();
        if (!$accessRules->allows($request->user(), 'gmiic_checklist', 'qr_bypass_manage')) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah QR bypass.');
        }

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $beforeModules = $accessRules->modules();
        $beforeOverrides = $accessRules->overrideModules();
        $afterOverrides = $beforeOverrides;
        data_set($afterOverrides, 'gmiic_checklist.settings.qr_bypass_enabled', (bool) $data['enabled']);

        $accessRules->saveOverrides($afterOverrides);
        $accessRules->logAudit(
            $request->user(),
            'save',
            $beforeModules,
            $accessRules->modules(),
            $beforeOverrides,
            $accessRules->overrideModules()
        );

        return response()->json([
            'message' => 'Status QR bypass berhasil diperbarui.',
            'settings' => $this->resolveChecklistSettings(),
        ]);
    }

    public function saveMany(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'entries' => ['required', 'array', 'min:1'],
            'entries.*' => ['required', 'array'],
        ]);

        $savedEntries = DB::transaction(function () use ($payload, $request) {
            return collect($payload['entries'])
                ->map(function ($entry) use ($request) {
                    $normalizedEntry = $this->normalizeEntryPayload($entry);
                    $this->authorizeChecklistTemplate($request->user(), $normalizedEntry['template_id'], 'view');

                    return $this->persistEntry($normalizedEntry, $request);
                })
                ->values()
                ->all();
        });

        return response()->json([
            'message' => 'Checklist berhasil disimpan.',
            'entries' => $savedEntries,
        ]);
    }

    public function destroyMany(Request $request): JsonResponse
    {
        $accessRules = $this->accessRules();
        if (!$accessRules->allows($request->user(), 'gmiic_checklist', 'delete_entries')) {
            abort(403);
        }

        $payload = $request->validate([
            'entry_ids' => ['required', 'array', 'min:1'],
            'entry_ids.*' => ['required', 'string'],
        ]);

        $deletedCount = ChecklistHeader::query()
            ->whereIn('entry_code', $payload['entry_ids'])
            ->delete();

        return response()->json([
            'message' => 'Checklist berhasil dihapus.',
            'deleted_count' => $deletedCount,
        ]);
    }

    public function downloadPdf(Request $request, string $entryCode)
    {
        $user = $request->user();
        $entry = $this->findChecklistEntry($entryCode, $user, true);

        if (!$entry) {
            abort(404, 'Checklist tidak ditemukan.');
        }

        $templateId = (string) ($entry['template_id'] ?? '');
        $templateName = (string) ($entry['name'] ?? 'checklist');
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $templateName) ?: 'checklist';
        $downloadName = $safeName . '_' . $entryCode . '.pdf';
        $entry = $this->mergeMonthlyHistoryIntoPdfEntry(
            $entry,
            $this->getSavedChecklistEntries($user, null, $templateId)->all(),
        );

        return $this->streamPdf(
            view('pdf.checklist', ['entry' => $this->normalizePdfEntry($entry)])->render(),
            $downloadName,
            $this->resolvePdfOrientation($entry)
        );
    }

    public function savedEntries(Request $request): JsonResponse
    {
        $start = $this->parseOptionalDateFilter($request, 'start');
        $end = $this->parseOptionalDateFilter($request, 'end');
        $template = $this->parseOptionalTemplateFilter($request);

        $entries = $this->getSavedChecklistEntries($request->user(), 500)
            ->filter(fn (array $entry) => $this->withinDateRange($entry, $start, $end))
            ->filter(fn (array $entry) => $template === null || (string) ($entry['template_id'] ?? '') === $template)
            ->values()
            ->map(function (array $entry) {
                $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];

                return [
                    'id' => $entry['id'],
                    'template_id' => (string) ($entry['template_id'] ?? ''),
                    'name' => (string) ($entry['name'] ?? 'Checklist'),
                    'date' => (string) ($form['date'] ?? $form['date_value'] ?? $form['period'] ?? '-'),
                    'pic' => (string) ($form['pic'] ?? '-'),
                    'approved' => (bool) ($form['approved'] ?? false),
                    'approved_at' => $entry['approved_at'] ?? null,
                    'created_at' => $entry['created_at'] ?? null,
                ];
            })
            ->all();

        return response()->json([
            'entries' => $entries,
        ]);
    }

    public function downloadRangePdf(Request $request)
    {
        set_time_limit(300);
        ini_set('memory_limit', '512M');

        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'week' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $period = $data['period'];
        $week = (int) $data['week'];
        $template = $this->parseOptionalTemplateFilter($request);

        $range = $this->parseWeekRange($period, $week);

        if ($range === null) {
            $monthStart = Carbon::parse($period.'-01');
            $maxWeeks = (int) ceil($monthStart->daysInMonth / 7);

            return response()->json([
                'message' => "Minggu {$week} tidak berlaku di periode {$period}. Bulan ini hanya memiliki {$maxWeeks} minggu.",
            ], 422);
        }

        $start = $range['start'];
        $end = $range['end'];

        $allEntries = $this->getSavedChecklistEntries($request->user(), null, $template);
        $monthlyTemplateIds = ['kotak_p3k', 'apar_smoke_detector_fire_alarm'];
        $entries = $allEntries
            ->filter(fn (array $entry) => ! in_array((string) ($entry['template_id'] ?? ''), $monthlyTemplateIds, true))
            ->filter(fn (array $entry) => $this->matchesChecklistRange($entry, $start, $end))
            ->values()
            ->all();

        foreach ($monthlyTemplateIds as $monthlyTemplateId) {
            $templateEntries = $allEntries
                ->filter(fn (array $entry) => (string) ($entry['template_id'] ?? '') === $monthlyTemplateId)
                ->values()
                ->all();
            $annualEntry = $this->buildMonthlyChecklistPdfEntry($templateEntries, $monthlyTemplateId, $period);
            if ($annualEntry !== null) {
                $entries[] = $annualEntry;
            }
        }

        if ($entries === []) {
            return response()->json(['message' => 'Tidak ada checklist tersimpan pada periode yang dipilih.'], 422);
        }

        $orientation = collect($entries)->contains(
            fn (array $entry) => $this->resolvePdfOrientation($entry) === 'landscape'
        ) ? 'landscape' : 'portrait';

        $nameSuffix = $template !== null ? '_' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $template) : '';

        try {
            return $this->streamPdfBatch(
                $entries,
                'Checklist' . $nameSuffix . '_' . $period . '_minggu' . $week . '.pdf',
                $orientation,
                [
                    'period' => $period,
                    'week' => $week,
                    'start' => $start,
                    'end' => $end,
                ]
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal menghasilkan PDF: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function buildMonthlyChecklistPdfEntry(array $entries, string $templateId, string $period): ?array
    {
        if (! in_array($templateId, ['kotak_p3k', 'apar_smoke_detector_fire_alarm'], true) || $entries === []) {
            return null;
        }

        $periodMonth = Carbon::createFromFormat('!Y-m', $period);
        $year = $periodMonth->format('Y');
        $entries = collect($entries)
            ->filter(fn (array $entry) => trim((string) data_get($entry, 'form.year', '')) === '' ||
                trim((string) data_get($entry, 'form.year', '')) === $year)
            ->values()
            ->all();
        if ($entries === []) {
            return null;
        }

        $referenceMonth = $periodMonth->copy()->startOfMonth();
        $reference = $templateId === 'kotak_p3k'
            ? $this->buildPreviousKotakP3KMonthReference($entries, $referenceMonth)
            : $this->buildPreviousFireSafetyMonthReference($entries, $referenceMonth);
        $hasMonthlyData = $templateId === 'kotak_p3k'
            ? ! empty($reference['locations'])
            : ! empty($reference['records']);
        if (! $hasMonthlyData) {
            return null;
        }

        $entry = $entries[0];
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $form['year'] = $year;
        $form['active_month'] = $this->monthNumberToKey((int) $periodMonth->month);

        if ($templateId === 'kotak_p3k') {
            $locationEntries = [];
            foreach ($entries as $savedEntry) {
                $savedForm = is_array($savedEntry['form'] ?? null) ? $savedEntry['form'] : [];
                $savedLocations = is_array($savedForm['location_entries'] ?? null) ? $savedForm['location_entries'] : [];
                $legacyLocationId = trim((string) ($savedForm['location'] ?? ''));
                if ($savedLocations === [] && $legacyLocationId !== '') {
                    $savedLocations[$legacyLocationId] = $savedForm;
                }

                foreach ($savedLocations as $locationId => $state) {
                    if (! is_array($state)) {
                        continue;
                    }

                    $locationEntries[(string) $locationId] = isset($locationEntries[(string) $locationId])
                        ? $this->mergeMonthlyChecklistState($locationEntries[(string) $locationId], $state, 'items')
                        : $state;
                }
            }
            $form['location_entries'] = $locationEntries;
        } else {
            $locationRecords = [];
            foreach ($entries as $savedEntry) {
                $savedForm = is_array($savedEntry['form'] ?? null) ? $savedEntry['form'] : [];
                $savedRecords = is_array($savedForm['location_records'] ?? null) ? $savedForm['location_records'] : [];
                $cardType = trim((string) ($savedForm['card_type'] ?? ''));
                $locationId = trim((string) ($savedForm['location'] ?? ''));
                $legacyRecordKey = $cardType . '::' . $locationId;
                if ($savedRecords === [] && $cardType !== '' && $locationId !== '') {
                    $savedRecords[$legacyRecordKey] = $savedForm;
                }

                foreach ($savedRecords as $recordKey => $state) {
                    if (! is_array($state)) {
                        continue;
                    }

                    $locationRecords[(string) $recordKey] = isset($locationRecords[(string) $recordKey])
                        ? $this->mergeMonthlyChecklistState($locationRecords[(string) $recordKey], $state, 'rows')
                        : $state;
                }
            }
            $form['location_records'] = $locationRecords;
        }

        $entry['form'] = $form;

        $entry = $this->mergeMonthlyHistoryIntoPdfEntry($entry, $entries);

        return $this->limitMonthlyChecklistPdfEntry($entry, (int) $periodMonth->month);
    }

    private function limitMonthlyChecklistPdfEntry(array $entry, int $lastMonth): array
    {
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $templateId = (string) ($entry['template_id'] ?? '');
        $rowKey = $templateId === 'kotak_p3k' ? 'items' : 'rows';
        $stateGroups = $templateId === 'kotak_p3k' ? ['location_entries'] : ['location_records'];

        foreach ($stateGroups as $groupKey) {
            $states = is_array($form[$groupKey] ?? null) ? $form[$groupKey] : [];
            foreach ($states as &$state) {
                if (! is_array($state)) {
                    continue;
                }

                $rows = is_array($state[$rowKey] ?? null) ? $state[$rowKey] : [];
                foreach ($rows as &$row) {
                    if (! is_array($row) || ! is_array($row['months'] ?? null)) {
                        continue;
                    }

                    foreach (array_keys($row['months']) as $monthKey) {
                        $monthNumber = $this->monthKeyToNumber((string) $monthKey);
                        if ($monthNumber !== null && $monthNumber > $lastMonth) {
                            unset($row['months'][$monthKey]);
                        }
                    }
                }
                unset($row);
                $state[$rowKey] = $rows;

                foreach (['monthly_check_dates', 'monthly_notes', 'monthly_barcodes'] as $key) {
                    foreach (array_keys((array) ($state[$key] ?? [])) as $monthKey) {
                        $monthNumber = $this->monthKeyToNumber((string) $monthKey);
                        if ($monthNumber !== null && $monthNumber > $lastMonth) {
                            unset($state[$key][$monthKey]);
                        }
                    }
                }
            }
            unset($state);
            $form[$groupKey] = $states;
        }

        $entry['form'] = $form;

        return $entry;
    }

    private function mergeMonthlyChecklistState(array $current, array $incoming, string $rowsKey): array
    {
        foreach ($incoming as $key => $value) {
            if (! array_key_exists($key, $current) || $current[$key] === '' || $current[$key] === null) {
                $current[$key] = $value;
            }
        }

        $currentRows = is_array($current[$rowsKey] ?? null) ? $current[$rowsKey] : [];
        $rowIndexes = [];
        foreach ($currentRows as $index => $row) {
            if (is_array($row) && trim((string) ($row['id'] ?? '')) !== '') {
                $rowIndexes[(string) $row['id']] = $index;
            }
        }

        foreach ((array) ($incoming[$rowsKey] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rowId = trim((string) ($row['id'] ?? ''));
            if ($rowId === '' || ! isset($rowIndexes[$rowId])) {
                $currentRows[] = $row;
                if ($rowId !== '') {
                    $rowIndexes[$rowId] = array_key_last($currentRows);
                }
                continue;
            }

            $index = $rowIndexes[$rowId];
            $currentMonths = is_array($currentRows[$index]['months'] ?? null) ? $currentRows[$index]['months'] : [];
            foreach ($row as $key => $value) {
                if ($key !== 'months' && (! array_key_exists($key, $currentRows[$index]) || $currentRows[$index][$key] === '' || $currentRows[$index][$key] === null)) {
                    $currentRows[$index][$key] = $value;
                }
            }

            foreach ((array) ($row['months'] ?? []) as $monthKey => $value) {
                if (is_array($value)) {
                    $monthValues = is_array($currentMonths[$monthKey] ?? null) ? $currentMonths[$monthKey] : [];
                    foreach (['a', 'r'] as $column) {
                        if (trim((string) ($monthValues[$column] ?? '')) === '' && trim((string) ($value[$column] ?? '')) !== '') {
                            $monthValues[$column] = $value[$column];
                        }
                    }
                    $currentMonths[$monthKey] = $monthValues;
                } elseif (! in_array($currentMonths[$monthKey] ?? '', ['yes', 'no'], true) &&
                    in_array($value, ['yes', 'no'], true)) {
                    $currentMonths[$monthKey] = $value;
                }
            }
            $currentRows[$index]['months'] = $currentMonths;
        }

        $current[$rowsKey] = $currentRows;
        foreach (['monthly_check_dates', 'monthly_notes'] as $key) {
            $current[$key] = is_array($current[$key] ?? null) ? $current[$key] : [];
            foreach ((array) ($incoming[$key] ?? []) as $monthKey => $value) {
                if (trim((string) ($current[$key][$monthKey] ?? '')) === '' && trim((string) $value) !== '') {
                    $current[$key][$monthKey] = $value;
                }
            }
        }
        foreach (['submitted_months', 'approved_months'] as $key) {
            $current[$key] = array_values(array_unique(array_merge(
                (array) ($current[$key] ?? []),
                (array) ($incoming[$key] ?? []),
            )));
        }

        return $current;
    }

    private function mergeMonthlyHistoryIntoPdfEntry(array $entry, array $historyEntries): array
    {
        $templateId = (string) ($entry['template_id'] ?? '');
        if (! in_array($templateId, ['kotak_p3k', 'apar_smoke_detector_fire_alarm'], true)) {
            return $entry;
        }

        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $year = trim((string) ($form['year'] ?? ''));
        $monthKey = trim((string) ($form['active_month'] ?? ''));
        $monthNumber = $this->monthKeyToNumber($monthKey);
        if ($monthNumber === null) {
            $monthNumber = 1;
        }
        $referenceYear = $year !== '' && ctype_digit($year) ? (int) $year : (int) now()->year;
        $referenceMonth = Carbon::create($referenceYear, $monthNumber, 1)->startOfMonth();
        $historyEntries = collect($historyEntries)
            ->filter(fn (array $historyEntry) => trim((string) data_get($historyEntry, 'form.year', '')) === '' ||
                trim((string) data_get($historyEntry, 'form.year', '')) === (string) $referenceYear)
            ->all();

        $reference = $templateId === 'kotak_p3k'
            ? $this->buildPreviousKotakP3KMonthReference($historyEntries, $referenceMonth)
            : $this->buildPreviousFireSafetyMonthReference($historyEntries, $referenceMonth);

        if ($templateId === 'kotak_p3k') {
            $locationEntries = is_array($form['location_entries'] ?? null) ? $form['location_entries'] : [];
            $legacyLocationId = trim((string) ($form['location'] ?? ''));
            if ($legacyLocationId !== '' && ! isset($locationEntries[$legacyLocationId])) {
                $locationEntries[$legacyLocationId] = $form;
            }

            foreach ($reference['locations'] as $locationId => $locationReference) {
                if (! isset($locationEntries[$locationId]) || ! is_array($locationEntries[$locationId])) {
                    continue;
                }

                $state = $locationEntries[$locationId];
                $items = is_array($state['items'] ?? null) ? $state['items'] : [];
                foreach ($items as &$item) {
                    if (! is_array($item) || trim((string) ($item['id'] ?? '')) === '') {
                        continue;
                    }

                    $item['months'] = is_array($item['months'] ?? null) ? $item['months'] : [];
                    foreach ((array) ($locationReference['months'] ?? []) as $key => $month) {
                        $quantities = $month['items'][$item['id']] ?? [];
                        if (($item['id'] ?? '') === 'kondisi_kotak_p3k') {
                            $currentStatus = trim((string) ($item['months'][$key] ?? ''));
                            if ($currentStatus === '' && in_array($quantities, ['yes', 'no'], true)) {
                                $item['months'][$key] = $quantities;
                            }
                            continue;
                        }

                        $currentQuantities = is_array($item['months'][$key] ?? null) ? $item['months'][$key] : [];
                        foreach (['a', 'r'] as $column) {
                            if (trim((string) ($currentQuantities[$column] ?? '')) === '' &&
                                trim((string) ($quantities[$column] ?? '')) !== '') {
                                $currentQuantities[$column] = $quantities[$column];
                            }
                        }
                        $item['months'][$key] = $currentQuantities;
                    }
                }
                unset($item);

                $state['items'] = $items;
                $state['monthly_check_dates'] = is_array($state['monthly_check_dates'] ?? null)
                    ? $state['monthly_check_dates']
                    : [];
                foreach ((array) ($locationReference['months'] ?? []) as $key => $month) {
                    if (trim((string) ($state['monthly_check_dates'][$key] ?? '')) === '' &&
                        trim((string) ($month['check_date'] ?? '')) !== '') {
                        $state['monthly_check_dates'][$key] = $month['check_date'];
                    }
                }
                $locationEntries[$locationId] = $state;
            }

            if ($legacyLocationId !== '' && isset($locationEntries[$legacyLocationId])) {
                $form = array_merge($form, $locationEntries[$legacyLocationId]);
            }
            $form['location_entries'] = $locationEntries;
        } else {
            $locationRecords = is_array($form['location_records'] ?? null) ? $form['location_records'] : [];
            $legacyRecordKey = trim((string) ($form['card_type'] ?? '')).'::'.trim((string) ($form['location'] ?? ''));
            if ($legacyRecordKey !== '::' && ! isset($locationRecords[$legacyRecordKey])) {
                $locationRecords[$legacyRecordKey] = $form;
            }

            foreach ($reference['records'] as $recordKey => $recordReference) {
                if (! isset($locationRecords[$recordKey]) || ! is_array($locationRecords[$recordKey])) {
                    continue;
                }

                $state = $locationRecords[$recordKey];
                $rows = is_array($state['rows'] ?? null) ? $state['rows'] : [];
                foreach ($rows as &$row) {
                    if (! is_array($row) || trim((string) ($row['id'] ?? '')) === '') {
                        continue;
                    }

                    $row['months'] = is_array($row['months'] ?? null) ? $row['months'] : [];
                    foreach ((array) ($recordReference['months'] ?? []) as $key => $month) {
                        $answer = $month['items'][$row['id']] ?? '';
                        if (! in_array($row['months'][$key] ?? '', ['yes', 'no'], true) &&
                            in_array($answer, ['yes', 'no'], true)) {
                            $row['months'][$key] = $answer;
                        }
                    }
                }
                unset($row);

                $state['rows'] = $rows;
                $state['monthly_check_dates'] = is_array($state['monthly_check_dates'] ?? null)
                    ? $state['monthly_check_dates']
                    : [];
                foreach ((array) ($recordReference['months'] ?? []) as $key => $month) {
                    if (trim((string) ($state['monthly_check_dates'][$key] ?? '')) === '' &&
                        trim((string) ($month['check_date'] ?? '')) !== '') {
                        $state['monthly_check_dates'][$key] = $month['check_date'];
                    }
                }
                $locationRecords[$recordKey] = $state;
            }

            if ($legacyRecordKey !== '::' && isset($locationRecords[$legacyRecordKey])) {
                $form = array_merge($form, $locationRecords[$legacyRecordKey]);
            }
            $form['location_records'] = $locationRecords;
        }

        $entry['form'] = $form;

        return $entry;
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
        ]);

        $period = $data['period'];
        $template = $this->parseOptionalTemplateFilter($request);
        $range = $this->parseMonthRange($period);

        $allEntries = $this->getSavedChecklistEntries($request->user(), null, $template);
        $monthlyTemplateIds = ['kotak_p3k', 'apar_smoke_detector_fire_alarm'];
        $entries = $allEntries
            ->filter(fn (array $entry) => ! in_array((string) ($entry['template_id'] ?? ''), $monthlyTemplateIds, true))
            ->filter(fn (array $entry) => $this->matchesChecklistRange($entry, $range['start'], $range['end']))
            ->map(fn (array $entry) => [
                'template_id' => (string) ($entry['template_id'] ?? ''),
                'template_name' => (string) ($entry['name'] ?? ''),
                'date' => $this->resolvePreviewDate($entry, $period),
                'user' => (string) ($entry['user'] ?? ''),
                'status' => $this->resolveHeaderStatus($entry),
            ])
            ->sortBy('date')
            ->values()
            ->all();

        foreach ($monthlyTemplateIds as $monthlyTemplateId) {
            $templateEntries = $allEntries
                ->filter(fn (array $entry) => (string) ($entry['template_id'] ?? '') === $monthlyTemplateId)
                ->values()
                ->all();
            $annualEntry = $this->buildMonthlyChecklistPdfEntry($templateEntries, $monthlyTemplateId, $period);
            if ($annualEntry === null) {
                continue;
            }

            $entries[] = [
                'template_id' => $monthlyTemplateId,
                'template_name' => (string) ($annualEntry['name'] ?? ''),
                'date' => 'Januari - '.$this->indonesianMonthName((int) substr($period, 5, 2)).' '.substr($period, 0, 4),
                'user' => (string) ($annualEntry['user'] ?? ''),
                'status' => $this->resolveHeaderStatus($annualEntry),
            ];
        }

        return response()->json([
            'period' => $period,
            'start' => $range['start'],
            'end' => $range['end'],
            'entries' => $entries,
        ]);
    }

    private function parseMonthRange(string $period): array
    {
        $monthStart = Carbon::createFromFormat('!Y-m', $period);

        return [
            'start' => $monthStart->toDateString(),
            'end' => $monthStart->copy()->endOfMonth()->toDateString(),
        ];
    }

    private function buildPreviousKotakP3KMonthReference(array $entries, Carbon $referenceMonth): array
    {
        $referenceYear = $referenceMonth->format('Y');
        $months = [];
        for ($monthNumber = 1; $monthNumber <= (int) $referenceMonth->month; $monthNumber++) {
            $monthKey = $this->monthNumberToKey($monthNumber);
            if ($monthKey === null) {
                continue;
            }

            $months[$monthKey] = [
                'key' => $monthKey,
                'label' => $this->indonesianMonthName($monthNumber),
            ];
        }

        $locations = [];

        foreach ($entries as $entry) {
            $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
            $year = trim((string) ($form['year'] ?? ''));
            if ($year !== '' && $year !== $referenceYear) {
                continue;
            }

            $locationStates = is_array($form['location_entries'] ?? null)
                ? $form['location_entries']
                : [];
            if ($locationStates === [] && trim((string) ($form['location'] ?? '')) !== '') {
                $locationStates[(string) $form['location']] = $form;
            }

            foreach ($locationStates as $locationId => $state) {
                if (! is_array($state)) {
                    continue;
                }

                $items = is_array($state['items'] ?? null) ? $state['items'] : [];
                foreach ($months as $monthKey => $month) {
                    if (isset($locations[(string) $locationId]['months'][$monthKey])) {
                        continue;
                    }

                    $answers = [];
                    foreach ($items as $item) {
                        if (! is_array($item) || trim((string) ($item['id'] ?? '')) === '') {
                            continue;
                        }

                        $value = data_get($item, "months.{$monthKey}", []);
                        if (($item['id'] ?? '') === 'kondisi_kotak_p3k') {
                            $status = trim((string) $value);
                            if (in_array($status, ['yes', 'no'], true)) {
                                $answers[(string) $item['id']] = $status;
                            }
                            continue;
                        }
                        if (! is_array($value)) {
                            continue;
                        }

                        $quantities = [
                            'a' => trim((string) ($value['a'] ?? '')),
                            'r' => trim((string) ($value['r'] ?? '')),
                        ];
                        if ($quantities['a'] !== '' || $quantities['r'] !== '') {
                            $answers[(string) $item['id']] = $quantities;
                        }
                    }

                    $checkDate = trim((string) data_get($state, "monthly_check_dates.{$monthKey}", ''));
                    $note = trim((string) data_get($state, "monthly_notes.{$monthKey}", ''));
                    $isSubmitted = in_array($monthKey, (array) ($state['submitted_months'] ?? []), true);
                    $isApproved = in_array($monthKey, (array) ($state['approved_months'] ?? []), true);

                    if ($answers === [] && $checkDate === '' && $note === '' && ! $isSubmitted && ! $isApproved) {
                        continue;
                    }

                    $locations[(string) $locationId]['months'][$monthKey] = [
                        'label' => $month['label'],
                        'items' => $answers,
                        'check_date' => $checkDate,
                        'note' => $note,
                        'status' => $isApproved ? 'Approved' : ($isSubmitted ? 'Waiting HSE' : 'Pending'),
                    ];
                }
            }
        }

        return [
            'year' => $referenceYear,
            'months' => $months,
            'locations' => $locations,
        ];
    }

    private function buildPreviousFireSafetyMonthReference(array $entries, Carbon $referenceMonth): array
    {
        $referenceYear = $referenceMonth->format('Y');
        $months = [];
        for ($monthNumber = 1; $monthNumber <= (int) $referenceMonth->month; $monthNumber++) {
            $monthKey = $this->monthNumberToKey($monthNumber);
            if ($monthKey === null) {
                continue;
            }

            $months[$monthKey] = [
                'key' => $monthKey,
                'label' => $this->indonesianMonthName($monthNumber),
            ];
        }

        $records = [];
        foreach ($entries as $entry) {
            $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
            $year = trim((string) ($form['year'] ?? ''));
            if ($year !== '' && $year !== $referenceYear) {
                continue;
            }

            $locationRecords = is_array($form['location_records'] ?? null)
                ? $form['location_records']
                : [];
            if ($locationRecords === [] && trim((string) ($form['card_type'] ?? '')) !== '') {
                $cardType = trim((string) $form['card_type']);
                $locationId = trim((string) ($form['location'] ?? ''));
                if ($locationId !== '') {
                    $locationRecords[$cardType.'::'.$locationId] = $form;
                }
            }

            foreach ($locationRecords as $recordKey => $state) {
                if (! is_array($state)) {
                    continue;
                }

                $parts = explode('::', (string) $recordKey, 2);
                $cardType = trim((string) ($parts[0] ?? ''));
                $locationId = trim((string) ($parts[1] ?? ''));
                if ($cardType === '' || $locationId === '') {
                    continue;
                }

                foreach ($months as $monthKey => $month) {
                    if (isset($records[$recordKey]['months'][$monthKey])) {
                        continue;
                    }

                    $answers = [];
                    foreach ((array) ($state['rows'] ?? []) as $row) {
                        if (! is_array($row) || trim((string) ($row['id'] ?? '')) === '') {
                            continue;
                        }

                        $answer = strtolower(trim((string) data_get($row, "months.{$monthKey}", '')));
                        if (in_array($answer, ['yes', 'no'], true)) {
                            $answers[(string) $row['id']] = $answer;
                        }
                    }

                    $checkDate = trim((string) data_get($state, "monthly_check_dates.{$monthKey}", ''));
                    $note = trim((string) data_get($state, "monthly_notes.{$monthKey}", ''));
                    $isSubmitted = in_array($monthKey, (array) ($state['submitted_months'] ?? []), true);
                    $isApproved = in_array($monthKey, (array) ($state['approved_months'] ?? []), true);
                    if ($answers === [] && $checkDate === '' && $note === '' && ! $isSubmitted && ! $isApproved) {
                        continue;
                    }

                    $records[$recordKey] = [
                        'card_type' => $cardType,
                        'location_id' => $locationId,
                        'months' => $records[$recordKey]['months'] ?? [],
                    ];
                    $records[$recordKey]['months'][$monthKey] = [
                        'label' => $month['label'],
                        'items' => $answers,
                        'check_date' => $checkDate,
                        'note' => $note,
                        'status' => $isApproved ? 'Approved' : ($isSubmitted ? 'Waiting HSE' : 'Pending'),
                    ];
                }
            }
        }

        return [
            'year' => $referenceYear,
            'months' => $months,
            'records' => $records,
        ];
    }

    private function resolvePreviewDate(array $entry, ?string $periodKey = null): string
    {
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $templateId = (string) ($entry['template_id'] ?? '');

        if ($templateId === 'inspeksi_loker') {
            $dateValue = trim((string) ($form['date_value'] ?? ''));
            if (preg_match('/^(\d{4})-(\d{2})$/', $dateValue, $matches)) {
                return $this->indonesianMonthName((int) $matches[2]).' '.$matches[1];
            }
        }

        if (in_array($templateId, ['kotak_p3k', 'apar_smoke_detector_fire_alarm'], true) && $periodKey !== null) {
            $monthlyDate = $this->resolveHseMonthlyCheckDate($form, $periodKey, $templateId);
            if ($monthlyDate !== null) {
                return $monthlyDate;
            }

            return $this->indonesianMonthName((int) substr($periodKey, 5, 2)).' '.substr($periodKey, 0, 4);
        }

        $iso = $this->resolveEntryIsoDate($form);
        if ($iso !== null) {
            return $iso;
        }

        $date = trim((string) ($form['date'] ?? ''));
        if ($date !== '') {
            return $date;
        }

        $period = trim((string) ($form['period'] ?? ''));
        if ($period !== '') {
            return $period;
        }

        $monthKeys = $this->coveredMonthKeys($form);
        if (!empty($monthKeys) && $periodKey !== null && preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            $monthNo = (int) substr($periodKey, 5, 2);
            $monthKey = $this->monthNumberToKey($monthNo);
            if ($monthKey !== null && in_array(strtolower($monthKey), array_map('strtolower', $monthKeys), true)) {
                $checkDates = is_array($form['monthly_check_dates'] ?? null) ? $form['monthly_check_dates'] : [];
                $checkDate = trim((string) ($checkDates[$monthKey] ?? ''));
                if ($checkDate !== '') {
                    return $checkDate;
                }

                return $this->indonesianMonthName($monthNo).' '.substr($periodKey, 0, 4);
            }
        }

        return '';
    }

    private function matchesChecklistRange(array $entry, string $start, string $end): bool
    {
        $templateId = (string) ($entry['template_id'] ?? '');
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $startMonth = substr($start, 0, 7);
        $endMonth = substr($end, 0, 7);

        if ($templateId === 'inspeksi_loker') {
            $dateValue = trim((string) ($form['date_value'] ?? ''));
            if (preg_match('/^\d{4}-\d{2}$/', $dateValue)) {
                return $dateValue >= $startMonth && $dateValue <= $endMonth;
            }
        }

        if ($templateId === 'personal_hygiene_karyawan') {
            $period = trim((string) ($form['period'] ?? ''));
            if (preg_match('/^\d{4}-\d{2}$/', $period)) {
                return $period >= $startMonth && $period <= $endMonth;
            }
        }

        if (in_array($templateId, ['kotak_p3k', 'apar_smoke_detector_fire_alarm'], true)) {
            $monthlyMatch = $this->matchesHseMonthlyChecklistRange($form, $start, $end, $templateId);
            if ($monthlyMatch !== null) {
                return $monthlyMatch;
            }
        }

        return $this->withinDateRange($entry, $start, $end);
    }

    private function matchesHseMonthlyChecklistRange(array $form, string $start, string $end, string $templateId): ?bool
    {
        $year = trim((string) ($form['year'] ?? ''));
        $rangeYear = substr($start, 0, 4);
        if ($year !== '' && $year !== $rangeYear) {
            return false;
        }

        $monthKey = $this->monthNumberToKey((int) substr($start, 5, 2));
        if ($monthKey === null) {
            return null;
        }

        $states = [];
        if ($templateId === 'kotak_p3k') {
            $locationEntries = $form['location_entries'] ?? null;
            if (is_array($locationEntries)) {
                foreach ($locationEntries as $locationState) {
                    if (is_array($locationState)) {
                        $states[] = $locationState;
                    }
                }
            }
        } else {
            $locationRecords = $form['location_records'] ?? null;
            if (is_array($locationRecords)) {
                foreach ($locationRecords as $locationState) {
                    if (is_array($locationState)) {
                        $states[] = $locationState;
                    }
                }
            }
        }

        if (!$states) {
            $states[] = $form;
        }

        foreach ($states as $state) {
            $checkDates = is_array($state['monthly_check_dates'] ?? null) ? $state['monthly_check_dates'] : [];
            $checkDate = trim((string) ($checkDates[$monthKey] ?? ''));
            if ($checkDate === '') {
                continue;
            }

            $checkIso = $this->parseChecklistDisplayDate($checkDate);
            if ($checkIso === null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkDate)) {
                $checkIso = $checkDate;
            }

            if ($checkIso !== null && $checkIso >= $start && $checkIso <= $end) {
                return true;
            }
        }

        return false;
    }

    private function resolveHseMonthlyCheckDate(array $form, string $period, string $templateId): ?string
    {
        $monthKey = $this->monthNumberToKey((int) substr($period, 5, 2));
        if ($monthKey === null) {
            return null;
        }

        if ($templateId === 'kotak_p3k') {
            $locationId = trim((string) ($form['location'] ?? ''));
            $state = $form['location_entries'][$locationId] ?? $form;
        } else {
            $recordKey = trim((string) ($form['card_type'] ?? '')).'::'.trim((string) ($form['location'] ?? ''));
            $state = $form['location_records'][$recordKey] ?? $form;
        }

        if (!is_array($state)) {
            return null;
        }

        $checkDates = is_array($state['monthly_check_dates'] ?? null) ? $state['monthly_check_dates'] : [];
        $checkDate = trim((string) ($checkDates[$monthKey] ?? ''));

        return $checkDate !== '' ? $checkDate : null;
    }

    private function parseOptionalTemplateFilter(Request $request): ?string
    {
        $value = trim((string) $request->query('template', ''));

        return $value === '' ? null : $value;
    }

    private function parseWeekRange(string $period, int $week): ?array
    {
        $monthStart = Carbon::parse($period.'-01');
        $maxWeeks = (int) ceil($monthStart->daysInMonth / 7);

        if ($week < 1 || $week > $maxWeeks) {
            return null;
        }

        $startDay = ($week - 1) * 7 + 1;
        $endDay = min($week * 7, $monthStart->daysInMonth);

        return [
            'start' => $monthStart->copy()->day($startDay)->toDateString(),
            'end' => $monthStart->copy()->day($endDay)->toDateString(),
        ];
    }

    private function getSavedChecklistEntries(
        $user = null,
        ?int $limit = 500,
        ?string $templateCode = null,
    ): \Illuminate\Support\Collection
    {
        $allowedTemplateIds = $this->getAllowedChecklistTemplateIds($user, 'view');

        $baseQuery = fn ($query) => $query
            ->whereHas('template', fn ($templateQuery) => $templateQuery->where('module', self::CHECKLIST_MODULE))
            ->when(
                $templateCode !== null,
                fn ($query) => $query->whereHas(
                    'template',
                    fn ($templateQuery) => $templateQuery->where('code', $templateCode)
                )
            )
            ->when(
                ! empty($allowedTemplateIds),
                fn ($query) => $query->whereHas('template', fn ($templateQuery) => $templateQuery->whereIn('code', $allowedTemplateIds)),
                fn ($query) => $query->whereRaw('1 = 0')
            );

        $ids = $baseQuery(ChecklistHeader::query())
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->pluck('id');

        if ($ids->isEmpty()) {
            return collect();
        }

        $headers = ChecklistHeader::query()
            ->with(['template:id,code,module', 'media'])
            ->with('creator:id,account,name')
            ->whereIn('id', $ids)
            ->get();

        $headersById = $headers->keyBy('id');

        return $ids
            ->map(fn ($id) => $headersById->get($id))
            ->filter()
            ->values()
            ->map(fn (ChecklistHeader $header) => $this->extractEntryFromHeader($header))
            ->filter(fn ($entry) => is_array($entry) && !empty($entry))
            ->values();
    }

    private function parseOptionalDateFilter(Request $request, string $key): ?string
    {
        $value = trim((string) $request->query($key, ''));
        if ($value === '') {
            return null;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || !strtotime($value)) {
            return null;
        }

        return $value;
    }

    private function withinDateRange(array $entry, ?string $start, ?string $end): bool
    {
        if ($start === null && $end === null) {
            return true;
        }

        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $startMonth = $start !== null ? substr($start, 0, 7) : null;
        $endMonth = $end !== null ? substr($end, 0, 7) : null;

        $dayLists = $this->entryDayLists($form);
        if (!empty($dayLists) && $start !== null && $end !== null && substr($start, 0, 8) === substr($end, 0, 8)) {
            $entryMonth = $this->resolveEntryMonth($form);
            if ($entryMonth === null || $entryMonth === $startMonth) {
                $startDay = (int) substr($start, 8, 2);
                $endDay = (int) substr($end, 8, 2);

                foreach ($dayLists as $day) {
                    if ($day >= $startDay && $day <= $endDay) {
                        return true;
                    }
                }

                return false;
            }
        }

        $iso = $this->resolveEntryIsoDate($form);
        if ($iso !== null) {
            if ($startMonth !== null && substr($iso, 0, 7) < $startMonth) {
                return false;
            }
            if ($endMonth !== null && substr($iso, 0, 7) > $endMonth) {
                return false;
            }
            if ($start !== null && $iso < $start) {
                return false;
            }
            if ($end !== null && $iso > $end) {
                return false;
            }

            return true;
        }

        $monthKeys = $this->coveredMonthKeys($form);
        if (!empty($monthKeys) && $startMonth !== null && $endMonth !== null) {
            $startYear = (int) substr($startMonth, 0, 4);
            $checkDates = is_array($form['monthly_check_dates'] ?? null) ? $form['monthly_check_dates'] : [];

            foreach ($monthKeys as $monthKey) {
                $monthNo = $this->monthKeyToNumber($monthKey);
                if ($monthNo === null) {
                    continue;
                }

                $checkDate = trim((string) ($checkDates[$monthKey] ?? ''));
                if ($checkDate !== '') {
                    $checkIso = $this->parseChecklistDisplayDate($checkDate);
                    if ($checkIso !== null) {
                        if ($start !== null && $checkIso < $start) {
                            continue;
                        }
                        if ($end !== null && $checkIso > $end) {
                            continue;
                        }

                        return true;
                    }
                }

                $entryYm = sprintf('%04d-%02d', $startYear, $monthNo);
                if (($startMonth !== null && $entryYm < $startMonth) || ($endMonth !== null && $entryYm > $endMonth)) {
                    continue;
                }

                return true;
            }

            return false;
        }

        $period = trim((string) ($form['period'] ?? ''));
        if ($period !== '' && preg_match('/^\d{4}-\d{2}$/', $period)) {
            if (($startMonth === null || $period >= $startMonth) && ($endMonth === null || $period <= $endMonth)) {
                return true;
            }
        }

        return false;
    }

    private function entryDayLists(array $form): array
    {
        $days = array_merge(
            is_array($form['approved_days'] ?? null) ? $form['approved_days'] : [],
            is_array($form['submitted_days'] ?? null) ? $form['submitted_days'] : []
        );

        $byArea = is_array($form['approved_days_by_area'] ?? null) ? $form['approved_days_by_area'] : [];
        foreach ($byArea as $areaDays) {
            if (is_array($areaDays)) {
                $days = array_merge($days, $areaDays);
            }
        }

        $result = [];
        foreach ($days as $day) {
            $day = (int) $day;
            if ($day >= 1 && $day <= 31) {
                $result[$day] = true;
            }
        }

        return array_keys($result);
    }

    private function monthKeyToNumber(string $key): ?int
    {
        $months = [
            'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
            'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
        ];

        return $months[strtolower(trim($key))] ?? null;
    }

    private function monthNumberToKey(int $monthNo): ?string
    {
        $keys = [
            1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr', 5 => 'may', 6 => 'jun',
            7 => 'jul', 8 => 'aug', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
        ];

        return $keys[$monthNo] ?? null;
    }

    private function indonesianMonthName(int $monthNo): string
    {
        $names = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $names[$monthNo] ?? (string) $monthNo;
    }

    private function coveredMonthKeys(array $form): array
    {
        $keys = array_merge(
            is_array($form['approved_months'] ?? null) ? $form['approved_months'] : [],
            is_array($form['submitted_months'] ?? null) ? $form['submitted_months'] : []
        );

        return array_values(array_unique(array_map('strval', $keys)));
    }

    private function resolveEntryIsoDate(array $form): ?string
    {
        $dateValue = trim((string) ($form['date_value'] ?? ''));
        if ($dateValue !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateValue) && strtotime($dateValue)) {
            return $dateValue;
        }

        $date = trim((string) ($form['date'] ?? ''));
        if ($date !== '') {
            $parsed = $this->parseChecklistDisplayDate($date);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    private function resolveEntryMonth(array $form): ?string
    {
        $dateValue = trim((string) ($form['date_value'] ?? ''));
        if ($dateValue !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateValue) && strtotime($dateValue)) {
            return substr($dateValue, 0, 7);
        }

        $date = trim((string) ($form['date'] ?? ''));
        if ($date !== '') {
            $parsed = $this->parseChecklistDisplayDate($date);
            if ($parsed !== null) {
                return substr($parsed, 0, 7);
            }
        }

        $period = trim((string) ($form['period'] ?? ''));
        if ($period !== '' && preg_match('/^\d{4}-\d{2}$/', $period)) {
            return $period;
        }

        return null;
    }

    private function parseChecklistDisplayDate(string $date): ?string
    {
        $monthNames = [
            'Januari' => '01', 'Februari' => '02', 'Maret' => '03', 'April' => '04',
            'Mei' => '05', 'Juni' => '06', 'Juli' => '07', 'Agustus' => '08',
            'September' => '09', 'Oktober' => '10', 'November' => '11', 'Desember' => '12',
        ];

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', trim($date), $matches)) {
            $month = $monthNames[ucfirst($matches[2])] ?? null;
            if ($month !== null) {
                $day = str_pad((string) (int) $matches[1], 2, '0', STR_PAD_LEFT);

                return sprintf('%s-%s-%s', $matches[3], $month, $day);
            }
        }

        return null;
    }

    private function streamPdf(string $html, string $downloadName, string $orientation)
    {
        try {
            return $this->pdfAttachmentResponse(
                $this->renderPdf($html, $orientation),
                $downloadName
            );
        } catch (\Throwable $e) {
            abort(500, 'Gagal menghasilkan PDF: ' . $e->getMessage());
        }
    }

    private function streamPdfBatch(array $entries, string $downloadName, string $orientation, array $viewData)
    {
        set_time_limit(900);
        ini_set('memory_limit', '1G');

        $tempDir = $this->ensureDompdfWorkDir('batch');
        $chunkBytes = 12 * 1024 * 1024;
        $chunks = [];
        $buffer = [];
        $bufferBytes = 0;

        $rangeStart = trim((string) ($viewData['start'] ?? ''));
        $rangeEnd = trim((string) ($viewData['end'] ?? ''));

        foreach ($entries as $entry) {
            if ($rangeStart !== '' && $rangeEnd !== '') {
                $entry = $this->limitEntryToDateRange($entry, $rangeStart, $rangeEnd);
            }

            $normalizedEntry = $this->normalizePdfEntry($entry);
            $html = view('pdf.checklist', ['entry' => $normalizedEntry])->render();
            $bytes = strlen($html);

            if ($bufferBytes > 0 && $bufferBytes + $bytes > $chunkBytes) {
                $chunks[] = $buffer;
                $buffer = [];
                $bufferBytes = 0;
            }

            $buffer[] = ['entry' => $normalizedEntry, 'html' => $html, 'bytes' => $bytes];
            $bufferBytes += $bytes;
        }

        if ($buffer !== []) {
            $chunks[] = $buffer;
        }

        $tempFiles = [];
        $prefix = 'batch_' . uniqid('', true) . '_';

        try {
            foreach ($chunks as $index => $chunk) {
                $chunkHtml = view('pdf.checklist_batch', array_merge($viewData, [
                    'entries' => array_column($chunk, 'entry'),
                ]))->render();

                $path = $tempDir . DIRECTORY_SEPARATOR . $prefix . $index . '.pdf';
                file_put_contents($path, $this->renderPdf($chunkHtml, $orientation));
                $tempFiles[] = $path;
            }

            return $this->pdfAttachmentResponse(
                $this->mergePdfFiles($tempFiles),
                $downloadName
            );
        } finally {
            foreach ($tempFiles as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }
    }

    private function limitEntryToDateRange(array $entry, string $start, string $end): array
    {
        $startDay = (int) substr($start, 8, 2);
        $endDay = (int) substr($end, 8, 2);

        if ($startDay < 1 || $endDay < $startDay) {
            return $entry;
        }

        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $allowedDays = array_fill_keys(range($startDay, $endDay), true);
        $filterDayList = fn ($days) => array_values(array_filter(
            is_array($days) ? $days : [],
            fn ($day) => isset($allowedDays[(int) $day])
        ));
        $filterDayMap = function ($map) use ($allowedDays) {
            if (!is_array($map)) {
                return $map;
            }

            return collect($map)
                ->filter(fn ($value, $day) => isset($allowedDays[(int) $day]))
                ->all();
        };

        foreach (['approved_days', 'submitted_days', 'leave_days'] as $key) {
            if (array_key_exists($key, $form)) {
                $form[$key] = $filterDayList($form[$key]);
            }
        }

        if (is_array($form['days'] ?? null)) {
            $form['days'] = $filterDayList($form['days']);
        }

        foreach (['area_scans_by_day', 'approval_requests_by_day'] as $key) {
            if (array_key_exists($key, $form)) {
                $form[$key] = $filterDayMap($form[$key]);
            }
        }

        if (is_array($form['approved_days_by_area'] ?? null)) {
            $form['approved_days_by_area'] = collect($form['approved_days_by_area'])
                ->map(fn ($days) => $filterDayList($days))
                ->all();
        }

        if (is_array($form['rows'] ?? null)) {
            $form['rows'] = array_values(array_filter($form['rows'], function ($row) use ($allowedDays) {
                if (!is_array($row) || !array_key_exists('day', $row)) {
                    return true;
                }

                return isset($allowedDays[(int) $row['day']]);
            }));
        }

        if (is_array($form['rows_by_area'] ?? null)) {
            $form['rows_by_area'] = collect($form['rows_by_area'])
                ->map(function ($rows) use ($filterDayMap) {
                    if (!is_array($rows)) {
                        return $rows;
                    }

                    return collect($rows)
                        ->map(function ($row) use ($filterDayMap) {
                            if (is_array($row) && is_array($row['days'] ?? null)) {
                                $row['days'] = $filterDayMap($row['days']);
                            }

                            return $row;
                        })
                        ->all();
                })
                ->all();
        }

        if (is_array($form['sections'] ?? null)) {
            $form['sections'] = collect($form['sections'])
                ->map(function ($section) use ($filterDayMap) {
                    if (!is_array($section)) {
                        return $section;
                    }

                    if (is_array($section['items'] ?? null)) {
                        $section['items'] = collect($section['items'])
                            ->map(function ($item) use ($filterDayMap) {
                                if (is_array($item) && is_array($item['days'] ?? null)) {
                                    $item['days'] = $filterDayMap($item['days']);
                                }

                                return $item;
                            })
                            ->all();
                    }

                    return $section;
                })
                ->all();
        }

        if (isset($form['active_day']) && !isset($allowedDays[(int) $form['active_day']])) {
            $form['active_day'] = $startDay;
        }

        $entry['form'] = $form;

        return $entry;
    }

    private function renderPdf(string $html, string $orientation): string
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('tempDir', $this->ensureDompdfWorkDir('temp'));
        $options->set('fontDir', $this->ensureDompdfWorkDir('fonts'));
        $options->set('fontCache', $this->ensureDompdfWorkDir('fonts'));

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4', $orientation);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    private function mergePdfFiles(array $files): string
    {
        $pdf = new Fpdi();

        foreach ($files as $file) {
            $pageCount = $pdf->setSourceFile($file);

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $template = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($template);
                $orientation = ($size['orientation'] ?? ($size['width'] > $size['height'] ? 'L' : 'P')) === 'L' ? 'L' : 'P';

                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->useTemplate($template, 0, 0, $size['width'], $size['height']);
            }
        }

        return $pdf->Output('S');
    }

    private function pdfAttachmentResponse(string $content, string $downloadName)
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function resolvePdfOrientation(array $entry): string
    {
        $landscapeTemplates = [
            'kompresor_harian', 'charger_baterai', 'checklist_baterai', 'unit_cooler',
            'non_warehouse_sanitation', 'personal_hygiene_karyawan',
            'sarana_dan_prasarana', 'inspeksi_loker', 'printer', 'cctv', 'kotak_p3k', 'apar_smoke_detector_fire_alarm',
        ];
        $tid = (string) ($entry['template_id'] ?? '');

        return in_array($tid, $landscapeTemplates, true) ? 'landscape' : 'portrait';
    }

    private function ensureDompdfWorkDir(string $segment): string
    {
        $path = storage_path('app/dompdf/' . $segment);
        if (!is_dir($path) && !@mkdir($path, 0775, true) && !is_dir($path)) {
            throw new \RuntimeException('Failed to create Dompdf directory: ' . $path);
        }

        return $path;
    }

    private function resolveChecklistAbilities(Request $request): array
    {
        $accessRules = $this->accessRules();
        $user = $request->user();

        return [
            'delete_entries' => $accessRules->allows($user, 'gmiic_checklist', 'delete_entries'),
            'qr_bypass_manage' => $accessRules->allows($user, 'gmiic_checklist', 'qr_bypass_manage'),
            'kotak_p3k_hse_approve' => $accessRules->allows($user, 'gmiic_checklist', 'kotak_p3k_hse_approve'),
            'fire_safety_hse_approve' => $accessRules->allows($user, 'gmiic_checklist', 'fire_safety_hse_approve'),
            'warehouse_final_approve' => $accessRules->allows($user, 'gmiic_checklist', 'warehouse_final_approve'),
        ];
    }

    private function resolveChecklistSettings(): array
    {
        return [
            'qr_bypass_enabled' => $this->accessRules()->booleanSetting('gmiic_checklist', 'qr_bypass_enabled'),
        ];
    }

    private function getChecklistEntries($user = null, ?int $perPage = null, string $templateId = '', string $selectedDate = '', ?array $templatePermissions = null)
    {
        if ($selectedDate === '') {
            $selectedDate = now()->format('Y-m-d');
        }

        $allowedTemplateIds = $this->getAllowedChecklistTemplateIds($user, 'view', $templatePermissions);
        $monthlyTemplates = ['kotak_p3k', 'apar_smoke_detector_fire_alarm'];
        $monthlyDateValueTemplates = ['inspeksi_loker'];
        $weeklyTemplates = ['genset_running', 'site_visit_maintenance'];

        $templateIdsByCode = ChecklistTemplate::query()
            ->where('module', self::CHECKLIST_MODULE)
            ->pluck('id', 'code')
            ->all();
        $allowedTemplateRecordIds = array_values(array_intersect_key(
            $templateIdsByCode,
            array_flip($allowedTemplateIds)
        ));

        $query = ChecklistHeader::query()->whereIn('template_id', $allowedTemplateRecordIds);
        if ($templateId !== '') {
            $query->where('template_id', $templateIdsByCode[$templateId] ?? 0);
        }

        if ($selectedDate !== '') {
            $this->applyChecklistDateSqlFilter($query, $selectedDate, $templateId, $monthlyTemplates, $monthlyDateValueTemplates, $weeklyTemplates, $templateIdsByCode, $allowedTemplateRecordIds);
        }

        if ($perPage !== null) {
            $page = max(1, (int) request()->input('page', 1));
            $headers = $query
                ->with([
                    'template:id,code,module,name',
                    'creator:id,name,account',
                    'media',
                ])
                ->orderByDesc('updated_at')
                ->paginate($perPage, ['*'], 'page', $page);

            $headers->setCollection(
                $headers->getCollection()
                    ->map(fn (ChecklistHeader $header) => $this->extractEntryFromHeader($header))
                    ->filter(fn ($entry) => is_array($entry) && !empty($entry))
                    ->values()
            );

            return $headers;
        }

        return $query
            ->with('template:id,code,module,name')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (ChecklistHeader $header) => $this->extractEntryFromHeader($header))
            ->filter(fn ($entry) => is_array($entry) && !empty($entry))
            ->when($selectedDate !== '', fn ($entries) => $entries->filter(fn ($entry) => $this->matchesSelectedDateFilter($entry, $selectedDate)))
            ->values()
            ->all();
    }

    private function applyChecklistDateSqlFilter($query, string $selectedDate, string $templateId, array $monthlyTemplates, array $monthlyDateValueTemplates, array $weeklyTemplates, array $templateIdsByCode, array $allowedTemplateRecordIds): void
    {
        $year = date('Y', strtotime($selectedDate));
        $formattedDisplayDate = $this->formatChecklistDisplayDateForQuery($selectedDate);
        $monthKey = $this->resolveChecklistMonthKey($selectedDate);
        $periodMatchTemplates = ['pengangkutan_sampah_pt_sier'];
        $monthPrefix = substr($selectedDate, 0, 7);
        $dateValues = array_values(array_filter([$selectedDate, $formattedDisplayDate], fn ($value) => is_string($value) && $value !== ''));
        $headers = fn () => ChecklistHeader::query()
            ->whereIn('template_id', $allowedTemplateRecordIds)
            ->when($templateId !== '', fn ($query) => $query->where('template_id', $templateIdsByCode[$templateId] ?? 0));
        $matchingHeaderIds = $headers()
            ->where('period_type', 'date')
            ->whereIn('period_value', $dateValues)
            ->pluck('id')
            ->all();

        $periodDateIds = $headers()
            ->where('period_type', 'period')
            ->where(function ($periodValueQuery) use ($monthPrefix, $dateValues) {
                $periodValueQuery
                    ->where('period_value', 'like', $monthPrefix . '%')
                    ->orWhereIn('period_value', $dateValues);
            })
            ->where(function ($jsonDateQuery) use ($selectedDate, $formattedDisplayDate) {
                $jsonDateQuery->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload_summary_json, '$.form.date_value')) = ?", [$selectedDate]);

                if ($formattedDisplayDate !== null) {
                    $jsonDateQuery->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload_summary_json, '$.form.date')) = ?", [$formattedDisplayDate]);
                }
            })
            ->pluck('id')
            ->all();
        $matchingHeaderIds = array_merge($matchingHeaderIds, $periodDateIds);

        $weeklyTemplateIds = array_values(array_intersect(
            array_filter(array_map(fn ($code) => $templateIdsByCode[$code] ?? null, $weeklyTemplates)),
            $allowedTemplateRecordIds
        ));

        if ($weeklyTemplateIds && ($templateId === '' || in_array($templateId, $weeklyTemplates, true))) {
            $weeklyDateIds = $headers()
                ->whereIn('template_id', $weeklyTemplateIds)
                ->where('period_type', 'week')
                ->where(function ($jsonDateQuery) use ($selectedDate, $formattedDisplayDate) {
                    $jsonDateQuery->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload_summary_json, '$.form.date_value')) = ?", [$selectedDate]);

                    if ($formattedDisplayDate !== null) {
                        $jsonDateQuery->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload_summary_json, '$.form.date')) = ?", [$formattedDisplayDate]);
                    }
                })
                ->pluck('id')
                ->all();
            $matchingHeaderIds = array_merge($matchingHeaderIds, $weeklyDateIds);
        }

        if ($templateId === '' || in_array($templateId, $monthlyTemplates, true)) {
            $monthlyTemplateRecordIds = array_values(array_filter(array_map(
                fn ($code) => $templateIdsByCode[$code] ?? null,
                $monthlyTemplates
            )));

            if ($monthlyTemplateRecordIds && $formattedDisplayDate !== null && $monthKey !== null) {
                $monthlyDateIds = $headers()
                    ->whereIn('template_id', $monthlyTemplateRecordIds)
                    ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload_summary_json, '$.form.year')) = ?", [$year])
                    ->where(function ($nestedQuery) use ($formattedDisplayDate, $monthKey) {
                        $nestedQuery
                            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload_summary_json, '$.form.monthly_check_dates.{$monthKey}')) = ?", [$formattedDisplayDate])
                            ->orWhereRaw("JSON_SEARCH(JSON_EXTRACT(payload_summary_json, '$.form.location_entries'), 'one', ?, NULL, '$.*.monthly_check_dates.{$monthKey}') IS NOT NULL", [$formattedDisplayDate])
                            ->orWhereRaw("JSON_SEARCH(JSON_EXTRACT(payload_summary_json, '$.form.location_records'), 'one', ?, NULL, '$.*.monthly_check_dates.{$monthKey}') IS NOT NULL", [$formattedDisplayDate]);
                    })
                    ->pluck('id')
                    ->all();
                $matchingHeaderIds = array_merge($matchingHeaderIds, $monthlyDateIds);
            }
        }

        if ($templateId === '' || in_array($templateId, $monthlyDateValueTemplates, true)) {
            $monthlyValueTemplateRecordIds = array_values(array_filter(array_map(
                fn ($code) => $templateIdsByCode[$code] ?? null,
                $monthlyDateValueTemplates
            )));

            if ($monthlyValueTemplateRecordIds) {
                $monthlyValueIds = $headers()
                    ->whereIn('template_id', $monthlyValueTemplateRecordIds)
                    ->where('period_value', 'like', $monthPrefix . '%')
                    ->pluck('id')
                    ->all();
                $matchingHeaderIds = array_merge($matchingHeaderIds, $monthlyValueIds);
            }
        }

        if ($templateId === '' || in_array($templateId, $periodMatchTemplates, true)) {
            $periodMatchTemplateRecordIds = array_values(array_filter(array_map(
                fn ($code) => $templateIdsByCode[$code] ?? null,
                $periodMatchTemplates
            )));

            if ($periodMatchTemplateRecordIds) {
                $periodMatchIds = $headers()
                    ->whereIn('template_id', $periodMatchTemplateRecordIds)
                    ->where('period_value', $monthPrefix)
                    ->pluck('id')
                    ->all();
                $matchingHeaderIds = array_merge($matchingHeaderIds, $periodMatchIds);
            }
        }

        $query->whereIn('checklist_headers.id', array_values(array_unique($matchingHeaderIds)));
    }

    private function resolveChecklistDisplayMonthName(string $date): ?string
    {
        if (!preg_match('/^\d{4}-(\d{2})-\d{2}$/', $date, $matches)) {
            return null;
        }

        return [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ][$matches[1]] ?? null;
    }

    private function matchesSelectedDateFilter(array $entry, string $selectedDate): bool
    {
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $templateId = (string) ($entry['template_id'] ?? '');
        $selectedYear = date('Y', strtotime($selectedDate));
        $selectedMonthPrefix = substr($selectedDate, 0, 7);
        $formattedDisplayDate = $this->formatChecklistDisplayDateForQuery($selectedDate);
        $monthKey = $this->resolveChecklistMonthKey($selectedDate);

        $dateValue = trim((string) ($form['date_value'] ?? ''));
        $date = trim((string) ($form['date'] ?? ''));
        $year = trim((string) ($form['year'] ?? ''));
        $monthlyCheckDates = is_array($form['monthly_check_dates'] ?? null) ? $form['monthly_check_dates'] : [];

        if ($dateValue !== '' && $dateValue === $selectedDate) {
            return true;
        }

        if (in_array($templateId, ['inspeksi_loker'], true) && $dateValue !== '' && substr($dateValue, 0, 7) === $selectedMonthPrefix) {
            return true;
        }

        if (in_array($templateId, ['pengangkutan_sampah_pt_sier'], true) && $selectedMonthPrefix !== '' && trim((string) ($form['period'] ?? '')) === $selectedMonthPrefix) {
            return true;
        }

        if ($formattedDisplayDate !== '' && $date !== '' && $date === $formattedDisplayDate) {
            return true;
        }

        if ($year !== '' && $selectedYear !== '' && $year === $selectedYear && $monthKey !== null) {
            if (isset($monthlyCheckDates[$monthKey]) && trim((string) $monthlyCheckDates[$monthKey]) !== '' && trim((string) $monthlyCheckDates[$monthKey]) === $formattedDisplayDate) {
                return true;
            }

            foreach ([($form['location_entries'] ?? []), ($form['location_records'] ?? [])] as $locationGroup) {
                if (!is_array($locationGroup)) {
                    continue;
                }

                foreach ($locationGroup as $locationEntry) {
                    if (!is_array($locationEntry)) {
                        continue;
                    }

                    $locationMonthlyCheckDates = is_array($locationEntry['monthly_check_dates'] ?? null) ? $locationEntry['monthly_check_dates'] : [];
                    if (isset($locationMonthlyCheckDates[$monthKey]) && trim((string) $locationMonthlyCheckDates[$monthKey]) !== '' && trim((string) $locationMonthlyCheckDates[$monthKey]) === $formattedDisplayDate) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function resolveChecklistMonthKey(string $date): ?string
    {
        if (!preg_match('/^\d{4}-(\d{2})-\d{2}$/', $date, $matches)) {
            return null;
        }

        return [
            '01' => 'jan',
            '02' => 'feb',
            '03' => 'mar',
            '04' => 'apr',
            '05' => 'mei',
            '06' => 'jun',
            '07' => 'jul',
            '08' => 'agu',
            '09' => 'sep',
            '10' => 'okt',
            '11' => 'nov',
            '12' => 'des',
        ][$matches[1]] ?? null;
    }

    private function formatChecklistDisplayDateForQuery(string $date): ?string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return null;
        }

        [$year, $month, $day] = [$matches[1], $matches[2], $matches[3]];
        $monthNames = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        $monthName = $monthNames[$month] ?? null;
        if (!$monthName) {
            return null;
        }

        return ltrim($day, '0') . ' ' . $monthName . ' ' . $year;
    }

    private function findChecklistEntry(string $entryCode, $user = null, bool $enforceScope = false): ?array
    {
        $baseQuery = ChecklistHeader::query()
            ->with(['template:id,code,module', 'media'])
            ->where('entry_code', $entryCode)
            ->whereHas('template', fn ($query) => $query->where('module', self::CHECKLIST_MODULE));

        $header = $baseQuery->first();

        if (!$header) {
            return null;
        }

        if ($enforceScope && !$this->canAccessChecklistTemplate($user, (string) $header->template?->code, 'view')) {
            abort(403, 'Checklist ini berada di luar akses template departement Anda.');
        }

        $entry = $this->extractEntryFromHeader($header);

        return is_array($entry) ? $entry : null;
    }

    private function getChecklistTemplatePermissionConfig(): array
    {
        return (array) data_get(
            $this->accessRules()->modules(),
            'gmiic_checklist.template_permissions',
            []
        );
    }

    private function getChecklistTemplatePermissions($user): array
    {
        $permissions = [];
        $accessRules = $this->accessRules();

        foreach ($this->getChecklistTemplatePermissionConfig() as $templateId => $actions) {
            $permissions[$templateId] = [];

            foreach ((array) $actions as $action => $rules) {
                $permissions[$templateId][$action] = $accessRules->allowsRules(
                    $user,
                    (array) $rules
                );
            }
        }

        return $permissions;
    }

    private function getAllowedChecklistTemplateIds($user, string $action = 'view', ?array $permissions = null): array
    {
        return array_values(array_keys(array_filter(
            $permissions ?? $this->getChecklistTemplatePermissions($user),
            fn ($permissions) => !empty($permissions[$action])
        )));
    }

    private function canAccessChecklistTemplate($user, string $templateId, string $action = 'view'): bool
    {
        $normalizedTemplateId = trim($templateId);
        if ($normalizedTemplateId === '') {
            return false;
        }

        $rules = (array) data_get(
            $this->getChecklistTemplatePermissionConfig(),
            "{$normalizedTemplateId}.{$action}",
            []
        );

        if (empty($rules)) {
            return false;
        }

        return $this->accessRules()->allowsRules($user, $rules);
    }

    private function authorizeChecklistTemplate($user, string $templateId, string $action = 'view'): void
    {
        if ($this->canAccessChecklistTemplate($user, $templateId, $action)) {
            return;
        }

        if ($action === 'approve') {
            abort(403, 'Anda tidak memiliki akses approve untuk template checklist ini.');
        }

        abort(403, 'Template checklist ini berada di luar akses Anda.');
    }

    private function extractEntryFromHeader(ChecklistHeader $header): ?array
    {
        $entry = $header->payload_summary_json;

        if (!is_array($entry) || empty($entry)) {
            $latestState = $header->states()->orderByDesc('version_no')->first();
            $entry = $latestState?->state_json;
        }

        if (!is_array($entry) || empty($entry)) {
            return null;
        }

        $entry['id'] = (string) ($entry['id'] ?? $header->entry_code);
        $entry['template_id'] = (string) ($entry['template_id'] ?? $header->template?->code ?? '');
        $entry['name'] = (string) ($entry['name'] ?? $header->title ?? $header->template?->name ?? '');
        $entry['form'] = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $entry = $this->attachChecklistMedia($header, $entry);
        $entry['created_at'] = $header->created_at?->format('H.i');
        $entry['created_date'] = $header->created_at?->format('d/m/Y');
        $entry['approved_at'] = $header->approved_at?->format('H.i');
        $entry['user'] = $header->creator?->name ?? $header->creator?->account ?? '';

        return $entry;
    }

    private function normalizePdfEntry(array $entry): array
    {
        $entry['form'] = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $entry['form'] = $this->normalizePdfValue($entry['form']);

        return $entry;
    }

    private function normalizePdfValue(mixed $value, ?string $key = null): mixed
    {
        if (is_array($value)) {
            $normalized = [];
            foreach ($value as $childKey => $childValue) {
                $normalized[$childKey] = $key === 'days'
                    ? $this->normalizePdfValue($childValue, 'status')
                    : $this->normalizePdfValue($childValue, (string) $childKey);
            }

            return $normalized;
        }

        if ($key === 'status' || $key === 'days') {
            if ($value === true || $value === 1 || $value === '1' || in_array(strtolower(trim((string) $value)), ['yes', 'true', 'checked', 'check', 'ok', 'pass', 'valid'], true)) {
                return 'yes';
            }

            if ($value === false || $value === 0 || $value === '0' || in_array(strtolower(trim((string) $value)), ['no', 'false', 'unchecked', 'cross', 'fail', 'invalid'], true)) {
                return 'no';
            }
        }

        return $value;
    }

    private function normalizeEntryPayload(array $entry): array
    {
        $entryId = trim((string) ($entry['id'] ?? ''));
        $templateCode = trim((string) ($entry['template_id'] ?? ''));

        if ($entryId === '' || $templateCode === '') {
            abort(422, 'Data checklist tidak valid.');
        }

        $entry['id'] = $entryId;
        $entry['template_id'] = $templateCode;
        $entry['name'] = trim((string) ($entry['name'] ?? $templateCode));
        $entry['form'] = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        if ($templateCode === 'kotak_p3k') {
            $entry['form'] = $this->normalizeKotakP3KQuantities($entry['form']);
        }

        return $entry;
    }

    private function normalizeKotakP3KQuantities(array $form): array
    {
        $normalizeItems = function (array $items): array {
            foreach ($items as &$item) {
                if (! is_array($item)) {
                    continue;
                }

                $months = is_array($item['months'] ?? null) ? $item['months'] : [];
                if (($item['id'] ?? '') === 'kondisi_kotak_p3k') {
                    foreach ($months as $monthKey => $value) {
                        $status = is_array($value)
                            ? trim((string) ($value['status'] ?? ''))
                            : trim((string) $value);
                        if ($status !== '' && ! in_array($status, ['yes', 'no'], true)) {
                            abort(422, 'Kondisi kotak P3K harus berupa centang atau silang.');
                        }
                        $months[$monthKey] = $status;
                    }
                    $item['months'] = $months;
                    continue;
                }

                foreach ($months as $monthKey => $value) {
                    if (! is_array($value)) {
                        abort(422, 'Jumlah A dan R Kotak P3K harus berupa bilangan bulat non-negatif.');
                    }

                    foreach (['a', 'r'] as $column) {
                        $quantity = trim((string) ($value[$column] ?? ''));
                        if ($quantity !== '' && ! preg_match('/^\d+$/', $quantity)) {
                            abort(422, 'Jumlah A dan R Kotak P3K harus berupa bilangan bulat non-negatif.');
                        }
                        $value[$column] = $quantity;
                    }
                    $months[$monthKey] = $value;
                }
                $item['months'] = $months;
            }
            unset($item);

            return $items;
        };

        if (is_array($form['items'] ?? null)) {
            $form['items'] = $normalizeItems($form['items']);
        }
        if (is_array($form['location_entries'] ?? null)) {
            foreach ($form['location_entries'] as &$locationState) {
                if (is_array($locationState) && is_array($locationState['items'] ?? null)) {
                    $locationState['items'] = $normalizeItems($locationState['items']);
                }
            }
            unset($locationState);
        }

        return $form;
    }

    private function persistEntry(array $entry, Request $request): array
    {
        $hasMediaPayload = $this->hasChecklistMediaPayload($entry);
        $template = ChecklistTemplate::query()->firstOrCreate(
            ['code' => $entry['template_id']],
            [
                'name' => $entry['name'],
                'module' => self::CHECKLIST_MODULE,
                'version_no' => 1,
                'is_active' => true,
            ]
        );

        $header = ChecklistHeader::query()->firstOrNew([
            'entry_code' => $entry['id'],
        ]);
        $media = $this->extractChecklistMedia($entry);
        if (!$hasMediaPayload && $header->exists) {
            $header->loadMissing(['template', 'media']);
            $media = $this->extractChecklistMedia(
                $this->extractEntryFromHeader($header) ?? []
            );
            $hasMediaPayload = true;
        }
        $entry = $this->stripChecklistMedia($entry);

        $wasApproved = (bool) $header->approved_at;
        $isApproved = (bool) data_get($entry, 'form.approved');
        $header->template_id = $template->id;
        $header->title = $entry['name'];
        $header->period_type = $this->resolvePeriodType($entry);
        $header->period_value = $this->resolvePeriodValue($entry);
        $header->area_code = $this->resolveAreaCode($entry);
        $header->location_code = $this->resolveLocationCode($entry);
        $header->status = $this->resolveHeaderStatus($entry);
        $header->current_step = $this->resolveCurrentStep($entry);
        $header->payload_summary_json = $entry;

        if (!$header->exists) {
            $header->created_by = optional($request->user())->id;
        }

        if ($isApproved && !$wasApproved) {
            $header->approved_by = optional($request->user())->id;
            $header->approved_at = now();
        } elseif (!$isApproved) {
            $header->approved_by = null;
            $header->approved_at = null;
        }

        $header->save();

        $state = $header->states()->orderByDesc('version_no')->first();
        if (!$state) {
            $state = new ChecklistState([
                'checklist_header_id' => $header->id,
                'version_no' => 1,
            ]);
        }

        $state->state_json = $entry;
        $state->saved_by = optional($request->user())->id;
        $state->saved_at = now();
        $state->save();

        if ($hasMediaPayload) {
            $this->syncChecklistMedia($header, $media);
        }

        return $this->extractEntryFromHeader($header->fresh(['template', 'media']));
    }

    private function extractChecklistMedia(array $entry): array
    {
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $media = [];
        $pathsByScope = is_array($form['area_photo_paths'] ?? null) ? $form['area_photo_paths'] : [];
        $urlsByScope = is_array($form['area_photo_urls'] ?? null) ? $form['area_photo_urls'] : [];
        $namesByScope = is_array($form['area_photo_names'] ?? null) ? $form['area_photo_names'] : [];

        foreach (array_unique(array_merge(array_keys($pathsByScope), array_keys($urlsByScope), array_keys($namesByScope))) as $scopeKey) {
            $paths = $this->normalizeChecklistMediaBucket($pathsByScope[$scopeKey] ?? []);
            $urls = $this->normalizeChecklistMediaBucket($urlsByScope[$scopeKey] ?? []);
            $names = $this->normalizeChecklistMediaBucket($namesByScope[$scopeKey] ?? []);
            $count = max(count($paths), count($urls), count($names));

            for ($index = 0; $index < $count; $index++) {
                $media[] = [
                    'media_type' => 'area',
                    'scope_key' => (string) $scopeKey,
                    'path' => (string) ($paths[$index] ?? ''),
                    'url' => (string) ($urls[$index] ?? ''),
                    'original_name' => (string) ($names[$index] ?? ''),
                    'sort_order' => $index,
                ];
            }
        }

        foreach ((array) ($form['rows'] ?? []) as $row) {
            if (!is_array($row) || !isset($row['day'])) {
                continue;
            }

            $path = (string) ($row['collector_photo_path'] ?? '');
            $url = (string) ($row['collector_photo_url'] ?? $row['collector_photo_preview'] ?? '');
            $name = (string) ($row['collector_photo_name'] ?? '');
            if ($path !== '' || $url !== '' || $name !== '') {
                $media[] = [
                    'media_type' => 'waste_transport',
                    'scope_key' => (string) ((int) $row['day']),
                    'path' => $path,
                    'url' => $url,
                    'original_name' => $name,
                    'sort_order' => 0,
                ];
            }
        }

        return $media;
    }

    private function normalizeChecklistMediaBucket(mixed $bucket): array
    {
        if (is_array($bucket)) {
            return array_values($bucket);
        }

        $value = trim((string) $bucket);

        return $value === '' ? [] : [$value];
    }

    private function hasChecklistMediaPayload(array $entry): bool
    {
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        foreach (['area_photo_paths', 'area_photo_urls', 'area_photo_names'] as $field) {
            if (array_key_exists($field, $form)) {
                return true;
            }
        }

        foreach ((array) ($form['rows'] ?? []) as $row) {
            if (is_array($row) && (
                array_key_exists('collector_photo_path', $row)
                || array_key_exists('collector_photo_url', $row)
                || array_key_exists('collector_photo_name', $row)
                || array_key_exists('collector_photo_preview', $row)
            )) {
                return true;
            }
        }

        return false;
    }

    private function stripChecklistMedia(array $entry): array
    {
        unset(
            $entry['form']['area_photo_paths'],
            $entry['form']['area_photo_urls'],
            $entry['form']['area_photo_names']
        );

        foreach ((array) ($entry['form']['rows'] ?? []) as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            unset(
                $entry['form']['rows'][$index]['collector_photo_path'],
                $entry['form']['rows'][$index]['collector_photo_url'],
                $entry['form']['rows'][$index]['collector_photo_name'],
                $entry['form']['rows'][$index]['collector_photo_preview']
            );
        }

        return $entry;
    }

    private function syncChecklistMedia(ChecklistHeader $header, array $media): void
    {
        $rows = [];
        foreach ($media as $item) {
            $path = trim((string) ($item['path'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            $dataUri = str_starts_with($path, 'data:image/') ? $path : (str_starts_with($url, 'data:image/') ? $url : '');
            if ($dataUri !== '') {
                [$path, $url] = $this->storeChecklistDataUri($dataUri, (string) $item['media_type']);
            } elseif ($path === '' && $url !== '') {
                $path = $this->checklistStoragePathFromUrl($url);
            }

            if ($path === '') {
                continue;
            }

            $this->ensureChecklistMediaFileStored($path);
            $url = Storage::disk('checklist_media')->url($path);

            $rows[] = [
                'checklist_header_id' => $header->id,
                'media_type' => (string) $item['media_type'],
                'scope_key' => (string) $item['scope_key'],
                'path' => $path,
                'url' => $url,
                'original_name' => mb_substr((string) ($item['original_name'] ?? ''), 0, 255),
                'sort_order' => (int) $item['sort_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $header->media()->delete();
        if ($rows !== []) {
            ChecklistMedia::query()->insert($rows);
        }
    }

    private function storeChecklistDataUri(string $dataUri, string $mediaType): array
    {
        if (!preg_match('/^data:image\/(jpeg|jpg|png|gif|webp);base64,([A-Za-z0-9+\/=\r\n]+)$/', $dataUri, $matches)) {
            abort(422, 'Format foto checklist tidak valid.');
        }

        $contents = base64_decode($matches[2], true);
        if ($contents === false || strlen($contents) > 8 * 1024 * 1024) {
            abort(422, 'Ukuran foto checklist melebihi batas.');
        }

        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $directory = 'checklist/' . ($mediaType === 'waste_transport' ? 'waste-transport' : 'legacy') . '/' . now()->format('Y/m');
        $path = $directory . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!Storage::disk('checklist_media')->put($path, $contents)) {
            abort(500, 'Foto checklist gagal dipindahkan ke penyimpanan file.');
        }

        return [$path, Storage::disk('checklist_media')->url($path)];
    }

    private function checklistStoragePathFromUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path)) {
            return '';
        }

        foreach (['/gmiic/checklist/media/', '/storage/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return substr($path, strlen($prefix));
            }
        }

        return '';
    }

    private function ensureChecklistMediaFileStored(string $path): void
    {
        if (
            !str_starts_with($path, 'checklist/')
            || str_contains($path, '..')
        ) {
            abort(422, 'Path foto checklist tidak valid.');
        }

        $disk = Storage::disk('checklist_media');
        if ($disk->exists($path)) {
            return;
        }

        $legacyDisk = Storage::disk('public');
        $legacyPublicPath = public_path('storage/' . $path);
        $legacyExistsOnDisk = $legacyDisk->exists($path);
        if (!$legacyExistsOnDisk && !File::isFile($legacyPublicPath)) {
            abort(422, 'File foto checklist tidak ditemukan di penyimpanan.');
        }

        $stream = $legacyExistsOnDisk
            ? $legacyDisk->readStream($path)
            : fopen($legacyPublicPath, 'rb');
        if (!is_resource($stream)) {
            abort(500, 'File foto checklist gagal dibaca dari penyimpanan lama.');
        }

        try {
            if (!$disk->writeStream($path, $stream)) {
                abort(500, 'File foto checklist gagal dipindahkan ke penyimpanan baru.');
            }
        } finally {
            fclose($stream);
        }
    }

    private function attachChecklistMedia(ChecklistHeader $header, array $entry): array
    {
        $mediaItems = $header->relationLoaded('media')
            ? $header->getRelation('media')
            : $header->media()->get();
        $areaPaths = (array) data_get($entry, 'form.area_photo_paths', []);
        $areaUrls = (array) data_get($entry, 'form.area_photo_urls', []);
        $areaNames = (array) data_get($entry, 'form.area_photo_names', []);
        $rows = (array) data_get($entry, 'form.rows', []);

        foreach ($mediaItems as $item) {
            if ($item->media_type === 'waste_transport') {
                foreach ($rows as $index => $row) {
                    if ((string) ($row['day'] ?? '') !== (string) $item->scope_key) {
                        continue;
                    }
                    $rows[$index]['collector_photo_path'] = $item->path;
                    $rows[$index]['collector_photo_url'] = $item->url;
                    $rows[$index]['collector_photo_name'] = $item->original_name;
                    unset($rows[$index]['collector_photo_preview']);
                }
                continue;
            }

            if ($item->media_type !== 'area') {
                continue;
            }
            $scope = (string) $item->scope_key;
            $areaPaths[$scope] = array_values((array) ($areaPaths[$scope] ?? []));
            $areaUrls[$scope] = array_values((array) ($areaUrls[$scope] ?? []));
            $areaNames[$scope] = array_values((array) ($areaNames[$scope] ?? []));
            $areaPaths[$scope][$item->sort_order] = $item->path;
            $areaUrls[$scope][$item->sort_order] = $item->url;
            $areaNames[$scope][$item->sort_order] = $item->original_name ?? '';
            ksort($areaPaths[$scope]);
            ksort($areaUrls[$scope]);
            ksort($areaNames[$scope]);
            $areaPaths[$scope] = array_values($areaPaths[$scope]);
            $areaUrls[$scope] = array_values($areaUrls[$scope]);
            $areaNames[$scope] = array_values($areaNames[$scope]);
        }

        foreach (array_unique(array_merge(array_keys($areaPaths), array_keys($areaUrls))) as $scope) {
            $paths = $this->normalizeChecklistMediaBucket($areaPaths[$scope] ?? []);
            $urls = $this->normalizeChecklistMediaBucket($areaUrls[$scope] ?? []);
            $count = max(count($paths), count($urls));
            for ($index = 0; $index < $count; $index++) {
                [$path, $url] = $this->checklistMediaUrlForResponse(
                    (string) ($paths[$index] ?? ''),
                    (string) ($urls[$index] ?? ''),
                );
                $paths[$index] = $path;
                $urls[$index] = $url;
            }
            $areaPaths[$scope] = array_values($paths);
            $areaUrls[$scope] = array_values($urls);
        }

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            [$path, $url] = $this->checklistMediaUrlForResponse(
                (string) ($row['collector_photo_path'] ?? ''),
                (string) ($row['collector_photo_url'] ?? $row['collector_photo_preview'] ?? ''),
            );
            if ($path !== '') {
                $rows[$index]['collector_photo_path'] = $path;
            }
            if ($url !== '') {
                $rows[$index]['collector_photo_url'] = $url;
                unset($rows[$index]['collector_photo_preview']);
            }
        }

        data_set($entry, 'form.area_photo_paths', $areaPaths);
        data_set($entry, 'form.area_photo_urls', $areaUrls);
        data_set($entry, 'form.area_photo_names', $areaNames);
        if (array_key_exists('rows', $entry['form'])) {
            $entry['form']['rows'] = $rows;
        }

        return $entry;
    }

    private function checklistMediaUrlForResponse(string $path, string $url): array
    {
        $path = trim($path);
        $url = trim($url);
        if ($path === '') {
            $path = $this->checklistStoragePathFromUrl($url);
        }

        if (
            $path === ''
            || !str_starts_with($path, 'checklist/')
            || str_contains($path, '..')
            || !preg_match('/^checklist\/[A-Za-z0-9._\/-]+$/', $path)
        ) {
            return [$path, $url];
        }

        return [$path, Storage::disk('checklist_media')->url($path)];
    }

    private function resolvePeriodType(array $entry): ?string
    {
        if (trim((string) data_get($entry, 'form.period_value')) !== '') {
            return 'week';
        }

        if (trim((string) data_get($entry, 'form.period')) !== '') {
            return 'period';
        }

        if (trim((string) data_get($entry, 'form.date_value')) !== '' || trim((string) data_get($entry, 'form.date')) !== '') {
            return 'date';
        }

        return null;
    }

    private function resolvePeriodValue(array $entry): ?string
    {
        foreach (['form.period_value', 'form.period', 'form.date_value', 'form.date'] as $path) {
            $value = trim((string) data_get($entry, $path));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function resolveAreaCode(array $entry): ?string
    {
        $selectedAreas = data_get($entry, 'form.selected_areas');
        if (is_array($selectedAreas) && count($selectedAreas) > 0) {
            return implode(',', array_map('strval', $selectedAreas));
        }

        foreach (['form.selected_area', 'form.area'] as $path) {
            $value = trim((string) data_get($entry, $path));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function resolveLocationCode(array $entry): ?string
    {
        foreach (['form.location', 'form.card_type'] as $path) {
            $value = trim((string) data_get($entry, $path));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function resolveCurrentStep(array $entry): ?string
    {
        foreach (['form.selected_area', 'form.active_month', 'form.location', 'form.area'] as $path) {
            $value = trim((string) data_get($entry, $path));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function resolveHeaderStatus(array $entry): string
    {
        if ((bool) data_get($entry, 'form.approved')) {
            return 'approved';
        }

        if (
            in_array($entry['template_id'], ['kompresor_harian', 'charger_baterai', 'checklist_baterai'], true)
            && is_array(data_get($entry, 'form.approved_days'))
            && count(data_get($entry, 'form.approved_days')) > 0
        ) {
            return 'approved';
        }

        if (
            $entry['template_id'] === 'non_warehouse_sanitation'
            && is_array(data_get($entry, 'form.submitted_days'))
            && count(data_get($entry, 'form.submitted_days')) > 0
        ) {
            return 'waiting_hse';
        }

        if ($entry['template_id'] === 'kotak_p3k' && is_array(data_get($entry, 'form.submitted_months')) && count(data_get($entry, 'form.submitted_months')) > 0) {
            return 'waiting_hse';
        }

        if ($entry['template_id'] === 'apar_smoke_detector_fire_alarm' && is_array(data_get($entry, 'form.submitted_months')) && count(data_get($entry, 'form.submitted_months')) > 0) {
            return 'waiting_hse';
        }

        if ($entry['template_id'] === 'warehouse_sanitation_1' && trim((string) data_get($entry, 'form.verification.prepared_date')) !== '') {
            return 'waiting_manager';
        }

        if ($entry['template_id'] === 'personal_hygiene_karyawan' && trim((string) data_get($entry, 'form.generated_at')) !== '') {
            return 'generated';
        }

        return 'draft';
    }

    private function requiresWorkflowAuthorization(?array $existingEntry, array $nextEntry): bool
    {
        $templateId = (string) ($nextEntry['template_id'] ?? '');
        $currentForm = is_array($existingEntry['form'] ?? null) ? $existingEntry['form'] : [];
        $nextForm = is_array($nextEntry['form'] ?? null) ? $nextEntry['form'] : [];

        return match ($templateId) {
            'kotak_p3k' => $this->hasListExpanded($currentForm['submitted_months'] ?? [], $nextForm['submitted_months'] ?? [])
                || $this->hasListExpanded($currentForm['approved_months'] ?? [], $nextForm['approved_months'] ?? []),
            'non_warehouse_sanitation' => $this->hasListExpanded($currentForm['submitted_days'] ?? [], $nextForm['submitted_days'] ?? [])
                || $this->hasListExpanded($currentForm['approved_days'] ?? [], $nextForm['approved_days'] ?? []),
            'apar_smoke_detector_fire_alarm' => $this->hasListExpanded($currentForm['approved_months'] ?? [], $nextForm['approved_months'] ?? []),
            'pengangkutan_sampah_pt_sier' => $this->hasListExpanded($currentForm['approved_days'] ?? [], $nextForm['approved_days'] ?? []),
            'warehouse_sanitation_1' => !$this->isFilled($currentForm['verification']['prepared_date'] ?? null) && $this->isFilled($nextForm['verification']['prepared_date'] ?? null)
                || !$this->isFilled($currentForm['verification']['verified_date'] ?? null) && $this->isFilled($nextForm['verification']['verified_date'] ?? null),
            'sarana_dan_prasarana' => $this->hasMapListExpanded($currentForm['approved_days_by_area'] ?? [], $nextForm['approved_days_by_area'] ?? []),
            'patroli_security', 'printer', 'cctv', 'site_visit_hse' => $this->hasListExpanded($currentForm['approved_areas'] ?? [], $nextForm['approved_areas'] ?? []),
            'komputer_laptop' => $this->hasListExpanded($currentForm['approved_areas'] ?? [], $nextForm['approved_areas'] ?? []),
            default => !$this->isTruthy($currentForm['approved'] ?? false) && $this->isTruthy($nextForm['approved'] ?? false),
        };
    }

    private function ensureQrRequirementSatisfied(array $entry): void
    {
        if ($this->resolveChecklistSettings()['qr_bypass_enabled']) {
            return;
        }

        $templateId = (string) ($entry['template_id'] ?? '');
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];

        $hasRequiredQr = match ($templateId) {
            'kotak_p3k', 'apar_smoke_detector_fire_alarm' => $this->isFilled($this->latestListValue($form['approved_months'] ?? [], $form['monthly_barcodes'] ?? [])),
            'non_warehouse_sanitation' => $this->allExpectedSanitationAreasScanned($form),
            'warehouse_sanitation_1' => $this->isFilled($form['barcode'] ?? null),
            'sarana_dan_prasarana' => $this->hasSaranaPrasaranaScanForLatestApproval($form),
            'patroli_security', 'printer', 'cctv', 'site_visit_hse' => $this->isFilled($this->latestListValue($form['approved_areas'] ?? [], $form['area_barcodes'] ?? [])),
            'komputer_laptop' => $this->isFilled($this->latestListValue($form['approved_areas'] ?? [], $form['area_barcodes'] ?? [])),
            'site_visit_maintenance' => $this->hasMaintenanceQrScan($form),
            'genset_running', 'running_genset' => $this->hasGensetRunningQrScan($form),
            default => true,
        };

        if (!$hasRequiredQr) {
            abort(422, 'QRCode wajib discan sebelum approval saat QR bypass tidak aktif.');
        }
    }

    private function ensureKotakP3KMonthComplete(array $entry): void
    {
        $form = is_array($entry['form'] ?? null) ? $entry['form'] : [];
        $month = trim((string) ($form['active_month'] ?? ''));
        $locationId = trim((string) ($form['location'] ?? ''));
        $locationStates = is_array($form['location_entries'] ?? null) ? $form['location_entries'] : [];
        $state = $locationId !== '' && is_array($locationStates[$locationId] ?? null)
            ? $locationStates[$locationId]
            : $form;
        $items = is_array($state['items'] ?? null) ? $state['items'] : [];

        if ($month === '' || $items === []) {
            abort(422, 'Semua kolom bulan aktif Kotak P3K harus diisi sebelum approval.');
        }

        $hasCondition = false;
        $hasUnfilledAnswer = false;
        $hasNoAnswer = false;
        foreach ($items as $item) {
            if (! is_array($item)) {
                $hasUnfilledAnswer = true;
                continue;
            }

            $value = data_get($item, "months.{$month}");
            if (($item['id'] ?? '') === 'kondisi_kotak_p3k') {
                $hasCondition = true;
                if (! in_array($value, ['yes', 'no'], true)) {
                    $hasUnfilledAnswer = true;
                } elseif ($value === 'no') {
                    $hasNoAnswer = true;
                }
                continue;
            }

            if (! is_array($value) ||
                ! preg_match('/^\d+$/', (string) ($value['a'] ?? '')) ||
                ! preg_match('/^\d+$/', (string) ($value['r'] ?? ''))) {
                $hasUnfilledAnswer = true;
                continue;
            }

            if ((int) $value['r'] > 0) {
                $hasNoAnswer = true;
            }
        }

        if (! $hasCondition || $hasUnfilledAnswer) {
            abort(422, 'Semua kolom A/R dan kondisi kotak P3K bulan aktif harus diisi sebelum approval.');
        }

        $note = trim((string) data_get($state, "monthly_notes.{$month}", ''));
        if ($hasNoAnswer && $note === '') {
            abort(422, 'Isi keterangan jika kondisi kotak P3K silang atau ada item yang perlu diisi ulang.');
        }
    }

    private function allExpectedSanitationAreasScanned(array $form): bool
    {
        $approvedDays = array_values(array_filter((array) ($form['submitted_days'] ?? $form['approved_days'] ?? []), fn ($value) => $value !== null && $value !== ''));
        if (empty($approvedDays)) {
            return false;
        }

        $targetDay = (string) end($approvedDays);
        $rowsByArea = is_array($form['rows_by_area'] ?? null) ? $form['rows_by_area'] : [];
        $scansByDay = is_array($form['area_scans_by_day'] ?? null) ? $form['area_scans_by_day'] : [];
        $dayScans = is_array($scansByDay[$targetDay] ?? null) ? $scansByDay[$targetDay] : [];

        $expectedAreaIds = collect($rowsByArea)
            ->filter(fn ($rows) => is_array($rows) && count($rows) > 0)
            ->keys()
            ->map(fn ($areaId) => (string) $areaId)
            ->values()
            ->all();

        if (empty($expectedAreaIds)) {
            return false;
        }

        foreach ($expectedAreaIds as $areaId) {
            if (!$this->isFilled($dayScans[$areaId]['barcode'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function hasSaranaPrasaranaScanForLatestApproval(array $form): bool
    {
        $approvedDaysByArea = is_array($form['approved_days_by_area'] ?? null) ? $form['approved_days_by_area'] : [];
        $selectedArea = (string) ($form['selected_area'] ?? '');
        $targetDay = null;

        if ($selectedArea !== '' && !empty($approvedDaysByArea[$selectedArea]) && is_array($approvedDaysByArea[$selectedArea])) {
            $targetDay = end($approvedDaysByArea[$selectedArea]);
        }

        if ($targetDay === null) {
            foreach ($approvedDaysByArea as $areaId => $days) {
                if (is_array($days) && !empty($days)) {
                    $selectedArea = (string) $areaId;
                    $targetDay = end($days);
                    break;
                }
            }
        }

        if ($selectedArea === '' || $targetDay === null) {
            return false;
        }

        return $this->isFilled($form['area_scans_by_day'][(string) $targetDay][$selectedArea]['barcode'] ?? null);
    }

    private function latestListValue(array $keys, array $valuesByKey): mixed
    {
        if (empty($keys)) {
            return null;
        }

        $latestKey = (string) end($keys);

        return $valuesByKey[$latestKey] ?? null;
    }

    private function hasMaintenanceQrScan(array $form): bool
    {
        $selectedArea = (string) ($form['selected_area'] ?? '');
        if ($selectedArea !== '' && $this->isFilled($form['area_barcodes'][$selectedArea] ?? null)) {
            return true;
        }

        return $this->isFilled($form['area_barcodes']['lantai_1_area_belakang'] ?? null);
    }

    private function hasGensetRunningQrScan(array $form): bool
    {
        $selectedArea = (string) ($form['selected_area'] ?? '');
        if ($selectedArea !== '' && $this->isFilled($form['area_barcodes'][$selectedArea] ?? null)) {
            return true;
        }

        return $this->isFilled($form['area_barcodes']['genset'] ?? null);
    }

    private function hasListExpanded(array $before, array $after): bool
    {
        return count(array_unique(array_map('strval', $after))) > count(array_unique(array_map('strval', $before)));
    }

    private function hasMapListExpanded(array $before, array $after): bool
    {
        foreach ($after as $key => $values) {
            $beforeValues = is_array($before[$key] ?? null) ? $before[$key] : [];
            $afterValues = is_array($values) ? $values : [];

            if ($this->hasListExpanded($beforeValues, $afterValues)) {
                return true;
            }
        }

        return false;
    }

    private function isFilled(mixed $value): bool
    {
        return trim((string) $value) !== '';
    }

    private function isTruthy(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}

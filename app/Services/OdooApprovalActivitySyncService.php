<?php

namespace App\Services;

use App\Models\ColdChainActivity;
use App\Models\Customer;

class OdooApprovalActivitySyncService
{
    /**
     * @return array{matched: int, updated: int}
     */
    public function sync(): array
    {
        $activities = ColdChainActivity::query()
            ->whereNotNull('approval_subject')
            ->whereRaw("TRIM(approval_subject) <> ''")
            ->get();

        $subjects = $activities
            ->pluck('approval_subject')
            ->map(static fn (string $subject): string => trim($subject))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($subjects === []) {
            return ['matched' => 0, 'updated' => 0];
        }

        $approvals = app(OdooApprovalSubjectService::class)->optionsForSubjects($subjects);
        $approvalsBySubject = [];
        foreach ($approvals as $approval) {
            $approvalsBySubject[$approval['approvalSubject']] = $approval;
        }

        $contactIds = collect($approvals)
            ->pluck('contactId')
            ->filter()
            ->unique()
            ->values();
        $customersByOdooId = $contactIds->isEmpty()
            ? collect()
            : Customer::query()
                ->whereIn('customers_id_odoo', $contactIds)
                ->get(['id', 'name', 'customers_id_odoo'])
                ->keyBy(static fn (Customer $customer): string => (string) $customer->customers_id_odoo);

        $matched = 0;
        $updated = 0;

        foreach ($activities as $activity) {
            $approval = $approvalsBySubject[trim((string) $activity->approval_subject)] ?? null;
            if ($approval === null) {
                continue;
            }

            $matched++;
            $updates = [
                'vehicle_number' => $approval['vehicleNumber'],
                'container_number' => $approval['containerNumber'],
                'driver' => $approval['driver'],
                'arrival_time' => $approval['arrivalTime'],
                'loading_start' => $this->timeValue($approval['startProcess']),
                'loading_finish' => $this->timeValue($approval['endProcess']),
            ];

            $customer = $approval['contactId'] === null
                ? null
                : $customersByOdooId->get((string) $approval['contactId']);
            if ($customer !== null) {
                $updates['customer_id'] = $customer->id;
                $updates['customer_name'] = $customer->name;
            }

            $activity->fill($updates);
            if ($activity->isDirty()) {
                $activity->save();
                $updated++;
            }
        }

        return ['matched' => $matched, 'updated' => $updated];
    }

    private function timeValue(?string $dateTime): ?string
    {
        return $dateTime === null ? null : substr($dateTime, 11, 8);
    }
}

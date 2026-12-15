<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class OdooApprovalSubjectService
{
    private const OPTIONS_CACHE_KEY = 'dashboard:odoo-approval-subjects:v3';

    /**
     * @return array<int, array{
     *     approvalSubject: string,
     *     contactId: int|null,
     *     contactName: string|null,
     *     vehicleNumber: string|null,
     *     containerNumber: string|null,
     *     driver: string|null,
     *     arrivalTime: string|null,
     *     startProcess: string|null,
     *     endProcess: string|null
     * }>
     */
    public function options(): array
    {
        return Cache::remember(self::OPTIONS_CACHE_KEY, now()->addMinutes(5), function (): array {
            return $this->fetchOptions();
        });
    }

    public function refreshOptions(): array
    {
        Cache::forget(self::OPTIONS_CACHE_KEY);

        return $this->options();
    }

    /**
     * @param  array<int, string>  $subjects
     * @return array<int, array{
     *     approvalSubject: string,
     *     contactId: int|null,
     *     contactName: string|null,
     *     vehicleNumber: string|null,
     *     containerNumber: string|null,
     *     driver: string|null,
     *     arrivalTime: string|null,
     *     startProcess: string|null,
     *     endProcess: string|null
     * }>
     */
    public function optionsForSubjects(array $subjects): array
    {
        $subjects = array_values(array_unique(array_filter(array_map(
            static fn ($subject): string => trim((string) $subject),
            $subjects,
        ))));

        return $subjects === [] ? [] : $this->fetchOptions($subjects);
    }

    /**
     * @param  array<int, string>|null  $subjects
     * @return array<int, array{
     *     approvalSubject: string,
     *     contactId: int|null,
     *     contactName: string|null,
     *     vehicleNumber: string|null,
     *     containerNumber: string|null,
     *     driver: string|null,
     *     arrivalTime: string|null,
     *     startProcess: string|null,
     *     endProcess: string|null
     * }>
     */
    private function fetchOptions(?array $subjects = null): array
    {
        $domain = $subjects === null ? [] : [['name', 'in', $subjects]];
        $rows = app(OdooXmlRpcService::class)->searchRead(
            'approval.request',
            [
                'name',
                'partner_id',
                'x_studio_vehicle_plate_number',
                'ns_container_code',
                'x_studio_driver',
                'x_studio_arrival_departure_time',
                'x_studio_start_process_1',
                'x_studio_end_process',
            ],
            null,
            $domain,
        );

        $options = [];

        foreach ($rows as $row) {
            $subject = trim((string) ($row['name'] ?? ''));
            if ($subject === '' || strcasecmp($subject, 'New') === 0) {
                continue;
            }

            $partner = $row['partner_id'] ?? null;
            $options[] = [
                'approvalSubject' => $subject,
                'contactId' => is_array($partner) && isset($partner[0]) ? (int) $partner[0] : null,
                'contactName' => is_array($partner) && isset($partner[1]) ? (string) $partner[1] : null,
                'vehicleNumber' => $this->stringValue($row['x_studio_vehicle_plate_number'] ?? null),
                'containerNumber' => $this->stringValue($row['ns_container_code'] ?? null),
                'driver' => $this->stringValue($row['x_studio_driver'] ?? null),
                'arrivalTime' => $this->localDateTimeValue($row['x_studio_arrival_departure_time'] ?? null),
                'startProcess' => $this->localDateTimeValue($row['x_studio_start_process_1'] ?? null),
                'endProcess' => $this->localDateTimeValue($row['x_studio_end_process'] ?? null),
            ];
        }

        return $options;
    }

    private function stringValue(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function localDateTimeValue(mixed $value): ?string
    {
        $value = $this->stringValue($value);
        if ($value === null) {
            return null;
        }

        $utcDateTime = \DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $value,
            new \DateTimeZone('UTC'),
        );
        $errors = \DateTimeImmutable::getLastErrors();

        if ($utcDateTime === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new \UnexpectedValueException('Odoo approval datetime is not in the expected format.');
        }

        return $utcDateTime
            ->setTimezone(new \DateTimeZone(config('app.timezone')))
            ->format('Y-m-d H:i:s');
    }
}

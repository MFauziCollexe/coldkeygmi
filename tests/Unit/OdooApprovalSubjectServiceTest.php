<?php

namespace Tests\Unit;

use App\Services\OdooApprovalSubjectService;
use App\Services\OdooXmlRpcService;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class OdooApprovalSubjectServiceTest extends TestCase
{
    public function test_options_map_approval_request_fields_and_skip_unassigned_subjects(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);
        Cache::forget('dashboard:odoo-approval-subjects:v3');

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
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
                [],
            )
            ->andReturn([
                [
                    'name' => 'REQ/IN/00123',
                    'partner_id' => [42, 'Customer Example'],
                    'x_studio_vehicle_plate_number' => 'B 1234 ABC',
                    'ns_container_code' => 'CONT-001',
                    'x_studio_driver' => 'Driver Example',
                    'x_studio_arrival_departure_time' => '2026-12-13 19:40:11',
                    'x_studio_start_process_1' => '2026-12-14 03:13:11',
                    'x_studio_end_process' => '2026-12-14 06:11:13',
                ],
                [
                    'name' => 'New',
                    'partner_id' => false,
                ],
            ]);

        $this->app->instance(OdooXmlRpcService::class, $odoo);

        $this->assertSame([
            [
                'approvalSubject' => 'REQ/IN/00123',
                'contactId' => 42,
                'contactName' => 'Customer Example',
                'vehicleNumber' => 'B 1234 ABC',
                'containerNumber' => 'CONT-001',
                'driver' => 'Driver Example',
                'arrivalTime' => '2026-12-14 02:40:11',
                'startProcess' => '2026-12-14 10:13:11',
                'endProcess' => '2026-12-14 13:11:13',
            ],
        ], app(OdooApprovalSubjectService::class)->options());
    }

    public function test_refresh_options_reloads_cached_approval_subjects(): void
    {
        Cache::put('dashboard:odoo-approval-subjects:v3', [
            ['approvalSubject' => 'REQ/OUT/01760'],
        ]);

        $odoo = Mockery::mock(OdooXmlRpcService::class);
        $odoo->shouldReceive('searchRead')
            ->once()
            ->with(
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
                [],
            )
            ->andReturn([
                ['name' => 'REQ/IN/01760', 'partner_id' => false],
            ]);

        $this->app->instance(OdooXmlRpcService::class, $odoo);

        $this->assertSame(
            'REQ/IN/01760',
            app(OdooApprovalSubjectService::class)->refreshOptions()[0]['approvalSubject'],
        );
    }
}

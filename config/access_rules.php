<?php

$itChecklistRules = [
    ['type' => 'admin'],
    ['type' => 'department_code', 'value' => 'IT'],
    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
];

$hseChecklistRules = [
    ['type' => 'department_code', 'value' => 'HSE'],
    ['type' => 'department_name_contains', 'value' => 'HSE'],
    ['type' => 'position_code', 'value' => 'HSE'],
    ['type' => 'position_name_contains', 'value' => 'HSE'],
];

$securityChecklistRules = [
    ['type' => 'department_code', 'value' => 'SEC'],
    ['type' => 'department_name_contains', 'value' => 'SECURITY'],
    ['type' => 'position_name_contains', 'value' => 'SECURITY'],
];

$maintenanceChecklistRules = [
    ['type' => 'department_code', 'value' => 'MNT'],
    ['type' => 'department_name_contains', 'value' => 'MAINT'],
    ['type' => 'position_name_contains', 'value' => 'MAINT'],
];

$mergeChecklistRules = static fn (array ...$groups) => array_values(array_merge(...$groups));

$buildTemplatePermissions = static function (array $templateIds, array $viewRules, ?array $approveRules = null): array {
    $permissions = [];
    $approveRules ??= $viewRules;

    foreach ($templateIds as $templateId) {
        $permissions[$templateId] = [
            'view' => $viewRules,
            'approve' => $approveRules,
        ];
    }

    return $permissions;
};

$templatePermissions = array_merge(
    $buildTemplatePermissions(
        [
            'non_warehouse_sanitation',
        ],
        $mergeChecklistRules($itChecklistRules, $hseChecklistRules),
        $mergeChecklistRules(
            [['type' => 'admin']],
            $hseChecklistRules
        )
    ),
    $buildTemplatePermissions(
        [
            'kotak_p3k',
            'apar_smoke_detector_fire_alarm',
            'pengangkutan_sampah_pt_sier',
            'warehouse_sanitation_1',
            'personal_hygiene_karyawan',
            'site_visit_hse',
        ],
        $mergeChecklistRules($itChecklistRules, $hseChecklistRules)
    ),
    $buildTemplatePermissions(
        [
            'sarana_dan_prasarana',
            'site_visit_maintenance',
            'genset_running',
            'running_genset',
            'kompresor_harian',
            'charger_baterai',
            'checklist_baterai',
            'unit_cooler',
        ],
        $mergeChecklistRules($itChecklistRules, $maintenanceChecklistRules)
    ),
    $buildTemplatePermissions(
        [
            'printer',
            'cctv',
            'komputer_laptop',
        ],
        $itChecklistRules
    ),
    $buildTemplatePermissions(
        [
            'patroli_security',
            'inspeksi_loker',
        ],
        $mergeChecklistRules($itChecklistRules, $securityChecklistRules)
    ),
    $buildTemplatePermissions(
        [
            'jadwal_cleaning_ob',
        ],
        $mergeChecklistRules($itChecklistRules, $securityChecklistRules)
    )
);

return [
    'modules' => [
        'overtime' => [
            'scopes' => [
                'view_list' => [
                    'all_if' => [
                        ['type' => 'admin'],
                        ['type' => 'hr'],
                        ['type' => 'cfo'],
                        ['type' => 'it'],
                    ],
                    'ids_from' => [
                        'own_department',
                    ],
                ],
                'approve' => [
                    'all_if' => [
                        ['type' => 'admin'],
                    ],
                    'ids_from' => [
                        'managed_departments',
                    ],
                    'append_ids_if' => [
                        [
                            'if' => [
                                ['type' => 'manager_in_department_codes', 'values' => ['OPS']],
                            ],
                            'department_codes' => ['IT'],
                        ],
                    ],
                ],
                'submit_for_others' => [
                    'all_if' => [
                        ['type' => 'admin'],
                    ],
                    'ids_from' => [
                        'own_department',
                    ],
                ],
            ],
            'abilities' => [
                'submit_for_others' => [
                    ['type' => 'admin'],
                    ['type' => 'manager'],
                    ['type' => 'supervisor'],
                    ['type' => 'hr'],
                    ['type' => 'cfo'],
                    ['type' => 'it'],
                ],
                'delete_request' => [
                    ['type' => 'admin'],
                ],
            ],
        ],
        'leave_permission' => [
            'scopes' => [
                'view_list' => [
                    'all_if' => [
                        ['type' => 'admin'],
                        ['type' => 'department_code', 'value' => 'IT'],
                        ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                        ['type' => 'department_code', 'value' => 'HRD'],
                        ['type' => 'department_name_contains', 'value' => 'HRD'],
                    ],
                    'ids_from' => [
                        'managed_departments',
                        'own_department',
                    ],
                    'append_ids_if' => [
                        [
                            'if' => [
                                ['type' => 'manager_in_department_codes', 'values' => ['OPS']],
                            ],
                            'department_codes' => ['IT'],
                        ],
                    ],
                ],
                'review' => [
                    'all_if' => [
                        ['type' => 'admin'],
                    ],
                    'ids_from' => [
                        'managed_departments',
                    ],
                    'append_ids_if' => [
                        [
                            'if' => [
                                ['type' => 'manager_in_department_codes', 'values' => ['OPS']],
                            ],
                            'department_codes' => ['IT'],
                        ],
                    ],
                ],
            ],
            'abilities' => [
                'submit_for_others' => [
                    ['type' => 'admin'],
                    ['type' => 'manager'],
                    ['type' => 'supervisor'],
                ],
                'edit_request_data' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
                'delete_request' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
            ],
        ],
        'roster' => [
            'scopes' => [
                'view_list' => [
                    'all_if' => [
                        ['type' => 'admin'],
                        ['type' => 'department_code', 'value' => 'IT'],
                        ['type' => 'department_code', 'value' => 'HRD'],
                        ['type' => 'department_name_contains', 'value' => 'HRD'],
                    ],
                    'ids_from' => [
                        'own_department',
                    ],
                    'append_ids_if' => [
                        [
                            'if' => [
                                ['type' => 'department_code', 'value' => 'INV'],
                            ],
                            'department_codes' => ['INV_SAID', 'INV_IMANDA'],
                        ],
                        [
                            'if' => [
                                ['type' => 'manager_in_department_codes', 'values' => ['OPS']],
                            ],
                            'department_codes' => ['INV', 'RSC', 'ADL', 'OFF', 'INV_SAID', 'INV_IMANDA'],
                        ],
                    ],
                ],
                'approve' => [
                    'all_if' => [
                        ['type' => 'admin'],
                        ['type' => 'department_code', 'value' => 'IT'],
                        ['type' => 'department_code', 'value' => 'HRD'],
                        ['type' => 'department_name_contains', 'value' => 'HRD'],
                    ],
                    'ids_from' => [
                        'own_department',
                    ],
                    'append_ids_if' => [
                        [
                            'if' => [
                                ['type' => 'department_code', 'value' => 'INV'],
                            ],
                            'department_codes' => ['INV_SAID', 'INV_IMANDA'],
                        ],
                        [
                            'if' => [
                                ['type' => 'manager_in_department_codes', 'values' => ['OPS']],
                            ],
                            'department_codes' => ['INV', 'RSC', 'ADL', 'INV_SAID', 'INV_IMANDA'],
                        ],
                    ],
                ],
            ],
        ],
        'attendance_log' => [
            'settings' => [
                'late_tolerance_minutes' => 10,
            ],
            'abilities' => [
                'manage_corrections' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                    ['type' => 'position_code', 'value' => 'IT'],
                    ['type' => 'position_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
            ],
        ],
        'request_access' => [
            'scopes' => [
                'view_list' => [
                    'all_if' => [
                        ['type' => 'admin'],
                        ['type' => 'department_code', 'value' => 'IT'],
                        ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                    ],
                    'ids_from' => [
                        'managed_departments',
                    ],
                ],
                'review' => [
                    'all_if' => [
                        ['type' => 'admin'],
                    ],
                    'ids_from' => [
                        'managed_departments',
                    ],
                ],
            ],
            'abilities' => [
                'create_new_user' => [
                    ['type' => 'admin'],
                    ['type' => 'manager'],
                ],
                'process' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
            ],
        ],
        'berita_acara' => [
            'abilities' => [
                'delete' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
            ],
        ],
        'gmiic_checklist' => [
            'settings' => [
                'qr_bypass_enabled' => false,
            ],
            'template_permissions' => $templatePermissions,
            'abilities' => [
                'delete_entries' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                    ['type' => 'position_code', 'value' => 'IT'],
                    ['type' => 'position_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
                'qr_bypass_manage' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                    ['type' => 'position_code', 'value' => 'IT'],
                    ['type' => 'position_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
                'kotak_p3k_hse_approve' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'HSE'],
                    ['type' => 'department_name_contains', 'value' => 'HSE'],
                    ['type' => 'position_code', 'value' => 'HSE'],
                    ['type' => 'position_name_contains', 'value' => 'HSE'],
                ],
                'fire_safety_hse_approve' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'HSE'],
                    ['type' => 'department_name_contains', 'value' => 'HSE'],
                    ['type' => 'position_code', 'value' => 'HSE'],
                    ['type' => 'position_name_contains', 'value' => 'HSE'],
                ],
                'warehouse_final_approve' => [
                    ['type' => 'admin'],
                    ['type' => 'manager'],
                    ['type' => 'department_code', 'value' => 'HSE'],
                    ['type' => 'department_name_contains', 'value' => 'HSE'],
                    ['type' => 'position_code', 'value' => 'HSE'],
                    ['type' => 'position_name_contains', 'value' => 'HSE'],
                ],
            ],
        ],
        'tickets' => [
            'view_only_department_codes_by_email' => [
                'andrian@coldkeygmi.com' => ['MNT'],
            ],
            'scopes' => [
                'manage_department' => [
                    'all_if' => [
                        ['type' => 'admin'],
                    ],
                    'ids_from' => [
                        'managed_departments',
                    ],
                    'append_ids_if' => [
                        [
                            'if' => [
                                ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                            ],
                            'department_codes' => ['IT'],
                        ],
                    ],
                ],
            ],
        ],
        'stock_card' => [
            'abilities' => [
                'manage_master' => [
                    ['type' => 'admin'],
                ],
                'add_stock' => [
                    ['type' => 'admin'],
                ],
                'request_stock' => [
                    ['type' => 'admin'],
                ],
                'approve_request' => [
                    ['type' => 'admin'],
                ],
                'view_history' => [
                    ['type' => 'admin'],
                ],
            ],
        ],
        'gmisl.procurement.purchase_requisition' => [
            'scopes' => [
                'view_list' => [
                    'all_if' => [
                        ['type' => 'admin'],
                        ['type' => 'department_code', 'value' => 'IT'],
                        ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                        ['type' => 'department_code', 'value' => 'FAT'],
                        ['type' => 'department_code', 'value' => 'HRD'],
                        ['type' => 'department_name_contains', 'value' => 'HRD'],
                    ],
                    'ids_from' => [
                        'managed_departments',
                        'own_department',
                    ],
                ],
            ],
            'abilities' => [
                'delete' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
                'approve' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'OWNER'],
                ],
                'reject' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'OWNER'],
                ],
                'view_invoice' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'FAT'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
            ],
        ],
        'gmisl.master_data.procurement_master_item' => [
            'abilities' => [
                'manage' => [
                    ['type' => 'admin'],
                ],
            ],
        ],
        'gmisl.master_data.procurement_category' => [
            'abilities' => [
                'manage' => [
                    ['type' => 'admin'],
                ],
            ],
        ],
        'utility.rcs' => [
            'abilities' => [
                'add_po' => [
                    ['type' => 'admin'],
                ],
                'add_tally' => [
                    ['type' => 'admin'],
                ],
                'delete_po' => [
                    ['type' => 'admin'],
                ],
                'delete_tally' => [
                    ['type' => 'admin'],
                ],
                'approve' => [
                    ['type' => 'admin'],
                ],
            ],
        ],
        'gmisl.listrik' => [
            'abilities' => [
                'delete' => [
                    ['type' => 'admin'],
                    ['type' => 'department_code', 'value' => 'IT'],
                    ['type' => 'department_name_contains', 'value' => 'INFORMATION TECHNOLOGY'],
                ],
            ],
        ],
        'cold_chain_dashboard' => [
            'abilities' => [
                'view' => [
                    ['type' => 'admin'],
                    ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                ],
                'create_inbound' => [
                    ['type' => 'admin'],
                    ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                ],
                'create_outbound' => [
                    ['type' => 'admin'],
                    ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                ],
                'create_repack' => [
                    ['type' => 'admin'],
                    ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                ],
                'manage_activities' => [
                    ['type' => 'admin'],
                    ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                ],
                'manage_repack_shifts' => [
                    ['type' => 'admin'],
                    ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                ],
                'view_repack_schedule' => [
                    ['type' => 'admin'],
                    ['type' => 'user_email', 'value' => 'fauzi.mukhammad@gmail.com'],
                ],
                'hide_navbar' => [],
                'hide_search' => [],
                'hide_activity_filter' => [],
                'hide_status_filter' => [],
            ],
        ],
    ],
];

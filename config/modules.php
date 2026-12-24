<?php

return [
    [
        'key' => 'gmisl',
        'label' => 'GMISL',
        'children' => [
            ['key' => 'gmisl.procurement', 'label' => 'Procurement', 'children' => [
                ['key' => 'gmisl.procurement.purchase_requisition', 'label' => 'Purchase Requisition'],
                ['key' => 'gmisl.procurement.purchase_order', 'label' => 'Purchase Order'],
                ['key' => 'gmisl.procurement.approval', 'label' => 'Approval'],
            ]],
            ['key' => 'gmisl.utility', 'label' => 'Utility', 'children' => [
                ['key' => 'utility.tickets', 'label' => 'Tickets'],
                ['key' => 'utility.request_access', 'label' => 'Request Access'],
                ['key' => 'utility.date_code', 'label' => 'No Identity'],
                ['key' => 'utility.check_inline', 'label' => 'Check Inline'],
                ['key' => 'utility.berita_acara', 'label' => 'Berita Acara'],
                ['key' => 'utility.stock_card', 'label' => 'Stock Card'],
                ['key' => 'utility.rcs', 'label' => 'Tally'],
            ]],
            ['key' => 'gmisl.cross_odoo', 'label' => 'Cross Odoo', 'children' => [
                ['key' => 'gmisl.cross_odoo.stock_card', 'label' => 'Stock Card'],
                ['key' => 'gmisl.cross_odoo.soh', 'label' => 'SOH'],
                ['key' => 'gmisl.cross_odoo.rekap_inbound', 'label' => 'Rekap Inbound'],
                ['key' => 'gmisl.cross_odoo.external_warehouse_integration', 'label' => 'External Warehouse Integration'],
                ['key' => 'gmisl.cross_odoo.rekap_outbound', 'label' => 'Rekap Outbound'],
                ['key' => 'gmisl.cross_odoo.billing', 'label' => 'Billing'],
                ['key' => 'gmisl.cross_odoo.cold_storage', 'label' => 'Cold Storage'],
            ]],
            ['key' => 'gmisl.tools', 'label' => 'Tools', 'children' => [
                ['key' => 'tools.compress_pdf', 'label' => 'Compress PDF'],
                ['key' => 'tools.merge_pdf', 'label' => 'Merge PDF'],
                ['key' => 'tools.split_pdf', 'label' => 'Split PDF'],
            ]],
        ],
    ],
    [
        'key' => 'master_data',
        'label' => 'Master Data',
        'children' => [
            ['key' => 'gmisl.master_data.customer', 'label' => 'Customer'],
            ['key' => 'gmisl.master_data.supplier', 'label' => 'Supplier'],
            ['key' => 'gmisl.master_data.employee', 'label' => 'Employee'],
            ['key' => 'gmisl.master_data.department', 'label' => 'Department'],
            ['key' => 'gmisl.master_data.position', 'label' => 'Position'],
            ['key' => 'gmisl.master_data.vehicle_type', 'label' => 'Jenis Kendaraan'],
            ['key' => 'gmisl.master_data.stock_card', 'label' => 'Stock Card'],
            ['key' => 'gmisl.master_data.stock_card_item_type', 'label' => 'Master Item Type'],
            ['key' => 'gmisl.master_data.procurement_category', 'label' => 'Master Category'],
            ['key' => 'gmisl.master_data.stock_card_unit', 'label' => 'Master UoM'],
            ['key' => 'gmisl.master_data.attendance_lock_area', 'label' => 'Area Absensi'],
            ['key' => 'gmisl.master_data.procurement_master_item', 'label' => 'Master Item'],
            ['key' => 'gmisl.master_data.products', 'label' => 'Products'],
            ['key' => 'gmiit.master_data.it_inventory', 'label' => 'Inventaris IT'],
        ],
    ],
    [
        'key' => 'gmiic',
        'label' => 'GMIIC',
        'children' => [
            ['key' => 'gmiic.checklist', 'label' => 'Checklist'],
        ],
    ],
    [
        'key' => 'gmiit',
        'label' => 'GMIIT (Information Technology)',
        'children' => [
            ['key' => 'gmiit.inventaris', 'label' => 'IT Asset & Inventory'],
            ['key' => 'gmiit.ip_management', 'label' => 'IP Management'],
            ['key' => 'gmiit.stok_consumable', 'label' => 'Stok Consumable IT'],
        ],
    ],
    [
        'key' => 'gmium',
        'label' => 'GMIUM',
        'children' => [
            ['key' => 'gmium.electricity', 'label' => 'Listrik'],
            ['key' => 'gmium.water', 'label' => 'PDAM'],
        ],
    ],
    [
        'key' => 'gmihr',
        'label' => 'GMIHR',
        'children' => [
            ['key' => 'gmihr.attendance', 'label' => 'Time & Attendance', 'children' => [
                ['key' => 'gmihr.attendance.log', 'label' => 'Attendance Log'],
                ['key' => 'gmihr.attendance.absensi', 'label' => 'Absensi'],
                ['key' => 'gmihr.attendance.approval', 'label' => 'Attendance Approval'],
                ['key' => 'gmihr.attendance.leave_permission', 'label' => 'Leave & Permission'],
                ['key' => 'gmihr.attendance.roster', 'label' => 'Roster', 'children' => [
                    ['key' => 'gmihr.payroll.roster.upload', 'label' => 'Upload'],
                    ['key' => 'gmihr.payroll.roster.list', 'label' => 'List'],
                ]],
                ['key' => 'gmihr.attendance.overtime', 'label' => 'Overtime'],
                ['key' => 'gmihr.attendance.the_days', 'label' => 'The Days'],
            ]],
            ['key' => 'gmihr.attendance.import', 'label' => 'Attendance'],
            ['key' => 'gmihr.payroll', 'label' => 'Payroll', 'children' => [
                ['key' => 'gmihr.payroll.salary', 'label' => 'Salary'],
                ['key' => 'gmihr.payroll.payslip', 'label' => 'Payslip'],
            ]],
            ['key' => 'gmihr.device', 'label' => 'Device Integration', 'children' => [
                ['key' => 'gmihr.device.fingerprint', 'label' => 'Fingerprint'],
            ]],
        ],
    ],
    [
        'key' => 'control',
        'label' => 'Control Panel',
        'children' => [
            ['key' => 'control.users', 'label' => 'Users'],
            ['key' => 'control.module', 'label' => 'Modul Control'],
            ['key' => 'control.logs', 'label' => 'Logs'],
            ['key' => 'control.access_rules', 'label' => 'Access Rules'],
            ['key' => 'control.database_backup', 'label' => 'Database Backup', 'children' => [
                ['key' => 'control.database_backup.view', 'label' => 'View & Download'],
                ['key' => 'control.database_backup.manage', 'label' => 'Manage Backups'],
            ]],
            ['key' => 'control.tools', 'label' => 'Tools'],
        ],
    ],
];

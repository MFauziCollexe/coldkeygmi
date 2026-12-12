export default [
    {
        key: "master_data",
        label: "Master Data",
        children: [
            { key: "gmisl.master_data.customer", label: "Customer" },
            { key: "gmisl.master_data.employee", label: "Employee" },
            { key: "gmisl.master_data.department", label: "Department" },
            { key: "gmisl.master_data.position", label: "Position" },
            { key: "gmisl.master_data.vehicle_type", label: "Jenis Kendaraan" },
            { key: "gmisl.master_data.stock_card", label: "Stock Card" },
            {
                key: "gmisl.master_data.stock_card_item_type",
                label: "Jenis/Tipe Barang",
            },
            { key: "gmisl.master_data.stock_card_unit", label: "Master UoM" },
            {
                key: "gmisl.master_data.attendance_lock_area",
                label: "Area Absensi",
            },
            {
                key: "gmiit.master_data.it_inventory",
                label: "Inventaris IT",
            },
        ],
    },
    {
        key: "utility",
        label: "Utility",
        children: [
            { key: "utility.tickets", label: "Tickets" },
            { key: "utility.request_access", label: "Request Access" },
            { key: "utility.date_code", label: "No Identity" },
            { key: "utility.check_inline", label: "Check Inline" },
            { key: "utility.berita_acara", label: "Berita Acara" },
            { key: "utility.stock_card", label: "Stock Card" },
            { key: "utility.rcs", label: "Tally" },
        ],
    },
    {
        key: "gmisl.cross_odoo",
        label: "Cross Odoo",
        children: [
            { key: "gmisl.cross_odoo.stock_card", label: "Stock Card" },
            { key: "gmisl.cross_odoo.soh", label: "SOH" },
            { key: "gmisl.cross_odoo.rekap_inbound", label: "Rekap Inbound" },
            { key: "gmisl.cross_odoo.rekap_outbound", label: "Rekap Outbound" },
            { key: "gmisl.cross_odoo.billing", label: "Billing" },
            { key: "gmisl.cross_odoo.cold_storage", label: "Cold Storage" },
        ],
    },
    {
        key: "gmiic",
        label: "GMIIC",
        children: [{ key: "gmiic.checklist", label: "Checklist" }],
    },
    {
        key: "gmiit",
        label: "GMIIT (Information Technology)",
        children: [
            { key: "gmiit.inventaris", label: "IT Asset & Inventory" },
            { key: "gmiit.stok_consumable", label: "Stok Consumable IT" },
        ],
    },
    {
        key: "gmium",
        label: "GMIUM",
        children: [
            { key: "gmium.electricity", label: "Listrik" },
            { key: "gmium.water", label: "PDAM" },
        ],
    },
    {
        key: "gmihr",
        label: "GMIHR",
        children: [
            {
                key: "gmihr.attendance",
                label: "Time & Attendance",
                children: [
                    { key: "gmihr.attendance.log", label: "Attendance Log" },
                    { key: "gmihr.attendance.absensi", label: "Absensi" },
                    {
                        key: "gmihr.attendance.approval",
                        label: "Attendance Approval",
                    },
                    {
                        key: "gmihr.attendance.leave_permission",
                        label: "Leave & Permission",
                    },
                    { key: "gmihr.attendance.the_days", label: "The Days" },
                    {
                        key: "gmihr.attendance.roster",
                        label: "Roster",
                        children: [
                            {
                                key: "gmihr.payroll.roster.upload",
                                label: "Upload",
                            },
                            { key: "gmihr.payroll.roster.list", label: "List" },
                        ],
                    },
                    { key: "gmihr.attendance.overtime", label: "Overtime" },
                ],
            },
            {
                key: "gmihr.device",
                label: "Device Integration",
                children: [
                    { key: "gmihr.device.fingerprint", label: "Fingerprint" },
                ],
            },
            {
                key: "gmihr.attendance.import",
                label: "Attendance",
            },
        ],
    },
    {
        key: "control",
        label: "Control Panel",
        children: [
            { key: "control.users", label: "Users" },
            { key: "control.module", label: "Modul Control" },
            { key: "control.logs", label: "Logs" },
            { key: "control.access_rules", label: "Access Rules" },
            {
                key: "control.database_backup",
                label: "Database Backup",
                children: [
                    { key: "control.database_backup.view", label: "View & Download" },
                    { key: "control.database_backup.manage", label: "Manage Backups" },
                ],
            },
            { key: "control.tools", label: "Tools" },
        ],
    },
];

import { defineAsyncComponent, h } from "vue";

const TemplateLoadingSkeleton = {
    setup() {
        return () =>
            h(
                "div",
                {
                    class: "animate-pulse space-y-4 rounded-xl border border-slate-200 bg-white p-5",
                },
                [
                    h("div", { class: "h-7 w-56 rounded bg-slate-200" }),
                    h("div", { class: "h-12 rounded-lg bg-slate-100" }),
                    h("div", { class: "h-48 rounded-lg bg-slate-100" }),
                ],
            );
    },
};

const lazyTemplate = (loader) =>
    defineAsyncComponent({
        loader,
        loadingComponent: TemplateLoadingSkeleton,
        delay: 0,
    });

const supportedTemplates = [
    "kotak_p3k",
    "apar_smoke_detector_fire_alarm",
    "pengangkutan_sampah_pt_sier",
    "warehouse_sanitation_1",
    "personal_hygiene_karyawan",
    "sarana_dan_prasarana",
    "patroli_security",
    "komputer_laptop",
    "printer",
    "cctv",
    "site_visit_hse",
    "site_visit_maintenance",
    "genset_running",
    "running_genset",
    "kompresor_harian",
    "charger_baterai",
    "checklist_baterai",
    "unit_cooler",
    "checklist_it",
    "inspeksi_loker",
    "jadwal_cleaning_ob",
];

export const templateRegistry = {
    kotak_p3k: { component: lazyTemplate(() => import("../Templates/KotakP3KTemplate.vue")) },
    apar_smoke_detector_fire_alarm: { component: lazyTemplate(() => import("../Templates/FireSafetyTemplate.vue")) },
    pengangkutan_sampah_pt_sier: { component: lazyTemplate(() => import("../Templates/WasteTransportTemplate.vue")) },
    warehouse_sanitation_1: { component: lazyTemplate(() => import("../Templates/WarehouseSanitationTemplate.vue")) },
    personal_hygiene_karyawan: { component: lazyTemplate(() => import("../Templates/PersonalHygieneTemplate.vue")) },
    sarana_dan_prasarana: { component: lazyTemplate(() => import("../Templates/SaranaPrasaranaTemplate.vue")) },
    patroli_security: { component: lazyTemplate(() => import("../Templates/PatroliSecurityTemplate.vue")) },
    komputer_laptop: { component: lazyTemplate(() => import("../Templates/ComputerLaptopTemplate.vue")) },
    printer: { component: lazyTemplate(() => import("../Templates/PrinterChecklistTemplate.vue")) },
    cctv: { component: lazyTemplate(() => import("../Templates/CctvChecklistTemplate.vue")) },
    site_visit_hse: { component: lazyTemplate(() => import("../Templates/SiteVisitHseTemplate.vue")) },
    site_visit_maintenance: { component: lazyTemplate(() => import("../Templates/SiteVisitMaintenanceTemplate.vue")) },
    genset_running: { component: lazyTemplate(() => import("../Templates/GensetRunningTemplate.vue")) },
    running_genset: { component: lazyTemplate(() => import("../Templates/RunningGensetTemplate.vue")) },
    kompresor_harian: { component: lazyTemplate(() => import("../Templates/KompresorHarianTemplate.vue")) },
    charger_baterai: { component: lazyTemplate(() => import("../Templates/ChargerBateraiTemplate.vue")) },
    checklist_baterai: { component: lazyTemplate(() => import("../Templates/ChecklistBateraiTemplate.vue")) },
    unit_cooler: { component: lazyTemplate(() => import("../Templates/UnitCoolerTemplate.vue")) },
    checklist_it: { component: lazyTemplate(() => import("../Templates/ChecklistITTemplate.vue")) },
    inspeksi_loker: { component: lazyTemplate(() => import("../Templates/InspeksiLokerTemplate.vue")) },
    jadwal_cleaning_ob: { component: lazyTemplate(() => import("../Templates/CleaningOBTemplate.vue")) },
};

export const supportedTemplatesList = supportedTemplates;

export function getTemplateComponent(templateId) {
    return templateRegistry[templateId]?.component || null;
}

export function isTemplateSupported(templateId) {
    return supportedTemplates.includes(templateId);
}

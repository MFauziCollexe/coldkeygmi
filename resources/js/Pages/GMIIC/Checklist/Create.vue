<template>
  <AppLayout>
    <div class="checklist-page p-6">
      <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
          <h2 class="text-2xl font-bold">New Checklist</h2>
          <Link href="/gmiic/checklist" class="text-sm text-indigo-400 hover:underline">&lt; Back to List</Link>
          <div v-if="selectedChecklist" class="mt-1 text-xs" :class="saveStateClass">{{ saveStateLabel }}</div>
        </div>
        <div class="w-full sm:w-[360px]">
          <SearchableSelect
            v-model="selectedChecklist"
            :options="availableChecklistOptions"
            option-value="id"
            option-label="name"
            placeholder="Pilih Checklist..."
            empty-label="Pilih Checklist"
            variant="light"
            disabled
            input-class="w-full text-sm"
            button-class="border-0 border-l rounded-r"
          />
        </div>
      </div>

      <div v-if="!availableChecklistOptions.length" class="rounded bg-slate-800 p-4 text-sm text-amber-300">Belum ada template checklist yang tersedia untuk departement Anda.</div>
      <div v-else-if="selectedChecklist && !canUseSelectedChecklist" class="rounded bg-slate-800 p-4 text-sm text-amber-300">Template checklist ini tidak tersedia untuk departement Anda.</div>
      <div v-else-if="!selectedChecklist" class="rounded bg-slate-800 p-8 text-center text-slate-400">Pilih checklist terlebih dahulu untuk membuka form.</div>

      <component :is="currentTemplateComp" v-if="entry && currentTemplateComp" v-bind="currentTemplateProps" />

      <!-- QR Scanner Modal -->
      <div v-if="scannerModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4" @click.self="closeScannerModal">
        <div class="w-full max-w-xl rounded-xl border border-slate-700 bg-slate-900 p-4 shadow-2xl">
          <div class="mb-4 flex items-center justify-between gap-4">
            <div>
              <h3 class="text-lg font-semibold text-white">Scan QRCode</h3>
              <p class="text-sm text-slate-400">Gunakan kamera HP atau laptop untuk membaca QRCode lokasi.</p>
            </div>
            <button type="button" class="rounded bg-slate-700 px-3 py-2 text-sm text-white hover:bg-slate-600" @click="closeScannerModal">Close</button>
          </div>
          <div v-if="scannerError" class="mb-3 rounded border border-rose-700 bg-rose-950/40 px-3 py-2 text-sm text-rose-200">{{ scannerError }}</div>
          <div v-if="scannerLoading" class="mb-3 text-sm text-slate-400">Menyiapkan kamera...</div>
          <div id="barcode-scanner-region" class="min-h-[320px] overflow-hidden rounded-lg border border-slate-700 bg-black"></div>
        </div>
      </div>

      <!-- Photo Modal -->
      <div v-if="photoModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4" @click.self="closePhotoModal">
        <div class="w-full max-w-xl rounded-xl border border-slate-700 bg-slate-900 p-4 shadow-2xl">
          <div class="mb-4 flex items-center justify-between gap-4">
            <div>
              <h3 class="text-lg font-semibold text-white">{{ photoModalTitle }}</h3>
              <p class="text-sm text-slate-400">{{ photoModalDescription }}</p>
            </div>
            <button type="button" class="rounded bg-slate-700 px-3 py-2 text-sm text-white hover:bg-slate-600" @click="closePhotoModal">Close</button>
          </div>
          <div v-if="photoError" class="mb-3 rounded border border-rose-700 bg-rose-950/40 px-3 py-2 text-sm text-rose-200">{{ photoError }}</div>
          <div v-if="photoLoading" class="mb-3 text-sm text-slate-400">Memproses...</div>
          <div class="overflow-hidden rounded-lg border border-slate-700 bg-black">
            <video ref="photoVideoRef" autoplay playsinline muted class="min-h-[320px] w-full bg-black object-cover"></video>
          </div>
          <div class="mt-4 flex justify-end gap-3">
            <input ref="photoGalleryInput" type="file" accept="image/*" class="hidden" @change="handleWasteTransportGalleryFile" />
            <button v-if="photoCaptureMode === 'waste_transport'" type="button" :disabled="photoLoading || photoCapturing" class="rounded bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-600 disabled:cursor-not-allowed disabled:bg-slate-600" @click="openWasteTransportGallery">Pilih dari Galeri</button>
            <button type="button" class="rounded bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-600" @click="closePhotoModal">Batal</button>
            <button type="button" :disabled="photoLoading || photoCapturing" class="rounded bg-sky-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-500 disabled:cursor-not-allowed disabled:bg-slate-600" @click="capturePhoto">{{ photoCapturing ? 'Memproses...' : photoCaptureButtonLabel }}</button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import SearchableSelect from '@/Components/SearchableSelect.vue'
import {
  checklistOptions, createKotakP3KEntry, createNonWarehouseSanitationEntry, createFireSafetyEntry,
  createWasteTransportEntry, createWarehouseSanitationEntry, createPersonalHygieneEntry,
  createSaranaPrasaranaEntry, createPatroliSecurityEntry, createPrinterChecklistEntry, createCctvChecklistEntry, createSiteVisitHseEntry,
  createSiteVisitMaintenanceEntry, createGensetRunningEntry, createRunningGensetEntry,
  createKompresorHarianEntry, createChargerBateraiEntry, createChecklistBateraiEntry,
  createUnitCoolerEntry, createComputerLaptopEntry,
  rebuildUnitCoolerRows,
  unitCoolerItems,
  createChecklistITEntry, createInspeksiLokerEntry, createCleaningOBEntry, formatMonthYearDisplay, formatDateTimeDisplay, formatDateDisplay,
  formatShortDateDisplay, getKotakP3KMonthLabel, getLocationBarcodeAliases,
  getPatroliSecurityBarcodeAliases, getComputerLaptopBarcodeAliases, getSanitationAreaBarcodeAliases, kotakP3KMonths,
  toPeriodValue,
} from './checklistConfig'
import { supportedTemplatesList, getTemplateComponent } from './composables/useChecklistRegistry'
import { useScanner } from './composables/useScanner'
import { usePhotoCapture } from './composables/usePhotoCapture'
import { usePersistence, hydrateChecklistEntry } from './composables/usePersistence'
import { useKotakP3K } from './composables/useKotakP3K'
import { useFireSafety } from './composables/useFireSafety'
import { useSanitation } from './composables/useSanitation'
import { useWasteTransport } from './composables/useWasteTransport'
import { useWarehouseSanitation } from './composables/useWarehouseSanitation'
import { usePersonalHygiene } from './composables/usePersonalHygiene'
import { useSaranaPrasarana } from './composables/useSaranaPrasarana'
import { usePatroliSecurity } from './composables/usePatroliSecurity'
import { useComputerLaptop } from './composables/useComputerLaptop'
import { usePrinterChecklist } from './composables/usePrinterChecklist'
import { useCctvChecklist } from './composables/useCctvChecklist'
import { useSiteVisitHse } from './composables/useSiteVisitHse'
import { useSiteVisitMaintenance } from './composables/useSiteVisitMaintenance'
import { useGensetRunning } from './composables/useGensetRunning'
import { useRunningGenset } from './composables/useRunningGenset'
import { useKompresorHarian } from './composables/useKompresorHarian'
import { useChargerBaterai } from './composables/useChargerBaterai'
import { useChecklistBaterai } from './composables/useChecklistBaterai'
import { useCleaningOB } from './composables/useCleaningOB'

const props = defineProps({
  selectedTemplate: { type: String, default: '' },
  entryId: { type: String, default: '' },
  savedEntry: { type: Object, default: null },
  previousKotakP3KMonthReference: { type: Object, default: null },
  previousFireSafetyMonthReference: { type: Object, default: null },
  existingEntries: { type: Array, default: () => [] },
  holidayDates: { type: Array, default: () => [] },
  leaveDatesByNik: { type: Object, default: () => ({}) },
  employees: { type: Array, default: () => [] },
  checklistAbilities: { type: Object, default: () => ({}) },
  checklistSettings: { type: Object, default: () => ({}) },
  checklistTemplatePermissions: { type: Object, default: () => ({}) },
})

const page = usePage()
const selectedChecklist = ref(props.selectedTemplate || '')
const entry = ref(null)
const locationMenuOpen = ref(false)

const currentUser = computed(() => page.props.auth?.user || null)
const checklistSettings = computed(() => props.checklistSettings || page.props.checklistSettings || {})
const checklistTemplatePermissions = computed(() => props.checklistTemplatePermissions || page.props.checklistTemplatePermissions || {})
const availableChecklistOptions = computed(() => checklistOptions.filter((option) => Boolean(checklistTemplatePermissions.value?.[option.id]?.view)))
const currentChecklistTemplatePermissions = computed(() => checklistTemplatePermissions.value?.[selectedChecklist.value] || {})
const canUseSelectedChecklist = computed(() => supportedTemplatesList.includes(selectedChecklist.value) && Boolean(currentChecklistTemplatePermissions.value.view))
const canApproveCurrentTemplate = computed(() => Boolean(currentChecklistTemplatePermissions.value.approve))
const showQrScanner = computed(() => !Boolean(checklistSettings.value.qr_bypass_enabled))
const checklistAbilities = computed(() => props.checklistAbilities || page.props.checklistAbilities || {})
  const canApproveKotakP3KHse = computed(() => Boolean(checklistAbilities.value.kotak_p3k_hse_approve))
  const canApproveFireSafetyHse = computed(() => Boolean(checklistAbilities.value.fire_safety_hse_approve))
  const canApproveWarehouseFinal = computed(() => Boolean(checklistAbilities.value.warehouse_final_approve))

const supportedTemplates = supportedTemplatesList

// ─── Composables ────────────────────────────────────────────
const persistence = usePersistence({ props, selectedChecklist, entry, supportedTemplates })
const { knownChecklistEntries, saveState, saveError, saveStateLabel, saveStateClass, cloneChecklistEntry, buildEntrySignature, upsertKnownChecklistEntry, upsertKnownChecklistEntries, syncCurrentEntryUrl, persistChecklistEntry, persistChecklistEntries, syncSaveStateWithEntry, buildDigitalSignature } = persistence

const kotakP3K = useKotakP3K(entry, { showQrScanner, canApproveHse: canApproveKotakP3KHse })
const fireSafety = useFireSafety(entry, { showQrScanner })
const sanitation = useSanitation(entry, { currentUser, canApproveCurrentTemplate, showQrScanner })
const wasteTransport = useWasteTransport(entry, { currentUser })
const warehouse = useWarehouseSanitation(entry, { canApproveWarehouseFinal, showQrScanner })
const personalHygiene = usePersonalHygiene(entry, { props, currentUser })
const saranaPrasarana = useSaranaPrasarana(entry, { showQrScanner })
const patroliSecurity = usePatroliSecurity(entry, { currentUser, showQrScanner })
const computerLaptop = useComputerLaptop(entry, { showQrScanner })
const printerChecklist = usePrinterChecklist(entry, { showQrScanner })
const cctvChecklist = useCctvChecklist(entry, { showQrScanner })
const siteVisitHse = useSiteVisitHse(entry, { currentUser, showQrScanner })
const siteVisitMaintenance = useSiteVisitMaintenance(entry, { showQrScanner })
const gensetRunning = useGensetRunning(entry, { currentUser, showQrScanner })
const runningGenset = useRunningGenset(entry, { currentUser, showQrScanner })
const kompresorHarian = useKompresorHarian(entry)
const chargerBaterai = useChargerBaterai(entry)
const checklistBaterai = useChecklistBaterai(entry)
const cleaningOB = useCleaningOB(entry, { currentUser, showQrScanner })

const isChecklistWithPatrolPhotos = computed(() => patroliSecurity.isPatroliSecurity.value || printerChecklist.isPrinterChecklist.value || cctvChecklist.isCctvChecklist.value)
const checklistPhotoTargetKey = computed(() => printerChecklist.isPrinterChecklist.value ? printerChecklist.printerTargetKey.value : cctvChecklist.isCctvChecklist.value ? cctvChecklist.cctvTargetKey.value : patroliSecurity.patroliSecurityTargetKey.value)

const scanner = useScanner({
  entry, showQrScanner,
  isKotakP3K: kotakP3K.isKotakP3K,
  isGensetRunning: gensetRunning.isGensetRunning,
  isRunningGenset: runningGenset.isRunningGenset,
  isSanitation: sanitation.isSanitation,
  isSaranaPrasarana: saranaPrasarana.isSaranaPrasarana,
  isFireSafety: fireSafety.isFireSafety,
  isWarehouseSanitation: warehouse.isWarehouseSanitation,
  isSiteVisitMaintenance: siteVisitMaintenance.isSiteVisitMaintenance,
  isSiteVisitHse: siteVisitHse.isSiteVisitHse,
  isPatroliSecurity: patroliSecurity.isPatroliSecurity,
  isComputerLaptop: computerLaptop.isComputerLaptop,
  isPrinterChecklist: printerChecklist.isPrinterChecklist,
  isCctvChecklist: cctvChecklist.isCctvChecklist,
  isCleaningOB: cleaningOB.isCleaningOB,
  kotakP3KMonthValidation: kotakP3K.kotakP3KMonthValidation,
  gensetRunningValidation: gensetRunning.gensetRunningValidation,
  runningGensetValidation: runningGenset.runningGensetValidation,
  canScanSaranaPrasaranaArea: saranaPrasarana.canScanSaranaPrasaranaArea,
  canScanFireSafety: fireSafety.canScanFireSafety,
  canScanWarehouseBarcode: warehouse.canScanWarehouseBarcode,
  canScanMaintenance: siteVisitMaintenance.canScanMaintenance,
  canScanSiteVisitHse: siteVisitHse.canScanSiteVisitHse,
  canScanPatroliSecurity: patroliSecurity.canScanPatroliSecurity,
  canScanComputerLaptop: computerLaptop.canScanBarcode,
  canScanPrinterChecklist: printerChecklist.canScanPrinterChecklist,
  canScanCctvChecklist: cctvChecklist.canScanCctvChecklist,
  canScanCleaningOB: cleaningOB.canScanCleaningOB,
  nextPendingSanitationDay: sanitation.nextPendingSanitationDay,
  nextPendingSaranaPrasaranaDay: saranaPrasarana.nextPendingSaranaPrasaranaDay,
  activeKotakP3KMonth: kotakP3K.activeKotakP3KMonth,
  activeFireSafetyMonth: fireSafety.activeFireSafetyMonth,
  maintenanceScanTargetKey: siteVisitMaintenance.maintenanceScanTargetKey,
  siteVisitHseTargetKey: siteVisitHse.siteVisitHseTargetKey,
  patroliSecurityTargetKey: patroliSecurity.patroliSecurityTargetKey,
  computerLaptopTargetKey: computerLaptop.targetKey,
  printerTargetKey: printerChecklist.printerTargetKey,
  cctvTargetKey: cctvChecklist.cctvTargetKey,
  cleaningOBTargetKey: cleaningOB.cleaningOBTargetKey,
  formatShortDateDisplay, formatDateTimeDisplay,
  getLocationBarcodeAliases,
  getPatroliSecurityBarcodeAliases,
  getComputerLaptopBarcodeAliases,
  getPrinterChecklistDeviceLabel: printerChecklist.getPrinterChecklistDeviceLabel,
  getCctvChecklistGroupLabel: cctvChecklist.getCctvChecklistGroupLabel,
  getFireSafetyLocationLabel: fireSafety.getFireSafetyLocationLabel,
  getSanitationAreaBarcodeAliases,
  getSaranaPrasaranaAreaLabel: saranaPrasarana.getSaranaPrasaranaAreaLabel,
  getSiteVisitHseAreaLabel: siteVisitHse.getSiteVisitHseAreaLabel,
  getMaintenanceDailyAreaLabel: siteVisitMaintenance.getMaintenanceDailyAreaLabel,
  warehouseAreaOptions: warehouse.warehouseAreaOptions,
  persistCurrentFireSafetyState: fireSafety.persistCurrentFireSafetyState,
})

const runningGensetTargetKey = computed(() => {
  if (!entry.value || entry.value.template_id !== 'running_genset') return ''
  return String(entry.value.form.selected_area || 'genset')
})

const kompresorHarianTargetKey = computed(() => {
  if (!entry.value || entry.value.template_id !== 'kompresor_harian') return ''
  return `kompresor_harian-${Number(entry.value.form.active_day || 1)}`
})

const chargerBateraiTargetKey = computed(() => {
  if (!entry.value || entry.value.template_id !== 'charger_baterai') return ''
  return `charger_baterai-${Number(entry.value.form.active_day || 1)}`
})

const checklistBateraiTargetKey = computed(() => {
  if (!entry.value || entry.value.template_id !== 'checklist_baterai') return ''
  return `checklist_baterai-${Number(entry.value.form.active_day || 1)}`
})

const photo = usePhotoCapture({
  entry,
  isWasteTransport: wasteTransport.isWasteTransport,
  isPatroliSecurity: isChecklistWithPatrolPhotos,
  isComputerLaptop: computerLaptop.isComputerLaptop,
  isSiteVisitMaintenance: siteVisitMaintenance.isSiteVisitMaintenance,
  isCleaningOB: cleaningOB.isCleaningOB,
  isChecklistIT: computed(() => entry.value?.template_id === 'checklist_it'),
  isRunningGenset: runningGenset.isRunningGenset,
  isKompresorHarian: kompresorHarian.isKompresorHarian,
  isChargerBaterai: chargerBaterai.isChargerBaterai,
  isChecklistBaterai: checklistBaterai.isChecklistBaterai,
  isInspeksiLoker: computed(() => entry.value?.template_id === 'inspeksi_loker'),
  isSaranaPrasarana: computed(() => entry.value?.template_id === 'sarana_dan_prasarana'),
  isWarehouseSanitation: warehouse.isWarehouseSanitation,
  warehouseTargetKey: warehouse.warehouseTargetKey,
  patroliSecurityTargetKey: checklistPhotoTargetKey,
  computerLaptopTargetKey: computerLaptop.targetKey,
  maintenanceScanTargetKey: siteVisitMaintenance.maintenanceScanTargetKey,
  cleaningOBTargetKey: cleaningOB.cleaningOBTargetKey,
  runningGensetTargetKey,
  kompresorHarianTargetKey,
  chargerBateraiTargetKey,
  checklistBateraiTargetKey,
  saranaPrasaranaTargetKey: saranaPrasarana.saranaPrasaranaTargetKey,
  wasteTransportRows: wasteTransport.wasteTransportRows,
  currentPatroliSecurityPhotos: computed(() => printerChecklist.isPrinterChecklist.value ? printerChecklist.currentPrinterPhotos.value : cctvChecklist.isCctvChecklist.value ? cctvChecklist.currentCctvPhotos.value : patroliSecurity.currentPatroliSecurityPhotos.value),
  currentComputerLaptopPhotos: computerLaptop.currentPhotos,
  currentCleaningOBPhotos: cleaningOB.currentCleaningOBPhotos,
  getPatroliSecurityAreaLabel: (areaId) => printerChecklist.isPrinterChecklist.value ? printerChecklist.getPrinterChecklistDeviceLabel(areaId) : cctvChecklist.isCctvChecklist.value ? cctvChecklist.getCctvChecklistGroupLabel(areaId) : patroliSecurity.getPatroliSecurityAreaLabel(areaId),
  getComputerLaptopAreaLabel: (areaId) => computerLaptop.areaOptions.find((area) => area.id === areaId)?.name || '-',
  getCleaningOBShiftLabel: cleaningOB.getCleaningOBShiftLabel,
  patroliSecurityOverlayAddressLines: patroliSecurity.patroliSecurityOverlayAddressLines,
  currentUser,
})

const { scannerModalOpen, scannerLoading, scannerError, closeScannerModal } = scanner
const { photoModalOpen, photoLoading, photoCapturing, photoError, photoVideoRef, photoGalleryInput, photoCaptureMode, photoModalTitle, photoModalDescription, photoCaptureButtonLabel, capturePhoto, openWasteTransportGallery, handleWasteTransportGalleryFile, closePhotoModal } = photo

entry.value = createInitialEntry()

// ─── Dynamic Template Component ─────────────────────────────
const currentTemplateComp = computed(() => entry.value ? getTemplateComponent(entry.value.template_id) : null)

const currentTemplateProps = computed(() => {
  if (!entry.value) return {}
  const tid = entry.value.template_id

  if (tid === 'kotak_p3k') return {
    entry: entry.value, canScanBarcode: kotakP3K.kotakP3KMonthValidation.value.canScan,
    canApproveEntry: canApproveEntry, locationMenuOpen: locationMenuOpen.value,
    locationOptions: kotakP3K.locationOptions, getLocationLabel: kotakP3K.getLocationLabel,
    months: kotakP3K.kotakP3KMonths, activeMonth: kotakP3K.activeKotakP3KMonth.value,
    activeMonthLabel: kotakP3K.getKotakP3KMonthLabel(kotakP3K.activeKotakP3KMonth.value),
    currentBarcode: kotakP3K.currentKotakP3KBarcode.value, monthNote: kotakP3K.kotakP3KMonthNote.value,
    isActiveMonthApproved: kotakP3K.isActiveKotakP3KMonthApproved.value,
    isActiveMonthLocked: kotakP3K.isActiveKotakP3KMonthLocked.value,
    activeMonthStatusLabel: kotakP3K.kotakP3KActiveMonthStatusLabel.value,
    approvalButtonLabel: kotakP3K.kotakP3KApprovalButtonLabel.value,
    showQrScanner: showQrScanner.value,
    currentLocationItems: kotakP3K.currentLocationItems.value,
    currentLocationMonthlyCheckDates: kotakP3K.currentLocationMonthlyCheckDates.value,
    previousMonthReference: props.previousKotakP3KMonthReference,
    onApprove: approveChecklist, onScanBarcode: scanner.scanBarcode,
    onToggleLocationMenu: () => { locationMenuOpen.value = !locationMenuOpen.value },
    onSelectLocation: (id) => { kotakP3K.selectLocation(id); locationMenuOpen.value = false },
    onSetActiveMonth: kotakP3K.setKotakP3KActiveMonth,
    onUpdateMonthQuantity: kotakP3K.updateKotakP3KMonthQuantity,
    onUpdateMonthCondition: kotakP3K.updateKotakP3KMonthCondition,
    onUpdateMonthNote: kotakP3K.updateKotakP3KMonthNote,
  }

  if (tid === 'apar_smoke_detector_fire_alarm') return {
    entry: entry.value, cardOptions: fireSafety.fireSafetyCardOptions,
    cardTitle: fireSafety.fireSafetyCardTitle.value,
    locationOptions: fireSafety.fireSafetyLocationOptions.value,
    months: kotakP3KMonths,
    activeMonth: fireSafety.activeFireSafetyMonth.value,
    activeMonthLabel: getKotakP3KMonthLabel(fireSafety.activeFireSafetyMonth.value),
    monthNote: fireSafety.fireSafetyMonthNote.value,
    currentBarcode: fireSafety.currentFireSafetyBarcode.value,
    canScanBarcode: fireSafety.canScanFireSafety.value,
    canApproveEntry: canApproveEntry,
    canApproveHse: canApproveFireSafetyHse.value,
    isActiveMonthApproved: fireSafety.isActiveFireSafetyMonthApproved.value,
    isActiveMonthSubmitted: fireSafety.isActiveFireSafetyMonthSubmitted.value,
    showQrScanner: showQrScanner.value,
    previousMonthReference: props.previousFireSafetyMonthReference,
    onApprove: approveChecklist, onScanBarcode: scanner.scanFireSafetyBarcode,
    onUpdateCardType: fireSafety.updateFireSafetyCardType,
    onUpdateLocation: fireSafety.updateFireSafetyLocation,
    onSetActiveMonth: fireSafety.setFireSafetyActiveMonth,
    onCycleMonthAnswer: fireSafety.cycleFireSafetyMonthAnswer,
    onUpdateMonthNote: fireSafety.updateFireSafetyMonthNote,
  }

  // Non-warehouse sanitation template removed

  if (tid === 'pengangkutan_sampah_pt_sier') return {
    entry: entry.value, rows: wasteTransport.wasteTransportRows.value,
    periodLabel: formatMonthYearDisplay(entry.value.form.period),
    approvedDays: wasteTransport.wasteTransportApprovedDays.value,
    pendingDay: wasteTransport.nextPendingWasteTransportDay.value?.day ?? null,
    canApproveEntry: canApproveEntry.value,
    onApprove: approveChecklist, onUpdateRow: wasteTransport.updateWasteTransportRow,
    onOpenCamera: photo.openWasteTransportCamera,
  }

  if (tid === 'warehouse_sanitation_1') return {
    entry: entry.value, warehouseAreaOptions: warehouse.warehouseAreaOptions,
    canApproveEntry: canApproveEntry,
    currentBarcode: warehouse.currentWarehouseBarcode.value,
    scanDate: warehouse.currentWarehouseScanDate.value,
    canScanBarcode: warehouse.canScanWarehouseBarcode.value,
    approvalButtonLabel: warehouse.warehouseApprovalButtonLabel.value,
    showQrScanner: showQrScanner.value,
    validation: warehouse.warehouseValidation.value,
    preparedApproved: warehouse.warehousePreparedApproved.value,
    note: warehouse.warehouseNote.value,
    noteLabel: warehouse.warehouseNoteLabel.value,
    currentPhotos: warehouse.currentWarehousePhotos.value,
    photoUploading: photo.warehousePhotoUploading.value,
    photoError: photo.warehousePhotoError.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanWarehouseBarcode,
    onUpdateFrequency: warehouse.updateWarehouseFrequency,
    onToggleArea: warehouse.toggleWarehouseArea,
    onUpdateGeneralField: warehouse.updateWarehouseGeneralField,
    onSetAreaRowStatus: warehouse.setWarehouseAreaRowStatus,
    onSetAreaRowNote: warehouse.setWarehouseAreaRowNote,
    onSetIceControlStatus: warehouse.setWarehouseIceControlStatus,
    onSetIceControlNote: warehouse.setWarehouseIceControlNote,
    onSetCleaningMaterialField: warehouse.setWarehouseCleaningMaterialField,
    onUpdateNote: (value) => { warehouse.warehouseNote.value = value },
    onOpenCamera: photo.openWarehouseCamera,
    onRemovePhoto: photo.removeWarehousePhoto,
  }

  if (tid === 'personal_hygiene_karyawan') return {
    entry: entry.value, rows: personalHygiene.personalHygieneRows.value,
    days: personalHygiene.personalHygieneDays.value,
    generatedEmployees: personalHygiene.generatedPersonalHygieneEmployees.value,
    employees: props.employees, canApproveEntry: canApproveEntry,
    onApprove: approveChecklist, onUpdateGeneralField: personalHygiene.updatePersonalHygieneField,
    onToggleDay: personalHygiene.togglePersonalHygieneDay,
    onToggleGeneratedDay: personalHygiene.toggleGeneratedPersonalHygieneDay,
    onGenerateFullMonth: () => personalHygiene.generatePersonalHygieneFullMonth({ persistChecklistEntries, knownChecklistEntries: knownChecklistEntries.value }),
  }
  if (tid === 'sarana_dan_prasarana') return {
    entry: entry.value,
    areaOptions: saranaPrasarana.saranaPrasaranaAreaOptions,
    currentSection: saranaPrasarana.currentSaranaPrasaranaSection.value,
    days: saranaPrasarana.saranaPrasaranaDays.value,
    approvedDays: saranaPrasarana.saranaPrasaranaApprovedDays.value,
    currentAreaScan: saranaPrasarana.currentSaranaPrasaranaScan.value,
    nextPendingDay: saranaPrasarana.nextPendingSaranaPrasaranaDay.value,
    canScanArea: saranaPrasarana.canScanSaranaPrasaranaArea.value,
    canApproveEntry: canApproveEntry,
    showQrScanner: showQrScanner.value,
    note: saranaPrasarana.saranaPrasaranaNote.value,
    noteLabel: saranaPrasarana.saranaPrasaranaNoteLabel.value,
    isAreaApproved: saranaPrasarana.isSaranaPrasaranaAreaApproved.value,
    currentPhotos: photo.currentSaranaPrasaranaPhotos.value,
    photoUploading: photo.saranaPrasaranaPhotoUploading.value,
    photoError: photo.saranaPrasaranaPhotoError.value,
    onApprove: approveChecklist,
    onScanArea: scanner.scanSaranaPrasaranaArea,
    onUpdatePeriod: saranaPrasarana.updateSaranaPrasaranaPeriod,
    onUpdateArea: saranaPrasarana.updateSaranaPrasaranaArea,
    onCycleDay: saranaPrasarana.cycleSaranaPrasaranaDay,
    onUpdateNote: saranaPrasarana.updateSaranaPrasaranaNote,
    onOpenCamera: photo.openSaranaPrasaranaCamera,
    onRemovePhoto: photo.removeSaranaPrasaranaPhoto,
  }
  if (tid === 'patroli_security') return {
    entry: entry.value, areaOptions: patroliSecurity.patroliSecurityAreaOptions,
    currentSection: patroliSecurity.currentPatroliSecuritySection.value,
    approvedAreas: patroliSecurity.patroliSecurityApprovedAreas.value,
    isAreaApproved: patroliSecurity.patroliSecurityApprovedAreas.value.includes(entry.value.form.selected_area),
    note: patroliSecurity.patroliSecurityNote.value,
    noteLabel: patroliSecurity.patroliSecurityNoteLabel.value,
    currentBarcode: patroliSecurity.currentPatroliSecurityBarcode.value,
    canScanBarcode: patroliSecurity.canScanPatroliSecurity.value,
    canApproveEntry: canApproveEntry,
    currentPhotos: patroliSecurity.currentPatroliSecurityPhotos.value,
    photoUploading: photo.patroliSecurityPhotoUploading.value,
    photoError: photo.patroliSecurityPhotoError.value,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanPatroliSecurityBarcode,
    onUpdateDate: patroliSecurity.updatePatroliSecurityDate,
    onUpdateArea: patroliSecurity.updatePatroliSecurityArea,
    onCycleRowStatus: patroliSecurity.cyclePatroliSecurityRowStatus,
    onUpdateNote: patroliSecurity.updatePatroliSecurityNote,
    onOpenCamera: photo.openPatroliSecurityCamera,
    onRemovePhoto: photo.removePatroliSecurityPhoto,
  }
  if (tid === 'komputer_laptop') return {
    entry: entry.value, areaOptions: computerLaptop.areaOptions,
    currentSection: computerLaptop.currentSection.value,
    approvedAreas: computerLaptop.approvedAreas.value,
    isAreaApproved: computerLaptop.approvedAreas.value.includes(entry.value.form.selected_area),
    note: computerLaptop.note.value,
    noteLabel: computerLaptop.noteLabel.value,
    currentBarcode: computerLaptop.currentBarcode.value,
    canScanBarcode: computerLaptop.canScanBarcode.value,
    canApproveEntry: canApproveEntry,
    currentPhotos: computerLaptop.currentPhotos.value,
    photoUploading: photo.computerLaptopPhotoUploading.value,
    photoError: photo.computerLaptopPhotoError.value,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanComputerLaptopBarcode,
    onUpdateDate: computerLaptop.updateDate,
    onUpdateArea: computerLaptop.updateArea,
    onCycleRowStatus: computerLaptop.cycleRowStatus,
    onUpdateNote: computerLaptop.updateNote,
    onOpenCamera: photo.openComputerLaptopCamera,
    onRemovePhoto: photo.removeComputerLaptopPhoto,
  }
  if (tid === 'printer') return {
    entry: entry.value,
    areaOptions: printerChecklist.printerChecklistDeviceOptions,
    currentSection: printerChecklist.currentPrinterSection.value,
    approvedAreas: printerChecklist.printerApprovedDevices.value,
    isAreaApproved: printerChecklist.printerApprovedDevices.value.includes(entry.value.form.selected_area),
    note: printerChecklist.currentPrinterNote.value,
    noteLabel: printerChecklist.printerNoteLabel.value,
    currentBarcode: printerChecklist.currentPrinterBarcode.value,
    canScanBarcode: printerChecklist.canScanPrinterChecklist.value,
    canApproveEntry: canApproveEntry,
    currentPhotos: printerChecklist.currentPrinterPhotos.value,
    photoUploading: photo.patroliSecurityPhotoUploading.value,
    photoError: photo.patroliSecurityPhotoError.value,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist,
    onScanBarcode: scanner.scanPrinterChecklistBarcode,
    onUpdateDate: printerChecklist.updatePrinterDate,
    onUpdateArea: printerChecklist.updatePrinterDevice,
    onCycleRowStatus: printerChecklist.cyclePrinterRowStatus,
    onUpdateNote: printerChecklist.updatePrinterNote,
    onOpenCamera: photo.openPatroliSecurityCamera,
    onRemovePhoto: photo.removePatroliSecurityPhoto,
  }
  if (tid === 'cctv') return {
    entry: entry.value,
    areaOptions: cctvChecklist.cctvChecklistGroupOptions,
    currentSection: cctvChecklist.currentCctvSection.value,
    approvedAreas: cctvChecklist.cctvApprovedGroups.value,
    isAreaApproved: cctvChecklist.cctvApprovedGroups.value.includes(entry.value.form.selected_area),
    note: cctvChecklist.currentCctvNote.value,
    noteLabel: cctvChecklist.cctvNoteLabel.value,
    currentBarcode: cctvChecklist.currentCctvBarcode.value,
    canScanBarcode: cctvChecklist.canScanCctvChecklist.value,
    canApproveEntry: canApproveEntry,
    currentPhotos: cctvChecklist.currentCctvPhotos.value,
    photoUploading: photo.patroliSecurityPhotoUploading.value,
    photoError: photo.patroliSecurityPhotoError.value,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist,
    onScanBarcode: scanner.scanCctvChecklistBarcode,
    onUpdateDate: cctvChecklist.updateCctvDate,
    onUpdateArea: cctvChecklist.updateCctvGroup,
    onCycleRowStatus: cctvChecklist.cycleCctvRowStatus,
    onUpdateNote: cctvChecklist.updateCctvNote,
    onOpenCamera: photo.openPatroliSecurityCamera,
    onRemovePhoto: photo.removePatroliSecurityPhoto,
  }

  if (tid === 'checklist_it') return {
    entry: entry.value,
    canApproveEntry: canApproveEntry,
    currentPhotos: photo.currentChecklistITPhotos.value,
    photoUploading: photo.checklistITPhotoUploading.value,
    photoError: photo.checklistITPhotoError.value,
    onApprove: approveChecklist,
    onUpdateWeek: (value) => { if (entry.value) entry.value.form.week_value = value },
    onUpdateCheckType: (value) => { if (entry.value) entry.value.form.check_type = value },
    onUpdateCheckItem: (itemId, value) => { if (!entry.value) return; const existing = entry.value.form.check_items || {}; const prev = existing[itemId] || {}; existing[itemId] = { ...(typeof prev === 'string' ? { status: prev } : prev), status: value }; entry.value.form.check_items = { ...existing } },
    onUpdateNote: (value) => { if (entry.value) entry.value.form.note = value },
    onOpenCamera: photo.openChecklistITCamera,
    onRemovePhoto: photo.removeChecklistITPhoto,
  }

  if (tid === 'jadwal_cleaning_ob') return {
    entry: entry.value, shiftOptions: cleaningOB.cleaningOBShiftOptions,
    currentSections: cleaningOB.currentCleaningOBSections.value,
    approvedAreas: cleaningOB.cleaningOBApprovedAreas.value,
    isAreaApproved: cleaningOB.cleaningOBApprovedAreas.value.includes(entry.value.form.selected_shift),
    isEditable: cleaningOB.isCleaningOBEditable.value,
    note: cleaningOB.cleaningOBNote.value,
    noteLabel: cleaningOB.cleaningOBNoteLabel.value,
    currentBarcode: cleaningOB.currentCleaningOBBarcode.value,
    canScanBarcode: cleaningOB.canScanCleaningOB.value,
    canApproveEntry: canApproveEntry,
    currentPhotos: cleaningOB.currentCleaningOBPhotos.value,
    photoUploading: photo.cleaningOBPhotoUploading.value,
    photoError: photo.cleaningOBPhotoError.value,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanCleaningOBBarcode,
    onUpdateDate: cleaningOB.updateCleaningOBDate,
    onUpdateShift: cleaningOB.updateCleaningOBShift,
    onCycleRowStatus: cleaningOB.cycleCleaningOBRowStatus,
    onUpdateNote: cleaningOB.updateCleaningOBNote,
    onOpenCamera: photo.openCleaningOBCamera,
    onRemovePhoto: photo.removeCleaningOBPhoto,
  }

  if (tid === 'site_visit_hse') return {
    entry: entry.value, areaOptions: siteVisitHse.siteVisitHseAreaOptions,
    currentSection: siteVisitHse.currentSiteVisitHseSection.value,
    approvedAreas: siteVisitHse.siteVisitHseApprovedAreas.value,
    isAreaApproved: siteVisitHse.siteVisitHseApprovedAreas.value.includes(entry.value.form.selected_area),
    note: siteVisitHse.siteVisitHseNote.value, noteLabel: siteVisitHse.siteVisitHseNoteLabel.value,
    currentBarcode: siteVisitHse.currentSiteVisitHseBarcode.value,
    canScanBarcode: siteVisitHse.canScanSiteVisitHse.value,
    canApproveEntry: canApproveEntry,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanSiteVisitHseBarcode,
    onUpdateDate: siteVisitHse.updateSiteVisitHseDate,
    onUpdateArea: siteVisitHse.updateSiteVisitHseArea,
    onCycleRowStatus: siteVisitHse.cycleSiteVisitHseRowStatus,
    canScanBarcode: siteVisitHse.canScanSiteVisitHse.value,
    getSiteVisitHseAreaLabel: siteVisitHse.getSiteVisitHseAreaLabel,
    onUpdateNote: siteVisitHse.updateSiteVisitHseNote,
    canApproveEntry: siteVisitHse.siteVisitHseCanApprove.value,
  }

  if (tid === 'site_visit_maintenance') return {
    entry: entry.value, typeOptions: siteVisitMaintenance.maintenanceVisitTypeOptions,
    currentTypeMeta: siteVisitMaintenance.maintenanceTypeMeta.value,
    dailyAreaOptions: siteVisitMaintenance.maintenanceDailyAreaOptions,
    sections: siteVisitMaintenance.maintenanceSections.value,
    rows: siteVisitMaintenance.maintenanceRows.value,
    note: siteVisitMaintenance.maintenanceNote.value,
    noteLabel: siteVisitMaintenance.maintenanceNoteLabel.value,
    currentBarcode: siteVisitMaintenance.currentMaintenanceBarcode.value,
    canScanBarcode: siteVisitMaintenance.canScanMaintenance.value,
    canApproveEntry: canApproveEntry,
    approvalDisabledReason: maintenanceApprovalDisabledReason.value,
    currentPhotos: siteVisitMaintenance.currentMaintenancePhotos.value,
    photoUploading: photo.maintenancePhotoUploading.value,
    photoError: siteVisitMaintenance.maintenancePhotoError.value,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanMaintenanceBarcode,
    onUpdateType: siteVisitMaintenance.updateMaintenanceVisitType,
    onUpdateDate: siteVisitMaintenance.updateMaintenanceVisitDate,
    onUpdatePeriod: siteVisitMaintenance.updateMaintenanceVisitPeriod,
    onUpdateArea: siteVisitMaintenance.updateMaintenanceVisitArea,
    onCycleRowStatus: siteVisitMaintenance.cycleMaintenanceRowStatus,
    onUpdateNote: siteVisitMaintenance.updateMaintenanceNote,
    onOpenCamera: photo.openMaintenanceCamera,
    onRemovePhoto: photo.removeMaintenancePhoto,
  }

  if (tid === 'genset_running') return {
    entry: entry.value, rows: gensetRunning.gensetRunningRows.value,
    note: gensetRunning.gensetRunningNote.value,
    currentBarcode: gensetRunning.currentGensetRunningBarcode.value,
    scanDate: gensetRunning.currentGensetRunningScanDate.value,
    canScanBarcode: gensetRunning.gensetRunningValidation.value.canScan,
    canApproveEntry: canApproveEntry.value,
    isApproved: gensetRunning.isGensetRunningApproved.value,
    statusLabel: gensetRunning.gensetRunningStatusLabel.value,
    showQrScanner: showQrScanner.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanGensetRunningBarcode,
    onUpdatePeriod: gensetRunning.updateGensetRunningPeriod,
    onCycleRowStatus: gensetRunning.cycleGensetRunningRowStatus,
    onUpdateNote: gensetRunning.updateGensetRunningNote,
  }

  if (tid === 'running_genset') return {
    entry: entry.value, rows: runningGenset.runningGensetRows.value,
    note: runningGenset.runningGensetNote.value,
    currentBarcode: runningGenset.currentRunningGensetBarcode.value,
    scanDate: runningGenset.currentRunningGensetScanDate.value,
    canScanBarcode: runningGenset.runningGensetValidation.value.canScan,
    canApproveEntry: canApproveEntry.value,
    isApproved: runningGenset.isRunningGensetApproved.value,
    showQrScanner: showQrScanner.value,
    currentPhotos: photo.currentRunningGensetPhotos.value,
    photoUploading: photo.runningGensetPhotoUploading.value,
    photoError: photo.runningGensetPhotoError.value,
    onApprove: approveChecklist, onScanBarcode: scanner.scanRunningGensetBarcode,
    onUpdateDate: runningGenset.updateRunningGensetDate,
    onUpdateHourMeter: runningGenset.updateRunningGensetHourMeter,
    onCycleRowStatus: runningGenset.cycleRunningGensetRowStatus,
    onUpdateNote: runningGenset.updateRunningGensetNote,
    onOpenCamera: photo.openRunningGensetCamera,
    onRemovePhoto: photo.removeRunningGensetPhoto,
  }

  if (tid === 'kompresor_harian') return {
    entry: entry.value, rows: kompresorHarian.kompresorHarianRows.value,
    activeRow: kompresorHarian.activeKompresorRow.value,
    activeDay: kompresorHarian.activeKompresorDay.value,
    isActiveDayApproved: kompresorHarian.isActiveKompresorDayApproved.value,
    canApproveEntry: canApproveEntry.value,
    note: kompresorHarian.kompresorHarianNote.value,
    approvedDays: kompresorHarian.kompresorApprovedDays.value,
    currentPhotos: photo.currentKompresorHarianPhotos.value,
    photoUploading: photo.kompresorHarianPhotoUploading.value,
    photoError: photo.kompresorHarianPhotoError.value,
    onApprove: approveChecklist, onUpdateField: kompresorHarian.updateKompresorHarianField,
    onUpdateCheckHeader: kompresorHarian.updateKompresorCheckHeader,
    onUpdateRowField: kompresorHarian.updateKompresorRowField,
    onCycleRowSymbol: kompresorHarian.cycleKompresorRowSymbol,
    onUpdateNote: kompresorHarian.updateKompresorHarianNote,
    onSetActiveDay: kompresorHarian.setActiveKompresorDay,
    onOpenCamera: photo.openKompresorHarianCamera,
    onRemovePhoto: photo.removeKompresorHarianPhoto,
  }

  if (tid === 'charger_baterai') return {
    entry: entry.value, rows: chargerBaterai.chargerBateraiRows.value,
    activeRow: chargerBaterai.activeChargerBateraiRow.value,
    activeDay: chargerBaterai.activeChargerBateraiDay.value,
    isActiveDayApproved: chargerBaterai.isActiveChargerBateraiDayApproved.value,
    canApproveEntry: canApproveEntry.value,
    note: chargerBaterai.chargerBateraiNote.value,
    approvedDays: chargerBaterai.chargerBateraiApprovedDays.value,
    currentPhotos: photo.currentChargerBateraiPhotos.value,
    photoUploading: photo.chargerBateraiPhotoUploading.value,
    photoError: photo.chargerBateraiPhotoError.value,
    onApprove: approveChecklist, onUpdateField: chargerBaterai.updateChargerBateraiField,
    onUpdateRowField: chargerBaterai.updateChargerBateraiRowField,
    onCycleRowSymbol: chargerBaterai.cycleChargerBateraiRowSymbol,
    onUpdateNote: chargerBaterai.updateChargerBateraiNote,
    onSetActiveDay: chargerBaterai.setActiveChargerBateraiDay,
    onOpenCamera: photo.openChargerBateraiCamera,
    onRemovePhoto: photo.removeChargerBateraiPhoto,
  }

  if (tid === 'checklist_baterai') return {
    entry: entry.value, rows: checklistBaterai.checklistBateraiRows.value,
    activeRow: checklistBaterai.activeChecklistBateraiRow.value,
    activeDay: checklistBaterai.activeChecklistBateraiDay.value,
    isActiveDayApproved: checklistBaterai.isActiveChecklistBateraiDayApproved.value,
    canApproveEntry: canApproveEntry,
    note: checklistBaterai.checklistBateraiNote.value,
    approvedDays: checklistBaterai.checklistBateraiApprovedDays.value,
    currentPhotos: photo.currentChecklistBateraiPhotos.value,
    photoUploading: photo.checklistBateraiPhotoUploading.value,
    photoError: photo.checklistBateraiPhotoError.value,
    onApprove: approveChecklist, onUpdateField: checklistBaterai.updateChecklistBateraiField,
    onCycleRowSymbol: checklistBaterai.cycleChecklistBateraiRowSymbol,
    onUpdateNote: checklistBaterai.updateChecklistBateraiNote,
    onSetActiveDay: checklistBaterai.setActiveChecklistBateraiDay,
    onOpenCamera: photo.openChecklistBateraiCamera,
    onRemovePhoto: photo.removeChecklistBateraiPhoto,
  }

  if (tid === 'unit_cooler') return {
    entry: entry.value,
    rows: entry.value.form.rows || [],
    activeRow: entry.value.form.rows?.find((row) => Number(row.day) === Number(entry.value.form.active_day)) || null,
    approvedDays: (entry.value.form.approved_days || []).map(Number),
    activeDay: Number(entry.value.form.active_day) || 1,
    today: new Date().getDate(),
    canApproveEntry: canApproveEntry.value,
    note: entry.value.form.rows?.find((row) => Number(row.day) === Number(entry.value.form.active_day))?.note || '',
    unitCoolerItems: unitCoolerItems,
    onApprove: approveChecklist,
    onUpdatePeriod: (period) => {
      if (!entry.value || !period) return
      entry.value.form.period = period
      entry.value.form.rows = rebuildUnitCoolerRows(period, entry.value.form.rows || [])
      entry.value.form.active_day = 1
      entry.value.form.date_value = `${period}-01`
    },
    onCycleCell: (day, key) => {
      if (!entry.value) return
      const numDay = Number(day)
      if (numDay !== new Date().getDate()) return
      const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
      if (approvedDays.includes(numDay)) return
      const rows = entry.value.form.rows || []
      entry.value.form.rows = rows.map((row) => {
        if (Number(row.day) !== numDay) return row
        const current = String(row[key] || '')
        return { ...row, [key]: current === 'yes' ? 'no' : current === 'no' ? '' : 'yes' }
      })
    },
    onSetActiveDay: (day) => { entry.value.form.active_day = Number(day) || 1 },
    onUpdateNote: (value) => {
      const activeDay = Number(entry.value.form.active_day) || 1
      entry.value.form.rows = (entry.value.form.rows || []).map((row) => (
        Number(row.day) === activeDay ? { ...row, note: value } : row
      ))
    },
  }

  if (tid === 'checklist_it') return {
    entry: entry.value,
    canApproveEntry: canApproveEntry,
    onApprove: approveChecklist,
    onUpdateWeek: (value) => { if (entry.value) entry.value.form.week_value = value },
    onUpdateCheckType: (value) => { if (entry.value) entry.value.form.check_type = value },
    onUpdateCheckItem: (itemId, value) => { if (!entry.value) return; const existing = entry.value.form.check_items || {}; const prev = existing[itemId] || {}; existing[itemId] = { ...(typeof prev === 'string' ? { status: prev } : prev), status: value }; entry.value.form.check_items = { ...existing } },
    onUpdateNote: (value) => { if (entry.value) entry.value.form.note = value },
  }

  if (tid === 'inspeksi_loker') return {
    entry: entry.value,
    canApproveEntry: canApproveEntry.value,
    currentPhotos: photo.currentInspeksiLokerPhotos.value,
    photoUploading: photo.inspeksiLokerPhotoUploading.value,
    photoError: photo.inspeksiLokerPhotoError.value,
    onApprove: approveChecklist,
    onUpdateDate: (value) => { if (entry.value) entry.value.form.date_value = value },
    onUpdatePic: (value) => { if (entry.value) entry.value.form.pic = value },
    onUpdateNote: (value) => { if (entry.value) entry.value.form.note = value },
    onOpenCamera: photo.openInspeksiLokerCamera,
    onRemovePhoto: photo.removeInspeksiLokerPhoto,
    onCycleLockerStatus: (rowNo, lockerNo) => {
      if (!entry.value || !Array.isArray(entry.value.form.rows)) return
      entry.value.form.rows = entry.value.form.rows.map((row) => {
        if (Number(row.no) !== Number(rowNo)) return row
        const currentValue = String(row.lockers?.[String(lockerNo)] || '')
        const nextValue = currentValue === 'yes' ? 'no' : currentValue === 'no' ? '' : 'yes'
        return {
          ...row,
          lockers: {
            ...row.lockers,
            [String(lockerNo)]: nextValue,
          },
        }
      })
      if (entry.value) entry.value.form.approved = false
    },
    onToggleAllLockers: () => {
      if (!entry.value || !Array.isArray(entry.value.form.rows)) return
      const rows = entry.value.form.rows
      const lockerKeys = rows[0]?.lockers ? Object.keys(rows[0].lockers) : []
      if (!lockerKeys.length) return
      const allChecked = rows.every((row) => lockerKeys.every((key) => row.lockers?.[key] === 'yes'))
      entry.value.form.rows = rows.map((row) => ({
        ...row,
        lockers: lockerKeys.reduce((obj, key) => ({
          ...obj,
          [key]: allChecked ? '' : 'yes',
        }), {}),
      }))
      entry.value.form.approved = false
    },
  }

  return {}
})

// ─── canApproveEntry ────────────────────────────────────────
function isFilled(value) {
  return String(value ?? '').trim() !== ''
}

function getCurrentMonthlyChecklistMonthKey(date = new Date()) {
  return kotakP3KMonths[date.getMonth()]?.key || 'jan'
}

function isKompresorDailyRowComplete(row) {
  return Boolean(row?.status_mesin)
    && Boolean(row?.visual_bersih)
    && Boolean(row?.visual_kotor)
    && isFilled(row?.tek_suct)
    && isFilled(row?.tek_disch)
    && isFilled(row?.delta_tekanan_oli)
    && isFilled(row?.check_1)
    && isFilled(row?.check_2)
    && isFilled(row?.check_3)
    && isFilled(row?.check_4)
    && Boolean(row?.tambah_grease_motor)
    && isFilled(row?.tambah_oli)
    && isFilled(row?.hours_meter)
}

function hasKompresorDailyNoAnswer(row) {
  return row?.status_mesin === 'no'
    || row?.visual_bersih === 'no'
    || row?.visual_kotor === 'no'
    || row?.tambah_grease_motor === 'no'
}

function isChargerBateraiRowComplete(row) {
  return Boolean(row?.switch_on_off)
    && Boolean(row?.kondisi_fisik)
    && Boolean(row?.kabel_konektor)
    && Boolean(row?.legrand)
    && Boolean(row?.display_charger)
    && Boolean(row?.temuan)
    && isFilled(row?.tindakan)
}

function hasChargerBateraiNoAnswer(row) {
  return row?.switch_on_off === 'no'
    || row?.kondisi_fisik === 'no'
    || row?.kabel_konektor === 'no'
    || row?.legrand === 'no'
    || row?.display_charger === 'no'
    || row?.temuan === 'no'
}

function isChecklistBateraiRowComplete(row) {
  return Boolean(row?.level_elektrolit)
    && Boolean(row?.kabel_konektor)
    && Boolean(row?.cover_pelampung)
    && Boolean(row?.kebersihan_baterai)
    && Boolean(row?.voltage_dc)
}

function isUnitCoolerRowComplete(row) {
  return unitCoolerItems.every(([key]) => Boolean(row?.[key]))
}

function hasChecklistBateraiNoAnswer(row) {
  return row?.level_elektrolit === 'no'
    || row?.kabel_konektor === 'no'
    || row?.cover_pelampung === 'no'
    || row?.kebersihan_baterai === 'no'
    || row?.voltage_dc === 'no'
}

function isChecklistITRowCompleted(row) {
  const status = typeof row === 'string' ? String(row).trim() : String(row?.status || '').trim()
  return status === 'ok' || status === 'noted'
}

function hasChecklistITNoAnswer(row) {
  const status = typeof row === 'string' ? String(row).trim() : String(row?.status || '').trim()
  return status === 'noted'
}

function isInspeksiLokerAllCellsFilled() {
  if (!entry.value) return false
  const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
  if (!rows.length) return false
  const firstRowLockers = rows[0]?.lockers ? Object.keys(rows[0].lockers) : []
  if (!firstRowLockers.length) return false
  return rows.every((row) => firstRowLockers.every((k) => String(row.lockers?.[k] || '').trim() !== ''))
}

function hasInspeksiLokerNoAnswer() {
  if (!entry.value) return false
  const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
  return rows.some((row) => Object.values(row.lockers || {}).some((value) => String(value || '') === 'no'))
}

const canApprovePatroliSecurityEntry = computed(() => {
  if (!entry.value || entry.value.template_id !== 'patroli_security') return false
  const selectedArea = String(entry.value.form.selected_area || '').trim()
  if (!selectedArea || !String(entry.value.form.date_value || '').trim()) return false
  if (patroliSecurity.patroliSecurityApprovedAreas.value.includes(selectedArea)) return false
  const validation = patroliSecurity.patroliSecurityValidation.value
  if (!validation.allAnswersFilled) return false
  if (validation.hasNoAnswer && !validation.hasRequiredNote) return false
  if (showQrScanner.value) {
    return Boolean(String(patroliSecurity.currentPatroliSecurityBarcode.value || '').trim())
  }
  return true
})

const canApproveComputerLaptopEntry = computed(() => {
  if (!entry.value || entry.value.template_id !== 'komputer_laptop') return false
  const selectedArea = String(entry.value.form.selected_area || '').trim()
  if (!selectedArea || !String(entry.value.form.date_value || '').trim()) return false
  if (computerLaptop.approvedAreas.value.includes(selectedArea)) return false
  const validation = computerLaptop.validation.value
  if (!validation.allAnswersFilled || (validation.hasNoAnswer && !validation.hasRequiredNote)) return false
  return !showQrScanner.value || Boolean(String(computerLaptop.currentBarcode.value || '').trim())
})

const canApprovePrinterChecklistEntry = computed(() => {
  if (!entry.value || entry.value.template_id !== 'printer') return false
  if (!canApproveCurrentTemplate.value) return false
  const selectedDevice = printerChecklist.printerTargetKey.value
  if (!selectedDevice || !String(entry.value.form.date_value || '').trim()) return false
  if (printerChecklist.printerApprovedDevices.value.includes(selectedDevice)) return false
  const validation = printerChecklist.printerValidation.value
  if (!validation.allAnswersFilled || (validation.hasNoAnswer && !validation.hasRequiredNote)) return false
  return !showQrScanner.value || Boolean(String(printerChecklist.currentPrinterBarcode.value || '').trim())
})

const canApproveCctvChecklistEntry = computed(() => {
  if (!entry.value || entry.value.template_id !== 'cctv') return false
  if (!canApproveCurrentTemplate.value) return false
  const selectedGroup = cctvChecklist.cctvTargetKey.value
  if (!selectedGroup || !String(entry.value.form.date_value || '').trim()) return false
  if (cctvChecklist.cctvApprovedGroups.value.includes(selectedGroup)) return false
  const validation = cctvChecklist.cctvValidation.value
  if (!validation.allAnswersFilled || (validation.hasNoAnswer && !validation.hasRequiredNote)) return false
  return !showQrScanner.value || Boolean(String(cctvChecklist.currentCctvBarcode.value || '').trim())
})

const canApproveEntry = computed(() => {
  if (!entry.value) return false
  const tid = entry.value.template_id

  if (tid === 'printer') return canApprovePrinterChecklistEntry.value
  if (tid === 'cctv') return canApproveCctvChecklistEntry.value

  if (tid === 'kotak_p3k') {
    if (!canApproveCurrentTemplate.value) return false
    const validation = kotakP3K.kotakP3KMonthValidation.value
    if (!validation.allAnswersFilled) return false
    if (validation.hasNoAnswer && !validation.hasRequiredNote) return false
    if (kotakP3K.isActiveKotakP3KMonthApproved.value) return canApproveKotakP3KHse.value
    if (kotakP3K.isActiveKotakP3KMonthSubmitted.value) return canApproveKotakP3KHse.value
    if (canApproveKotakP3KHse.value) return true
    return showQrScanner.value ? String(kotakP3K.currentKotakP3KBarcode.value || '').trim() !== '' : true
  }

  if (tid === 'genset_running') {
    if (!canApproveCurrentTemplate.value || gensetRunning.isGensetRunningApproved.value) return false
    return gensetRunning.gensetRunningValidation.value.allAnswersFilled
      && (!gensetRunning.gensetRunningValidation.value.hasNoAnswer || gensetRunning.gensetRunningValidation.value.hasRequiredNote)
  }

  if (tid === 'running_genset') {
    if (!canApproveCurrentTemplate.value || runningGenset.isRunningGensetApproved.value) return false
    return Boolean(String(entry.value?.form?.date_value || '').trim())
      && runningGenset.runningGensetValidation.value.hasHourMeter
      && runningGenset.runningGensetValidation.value.allAnswersFilled
      && (!runningGenset.runningGensetValidation.value.hasNoAnswer || runningGenset.runningGensetValidation.value.hasRequiredNote)
      && (showQrScanner.value ? String(runningGenset.currentRunningGensetBarcode.value || '').trim() !== '' : true)
  }

  if (tid === 'kompresor_harian') {
    if (!canApproveCurrentTemplate.value) return false
    if (entry.value.form.approved) return false
    const hasHeader = Boolean(String(entry.value?.form?.period || '').trim()) && Boolean(String(entry.value?.form?.compressor_no || '').trim())
    if (!hasHeader) return false
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    if (!rows.length) return false
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (!activeRow || approvedDays.includes(activeDay)) return false
    if (!isKompresorDailyRowComplete(activeRow)) return false
    if (hasKompresorDailyNoAnswer(activeRow)) return false
    return true
  }

  if (tid === 'charger_baterai') {
    if (!canApproveCurrentTemplate.value) return false
    if (entry.value.form.approved) return false
    const hasHeader = Boolean(String(entry.value?.form?.period || '').trim()) && Boolean(String(entry.value?.form?.serial_no || '').trim())
    if (!hasHeader) return false
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    if (!rows.length) return false
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (!activeRow || approvedDays.includes(activeDay)) return false
    if (!isChargerBateraiRowComplete(activeRow)) return false
    if (hasChargerBateraiNoAnswer(activeRow)) return false
    return true
  }

  if (tid === 'checklist_baterai') {
    if (!canApproveCurrentTemplate.value) return false
    const hasHeader = Boolean(String(entry.value?.form?.period || '').trim()) && Boolean(String(entry.value?.form?.battery_no || '').trim())
    if (!hasHeader) return false
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (!activeRow || approvedDays.includes(activeDay) || !isChecklistBateraiRowComplete(activeRow)) return false
    return !hasChecklistBateraiNoAnswer(activeRow) || isFilled(entry.value.form.note)
  }

  if (tid === 'checklist_it') {
    if (!canApproveCurrentTemplate.value) return false
    const hasHeader = Boolean(String(entry.value?.form?.week_value || '').trim())
    if (!hasHeader) return false
    const allItems = Object.values(entry.value.form.check_items || {})
    if (!allItems.length) return false
    const allCompleted = allItems.every(isChecklistITRowCompleted)
    if (!allCompleted) return false
    const hasNoAnswer = allItems.some(hasChecklistITNoAnswer)
    return !hasNoAnswer || isFilled(entry.value.form.note)
  }

  // Non-warehouse sanitation approval logic removed

  if (tid === 'apar_smoke_detector_fire_alarm') {
    if (!canApproveCurrentTemplate.value) return false
    if (fireSafety.isActiveFireSafetyMonthApproved.value) return canApproveFireSafetyHse.value
    if (fireSafety.isActiveFireSafetyMonthSubmitted.value) return canApproveFireSafetyHse.value
    return Boolean(String(entry.value.form.card_type || '').trim() && String(entry.value.form.location || '').trim())
      && fireSafety.fireSafetyMonthValidation.value.allAnswersFilled
      && (showQrScanner.value ? String(fireSafety.currentFireSafetyBarcode.value || '').trim() !== '' : true)
      && (!fireSafety.fireSafetyMonthValidation.value.hasNoAnswer || fireSafety.fireSafetyMonthValidation.value.hasRequiredNote)
  }

  if (tid === 'pengangkutan_sampah_pt_sier') {
    if (!canApproveCurrentTemplate.value || !wasteTransport.nextPendingWasteTransportDay.value) return false
    const d = wasteTransport.nextPendingWasteTransportDay.value
    return Boolean(String(d.handover_name || '').trim())
      && Boolean(String(d.collector_name || '').trim())
      && Boolean(String(d.collector_photo_name || '').trim())
      && Boolean(String(d.keterangan || '').trim())
  }

  if (tid === 'warehouse_sanitation_1') {
    if (!canApproveCurrentTemplate.value) return false
    const hasValidSchedule = entry.value.form.frequency === 'monthly' ? Boolean(String(entry.value.form.period || '').trim()) : Boolean(String(entry.value.form.date || '').trim())
    const generalCompleted = Boolean(hasValidSchedule && Array.isArray(entry.value.form.selected_areas) && entry.value.form.selected_areas.length && String(entry.value.form.room_temperature || '').trim() && String(entry.value.form.petugas || '').trim() && String(entry.value.form.hse || '').trim())
    const areaRowsCompleted = (entry.value.form.area_rows || []).every((row) => row.clean_condition && row.no_ice_pooling && row.no_odor)
    const iceControlCompleted = (entry.value.form.ice_control_rows || []).every((row) => row.status)
    const cleaningMaterialCompleted = (entry.value.form.cleaning_material_rows || []).every((row) => String(row.material_name || '').trim() && row.halal && row.dosage)
    const formCompleted = generalCompleted && areaRowsCompleted && iceControlCompleted && cleaningMaterialCompleted
    if (!formCompleted || warehouse.warehouseManagerApproved.value) return false
    if (!warehouse.warehousePreparedApproved.value) return showQrScanner.value ? Boolean(warehouse.currentWarehouseBarcode.value) : true
    return canApproveWarehouseFinal.value
  }

  if (tid === 'personal_hygiene_karyawan') {
    if (!canApproveCurrentTemplate.value) return false
    if (personalHygiene.generatedPersonalHygieneEmployees.value.length > 0) return true
    const generalCompleted = Boolean(String(entry.value.form.year || '').trim() && String(entry.value.form.period || '').trim() && String(entry.value.form.employee_name || '').trim() && String(entry.value.form.gender || '').trim() && String(entry.value.form.nik || '').trim() && String(entry.value.form.bagian || '').trim())
    const hasAnyCheckedDay = personalHygiene.personalHygieneRows.value.some((row) => Object.values(row.days || {}).some(Boolean))
    return generalCompleted && hasAnyCheckedDay
  }

  if (tid === 'sarana_dan_prasarana') {
    if (!canApproveCurrentTemplate.value) return false
    if (!saranaPrasarana.nextPendingSaranaPrasaranaDay.value) return false
    return Boolean(String(entry.value.form.period || '').trim()) && Boolean(String(entry.value.form.selected_area || '').trim())
      && (saranaPrasarana.currentSaranaPrasaranaSection.value?.items || []).every((item) => Boolean(item.days?.[saranaPrasarana.nextPendingSaranaPrasaranaDay.value.day]))
      && (showQrScanner.value ? Boolean(saranaPrasarana.currentSaranaPrasaranaScan.value?.barcode) : true)
  }

  if (tid === 'site_visit_maintenance') {
    if (!canApproveCurrentTemplate.value) return false
    if (entry.value.form.approved) return false
    const visitType = String(entry.value.form.visit_type || '').trim()
    const hasSchedule = visitType === 'maintenance_mingguan' ? Boolean(String(entry.value.form.period_value || '').trim()) : Boolean(String(entry.value.form.date_value || '').trim())
    return Boolean(visitType) && hasSchedule
      && (visitType === 'maintenance_mingguan' || Boolean(String(entry.value.form.selected_area || '').trim()))
      && (showQrScanner.value ? Boolean(String(siteVisitMaintenance.currentMaintenanceBarcode.value || '').trim()) : true)
      && siteVisitMaintenance.maintenanceValidation.value.allAnswersFilled
      && (!siteVisitMaintenance.maintenanceValidation.value.hasNoAnswer || siteVisitMaintenance.maintenanceValidation.value.hasRequiredNote)
  }

  if (tid === 'site_visit_hse') {
    if (!canApproveCurrentTemplate.value) return false
    const selectedArea = String(entry.value.form.selected_area || '').trim()
    return Boolean(String(entry.value.form.date_value || '').trim()) && Boolean(selectedArea)
      && !siteVisitHse.siteVisitHseApprovedAreas.value.includes(selectedArea)
      && siteVisitHse.siteVisitHseValidation.value.allAnswersFilled
      && (!siteVisitHse.siteVisitHseValidation.value.hasNoAnswer || siteVisitHse.siteVisitHseValidation.value.hasRequiredNote)
  }

  if (tid === 'inspeksi_loker') {
    if (!canApproveCurrentTemplate.value) return false
    if (entry.value.form.approved) return false
    if (!String(entry.value.form.date_value || '').trim()) return false
    if (!String(entry.value.form.pic || '').trim()) return false
    if (!isInspeksiLokerAllCellsFilled()) return false
    if (hasInspeksiLokerNoAnswer() && !isFilled(entry.value.form.note)) return false
    return true
  }

  if (tid === 'patroli_security') {
    if (!canApproveCurrentTemplate.value) return false
    return canApprovePatroliSecurityEntry.value
  }

  if (tid === 'komputer_laptop') {
    if (!canApproveCurrentTemplate.value) return false
    return canApproveComputerLaptopEntry.value
  }

  if (tid === 'jadwal_cleaning_ob') {
    if (!canApproveCurrentTemplate.value) return false
    const selectedShift = String(entry.value.form.selected_shift || '').trim()
    return Boolean(String(entry.value.form.date_value || '').trim()) && Boolean(selectedShift)
      && !cleaningOB.cleaningOBApprovedAreas.value.includes(selectedShift)
      && (showQrScanner.value ? Boolean(String(cleaningOB.currentCleaningOBBarcode.value || '').trim()) : true)
      && cleaningOB.cleaningOBValidation.value.allAnswersFilled
      && (!cleaningOB.cleaningOBValidation.value.hasNoAnswer || cleaningOB.cleaningOBValidation.value.hasRequiredNote)
  }

  if (tid === 'unit_cooler') {
    if (!canApproveCurrentTemplate.value) return false
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    if (!rows.length) return false
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (!activeRow || approvedDays.includes(activeDay)) return false
    if (!isUnitCoolerRowComplete(activeRow)) return false
    const hasNoAnswer = unitCoolerItems.some(([key]) => String(activeRow[key] || '') === 'no')
    if (hasNoAnswer && !String(activeRow.note || '').trim()) return false
    return true
  }

  return canApproveCurrentTemplate.value
})

// ─── approveChecklist ───────────────────────────────────────
const maintenanceApprovalDisabledReason = computed(() => {
  if (!entry.value || entry.value.template_id !== 'site_visit_maintenance' || canApproveEntry.value) return ''
  if (!canApproveCurrentTemplate.value) return 'Akun ini belum memiliki akses approve untuk template maintenance.'

  const visitType = String(entry.value.form.visit_type || '').trim()
  const hasSchedule = visitType === 'maintenance_mingguan'
    ? Boolean(String(entry.value.form.period_value || '').trim())
    : Boolean(String(entry.value.form.date_value || '').trim())

  if (!visitType) return 'Jenis checklist belum dipilih.'
  if (!hasSchedule) return visitType === 'maintenance_mingguan' ? 'Periode belum dipilih.' : 'Tanggal belum dipilih.'
  if (visitType === 'maintenance_harian' && !String(entry.value.form.selected_area || '').trim()) return 'Area belum dipilih.'
  if (showQrScanner.value && !String(siteVisitMaintenance.currentMaintenanceBarcode.value || '').trim()) return 'QRCode area aktif belum discan.'
  if (!siteVisitMaintenance.maintenanceValidation.value.allAnswersFilled) return 'Semua kondisi checklist harus diisi.'
  if (siteVisitMaintenance.maintenanceValidation.value.hasNoAnswer && !siteVisitMaintenance.maintenanceValidation.value.hasRequiredNote) return 'Isi keterangan jika ada item bertanda silang.'

  return 'Belum memenuhi syarat approval.'
})

async function approveChecklist() {
  if (!entry.value || !canApproveEntry.value) return
  const now = new Date()
  const approverName = currentUser.value?.name || 'User Login'
  const tid = entry.value.template_id

  if (tid === 'kotak_p3k') {
    const activeMonth = kotakP3K.activeKotakP3KMonth.value
    const locationId = kotakP3K.currentLocationId.value
    entry.value.form.location_entries = entry.value.form.location_entries || {}
    const locationState = { ...(entry.value.form.location_entries[locationId] || {}) }
    locationState.monthly_check_dates = {
      ...(locationState.monthly_check_dates || {}),
      [activeMonth]: formatDateDisplay(now),
    }

    if (kotakP3K.isActiveKotakP3KMonthApproved.value) {
      locationState.approved_months = [...new Set([...(locationState.approved_months || []), activeMonth])]
      locationState.submitted_months = (locationState.submitted_months || []).filter((m) => m !== activeMonth)
      locationState.monthly_hse_approved_by = { ...(locationState.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved_months = [...new Set([...(entry.value.form.approved_months || []), activeMonth])]
      entry.value.form.submitted_months = (entry.value.form.submitted_months || []).filter((m) => m !== activeMonth)
      entry.value.form.monthly_hse_approved_by = { ...(entry.value.form.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved = true
    } else if (kotakP3K.isActiveKotakP3KMonthSubmitted.value) {
      locationState.approved_months = [...new Set([...(locationState.approved_months || []), activeMonth])]
      locationState.submitted_months = (locationState.submitted_months || []).filter((m) => m !== activeMonth)
      locationState.monthly_hse_approved_by = { ...(locationState.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved_months = [...new Set([...(entry.value.form.approved_months || []), activeMonth])]
      entry.value.form.submitted_months = (entry.value.form.submitted_months || []).filter((m) => m !== activeMonth)
      entry.value.form.monthly_hse_approved_by = { ...(entry.value.form.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved = true
    } else if (canApproveKotakP3KHse.value) {
      locationState.approved_months = [...new Set([...(locationState.approved_months || []), activeMonth])]
      locationState.monthly_hse_approved_by = { ...(locationState.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved_months = [...new Set([...(entry.value.form.approved_months || []), activeMonth])]
      entry.value.form.monthly_hse_approved_by = { ...(entry.value.form.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved = true
    } else {
      locationState.submitted_months = [...new Set([...(locationState.submitted_months || []), activeMonth])]
      entry.value.form.submitted_months = [...new Set([...(entry.value.form.submitted_months || []), activeMonth])]
      entry.value.form.approved = false
    }
    entry.value.form.location_entries[locationId] = locationState
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'printer') {
    const selectedDevice = printerChecklist.printerTargetKey.value
    entry.value.form.approved_areas = [...new Set([...(entry.value.form.approved_areas || []), selectedDevice])]
    entry.value.form.approved = printerChecklist.printerChecklistDeviceOptions.every((device) => entry.value.form.approved_areas.includes(device.id))
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'cctv') {
    const selectedGroup = cctvChecklist.cctvTargetKey.value
    entry.value.form.approved_areas = [...new Set([...(entry.value.form.approved_areas || []), selectedGroup])]
    entry.value.form.approved = cctvChecklist.cctvChecklistGroupOptions.every((group) => entry.value.form.approved_areas.includes(group.id))
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'unit_cooler') {
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (activeRow && !approvedDays.includes(activeDay) && isUnitCoolerRowComplete(activeRow)) {
      const nextApprovedDays = [...new Set([...approvedDays, activeDay])].sort((a, b) => a - b)
      entry.value.form.approved_days = nextApprovedDays
      entry.value.form.approved = rows.length > 0 && nextApprovedDays.length >= rows.length
      const nextPendingDay = rows.find((row) => !nextApprovedDays.includes(Number(row.day)))
      entry.value.form.active_day = nextPendingDay ? Number(nextPendingDay.day) : activeDay
    }
    const savedApprovedDays = [...(entry.value.form.approved_days || [])].map(Number)
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    if (entry.value) entry.value.form.approved_days = savedApprovedDays
    return
  }

  if (tid === 'apar_smoke_detector_fire_alarm') {
    const activeMonth = fireSafety.activeFireSafetyMonth.value
    fireSafety.persistCurrentFireSafetyState()
    entry.value.form.monthly_check_dates = { ...(entry.value.form.monthly_check_dates || {}), [activeMonth]: formatDateDisplay(now) }

    if (fireSafety.isActiveFireSafetyMonthApproved.value) {
      entry.value.form.approved_months = [...new Set([...(entry.value.form.approved_months || []), activeMonth])]
      entry.value.form.submitted_months = (entry.value.form.submitted_months || []).filter((m) => m !== activeMonth)
      entry.value.form.monthly_hse_approved_by = { ...(entry.value.form.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved = fireSafety.fireSafetyApprovedMonths.value.length >= 12
    } else if (fireSafety.isActiveFireSafetyMonthSubmitted.value) {
      entry.value.form.approved_months = [...new Set([...(entry.value.form.approved_months || []), activeMonth])]
      entry.value.form.submitted_months = (entry.value.form.submitted_months || []).filter((m) => m !== activeMonth)
      entry.value.form.monthly_hse_approved_by = { ...(entry.value.form.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved = fireSafety.fireSafetyApprovedMonths.value.length + 1 >= 12
    } else if (canApproveFireSafetyHse.value) {
      entry.value.form.approved_months = [...new Set([...(entry.value.form.approved_months || []), activeMonth])]
      entry.value.form.monthly_hse_approved_by = { ...(entry.value.form.monthly_hse_approved_by || {}), [activeMonth]: approverName }
      entry.value.form.approved = fireSafety.fireSafetyApprovedMonths.value.length + 1 >= 12
    } else {
      entry.value.form.submitted_months = [...new Set([...(entry.value.form.submitted_months || []), activeMonth])]
      entry.value.form.approved = false
    }
    fireSafety.persistCurrentFireSafetyState()
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'genset_running') { entry.value.form.approved = true; await persistChecklistEntry(entry.value, { force: true, approvalAction: true }); return }

  // Non-warehouse sanitation approval handler removed

  if (tid === 'pengangkutan_sampah_pt_sier' && wasteTransport.nextPendingWasteTransportDay.value) {
    entry.value.form.approved_days = [...new Set([...(entry.value.form.approved_days || []), wasteTransport.nextPendingWasteTransportDay.value.day])].sort((a, b) => a - b)
  }

  if (tid === 'warehouse_sanitation_1') {
    entry.value.form.verification = { ...(entry.value.form.verification || {}), ...(warehouse.warehousePreparedApproved.value ? { verified_name: approverName, verified_signature: buildDigitalSignature(approverName), verified_date: formatDateDisplay(now) } : { prepared_name: approverName, prepared_signature: buildDigitalSignature(approverName), prepared_date: formatDateDisplay(now) }) }
    entry.value.form.approved = warehouse.warehousePreparedApproved.value
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'sarana_dan_prasarana' && saranaPrasarana.nextPendingSaranaPrasaranaDay.value) {
    const selectedArea = String(entry.value.form.selected_area || '').trim()
    const currentApprovedDays = Array.isArray(entry.value.form.approved_days_by_area?.[selectedArea]) ? entry.value.form.approved_days_by_area[selectedArea] : []
    entry.value.form.approved_days_by_area = { ...(entry.value.form.approved_days_by_area || {}), [selectedArea]: [...new Set([...currentApprovedDays, saranaPrasarana.nextPendingSaranaPrasaranaDay.value.day])].sort((a, b) => a - b) }
    const nonSundayDayNumbers = saranaPrasarana.saranaPrasaranaDays.value.filter((d) => !d.isSunday).map((d) => d.day)
    entry.value.form.approved = saranaPrasarana.saranaPrasaranaAreaOptions.every((area) => {
      const approvedDays = entry.value.form.approved_days_by_area?.[area.id] || []
      return nonSundayDayNumbers.every((day) => approvedDays.includes(day))
    })
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'patroli_security') {
    const selectedArea = String(entry.value.form.selected_area || '').trim()
    entry.value.form.approved_areas = [...new Set([...(entry.value.form.approved_areas || []), selectedArea])]
    entry.value.form.approved = patroliSecurity.patroliSecurityAreaOptions.every((area) => entry.value.form.approved_areas.includes(area.id))
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'komputer_laptop') {
    const selectedArea = String(entry.value.form.selected_area || '').trim()
    entry.value.form.approved_areas = [...new Set([...(entry.value.form.approved_areas || []), selectedArea])]
    entry.value.form.approved = computerLaptop.areaOptions.every((area) => entry.value.form.approved_areas.includes(area.id))
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'jadwal_cleaning_ob') {
    const selectedShift = String(entry.value.form.selected_shift || '').trim()
    entry.value.form.approved_areas = [...new Set([...(entry.value.form.approved_areas || []), selectedShift])]
    entry.value.form.approved = cleaningOB.cleaningOBShiftOptions.every((shift) => entry.value.form.approved_areas.includes(shift.id))
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'site_visit_hse') {
    const selectedArea = String(entry.value.form.selected_area || '').trim()
    entry.value.form.approved_areas = [...new Set([...(entry.value.form.approved_areas || []), selectedArea])]
    entry.value.form.approved = siteVisitHse.siteVisitHseAreaOptions.every((area) => entry.value.form.approved_areas.includes(area.id))
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'site_visit_maintenance') {
    const selectedArea = String(entry.value.form.selected_area || '').trim()
    const approvedAreas = Array.isArray(entry.value.form.approved_areas) ? entry.value.form.approved_areas : []
    entry.value.form.approved_areas = [...new Set([...approvedAreas, selectedArea])]
    if (entry.value.form.visit_type === 'maintenance_mingguan') {
      entry.value.form.approved = true
    } else {
      const allMaintenanceAreas = Array.isArray(siteVisitMaintenance.maintenanceDailyAreaOptions)
        ? siteVisitMaintenance.maintenanceDailyAreaOptions.map((area) => area.id)
        : []
      entry.value.form.approved = allMaintenanceAreas.every((areaId) => entry.value.form.approved_areas.includes(areaId))
    }
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    return
  }

  if (tid === 'kompresor_harian') {
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (activeRow && !approvedDays.includes(activeDay) && isKompresorDailyRowComplete(activeRow)) {
      entry.value.form.approved_days = [...new Set([...approvedDays, activeDay])].sort((a, b) => a - b)
      entry.value.form.approved = true
    }
    const savedApprovedDays = [...(entry.value.form.approved_days || [])].map(Number)
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    if (entry.value) entry.value.form.approved_days = savedApprovedDays
    return
  }

  if (tid === 'charger_baterai') {
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (activeRow && !approvedDays.includes(activeDay) && isChargerBateraiRowComplete(activeRow)) {
      entry.value.form.approved_days = [...new Set([...approvedDays, activeDay])].sort((a, b) => a - b)
      entry.value.form.approved = true
    }
    const savedApprovedDays = [...(entry.value.form.approved_days || [])].map(Number)
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    if (entry.value) entry.value.form.approved_days = savedApprovedDays
    return
  }

  if (tid === 'checklist_baterai') {
    const approvedDays = Array.isArray(entry.value.form.approved_days) ? entry.value.form.approved_days.map(Number) : []
    const rows = Array.isArray(entry.value.form.rows) ? entry.value.form.rows : []
    const activeDay = Number(entry.value.form.active_day) || Number(rows[0]?.day) || 1
    const activeRow = rows.find((row) => Number(row.day) === activeDay)
    if (activeRow && !approvedDays.includes(activeDay) && isChecklistBateraiRowComplete(activeRow)) {
      const nextApprovedDays = [...new Set([...approvedDays, activeDay])].sort((a, b) => a - b)
      entry.value.form.approved_days = nextApprovedDays
      entry.value.form.approved = rows.length > 0 && nextApprovedDays.length >= rows.length
    }
    const savedApprovedDays = [...(entry.value.form.approved_days || [])].map(Number)
    await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
    if (entry.value) entry.value.form.approved_days = savedApprovedDays
    return
  }

  entry.value.form.approved = true
  await persistChecklistEntry(entry.value, { force: true, approvalAction: true })
}

// ─── Entry Creation & Hydration ─────────────────────────────
function findSameYearKotakP3KEntry(entries = []) {
  const currentYear = String(new Date().getFullYear())
  return (Array.isArray(entries) ? entries : []).find(
    (savedEntry) =>
      savedEntry?.template_id === 'kotak_p3k' &&
      String(savedEntry?.form?.year || '').trim() === currentYear,
  ) || null
}

function findSameYearFireSafetyEntry(entries = []) {
  const currentYear = String(new Date().getFullYear())
  return (Array.isArray(entries) ? entries : []).find(
    (savedEntry) =>
      savedEntry?.template_id === 'apar_smoke_detector_fire_alarm' &&
      String(savedEntry?.form?.year || '').trim() === currentYear,
  ) || null
}

function findSamePeriodUnitCoolerEntry(entries = []) {
  const currentPeriod = toPeriodValue(new Date())
  return (Array.isArray(entries) ? entries : []).find(
    (savedEntry) => savedEntry?.template_id === 'unit_cooler'
      && String(savedEntry?.form?.period || '').trim() === currentPeriod,
  ) || null
}

function hydrateContinuableMonthlyEntry(savedEntry) {
  const hydratedEntry = hydrateChecklistEntry(savedEntry)
  if (!hydratedEntry?.form) return hydratedEntry
  return {
    ...hydratedEntry,
    form: {
      ...hydratedEntry.form,
      active_month: getCurrentMonthlyChecklistMonthKey(new Date()),
      year: String(new Date().getFullYear()),
    },
  }
}

function hydrateContinuableUnitCoolerEntry(savedEntry) {
  const hydratedEntry = hydrateChecklistEntry(savedEntry)
  if (!hydratedEntry?.form) return hydratedEntry
  const today = new Date().getDate()
  const period = String(hydratedEntry.form.period || '').trim()
  const approvedDays = Array.isArray(hydratedEntry.form.approved_days) ? hydratedEntry.form.approved_days.map(Number) : []
  const rows = Array.isArray(hydratedEntry.form.rows) ? hydratedEntry.form.rows : []
  const nextPendingDay = rows.find((row) => !approvedDays.includes(Number(row.day)))
  const activeDay = !approvedDays.includes(today) ? today : (Number(nextPendingDay?.day) || today)
  return {
    ...hydratedEntry,
    form: {
      ...hydratedEntry.form,
      active_day: activeDay,
      date_value: period ? `${period}-${String(activeDay).padStart(2, '0')}` : hydratedEntry.form.date_value,
    },
  }
}

function createEntryByTemplate(templateId, options = {}) {
  const userName = page.props.auth?.user?.name || 'User Login'
  const continuableEntry = options.continuableEntry || null
  const handlers = {
    kotak_p3k: () => continuableEntry ? hydrateContinuableMonthlyEntry(continuableEntry) : createKotakP3KEntry(userName),
    non_warehouse_sanitation: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createNonWarehouseSanitationEntry(userName),
    apar_smoke_detector_fire_alarm: () => continuableEntry ? hydrateContinuableMonthlyEntry(continuableEntry) : createFireSafetyEntry(userName),
    pengangkutan_sampah_pt_sier: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createWasteTransportEntry(userName),
    warehouse_sanitation_1: () => createWarehouseSanitationEntry(userName),
    personal_hygiene_karyawan: () => createPersonalHygieneEntry(userName),
    sarana_dan_prasarana: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createSaranaPrasaranaEntry(userName),
    patroli_security: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createPatroliSecurityEntry(userName),
    komputer_laptop: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createComputerLaptopEntry(userName),
    printer: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createPrinterChecklistEntry(userName),
    cctv: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createCctvChecklistEntry(userName),
    jadwal_cleaning_ob: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createCleaningOBEntry(userName),
    site_visit_hse: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createSiteVisitHseEntry(userName),
    site_visit_maintenance: () => continuableEntry ? hydrateChecklistEntry(continuableEntry) : createSiteVisitMaintenanceEntry(userName),
    genset_running: () => createGensetRunningEntry(userName),
    running_genset: () => createRunningGensetEntry(userName),
    kompresor_harian: () => createKompresorHarianEntry(userName),
    charger_baterai: () => createChargerBateraiEntry(userName),
    checklist_baterai: () => createChecklistBateraiEntry(userName),
    unit_cooler: () => continuableEntry ? hydrateContinuableUnitCoolerEntry(continuableEntry) : createUnitCoolerEntry(userName),
    checklist_it: () => createChecklistITEntry(userName),
    inspeksi_loker: () => createInspeksiLokerEntry(userName),
  }
  return (handlers[templateId] || (() => null))()
}

function createInitialEntry() {
  if (props.entryId && props.savedEntry) {
    const hydratedEntry = hydrateChecklistEntry(props.savedEntry)
    selectedChecklist.value = hydratedEntry.template_id
    return hydratedEntry
  }
  const continuableSanitationEntry = null
  const continuablePatroliEntry = selectedChecklist.value === 'patroli_security' ? patroliSecurity.findOpenPatroliSecurityDraft(props.existingEntries) : null
  const continuableComputerLaptopEntry = selectedChecklist.value === 'komputer_laptop' ? computerLaptop.findOpenDraft(props.existingEntries) : null
  const continuablePrinterEntry = selectedChecklist.value === 'printer' ? (props.existingEntries || []).find((item) => item?.template_id === 'printer' && !Boolean(item?.form?.approved)) : null
  const continuableCctvEntry = selectedChecklist.value === 'cctv' ? (props.existingEntries || []).find((item) => item?.template_id === 'cctv' && !Boolean(item?.form?.approved)) : null
  const continuableCleaningOBEntry = selectedChecklist.value === 'jadwal_cleaning_ob' ? cleaningOB.findOpenCleaningOBDraft(props.existingEntries) : null
  const continuableMaintenanceEntry = selectedChecklist.value === 'site_visit_maintenance' ? siteVisitMaintenance.findOpenSiteVisitMaintenanceDraft(props.existingEntries) : null
  const continuableSiteVisitHseEntry = selectedChecklist.value === 'site_visit_hse' ? siteVisitHse.findOpenSiteVisitHseDraft(props.existingEntries) : null
  const continuableSaranaPrasaranaEntry = selectedChecklist.value === 'sarana_dan_prasarana' ? saranaPrasarana.findOpenSaranaPrasaranaDraft(props.existingEntries) : null
  const continuableWasteTransportEntry = selectedChecklist.value === 'pengangkutan_sampah_pt_sier' ? wasteTransport.findOpenWasteTransportEntry(props.existingEntries) : null
  const continuableKotakP3KEntry = selectedChecklist.value === 'kotak_p3k' ? findSameYearKotakP3KEntry(props.existingEntries) : null
  const continuableFireSafetyEntry = selectedChecklist.value === 'apar_smoke_detector_fire_alarm' ? findSameYearFireSafetyEntry(props.existingEntries) : null
  const continuableUnitCoolerEntry = selectedChecklist.value === 'unit_cooler' ? findSamePeriodUnitCoolerEntry(props.existingEntries) : null
  return createEntryByTemplate(selectedChecklist.value, { continuableEntry: continuableSanitationEntry || continuablePatroliEntry || continuableComputerLaptopEntry || continuablePrinterEntry || continuableCctvEntry || continuableCleaningOBEntry || continuableMaintenanceEntry || continuableSiteVisitHseEntry || continuableSaranaPrasaranaEntry || continuableWasteTransportEntry || continuableKotakP3KEntry || continuableFireSafetyEntry || continuableUnitCoolerEntry })
}

function refreshEntry() {
  if (props.entryId && entry.value?.id === props.entryId && entry.value?.template_id === selectedChecklist.value) return
  const continuableSanitationEntry = null
  const continuablePatroliEntry = selectedChecklist.value === 'patroli_security' ? patroliSecurity.findOpenPatroliSecurityDraft(knownChecklistEntries.value) : null
  const continuableComputerLaptopEntry = selectedChecklist.value === 'komputer_laptop' ? computerLaptop.findOpenDraft(knownChecklistEntries.value) : null
  const continuablePrinterEntry = selectedChecklist.value === 'printer' ? (knownChecklistEntries.value || []).find((item) => item?.template_id === 'printer' && !Boolean(item?.form?.approved)) : null
  const continuableCctvEntry = selectedChecklist.value === 'cctv' ? (knownChecklistEntries.value || []).find((item) => item?.template_id === 'cctv' && !Boolean(item?.form?.approved)) : null
  const continuableCleaningOBEntry = selectedChecklist.value === 'jadwal_cleaning_ob' ? cleaningOB.findOpenCleaningOBDraft(knownChecklistEntries.value) : null
  const continuableMaintenanceEntry = selectedChecklist.value === 'site_visit_maintenance' ? siteVisitMaintenance.findOpenSiteVisitMaintenanceDraft(knownChecklistEntries.value) : null
  const continuableSiteVisitHseEntry = selectedChecklist.value === 'site_visit_hse' ? siteVisitHse.findOpenSiteVisitHseDraft(knownChecklistEntries.value) : null
  const continuableSaranaPrasaranaEntry = selectedChecklist.value === 'sarana_dan_prasarana' ? saranaPrasarana.findOpenSaranaPrasaranaDraft(knownChecklistEntries.value) : null
  const continuableWasteTransportEntry = selectedChecklist.value === 'pengangkutan_sampah_pt_sier' ? wasteTransport.findOpenWasteTransportEntry(knownChecklistEntries.value) : null
  const continuableKotakP3KEntry = selectedChecklist.value === 'kotak_p3k' ? findSameYearKotakP3KEntry(knownChecklistEntries.value) : null
  const continuableFireSafetyEntry = selectedChecklist.value === 'apar_smoke_detector_fire_alarm' ? findSameYearFireSafetyEntry(knownChecklistEntries.value) : null
  const continuableUnitCoolerEntry = selectedChecklist.value === 'unit_cooler' ? findSamePeriodUnitCoolerEntry(knownChecklistEntries.value) : null
  entry.value = createEntryByTemplate(selectedChecklist.value, { continuableEntry: continuablePatroliEntry || continuableComputerLaptopEntry || continuablePrinterEntry || continuableCctvEntry || continuableCleaningOBEntry || continuableMaintenanceEntry || continuableSiteVisitHseEntry || continuableSaranaPrasaranaEntry || continuableWasteTransportEntry || continuableKotakP3KEntry || continuableFireSafetyEntry || continuableUnitCoolerEntry })
  if ((continuablePatroliEntry && entry.value?.id === continuablePatroliEntry.id) || (continuableComputerLaptopEntry && entry.value?.id === continuableComputerLaptopEntry.id) || (continuablePrinterEntry && entry.value?.id === continuablePrinterEntry.id) || (continuableCctvEntry && entry.value?.id === continuableCctvEntry.id) || (continuableCleaningOBEntry && entry.value?.id === continuableCleaningOBEntry.id) || (continuableKotakP3KEntry && entry.value?.id === continuableKotakP3KEntry.id) || (continuableFireSafetyEntry && entry.value?.id === continuableFireSafetyEntry.id) || (continuableSiteVisitHseEntry && entry.value?.id === continuableSiteVisitHseEntry.id) || (continuableSaranaPrasaranaEntry && entry.value?.id === continuableSaranaPrasaranaEntry.id) || (continuableWasteTransportEntry && entry.value?.id === continuableWasteTransportEntry.id)) syncCurrentEntryUrl(entry.value)
}

// ─── Initial Save State ──────────────────────────────────────
if (entry.value?.id && supportedTemplates.includes(entry.value.template_id)) {
  saveState.value = 'saved'
}
if (entry.value?.id) syncCurrentEntryUrl(entry.value)

// ─── Handle Outside Click ───────────────────────────────────
function handleOutsideLocationMenu(event) {
  if (!event.target.closest('[data-location-menu-root]')) locationMenuOpen.value = false
}

// ─── Lifecycle ──────────────────────────────────────────────
let refreshEntryTimer = null
let hseDropdownSaveTimer = null

function getHseDropdownSignature(targetEntry) {
  if (!targetEntry?.form) return ''
  const form = targetEntry.form
  const selections = {
    kotak_p3k: ['location', 'active_month'],
    apar_smoke_detector_fire_alarm: ['card_type', 'location', 'active_month'],
    site_visit_hse: ['selected_area'],
    personal_hygiene_karyawan: ['period'],
    inspeksi_loker: ['date_value'],
  }[targetEntry.template_id]

  if (!selections) return ''
  return JSON.stringify(selections.map((field) => form[field] ?? ''))
}

watch(
  () => ({
    id: entry.value?.id || '',
    templateId: entry.value?.template_id || '',
    signature: getHseDropdownSignature(entry.value),
  }),
  (current, previous) => {
    if (!current.id || !current.signature || current.id !== previous?.id || current.templateId !== previous?.templateId) {
      if (hseDropdownSaveTimer) {
        clearTimeout(hseDropdownSaveTimer)
        hseDropdownSaveTimer = null
      }
      return
    }

    if (current.signature === previous.signature) return

    const isPersisted = props.savedEntry?.id === current.id
      || knownChecklistEntries.value.some((savedEntry) => savedEntry?.id === current.id)
    if (!isPersisted) return

    if (hseDropdownSaveTimer) clearTimeout(hseDropdownSaveTimer)
    hseDropdownSaveTimer = setTimeout(() => {
      hseDropdownSaveTimer = null
      if (entry.value?.id === current.id && getHseDropdownSignature(entry.value) === current.signature) {
        persistChecklistEntry(entry.value, { force: true }).catch(() => {})
      }
    }, 400)
  },
)

onMounted(() => document.addEventListener('click', handleOutsideLocationMenu))
onBeforeUnmount(() => {
  document.removeEventListener('click', handleOutsideLocationMenu)
  scanner.stopBarcodeScanner()
  photo.stopPhotoCamera()
  if (refreshEntryTimer) {
    clearTimeout(refreshEntryTimer)
    refreshEntryTimer = null
  }
  if (hseDropdownSaveTimer) {
    clearTimeout(hseDropdownSaveTimer)
    hseDropdownSaveTimer = null
  }
})

watch(selectedChecklist, () => {
  locationMenuOpen.value = false
  saveError.value = ''
  saveState.value = 'idle'
  if (refreshEntryTimer) {
    clearTimeout(refreshEntryTimer)
  }
  refreshEntryTimer = setTimeout(() => {
    refreshEntry()
    refreshEntryTimer = null
  }, 120)
})

watch(() => [entry.value?.form?.area, entry.value?.form?.period, selectedChecklist.value], () => {
  sanitation.rebuildSanitationEntryRows()
  wasteTransport.rebuildWasteTransportEntryRows()
  personalHygiene.rebuildPersonalHygieneEntryRows()
  warehouse.syncWarehouseAreaRows()
}, { immediate: true })

watch(entry, () => syncSaveStateWithEntry(), { deep: true })
</script>

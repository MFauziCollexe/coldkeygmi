<template>
  <AppLayout>
    <div class="checklist-page p-6">
      <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <h2 class="text-2xl font-bold">Checklist</h2>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
          <div class="w-full sm:w-[360px]">
            <SearchableSelect
              v-model="selectedChecklist"
              :options="availableChecklistOptions"
              option-value="id"
              option-label="name"
              placeholder="Pilih Checklist..."
              empty-label="Pilih Checklist"
              variant="light"
              input-class="w-full text-sm"
              button-class="border-0 border-l rounded-r"
            />
          </div>

          <div class="w-full sm:w-[180px]">
            <input
              v-model="selectedDate"
              type="date"
              class="w-full rounded border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-slate-100"
            />
          </div>

          <button
            type="button"
            class="rounded px-4 py-2 text-sm font-semibold transition bg-slate-700 text-white hover:bg-slate-600"
            @click="openTemplateDownloadModal"
          >
            Download
          </button>

          <button
            type="button"
            :disabled="isCreatingChecklist"
            class="rounded px-4 py-2 text-sm font-semibold transition"
            :class="canOpenCreatePage
              ? 'bg-indigo-600 text-white hover:bg-indigo-500'
              : 'bg-slate-700 text-slate-400'
            "
            @click="handleCreateChecklist"
          >
            <span v-if="isCreatingChecklist" class="inline-flex items-center gap-2">
              <span class="h-4 w-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
              Membuka...
            </span>
            <span v-else>New Checklist</span>
          </button>
        </div>
      </div>

      <div
        v-if="!availableChecklistOptions.length"
        class="mb-4 text-sm text-amber-300"
      >
        Belum ada template checklist yang tersedia untuk departement Anda.
      </div>

      <div
        v-if="selectedChecklist && !canOpenCreatePage"
        class="mb-4 text-sm text-amber-300"
      >
        Template detail saat ini baru tersedia untuk checklist `Kotak P3K`, `Kebersihan dan Sanitasi (Non-Warehouse Area)`, `APAR / Smoke Detector / Fire Alarm`, `Pengangkutan Sampah PT SIER`, `Kebersihan dan Sanitasi (Warehouse Area)`, `Personal Hygiene Karyawan`, `Sarana dan Prasarana`, `Patroli Security`, `Site Visit HSE`, `Site Visit Maintenance`, `Pemanasan (Running) Genset`, `Running Genset`, `Kompresor`, `Charger Baterai`, `Checklist Baterai`, `Unit Cooler`, `Checklist IT`, dan `Jadwal Cleaning OB`.
      </div>

      <div class="checklist-list-panel rounded bg-slate-800 p-4">
        <div
          v-if="canDeleteChecklistEntries && filteredChecklistEntries.length"
          class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
          <div class="text-sm text-slate-400">
            {{ selectedEntryIds.length ? `${selectedEntryIds.length} checklist dipilih.` : 'Centang checklist yang ingin dihapus.' }}
          </div>

          <button
            type="button"
            class="rounded px-4 py-2 text-sm font-semibold transition"
            :class="hasSelectedEntries
              ? 'bg-rose-600 text-white hover:bg-rose-500'
              : 'cursor-not-allowed bg-slate-700 text-slate-400'"
            :disabled="!hasSelectedEntries"
            @click="removeSelectedChecklists"
          >
            Hapus Checklist Terpilih
          </button>
        </div>

        <div v-if="filteredChecklistEntries.length" class="overflow-x-auto">
          <table class="checklist-entries-table w-full table-auto">
            <thead>
              <tr class="text-left text-slate-400">
                <th v-if="canDeleteChecklistEntries" class="w-12 py-2">
                  <input
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-500 bg-slate-900 text-rose-500 focus:ring-rose-500"
                    :checked="areAllEntriesSelected"
                    @change="toggleSelectAll($event.target.checked)"
                  />
                </th>
                <th>Checklist</th>
                <th>Lokasi / Area</th>
                <th>Date</th>
                <th>PIC</th>
                <th>Status</th>
                <th>Waktu</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(entry, index) in paginatedChecklistEntries"
                :key="entry.id"
                class="border-t border-slate-700"
              >
                <td v-if="canDeleteChecklistEntries" class="py-3">
                  <input
                    :checked="selectedEntryIds.includes(entry.id)"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-500 bg-slate-900 text-rose-500 focus:ring-rose-500"
                    @change="toggleEntrySelection(entry.id, $event.target.checked)"
                  />
                </td>
                <td>{{ entry.name }}</td>
                <td>{{ getChecklistEntryAreaLabel(entry) }}</td>
                <td>{{ getChecklistEntryDateLabel(entry) }}</td>
                <td>{{ entry.form?.pic || '-' }}</td>
                <td>
                  <span
                    class="inline-flex rounded px-2 py-1 text-xs font-semibold"
                    :class="getChecklistStatusClass(entry)"
                  >
                    {{ getChecklistStatusLabel(entry) }}
                  </span>
                </td>
                <td>{{ entry.approved_at || entry.created_at || '-' }}</td>
                <td class="text-right">
                  <Link
                    :href="`/gmiic/checklist/create?template=${encodeURIComponent(entry.template_id)}&entry_id=${encodeURIComponent(entry.id)}`"
                    class="text-indigo-400 hover:text-indigo-300"
                  >
                    View
                  </Link>
                  <a
                    v-if="isEntryApproved(entry)"
                    :href="`/gmiic/checklist/${encodeURIComponent(entry.id)}/pdf`"
                    class="ml-2 text-emerald-400 hover:text-emerald-300"
                  >
                    Download
                  </a>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="py-8 text-center text-slate-400">
          Belum ada checklist yang ditambahkan.
        </div>

        <div class="mt-4 text-sm text-slate-400">
          Showing {{ showingEntryStart }} to {{ showingEntryEnd }} of {{ totalItems }} checklist
        </div>
        <div v-if="checklistPaginator.last_page > 1" class="mt-4 flex justify-end">
          <Pagination :paginator="checklistPaginator" :onPageChange="goToPage" />
        </div>
      </div>

      <div v-if="canManageQrBypass" class="mt-3 flex justify-end">
        <div class="flex min-w-[280px] items-center justify-between rounded border border-slate-700 bg-slate-900/80 px-4 py-3 text-sm text-slate-100">
          <div>
            <div class="font-semibold">QRCode Pass</div>
          </div>

          <button
            type="button"
            :aria-pressed="bypassQrScan"
            class="inline-flex items-center justify-between gap-3 rounded-full border px-4 py-2 text-sm font-semibold transition"
            :class="bypassQrScan
              ? 'border-emerald-500 bg-emerald-500/15 text-emerald-300'
              : 'border-slate-600 bg-slate-800 text-slate-200 hover:border-slate-500'"
            @click="toggleQrBypass"
          >
            <span>{{ bypassQrScan ? 'ON' : 'OFF' }}</span>
            <span
              class="relative h-6 w-11 rounded-full transition"
              :class="bypassQrScan ? 'bg-emerald-500/80' : 'bg-slate-600'"
            >
              <span
                class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition"
                :class="bypassQrScan ? 'left-[22px]' : 'left-0.5'"
              ></span>
            </span>
          </button>
        </div>
      </div>

      <div
        v-if="showTemplateModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-2 sm:p-4"
        @click.self="showTemplateModal = false"
      >
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-lg border border-slate-700 bg-slate-900">
          <div class="flex flex-shrink-0 items-center justify-between border-b border-slate-700 bg-slate-800 px-4 py-3">
            <h3 class="truncate font-semibold text-slate-100">Download Checklist</h3>
            <button @click="closeTemplateDownloadModal" class="ml-2 flex-shrink-0 text-slate-400 hover:text-white">
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div class="flex-1 overflow-y-auto p-3 sm:p-4">
            <p class="mb-3 rounded bg-slate-800/50 px-3 py-2 text-sm text-slate-300">
              <template v-if="monthlyChecklistTemplates.includes(downloadTemplateId)">
                Rekap Kotak P3K dan APAR akan diunduh menjadi satu PDF dari Januari sampai bulan yang dipilih.
              </template>
              <template v-else>
                Pilih bulan untuk mengecek seluruh data checklist dalam bulan tersebut. Download berdasarkan minggu yang dipilih.
              </template>
            </p>

            <div class="mb-3">
              <label class="mb-1 block text-sm text-slate-300">Template</label>
              <select
                v-model="downloadTemplateId"
                  :disabled="!availableChecklistOptions.length"
                class="w-full rounded border border-slate-600 bg-slate-800 px-2 py-1.5 text-sm text-slate-100"
              >
                  <option v-if="!availableChecklistOptions.length" value="" disabled>Tidak ada template tersedia</option>
                <option v-for="option in availableChecklistOptions" :key="option.id" :value="option.id">
                  {{ option.name }}
                </option>
              </select>
            </div>

            <div class="mb-3 flex flex-wrap items-center gap-2">
              <label class="text-sm text-slate-300">
                Bulan/Tahun
                <input
                  v-model="downloadPeriod"
                  type="month"
                  class="ml-2 rounded border border-slate-600 bg-slate-800 px-2 py-1 text-sm text-slate-100"
                />
              </label>

              <label v-if="!monthlyChecklistTemplates.includes(downloadTemplateId)" class="text-sm text-slate-300">
                Minggu
                <select
                  v-model="downloadWeek"
                  class="ml-2 rounded border border-slate-600 bg-slate-800 px-2 py-1 text-sm text-slate-100"
                >
                  <option v-for="option in downloadWeekOptions" :key="option.value" :value="option.value">
                    {{ option.label }}
                  </option>
                </select>
              </label>

              <button
                class="rounded bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-50"
                  :disabled="previewLoading || !downloadPeriod || !downloadTemplateId"
                @click="checkDownloadPreview"
              >
                {{ previewLoading ? 'Memeriksa...' : 'Cek' }}
              </button>

              <button
                class="rounded bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50"
                  :disabled="rangeDownloading || !downloadPeriod || !downloadWeek || !downloadTemplateId"
                @click="downloadRangePdf"
              >
                {{ rangeDownloading ? 'Menyiapkan PDF...' : 'Download' }}
              </button>
            </div>

            <div v-if="previewChecked || previewLoading" class="mt-3 rounded border border-slate-700 bg-slate-800/50 p-3">
              <p v-if="previewLoading" class="text-sm text-slate-400">Memeriksa data...</p>
              <template v-else>
                <p class="mb-2 text-sm text-slate-300">
                  Ditemukan
                  <span class="font-semibold text-emerald-300">{{ previewResults.length }}</span>
                  checklist pada bulan {{ downloadPeriod }}.
                </p>
                <p
                  v-if="!previewResults.length"
                  class="rounded bg-slate-900/60 px-3 py-2 text-sm text-amber-300"
                >
                  Tidak ada checklist tersimpan pada bulan tersebut.
                </p>
                <ul
                  v-else
                  class="max-h-56 overflow-y-auto rounded bg-slate-900/60 p-2 text-sm"
                >
                  <li
                    v-for="(item, index) in previewResults"
                    :key="index"
                    class="grid grid-cols-[1fr_auto_auto_auto] items-center gap-3 border-b border-slate-800 py-1.5 last:border-0"
                  >
                    <span class="truncate text-slate-200">{{ item.template_name }}</span>
                    <span class="text-slate-400">{{ item.user }}</span>
                    <span class="text-slate-400">{{ item.date }}</span>
                    <span
                      class="rounded px-1.5 py-0.5 text-xs"
                      :class="previewStatusClass(item.status)"
                    >
                      {{ previewStatusLabel(item.status) }}
                    </span>
                  </li>
                </ul>
              </template>
            </div>

            <div
              v-if="templateDownloadError"
              class="mt-3 rounded border border-rose-500 bg-rose-900/30 px-3 py-2 text-sm text-rose-300"
            >
              {{ templateDownloadError }}
            </div>
          </div>
        </div>
      </div>
    </div>

  </AppLayout>
</template>

<script setup>
import axios from 'axios';
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import Pagination from '@/Components/Pagination.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { checklistOptions, getChecklistEntryAreaLabel } from './checklistConfig';

const page = usePage();
const selectedChecklist = ref(page.props.selectedChecklist || '');
const selectedDate = ref(page.props.selectedDate || toDateInputValue(new Date()));
const isCreatingChecklist = ref(false);
const checklistEntries = computed(() => page.props.entries?.data || []);
const selectedEntryIds = ref([]);
const showTemplateModal = ref(false);
const templateDownloadError = ref('');
const downloadPeriod = ref('');
const downloadWeek = ref(1);
const downloadTemplateId = ref('');
const rangeDownloading = ref(false);
const previewResults = ref([]);
const previewChecked = ref(false);
const previewLoading = ref(false);
const previewRequestId = ref(0);
const supportedTemplates = ['kotak_p3k', 'apar_smoke_detector_fire_alarm', 'pengangkutan_sampah_pt_sier', 'warehouse_sanitation_1', 'personal_hygiene_karyawan', 'sarana_dan_prasarana', 'patroli_security', 'komputer_laptop', 'printer', 'cctv', 'site_visit_hse', 'site_visit_maintenance', 'genset_running', 'running_genset', 'kompresor_harian', 'charger_baterai', 'checklist_baterai', 'unit_cooler', 'checklist_it', 'inspeksi_loker', 'jadwal_cleaning_ob'];
const dailyApprovedTemplates = ['kompresor_harian', 'charger_baterai', 'checklist_baterai', 'unit_cooler'];
const monthlyChecklistTemplates = ['kotak_p3k', 'apar_smoke_detector_fire_alarm'];
const checklistAbilities = computed(() => page.props.checklistAbilities || {});
const checklistSettings = computed(() => page.props.checklistSettings || {});
const checklistTemplatePermissions = computed(() => page.props.checklistTemplatePermissions || {});
const bypassQrScan = computed(() => Boolean(checklistSettings.value.qr_bypass_enabled));
const canManageQrBypass = computed(() => Boolean(checklistAbilities.value.qr_bypass_manage));
const availableChecklistOptions = computed(() => {
  return checklistOptions.filter((option) => Boolean(checklistTemplatePermissions.value?.[option.id]?.view));
});
const canDeleteChecklistEntries = computed(() => Boolean(checklistAbilities.value.delete_entries));

const downloadWeekOptions = computed(() => {
  const period = downloadPeriod.value;
  if (!period) {
    return [];
  }

  const [year, month] = period.split('-').map(Number);
  if (!year || !month) {
    return [];
  }

  const daysInMonth = new Date(year, month, 0).getDate();
  const maxWeek = Math.max(1, Math.ceil(daysInMonth / 7));

  return Array.from({ length: maxWeek }, (_, index) => {
    const start = index * 7 + 1;
    const end = Math.min((index + 1) * 7, daysInMonth);
    return { value: index + 1, label: `Minggu ${index + 1} (${start}-${end})` };
  });
});

const canOpenCreatePage = computed(() => {
  return selectedChecklist.value
    && supportedTemplates.includes(selectedChecklist.value)
    && Boolean(checklistTemplatePermissions.value?.[selectedChecklist.value]?.view);
});

const createChecklistHref = computed(() => {
  if (!selectedChecklist.value) {
    return '/gmiic/checklist/create';
  }

  return `/gmiic/checklist/create?template=${encodeURIComponent(selectedChecklist.value)}`;
});

const filteredChecklistEntries = computed(() => checklistEntries.value);

const paginatedChecklistEntries = computed(() => checklistEntries.value);

const checklistPaginator = computed(() => {
  if (page.props.entries && typeof page.props.entries === 'object' && Array.isArray(page.props.entries.data)) {
    return page.props.entries;
  }

  return {
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: filteredChecklistEntries.value.length,
  };
});

const currentPage = computed(() => Number(checklistPaginator.value.current_page || 1));
const perPage = computed(() => Number(checklistPaginator.value.per_page || 15));
const totalItems = computed(() => Number(checklistPaginator.value.total ?? filteredChecklistEntries.value.length));

const showingEntryStart = computed(() => {
  if (!filteredChecklistEntries.value.length) {
    return 0;
  }

  return (currentPage.value - 1) * perPage.value + 1;
});

const showingEntryEnd = computed(() => {
  return Math.min(totalItems.value, currentPage.value * perPage.value);
});

const hasSelectedEntries = computed(() => selectedEntryIds.value.length > 0);
const areAllEntriesSelected = computed(() => {
  if (!paginatedChecklistEntries.value.length) {
    return false;
  }

  return paginatedChecklistEntries.value.every((entry) => selectedEntryIds.value.includes(entry.id));
});


function navigateChecklist(params = {}) {
  const query = {
    ...(selectedChecklist.value ? { template: selectedChecklist.value } : {}),
    ...(selectedDate.value ? { date: selectedDate.value } : {}),
    ...params,
  };

  router.get('/gmiic/checklist', query, {
    preserveState: false,
    preserveScroll: true,
  });
}

watch(selectedDate, () => {
  navigateChecklist({ page: 1 });
});

watch(downloadPeriod, () => {
  const validWeeks = downloadWeekOptions.value.length;
  if (validWeeks && (downloadWeek.value < 1 || downloadWeek.value > validWeeks)) {
    downloadWeek.value = 1;
  }
});

watch([downloadPeriod, downloadTemplateId], () => {
  previewRequestId.value += 1;
  previewLoading.value = false;
  previewChecked.value = false;
  previewResults.value = [];
});

function goToPage(page) {
  navigateChecklist({ page: Number(page || 1) });
}

function toggleEntrySelection(id, checked) {
  if (checked) {
    selectedEntryIds.value = Array.from(new Set([...selectedEntryIds.value, id]));
    return;
  }

  selectedEntryIds.value = selectedEntryIds.value.filter((entryId) => entryId !== id);
}

function toggleSelectAll(checked) {
  const visibleIds = paginatedChecklistEntries.value.map((entry) => entry.id);

  if (checked) {
    selectedEntryIds.value = Array.from(new Set([...selectedEntryIds.value, ...visibleIds]));
    return;
  }

  selectedEntryIds.value = selectedEntryIds.value.filter((entryId) => !visibleIds.includes(entryId));
}

async function toggleQrBypass() {
  if (!canManageQrBypass.value) {
    return;
  }

  try {
    await axios.post('/gmiic/checklist/qr-bypass', {
      enabled: !bypassQrScan.value,
    });
    window.location.reload();
  } catch (error) {
    window.alert(error?.response?.data?.message || 'Status QR bypass gagal diperbarui.');
  }
}

function openTemplateDownloadModal() {
  templateDownloadError.value = '';
  downloadPeriod.value = (selectedDate.value || toDateInputValue(new Date())).slice(0, 7);
  downloadWeek.value = 1;
  downloadTemplateId.value = availableChecklistOptions.value[0]?.id || '';
  previewChecked.value = false;
  previewResults.value = [];
  showTemplateModal.value = true;
}

function closeTemplateDownloadModal() {
  previewRequestId.value += 1;
  previewLoading.value = false;
  previewChecked.value = false;
  previewResults.value = [];
  showTemplateModal.value = false;
}

async function checkDownloadPreview() {
  if (!downloadPeriod.value || !downloadTemplateId.value) {
    return;
  }

  const requestId = ++previewRequestId.value;
  const requestedPeriod = downloadPeriod.value;
  const requestedTemplateId = downloadTemplateId.value;
  previewLoading.value = true;
  previewChecked.value = false;
  previewResults.value = [];
  templateDownloadError.value = '';

  try {
    const response = await axios.get('/gmiic/checklist/entries/preview', {
      params: {
        period: requestedPeriod,
        template: requestedTemplateId,
      },
    });

    if (requestId !== previewRequestId.value || !showTemplateModal.value) {
      return;
    }

    previewResults.value = response.data?.entries || [];
    previewChecked.value = true;
  } catch (error) {
    if (requestId !== previewRequestId.value || !showTemplateModal.value) {
      return;
    }

    let message = 'Gagal memeriksa data. Silakan coba lagi.';
    if (error?.response?.data?.message) {
      message = error.response.data.message;
    } else if (error?.response?.status) {
      message = `Gagal memeriksa data (HTTP ${error.response.status}). Silakan coba lagi.`;
    } else if (error?.message) {
      message = `Gagal memeriksa data: ${error.message}`;
    }
    templateDownloadError.value = message;
    previewChecked.value = false;
  } finally {
    if (requestId === previewRequestId.value) {
      previewLoading.value = false;
    }
  }
}

async function downloadRangePdf() {
  if (!downloadPeriod.value || !downloadWeek.value || !downloadTemplateId.value) {
    return;
  }

  rangeDownloading.value = true;
  templateDownloadError.value = '';

  try {
    const response = await axios.get('/gmiic/checklist/entries/download-range', {
      params: {
        period: downloadPeriod.value,
        week: downloadWeek.value,
        template: downloadTemplateId.value || undefined,
      },
      responseType: 'blob',
    });

    const blob = response.data;
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    const templateSuffix = downloadTemplateId.value ? `_${downloadTemplateId.value}` : '';
    link.download = `Checklist${templateSuffix}_${downloadPeriod.value}_minggu${downloadWeek.value}.pdf`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.URL.revokeObjectURL(url);
  } catch (error) {
    let message = 'Gagal mengunduh PDF. Silakan coba lagi.';
    if (error?.response?.data) {
      try {
        const text = await error.response.data.text();
        const parsed = JSON.parse(text);
        if (parsed?.message) {
          message = parsed.message;
        }
      } catch (e) {
        // abaikan, pakai pesan default
      }
    }
    templateDownloadError.value = message;
  } finally {
    rangeDownloading.value = false;
  }
}

async function handleCreateChecklist() {
  if (isCreatingChecklist.value) return;

  if (!selectedChecklist.value) {
    await swalConfirm({
      title: 'Pilih Checklist Dulu',
      text: 'Silahkan pilih checklist terlebih dahulu sebelum membuat checklist baru.',
      confirmButtonText: 'OK',
      showCancelButton: false,
    });
    return;
  }

  if (!canOpenCreatePage.value) {
    window.alert('Checklist yang dipilih tidak tersedia untuk akses Anda.');
    return;
  }

  isCreatingChecklist.value = true;
  router.get(createChecklistHref.value, {}, {
    preserveState: false,
    preserveScroll: true,
    onFinish: () => {
      isCreatingChecklist.value = false;
    },
  });
}

async function removeSelectedChecklists() {
  const totalSelected = selectedEntryIds.value.length;

  if (!totalSelected) {
    return;
  }

  const ok = await swalConfirm({
    title: 'Hapus Checklist?',
    text: `Hapus ${totalSelected} checklist terpilih?`,
    confirmButtonText: 'Hapus',
    confirmButtonColor: '#dc2626',
  });

  if (!ok) {
    return;
  }

  try {
    await axios.delete('/gmiic/checklist/entries', {
      data: {
        entry_ids: selectedEntryIds.value,
      },
    });

    selectedEntryIds.value = [];
    await router.get('/gmiic/checklist', {
      ...(selectedChecklist.value ? { template: selectedChecklist.value } : {}),
      ...(selectedDate.value ? { date: selectedDate.value } : {}),
      page: currentPage.value,
    }, {
      preserveState: false,
      preserveScroll: true,
    });
  } catch (error) {
    window.alert(error?.response?.data?.message || 'Checklist gagal dihapus.');
  }
}

function getChecklistStatusLabel(entry) {
  if (entry?.template_id === 'non_warehouse_sanitation' && Array.isArray(entry?.form?.submitted_days) && entry.form.submitted_days.length) {
    return 'Waiting HSE';
  }

  if (entry?.template_id === 'kotak_p3k' && Array.isArray(entry?.form?.submitted_months) && entry.form.submitted_months.length) {
    return 'Waiting HSE';
  }

  if (entry?.template_id === 'apar_smoke_detector_fire_alarm' && Array.isArray(entry?.form?.submitted_months) && entry.form.submitted_months.length) {
    return 'Waiting HSE';
  }

  if (entry?.template_id === 'personal_hygiene_karyawan' && entry?.form?.generated_at && !entry?.form?.approved) {
    return 'Generated';
  }

  if (entry?.form?.approved) {
    return 'Approved';
  }

  if (dailyApprovedTemplates.includes(entry?.template_id) && Array.isArray(entry?.form?.approved_days) && entry.form.approved_days.length) {
    return 'Approved';
  }

  if (entry?.template_id === 'warehouse_sanitation_1' && entry?.form?.verification?.prepared_date) {
    return 'Waiting Manager';
  }

  return 'Draft';
}

function isEntryApproved(entry) {
  if (entry?.form?.approved) {
    return true;
  }
  if (dailyApprovedTemplates.includes(entry?.template_id) && Array.isArray(entry?.form?.approved_days) && entry.form.approved_days.length) {
    return true;
  }
  return false;
}

function getChecklistStatusClass(entry) {
  if (entry?.template_id === 'non_warehouse_sanitation' && Array.isArray(entry?.form?.submitted_days) && entry.form.submitted_days.length) {
    return 'bg-sky-600 text-white';
  }

  if (entry?.template_id === 'kotak_p3k' && Array.isArray(entry?.form?.submitted_months) && entry.form.submitted_months.length) {
    return 'bg-sky-600 text-white';
  }

  if (entry?.template_id === 'apar_smoke_detector_fire_alarm' && Array.isArray(entry?.form?.submitted_months) && entry.form.submitted_months.length) {
    return 'bg-sky-600 text-white';
  }

  if (entry?.template_id === 'personal_hygiene_karyawan' && entry?.form?.generated_at && !entry?.form?.approved) {
    return 'bg-indigo-600 text-white';
  }

  if (entry?.form?.approved) {
    return 'bg-emerald-600 text-white';
  }

  if (dailyApprovedTemplates.includes(entry?.template_id) && Array.isArray(entry?.form?.approved_days) && entry.form.approved_days.length) {
    return 'bg-emerald-600 text-white';
  }

  if (entry?.template_id === 'warehouse_sanitation_1' && entry?.form?.verification?.prepared_date) {
    return 'bg-sky-600 text-white';
  }

  return 'bg-amber-600 text-white';
}

function previewStatusLabel(code) {
  const map = {
    approved: 'Approved',
    draft: 'Draft',
    waiting_hse: 'Waiting HSE',
    waiting_manager: 'Waiting Manager',
    generated: 'Generated',
  };
  return map[code] || 'Draft';
}

function previewStatusClass(code) {
  const map = {
    approved: 'bg-emerald-600 text-white',
    waiting_hse: 'bg-sky-600 text-white',
    waiting_manager: 'bg-sky-600 text-white',
    generated: 'bg-indigo-600 text-white',
  };
  return map[code] || 'bg-amber-600 text-white';
}

function toDateInputValue(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');

  return `${year}-${month}-${day}`;
}

function getChecklistEntryDateValue(entry) {
  const directValue = normalizeIsoDate(entry?.form?.date_value);
  if (directValue) {
    return directValue;
  }

  const displayValue = parseChecklistDisplayDate(entry?.form?.date);
  if (displayValue) {
    return displayValue;
  }

  const periodDate = normalizeIsoDate(entry?.form?.period + '-01');
  if (periodDate) {
    return periodDate;
  }

  return null;
}

function getChecklistEntryDateLabel(entry) {
  if (hasSelectedMonthlyChecklistDate(entry)) {
    return formatIsoDateDisplay(selectedDate.value);
  }

  const monthValue = normalizeMonthValue(entry?.form?.date_value);
  if (monthValue) {
    const [year, month] = monthValue.split('-').map(Number);
    return new Intl.DateTimeFormat('id-ID', {
      month: 'long',
      year: 'numeric',
    }).format(new Date(year, month - 1, 1));
  }

  const directDate = normalizeIsoDate(entry?.form?.date_value);
  if (directDate) {
    return formatIsoDateDisplay(directDate);
  }

  const displayDate = parseChecklistDisplayDate(entry?.form?.date);
  if (displayDate) {
    return formatIsoDateDisplay(displayDate);
  }

  const periodDate = normalizeIsoDate(entry?.form?.period + '-01');
  if (periodDate) {
    return formatIsoDateDisplay(periodDate);
  }

  return entry?.form?.date || entry?.form?.period || '-';
}

function hasSelectedMonthlyChecklistDate(entry) {
  if (!monthlyChecklistTemplates.includes(entry?.template_id)) {
    return false;
  }

  const monthKey = getMonthKeyFromDate(selectedDate.value);
  const selectedDateLabel = formatIsoDateDisplay(selectedDate.value);
  if (!monthKey || selectedDateLabel === '-') {
    return false;
  }

  const directValue = entry?.form?.monthly_check_dates?.[monthKey];
  if (String(directValue || '').trim() === selectedDateLabel) {
    return true;
  }

  const locationEntries = entry?.form?.location_entries || {};
  if (Object.values(locationEntries).some((state) => String(state?.monthly_check_dates?.[monthKey] || '').trim() === selectedDateLabel)) {
    return true;
  }

  const locationRecords = entry?.form?.location_records || {};
  return Object.values(locationRecords).some((state) => String(state?.monthly_check_dates?.[monthKey] || '').trim() === selectedDateLabel);
}

function getMonthKeyFromDate(value) {
  const normalized = normalizeIsoDate(value);
  if (!normalized) {
    return null;
  }

  const monthMap = {
    '01': 'jan',
    '02': 'feb',
    '03': 'mar',
    '04': 'apr',
    '05': 'mei',
    '06': 'jun',
    '07': 'jul',
    '08': 'agu',
    '09': 'sep',
    '10': 'okt',
    '11': 'nov',
    '12': 'des',
  };

  return monthMap[normalized.slice(5, 7)] || null;
}

function formatIsoDateDisplay(value) {
  const normalized = normalizeIsoDate(value);
  if (!normalized) {
    return '-';
  }

  const [year, month, day] = normalized.split('-').map(Number);
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(new Date(year, month - 1, day));
}

function normalizeIsoDate(value) {
  const normalized = String(value || '').trim();
  return /^\d{4}-\d{2}-\d{2}$/.test(normalized) ? normalized : null;
}

function normalizeMonthValue(value) {
  const normalized = String(value || '').trim();
  return /^\d{4}-\d{2}$/.test(normalized) ? normalized : null;
}

function parseChecklistDisplayDate(value) {
  const normalized = String(value || '').trim();
  if (!normalized) {
    return null;
  }

  const match = normalized.match(/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/);
  if (!match) {
    return null;
  }

  const [, dayRaw, monthRaw, yearRaw] = match;
  const monthMap = {
    januari: '01',
    februari: '02',
    maret: '03',
    april: '04',
    mei: '05',
    juni: '06',
    juli: '07',
    agustus: '08',
    september: '09',
    oktober: '10',
    november: '11',
    desember: '12',
  };

  const month = monthMap[String(monthRaw || '').toLowerCase()];
  if (!month) {
    return null;
  }

  const day = String(Number(dayRaw)).padStart(2, '0');
  return `${yearRaw}-${month}-${day}`;
}
</script>

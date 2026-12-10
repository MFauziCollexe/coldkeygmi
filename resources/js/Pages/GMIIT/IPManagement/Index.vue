<template>
  <AppLayout>
    <GmiitLoadingOverlay v-if="isLoading" />
    <div class="ipam-page min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 lg:px-8">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <Network class="h-6 w-6" aria-hidden="true" />
            </div>
            <div>
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">IT IP Address Management (IPAM)</h1>
              <p class="mt-1 text-xs text-slate-500 sm:text-sm">Manajemen ketersediaan dan pemakaian alamat IP jaringan</p>
            </div>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <div v-if="flashError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">{{ flashError }}</div>
        <div v-else-if="flashSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ flashSuccess }}</div>

        <section v-if="subnets.length" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
          <div class="flex flex-wrap gap-2">
            <button
              v-for="subnet in subnets"
              :key="subnet.id"
              type="button"
              class="rounded-xl px-4 py-3 text-sm font-bold transition"
              :class="activeSubnetId === subnet.id ? 'bg-[#203c4a] text-white shadow-sm' : 'border border-slate-200 text-slate-600 hover:bg-slate-100'"
              @click="activeSubnetId = subnet.id"
            >
              VLAN {{ subnet.vlanId }} · {{ subnet.name }}
              <span class="ml-2 rounded-md px-2 py-1 text-xs" :class="activeSubnetId === subnet.id ? 'bg-white/15 text-white' : 'bg-emerald-50 text-emerald-700'">{{ subnetMetrics(subnet).available }}/{{ subnet.records.length }} Kosong</span>
            </button>
          </div>
          <button type="button" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600" @click="exportCsv">
            <Download class="mr-2 inline-block h-4 w-4 align-middle" /> Export CSV
          </button>
        </section>

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
          <article v-for="metric in metrics" :key="metric.label" class="relative overflow-hidden rounded-2xl border bg-white p-5 shadow-sm" :class="metric.borderClass">
            <span v-if="metric.accent" class="absolute bottom-0 right-0 top-0 w-1.5" :class="metric.accent"></span>
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-xs font-bold uppercase tracking-wider" :class="metric.labelClass">{{ metric.label }}</p>
                <div class="mt-2 flex items-baseline gap-2">
                  <p class="text-4xl font-bold tabular-nums" :class="metric.valueClass">{{ metric.value }}</p>
                  <span v-if="metric.percentage" class="rounded-md px-2 py-1 text-xs font-bold tabular-nums" :class="metric.percentageClass">{{ metric.percentage }}</span>
                </div>
                <p class="mt-1 text-slate-500" :class="metric.descriptionClass || 'text-sm'">{{ metric.description }}</p>
              </div>
              <span class="mt-7 flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl" :class="metric.iconClass">
                <component :is="metric.icon" class="h-5 w-5" :stroke-width="2" />
              </span>
            </div>
          </article>
        </section>

        <section v-if="activeSubnet" class="space-y-5">
          <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:flex-row md:items-center md:justify-between">
            <label class="relative block min-w-0 flex-1 lg:max-w-md">
              <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
              <input v-model="search" type="search" placeholder="Cari angka IP (.10), Hostname, PIC, atau MAC Address..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm text-slate-800 outline-none placeholder:text-slate-400 focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100" />
            </label>
            <div class="flex flex-wrap items-center gap-2">
              <span class="mr-1 text-xs font-medium text-slate-500">Filter Status:</span>
              <button v-for="filter in statusFilters" :key="filter.value" type="button" class="rounded-lg px-3 py-2 text-xs font-bold transition" :class="statusFilter === filter.value ? 'bg-[#203c4a] text-white' : 'border border-slate-200 text-slate-600 hover:bg-slate-100'" @click="statusFilter = filter.value">
                {{ filter.label }}
              </button>
            </div>
          </div>

          <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-3.5">
              <div>
                <h2 class="flex items-center gap-2 text-sm font-bold sm:text-base"><Grid class="h-4 w-4 text-orange-500" /> Peta Blok IP · {{ activeSubnet.cidr }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">Klik slot IP untuk mengelola perangkat atau reservasi</p>
              </div>
              <div class="flex shrink-0 items-center gap-3">
                <div class="hidden flex-wrap items-center gap-3 text-xs font-medium sm:flex">
                  <span class="flex items-center gap-1.5"><i class="h-3.5 w-3.5 rounded bg-emerald-100 ring-1 ring-emerald-400"></i>Tersedia</span>
                  <span class="flex items-center gap-1.5"><i class="h-3.5 w-3.5 rounded bg-blue-600"></i>Terpakai</span>
                  <span class="flex items-center gap-1.5"><i class="h-3.5 w-3.5 rounded bg-amber-400"></i>Reservasi</span>
                </div>
                <button
                  type="button"
                  class="rounded-lg border border-slate-200 bg-white p-1.5 text-slate-500 transition hover:text-slate-800"
                  :title="gridCollapsed ? 'Tampilkan Peta Grid' : 'Sembunyikan Peta Grid'"
                  @click="gridCollapsed = !gridCollapsed"
                >
                  <ChevronUp v-if="!gridCollapsed" class="h-4 w-4" />
                  <ChevronDown v-else class="h-4 w-4" />
                </button>
              </div>
            </div>
            <div v-show="!gridCollapsed" class="grid grid-cols-8 gap-1.5 p-4 sm:grid-cols-12 md:grid-cols-16 lg:grid-cols-16">
              <button
                v-for="record in visibleRecords"
                :key="record.ip"
                type="button"
                class="group h-9 rounded-md border text-[11px] font-bold transition hover:z-10 hover:scale-[1.08] hover:shadow-md"
                :class="ipClasses(record.status)"
                :title="`${record.ip} - ${record.hostname || '-'} - ${record.pic || '-'}`"
                @click="openIpModal(record)"
              >
                {{ record.ip.split('.').pop() }}
              </button>
            </div>
          </section>

          <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <h2 class="flex items-center gap-2 font-bold text-slate-800"><Search class="h-4 w-4 text-orange-500" /> Tabel Detail Inventaris &amp; Alokasi IP</h2>
                <p class="mt-1 text-xs text-slate-500">Sinkron dengan filter di atas — gunakan opsi tampilan cepat untuk memperbesar baris.</p>
              </div>
              <label class="flex items-center gap-3 text-xs font-medium text-slate-500">
                Tampilan Tabel:
                <select v-model="statusFilter" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 outline-none focus:border-orange-400">
                  <option value="all">Ikuti Filter Status (Default)</option>
                  <option value="available">Tersedia Saja</option>
                  <option value="used">Terpakai Saja</option>
                  <option value="reserved">Direservasi Saja</option>
                </select>
              </label>
            </div>
            <div class="table-scrollbar max-h-[540px] overflow-auto">
              <table class="w-full min-w-[960px] border-separate border-spacing-0 text-left">
                <thead class="text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th class="sticky top-0 z-10 bg-slate-50 px-5 py-4">Alamat IP</th>
                    <th class="sticky top-0 z-10 bg-slate-50 px-5 py-4">Status</th>
                    <th class="sticky top-0 z-10 bg-slate-50 px-5 py-4">Hostname / Perangkat</th>
                    <th class="sticky top-0 z-10 bg-slate-50 px-5 py-4">Jenis Perangkat</th>
                    <th class="sticky top-0 z-10 bg-slate-50 px-5 py-4">PIC</th>
                    <th class="sticky top-0 z-10 bg-slate-50 px-5 py-4">MAC Address</th>
                    <th class="sticky top-0 z-10 bg-slate-50 px-5 py-4 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr v-for="record in tableRecords" :key="record.ip" class="align-top transition hover:bg-orange-50/30">
                    <td class="whitespace-nowrap px-5 py-4 font-mono text-sm font-bold text-slate-700">{{ record.ip }}</td>
                    <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold" :class="statusClasses(record.status)">{{ statusLabel(record.status) }}</span></td>
                    <td class="px-5 py-4"><p class="font-semibold text-slate-700">{{ record.hostname || '-' }}</p><p v-if="record.notes" class="mt-1 text-xs text-slate-400">{{ record.notes }}</p></td>
                    <td class="px-5 py-4 text-sm text-slate-600">{{ record.category?.name || '-' }}</td>
                    <td class="px-5 py-4 text-sm text-slate-600">{{ record.pic || '-' }}</td>
                    <td class="px-5 py-4 font-mono text-xs text-slate-500">{{ record.macAddress || '-' }}</td>
                    <td class="px-5 py-4 text-right">
                      <div class="inline-flex items-center gap-1.5">
                        <button type="button" class="rounded-lg border border-sky-200 bg-sky-50 p-2 text-sky-700 transition hover:bg-sky-100" :aria-label="`Edit alokasi ${record.ip}`" :title="`Edit ${record.ip}`" @click="openIpModal(record)">
                          <Pencil class="h-4 w-4" />
                        </button>
                        <button type="button" class="rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-40" :aria-label="`Hapus alokasi ${record.ip}`" :title="deleteTitle(record)" :disabled="!canDelete(record) || deletingIp" @click="deleteSlot(record)">
                          <Trash2 class="h-4 w-4" />
                        </button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="filteredRecords.length === 0"><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">Tidak ada alamat IP yang sesuai.</td></tr>
                </tbody>
              </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
              <span>Menampilkan {{ tableRecords.length }} dari {{ filteredRecords.length }} alamat IP.</span>
              <div v-if="tablePageCount > 1" class="flex items-center gap-2">
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="tablePage === 1" @click="tablePage--">Sebelumnya</button>
                <span>Halaman {{ tablePage }} / {{ tablePageCount }}</span>
                <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="tablePage === tablePageCount" @click="tablePage++">Berikutnya</button>
              </div>
            </div>
          </section>
        </section>
      </main>

      <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-sm" @click.self="closeModal">
        <section role="dialog" aria-modal="true" :aria-labelledby="'ipam-modal-title'" class="my-4 w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
          <header class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-3">
            <div class="flex items-center gap-3">
              <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 text-orange-600"><Pencil class="h-4 w-4" /></span>
              <div>
                <h2 id="ipam-modal-title" class="text-base font-bold text-slate-800">Kelola Alamat IP: {{ form.ip_address }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">Input manual detail perangkat &amp; status IP</p>
              </div>
            </div>
            <button type="button" class="text-slate-400 transition hover:text-slate-700" aria-label="Tutup" @click="closeModal"><X class="h-5 w-5" /></button>
          </header>
          <form class="space-y-3 px-5 py-4" @submit.prevent="submitRecord">
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="block">
                <span class="mb-1 block text-xs font-bold text-slate-600">Alamat IP</span>
                <input :value="form.ip_address" type="text" readonly class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 font-mono text-sm font-semibold text-slate-700" />
              </label>
              <label class="block">
                <span class="mb-1 block text-xs font-bold text-slate-600">Subnet / VLAN</span>
                <input :value="`VLAN ${activeSubnet?.vlanId} - ${activeSubnet?.name} (${activeSubnet?.cidr})`" type="text" readonly class="w-full truncate rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-sm text-slate-600" />
              </label>
            </div>

            <fieldset>
              <legend class="mb-2 block text-xs font-bold text-slate-600">Status IP <span class="text-rose-500">*</span></legend>
              <div class="grid grid-cols-3 gap-2">
                <label v-for="status in statusOptions" :key="status.value" class="cursor-pointer">
                  <input v-model="form.status" type="radio" :value="status.value" class="peer sr-only" />
                  <span class="flex min-h-[46px] flex-col items-center justify-center gap-0.5 rounded-xl border border-slate-200 bg-slate-50 px-2 py-1.5 text-[11px] font-semibold text-slate-700 transition"
                    :class="{
                      'peer-checked:border-emerald-400 peer-checked:bg-emerald-50 peer-checked:text-emerald-700': status.value === 'available',
                      'peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700': status.value === 'used',
                      'peer-checked:border-amber-400 peer-checked:bg-amber-50 peer-checked:text-amber-700': status.value === 'reserved',
                    }">
                    <CheckCircle2 v-if="status.value === 'available'" class="h-4 w-4" />
                    <Monitor v-else-if="status.value === 'used'" class="h-4 w-4" />
                    <Lock v-else class="h-4 w-4" />
                    {{ status.label }}
                  </span>
                </label>
              </div>
            </fieldset>

            <div class="space-y-3 border-t border-slate-100 pt-3">
              <label class="block">
                <span class="mb-1 block text-xs font-bold text-slate-600">Pilih Aset Inventaris (Opsional)</span>
                <select v-model="form.asset_id" :disabled="form.status === 'available'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-400 disabled:bg-slate-100 disabled:text-slate-400" @change="applyAsset">
                  <option value="">Input Manual</option>
                  <option v-for="asset in matchingAssets" :key="asset.id" :value="String(asset.id)">{{ asset.code }} · {{ asset.name }}{{ asset.ipAddress ? ` · IP ${asset.ipAddress}` : ' · Belum ada IP' }}</option>
                </select>
                <span class="mt-1 block text-xs text-slate-500">Pilih aset untuk menyinkronkan IP. Input manual hanya disimpan di IPAM.</span>
              </label>
              <div class="grid gap-3 sm:grid-cols-2">
                <label class="block">
                  <span class="mb-1 block text-xs font-bold text-slate-600">Hostname / Nama Perangkat</span>
                  <input v-model="form.hostname" type="text" :disabled="form.status === 'available'" placeholder="Contoh: SRV-DB-01 / PC-FIN-01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none placeholder:text-slate-400 focus:border-orange-400 disabled:bg-slate-100 disabled:text-slate-400" />
                </label>
                <label class="block">
                  <span class="mb-1 block text-xs font-bold text-slate-600">Jenis Perangkat</span>
                  <select v-model="form.category_id" :disabled="form.status === 'available'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-400 disabled:bg-slate-100 disabled:text-slate-400">
                    <option value="">- Pilih Jenis Perangkat -</option>
                    <option v-for="category in categories" :key="category.id" :value="String(category.id)">{{ category.name }}</option>
                  </select>
                </label>
              </div>
              <div class="grid gap-3 sm:grid-cols-2">
                <label class="block">
                  <span class="mb-1 block text-xs font-bold text-slate-600">PIC / Pengguna</span>
                  <input v-model="form.pic" type="text" :disabled="form.status === 'available'" placeholder="Contoh: Budi (Finance)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none placeholder:text-slate-400 focus:border-orange-400 disabled:bg-slate-100 disabled:text-slate-400" />
                </label>
                <label class="block">
                  <span class="mb-1 block text-xs font-bold text-slate-600">MAC Address (Opsional)</span>
                  <input v-model="form.mac_address" type="text" :disabled="form.status === 'available'" placeholder="00:1B:44:11:3A:B7" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm outline-none placeholder:text-slate-400 focus:border-orange-400 disabled:bg-slate-100 disabled:text-slate-400" />
                </label>
              </div>
              <label class="block">
                <span class="mb-1 block text-xs font-bold text-slate-600">Catatan</span>
                <textarea v-model="form.notes" rows="2" :disabled="form.status === 'available'" placeholder="Lokasi perangkat, keterangan port switch, dll..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none placeholder:text-slate-400 focus:border-orange-400 disabled:bg-slate-100 disabled:text-slate-400"></textarea>
              </label>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3">
              <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-100" @click="setAvailable"><Check class="h-4 w-4" /> Kosongkan / Set Tersedia</button>
              <div class="ml-auto flex gap-2">
                <button type="button" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200" @click="closeModal">Batal</button>
                <button type="submit" :disabled="form.processing" class="rounded-lg bg-orange-500 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600 disabled:opacity-60">{{ form.processing ? 'Menyimpan...' : 'Simpan' }}</button>
              </div>
            </div>
          </form>
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Check, CheckCircle2, ChevronDown, ChevronUp, Download, Grid, Lock, Monitor, MonitorCheck, Network, Pencil, Search, Server, ShieldAlert, Trash2, X } from 'lucide-vue-next';
import { swalConfirm } from '@/Utils/swalConfirm';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';
import { useGmiitLoading } from '@/Composables/useGmiitLoading.js';
import GmiitLoadingOverlay from '@/Components/GmiitLoadingOverlay.vue';

const props = defineProps({
  subnets: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
  assets: { type: Array, default: () => [] },
});

const isLoading = useGmiitLoading();
const subnets = computed(() => props.subnets);
const categories = computed(() => props.categories);
const assets = computed(() => props.assets);
const activeSubnetId = ref(subnets.value[0]?.id ?? null);
const search = ref('');
const statusFilter = ref('all');
const debouncedSearch = useDebouncedValue(search);
const tablePage = ref(1);
const PAGE_SIZE = 50;
const modalOpen = ref(false);
const selectedRecord = ref(null);
const gridCollapsed = ref(false);
const deletingIp = ref(false);
const page = usePage();
const flashError = computed(() => page.props.flash?.error || '');
const flashSuccess = computed(() => page.props.flash?.success || '');

const activeSubnet = computed(() => subnets.value.find((subnet) => subnet.id === activeSubnetId.value) || null);
const statusFilters = [
  { value: 'all', label: 'Semua' },
  { value: 'available', label: 'Tersedia' },
  { value: 'used', label: 'Terpakai' },
  { value: 'reserved', label: 'Reservasi' },
];
const statusOptions = [
  { value: 'available', label: 'Tersedia' },
  { value: 'used', label: 'Terpakai' },
  { value: 'reserved', label: 'Reservasi' },
];

const form = useForm({
  vlan_id: '',
  ip_address: '',
  status: 'available',
  category_id: '',
  asset_id: '',
  hostname: '',
  pic: '',
  mac_address: '',
  notes: '',
});

const filteredRecords = computed(() => {
  if (!activeSubnet.value) return [];
  const keyword = debouncedSearch.value.trim().toLowerCase();
  return activeSubnet.value.records.filter((record) => {
    if (statusFilter.value !== 'all' && record.status !== statusFilter.value) return false;
    if (!keyword) return true;
    return [record.ip, record.hostname, record.category?.name, record.pic, record.macAddress, record.notes]
      .some((value) => String(value || '').toLowerCase().includes(keyword));
  });
});

const visibleRecords = computed(() => filteredRecords.value);
const tablePageCount = computed(() => Math.max(1, Math.ceil(filteredRecords.value.length / PAGE_SIZE)));
const tableRecords = computed(() => filteredRecords.value.slice(
  (tablePage.value - 1) * PAGE_SIZE,
  tablePage.value * PAGE_SIZE,
));
const matchingAssets = computed(() => {
  return assets.value.filter((asset) => asset.status !== 'retired');
});

const metrics = computed(() => {
  const records = activeSubnet.value?.records || [];
  const used = records.filter((record) => record.status === 'used').length;
  const reserved = records.filter((record) => record.status === 'reserved').length;
  const available = records.filter((record) => record.status === 'available').length;
  const pct = (value) => `${records.length ? ((value / records.length) * 100).toFixed(1) : '0.0'}%`;
  return [
    {
      label: 'Total Host IP (/24)',
      value: records.length,
      description: activeSubnet.value?.cidr || '-',
      descriptionClass: 'font-mono text-xs',
      valueClass: 'text-slate-900',
      labelClass: 'text-slate-500',
      borderClass: 'border-slate-200',
      iconClass: 'bg-slate-100 text-slate-600',
      icon: Server,
    },
    {
      label: 'IP Tersedia (Kosong)',
      value: available,
      percentage: pct(available),
      description: 'Siap dipakai perangkat baru',
      valueClass: 'text-emerald-600',
      labelClass: 'text-emerald-700',
      percentageClass: 'bg-emerald-50 text-emerald-700',
      borderClass: 'border-emerald-200',
      iconClass: 'bg-emerald-50 text-emerald-600',
      icon: CheckCircle2,
      accent: 'bg-emerald-500',
    },
    {
      label: 'IP Terpakai (Used)',
      value: used,
      percentage: pct(used),
      description: 'Utilisasi aktif jaringan',
      valueClass: 'text-blue-600',
      labelClass: 'text-blue-700',
      percentageClass: 'bg-blue-50 text-blue-700',
      borderClass: 'border-blue-200',
      iconClass: 'bg-blue-50 text-blue-600',
      icon: MonitorCheck,
      accent: 'bg-blue-600',
    },
    {
      label: 'Direservasi (VIP)',
      value: reserved,
      percentage: pct(reserved),
      description: 'Gateway / Khusus / Cadangan',
      valueClass: 'text-amber-600',
      labelClass: 'text-amber-700',
      percentageClass: 'bg-amber-50 text-amber-700',
      borderClass: 'border-amber-200',
      iconClass: 'bg-amber-50 text-amber-600',
      icon: ShieldAlert,
      accent: 'bg-amber-500',
    },
  ];
});

watch([activeSubnetId, debouncedSearch, statusFilter], () => {
  tablePage.value = 1;
});
watch(tablePageCount, (pageCount) => {
  if (tablePage.value > pageCount) tablePage.value = pageCount;
});

function subnetMetrics(subnet) {
  const records = subnet.records || [];
  return {
    available: records.filter((record) => record.status === 'available').length,
  };
}

function openIpModal(record) {
  selectedRecord.value = record;
  form.reset();
  form.clearErrors();
  form.vlan_id = activeSubnet.value.id;
  form.ip_address = record.ip;
  form.status = record.status === 'available' ? 'used' : record.status;
  form.category_id = record.category?.id ? String(record.category.id) : '';
  form.asset_id = record.assetId ? String(record.assetId) : '';
  form.hostname = record.hostname || '';
  form.pic = record.pic || '';
  form.mac_address = record.macAddress || '';
  form.notes = record.notes || '';
  modalOpen.value = true;
}

function closeModal() {
  modalOpen.value = false;
  selectedRecord.value = null;
  form.reset();
  form.clearErrors();
}

function canDelete(record) {
  return Boolean(record.id || record.assetId) && record.ip !== activeSubnet.value?.gateway;
}

function deleteTitle(record) {
  if (record.ip === activeSubnet.value?.gateway) return 'Gateway VLAN tidak dapat dihapus';
  return canDelete(record) ? `Hapus alokasi ${record.ip}` : 'Belum ada alokasi yang dapat dihapus';
}

async function deleteSlot(record) {
  if (!canDelete(record) || deletingIp.value) return;
  const confirmed = await swalConfirm({
    title: 'Hapus alokasi IP?',
    text: `IP ${record.ip} akan dikosongkan${record.assetId ? ' dari aset Inventaris IT' : ''}.`,
    confirmButtonText: 'Hapus',
    confirmButtonColor: '#dc2626',
  });
  if (!confirmed) return;
  deletingIp.value = true;
  router.delete('/gmiit/ip-management/slots', {
    data: {
      vlan_id: activeSubnet.value.id,
      ip_address: record.ip,
    },
    preserveScroll: true,
    onFinish: () => { deletingIp.value = false; },
  });
}

function applyAsset() {
  const asset = assets.value.find((item) => String(item.id) === String(form.asset_id));
  if (!asset) return;
  form.hostname = asset.name;
  form.category_id = asset.categoryId ? String(asset.categoryId) : '';
  form.pic = asset.pic || '';
  form.status = 'used';
}

function setAvailable() {
  form.status = 'available';
  form.category_id = '';
  form.asset_id = '';
  form.hostname = '';
  form.pic = '';
  form.mac_address = '';
  form.notes = '';
}

function submitRecord() {
  if (form.status === 'available') {
    form.category_id = '';
    form.asset_id = '';
    form.hostname = '';
    form.pic = '';
    form.mac_address = '';
    form.notes = '';
  }
  form.post('/gmiit/ip-management/records', {
    preserveScroll: true,
    onSuccess: closeModal,
  });
}

function ipClasses(status) {
  if (status === 'used') return 'border-blue-700 bg-blue-600 text-white';
  if (status === 'reserved') return 'border-amber-500 bg-amber-400 text-amber-950';
  return 'border-emerald-400 bg-emerald-100 text-emerald-700';
}

function statusClasses(status) {
  if (status === 'used') return 'bg-blue-50 text-blue-700';
  if (status === 'reserved') return 'bg-amber-50 text-amber-700';
  return 'bg-emerald-50 text-emerald-700';
}

function statusLabel(status) {
  if (status === 'used') return 'Terpakai';
  if (status === 'reserved') return 'Reservasi';
  return 'Tersedia';
}

function exportCsv() {
  if (!activeSubnet.value) return;
  const header = ['IP Address', 'Status', 'Hostname', 'Jenis Perangkat', 'PIC', 'MAC Address', 'Catatan'];
  const rows = activeSubnet.value.records.map((record) => [
    record.ip,
    statusLabel(record.status),
    record.hostname || '',
    record.category?.name || '',
    record.pic || '',
    record.macAddress || '',
    record.notes || '',
  ]);
  const csv = [header, ...rows].map((row) => row.map((value) => `"${String(value).replaceAll('"', '""')}"`).join(',')).join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement('a');
  anchor.href = url;
  anchor.download = `ipam-vlan-${activeSubnet.value.vlanId}.csv`;
  anchor.click();
  URL.revokeObjectURL(url);
}
</script>

<style>
.ipam-page {
  zoom: 0.78;
}

.ipam-page button,
.ipam-page select {
  cursor: pointer;
}

.ipam-page select {
  color: #1e293b;
  color-scheme: light;
}

.ipam-page input:not([type='radio']),
.ipam-page textarea {
  color: #1e293b !important;
}

.ipam-page input:not([readonly]):not(:disabled),
.ipam-page textarea:not(:disabled) {
  background-color: #fff !important;
}

.ipam-page input:disabled,
.ipam-page select:disabled,
.ipam-page textarea:disabled {
  color: #64748b !important;
  background-color: #f1f5f9 !important;
  opacity: 1 !important;
}

.ipam-page input::placeholder,
.ipam-page textarea::placeholder {
  color: #94a3b8 !important;
  opacity: 1 !important;
}

.ipam-page select option {
  color: #1e293b;
  background-color: #fff;
}

@media (max-width: 767px) {
  .ipam-page {
    zoom: 1;
  }
}
</style>

<script setup>
import { computed, ref } from 'vue';
import Swal from 'sweetalert2';
import AppLayout from '@/Layouts/AppLayout.vue';
import CrossOdooReportSkeleton from '@/Components/CrossOdooReportSkeleton.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SearchableMultiSelect from '@/Components/SearchableMultiSelect.vue';
import { Building2, Check, ChevronDown, ChevronRight, ClipboardList, Package, X } from 'lucide-vue-next';
import { useCrossOdooReportNavigation } from '@/Composables/useCrossOdooReportNavigation.js';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  products: { type: Array, default: () => [] },
  selectedCustomerId: { type: [String, Number], default: null },
  selectedProductId: { type: [String, Number], default: null },
  selectedProductIds: { type: Array, default: () => [] },
  allProducts: { type: Boolean, default: true },
  filtersApplied: { type: Boolean, default: false },
  startDate: { type: String, default: '' },
  endDate: { type: String, default: '' },
  totalRows: { type: Number, default: 0 },
  dailySummaries: { type: Object, default: () => ({}) },
  dailyTransactionPallets: { type: Object, default: () => ({}) },
});

const { isLoading, visit } = useCrossOdooReportNavigation();

const localCustomerId = ref(props.selectedCustomerId);
const localProductIds = ref(props.allProducts
  ? [0]
  : (props.selectedProductIds.length ? props.selectedProductIds : [props.selectedProductId].filter(Boolean)));
const startDateInput = ref(props.startDate);
const endDateInput = ref(props.endDate);
const expandedDates = ref(new Set());
const maximumRangeDays = 31;

const maximumEndDate = computed(() => {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(startDateInput.value)) return '';

  const start = new Date(`${startDateInput.value}T00:00:00`);
  if (Number.isNaN(start.getTime())) return '';
  start.setDate(start.getDate() + maximumRangeDays - 1);

  return [
    start.getFullYear(),
    String(start.getMonth() + 1).padStart(2, '0'),
    String(start.getDate()).padStart(2, '0'),
  ].join('-');
});

const customerOptions = computed(() => props.customers.map((customer) => ({
  customer_id: customer.customer_id,
  label: customer.customer_name,
})));

const productOptions = computed(() => {
  const customerId = Number(localCustomerId.value ?? -1);
  const products = props.products
    .filter((product) => Number(product.customer_id) === customerId)
    .map((product) => ({
      product_id: product.product_id,
      default_code: product.default_code,
      product_name: product.product_name,
      pallet_qty: product.pallet_qty,
      label: `${product.default_code ? `${product.default_code} - ` : ''}${product.product_name} (Full pallet: ${product.pallet_qty ?? '-'})`,
    }));
  return [{ product_id: 0, label: 'All Item', product_name: 'All Item' }, ...products];
});

const productSearchPlaceholder = computed(() =>
  localProductIds.value.some((id) => Number(id) > 0) ? 'Cari lagi...' : 'Tambah item...'
);

const exportUrl = computed(() => {
  if (!props.filtersApplied) return '#';
  const params = new URLSearchParams();
  if (localCustomerId.value) params.set('customer_id', localCustomerId.value);
  localProductIds.value
    .filter((id) => Number(id) > 0)
    .forEach((id) => params.append('product_id[]', id));
  if (startDateInput.value) params.set('start_date', startDateInput.value);
  if (endDateInput.value) params.set('end_date', endDateInput.value);
  params.set('filters_applied', '1');
  return `/gmisl/cross-odoo/billing/export?${params.toString()}`;
});

const groupedRows = computed(() => {
  const groups = new Map();

  Object.entries(props.dailySummaries).forEach(([date, summary]) => {
    groups.set(date, {
      date,
      rows: [],
      opening: Number(summary.opening ?? 0),
      in: Number(summary.in ?? 0),
      out: Number(summary.out ?? 0),
      adjust: Number(summary.adjust ?? 0),
      closing: Number(summary.closing ?? 0),
    });
  });

  props.rows.forEach((row) => {
    if (!groups.has(row.Date)) {
      groups.set(row.Date, {
        date: row.Date,
        rows: [],
        opening: Number(props.dailySummaries[row.Date]?.opening ?? 0),
        in: Number(props.dailySummaries[row.Date]?.in ?? 0),
        out: Number(props.dailySummaries[row.Date]?.out ?? 0),
        adjust: Number(props.dailySummaries[row.Date]?.adjust ?? 0),
        closing: Number(props.dailySummaries[row.Date]?.closing ?? 0),
      });
    }

    const group = groups.get(row.Date);
    group.rows.push(row);
    if (!props.dailySummaries[row.Date]) {
      group.opening += Number(row['Saldo Awal'] || 0);
      group.in += Number(row.In || 0);
      group.out += Number(row.Out || 0);
      group.closing += Number(row['Saldo Akhir'] || 0);
    }
  });

  const orderedGroups = Array.from(groups.values()).sort((left, right) => {
    const leftDate = left.date || '0000-00-00';
    const rightDate = right.date || '0000-00-00';
    return leftDate.localeCompare(rightDate);
  });

  return orderedGroups.map((group) => {
    const openingQty = Number(group.opening ?? 0);
    const endQty = Number(group.closing ?? openingQty + Number(group.in || 0) - Number(group.out || 0) + Number(group.adjust || 0));
    const transactionPallets = props.dailyTransactionPallets[group.date] || {};
    const adjustQty = Number(group.adjust || 0);

    const result = {
      ...group,
      startQty: openingQty,
      startPallet: transactionPallets.start ?? null,
      inQty: Number(group.in || 0),
      inPallet: transactionPallets.in ?? null,
      outQty: Number(group.out || 0),
      outPallet: transactionPallets.out ?? null,
      adjustQty,
      adjustPallet: transactionPallets.adjust ?? null,
      endQty,
      endPallet: transactionPallets.end ?? null,
      storage: transactionPallets.storage ?? null,
      locationCount: new Set(group.rows.map((row) => row.Location)).size,
    };

    return result;
  });
});

const subtotal = computed(() => {
  if (groupedRows.value.length === 0) return null;

  const sum = (key) => groupedRows.value.reduce((total, group) => total + Number(group[key] || 0), 0);

  return {
    startQty: sum('startQty'),
    startPallet: sum('startPallet'),
    inQty: sum('inQty'),
    inPallet: sum('inPallet'),
    outQty: sum('outQty'),
    outPallet: sum('outPallet'),
    adjustQty: sum('adjustQty'),
    adjustPallet: sum('adjustPallet'),
    endQty: sum('endQty'),
    endPallet: sum('endPallet'),
    storage: sum('storage'),
  };
});

function onCustomerChange(value) {
  localCustomerId.value = value || null;
  localProductIds.value = [0];
}

function applyFilters() {
  if (!startDateInput.value || !endDateInput.value) {
    Swal.fire({
      icon: 'warning',
      title: 'Tanggal belum lengkap',
      text: 'Silakan pilih tanggal mulai dan tanggal akhir.',
    });
    return;
  }

  const start = new Date(`${startDateInput.value}T00:00:00`);
  const end = new Date(`${endDateInput.value}T00:00:00`);
  const rangeDays = Math.floor((end - start) / 86400000) + 1;
  if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || rangeDays < 1) {
    Swal.fire({
      icon: 'warning',
      title: 'Rentang tanggal tidak valid',
      text: 'Tanggal akhir harus sama atau setelah tanggal mulai.',
    });
    return;
  }

  if (rangeDays > maximumRangeDays) {
    Swal.fire({
      icon: 'warning',
      title: 'Rentang tanggal terlalu panjang',
      text: 'Data Billing maksimal dapat diambil selama 1 bulan atau 31 hari.',
    });
    return;
  }

  visit('/gmisl/cross-odoo/billing', {
    customer_id: localCustomerId.value || undefined,
    product_id: localProductIds.value.filter((id) => Number(id) > 0),
    start_date: startDateInput.value || undefined,
    end_date: endDateInput.value || undefined,
    filters_applied: 1,
  }, {
    preserveState: true,
    preserveScroll: true,
  });
}

function formatNumber(value) {
  return Number(value || 0).toLocaleString('id-ID', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  });
}

function formatOptionalNumber(value) {
  return Number(value || 0) === 0 ? '-' : formatNumber(value);
}

function formatPallet(value) {
  const numeric = Number(value ?? 0);
  if (value === null || value === undefined || !Number.isFinite(numeric) || numeric <= 0) {
    return '-';
  }

  return formatNumber(numeric);
}

function formatDetailDateTimes(row = {}) {
  const times = Array.isArray(row.Times) ? row.Times : [];
  const formatted = times.map((value) => {
    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
    return match
      ? { date: `${match[3]}/${match[2]}/${match[1].slice(-2)}`, time: `${match[4]}:${match[5]}` }
      : { date: String(value), time: '-' };
  });

  return formatted.length ? formatted : [{ date: row.Date || '-', time: '00:00' }];
}

function formatExpired(value) {
  if (!value) return '-';
  return String(value).match(/^\d{4}-\d{2}-\d{2}/)?.[0] || String(value);
}

function toggleDate(date) {
  const next = new Set(expandedDates.value);
  if (next.has(date)) next.delete(date);
  else next.add(date);
  expandedDates.value = next;
}

function rowTone(row = {}) {
  if (String(row.Transaksi || '').toUpperCase().includes('ADJUSTMENT')) {
    return 'bg-blue-50 hover:bg-blue-100';
  }

  const inQuantity = Number(row.In || 0);
  const outQuantity = Number(row.Out || 0);
  if (inQuantity !== 0 && outQuantity !== 0) return 'bg-amber-50 hover:bg-amber-100';
  if (inQuantity !== 0) return 'bg-emerald-50 hover:bg-emerald-100';
  if (outQuantity !== 0) return 'bg-rose-50 hover:bg-rose-100';
  return 'bg-white hover:bg-blue-50';
}
</script>

<template>
  <AppLayout>
    <div class="cross-odoo-report min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto flex max-w-[1900px] flex-wrap items-center justify-between gap-4 px-4 py-4 lg:px-6">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <ClipboardList class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Cross Odoo - Billing</h1>
              <p class="mt-1 text-sm text-slate-500">Daily stock movement ledger per location.</p>
            </div>
          </div>
          <div class="flex items-center gap-4">
            <div class="text-sm text-slate-500">
              Total: <span class="font-semibold text-slate-800">{{ isLoading ? 'Memuat...' : totalRows }}</span> data
            </div>
            <a
              :href="exportUrl"
              data-inertia-ignore
              :aria-disabled="isLoading || !filtersApplied"
              :class="['inline-flex items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600', (isLoading || !filtersApplied) && 'pointer-events-none opacity-50']"
            >
              Export
            </a>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <section class="grid grid-cols-1 items-end gap-3 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-sm md:grid-cols-12">
          <div class="relative min-w-0 md:col-span-4">
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="billing_customer">Customer</label>
            <SearchableSelect
              id="billing_customer"
              v-model="localCustomerId"
              variant="light"
              class="min-w-0 w-full"
              :options="customerOptions"
              option-value="customer_id"
              option-label="label"
              :option-search-fields="['customer_id']"
              placeholder="Ketik nama atau kode customer..."
              empty-label="Pilih customer"
              input-class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 pl-9 pr-16 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="border-slate-300"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
              selected-option-class="bg-orange-50/60"
              :keep-rounded="true"
              :show-empty-option="false"
              :disabled="isLoading"
              @update:modelValue="onCustomerChange"
            >
              <template #prefix>
                <Building2 class="pointer-events-none absolute left-3 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              </template>
              <template #actions="{ open, openAll, toggleOpen, clearAndOpen }">
                <div class="absolute right-2 top-1/2 z-10 flex -translate-y-1/2 items-center gap-0.5">
                  <button
                    v-if="localCustomerId !== null && localCustomerId !== undefined && localCustomerId !== ''"
                    type="button"
                    class="rounded p-1 text-slate-400 transition hover:text-slate-700"
                    aria-label="Hapus pilihan customer"
                    :disabled="isLoading"
                    @click.stop="clearAndOpen"
                  >
                    <X class="h-3.5 w-3.5" aria-hidden="true" />
                  </button>
                  <button
                    type="button"
                    class="rounded p-1 text-slate-400 transition hover:text-slate-700"
                    :aria-expanded="open"
                    aria-label="Tampilkan daftar customer"
                    :disabled="isLoading"
                    @click.stop="open ? toggleOpen() : openAll()"
                  >
                    <ChevronDown :class="['h-3.5 w-3.5 transition-transform', open && 'rotate-180']" aria-hidden="true" />
                  </button>
                </div>
              </template>
              <template #option="{ option, selected }">
                <div class="flex min-w-0 items-center justify-between gap-3">
                  <div class="min-w-0">
                    <div class="truncate font-semibold text-slate-800">{{ option.label }}</div>
                    <div class="mt-0.5 text-[11px] font-mono text-slate-500">ID {{ option.customer_id }}</div>
                  </div>
                  <Check v-if="selected" class="h-3.5 w-3.5 shrink-0 text-orange-500" aria-hidden="true" />
                </div>
              </template>
            </SearchableSelect>
          </div>
          <div class="min-w-0 md:col-span-8">
            <div class="mb-1 flex items-center justify-between gap-2">
              <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="billing_product">
                Product <span class="text-[10px] font-normal normal-case text-slate-400">(Multi-Item)</span>
              </label>
              <button
                type="button"
                class="text-[10px] font-semibold text-orange-600 transition hover:underline disabled:opacity-50"
                :disabled="isLoading"
                @click="localProductIds = [0]"
              >
                All Item
              </button>
            </div>
            <SearchableMultiSelect
              id="billing_product"
              v-model="localProductIds"
              variant="light"
              class="cross-odoo-product-select cross-odoo-product-select--compact min-w-0 w-full"
              :options="productOptions"
              option-value="product_id"
              option-label="label"
              :placeholder="productSearchPlaceholder"
              container-class="min-h-[38px] w-full cursor-text rounded-lg border-slate-300 bg-slate-50/70 pl-8 pr-2 py-1 hover:bg-white"
              active-class="border-orange-500 bg-white ring-2 ring-orange-500/25"
              input-class="py-0.5 text-xs font-medium placeholder:text-slate-400"
              menu-class="z-40 mt-1.5 max-h-64 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 hover:bg-slate-50"
              selected-option-class="bg-orange-50/50"
              :show-clear-all="false"
              :show-placeholder-with-selection="true"
              :allow-input-shrink="true"
              :single-row-when-one-selected="true"
              :disabled="isLoading"
            >
              <template #prefix>
                <Package class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              </template>
              <template #selected="{ option, removeOption }">
                <span
                  :class="[
                    'inline-flex max-w-[70%] items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold',
                    Number(option.product_id) === 0
                      ? 'border-slate-300/80 bg-slate-200/80 text-slate-700'
                      : 'border-orange-200 bg-orange-50 font-mono text-slate-800',
                  ]"
                >
                  <span class="truncate">{{ Number(option.product_id) === 0 ? 'All Item' : (option.default_code || option.product_name) }}</span>
                  <button
                    v-if="Number(option.product_id) !== 0"
                    type="button"
                    class="flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded text-orange-600 transition hover:bg-orange-200/80"
                    :aria-label="`Hapus ${option.product_name}`"
                    @click.stop="removeOption(option)"
                  >
                    <X class="h-2.5 w-2.5" aria-hidden="true" />
                  </button>
                </span>
              </template>
              <template #option="{ option, selected, allItems: isAllItems }">
                <div class="flex min-w-0 items-center justify-between gap-3 px-0.5 py-0.5">
                  <div class="flex min-w-0 items-center gap-2.5">
                    <span
                      :class="[
                        'flex h-4 w-4 shrink-0 items-center justify-center rounded border transition',
                        selected ? 'border-orange-500 bg-orange-500 text-white' : 'border-slate-300 bg-white',
                      ]"
                    >
                      <Check v-if="selected" class="h-3 w-3" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                      <div class="whitespace-normal break-words text-xs font-semibold text-slate-800">
                        {{ isAllItems ? 'All Item (Semua Produk)' : option.product_name }}
                      </div>
                      <div v-if="!isAllItems && option.default_code" class="whitespace-normal break-words text-[11px] font-mono text-slate-500">
                        {{ option.default_code }}
                      </div>
                      <div v-if="!isAllItems" class="text-[10px] text-slate-400">
                        Full pallet: {{ option.pallet_qty ?? '-' }}
                      </div>
                    </div>
                  </div>
                  <span v-if="isAllItems" class="shrink-0 text-[10px] font-mono text-slate-400">
                    {{ Math.max(0, productOptions.length - 1) }} item
                  </span>
                </div>
              </template>
              <template #toggle="{ open, toggleOpen }">
                <button
                  type="button"
                  class="shrink-0 px-1 text-slate-400 transition hover:text-slate-700"
                  :aria-expanded="open"
                  aria-label="Tampilkan pilihan product"
                  :disabled="isLoading"
                  @click.stop="toggleOpen"
                >
                  <ChevronDown :class="['h-3.5 w-3.5 transition-transform', open && 'rotate-180']" aria-hidden="true" />
                </button>
              </template>
            </SearchableMultiSelect>
          </div>
          <div class="min-w-0 md:col-span-4 md:col-start-1 md:row-start-2">
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="billing_start_date">Periode</label>
            <div class="flex h-[38px] items-center gap-2">
              <input id="billing_start_date" v-model="startDateInput" type="date" :disabled="isLoading" class="h-[38px] min-w-0 flex-1 rounded-lg border border-slate-300 bg-slate-50/70 px-2 text-xs text-slate-800 shadow-sm transition focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25" />
              <span class="shrink-0 text-xs text-slate-500">s/d</span>
              <input id="billing_end_date" v-model="endDateInput" :max="maximumEndDate" type="date" :disabled="isLoading" class="h-[38px] min-w-0 flex-1 rounded-lg border border-slate-300 bg-slate-50/70 px-2 text-xs text-slate-800 shadow-sm transition focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25" />
            </div>
          </div>
          <div class="flex md:col-span-4 md:col-start-5 md:row-start-2">
            <button
              type="button"
              class="inline-flex h-[38px] w-full items-center justify-center rounded-lg bg-orange-500 px-4 text-xs font-semibold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="isLoading"
              :aria-busy="isLoading"
              @click="applyFilters()"
            >
              {{ isLoading ? 'Memuat...' : 'Apply filter' }}
            </button>
          </div>
        </section>

      <div class="table-scrollbar max-h-[540px] overflow-auto rounded-xl border border-slate-300 bg-white shadow-md">
        <table class="cross-odoo-report-table w-full border-collapse text-xs text-slate-900">
          <thead>
            <tr class="bg-emerald-100 text-slate-800">
              <th class="sticky top-0 z-10 w-12 px-2 py-1.5 text-center" aria-label="Rincian">
                <span aria-hidden="true">☷</span>
              </th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-left">Date</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Start Qty</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Start Pallet</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Inbound Qty</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Inbound_Pallet</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Outbound_Qty</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Outbound_Pallet</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Adjust_Qty</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Adjust_Pallet</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">End Qty</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">End Pallet</th>
              <th class="sticky top-0 z-10 whitespace-nowrap px-2 py-1.5 text-right">Storage</th>
            </tr>
          </thead>
          <CrossOdooReportSkeleton v-if="isLoading" :columns="13" />
          <tbody v-else>
            <tr v-if="!rows.length"><td colspan="13" class="border border-slate-300 px-2 py-6 text-center text-slate-400">{{ filtersApplied ? 'Tidak ada data untuk filter yang dipilih.' : 'Pilih filter lalu klik Apply filter untuk memuat data.' }}</td></tr>
            <template v-for="group in groupedRows" :key="group.date">
              <tr
                class="cursor-pointer bg-sky-50 text-slate-900 hover:bg-sky-100"
                :aria-expanded="expandedDates.has(group.date)"
                @click="toggleDate(group.date)"
              >
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-center">
                  <button
                    type="button"
                    :aria-label="`${expandedDates.has(group.date) ? 'Tutup' : 'Buka'} rincian tanggal ${group.date}`"
                    :aria-expanded="expandedDates.has(group.date)"
                    :class="[
                      'inline-flex h-7 w-7 items-center justify-center rounded-md text-base font-bold transition',
                      expandedDates.has(group.date)
                        ? 'bg-orange-500 text-white hover:bg-orange-600'
                        : 'border border-slate-300 bg-slate-100 text-slate-600 hover:border-[#233d4c] hover:bg-[#233d4c] hover:text-white',
                    ]"
                    @click.stop="toggleDate(group.date)"
                  >
                    <ChevronRight v-if="!expandedDates.has(group.date)" class="h-3.5 w-3.5" aria-hidden="true" />
                    <ChevronDown v-else class="h-3.5 w-3.5" aria-hidden="true" />
                  </button>
                </td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 font-mono text-xs font-semibold text-slate-600">
                  {{ group.date }}
                </td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatNumber(group.startQty || group.opening || 0) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatPallet(group.startPallet) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatNumber(group.inQty || group.in || 0) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatPallet(group.inPallet) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatNumber(group.outQty || group.out || 0) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatPallet(group.outPallet) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatOptionalNumber(group.adjustQty) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatOptionalNumber(group.adjustPallet) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatNumber(group.endQty || group.closing || 0) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatPallet(group.endPallet) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-semibold">{{ formatPallet(group.storage) }}</td>
              </tr>
              <template v-if="expandedDates.has(group.date)">
                <tr class="bg-slate-100">
                  <td colspan="13" class="border border-slate-300 p-3">
                    <div class="overflow-hidden rounded-xl border border-slate-300 bg-white shadow-sm">
                      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-300 bg-slate-100 px-3 py-2">
                        <div class="flex flex-wrap items-center gap-2">
                          <span class="inline-flex items-center gap-1 rounded-md bg-orange-500 px-2 py-1 text-[11px] font-bold uppercase text-white">
                            ↳ Sub-tabel detail
                          </span>
                          <span class="text-xs font-semibold text-slate-700">
                            Rincian transaksi untuk tanggal <span class="underline decoration-dotted">{{ group.date }}</span>
                          </span>
                        </div>
                        <span class="text-xs font-semibold text-slate-500">{{ group.rows.length }} Baris Rincian</span>
                      </div>
                      <div class="table-scrollbar overflow-auto">
                        <table class="my-2.5 ml-6 mr-4 w-[calc(100%-2.5rem)] min-w-[1200px] overflow-hidden rounded-lg border border-slate-300 border-l-4 border-l-[#FD802E] bg-white shadow-sm sm:ml-10">
                          <thead>
                            <tr>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Tanggal</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Jam</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Owner</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Transaksi</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Destination</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Nama barang</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Doc</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Expired</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">Location</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-left">To</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-right">Saldo</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-right">IN</th>
                              <th class="whitespace-nowrap px-2 py-1.5 text-right">OUT</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr v-for="(row, index) in group.rows" :key="`${group.date}-${row.Location}-${index}`" :class="rowTone(row)">
                              <td class="whitespace-nowrap px-2 py-1.5">
                                <div v-for="timestamp in formatDetailDateTimes(row)" :key="timestamp.date + timestamp.time">{{ timestamp.date }}</div>
                              </td>
                              <td class="whitespace-nowrap px-2 py-1.5">
                                <div v-for="timestamp in formatDetailDateTimes(row)" :key="timestamp.date + timestamp.time">{{ timestamp.time }}</div>
                              </td>
                              <td class="px-2 py-1.5">{{ row.Owner || '-' }}</td>
                              <td class="px-2 py-1.5">{{ row.Transaksi || '-' }}</td>
                              <td class="px-2 py-1.5">{{ row['Destination package'] || '-' }}</td>
                              <td class="px-2 py-1.5">{{ row['Nama barang'] || '-' }}</td>
                              <td class="px-2 py-1.5">{{ row['Source Document'] || '-' }}</td>
                              <td class="whitespace-nowrap px-2 py-1.5">{{ formatExpired(row.Expired) }}</td>
                              <td class="px-2 py-1.5">{{ row.Location || '-' }}</td>
                              <td class="px-2 py-1.5">{{ row.To || '-' }}</td>
                              <td class="whitespace-nowrap px-2 py-1.5 text-right">{{ formatNumber(row['Saldo Awal']) }}</td>
                              <td class="whitespace-nowrap px-2 py-1.5 text-right">{{ formatNumber(row.In) }}</td>
                              <td class="whitespace-nowrap px-2 py-1.5 text-right">{{ formatNumber(row.Out) }}</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  </td>
                </tr>
              </template>
            </template>
          </tbody>
          <tfoot v-if="!isLoading">
            <tr class="bg-slate-200 text-slate-900">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-center font-bold text-amber-700">Σ</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 font-bold uppercase tracking-wide">TOTAL</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatNumber(subtotal?.startQty ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatPallet(subtotal?.startPallet ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatNumber(subtotal?.inQty ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatPallet(subtotal?.inPallet ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatNumber(subtotal?.outQty ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatPallet(subtotal?.outPallet ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatOptionalNumber(subtotal?.adjustQty ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatOptionalNumber(subtotal?.adjustPallet ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatNumber(subtotal?.endQty ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatPallet(subtotal?.endPallet ?? 0) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold">{{ formatPallet(subtotal?.storage ?? 0) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
      </main>
    </div>
  </AppLayout>
</template>

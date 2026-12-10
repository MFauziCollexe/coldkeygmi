<template>
  <AppLayout>
    <div class="p-4 md:p-6">
      <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-2xl font-bold">{{ pageTitle }}</h2>
          <p class="text-sm text-slate-400">
            Menampilkan stock on hand untuk customer
            <span class="font-semibold text-slate-200">{{ customerName }}</span>
            dan product
            <span class="font-semibold text-slate-200">{{ productName }}</span>.
          </p>
        </div>
        <div class="flex flex-col items-end gap-2">
          <div class="text-sm text-slate-400">
            Total: <span class="font-semibold text-slate-200">{{ isLoading ? 'Memuat...' : totalRows }}</span> data
          </div>
          <a
            :href="exportUrl"
            data-inertia-ignore
            :aria-disabled="!filtersApplied || isLoading"
            :class="['inline-flex items-center justify-center rounded bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-700', (!filtersApplied || isLoading) && 'pointer-events-none opacity-50']"
          >
            Export
          </a>
        </div>
      </div>

      <div class="mb-4 rounded border border-slate-300 bg-slate-50 p-4">
        <div class="grid gap-3">
          <div class="flex items-center gap-3">
            <label class="w-28 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-600" for="customer_id">Customer :</label>
            <SearchableSelect
              id="customer_id"
              v-model="localCustomerId"
              variant="light"
              class="min-w-0 w-full sm:w-72"
              style="width: calc(70% - 208px)"
              :options="customerOptions"
              option-value="customer_id"
              option-label="label"
              placeholder="Ketik untuk mencari customer..."
              empty-label="Pilih customer"
              input-class="w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:ring-1 focus:ring-sky-500"
              button-class="border-l border-slate-300"
              :disabled="isLoading"
              @update:modelValue="onCustomerChange"
            />
          </div>

          <div class="flex items-center gap-3">
            <label class="w-28 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-600" for="product_id">Product :</label>
            <SearchableMultiSelect
              id="product_id"
              v-model="localProductIds"
              @update:modelValue="onProductChange"
              variant="light"
              class="min-w-0 flex-1"
              :options="availableProducts"
              option-value="product_id"
              option-label="label"
              placeholder="Ketik untuk mencari product..."
              :disabled="isLoading"
            />
            <button
              type="button"
              class="inline-flex items-center justify-center gap-2 rounded bg-slate-900 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="isLoading"
              :aria-busy="isLoading"
              @click="applyFilters"
            >
              <span>{{ isLoading ? 'Memuat...' : 'Apply filter' }}</span>
              <span
                v-if="isLoading"
                class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
                aria-hidden="true"
              ></span>
            </button>
          </div>
        </div>
      </div>

      <div ref="tableScrollRef" class="table-scrollbar max-h-[540px] overflow-auto rounded border border-slate-600 bg-white" @scroll="updateScroll">
        <table class="w-full border-collapse text-xs text-slate-900" style="table-layout: auto;">
          <thead ref="tableHeadRef">
            <tr class="bg-sky-100 text-slate-900">
              <th v-if="showDate" class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Date</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Owner</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Location</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Destination package</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Kode barang</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Nama barang</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Preference</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Source Document</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Expired</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">Stock On Hand</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">Qty Reserve</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">Stock On Hand Available</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY SOH (KG)</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">UOM</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Lot</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">Nopol</th>
            </tr>
          </thead>
          <CrossOdooReportSkeleton v-if="isLoading" :columns="showDate ? 16 : 15" />
          <tbody v-else>
            <tr v-if="!paginatedRows.length">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-6 text-center text-slate-400" :colspan="showDate ? 16 : 15">
                {{ filtersApplied ? 'Tidak ada data untuk filter yang dipilih.' : 'Pilih filter lalu klik Apply filter untuk memuat data.' }}
              </td>
            </tr>
            <tr v-if="topSpacerHeight > 0" aria-hidden="true">
              <td :colspan="showDate ? 16 : 15" :style="{ height: `${topSpacerHeight}px`, padding: 0, border: 0, lineHeight: 0 }"></td>
            </tr>
            <tr
              v-for="(row, index) in visibleRows"
              :key="virtualStartIndex + index"
              :style="{ height: `${ROW_HEIGHT}px` }"
              :class="((virtualStartIndex + index) % 2 === 0 ? 'bg-white' : 'bg-slate-50') + ' text-slate-900'"
              class="hover:bg-blue-50"
            >
              <td v-if="showDate" class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Date'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Owner'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Location'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Destination package'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Kode barang'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Nama barang'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Preference'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Source Document'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Expired'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row['SOH Available']) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row['Qty Reserve']) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row['On Hand Available']) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row['Qty SOH']) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['UOM'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Lot'] || '-' }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row['Nopol'] || '-' }}</td>
            </tr>
            <tr v-if="bottomSpacerHeight > 0" aria-hidden="true">
              <td :colspan="showDate ? 16 : 15" :style="{ height: `${bottomSpacerHeight}px`, padding: 0, border: 0, lineHeight: 0 }"></td>
            </tr>
          </tbody>
          <tfoot v-if="!isLoading">
            <tr class="bg-slate-200 text-slate-900">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-left font-bold" :colspan="showDate ? 9 : 8">TOTAL</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right font-bold text-slate-900">{{ formatNumber(totalSoh) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalReserve) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalOnHandAvailable) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalQtySoh) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5" colspan="3"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import CrossOdooReportSkeleton from '@/Components/CrossOdooReportSkeleton.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SearchableMultiSelect from '@/Components/SearchableMultiSelect.vue';
import { useCrossOdooReportNavigation } from '@/Composables/useCrossOdooReportNavigation.js';

const props = defineProps({
  pageTitle:            { type: String,   default: 'Cross Odoo - SOH' },
  basePath:             { type: String,   default: '/gmisl/cross-odoo/soh' },
  showDate:             { type: Boolean,  default: false },
  rows:                { type: Array,    default: () => [] },
  filtersApplied:      { type: Boolean,  default: false },
  customers:           { type: Array,    default: () => [] },
  products:            { type: Array,    default: () => [] },
  selectedCustomerId:  { type: [String, Number], default: null },
  selectedProductId:   { type: [String, Number], default: null },
  selectedProductIds:  { type: Array, default: () => [] },
  customerName:        { type: String,   default: 'Customer' },
  productName:         { type: String,   default: 'Product' },
  totalRows:           { type: Number,   default: 0 },
  totalSoh:            { type: Number,   default: 0 },
  totalQtySoh:         { type: Number,   default: 0 },
  totalReserve:         { type: Number,   default: 0 },
  totalOnHandAvailable:  { type: Number,   default: 0 },
});

const { isLoading, visit } = useCrossOdooReportNavigation();

const ROW_HEIGHT = 28;
const OVERSCAN_ROWS = 8;
const tableScrollRef = ref(null);
const tableHeadRef = ref(null);
const scrollTop = ref(0);
const containerHeight = ref(540);
const headerHeight = ref(0);

const paginatedRows = computed(() => props.rows || []);
const visibleWindowSize = computed(() =>
  Math.ceil(containerHeight.value / ROW_HEIGHT) + OVERSCAN_ROWS * 2,
);
const virtualStartIndex = computed(() => {
  const rowsAfterViewport = Math.max(0, paginatedRows.value.length - visibleWindowSize.value);
  const scrollOffset = Math.max(0, scrollTop.value - headerHeight.value);
  const requestedStart = Math.max(0, Math.floor(scrollOffset / ROW_HEIGHT) - OVERSCAN_ROWS);
  return Math.min(requestedStart, rowsAfterViewport);
});
const visibleRows = computed(() =>
  paginatedRows.value.slice(virtualStartIndex.value, virtualStartIndex.value + visibleWindowSize.value),
);
const topSpacerHeight = computed(() => virtualStartIndex.value * ROW_HEIGHT);
const bottomSpacerHeight = computed(() =>
  Math.max(0, paginatedRows.value.length - virtualStartIndex.value - visibleRows.value.length) * ROW_HEIGHT,
);

function updateScroll() {
  scrollTop.value = tableScrollRef.value?.scrollTop ?? 0;
  containerHeight.value = tableScrollRef.value?.clientHeight ?? 540;
  headerHeight.value = tableHeadRef.value?.offsetHeight ?? 0;
}

onMounted(updateScroll);
watch(() => props.rows, () => {
  if (tableScrollRef.value) tableScrollRef.value.scrollTop = 0;
  scrollTop.value = 0;
});

const customerOptions = computed(() =>
  (props.customers || []).map(c => ({ customer_id: c.customer_id, label: c.customer_name }))
);

const availableProducts = computed(() => {
  const cid = Number(localCustomerId.value ?? -1);
  const products = (props.products || [])
    .filter(p => Number(p.customer_id) === cid)
    .map(p => ({ product_id: p.product_id, label: (p.default_code ? p.default_code + ' - ' : '') + p.product_name }));
  return [{ product_id: 0, label: 'All Item' }, ...products];
});

const localCustomerId = ref(props.selectedCustomerId);
const localProductIds = ref(props.selectedProductIds.length
  ? props.selectedProductIds
  : props.selectedProductId !== null && props.selectedProductId !== undefined ? [props.selectedProductId] : [0]);

const exportUrl = computed(() => {
  if (!props.filtersApplied) return '#';
  const params = new URLSearchParams();
  if (localCustomerId.value !== null && localCustomerId.value !== undefined && localCustomerId.value !== '') params.set('customer_id', localCustomerId.value);
  localProductIds.value
    .filter((id) => Number(id) > 0)
    .forEach((id) => params.append('product_id[]', id));
  params.set('filters_applied', '1');
  return `${props.basePath}/export?${params.toString()}`;
});

function formatNumber(v) {
  if (v === null || v === undefined || v === '') return '-';
  return Number(v).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

function buildParams(overrides = {}) {
  return {
    customer_id: localCustomerId.value ?? undefined,
    product_id:  localProductIds.value.filter((id) => Number(id) > 0),
    filters_applied: 1,
    ...overrides,
  };
}

function reload(params, only) {
  visit(props.basePath, params, {
    preserveState: true,
    preserveScroll: true,
    only,
  });
}

const ONLY_FILTER = ['rows', 'filtersApplied', 'selectedCustomerId', 'selectedProductId', 'selectedProductIds', 'customerName', 'productName', 'totalRows', 'totalSoh', 'totalQtySoh', 'totalReserve', 'totalOnHandAvailable'];

function onCustomerChange(value) {
  localCustomerId.value = value || null;
  localProductIds.value = [0];
}

function onProductChange(value) {
  if (value.some((id) => Number(id) === 0)) {
    localProductIds.value = [0];
    return;
  }

  localProductIds.value = value.length ? value : [0];
}

function applyFilters() {
  reload(buildParams(), ONLY_FILTER);
}
</script>
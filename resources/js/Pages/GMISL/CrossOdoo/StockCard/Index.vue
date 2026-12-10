<template>
  <AppLayout>
    <div class="p-4 md:p-6">
      <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-2xl font-bold">Cross Odoo - Stock Card</h2>
          <p class="text-sm text-slate-400">
            Menampilkan stock card Odoo untuk customer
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
              variant="light"
              class="min-w-0 flex-1"
              :options="availableProducts"
              option-value="product_id"
              option-label="label"
              placeholder="Ketik untuk mencari product..."
              :disabled="isLoading"
            />
          </div>

          <div class="flex gap-3">
            <div class="flex min-w-0 flex-1 items-center gap-3">
            <label class="w-28 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-600" for="period">Periode :</label>
            <input
              id="period"
              type="month"
              class="min-w-0 flex-1 rounded border border-slate-300 
              bg-white px-3 py-2 text-sm text-slate-900 shadow-sm 
              focus:border-sky-500 focus:outline-none focus:ring-1
              focus:ring-sky-500"
              v-model="periodInput"
              :disabled="isLoading"
            />
            </div>

            <div class="flex w-36 shrink-0 items-end">
            <button
              type="button"
              class="inline-flex w-full items-center justify-center gap-2 rounded bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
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
      </div>

      <div class="table-scrollbar max-h-[540px] overflow-auto rounded border border-slate-600 bg-white">
        <table class="w-full border-collapse text-xs text-slate-900" style="table-layout: auto;">
          <thead>
            <tr class="bg-sky-100 text-slate-900">
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">TANGGAL</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">OPERATION TYPE</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">TRANSAKSI</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">SOURCE DOCUMENTS</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NOPOL</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">KD BARANG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NM BARANG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY IN</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY OUT</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">SALDO</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY IN KG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY OUT KG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">SALDO KG</th>
            </tr>
          </thead>
          <CrossOdooReportSkeleton v-if="isLoading" :columns="13" />
          <tbody v-else>
            <tr v-if="!allItems" class="bg-sky-50 text-slate-900">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ formatDateShort(startDate) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">Saldo Awal</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ productName }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ productName }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(openingBalance) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">-</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(openingBalanceKg) }}</td>
            </tr>
            <tr v-if="!paginatedRows.length">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-6 text-center text-slate-400" colspan="13">
                {{ filtersApplied ? 'Tidak ada data untuk filter yang dipilih.' : 'Pilih filter lalu klik Apply filter untuk memuat data.' }}
              </td>
            </tr>
            <template v-for="(row, index) in paginatedRows" :key="index">
              <tr v-if="row.item_subtotal && allItems" class="bg-slate-200 text-slate-900">
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 font-bold" colspan="7">SUBTOTAL - {{ row.nm_barang }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_in) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_out) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.saldo) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_in_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_out_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.saldo_kg) }}</td>
              </tr>
              <tr
                v-else
                :class="(row.item_start ? 'bg-sky-50' : (index % 2 === 0 ? 'bg-white' : 'bg-slate-50')) + ' text-slate-900' + (row.location_details?.length ? ' cursor-pointer hover:bg-blue-50' : '')"
                :aria-expanded="row.location_details?.length ? expandedRows[index] === true : undefined"
                @click="toggleRow(index, row)"
              >
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ formatDateShort(row.transaction_date) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.operation_type || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.trans || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.source_document || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.nopol || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.kd_barang || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.nm_barang || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty_in) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty_out) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.saldo) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty_in_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty_out_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.saldo_kg) }}</td>
              </tr>
              <tr v-if="!row.item_subtotal && expandedRows[index] && row.location_details?.length" class="bg-slate-100">
                <td colspan="13" class="border border-slate-300 p-3">
                  <table class="w-full min-w-[1100px] border-collapse text-xs text-slate-800">
                    <thead>
                      <tr class="bg-sky-500 text-slate-900">
                        <th class="border border-slate-300 px-2 py-1 text-left">LOCATION</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">LOT/SERIAL NUMBER</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">UOM</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">EXPIRED DATE</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">SOURCE PACKAGE</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">DESTINATION PACKAGE</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY IN</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY OUT</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY IN KG</th>
                        <th class="border border-slate-300 px-2 py-1 text-right">QTY OUT KG</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">TRANSAKSI SUMBER</th>
                        <th class="border border-slate-300 px-2 py-1 text-left">TANGGAL MUTASI</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(detail, detailIndex) in row.location_details" :key="`${detail.location}-${detailIndex}`" class="bg-sky-100">
                        <td class="border border-slate-300 px-2 py-1">{{ detail.location || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.lot_serial_number || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.uom || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.expiration_date ? formatDateShort(detail.expiration_date) : '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.source_package || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.destination_package || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_in) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_out) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_in_kg) }}</td>
                        <td class="border border-slate-300 px-2 py-1 text-right">{{ formatNumber(detail.qty_out_kg) }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.reference || '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1">{{ detail.source_date ? formatDateShort(detail.source_date) : '-' }}</td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
            </template>
          </tbody>
          <tfoot v-if="!isLoading">
            <tr class="bg-slate-200 text-slate-900">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-left font-bold" colspan="7">TOTAL</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalIn) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalOut) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(finalSaldo) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalInKg) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalOutKg) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(finalSaldoKg) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import CrossOdooReportSkeleton from '@/Components/CrossOdooReportSkeleton.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SearchableMultiSelect from '@/Components/SearchableMultiSelect.vue';
import { useCrossOdooReportNavigation } from '@/Composables/useCrossOdooReportNavigation.js';

const props = defineProps({
  rows:              { type: Array,    default: () => [] },
  filtersApplied:    { type: Boolean,  default: false },
  customers:         { type: Array,    default: () => [] },
  products:          { type: Array,    default: () => [] },
  selectedCustomerId:{ type: [String, Number], default: null },
  selectedProductId: { type: [String, Number], default: null },
  selectedProductIds:{ type: Array, default: () => [] },
  startDate:         { type: String,   default: '' },
  endDate:           { type: String,   default: '' },
  period:            { type: String,   default: '' },
  allItems:          { type: Boolean,  default: false },
  customerName:      { type: String,   default: 'Customer' },
  productName:       { type: String,   default: 'Product' },
  openingBalance:    { type: Number,   default: 0 },
  openingBalanceKg:  { type: Number,   default: 0 },
  totalRows:         { type: Number,   default: 0 },
  totalIn:           { type: Number,   default: 0 },
  totalOut:          { type: Number,   default: 0 },
  finalSaldo:        { type: Number,   default: 0 },
  totalInKg:         { type: Number,   default: 0 },
  totalOutKg:        { type: Number,   default: 0 },
  finalSaldoKg:      { type: Number,   default: 0 },
});

const { isLoading, visit } = useCrossOdooReportNavigation();

const allRows       = computed(() => props.rows || []);
const paginatedRows = computed(() => allRows.value);
const expandedRows = ref({});

watch(() => props.rows, () => { expandedRows.value = {}; });

const todayDate    = new Date();
const defaultPeriod = `${todayDate.getFullYear()}-${String(todayDate.getMonth() + 1).padStart(2, '0')}`;

const startDate = computed(() => props.startDate || defaultPeriod + '-01');
const endDate   = computed(() => props.endDate || defaultPeriod + '-01');

const periodInput = ref(props.period || defaultPeriod);

watch(() => props.period, (value) => { if (value) periodInput.value = value; });

const customerOptions = computed(() =>
  (props.customers || []).map(c => ({ customer_id: c.customer_id, label: c.customer_name }))
);

const availableProducts = computed(() => {
  const cid = Number(localCustomerId.value ?? -1);
  const list = (props.products || [])
    .filter(p => Number(p.customer_id) === cid)
    .map(p => ({ product_id: p.product_id, label: (p.default_code ? p.default_code + ' - ' : '') + p.product_name }));
  return [{ product_id: 0, label: 'All Item' }, ...list];
});

const localCustomerId = ref(props.selectedCustomerId);
const localProductIds = ref(props.selectedProductIds.length
  ? props.selectedProductIds
  : [props.selectedProductId ?? 0]);

const exportUrl = computed(() => {
  if (!props.filtersApplied) return '#';
  const params = new URLSearchParams();
  if (localCustomerId.value !== null && localCustomerId.value !== undefined && localCustomerId.value !== '') params.set('customer_id', localCustomerId.value);
  localProductIds.value.filter((id) => Number(id) > 0).forEach((id) => params.append('product_id[]', id));
  if (periodInput.value) params.set('period', periodInput.value);
  params.set('filters_applied', '1');
  return `/gmisl/cross-odoo/stock-card/export?${params.toString()}`;
});

function formatDateShort(v) {
  if (!v) return '-';
  const d = new Date(v);
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString('id-ID', { year:'numeric', month:'2-digit', day:'2-digit' });
}
function formatNumber(v) {
  if (v === null || v === undefined || v === '') return '-';
  return Number(v).toLocaleString('id-ID', { minimumFractionDigits:0, maximumFractionDigits:2 });
}
function toggleRow(index, row) {
  if (!row.location_details?.length) return;
  expandedRows.value[index] = !expandedRows.value[index];
}

function buildParams(overrides = {}) {
  return {
    customer_id: localCustomerId.value ?? undefined,
    product_id:  localProductIds.value.filter((id) => Number(id) > 0),
    period:      periodInput.value     || undefined,
    filters_applied: 1,
    ...overrides,
  };
}

function reload(params, only) {
  visit('/gmisl/cross-odoo/stock-card', params, {
    preserveState: true,
    preserveScroll: true,
    only,
  });
}

const ONLY_FILTER = ['rows','filtersApplied','selectedCustomerId','selectedProductId','selectedProductIds','period','startDate','endDate','allItems','customerName','productName','openingBalance','openingBalanceKg','totalRows','totalIn','totalInKg','totalOut','totalOutKg','finalSaldo','finalSaldoKg'];

function onCustomerChange(value) {
  localCustomerId.value = value || null;
  localProductIds.value = [0];
}

function onDateChange() {
  reload(buildParams(), ONLY_FILTER);
}

function applyFilters() {
  onDateChange();
}
</script>
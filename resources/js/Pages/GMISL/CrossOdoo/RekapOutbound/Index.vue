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
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Cross Odoo - Rekap Outbound</h1>
            </div>
          </div>
          <div class="flex items-center gap-4">
            <div class="text-sm text-slate-500">
              Total: <span class="font-semibold text-slate-800">{{ isLoading ? 'Memuat...' : totalRows }}</span> data
            </div>
          <a
            :href="exportUrl"
            data-inertia-ignore
            :aria-disabled="!filtersApplied || isLoading"
            :class="['inline-flex items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600', (!filtersApplied || isLoading) && 'pointer-events-none opacity-50']"
          >
            Export
          </a>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <CrossOdooReportFilters
          :customer-options="customerOptions"
          :product-options="availableProducts"
          v-model:customer-id="localCustomerId"
          v-model:product-ids="localProductIds"
          v-model:period="periodInput"
          :has-period="true"
          :is-loading="isLoading"
          apply-label="Apply filter"
          @customer-change="onCustomerChange"
          @apply="applyFilters"
        />

      <div class="table-scrollbar max-h-[540px] overflow-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="cross-odoo-report-table w-full border-collapse text-xs text-slate-900" style="table-layout: auto;">
          <thead>
            <tr class="bg-sky-100 text-slate-900">
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-center font-semibold">NO</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">TANGGAL</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">KD CUSTOMER</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NM CUSTOMER</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">DELIVERY ADDRESS CHILD</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NO DELIVERY</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">SOURCE DOCUMENTS</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NO MOBIL</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">KD BARANG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">NM BARANG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-right font-semibold">QTY KG</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">UOM</th>
              <th class="sticky top-0 z-10 whitespace-nowrap border border-slate-300 bg-sky-100 px-2 py-1.5 text-left font-semibold">KETERANGAN ToS</th>
            </tr>
          </thead>
          <CrossOdooReportSkeleton v-if="isLoading" :columns="14" />
          <tbody v-else>
            <tr v-if="!paginatedRows.length">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-6 text-center text-slate-400" colspan="14">
                {{ filtersApplied ? 'Tidak ada data untuk filter yang dipilih.' : 'Pilih filter lalu klik Apply filter untuk memuat data.' }}
              </td>
            </tr>
            <template v-for="(row, index) in paginatedRows" :key="index">
              <tr v-if="row.is_subtotal" class="bg-slate-200 text-slate-900">
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 font-bold" colspan="10">SUBTOTAL TRANSAKSI - {{ row.transaksi || row.no_delivery || row.source_documents || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(row.qty_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5" colspan="2"></td>
              </tr>
              <tr
                v-else
                :class="(index % 2 === 0 ? 'bg-white' : 'bg-slate-50') + ' text-slate-900'"
                class="hover:bg-blue-50"
              >
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-center text-slate-900">{{ row.__no }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ formatDateShort(row.tanggal) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.kd_customer || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.nm_customer || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.delivery_address_child || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.no_delivery || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.source_documents || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.no_mobil || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.kd_barang || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.nm_barang || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-right text-slate-900">{{ formatNumber(row.qty_kg) }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.uom || '-' }}</td>
                <td class="whitespace-nowrap border border-slate-300 px-2 py-1 text-slate-900">{{ row.qty_source }}</td>
              </tr>
            </template>
          </tbody>
          <tfoot v-if="!isLoading">
            <tr class="bg-slate-200 text-slate-900">
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-left font-bold" colspan="10">TOTAL</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalQty) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5 text-right font-bold text-slate-900">{{ formatNumber(totalQtyKg) }}</td>
              <td class="whitespace-nowrap border border-slate-300 px-2 py-1.5" colspan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import CrossOdooReportSkeleton from '@/Components/CrossOdooReportSkeleton.vue';
import CrossOdooReportFilters from '@/Components/CrossOdooReportFilters.vue';
import { ClipboardList } from 'lucide-vue-next';
import { useCrossOdooReportNavigation } from '@/Composables/useCrossOdooReportNavigation.js';

const props = defineProps({
  rows:               { type: Array,    default: () => [] },
  filtersApplied:     { type: Boolean,  default: false },
  customers:          { type: Array,    default: () => [] },
  products:           { type: Array,    default: () => [] },
  selectedCustomerId: { type: [String, Number], default: null },
  selectedProductId:  { type: [String, Number], default: null },
  selectedProductIds: { type: Array, default: () => [] },
  customerName:       { type: String,   default: 'Customer' },
  productName:        { type: String,   default: 'Product' },
  allItems:           { type: Boolean,  default: false },
  startDate:          { type: String,   default: '' },
  endDate:            { type: String,   default: '' },
  period:             { type: String,   default: '' },
  totalRows:          { type: Number,   default: 0 },
  totalQty:           { type: Number,   default: 0 },
  totalQtyKg:         { type: Number,   default: 0 },
});

const { isLoading, visit } = useCrossOdooReportNavigation();

const todayDate    = new Date();
const defaultPeriod = `${todayDate.getFullYear()}-${String(todayDate.getMonth() + 1).padStart(2, '0')}`;

const periodInput = ref(props.period || defaultPeriod);

watch(() => props.period, (value) => { if (value) periodInput.value = value; });

const customerOptions = computed(() =>
  (props.customers || []).map(c => ({ customer_id: c.customer_id, label: c.customer_name }))
);

const availableProducts = computed(() => {
  const cid = Number(localCustomerId.value ?? -1);
  const list = (props.products || [])
    .filter(p => Number(p.customer_id) === cid)
    .map(p => ({
      product_id: p.product_id,
      default_code: p.default_code,
      product_name: p.product_name,
      label: (p.default_code ? p.default_code + ' - ' : '') + p.product_name,
    }));
  return [{ product_id: 0, label: 'All Item', product_name: 'All Item' }, ...list];
});

const localCustomerId = ref(props.selectedCustomerId);
const localProductIds = ref(props.selectedProductIds.length
  ? props.selectedProductIds
  : [props.selectedProductId ?? 0]);

const paginatedRows = computed(() => {
  let no = 0;
  return (props.rows || []).map(row => (row.is_subtotal ? row : { ...row, __no: ++no }));
});

const exportUrl = computed(() => {
  if (!props.filtersApplied) return '#';
  const params = new URLSearchParams();
  if (localCustomerId.value !== null && localCustomerId.value !== undefined && localCustomerId.value !== '') params.set('customer_id', localCustomerId.value);
  localProductIds.value.filter((id) => Number(id) > 0).forEach((id) => params.append('product_id[]', id));
  if (periodInput.value) params.set('period', periodInput.value);
  params.set('filters_applied', '1');
  return `/gmisl/cross-odoo/rekap-outbound/export?${params.toString()}`;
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
  visit('/gmisl/cross-odoo/rekap-outbound', params, {
    preserveState: true,
    preserveScroll: true,
    only,
  });
}

const ONLY_FILTER = ['rows','filtersApplied','selectedCustomerId','selectedProductId','selectedProductIds','customerName','productName','period','allItems','totalRows','totalQty','totalQtyKg'];

function onCustomerChange(value) {
  localCustomerId.value = value || null;
  localProductIds.value = [0];
}

function applyFilters() {
  reload(buildParams(), ONLY_FILTER);
}
</script>
<template>
  <AppLayout>
    <div class="gmisl-utility-page space-y-4 p-4 text-slate-800 md:p-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Berita Acara</h1>
          <p class="mt-1 text-sm text-slate-500">Buat, simpan, dan download PDF Berita Acara.</p>
        </div>
        <Link
          href="/gmisl/utility/berita-acara/create"
          class="inline-flex h-10 items-center justify-center rounded-lg bg-orange-500 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600"
        >
          Buat BA
        </Link>
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4">
        <div class="grid grid-cols-1 items-end gap-3 lg:grid-cols-[minmax(0,1fr)_auto]">
          <div>
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Cari (No Dokumen / No BA / Tempat)</label>
            <input
              v-model="form.search"
              type="search"
              class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100"
              placeholder="contoh: DOC-2026-03-0001 / BA-2026-03-0001 / Gudang"
              @keyup.enter="applyFilters"
            />
          </div>
          <div class="flex gap-2">
            <button class="h-[38px] rounded-lg bg-orange-500 px-4 text-sm font-semibold text-white transition hover:bg-orange-600" @click="applyFilters">
              Tampilkan
            </button>
            <button class="h-[38px] rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50" @click="resetFilters">
              Reset
            </button>
          </div>
        </div>
      </div>

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div v-if="!items.data.length" class="px-4 py-10 text-center text-sm text-slate-500">
          Belum ada Berita Acara.
        </div>

        <div v-else class="hidden overflow-auto lg:block">
          <table class="cross-odoo-report-table w-full min-w-[1050px] border-collapse text-sm">
            <thead class="bg-[#203c4a] text-xs font-bold uppercase tracking-wider text-white">
              <tr>
                <th class="whitespace-nowrap px-4 py-3 text-left">No. Dokumen</th>
                <th class="whitespace-nowrap px-4 py-3 text-left">No BA</th>
                <th class="whitespace-nowrap px-4 py-3 text-left">Tanggal Dibuat</th>
                <th class="whitespace-nowrap px-4 py-3 text-left">Tanggal Kejadian</th>
                <th class="px-4 py-3 text-left">Tempat</th>
                <th class="px-4 py-3 text-left">Customer</th>
                <th class="px-4 py-3 text-left">Divisi</th>
                <th class="px-4 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
              <tr v-for="row in items.data" :key="row.id" class="transition hover:bg-orange-50/40">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">{{ row.document_number || '-' }}</td>
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-700">{{ row.number || '-' }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ formatDate(row.letter_date) }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ formatDate(row.event_date) }}</td>
                <td class="px-4 py-3">{{ row.event_location || '-' }}</td>
                <td class="px-4 py-3">{{ row.customer?.name || '-' }}</td>
                <td class="px-4 py-3">{{ row.department?.name || '-' }}</td>
                <td class="px-4 py-3 text-right">
                  <Link :href="`/gmisl/utility/berita-acara/${row.id}`" class="font-semibold text-orange-600 transition hover:text-orange-700">Detail</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="items.data.length" class="overflow-hidden rounded-xl border border-slate-200 lg:hidden">
          <div
            v-for="row in items.data"
            :key="row.id"
            class="border-b border-slate-100 bg-white p-4 last:border-b-0"
          >
            <div class="mb-3 flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="font-mono text-xs text-slate-500">{{ row.document_number || '-' }}</div>
                <div class="font-semibold text-slate-900">{{ row.number || '-' }}</div>
                <div class="text-sm text-slate-400">{{ row.event_location || '-' }}</div>
              </div>
              <Link :href="`/gmisl/utility/berita-acara/${row.id}`" class="shrink-0 text-sm font-semibold text-orange-600 hover:text-orange-700">Detail</Link>
            </div>

            <div class="space-y-2 text-sm">
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Tanggal Dibuat</span>
                <span class="text-right">{{ formatDate(row.letter_date) }}</span>
              </div>
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Tanggal Kejadian</span>
                <span class="text-right">{{ formatDate(row.event_date) }}</span>
              </div>
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Customer</span>
                <span class="max-w-[62%] text-right">{{ row.customer?.name || '-' }}</span>
              </div>
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Divisi</span>
                <span class="max-w-[62%] text-right">{{ row.department?.name || '-' }}</span>
              </div>
            </div>
          </div>
        </div>

        <div v-if="items.last_page > 1" class="border-t border-slate-100 px-4 py-3 text-sm">
          <Pagination :paginator="items" :onPageChange="goToPage" />
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { paginateLocally } from '@/Utils/paginateLocally';

const props = defineProps({
  items: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({ search: '' }) },
});

const form = reactive({
  search: String(props.filters?.search || ''),
});
const currentPage = ref(1);
const filteredItems = computed(() => {
  const search = form.search.trim().toLocaleLowerCase();
  if (!search) return props.items;

  return props.items.filter((item) => [
    item.title,
    item.number,
    item.document_number,
    item.event_name,
    item.event_location,
  ].filter(Boolean).join(' ').toLocaleLowerCase().includes(search));
});
const items = computed(() => paginateLocally(filteredItems.value, currentPage.value));

function applyFilters() {
  currentPage.value = 1;
}

function resetFilters() {
  form.search = '';
  currentPage.value = 1;
}

function goToPage(page) {
  currentPage.value = page;
}

function formatDate(value) {
  if (!value) return '-';
  const date = new Date(String(value));
  if (Number.isNaN(date.getTime())) return '-';
  return date.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
}
</script>

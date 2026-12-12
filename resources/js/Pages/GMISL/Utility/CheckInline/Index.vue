<template>
  <AppLayout>
    <div class="gmisl-utility-page space-y-4 p-4 text-slate-800 md:p-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Check Inline</h1>
          <p class="mt-1 text-sm text-slate-500">Cari dan tinjau data pemeriksaan inline.</p>
        </div>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
          <input
            v-model="filters.search"
            @input="onSearchInput"
            type="search"
            placeholder="Cari customer, PO, batch..."
            class="h-[38px] w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-100 sm:w-72"
          />
          <Link
            href="/check-inline/create"
            class="inline-flex h-[38px] items-center justify-center whitespace-nowrap rounded-lg bg-orange-500 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600"
          >
            Create Check
          </Link>
        </div>
      </div>

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="hidden overflow-x-auto lg:block">
          <table class="cross-odoo-report-table w-full min-w-[1050px] table-fixed border-collapse text-sm">
            <thead class="bg-[#203c4a] text-left text-xs font-bold uppercase tracking-wider text-white">
              <tr>
                <th class="w-16 px-4 py-3">ID</th>
                <th class="px-4 py-3">Customer</th>
                <th class="px-4 py-3">PO</th>
                <th class="w-20 px-4 py-3">Qty</th>
                <th class="px-4 py-3">Exp</th>
                <th class="px-4 py-3">Batch</th>
                <th class="w-28 px-4 py-3">Date</th>
                <th class="w-20 px-4 py-3">Image</th>
                <th class="w-20 px-4 py-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
              <tr v-if="!rows.data || rows.data.length === 0">
                <td colspan="9" class="px-4 py-10 text-center text-slate-500">No data found.</td>
              </tr>
              <tr v-for="row in rows.data" :key="row.id" class="transition hover:bg-orange-50/40">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-500">{{ row.id }}</td>
                <td class="truncate px-4 py-3">{{ row.customer || '-' }}</td>
                <td class="truncate px-4 py-3">{{ row.po || '-' }}</td>
                <td class="px-4 py-3">{{ row.qty ?? '-' }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ formatDate(row.exp) }}</td>
                <td class="truncate px-4 py-3">{{ row.batch || '-' }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ formatDate(row.date) }}</td>
                <td class="px-4 py-3">
                  <div v-if="row.image_urls && row.image_urls.length" class="flex">
                    <button
                      type="button"
                      @click="openImage(row.image_urls[0])"
                      class="overflow-hidden rounded border border-slate-600 hover:border-indigo-400"
                      title="Preview image"
                    >
                      <img :src="row.image_urls[0]" alt="Image" class="h-12 w-12 object-cover" />
                    </button>
                  </div>
                  <span v-else>-</span>
                </td>
                <td class="px-4 py-3 text-right">
                  <Link :href="`/check-inline/${row.id}`" class="font-semibold text-orange-600 hover:text-orange-700">View</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 lg:hidden">
          <div v-if="!rows.data || rows.data.length === 0" class="bg-slate-50 px-4 py-8 text-center text-slate-500">
            No data found.
          </div>
          <div
            v-for="row in rows.data"
            :key="row.id"
            class="border-b border-slate-100 bg-white p-4 last:border-b-0"
          >
            <div class="mb-3 flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="text-xs text-slate-500">Check Inline #{{ row.id }}</div>
                <div class="font-semibold text-slate-900">{{ row.customer || '-' }}</div>
                <div class="text-sm text-slate-400">{{ row.po || 'Tanpa PO' }}</div>
              </div>
              <Link :href="`/check-inline/${row.id}`" class="shrink-0 text-sm font-semibold text-orange-600">View</Link>
            </div>

            <div class="space-y-2 text-sm">
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Qty</span>
                <span class="text-right">{{ row.qty ?? '-' }}</span>
              </div>
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Batch</span>
                <span class="max-w-[62%] text-right">{{ row.batch || '-' }}</span>
              </div>
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Exp</span>
                <span class="text-right">{{ formatDate(row.exp) }}</span>
              </div>
              <div class="flex items-start justify-between gap-4">
                <span class="text-slate-400">Date</span>
                <span class="text-right">{{ formatDate(row.date) }}</span>
              </div>
            </div>

            <div class="mt-3">
              <div class="mb-2 text-xs font-medium uppercase tracking-wide text-slate-400">Image</div>
              <button
                v-if="row.image_urls && row.image_urls.length"
                type="button"
                @click="openImage(row.image_urls[0])"
                class="overflow-hidden rounded border border-slate-600 hover:border-indigo-400"
                title="Preview image"
              >
                <img :src="row.image_urls[0]" alt="Image" class="h-16 w-16 object-cover" />
              </button>
              <div v-else class="text-sm text-slate-400">-</div>
            </div>
          </div>
        </div>

        <div class="mt-4">
          <Pagination :paginator="rows" :onPageChange="goToPage" />
        </div>
      </div>

      <div
        v-if="showImageModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
        @click="closeImage"
      >
        <div class="max-h-[90vh] max-w-5xl" @click.stop>
          <img :src="selectedImage" alt="Preview" class="max-h-[90vh] w-auto rounded" />
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { paginateLocally } from '@/Utils/paginateLocally';

const props = defineProps({
  rows: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
  search: props.filters?.search || '',
});
const showImageModal = ref(false);
const selectedImage = ref('');
const currentPage = ref(1);

const filteredRows = computed(() => {
  const search = filters.search.trim().toLocaleLowerCase();
  if (!search) return props.rows;

  return props.rows.filter((row) => [
    row.user_name,
    row.customer,
    row.po,
    row.batch,
  ].filter(Boolean).join(' ').toLocaleLowerCase().includes(search));
});
const rows = computed(() => paginateLocally(filteredRows.value, currentPage.value));

function onSearchInput() {
  currentPage.value = 1;
}

function goToPage(page) {
  currentPage.value = page;
}

function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleDateString('id-ID');
}

function formatDateTime(value) {
  if (!value) return '-';
  return new Date(value).toLocaleString('id-ID');
}

function openImage(url) {
  selectedImage.value = url;
  showImageModal.value = true;
}

function closeImage() {
  showImageModal.value = false;
  selectedImage.value = '';
}
</script>

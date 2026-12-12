<template>
  <AppLayout>
    <div class="gmihr-page master-data-page p-4 md:p-6">
      <div class="mb-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <h2 class="text-2xl font-bold">Master Category</h2>
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
          <input v-model="filters.search" type="search" placeholder="Cari category..." class="rounded bg-slate-800 px-3 py-2 text-sm" />
          <select v-model="filters.is_active" class="rounded bg-slate-800 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
          </select>
          <Link href="/master-data/procurement-category/create" class="rounded bg-indigo-600 px-4 py-2 text-white">Tambah Category</Link>
        </div>
      </div>

      <div class="rounded bg-slate-800 p-4">
        <div class="hidden overflow-auto lg:block">
          <table class="w-full table-auto">
            <thead>
              <tr class="text-left text-slate-400">
                <th class="py-2">Nama</th>
                <th>Status</th>
                <th class="text-right"></th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!localPaginator.data.length" class="border-t border-slate-700">
                <td colspan="3" class="py-8 text-center text-slate-400">Tidak ada data.</td>
              </tr>
              <tr v-for="category in localPaginator.data" :key="category.id" class="border-t border-slate-700 text-sm">
                <td class="py-3">{{ category.name }}</td>
                <td>
                  <span :class="category.is_active ? 'text-green-400' : 'text-red-400'">
                    {{ category.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td class="text-right whitespace-nowrap">
                  <Link :href="`/master-data/procurement-category/${category.id}/edit`" class="mr-2 text-indigo-400">Edit</Link>
                  <button type="button" class="text-red-400" @click="destroy(category.id)">Delete</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-700 lg:hidden">
          <div v-if="!localPaginator.data.length" class="py-8 text-center text-slate-400">Tidak ada data.</div>
          <div v-for="category in localPaginator.data" :key="`mobile-${category.id}`" class="border-b border-slate-700 bg-slate-900/30 p-4 last:border-b-0">
            <div class="flex items-start justify-between gap-3">
              <div class="font-semibold text-white">{{ category.name }}</div>
              <span :class="category.is_active ? 'text-green-400' : 'text-red-400'">
                {{ category.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
              <Link :href="`/master-data/procurement-category/${category.id}/edit`" class="inline-flex items-center justify-center rounded bg-indigo-600 px-3 py-2 text-sm text-white">Edit</Link>
              <button type="button" class="rounded bg-rose-600 px-3 py-2 text-sm text-white" @click="destroy(category.id)">Delete</button>
            </div>
          </div>
        </div>

        <div class="mt-4">
          <Pagination :paginator="localPaginator" :onPageChange="goToPage" variant="light" />
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, ref, toRef, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';
import { paginateLocally } from '@/Utils/paginateLocally.js';
import { matchesSearch } from '@/Utils/matchesSearch.js';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  filters: Object,
});

const categories = computed(() => props.categories);
const filters = reactive({
  search: props.filters?.search || '',
  is_active: props.filters?.is_active || '',
});

const debouncedSearch = useDebouncedValue(toRef(filters, 'search'));
const currentPage = ref(1);
const PAGE_SIZE = 10;
const filteredCategories = computed(() => categories.value.filter((category) =>
  matchesSearch([category.name], debouncedSearch.value)
  && (filters.is_active === '' || String(category.is_active ? 1 : 0) === filters.is_active)
));
const localPaginator = computed(() => paginateLocally(filteredCategories.value, currentPage.value, PAGE_SIZE));

watch([debouncedSearch, () => filters.is_active, categories], () => {
  currentPage.value = 1;
});

function goToPage(pageNumber) {
  currentPage.value = pageNumber;
}

async function destroy(id) {
  const ok = await swalConfirm({
    title: 'Hapus Data',
    text: 'Hapus master category ini?',
    confirmButtonText: 'Hapus',
    confirmButtonColor: '#dc2626',
  });
  if (!ok) return;

  router.delete(`/master-data/procurement-category/${id}`);
}
</script>

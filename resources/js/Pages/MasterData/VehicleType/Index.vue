<template>
  <AppLayout>
    <div class="gmihr-page master-data-page p-4 md:p-6">
      <div class="mb-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <h2 class="text-2xl font-bold">Jenis Kendaraan</h2>
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
          <input v-model="filters.search" type="search" placeholder="Cari jenis kendaraan..." class="px-3 py-2 rounded bg-slate-800 text-sm" />
          <select v-model="filters.is_active" class="px-3 py-2 rounded bg-slate-800 text-sm">
            <option value="">Semua Status</option>
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
          </select>
          <Link href="/master-data/vehicle-type/create" class="bg-indigo-600 px-4 py-2 rounded text-white">Tambah Jenis</Link>
        </div>
      </div>

      <div class="bg-slate-800 rounded p-4">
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
            <tr v-for="item in localPaginator.data" :key="item.id" class="border-t border-slate-700 text-sm">
              <td class="py-3">{{ item.name }}</td>
              <td>
                <span :class="item.is_active ? 'text-green-400' : 'text-red-400'">
                  {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="text-right whitespace-nowrap">
                <Link :href="`/master-data/vehicle-type/${item.id}/edit`" class="text-indigo-400 mr-2">Edit</Link>
                <button type="button" @click="destroy(item.id)" class="text-red-400">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-700 lg:hidden">
          <div v-if="!localPaginator.data.length" class="py-8 text-center text-slate-400">Tidak ada data.</div>
          <div v-for="item in localPaginator.data" :key="`mobile-${item.id}`" class="border-b border-slate-700 bg-slate-900/30 p-4 last:border-b-0">
            <div class="flex items-start justify-between gap-3">
              <div class="font-semibold text-white">{{ item.name }}</div>
              <span :class="item.is_active ? 'text-green-400' : 'text-red-400'">
                {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
              <Link :href="`/master-data/vehicle-type/${item.id}/edit`" class="inline-flex items-center justify-center rounded bg-indigo-600 px-3 py-2 text-sm text-white">Edit</Link>
              <button type="button" @click="destroy(item.id)" class="rounded bg-rose-600 px-3 py-2 text-sm text-white">Delete</button>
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
import { reactive, computed, ref, toRef, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';
import { paginateLocally } from '@/Utils/paginateLocally.js';
import { matchesSearch } from '@/Utils/matchesSearch.js';

const props = defineProps({
  vehicleTypes: { type: Array, default: () => [] },
  filters: Object,
});

const vehicleTypes = computed(() => props.vehicleTypes);
const filters = reactive({
  search: props.filters?.search || '',
  is_active: props.filters?.is_active || '',
});

const debouncedSearch = useDebouncedValue(toRef(filters, 'search'));
const currentPage = ref(1);
const PAGE_SIZE = 10;
const filteredVehicleTypes = computed(() => vehicleTypes.value.filter((item) =>
  matchesSearch([item.name], debouncedSearch.value)
  && (filters.is_active === '' || String(item.is_active ? 1 : 0) === filters.is_active)
));
const localPaginator = computed(() => paginateLocally(filteredVehicleTypes.value, currentPage.value, PAGE_SIZE));

watch([debouncedSearch, () => filters.is_active, vehicleTypes], () => {
  currentPage.value = 1;
});

function goToPage(pageNumber) {
  currentPage.value = pageNumber;
}

async function destroy(id) {
  const ok = await swalConfirm({
    title: 'Hapus Data',
    text: 'Hapus jenis kendaraan ini?',
    confirmButtonText: 'Hapus',
    confirmButtonColor: '#dc2626',
  });
  if (!ok) return;
  router.delete(`/master-data/vehicle-type/${id}`);
}
</script>

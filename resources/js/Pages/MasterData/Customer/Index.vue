<template>
  <AppLayout>
    <div class="gmihr-page master-data-page p-4 md:p-6">
      <div class="mb-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <h2 class="text-2xl font-bold">Customer</h2>
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
          <button type="button" class="bg-emerald-600 px-4 py-2 rounded text-white disabled:cursor-not-allowed disabled:opacity-60" :disabled="isRefreshing" @click="refresh">
            {{ isRefreshing ? 'Memperbarui...' : 'Refresh' }}
          </button>
          <input v-model="filters.search" type="search" placeholder="Search customer..." class="px-3 py-2 rounded bg-slate-800 text-sm" />
          <select v-model="filters.customer_type" class="px-3 py-2 rounded bg-slate-800 text-sm">
            <option value="">All Type</option>
            <option value="company">Company</option>
            <option value="individual">Individual</option>
          </select>
        </div>
      </div>

      <div v-if="page.props.flash?.success" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
        {{ page.props.flash.success }}
      </div>
      <div v-if="page.props.flash?.error" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
        {{ page.props.flash.error }}
      </div>

      <div class="bg-slate-800 rounded p-4">
        <div class="hidden overflow-auto lg:block">
        <table class="w-full table-auto">
          <thead>
            <tr class="text-left text-slate-400">
              <th class="py-2">Logo</th>
              <th>Name</th>
              <th>Type</th>
              <th>Phone</th>
              <th>Email</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="localPaginator.data.length === 0" class="border-t border-slate-700">
              <td colspan="5" class="py-8 text-center text-slate-400">No customers found.</td>
            </tr>
            <tr v-for="item in localPaginator.data" :key="item.id" class="border-t border-slate-700 text-sm">
              <td class="py-3">
                <img v-if="item.logo_image_url" :src="item.logo_image_url" class="w-10 h-10 object-cover rounded border border-slate-600" />
                <span v-else>-</span>
              </td>
              <td>{{ item.name }}</td>
              <td class="capitalize">{{ item.customer_type }}</td>
              <td>{{ item.phone || '-' }}</td>
              <td>{{ item.email || '-' }}</td>
            </tr>
          </tbody>
        </table>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-700 lg:hidden">
          <div v-if="localPaginator.data.length === 0" class="py-8 text-center text-slate-400">No customers found.</div>
          <div v-for="item in localPaginator.data" :key="`mobile-${item.id}`" class="border-b border-slate-700 bg-slate-900/30 p-4 last:border-b-0">
            <div class="flex items-start justify-between gap-3">
              <div class="flex min-w-0 items-center gap-3">
                <img v-if="item.logo_image_url" :src="item.logo_image_url" class="h-10 w-10 rounded border border-slate-600 object-cover" />
                <div v-else class="flex h-10 w-10 items-center justify-center rounded border border-slate-700 text-slate-500">-</div>
                <div class="min-w-0">
                  <div class="truncate font-semibold text-white">{{ item.name }}</div>
                  <div class="text-sm capitalize text-slate-400">{{ item.customer_type }}</div>
                </div>
              </div>
            </div>
            <div class="mt-3 space-y-2 text-sm">
              <div class="flex items-start justify-between gap-3">
                <div class="text-slate-400">Phone</div>
                <div class="text-right">{{ item.phone || '-' }}</div>
              </div>
              <div class="flex items-start justify-between gap-3">
                <div class="text-slate-400">Email</div>
                <div class="break-all text-right">{{ item.email || '-' }}</div>
              </div>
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
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';
import { paginateLocally } from '@/Utils/paginateLocally.js';
import { matchesSearch } from '@/Utils/matchesSearch.js';

const props = defineProps({
  customers: { type: Array, default: () => [] },
  filters: Object,
});

const page = usePage();
const customers = computed(() => props.customers);
const filters = reactive({
  search: props.filters?.search || '',
  customer_type: props.filters?.customer_type || '',
});

const isRefreshing = ref(false);
const debouncedSearch = useDebouncedValue(toRef(filters, 'search'));
const currentPage = ref(1);
const PAGE_SIZE = 10;

const filteredCustomers = computed(() => customers.value.filter((customer) =>
  matchesSearch([customer.name, customer.email, customer.phone], debouncedSearch.value)
  && (!filters.customer_type || customer.customer_type === filters.customer_type)
));
const localPaginator = computed(() => paginateLocally(filteredCustomers.value, currentPage.value, PAGE_SIZE));

watch([debouncedSearch, () => filters.customer_type, customers], () => {
  currentPage.value = 1;
});

function goToPage(pageNumber) {
  currentPage.value = pageNumber;
}

async function refresh() {
  const ok = await swalConfirm({
    title: 'Refresh Customer dari Odoo?',
    text: 'Data customer akan disamakan dengan Odoo. Customer yang tidak ditemukan di Odoo akan dihapus permanen, sehingga nama relasi pada riwayat lama mungkin tidak lagi tampil. Jika customer tersebut masih ditugaskan ke user, refresh akan dibatalkan sampai penugasan diperbarui.',
    confirmButtonText: 'Refresh',
    confirmButtonColor: '#059669',
  });
  if (!ok) return;

  router.post('/master-data/customer/refresh', {}, {
    preserveScroll: true,
    onStart: () => { isRefreshing.value = true; },
    onFinish: () => { isRefreshing.value = false; },
  });
}
</script>

<template>
  <AppLayout>
    <div class="gmisl-utility-page space-y-4 p-4 text-slate-800 md:p-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Request Access</h1>
          <p class="mt-1 text-sm text-slate-500">Cari dan tinjau permintaan akses modul.</p>
        </div>
        <Link href="/request-access/create" class="inline-flex h-10 items-center justify-center rounded-lg bg-orange-500 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600">
          New Request
        </Link>
      </div>

      <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm md:grid-cols-4 sm:p-4">
          <input v-model="filters.search" @input="onSearchInput" type="search" placeholder="Search requests..." class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 outline-none transition focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100" />
          <select v-model="filters.status" @change="resetLocalPage" class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-800 outline-none transition focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="processed">Processed</option>
          </select>
          <select v-model="filters.type" @change="resetLocalPage" class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-sm text-slate-800 outline-none transition focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-100">
            <option value="">All Types</option>
            <option value="existing_user">Existing User</option>
            <option value="new_user">New User</option>
          </select>
      </div>

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="hidden overflow-x-auto lg:block">
        <table class="cross-odoo-report-table w-full min-w-[980px] border-collapse text-sm">
          <thead class="bg-[#203c4a] text-left text-xs font-bold uppercase tracking-wider text-white">
            <tr>
              <th class="px-4 py-3">#</th>
              <th class="px-4 py-3">Type</th>
              <th class="px-4 py-3">User / Target</th>
              <th class="px-4 py-3">Modules</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3">Created By</th>
              <th class="px-4 py-3">Created</th>
              <th class="px-4 py-3 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 [&_td]:px-4 [&_td]:py-3">
            <tr v-for="req in requests.data" :key="req.id" class="text-slate-700 transition hover:bg-orange-50/40">
              <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-500">{{ req.request_number }}</td>
              <td>
                <span :class="getTypeClass(req.type)">
                  {{ req.type === 'existing_user' ? 'Existing User' : 'New User' }}
                </span>
              </td>
              <td>
                <div v-if="req.type === 'existing_user' && req.user">
                  {{ req.user.name }}
                </div>
                <div v-else-if="req.type === 'new_user'">
                  {{ req.target_user_name }} ({{ req.target_user_email }})
                </div>
                <div v-else>-</div>
              </td>
              <td>
                <div class="flex flex-wrap gap-1">
                  <span v-for="mod in formatModules(req.module_keys)" :key="mod" class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">
                    {{ mod }}
                  </span>
                </div>
              </td>
              <td>
                <span :class="getStatusClass(req.status)">
                  {{ req.status }}
                </span>
              </td>
              <td>{{ req.creator ? req.creator.name : '-' }}</td>
              <td>{{ new Date(req.created_at).toLocaleString() }}</td>
              <td class="px-4 py-3 text-right">
                <Link :href="`/request-access/${req.id}`" class="font-semibold text-orange-600 transition hover:text-orange-700">View</Link>
              </td>
            </tr>
          </tbody>
        </table>
        </div>

        <div class="space-y-3 lg:hidden">
          <div
            v-for="req in requests.data"
            :key="req.id"
            class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="text-xs font-mono text-slate-500">{{ req.request_number }}</div>
                <div class="truncate font-semibold text-slate-900">
                  <template v-if="req.type === 'existing_user' && req.user">
                    {{ req.user.name }}
                  </template>
                  <template v-else-if="req.type === 'new_user'">
                    {{ req.target_user_name || '-' }}
                  </template>
                  <template v-else>
                    -
                  </template>
                </div>
              </div>
              <span :class="getStatusClass(req.status)">
                {{ req.status }}
              </span>
            </div>

            <div class="mt-3 space-y-2 text-sm">
              <div>
                <span :class="getTypeClass(req.type)">
                  {{ req.type === 'existing_user' ? 'Existing User' : 'New User' }}
                </span>
              </div>
              <div><span class="text-slate-400">Target:</span>
                <template v-if="req.type === 'existing_user' && req.user">
                  {{ req.user.name }}
                </template>
                <template v-else-if="req.type === 'new_user'">
                  {{ req.target_user_name }} ({{ req.target_user_email }})
                </template>
                <template v-else>-</template>
              </div>
              <div><span class="text-slate-400">Created By:</span> {{ req.creator ? req.creator.name : '-' }}</div>
              <div><span class="text-slate-400">Created:</span> {{ new Date(req.created_at).toLocaleString() }}</div>
              <div class="flex flex-wrap gap-1 pt-1">
                <span v-for="mod in formatModules(req.module_keys)" :key="mod" class="bg-slate-700 px-2 py-1 rounded text-xs">
                  {{ mod }}
                </span>
              </div>
            </div>

            <div class="mt-3 flex justify-end">
              <Link :href="`/request-access/${req.id}`" class="font-semibold text-orange-600">View</Link>
            </div>
          </div>
        </div>

        <div v-if="!requests.data || requests.data.length === 0" class="px-4 py-10 text-center text-sm text-slate-500">
          No requests found.
        </div>

        <div class="mt-4">
          <Pagination :paginator="requests" :onPageChange="goToPage" />
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { paginateLocally } from '@/Utils/paginateLocally';

const props = defineProps({
  requests: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
  search: props.filters.search || '',
  status: props.filters.status || '',
  type: props.filters.type || '',
});

const currentPage = ref(1);
const filteredRequests = computed(() => {
  const search = filters.search.trim().toLocaleLowerCase();

  return props.requests.filter((request) => {
    const searchable = [
      request.request_number,
      request.target_user_name,
      request.target_user_email,
      request.user?.name,
      request.user?.email,
    ].filter(Boolean).join(' ').toLocaleLowerCase();

    return (!search || searchable.includes(search))
      && (!filters.status || request.status === filters.status)
      && (!filters.type || request.type === filters.type);
  });
});
const requests = computed(() => paginateLocally(filteredRequests.value, currentPage.value));

function onSearchInput() {
  resetLocalPage();
}

function resetLocalPage() {
  currentPage.value = 1;
}

function goToPage(pageNum) {
  currentPage.value = pageNum;
}

function getTypeClass(type) {
  const colors = {
    'existing_user': 'rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700',
    'new_user': 'rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700',
  };
  return colors[type] || 'rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600';
}

function getStatusClass(status) {
  const colors = {
    'pending': 'rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold capitalize text-amber-700',
    'approved': 'rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold capitalize text-sky-700',
    'rejected': 'rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold capitalize text-rose-700',
    'processed': 'rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold capitalize text-emerald-700',
  };
  return colors[status] || 'rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold capitalize text-slate-600';
}

function formatModules(moduleKeys) {
  if (!moduleKeys || !Array.isArray(moduleKeys)) return ['-'];
  // Convert underscores to dots and capitalize words
  return moduleKeys.map(key => key.replace(/_/g, '.'));
}
</script>

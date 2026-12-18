<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800" style="zoom: 0.8">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto flex max-w-[1900px] flex-wrap items-center justify-between gap-4 px-4 py-4 lg:px-6">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <ScrollText class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Control Panel - Activity Logs</h1>
              <p class="mt-0.5 text-sm text-slate-500">Pantau aktivitas penting sistem.</p>
            </div>
          </div>
          <button
            type="button"
            class="inline-flex items-center justify-center rounded-xl bg-rose-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-rose-600"
            @click="clearLogs"
          >
            Hapus Semua Log
          </button>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <section class="grid grid-cols-1 items-end gap-3 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-sm md:grid-cols-12">
          <div class="min-w-0 md:col-span-4">
            <label for="log-search" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Search</label>
            <div class="relative">
              <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input
                id="log-search"
                v-model="filters.search"
                @input="onSearchInput"
                type="search"
                placeholder="Cari deskripsi, user, tabel..."
                class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 py-2 pl-9 pr-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25"
              />
            </div>
          </div>
          <div class="min-w-0 md:col-span-2">
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Table</label>
            <SearchableSelect
              v-model="filters.table_name"
              variant="light"
              :options="tableNames"
              placeholder="All Tables"
              empty-label="All Tables"
              input-class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="border-slate-300"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
              @update:modelValue="fetch"
            />
          </div>
          <div class="min-w-0 md:col-span-2">
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Action</label>
            <SearchableSelect
              v-model="filters.action"
              variant="light"
              :options="actions"
              placeholder="All Actions"
              empty-label="All Actions"
              input-class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="border-slate-300"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
              @update:modelValue="fetch"
            />
          </div>
          <div class="min-w-0 md:col-span-4">
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">User</label>
            <SearchableSelect
              v-model="filters.user_id"
              variant="light"
              :options="users"
              option-value="user_id"
              option-label="user_email"
              placeholder="All Users"
              empty-label="All Users"
              input-class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="border-slate-300"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
              @update:modelValue="fetch"
            />
          </div>
        </section>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="space-y-3 p-4 lg:hidden">
            <div v-for="log in logs.data" :key="log.id" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
              <div class="mb-3 flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <div class="text-xs text-slate-400">#{{ log.id }}</div>
                  <div class="mt-1 text-sm font-semibold text-slate-800">{{ log.table_name }}</div>
                  <div class="mt-1 break-all text-xs text-slate-500">{{ log.user_email || '-' }}</div>
                </div>
                <span :class="actionClass(log.action)" class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold">
                  {{ log.action }}
                </span>
              </div>
              <div class="space-y-1.5 text-sm">
                <div class="flex justify-between gap-4"><span class="text-slate-500">IP Address</span><span class="text-right text-slate-800">{{ log.ip_address || '-' }}</span></div>
                <div class="flex justify-between gap-4"><span class="text-slate-500">Created</span><span class="text-right text-slate-800">{{ formatDate(log.created_date) }}</span></div>
                <div><div class="text-slate-500">Description</div><div class="mt-1 text-slate-800">{{ log.description || '-' }}</div></div>
              </div>
              <button @click="viewDetails(log)" class="mt-4 w-full rounded-lg bg-orange-500 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-600">
                View Details
              </button>
            </div>
            <div v-if="!logs.data?.length" class="py-10 text-center text-sm text-slate-500">Belum ada log.</div>
          </div>

          <div class="hidden overflow-x-auto lg:block">
            <table class="w-full min-w-[980px] table-auto text-sm">
              <thead class="border-b border-slate-200 bg-slate-50 text-left text-slate-500">
                <tr>
                  <th class="px-4 py-3 font-semibold">#</th>
                  <th class="px-4 py-3 font-semibold">Table</th>
                  <th class="px-4 py-3 font-semibold">Action</th>
                  <th class="px-4 py-3 font-semibold">User</th>
                  <th class="px-4 py-3 font-semibold">Description</th>
                  <th class="px-4 py-3 font-semibold">IP Address</th>
                  <th class="px-4 py-3 font-semibold">Created</th>
                  <th class="px-4 py-3 font-semibold text-right">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="log in logs.data" :key="log.id" class="border-t border-slate-100 align-top hover:bg-slate-50/70">
                  <td class="px-4 py-3 text-slate-500">{{ log.id }}</td>
                  <td class="px-4 py-3 font-medium text-slate-800">{{ log.table_name }}</td>
                  <td class="px-4 py-3">
                    <span :class="actionClass(log.action)" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold">
                      {{ log.action }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-slate-700">{{ log.user_email || '-' }}</td>
                  <td class="max-w-xs truncate px-4 py-3 text-slate-700" :title="log.description">{{ log.description || '-' }}</td>
                  <td class="px-4 py-3 text-slate-700">{{ log.ip_address || '-' }}</td>
                  <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ formatDate(log.created_date) }}</td>
                  <td class="px-4 py-3 text-right">
                    <button @click="viewDetails(log)" class="text-sm font-semibold text-orange-600 hover:text-orange-700">View</button>
                  </td>
                </tr>
                <tr v-if="!logs.data?.length">
                  <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada log.</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-sm text-slate-500">
              Showing {{ logs.from || 0 }} to {{ logs.to || 0 }} of {{ logs.total || 0 }} entries
            </div>
            <Pagination :paginator="logs" :onPageChange="goToPage" />
          </div>
        </div>
      </main>

      <div v-if="selectedLog" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4" @click="selectedLog = null">
        <div class="max-h-[85vh] w-full max-w-3xl overflow-auto rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl sm:p-6" @click.stop>
          <div class="mb-4 flex items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <div>
              <h3 class="text-lg font-bold text-slate-800">Log Details</h3>
              <p class="mt-0.5 text-sm text-slate-500">Detail aktivitas #{{ selectedLog.id }}</p>
            </div>
            <button @click="selectedLog = null" class="rounded-lg px-2 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Close">&times;</button>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">ID</label>
              <div class="mt-1 font-semibold text-slate-800">{{ selectedLog.id }}</div>
            </div>
            <div>
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Action</label>
              <div class="mt-1"><span :class="actionClass(selectedLog.action)" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold">{{ selectedLog.action }}</span></div>
            </div>
            <div>
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Table</label>
              <div class="mt-1 font-semibold text-slate-800">{{ selectedLog.table_name || '-' }}</div>
            </div>
            <div>
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Record ID</label>
              <div class="mt-1 font-semibold text-slate-800">{{ selectedLog.record_id ?? '-' }}</div>
            </div>
            <div>
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">User</label>
              <div class="mt-1 font-semibold text-slate-800 break-all">{{ selectedLog.user_email || '-' }}</div>
            </div>
            <div>
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">IP Address</label>
              <div class="mt-1 font-semibold text-slate-800">{{ selectedLog.ip_address || '-' }}</div>
            </div>
            <div class="sm:col-span-2">
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Description</label>
              <div class="mt-1 whitespace-pre-wrap font-medium text-slate-800">{{ selectedLog.description || '-' }}</div>
            </div>
            <div class="sm:col-span-2">
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Created</label>
              <div class="mt-1 font-semibold text-slate-800">{{ formatDate(selectedLog.created_date) }}</div>
            </div>
            <div v-if="selectedLog.old_values" class="sm:col-span-2">
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Old Values</label>
              <pre class="mt-1 max-h-52 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-800">{{ JSON.stringify(selectedLog.old_values, null, 2) }}</pre>
            </div>
            <div v-if="selectedLog.new_values" class="sm:col-span-2">
              <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">New Values</label>
              <pre class="mt-1 max-h-52 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-800">{{ JSON.stringify(selectedLog.new_values, null, 2) }}</pre>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { router } from '@inertiajs/vue3';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import Pagination from '@/Components/Pagination.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { Search, ScrollText } from 'lucide-vue-next';

const props = defineProps({
  logs: Object,
  filters: Object,
  tableNames: Array,
  actions: Array,
  users: Array,
});

const logs = computed(() => props.logs);
const tableNames = props.tableNames || [];
const actions = props.actions || [];
const users = props.users || [];

const filters = reactive({
  search: props.filters?.search || '',
  table_name: props.filters?.table_name || '',
  action: props.filters?.action || '',
  user_id: props.filters?.user_id || '',
});

const selectedLog = ref(null);

let searchTimer = null;
function onSearchInput() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => fetch(), 350);
}

function buildParams() {
  const params = {};
  if (filters.search) params.search = filters.search;
  if (filters.table_name) params.table_name = filters.table_name;
  if (filters.action) params.action = filters.action;
  if (filters.user_id) params.user_id = filters.user_id;
  return params;
}

function fetch(page) {
  router.get('/control-panel/logs', { ...buildParams(), page }, { preserveState: true, replace: true });
}

function goToPage(page) {
  fetch(page);
}

function actionClass(action) {
  if (action === 'CREATE') return 'bg-emerald-200 text-emerald-800';
  if (action === 'UPDATE') return 'bg-amber-100 text-amber-700';
  if (action === 'DELETE') return 'bg-rose-100 text-rose-700';
  return 'bg-slate-100 text-slate-700';
}

function formatDate(value) {
  if (!value) return '-';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '-';
  return date.toLocaleString();
}

function viewDetails(log) {
  selectedLog.value = log;
}

async function clearLogs() {
  const confirmed = await swalConfirm({
    title: 'Hapus semua log?',
    text: 'Semua activity log akan dihapus permanen dan tidak bisa dikembalikan.',
    icon: 'warning',
    confirmButtonText: 'Ya, hapus semua',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#e11d48',
  });
  if (!confirmed) return;
  router.delete('/control-panel/logs', {
    preserveState: false,
    replace: true,
  });
}
</script>

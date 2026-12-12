<template>
  <AppLayout>
    <div class="ticket-list-page space-y-4 p-4 md:p-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
          <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-500 text-white shadow-sm">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5h15a1.5 1.5 0 0 1 1.5 1.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18V9a1.5 1.5 0 0 1 1.5-1.5Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M8 7.5V6a4 4 0 0 1 8 0v1.5M3 12h18m-12 0v1.5m6-1.5v1.5" />
            </svg>
          </div>
          <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Tickets</h1>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
              Kelola laporan kendala dan pantau deadline penyelesaian tiket.
            </p>
          </div>
        </div>
        <button
          type="button"
          class="inline-flex h-[38px] items-center justify-center gap-2 rounded-lg bg-orange-500 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600"
          @click="showCreateModal = true"
        >
          <span aria-hidden="true" class="text-lg leading-none">+</span>
          New Ticket
        </button>
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm sm:p-4">
        <div class="grid grid-cols-1 items-end gap-3 md:grid-cols-12">
          <div class="relative min-w-0 md:col-span-4">
            <label for="ticket-search" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">
              Search
            </label>
            <svg class="pointer-events-none absolute left-3 top-[34px] h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="11" cy="11" r="7" />
              <path stroke-linecap="round" d="m16 16 4 4" />
            </svg>
            <input
              id="ticket-search"
              v-model="filters.search"
              type="text"
              placeholder="Cari ID tiket, judul, atau requester..."
              class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 pl-9 pr-9 text-xs font-medium text-slate-800 placeholder:text-slate-400 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25"
            />
            <button
              v-if="filters.search"
              type="button"
              class="absolute right-2 top-[32px] rounded p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
              aria-label="Hapus pencarian"
              @click="clearSearch"
            >
              <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
              </svg>
            </button>
          </div>
          <div class="min-w-0 md:col-span-3">
            <label for="ticket-status" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">
              Status
            </label>
            <SearchableSelect
              id="ticket-status"
              v-model="filters.status"
              :options="statusOptions"
              option-value="value"
              option-label="label"
              placeholder="All Statuses"
              variant="light"
              keep-rounded
              :show-empty-option="false"
              input-class="!h-[38px] rounded-lg border-slate-300 bg-slate-50/70 text-xs font-medium text-slate-800 hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="!border-slate-300 !bg-slate-50/70 hover:!bg-white"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
              selected-option-class="bg-orange-50/60"
            >
              <template #actions="{ open, openAll, toggleOpen }">
                <button
                  type="button"
                  class="absolute right-2 top-1/2 z-10 -translate-y-1/2 rounded p-1 text-slate-400 transition hover:text-slate-700"
                  :aria-expanded="open"
                  aria-label="Tampilkan daftar status"
                  @click.stop="open ? toggleOpen() : openAll()"
                >
                  <svg class="h-3.5 w-3.5 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                  </svg>
                </button>
              </template>
            </SearchableSelect>
          </div>
          <div class="min-w-0 md:col-span-3">
            <label for="ticket-department-filter" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">
              Department
            </label>
            <SearchableSelect
              id="ticket-department-filter"
              v-model="filters.department_id"
              :options="departments"
              option-value="id"
              option-label="name"
              :option-search-fields="['code']"
              placeholder="All Departments"
              empty-label="All Departments"
              variant="light"
              keep-rounded
              :show-empty-option="false"
              input-class="!h-[38px] rounded-lg border-slate-300 bg-slate-50/70 text-xs font-medium text-slate-800 hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="!border-slate-300 !bg-slate-50/70 hover:!bg-white"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
              selected-option-class="bg-orange-50/60"
            >
              <template #actions="{ open, openAll, toggleOpen, clearAndOpen }">
                <div class="absolute right-2 top-1/2 z-10 flex -translate-y-1/2 items-center gap-0.5">
                  <button
                    v-if="filters.department_id !== null && filters.department_id !== undefined && filters.department_id !== ''"
                    type="button"
                    class="rounded p-1 text-slate-400 transition hover:text-slate-700"
                    aria-label="Hapus pilihan departemen"
                    @click.stop="clearAndOpen"
                  >
                    <span aria-hidden="true">×</span>
                  </button>
                  <button
                    type="button"
                    class="rounded p-1 text-slate-400 transition hover:text-slate-700"
                    :aria-expanded="open"
                    aria-label="Tampilkan daftar departemen"
                    @click.stop="open ? toggleOpen() : openAll()"
                  >
                    <svg class="h-3.5 w-3.5 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                  </button>
                </div>
              </template>
            </SearchableSelect>
          </div>
          <button
            type="button"
            class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50 px-3 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 md:col-span-2"
            @click="resetFilters"
          >
            Reset Filter
          </button>
        </div>
      </div>

      <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="hidden overflow-x-auto lg:block">
          <table class="min-w-full border-collapse text-left text-xs whitespace-nowrap">
            <thead>
              <tr class="bg-[#233D4C] text-[10px] font-bold uppercase tracking-wider text-white">
                <th class="border-r border-white/15 px-3.5 py-3"># Ticket ID</th>
                <th class="w-16 border-r border-white/15 px-3 py-3 text-center">Image</th>
                <th class="border-r border-white/15 px-3.5 py-3">Title</th>
                <th class="border-r border-white/15 px-3.5 py-3">Requested By</th>
                <th class="border-r border-white/15 px-3.5 py-3">Created At</th>
                <th class="border-r border-white/15 px-3.5 py-3">Status</th>
                <th class="border-r border-white/15 px-3.5 py-3">Deadline</th>
                <th class="border-r border-white/15 px-3.5 py-3">Resolve Deadline</th>
                <th class="border-r border-white/15 px-3.5 py-3">Department</th>
                <th class="border-r border-white/15 px-3.5 py-3">Assigned To</th>
                <th class="px-3.5 py-3 text-center">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr
                v-for="ticket in visibleTickets"
                :key="ticket.id"
                class="text-slate-700 transition-colors hover:bg-slate-50"
              >
                <td class="border-r border-slate-200 px-3.5 py-2.5 font-mono font-semibold text-[#233D4C]">
                  {{ ticket.ticket_number }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2 text-center">
                  <div v-if="ticket.attachments && ticket.attachments.length > 0 && ticket.attachments[0].url" class="mx-auto h-8 w-10 cursor-pointer overflow-hidden rounded-md border border-slate-300 bg-slate-100 transition hover:ring-2 hover:ring-orange-400" @click="viewImage(ticket.attachments[0].url)">
                    <img
                      :src="ticket.attachments[0].thumbnail_url || ticket.attachments[0].url"
                      alt="Ticket attachment"
                      class="h-full w-full object-cover"
                      width="40"
                      height="32"
                      decoding="async"
                      :loading="(ticket.attachments[0].thumbnail_url || ticket.attachments[0].url) === firstImageUrl ? 'eager' : 'lazy'"
                      :fetchpriority="(ticket.attachments[0].thumbnail_url || ticket.attachments[0].url) === firstImageUrl ? 'high' : 'auto'"
                    />
                  </div>
                  <div v-else class="mx-auto flex h-8 w-10 items-center justify-center rounded-md border border-slate-200 bg-slate-100 text-slate-400">-</div>
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 font-semibold text-slate-900">{{ ticket.title }}</td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">{{ ticket.creator?.name || '-' }}</td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 font-mono text-slate-500">{{ formatDateTime(ticket.created_at) }}</td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">
                  <span :class="getStatusClass(ticket.status)">
                    {{ ticket.status.replace(/_/g, ' ').toUpperCase() }}
                  </span>
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 font-mono" :class="getDeadlineColorClass(ticket.deadline)">
                  {{ ticket.deadline ? new Date(ticket.deadline).toLocaleDateString() : '-' }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 font-mono" :class="getResolveDeadlineColorClass(ticket.resolve_deadline)">
                  {{ ticket.resolve_deadline ? new Date(ticket.resolve_deadline).toLocaleDateString() : '-' }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">
                  <span class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                    {{ ticket.department?.name || '-' }}
                  </span>
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">{{ ticket.assignee?.name || '-' }}</td>
                <td class="px-3.5 py-2.5 text-center">
                  <Link :href="`/tickets/${ticket.id}`" class="font-semibold text-orange-600 hover:text-orange-700">View</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="space-y-3 lg:hidden">
          <div
            v-for="ticket in visibleTickets"
            :key="ticket.id"
            class="rounded-lg border border-slate-200 bg-white p-4 text-slate-800 shadow-sm"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="text-xs font-mono text-slate-500">{{ ticket.ticket_number }}</div>
                <div class="truncate font-semibold text-slate-900">{{ ticket.title }}</div>
              </div>
              <span :class="getStatusClass(ticket.status)">
                {{ ticket.status.replace(/_/g, ' ').toUpperCase() }}
              </span>
            </div>

            <div class="mt-3 grid grid-cols-[48px_1fr] gap-3">
              <div>
                <div v-if="ticket.attachments && ticket.attachments.length > 0 && ticket.attachments[0].url" class="cursor-pointer">
                  <img
                    :src="ticket.attachments[0].thumbnail_url || ticket.attachments[0].url"
                    alt="Ticket attachment"
                    class="h-12 w-12 rounded border border-slate-200 object-cover"
                    width="48"
                    height="48"
                    decoding="async"
                    :loading="(ticket.attachments[0].thumbnail_url || ticket.attachments[0].url) === firstImageUrl ? 'eager' : 'lazy'"
                    :fetchpriority="(ticket.attachments[0].thumbnail_url || ticket.attachments[0].url) === firstImageUrl ? 'high' : 'auto'"
                    @click="viewImage(ticket.attachments[0].url)"
                  />
                </div>
                <div v-else class="flex h-12 w-12 items-center justify-center rounded border border-slate-200 bg-slate-100 text-xs text-slate-400">-</div>
              </div>

              <div class="space-y-1 text-sm">
                <div><span class="text-slate-500">Requested By:</span> {{ ticket.creator?.name || '-' }}</div>
                <div><span class="text-slate-500">Created At:</span> {{ formatDateTime(ticket.created_at) }}</div>
                <div><span class="text-slate-500">Department:</span> {{ ticket.department?.name || '-' }}</div>
                <div><span class="text-slate-500">Assigned To:</span> {{ ticket.assignee?.name || '-' }}</div>
                <div :class="getDeadlineColorClass(ticket.deadline)">
                  <span class="text-slate-500">Deadline:</span>
                  {{ ticket.deadline ? new Date(ticket.deadline).toLocaleDateString() : '-' }}
                </div>
                <div :class="getResolveDeadlineColorClass(ticket.resolve_deadline)">
                  <span class="text-slate-500">Resolve Deadline:</span>
                  {{ ticket.resolve_deadline ? new Date(ticket.resolve_deadline).toLocaleDateString() : '-' }}
                </div>
              </div>
            </div>

            <div class="mt-3 flex justify-end">
              <Link :href="`/tickets/${ticket.id}`" class="font-semibold text-orange-600 hover:text-orange-700">View ticket</Link>
            </div>
          </div>
        </div>

        <div v-if="filteredTickets.length === 0" class="px-4 py-10 text-center text-sm text-slate-500">
          No tickets found.
        </div>

        <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between">
          <div>
            Showing {{ displayFrom }} to {{ displayTo }} of {{ filteredTickets.length }} tickets
          </div>
          <Pagination variant="light" :paginator="localPaginator" :onPageChange="goToPage" />
        </div>
      </div>

      <!-- Image Preview Modal -->
      <div v-if="showImageModal" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80" @click="showImageModal = false">
        <div class="max-w-3xl" @click.stop>
          <img :src="previewImage" class="max-h-screen w-auto" />
        </div>
      </div>

      <CreateTicketModal
        :show="showCreateModal"
        :departments="createDepartments"
        @close="showCreateModal = false"
      />
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive, computed, toRef, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import Pagination from '@/Components/Pagination.vue';
import CreateTicketModal from '@/Components/Tickets/CreateTicketModal.vue';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';

const props = defineProps({
  tickets: Array,
  departments: Array,
  createDepartments: Array,
  filters: Object 
});

const statusOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'Open', label: 'Open' },
  { value: 'In Progress', label: 'In Progress' },
  { value: 'On Hold', label: 'On Hold' },
  { value: 'Resolved', label: 'Resolved' },
  { value: 'Closed', label: 'Closed' },
];

const tickets = computed(() => props.tickets || []);
const currentPage = ref(Number(props.filters?.page) || 1);
const PAGE_SIZE = 10;
const firstImageUrl = computed(() => {
  for (const ticket of visibleTickets.value) {
    const attachment = ticket.attachments?.[0];
    const url = attachment?.thumbnail_url || attachment?.url;
    if (url) return url;
  }

  return null;
});

const filters = reactive({
  search: props.filters.search || '',
  status: props.filters.status || '',
  department_id: props.filters.department_id || '',
});
const debouncedSearch = useDebouncedValue(toRef(filters, 'search'));
const filteredTickets = computed(() => {
  const search = debouncedSearch.value.trim().toLowerCase();
  const status = filters.status.trim().toLowerCase().replace(/_/g, ' ');
  const departmentId = String(filters.department_id || '');

  return tickets.value.filter((ticket) => {
    const matchesSearch = !search || [
      ticket.ticket_number,
      ticket.title,
      ticket.description,
      ticket.creator?.name,
    ].some((value) => String(value || '').toLowerCase().includes(search));
    const matchesStatus = !status || String(ticket.status || '').toLowerCase().replace(/_/g, ' ') === status;
    const matchesDepartment = !departmentId || String(ticket.department_id || '') === departmentId;

    return matchesSearch && matchesStatus && matchesDepartment;
  });
});
const pageCount = computed(() => Math.max(1, Math.ceil(filteredTickets.value.length / PAGE_SIZE)));
const visibleTickets = computed(() => filteredTickets.value.slice(
  (currentPage.value - 1) * PAGE_SIZE,
  currentPage.value * PAGE_SIZE,
));
const localPaginator = computed(() => ({
  current_page: currentPage.value,
  last_page: pageCount.value,
}));
const displayFrom = computed(() => filteredTickets.value.length ? (currentPage.value - 1) * PAGE_SIZE + 1 : 0);
const displayTo = computed(() => Math.min(currentPage.value * PAGE_SIZE, filteredTickets.value.length));

watch([debouncedSearch, () => filters.status, () => filters.department_id], () => {
  currentPage.value = 1;
});
watch(pageCount, (lastPage) => {
  if (currentPage.value > lastPage) currentPage.value = lastPage;
}, { immediate: true });

const showImageModal = ref(false);
const showCreateModal = ref(false);
const previewImage = ref('');

function resetFilters() {
  filters.search = '';
  filters.status = '';
  filters.department_id = '';
  currentPage.value = 1;
}

function clearSearch() {
  filters.search = '';
  currentPage.value = 1;
}

function goToPage(pageNum) {
  if (pageNum < 1 || pageNum > pageCount.value || pageNum === currentPage.value) return;
  currentPage.value = pageNum;
}

function getStatusClass(status) {
  const colors = {
    open: 'bg-sky-50 text-sky-700 border-sky-200',
    'in progress': 'bg-amber-50 text-amber-700 border-amber-200',
    'on hold': 'bg-orange-50 text-orange-700 border-orange-200',
    resolved: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    closed: 'bg-slate-100 text-slate-700 border-slate-200',
  };
  const normalizedStatus = String(status || '').replace(/_/g, ' ').toLowerCase();
  return `inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-bold tracking-wide ${colors[normalizedStatus] || 'border-slate-200 bg-slate-100 text-slate-700'}`;
}

function getDeadlineColorClass(deadline) {
  if (!deadline) return '';
  const today = new Date();
  const deadlineDate = new Date(deadline);
  const daysLeft = Math.ceil((deadlineDate - today) / (1000 * 60 * 60 * 24));
  
  if (daysLeft < 0) return 'font-semibold text-rose-700';
  if (daysLeft <= 2) return 'font-semibold text-amber-700';
  return 'text-emerald-700';
}

function getResolveDeadlineColorClass(deadline) {
  return getDeadlineColorClass(deadline);
}

function formatDateTime(value) {
  if (!value) return '-';

  return new Date(value).toLocaleString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function viewImage(imageSrc) {
  previewImage.value = imageSrc;
  showImageModal.value = true;
}
</script>

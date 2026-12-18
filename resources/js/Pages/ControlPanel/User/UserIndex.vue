<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800" style="zoom: 0.8">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto flex max-w-[1900px] flex-wrap items-center justify-between gap-4 px-4 py-4 lg:px-6">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <Users class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Control Panel - Users</h1>
              <p class="mt-0.5 text-sm text-slate-500">Kelola akun dan akses pengguna.</p>
            </div>
          </div>
          <div class="flex items-center gap-4">
            <div class="text-sm text-slate-500">
              Total: <span class="font-semibold text-slate-800">{{ filteredUsers.length }}</span> / {{ users.length }} user
            </div>
            <Link href="/control-panel/user/create" class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600">
              Add User
            </Link>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <div v-if="$page.props.flash?.success" class="rounded-xl border border-emerald-300 bg-emerald-100 px-4 py-3 text-sm text-emerald-700">
          {{ $page.props.flash.success }}
        </div>
        <div v-if="$page.props.errors?.error" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
          {{ $page.props.errors.error }}
        </div>

        <section class="grid grid-cols-1 items-end gap-3 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-sm md:grid-cols-12">
          <div class="min-w-0 md:col-span-6">
            <label for="user-search" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Search</label>
            <div class="relative">
              <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input
                id="user-search"
                v-model="searchInput"
                type="search"
                placeholder="Cari nama, email, atau account..."
                class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 py-2 pl-9 pr-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25"
              />
            </div>
          </div>
          <div class="min-w-0 md:col-span-2">
            <label for="user-status" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</label>
            <select id="user-status" v-model="statusFilter" class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25">
              <option value="">All Status</option>
              <option value="active">Active</option>
              <option value="deactivated">Deactivated</option>
            </select>
          </div>
          <div class="min-w-0 md:col-span-4">
            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Department</label>
            <SearchableSelect
              v-model="departmentFilter"
              variant="light"
              :options="departments"
              option-value="id"
              option-label="name"
              placeholder="All Departments"
              empty-label="All Departments"
              input-class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 px-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
              button-class="border-slate-300"
              menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
              option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
            />
          </div>
        </section>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <div class="space-y-3 p-4 lg:hidden">
            <div v-for="(user, index) in visibleUsers" :key="user.id" class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
              <div class="mb-3 flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <div class="text-xs text-slate-400">#{{ (userPage - 1) * PAGE_SIZE + index + 1 }}</div>
                  <div class="truncate text-base font-semibold text-slate-800">{{ user.account }}</div>
                  <div class="mt-1 break-all text-sm text-slate-600">{{ user.email }}</div>
                </div>
                <span :class="user.status === 'active' ? 'bg-emerald-200 text-emerald-800' : 'bg-rose-100 text-rose-700'" class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold">
                  {{ user.status }}
                </span>
              </div>
              <dl class="space-y-1.5 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Department</dt><dd class="text-right text-slate-800">{{ user.department?.name || '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Position</dt><dd class="text-right text-slate-800">{{ user.position?.name || '-' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Admin</dt><dd :class="user.is_admin ? 'font-semibold text-amber-600' : 'text-slate-700'">{{ user.is_admin ? 'Yes' : 'No' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Created</dt><dd class="text-right text-slate-800">{{ formatDate(user.created_date) }}</dd></div>
              </dl>
              <div class="mt-4 flex flex-wrap gap-2">
                <button v-if="canCreateLoginLink" @click="createLoginLink(user)" :disabled="creatingLinkFor === user.id || user.status !== 'active'" class="inline-flex items-center justify-center rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-50">
                  {{ creatingLinkFor === user.id ? 'Creating...' : 'Login as' }}
                </button>
                <Link :href="`/control-panel/user/${user.id}/edit`" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Edit</Link>
                <button @click="deleteUser(user)" class="inline-flex items-center justify-center rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Delete</button>
              </div>
            </div>
            <div v-if="filteredUsers.length === 0" class="rounded-lg border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500">No users found.</div>
          </div>

          <div class="hidden overflow-x-auto lg:block">
            <table class="w-full border-collapse text-sm">
              <thead>
                <tr class="bg-blue-800 text-left text-xs font-bold uppercase tracking-wider text-white">
                  <th class="border-b border-slate-200 px-4 py-3">#</th>
                  <th class="border-b border-slate-200 px-4 py-3">Account</th>
                  <th class="border-b border-slate-200 px-4 py-3">Email</th>
                  <th class="border-b border-slate-200 px-4 py-3">Department</th>
                  <th class="border-b border-slate-200 px-4 py-3">Position</th>
                  <th class="border-b border-slate-200 px-4 py-3">Status</th>
                  <th class="border-b border-slate-200 px-4 py-3">Admin</th>
                  <th class="border-b border-slate-200 px-4 py-3">Created</th>
                  <th class="border-b border-slate-200 px-4 py-3">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="(user, index) in visibleUsers" :key="user.id" class="transition hover:bg-slate-50/80">
                  <td class="px-4 py-3 text-slate-500">{{ (userPage - 1) * PAGE_SIZE + index + 1 }}</td>
                  <td class="px-4 py-3">
                    <div class="flex min-w-36 items-center justify-between gap-3">
                      <span class="font-medium text-slate-800">{{ user.account }}</span>
                      <button
                        v-if="canCreateLoginLink"
                        type="button"
                        :disabled="creatingLinkFor === user.id || user.status !== 'active'"
                        class="shrink-0 text-xs font-semibold text-amber-700 underline decoration-amber-300 underline-offset-2 hover:text-amber-800 disabled:cursor-not-allowed disabled:opacity-50"
                        :title="user.status === 'active' ? `Create temporary login link for ${user.account}` : 'Only active users can be selected'"
                        @click="createLoginLink(user)"
                      >
                        {{ creatingLinkFor === user.id ? 'Creating...' : 'Login as' }}
                      </button>
                    </div>
                  </td>
                  <td class="px-4 py-3 text-slate-700">{{ user.email }}</td>
                  <td class="px-4 py-3 text-slate-700">{{ user.department?.name || '-' }}</td>
                  <td class="px-4 py-3 text-slate-700">{{ user.position?.name || '-' }}</td>
                  <td class="px-4 py-3">
                    <span :class="user.status === 'active' ? 'bg-emerald-200 text-emerald-800' : 'bg-rose-100 text-rose-700'" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold">
                      {{ user.status }}
                    </span>
                  </td>
                  <td class="px-4 py-3">
                    <span :class="user.is_admin ? 'font-semibold text-amber-700' : 'text-slate-500'">{{ user.is_admin ? 'Yes' : 'No' }}</span>
                  </td>
                  <td class="px-4 py-3 text-slate-600">{{ formatDate(user.created_date) }}</td>
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                      <Link :href="`/control-panel/user/${user.id}/edit`" class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-700 transition hover:bg-slate-100" title="Edit" :aria-label="`Edit ${user.account}`">
                        <Pencil class="h-4 w-4" aria-hidden="true" />
                      </Link>
                      <button @click="deleteUser(user)" class="inline-flex items-center justify-center rounded-lg border border-rose-200 p-2 text-rose-700 transition hover:bg-rose-50" title="Delete" :aria-label="`Delete ${user.account}`">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                      </button>
                    </div>
                  </td>
                </tr>
                <tr v-if="filteredUsers.length === 0">
                  <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">No users found.</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-xs text-slate-400">
            <span>Menampilkan {{ visibleUsers.length }} dari {{ filteredUsers.length }} hasil · {{ users.length }} user tersimpan.</span>
            <div v-if="userPageCount > 1" class="flex items-center gap-2">
              <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="userPage === 1" @click="userPage--">Sebelumnya</button>
              <span>Halaman {{ userPage }} / {{ userPageCount }}</span>
              <button type="button" class="rounded border border-slate-200 px-2.5 py-1.5 disabled:opacity-40" :disabled="userPage === userPageCount" @click="userPage++">Berikutnya</button>
            </div>
          </div>
        </div>
      </main>
    </div>

    <div v-if="loginAsUrl" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" @click.self="closeLoginLink">
      <section role="dialog" aria-modal="true" aria-labelledby="login-as-title" class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-4 bg-[#203c4a] px-6 py-5 text-white">
          <div>
            <h2 id="login-as-title" class="text-lg font-bold">Temporary login link created</h2>
            <p class="mt-1 text-sm text-slate-300">One-time use - expires in 5 minutes</p>
          </div>
          <button type="button" aria-label="Close" class="rounded-lg p-2 text-slate-300 transition hover:bg-white/10 hover:text-white" @click="closeLoginLink">
            <X class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>
        <div class="p-5 sm:p-6">
          <p class="text-sm leading-6 text-slate-600">Copy this link, open an Incognito window, and paste it there. The link shows a confirmation page before signing in.</p>
          <input ref="loginLinkInput" :value="loginAsUrl" readonly class="mt-3 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/25" @focus="$event.target.select()" />
          <div class="mt-4 flex justify-end">
            <button type="button" class="rounded-xl bg-orange-500 px-4 py-2 text-sm font-bold text-white transition hover:bg-orange-600" @click="copyLoginLink">
              {{ copied ? 'Copied' : 'Copy link' }}
            </button>
          </div>
        </div>
      </section>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { Pencil, Search, Trash2, Users, X } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';

const props = defineProps({
  users: { type: [Array, Object], default: () => [] },
  filters: { type: Object, default: () => ({}) },
  departments: { type: Array, default: () => [] },
  canCreateLoginLink: { type: Boolean, default: false },
});

const PAGE_SIZE = 15;
const users = computed(() => Array.isArray(props.users) ? props.users : (props.users?.data || []));
const page = usePage();
const creatingLinkFor = ref(null);
const loginAsUrl = ref('');
const copied = ref(false);
const loginLinkInput = ref(null);

const searchInput = ref(props.filters?.search || '');
const debouncedSearch = useDebouncedValue(searchInput, 250);
const statusFilter = ref(props.filters?.status || '');
const departmentFilter = ref(props.filters?.department_id || '');
const userPage = ref(1);

const departments = props.departments || [];

const filteredUsers = computed(() => {
  const search = String(debouncedSearch.value || '').trim().toLowerCase();
  return users.value.filter((user) => {
    const matchesSearch = !search || [
      user.name,
      user.account,
      user.email,
      user.department?.name,
      user.position?.name,
    ].some((value) => String(value || '').toLowerCase().includes(search));
    return matchesSearch
      && (!statusFilter.value || user.status === statusFilter.value)
      && (!departmentFilter.value || String(user.department_id || user.department?.id || '') === String(departmentFilter.value));
  });
});

const userPageCount = computed(() => Math.max(1, Math.ceil(filteredUsers.value.length / PAGE_SIZE)));
const visibleUsers = computed(() => filteredUsers.value.slice((userPage.value - 1) * PAGE_SIZE, userPage.value * PAGE_SIZE));

watch([debouncedSearch, statusFilter, departmentFilter], () => {
  userPage.value = 1;
});

function createLoginLink(user) {
  creatingLinkFor.value = user.id;
  router.post(`/control-panel/user/${user.id}/temporary-login-link`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      loginAsUrl.value = page.props.flash?.login_as_url || '';
      copied.value = false;
    },
    onFinish: () => {
      creatingLinkFor.value = null;
    },
  });
}

async function copyLoginLink() {
  try {
    await navigator.clipboard.writeText(loginAsUrl.value);
    copied.value = true;
  } catch {
    loginLinkInput.value?.focus();
    loginLinkInput.value?.select();
  }
}

function closeLoginLink() {
  loginAsUrl.value = '';
  copied.value = false;
}

function formatDate(date) {
  if (!date) return '-';
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
}

async function deleteUser(user) {
  const ok = await swalConfirm({
    title: 'Delete User',
    text: `Are you sure you want to delete ${user.name || user.account}?`,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#dc2626',
  });
  if (!ok) return;

  router.delete(`/control-panel/user/${user.id}`);
}
</script>

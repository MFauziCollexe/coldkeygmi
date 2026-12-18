<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800" style="zoom: 0.8">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto flex max-w-[1900px] flex-wrap items-center justify-between gap-4 px-4 py-4 lg:px-6">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <SlidersHorizontal class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Control Panel - Modul Control</h1>
              <p class="mt-0.5 text-sm text-slate-500">Atur permission modul per user.</p>
            </div>
          </div>
          <button
            type="button"
            @click="save"
            :disabled="saving"
            class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] px-4 py-6 lg:px-6">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
          <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-4">
            <div class="border-b border-slate-200 px-4 py-4">
              <h3 class="text-sm font-bold text-slate-800">Pilih User</h3>
              <p class="mt-0.5 text-xs text-slate-500">Pilih user untuk mengatur permission.</p>
              <div class="relative mt-3">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                <input
                  v-model="userFilter"
                  type="search"
                  placeholder="Cari nama atau email..."
                  class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 py-2 pl-9 pr-3 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/25"
                />
              </div>
            </div>
            <div class="max-h-[560px] space-y-2 overflow-auto p-3">
              <button
                v-for="u in pagedUsers"
                :key="u.id"
                type="button"
                @click="selectUser(u)"
                :class="[
                  'w-full rounded-xl border px-4 py-3 text-left transition',
                  selectedUser && selectedUser.id === u.id
                    ? 'border-orange-300 bg-orange-50 ring-1 ring-orange-200'
                    : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'
                ]"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <div class="truncate text-sm font-semibold" :class="selectedUser && selectedUser.id === u.id ? 'text-orange-800' : 'text-slate-800'">{{ u.name || '-' }}</div>
                    <div class="mt-0.5 truncate text-xs text-slate-500">{{ u.email || '-' }}</div>
                  </div>
                  <span v-if="selectedUser && selectedUser.id === u.id" class="shrink-0 rounded-full bg-orange-500 px-2 py-0.5 text-[10px] font-bold text-white">Dipilih</span>
                </div>
              </button>
              <div v-if="pagedUsers.length === 0" class="px-3 py-10 text-center text-sm text-slate-500">User tidak ditemukan.</div>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">
              <Pagination :paginator="userPaginator" :onPageChange="setUserPage" />
            </div>
          </section>

          <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-8">
            <div class="border-b border-slate-200 px-4 py-4">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h3 class="text-sm font-bold text-slate-800">Permission Modul</h3>
                  <p class="mt-0.5 text-xs text-slate-500">
                    User: <span class="font-semibold text-orange-700">{{ selectedUser ? (selectedUser.name || '-') : 'Belum dipilih' }}</span>
                  </p>
                </div>
                <div class="text-xs text-slate-500">
                  <span class="font-semibold text-slate-700">{{ selectedPermissions.length }}</span> permission aktif
                </div>
              </div>
            </div>

            <div v-if="!selectedUser" class="px-6 py-16 text-center text-sm text-slate-500">
              Pilih user terlebih dahulu untuk mengatur permission.
            </div>

            <div v-else class="max-h-[640px] space-y-3 overflow-auto p-4">
              <div v-if="loadingPermissions" class="px-3 py-10 text-center text-sm text-slate-500">Memuat permission...</div>
              <div
                v-for="group in modulesList"
                v-else
                :key="group.key"
                class="rounded-xl border border-slate-200 bg-slate-50/40 p-4"
              >
                <label class="flex cursor-pointer items-center gap-3">
                  <input type="checkbox" :checked="hasPermission(group.key)" @change="onToggle(group, $event.target.checked)" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/30" />
                  <span class="text-sm font-bold text-slate-800">{{ group.label }}</span>
                </label>

                <div v-if="group.children && group.children.length" class="mt-3 space-y-2 pl-7">
                  <div v-for="child in group.children" :key="child.key">
                    <label class="flex cursor-pointer items-center gap-3">
                      <input type="checkbox" :checked="hasPermission(child.key)" @change="onToggle(child, $event.target.checked)" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/30" />
                      <span class="text-sm font-medium text-slate-700">{{ child.label }}</span>
                    </label>
                    <div v-if="child.children" class="mt-2 space-y-2 pl-7">
                      <div v-for="sub in child.children" :key="sub.key">
                        <label class="flex cursor-pointer items-center gap-3">
                          <input type="checkbox" :checked="hasPermission(sub.key)" @change="onToggle(sub, $event.target.checked)" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/30" />
                          <span class="text-sm text-slate-700">{{ sub.label }}</span>
                        </label>
                        <div v-if="sub.children && sub.children.length" class="mt-2 space-y-2 pl-7">
                          <div v-for="leaf in sub.children" :key="leaf.key">
                            <label class="flex cursor-pointer items-center gap-3">
                              <input type="checkbox" :checked="hasPermission(leaf.key)" @change="onToggle(leaf, $event.target.checked)" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/30" />
                              <span class="text-sm text-slate-600">{{ leaf.label }}</span>
                            </label>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>
        </div>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import modules from '@/Config/modules.js';
import Pagination from '@/Components/Pagination.vue';
import Swal from 'sweetalert2';
import { Search, SlidersHorizontal } from 'lucide-vue-next';

const props = defineProps({ users: Array, modules: Object });
const users = props.users || [];

const modulesList = props.modules || modules;

const selectedUser = ref(null);
const selectedPermissions = ref([]);
const loadingPermissions = ref(false);
const saving = ref(false);

const userFilter = ref('');
const userPage = ref(1);
const userPerPage = 8;
const userLastPage = computed(() => Math.max(1, Math.ceil(filteredUsers.value.length / userPerPage)));
const userPaginator = computed(() => ({ current_page: userPage.value, last_page: userLastPage.value }));

const filteredUsers = computed(() => {
  if (!userFilter.value) return users;
  const q = userFilter.value.toLowerCase();
  return users.filter(u => ((u.name || '').toLowerCase().includes(q) || (u.email || '').toLowerCase().includes(q)));
});

const pagedUsers = computed(() => {
  const start = (userPage.value - 1) * userPerPage;
  return filteredUsers.value.slice(start, start + userPerPage);
});

function setUserPage(page) {
  const next = Math.min(Math.max(1, Number(page || 1)), userLastPage.value);
  userPage.value = next;
}

async function selectUser(u) {
  selectedUser.value = u;
  loadingPermissions.value = true;
  try {
    const res = await fetch(`/control-panel/module-control/user/${u.id}`);
    if (!res.ok) {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'Gagal mengambil permissions: ' + res.status + '. Cek console untuk detail.',
        confirmButtonColor: '#dc2626'
      });
      selectedPermissions.value = [];
      return;
    }

    const data = await res.json();
    selectedPermissions.value = Array.isArray(data.permissions) ? data.permissions.map(p => p.replace(/\./g, '_')) : [];
  } catch (e) {
    selectedPermissions.value = [];
  } finally {
    loadingPermissions.value = false;
  }
}

async function save() {
  if (!selectedUser.value) {
    Swal.fire({
      icon: 'warning',
      title: 'Alert',
      text: 'Pilih user terlebih dahulu',
      confirmButtonColor: '#f97316'
    });
    return;
  }
  const normalized = selectedPermissions.value.map(k => k.replace(/\./g, '_'));
  saving.value = true;
  try {
    const response = await fetch('/control-panel/module-control/save', {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
      },
      body: JSON.stringify({
        user_id: selectedUser.value.id,
        permissions: normalized,
      }),
    });
    const result = await response.json();

    if (!response.ok) {
      const validationMessage = Object.values(result.errors || {}).flat()[0];
      throw new Error(validationMessage || result.message || 'Gagal menyimpan permission.');
    }

    Swal.fire({
      icon: 'success',
      title: 'Berhasil',
      text: result.message || 'Permission berhasil disimpan.',
      timer: 1600,
      showConfirmButton: false,
    });
  } catch (error) {
    Swal.fire({
      icon: 'error',
      title: 'Gagal menyimpan',
      text: error.message || 'Terjadi kesalahan saat menyimpan permission.',
      confirmButtonColor: '#dc2626',
    });
  } finally {
    saving.value = false;
  }
}

function hasPermission(key) {
  const normKey = key.replace(/\./g, '_');
  if (selectedPermissions.value.includes(normKey)) return true;
  const node = findNodeByKey(key, modulesList);
  if (!node) return false;
  const descendants = collectDescendants(node);
  return descendants.some(k => selectedPermissions.value.includes(k.replace(/\./g, '_')));
}

function findNodeByKey(key, list) {
  for (const node of list) {
    if (node.key === key) return node;
    if (node.children) {
      const found = findNodeByKey(key, node.children);
      if (found) return found;
    }
  }
  return null;
}

function collectDescendants(node) {
  let keys = [];
  if (node.children && node.children.length) {
    for (const c of node.children) {
      keys.push(c.key);
      keys = keys.concat(collectDescendants(c));
    }
  }
  return keys;
}

function onToggle(node, checked) {
  const keys = [node.key].concat(collectDescendants(node));
  const normalizedKeys = keys.map(k => k.replace(/\./g, '_'));
  if (checked) {
    for (const k of normalizedKeys) {
      if (!selectedPermissions.value.includes(k)) selectedPermissions.value.push(k);
    }
  } else {
    selectedPermissions.value = selectedPermissions.value.filter(x => !normalizedKeys.includes(x));
  }
}
</script>

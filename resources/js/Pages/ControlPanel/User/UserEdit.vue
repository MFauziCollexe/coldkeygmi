<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800" style="zoom: 0.8">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto flex max-w-[1900px] flex-wrap items-center justify-between gap-4 px-4 py-4 lg:px-6">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <UserCog class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Control Panel - Edit User</h1>
              <p class="mt-0.5 text-sm text-slate-500">Perbarui data akun user.</p>
            </div>
          </div>
          <Link href="/control-panel/user" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100">
            Back to List
          </Link>
        </div>
      </header>

      <main class="mx-auto max-w-4xl px-4 py-6 lg:px-6">
        <form @submit.prevent="submit" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <h2 class="font-bold text-slate-800">Informasi User</h2>
            <p class="mt-1 text-sm text-slate-500">Perbarui data akun di bawah ini.</p>
          </div>

          <div class="space-y-5 p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <label class="block text-sm font-medium text-slate-700">
                Name <span class="text-rose-500">*</span>
                <input v-model="form.name" type="text" class="form-input mt-1" required />
                <span v-if="errors?.name" class="form-error">{{ errors.name }}</span>
              </label>

              <label class="block text-sm font-medium text-slate-700">
                Account <span class="text-rose-500">*</span>
                <input v-model="form.account" type="text" class="form-input mt-1" required />
                <span v-if="errors?.account" class="form-error">{{ errors.account }}</span>
              </label>

              <label class="block text-sm font-medium text-slate-700">
                Email <span class="text-rose-500">*</span>
                <input v-model="form.email" type="email" class="form-input mt-1" required />
                <span v-if="errors?.email" class="form-error">{{ errors.email }}</span>
              </label>

              <label class="block text-sm font-medium text-slate-700">
                Password <span class="text-xs font-normal text-slate-400">(leave blank to keep current)</span>
                <input v-model="form.password" type="password" class="form-input mt-1" />
                <span v-if="errors?.password" class="form-error">{{ errors.password }}</span>
              </label>

              <label class="block text-sm font-medium text-slate-700">
                Status <span class="text-rose-500">*</span>
                <select v-model="form.status" class="form-input mt-1" required>
                  <option value="active">Active</option>
                  <option value="deactivated">Deactivated</option>
                </select>
                <span v-if="errors?.status" class="form-error">{{ errors.status }}</span>
              </label>

              <div class="block text-sm font-medium text-slate-700">
                <span class="mb-1 block">Department</span>
                <SearchableSelect
                  v-model="form.department_id"
                  variant="light"
                  :options="departments"
                  option-value="id"
                  option-label="name"
                  placeholder="Select Department"
                  empty-label="Select Department"
                  input-class="h-[42px] w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/25"
                  button-class="border-slate-300"
                  menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
                  option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-sm hover:bg-slate-50"
                  @update:modelValue="onDepartmentChange"
                />
                <span v-if="errors?.department_id" class="form-error">{{ errors.department_id }}</span>
              </div>

              <div class="block text-sm font-medium text-slate-700 sm:col-span-2">
                <span class="mb-1 block">Position</span>
                <SearchableSelect
                  v-model="form.position_id"
                  variant="light"
                  :options="filteredPositions"
                  option-value="id"
                  option-label="name"
                  placeholder="Select Position"
                  empty-label="Select Position"
                  input-class="h-[42px] w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-800 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/25"
                  button-class="border-slate-300"
                  menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
                  option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-sm hover:bg-slate-50"
                />
                <span v-if="errors?.position_id" class="form-error">{{ errors.position_id }}</span>
              </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
              <label class="flex cursor-pointer items-start gap-3">
                <input v-model="form.is_customer_user" type="checkbox" class="mt-1 h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/30" />
                <span>
                  <span class="text-sm font-semibold text-slate-800">Akun customer</span>
                  <span class="mt-1 block text-xs leading-5 text-slate-500">
                    Centang untuk membatasi akses ke customer yang ditugaskan. Jika tidak dicentang, user internal dapat mengakses semua customer.
                  </span>
                </span>
              </label>
            </div>

            <div v-if="form.is_customer_user">
              <CustomerMultiSelect v-model="form.customer_ids" :options="customers" :error="customerSelectionError" />
              <p v-if="form.customer_ids.length === 0" class="mt-2 text-sm text-amber-700">
                Belum ada customer ditugaskan. User ini tidak akan dapat mengakses customer sampai assignment ditambahkan.
              </p>
            </div>

            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
              <input v-model="form.is_admin" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500/30" />
              <span class="text-sm font-medium text-slate-700">Is Admin</span>
            </label>
          </div>

          <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
            <Link href="/control-panel/user" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
              Cancel
            </Link>
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600">
              Update User
            </button>
          </div>
        </form>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { UserCog } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import CustomerMultiSelect from '@/Components/CustomerMultiSelect.vue';

const props = defineProps({
  user: Object,
  departments: Array,
  positions: Array,
  customers: Array,
  errors: Object,
});

const userData = props.user || {};
const departments = props.departments || [];
const positions = props.positions || [];
const customers = props.customers || [];
const customerSelectionError = computed(() => {
  if (props.errors?.customer_ids) return props.errors.customer_ids;
  return Object.entries(props.errors || {}).find(([key]) => key.startsWith('customer_ids.'))?.[1] || '';
});

const form = reactive({
  name: userData.name || '',
  account: userData.account || '',
  email: userData.email || '',
  password: '',
  status: userData.status || 'active',
  department_id: userData.department_id || userData.department?.id || '',
  position_id: userData.position_id || userData.position?.id || '',
  customer_ids: (userData.customers || []).map((customer) => Number(customer.id)),
  is_admin: userData.is_admin || false,
  is_customer_user: userData.is_customer_user || false,
});

const filteredPositions = computed(() => {
  if (!form.department_id) return positions;
  return positions.filter((p) => p.department_id === form.department_id);
});

function onDepartmentChange() {
  form.position_id = '';
}

function submit() {
  router.put(`/control-panel/user/${userData.id}`, form);
}
</script>

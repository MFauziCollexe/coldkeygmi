<template>
  <Head title="Master Data Inventaris IT" />
  <AppLayout>
    <div class="inventory-master-page min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-slate-50 text-slate-800">
        <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 lg:px-8">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <Database :size="24" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Master Data Inventaris IT</h1>
              <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Kelola kategori aset, lokasi/ruangan, dan VLAN/subnet sebagai referensi inventaris.
              </p>
            </div>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] space-y-5 px-4 py-6 lg:px-6">
        <div v-if="flashError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          {{ flashError }}
        </div>
        <div v-else-if="flashSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
          {{ flashSuccess }}
        </div>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="Ringkasan master data">
          <article
            v-for="summary in summaries"
            :key="summary.type"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
          >
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ summary.label }}</p>
                <p class="mt-4 text-3xl font-bold tabular-nums text-slate-800">{{ summary.active }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ summary.total }} master data terdaftar</p>
              </div>
              <span :class="summary.iconClass" class="flex h-10 w-10 items-center justify-center rounded-2xl">
                <component :is="summary.icon" class="h-5 w-5" aria-hidden="true" />
              </span>
            </div>
          </article>
        </section>

        <section class="flex flex-col gap-3 border-b border-slate-200 pb-4 lg:flex-row lg:items-center lg:justify-between">
          <div class="inline-flex w-fit flex-wrap gap-1 rounded-2xl border border-slate-200 bg-white p-1.5" role="tablist" aria-label="Jenis master data">
            <button
              v-for="tab in tabs"
              :key="tab.id"
              type="button"
              role="tab"
              :aria-selected="activeTab === tab.id"
              :class="activeTab === tab.id ? 'bg-[#203c4a] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
              class="rounded-xl px-4 py-3 text-sm font-bold transition"
              @click="activeTab = tab.id"
            >
              {{ tab.label }}
              <span
                class="ml-2 rounded-md px-2 py-1 text-xs"
                :class="activeTab === tab.id ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-500'"
              >
                {{ tabCount(tab.id) }}
              </span>
            </button>
          </div>

          <button
            type="button"
            class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600"
            @click="openCreate"
          >
            <Plus class="mr-1 inline-block h-4 w-4 align-middle" aria-hidden="true" />
            Tambah Master Data
          </button>
        </section>

        <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:grid-cols-[minmax(260px,1.5fr)_minmax(180px,.7fr)]">
          <label class="relative block">
            <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
            <input
              v-model="filters.search"
              type="search"
              placeholder="Cari kode, nama, detail..."
              class="master-control w-full py-3 pl-11 pr-4"
            />
          </label>
          <select v-model="filters.status" class="master-control px-4 py-3">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
          </select>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
              <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th class="px-5 py-4">Jenis</th>
                  <th class="px-5 py-4">Kode / ID</th>
                  <th class="px-5 py-4">Nama / Label</th>
                  <th class="px-5 py-4">Detail &amp; Informasi</th>
                  <th class="px-5 py-4">Pemakaian</th>
                  <th class="px-5 py-4">Status</th>
                  <th class="px-5 py-4 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-if="!visibleMasters.length">
                  <td colspan="7" class="px-5 py-14 text-center">
                    <div class="mx-auto flex max-w-md flex-col items-center">
                      <div class="rounded-full bg-slate-100 p-3 text-slate-400">
                        <Database :size="22" />
                      </div>
                      <p class="mt-3 font-semibold text-slate-700">
                        {{ filters.search || filters.status ? 'Tidak ada data yang cocok.' : 'Belum ada master data.' }}
                      </p>
                      <p class="mt-1 text-sm text-slate-500">
                        {{ filters.search || filters.status ? 'Coba ubah pencarian atau filter status.' : 'Tambahkan kategori aset, lokasi/ruangan, atau VLAN/subnet pertama.' }}
                      </p>
                    </div>
                  </td>
                </tr>
                <tr v-for="row in visibleMasters" :key="`${row.type}-${row.id}`" class="align-top transition hover:bg-orange-50/30">
                  <td class="px-5 py-4">
                    <span :class="typeBadgeClass(row.type)" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold">
                      {{ row.type_label }}
                    </span>
                  </td>
                  <td class="whitespace-nowrap px-5 py-4 font-mono text-sm font-bold text-orange-600">{{ row.code }}</td>
                  <td class="px-5 py-4 font-semibold text-slate-900">{{ row.name }}</td>
                  <td class="max-w-[360px] px-5 py-4 text-slate-600">{{ row.details }}</td>
                  <td class="px-5 py-4">
                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                      {{ row.usage_count }} aset
                    </span>
                  </td>
                  <td class="px-5 py-4">
                    <span
                      :class="row.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                      class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                    >
                      <span :class="row.is_active ? 'bg-emerald-500' : 'bg-slate-400'" class="h-1.5 w-1.5 rounded-full"></span>
                      {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                  <td class="px-5 py-4 text-right">
                    <div class="inline-flex items-center gap-1">
                      <button
                        type="button"
                        class="rounded-full bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200"
                        :aria-label="`Edit ${row.name}`"
                        @click="openEdit(row)"
                      >
                        <Pencil class="mr-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" />
                        Edit
                      </button>
                      <button
                        type="button"
                        class="rounded-full bg-orange-50 px-3 py-2 text-xs font-bold text-orange-600 transition hover:bg-orange-100 disabled:cursor-not-allowed disabled:opacity-50"
                        :aria-label="`Hapus ${row.name}`"
                        :title="row.usage_count ? 'Master data masih digunakan oleh aset.' : 'Hapus master data'"
                        :disabled="row.usage_count > 0"
                        @click="destroy(row)"
                      >
                        <Trash2 class="mr-1 inline-block h-3.5 w-3.5 align-middle" aria-hidden="true" />
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="flex flex-col gap-2 border-t border-slate-100 px-5 py-3 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
            <span>Menampilkan {{ visibleMasters.length }} dari {{ filteredByTab.length }} data</span>
            <span>Master data yang sedang digunakan aset tidak dapat dihapus.</span>
          </div>
        </section>
      </main>

    <div
      v-if="modalOpen"
      class="fixed inset-0 z-[100] flex items-start justify-center overflow-y-auto bg-slate-950/60 p-4 md:items-center"
      @click.self="closeModal"
    >
      <section
        role="dialog"
        aria-modal="true"
        aria-labelledby="master-form-title"
        class="my-3 max-h-[calc(100vh-1.5rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
      >
        <form @submit.prevent="submit">
          <div class="flex items-center justify-between gap-4 rounded-t-2xl bg-[#203c4a] px-6 py-5 text-white">
            <div>
              <h2 id="master-form-title" class="text-lg font-bold">
                {{ editingId ? 'Edit Master Data' : 'Tambah Master Data' }}
              </h2>
              <p class="mt-1 text-sm text-slate-300">
                {{ editingId ? 'Perbarui informasi referensi inventaris.' : 'Pilih jenis master data dan lengkapi informasinya.' }}
              </p>
            </div>
            <button type="button" class="rounded-lg p-2 text-white/70 hover:bg-white/10 hover:text-white" aria-label="Tutup" @click="closeModal">
              <X :size="19" />
            </button>
          </div>

          <div class="space-y-4 px-5 py-5 md:px-6">
            <div>
              <div class="mb-1.5">
                <label for="master-type" class="block text-xs font-bold uppercase tracking-wider text-slate-500">Jenis Master Data</label>
              </div>
              <select id="master-type" v-model="form.type" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" :disabled="Boolean(editingId)">
                <option value="category">Kategori Aset</option>
                <option value="location">Lokasi/Ruangan</option>
                <option value="vlan">VLAN/Subnet</option>
              </select>
              <p v-if="form.errors.type" class="mt-1 text-xs text-rose-600">{{ form.errors.type }}</p>
            </div>

            <div v-if="form.type === 'category'" class="grid gap-4 sm:grid-cols-2">
              <FormField label="Kode Kategori" error="code" :errors="form.errors">
                <input v-model="form.code" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="CAT-CMP" required />
              </FormField>
              <FormField label="Prefix Kode Aset" error="asset_code_prefix" :errors="form.errors">
                <input v-model="form.asset_code_prefix" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="AST-CMP-" required />
              </FormField>
              <FormField label="Nama Kategori" error="name" :errors="form.errors">
                <input v-model="form.name" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Komputer & Laptop" required />
              </FormField>
              <FormField label="Masa Penyusutan (tahun)" error="depreciation_years" :errors="form.errors">
                <input v-model.number="form.depreciation_years" type="number" min="1" max="50" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" required />
              </FormField>
            </div>

            <div v-else-if="form.type === 'location'" class="grid gap-4 sm:grid-cols-2">
              <FormField label="Kode Lokasi" error="code" :errors="form.errors">
                <input v-model="form.code" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="LOC-IT-01" required />
              </FormField>
              <FormField label="Lantai / Zona" error="floor_zone" :errors="form.errors">
                <input v-model="form.floor_zone" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Lantai 1 • Area IT" required />
              </FormField>
              <FormField label="Nama Lokasi / Ruangan" error="name" :errors="form.errors">
                <input v-model="form.name" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Ruang Server & IT" required />
              </FormField>
              <FormField label="PIC Area (opsional)" error="pic_area_label" :errors="form.errors">
                <input v-model="form.pic_area_label" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Nama area, bukan master karyawan" />
              </FormField>
            </div>

            <div v-else class="grid gap-4 sm:grid-cols-2">
              <FormField label="VLAN ID" error="vlan_id" :errors="form.errors">
                <input v-model.number="form.vlan_id" type="number" min="1" max="4094" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="10" required />
              </FormField>
              <FormField label="Nama Segmen" error="segment_name" :errors="form.errors">
                <input v-model="form.segment_name" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Office & Management" required />
              </FormField>
              <FormField label="Subnet (CIDR)" error="subnet_cidr" :errors="form.errors">
                <input v-model="form.subnet_cidr" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-mono" placeholder="10.10.10.0/24" required />
              </FormField>
              <FormField label="Gateway" error="gateway_ip" :errors="form.errors">
                <input v-model="form.gateway_ip" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-mono" placeholder="10.10.10.1" required />
              </FormField>
              <FormField label="DHCP Mulai (opsional)" error="dhcp_start_ip" :errors="form.errors">
                <input v-model="form.dhcp_start_ip" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-mono" placeholder="10.10.10.50" />
              </FormField>
              <FormField label="DHCP Akhir (opsional)" error="dhcp_end_ip" :errors="form.errors">
                <input v-model="form.dhcp_end_ip" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-mono" placeholder="10.10.10.200" />
              </FormField>
              <div class="sm:col-span-2">
                <FormField label="Tujuan / Fungsi" error="purpose" :errors="form.errors">
                  <input v-model="form.purpose" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Perangkat kantor dan manajemen" />
                </FormField>
              </div>
            </div>

            <div>
              <div class="mb-1.5">
                <label for="master-status" class="block text-xs font-bold uppercase tracking-wider text-slate-500">Status</label>
              </div>
              <select id="master-status" v-model="form.is_active" class="master-control w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                <option :value="true">Aktif</option>
                <option :value="false">Nonaktif</option>
              </select>
              <p v-if="form.errors.is_active" class="mt-1 text-xs text-rose-600">{{ form.errors.is_active }}</p>
            </div>
          </div>

          <div class="flex flex-col-reverse gap-2 border-t border-slate-200 px-5 py-4 sm:flex-row sm:justify-end md:px-6">
            <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" @click="closeModal">
              Batal
            </button>
            <button type="submit" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60" :disabled="form.processing">
              {{ form.processing ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Simpan Master Data' }}
            </button>
          </div>
        </form>
      </section>
    </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, defineComponent, h, reactive, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Database, Laptop, MapPin, Network, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { swalConfirm } from '@/Utils/swalConfirm';

const FormField = defineComponent({
  props: {
    label: { type: String, required: true },
    error: { type: String, required: true },
    errors: { type: Object, required: true },
  },
  setup(props, { slots }) {
    return () => h('label', { class: 'block' }, [
      h('span', { class: 'mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500' }, props.label),
      slots.default?.(),
      props.errors[props.error]
        ? h('span', { class: 'mt-1 block text-xs text-rose-600' }, props.errors[props.error])
        : null,
    ]);
  },
});

const props = defineProps({
  masters: { type: Array, default: () => [] },
});
const page = usePage();
const flashError = computed(() => page.props.flash?.error || '');
const flashSuccess = computed(() => page.props.flash?.success || '');

const tabs = [
  { id: 'all', label: 'Semua' },
  { id: 'category', label: 'Kategori Aset' },
  { id: 'location', label: 'Lokasi/Ruangan' },
  { id: 'vlan', label: 'VLAN/Subnet' },
];

const activeTab = ref('all');
const filters = reactive({ search: '', status: '' });
const modalOpen = ref(false);
const editingId = ref(null);
const form = useForm({
  type: 'category',
  code: '',
  asset_code_prefix: '',
  name: '',
  depreciation_years: 4,
  floor_zone: '',
  pic_area_label: '',
  vlan_id: '',
  segment_name: '',
  subnet_cidr: '',
  gateway_ip: '',
  dhcp_start_ip: '',
  dhcp_end_ip: '',
  purpose: '',
  is_active: true,
});

const filteredByTab = computed(() => (
  activeTab.value === 'all'
    ? props.masters
    : props.masters.filter((row) => row.type === activeTab.value)
));

const visibleMasters = computed(() => {
  const search = filters.search.trim().toLocaleLowerCase();

  return filteredByTab.value.filter((row) => {
    const matchesSearch = !search || [row.type_label, row.code, row.name, row.details]
      .some((value) => String(value ?? '').toLocaleLowerCase().includes(search));
    const matchesStatus = !filters.status
      || (filters.status === 'active' ? row.is_active : !row.is_active);

    return matchesSearch && matchesStatus;
  });
});

const summaries = computed(() => [
  {
    type: 'category',
    label: 'Kategori Aset',
    icon: Laptop,
    iconClass: 'bg-orange-50 text-orange-600',
  },
  {
    type: 'location',
    label: 'Lokasi / Ruangan',
    icon: MapPin,
    iconClass: 'bg-sky-50 text-sky-700',
  },
  {
    type: 'vlan',
    label: 'VLAN / Subnet',
    icon: Network,
    iconClass: 'bg-emerald-50 text-emerald-700',
  },
].map((summary) => {
  const records = props.masters.filter((row) => row.type === summary.type);

  return {
    ...summary,
    total: records.length,
    active: records.filter((row) => row.is_active).length,
  };
}));

function tabCount(id) {
  return id === 'all' ? props.masters.length : props.masters.filter((row) => row.type === id).length;
}

function typeBadgeClass(type) {
  return {
    category: 'bg-orange-50 text-orange-700',
    location: 'bg-sky-50 text-sky-700',
    vlan: 'bg-emerald-50 text-emerald-800',
  }[type] ?? 'bg-slate-100 text-slate-700';
}

function openCreate() {
  editingId.value = null;
  form.reset();
  form.clearErrors();
  modalOpen.value = true;
}

function openEdit(row) {
  editingId.value = row.id;
  form.reset();
  form.clearErrors();
  Object.assign(form, row.form, { type: row.type });
  modalOpen.value = true;
}

function closeModal() {
  if (form.processing) return;
  modalOpen.value = false;
  form.clearErrors();
}

function submit() {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      modalOpen.value = false;
      editingId.value = null;
      form.reset();
    },
  };

  if (editingId.value) {
    form.put(`/master-data/inventaris-it/${form.type}/${editingId.value}`, options);
  } else {
    form.post('/master-data/inventaris-it', options);
  }
}

async function destroy(row) {
  const ok = await swalConfirm({
    title: 'Hapus Master Data',
    text: `Hapus "${row.name}"? Data ini tidak bisa dipulihkan.`,
    confirmButtonText: 'Hapus',
    confirmButtonColor: '#dc2626',
  });
  if (!ok) return;

  router.delete(`/master-data/inventaris-it/${row.type}/${row.id}`, { preserveScroll: true });
}
</script>

<style scoped>
.inventory-master-page {
  zoom: 0.78;
}

.master-control {
  background-color: #fff !important;
  color: #1e293b !important;
  color-scheme: light;
  border-color: #e2e8f0 !important;
  border-radius: 0.75rem !important;
  outline: none;
  transition: border-color 150ms ease, box-shadow 150ms ease;
}

.master-control:focus {
  border-color: #fb923c !important;
  box-shadow: 0 0 0 2px #ffedd5;
}

.master-control::placeholder {
  color: #94a3b8 !important;
  opacity: 1;
}

.master-control:disabled {
  background-color: #f1f5f9 !important;
  color: #64748b !important;
}

button,
select {
  cursor: pointer;
}

button:disabled {
  cursor: not-allowed;
}

@media (max-width: 767px) {
  .inventory-master-page {
    zoom: 1;
  }
}
</style>

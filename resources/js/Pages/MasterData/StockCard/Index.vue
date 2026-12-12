<template>
  <AppLayout>
    <div class="gmihr-page master-data-page space-y-6 p-4 md:p-6">
      <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
          <h2 class="text-2xl font-bold">Master Stock Card</h2>
          <p class="text-sm text-slate-400">Kelola master barang non-produk yang dipakai oleh modul Stock Card.</p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
          <input
            v-model="filters.q"
            type="search"
            placeholder="Cari nama barang / tipe / code..."
            class="rounded bg-slate-800 px-3 py-2 text-sm text-slate-100"
            @input="onSearchInput"
          />
          <button
            v-if="canManageMaster"
            type="button"
            class="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
            @click="openCreateModal"
          >
            Add Barang
          </button>
        </div>
      </div>

      <div v-if="canManageMaster && hasSelectedItems" class="flex flex-col gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <span class="font-semibold">{{ selectedCount }} item terpilih</span>
            <span> - centang baris yang ingin dihapus, lalu klik Delete.</span>
          </div>
          <button
            type="button"
            class="inline-flex items-center justify-center rounded bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-rose-500"
            @click="deleteSelected"
          >
            Delete Selected
          </button>
        </div>
      </div>

      <div
        v-if="flashSuccess"
        class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
      >
        {{ flashSuccess }}
      </div>

      <div
        v-if="errorSummary.length"
        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
      >
        <div
          v-for="(message, index) in errorSummary"
          :key="`error-${index}`"
        >
          {{ message }}
        </div>
      </div>

      <div class="rounded bg-slate-800 p-4">
        <div class="hidden overflow-auto lg:block">
        <table class="w-full table-auto text-sm">
          <thead>
            <tr class="text-left text-slate-400">
              <th class="py-2">
                <label class="inline-flex items-center">
                  <input
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-600 bg-slate-900 text-indigo-500"
                    :checked="allSelected"
                    @change="toggleSelectAll($event)"
                  />
                </label>
              </th>
              <th class="py-2">Code</th>
              <th>Nama Barang</th>
              <th>Jenis / Tipe</th>
              <th>Satuan</th>
              <th>Current Stock</th>
              <th>Min. Stock</th>
              <th>Status</th>
              <th v-if="canManageMaster" class="text-right">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="item in filteredItems"
              :key="item.id"
              class="border-t border-slate-700"
            >
              <td class="py-3">
                <label class="inline-flex items-center">
                  <input
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-600 bg-slate-900 text-indigo-500"
                    :checked="selectedItems.includes(item.id)"
                    @change="toggleItemSelection(item.id, $event.target.checked)"
                  />
                </label>
              </td>
              <td class="py-3 font-medium text-slate-200">{{ item.item_code }}</td>
              <td>{{ item.name }}</td>
              <td>{{ item.item_type }}</td>
              <td>{{ item.unit }}</td>
              <td>{{ item.current_stock }}</td>
              <td>{{ item.minimum_stock }}</td>
              <td>
                <span :class="item.is_active ? 'text-green-400' : 'text-rose-400'">
                  {{ item.is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td v-if="canManageMaster" class="text-right">
                <button
                  type="button"
                  class="text-indigo-400 hover:text-indigo-300"
                  @click="openEditModal(item)"
                >
                  Edit
                </button>
              </td>
            </tr>
            <tr v-if="!filteredItems.length" class="border-t border-slate-700">
              <td :colspan="canManageMaster ? 9 : 8" class="py-8 text-center text-slate-400">Belum ada master barang.</td>
            </tr>
          </tbody>
        </table>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-700 lg:hidden">
          <div
            v-for="item in filteredItems"
            :key="`mobile-${item.id}`"
            class="border-b border-slate-700 bg-slate-900/30 p-4 last:border-b-0"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="flex items-center gap-3">
                <div v-if="canManageMaster" class="flex items-center">
                  <input
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-600 bg-slate-900 text-indigo-500"
                    :checked="selectedItems.includes(item.id)"
                    @change="toggleItemSelection(item.id, $event.target.checked)"
                  />
                </div>
                <div class="min-w-0">
                  <div class="truncate font-semibold text-white">{{ item.name }}</div>
                  <div class="text-sm text-slate-400">{{ item.item_code }}</div>
                </div>
              </div>
              <span :class="item.is_active ? 'text-green-400' : 'text-rose-400'">
                {{ item.is_active ? 'Active' : 'Inactive' }}
              </span>
            </div>
            <div class="mt-3 space-y-2 text-sm">
              <div class="flex items-start justify-between gap-3">
                <div class="text-slate-400">Jenis / Tipe</div>
                <div class="text-right">{{ item.item_type }}</div>
              </div>
              <div class="flex items-start justify-between gap-3">
                <div class="text-slate-400">Satuan</div>
                <div class="text-right">{{ item.unit }}</div>
              </div>
              <div class="flex items-start justify-between gap-3">
                <div class="text-slate-400">Current Stock</div>
                <div class="text-right">{{ item.current_stock }}</div>
              </div>
              <div class="flex items-start justify-between gap-3">
                <div class="text-slate-400">Min. Stock</div>
                <div class="text-right">{{ item.minimum_stock }}</div>
              </div>
            </div>
            <div v-if="canManageMaster" class="mt-4 flex flex-wrap gap-2">
              <button
                type="button"
                class="rounded bg-indigo-600 px-3 py-2 text-sm text-white"
                @click="openEditModal(item)"
              >
                Edit
              </button>
            </div>
          </div>
          <div v-if="!filteredItems.length" class="py-8 text-center text-slate-400">Belum ada master barang.</div>
        </div>
      </div>

      <div
        v-if="!canManageMaster"
        class="rounded border border-slate-700 bg-slate-800 px-4 py-3 text-sm text-slate-300"
      >
        Anda dapat melihat daftar master barang, tetapi tombol tambah dan edit barang hanya muncul untuk user yang memiliki ability
        <span class="font-semibold text-slate-100">manage_master</span> di Access Rules.
      </div>

      <div
        v-if="canManageMaster && (!itemTypes.length || !units.length)"
        class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
      >
        Silakan lengkapi master <span class="font-semibold">Jenis/Tipe Barang</span> dan
        <span class="font-semibold">Satuan Stock Card</span> terlebih dahulu agar dropdown master barang bisa dipakai.
      </div>
    </div>

    <div
      v-if="showItemModal && canManageMaster"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4"
    >
      <div class="w-full max-w-xl rounded border border-slate-700 bg-slate-900 p-4 shadow-xl md:p-6">
        <div class="mb-4 flex items-start justify-between gap-3">
          <div>
            <div class="text-lg font-semibold text-slate-100">{{ isEditing ? 'Edit Barang' : 'Add Barang' }}</div>
            <div class="text-sm text-slate-400">
              {{ isEditing ? 'Perbarui master barang untuk kartu stock.' : 'Tambahkan master barang untuk kartu stock.' }}
            </div>
          </div>
          <button type="button" class="text-slate-400 hover:text-slate-200" @click="closeItemModal">Tutup</button>
        </div>

        <form class="space-y-4" @submit.prevent="submitMaster">
          <input
            v-model="masterForm.name"
            type="text"
            placeholder="Nama Barang"
            class="w-full rounded border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-slate-100"
          />
          <select
            v-model="masterForm.item_type"
            class="w-full rounded border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-slate-100"
          >
            <option value="">Pilih Jenis / Tipe Barang</option>
            <option
              v-for="itemType in itemTypes"
              :key="itemType"
              :value="itemType"
            >
              {{ itemType }}
            </option>
          </select>
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <select
              v-model="masterForm.unit"
              class="w-full rounded border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-slate-100"
            >
              <option value="">Pilih Satuan</option>
              <option
                v-for="unit in units"
                :key="unit"
                :value="unit"
              >
                {{ unit }}
              </option>
            </select>
            <input
              v-model="masterForm.minimum_stock"
              type="number"
              min="0"
              step="1"
              placeholder="Min. Stock"
              class="w-full rounded border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-slate-100"
            />
          </div>
          <textarea
            v-model="masterForm.description"
            rows="3"
            placeholder="Deskripsi"
            class="w-full rounded border border-slate-700 bg-slate-800 px-3 py-2 text-sm text-slate-100"
          ></textarea>

          <label v-if="isEditing" class="inline-flex items-center gap-2 text-sm text-slate-200">
            <input v-model="masterForm.is_active" type="checkbox" />
            <span>Aktif</span>
          </label>

          <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button
              type="button"
              class="rounded border border-slate-700 px-4 py-2 text-sm text-slate-200"
              @click="closeItemModal"
            >
              Batal
            </button>
            <button
              type="submit"
              class="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
              :disabled="masterForm.processing"
            >
              {{ isEditing ? 'Update' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, ref, toRef } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { useDebouncedValue } from '@/Composables/useDebouncedValue.js';
import { matchesSearch } from '@/Utils/matchesSearch.js';

const props = defineProps({
  items: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({
      q: '',
    }),
  },
  canManageMaster: {
    type: Boolean,
    default: false,
  },
  itemTypes: {
    type: Array,
    default: () => [],
  },
  units: {
    type: Array,
    default: () => [],
  },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success || '');
const items = computed(() => props.items || []);
const canManageMaster = computed(() => props.canManageMaster);
const itemTypes = computed(() => props.itemTypes || []);
const units = computed(() => props.units || []);
const errorSummary = computed(() => {
  const errors = page.props.errors || {};
  return Object.values(errors).flat().filter(Boolean);
});

const filters = reactive({
  q: props.filters?.q || '',
});
const debouncedSearch = useDebouncedValue(toRef(filters, 'q'));
const filteredItems = computed(() => items.value.filter((item) =>
  matchesSearch([item.name, item.item_type, item.unit, item.item_code], debouncedSearch.value)
));

const showItemModal = ref(false);
const editingItemId = ref(null);

const masterForm = useForm({
  name: '',
  item_type: '',
  unit: '',
  minimum_stock: '',
  description: '',
  is_active: true,
});

const selectedItems = ref([]);
const allSelected = computed(() => {
  return filteredItems.value.length > 0 && filteredItems.value.every((item) => selectedItems.value.includes(item.id));
});
const hasSelectedItems = computed(() => selectedItems.value.length > 0);
const selectedCount = computed(() => selectedItems.value.length);

const isEditing = computed(() => editingItemId.value !== null);

function toggleSelectAll(event) {
  if (!event.target.checked) {
    selectedItems.value = [];
    return;
  }

  selectedItems.value = filteredItems.value.map((item) => item.id);
}

function toggleItemSelection(itemId, checked) {
  if (checked) {
    if (!selectedItems.value.includes(itemId)) {
      selectedItems.value.push(itemId);
    }
    return;
  }

  selectedItems.value = selectedItems.value.filter((id) => id !== itemId);
}

async function deleteSelected() {
  if (!hasSelectedItems.value) {
    return;
  }

  const ok = await swalConfirm({
    title: 'Delete Selected Items',
    text: `Delete ${selectedCount.value} selected master item(s)?`,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#dc2626',
  });
  if (!ok) return;

  router.delete('/master-data/stock-card', {
    ids: selectedItems.value,
  }, {
    preserveScroll: true,
    onSuccess: () => {
      selectedItems.value = [];
    },
  });
}

function onSearchInput() {
  selectedItems.value = [];
}

function openCreateModal() {
  editingItemId.value = null;
  masterForm.reset();
  masterForm.is_active = true;
  showItemModal.value = true;
}

function openEditModal(item) {
  editingItemId.value = item.id;
  masterForm.name = item.name || '';
  masterForm.item_type = item.item_type || '';
  masterForm.unit = item.unit || '';
  masterForm.minimum_stock = item.minimum_stock || '';
  masterForm.description = item.description || '';
  masterForm.is_active = item.is_active !== false;
  showItemModal.value = true;
}

function closeItemModal() {
  showItemModal.value = false;
  editingItemId.value = null;
  masterForm.reset();
  masterForm.is_active = true;
}

function submitMaster() {
  const options = {
    preserveScroll: true,
    onSuccess: () => {
      closeItemModal();
    },
  };

  if (isEditing.value) {
    masterForm.put(`/master-data/stock-card/${editingItemId.value}`, options);
    return;
  }

  masterForm.post('/master-data/stock-card', options);
}
</script>

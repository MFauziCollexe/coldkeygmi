<template>
  <section class="grid grid-cols-1 items-end gap-3 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-sm md:grid-cols-12">
    <div :class="['relative min-w-0', hasPeriod ? 'md:col-span-4' : 'md:col-span-5']">
      <label for="customer_id" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">
        Customer
      </label>
      <SearchableSelect
        id="customer_id"
        :model-value="customerId"
        variant="light"
        class="min-w-0 w-full"
        :options="customerOptions"
        option-value="customer_id"
        option-label="label"
        :option-search-fields="['customer_id']"
        placeholder="Ketik nama atau kode customer..."
        empty-label="Pilih customer"
        input-class="h-[38px] w-full rounded-lg border border-slate-300 bg-slate-50/70 pl-9 pr-16 text-xs font-medium text-slate-800 transition hover:bg-white focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-500/25"
        button-class="border-slate-300"
        menu-class="z-40 mt-1.5 max-h-60 rounded-xl border-slate-200 shadow-xl"
        option-class="cursor-pointer border-slate-100 px-3 py-2.5 text-xs hover:bg-slate-50"
        selected-option-class="bg-orange-50/60"
        :keep-rounded="true"
        :show-empty-option="false"
        :disabled="isLoading"
        @update:modelValue="onCustomerSelect"
      >
        <template #prefix>
          <Building2 class="pointer-events-none absolute left-3 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
        </template>
        <template #actions="{ open, openAll, toggleOpen, clearAndOpen }">
          <div class="absolute right-2 top-1/2 z-10 flex -translate-y-1/2 items-center gap-0.5">
            <button
              v-if="customerId !== null && customerId !== undefined && customerId !== ''"
              type="button"
              class="rounded p-1 text-slate-400 transition hover:text-slate-700"
              aria-label="Hapus pilihan customer"
              :disabled="isLoading"
              @click.stop="clearAndOpen"
            >
              <X class="h-3.5 w-3.5" aria-hidden="true" />
            </button>
            <button
              type="button"
              class="rounded p-1 text-slate-400 transition hover:text-slate-700"
              :aria-expanded="open"
              aria-label="Tampilkan daftar customer"
              :disabled="isLoading"
              @click.stop="open ? toggleOpen() : openAll()"
            >
              <ChevronDown :class="['h-3.5 w-3.5 transition-transform', open && 'rotate-180']" aria-hidden="true" />
            </button>
          </div>
        </template>
        <template #option="{ option, selected }">
          <div class="flex min-w-0 items-center justify-between gap-3">
            <div class="min-w-0">
              <div class="truncate font-semibold text-slate-800">{{ option.label }}</div>
              <div class="mt-0.5 text-[11px] font-mono text-slate-500">ID {{ option.customer_id }}</div>
            </div>
            <Check v-if="selected" class="h-3.5 w-3.5 shrink-0 text-orange-500" aria-hidden="true" />
          </div>
        </template>
      </SearchableSelect>
    </div>

    <div :class="['min-w-0', hasPeriod ? 'md:col-span-3' : 'md:col-span-5']">
      <div class="mb-1 flex items-center justify-between gap-2">
        <label for="product_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
          Product <span class="text-[10px] font-normal normal-case text-slate-400">(Multi-Item)</span>
        </label>
        <button
          type="button"
          class="text-[10px] font-semibold text-orange-600 transition hover:underline disabled:opacity-50"
          :disabled="isLoading"
          @click="emit('update:productIds', [0])"
        >
          All Item
        </button>
      </div>
      <SearchableMultiSelect
        id="product_id"
        :model-value="productIds"
        variant="light"
        class="cross-odoo-product-select cross-odoo-product-select--compact min-w-0 w-full"
        :options="productOptions"
        option-value="product_id"
        option-label="label"
        :placeholder="productSearchPlaceholder"
        container-class="min-h-[38px] w-full cursor-text rounded-lg border-slate-300 bg-slate-50/70 pl-8 pr-2 py-1 hover:bg-white"
        active-class="border-orange-500 bg-white ring-2 ring-orange-500/25"
        input-class="py-0.5 text-xs font-medium placeholder:text-slate-400"
        menu-class="z-40 mt-1.5 max-h-64 rounded-xl border-slate-200 shadow-xl"
        option-class="cursor-pointer border-slate-100 hover:bg-slate-50"
        selected-option-class="bg-orange-50/50"
        :show-clear-all="false"
        :show-placeholder-with-selection="true"
        :allow-input-shrink="true"
        :single-row-when-one-selected="true"
        :disabled="isLoading"
        @update:modelValue="onProductSelect"
      >
        <template #prefix>
          <Package class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
        </template>
        <template #selected="{ option, removeOption }">
          <span
            :class="[
              'inline-flex max-w-[70%] items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold',
              Number(option.product_id) === 0
                ? 'border-slate-300/80 bg-slate-200/80 text-slate-700'
                : 'border-orange-200 bg-orange-50 font-mono text-slate-800',
            ]"
          >
            <span class="truncate">{{ Number(option.product_id) === 0 ? 'All Item' : (option.default_code || option.product_name || option.label) }}</span>
            <button
              v-if="Number(option.product_id) !== 0"
              type="button"
              class="flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded text-orange-600 transition hover:bg-orange-200/80"
              :aria-label="`Hapus ${option.product_name || option.label}`"
              @click.stop="removeOption(option)"
            >
              <X class="h-2.5 w-2.5" aria-hidden="true" />
            </button>
          </span>
        </template>
        <template #option="{ option, selected, allItems }">
          <div class="flex min-w-0 items-center justify-between gap-3 px-0.5 py-0.5">
            <div class="flex min-w-0 items-center gap-2.5">
              <span
                :class="[
                  'flex h-4 w-4 shrink-0 items-center justify-center rounded border transition',
                  selected ? 'border-orange-500 bg-orange-500 text-white' : 'border-slate-300 bg-white',
                ]"
              >
                <Check v-if="selected" class="h-3 w-3" aria-hidden="true" />
              </span>
              <div class="min-w-0">
                <div class="whitespace-normal break-words text-xs font-semibold text-slate-800">
                  {{ allItems ? 'All Item (Semua Produk)' : (option.product_name || option.label) }}
                </div>
                <div v-if="!allItems && option.default_code" class="whitespace-normal break-words text-[11px] font-mono text-slate-500">
                  {{ option.default_code }}
                </div>
              </div>
            </div>
            <span v-if="allItems" class="shrink-0 text-[10px] font-mono text-slate-400">
              {{ Math.max(0, productOptions.length - 1) }} item
            </span>
          </div>
        </template>
        <template #toggle="{ open, toggleOpen }">
          <button
            type="button"
            class="shrink-0 px-1 text-slate-400 transition hover:text-slate-700"
            :aria-expanded="open"
            aria-label="Tampilkan pilihan product"
            :disabled="isLoading"
            @click.stop="toggleOpen"
          >
            <ChevronDown :class="['h-3.5 w-3.5 transition-transform', open && 'rotate-180']" aria-hidden="true" />
          </button>
        </template>
      </SearchableMultiSelect>
    </div>

    <div v-if="hasPeriod" class="min-w-0 md:col-span-3">
      <div class="mb-1 flex items-center justify-between gap-2">
        <label for="period" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Periode</label>
        <div class="flex items-center gap-1 text-[10px]">
          <template v-for="(quickPeriod, index) in quickPeriods" :key="quickPeriod.value">
            <span v-if="index" class="text-slate-300" aria-hidden="true">•</span>
            <button
              type="button"
              :class="[
                'font-medium transition hover:text-orange-600',
                quickPeriod.value === period ? 'font-semibold text-orange-600' : 'text-slate-500',
              ]"
              :disabled="isLoading"
              @click="emit('update:period', quickPeriod.value)"
            >
              {{ quickPeriod.label }}
            </button>
          </template>
        </div>
      </div>
      <div class="flex h-[38px] items-center overflow-hidden rounded-lg border border-slate-300 bg-slate-50/70 transition focus-within:border-orange-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-orange-500/25">
        <button
          type="button"
          class="flex h-full shrink-0 items-center border-r border-slate-200 px-2.5 text-slate-500 transition hover:bg-slate-200/60 hover:text-slate-800 disabled:opacity-50"
          title="Bulan sebelumnya"
          aria-label="Bulan sebelumnya"
          :disabled="isLoading"
          @click="emit('update:period', shiftPeriod(period, -1))"
        >
          <ChevronLeft class="h-3.5 w-3.5" aria-hidden="true" />
        </button>
        <div class="relative flex h-full min-w-0 flex-1 items-center justify-center gap-1.5 px-2 text-xs font-medium text-slate-800 sm:text-[13px]">
          <CalendarDays class="h-3.5 w-3.5 shrink-0 text-slate-400" aria-hidden="true" />
          <span>{{ periodLabel }}</span>
          <input
            id="period"
            :value="period"
            type="month"
            class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
            :disabled="isLoading"
            aria-label="Pilih periode"
            @input="emit('update:period', $event.target.value)"
          />
        </div>
        <button
          type="button"
          class="flex h-full shrink-0 items-center border-l border-slate-200 px-2.5 text-slate-500 transition hover:bg-slate-200/60 hover:text-slate-800 disabled:opacity-50"
          title="Bulan berikutnya"
          aria-label="Bulan berikutnya"
          :disabled="isLoading"
          @click="emit('update:period', shiftPeriod(period, 1))"
        >
          <ChevronRight class="h-3.5 w-3.5" aria-hidden="true" />
        </button>
      </div>
    </div>

    <div class="flex md:col-span-2">
      <button
        type="button"
        class="inline-flex h-[38px] min-w-0 flex-1 items-center justify-center gap-1.5 rounded-lg bg-orange-500 px-3.5 text-xs font-semibold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
        :disabled="isLoading"
        :aria-busy="isLoading"
        @click="emit('apply')"
      >
        <Filter v-if="!isLoading" class="h-3.5 w-3.5" aria-hidden="true" />
        <span>{{ isLoading ? 'Memuat...' : applyLabel }}</span>
        <span
          v-if="isLoading"
          class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
          aria-hidden="true"
        ></span>
      </button>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import {
  Building2,
  CalendarDays,
  Check,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Filter,
  Package,
  X,
} from 'lucide-vue-next';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import SearchableMultiSelect from '@/Components/SearchableMultiSelect.vue';

const props = defineProps({
  customerOptions: { type: Array, default: () => [] },
  productOptions: { type: Array, default: () => [] },
  customerId: { type: [String, Number], default: null },
  productIds: { type: Array, default: () => [] },
  period: { type: String, default: '' },
  hasPeriod: { type: Boolean, default: false },
  isLoading: { type: Boolean, default: false },
  applyLabel: { type: String, default: 'Apply' },
});

const emit = defineEmits([
  'update:customerId',
  'update:productIds',
  'update:period',
  'customer-change',
  'product-change',
  'apply',
]);

const productSearchPlaceholder = computed(() =>
  props.productIds.some((id) => Number(id) > 0) ? 'Cari lagi...' : 'Tambah item...'
);

const periodLabel = computed(() =>
  new Intl.DateTimeFormat('en-US', { month: 'long', year: 'numeric' }).format(dateFromPeriod(props.period))
);

const quickPeriods = computed(() => {
  const periods = [shiftPeriod(props.period, -1), props.period];
  return periods.map((value) => ({
    value,
    label: new Intl.DateTimeFormat('id-ID', { month: 'short' }).format(dateFromPeriod(value)).replace('.', ''),
  }));
});

function dateFromPeriod(value) {
  const [year, month] = (value || currentPeriod()).split('-').map(Number);
  return new Date(year, month - 1, 1);
}

function currentPeriod() {
  const today = new Date();
  return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;
}

function shiftPeriod(value, monthDelta) {
  const date = dateFromPeriod(value);
  date.setMonth(date.getMonth() + monthDelta);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
}

function onCustomerSelect(value) {
  emit('update:customerId', value);
  emit('customer-change', value);
}

function onProductSelect(value) {
  const productIds = value.some((id) => Number(id) === 0) ? [0] : (value.length ? value : [0]);
  emit('update:productIds', productIds);
  emit('product-change', productIds);
}
</script>

<template>
  <div ref="rootRef" class="relative w-full">
    <div class="relative">
      <CalendarDays class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-orange-500" aria-hidden="true" />
      <input
        :value="displayValue"
        :placeholder="placeholder"
        type="text"
        readonly
        :required="required"
        :aria-expanded="isOpen"
        aria-haspopup="dialog"
        class="inventory-date-input w-full cursor-pointer rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-100"
        @click="toggleCalendar"
        @keydown.enter.prevent="toggleCalendar"
        @keydown.space.prevent="toggleCalendar"
        @keydown.esc.prevent="closeCalendar"
      />
      <button
        type="button"
        class="absolute inset-y-0 right-3 flex items-center text-slate-400 transition hover:text-slate-700"
        :aria-label="isOpen ? 'Tutup kalender' : 'Buka kalender'"
        @click.stop="toggleCalendar"
      >
        <ChevronDown class="h-4 w-4" aria-hidden="true" />
      </button>
    </div>

    <Teleport to="body">
      <div
        v-if="isOpen"
        ref="popoverRef"
        role="dialog"
        aria-label="Pilih tanggal"
        class="inventory-date-popover fixed z-[100] rounded-3xl border border-slate-200 bg-white p-5 shadow-2xl"
        :style="popoverStyle"
        @click.stop
        @keydown.esc.stop.prevent="closeCalendar"
      >
        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
          <button type="button" class="rounded-lg p-2 text-slate-700 transition hover:bg-slate-100" aria-label="Bulan sebelumnya" @click="shiftMonth(-1)">
            <ChevronLeft class="h-5 w-5" aria-hidden="true" />
          </button>
          <div class="flex min-w-0 items-center gap-2">
            <label class="sr-only" for="inventory-datepicker-month">Bulan</label>
            <select id="inventory-datepicker-month" v-model.number="displayedMonth" class="min-w-0 rounded-xl border-0 bg-slate-50 px-3 py-2 text-sm font-bold text-slate-700 outline-none focus:ring-2 focus:ring-orange-100">
              <option v-for="(month, index) in monthNames" :key="month" :value="index">{{ month }}</option>
            </select>
            <label class="sr-only" for="inventory-datepicker-year">Tahun</label>
            <select id="inventory-datepicker-year" v-model.number="displayedYear" class="rounded-xl border-0 bg-slate-50 px-3 py-2 text-sm font-bold text-slate-700 outline-none focus:ring-2 focus:ring-orange-100">
              <option v-for="year in yearOptions" :key="year" :value="year">{{ year }}</option>
            </select>
          </div>
          <button type="button" class="rounded-lg p-2 text-slate-700 transition hover:bg-slate-100" aria-label="Bulan berikutnya" @click="shiftMonth(1)">
            <ChevronRight class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>

        <div class="mt-3 grid grid-cols-7 border-b border-slate-100 pb-2 text-center text-xs font-bold uppercase text-slate-400">
          <span v-for="weekday in weekdays" :key="weekday">{{ weekday }}</span>
        </div>
        <div class="mt-2 grid grid-cols-7 gap-y-1">
          <button
            v-for="day in calendarDays"
            :key="day.value"
            type="button"
            class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl text-sm font-semibold transition"
            :class="dayClasses(day)"
            :aria-pressed="day.value === modelValue"
            @click="selectDay(day)"
          >
            {{ day.day }}
          </button>
        </div>

        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4">
          <button type="button" class="rounded-xl bg-orange-50 px-3 py-2 text-sm font-bold text-orange-600 transition hover:bg-orange-100" @click="selectToday">
            Hari Ini ({{ todayDisplay }})
          </button>
          <button type="button" class="px-3 py-2 text-sm font-semibold text-slate-500 transition hover:text-slate-800" @click="closeCalendar">
            Tutup
          </button>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { CalendarDays, ChevronDown, ChevronLeft, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  placeholder: {
    type: String,
    default: 'Pilih tanggal',
  },
  required: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['update:modelValue']);
const rootRef = ref(null);
const popoverRef = ref(null);
const isOpen = ref(false);
const popoverPosition = ref({ top: 0, left: 0 });
const popoverVisible = ref(false);
const today = new Date();
const displayedMonth = ref(today.getMonth());
const displayedYear = ref(today.getFullYear());
const weekdays = ['MIN', 'SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB'];
const monthNames = Array.from({ length: 12 }, (_, month) =>
  new Intl.DateTimeFormat('id-ID', { month: 'long' }).format(new Date(2020, month, 1))
);

const yearOptions = computed(() => {
  const currentYear = new Date().getFullYear();
  return Array.from({ length: 81 }, (_, index) => currentYear - 50 + index);
});

const displayValue = computed(() => formatDate(props.modelValue));
const todayValue = dateToValue(new Date());
const todayDisplay = formatDate(todayValue);
const popoverStyle = computed(() => ({
  top: `${popoverPosition.value.top}px`,
  left: `${popoverPosition.value.left}px`,
  width: 'min(27rem, calc(100vw - 2rem))',
  transform: 'scale(0.8)',
  transformOrigin: 'top left',
  visibility: popoverVisible.value ? 'visible' : 'hidden',
}));

const calendarDays = computed(() => {
  const firstDay = new Date(displayedYear.value, displayedMonth.value, 1);
  const offset = firstDay.getDay();
  const daysInMonth = new Date(displayedYear.value, displayedMonth.value + 1, 0).getDate();
  const totalCells = Math.ceil((offset + daysInMonth) / 7) * 7;

  return Array.from({ length: totalCells }, (_, index) => {
    const date = new Date(displayedYear.value, displayedMonth.value, index - offset + 1);
    const value = dateToValue(date);
    return {
      day: date.getDate(),
      value,
      isCurrentMonth: date.getMonth() === displayedMonth.value,
      isToday: value === todayValue,
    };
  });
});

watch(
  () => props.modelValue,
  (value) => {
    if (!value) return;
    const date = dateFromValue(value);
    if (!date) return;
    displayedMonth.value = date.getMonth();
    displayedYear.value = date.getFullYear();
  }
);

function dateToValue(date) {
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${date.getFullYear()}-${month}-${day}`;
}

function dateFromValue(value) {
  if (!value) return null;
  const [year, month, day] = value.split('-').map(Number);
  if (!year || !month || !day) return null;
  const date = new Date(year, month - 1, day);
  return Number.isNaN(date.getTime()) ? null : date;
}

function formatDate(value) {
  const date = dateFromValue(value);
  return date
    ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
    : '';
}

function dayClasses(day) {
  if (day.value === props.modelValue) return 'bg-orange-500 text-white hover:bg-orange-600';
  if (!day.isCurrentMonth) return 'text-slate-300 hover:bg-slate-50';
  if (day.isToday) return 'text-slate-700 ring-1 ring-orange-300 hover:bg-orange-50';
  return 'text-slate-700 hover:bg-orange-50';
}

async function toggleCalendar() {
  if (isOpen.value) {
    closeCalendar();
    return;
  }

  const current = dateFromValue(props.modelValue) || new Date();
  displayedMonth.value = current.getMonth();
  displayedYear.value = current.getFullYear();
  popoverVisible.value = false;
  isOpen.value = true;
  await nextTick();

  const anchorBounds = rootRef.value?.getBoundingClientRect();
  const popoverBounds = popoverRef.value?.getBoundingClientRect();
  if (!anchorBounds || !popoverBounds) return;

  const margin = 12;
  const gap = 8;
  const left = Math.max(margin, Math.min(anchorBounds.left, window.innerWidth - popoverBounds.width - margin));
  const belowTop = anchorBounds.bottom + gap;
  const aboveTop = anchorBounds.top - popoverBounds.height - gap;
  const top = belowTop + popoverBounds.height <= window.innerHeight - margin
    ? belowTop
    : aboveTop >= margin
      ? aboveTop
      : Math.max(margin, Math.min(anchorBounds.top, window.innerHeight - popoverBounds.height - margin));

  popoverPosition.value = { top, left };
  popoverVisible.value = true;
}

function closeCalendar() {
  isOpen.value = false;
}

function shiftMonth(amount) {
  const date = new Date(displayedYear.value, displayedMonth.value + amount, 1);
  displayedMonth.value = date.getMonth();
  displayedYear.value = date.getFullYear();
}

function selectDay(day) {
  emit('update:modelValue', day.value);
  closeCalendar();
}

function selectToday() {
  emit('update:modelValue', todayValue);
  displayedMonth.value = new Date().getMonth();
  displayedYear.value = new Date().getFullYear();
  closeCalendar();
}

function handleOutsidePointer(event) {
  const clickedAnchor = rootRef.value?.contains(event.target);
  const clickedPopover = popoverRef.value?.contains(event.target);
  if (!clickedAnchor && !clickedPopover) closeCalendar();
}

onMounted(() => {
  document.addEventListener('pointerdown', handleOutsidePointer);
});

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', handleOutsidePointer);
});
</script>

<style scoped>
.inventory-date-popover button,
.inventory-date-popover select {
  cursor: pointer;
}

.inventory-date-input {
  color: #1e293b;
  background-color: #fff;
}

.inventory-date-input::placeholder {
  color: #94a3b8;
  opacity: 1;
}
</style>

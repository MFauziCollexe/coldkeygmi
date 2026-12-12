<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="table-scrollbar fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-900/35 p-3 backdrop-blur-[1px] sm:p-5"
      role="presentation"
    >
      <section
        class="max-h-[80vh] w-full max-w-[620px] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-ticket-title"
      >
        <h2 id="create-ticket-title" class="sr-only">Create Ticket</h2>
        <form @submit.prevent="submit" class="flex max-h-[80vh] flex-col">
          <div class="table-scrollbar space-y-2 overflow-y-auto p-2.5 sm:p-3">
            <div class="relative group">
              <input
                id="ticket-title"
                v-model="form.title"
                type="text"
                maxlength="255"
                required
                placeholder=" "
                ref="titleInput"
                class="peer h-10 w-full rounded-lg border border-slate-300 bg-white px-3 pt-4 pb-1 text-sm text-slate-800 placeholder-transparent focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20"
              />
              <label
                for="ticket-title"
                :class="[
                  'pointer-events-none absolute left-3 z-10 transition-all',
                  form.title
                    ? 'top-0 -translate-y-1/2 bg-white px-1 text-[11px] font-semibold text-slate-500'
                    : 'top-1/2 -translate-y-1/2 bg-transparent text-sm text-slate-400',
                  'group-focus-within:top-0 group-focus-within:-translate-y-1/2 group-focus-within:bg-white group-focus-within:px-1 group-focus-within:text-[11px] group-focus-within:font-semibold group-focus-within:text-slate-500',
                ]"
              >
                Contoh: Printer Habis <span class="text-rose-600">*</span>
              </label>
              <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
            </div>

            <div class="relative group">
              <textarea
                id="ticket-description"
                v-model="form.description"
                required
                rows="3"
                placeholder=" "
                class="peer min-h-[64px] w-full rounded-lg border border-slate-300 bg-white px-3.5 pt-6 pb-3 text-sm text-slate-800 placeholder-transparent focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20"
              ></textarea>
              <label
                for="ticket-description"
                :class="[
                  'pointer-events-none absolute left-3 z-10 transition-all',
                  form.description
                    ? 'top-0 -translate-y-1/2 bg-white px-1 text-[11px] font-semibold text-slate-500'
                    : 'top-3 bg-transparent text-sm text-slate-400',
                  'group-focus-within:top-0 group-focus-within:-translate-y-1/2 group-focus-within:bg-white group-focus-within:px-1 group-focus-within:text-[11px] group-focus-within:font-semibold group-focus-within:text-slate-500',
                ]"
              >
                Jelaskan Kronologi <span class="text-rose-600">*</span>
              </label>
              <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div class="relative group">
                <EnhancedDatePicker
                  v-model="form.deadline"
                  placeholder=" "
                  input-class="!h-10 !min-h-10 !w-full !rounded-lg !border-slate-300 !bg-white !px-3 !pt-4 !pb-1 !text-sm !text-slate-800 placeholder-transparent focus:!border-orange-500 focus:!ring-2 focus:!ring-orange-500/20"
                />
                <label
                  :class="[
                    'pointer-events-none absolute left-3 z-10 transition-all',
                    form.deadline
                      ? 'top-0 -translate-y-1/2 bg-white px-1 text-[11px] font-semibold text-slate-500'
                      : 'top-1/2 -translate-y-1/2 bg-transparent text-sm text-slate-400',
                    'group-focus-within:top-0 group-focus-within:-translate-y-1/2 group-focus-within:bg-white group-focus-within:px-1 group-focus-within:text-[11px] group-focus-within:font-semibold group-focus-within:text-slate-500',
                  ]"
                >
                  Deadline <span class="text-rose-600">*</span>
                </label>
                <p v-if="form.errors.deadline" class="mt-1 text-xs text-rose-600">{{ form.errors.deadline }}</p>
              </div>

              <div class="relative group">
                <SearchableSelect
                  id="ticket-department"
                  v-model="form.department_id"
                  :options="departments"
                  option-value="id"
                  option-label="name"
                  :option-search-fields="['code']"
                  placeholder=" "
                  empty-label="Pilih departemen"
                  variant="light"
                  required
                  keep-rounded
                  :show-empty-option="false"
                  :disabled="!departments.length"
                  input-class="!h-10 !rounded-lg !border-slate-300 !bg-white !pl-3 !pr-16 !pt-4 !pb-1 text-sm text-slate-800 placeholder-transparent focus:!border-orange-500 focus:!ring-2 focus:!ring-orange-500/20"
                  button-class="!border-slate-300 !bg-white !text-slate-500"
                  menu-class="z-[120] mt-1 max-h-52 rounded-lg border-slate-200 shadow-xl"
                  option-class="cursor-pointer border-slate-100 text-sm hover:bg-orange-50"
                  selected-option-class="bg-orange-50/60"
                >
                  <template #actions="{ open, openAll, toggleOpen }">
                    <button
                      type="button"
                      class="absolute right-2 top-1/2 z-10 -translate-y-1/2 rounded p-1 text-slate-400 transition hover:text-slate-700"
                      :aria-expanded="open"
                      aria-label="Tampilkan pilihan departemen"
                      :disabled="!departments.length"
                      @click.stop="open ? toggleOpen() : openAll()"
                    >
                      <svg class="h-4 w-4 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                      </svg>
                    </button>
                  </template>
                </SearchableSelect>
                <label
                  :class="[
                    'pointer-events-none absolute left-3 z-10 transition-all',
                    form.department_id
                      ? 'top-0 -translate-y-1/2 bg-white px-1 text-[11px] font-semibold text-slate-500'
                      : 'top-1/2 -translate-y-1/2 bg-transparent text-sm text-slate-400',
                    'group-focus-within:top-0 group-focus-within:-translate-y-1/2 group-focus-within:bg-white group-focus-within:px-1 group-focus-within:text-[11px] group-focus-within:font-semibold group-focus-within:text-slate-500',
                  ]"
                >
                  Assign to Department <span class="text-rose-600">*</span>
                </label>
                <p v-if="!departments.length" class="mt-1 text-xs text-rose-600">Tidak ada departemen yang tersedia untuk dipilih.</p>
                <p v-if="form.errors.department_id" class="mt-1 text-xs text-rose-600">{{ form.errors.department_id }}</p>
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wide text-[#233D4C]">
                Attachments
              </label>
              <div
                class="cursor-pointer rounded-xl border-2 border-dashed px-3 py-2.5 text-center transition"
                :class="dragActive ? 'border-orange-500 bg-orange-50' : 'border-slate-300 bg-slate-50 hover:border-orange-400'"
                @click="clickFileInput"
                @dragover.prevent="dragActive = true"
                @dragleave.prevent="dragActive = false"
                @drop.prevent="onDrop"
              >
                <span class="mx-auto mb-1.5 flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-[#233D4C]">
                  <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L8 8m4-4 4 4M5 15v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3" />
                  </svg>
                </span>
                <p class="text-sm font-semibold text-slate-800">Upload file attachments</p>
                <p class="mt-1 text-xs text-slate-500">Format gambar: JPG, PNG, BMP, GIF, WebP, AVIF (maks. 5 MB per file)</p>
                <p class="mt-2 text-xs font-medium text-orange-600">Klik area ini atau drag-and-drop file</p>
                <input
                  ref="fileInput"
                  type="file"
                  multiple
                  accept="image/jpeg,image/png,image/bmp,image/gif,image/webp,image/avif"
                  class="hidden"
                  @click.stop
                  @change="handleFileUpload"
                />
              </div>
              <p v-if="form.errors.attachments || form.errors['attachments.0']" class="mt-1 text-xs text-rose-600">
                {{ form.errors.attachments || form.errors['attachments.0'] }}
              </p>

              <div v-if="form.attachments.length" class="mt-2 space-y-1">
                <div
                  v-for="(file, index) in form.attachments"
                  :key="`${file.name}-${index}`"
                  class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700"
                >
                  <span class="truncate">{{ file.name }}</span>
                  <button type="button" class="shrink-0 font-medium text-rose-600 hover:text-rose-700" @click="removeFile(index)">
                    Remove
                  </button>
                </div>
              </div>
            </div>
          </div>

          <footer class="flex shrink-0 justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-3 py-2.5 sm:px-4">
            <button
              type="button"
              class="h-[38px] rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:opacity-60"
              :disabled="form.processing"
              @click="close"
            >
              Cancel
            </button>
            <button
              type="submit"
              class="inline-flex h-[38px] items-center gap-2 rounded-lg bg-orange-500 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="form.processing"
            >
              <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13" />
              </svg>
              {{ form.processing ? 'Creating...' : 'Create Ticket' }}
            </button>
          </footer>
        </form>
      </section>
    </div>
  </Teleport>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch, nextTick } from 'vue';
import { useForm } from '@inertiajs/vue3';
import EnhancedDatePicker from '@/Components/EnhancedDatePicker.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';

const props = defineProps({
  show: Boolean,
  departments: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['close']);

const form = useForm({
  title: '',
  description: '',
  deadline: '',
  department_id: '',
  attachments: [],
});

const fileInput = ref(null);
const titleInput = ref(null);
const dragActive = ref(false);
let previousBodyOverflow = null;

watch(() => props.show, (show) => {
  if (show) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    nextTick(() => titleInput.value?.focus());
  } else if (previousBodyOverflow !== null) {
    document.body.style.overflow = previousBodyOverflow;
    previousBodyOverflow = null;
  }
});

function handleEscape(event) {
  if (event.key === 'Escape' && props.show) close();
}

onMounted(() => window.addEventListener('keydown', handleEscape));
onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleEscape);
  if (previousBodyOverflow !== null) document.body.style.overflow = previousBodyOverflow;
});

function clickFileInput() {
  fileInput.value?.click();
}

function handleFileUpload(event) {
  const files = Array.from(event.target.files || []);
  form.attachments = [...form.attachments, ...files];
  event.target.value = '';
}

function onDrop(event) {
  dragActive.value = false;
  const files = Array.from(event.dataTransfer?.files || []);
  form.attachments = [...form.attachments, ...files];
}

function removeFile(index) {
  form.attachments.splice(index, 1);
}

function close() {
  if (form.processing) return;

  resetForm();
  dragActive.value = false;
  emit('close');
}

function submit() {
  form.post('/tickets', {
    onSuccess: () => {
      resetForm();
      emit('close');
    },
  });
}

function resetForm() {
  form.reset();
  form.clearErrors();
}
</script>

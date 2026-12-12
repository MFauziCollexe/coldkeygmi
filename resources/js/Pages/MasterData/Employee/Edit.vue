<template>
  <AppLayout>
    <div class="gmihr-page master-data-page p-4 md:p-6">
      <h2 class="text-2xl font-bold mb-6">Edit Employee</h2>

      <form @submit.prevent="submit">
        <div class="max-w-4xl rounded bg-slate-800 p-4 md:p-6">
          <h3 class="text-lg font-semibold mb-4 text-indigo-400">
            Select User ({{ employeeData.employment_status === 'resigned' ? 'Optional for resigned employees' : 'Required' }})
          </h3>
          
          <!-- User Selection -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">User</label>
            <SearchableSelect
              v-model="form.user_id"
              :options="normalizedUsers"
              option-value="id"
              option-label="display_name"
              placeholder="Select User"
              empty-label="Select User"
              input-class="bg-white dark:bg-gray-700"
              :required="employeeData.employment_status !== 'resigned'"
            />
            <p v-if="employeeData.employment_status === 'resigned'" class="mt-1 text-xs text-slate-400">
              Employee resigned boleh tidak memiliki akun User. Tautkan User sebelum mengaktifkannya kembali.
            </p>
            <p v-if="errors.user_id" class="text-red-500 text-sm mt-1">{{ errors.user_id }}</p>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Department</label>
            <SearchableSelect
              v-model="form.department_id"
              :options="departments"
              option-value="id"
              option-label="name"
              placeholder="Select Department"
              empty-label="Select Department"
              input-class="bg-white dark:bg-gray-700"
            />
            <p v-if="errors.department_id" class="text-red-500 text-sm mt-1">{{ errors.department_id }}</p>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Position</label>
            <SearchableSelect
              v-model="form.position_id"
              :options="filteredPositions"
              option-value="id"
              option-label="display_name"
              placeholder="Select Position"
              empty-label="Select Position"
              input-class="bg-white dark:bg-gray-700"
            />
            <p v-if="errors.position_id" class="text-red-500 text-sm mt-1">{{ errors.position_id }}</p>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Reporting To</label>
            <SearchableSelect
              v-model="form.reports_to"
              :options="employeeList"
              option-value="id"
              option-label="display_name"
              placeholder="Select Reporting To"
              empty-label="Select Reporting To"
              input-class="bg-white dark:bg-gray-700"
            />
            <p v-if="errors.reports_to" class="text-red-500 text-sm mt-1">{{ errors.reports_to }}</p>
          </div>

          <h3 class="text-lg font-semibold mb-4 mt-8 text-indigo-400">Employee Information</h3>

          <!-- NIK -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Nama Fingerprint</label>
            <input
              :value="employeeData.name || ''"
              type="text"
              readonly
              class="w-full cursor-not-allowed rounded border bg-slate-200 px-4 py-2 text-slate-700 dark:bg-slate-700 dark:text-slate-200"
            />
            <p class="mt-1 text-xs text-slate-400">
              Nama asli dari data fingerprint. Field ini tidak mengubah nama mentah dari mesin fingerprint.
            </p>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Nama Alias</label>
            <input
              v-model="form.alias_name"
              type="text"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
              placeholder="Nama yang ditampilkan di attendance log"
            />
            <p v-if="errors.alias_name" class="text-red-500 text-sm mt-1">{{ errors.alias_name }}</p>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">NIK</label>
            <input
              v-model="form.nik"
              type="text"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            />
            <p v-if="errors.nik" class="text-red-500 text-sm mt-1">{{ errors.nik }}</p>
          </div>

          <!-- Work Group -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Work Group</label>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
              <label class="inline-flex items-center gap-2">
                <input v-model="isOffice" type="checkbox" />
                <span>Office</span>
              </label>
              <span class="text-xs text-slate-400">
                Jika tidak dicentang, otomatis Operational.
              </span>
            </div>
            <p v-if="errors.work_group" class="text-red-500 text-sm mt-1">{{ errors.work_group }}</p>
          </div>

          <!-- Join Date -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Join Date</label>
            <EnhancedDatePicker v-model="form.join_date" placeholder="dd/mm/yyyy" />
          </div>

          <!-- Phone -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Phone</label>
            <input
              v-model="form.phone"
              type="text"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            />
          </div>

          <!-- Address -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Address</label>
            <textarea
              v-model="form.address"
              rows="3"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            ></textarea>
          </div>

          <!-- Birth Date -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Birth Date</label>
            <EnhancedDatePicker v-model="form.birth_date" placeholder="dd/mm/yyyy" />
          </div>

          <!-- Birth Place -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Birth Place</label>
            <input
              v-model="form.birth_place"
              type="text"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            />
          </div>

          <!-- Gender -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Gender</label>
            <select
              v-model="form.gender"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            >
              <option value="">Select Gender</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
            </select>
          </div>

          <!-- Religion -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Religion</label>
            <input
              v-model="form.religion"
              type="text"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            />
          </div>

          <!-- Marital Status -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Marital Status</label>
            <input
              v-model="form.marital_status"
              type="text"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            />
          </div>

          <!-- Education -->
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Education</label>
            <input
              v-model="form.education"
              type="text"
              class="w-full px-4 py-2 border rounded bg-white dark:bg-gray-700"
            />
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">Foto Referensi Wajah</label>
            <input
              type="file"
              accept="image/*"
              class="w-full rounded border bg-white px-4 py-2 text-slate-700 dark:bg-gray-700 dark:text-white"
              @change="handleFaceReferenceChange"
            />
            <p class="mt-2 text-xs text-slate-400">
              Upload ulang jika ingin mengganti foto referensi wajah untuk face recognition.
            </p>
            <div class="mt-3 flex flex-wrap items-start gap-4">
              <img
                v-if="facePreview"
                :src="facePreview"
                alt="Preview referensi wajah"
                class="h-32 w-32 rounded-xl border border-slate-600 object-cover"
              />
              <label v-if="props.employee.face_reference_photo_url" class="inline-flex items-center gap-2 text-sm text-slate-300">
                <input v-model="form.remove_face_reference" type="checkbox" />
                <span>Hapus foto referensi lama</span>
              </label>
            </div>
            <p v-if="faceProcessing" class="mt-2 text-sm text-sky-400">{{ faceProcessingLabel }}</p>
            <p v-if="faceError" class="mt-2 text-sm text-red-400">{{ faceError }}</p>
            <p
              v-if="props.employee.face_reference_photo_url && !props.employee.face_reference_ready && !faceProcessing && !faceError"
              class="mt-2 text-sm text-amber-400"
            >
              Foto lama ada, tapi descriptor wajah belum siap. Klik Update untuk menyimpan descriptor baru.
            </p>
          </div>

          <!-- Buttons -->
          <div class="mt-6 flex flex-col-reverse gap-4 sm:flex-row">
            <button
              type="submit"
              class="bg-indigo-600 px-6 py-2 rounded text-white hover:bg-indigo-700"
            >
              Update
            </button>
            <Link
              href="/master-data/employee"
              class="bg-gray-500 px-6 py-2 rounded text-white hover:bg-gray-600"
            >
              Cancel
            </Link>
          </div>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref, reactive, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { router } from '@inertiajs/vue3';
import EnhancedDatePicker from '@/Components/EnhancedDatePicker.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { compressFaceReferenceFile, extractFaceDescriptorFromImage } from '@/Utils/faceRecognition';

const props = defineProps({
  employee: Object,
  availableUsers: Object,
  departments: Object,
  positions: Object,
  employeeList: Array
});

const errors = ref({});
const faceProcessing = ref(false);
const faceProcessingLabel = ref('Memproses wajah referensi...');
const faceError = ref('');
const faceReferenceFile = ref(null);
const employeeList = computed(() => (props.employeeList || []).map((emp) => ({
  ...emp,
  display_name: `${emp.alias_name || emp.name || 'Unknown'}${emp.nik ? ` (${emp.nik})` : ''}`,
})));

const normalizedUsers = computed(() => (props.availableUsers || []).map((user) => ({
  ...user,
  display_name: `${user.first_name || user.name || ''} ${user.last_name || ''}`.trim() + ` (${user.email || '-'})`,
})));

const normalizedPositions = computed(() => (props.positions || []).map((position) => {
  const departmentCode = String(position?.department?.code || '').trim();
  const departmentName = String(position?.department?.name || '').trim();
  const dept = departmentCode || departmentName;
  const code = String(position?.code || '').trim();
  const name = String(position?.name || '').trim();

  return {
    ...position,
    display_name: `${name}${dept ? ` - ${dept}` : ''}${code ? ` (${code})` : ''}`.trim(),
  };
}));

const employeeData = props.employee;
const isOffice = ref((employeeData.work_group || '') === 'office');
const facePreview = ref(employeeData.face_reference_photo_url || '');

function formatDateForInput(date) {
  if (!date) return '';
  const d = new Date(date);
  const year = d.getFullYear();
  const month = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

const form = reactive({
  user_id: employeeData.user_id || '',
  department_id: employeeData.user?.department_id || employeeData.department_id || '',
  position_id: employeeData.user?.position_id || employeeData.position_id || '',
  reports_to: employeeData.reports_to || '',
  nik: employeeData.nik || '',
  alias_name: employeeData.alias_name || '',
  work_group: employeeData.work_group || '',
  join_date: formatDateForInput(employeeData.join_date),
  phone: employeeData.phone || '',
  address: employeeData.address || '',
  birth_date: formatDateForInput(employeeData.birth_date),
  birth_place: employeeData.birth_place || '',
  gender: employeeData.gender || '',
  religion: employeeData.religion || '',
  marital_status: employeeData.marital_status || '',
  education: employeeData.education || '',
  face_reference_descriptor: [],
  remove_face_reference: false,
});

watch(() => form.user_id, (value) => {
  if (!value) return;
  const selected = (normalizedUsers.value || []).find((user) => String(user?.id || '') === String(value));
  if (!selected) return;
  form.department_id = selected.department_id || '';
  form.position_id = selected.position_id || '';
});

watch(() => form.department_id, () => {
  if (!form.position_id) return;
  const selected = normalizedPositions.value.find((position) => String(position?.id || '') === String(form.position_id));
  if (!selected) return;
  if (String(selected.department_id || '') !== String(form.department_id || '')) {
    form.position_id = '';
  }
});

const filteredPositions = computed(() => {
  if (!form.department_id) return normalizedPositions.value;
  return normalizedPositions.value.filter((position) => String(position?.department_id || '') === String(form.department_id));
});

watch(() => form.remove_face_reference, (value) => {
  if (value) {
    facePreview.value = '';
    faceReferenceFile.value = null;
    form.face_reference_descriptor = [];
    faceError.value = '';
  } else if (!facePreview.value && employeeData.face_reference_photo_url) {
    facePreview.value = employeeData.face_reference_photo_url;
  }
});

async function handleFaceReferenceChange(event) {
  const file = event.target.files?.[0];
  faceError.value = '';

  if (!file) {
    return;
  }

  faceProcessing.value = true;
  faceProcessingLabel.value = 'Memproses wajah referensi...';

  try {
    const compressed = await compressFaceReferenceFile(file);
    const dataUrl = compressed.dataUrl;
    const descriptor = await extractFaceDescriptorFromImage(dataUrl);
    facePreview.value = dataUrl;
    faceReferenceFile.value = compressed.file;
    form.face_reference_descriptor = descriptor;
    form.remove_face_reference = false;
  } catch (error) {
    faceReferenceFile.value = null;
    form.face_reference_descriptor = [];
    faceError.value = error?.message || 'Foto referensi wajah gagal diproses.';
  } finally {
    faceProcessing.value = false;
    event.target.value = '';
  }
}

async function ensureExistingFaceDescriptor() {
  if (!employeeData.face_reference_photo_url || employeeData.face_reference_ready || form.face_reference_descriptor.length === 128) {
    return;
  }

  faceProcessing.value = true;
  faceProcessingLabel.value = 'Menyiapkan descriptor dari foto referensi lama...';
  faceError.value = '';

  try {
    const descriptor = await extractFaceDescriptorFromImage(employeeData.face_reference_photo_url);
    form.face_reference_descriptor = descriptor;
  } catch (error) {
    faceError.value = error?.message || 'Descriptor wajah dari foto lama gagal dibuat.';
  } finally {
    faceProcessing.value = false;
    faceProcessingLabel.value = 'Memproses wajah referensi...';
  }
}

function submit() {
  errors.value = {};
  form.work_group = isOffice.value ? 'office' : 'operational';

  router.post(`/master-data/employee/${props.employee.id}`, {
    ...form,
    _method: 'put',
    face_reference_photo: faceReferenceFile.value,
    face_reference_descriptor: form.face_reference_descriptor.length
      ? JSON.stringify(form.face_reference_descriptor)
      : '',
  }, {
    forceFormData: true,
    onError: (formErrors) => {
      errors.value = formErrors || {};
    }
  });
}

onMounted(() => {
  ensureExistingFaceDescriptor();
});
</script>

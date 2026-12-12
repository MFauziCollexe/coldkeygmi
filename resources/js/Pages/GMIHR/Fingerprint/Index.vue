<template>
    <AppLayout>
        <div class="gmihr-page space-y-6 p-4 md:p-6">
            <h1 class="text-2xl font-bold">Payroll - Fingerprint</h1>

            <!-- Upload Section -->
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:p-6">
                <h2 class="text-lg font-semibold mb-4">Upload Data Fingerprint</h2>
                
                <form @submit.prevent="checkData" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label class="block text-sm font-medium mb-2">
                            Pilih File CSV
                        </label>
                        <input
                            type="file"
                            ref="fileInput"
                            @change="handleFileSelect"
                            accept=".csv,.txt"
                            class="block w-full text-sm text-slate-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-full file:border-0
                                file:text-sm file:font-semibold
                                file:bg-orange-50 file:text-orange-700
                                hover:file:bg-orange-100
                            "
                        />
                    </div>

                    <!-- Format Info -->
                    <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 p-4">
                        <h3 class="mb-2 font-semibold text-sky-900">Format CSV:</h3>
                        <p class="text-sm text-sky-800">
                            Tanggal scan,Tanggal,Jam,PIN,NIP,Nama,Jabatan,Departemen,Kantor,Verifikasi,I/O,Workcode,SN,Mesin
                        </p>
                        <p class="mt-2 text-sm text-sky-800">
                            Contoh: 01-01-2026 06:42:19,01-01-2026,06:42:19,T2P251215002,,THOLUT K,,,,1,2,0,FIO66207023190107,Mesin 1
                        </p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <button
                            type="submit"
                            :disabled="!selectedFile || loading"
                            class="rounded-xl bg-orange-500 px-4 py-2 text-white hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ loading ? 'Memproses...' : 'Check Data' }}
                        </button>

                        <!-- <button
                            type="button"
                            @click="clearData"
                            :disabled="clearing"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {{ clearing ? 'Menghapus...' : 'Hapus Semua Data' }}
                        </button> -->
                    </div>
                </form>

                <!-- Message -->
                <div v-if="message" 
                    :class="['mt-4 rounded-xl border p-4', message.type === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800']"
                >
                    <p class="font-semibold">{{ message.text }}</p>
                </div>
            </div>

            <!-- Loading Overlay -->
            <div v-if="saving || loading" class="fixed inset-0 z-50 flex items-center justify-center bg-black/20 p-4">
                <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-xl">
                    <div class="mx-auto mb-4 h-12 w-12 animate-spin rounded-full border-b-2 border-orange-500"></div>
                    <p class="mb-3 text-lg font-semibold text-slate-700">{{ activeLoadingMessage }}</p>
                    <div class="w-72 h-2 bg-slate-200 rounded-full overflow-hidden">
                        <div
                            class="h-full bg-orange-500 transition-all duration-300 ease-out"
                            :style="{ width: `${activeLoadingProgress}%` }"
                        ></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">{{ activeLoadingProgress }}%</p>
                </div>
            </div>

            <!-- Preview Data Section -->
            <div v-if="previewData.data && previewData.data.length > 0" class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold">Preview Data</h2>
                        <p class="text-sm text-slate-500">Total: {{ previewData.total }} records</p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button
                            @click="saveAllData"
                            :disabled="saving"
                            class="rounded-xl bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ saving ? 'Menyimpan...' : 'Simpan Semua (' + previewData.total + ')' }}
                        </button>
                        <button
                            @click="cancelPreview"
                            :disabled="saving"
                            class="rounded-xl bg-slate-600 px-4 py-2 text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Cancel
                        </button>
                    </div>
                </div>

                <div class="hidden overflow-x-auto lg:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 text-left">No</th>
                                <th class="px-4 py-3 text-left">Tanggal Scan</th>
                                <th class="px-4 py-3 text-left">PIN</th>
                                <th class="px-4 py-3 text-left">NIP</th>
                                <th class="px-4 py-3 text-left">Nama</th>
                                <th class="px-4 py-3 text-left">Jabatan</th>
                                <th class="px-4 py-3 text-left">Departemen</th>
                                <th class="px-4 py-3 text-left">Kantor</th>
                                <th class="px-4 py-3 text-left">Verifikasi</th>
                                <th class="px-4 py-3 text-left">I/O</th>
                                <th class="px-4 py-3 text-left">Mesin</th>
                                <th class="px-4 py-3 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(fp, index) in previewData.data" :key="index" 
                                :class="fp.duplicate ? 'bg-yellow-50' : 'hover:bg-slate-50'"
                            >
                                <td class="px-4 py-3">{{ (previewData.current_page - 1) * previewData.per_page + index + 1 }}</td>
                                <td class="px-4 py-3">{{ fp.scan_date }}</td>
                                <td class="px-4 py-3">{{ fp.pin }}</td>
                                <td class="px-4 py-3">{{ fp.nip }}</td>
                                <td class="px-4 py-3">{{ fp.name }}</td>
                                <td class="px-4 py-3">{{ fp.position }}</td>
                                <td class="px-4 py-3">{{ fp.department }}</td>
                                <td class="px-4 py-3">{{ fp.office }}</td>
                                <td class="px-4 py-3">{{ fp.verify }}</td>
                                <td class="px-4 py-3">{{ fp.io }}</td>
                                <td class="px-4 py-3">{{ fp.machine }}</td>
                                <td class="px-4 py-3">
                                    <span v-if="fp.duplicate" class="text-yellow-600">Duplikat</span>
                                    <span v-else class="text-green-600">Baru</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="space-y-3 p-4 lg:hidden">
                    <div
                        v-for="(fp, index) in previewData.data"
                        :key="`preview-mobile-${index}`"
                        class="rounded-xl border p-4"
                        :class="fp.duplicate ? 'border-yellow-300 bg-yellow-50' : 'border-slate-200 bg-white'"
                    >
                        <div class="mb-3 flex items-start justify-between gap-3">
                            <div>
                                <div class="font-semibold text-slate-900">{{ fp.name || '-' }}</div>
                                <div class="text-sm text-slate-500">{{ fp.scan_date }}</div>
                            </div>
                            <span :class="fp.duplicate ? 'text-yellow-600' : 'text-green-600'" class="text-xs font-semibold">
                                {{ fp.duplicate ? 'Duplikat' : 'Baru' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <div class="text-slate-500">PIN</div>
                                <div>{{ fp.pin }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">NIP</div>
                                <div>{{ fp.nip }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Jabatan</div>
                                <div>{{ fp.position }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Departemen</div>
                                <div>{{ fp.department }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Kantor</div>
                                <div>{{ fp.office }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Mesin</div>
                                <div>{{ fp.machine }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Verifikasi</div>
                                <div>{{ fp.verify }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">I/O</div>
                                <div>{{ fp.io }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preview Pagination -->
                <div v-if="previewData.last_page > 1" class="border-t border-slate-200 p-4">
                    <Pagination :paginator="previewData" :onPageChange="changePreviewPage" variant="light" />
                </div>

                <div class="border-t border-slate-200 p-4">
                    <div class="flex gap-4 text-sm">
                        <span class="text-green-600">Baru: {{ previewNewCount }}</span>
                        <span class="text-yellow-600">Duplikat: {{ previewDuplicateCount }}</span>
                    </div>
                </div>
            </div>

            <!-- Existing Fingerprint Data -->
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 p-4">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold">Data Fingerprint</h2>
                            <p class="text-sm text-slate-500">Total: {{ fingerprints.total || 0 }} records</p>
                        </div>
                        <label class="relative block w-full md:w-96">
                            <span class="sr-only">Cari fingerprint</span>
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <input
                                v-model="filters.q"
                                @input="onSearchInput"
                                type="search"
                                placeholder="Cari PIN / Nama / Departemen / Mesin..."
                                class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-100"
                            />
                        </label>
                    </div>
                </div>

                <div v-if="!fingerprints.data || fingerprints.data.length === 0" class="p-4 text-sm text-slate-500">
                    Belum ada data fingerprint tersimpan.
                </div>

                <div v-else class="hidden overflow-x-auto lg:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal Scan</th>
                                <th class="px-4 py-3 text-left">PIN</th>
                                <th class="px-4 py-3 text-left">Nama</th>
                                <th class="px-4 py-3 text-left">Departemen</th>
                                <th class="px-4 py-3 text-left">I/O</th>
                                <th class="px-4 py-3 text-left">Mesin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="fp in fingerprints.data" :key="fp.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3">{{ formatDateTime(fp.scan_date) }}</td>
                                <td class="px-4 py-3">{{ fp.pin || '-' }}</td>
                                <td class="px-4 py-3">{{ fp.name || '-' }}</td>
                                <td class="px-4 py-3">{{ fp.department || '-' }}</td>
                                <td class="px-4 py-3">{{ fp.io ?? '-' }}</td>
                                <td class="px-4 py-3">{{ fp.machine || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="fingerprints.data && fingerprints.data.length > 0" class="space-y-3 p-4 lg:hidden">
                    <div
                        v-for="fp in fingerprints.data"
                        :key="`fingerprint-mobile-${fp.id}`"
                        class="rounded-xl border border-slate-200 bg-white p-4"
                    >
                        <div class="mb-3">
                            <div class="font-semibold text-slate-900">{{ fp.name || '-' }}</div>
                            <div class="text-sm text-slate-500">{{ formatDateTime(fp.scan_date) }}</div>
                        </div>
                        <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <div class="text-slate-500">PIN</div>
                                <div>{{ fp.pin || '-' }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Departemen</div>
                                <div>{{ fp.department || '-' }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">I/O</div>
                                <div>{{ fp.io ?? '-' }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Mesin</div>
                                <div>{{ fp.machine || '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="fingerprints.last_page > 1" class="border-t border-slate-200 p-4">
                    <Pagination :paginator="fingerprints" :onPageChange="goToPage" variant="light" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, reactive } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { swalConfirm } from '@/Utils/swalConfirm';
import { Search } from 'lucide-vue-next';

const props = defineProps({
    fingerprints: {
        type: Object,
        default: () => ({
            data: [],
            current_page: 1,
            last_page: 1,
            per_page: 50,
            total: 0
        })
    },
    filters: {
        type: Object,
        default: () => ({
            q: '',
        }),
    },
});

const page = usePage();

const selectedFile = ref(null);
const loading = ref(false);
const saving = ref(false);
const savingMessage = ref('Menyimpan data...');
const loadingMessage = ref('Memproses data...');
const loadingProgress = ref(0);
const savingProgress = ref(0);
const clearing = ref(false);
const message = ref(null);
const fileInput = ref(null);
const filters = reactive({
    q: String(props.filters?.q || ''),
});
let searchTimer = null;

// Preview data with pagination
const previewData = ref({
    data: [],
    current_page: 1,
    last_page: 1,
    per_page: 50,
    total: 0
});

const previewNewCount = computed(() => previewData.value.data.filter(p => !p.duplicate).length);
const previewDuplicateCount = computed(() => previewData.value.data.filter(p => p.duplicate).length);

const previewPaginationRange = computed(() => {
    const range = [];
    const current = previewData.value.current_page;
    const last = previewData.value.last_page;
    const delta = 2;
    
    for (let i = Math.max(1, current - delta); i <= Math.min(last, current + delta); i++) {
        range.push(i);
    }
    return range;
});

const activeLoadingMessage = computed(() => (saving.value ? savingMessage.value : loadingMessage.value));
const activeLoadingProgress = computed(() => (saving.value ? savingProgress.value : loadingProgress.value));

function handleFileSelect(event) {
    selectedFile.value = event.target.files[0];
    message.value = null;
    previewData.value = {
        data: [],
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 0
    };
}

async function parseApiResponse(response) {
    const contentType = response.headers.get('content-type') || '';
    if (contentType.includes('application/json')) {
        return await response.json();
    }

    const rawText = await response.text();
    return {
        message: `Server mengembalikan format non-JSON (HTTP ${response.status}).`,
        raw: rawText?.slice(0, 300) || '',
    };
}

async function checkData(pageNum = 1) {
    if (!selectedFile.value) return;

    loading.value = true;
    loadingProgress.value = 15;
    loadingMessage.value = 'Membaca file...';
    message.value = null;

    const formData = new FormData();
    formData.append('file', selectedFile.value);
    formData.append('page', pageNum);
    formData.append('per_page', 50);

    try {
        const response = await fetch('/fingerprint/preview', {
            method: 'POST',
            credentials: 'same-origin',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        loadingProgress.value = 65;
        const data = await parseApiResponse(response);
        loadingProgress.value = 90;
        
        if (response.ok) {
            previewData.value = data.preview || {
                data: [],
                current_page: 1,
                last_page: 1,
                per_page: 50,
                total: 0
            };
            message.value = {
                type: 'success',
                text: `Data berhasil dibaca! ${previewData.value.total} baris ditemukan.`
            };
            loadingProgress.value = 100;
        } else {
            message.value = {
                type: 'error',
                text: data.message || 'Gagal membaca data'
            };
            loadingProgress.value = 100;
        }
    } catch (error) {
        message.value = {
            type: 'error',
            text: 'Terjadi kesalahan: ' + error.message
        };
    } finally {
        setTimeout(() => {
            loadingProgress.value = 0;
        }, 200);
        loading.value = false;
    }
}

function changePreviewPage(pageNum) {
    checkData(pageNum);
}

async function saveAllData() {
    if (previewData.value.total === 0) return;
    
    saving.value = true;
    savingProgress.value = 5;
    
    try {
        // Load all data from all pages
        const allData = [];
        
        // Show loading message
        savingMessage.value = `Please wait`;
        
        for (let page = 1; page <= previewData.value.last_page; page++) {
            const formData = new FormData();
            formData.append('file', selectedFile.value);
            formData.append('page', page);
            formData.append('per_page', 50);
            
            const response = await fetch('/fingerprint/preview', {
                method: 'POST',
                credentials: 'same-origin',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await parseApiResponse(response);
            if (data.preview && data.preview.data) {
                allData.push(...data.preview.data);
            }
            savingProgress.value = Math.min(80, Math.round((page / previewData.value.last_page) * 80));
        }
        
        savingMessage.value = `Menyimpan ${allData.length} data...`;
        savingProgress.value = 90;
        
        // Now save all data
        const saveResponse = await fetch('/fingerprint/confirm-save', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ data: allData })
        });
        
        const saveDataResult = await parseApiResponse(saveResponse);
        savingProgress.value = 100;
        
        if (saveResponse.ok) {
            message.value = {
                type: 'success',
                text: saveDataResult.message?.text || 'Data berhasil disimpan!'
            };
            previewData.value = {
                data: [],
                current_page: 1,
                last_page: 1,
                per_page: 50,
                total: 0
            };
            window.location.reload();
        } else {
            message.value = {
                type: 'error',
                text: saveDataResult.message || 'Gagal menyimpan data'
            };
        }
    } catch (error) {
        message.value = {
            type: 'error',
            text: 'Terjadi kesalahan: ' + error.message
        };
    } finally {
        setTimeout(() => {
            savingProgress.value = 0;
        }, 200);
        saving.value = false;
    }
}

async function saveData() {
    if (previewData.value.data.length === 0) return;

    saving.value = true;
    savingProgress.value = 25;

    try {
        const response = await fetch('/fingerprint/confirm-save', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ data: previewData.value.data })
        });

        const data = await parseApiResponse(response);
        savingProgress.value = 100;
        
        if (response.ok) {
            message.value = {
                type: 'success',
                text: data.message?.text || 'Data berhasil disimpan!'
            };
            previewData.value = {
                data: [],
                current_page: 1,
                last_page: 1,
                per_page: 50,
                total: 0
            };
            // Refresh page to show new data
            window.location.reload();
        } else {
            message.value = {
                type: 'error',
                text: data.message || 'Gagal menyimpan data'
            };
        }
    } catch (error) {
        message.value = {
            type: 'error',
            text: 'Terjadi kesalahan: ' + error.message
        };
    } finally {
        setTimeout(() => {
            savingProgress.value = 0;
        }, 200);
        saving.value = false;
    }
}

function cancelPreview() {
    previewData.value = {
        data: [],
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 0
    };
    message.value = null;
}

async function clearData() {
    const ok = await swalConfirm({
        title: 'Hapus Data Fingerprint',
        text: 'Apakah Anda yakin ingin menghapus semua data fingerprint?',
        confirmButtonText: 'Hapus',
        confirmButtonColor: '#dc2626',
    });
    if (!ok) return;

    clearing.value = true;

    try {
        const response = await fetch('/fingerprint/clear', {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await parseApiResponse(response);

        if (response.ok) {
            message.value = {
                type: 'success',
                text: data.message?.text || 'Data cleared successfully'
            };
            // Refresh page
            window.location.reload();
        } else {
            message.value = {
                type: 'error',
                text: data.message || 'Clear failed'
            };
        }
    } catch (error) {
        message.value = {
            type: 'error',
            text: 'An error occurred'
        };
    } finally {
        clearing.value = false;
    }
}

function goToPage(pageNum) {
    router.get('/fingerprint', {
        page: pageNum,
        q: filters.q || '',
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function onSearchInput() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get('/fingerprint', {
            q: filters.q || '',
            page: 1,
        }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 350);
}

function formatDateTime(dateTime) {
    if (!dateTime) return '-';
    const date = new Date(dateTime);
    return date.toLocaleString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
}
</script>

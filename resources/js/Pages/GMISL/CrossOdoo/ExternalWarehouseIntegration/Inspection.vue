<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-[1900px] px-4 py-5 lg:px-6">
          <div class="mb-2 flex items-center gap-2">
            <span class="rounded bg-sky-900 px-2 py-1 text-[10px] font-bold text-white">4.2 INSPECTION</span>
            <span class="rounded bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-700">PALLET SCAN</span>
          </div>
          <h1 class="text-xl font-bold text-slate-900">Pemeriksaan Barang & Pallet</h1>
          <p class="mt-1 text-xs text-slate-500">Ikuti step dari instruksi 4.1 sampai send payload 4.2 manual.</p>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] px-4 py-5 lg:px-6">
        <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
          <div class="stepper-scroll overflow-x-auto pb-3">
            <ol class="flex w-full min-w-[1010px] items-start">
              <li v-for="(step, index) in wizardSteps" :key="step.number" class="relative flex flex-1 items-start">
                <span v-if="index < wizardSteps.length - 1" aria-hidden="true"
                  class="absolute left-1/2 top-3.5 h-px w-full"
                  :class="step.number < highestStep ? 'bg-sky-300' : 'bg-slate-300'"></span>
                <button type="button" class="relative z-10 flex w-full flex-col items-center px-2"
                  :disabled="step.number > highestStep" :aria-current="activeStep === step.number ? 'step' : undefined"
                  @click="activeStep = step.number">
                  <span class="flex h-7 w-7 items-center justify-center rounded-full border text-xs font-bold"
                    :class="activeStep === step.number
                      ? 'border-sky-900 bg-sky-900 text-white'
                      : step.number <= highestStep
                        ? 'border-slate-300 bg-white text-slate-500'
                        : 'border-slate-300 bg-slate-50 text-slate-400'">
                    {{ step.number }}
                  </span>
                  <span class="mt-2 whitespace-nowrap text-xs font-bold"
                    :class="activeStep === step.number
                      ? 'text-sky-900'
                      : step.number <= highestStep
                        ? 'text-emerald-700'
                        : 'text-slate-400'">
                    {{ step.label }}
                  </span>
                </button>
              </li>
            </ol>
          </div>
        </section>

        <div v-if="errorMessage" class="mt-4 rounded-md bg-rose-50 px-4 py-3 text-xs font-bold text-rose-700">{{ errorMessage }}</div>

        <section v-if="activeStep === 1" class="mt-4 grid gap-4 xl:grid-cols-2">
          <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Step 1 — Pilih Instruksi 4.1</h2>
            <select v-model="selectedInstructionId" class="mt-3 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900">
              <option value="">Pilih document / instruction</option>
              <option v-for="instruction in instructions" :key="instruction.id" :value="String(instruction.id)">
                {{ instruction.document_number }} · {{ instruction.items.length }} barcode
              </option>
            </select>
            <button type="button" :disabled="!selectedInstructionId || starting" class="mt-3 rounded-md bg-sky-900 px-4 py-2 text-xs font-bold text-white disabled:opacity-60" @click="startSession">
              {{ starting ? 'Memulai...' : 'Mulai Pemeriksaan' }}
            </button>
          </div>
          <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Sesi Aktif</h2>
            <div v-if="session" class="mt-3">
              <p class="text-sm font-bold text-slate-900">{{ session.document_number }}</p>
              <p class="mt-1 text-xs text-slate-500">{{ session.status }} · {{ session.missing_items.length }} barcode missing</p>
            </div>
            <p v-else class="mt-3 text-xs text-slate-500">Belum ada sesi aktif.</p>
          </div>
        </section>

        <section v-if="activeStep === 2 && session" class="mt-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
          <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Step 2 — Buat Pallet</h2>
          <p class="mt-1 text-xs text-slate-500">Full pallet dihitung berdasarkan KG. Setiap scan menambah weight_kg barcode.</p>
          <label class="mt-3 block max-w-md text-xs font-bold text-slate-600">Full pallet (KG)
            <input v-model="capacityKg" type="number" min="0.01" step="0.01" class="mt-1 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 caret-slate-900 placeholder:text-slate-400" placeholder="Contoh: 200" />
          </label>
          <button type="button" :disabled="session.status !== 'OPEN' || creatingPallet" class="mt-3 rounded-md bg-emerald-700 px-4 py-2 text-xs font-bold text-white disabled:opacity-60" @click="createPallet">
            {{ creatingPallet ? 'Membuat...' : 'Buat Pallet Baru' }}
          </button>
        </section>

        <section v-if="activeStep === 3 && session" class="mt-4 grid gap-4 xl:grid-cols-3">
          <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm xl:col-span-2">
            <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Step 3 — Scan Barcode</h2>
            <div v-if="activePallet" class="mt-3">
              <p class="text-lg font-bold text-slate-900">{{ activePallet.pallet_number }}</p>
              <p class="text-2xl font-bold text-sky-900">{{ formatNumber(activePallet.current_weight_kg) }} / {{ formatNumber(activePallet.capacity_kg) }} KG</p>
              <p class="text-xs font-bold text-slate-500">{{ activePallet.status }}</p>
            </div>
            <p v-else class="mt-3 text-xs text-rose-700">Tidak ada pallet aktif. Kembali ke Step 2.</p>
            <div v-if="activePallet" class="mt-4 grid gap-3 md:grid-cols-2">
              <input ref="barcodeInput" v-model="barcode" type="text" class="h-11 rounded-md border border-slate-300 bg-white px-3 font-mono text-sm text-slate-900 caret-slate-900 placeholder:text-slate-400" placeholder="Scan barcode lalu Enter" @keydown.enter.prevent="scanBarcode" />
              <div class="flex gap-2">
                <button type="button" :disabled="scanning || activePallet.status === 'FULL'" class="h-11 rounded-md bg-sky-900 px-4 text-xs font-bold text-white disabled:opacity-60" @click="scanBarcode">{{ scanning ? 'Scanning...' : 'Scan' }}</button>
                <button type="button" class="h-11 rounded-md border border-slate-300 px-4 text-xs font-bold text-slate-700" @click="cameraActive ? stopCamera() : startCamera()">{{ cameraActive ? 'Tutup Kamera' : 'Scan Kamera' }}</button>
              </div>
            </div>
            <div v-if="cameraActive" class="mt-4 rounded-lg border border-slate-200 p-3"><div id="inspection-camera" class="w-full"></div></div>
            <div v-if="activePallet" class="mt-4">
              <button type="button" :disabled="finishing" class="rounded-md bg-amber-700 px-4 py-2 text-xs font-bold text-white disabled:opacity-60" @click="finishPallet">{{ finishing ? 'Menutup...' : 'Finish Pallet' }}</button>
              <p class="mt-2 text-xs text-slate-500">Pallet belum full tetap boleh difinish.</p>
            </div>
          </div>
          <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-4 py-3"><h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Scan Terakhir</h2></div>
            <div class="max-h-[420px] overflow-auto divide-y divide-slate-100">
              <div v-for="scan in activePallet?.scans.slice().reverse() ?? []" :key="scan.id" class="px-4 py-3">
                <p class="font-mono text-xs font-bold text-slate-900">{{ scan.barcode }}</p>
                <p class="text-xs text-slate-600">{{ scan.item_description }}</p>
                <p class="text-[11px] text-slate-500">{{ scan.sku }} · {{ formatNumber(scan.weight_kg) }} KG</p>
              </div>
              <p v-if="!activePallet?.scans.length" class="px-4 py-8 text-center text-xs text-slate-500">Belum ada scan.</p>
            </div>
          </div>
        </section>

        <section v-if="activeStep === 4 && session" class="mt-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
          <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Step 4 — Pallet Selesai</h2>
          <div class="mt-3 divide-y divide-slate-100">
            <div v-for="pallet in session.pallets.filter((row) => row.status === 'CLOSED')" :key="pallet.id" class="flex items-center justify-between py-3">
              <div><p class="text-xs font-bold text-slate-900">{{ pallet.pallet_number }}</p><p class="text-[11px] text-slate-500">{{ pallet.scans.length }} barcode · {{ formatNumber(pallet.current_weight_kg) }} KG</p></div>
              <span class="rounded bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-700">CLOSED</span>
            </div>
          </div>
          <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="rounded-md bg-sky-900 px-4 py-2 text-xs font-bold text-white" @click="activeStep = 2">Buat Pallet Baru</button>
            <button type="button" class="rounded-md border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700" @click="activeStep = 5">Lanjut Review Missing</button>
          </div>
        </section>

        <section v-if="activeStep === 5 && session" class="mt-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
          <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Step 5 — Review Missing</h2>
          <div class="mt-3 max-h-[320px] overflow-auto divide-y divide-slate-100">
            <div v-for="item in session.missing_items" :key="item.barcode" class="py-3">
              <p class="font-mono text-xs font-bold text-slate-900">{{ item.barcode }}</p><p class="text-xs text-slate-600">{{ item.item_description }}</p><p class="text-[11px] text-slate-500">{{ item.sku }} · {{ formatNumber(item.weight_kg) }} KG</p>
            </div>
            <p v-if="session.missing_items.length === 0" class="py-8 text-center text-xs text-emerald-700">Semua barcode instruction sudah discan.</p>
          </div>
          <label class="mt-4 flex items-center gap-2 text-xs font-bold text-slate-700"><input v-model="confirmedMissing" type="checkbox" />Saya sudah meninjau daftar missing barcode.</label>
          <button type="button" :disabled="!confirmedMissing || completing" class="mt-3 rounded-md bg-sky-900 px-4 py-2 text-xs font-bold text-white disabled:opacity-60" @click="completeSession">{{ completing ? 'Menutup...' : 'Selesaikan Pemeriksaan' }}</button>
        </section>

        <section v-if="activeStep === 6 && session" class="mt-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Step 6 — Preview Payload 4.2</h2><p class="mt-1 text-xs text-slate-500">Preview hanya dibuat setelah pemeriksaan selesai.</p></div>
            <button type="button" :disabled="previewing || session.status !== 'CLOSED'" class="rounded-md bg-sky-900 px-4 py-2 text-xs font-bold text-white disabled:opacity-60" @click="generatePreview">{{ previewing ? 'Membuat...' : 'Generate Preview 4.2' }}</button>
          </div>
          <div v-if="previewPayload" class="mt-4">
            <div class="mb-2 flex flex-wrap gap-2 text-[11px] text-slate-500"><span>GR: {{ previewDefaults.gr_number }}</span><span>Warehouse: {{ previewDefaults.warehouse }}</span><span>Location: {{ previewDefaults['items[].location'] }}</span></div>
            <pre class="max-h-[520px] overflow-auto rounded-lg bg-slate-950 p-4 text-xs leading-5 text-sky-100"><code>{{ formatJson(previewPayload) }}</code></pre>
            <button type="button" class="mt-3 rounded-md bg-emerald-700 px-4 py-2 text-xs font-bold text-white" @click="activeStep = 7">Lanjut ke Send Manual</button>
          </div>
        </section>

        <section v-if="activeStep === 7 && session" class="mt-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
          <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Step 7 — Send Manual 4.2</h2>
          <div v-if="previewPayload">
            <label class="mt-3 block max-w-xl text-xs font-bold text-slate-600">X-Request-ID
              <div class="mt-1 flex gap-2"><input v-model="requestId" type="text" class="h-10 min-w-0 flex-1 rounded-md border border-slate-300 bg-white px-3 font-mono text-sm text-slate-900 caret-slate-900" /><button type="button" class="rounded-md border border-slate-300 px-3 text-xs font-bold text-slate-700" @click="generateRequestId">Generate</button></div>
            </label>
            <button type="button" :disabled="sending || !requestId.trim()" class="mt-3 rounded-md bg-emerald-700 px-4 py-2 text-xs font-bold text-white disabled:opacity-60" @click="sendPreview">{{ sending ? 'Mengirim...' : 'Kirim 4.2 Manual ke EBA' }}</button>
            <div v-if="sendError" class="mt-3 rounded-md bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">{{ sendError }}</div>
            <div v-if="sendResponse" class="mt-3"><p class="mb-2 text-[11px] font-bold uppercase text-slate-500">Response EBA</p><pre class="max-h-[360px] overflow-auto rounded-lg bg-slate-950 p-4 text-xs leading-5 text-sky-100"><code>{{ formatJson(sendResponse) }}</code></pre></div>
          </div>
          <p v-else class="mt-3 text-xs text-rose-700">Preview belum tersedia. Kembali ke Step 6.</p>
        </section>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import axios from 'axios';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({
  instructions: { type: Array, default: () => [] },
  sessions: { type: Array, default: () => [] },
});

const instructions = ref([...props.instructions]);
const selectedInstructionId = ref('');
const session = ref(props.sessions.find((row) => row.status === 'OPEN') ?? props.sessions[0] ?? null);
const capacityKg = ref('');
const barcode = ref('');
const barcodeInput = ref(null);
const errorMessage = ref('');
const starting = ref(false);
const creatingPallet = ref(false);
const scanning = ref(false);
const finishing = ref(false);
const completing = ref(false);
const confirmedMissing = ref(false);
const previewPayload = ref(null);
const previewDefaults = ref({});
const previewing = ref(false);
const requestId = ref('');
const sending = ref(false);
const sendError = ref('');
const sendResponse = ref(null);
const cameraActive = ref(false);
let camera = null;

const wizardSteps = [
  { number: 1, label: 'Pilih Dokumen', description: 'Pilih instruksi dan mulai pemeriksaan.' },
  { number: 2, label: 'Buat Pallet', description: 'Isi kapasitas full pallet dalam KG.' },
  { number: 3, label: 'Scan Barcode', description: 'Scan barcode unik per karung.' },
  { number: 4, label: 'Pallet Selesai', description: 'Finish pallet dan lanjut pallet baru atau review missing.' },
  { number: 5, label: 'Review Missing', description: 'Tinjau barcode yang tidak discan.' },
  { number: 6, label: 'Preview 4.2', description: 'Generate payload preview setelah pemeriksaan selesai.' },
  { number: 7, label: 'Send Manual', description: 'Input request ID dan kirim 4.2 ke EBA.' },
];
const activeStep = ref(1);

const highestStep = computed(() => {
  if (!session.value) return 1;
  if (session.value.status === 'CLOSED') return previewPayload.value ? 7 : 6;
  if (session.value.pallets.some((pallet) => ['OPEN', 'FULL'].includes(pallet.status))) return 3;
  if (session.value.pallets.some((pallet) => pallet.status === 'CLOSED')) return 5;
  return 2;
});

const activePallet = computed(() =>
  session.value?.pallets.find((pallet) => ['OPEN', 'FULL'].includes(pallet.status)) ?? null,
);

function csrfHeaders() {
  return { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' };
}

async function startSession() {
  starting.value = true;
  errorMessage.value = '';
  try {
    const result = await axios.post('/gmisl/cross-odoo/external-warehouse-integration/inspection/start', {
      integration_request_id: Number(selectedInstructionId.value),
    }, { headers: csrfHeaders() });
    session.value = result.data.session;
    activeStep.value = 2;
  } catch (error) {
    errorMessage.value = error.response?.data?.message ?? error.message;
  } finally {
    starting.value = false;
  }
}

async function createPallet() {
  creatingPallet.value = true;
  errorMessage.value = '';
  try {
    const result = await axios.post(`/gmisl/cross-odoo/external-warehouse-integration/inspection/${session.value.id}/pallet`, {
      capacity_kg: Number(capacityKg.value),
    }, { headers: csrfHeaders() });
    session.value.pallets.push(result.data.pallet);
    activeStep.value = 3;
    capacityKg.value = '';
    setTimeout(() => barcodeInput.value?.focus(), 50);
  } catch (error) {
    errorMessage.value = error.response?.data?.message ?? error.message;
  } finally {
    creatingPallet.value = false;
  }
}

async function scanBarcode() {
  if (!activePallet.value || !barcode.value.trim()) return;
  scanning.value = true;
  errorMessage.value = '';
  const value = barcode.value.trim();
  barcode.value = '';
  try {
    const result = await axios.post(`/gmisl/cross-odoo/external-warehouse-integration/inspection/${session.value.id}/scan`, {
      pallet_id: activePallet.value.id,
      barcode: value,
    }, { headers: csrfHeaders() });
    const index = session.value.pallets.findIndex((pallet) => pallet.id === result.data.pallet.id);
    session.value.pallets[index] = result.data.pallet;
    session.value.missing_items = session.value.missing_items.filter((item) => item.barcode !== value);
    setTimeout(() => barcodeInput.value?.focus(), 50);
  } catch (error) {
    errorMessage.value = error.response?.data?.message ?? error.message;
  } finally {
    scanning.value = false;
  }
}

async function finishPallet() {
  finishing.value = true;
  errorMessage.value = '';
  try {
    const result = await axios.post(`/gmisl/cross-odoo/external-warehouse-integration/inspection/${session.value.id}/pallet/${activePallet.value.id}/finish`, {}, {
      headers: csrfHeaders(),
    });
    const index = session.value.pallets.findIndex((pallet) => pallet.id === result.data.pallet.id);
    session.value.pallets[index] = result.data.pallet;
    activeStep.value = 4;
  } catch (error) {
    errorMessage.value = error.response?.data?.message ?? error.message;
  } finally {
    finishing.value = false;
  }
}

async function completeSession() {
  completing.value = true;
  errorMessage.value = '';
  try {
    const result = await axios.post(`/gmisl/cross-odoo/external-warehouse-integration/inspection/${session.value.id}/complete`, {
      confirmed_missing_reviewed: true,
    }, { headers: csrfHeaders() });
    session.value = result.data.session;
    activeStep.value = 6;
  } catch (error) {
    errorMessage.value = error.response?.data?.message ?? error.message;
  } finally {
    completing.value = false;
  }
}

async function generatePreview() {
  previewing.value = true;
  errorMessage.value = '';
  try {
    const result = await axios.post(`/gmisl/cross-odoo/external-warehouse-integration/inspection/${session.value.id}/preview-4-2`, {}, {
      headers: csrfHeaders(),
    });
    previewPayload.value = result.data.payload;
    previewDefaults.value = result.data.defaults;
    generateRequestId();
  } catch (error) {
    errorMessage.value = error.response?.data?.message ?? error.message;
  } finally {
    previewing.value = false;
  }
}

function generateRequestId() {
  requestId.value = `GMI-4.2-TEMP-${session.value.id}-${Date.now()}`;
}

async function sendPreview() {
  sending.value = true;
  sendError.value = '';
  sendResponse.value = null;
  try {
    const result = await axios.post('/gmisl/cross-odoo/external-warehouse-integration/outbound/send', {
      contract_type: '4.2',
      request_id: requestId.value.trim(),
      payload: previewPayload.value,
    }, { headers: csrfHeaders() });
    sendResponse.value = result.data;
  } catch (error) {
    sendResponse.value = error.response?.data ?? { message: error.message };
    sendError.value = error.response?.data?.message ?? error.message;
  } finally {
    sending.value = false;
  }
}

async function startCamera() {
  errorMessage.value = '';
  try {
    const { Html5Qrcode } = await import('html5-qrcode');
    camera = new Html5Qrcode('inspection-camera');
    const cameras = await Html5Qrcode.getCameras();
    if (!cameras.length) throw new Error('Kamera tidak ditemukan.');
    cameraActive.value = true;
    await camera.start(cameras[0].id, { fps: 10, qrbox: { width: 280, height: 180 } }, (decodedText) => {
      if (!scanning.value) {
        barcode.value = decodedText;
        scanBarcode();
      }
    }, () => {});
  } catch (error) {
    cameraActive.value = false;
    errorMessage.value = error.message;
  }
}

async function stopCamera() {
  if (camera) {
    await camera.stop().catch(() => {});
    await camera.clear().catch(() => {});
    camera = null;
  }
  cameraActive.value = false;
}

function formatNumber(value) {
  return Number(value ?? 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

function formatJson(value) {
  return JSON.stringify(value ?? {}, null, 2);
}

onBeforeUnmount(() => {
  stopCamera();
});
</script>

<style scoped>
.stepper-scroll {
  scrollbar-width: none;
  -ms-overflow-style: none;
}

.stepper-scroll::-webkit-scrollbar {
  display: none;
}
</style>

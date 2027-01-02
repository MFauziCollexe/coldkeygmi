<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-[1900px] px-4 py-5 lg:px-6">
          <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
              <div class="mb-2 flex items-center gap-2">
                <span class="rounded bg-sky-900 px-2 py-1 text-[10px] font-bold text-white">INBOUND</span>
                <span class="rounded bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-700">REQUEST MONITOR</span>
              </div>
              <h1 class="text-xl font-bold tracking-tight text-slate-900">External Warehouse Integration</h1>
              <p class="mt-1 text-xs text-slate-500">
                Monitor request API yang dikirim customer/WMS ke endpoint Gudang EXTERNAL.
              </p>
            </div>

            <button
              type="button"
              :disabled="refreshing"
              class="inline-flex items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-60"
              @click="refreshRequests"
            >
              <RefreshCw class="h-3.5 w-3.5" :class="refreshing ? 'animate-spin' : ''" />
              {{ refreshing ? 'Memuat...' : 'Refresh Request' }}
            </button>
          </div>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] px-4 py-5 lg:px-6">
        <section v-if="selectedEndpoint">
          <div
            class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"
          >
            <div class="flex items-start justify-between gap-3">
              <div>
                <div class="flex items-center gap-2">
                  <span class="rounded bg-sky-900 px-2 py-1 text-[10px] font-bold text-white">POST</span>
                  <span class="text-xs font-bold text-sky-900">{{ selectedEndpoint.contract }}</span>
                </div>
                <p class="mt-2 text-sm font-bold text-slate-800">{{ selectedEndpoint.title }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ selectedEndpoint.description }}</p>
              </div>
              <span class="rounded bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-700">RECEIVER</span>
            </div>
            <div class="mt-3 rounded-md bg-slate-950 px-3 py-2 font-mono text-xs text-sky-200">
              {{ selectedEndpoint.path }}
            </div>
          </div>
        </section>

        <section class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
          <div v-for="stat in statistics" :key="stat.label" class="rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ stat.label }}</p>
            <p class="mt-1 text-2xl font-bold" :class="stat.color">{{ stat.value }}</p>
          </div>
        </section>

        <section class="mt-4 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
          <div class="flex items-center justify-end gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3">
            <label class="relative block w-full sm:w-72">
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
              <input
                v-model="search"
                type="search"
                class="h-9 w-full rounded-md border border-slate-300 bg-white pl-9 pr-3 text-xs text-black caret-black outline-none placeholder:text-slate-400 focus:border-sky-500"
                placeholder="Cari request ID atau document..."
              />
            </label>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-xs">
              <thead class="bg-sky-950 text-[10px] uppercase text-sky-100">
                <tr>
                  <th class="px-4 py-3 font-bold">Waktu Diterima</th>
                  <th class="px-4 py-3 font-bold">Kontrak</th>
                  <th class="px-4 py-3 font-bold">Request ID</th>
                  <th class="px-4 py-3 font-bold">Document</th>
                  <th class="px-4 py-3 font-bold">Validasi</th>
                  <th class="px-4 py-3 font-bold">HTTP</th>
                  <th class="px-4 py-3 font-bold">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr
                  v-for="request in filteredRequests"
                  :key="request.id"
                  class="cursor-pointer hover:bg-sky-50"
                  :class="selectedRequest?.id === request.id ? 'bg-sky-50' : ''"
                  @click="selectedRequest = request"
                >
                  <td class="px-4 py-3 text-slate-600">{{ formatDate(request.received_at) }}</td>
                  <td class="px-4 py-3">
                    <span class="rounded bg-sky-100 px-2 py-1 font-bold text-sky-800">{{ request.contract_type }}</span>
                  </td>
                  <td class="px-4 py-3 font-mono text-slate-700">{{ request.request_id || '-' }}</td>
                  <td class="px-4 py-3 font-bold text-slate-800">{{ request.document_number || '-' }}</td>
                  <td class="px-4 py-3">
                    <span class="rounded px-2 py-1 font-bold" :class="request.validation_status === 'VALID'
                      ? 'bg-emerald-100 text-emerald-700'
                      : 'bg-rose-100 text-rose-700'">
                      {{ request.validation_status }}
                    </span>
                  </td>
                  <td class="px-4 py-3">
                    <span class="font-bold" :class="request.http_status < 400 ? 'text-emerald-700' : 'text-rose-700'">
                      {{ request.http_status }}
                    </span>
                  </td>
                  <td class="px-4 py-3">
                    <button type="button" class="font-bold text-sky-700 hover:text-sky-900">Lihat Detail</button>
                  </td>
                </tr>
                <tr v-if="filteredRequests.length === 0">
                  <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                    Belum ada request masuk untuk filter ini.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section v-if="selectedRequest" class="mt-4 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
          <div class="flex border-b border-slate-200 bg-slate-50">
            <button
              v-for="tab in detailTabs"
              :key="tab"
              type="button"
              class="border-b-2 px-4 py-3 text-xs font-bold"
              :class="activeDetailTab === tab
                ? 'border-sky-700 text-sky-700'
                : 'border-transparent text-slate-500 hover:text-slate-800'"
              @click="activeDetailTab = tab"
            >
              {{ tab }}
            </button>
          </div>

          <div v-if="activeDetailTab === 'Request Body'">
            <div class="border-b border-slate-200 px-4 py-3">
              <p class="text-[11px] text-slate-500">Request ID: {{ selectedRequest.request_id || '-' }}</p>
            </div>
            <pre class="max-h-[420px] overflow-auto bg-slate-950 p-4 text-xs leading-6 text-sky-100"><code>{{ formatJson(selectedRequest.payload) }}</code></pre>
          </div>

          <div v-else-if="activeDetailTab === 'Response Body'">
            <div class="border-b border-slate-200 px-4 py-3">
              <p class="text-[11px] text-slate-500">
                HTTP {{ selectedRequest.http_status }} · {{ selectedRequest.error_code || 'SUCCESS' }}
              </p>
            </div>
            <pre class="max-h-[420px] overflow-auto bg-slate-950 p-4 text-xs leading-6 text-sky-100"><code>{{ formatJson(selectedRequest.response_payload) }}</code></pre>
          </div>

          <div v-else>
            <div class="border-b border-slate-200 px-4 py-3">
              <p class="text-[11px] text-slate-500">Metadata HTTP yang tersedia untuk request ini.</p>
            </div>
            <pre class="max-h-[420px] overflow-auto bg-slate-950 p-4 text-xs leading-6 text-sky-100"><code>{{ formatJson(httpMetadata) }}</code></pre>
          </div>
        </section>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { RefreshCw, Search } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
  requests: {
    type: Array,
    default: () => [],
  },
});

const endpoints = [
  {
    contract: '4.1',
    title: 'WMS Outbound → EXTERNAL Inbound Instruction',
    description: 'Customer/WMS mengirim instruksi penerimaan barang ke Gudang EXTERNAL.',
    path: '/api/integrasi/v1/external-warehouse-instructions',
  },
  {
    contract: '4.3',
    title: 'EBA Request EXTERNAL Outbound / Customer Instruction',
    description: 'Customer/WMS mengirim instruksi delivery order ke Gudang EXTERNAL.',
    path: '/api/integrasi/v1/customer-instructions',
  },
];

const requests = ref([...props.requests]);
const queryContract = new URLSearchParams(window.location.search).get('contract');
const activeContract = ref(['4.1', '4.3'].includes(queryContract) ? queryContract : '4.1');
const search = ref('');
const refreshing = ref(false);
const selectedRequest = ref(
  requests.value.find((request) => request.contract_type === activeContract.value) ?? null,
);
let refreshTimer = null;
const detailTabs = ['Request Body', 'Response Body', 'HTTP Headers'];
const activeDetailTab = ref('Request Body');
const selectedEndpoint = computed(() =>
  endpoints.find((endpoint) => endpoint.contract === activeContract.value) ?? null,
);

const contractRequests = computed(() =>
  requests.value.filter((request) => request.contract_type === activeContract.value),
);

const filteredRequests = computed(() => {
  const term = search.value.trim().toLowerCase();

  return contractRequests.value.filter((request) => {
    const searchText = [request.request_id, request.document_number, request.error_code]
      .map((value) => String(value ?? '').toLowerCase())
      .join(' ');

    return !term || searchText.includes(term);
  });
});

const statistics = computed(() => [
  { label: 'Total Request', value: contractRequests.value.length, color: 'text-slate-800' },
  { label: 'Valid', value: contractRequests.value.filter((request) => request.validation_status === 'VALID').length, color: 'text-emerald-700' },
  { label: 'Invalid', value: contractRequests.value.filter((request) => request.validation_status === 'INVALID').length, color: 'text-rose-700' },
  { label: 'HTTP 201', value: contractRequests.value.filter((request) => request.http_status === 201).length, color: 'text-sky-700' },
]);

const httpMetadata = computed(() => ({
  'HTTP Status': selectedRequest.value?.http_status ?? null,
  'X-Request-ID': selectedRequest.value?.request_id ?? null,
  'Received At': selectedRequest.value?.received_at ?? null,
  'Error Code': selectedRequest.value?.error_code ?? null,
  'Error Message': selectedRequest.value?.error_message ?? null,
}));

async function refreshRequests() {
  if (refreshing.value) return;
  refreshing.value = true;

  try {
    const response = await fetch('/gmisl/cross-odoo/external-warehouse-integration/requests', {
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });

    if (!response.ok) throw new Error(`HTTP ${response.status}`);

    const data = await response.json();
    requests.value = Array.isArray(data.requests) ? data.requests : [];

    const selectedId = selectedRequest.value?.id;
    selectedRequest.value = requests.value.find((request) => request.id === selectedId)
      ?? contractRequests.value[0]
      ?? null;
  } catch (error) {
    window.alert('Gagal memuat request: ' + (error?.message || 'unknown error'));
  } finally {
    refreshing.value = false;
  }

  onMounted(() => {
    refreshTimer = window.setInterval(refreshRequests, 10_000);
  });

  onBeforeUnmount(() => {
    if (refreshTimer !== null) {
      window.clearInterval(refreshTimer);
    }
  });
}

function formatDate(value) {
  if (!value) return '-';
  return new Date(value).toLocaleString('id-ID', {
    dateStyle: 'short',
    timeStyle: 'medium',
  });
}

function formatJson(value) {
  return JSON.stringify(value ?? {}, null, 2);
}
</script>

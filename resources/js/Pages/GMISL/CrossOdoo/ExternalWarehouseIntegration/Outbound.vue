<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800">
      <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-[1900px] px-4 py-5 lg:px-6">
          <div class="mb-2 flex items-center gap-2">
            <span class="rounded bg-amber-700 px-2 py-1 text-[10px] font-bold text-white">OUTBOUND</span>
            <span class="rounded bg-sky-100 px-2 py-1 text-[10px] font-bold text-sky-800">ED25519 SIGNED</span>
          </div>
          <h1 class="text-xl font-bold text-slate-900">Outbound Sender</h1>
          <p class="mt-1 text-xs text-slate-500">Kirim kontrak 4.2 atau 4.4 dari GMI ke WMS EBA.</p>
        </div>
      </header>

      <main class="mx-auto max-w-[1900px] px-4 py-5 lg:px-6">
        <section class="grid gap-4 xl:grid-cols-2">
          <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
            <div class="grid gap-3 sm:grid-cols-2">
              <label class="text-xs font-bold text-slate-600">
                Kontrak
                <select v-model="contractType" class="mt-1 h-9 w-full rounded-md border border-slate-300 px-3 text-sm">
                  <option value="4.2">4.2 - Inbound Confirmation</option>
                  <option value="4.4">4.4 - Outbound Delivery Note</option>
                </select>
              </label>
              <label class="text-xs font-bold text-slate-600">
                X-Request-ID
                <input v-model="requestId" class="mt-1 h-9 w-full rounded-md border border-slate-300 px-3 font-mono text-sm" />
              </label>
            </div>
            <label class="mt-3 block text-xs font-bold text-slate-600">
              JSON Payload
              <textarea v-model="payloadText" rows="24" class="mt-1 w-full rounded-md border border-slate-300 bg-slate-950 p-3 font-mono text-xs leading-5 text-sky-100"></textarea>
            </label>
            <div v-if="sendError" class="mt-3 rounded-md bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">{{ sendError }}</div>
            <button type="button" :disabled="sending" class="mt-3 rounded-md bg-sky-900 px-4 py-2 text-xs font-bold text-white disabled:opacity-60" @click="send">
              {{ sending ? 'Mengirim...' : 'Kirim Signed Request' }}
            </button>
          </div>

          <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
              <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Response WMS EBA</h2>
            </div>
            <pre class="max-h-[520px] overflow-auto bg-slate-950 p-4 text-xs leading-6 text-sky-100"><code>{{ formatJson(response) }}</code></pre>
          </div>
        </section>

        <section class="mt-4 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
          <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
            <h2 class="text-xs font-bold uppercase tracking-wide text-sky-900">Outbound Request Log</h2>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-xs">
              <thead class="bg-sky-950 text-[10px] uppercase text-sky-100">
                <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Kontrak</th><th class="px-4 py-3">Request ID</th><th class="px-4 py-3">Document</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">HTTP</th></tr>
              </thead>
              <tbody class="divide-y">
                <tr v-for="request in requests" :key="request.id" class="cursor-pointer hover:bg-sky-50" @click="selectedRequest = request">
                  <td class="px-4 py-3">{{ formatDate(request.sent_at) }}</td>
                  <td class="px-4 py-3 font-bold">{{ request.contract_type }}</td>
                  <td class="px-4 py-3 font-mono">{{ request.request_id }}</td>
                  <td class="px-4 py-3">{{ request.document_number || '-' }}</td>
                  <td class="px-4 py-3">{{ request.status }}</td>
                  <td class="px-4 py-3">{{ request.http_status || '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section v-if="selectedRequest" class="mt-4 grid gap-4 xl:grid-cols-2">
          <pre class="max-h-[420px] overflow-auto rounded-lg bg-slate-950 p-4 text-xs text-sky-100"><code>{{ formatJson(selectedRequest.payload) }}</code></pre>
          <pre class="max-h-[420px] overflow-auto rounded-lg bg-slate-950 p-4 text-xs text-sky-100"><code>{{ formatJson(selectedRequest.response_payload) }}</code></pre>
        </section>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import axios from 'axios';
import { ref } from 'vue';

const props = defineProps({ requests: { type: Array, default: () => [] } });
const queryContract = new URLSearchParams(window.location.search).get('contract');
const contractType = ref(['4.2', '4.4'].includes(queryContract) ? queryContract : '4.2');
const requestId = ref('');
const payloadText = ref('{\n  \n}');
const response = ref({});
const sendError = ref('');
const sending = ref(false);
const requests = ref([...props.requests]);
const selectedRequest = ref(requests.value[0] ?? null);

async function send() {
  sendError.value = '';
  let payload;
  try {
    payload = JSON.parse(payloadText.value);
  } catch {
    sendError.value = 'JSON payload tidak valid.';
    return;
  }
  if (!requestId.value.trim()) {
    sendError.value = 'X-Request-ID wajib diisi.';
    return;
  }
  sending.value = true;
  try {
    const result = await axios.post('/gmisl/cross-odoo/external-warehouse-integration/outbound/send', {
      contract_type: contractType.value,
      request_id: requestId.value.trim(),
      payload,
    });
    response.value = result.data;
    const logs = await axios.get('/gmisl/cross-odoo/external-warehouse-integration/outbound/logs');
    requests.value = logs.data.requests;
  } catch (error) {
    response.value = error.response?.data ?? { message: error.message };
    sendError.value = error.response?.data?.message ?? error.message;
  } finally {
    sending.value = false;
  }
}

function formatJson(value) {
  return JSON.stringify(value ?? {}, null, 2);
}

function formatDate(value) {
  return value ? new Date(value).toLocaleString('id-ID') : '-';
}
</script>

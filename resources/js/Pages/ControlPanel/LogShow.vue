<template>
  <AppLayout>
    <div class="min-h-full bg-slate-50 text-slate-800" style="zoom: 0.8">
      <header class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-4 px-4 py-4 lg:px-6">
          <div class="flex min-w-0 items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-white shadow-sm">
              <ScrollText class="h-6 w-6" aria-hidden="true" />
            </div>
            <div class="min-w-0">
              <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Log Detail</h1>
              <p class="mt-0.5 text-sm text-slate-500">Detail aktivitas sistem.</p>
            </div>
          </div>
          <Link href="/control-panel/logs" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
            Back to Logs
          </Link>
        </div>
      </header>

      <main class="mx-auto max-w-[1200px] px-4 py-6 lg:px-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">ID</div>
              <div class="mt-1 font-semibold text-slate-800">{{ log.id }}</div>
            </div>
            <div>
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Action</div>
              <div class="mt-1">
                <span :class="actionClass(log.action)" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold">{{ log.action || '-' }}</span>
              </div>
            </div>
            <div>
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Table</div>
              <div class="mt-1 font-semibold text-slate-800">{{ log.table_name || '-' }}</div>
            </div>
            <div>
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Record ID</div>
              <div class="mt-1 font-semibold text-slate-800">{{ log.record_id ?? '-' }}</div>
            </div>
            <div>
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">User</div>
              <div class="mt-1 font-semibold text-slate-800 break-all">{{ log.user_email || '-' }}</div>
            </div>
            <div>
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">IP Address</div>
              <div class="mt-1 font-semibold text-slate-800">{{ log.ip_address || '-' }}</div>
            </div>
            <div class="md:col-span-2">
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Description</div>
              <div class="mt-1 whitespace-pre-wrap font-medium text-slate-800">{{ log.description || '-' }}</div>
            </div>
            <div class="md:col-span-2">
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Created</div>
              <div class="mt-1 font-semibold text-slate-800">{{ formatDate(log.created_date) }}</div>
            </div>
            <div v-if="log.old_values" class="md:col-span-2">
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Old Values</div>
              <pre class="mt-1 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-800">{{ pretty(log.old_values) }}</pre>
            </div>
            <div v-if="log.new_values" class="md:col-span-2">
              <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">New Values</div>
              <pre class="mt-1 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-800">{{ pretty(log.new_values) }}</pre>
            </div>
          </div>
        </div>
      </main>
    </div>
  </AppLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ScrollText } from 'lucide-vue-next';

defineProps({
  log: {
    type: Object,
    required: true,
  },
});

function formatDate(value) {
  if (!value) return '-';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '-';
  return date.toLocaleString();
}

function pretty(value) {
  if (typeof value === 'string') return value;
  try {
    return JSON.stringify(value, null, 2);
  } catch (error) {
    return String(value ?? '');
  }
}

function actionClass(action) {
  if (action === 'CREATE') return 'bg-emerald-200 text-emerald-800';
  if (action === 'UPDATE') return 'bg-amber-100 text-amber-700';
  if (action === 'DELETE') return 'bg-rose-100 text-rose-700';
  return 'bg-slate-100 text-slate-700';
}
</script>

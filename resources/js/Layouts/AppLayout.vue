<template>
  <div class="min-h-screen w-full flex overflow-x-hidden bg-slate-100 text-slate-800">
    <div
      v-if="!hideNavbar && isMobile && sidebarOpen"
      class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
      @click="sidebarOpen = false"
    ></div>

    <Sidebar v-if="!hideNavbar" :open="sidebarOpen" :mobile="isMobile" @update:open="sidebarOpen = $event" />

    <div class="min-w-0 flex-1 flex flex-col">
      <div v-if="$page.props.auth?.impersonation" class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-900">
        <span>You are viewing this session as <strong>{{ $page.props.auth.user?.name }}</strong>. Started by {{ $page.props.auth.impersonation.issued_by_name }}.</span>
        <button type="button" class="rounded border border-amber-400 px-3 py-1 text-xs font-semibold hover:bg-amber-100" @click="stopImpersonation">Stop impersonation</button>
      </div>
      <Topbar @toggle-sidebar="sidebarOpen = !sidebarOpen" />

      <main class="relative min-w-0 flex-1 bg-slate-100">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, computed, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar.vue';
import Topbar from '@/Components/Topbar.vue';

const sidebarOpen = ref(true);
const isMobile = ref(false);
const page = usePage();
const hideNavbar = computed(() => !!page.props.auth?.hide_navbar);
const sessionTimeoutExempt = ref(Boolean(page.props.auth?.session_timeout_exempt));

const IDLE_TIMEOUT_MS = 30 * 60 * 1000;
const SESSION_HEARTBEAT_INTERVAL_MS = 5 * 60 * 1000;
let idleTimer = null;
let sessionHeartbeatTimer = null;
let sessionHeartbeatPending = false;
let isLoggingOut = false;
const LOGIN_PAGE_PATH = '/';

const activityEvents = [
  'mousemove',
  'mousedown',
  'keydown',
  'scroll',
  'touchstart',
  'click',
  'wheel',
];

function clearIdleTimer() {
  if (idleTimer) {
    clearTimeout(idleTimer);
    idleTimer = null;
  }
}

function triggerLogout() {
  if (sessionTimeoutExempt.value) return;
  if (isLoggingOut) return;
  isLoggingOut = true;
  clearIdleTimer();
  window.location.replace('/session-timeout');
}

function stopImpersonation() {
  router.post('/temporary-user-access/stop');
}

function resetIdleTimer() {
  clearIdleTimer();
  if (sessionTimeoutExempt.value) return;
  idleTimer = setTimeout(() => {
    triggerLogout();
  }, IDLE_TIMEOUT_MS);
}

async function sendSessionHeartbeat() {
  if (!sessionTimeoutExempt.value || sessionHeartbeatPending) return;

  const heartbeatUrl = page.props.auth?.session_heartbeat_url;
  if (!heartbeatUrl) {
    console.error('Session heartbeat URL is not available.');
    return;
  }

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  if (!csrfToken) {
    console.error('Session heartbeat cannot be sent because the CSRF token is unavailable.');
    return;
  }

  sessionHeartbeatPending = true;
  try {
    const response = await fetch(heartbeatUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      cache: 'no-store',
    });

    if (!response.ok) {
      throw new Error(`Session heartbeat failed with status ${response.status}.`);
    }

    const result = await response.json();
    if (result.exempt === false) {
      sessionTimeoutExempt.value = false;
    }
  } catch (error) {
    console.error('Unable to keep the exempt user session active.', error);
  } finally {
    sessionHeartbeatPending = false;
  }
}

function configureSessionTimeout() {
  clearIdleTimer();
  if (sessionHeartbeatTimer) {
    clearInterval(sessionHeartbeatTimer);
    sessionHeartbeatTimer = null;
  }

  if (!sessionTimeoutExempt.value) {
    resetIdleTimer();
    return;
  }

  sendSessionHeartbeat();
  sessionHeartbeatTimer = setInterval(sendSessionHeartbeat, SESSION_HEARTBEAT_INTERVAL_MS);
}

function onActivity() {
  resetIdleTimer();
}

function syncViewportState() {
  isMobile.value = window.innerWidth < 1024;
  sidebarOpen.value = !isMobile.value;
}

watch(() => page.props.auth?.session_timeout_exempt, (isExempt) => {
  sessionTimeoutExempt.value = Boolean(isExempt);
});
watch(sessionTimeoutExempt, configureSessionTimeout);

onMounted(() => {
  syncViewportState();
  configureSessionTimeout();
  window.addEventListener('resize', syncViewportState);
  activityEvents.forEach((eventName) => {
    window.addEventListener(eventName, onActivity, { passive: true });
  });
});

onBeforeUnmount(() => {
  clearIdleTimer();
  if (sessionHeartbeatTimer) {
    clearInterval(sessionHeartbeatTimer);
    sessionHeartbeatTimer = null;
  }
  window.removeEventListener('resize', syncViewportState);
  activityEvents.forEach((eventName) => {
    window.removeEventListener(eventName, onActivity);
  });
});
</script>

<style scoped>
/* minimal styles */
</style>








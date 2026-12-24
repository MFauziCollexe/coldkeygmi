<template>
  <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-slate-200/90 bg-white px-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)] sm:px-6">
    <div class="flex min-w-0 items-center gap-3">
      <button
        type="button"
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600 transition hover:bg-slate-100"
        aria-label="Buka atau tutup navigasi"
        @click="$emit('toggle-sidebar')"
      >
        <Menu class="h-4 w-4" aria-hidden="true" />
      </button>

      <div class="hidden min-w-0 flex-col sm:flex">
        <div class="flex items-center gap-1.5 truncate text-xs text-slate-500">
          <span>{{ breadcrumbModule }}</span>
          <ChevronRight class="h-3 w-3 shrink-0 text-slate-400" aria-hidden="true" />
          <span class="truncate font-semibold text-[#233D4C]">{{ breadcrumbTitle }}</span>
        </div>
        <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[11px] text-slate-400">
          <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-medium text-slate-500">
            {{ appVersion }} <span aria-hidden="true">·</span> Commit {{ gitCommit }}
          </span>
          <span class="hidden md:inline">· {{ breadcrumbContext }}</span>
        </div>
      </div>
    </div>

    <div class="flex shrink-0 items-center gap-3">
      <div ref="notificationMenuRoot" class="relative">
        <button
          type="button"
          class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50"
          aria-label="Notifikasi"
          :aria-expanded="notificationOpen"
          aria-haspopup="menu"
          @click="notificationOpen = !notificationOpen"
        >
          <Bell class="h-4 w-4" aria-hidden="true" />
          <span
            v-if="unreadNotificationCount > 0"
            class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-orange-500 px-1 text-[10px] font-bold text-white"
          >
            {{ unreadNotificationCount > 99 ? '99+' : unreadNotificationCount }}
          </span>
        </button>

        <div
          v-if="notificationOpen"
          role="menu"
          class="absolute right-0 z-50 mt-2 w-[22rem] overflow-hidden rounded-xl border border-slate-200 bg-white text-sm shadow-xl"
        >
          <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
            <div class="text-xs font-bold text-slate-900">Notifikasi</div>
            <div class="mt-0.5 text-[11px] text-slate-500">{{ unreadNotificationCount }} belum dibaca</div>
          </div>
          <div class="max-h-96 overflow-y-auto">
            <button
              v-for="notification in notifications"
              :key="notification.id"
              type="button"
              role="menuitem"
              class="block w-full border-b border-slate-100 px-4 py-3 text-left transition hover:bg-slate-50"
              :class="notification.read_at ? 'bg-white' : 'bg-orange-50/60'"
              @click="openNotification(notification)"
            >
              <div class="text-xs font-semibold text-slate-800">{{ notification.data?.message || 'Notifikasi baru' }}</div>
              <div v-if="notification.data?.title" class="mt-1 truncate text-[11px] text-slate-500">{{ notification.data.title }}</div>
              <div class="mt-1 text-[10px] text-slate-400">{{ formatNotificationTime(notification.created_at) }}</div>
            </button>
            <div v-if="notifications.length === 0" class="px-4 py-8 text-center text-xs text-slate-400">
              Belum ada notifikasi.
            </div>
          </div>
        </div>
      </div>

      <div class="h-6 w-px bg-slate-200" aria-hidden="true"></div>

      <div ref="profileMenuRoot" class="relative">
        <button
          type="button"
          class="flex items-center gap-2 rounded-xl border border-transparent py-1 pl-2 pr-1.5 transition hover:border-slate-200 hover:bg-slate-50"
          :aria-expanded="profileOpen"
          aria-haspopup="menu"
          aria-label="Menu profil pengguna"
          @click="profileOpen = !profileOpen"
        >
          <div class="hidden text-right leading-tight sm:block">
            <div class="text-xs font-bold text-slate-800">{{ shortUserName }}</div>
            <div class="max-w-52 truncate text-[11px] text-slate-400">{{ userEmail }}</div>
          </div>
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#233D4C] text-xs font-bold text-white ring-2 ring-orange-500/30">
            {{ userInitials }}
          </div>
          <ChevronDown :class="['h-3.5 w-3.5 text-slate-400 transition-transform', profileOpen && 'rotate-180']" aria-hidden="true" />
        </button>

        <div
          v-if="profileOpen"
          role="menu"
          class="absolute right-0 z-50 mt-2 w-72 overflow-hidden rounded-xl border border-slate-200 bg-white text-sm shadow-xl"
        >
          <div class="flex items-center gap-3 border-b border-slate-200/80 bg-slate-50 px-4 py-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#233D4C] text-sm font-bold text-white">
              {{ userInitials }}
            </div>
            <div class="min-w-0">
              <div class="truncate text-xs font-bold text-slate-900">{{ displayUserName }}</div>
              <div class="truncate text-[11px] text-slate-500">{{ userEmail }}</div>
              <span class="mt-1 inline-block rounded bg-orange-100 px-1.5 py-0.5 text-[10px] font-semibold text-orange-600">
                {{ userRole }}
              </span>
            </div>
          </div>

          <div class="space-y-0.5 p-1.5">
            <button
              type="button"
              role="menuitem"
              class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-100"
              @click="openProfileModal"
            >
              <User class="h-3.5 w-3.5 text-slate-500" aria-hidden="true" />
              <span>My Profile</span>
            </button>
            <button
              type="button"
              role="menuitem"
              class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 transition hover:bg-slate-100"
              @click="openPasswordModal"
            >
              <KeyRound class="h-3.5 w-3.5 text-slate-500" aria-hidden="true" />
              <span>Change password</span>
            </button>
          </div>

          <div class="border-t border-slate-100 bg-slate-50/50 p-1.5">
            <button
              type="button"
              role="menuitem"
              class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
              @click="signOut"
            >
              <LogOut class="h-3.5 w-3.5" aria-hidden="true" />
              <span>Sign out</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </header>

  <div
    v-if="passwordModalOpen"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4"
    @click.self="closePasswordModal"
  >
    <section
      role="dialog"
      aria-modal="true"
      aria-labelledby="change-password-title"
      class="w-full max-w-md rounded-xl border border-slate-700 bg-slate-800 p-6 text-slate-100 shadow-2xl"
    >
      <div class="mb-5 flex items-center justify-between">
        <h2 id="change-password-title" class="text-lg font-semibold">Change password</h2>
        <button type="button" class="text-slate-400 transition hover:text-white" aria-label="Close" @click="closePasswordModal">
          &times;
        </button>
      </div>

      <form class="space-y-4" @submit.prevent="submitPasswordChange">
        <PasswordInput
          v-model="passwordForm.current_password"
          label="Current password"
          placeholder="Enter current password"
          required
          autocomplete="current-password"
          :error="passwordForm.errors.current_password || ''"
        />
        <PasswordInput
          v-model="passwordForm.password"
          label="New password"
          placeholder="Enter new password"
          required
          autocomplete="new-password"
          :error="passwordForm.errors.password || ''"
        />
        <PasswordInput
          v-model="passwordForm.password_confirmation"
          label="Confirm new password"
          placeholder="Re-enter new password"
          required
          autocomplete="new-password"
          :error="passwordForm.errors.password_confirmation || ''"
        />
        <p v-if="passwordForm.wasSuccessful" class="text-sm text-emerald-300">
          Password berhasil diubah.
        </p>
        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-600 px-4 py-2 text-sm text-slate-200 transition hover:bg-slate-700"
            @click="closePasswordModal"
          >
            Cancel
          </button>
          <button
            type="submit"
            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="passwordForm.processing"
          >
            {{ passwordForm.processing ? 'Saving...' : 'Save password' }}
          </button>
        </div>
      </form>
    </section>
  </div>

  <div
    v-if="profileModalOpen"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4"
    @click.self="profileModalOpen = false"
  >
    <section
      role="dialog"
      aria-modal="true"
      aria-labelledby="profile-title"
      class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 text-slate-800 shadow-2xl"
    >
      <div class="mb-5 flex items-center justify-between">
        <h2 id="profile-title" class="text-lg font-semibold">My Profile</h2>
        <button type="button" class="text-slate-400 transition hover:text-slate-700" aria-label="Close" @click="profileModalOpen = false">
          &times;
        </button>
      </div>
      <dl class="space-y-4 text-sm">
        <div>
          <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Name</dt>
          <dd class="mt-1 font-semibold text-slate-800">{{ displayUserName }}</dd>
        </div>
        <div>
          <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Email</dt>
          <dd class="mt-1 text-slate-700">{{ userEmail || '-' }}</dd>
        </div>
        <div>
          <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Role</dt>
          <dd class="mt-1 text-slate-700">{{ userRole }}</dd>
        </div>
      </dl>
    </section>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Bell, ChevronDown, ChevronRight, KeyRound, LogOut, Menu, User } from 'lucide-vue-next';
import PasswordInput from '@/Components/PasswordInput.vue';

defineEmits(['toggle-sidebar']);

const profileOpen = ref(false);
const notificationOpen = ref(false);
const passwordModalOpen = ref(false);
const profileModalOpen = ref(false);
const profileMenuRoot = ref(null);
const notificationMenuRoot = ref(null);
const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});
const page = usePage();
const appVersion = __APP_VERSION__;
const gitCommit = __GIT_COMMIT__;

const displayUserName = computed(() => {
  const currentUser = page.props.auth?.user;

  if (!currentUser) return 'Guest';
  return currentUser.alias_name || currentUser.name || 'Guest';
});

const shortUserName = computed(() => displayUserName.value.trim().split(/\s+/)[0] || 'Guest');
const userInitials = computed(() => {
  const words = displayUserName.value.trim().split(/\s+/).filter(Boolean);
  if (!words.length) return 'GU';
  if (words.length === 1) return words[0].slice(0, 2).toUpperCase();
  return `${words[0][0]}${words[words.length - 1][0]}`.toUpperCase();
});
const userEmail = computed(() => page.props.auth?.user?.email || '');
const userRole = computed(() => page.props.auth?.is_admin || page.props.is_admin ? 'Administrator' : 'User');
const notifications = computed(() => page.props.auth?.notifications?.items || []);
const unreadNotificationCount = computed(() => page.props.auth?.notifications?.unread_count || 0);

const breadcrumbModule = computed(() => {
  const component = String(page.component || '');
  return component.startsWith('GMISL/') ? 'GMISL' : (component.split('/')[0] || 'ERP');
});

const breadcrumbTitle = computed(() => {
  if (page.component === 'GMISL/Utility/Tickets/Show') {
    return `Tickets / ${page.props.ticket?.ticket_number || 'Ticket Details'}`;
  }

  const parts = String(page.component || '').split('/').filter(Boolean);
  if (parts[parts.length - 1] === 'Index') parts.pop();

  const pageName = parts[parts.length - 1] || 'Dashboard';
  const readableName = pageName.replace(/([a-z0-9])([A-Z])/g, '$1 $2');
  return parts.includes('CrossOdoo') ? `Cross Odoo - ${readableName}` : readableName;
});

const breadcrumbContext = computed(() => (
  page.component === 'GMISL/Utility/Tickets/Show'
    ? 'Internal Ticketing & SLA Tracker'
    : 'Developed by Mukhammad Fauzi'
));

function handleDocumentClick(event) {
  if (profileMenuRoot.value && !profileMenuRoot.value.contains(event.target)) {
    profileOpen.value = false;
  }
  if (notificationMenuRoot.value && !notificationMenuRoot.value.contains(event.target)) {
    notificationOpen.value = false;
  }
}

function openNotification(notification) {
  notificationOpen.value = false;
  router.post(`/notifications/${notification.id}/read`, {}, {
    preserveScroll: true,
  });
}

function formatNotificationTime(value) {
  if (!value) return '';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '';
  return date.toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  });
}

function openPasswordModal() {
  profileOpen.value = false;
  passwordForm.reset();
  passwordForm.clearErrors();
  passwordModalOpen.value = true;
}

function openProfileModal() {
  profileOpen.value = false;
  profileModalOpen.value = true;
}

function closePasswordModal() {
  passwordModalOpen.value = false;
  passwordForm.reset();
  passwordForm.clearErrors();
}

function submitPasswordChange() {
  passwordForm.put('/password', {
    preserveScroll: true,
    onSuccess: () => closePasswordModal(),
  });
}

function signOut() {
  profileOpen.value = false;
  router.post('/logout', {}, {
    preserveState: false,
    onSuccess: () => {
      window.location.replace('/');
    },
  });
}

onMounted(() => document.addEventListener('click', handleDocumentClick));
onBeforeUnmount(() => document.removeEventListener('click', handleDocumentClick));
</script>

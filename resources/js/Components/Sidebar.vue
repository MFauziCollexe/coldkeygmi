<template>
  <aside
    :class="sidebarClasses"
    class="flex min-h-screen flex-col border-r border-[#1A2E3B] bg-[#233D4C] text-slate-200 transition-all duration-300 ease-in-out"
  >
    <Link href="/dashboard" class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 bg-[#1A2E3B] px-4 transition-colors hover:bg-[#1A2E3B]/90">
      <img v-if="open" src="/image/logo-gmi-text-putih.png" alt="Golden Multi Indotama" class="h-8 min-w-0 object-contain object-left" />
      <div v-else class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-400 to-blue-600 p-1.5 shadow-inner">
        <svg viewBox="0 0 24 24" class="h-full w-full text-white" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
          <path d="M12 2 3 7v10l9 5 9-5V7l-9-5Z" />
          <path d="M12 22V12" />
          <path d="m21 7-9 5-9-5" />
        </svg>
      </div>
    </Link>

    <nav class="table-scrollbar min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain px-2.5 py-3 text-[13px]">
      <div v-if="open" class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400/80">
        Modul Aplikasi
      </div>
      <ul class="space-y-1">
        <SidebarMenuGroup
          v-for="menu in visibleMenu"
          :key="menu.id"
          :item="menu"
          :sidebar-open="open"
        />
      </ul>
    </nav>

    <div v-if="open" class="flex shrink-0 items-center justify-between border-t border-white/10 bg-[#1A2E3B]/70 px-3 py-3 text-[11px] text-slate-400">
      <span class="flex items-center gap-1.5">
        <span class="h-2 w-2 rounded-full bg-emerald-400" aria-hidden="true"></span>
        ERP Online
      </span>
      <span class="font-mono text-[10px]">ERP {{ appVersion }}</span>
    </div>
  </aside>
</template>

<script setup>
import { defineProps, computed, watch, watchEffect, ref } from 'vue';
import SidebarMenuGroup from './SidebarMenuGroup.vue';
import { sidebarMenuConfig } from '@/Config/sidebarMenu.js';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
  open: {
    type: Boolean,
    default: true,
  },
  mobile: {
    type: Boolean,
    default: false,
  },
});

const page = usePage();
const appVersion = __APP_VERSION__;

const userPermsRef = ref([]);
const permsFetched = ref(false);

const isAdmin = computed(() => page.props.auth?.is_admin || page.props.is_admin || false);

async function fetchPermissionsFromServer() {
  try {
    const userId = page.props.auth?.user?.id || page.props.user?.id;
    if (!userId) return;
    const res = await fetch(`/control-panel/module-control/user/${userId}`);
    if (!res.ok) return;
    const data = await res.json();
    if (Array.isArray(data.permissions)) {
      userPermsRef.value = data.permissions;
    }
  } catch (e) {
  } finally {
    permsFetched.value = true;
  }
}

if (page.props && page.props.auth && Array.isArray(page.props.auth.module_permissions) && page.props.auth.module_permissions.length) {
  userPermsRef.value = page.props.auth.module_permissions;
  permsFetched.value = true;
} else {
  fetchPermissionsFromServer();
}

const userPerms = computed(() => userPermsRef.value || []);
const currentDepartmentCode = computed(() => String(page.props.auth?.user?.department?.code || '').toUpperCase());

function departmentAllowed(item) {
  if (!Array.isArray(item.department_codes) || item.department_codes.length === 0) {
    return true;
  }

  return item.department_codes
    .map(code => String(code || '').toUpperCase())
    .includes(currentDepartmentCode.value);
}

function itemAllowed(item) {
  if (!departmentAllowed(item)) {
    return false;
  }

  if (item.module_key === 'gmihr.attendance.log' && page.props.auth?.hr_access?.attendance_log) {
    return true;
  }
  if (item.module_key === 'gmihr.attendance.overtime' && page.props.auth?.hr_access?.overtime) {
    return true;
  }

  const permissionKeys = [
    ...(item.module_key ? [item.module_key] : []),
    ...(Array.isArray(item.module_keys) ? item.module_keys : []),
  ];

  if (permissionKeys.length) {
    if (permissionKeys.some((key) =>
      userPerms.value.includes(key) || userPerms.value.includes(key.replace(/\./g, '_'))
    )) {
      return true;
    }

    // Check if any child permission matches (for parent menus like gmisl.master_data)
    if (item.children && item.children.length) {
      const hasChildPermission = item.children.some(child => {
        if (child.module_key) {
          return userPerms.value.includes(child.module_key) || userPerms.value.includes(child.module_key.replace(/\./g, '_'));
        }
        return false;
      });
      if (hasChildPermission) {
        return true;
      }
    }

    return false;
  }

  // if has children, allow if any child allowed
  if (item.children && item.children.length) {
    return item.children.some(child => itemAllowed(child));
  }

  // default allow
  return true;
}

function filterMenuItem(item) {
  if (!itemAllowed(item)) return null;

  const copy = { ...item };
  if (copy.children && copy.children.length) {
    const children = copy.children
      .map(child => filterMenuItem(child))
      .filter(Boolean);
    copy.children = children;
  }

  return copy;
}

const sidebarMenu = computed(() => sidebarMenuConfig.map(i => filterMenuItem(i)).filter(Boolean));

const visibleMenu = computed(() => {
  if (isAdmin.value) {
    return sidebarMenuConfig;
  }

  const filtered = sidebarMenu.value;
  if (!filtered || filtered.length === 0) {
    return [];
  }
  return filtered;
});

const sidebarClasses = computed(() => {
  if (props.mobile) {
    return props.open
      ? 'fixed inset-y-0 left-0 z-40 w-72 shrink-0 translate-x-0'
      : 'pointer-events-none fixed inset-y-0 left-0 z-40 w-72 shrink-0 -translate-x-full';
  }

  return props.open ? 'shrink-0 w-72' : 'shrink-0 w-20';
});

watch(() => page.props.auth, (val) => {
}, { immediate: true });

watchEffect(() => {
});
</script>

<script>
import { ref } from 'vue';
export default {
  name: 'Sidebar'
}
</script>

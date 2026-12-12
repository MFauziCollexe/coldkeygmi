<template>
  <li>
    <button
      @click="toggleOpen"
      :class="[
        'flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left transition',
        isActive
          ? 'border-l-4 border-[#FD802E] bg-white/10 font-semibold text-white'
          : 'border-l-4 border-transparent font-medium text-slate-300 hover:bg-white/5 hover:text-white',
      ]"
    >
      <div class="flex min-w-0 items-center gap-2.5">
        <component :is="getIcon(item.icon)" :class="['h-4 w-4 shrink-0', isActive ? 'text-[#FD802E]' : 'text-slate-400']" />
        <span v-if="sidebarOpen" class="truncate">{{ item.label }}</span>
      </div>
      <ChevronDown v-if="sidebarOpen && isOpen" class="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true" />
      <ChevronRight v-else-if="sidebarOpen" class="h-3.5 w-3.5 shrink-0 text-slate-400" aria-hidden="true" />
    </button>

    <ul v-if="isOpen && sidebarOpen" class="ml-2.5 space-y-0.5 border-l border-white/10 py-1 pl-2.5 text-slate-300">
      <template v-for="child in item.children" :key="child.id">
        <SidebarSubItem v-if="!child.children" :item="child" @navigate="handleNavigate" />
        <SidebarMenuGroup v-else :item="child" :sidebar-open="sidebarOpen" @navigate="handleNavigate" />
      </template>
    </ul>
  </li>
</template>

<script>
export default {
  name: 'SidebarMenuGroup',
};
</script>

<script setup>
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
  FileText,
  Layers,
  ShoppingCart,
  Wrench,
  Ticket,
  Calendar,
  CalendarDays,
  CheckSquare,
  Users,
  Clipboard,
  Fingerprint,
  Clock,
  DollarSign,
  Database,
  Settings,
  User,
  Server,
  Building,
  Briefcase,
  Gauge,
  Zap,
  Droplets,
  Snowflake,
  Boxes,
  Package,
  ChevronDown,
  ChevronRight,
} from 'lucide-vue-next';
import SidebarSubItem from './SidebarSubItem.vue';

const props = defineProps({
  item: {
    type: Object,
    required: true,
  },
  sidebarOpen: {
    type: Boolean,
    default: true,
  },
});
const emit = defineEmits(['navigate']);

const page = usePage();

function routeMatches(route, url) {
  const path = String(url || '').split('?')[0].replace(/\/+$/, '') || '/';
  const target = String(route || '').replace(/\/+$/, '') || '/';
  return path === target || path.startsWith(`${target}/`);
}

function hasActiveRoute(menu, url) {
  if (menu.route && routeMatches(menu.route, url)) {
    return true;
  }

  return Array.isArray(menu.children) && menu.children.some((child) => hasActiveRoute(child, url));
}

const isActive = computed(() => hasActiveRoute(props.item, page.url));
const isOpen = ref(false);

const iconMap = {
  FileText,
  Layers,
  ShoppingCart,
  Wrench,
  Ticket,
  Calendar,
  CalendarDays,
  CheckSquare,
  Users,
  Clipboard,
  Fingerprint,
  Clock,
  DollarSign,
  Database,
  Settings,
  User,
  Server,
  Building,
  Briefcase,
  Gauge,
  Zap,
  Droplets,
  Snowflake,
  Boxes,
  Package,
};

function getIcon(iconName) {
  return iconMap[iconName] || FileText;
}

function toggleOpen() {
  isOpen.value = !isOpen.value;
}

function handleNavigate() {
  isOpen.value = false;
  emit('navigate');
}
</script>

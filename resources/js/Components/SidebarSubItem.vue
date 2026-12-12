<template>
  <li>
    <template v-if="item.route">
      <Link
        :href="item.route"
        :class="[
          'flex items-center gap-2.5 rounded-md px-2.5 py-2 text-xs transition',
          isActive
            ? 'bg-[#FD802E] font-semibold text-white shadow-sm'
            : 'text-slate-300 hover:bg-white/5 hover:text-white',
        ]"
        @click="emit('navigate')"
      >
        <component :is="getIcon(item.icon)" :class="['h-3.5 w-3.5 shrink-0', isActive ? 'text-white' : 'text-slate-400']" />
        <span class="truncate">{{ item.label }}</span>
      </Link>
    </template>
    <template v-else>
      <div class="flex items-center gap-2.5 rounded-md px-2.5 py-2 text-xs text-slate-300">
        <component :is="getIcon(item.icon)" class="h-3.5 w-3.5 shrink-0 text-slate-400" />
        <span class="truncate">{{ item.label }}</span>
      </div>
    </template>
  </li>
</template>

<script setup>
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
  Boxes,
  Package,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
  item: {
    type: Object,
    required: true,
  },
});
const emit = defineEmits(['navigate']);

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
  Boxes,
  Package,
};

const page = usePage();
const isActive = computed(() => {
  const path = String(page.url || '').split('?')[0].replace(/\/+$/, '') || '/';
  const route = String(props.item.route || '').replace(/\/+$/, '') || '/';
  return path === route || path.startsWith(`${route}/`);
});

function getIcon(iconName) {
  return iconMap[iconName] || FileText;
}
</script>

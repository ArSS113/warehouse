<template>
  <aside
    :class="[
      'flex flex-col bg-sidebar text-sidebar-foreground border-r border-sidebar-border transition-all duration-200',
      collapsed ? 'w-16' : 'w-64'
    ]"
  >
    <!-- Logo -->
    <div class="flex items-center gap-3 px-4 h-14 border-b border-sidebar-border">
      <!-- Warehouse icon -->
      <svg class="w-6 h-6 text-sidebar-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
      </svg>
      <span v-show="!collapsed" class="font-semibold text-sidebar-accent-foreground text-sm tracking-wide">
        Свой Склад
      </span>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 py-2 space-y-0.5 px-2">
      <button
        v-for="item in navItems"
        :key="item.path"
        @click="navigateTo(item.path)"
        :class="[
          'flex items-center gap-3 w-full px-3 py-2.5 rounded-md text-sm transition-colors text-left',
          activePath === item.path
            ? 'bg-sidebar-primary text-sidebar-primary-foreground'
            : 'text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground'
        ]"
        :title="collapsed ? item.label : undefined"
      >
        <!-- Icon -->
        <component :is="item.icon" class="w-4 h-4 shrink-0" />
        <!-- Label -->
        <span v-show="!collapsed">{{ item.label }}</span>
      </button>
    </nav>

    <!-- User info (only when expanded) -->
    <div v-show="!collapsed" class="px-3 py-3 border-t border-sidebar-border space-y-2">
      <div class="flex items-center gap-2 text-[11px] text-sidebar-foreground/60 uppercase tracking-wider">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
        </svg>
        Пользователь
      </div>
      <div class="text-xs text-sidebar-foreground">
        {{ sessionStore.employee?.name || 'Не авторизован' }}
      </div>
      <StatusBadge
        v-if="sessionStore.employee"
        :status="getRoleStatus(sessionStore.employee.role)"
        :label="getRoleLabel(sessionStore.employee.role)"
        :dot="false"
      />
    </div>

    <!-- Collapse toggle -->
    <button
      @click="collapsed = !collapsed"
      class="flex items-center justify-center h-10 border-t border-sidebar-border text-sidebar-foreground hover:text-sidebar-accent-foreground transition-colors"
    >
      <svg v-if="collapsed" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
      </svg>
      <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
      </svg>
    </button>
  </aside>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useSessionStore } from '@/stores/sessionStore';
import StatusBadge from '@/components/StatusBadge.vue';

const props = defineProps({
  activePath: {
    type: String,
    default: 'inventory',
  },
});

const emit = defineEmits(['navigate']);

const sessionStore = useSessionStore();
const collapsed = ref(false);

// Navigation items with SVG icons
const allNavItems = [
  {
    path: 'inventory',
    label: 'Сток / Инвентаризация',
    icon: {
      template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>`,
    },
  },
  {
    path: 'receiving',
    label: 'Приёмка товара',
    icon: {
      template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>`,
    },
  },
  {
    path: 'shipping',
    label: 'Отгрузка товара',
    icon: {
      template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>`,
    },
  },
  {
    path: 'returns',
    label: 'Возврат товара',
    icon: {
      template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>`,
    },
  },
  {
    path: 'users',
    label: 'Пользователи и роли',
    icon: {
      template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>`,
    },
  },
];

// Filter nav items based on permissions
const navItems = computed(() => {
  const perms = sessionStore.permissions;
  if (!perms || perms.length === 0) return allNavItems;

  return allNavItems.filter(item => {
    const pathPerms = {
      inventory: ['inventory'],
      receiving: ['accept', 'manage'],
      shipping: ['ship', 'manage'],
      returns: ['return', 'manage'],
      users: ['admin'],
    };
    const required = pathPerms[item.path] || [];
    return required.some(p => perms.includes(p));
  });
});

function navigateTo(path) {
  emit('navigate', path);
}

function getRoleStatus(role) {
  const map = {
    head: 'primary',
    accept_mgr: 'success',
    ship_mgr: 'warning',
    worker: 'default',
  };
  return map[role] || 'default';
}

function getRoleLabel(role) {
  const map = {
    head: 'Руководитель',
    accept_mgr: 'Менеджер приёмки',
    ship_mgr: 'Менеджер отгрузки',
    worker: 'Кладовщик',
  };
  return map[role] || role;
}
</script>

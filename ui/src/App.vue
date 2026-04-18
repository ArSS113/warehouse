<template>
  <div class="flex h-screen overflow-hidden bg-background">
    <!-- Sidebar -->
    <AppSidebar :active-path="activePage" @navigate="navigateTo" />

    <!-- Main Content -->
    <main class="flex-1 overflow-auto bg-background">
      <!-- Inventory / Stock -->
      <InventoryView v-if="activePage === 'inventory'" />

      <!-- Receiving -->
      <Receiving v-else-if="activePage === 'receiving'" />

      <!-- Shipping -->
      <Shipping v-else-if="activePage === 'shipping'" />

      <!-- Returns -->
      <Returns v-else-if="activePage === 'returns'" />

      <!-- Users & Roles -->
      <UsersRoles v-else-if="activePage === 'users'" />

      <!-- Fallback -->
      <div v-else class="flex items-center justify-center h-full">
        <p class="text-muted-foreground">Страница не найдена</p>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useSessionStore } from '@/stores/sessionStore';
import AppSidebar from '@/components/AppSidebar.vue';
import InventoryView from '@/components/InventoryView.vue';
import Receiving from '@/components/Receiving.vue';
import Shipping from '@/components/Shipping.vue';
import Returns from '@/components/Returns.vue';
import UsersRoles from '@/components/UsersRoles.vue';

const sessionStore = useSessionStore();
const activePage = ref('inventory');

function navigateTo(page) {
  activePage.value = page;
}

onMounted(async () => {
  await sessionStore.init();
});
</script>

<style>
/* Global resets */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

/* Print styles */
@media print {
  aside, header, nav {
    display: none !important;
  }
  main {
    padding: 0 !important;
  }
}
</style>

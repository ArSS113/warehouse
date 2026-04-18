<template>
  <div class="wh-space-y-6">
    <!-- Header -->
    <div class="wh-flex wh-items-center wh-justify-between">
      <h2 class="wh-text-2xl wh-font-bold wh-text-gray-800">
        Заказы
      </h2>
      <button
        @click="loadOrders"
        :disabled="loading"
        class="wh-px-4 wh-py-2 wh-bg-warehouse-600 wh-text-white wh-rounded-lg hover:wh-bg-warehouse-700
               wh-disabled:wh-bg-gray-400 wh-transition"
      >
        <span v-if="loading">⏳ Загрузка...</span>
        <span v-else>🔄 Обновить</span>
      </button>
    </div>

    <!-- Error -->
    <div
      v-if="error"
      class="wh-px-4 wh-py-3 wh-bg-red-50 wh-border wh-border-red-200 wh-rounded-lg wh-text-red-700"
    >
      {{ error }}
    </div>

    <!-- Filters -->
    <div class="wh-flex wh-gap-4 wh-items-center">
      <select
        v-model="statusFilter"
        @change="loadOrders"
        class="wh-px-3 wh-py-2 wh-border wh-border-gray-300 wh-rounded-lg wh-bg-white"
      >
        <option value="">Все статусы</option>
        <option value="new">Новые</option>
        <option value="accepting">В работе</option>
        <option value="completed">Завершённые</option>
        <option value="perstock">Пересорт</option>
        <option value="oversort">Излишки</option>
        <option value="shortage">Недостача</option>
        <option value="returned">Возврат</option>
      </select>

      <select
        v-model="marketplaceFilter"
        @change="loadOrders"
        class="wh-px-3 wh-py-2 wh-border wh-border-gray-300 wh-rounded-lg wh-bg-white"
      >
        <option value="">Все маркетплейсы</option>
        <option value="WB">Wildberries</option>
        <option value="OZON">Ozon</option>
      </select>
    </div>

    <!-- Orders List -->
    <div v-if="loading" class="wh-text-center wh-py-12">
      <div class="wh-w-12 wh-h-12 wh-border-4 wh-border-warehouse-500 wh-border-t-transparent wh-rounded-full wh-animate-spin wh-mx-auto" />
      <p class="wh-mt-4 wh-text-gray-600">Загрузка заказов...</p>
    </div>

    <div
      v-else-if="orders.length === 0"
      class="wh-text-center wh-py-12 wh-bg-white wh-rounded-lg wh-shadow"
    >
      <p class="wh-text-gray-500 wh-text-lg">Нет заказов</p>
    </div>

    <div v-else class="wh-grid wh-gap-4 md:wh-grid-cols-2 lg:wh-grid-cols-3">
      <div
        v-for="order in orders"
        :key="order.ID"
        class="wh-bg-white wh-rounded-lg wh-shadow wh-border wh-border-gray-200 wh-overflow-hidden"
      >
        <!-- Order Header -->
        <div class="wh-p-4 wh-border-b wh-border-gray-200">
          <div class="wh-flex wh-items-center wh-justify-between">
            <div>
              <h3 class="wh-font-semibold wh-text-gray-800">
                {{ order.EXTERNAL_CODE || `#${order.ID}` }}
              </h3>
              <p class="wh-text-sm wh-text-gray-500">
                {{ order.MARKETPLACE || '—' }} | {{ order.BRAND || '—' }}
              </p>
            </div>
            <span :class="getStatusBadgeClass(order.STATUS)">
              {{ getStatusLabel(order.STATUS) }}
            </span>
          </div>
        </div>

        <!-- Order Info -->
        <div class="wh-p-4 wh-space-y-2">
          <div class="wh-flex wh-justify-between wh-text-sm">
            <span class="wh-text-gray-500">Коробов:</span>
            <span class="wh-font-medium">{{ order.BOXES_COUNT || 0 }}</span>
          </div>
          <div class="wh-flex wh-justify-between wh-text-sm">
            <span class="wh-text-gray-500">Открытых:</span>
            <span class="wh-font-medium">{{ order.OPEN_BOXES || 0 }}</span>
          </div>
          <div class="wh-text-xs wh-text-gray-400">
            {{ formatDate(order.CREATED_AT) }}
          </div>
        </div>

        <!-- Actions -->
        <div class="wh-p-4 wh-border-t wh-border-gray-200 wh-flex wh-gap-2">
          <button
            v-if="order.STATUS === 'new'"
            @click="assignOrder(order.ID)"
            :disabled="loading"
            class="wh-flex-1 wh-px-3 wh-py-2 wh-bg-green-600 wh-text-white wh-rounded hover:wh-bg-green-700
                   wh-text-sm wh-transition wh-disabled:wh-bg-gray-400"
          >
            ✅ Назначить
          </button>
          <button
            @click="openOrder(order.ID)"
            class="wh-flex-1 wh-px-3 wh-py-2 wh-bg-warehouse-600 wh-text-white wh-rounded hover:wh-bg-warehouse-700
                   wh-text-sm wh-transition"
          >
            📦 Открыть
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useOrderStore } from '@/stores/orderStore';

const orderStore = useOrderStore();

const statusFilter = ref('');
const marketplaceFilter = ref('');

const orders = ref([]);
const loading = ref(false);
const error = ref(null);

async function loadOrders() {
  loading.value = true;
  error.value = null;

  try {
    const status = statusFilter.value || null;
    const marketplace = marketplaceFilter.value || null;
    await orderStore.fetchOrders(status, marketplace);
    orders.value = orderStore.orders;
  } catch (e) {
    error.value = e.message;
  } finally {
    loading.value = false;
  }
}

async function assignOrder(orderId) {
  try {
    await orderStore.assignOrder(orderId);
    await loadOrders();
  } catch (e) {
    error.value = e.message;
  }
}

function openOrder(orderId) {
  // Dispatch custom event to switch to scan view
  window.dispatchEvent(new CustomEvent('warehouse:openOrder', { detail: { orderId } }));
}

function getStatusBadgeClass(status) {
  const classes = {
    new: 'wh-badge wh-badge-info',
    accepting: 'wh-badge wh-badge-warning',
    completed: 'wh-badge wh-badge-success',
    perstock: 'wh-badge wh-badge-warning',
    oversort: 'wh-badge wh-badge-warning',
    shortage: 'wh-badge wh-badge-error',
    returned: 'wh-badge wh-badge-error',
  };
  return classes[status] || 'wh-badge';
}

function getStatusLabel(status) {
  const labels = {
    new: 'Новый',
    accepting: 'В работе',
    completed: 'Завершён',
    perstock: 'Пересорт',
    oversort: 'Излишки',
    shortage: 'Недостача',
    returned: 'Возврат',
  };
  return labels[status] || status;
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  const date = new Date(dateStr);
  return date.toLocaleDateString('ru-RU', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

onMounted(() => {
  loadOrders();
});
</script>

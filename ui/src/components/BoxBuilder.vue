<template>
  <div class="wh-space-y-6">
    <!-- Header -->
    <div class="wh-flex wh-items-center wh-justify-between">
      <div>
        <button
          @click="backToOrders"
          class="wh-text-sm wh-text-warehouse-600 hover:wh-underline wh-mb-1"
        >
          ← Назад к заказам
        </button>
        <h2 class="wh-text-2xl wh-font-bold wh-text-gray-800">
          {{ order?.EXTERNAL_CODE || `Заказ #${order?.ID}` }}
        </h2>
      </div>
      <button
        @click="createBox"
        :disabled="loading"
        class="wh-px-4 wh-py-2 wh-bg-warehouse-600 wh-text-white wh-rounded-lg hover:wh-bg-warehouse-700
               wh-disabled:wh-bg-gray-400 wh-transition"
      >
        ➕ Новый короб
      </button>
    </div>

    <!-- Error -->
    <div
      v-if="error"
      class="wh-px-4 wh-py-3 wh-bg-red-50 wh-border wh-border-red-200 wh-rounded-lg wh-text-red-700"
    >
      {{ error }}
    </div>

    <!-- Order Info -->
    <div v-if="order" class="wh-bg-white wh-rounded-lg wh-shadow wh-p-4 wh-space-y-2">
      <div class="wh-grid wh-grid-cols-3 wh-gap-4 wh-text-sm">
        <div>
          <span class="wh-text-gray-500">Маркетплейс:</span>
          <p class="wh-font-medium">{{ order.MARKETPLACE || '—' }}</p>
        </div>
        <div>
          <span class="wh-text-gray-500">Бренд:</span>
          <p class="wh-font-medium">{{ order.BRAND || '—' }}</p>
        </div>
        <div>
          <span class="wh-text-gray-500">Статус:</span>
          <p>
            <span :class="getStatusBadge(order.STATUS)">
              {{ getStatusLabel(order.STATUS) }}
            </span>
          </p>
        </div>
      </div>
    </div>

    <!-- Boxes -->
    <div v-if="boxes.length === 0" class="wh-text-center wh-py-12 wh-bg-white wh-rounded-lg wh-shadow">
      <p class="wh-text-gray-500 wh-text-lg mb-4">Нет коробов</p>
      <button
        @click="createBox"
        class="wh-px-6 wh-py-3 wh-bg-green-600 wh-text-white wh-rounded-lg hover:wh-bg-green-700 wh-text-lg"
      >
        ➕ Создать первый короб
      </button>
    </div>

    <div v-else class="wh-grid wh-gap-4 md:wh-grid-cols-2">
      <div
        v-for="box in boxes"
        :key="box.ID"
        class="wh-bg-white wh-rounded-lg wh-shadow wh-border wh-border-gray-200"
        :class="{ 'wh-border-warehouse-500 wh-ring-2 wh-ring-warehouse-200': box.ID === activeBoxId }"
      >
        <!-- Box Header -->
        <div class="wh-p-4 wh-border-b wh-border-gray-200 wh-flex wh-items-center wh-justify-between">
          <div>
            <h3 class="wh-font-semibold">
              📦 Короб {{ box.BOX_NUMBER || `#${box.ID}` }}
            </h3>
            <p class="wh-text-sm wh-text-gray-500">
              {{ box.ITEMS_COUNT || box.ACTUAL_ITEMS || 0 }} товаров
            </p>
          </div>
          <span :class="getBoxStatusBadge(box.STATUS)">
            {{ getBoxStatusLabel(box.STATUS) }}
          </span>
        </div>

        <!-- Box Actions -->
        <div v-if="box.STATUS === 'open'" class="wh-p-4">
          <!-- Scanner -->
          <ScannerInput
            :box-id="box.ID"
            :auto-focus="box.ID === activeBoxId"
            @scanned="onScanned"
            @error="onScanError"
          />

          <!-- Action buttons -->
          <div class="wh-mt-4 wh-flex wh-gap-2">
            <button
              @click="finishBox(box.ID)"
              :disabled="loading"
              class="wh-flex-1 wh-px-3 wh-py-2 wh-bg-green-600 wh-text-white wh-rounded hover:wh-bg-green-700
                     wh-text-sm wh-transition wh-disabled:wh-bg-gray-400"
            >
              ✅ Закрыть короб
            </button>
            <button
              @click="activeBoxId = box.ID"
              :class="[
                'wh-px-3 wh-py-2 wh-rounded wh-text-sm wh-transition',
                activeBoxId === box.ID
                  ? 'wh-bg-warehouse-600 wh-text-white'
                  : 'wh-bg-gray-200 wh-text-gray-700 hover:wh-bg-gray-300'
              ]"
            >
              🎯 Активный
            </button>
          </div>
        </div>

        <!-- Closed box -->
        <div v-else class="wh-p-4 wh-text-center wh-text-gray-500">
          Короб закрыт и готов к отгрузке
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="wh-fixed wh-inset-0 wh-bg-black/30 wh-flex wh-items-center wh-justify-center">
      <div class="wh-bg-white wh-rounded-lg wh-shadow-xl wh-p-8 wh-text-center">
        <div class="wh-w-12 wh-h-12 wh-border-4 wh-border-warehouse-500 wh-border-t-transparent wh-rounded-full wh-animate-spin wh-mx-auto" />
        <p class="wh-mt-4 wh-text-gray-600">Загрузка...</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useOrderStore } from '@/stores/orderStore';
import { useScanStore } from '@/stores/scanStore';
import ScannerInput from '@/components/ScannerInput.vue';

const orderStore = useOrderStore();
const scanStore = useScanStore();

const loading = ref(false);
const error = ref(null);
const activeBoxId = ref(null);

const order = computed(() => orderStore.currentOrder);
const boxes = computed(() => orderStore.currentBoxes);

async function loadOrder(orderId) {
  loading.value = true;
  error.value = null;

  try {
    await orderStore.fetchOrderDetail(orderId);
    // Set first open box as active
    const firstOpenBox = orderStore.currentBoxes.find(b => b.STATUS === 'open');
    if (firstOpenBox) {
      activeBoxId.value = firstOpenBox.ID;
    }
  } catch (e) {
    error.value = e.message;
  } finally {
    loading.value = false;
  }
}

async function createBox() {
  if (!order.value) return;

  loading.value = true;
  error.value = null;

  try {
    await orderStore.createBox(order.value.ID);
  } catch (e) {
    error.value = e.message;
  } finally {
    loading.value = false;
  }
}

async function finishBox(boxId) {
  loading.value = true;
  error.value = null;

  try {
    await scanStore.finishBox(boxId);
    await orderStore.fetchOrderDetail(order.value.ID);
  } catch (e) {
    error.value = e.message;
  } finally {
    loading.value = false;
  }
}

function onScanned({ barcode, result }) {
  console.log('Scanned:', barcode, result);
  // Refresh order detail to get updated counts
  if (order.value) {
    orderStore.fetchOrderDetail(order.value.ID);
  }
}

function onScanError(err) {
  error.value = err.message;
  setTimeout(() => {
    error.value = null;
  }, 3000);
}

function backToOrders() {
  orderStore.clearCurrentOrder();
  window.dispatchEvent(new CustomEvent('warehouse:showOrders'));
}

function getStatusBadge(status) {
  const classes = {
    new: 'wh-badge wh-badge-info',
    accepting: 'wh-badge wh-badge-warning',
    completed: 'wh-badge wh-badge-success',
  };
  return classes[status] || 'wh-badge';
}

function getStatusLabel(status) {
  const labels = {
    new: 'Новый',
    accepting: 'В работе',
    completed: 'Завершён',
  };
  return labels[status] || status;
}

function getBoxStatusBadge(status) {
  const classes = {
    open: 'wh-badge wh-badge-warning',
    closed: 'wh-badge wh-badge-success',
    shipped: 'wh-badge wh-badge-info',
  };
  return classes[status] || 'wh-badge';
}

function getBoxStatusLabel(status) {
  const labels = {
    open: 'Открыт',
    closed: 'Закрыт',
    shipped: 'Отгружен',
  };
  return labels[status] || status;
}

// Listen for open order event
function handleOpenOrder(event) {
  loadOrder(event.detail.orderId);
}

onMounted(() => {
  window.addEventListener('warehouse:openOrder', handleOpenOrder);
});

onUnmounted(() => {
  window.removeEventListener('warehouse:openOrder', handleOpenOrder);
});
</script>

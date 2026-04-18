<template>
  <div class="flex flex-col h-full">
    <PageHeader
      title="Возврат товара"
      description="Управление возврата товаров от маркетплейсов"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
            @click="refreshData"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
            Обновить
          </button>
        </div>
      </template>
    </PageHeader>

    <div class="p-6 space-y-4 flex-1 overflow-auto">
      <!-- Tabs -->
      <div class="flex items-center gap-1 p-1 bg-muted rounded-lg w-fit">
        <button
          class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition-all cursor-pointer"
          :class="tab === 'active' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
          @click="tab = 'active'"
        >
          Активные возвраты
        </button>
        <button
          class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition-all cursor-pointer"
          :class="tab === 'completed' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
          @click="tab = 'completed'"
        >
          Завершённые возвраты
        </button>
      </div>

      <!-- Filters -->
      <div class="flex items-center gap-3 flex-wrap">
        <div class="relative max-w-xs flex-1 min-w-[200px]">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input
            type="text"
            placeholder="Поиск по заказу, бренду..."
            v-model="search"
            class="flex h-9 w-full rounded-md border border-border bg-card px-3 py-1 pl-9 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
          />
        </div>
        <div class="relative">
          <select
            v-model="statusFilter"
            class="flex h-9 w-44 rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none cursor-pointer pr-8"
          >
            <option value="all">Все статусы</option>
            <option v-for="[key, val] in Object.entries(returnStatusMap)" :key="key" :value="key">{{ val.label }}</option>
          </select>
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="m6 9 6 6 6-6"/></svg>
        </div>
        <div class="relative">
          <select
            v-model="mpFilter"
            class="flex h-9 w-40 rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none cursor-pointer pr-8"
          >
            <option value="all">Все МП</option>
            <option value="Wildberries">Wildberries</option>
            <option value="OZON">OZON</option>
          </select>
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="m6 9 6 6 6-6"/></svg>
        </div>
      </div>

      <!-- ==================== ACTIVE RETURNS TAB ==================== -->
      <template v-if="tab === 'active'">
        <div class="rounded-lg border border-border bg-card overflow-hidden">
          <table class="w-full caption-bottom text-sm">
            <thead>
              <tr class="bg-muted/50 border-b border-border">
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Заказ</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Маркетплейс</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Бренд</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Дата возврата</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Причина</th>
                <th class="h-10 px-4 text-right text-xs font-medium align-middle">Кол-во товаров</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Статус</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle w-24"></th>
              </tr>
            </thead>
            <tbody>
              <template v-if="filteredActive.length === 0">
                <tr>
                  <td colspan="8" class="p-8 text-center text-muted-foreground">
                    Активные возвраты не найдены
                  </td>
                </tr>
              </template>
              <tr
                v-for="ret in filteredActive"
                :key="ret.id"
                class="border-b border-border transition-colors hover:bg-muted/50"
              >
                <td class="p-4 align-middle font-mono text-sm font-medium">{{ ret.orderNumber }}</td>
                <td class="p-4 align-middle text-sm">{{ ret.marketplace }}</td>
                <td class="p-4 align-middle text-sm">{{ ret.brand }}</td>
                <td class="p-4 align-middle text-sm text-muted-foreground">{{ ret.returnDate }}</td>
                <td class="p-4 align-middle text-sm max-w-[200px] truncate">{{ ret.reason }}</td>
                <td class="p-4 align-middle text-sm text-right font-medium">{{ ret.itemsCount }}</td>
                <td class="p-4 align-middle">
                  <StatusBadge
                    :status="returnStatusMap[ret.status].type"
                    :label="returnStatusMap[ret.status].label"
                    :dot="true"
                  />
                </td>
                <td class="p-4 align-middle">
                  <div class="flex items-center gap-1">
                    <button
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Просмотр"
                      @click="openReturnDetail(ret)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                    <button
                      v-if="ret.status === 'return_pending'"
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Утвердить"
                      @click="approveReturn(ret.id)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-success"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </button>
                    <button
                      v-if="ret.status === 'return_pending'"
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Отклонить"
                      @click="rejectReturn(ret.id)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-destructive"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <!-- ==================== COMPLETED RETURNS TAB ==================== -->
      <template v-if="tab === 'completed'">
        <div class="rounded-lg border border-border bg-card overflow-hidden">
          <table class="w-full caption-bottom text-sm">
            <thead>
              <tr class="bg-muted/50 border-b border-border">
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Заказ</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Маркетплейс</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Бренд</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Дата возврата</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Причина</th>
                <th class="h-10 px-4 text-right text-xs font-medium align-middle">Кол-во товаров</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Статус</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle w-24"></th>
              </tr>
            </thead>
            <tbody>
              <template v-if="filteredCompleted.length === 0">
                <tr>
                  <td colspan="8" class="p-8 text-center text-muted-foreground">
                    Завершённые возвраты не найдены
                  </td>
                </tr>
              </template>
              <tr
                v-for="ret in filteredCompleted"
                :key="ret.id"
                class="border-b border-border transition-colors hover:bg-muted/50"
              >
                <td class="p-4 align-middle font-mono text-sm font-medium">{{ ret.orderNumber }}</td>
                <td class="p-4 align-middle text-sm">{{ ret.marketplace }}</td>
                <td class="p-4 align-middle text-sm">{{ ret.brand }}</td>
                <td class="p-4 align-middle text-sm text-muted-foreground">{{ ret.returnDate }}</td>
                <td class="p-4 align-middle text-sm max-w-[200px] truncate">{{ ret.reason }}</td>
                <td class="p-4 align-middle text-sm text-right font-medium">{{ ret.itemsCount }}</td>
                <td class="p-4 align-middle">
                  <StatusBadge
                    :status="returnStatusMap[ret.status].type"
                    :label="returnStatusMap[ret.status].label"
                    :dot="true"
                  />
                </td>
                <td class="p-4 align-middle">
                  <div class="flex items-center gap-1">
                    <button
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Просмотр"
                      @click="openReturnDetail(ret)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                    <button
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Скачать отчёт"
                      @click="downloadReport(ret)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </div>

    <!-- ==================== RETURN DETAIL DIALOG ==================== -->
    <Dialog
      v-model:visible="showDetailDialog"
      :modal="true"
      :style="{ width: '48rem' }"
      :closable="true"
    >
      <template #header>
        <div class="flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-primary"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
          <span class="text-lg font-semibold">Возврат {{ selectedReturn?.orderNumber }}</span>
        </div>
      </template>
      <template v-if="selectedReturn">
        <p class="text-sm text-muted-foreground mb-4">
          {{ selectedReturn.marketplace }} · {{ selectedReturn.brand }}
        </p>
        <div class="space-y-4">
          <!-- Summary info -->
          <div class="grid grid-cols-3 gap-4 text-sm">
            <div class="p-3 rounded-lg bg-muted/50">
              <div class="text-muted-foreground text-xs">Дата возврата</div>
              <div class="font-medium mt-0.5">{{ selectedReturn.returnDate }}</div>
            </div>
            <div class="p-3 rounded-lg bg-muted/50">
              <div class="text-muted-foreground text-xs">Причина</div>
              <div class="font-medium mt-0.5">{{ selectedReturn.reason }}</div>
            </div>
            <div class="p-3 rounded-lg bg-muted/50 text-center">
              <div class="text-muted-foreground text-xs">Статус</div>
              <div class="mt-1">
                <StatusBadge
                  :status="returnStatusMap[selectedReturn.status].type"
                  :label="returnStatusMap[selectedReturn.status].label"
                  :dot="true"
                />
              </div>
            </div>
          </div>

          <!-- Returned items table -->
          <div class="rounded-lg border border-border overflow-hidden">
            <table class="w-full caption-bottom text-sm">
              <thead>
                <tr class="bg-muted/50">
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Артикул</th>
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Наименование</th>
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Размер</th>
                  <th class="h-10 px-4 text-right text-xs font-medium align-middle">Кол-во</th>
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Код маркировки</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(item, idx) in selectedReturn.items"
                  :key="idx"
                  class="border-b border-border last:border-0"
                >
                  <td class="p-4 align-middle text-sm font-mono">{{ item.article }}</td>
                  <td class="p-4 align-middle text-sm">{{ item.name }}</td>
                  <td class="p-4 align-middle text-sm">{{ item.size }}</td>
                  <td class="p-4 align-middle text-sm text-right font-medium">1</td>
                  <td class="p-4 align-middle text-sm font-mono text-muted-foreground">{{ item.markingCode }}</td>
                </tr>
                <tr class="bg-muted/30 font-semibold">
                  <td class="p-3 align-middle text-sm" colspan="3">Итого</td>
                  <td class="p-3 align-middle text-sm text-right font-medium">{{ selectedReturn.items.length }}</td>
                  <td></td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Comment -->
          <div class="text-xs text-muted-foreground">
            Комментарий: <span>{{ selectedReturn.comment || 'Нет комментария' }}</span>
          </div>
        </div>
      </template>
    </Dialog>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';

const tab = ref('active');
const search = ref('');
const statusFilter = ref('all');
const mpFilter = ref('all');
const showDetailDialog = ref(false);
const selectedReturn = ref(null);

// Return status map
const returnStatusMap = {
  return_pending: {
    label: 'Ожидает',
    type: 'warning',
  },
  return_approved: {
    label: 'Утверждён',
    type: 'info',
  },
  return_rejected: {
    label: 'Отклонён',
    type: 'error',
  },
  return_completed: {
    label: 'Завершён',
    type: 'success',
  },
};

// Mock data
const returns = ref([
  {
    id: 1,
    orderNumber: 'WB-28471',
    marketplace: 'Wildberries',
    brand: 'Orbita',
    returnDate: '05.04.2026',
    reason: 'Брак — дефект молнии',
    itemsCount: 12,
    status: 'return_pending',
    comment: 'Повторяющийся дефект на партии №4821',
    items: [
      { article: 'ORT-JKT-001', name: 'Куртка демисезонная', size: 'M', markingCode: '01046539012345' },
      { article: 'ORT-JKT-001', name: 'Куртка демисезонная', size: 'L', markingCode: '01046539012346' },
      { article: 'ORT-JKT-002', name: 'Куртка зимняя', size: 'XL', markingCode: '01046539012347' },
      { article: 'ORT-PNT-015', name: 'Брюки классические', size: '48', markingCode: '01046539012348' },
    ],
  },
  {
    id: 2,
    orderNumber: 'OZ-91356',
    marketplace: 'OZON',
    brand: 'Nordic Style',
    returnDate: '03.04.2026',
    reason: 'Пересорт — неверный размер',
    itemsCount: 8,
    status: 'return_approved',
    comment: 'Отправлен неверный размер, запрошена замена',
    items: [
      { article: 'NS-SWT-104', name: 'Свитер шерстяной', size: 'S', markingCode: '01046539023451' },
      { article: 'NS-SWT-104', name: 'Свитер шерстяной', size: 'M', markingCode: '01046539023452' },
      { article: 'NS-SWT-105', name: 'Свитер кашемировый', size: 'L', markingCode: '01046539023453' },
    ],
  },
  {
    id: 3,
    orderNumber: 'WB-27893',
    marketplace: 'Wildberries',
    brand: 'Orbita',
    returnDate: '01.04.2026',
    reason: 'Возврат покупателя — не подошёл размер',
    itemsCount: 3,
    status: 'return_rejected',
    comment: 'Товар не имеет дефектов, возврат отклонён',
    items: [
      { article: 'ORT-DRS-033', name: 'Платье вечернее', size: '42', markingCode: '01046539034561' },
      { article: 'ORT-DRS-033', name: 'Платье вечернее', size: '44', markingCode: '01046539034562' },
    ],
  },
  {
    id: 4,
    orderNumber: 'OZ-90124',
    marketplace: 'OZON',
    brand: 'Orbita',
    returnDate: '28.03.2026',
    reason: 'Брак — нарушение шва',
    itemsCount: 15,
    status: 'return_completed',
    comment: 'Возврат обработан, товар утилизирован',
    items: [
      { article: 'ORT-TSH-077', name: 'Футболка базовая', size: 'M', markingCode: '01046539045671' },
      { article: 'ORT-TSH-077', name: 'Футболка базовая', size: 'L', markingCode: '01046539045672' },
      { article: 'ORT-TSH-078', name: 'Футболка с принтом', size: 'XL', markingCode: '01046539045673' },
      { article: 'ORT-TSH-078', name: 'Футболка с принтом', size: 'XXL', markingCode: '01046539045674' },
      { article: 'ORT-SHT-041', name: 'Шорты джинсовые', size: '30', markingCode: '01046539045675' },
    ],
  },
  {
    id: 5,
    orderNumber: 'WB-28902',
    marketplace: 'Wildberries',
    brand: 'Nordic Style',
    returnDate: '07.04.2026',
    reason: 'Брак — повреждение при доставке',
    itemsCount: 6,
    status: 'return_pending',
    comment: '',
    items: [
      { article: 'NS-CRD-210', name: 'Кардиган вязаный', size: 'S', markingCode: '01046539056781' },
      { article: 'NS-CRD-210', name: 'Кардиган вязаный', size: 'M', markingCode: '01046539056782' },
      { article: 'NS-CRD-211', name: 'Кардиган удлинённый', size: 'L', markingCode: '01046539056783' },
    ],
  },
]);

// Filtered returns for active tab
const filteredActive = computed(() => {
  const activeStatuses = ['return_pending', 'return_approved'];
  return returns.value.filter((ret) => {
    const isCompleted = !activeStatuses.includes(ret.status);
    if (isCompleted) return false;

    if (statusFilter.value !== 'all' && ret.status !== statusFilter.value) return false;
    if (mpFilter.value !== 'all' && ret.marketplace !== mpFilter.value) return false;
    if (search.value) {
      const q = search.value.toLowerCase();
      const match =
        ret.orderNumber.toLowerCase().includes(q) ||
        ret.brand.toLowerCase().includes(q);
      if (!match) return false;
    }
    return true;
  });
});

// Filtered returns for completed tab
const filteredCompleted = computed(() => {
  const completedStatuses = ['return_rejected', 'return_completed'];
  return returns.value.filter((ret) => {
    if (!completedStatuses.includes(ret.status)) return false;

    if (statusFilter.value !== 'all' && ret.status !== statusFilter.value) return false;
    if (mpFilter.value !== 'all' && ret.marketplace !== mpFilter.value) return false;
    if (search.value) {
      const q = search.value.toLowerCase();
      const match =
        ret.orderNumber.toLowerCase().includes(q) ||
        ret.brand.toLowerCase().includes(q);
      if (!match) return false;
    }
    return true;
  });
});

function openReturnDetail(ret) {
  selectedReturn.value = ret;
  showDetailDialog.value = true;
}

function approveReturn(id) {
  const ret = returns.value.find((r) => r.id === id);
  if (ret) {
    ret.status = 'return_approved';
  }
}

function rejectReturn(id) {
  const ret = returns.value.find((r) => r.id === id);
  if (ret) {
    ret.status = 'return_rejected';
  }
}

function downloadReport(ret) {
  // Placeholder for report download
  console.log('Download report for', ret.orderNumber);
}

function refreshData() {
  // Placeholder for data refresh
  console.log('Refresh data');
}
</script>

<template>
  <div class="flex flex-col h-full">
    <!-- ==================== ORDER DETAIL VIEW ==================== -->
    <template v-if="activeOrder">
      <PageHeader
        :title="`Приёмка ${activeOrder.number}`"
        :description="`${activeOrder.brand} · ${activeOrder.marketplace}`"
      >
        <template #actions>
          <div class="flex items-center gap-2">
            <button
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
              @click="activeOrder = null"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="m15 18-6-6 6-6"/></svg>
              Назад
            </button>
            <button
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
              @click="openAssignDialog(activeOrder.id)"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
              Сотрудники
            </button>
          </div>
        </template>
      </PageHeader>

      <div class="p-6 flex-1 space-y-4 overflow-auto">
        <!-- Progress -->
        <div class="flex items-center gap-4">
          <div class="flex-1">
            <div class="flex justify-between text-sm mb-1">
              <span class="text-muted-foreground">Прогресс сканирования</span>
              <span class="font-medium">{{ totalScanned }} / {{ totalLabels }} ({{ progress }}%)</span>
            </div>
            <div class="h-2 bg-muted rounded-full overflow-hidden">
              <div
                class="h-full bg-primary rounded-full transition-all"
                :style="{ width: progress + '%' }"
              />
            </div>
          </div>
          <StatusBadge :status="statusMap[activeOrder.status].type" :label="statusMap[activeOrder.status].label" />
        </div>

        <!-- Employees -->
        <div v-if="activeOrder.employees.length > 0" class="text-sm text-muted-foreground">
          Назначены: {{ activeOrder.employees.join(", ") }}
        </div>

        <!-- Action bar -->
        <div class="flex items-center gap-2 flex-wrap">
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-50"
            :disabled="totalScanned >= totalLabels"
            @click="simulateScan"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" x2="7" y1="12" y2="12.01"/><line x1="12" x2="12" y1="12" y2="12.01"/><line x1="17" x2="17" y1="12" y2="12.01"/><line x1="7" x2="7" y1="17" y2="17.01"/><line x1="12" x2="12" y1="17" y2="17.01"/><line x1="17" x2="17" y1="17" y2="17.01"/></svg>
            Сканировать
          </button>
          <template v-if="openBox">
            <button
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-50"
              :disabled="scannedInOpenBox === 0"
              @click="sealBoxAndPrintUPD"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              Напечатать УПД (коробка №{{ openBox.number }})
            </button>
          </template>
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
            @click="addNewBox"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            Новая коробка
          </button>
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer ml-auto"
            @click="finishReceiving"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Завершить приём
          </button>
        </div>

        <!-- Boxes summary -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
          <div
            v-for="box in activeOrder.boxes"
            :key="box.id"
            class="rounded-lg border p-3 text-sm"
            :class="box.sealed ? 'border-success/40 bg-success/5' : 'border-primary/40 bg-primary/5'"
          >
            <div class="flex items-center gap-2 mb-1">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
              <span class="font-medium">Коробка №{{ box.number }}</span>
            </div>
            <div class="text-muted-foreground text-xs">
              {{ box.items.length }} шт.
              <template v-if="box.sealed">
                <span class="text-success">· {{ box.updNumber }}</span>
              </template>
              <template v-else>
                <span class="text-primary">· Открыта</span>
              </template>
            </div>
          </div>
        </div>

        <!-- Labels table -->
        <div class="rounded-lg border border-border bg-card overflow-hidden">
          <table class="w-full caption-bottom text-sm">
            <thead>
              <tr class="bg-muted/50">
                <th class="h-10 px-4 text-left text-xs font-medium align-middle w-12">#</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Штрих-код</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Артикул</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Наименование</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Размер</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Коробка</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Статус</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(label, idx) in activeOrder.labels"
                :key="label.id"
                class="border-b border-border transition-colors"
                :class="label.flagged ? 'bg-destructive/5' : label.scanned ? 'bg-success/5' : ''"
              >
                <td class="p-4 align-middle text-xs text-muted-foreground">{{ idx + 1 }}</td>
                <td class="p-4 align-middle font-mono text-sm">{{ label.barcode }}</td>
                <td class="p-4 align-middle text-sm">{{ label.article }}</td>
                <td class="p-4 align-middle text-sm">{{ label.name }}</td>
                <td class="p-4 align-middle text-sm">{{ label.size }}</td>
                <td class="p-4 align-middle text-sm text-muted-foreground">
                  <template v-if="getBoxForLabel(label.boxId)">№{{ getBoxForLabel(label.boxId).number }}</template>
                  <template v-else>—</template>
                </td>
                <td class="p-4 align-middle">
                  <template v-if="label.flagged">
                    <span class="text-xs font-medium text-destructive">Не отсканировано</span>
                  </template>
                  <template v-else-if="label.scanned">
                    <span class="text-xs font-medium text-success">Отсканировано</span>
                  </template>
                  <template v-else>
                    <span class="text-xs text-muted-foreground">Ожидает</span>
                  </template>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Status dialog (PrimeVue) -->
      <Dialog
        v-model:visible="showStatusDialog"
        :modal="true"
        :style="{ width: '32rem' }"
        :closable="true"
      >
        <template #header>
          <span class="text-lg font-semibold">Завершение приёмки</span>
        </template>
        <p class="text-sm text-muted-foreground mb-3">
          Отсканировано {{ totalScanned }} из {{ totalLabels }} этикеток. Выберите итоговый статус:
        </p>
        <div class="grid grid-cols-1 gap-2">
          <button
            class="inline-flex items-center justify-start gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-50 w-full"
            :disabled="totalScanned !== totalLabels"
            @click="setFinalStatus('completed')"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-2 text-success"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Завершить заказ
          </button>
          <button
            class="inline-flex items-center justify-start gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer w-full"
            @click="setFinalStatus('overstock')"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-2" style="color: hsl(var(--warning))"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
            Пересток (товара больше этикеток)
          </button>
          <button
            class="inline-flex items-center justify-start gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer w-full"
            @click="setFinalStatus('resorting')"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-2" style="color: hsl(var(--warning))"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
            Пересорт
          </button>
          <button
            class="inline-flex items-center justify-start gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer w-full"
            @click="setFinalStatus('shortage')"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-2 text-destructive"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            Недостача (товара меньше этикеток)
          </button>
        </div>
      </Dialog>
    </template>

    <!-- ==================== ORDER LIST VIEW ==================== -->
    <template v-else>
      <PageHeader
        title="Приёмка товара"
        description="Приём заказов от изготовителей, маркировка и формирование УПД"
      />

      <div class="p-6 space-y-4 flex-1 overflow-auto">
        <!-- Tabs -->
        <div class="flex items-center gap-1 p-1 bg-muted rounded-lg w-fit">
          <button
            class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition-all cursor-pointer"
            :class="tab === 'active' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
            @click="tab = 'active'"
          >
            Активные
          </button>
          <button
            class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition-all cursor-pointer"
            :class="tab === 'archive' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
            @click="tab = 'archive'"
          >
            Завершённые
          </button>
        </div>

        <!-- Filters -->
        <div class="flex items-center gap-3 flex-wrap">
          <div class="relative max-w-xs flex-1 min-w-[200px]">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input
              type="text"
              placeholder="Поиск по номеру, бренду..."
              v-model="search"
              class="flex h-9 w-full rounded-md border border-border bg-card px-3 py-1 pl-9 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
            />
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
          <div class="relative">
            <select
              v-model="statusFilter"
              class="flex h-9 w-40 rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none cursor-pointer pr-8"
            >
              <option value="all">Все статусы</option>
              <option v-for="[key, val] in Object.entries(statusMap)" :key="key" :value="key">{{ val.label }}</option>
            </select>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>

        <!-- Table -->
        <div class="rounded-lg border border-border bg-card overflow-hidden">
          <table class="w-full caption-bottom text-sm">
            <thead>
              <tr class="bg-muted/50 border-b border-border">
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Заказ</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Маркетплейс</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Бренд</th>
                <th class="h-10 px-4 text-right text-xs font-medium align-middle">Этикетки</th>
                <th class="h-10 px-4 text-right text-xs font-medium align-middle">Отсканировано</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Сотрудники</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Статус</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Дата</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle w-36"></th>
              </tr>
            </thead>
            <tbody>
              <template v-if="filtered.length === 0">
                <tr>
                  <td colspan="9" class="p-8 text-center text-muted-foreground">
                    Заказы не найдены
                  </td>
                </tr>
              </template>
              <tr
                v-for="order in filtered"
                :key="order.id"
                class="border-b border-border transition-colors hover:bg-muted/50"
              >
                <td class="p-4 align-middle font-mono text-sm font-medium">{{ order.number }}</td>
                <td class="p-4 align-middle text-sm">{{ order.marketplace }}</td>
                <td class="p-4 align-middle text-sm">{{ order.brand }}</td>
                <td class="p-4 align-middle text-sm text-right">{{ order.totalLabels }}</td>
                <td class="p-4 align-middle text-sm text-right">{{ getScannedCount(order) }}</td>
                <td class="p-4 align-middle text-sm text-muted-foreground max-w-[140px] truncate">
                  <template v-if="order.employees.length > 0">{{ order.employees.join(", ") }}</template>
                  <template v-else>—</template>
                </td>
                <td class="p-4 align-middle">
                  <StatusBadge :status="statusMap[order.status].type" :label="statusMap[order.status].label" />
                </td>
                <td class="p-4 align-middle text-sm text-muted-foreground">{{ order.date }}</td>
                <td class="p-4 align-middle">
                  <div class="flex items-center gap-1">
                    <template v-if="order.status === 'new'">
                      <button
                        class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                        title="Назначить сотрудников"
                        @click="openAssignDialog(order.id)"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                      </button>
                      <button
                        class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                        title="Начать приём"
                        @click="startReceiving(order.id)"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                      </button>
                    </template>
                    <template v-if="order.status === 'in_progress'">
                      <button
                        class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                        title="Продолжить приём"
                        @click="activeOrder = order"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                      </button>
                    </template>
                    <template v-if="['shortage', 'resorting', 'return', 'partial_return'].includes(order.status)">
                      <button
                        class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                        title="Переоткрыть"
                        @click="reopenOrder(order.id)"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                      </button>
                    </template>
                    <template v-if="['completed', 'overstock', 'shortage', 'resorting'].includes(order.status)">
                      <button
                        class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                        title="Выгрузить отчёт"
                        @click="exportReport(order)"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                      </button>
                    </template>
                    <button
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Подробнее"
                      @click="activeOrder = order"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Assign employees dialog (PrimeVue) -->
      <Dialog
        v-model:visible="showAssignDialog"
        :modal="true"
        :style="{ width: '32rem' }"
        :closable="true"
      >
        <template #header>
          <span class="text-lg font-semibold">Назначить сотрудников</span>
        </template>
        <div class="space-y-2 max-h-60 overflow-auto">
          <label
            v-for="emp in availableEmployees"
            :key="emp.id"
            class="flex items-center gap-3 p-2 rounded-md hover:bg-muted/50 cursor-pointer"
          >
            <input
              type="checkbox"
              :checked="selectedEmployees.includes(emp.name)"
              @change="toggleEmployee(emp.name)"
              class="h-4 w-4 rounded border-border text-primary focus:ring-primary cursor-pointer"
            />
            <div class="flex-1">
              <div class="text-sm font-medium">{{ emp.name }}</div>
              <div class="text-xs text-muted-foreground">Сканер: {{ emp.scanner }}</div>
            </div>
          </label>
        </div>
        <template #footer>
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
            @click="showAssignDialog = false"
          >
            Отмена
          </button>
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 py-2 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-50"
            :disabled="selectedEmployees.length === 0"
            @click="confirmAssign"
          >
            Назначить ({{ selectedEmployees.length }})
          </button>
        </template>
      </Dialog>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import Dialog from 'primevue/dialog';

// ==================== Status Map ====================
const statusMap = {
  new: { label: 'Новый', type: 'default' },
  in_progress: { label: 'В работе', type: 'primary' },
  completed: { label: 'Завершён', type: 'success' },
  overstock: { label: 'Пересток', type: 'warning' },
  shortage: { label: 'Недостача', type: 'error' },
  resorting: { label: 'Пересорт', type: 'warning' },
  return: { label: 'Возврат', type: 'error' },
  partial_return: { label: 'Частичный возврат', type: 'error' },
};

// ==================== Mock Data ====================
const availableEmployees = [
  { id: 'e1', name: 'Иванов А.В.', scanner: 'SC-001' },
  { id: 'e2', name: 'Петров К.М.', scanner: 'SC-002' },
  { id: 'e3', name: 'Сидоров В.Д.', scanner: 'SC-003' },
  { id: 'e4', name: 'Козлов Д.А.', scanner: 'SC-004' },
  { id: 'e5', name: 'Фёдорова Е.С.', scanner: 'SC-005' },
];

function generateLabels(count, brand) {
  const articles = ['ART-100', 'ART-200', 'ART-300', 'ART-400'];
  const names = ['Футболка базовая', 'Джинсы slim', 'Куртка ветровка', 'Шорты спорт'];
  const sizes = ['XS', 'S', 'M', 'L', 'XL'];
  return Array.from({ length: count }, (_, i) => {
    const artIdx = i % articles.length;
    return {
      id: `lbl-${Date.now()}-${i}`,
      barcode: `${brand.toUpperCase().slice(0, 3)}${String(1000 + i).padStart(6, '0')}`,
      article: articles[artIdx],
      name: names[artIdx],
      size: sizes[i % sizes.length],
      scanned: false,
      boxId: null,
      flagged: false,
    };
  });
}

function createBox(num) {
  return {
    id: `box-${Date.now()}-${num}`,
    number: num,
    updNumber: '',
    items: [],
    sealed: false,
  };
}

const orders = ref([
  {
    id: 1, number: 'ORD-2041', marketplace: 'Wildberries', brand: 'BasicWear',
    totalLabels: 24, scannedCount: 24, status: 'completed',
    employees: ['Иванов А.В.', 'Петров К.М.'], date: '02.04.2026',
    labels: generateLabels(24, 'BasicWear').map(l => ({ ...l, scanned: true, boxId: 'box-1' })),
    boxes: [{ id: 'box-1', number: 1, updNumber: 'УПД-20260402-001', items: [], sealed: true }],
  },
  {
    id: 2, number: 'ORD-2042', marketplace: 'OZON', brand: 'DenimPro',
    totalLabels: 18, scannedCount: 7, status: 'in_progress',
    employees: ['Сидоров В.Д.'], date: '03.04.2026',
    labels: generateLabels(18, 'DenimPro').map((l, i) => i < 7 ? { ...l, scanned: true, boxId: 'box-2' } : l),
    boxes: [{ id: 'box-2', number: 1, updNumber: 'УПД-20260403-001', items: [], sealed: false }],
  },
  {
    id: 3, number: 'ORD-2043', marketplace: 'Wildberries', brand: 'RunStyle',
    totalLabels: 12, scannedCount: 0, status: 'new',
    employees: [], date: '04.04.2026',
    labels: generateLabels(12, 'RunStyle'),
    boxes: [],
  },
  {
    id: 4, number: 'ORD-2044', marketplace: 'Wildberries', brand: 'BasicWear',
    totalLabels: 10, scannedCount: 12, status: 'overstock',
    employees: ['Козлов Д.А.'], date: '01.04.2026',
    labels: generateLabels(12, 'BasicWear').map(l => ({ ...l, scanned: true, boxId: 'box-4' })),
    boxes: [{ id: 'box-4', number: 1, updNumber: 'УПД-20260401-001', items: [], sealed: true }],
  },
  {
    id: 5, number: 'ORD-2045', marketplace: 'OZON', brand: 'UrbanBag',
    totalLabels: 15, scannedCount: 11, status: 'shortage',
    employees: ['Иванов А.В.'], date: '31.03.2026',
    labels: generateLabels(15, 'UrbanBag').map((l, i) => i < 11 ? { ...l, scanned: true, boxId: 'box-5' } : { ...l, flagged: true }),
    boxes: [{ id: 'box-5', number: 1, updNumber: 'УПД-20260331-001', items: [], sealed: true }],
  },
]);

// ==================== State ====================
const search = ref('');
const mpFilter = ref('all');
const statusFilter = ref('all');
const activeOrder = ref(null);
const tab = ref('active');

// Assign dialog state
const showAssignDialog = ref(false);
const assignOrderId = ref(null);
const selectedEmployees = ref([]);

// Status dialog state
const showStatusDialog = ref(false);

// ==================== Computed ====================
const filtered = computed(() => {
  return orders.value.filter((o) => {
    const matchSearch = o.number.toLowerCase().includes(search.value.toLowerCase()) ||
      o.brand.toLowerCase().includes(search.value.toLowerCase());
    const matchMp = mpFilter.value === 'all' || o.marketplace === mpFilter.value;
    const matchStatus = statusFilter.value === 'all' || o.status === statusFilter.value;
    const matchTab = tab.value === 'active'
      ? !['completed', 'overstock', 'shortage', 'resorting'].includes(o.status)
      : ['completed', 'overstock', 'shortage', 'resorting', 'return', 'partial_return'].includes(o.status);
    return matchSearch && matchMp && matchStatus && matchTab;
  });
});

const totalScanned = computed(() => {
  if (!activeOrder.value) return 0;
  return activeOrder.value.labels.filter(l => l.scanned).length;
});

const totalLabels = computed(() => {
  if (!activeOrder.value) return 0;
  return activeOrder.value.labels.length;
});

const progress = computed(() => {
  if (totalLabels.value === 0) return 0;
  return Math.round((totalScanned.value / totalLabels.value) * 100);
});

const openBox = computed(() => {
  if (!activeOrder.value) return null;
  return activeOrder.value.boxes.find(b => !b.sealed) || null;
});

const scannedInOpenBox = computed(() => {
  if (!openBox.value) return 0;
  return openBox.value.items.length;
});

// ==================== Helpers ====================
function getScannedCount(order) {
  return order.labels.filter(l => l.scanned).length;
}

function getBoxForLabel(boxId) {
  if (!activeOrder.value || !boxId) return null;
  return activeOrder.value.boxes.find(b => b.id === boxId) || null;
}

function updateOrder(id, updater) {
  orders.value = orders.value.map(o => o.id === id ? updater(o) : o);
  // If the updated order is the active one, update the ref too
  if (activeOrder.value && activeOrder.value.id === id) {
    activeOrder.value = updater(activeOrder.value);
  }
}

// ==================== Actions ====================

// --- Assign employees ---
function openAssignDialog(orderId) {
  const order = orders.value.find(o => o.id === orderId);
  selectedEmployees.value = order?.employees ? [...order.employees] : [];
  assignOrderId.value = orderId;
  showAssignDialog.value = true;
}

function toggleEmployee(name) {
  const idx = selectedEmployees.value.indexOf(name);
  if (idx >= 0) {
    selectedEmployees.value.splice(idx, 1);
  } else {
    selectedEmployees.value.push(name);
  }
}

function confirmAssign() {
  if (assignOrderId.value === null) return;
  updateOrder(assignOrderId.value, o => ({ ...o, employees: [...selectedEmployees.value] }));
  showAssignDialog.value = false;
  console.log('Сотрудники назначены');
}

// --- Start receiving ---
function startReceiving(orderId) {
  const order = orders.value.find(o => o.id === orderId);
  if (!order) return;
  if (order.employees.length === 0) {
    openAssignDialog(orderId);
    return;
  }
  updateOrder(orderId, o => ({
    ...o,
    status: 'in_progress',
    boxes: o.boxes.length === 0 ? [createBox(1)] : o.boxes,
  }));
  activeOrder.value = orders.value.find(o => o.id === orderId) || null;
  console.log('Приём начат');
}

// --- Scanning ---
function scanItem(orderId, labelId) {
  updateOrder(orderId, o => {
    const openBox = o.boxes.find(b => !b.sealed);
    if (!openBox) return o;
    const newLabels = o.labels.map(l =>
      l.id === labelId ? { ...l, scanned: true, boxId: openBox.id, flagged: false } : l
    );
    const newBoxes = o.boxes.map(b =>
      b.id === openBox.id ? { ...b, items: [...b.items, labelId] } : b
    );
    return {
      ...o,
      scannedCount: o.scannedCount + 1,
      labels: newLabels,
      boxes: newBoxes,
    };
  });
}

function simulateScan() {
  if (!activeOrder.value) return;
  const unscanned = activeOrder.value.labels.find(l => !l.scanned);
  if (!unscanned) {
    console.log('Все этикетки отсканированы');
    return;
  }
  scanItem(activeOrder.value.id, unscanned.id);
  console.log(`Отсканировано: ${unscanned.barcode}`);
}

// --- Boxes ---
function sealBoxAndPrintUPD() {
  if (!activeOrder.value) return;
  const box = openBox.value;
  if (!box || box.items.length === 0) {
    console.log('Коробка пуста');
    return;
  }
  const updNum = `УПД-${activeOrder.value.number}-${box.number}`;
  updateOrder(activeOrder.value.id, o => ({
    ...o,
    boxes: o.boxes.map(b =>
      b.id === box.id ? { ...b, sealed: true, updNumber: updNum } : b
    ),
  }));
  console.log(`Напечатан ${updNum}`);
}

function addNewBox() {
  if (!activeOrder.value) return;
  const num = activeOrder.value.boxes.length + 1;
  updateOrder(activeOrder.value.id, o => ({
    ...o,
    boxes: [...o.boxes, createBox(num)],
  }));
  console.log(`Коробка №${num} добавлена`);
}

// --- Finish ---
function finishReceiving() {
  if (!activeOrder.value) return;
  showStatusDialog.value = true;
}

function setFinalStatus(status) {
  if (!activeOrder.value) return;
  updateOrder(activeOrder.value.id, o => {
    const labels = o.labels.map(l => ({
      ...l,
      flagged: !l.scanned && ['shortage', 'resorting', 'return', 'partial_return'].includes(status),
    }));
    return { ...o, status, labels };
  });
  showStatusDialog.value = false;
  activeOrder.value = null;
  console.log(`Статус заказа: ${statusMap[status].label}`);
}

// --- Reopen ---
function reopenOrder(orderId) {
  updateOrder(orderId, o => ({
    ...o,
    status: 'in_progress',
  }));
  activeOrder.value = orders.value.find(o => o.id === orderId) || null;
  console.log('Заказ переоткрыт');
}

// --- Export ---
function exportReport(order) {
  const perEmployee = Math.floor(getScannedCount(order) / (order.employees.length || 1));
  const rows = [
    ['Сотрудник', 'Отсканировано этикеток'],
    ...order.employees.map(e => [e, String(perEmployee)]),
  ];
  const csv = rows.map(r => r.join(';')).join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `отчёт-${order.number}.csv`;
  a.click();
  URL.revokeObjectURL(url);
  console.log('Отчёт выгружен');
}
</script>

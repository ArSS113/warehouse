<template>
  <div class="flex flex-col h-full">
    <PageHeader
      title="Отгрузка товара"
      description="Формирование паллет и отправка на маркетплейсы"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <template v-if="shippingMode">
            <button
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
              @click="cancelShipping"
            >
              Отмена
            </button>
            <button
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-50"
              :disabled="scannedUpds.length === 0"
              @click="finishShipping"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5"/><path d="M14 17v-4a2 2 0 0 0-2-2H10a2 2 0 0 0-2 2v4"/><circle cx="18" cy="18" r="3"/><circle cx="6" cy="18" r="3"/></svg>
              Завершить отгрузку ({{ scannedUpds.length }})
            </button>
          </template>
          <button
            v-else
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
            @click="startShipping"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-2"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            Начать отгрузку
          </button>
        </div>
      </template>
    </PageHeader>

    <div class="p-6 space-y-4 flex-1 overflow-auto">
      <!-- Tabs -->
      <div class="flex items-center gap-1 p-1 bg-muted rounded-lg w-fit">
        <button
          class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition-all cursor-pointer gap-2"
          :class="tab === 'available' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
          @click="tab = 'available'"
        >
          Доступные УПД
          <span class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium bg-muted text-muted-foreground">{{ activeUpds.length }}</span>
        </button>
        <button
          class="inline-flex items-center justify-center whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition-all cursor-pointer gap-2"
          :class="tab === 'shipments' ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
          @click="tab = 'shipments'"
        >
          Завершённые отгрузки
          <span class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-medium bg-muted text-muted-foreground">{{ shipments.length }}</span>
        </button>
      </div>

      <!-- ==================== AVAILABLE TAB ==================== -->
      <template v-if="tab === 'available'">
        <!-- Filters -->
        <div class="flex items-center gap-3 flex-wrap">
          <div class="relative max-w-xs flex-1 min-w-[200px]">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input
              type="text"
              placeholder="Поиск по УПД, заказу, ШК, маркетплейсу..."
              v-model="search"
              class="flex h-9 w-full rounded-md border border-border bg-card px-3 py-1 pl-9 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
            />
          </div>
          <div class="relative">
            <select
              v-model="marketplaceFilter"
              class="flex h-9 w-44 rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none cursor-pointer pr-8"
            >
              <option value="all">Все маркетплейсы</option>
              <option v-for="d in destinations" :key="d" :value="d">{{ d }}</option>
            </select>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="m6 9 6 6 6-6"/></svg>
          </div>
          <div class="relative">
            <select
              v-model="brandFilter"
              class="flex h-9 w-40 rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none cursor-pointer pr-8"
            >
              <option value="all">Все бренды</option>
              <option v-for="b in brandList" :key="b" :value="b">{{ b }}</option>
            </select>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>

        <!-- Scan bar in shipping mode -->
        <div v-if="shippingMode" class="flex items-center gap-3 p-4 rounded-lg border border-primary/30 bg-primary/5">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-primary"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
          <span class="text-sm font-medium">Формирование паллеты</span>
          <div class="relative">
            <select
              v-model="selectedDest"
              :disabled="scannedIds.length > 0"
              class="flex h-9 w-44 rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none cursor-pointer pr-8 disabled:bg-muted"
            >
              <option v-for="d in destinations" :key="d" :value="d">{{ d }}</option>
            </select>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="m6 9 6 6 6-6"/></svg>
          </div>
          <input
            type="text"
            placeholder="Сканируйте штрих-код УПД..."
            v-model="scanInput"
            @keydown.enter="handleBarcodeScan"
            class="flex h-9 w-64 rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
            autofocus
          />
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 border border-input bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
            @click="handleBarcodeScan"
          >
            Найти
          </button>
          <div class="ml-auto">
            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium bg-muted text-muted-foreground">
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
              {{ scannedUpds.length }} отсканировано
            </span>
          </div>
        </div>

        <!-- Scanned summary -->
        <div v-if="shippingMode && scannedUpds.length > 0" class="p-3 rounded-lg border border-success/30 bg-success/5">
          <div class="text-sm font-medium mb-2">
            В паллету добавлено: {{ scannedUpds.length }} УПД, {{ scannedUpds.reduce((s, u) => s + u.items, 0) }} товаров → {{ selectedDest }}
          </div>
          <div class="flex flex-wrap gap-2">
            <span
              v-for="u in scannedUpds"
              :key="u.id"
              class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium bg-muted text-muted-foreground"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
              {{ u.upd }} ({{ u.items }} шт.)
            </span>
          </div>
        </div>

        <!-- UPD Table -->
        <div class="rounded-lg border border-border bg-card overflow-hidden">
          <table class="w-full caption-bottom text-sm">
            <thead>
              <tr class="bg-muted/50">
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">УПД</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Заказ</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Маркетплейс</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Бренд</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Штрих-код</th>
                <th class="h-10 px-4 text-right text-xs font-medium align-middle">Товаров</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Статус</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle w-24"></th>
              </tr>
            </thead>
            <tbody>
              <template v-if="filteredUpds.length === 0">
                <tr>
                  <td colspan="8" class="p-8 text-center text-muted-foreground">
                    {{ activeUpds.length === 0 ? 'Все УПД отгружены' : 'Ничего не найдено' }}
                  </td>
                </tr>
              </template>
              <tr
                v-for="u in filteredUpds"
                :key="u.id"
                class="border-b border-border transition-colors"
                :class="scannedIds.includes(u.id) ? 'bg-success/5' : (shippingMode && u.marketplace !== selectedDest ? 'opacity-40' : '')"
              >
                <td class="p-4 align-middle">
                  <button
                    class="flex items-center gap-1.5 font-mono text-sm text-primary hover:underline cursor-pointer bg-transparent border-none p-0"
                    @click="updDialog = u"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                    {{ u.upd }}
                  </button>
                </td>
                <td class="p-4 align-middle text-sm text-muted-foreground">{{ u.order }}</td>
                <td class="p-4 align-middle text-sm">{{ u.marketplace }}</td>
                <td class="p-4 align-middle text-sm">{{ u.brand }}</td>
                <td class="p-4 align-middle text-sm font-mono text-muted-foreground">{{ u.barcode }}</td>
                <td class="p-4 align-middle text-sm text-right font-medium">{{ u.items }}</td>
                <td class="p-4 align-middle">
                  <StatusBadge
                    v-if="scannedIds.includes(u.id)"
                    status="success"
                    label="В паллете"
                    :dot="true"
                  />
                  <StatusBadge
                    v-else
                    status="default"
                    label="На складе"
                    :dot="true"
                  />
                </td>
                <td class="p-4 align-middle">
                  <div class="flex items-center gap-1">
                    <button
                      v-if="shippingMode && !scannedIds.includes(u.id) && u.marketplace === selectedDest"
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Сканировать"
                      @click="handleScanUpd(u.id)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                    </button>
                    <button
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Просмотр"
                      @click="updDialog = u"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <!-- ==================== SHIPMENTS TAB ==================== -->
      <template v-if="tab === 'shipments'">
        <div class="rounded-lg border border-border bg-card overflow-hidden">
          <table class="w-full caption-bottom text-sm">
            <thead>
              <tr class="bg-muted/50 border-b border-border">
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Номер</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Направление</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">УПД</th>
                <th class="h-10 px-4 text-right text-xs font-medium align-middle">Всего товаров</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Дата</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle">Статус</th>
                <th class="h-10 px-4 text-left text-xs font-medium align-middle w-24"></th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="s in shipments"
                :key="s.id"
                class="border-b border-border transition-colors hover:bg-muted/50"
              >
                <td class="p-4 align-middle font-mono text-sm font-medium">{{ s.number }}</td>
                <td class="p-4 align-middle text-sm">
                  <div class="flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 text-muted-foreground"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5"/><path d="M14 17v-4a2 2 0 0 0-2-2H10a2 2 0 0 0-2 2v4"/><circle cx="18" cy="18" r="3"/><circle cx="6" cy="18" r="3"/></svg>
                    {{ s.destination }}
                  </div>
                </td>
                <td class="p-4 align-middle text-sm text-muted-foreground">
                  {{ s.updList }}
                </td>
                <td class="p-4 align-middle text-sm text-right font-medium">{{ s.totalItems }}</td>
                <td class="p-4 align-middle text-sm text-muted-foreground">{{ s.date }}</td>
                <td class="p-4 align-middle">
                  <StatusBadge
                    :status="statusMap[s.status].type"
                    :label="statusMap[s.status].label"
                    :dot="true"
                  />
                </td>
                <td class="p-4 align-middle">
                  <div class="flex items-center gap-1">
                    <button
                      v-if="s.upds.length > 0"
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Подробнее"
                      @click="shipmentDialog = s"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                    <button
                      v-if="s.upds.length > 0"
                      class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                      title="Скачать"
                      @click="downloadShipmentReport(s)"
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

    <!-- ==================== UPD PREVIEW DIALOG ==================== -->
    <Dialog
      v-model:visible="showUpdDialog"
      :modal="true"
      :style="{ width: '48rem' }"
      :closable="true"
    >
      <template #header>
        <div class="flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-primary"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
          <span class="text-lg font-semibold">{{ updDialog?.upd }}</span>
        </div>
      </template>
      <template v-if="updDialog">
        <p class="text-sm text-muted-foreground mb-4">
          Универсальный передаточный документ — Заказ {{ updDialog.order }}
        </p>
        <div class="space-y-4">
          <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
              <span class="text-muted-foreground text-xs">Продавец</span>
              <div class="font-medium">{{ updDialog.brand }} (Поставщик)</div>
            </div>
            <div>
              <span class="text-muted-foreground text-xs">Покупатель</span>
              <div class="font-medium">{{ updDialog.marketplace }}</div>
            </div>
          </div>
          <div class="rounded-lg border border-border overflow-hidden">
            <table class="w-full caption-bottom text-sm">
              <thead>
                <tr class="bg-muted/50">
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Артикул</th>
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Наименование</th>
                  <th class="h-10 px-4 text-right text-xs font-medium align-middle">Кол-во</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(c, idx) in updDialog.contents"
                  :key="idx"
                  class="border-b border-border last:border-0"
                >
                  <td class="p-4 align-middle text-sm font-mono">{{ c.article }}</td>
                  <td class="p-4 align-middle text-sm">{{ c.name }}</td>
                  <td class="p-4 align-middle text-sm text-right font-medium">{{ c.qty }}</td>
                </tr>
                <tr class="bg-muted/30 font-semibold">
                  <td class="p-3 align-middle text-sm" colspan="2">Итого</td>
                  <td class="p-3 align-middle text-sm text-right">{{ updDialog.items }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="text-xs text-muted-foreground">
            Штрих-код: <span class="font-mono">{{ updDialog.barcode }}</span>
          </div>
        </div>
      </template>
    </Dialog>

    <!-- ==================== SHIPMENT DETAIL DIALOG ==================== -->
    <Dialog
      v-model:visible="showShipmentDialog"
      :modal="true"
      :style="{ width: '40rem' }"
      :closable="true"
    >
      <template #header>
        <div class="flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-primary"><path d="M10 17h4V5H2v12h3"/><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5"/><path d="M14 17v-4a2 2 0 0 0-2-2H10a2 2 0 0 0-2 2v4"/><circle cx="18" cy="18" r="3"/><circle cx="6" cy="18" r="3"/></svg>
          <span class="text-lg font-semibold">{{ shipmentDialog?.number }}</span>
        </div>
      </template>
      <template v-if="shipmentDialog">
        <p class="text-sm text-muted-foreground mb-4">
          {{ shipmentDialog.destination }} — {{ shipmentDialog.date }}
        </p>
        <div class="space-y-4">
          <!-- Stats cards -->
          <div class="grid grid-cols-3 gap-4 text-sm">
            <div class="p-3 rounded-lg bg-muted/50 text-center">
              <div class="text-muted-foreground text-xs">УПД</div>
              <div class="text-lg font-bold">{{ shipmentDialog.upds.length }}</div>
            </div>
            <div class="p-3 rounded-lg bg-muted/50 text-center">
              <div class="text-muted-foreground text-xs">Товаров</div>
              <div class="text-lg font-bold">{{ shipmentDialog.totalItems }}</div>
            </div>
            <div class="p-3 rounded-lg bg-muted/50 text-center">
              <div class="text-muted-foreground text-xs">Статус</div>
              <div class="mt-1">
                <StatusBadge
                  :status="statusMap[shipmentDialog.status].type"
                  :label="statusMap[shipmentDialog.status].label"
                  :dot="true"
                />
              </div>
            </div>
          </div>

          <!-- UPD list -->
          <div class="rounded-lg border border-border overflow-hidden">
            <table class="w-full caption-bottom text-sm">
              <thead>
                <tr class="bg-muted/50">
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">УПД</th>
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Заказ</th>
                  <th class="h-10 px-4 text-left text-xs font-medium align-middle">Бренд</th>
                  <th class="h-10 px-4 text-right text-xs font-medium align-middle">Товаров</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="u in shipmentDialog.upds"
                  :key="u.id"
                  class="border-b border-border last:border-0"
                >
                  <td class="p-4 align-middle text-sm font-mono">{{ u.upd }}</td>
                  <td class="p-4 align-middle text-sm text-muted-foreground">{{ u.order }}</td>
                  <td class="p-4 align-middle text-sm">{{ u.brand }}</td>
                  <td class="p-4 align-middle text-sm text-right font-medium">{{ u.items }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="flex justify-end">
            <button
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-9 px-4 border border-border bg-background hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
              @click="downloadShipmentReport(shipmentDialog)"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
              Скачать отчёт
            </button>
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
import Dialog from 'primevue/dialog';

// ==================== Status Map ====================
const statusMap = {
  shipped: { label: 'Отгружено', type: 'primary' },
  in_transit: { label: 'В пути', type: 'warning' },
  delivered: { label: 'Доставлено', type: 'success' },
};

// ==================== Mock Data ====================
const destinations = ['Wildberries', 'OZON', 'Яндекс Маркет'];

const allUpds = ref([
  {
    id: 1, upd: 'УПД-00142', order: 'ORD-2041', items: 120, brand: 'BasicWear', barcode: '4607012345671', marketplace: 'Wildberries',
    contents: [
      { article: 'FB-001-S', name: 'Футболка белая S', qty: 40 },
      { article: 'FB-001-M', name: 'Футболка белая M', qty: 50 },
      { article: 'FB-001-L', name: 'Футболка белая L', qty: 30 },
    ],
  },
  {
    id: 2, upd: 'УПД-00143', order: 'ORD-2041', items: 80, brand: 'DenimPro', barcode: '4607012345672', marketplace: 'OZON',
    contents: [
      { article: 'JS-045-30', name: 'Джинсы slim 30', qty: 30 },
      { article: 'JS-045-32', name: 'Джинсы slim 32', qty: 30 },
      { article: 'JS-045-34', name: 'Джинсы slim 34', qty: 20 },
    ],
  },
  {
    id: 3, upd: 'УПД-00144', order: 'ORD-2042', items: 45, brand: 'RunStyle', barcode: '4607012345673', marketplace: 'Wildberries',
    contents: [
      { article: 'KS-112-41', name: 'Кроссовки 41', qty: 15 },
      { article: 'KS-112-42', name: 'Кроссовки 42', qty: 15 },
      { article: 'KS-112-43', name: 'Кроссовки 43', qty: 15 },
    ],
  },
  {
    id: 4, upd: 'УПД-00145', order: 'ORD-2044', items: 200, brand: 'BasicWear', barcode: '4607012345674', marketplace: 'Яндекс Маркет',
    contents: [
      { article: 'HO-023-S', name: 'Худи оверсайз S', qty: 60 },
      { article: 'HO-023-M', name: 'Худи оверсайз M', qty: 80 },
      { article: 'HO-023-L', name: 'Худи оверсайз L', qty: 60 },
    ],
  },
  {
    id: 5, upd: 'УПД-00146', order: 'ORD-2042', items: 60, brand: 'UrbanBag', barcode: '4607012345675', marketplace: 'OZON',
    contents: [
      { article: 'RG-008-BK', name: 'Рюкзак чёрный', qty: 30 },
      { article: 'RG-008-GR', name: 'Рюкзак серый', qty: 30 },
    ],
  },
]);

const shipments = ref([
  {
    id: 1, number: 'SHP-001',
    upds: [],
    totalItems: 90, date: '28.03.2026', destination: 'Wildberries', status: 'delivered',
    updList: 'УПД-00140, УПД-00141',
  },
  {
    id: 2, number: 'SHP-002',
    upds: [],
    totalItems: 75, date: '25.03.2026', destination: 'OZON', status: 'shipped',
    updList: 'УПД-00138, УПД-00139',
  },
]);

// ==================== State ====================
const tab = ref('available');
const search = ref('');
const brandFilter = ref('all');
const marketplaceFilter = ref('all');

// Shipping mode
const shippingMode = ref(false);
const scannedIds = ref([]);
const scanInput = ref('');
const selectedDest = ref(destinations[0]);

// Removed UPDs (shipped out)
const removedUpdIds = ref([]);

// Dialogs
const updDialog = ref(null);
const shipmentDialog = ref(null);

// ==================== Computed ====================
const brandList = computed(() => [...new Set(allUpds.value.map(u => u.brand))]);

const activeUpds = computed(() =>
  allUpds.value.filter(u => !removedUpdIds.value.includes(u.id))
);

const filteredUpds = computed(() =>
  activeUpds.value.filter(u => {
    const matchSearch =
      u.upd.toLowerCase().includes(search.value.toLowerCase()) ||
      u.order.toLowerCase().includes(search.value.toLowerCase()) ||
      u.barcode.includes(search.value) ||
      u.marketplace.toLowerCase().includes(search.value.toLowerCase());
    const matchBrand = brandFilter.value === 'all' || u.brand === brandFilter.value;
    const matchMp = marketplaceFilter.value === 'all' || u.marketplace === marketplaceFilter.value;
    return matchSearch && matchBrand && matchMp;
  })
);

const scannedUpds = computed(() =>
  activeUpds.value.filter(u => scannedIds.value.includes(u.id))
);

const showUpdDialog = computed({
  get: () => updDialog.value !== null,
  set: (val) => { if (!val) updDialog.value = null; },
});

const showShipmentDialog = computed({
  get: () => shipmentDialog.value !== null,
  set: (val) => { if (!val) shipmentDialog.value = null; },
});

// ==================== Actions ====================
function handleScanUpd(id) {
  const upd = activeUpds.value.find(u => u.id === id);
  if (!upd || upd.marketplace !== selectedDest.value) return;
  if (!scannedIds.value.includes(id)) {
    scannedIds.value.push(id);
  }
}

function handleBarcodeScan() {
  if (!scanInput.value.trim()) return;
  const found = activeUpds.value.find(
    u =>
      (u.barcode === scanInput.value.trim() || u.upd.toLowerCase() === scanInput.value.trim().toLowerCase()) &&
      u.marketplace === selectedDest.value
  );
  if (found && !scannedIds.value.includes(found.id)) {
    scannedIds.value.push(found.id);
  }
  scanInput.value = '';
}

function startShipping() {
  shippingMode.value = true;
  scannedIds.value = [];
  tab.value = 'available';
}

function finishShipping() {
  if (scannedUpds.value.length === 0) return;

  const newShipment = {
    id: Date.now(),
    number: `SHP-${String(shipments.value.length + 1).padStart(3, '0')}`,
    upds: [...scannedUpds.value],
    totalItems: scannedUpds.value.reduce((sum, u) => sum + u.items, 0),
    date: new Date().toLocaleDateString('ru-RU'),
    destination: selectedDest.value,
    status: 'shipped',
    updList: scannedUpds.value.map(u => u.upd).join(', '),
  };

  shipments.value.unshift(newShipment);
  removedUpdIds.value.push(...scannedIds.value);
  scannedIds.value = [];
  shippingMode.value = false;
  tab.value = 'shipments';
}

function cancelShipping() {
  shippingMode.value = false;
  scannedIds.value = [];
}

function downloadShipmentReport(shipment) {
  const lines = [
    `ОТГРУЗКА ${shipment.number}`,
    '═══════════════════════════════════════',
    `Дата: ${shipment.date}`,
    `Направление: ${shipment.destination}`,
    `Всего товаров: ${shipment.totalItems}`,
    `Кол-во УПД: ${shipment.upds.length}`,
    '',
    'СОСТАВ ОТГРУЗКИ:',
    '───────────────────────────────────────',
  ];
  shipment.upds.forEach(u => {
    lines.push(`${u.upd} | Заказ: ${u.order} | ${u.items} шт. | ${u.brand}`);
    u.contents.forEach(c => {
      lines.push(`  ${c.article} — ${c.name} — ${c.qty} шт.`);
    });
    lines.push('');
  });
  const blob = new Blob([lines.join('\n')], { type: 'text/plain;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `${shipment.number}.txt`;
  a.click();
  URL.revokeObjectURL(url);
}
</script>

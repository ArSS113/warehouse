<template>
  <div class="flex flex-col h-full">
    <PageHeader
      title="Сток / Инвентаризация"
      description="Общий список остатков товара на складе"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
            @click="uploadByBarcodeMode = true"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
            Загрузить УПД
          </button>
          <template v-if="inventoryMode">
            <button
              v-if="inventoryFinished"
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
              @click="resetInventory"
            >
              Сбросить
            </button>
            <button
              v-else
              class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer"
              @click="finishInventory"
            >
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
              Завершить инвентаризацию
            </button>
          </template>
          <button
            v-else
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
            @click="startInventory"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-2"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" x2="7" y1="12" y2="12.01"/><line x1="12" x2="12" y1="12" y2="12.01"/><line x1="17" x2="17" y1="12" y2="12.01"/><line x1="7" x2="7" y1="17" y2="17.01"/><line x1="12" x2="12" y1="17" y2="17.01"/><line x1="17" x2="17" y1="17" y2="17.01"/></svg>
            Инвентаризация
          </button>
        </div>
      </template>
    </PageHeader>

    <div class="p-6 space-y-4 flex-1 overflow-auto">
      <!-- Filters row -->
      <div class="flex items-center gap-3 flex-wrap">
        <div class="relative max-w-xs flex-1 min-w-[200px]">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input
            type="text"
            placeholder="Поиск по названию, артикулу, УПД, ШК..."
            v-model="search"
            class="flex h-9 w-full rounded-md border border-border bg-card px-3 py-1 pl-9 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
          />
        </div>
        <div class="relative">
          <select
            v-model="brandFilter"
            class="flex h-9 w-[180px] rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 appearance-none cursor-pointer pr-8"
          >
            <option value="all">Все бренды</option>
            <option v-for="b in brands" :key="b" :value="b">{{ b }}</option>
          </select>
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="m6 9 6 6 6-6"/></svg>
        </div>
      </div>

      <!-- Inventory scan bar -->
      <div
        v-if="inventoryMode && !inventoryFinished"
        class="flex items-center gap-3 p-4 rounded-lg border border-primary/30 bg-primary/5"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-primary"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" x2="7" y1="12" y2="12.01"/><line x1="12" x2="12" y1="12" y2="12.01"/><line x1="17" x2="17" y1="12" y2="12.01"/><line x1="7" x2="7" y1="17" y2="17.01"/><line x1="12" x2="12" y1="17" y2="17.01"/><line x1="17" x2="17" y1="17" y2="17.01"/></svg>
        <span class="text-sm font-medium">Режим инвентаризации</span>
        <input
          type="text"
          placeholder="Сканируйте штрих-код УПД..."
          v-model="scanInput"
          @keydown.enter="handleBarcodeScan"
          class="flex h-9 w-full max-w-xs rounded-md border border-border bg-card px-3 py-1 text-sm shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
          autofocus
        />
        <button
          class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-transparent bg-secondary text-secondary-foreground hover:bg-secondary/80 transition-colors cursor-pointer"
          @click="handleBarcodeScan"
        >
          Найти
        </button>
        <div class="ml-auto flex items-center gap-3 text-sm">
          <span class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium bg-secondary text-secondary-foreground">
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            {{ scannedIds.length }} найдено
          </span>
          <span class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium bg-destructive text-destructive-foreground">
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
            {{ notScannedCount }} не проверено
          </span>
        </div>
      </div>

      <!-- Inventory result summary -->
      <div
        v-if="inventoryMode && inventoryFinished"
        class="flex items-center gap-4 p-4 rounded-lg border border-border bg-card"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-warning"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
        <div class="text-sm">
          <span class="font-medium">Инвентаризация завершена. </span>
          <span class="text-success font-medium">{{ scannedIds.length }} на складе</span>
          <span v-if="notScannedCount > 0" class="text-destructive font-medium ml-2">
            {{ notScannedCount }} не найдено
          </span>
        </div>
      </div>

      <!-- Table -->
      <div class="rounded-lg border border-border bg-card overflow-hidden">
        <table class="w-full caption-bottom text-sm">
          <thead>
            <tr class="bg-muted/50 border-b border-border">
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">УПД</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">Наименование</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">Артикул</th>
              <th class="h-10 px-4 text-right text-xs font-medium align-middle">Кол-во</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">Бренд</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">Штрих-код</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">Дата</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">Файл</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle">Статус</th>
              <th class="h-10 px-4 text-left text-xs font-medium align-middle w-20"></th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="item in filtered"
              :key="item.id"
              class="border-b border-border transition-colors hover:bg-muted/50"
              :class="{
                'bg-success/5': inventoryMode && scannedIds.includes(item.id),
                'bg-destructive/5': inventoryMode && inventoryFinished && !scannedIds.includes(item.id),
              }"
            >
              <td class="p-4 align-middle">
                <button
                  class="flex items-center gap-1.5 font-mono text-sm text-primary hover:underline cursor-pointer bg-transparent border-none p-0"
                  @click="updDialog = item"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                  {{ item.upd }}
                </button>
              </td>
              <td class="p-4 align-middle text-sm">{{ item.name }}</td>
              <td class="p-4 align-middle text-sm text-muted-foreground">{{ item.article }}</td>
              <td class="p-4 align-middle text-sm text-right font-medium">{{ item.qty }}</td>
              <td class="p-4 align-middle text-sm">{{ item.brand }}</td>
              <td class="p-4 align-middle text-sm font-mono text-muted-foreground">{{ item.barcode }}</td>
              <td class="p-4 align-middle text-sm text-muted-foreground">{{ item.date }}</td>
              <td class="p-4 align-middle">
                <template v-if="item.uploadedFileUrl">
                  <span class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium bg-secondary text-secondary-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                    Загружен
                  </span>
                </template>
                <template v-else>
                  <span class="text-xs text-muted-foreground">—</span>
                </template>
              </td>
              <td class="p-4 align-middle">
                <StatusBadge :status="getItemStatus(item).type" :label="getItemStatus(item).label" />
              </td>
              <td class="p-4 align-middle">
                <div class="flex items-center gap-1">
                  <button
                    v-if="inventoryMode && !inventoryFinished && !scannedIds.includes(item.id)"
                    class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                    @click="handleScan(item.id)"
                    title="Отметить"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" x2="7" y1="12" y2="12.01"/><line x1="12" x2="12" y1="12" y2="12.01"/><line x1="17" x2="17" y1="12" y2="12.01"/><line x1="7" x2="7" y1="17" y2="17.01"/><line x1="12" x2="12" y1="17" y2="17.01"/><line x1="17" x2="17" y1="17" y2="17.01"/></svg>
                  </button>
                  <button
                    class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 w-8 border border-transparent hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer bg-transparent p-0"
                    @click="updDialog = item"
                    title="Просмотр УПД"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="filtered.length === 0">
              <td colspan="10" class="p-8 text-center text-muted-foreground">
                Ничего не найдено
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- UPD Preview Dialog (PrimeVue) -->
    <Dialog
      v-model:visible="showUpdDialog"
      :modal="true"
      :style="{ width: '64rem', maxHeight: '90vh' }"
      :closable="true"
      class="p-dialog-max-h-[90vh]"
    >
      <template #header>
        <div class="flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-primary"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
          <span class="text-lg font-semibold">{{ updDialog?.upd }}</span>
        </div>
      </template>
      <div v-if="updDialog">
        <p class="text-sm text-muted-foreground mb-4">
          Универсальный передаточный документ — {{ updDialog.name }}
        </p>
        <!-- UPDDocument placeholder -->
        <div class="rounded-lg border border-border p-4 bg-card">
          <div class="space-y-3">
            <div class="grid grid-cols-2 gap-2 text-sm">
              <div><span class="text-muted-foreground">Номер:</span> {{ updDialog.upd }}</div>
              <div><span class="text-muted-foreground">Дата:</span> {{ updDialog.date }}</div>
              <div><span class="text-muted-foreground">Бренд:</span> {{ updDialog.brand }}</div>
              <div><span class="text-muted-foreground">Штрих-код:</span> {{ updDialog.barcode }}</div>
            </div>
            <div class="border-t border-border pt-3">
              <div class="text-sm font-medium mb-2">Содержимое коробки:</div>
              <table class="w-full text-sm">
                <thead>
                  <tr class="border-b border-border">
                    <th class="text-left py-1 text-xs font-medium text-muted-foreground">Артикул</th>
                    <th class="text-left py-1 text-xs font-medium text-muted-foreground">Наименование</th>
                    <th class="text-right py-1 text-xs font-medium text-muted-foreground">Кол-во</th>
                    <th class="text-right py-1 text-xs font-medium text-muted-foreground">Цена</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="subItem in updDialog.items" :key="subItem.article" class="border-b border-border">
                    <td class="py-1 font-mono">{{ subItem.article }}</td>
                    <td class="py-1">{{ subItem.name }}</td>
                    <td class="py-1 text-right">{{ subItem.qty }}</td>
                    <td class="py-1 text-right">{{ subItem.price ? formatPrice(subItem.price) : '—' }}</td>
                  </tr>
                </tbody>
              </table>
              <div class="flex justify-between items-center mt-2 pt-2 border-t border-border">
                <span class="text-sm font-medium">Итого:</span>
                <span class="text-sm font-medium">{{ updDialog.qty }} шт.</span>
              </div>
            </div>
            <div class="flex items-center gap-2 pt-2">
              <button
                class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-border bg-card hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
                @click="downloadUPD(updDialog)"
              >
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                Скачать
              </button>
              <label class="cursor-pointer">
                <input
                  type="file"
                  class="hidden"
                  accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                  @change="onUpdFileUpload($event, updDialog)"
                />
                <span class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                  {{ updDialog.uploadedFileUrl ? 'Заменить файл' : 'Загрузить файл' }}
                </span>
              </label>
            </div>
          </div>
        </div>
      </div>
    </Dialog>

    <!-- Upload by barcode dialog (PrimeVue) -->
    <Dialog
      v-model:visible="uploadByBarcodeMode"
      :modal="true"
      :style="{ width: '32rem' }"
      :closable="true"
      @hide="onUploadByBarcodeHide"
    >
      <template #header>
        <div class="flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-primary"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
          <span class="text-lg font-semibold">Загрузить УПД по штрих-коду</span>
        </div>
      </template>
      <div class="space-y-4">
        <p class="text-sm text-muted-foreground">
          Отсканируйте или введите штрих-код товара, чтобы привязать файл УПД
        </p>
        <div class="flex items-center gap-2">
          <div class="relative flex-1">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" x2="7" y1="12" y2="12.01"/><line x1="12" x2="12" y1="12" y2="12.01"/><line x1="17" x2="17" y1="12" y2="12.01"/><line x1="7" x2="7" y1="17" y2="17.01"/><line x1="12" x2="12" y1="17" y2="17.01"/><line x1="17" x2="17" y1="17" y2="17.01"/></svg>
            <input
              type="text"
              placeholder="Штрих-код или номер УПД..."
              v-model="uploadBarcode"
              @keydown.enter="handleBarcodeUploadSearch"
              class="flex h-9 w-full rounded-md border border-border bg-card px-3 py-1 pl-9 text-sm shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
              autofocus
            />
          </div>
          <button
            class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer"
            @click="handleBarcodeUploadSearch"
          >
            Найти
          </button>
        </div>

        <div v-if="uploadTargetItem" class="rounded-lg border border-primary/30 bg-primary/5 p-4 space-y-3">
          <div class="flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-primary"><path d="m7.5 4.27 9 18.86"/><path d="M21 15V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h4l3 4 3-4h5Z"/></svg>
            <span class="font-medium text-sm">{{ uploadTargetItem.upd }}</span>
            <span class="text-muted-foreground text-sm">— {{ uploadTargetItem.name }}</span>
          </div>
          <div class="text-xs text-muted-foreground space-y-1">
            <div>Артикул: {{ uploadTargetItem.article }} | Бренд: {{ uploadTargetItem.brand }}</div>
            <div>Штрих-код: {{ uploadTargetItem.barcode }} | Кол-во: {{ uploadTargetItem.qty }} шт.</div>
          </div>
          <div v-if="uploadTargetItem.uploadedFileUrl" class="flex items-center gap-2 text-sm text-success">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Файл уже загружен: {{ uploadTargetItem.uploadedFileName }}
          </div>
          <label class="cursor-pointer block">
            <input
              type="file"
              class="hidden"
              accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
              @change="onBarcodeUploadFile($event)"
            />
            <span class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium h-8 px-3 border border-transparent bg-primary text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer w-full text-center">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 mr-1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
              {{ uploadTargetItem.uploadedFileUrl ? 'Заменить файл' : 'Загрузить файл УПД' }}
            </span>
          </label>
        </div>
      </div>
    </Dialog>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import Dialog from 'primevue/dialog';

// Mock data
const mockStock = [
  {
    id: 1, upd: 'УПД-00142', name: 'Футболка базовая белая', article: 'FB-001', qty: 120,
    brand: 'BasicWear', date: '02.04.2026', barcode: '4607012345671',
    items: [
      { article: 'FB-001-S', name: 'Футболка белая S', qty: 40, barcode: '4607012345671-01', price: 850 },
      { article: 'FB-001-M', name: 'Футболка белая M', qty: 50, barcode: '4607012345671-02', price: 850 },
      { article: 'FB-001-L', name: 'Футболка белая L', qty: 30, barcode: '4607012345671-03', price: 850 },
    ],
  },
  {
    id: 2, upd: 'УПД-00143', name: 'Джинсы slim fit', article: 'JS-045', qty: 80,
    brand: 'DenimPro', date: '01.04.2026', barcode: '4607012345672',
    items: [
      { article: 'JS-045-30', name: 'Джинсы slim 30', qty: 30, barcode: '4607012345672-01', price: 3200 },
      { article: 'JS-045-32', name: 'Джинсы slim 32', qty: 30, barcode: '4607012345672-02', price: 3200 },
      { article: 'JS-045-34', name: 'Джинсы slim 34', qty: 20, barcode: '4607012345672-03', price: 3200 },
    ],
  },
  {
    id: 3, upd: 'УПД-00144', name: 'Кроссовки спортивные', article: 'KS-112', qty: 45,
    brand: 'RunStyle', date: '31.03.2026', barcode: '4607012345673',
    items: [
      { article: 'KS-112-41', name: 'Кроссовки 41', qty: 15, barcode: '4607012345673-01', price: 5600 },
      { article: 'KS-112-42', name: 'Кроссовки 42', qty: 15, barcode: '4607012345673-02', price: 5600 },
      { article: 'KS-112-43', name: 'Кроссовки 43', qty: 15, barcode: '4607012345673-03', price: 5600 },
    ],
  },
  {
    id: 4, upd: 'УПД-00145', name: 'Худи оверсайз', article: 'HO-023', qty: 200,
    brand: 'BasicWear', date: '30.03.2026', barcode: '4607012345674',
    items: [
      { article: 'HO-023-S', name: 'Худи оверсайз S', qty: 60, barcode: '4607012345674-01', price: 2400 },
      { article: 'HO-023-M', name: 'Худи оверсайз M', qty: 80, barcode: '4607012345674-02', price: 2400 },
      { article: 'HO-023-L', name: 'Худи оверсайз L', qty: 60, barcode: '4607012345674-03', price: 2400 },
    ],
  },
  {
    id: 5, upd: 'УПД-00146', name: 'Рюкзак городской', article: 'RG-008', qty: 60,
    brand: 'UrbanBag', date: '29.03.2026', barcode: '4607012345675',
    items: [
      { article: 'RG-008-BK', name: 'Рюкзак чёрный', qty: 30, barcode: '4607012345675-01', price: 4100 },
      { article: 'RG-008-GR', name: 'Рюкзак серый', qty: 30, barcode: '4607012345675-02', price: 4100 },
    ],
  },
  {
    id: 6, upd: 'УПД-00147', name: 'Шапка вязаная', article: 'SV-019', qty: 150,
    brand: 'WarmHead', date: '28.03.2026', barcode: '4607012345676',
    items: [
      { article: 'SV-019-BK', name: 'Шапка чёрная', qty: 75, barcode: '4607012345676-01', price: 1200 },
      { article: 'SV-019-WH', name: 'Шапка белая', qty: 75, barcode: '4607012345676-02', price: 1200 },
    ],
  },
];

// State
const search = ref('');
const brandFilter = ref('all');
const inventoryMode = ref(false);
const inventoryFinished = ref(false);
const scannedIds = ref([]);
const scanInput = ref('');
const updDialog = ref(null);
const stockItems = ref(mockStock);
const uploadByBarcodeMode = ref(false);
const uploadBarcode = ref('');
const uploadTargetItem = ref(null);

// Computed
const brands = computed(() => [...new Set(stockItems.value.map((i) => i.brand))]);

const filtered = computed(() =>
  stockItems.value.filter((item) => {
    const matchSearch =
      item.name.toLowerCase().includes(search.value.toLowerCase()) ||
      item.upd.toLowerCase().includes(search.value.toLowerCase()) ||
      item.article.toLowerCase().includes(search.value.toLowerCase()) ||
      item.barcode.includes(search.value);
    const matchBrand = brandFilter.value === 'all' || item.brand === brandFilter.value;
    return matchSearch && matchBrand;
  })
);

const showUpdDialog = computed({
  get: () => updDialog.value !== null,
  set: (val) => {
    if (!val) updDialog.value = null;
  },
});

const notScannedCount = computed(() =>
  inventoryMode.value ? stockItems.value.length - scannedIds.value.length : 0
);

// Methods
function getItemStatus(item) {
  if (!inventoryMode.value) return { label: 'На складе', type: 'success' };
  if (scannedIds.value.includes(item.id)) return { label: 'На складе', type: 'success' };
  if (inventoryFinished.value) return { label: 'Нет на складе', type: 'error' };
  return { label: 'Не проверен', type: 'default' };
}

function handleScan(id) {
  if (!scannedIds.value.includes(id)) {
    scannedIds.value.push(id);
  }
}

function handleBarcodeScan() {
  if (!scanInput.value.trim()) return;
  const found = stockItems.value.find(
    (item) =>
      item.barcode === scanInput.value.trim() ||
      item.upd.toLowerCase() === scanInput.value.trim().toLowerCase()
  );
  if (found) {
    handleScan(found.id);
    scanInput.value = '';
  }
}

function startInventory() {
  inventoryMode.value = true;
  inventoryFinished.value = false;
  scannedIds.value = [];
}

function finishInventory() {
  inventoryFinished.value = true;
}

function resetInventory() {
  inventoryMode.value = false;
  inventoryFinished.value = false;
  scannedIds.value = [];
}

function formatPrice(price) {
  return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', minimumFractionDigits: 0 }).format(price);
}

function downloadUPD(item) {
  const lines = [
    'УНИВЕРСАЛЬНЫЙ ПЕРЕДАТОЧНЫЙ ДОКУМЕНТ',
    '═══════════════════════════════════',
    `Номер: ${item.upd}`,
    `Дата: ${item.date}`,
    `Бренд: ${item.brand}`,
    `Штрих-код коробки: ${item.barcode}`,
    '',
    'СОДЕРЖИМОЕ КОРОБКИ:',
    '───────────────────────────────────',
    `${'Артикул'.padEnd(16)} ${'Наименование'.padEnd(28)} ${'Кол-во'.padStart(8)}`,
    '───────────────────────────────────',
    ...item.items.map(
      (i) => `${i.article.padEnd(16)} ${i.name.padEnd(28)} ${String(i.qty).padStart(8)}`
    ),
    '───────────────────────────────────',
    `${''.padEnd(16)} ${'ИТОГО:'.padEnd(28)} ${String(item.qty).padStart(8)}`,
  ];
  const blob = new Blob([lines.join('\n')], { type: 'text/plain;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `${item.upd}.txt`;
  a.click();
  URL.revokeObjectURL(url);
}

function handleUploadUPD(item, file) {
  const url = URL.createObjectURL(file);
  const idx = stockItems.value.findIndex((i) => i.id === item.id);
  if (idx !== -1) {
    stockItems.value[idx] = { ...stockItems.value[idx], uploadedFileUrl: url, uploadedFileName: file.name };
  }
  // Update dialog item too
  if (updDialog.value?.id === item.id) {
    updDialog.value = { ...updDialog.value, uploadedFileUrl: url, uploadedFileName: file.name };
  }
  console.log(`[toast] Файл "${file.name}" загружен к ${item.upd}`);
}

function onUpdFileUpload(event, item) {
  const file = event.target.files?.[0];
  if (file) {
    handleUploadUPD(item, file);
    event.target.value = '';
  }
}

function handleBarcodeUploadSearch() {
  if (!uploadBarcode.value.trim()) return;
  const found = stockItems.value.find(
    (item) =>
      item.barcode === uploadBarcode.value.trim() ||
      item.upd.toLowerCase() === uploadBarcode.value.trim().toLowerCase() ||
      item.items.some((i) => i.barcode === uploadBarcode.value.trim())
  );
  if (found) {
    uploadTargetItem.value = found;
    console.log(`[toast] Найден: ${found.upd} — ${found.name}`);
  } else {
    uploadTargetItem.value = null;
    console.log('[toast] Товар с таким штрих-кодом не найден');
  }
}

function onBarcodeUploadFile(event) {
  const file = event.target.files?.[0];
  if (file && uploadTargetItem.value) {
    handleUploadUPD(uploadTargetItem.value, file);
    uploadBarcode.value = '';
    uploadTargetItem.value = null;
    uploadByBarcodeMode.value = false;
    event.target.value = '';
  }
}

function onUploadByBarcodeHide() {
  uploadBarcode.value = '';
  uploadTargetItem.value = null;
}
</script>

<template>
  <div class="flex flex-col h-full">
    <PageHeader
      title="Управление ролями"
      description="Назначение ролей, привязка сотрудников и сканеров"
    >
      <template #actions>
        <button
          v-if="canManage"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-md bg-primary text-primary-foreground hover:bg-primary/90 transition-colors"
          @click="openAdd"
        >
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="9" x2="9" y1="11" y2="17"/><line x1="6" x2="12" y1="14" y2="14"/></svg>
          Добавить пользователя
        </button>
        <span
          v-else
          class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs border border-border rounded-full"
        >
          <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3 h-3"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          Только просмотр
        </span>
      </template>
    </PageHeader>

    <div class="p-6 space-y-4 flex-1 overflow-auto">
      <!-- Filters -->
      <div class="flex items-center gap-3 flex-wrap">
        <div class="relative max-w-xs flex-1 min-w-[200px]">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"
          >
            <circle cx="11" cy="11" r="8"/>
            <path d="m21 21-4.3-4.3"/>
          </svg>
          <input
            v-model="search"
            type="text"
            placeholder="Поиск по ФИО или email..."
            class="w-full h-9 pl-9 pr-3 text-sm border border-border rounded-md bg-background focus:outline-none focus:ring-2 focus:ring-primary/50"
          />
        </div>

        <div class="relative">
          <select
            v-model="roleFilter"
            class="h-9 px-3 pr-8 text-sm border border-border rounded-md bg-background appearance-none focus:outline-none focus:ring-2 focus:ring-primary/50"
            style="min-width: 220px;"
          >
            <option value="all">Все роли</option>
            <option v-for="[key, label] in roleLabelsEntries" :key="key" :value="key">
              {{ label }}
            </option>
          </select>
          <svg
            xmlns="http://www.w3.org/2000/svg"
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"
          >
            <path d="m6 9 6 6 6-6"/>
          </svg>
        </div>
      </div>

      <!-- Summary -->
      <div class="flex items-center gap-3 flex-wrap">
        <span
          v-for="[key, label] in roleLabelsEntries"
          :key="key"
          class="inline-flex items-center gap-1 px-2.5 py-1 text-xs border border-border rounded-full"
        >
          {{ label }}: {{ countByRole[key] }}
        </span>
      </div>

      <!-- Table -->
      <div class="rounded-lg border border-border bg-card overflow-hidden">
        <table class="w-full">
          <thead>
            <tr class="bg-muted/50">
              <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground">ФИО</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground">Email</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground">Роль</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground">Менеджер</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground">Сканер</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground">Доступы</th>
              <th v-if="canManage" class="px-4 py-3 text-left text-xs font-medium text-muted-foreground w-24"></th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="u in filtered"
              :key="u.id"
              :class="isCurrentUser(u.id) ? 'bg-primary/5' : ''"
              class="border-t border-border hover:bg-muted/30 transition-colors"
            >
              <td class="px-4 py-3">
                <div class="flex items-center gap-2">
                  <span class="text-sm font-medium">{{ u.name }}</span>
                  <span
                    v-if="isCurrentUser(u.id)"
                    class="inline-flex items-center px-1.5 py-0 text-[10px] rounded-full bg-secondary text-secondary-foreground"
                  >
                    Вы
                  </span>
                </div>
              </td>
              <td class="px-4 py-3 text-sm text-muted-foreground">{{ u.email }}</td>
              <td class="px-4 py-3">
                <StatusBadge :status="roleStatus[u.role]" :label="roleLabels[u.role]" />
              </td>
              <td class="px-4 py-3 text-sm text-muted-foreground">{{ getManagerName(u.managerId) }}</td>
              <td class="px-4 py-3 text-sm font-mono">{{ u.scanner }}</td>
              <td class="px-4 py-3">
                <div class="flex flex-wrap gap-1">
                  <span
                    v-for="p in getAccessPaths(u)"
                    :key="p"
                    class="inline-flex items-center px-1.5 py-0 text-[10px] border border-border rounded-full"
                  >
                    {{ p }}
                  </span>
                </div>
              </td>
              <td v-if="canManage" class="px-4 py-3">
                <div class="flex items-center gap-1">
                  <button
                    class="inline-flex items-center justify-center w-8 h-8 rounded-md hover:bg-muted transition-colors"
                    title="Редактировать"
                    @click="openEdit(u)"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                  </button>
                  <button
                    v-if="!isCurrentUser(u.id)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-md hover:bg-muted transition-colors text-destructive hover:text-destructive"
                    title="Удалить"
                    @click="deleteConfirm = u"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="filtered.length === 0">
              <td :colspan="canManage ? 7 : 6" class="px-4 py-8 text-center text-muted-foreground">
                Ничего не найдено
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Add/Edit Dialog -->
    <Dialog
      v-model:visible="dialogOpen"
      :header="editingUser ? 'Редактировать пользователя' : 'Новый пользователь'"
      :modal="true"
      :style="{ width: '480px' }"
    >
      <div class="space-y-4">
        <div class="space-y-2">
          <label class="text-sm font-medium">ФИО</label>
          <input
            v-model="form.name"
            type="text"
            placeholder="Фамилия Имя"
            class="w-full h-9 px-3 text-sm border border-border rounded-md bg-background focus:outline-none focus:ring-2 focus:ring-primary/50"
          />
        </div>
        <div class="space-y-2">
          <label class="text-sm font-medium">Email</label>
          <input
            v-model="form.email"
            type="email"
            placeholder="email@example.com"
            class="w-full h-9 px-3 text-sm border border-border rounded-md bg-background focus:outline-none focus:ring-2 focus:ring-primary/50"
          />
        </div>
        <div class="space-y-2">
          <label class="text-sm font-medium">Роль</label>
          <div class="relative">
            <select
              v-model="form.role"
              class="w-full h-9 px-3 pr-8 text-sm border border-border rounded-md bg-background appearance-none focus:outline-none focus:ring-2 focus:ring-primary/50"
            >
              <option v-for="[key, label] in roleLabelsEntries" :key="key" :value="key">
                {{ label }}
              </option>
            </select>
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"
            >
              <path d="m6 9 6 6 6-6"/>
            </svg>
          </div>
        </div>
        <div v-if="form.role !== 'warehouse_head'" class="space-y-2">
          <label class="text-sm font-medium">Менеджер</label>
          <div class="relative">
            <select
              v-model="formManagerId"
              class="w-full h-9 px-3 pr-8 text-sm border border-border rounded-md bg-background appearance-none focus:outline-none focus:ring-2 focus:ring-primary/50"
            >
              <option value="none">Не назначен</option>
              <option
                v-for="m in availableManagers"
                :key="m.id"
                :value="String(m.id)"
              >
                {{ m.name }} ({{ roleLabels[m.role] }})
              </option>
            </select>
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground pointer-events-none"
            >
              <path d="m6 9 6 6 6-6"/>
            </svg>
          </div>
        </div>
        <div v-if="form.role === 'employee'" class="space-y-2">
          <label class="text-sm font-medium">Сканер</label>
          <input
            v-model="form.scanner"
            type="text"
            placeholder="ID сканера (напр. SCN-004)"
            class="w-full h-9 px-3 text-sm border border-border rounded-md bg-background focus:outline-none focus:ring-2 focus:ring-primary/50"
          />
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-2">
          <button
            class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md border border-border bg-background hover:bg-muted transition-colors"
            @click="dialogOpen = false"
          >
            Отмена
          </button>
          <button
            class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md bg-primary text-primary-foreground hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            :disabled="!form.name.trim() || !form.email.trim()"
            @click="handleSave"
          >
            {{ editingUser ? 'Сохранить' : 'Добавить' }}
          </button>
        </div>
      </template>
    </Dialog>

    <!-- Delete Confirmation Dialog -->
    <Dialog
      v-model:visible="showDeleteDialog"
      header="Удалить пользователя?"
      :modal="true"
      :style="{ width: '480px' }"
    >
      <div class="text-sm text-muted-foreground">
        Вы уверены, что хотите удалить {{ deleteConfirm?.name }}? Это действие нельзя отменить.
      </div>
      <template #footer>
        <div class="flex justify-end gap-2">
          <button
            class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md border border-border bg-background hover:bg-muted transition-colors"
            @click="showDeleteDialog = false"
          >
            Отмена
          </button>
          <button
            class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-md bg-destructive text-destructive-foreground hover:bg-destructive/90 transition-colors"
            @click="handleDelete"
          >
            Удалить
          </button>
        </div>
      </template>
    </Dialog>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import PageHeader from './PageHeader.vue';
import StatusBadge from './StatusBadge.vue';
import Dialog from 'primevue/dialog';

const roleLabels = {
  warehouse_head: 'Руководитель склада',
  receiving_manager: 'Менеджер по приёмке',
  shipping_manager: 'Менеджер по отгрузке',
  employee: 'Сотрудник',
};

const roleLabelsEntries = Object.entries(roleLabels);

const roleStatus = {
  warehouse_head: 'primary',
  receiving_manager: 'success',
  shipping_manager: 'warning',
  employee: 'default',
};

const initialUsers = [
  { id: 1, name: 'Иванов Алексей', email: 'ivanov@orbita.ru', role: 'warehouse_head', managerId: null, scanner: '—' },
  { id: 2, name: 'Петрова Мария', email: 'petrova@orbita.ru', role: 'receiving_manager', managerId: 1, scanner: '—' },
  { id: 3, name: 'Козлов Дмитрий', email: 'kozlov@orbita.ru', role: 'shipping_manager', managerId: 1, scanner: '—' },
  { id: 4, name: 'Сидоров Виктор', email: 'sidorov@orbita.ru', role: 'employee', managerId: 2, scanner: 'SCN-001' },
  { id: 5, name: 'Николаева Анна', email: 'nikolaeva@orbita.ru', role: 'employee', managerId: 2, scanner: 'SCN-002' },
  { id: 6, name: 'Кузнецов Павел', email: 'kuznecov@orbita.ru', role: 'employee', managerId: 3, scanner: 'SCN-003' },
];

const currentUserId = ref(1);
const users = ref([...initialUsers]);

const search = ref('');
const roleFilter = ref('all');
const dialogOpen = ref(false);
const editingUser = ref(null);
const deleteConfirm = ref(null);
const form = ref({ name: '', email: '', role: 'employee', managerId: null, scanner: '' });
const formManagerId = ref('none');

const emptyForm = { name: '', email: '', role: 'employee', managerId: null, scanner: '' };

const currentUser = computed(() => users.value.find((u) => u.id === currentUserId.value) || users.value[0]);

const canManage = computed(() => currentUser.value.role === 'warehouse_head');

const managers = computed(() =>
  users.value.filter(
    (u) => u.role === 'warehouse_head' || u.role === 'receiving_manager' || u.role === 'shipping_manager'
  )
);

const availableManagers = computed(() =>
  managers.value.filter((m) => m.id !== editingUser.value?.id)
);

const countByRole = computed(() => {
  const counts = {};
  for (const key of Object.keys(roleLabels)) {
    counts[key] = users.value.filter((u) => u.role === key).length;
  }
  return counts;
});

const filtered = computed(() => {
  const s = search.value.toLowerCase();
  return users.value.filter((u) => {
    const matchSearch = u.name.toLowerCase().includes(s) || u.email.toLowerCase().includes(s);
    const matchRole = roleFilter.value === 'all' || u.role === roleFilter.value;
    return matchSearch && matchRole;
  });
});

function isCurrentUser(id) {
  return id === currentUser.value.id;
}

function getManagerName(managerId) {
  if (!managerId) return '—';
  const m = users.value.find((u) => u.id === managerId);
  return m ? m.name : '—';
}

function getAccessPaths(user) {
  if (user.role === 'warehouse_head') {
    return ['Все разделы'];
  } else if (user.role === 'employee' && user.managerId) {
    const mgr = users.value.find((m) => m.id === user.managerId);
    if (mgr?.role === 'receiving_manager') return ['Приёмка', 'Возврат'];
    else if (mgr?.role === 'shipping_manager') return ['Сток', 'Отгрузка'];
  } else if (user.role === 'receiving_manager') {
    return ['Приёмка', 'Возврат'];
  } else if (user.role === 'shipping_manager') {
    return ['Сток', 'Отгрузка'];
  }
  return [];
}

function openAdd() {
  editingUser.value = null;
  form.value = { ...emptyForm };
  formManagerId.value = 'none';
  dialogOpen.value = true;
}

function openEdit(user) {
  editingUser.value = user;
  form.value = {
    name: user.name,
    email: user.email,
    role: user.role,
    managerId: user.managerId,
    scanner: user.scanner === '—' ? '' : user.scanner,
  };
  formManagerId.value = user.managerId ? String(user.managerId) : 'none';
  dialogOpen.value = true;
}

function handleSave() {
  if (!form.value.name.trim() || !form.value.email.trim()) return;

  const data = {
    name: form.value.name.trim(),
    email: form.value.email.trim(),
    role: form.value.role,
    managerId: form.value.role === 'warehouse_head' ? null : (formManagerId.value === 'none' ? null : Number(formManagerId.value)),
    scanner: form.value.scanner.trim() || '—',
  };

  if (editingUser.value) {
    const idx = users.value.findIndex((u) => u.id === editingUser.value.id);
    if (idx !== -1) {
      users.value[idx] = { ...users.value[idx], ...data };
    }
  } else {
    users.value.push({ ...data, id: Date.now() });
  }

  dialogOpen.value = false;
}

function handleDelete() {
  if (deleteConfirm.value && deleteConfirm.value.id !== currentUser.value.id) {
    users.value = users.value.filter((u) => u.id !== deleteConfirm.value.id);
    deleteConfirm.value = null;
  }
}

const showDeleteDialog = computed({
  get: () => !!deleteConfirm.value,
  set: (val) => {
    if (!val) deleteConfirm.value = null;
  },
});

// Sync form.managerId with formManagerId select
watch(
  () => form.value.managerId,
  (val) => {
    formManagerId.value = val ? String(val) : 'none';
  }
);

watch(
  () => formManagerId.value,
  (val) => {
    form.value.managerId = val === 'none' ? null : Number(val);
  }
);
</script>

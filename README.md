# 📦 Модуль «Склад Орбита» (orbita.warehouse)

Модуль управления складом для 1С-Битрикс. Приёмка, инвентаризация, отгрузка и возврат товаров через SPA-интерфейс на Vue 3 с дизайном в стиле Lovable/shadcn-ui.

## 🎯 Возможности

| Страница | Функции |
|----------|---------|
| **📦 Сток / Инвентаризация** | Таблица остатков, фильтрация по бренду, режим инвентаризации со сканированием, просмотр УПД, загрузка файлов |
| **📋 Приёмка товара** | Список заказов, назначение сотрудников, прогресс сканирования, управление коробами, печать УПД, итоговые статусы (пересток/недостача/пересорт) |
| **🚚 Отгрузка товара** | Доступные УПД, формирование паллет по маркетплейсам, сканирование штрих-кодов, история отгрузок |
| **↩️ Возврат товара** | Таблица возвратов, одобрение/отклонение, детализация возвращённых позиций |
| **👥 Пользователи и роли** | CRUD пользователей, назначение ролей и менеджеров, привязка сканеров, управление правами доступа |

## 🎨 Дизайн

Интерфейс выполнен в стиле **Lovable + shadcn/ui**:

| Элемент | Стиль |
|---------|-------|
| **Sidebar** | Тёмный (220 20% 10%), сворачиваемый, с навигацией и инфо о пользователе |
| **Primary акцент** | Фиолетовый (312 85% 43%) |
| **Success** | Зелёный (142 76% 36%) |
| **Warning** | Янтарный (38 92% 50%) |
| **Destructive** | Красный (0 84% 60%) |
| **Шрифт** | Inter (Google Fonts) |
| **Компоненты** | Plain HTML + Tailwind в стиле shadcn/ui |
| **Адаптивность** | Desktop → Tablet → Mobile → Print (100×150mm этикетки) |

## ⚙️ Стек

| Слой | Технология |
|------|------------|
| **Backend** | PHP 8.2+, Bitrix D7 ORM, REST Controllers |
| **Frontend** | Vue 3 (Composition API, `<script setup>`), Vite 5, Tailwind CSS 3 |
| **UI** | PrimeVue (Dialog), Tailwind (shadcn стиль), Inline SVG иконки |
| **State** | Pinia (sessionStore, orderStore, scanStore) |
| **HTTP** | Axios с Bitrix `sessid` интерцептором |
| **БД** | MySQL 8.0+ (InnoDB, UTF8MB4) |
| **Права** | RBAC (Role-Based Access Control) |

## 📁 Архитектура

```
local/modules/orbita.warehouse/
├── lib/
│   ├── Config/
│   │   └── Rights.php                  # RBAC: роли, права, проверка доступа
│   ├── Api/
│   │   ├── BaseController.php          # Базовый контроллер (CSRF, Auth, HttpMethod)
│   │   ├── ScanController.php          # Сканирование: process, finishBox, removeItem
│   │   ├── OrderController.php         # Заказы: list, detail, assign, setStatus, createBox
│   │   ├── StockController.php         # Склад: list, inventoryStart/Finish, stats
│   │   └── PalletController.php        # Палеты: create, addBox, finish, detail, list
│   └── Entity/
│       ├── EmployeeEntity.php          # warehouse_employee (+class_alias *Table)
│       ├── OrderEntity.php             # warehouse_order
│       ├── BoxEntity.php               # warehouse_box
│       └── ScanItemEntity.php          # warehouse_scan_item
├── ui/                                 # Vue 3 SPA
│   ├── src/
│   │   ├── api/
│   │   │   └── client.js               # axios + Bitrix sessid interceptor
│   │   ├── stores/
│   │   │   ├── sessionStore.js         # Сессия, сотрудник, права
│   │   │   ├── orderStore.js           # Заказы, короба, API вызовы
│   │   │   └── scanStore.js            # Сканирование, буфер HID
│   │   ├── components/
│   │   │   ├── App.vue                 # Root: sidebar layout + routing
│   │   │   ├── AppSidebar.vue          # Тёмный sidebar с навигацией (Lovable style)
│   │   │   ├── PageHeader.vue          # Заголовок страницы + actions
│   │   │   ├── StatusBadge.vue         # Badge статусов (success/warning/error/...)
│   │   │   ├── InventoryView.vue       # 📦 Сток/Инвентаризация (StockPage)
│   │   │   ├── Receiving.vue           # 📋 Приёмка товара (ReceivingPage)
│   │   │   ├── Shipping.vue            # 🚚 Отгрузка товара (ShippingPage)
│   │   │   ├── Returns.vue             # ↩️ Возврат товара
│   │   │   └── UsersRoles.vue          # 👥 Пользователи и роли (RolesPage)
│   │   └── assets/
│   │       └── main.css                # CSS variables (shadcn theme) + Tailwind
│   ├── package.json
│   ├── vite.config.js
│   ├── tailwind.config.js              # Без префикса, shadcn-style colors
│   └── dist/                           # Готовая сборка (492 KB)
├── install/
│   ├── index.php                       # Класс установки (orbita_warehouse extends CModule)
│   ├── version.php                     # 1.0.0
│   └── db/mysql/install.sql            # CREATE TABLE 4 таблиц
├── include.php                         # Автозагрузка 16 классов
├── .settings.php                       # Namespace \Warehouse\Api
├── description.php                     # Описание для админки
├── install.php                         # Регистрация модуля
├── build.bat                           # Скрипт сборки (Windows)
└── README.md                           # Этот файл

local/components/warehouse/app/         # Bitrix компонент
├── .description.php
├── class.php                           # Поиск assets в dist/
└── template.php                        # <div id="warehouse-app"> + JS/CSS
```

## 🗃️ Таблицы БД

| Таблица | Столбцы | Описание |
|---------|---------|----------|
| `warehouse_employee` | id, user_id, manager_id, scanner_hash, role, is_active, created_at, updated_at | Привязка пользователей к ролям склада |
| `warehouse_order` | id, external_code, marketplace, brand, status, created_at, updated_at | Заказы на приёмку/отгрузку |
| `warehouse_box` | id, order_id, box_number, qr_code, items_count, status, created_at, updated_at | Короба внутри заказов |
| `warehouse_scan_item` | id, box_id, employee_id, barcode, is_returned, scanned_at | Отсканированные товары в коробах |

## 🔐 Роли и права

| Роль | Код | Сток | Приёмка | Отгрузка | Возврат | Пользователи |
|------|-----|------|---------|----------|---------|-------------|
| Руководитель склада | `head` | ✅ | ✅ | ✅ | ✅ | ✅ |
| Менеджер приёмки | `accept_mgr` | ❌ | ✅ | ❌ | ✅ | ❌ |
| Менеджер отгрузки | `ship_mgr` | ✅ | ❌ | ✅ | ❌ | ❌ |
| Кладовщик | `worker` | ❌ | ✅ | ✅ | ✅ | ❌ |

> Сотрудник (`employee`) наследует права своего менеджера через `manager_id`.

## 🚀 Установка

### 1. Через админку Bitrix

1. Убедитесь, что папка `local/modules/orbita.warehouse/` существует
2. **Настройки → Настройки продукта → Модули**
3. Найдите **orbita.warehouse** → нажмите **Установить**
4. Модуль создаст 4 таблицы в БД

### 2. Проверка установки

```php
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (\Bitrix\Main\Loader::includeModule('orbita.warehouse')) {
    echo "✅ Модуль установлен\n";
}
```

### 3. Создание сотрудника

```sql
INSERT INTO warehouse_employee (user_id, role, is_active)
VALUES (YOUR_USER_ID, 'head', 1);
```

## 🔨 Сборка фронтенда

```bash
cd www/local/modules/orbita.warehouse/ui

# Установка зависимостей
npm install

# Продакшн сборка
npm run build

# Или через скрипт
cd ..
build.bat
```

После сборки:
- `dist/assets/warehouse.[hash].js` — приложение (492 KB)
- `dist/assets/index.[hash].css` — стили (19 KB)

## 📱 Подключение на странице

Создайте `/warehouse/index.php`:

```php
<?php
require($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');
$APPLICATION->SetTitle('Склад Орбита');
?>

<div id="warehouse-app"></div>

<script>
if (typeof BX === 'undefined') {
    var BX = {
        bitrix_sessid: function() { return '<?=bitrix_sessid()?>'; }
    };
}
</script>

<?php
$distPath = $_SERVER['DOCUMENT_ROOT'] . '/local/modules/orbita.warehouse/ui/dist';
$jsFile = glob($distPath . '/assets/warehouse.*.js')[0] ?? '';
$cssFile = glob($distPath . '/assets/index.*.css')[0] ?? '';
?>

<?php if ($cssFile): ?>
<link rel="stylesheet" href="/local/modules/orbita.warehouse/ui/dist/assets/<?=basename($cssFile)?>">
<?php endif; ?>

<?php if ($jsFile): ?>
<script src="/local/modules/orbita.warehouse/ui/dist/assets/<?=basename($jsFile)?>" defer></script>
<?php endif; ?>

<?require($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_after.php');?>
```

## 🔌 REST API

Все endpoints: `/bitrix/services/main/ajax.php?action=orbita.warehouse:api:{controller}:{action}`

### ScanController

| Endpoint | Параметры | Описание |
|----------|-----------|----------|
| `scan:process` | `barcode`, `boxId`, `isReturn?` | Обработка сканирования штрих-кода |
| `scan:finishBox` | `boxId` | Закрытие короба |
| `scan:removeItem` | `scanId` | Удаление товара из короба |

### OrderController

| Endpoint | Параметры | Описание |
|----------|-----------|----------|
| `order:list` | `status?`, `marketplace?`, `limit?`, `offset?` | Список заказов |
| `order:detail` | `orderId` | Детали заказа с коробами |
| `order:assign` | `orderId` | Назначить заказ текущему сотруднику |
| `order:setStatus` | `orderId`, `status` | Сменить статус заказа |
| `order:createBox` | `orderId`, `boxNumber?`, `qrCode?` | Создать новый короб |

### StockController

| Endpoint | Параметры | Описание |
|----------|-----------|----------|
| `stock:list` | `status?`, `limit?`, `offset?` | Складские остатки |
| `stock:inventoryStart` | `orderId` | Начать инвентаризацию |
| `stock:inventoryFinish` | `orderId`, `status` | Завершить инвентаризацию |
| `stock:stats` | `orderId` | Статистика инвентаризации |

### PalletController

| Endpoint | Параметры | Описание |
|----------|-----------|----------|
| `pallet:create` | `palletCode`, `comment?` | Создать палету |
| `pallet:addBox` | `palletId`, `boxId` | Добавить короб в палету |
| `pallet:finish` | `palletId` | Завершить палету (отгрузка) |
| `pallet:detail` | `palletId` | Детали палеты |
| `pallet:list` | `status?`, `limit?`, `offset?` | Список палет |

### Пример запроса из Vue

```javascript
import axios from 'axios';

const response = await axios.post('/bitrix/services/main/ajax.php', null, {
    params: { action: 'orbita.warehouse:api:order:list' },
    headers: { 'X-Bitrix-Sessid': BX.bitrix_sessid() },
    data: { status: 'new' }
});

console.log(response.data);
// { status: 'ok', data: { orders: [...], total: 10 } }
```

## 🧪 Тестирование

### 1. Ручное тестирование

1. **Авторизуйтесь** под администратором
2. **Создайте сотрудника** (см. выше)
3. **Откройте** `/warehouse/index.php`
4. **Проверьте флоу:**
   - **Приёмка:** Назначить заказ → Открыть → Сканировать → Закрыть короб → Завершить
   - **Сток:** Начать инвентаризацию → Сканировать УПД → Завершить → Результат
   - **Отгрузка:** Начать отгрузку → Выбрать МП → Сканировать УПД → Завершить
   - **Пользователи:** Добавить → Редактировать → Удалить

### 2. Проверка CSRF

```bash
# Без sessid — должен быть 403
curl -X POST 'https://yoursite/bitrix/services/main/ajax.php' \
  -H 'Content-Type: application/json' \
  -d '{"action":"orbita.warehouse:api:order:list"}'
```

### 3. Логирование

Все действия логируются в Bitrix Event Log:
- **Тип:** `WAREHOUSE`
- **Модуль:** `orbita.warehouse`
- **Просмотр:** Настройки → Настройки продукта → Журнал событий

## 🐛 Устранение неполадок

| Проблема | Решение |
|----------|---------|
| Модуль не загружается | Проверьте `Loader::includeModule('orbita.warehouse')` |
| Таблицы не созданы | Запустите SQL вручную: `install/db/mysql/install.sql` |
| Ошибка CSRF | Убедитесь, что передаётся `X-Bitrix-Sessid: BX.bitrix_sessid()` |
| Frontend не монтируется | Проверьте `<div id="warehouse-app">` на странице |
| Ошибки в консоли | Откройте DevTools → Console → посмотрите ошибки |
| Неправильные цвета | Убедитесь, что CSS variables определены в `main.css` |

## 📝 Версии

| Версия | Дата | Изменения |
|--------|------|-----------|
| 1.0.0 | 2026-04-09 | Полный модуль: 5 страниц, REST API, RBAC, Lovable дизайн |

## 📄 Лицензия

© 2026 Orbita Warehouse Module. Все права защищены.

---

**Поддержка:** [Etiketki](https://etiketki.sladm.ru)

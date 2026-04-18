<?php
/**
 * Manual testing page for warehouse module
 * Run: http://yoursite.local/local/modules/orbita.warehouse/test_manual.php
 */

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

global $USER, $DB;

if (!$USER->IsAuthorized() || !$USER->IsAdmin()) {
    die('Access denied');
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warehouse Module - Manual Tests</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .test-group { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .test-group h2 { margin-top: 0; color: #333; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        .info { color: blue; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px 12px; text-align: left; border: 1px solid #ddd; }
        th { background: #f0f0f0; }
        code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
        .btn { display: inline-block; padding: 8px 16px; background: #0ea5e9; color: white; border: none; border-radius: 4px; text-decoration: none; margin: 5px; }
        .btn:hover { background: #0284c7; }
        .btn-danger { background: #ef4444; }
        .btn-success { background: #22c55e; }
    </style>
</head>
<body>
    <h1>🧪 Manual Testing: Warehouse Module</h1>

    <?php
    $success_count = 0;
    $error_count = 0;
    ?>

    <!-- Test 1: Module Loading -->
    <div class="test-group">
        <h2>1. Module Loading</h2>
        <table>
            <tr><th>Test</th><th>Result</th></tr>
            <?php
            if (\Bitrix\Main\Loader::includeModule('orbita.warehouse')) {
                echo "<tr><td>Module loads via Loader</td><td class='success'>✅ PASS</td></tr>";
                $success_count++;
            } else {
                echo "<tr><td>Module loads via Loader</td><td class='error'>❌ FAIL</td></tr>";
                $error_count++;
            }

            if (defined('WAREHOUSE_MODULE_ID')) {
                echo "<tr><td>WAREHOUSE_MODULE_ID defined</td><td class='success'>✅ PASS</td></tr>";
                $success_count++;
            } else {
                echo "<tr><td>WAREHOUSE_MODULE_ID defined</td><td class='error'>❌ FAIL</td></tr>";
                $error_count++;
            }
            ?>
        </table>
    </div>

    <!-- Test 2: Database Tables -->
    <div class="test-group">
        <h2>2. Database Tables</h2>
        <table>
            <tr><th>Table</th><th>Exists</th><th>Rows</th><th>Indexes</th></tr>
            <?php
            $tables = [
                'warehouse_employee' => ['user_id', 'role', 'is_active'],
                'warehouse_order' => ['status', 'external_code'],
                'warehouse_box' => ['order_id', 'status', 'qr_code'],
                'warehouse_scan_item' => ['box_id', 'employee_id', 'barcode'],
            ];

            foreach ($tables as $table => $columns) {
                $result = $DB->Query("SHOW TABLES LIKE '{$table}'");
                $exists = $result->Fetch();

                if ($exists) {
                    $countResult = $DB->Query("SELECT COUNT(*) as cnt FROM `{$table}`");
                    $countRow = $countResult->Fetch();
                    $rowCount = $countRow['cnt'];

                    // Check indexes
                    $indexResult = $DB->Query("SHOW INDEX FROM `{$table}`");
                    $indexes = [];
                    while ($idx = $indexResult->Fetch()) {
                        if ($idx['Key_name'] !== 'PRIMARY') {
                            $indexes[] = $idx['Key_name'];
                        }
                    }

                    echo "<tr>";
                    echo "<td>{$table}</td>";
                    echo "<td class='success'>✅</td>";
                    echo "<td>{$rowCount}</td>";
                    echo "<td>" . implode(', ', array_unique($indexes)) . "</td>";
                    echo "</tr>";
                    $success_count++;
                } else {
                    echo "<tr><td>{$table}</td><td class='error'>❌</td><td>N/A</td><td>N/A</td></tr>";
                    $error_count++;
                }
            }
            ?>
        </table>
    </div>

    <!-- Test 3: Entity Classes -->
    <div class="test-group">
        <h2>3. Entity Classes (D7 ORM)</h2>
        <table>
            <tr><th>Class</th><th>Loads</th><th>getList() Works</th></tr>
            <?php
            $entities = [
                'Warehouse\\Entity\\EmployeeEntity' => 'warehouse_employee',
                'Warehouse\\Entity\\OrderEntity' => 'warehouse_order',
                'Warehouse\\Entity\\BoxEntity' => 'warehouse_box',
                'Warehouse\\Entity\\ScanItemEntity' => 'warehouse_scan_item',
            ];

            foreach ($entities as $class => $table) {
                $loads = class_exists($class);
                $getListWorks = false;

                if ($loads) {
                    try {
                        $class::getList(['limit' => 1])->fetch();
                        $getListWorks = true;
                    } catch (\Exception $e) {
                        // Table suffix alias might not be registered
                    }
                }

                echo "<tr>";
                echo "<td>{$class}</td>";
                echo "<td class='" . ($loads ? 'success' : 'error') . "'>" . ($loads ? '✅' : '❌') . "</td>";
                echo "<td class='" . ($getListWorks ? 'success' : 'warning') . "'>" . ($getListWorks ? '✅' : '⚠️') . "</td>";
                echo "</tr>";

                if ($loads && $getListWorks) $success_count++;
                else $error_count++;
            }
            ?>
        </table>
    </div>

    <!-- Test 4: API Controllers -->
    <div class="test-group">
        <h2>4. API Controllers</h2>
        <table>
            <tr><th>Controller</th><th>Exists</th><th>Extends BaseController</th></tr>
            <?php
            $controllers = [
                'Warehouse\\Api\\BaseController',
                'Warehouse\\Api\\ScanController',
                'Warehouse\\Api\\OrderController',
                'Warehouse\\Api\\StockController',
                'Warehouse\\Api\\PalletController',
            ];

            foreach ($controllers as $controller) {
                $exists = class_exists($controller);
                $extendsBase = false;

                if ($exists && $controller !== 'Warehouse\\Api\\BaseController') {
                    $reflection = new ReflectionClass($controller);
                    $extendsBase = $reflection->getParentClass()->getName() === 'Warehouse\\Api\\BaseController';
                }

                echo "<tr>";
                echo "<td>{$controller}</td>";
                echo "<td class='" . ($exists ? 'success' : 'error') . "'>" . ($exists ? '✅' : '❌') . "</td>";
                echo "<td>" . ($extendsBase ? '✅' : '—') . "</td>";
                echo "</tr>";

                if ($exists) $success_count++;
                else $error_count++;
            }
            ?>
        </table>
    </div>

    <!-- Test 5: CSRF Protection -->
    <div class="test-group">
        <h2>5. CSRF Protection</h2>
        <p>Bitrix D7 Controllers have CSRF filter by default. Test by sending request without sessid:</p>
        <code>
            curl -X POST '/bitrix/services/main/ajax.php?action=orbita.warehouse:api:order:list'<br>
            → Should return 403 Forbidden
        </code>
        <p class='info'>ℹ️ Manual test required - see E2E checklist below</p>
    </div>

    <!-- Test 6: Permissions -->
    <div class="test-group">
        <h2>6. Permissions (RBAC)</h2>
        <?php
        $employee = \Warehouse\Config\Rights::getCurrentEmployee();
        if ($employee) {
            echo "<p class='success'>✅ Current employee found (Role: {$employee['ROLE']})</p>";
            echo "<table><tr><th>Permission</th><th>Access</th></tr>";

            $perms = ['accept', 'ship', 'inventory', 'return', 'manage', 'admin'];
            foreach ($perms as $perm) {
                $hasAccess = \Warehouse\Config\Rights::checkAccess($perm);
                echo "<tr><td>{$perm}</td><td class='" . ($hasAccess ? 'success' : 'error') . "'>" . ($hasAccess ? '✅' : '❌') . "</td></tr>";
            }
            echo "</table>";
        } else {
            echo "<p class='warning'>⚠️ No employee record for current user</p>";
            echo "<p>Create employee record:</p>";
            echo "<code>INSERT INTO warehouse_employee (user_id, role, is_active) VALUES ({$USER->GetID()}, 'head', 1);</code>";
        }
        ?>
    </div>

    <!-- Test 7: Frontend Assets -->
    <div class="test-group">
        <h2>7. Frontend Assets</h2>
        <?php
        $distPath = $_SERVER['DOCUMENT_ROOT'] . '/local/modules/orbita.warehouse/ui/dist';
        if (is_dir($distPath)) {
            echo "<p class='success'>✅ dist/ directory exists</p>";

            // Find JS
            $jsFiles = glob($distPath . '/assets/warehouse.*.js');
            if (!empty($jsFiles)) {
                echo "<p class='success'>✅ Warehouse JS found: " . basename($jsFiles[0]) . "</p>";
                $success_count++;
            } else {
                echo "<p class='error'>❌ Warehouse JS not found</p>";
                $error_count++;
            }

            // Find CSS
            $cssFiles = glob($distPath . '/assets/index.*.css');
            if (!empty($cssFiles)) {
                echo "<p class='success'>✅ Tailwind CSS found: " . basename($cssFiles[0]) . "</p>";
                $success_count++;
            } else {
                echo "<p class='error'>❌ Tailwind CSS not found</p>";
                $error_count++;
            }
        } else {
            echo "<p class='error'>❌ dist/ directory not found. Run: npm run build</p>";
        }
        ?>
    </div>

    <!-- Summary -->
    <div class="test-group">
        <h2>📊 Summary</h2>
        <p class='success'>✅ Passed: <?php echo $success_count; ?></p>
        <p class='error'>❌ Failed: <?php echo $error_count; ?></p>
        <p>Total Tests: <?php echo $success_count + $error_count; ?></p>
    </div>

    <!-- Links -->
    <div class="test-group">
        <h2>🔗 Links</h2>
        <a href="/local/modules/orbita.warehouse/README.md" class="btn">📖 README</a>
        <a href="/bitrix/admin/partner_modules.php" class="btn">⚙️ Modules Admin</a>
        <a href="/bitrix/admin/event_log.php" class="btn">📋 Event Log</a>
    </div>

    <hr>
    <h2>📝 E2E Manual Testing Checklist</h2>

    <div class="test-group">
        <h3>Preparation</h3>
        <label><input type="checkbox"> 1. User is authorized as admin</label><br>
        <label><input type="checkbox"> 2. Employee record exists in warehouse_employee</label><br>
        <label><input type="checkbox"> 3. Warehouse page is accessible</label><br>
    </div>

    <div class="test-group">
        <h3>Orders Flow</h3>
        <label><input type="checkbox"> 1. Orders list displays correctly</label><br>
        <label><input type="checkbox"> 2. Filters work (status, marketplace)</label><br>
        <label><input type="checkbox"> 3. "Assign" button changes order status to "accepting"</label><br>
        <label><input type="checkbox"> 4. Clicking "Open" opens BoxBuilder view</label><br>
    </div>

    <div class="test-group">
        <h3>Scanning Flow</h3>
        <label><input type="checkbox"> 1. Box can be created via "New Box" button</label><br>
        <label><input type="checkbox"> 2. Scanner input focuses automatically</label><br>
        <label><input type="checkbox"> 3. HID scanner works (fast keypresses buffer)</label><br>
        <label><input type="checkbox"> 4. Duplicate barcode shows error</label><br>
        <label><input type="checkbox"> 5. Box closes successfully via "Finish Box"</label><br>
        <label><input type="checkbox"> 6. Empty box cannot be closed</label><br>
    </div>

    <div class="test-group">
        <h3>Security</h3>
        <label><input type="checkbox"> 1. API without sessid returns 403</label><br>
        <label><input type="checkbox"> 2. Non-employee user cannot access warehouse</label><br>
        <label><input type="checkbox"> 3. worker role cannot manage orders</label><br>
    </div>

    <div class="test-group">
        <h3>Responsiveness</h3>
        <label><input type="checkbox"> 1. Works on desktop (1920px)</label><br>
        <label><input type="checkbox"> 2. Works on tablet (768px)</label><br>
        <label><input type="checkbox"> 3. Works on mobile (375px)</label><br>
    </div>
</body>
</html>

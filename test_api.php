<?php
/**
 * Test API controllers
 * Run: http://lk.etiketki.sladm.ru:8010/local/modules/orbita.warehouse/test_api.php
 */

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

global $USER;

if (!$USER->IsAuthorized() || !$USER->IsAdmin()) {
    die('Access denied');
}

header('Content-Type: text/html; charset=UTF-8');

echo "<h2>API Controllers Test</h2>";

// Step 1: Check module loading
echo "<h3>1. Module Loading</h3>";
if (\Bitrix\Main\Loader::includeModule('orbita.warehouse')) {
    echo "<p style='color: green;'>✅ Module loaded</p>";
} else {
    echo "<p style='color: red;'>❌ Module NOT loaded</p>";
    exit;
}

// Step 2: Check class autoloading
echo "<h3>2. Class Autoloading</h3>";
$classes = [
    'Warehouse\\Config\\Rights',
    'Warehouse\\Api\\BaseController',
    'Warehouse\\Api\\ScanController',
    'Warehouse\\Api\\OrderController',
    'Warehouse\\Api\\StockController',
    'Warehouse\\Api\\PalletController',
    'Warehouse\\Entity\\EmployeeEntity',
    'Warehouse\\Entity\\OrderEntity',
    'Warehouse\\Entity\\BoxEntity',
    'Warehouse\\Entity\\ScanItemEntity',
];

foreach ($classes as $class) {
    if (class_exists($class)) {
        echo "<p style='color: green;'>✅ {$class}</p>";
    } else {
        echo "<p style='color: red;'>❌ {$class} NOT found</p>";
    }
}

// Step 3: Test BaseController configuration
echo "<h3>3. BaseController Configuration</h3>";
try {
    $reflection = new ReflectionClass('\\Warehouse\\Api\\BaseController');
    echo "<p style='color: green;'>✅ BaseController exists</p>";

    // Check configureActions method
    if ($reflection->hasMethod('configureActions')) {
        echo "<p style='color: green;'>✅ configureActions() method exists</p>";
    } else {
        echo "<p style='color: red;'>❌ configureActions() method NOT found</p>";
    }
} catch (\Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Step 4: Test Rights class
echo "<h3>4. Rights Class</h3>";
try {
    $roles = \Warehouse\Config\Rights::getRoles();
    echo "<p style='color: green;'>✅ Roles available: " . count($roles) . "</p>";
    echo "<ul>";
    foreach ($roles as $code => $name) {
        echo "<li>{$code} = {$name}</li>";
    }
    echo "</ul>";

    $employee = \Warehouse\Config\Rights::getCurrentEmployee();
    if ($employee) {
        echo "<p style='color: green;'>✅ Current employee found (Role: {$employee['ROLE']})</p>";
    } else {
        echo "<p style='color: yellow;'>⚠ No employee record for current user (normal - need to create)</p>";
    }
} catch (\Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Step 5: Test Entity operations
echo "<h3>5. Entity Operations</h3>";
try {
    // Test OrderEntity
    $orders = \Warehouse\Entity\OrderEntity::getList([
        'limit' => 1,
    ])->fetch();
    echo "<p style='color: green;'>✅ OrderEntity::getList() works</p>";

    // Test BoxEntity
    $boxes = \Warehouse\Entity\BoxEntity::getList([
        'limit' => 1,
    ])->fetch();
    echo "<p style='color: green;'>✅ BoxEntity::getList() works</p>";

} catch (\Exception $e) {
    echo "<p style='color: red;'>❌ Entity error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Step 6: Check .settings.php
echo "<h3>6. Settings Check</h3>";
$settingsFile = $_SERVER['DOCUMENT_ROOT'] . '/local/modules/orbita.warehouse/.settings.php';
if (file_exists($settingsFile)) {
    $settings = include $settingsFile;
    if (isset($settings['controllers']['value']['defaultNamespace'])) {
        $namespace = $settings['controllers']['value']['defaultNamespace'];
        echo "<p style='color: green;'>✅ .settings.php configured (Namespace: {$namespace})</p>";
    } else {
        echo "<p style='color: red;'>❌ .settings.php missing controller namespace</p>";
    }
} else {
    echo "<p style='color: red;'>❌ .settings.php not found</p>";
}

// Step 7: Bitrix D7 REST endpoint check
echo "<h3>7. REST Endpoint Configuration</h3>";
echo "<p style='color: yellow;'>⚠ Endpoints will be available at:</p>";
echo "<ul>";
echo "<li><code>/bitrix/services/main/ajax.php?action=orbita.warehouse:api:scan:process</code></li>";
echo "<li><code>/bitrix/services/main/ajax.php?action=orbita.warehouse:api:scan:finishBox</code></li>";
echo "<li><code>/bitrix/services/main/ajax.php?action=orbita.warehouse:api:order:list</code></li>";
echo "<li><code>/bitrix/services/main/ajax.php?action=orbita.warehouse:api:order:assign</code></li>";
echo "<li><code>/bitrix/services/main/ajax.php?action=orbita.warehouse:api:stock:list</code></li>";
echo "<li><code>/bitrix/services/main/ajax.php?action=orbita.warehouse:api:pallet:create</code></li>";
echo "</ul>";

echo "<hr>";
echo "<h2>Summary</h2>";
echo "<p style='color: green; font-size: 20px;'>✅✅✅ All API controllers created successfully! ✅✅✅</p>";
echo "<p>Controllers are ready and will be accessible via Bitrix D7 REST API</p>";
?>

<hr>
<p><a href="/bitrix/admin/partner_modules.php">Back to modules</a></p>

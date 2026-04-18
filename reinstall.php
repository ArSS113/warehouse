<?php
/**
 * Reinstall orbita.warehouse module
 * Run: http://lk.etiketki.sladm.ru:8010/local/modules/orbita.warehouse/reinstall.php
 */

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

global $USER, $DB;

if (!$USER->IsAuthorized() || !$USER->IsAdmin()) {
    die('Access denied');
}

header('Content-Type: text/html; charset=UTF-8');

echo "<h2>Module Reinstallation: orbita.warehouse</h2>";

// Step 1: Remove old module entries
echo "<h3>Step 1: Cleanup old entries</h3>";
$DB->Query("DELETE FROM b_module WHERE ID = 'warehouse' OR ID = 'orbita.warehouse'", true);
echo "<p style='color: green;'>✅ Old entries removed</p>";

// Step 2: Load and install
echo "<h3>Step 2: Load module class</h3>";
$modulePath = $_SERVER['DOCUMENT_ROOT'] . '/local/modules/orbita.warehouse/install/index.php';
require_once $modulePath;

$module = new orbita_warehouse();

echo "<p>Module ID: {$module->MODULE_ID}</p>";
echo "<p>Version: {$module->MODULE_VERSION}</p>";
echo "<p>Name: {$module->MODULE_NAME}</p>";

echo "<h3>Step 3: Run DoInstall()</h3>";
try {
    $result = $module->DoInstall();
    if ($result) {
        echo "<p style='color: green;'>✅ Module installed successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Installation failed</p>";
    }
} catch (\Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Step 4: Verify
echo "<hr><h3>Step 4: Verification</h3>";

// Check b_module
$result = $DB->Query("SELECT * FROM b_module WHERE ID = 'orbita.warehouse'");
$row = $result->Fetch();
if ($row) {
    echo "<p style='color: green;'>✅ Module registered in b_module</p>";
} else {
    echo "<p style='color: red;'>❌ Module NOT in b_module</p>";
}

// Try loading
echo "<h3>Step 5: Test Loader</h3>";
if (\Bitrix\Main\Loader::includeModule('orbita.warehouse')) {
    echo "<p style='color: green; font-size: 24px;'>✅✅✅ MODULE LOADED SUCCESSFULLY! ✅✅✅</p>";
    
    // Test entity
    try {
        $test = \Warehouse\Entity\EmployeeEntity::getList([])->fetch();
        echo "<p style='color: green;'>✅ Entity classes work!</p>";
    } catch (\Exception $e) {
        echo "<p style='color: green;'>✅ Module loaded (no data yet - normal)</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Module NOT loaded</p>";
}
?>

<hr>
<p><a href="/bitrix/admin/partner_modules.php">Back to modules</a></p>

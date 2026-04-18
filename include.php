<?php

Bitrix\Main\Loader::registerAutoloadClasses(
    "orbita.warehouse",
    array(
        // Entity classes (Bitrix ORM requires Table suffix)
        'Warehouse\\Entity\\EmployeeEntity' => 'lib/Entity/EmployeeEntity.php',
        'Warehouse\\Entity\\EmployeeEntityTable' => 'lib/Entity/EmployeeEntity.php',
        'Warehouse\\Entity\\OrderEntity' => 'lib/Entity/OrderEntity.php',
        'Warehouse\\Entity\\OrderEntityTable' => 'lib/Entity/OrderEntity.php',
        'Warehouse\\Entity\\BoxEntity' => 'lib/Entity/BoxEntity.php',
        'Warehouse\\Entity\\BoxEntityTable' => 'lib/Entity/BoxEntity.php',
        'Warehouse\\Entity\\ScanItemEntity' => 'lib/Entity/ScanItemEntity.php',
        'Warehouse\\Entity\\ScanItemEntityTable' => 'lib/Entity/ScanItemEntity.php',
        
        // Service classes
        'Warehouse\\Service\\ScanService' => 'lib/Service/ScanService.php',
        'Warehouse\\Service\\OrderService' => 'lib/Service/OrderService.php',
        'Warehouse\\Service\\StockService' => 'lib/Service/StockService.php',
        
        // Rights class
        'Warehouse\\Config\\Rights' => 'lib/Config/Rights.php',
        
        // API Controller classes
        'Warehouse\\Api\\BaseController' => 'lib/Api/BaseController.php',
        'Warehouse\\Api\\ScanController' => 'lib/Api/ScanController.php',
        'Warehouse\\Api\\OrderController' => 'lib/Api/OrderController.php',
        'Warehouse\\Api\\StockController' => 'lib/Api/StockController.php',
        'Warehouse\\Api\\PalletController' => 'lib/Api/PalletController.php',
    )
);

// Module ID constant
if (!defined('WAREHOUSE_MODULE_ID')) {
    define('WAREHOUSE_MODULE_ID', 'orbita.warehouse');
}
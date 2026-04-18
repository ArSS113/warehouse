<?php
/**
 * Warehouse Module Installation Class
 *
 * Handles installation, update, and uninstallation of the warehouse module
 */

use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class orbita_warehouse extends CModule
{
    /** @var string */
    public $MODULE_ID = 'orbita.warehouse';

    /** @var string Module version */
    public $MODULE_VERSION = '1.0.0';

    /** @var string Module version date */
    public $MODULE_VERSION_DATE = '2026-04-08';

    /** @var string Module name */
    public $MODULE_NAME = 'Склад (Warehouse)';

    /** @var string Module description */
    public $MODULE_DESCRIPTION = 'Модуль управления складом - приемка, инвентаризация, отгрузка и возврат товаров';

    /** @var string Module partner */
    public $PARTNER_NAME = 'Etiketki';

    /** @var string Partner URI */
    public $PARTNER_URI = 'https://etiketki.sladm.ru';

    /** @var string Module group rights */
    public $GROUPS = [];

    /** @var array Module installation errors */
    public $strError = '';

    /**
     * Class constructor
     */
    public function __construct()
    {
        $arModuleVersion = [];
        include(__DIR__ . "/version.php");

        $this->MODULE_VERSION = $arModuleVersion["VERSION"];
        $this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];
        $this->MODULE_NAME = "Склад (Warehouse)";
        $this->MODULE_DESCRIPTION = "Модуль управления складом - приемка, инвентаризация, отгрузка и возврат товаров";
    }

    /**
     * Install module - called from admin panel
     */
    public function DoInstall()
    {
        global $APPLICATION;

        // Install database tables
        $this->InstallDB();        

        // Install module files
        $this->InstallFiles();

        // Install event handlers
        $this->InstallEvents();

        // Register module
        RegisterModule($this->MODULE_ID);
    }

    /**
     * Uninstall module
     */
    public function DoUninstall()
    {
        global $APPLICATION;

        // Uninstall module files
        $this->UnInstallFiles();

        // Uninstall database tables (commented out for safety - keep data)
        $this->UnInstallDB();

        // Unregister module
        UnRegisterModule($this->MODULE_ID);
    }

    /**
     * Install database tables using Bitrix schema
     */
    public function InstallDB()
    {
        global $APPLICATION, $DB;

        try {
            $connection = Application::getConnection();
            
            // Read SQL file
            $sqlFile = __DIR__ . '/db/mysql/install.sql';
            if (!file_exists($sqlFile)) {
                $this->strError = 'SQL file not found: ' . $sqlFile;
                return false;
            }

            $sql = file_get_contents($sqlFile);
            
            // Remove SQL comments properly
            // 1. Remove single-line comments (-- comment)
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            // 2. Remove multi-line comments (/* comment */)
            $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
            
            // Split by semicolons and execute each query
            $queries = array_filter(
                array_map('trim', explode(';', $sql)),
                function($q) {
                    return !empty($q) && strlen(trim($q)) > 10;
                }
            );
            
            foreach ($queries as $query) {
                $query = trim($query);
                
                // Skip empty lines and comments
                if (empty($query) || strpos($query, '--') === 0) {
                    continue;
                }
                
                try {
                    $connection->queryExecute($query);
                } catch (\Exception $e) {
                    // Table might already exist - this is ok for re-installation
                    $errorMsg = $e->getMessage();
                    if (strpos($errorMsg, 'already exists') === false && 
                        strpos($errorMsg, 'Duplicate') === false) {
                        $APPLICATION->ThrowException('DB Error: ' . $errorMsg);
                        return false;
                    }
                }
            }

            return true;
        } catch (\Exception $e) {
            $APPLICATION->ThrowException('Installation error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Uninstall database tables
     */
    public function UnInstallDB()
    {
        global $APPLICATION, $DB;

        try {
            $connection = Application::getConnection();

            // Drop tables in reverse order (respecting foreign keys)
            $tables = [
                'warehouse_scan_item',
                'warehouse_box',
                'warehouse_order',
                'warehouse_employee',
            ];

            foreach ($tables as $table) {
                $connection->queryExecute("DROP TABLE IF EXISTS `{$table}`");
            }

            return true;
        } catch (\Exception $e) {
            $APPLICATION->ThrowException('Uninstall error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Install module files
     */
    public function InstallFiles()
    {
        // Files are already in place in local/modules/warehouse/
        return true;
    }

    /**
     * Uninstall module files
     */
    public function UnInstallFiles()
    {
        // Don't remove source files - they're in local/
        return true;
    }

    /**
     * Install event handlers
     */
    public function InstallEvents()
    {
        // Add event handlers here if needed
        return true;
    }

    /**
     * Uninstall event handlers
     */
    public function UnInstallEvents()
    {
        // Remove event handlers here if needed
        return true;
    }
}

<?php

namespace Warehouse\Config;

use Bitrix\Main\Access;
use Bitrix\Main\Engine\CurrentUser;
use Warehouse\Entity\EmployeeEntity;

/**
 * Class Rights
 * 
 * Handles RBAC (Role-Based Access Control) for warehouse module
 * Maps warehouse roles to Bitrix access levels
 * 
 * @package Warehouse\Config
 */
class Rights
{
    /**
     * Role constants
     */
    public const ROLE_HEAD = 'head';
    public const ROLE_ACCEPT_MANAGER = 'accept_mgr';
    public const ROLE_SHIP_MANAGER = 'ship_mgr';
    public const ROLE_WORKER = 'worker';

    /**
     * Permission constants
     */
    public const PERM_ACCEPT = 'accept';           // Приемка товаров
    public const PERM_SHIP = 'ship';               // Отгрузка товаров
    public const PERM_INVENTORY = 'inventory';     // Инвентаризация
    public const PERM_RETURN = 'return';           // Возврат товаров
    public const PERM_MANAGE = 'manage';           // Управление заказами
    public const PERM_ADMIN = 'admin';             // Полный доступ

    /**
     * Role permissions matrix
     */
    private static $rolePermissions = [
        self::ROLE_HEAD => [
            self::PERM_ACCEPT,
            self::PERM_SHIP,
            self::PERM_INVENTORY,
            self::PERM_RETURN,
            self::PERM_MANAGE,
            self::PERM_ADMIN,
        ],
        self::ROLE_ACCEPT_MANAGER => [
            self::PERM_ACCEPT,
            self::PERM_INVENTORY,
        ],
        self::ROLE_SHIP_MANAGER => [
            self::PERM_SHIP,
            self::PERM_INVENTORY,
        ],
        self::ROLE_WORKER => [
            self::PERM_ACCEPT,
            self::PERM_SHIP,
            self::PERM_INVENTORY,
            self::PERM_RETURN,
        ],
    ];

    /**
     * Check if current user has access to permission
     *
     * @param string $permission Permission code
     * @return bool
     */
    public static function checkAccess(string $permission): bool
    {
        $employee = self::getCurrentEmployee();
        if (!$employee) {
            return false;
        }

        return self::hasPermission($employee['ROLE'], $permission);
    }

    /**
     * Check if role has specific permission
     *
     * @param string $role Role code
     * @param string $permission Permission code
     * @return bool
     */
    public static function hasPermission(string $role, string $permission): bool
    {
        if (!isset(self::$rolePermissions[$role])) {
            return false;
        }

        return in_array($permission, self::$rolePermissions[$role], true);
    }

    /**
     * Get current employee data
     *
     * @return array|false
     */
    public static function getCurrentEmployee()
    {
        global $USER, $DB;

        if (!$USER->IsAuthorized()) {
            return false;
        }

        // Direct query to avoid Bitrix ORM Table suffix issue
        $userId = (int)$USER->GetID();
        $result = $DB->Query(
            "SELECT * FROM warehouse_employee 
             WHERE USER_ID = {$userId} AND IS_ACTIVE = 1 
             LIMIT 1",
            false,
            "File: " . __FILE__ . "<br>Line: " . __LINE__
        );

        $employee = $result->Fetch();
        return $employee ?: false;
    }

    /**
     * Require permission or throw exception
     *
     * @param string $permission
     * @throws \Bitrix\Main\AccessDeniedException
     * @return void
     */
    public static function requireAccess(string $permission): void
    {
        if (!self::checkAccess($permission)) {
            throw new \Bitrix\Main\AccessDeniedException('Access denied');
        }
    }

    /**
     * Get all available permissions for role
     *
     * @param string $role
     * @return array
     */
    public static function getRolePermissions(string $role): array
    {
        return self::$rolePermissions[$role] ?? [];
    }

    /**
     * Get role list
     *
     * @return array
     */
    public static function getRoles(): array
    {
        return [
            self::ROLE_HEAD => 'Руководитель',
            self::ROLE_ACCEPT_MANAGER => 'Менеджер приемки',
            self::ROLE_SHIP_MANAGER => 'Менеджер отгрузки',
            self::ROLE_WORKER => 'Кладовщик',
        ];
    }
}

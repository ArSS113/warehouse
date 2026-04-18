<?php

namespace Warehouse\Entity;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\EnumField;
use Bitrix\Main\Entity\BooleanField;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\Entity\ExpressionField;
use Bitrix\Main\Type\DateTime;

/**
 * Class EmployeeEntity
 * 
 * D7 Entity for warehouse_employee table
 * 
 * @package Warehouse\Entity
 */
class EmployeeEntity extends DataManager
{
    /**
     * Returns DB table name
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'warehouse_employee';
    }

    /**
     * Returns entity map
     *
     * @return array
     */
    public static function getMap()
    {
        return [
            new IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
            ]),
            new IntegerField('USER_ID', [
                'required' => true,
            ]),
            new IntegerField('MANAGER_ID', [
                'required' => false,
            ]),
            new StringField('SCANNER_HASH', [
                'size' => 64,
            ]),
            new EnumField('ROLE', [
                'values' => ['head', 'accept_mgr', 'ship_mgr', 'worker'],
                'required' => true,
                'default' => 'worker',
            ]),
            new BooleanField('IS_ACTIVE', [
                'values' => [false, true],
                'default' => true,
            ]),
            new ExpressionField(
                'MANAGER',
                '\Warehouse\Entity\EmployeeEntity::getById(%s)',
                'MANAGER_ID'
            ),
        ];
    }
}

// Bitrix ORM compatibility alias
class_alias(EmployeeEntity::class, 'Warehouse\\Entity\\EmployeeEntityTable');

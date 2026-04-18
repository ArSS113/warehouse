<?php

namespace Warehouse\Entity;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\BooleanField;
use Bitrix\Main\Entity\ReferenceField;

/**
 * Class ScanItemEntity
 * 
 * D7 Entity for warehouse_scan_item table
 * 
 * @package Warehouse\Entity
 */
class ScanItemEntity extends DataManager
{
    /**
     * Returns DB table name
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'warehouse_scan_item';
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
            new IntegerField('BOX_ID', [
                'required' => true,
            ]),
            new IntegerField('EMPLOYEE_ID', [
                'required' => true,
            ]),
            new StringField('BARCODE', [
                'size' => 64,
            ]),
            new BooleanField('IS_RETURNED', [
                'values' => [false, true],
                'default' => false,
            ]),
            new ReferenceField(
                'BOX',
                BoxEntity::class,
                ['=this.BOX_ID' => 'ref.ID']
            ),
            new ReferenceField(
                'EMPLOYEE',
                EmployeeEntity::class,
                ['=this.EMPLOYEE_ID' => 'ref.ID']
            ),
        ];
    }
}

// Bitrix ORM compatibility alias
class_alias(ScanItemEntity::class, 'Warehouse\\Entity\\ScanItemEntityTable');

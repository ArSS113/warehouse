<?php

namespace Warehouse\Entity;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\EnumField;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\Entity\ExpressionField;

/**
 * Class OrderEntity
 * 
 * D7 Entity for warehouse_order table
 * 
 * @package Warehouse\Entity
 */
class OrderEntity extends DataManager
{
    /**
     * Returns DB table name
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'warehouse_order';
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
            new StringField('EXTERNAL_CODE', [
                'size' => 64,
            ]),
            new StringField('MARKETPLACE', [
                'size' => 32,
            ]),
            new StringField('BRAND', [
                'size' => 64,
            ]),
            new EnumField('STATUS', [
                'values' => ['new', 'accepting', 'completed', 'perstock', 'oversort', 'shortage', 'returned'],
                'required' => true,
                'default' => 'new',
            ]),
        ];
    }
}

// Bitrix ORM compatibility alias
class_alias(OrderEntity::class, 'Warehouse\\Entity\\OrderEntityTable');

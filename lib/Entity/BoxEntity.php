<?php

namespace Warehouse\Entity;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Entity\EnumField;
use Bitrix\Main\Entity\ReferenceField;

/**
 * Class BoxEntity
 * 
 * D7 Entity for warehouse_box table
 * 
 * @package Warehouse\Entity
 */
class BoxEntity extends DataManager
{
    /**
     * Returns DB table name
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'warehouse_box';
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
            new IntegerField('ORDER_ID', [
                'required' => true,
            ]),
            new StringField('BOX_NUMBER', [
                'size' => 32,
            ]),
            new StringField('QR_CODE', [
                'size' => 64,
            ]),
            new IntegerField('ITEMS_COUNT', [
                'default' => 0,
            ]),
            new EnumField('STATUS', [
                'values' => ['open', 'closed', 'shipped'],
                'required' => true,
                'default' => 'open',
            ]),
            new ReferenceField(
                'ORDER',
                OrderEntity::class,
                ['=this.ORDER_ID' => 'ref.ID']
            ),
        ];
    }
}

// Bitrix ORM compatibility alias
class_alias(BoxEntity::class, 'Warehouse\\Entity\\BoxEntityTable');

<?php

namespace Warehouse\Api;

use Bitrix\Main\Error;
use Warehouse\Entity\OrderEntity;
use Warehouse\Entity\BoxEntity;
use Warehouse\Entity\ScanItemEntity;
use Warehouse\Config\Rights;

/**
 * Class PalletController
 *
 * Handles pallet management operations
 * Create pallets, add boxes to pallets, finish pallets
 *
 * @package Warehouse\Api
 */
class PalletController extends BaseController
{
    /**
     * Create new pallet (represented as a special order)
     *
     * @param string $palletCode Pallet identifier
     * @param string|null $comment Optional comment
     * @return array
     */
    public function createAction(string $palletCode, ?string $comment = null): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_SHIP)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Check for duplicate pallet code
        $existing = OrderEntity::getList([
            'filter' => ['=EXTERNAL_CODE' => $palletCode],
            'limit' => 1,
        ])->fetch();

        if ($existing) {
            return $this->errorResponse('Pallet with this code already exists', 'DUPLICATE_CODE');
        }

        // Create pallet as order with special marketplace
        $orderData = [
            'EXTERNAL_CODE' => $palletCode,
            'MARKETPLACE' => 'PALLET',
            'STATUS' => 'new',
        ];

        if ($comment !== null) {
            $orderData['BRAND'] = $comment;
        }

        $result = OrderEntity::add($orderData);
        if (!$result->isSuccess()) {
            $this->errors[] = new Error(implode(', ', $result->getErrorMessages()), 'DB_ERROR');
            return $this->errorResponse('Failed to create pallet', 'DB_ERROR');
        }

        $this->logAction('CREATE_PALLET', [
            'item_id' => $result->getId(),
            'pallet_code' => $palletCode,
        ]);

        return $this->success([
            'pallet_id' => $result->getId(),
            'pallet_code' => $palletCode,
        ]);
    }

    /**
     * Add box to pallet
     *
     * @param int $palletId Pallet ID
     * @param int $boxId Box ID to add
     * @return array
     */
    public function addBoxAction(int $palletId, int $boxId): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_SHIP)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Find pallet
        $pallet = OrderEntity::getById($palletId);
        if (!$pallet) {
            return $this->errorResponse('Pallet not found', 'PALLET_NOT_FOUND');
        }

        // Verify it's a pallet
        if ($pallet['MARKETPLACE'] !== 'PALLET') {
            return $this->errorResponse('Order is not a pallet', 'NOT_PALLET');
        }

        // Find box
        $box = BoxEntity::getById($boxId);
        if (!$box) {
            return $this->errorResponse('Box not found', 'BOX_NOT_FOUND');
        }

        // Box must be closed
        if ($box['STATUS'] !== 'closed') {
            return $this->errorResponse('Box must be closed before adding to pallet', 'BOX_NOT_CLOSED');
        }

        // Move box to pallet (update order_id)
        BoxEntity::update($boxId, [
            'ORDER_ID' => $palletId,
        ]);

        $this->logAction('ADD_BOX_TO_PALLET', [
            'pallet_id' => $palletId,
            'box_id' => $boxId,
        ]);

        return $this->success([
            'pallet_id' => $palletId,
            'box_id' => $boxId,
        ]);
    }

    /**
     * Finish pallet and mark as shipped
     *
     * @param int $palletId Pallet ID
     * @return array
     */
    public function finishAction(int $palletId): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_SHIP)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Find pallet
        $pallet = OrderEntity::getById($palletId);
        if (!$pallet) {
            return $this->errorResponse('Pallet not found', 'PALLET_NOT_FOUND');
        }

        // Verify it's a pallet
        if ($pallet['MARKETPLACE'] !== 'PALLET') {
            return $this->errorResponse('Order is not a pallet', 'NOT_PALLET');
        }

        // Get boxes in pallet
        $boxes = BoxEntity::getList([
            'filter' => ['=ORDER_ID' => $palletId],
        ]);

        $boxIds = [];
        $boxCount = 0;
        $totalItems = 0;

        while ($box = $boxes->fetch()) {
            $boxIds[] = $box['ID'];
            $boxCount++;

            // Mark box as shipped
            BoxEntity::update($box['ID'], [
                'STATUS' => 'shipped',
            ]);

            $itemsCount = ScanItemEntity::getList([
                'filter' => [
                    '=BOX_ID' => $box['ID'],
                    '=IS_RETURNED' => 0,
                ],
                'count' => true,
            ])->getCount();

            $totalItems += $itemsCount;
        }

        if ($boxCount === 0) {
            return $this->errorResponse('Pallet has no boxes', 'PALLET_EMPTY');
        }

        // Mark pallet as completed
        OrderEntity::update($palletId, [
            'STATUS' => 'completed',
        ]);

        $this->logAction('FINISH_PALLET', [
            'pallet_id' => $palletId,
            'box_count' => $boxCount,
            'total_items' => $totalItems,
        ]);

        return $this->success([
            'pallet_id' => $palletId,
            'box_count' => $boxCount,
            'total_items' => $totalItems,
            'status' => 'completed',
        ]);
    }

    /**
     * Get pallet details
     *
     * @param int $palletId Pallet ID
     * @return array
     */
    public function detailAction(int $palletId): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        $pallet = OrderEntity::getById($palletId);
        if (!$pallet) {
            return $this->errorResponse('Pallet not found', 'PALLET_NOT_FOUND');
        }

        // Verify it's a pallet
        if ($pallet['MARKETPLACE'] !== 'PALLET') {
            return $this->errorResponse('Order is not a pallet', 'NOT_PALLET');
        }

        // Get boxes
        $boxes = [];
        $boxesList = BoxEntity::getList([
            'filter' => ['=ORDER_ID' => $palletId],
            'order' => ['ID' => 'ASC'],
        ]);

        while ($box = $boxesList->fetch()) {
            $itemsCount = ScanItemEntity::getList([
                'filter' => [
                    '=BOX_ID' => $box['ID'],
                    '=IS_RETURNED' => 0,
                ],
                'count' => true,
            ])->getCount();

            $box['ITEMS_COUNT'] = $itemsCount;
            $boxes[] = $box;
        }

        $pallet['BOXES'] = $boxes;

        return $this->success([
            'pallet' => $pallet,
        ]);
    }

    /**
     * List all pallets
     *
     * @param string|null $status Filter by status
     * @param int $limit Items per page
     * @param int $offset Page offset
     * @return array
     */
    public function listAction(?string $status = null, int $limit = 50, int $offset = 0): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        $filter = ['=MARKETPLACE' => 'PALLET'];
        if ($status !== null) {
            $filter['=STATUS'] = $status;
        }

        $pallets = [];
        $palletList = OrderEntity::getList([
            'filter' => $filter,
            'order' => ['CREATED_AT' => 'DESC'],
            'limit' => $limit,
            'offset' => $offset,
        ]);

        while ($pallet = $palletList->fetch()) {
            $boxesCount = BoxEntity::getList([
                'filter' => ['=ORDER_ID' => $pallet['ID']],
                'count' => true,
            ])->getCount();

            $pallet['BOXES_COUNT'] = $boxesCount;
            $pallets[] = $pallet;
        }

        return $this->success([
            'pallets' => $pallets,
            'total' => count($pallets),
        ]);
    }
}

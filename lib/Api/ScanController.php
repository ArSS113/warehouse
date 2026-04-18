<?php

namespace Warehouse\Api;

use Bitrix\Main\Error;
use Bitrix\Main\Result;
use Warehouse\Entity\BoxEntity;
use Warehouse\Entity\ScanItemEntity;
use Warehouse\Entity\OrderEntity;
use Warehouse\Config\Rights;

/**
 * Class ScanController
 *
 * Handles barcode scanning operations
 * Process scanned items, manage box contents
 *
 * @package Warehouse\Api
 */
class ScanController extends BaseController
{
    /**
     * Process scanned barcode
     *
     * @param string $barcode Scanned barcode
     * @param int $boxId Box ID to add item to
     * @param bool $isReturn Return flag (default false)
     * @return array
     */
    public function processAction(string $barcode, int $boxId, bool $isReturn = false): array
    {
        // Validate input
        if (!$this->validateRequired(['barcode' => $barcode, 'boxId' => $boxId], ['barcode', 'boxId'])) {
            return $this->errorResponse('Validation failed', 'VALIDATION_ERROR');
        }

        // Check employee
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        // Check permission
        if (!$this->requirePermission(Rights::PERM_ACCEPT)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Find and validate box
        $box = BoxEntity::getById($boxId);
        if (!$box) {
            return $this->errorResponse('Box not found', 'BOX_NOT_FOUND');
        }

        // Check box status
        if ($box['STATUS'] !== 'open') {
            return $this->errorResponse('Box is not open for scanning', 'BOX_NOT_OPEN');
        }

        // Check for duplicate barcode in box
        $duplicate = ScanItemEntity::getList([
            'filter' => [
                '=BOX_ID' => $boxId,
                '=BARCODE' => $barcode,
                '=IS_RETURNED' => $isReturn ? 1 : 0,
            ],
            'limit' => 1,
        ])->fetch();

        if ($duplicate) {
            return $this->errorResponse('Barcode already exists in this box', 'DUPLICATE_BARCODE');
        }

        // Add scan item
        $result = ScanItemEntity::add([
            'BOX_ID' => $boxId,
            'EMPLOYEE_ID' => $this->getEmployeeId(),
            'BARCODE' => $barcode,
            'IS_RETURNED' => $isReturn ? 1 : 0,
        ]);

        if (!$result->isSuccess()) {
            $this->errors[] = new Error(implode(', ', $result->getErrorMessages()), 'DB_ERROR');
            return $this->errorResponse('Failed to save scan item', 'DB_ERROR');
        }

        // Update box items count
        $itemsCount = ScanItemEntity::getList([
            'filter' => [
                '=BOX_ID' => $boxId,
                '=IS_RETURNED' => 0,
            ],
            'count' => true,
        ])->getCount();

        BoxEntity::update($boxId, [
            'ITEMS_COUNT' => $itemsCount,
        ]);

        // Log action
        $this->logAction('SCAN_ITEM', [
            'item_id' => $result->getId(),
            'box_id' => $boxId,
            'barcode' => $barcode,
        ]);

        return $this->success([
            'scan_id' => $result->getId(),
            'box_id' => $boxId,
            'barcode' => $barcode,
            'items_count' => $itemsCount,
        ]);
    }

    /**
     * Finish scanning and close box
     *
     * @param int $boxId Box ID to finish
     * @return array
     */
    public function finishBoxAction(int $boxId): array
    {
        if (!$this->validateRequired(['boxId' => $boxId], ['boxId'])) {
            return $this->errorResponse('Validation failed', 'VALIDATION_ERROR');
        }

        // Check employee
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        // Check permission
        if (!$this->requirePermission(Rights::PERM_ACCEPT)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Find box
        $box = BoxEntity::getById($boxId);
        if (!$box) {
            return $this->errorResponse('Box not found', 'BOX_NOT_FOUND');
        }

        // Check box status
        if ($box['STATUS'] !== 'open') {
            return $this->errorResponse('Box is already closed or shipped', 'BOX_NOT_OPEN');
        }

        // Check if box has items
        $itemsCount = ScanItemEntity::getList([
            'filter' => [
                '=BOX_ID' => $boxId,
                '=IS_RETURNED' => 0,
            ],
            'count' => true,
        ])->getCount();

        if ($itemsCount === 0) {
            return $this->errorResponse('Box is empty, cannot close', 'BOX_EMPTY');
        }

        // Close box
        BoxEntity::update($boxId, [
            'STATUS' => 'closed',
            'ITEMS_COUNT' => $itemsCount,
        ]);

        // Check if order is complete (all boxes closed)
        $this->checkOrderCompletion($box['ORDER_ID']);

        // Log action
        $this->logAction('FINISH_BOX', [
            'box_id' => $boxId,
            'items_count' => $itemsCount,
        ]);

        return $this->success([
            'box_id' => $boxId,
            'items_count' => $itemsCount,
            'status' => 'closed',
        ]);
    }

    /**
     * Remove item from box (undo scan)
     *
     * @param int $scanId Scan item ID to remove
     * @return array
     */
    public function removeItemAction(int $scanId): array
    {
        if (!$this->validateRequired(['scanId' => $scanId], ['scanId'])) {
            return $this->errorResponse('Validation failed', 'VALIDATION_ERROR');
        }

        // Check permission
        if (!$this->requirePermission(Rights::PERM_ACCEPT)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Find scan item
        $scanItem = ScanItemEntity::getById($scanId);
        if (!$scanItem) {
            return $this->errorResponse('Scan item not found', 'SCAN_NOT_FOUND');
        }

        // Check box status
        $box = BoxEntity::getById($scanItem['BOX_ID']);
        if ($box['STATUS'] !== 'open') {
            return $this->errorResponse('Cannot remove item from closed box', 'BOX_CLOSED');
        }

        // Delete scan item
        $result = ScanItemEntity::delete($scanId);
        if (!$result->isSuccess()) {
            return $this->errorResponse('Failed to remove item', 'DB_ERROR');
        }

        // Update box count
        $itemsCount = ScanItemEntity::getList([
            'filter' => [
                '=BOX_ID' => $scanItem['BOX_ID'],
                '=IS_RETURNED' => 0,
            ],
            'count' => true,
        ])->getCount();

        BoxEntity::update($scanItem['BOX_ID'], [
            'ITEMS_COUNT' => $itemsCount,
        ]);

        $this->logAction('REMOVE_ITEM', [
            'scan_id' => $scanId,
            'box_id' => $scanItem['BOX_ID'],
        ]);

        return $this->success([
            'scan_id' => $scanId,
            'box_id' => $scanItem['BOX_ID'],
            'items_count' => $itemsCount,
        ]);
    }

    /**
     * Check if all boxes in order are closed
     *
     * @param int $orderId
     * @return void
     */
    private function checkOrderCompletion(int $orderId): void
    {
        // Get open boxes count
        $openBoxes = BoxEntity::getList([
            'filter' => [
                '=ORDER_ID' => $orderId,
                '=STATUS' => 'open',
            ],
            'count' => true,
        ])->getCount();

        // If no open boxes, mark order as completed
        if ($openBoxes === 0) {
            OrderEntity::update($orderId, [
                'STATUS' => 'completed',
            ]);
        }
    }
}

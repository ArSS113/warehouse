<?php

namespace Warehouse\Api;

use Bitrix\Main\Error;
use Warehouse\Entity\OrderEntity;
use Warehouse\Entity\BoxEntity;
use Warehouse\Entity\ScanItemEntity;
use Warehouse\Config\Rights;

/**
 * Class StockController
 *
 * Handles inventory and stock operations
 * Start/finish inventory process, list stock items
 *
 * @package Warehouse\Api
 */
class StockController extends BaseController
{
    /**
     * Get stock/inventory list
     *
     * @param string|null $status Filter by order status
     * @param int $limit Items per page
     * @param int $offset Page offset
     * @return array
     */
    public function listAction(?string $status = null, int $limit = 50, int $offset = 0): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        // Build filter
        $filter = [];
        if ($status !== null) {
            $filter['=STATUS'] = $status;
        }

        // Get orders with stock info
        $orders = [];
        $orderList = OrderEntity::getList([
            'filter' => $filter,
            'order' => ['CREATED_AT' => 'DESC'],
            'limit' => $limit,
            'offset' => $offset,
        ]);

        while ($order = $orderList->fetch()) {
            // Get stock statistics
            $boxes = BoxEntity::getList([
                'filter' => ['=ORDER_ID' => $order['ID']],
            ]);

            $totalBoxes = 0;
            $closedBoxes = 0;
            $totalItems = 0;

            while ($box = $boxes->fetch()) {
                $totalBoxes++;
                if ($box['STATUS'] === 'closed') {
                    $closedBoxes++;
                }

                $itemsCount = ScanItemEntity::getList([
                    'filter' => [
                        '=BOX_ID' => $box['ID'],
                        '=IS_RETURNED' => 0,
                    ],
                    'count' => true,
                ])->getCount();

                $totalItems += $itemsCount;
            }

            $order['TOTAL_BOXES'] = $totalBoxes;
            $order['CLOSED_BOXES'] = $closedBoxes;
            $order['TOTAL_ITEMS'] = $totalItems;
            $orders[] = $order;
        }

        return $this->success([
            'stock' => $orders,
            'total' => count($orders),
        ]);
    }

    /**
     * Start inventory check for order
     *
     * @param int $orderId Order ID
     * @return array
     */
    public function inventoryStartAction(int $orderId): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_INVENTORY)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        $order = OrderEntity::getById($orderId);
        if (!$order) {
            return $this->errorResponse('Order not found', 'ORDER_NOT_FOUND');
        }

        // Can start inventory for completed orders
        if ($order['STATUS'] !== 'completed') {
            return $this->errorResponse('Inventory can only start for completed orders', 'ORDER_NOT_COMPLETED');
        }

        // Update order status
        OrderEntity::update($orderId, [
            'STATUS' => 'accepting',
        ]);

        $this->logAction('INVENTORY_START', [
            'item_id' => $orderId,
        ]);

        return $this->success([
            'order_id' => $orderId,
            'status' => 'accepting',
        ]);
    }

    /**
     * Finish inventory check and set final status
     *
     * @param int $orderId Order ID
     * @param string $status Final status (completed, perstock, oversort, shortage)
     * @param string|null $comment Optional comment
     * @return array
     */
    public function inventoryFinishAction(int $orderId, string $status, ?string $comment = null): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_INVENTORY)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Validate status
        $validStatuses = ['completed', 'perstock', 'oversort', 'shortage'];
        if (!in_array($status, $validStatuses, true)) {
            return $this->errorResponse('Invalid status. Allowed: ' . implode(', ', $validStatuses), 'INVALID_STATUS');
        }

        $order = OrderEntity::getById($orderId);
        if (!$order) {
            return $this->errorResponse('Order not found', 'ORDER_NOT_FOUND');
        }

        // Get inventory statistics
        $stats = $this->getInventoryStats($orderId);

        // Update order status
        OrderEntity::update($orderId, [
            'STATUS' => $status,
        ]);

        $this->logAction('INVENTORY_FINISH', [
            'item_id' => $orderId,
            'status' => $status,
        ]);

        return $this->success([
            'order_id' => $orderId,
            'status' => $status,
            'stats' => $stats,
        ]);
    }

    /**
     * Get inventory statistics for order
     *
     * @param int $orderId
     * @return array
     */
    public function statsAction(int $orderId): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        $order = OrderEntity::getById($orderId);
        if (!$order) {
            return $this->errorResponse('Order not found', 'ORDER_NOT_FOUND');
        }

        $stats = $this->getInventoryStats($orderId);

        return $this->success([
            'order' => $order,
            'stats' => $stats,
        ]);
    }

    /**
     * Get inventory statistics
     *
     * @param int $orderId
     * @return array
     */
    private function getInventoryStats(int $orderId): array
    {
        $boxes = BoxEntity::getList([
            'filter' => ['=ORDER_ID' => $orderId],
        ]);

        $totalBoxes = 0;
        $closedBoxes = 0;
        $totalItems = 0;
        $returnedItems = 0;

        while ($box = $boxes->fetch()) {
            $totalBoxes++;
            if ($box['STATUS'] === 'closed') {
                $closedBoxes++;
            }

            $itemsCount = ScanItemEntity::getList([
                'filter' => [
                    '=BOX_ID' => $box['ID'],
                    '=IS_RETURNED' => 0,
                ],
                'count' => true,
            ])->getCount();

            $returnedCount = ScanItemEntity::getList([
                'filter' => [
                    '=BOX_ID' => $box['ID'],
                    '=IS_RETURNED' => 1,
                ],
                'count' => true,
            ])->getCount();

            $totalItems += $itemsCount;
            $returnedItems += $returnedCount;
        }

        return [
            'total_boxes' => $totalBoxes,
            'closed_boxes' => $closedBoxes,
            'total_items' => $totalItems,
            'returned_items' => $returnedItems,
        ];
    }
}

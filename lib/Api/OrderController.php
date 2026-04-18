<?php

namespace Warehouse\Api;

use Bitrix\Main\Error;
use Warehouse\Entity\OrderEntity;
use Warehouse\Entity\BoxEntity;
use Warehouse\Config\Rights;

/**
 * Class OrderController
 *
 * Handles order management operations
 * List, assign, update order status
 *
 * @package Warehouse\Api
 */
class OrderController extends BaseController
{
    /**
     * Get list of orders
     *
     * @param string|null $status Filter by status
     * @param string|null $marketplace Filter by marketplace
     * @param int $limit Items per page
     * @param int $offset Page offset
     * @return array
     */
    public function listAction(
        ?string $status = null,
        ?string $marketplace = null,
        int $limit = 50,
        int $offset = 0
    ): array {
        // Check employee
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        // Build filter
        $filter = [];
        if ($status !== null) {
            $filter['=STATUS'] = $status;
        }
        if ($marketplace !== null) {
            $filter['=MARKETPLACE'] = $marketplace;
        }

        // Get orders
        $orders = [];
        $orderList = OrderEntity::getList([
            'filter' => $filter,
            'order' => ['CREATED_AT' => 'DESC'],
            'limit' => $limit,
            'offset' => $offset,
        ]);

        while ($order = $orderList->fetch()) {
            // Get boxes count for each order
            $boxesCount = BoxEntity::getList([
                'filter' => ['=ORDER_ID' => $order['ID']],
                'count' => true,
            ])->getCount();

            $openBoxes = BoxEntity::getList([
                'filter' => [
                    '=ORDER_ID' => $order['ID'],
                    '=STATUS' => 'open',
                ],
                'count' => true,
            ])->getCount();

            $order['BOXES_COUNT'] = $boxesCount;
            $order['OPEN_BOXES'] = $openBoxes;
            $orders[] = $order;
        }

        return $this->success([
            'orders' => $orders,
            'total' => count($orders),
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    /**
     * Get order details with boxes
     *
     * @param int $orderId Order ID
     * @return array
     */
    public function detailAction(int $orderId): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        $order = OrderEntity::getById($orderId);
        if (!$order) {
            return $this->errorResponse('Order not found', 'ORDER_NOT_FOUND');
        }

        // Get boxes
        $boxes = [];
        $boxesList = BoxEntity::getList([
            'filter' => ['=ORDER_ID' => $orderId],
            'order' => ['ID' => 'ASC'],
        ]);

        while ($box = $boxesList->fetch()) {
            // Get items count
            $itemsCount = \Warehouse\Entity\ScanItemEntity::getList([
                'filter' => [
                    '=BOX_ID' => $box['ID'],
                    '=IS_RETURNED' => 0,
                ],
                'count' => true,
            ])->getCount();

            $box['ACTUAL_ITEMS'] = $itemsCount;
            $boxes[] = $box;
        }

        $order['BOXES'] = $boxes;

        return $this->success([
            'order' => $order,
        ]);
    }

    /**
     * Assign order to current user
     *
     * @param int $orderId Order ID
     * @return array
     */
    public function assignAction(int $orderId): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_MANAGE)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        $order = OrderEntity::getById($orderId);
        if (!$order) {
            return $this->errorResponse('Order not found', 'ORDER_NOT_FOUND');
        }

        // Can only assign new orders
        if ($order['STATUS'] !== 'new') {
            return $this->errorResponse('Order is already being processed', 'ORDER_NOT_NEW');
        }

        // Update order status
        OrderEntity::update($orderId, [
            'STATUS' => 'accepting',
        ]);

        $this->logAction('ASSIGN_ORDER', [
            'item_id' => $orderId,
            'external_code' => $order['EXTERNAL_CODE'],
        ]);

        return $this->success([
            'order_id' => $orderId,
            'status' => 'accepting',
        ]);
    }

    /**
     * Set order status
     *
     * @param int $orderId Order ID
     * @param string $status New status
     * @return array
     */
    public function setStatusAction(int $orderId, string $status): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_MANAGE)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        // Validate status
        $validStatuses = ['new', 'accepting', 'completed', 'perstock', 'oversort', 'shortage', 'returned'];
        if (!in_array($status, $validStatuses, true)) {
            return $this->errorResponse('Invalid status. Allowed: ' . implode(', ', $validStatuses), 'INVALID_STATUS');
        }

        $order = OrderEntity::getById($orderId);
        if (!$order) {
            return $this->errorResponse('Order not found', 'ORDER_NOT_FOUND');
        }

        // Update status
        OrderEntity::update($orderId, [
            'STATUS' => $status,
        ]);

        $this->logAction('SET_ORDER_STATUS', [
            'item_id' => $orderId,
            'old_status' => $order['STATUS'],
            'new_status' => $status,
        ]);

        return $this->success([
            'order_id' => $orderId,
            'old_status' => $order['STATUS'],
            'new_status' => $status,
        ]);
    }

    /**
     * Create new box for order
     *
     * @param int $orderId Order ID
     * @param string|null $boxNumber Optional box number
     * @param string|null $qrCode Optional QR code
     * @return array
     */
    public function createBoxAction(int $orderId, ?string $boxNumber = null, ?string $qrCode = null): array
    {
        if (!$this->isEmployee()) {
            return $this->errorResponse('User is not registered as warehouse employee', 'EMPLOYEE_NOT_FOUND');
        }

        if (!$this->requirePermission(Rights::PERM_ACCEPT)) {
            return $this->errorResponse('Access denied', 'ACCESS_DENIED');
        }

        $order = OrderEntity::getById($orderId);
        if (!$order) {
            return $this->errorResponse('Order not found', 'ORDER_NOT_FOUND');
        }

        // Create box
        $boxData = [
            'ORDER_ID' => $orderId,
            'STATUS' => 'open',
        ];

        if ($boxNumber !== null) {
            $boxData['BOX_NUMBER'] = $boxNumber;
        }

        if ($qrCode !== null) {
            $boxData['QR_CODE'] = $qrCode;
        }

        $result = BoxEntity::add($boxData);
        if (!$result->isSuccess()) {
            $this->errors[] = new Error(implode(', ', $result->getErrorMessages()), 'DB_ERROR');
            return $this->errorResponse('Failed to create box', 'DB_ERROR');
        }

        $this->logAction('CREATE_BOX', [
            'item_id' => $result->getId(),
            'order_id' => $orderId,
        ]);

        return $this->success([
            'box_id' => $result->getId(),
            'order_id' => $orderId,
        ]);
    }
}

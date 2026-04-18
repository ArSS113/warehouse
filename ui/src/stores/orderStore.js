import { defineStore } from 'pinia';
import { warehouseApi } from '@/api/client';

/**
 * Orders store
 * Manages warehouse orders, boxes, and assignment
 */
export const useOrderStore = defineStore('orders', {
  state: () => ({
    orders: [],
    currentOrder: null,
    currentBoxes: [],
    loading: false,
    error: null,
  }),

  getters: {
    /**
     * Get orders by status
     */
    ordersByStatus: (state) => (status) => {
      return state.orders.filter(o => o.STATUS === status);
    },

    /**
     * Check if current order has open boxes
     */
    hasOpenBoxes: (state) => {
      return state.currentBoxes.some(b => b.STATUS === 'open');
    },

    /**
     * Get open boxes count
     */
    openBoxesCount: (state) => {
      return state.currentBoxes.filter(b => b.STATUS === 'open').length;
    },
  },

  actions: {
    /**
     * Fetch orders list
     * @param {string|null} status
     * @param {string|null} marketplace
     */
    async fetchOrders(status = null, marketplace = null) {
      this.loading = true;
      this.error = null;

      try {
        const params = {};
        if (status) params.status = status;
        if (marketplace) params.marketplace = marketplace;

        const result = await warehouseApi('order:list', params);
        this.orders = result.orders || [];
      } catch (error) {
        this.error = error.message;
        console.error('Failed to fetch orders:', error);
      } finally {
        this.loading = false;
      }
    },

    /**
     * Fetch order details with boxes
     * @param {number} orderId
     */
    async fetchOrderDetail(orderId) {
      this.loading = true;
      this.error = null;

      try {
        const result = await warehouseApi('order:detail', { orderId });
        this.currentOrder = result.order;
        this.currentBoxes = result.order.BOXES || [];
      } catch (error) {
        this.error = error.message;
        console.error('Failed to fetch order detail:', error);
      } finally {
        this.loading = false;
      }
    },

    /**
     * Assign order to current user
     * @param {number} orderId
     */
    async assignOrder(orderId) {
      this.loading = true;
      this.error = null;

      try {
        await warehouseApi('order:assign', { orderId });
        await this.fetchOrders();
      } catch (error) {
        this.error = error.message;
        throw error;
      } finally {
        this.loading = false;
      }
    },

    /**
     * Set order status
     * @param {number} orderId
     * @param {string} status
     */
    async setOrderStatus(orderId, status) {
      this.loading = true;
      this.error = null;

      try {
        await warehouseApi('order:setStatus', { orderId, status });
        await this.fetchOrders();
      } catch (error) {
        this.error = error.message;
        throw error;
      } finally {
        this.loading = false;
      }
    },

    /**
     * Create new box for order
     * @param {number} orderId
     * @param {string|null} boxNumber
     * @param {string|null} qrCode
     */
    async createBox(orderId, boxNumber = null, qrCode = null) {
      this.loading = true;
      this.error = null;

      try {
        const result = await warehouseApi('order:createBox', {
          orderId,
          boxNumber,
          qrCode,
        });

        // Refresh boxes
        await this.fetchOrderDetail(orderId);
        return result;
      } catch (error) {
        this.error = error.message;
        throw error;
      } finally {
        this.loading = false;
      }
    },

    /**
     * Clear current order
     */
    clearCurrentOrder() {
      this.currentOrder = null;
      this.currentBoxes = [];
      this.error = null;
    },
  },
});

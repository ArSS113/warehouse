import { defineStore } from 'pinia';
import { warehouseApi } from '@/api/client';

/**
 * Scan store
 * Manages barcode scanning, box operations, and item tracking
 */
export const useScanStore = defineStore('scan', {
  state: () => ({
    currentBox: null,
    currentOrder: null,
    scannedItems: [],
    lastScan: null,
    isScanning: false,
    errors: [],
  }),

  getters: {
    /**
     * Get scanned items count
     * @returns {number}
     */
    itemsCount: (state) => state.scannedItems.length,

    /**
     * Get unique barcodes count
     * @returns {number}
     */
    uniqueBarcodes: (state) => {
      const barcodes = new Set(state.scannedItems.map(item => item.barcode));
      return barcodes.size;
    },

    /**
     * Check if box is open
     * @returns {boolean}
     */
    isBoxOpen: (state) => state.currentBox?.status === 'open',
  },

  actions: {
    /**
     * Process scanned barcode
     * @param {string} barcode
     * @param {number} boxId
     * @returns {Promise<object>}
     */
    async processScan(barcode, boxId) {
      try {
        this.isScanning = true;
        this.clearError();

        const result = await warehouseApi('scan:process', {
          barcode,
          boxId,
        });

        // Add to local list
        this.scannedItems.push({
          barcode,
          scannedAt: new Date().toISOString(),
        });

        this.lastScan = {
          barcode,
          timestamp: Date.now(),
          success: true,
        };

        return result;
      } catch (error) {
        this.handleError(error.message);
        this.lastScan = {
          barcode,
          timestamp: Date.now(),
          success: false,
          error: error.message,
        };
        throw error;
      } finally {
        this.isScanning = false;
      }
    },

    /**
     * Finish and close current box
     * @param {number} boxId
     * @returns {Promise<object>}
     */
    async finishBox(boxId) {
      try {
        const result = await warehouseApi('scan:finishBox', {
          boxId,
        });

        this.currentBox = null;
        this.scannedItems = [];

        return result;
      } catch (error) {
        this.handleError(error.message);
        throw error;
      }
    },

    /**
     * Remove item from box
     * @param {number} scanId
     * @returns {Promise<object>}
     */
    async removeItem(scanId) {
      try {
        const result = await warehouseApi('scan:removeItem', {
          scanId,
        });

        // Remove from local list
        this.scannedItems = this.scannedItems.filter(item => item.id !== scanId);

        return result;
      } catch (error) {
        this.handleError(error.message);
        throw error;
      }
    },

    /**
     * Set current box and order
     * @param {object} box
     * @param {object} order
     */
    setCurrentBox(box, order) {
      this.currentBox = box;
      this.currentOrder = order;
      this.scannedItems = [];
      this.clearError();
    },

    /**
     * Clear current box
     */
    clearCurrentBox() {
      this.currentBox = null;
      this.currentOrder = null;
      this.scannedItems = [];
    },

    /**
     * Handle scan error
     * @param {string} message
     */
    handleError(message) {
      this.errors.push({
        message,
        timestamp: Date.now(),
      });
    },

    /**
     * Clear errors
     */
    clearError() {
      this.errors = [];
    },
  },
});

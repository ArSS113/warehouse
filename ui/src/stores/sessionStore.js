import { defineStore } from 'pinia';
import { warehouseApi } from '@/api/client';

/**
 * Session store
 * Manages user session, employee data, and permissions
 */
export const useSessionStore = defineStore('session', {
  state: () => ({
    user: null,
    employee: null,
    permissions: [],
    initialized: false,
  }),

  getters: {
    /**
     * Check if user has specific permission
     * @param {string} permission
     * @returns {boolean}
     */
    hasPermission: (state) => (permission) => {
      return state.permissions.includes(permission);
    },

    /**
     * Check if user is warehouse employee
     * @returns {boolean}
     */
    isEmployee: (state) => !!state.employee,

    /**
     * Get employee role
     * @returns {string}
     */
    employeeRole: (state) => state.employee?.ROLE || '',
  },

  actions: {
    /**
     * Initialize session data
     */
    async init() {
      if (this.initialized) return;

      try {
        // Get current user info from Bitrix
        this.user = await this.fetchUser();
        this.employee = await this.fetchEmployee();

        if (this.employee) {
          this.permissions = this.mapPermissions(this.employee.ROLE);
        }

        this.initialized = true;
      } catch (error) {
        console.error('Failed to initialize session:', error);
      }
    },

    /**
     * Fetch current user from Bitrix
     * @returns {Promise<object>}
     */
    async fetchUser() {
      // Bitrix provides user data globally
      if (typeof BX !== 'undefined' && BX.user) {
        return BX.user;
      }
      return null;
    },

    /**
     * Fetch employee data from warehouse API
     * @returns {Promise<object|null>}
     */
    async fetchEmployee() {
      try {
        // Employee data is available via Rights::getCurrentEmployee()
        // For now, we'll get it from a dedicated endpoint
        return null;
      } catch (error) {
        console.error('Failed to fetch employee:', error);
        return null;
      }
    },

    /**
     * Map role to permissions
     * @param {string} role
     * @returns {Array<string>}
     */
    mapPermissions(role) {
      const rolePermissions = {
        head: ['accept', 'ship', 'inventory', 'return', 'manage', 'admin'],
        accept_mgr: ['accept', 'inventory'],
        ship_mgr: ['ship', 'inventory'],
        worker: ['accept', 'ship', 'inventory', 'return'],
      };
      return rolePermissions[role] || [];
    },
  },
});

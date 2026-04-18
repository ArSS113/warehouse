import axios from 'axios';

/**
 * Bitrix API client
 * Automatically handles:
 * - CSRF token (sessid)
 * - Bitrix D7 REST endpoint
 * - Error formatting
 */

const apiClient = axios.create({
  baseURL: '/bitrix/services/main/ajax.php',
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Request interceptor: add Bitrix session ID
apiClient.interceptors.request.use((config) => {
  // Get sessid from Bitrix
  if (typeof BX !== 'undefined' && BX.bitrix_sessid) {
    config.headers['X-Bitrix-Sessid'] = BX.bitrix_sessid();
  }
  return config;
});

// Response interceptor: handle Bitrix errors
apiClient.interceptors.response.use(
  (response) => {
    // Bitrix D7 returns data directly
    return response.data;
  },
  (error) => {
    if (error.response) {
      const { status, data } = error.response;

      if (status === 403) {
        console.error('Access denied: insufficient permissions');
        return Promise.reject(new Error('Доступ запрещен'));
      }

      if (status === 401) {
        console.error('Unauthorized');
        window.location.href = '/auth/';
        return Promise.reject(new Error('Требуется авторизация'));
      }

      // Bitrix D7 error format
      if (data && data.errors) {
        const messages = data.errors.map(e => e.message || e).join(', ');
        return Promise.reject(new Error(messages));
      }
    }

    if (error.code === 'ECONNABORTED') {
      return Promise.reject(new Error('Превышено время ожидания'));
    }

    return Promise.reject(error);
  }
);

/**
 * Make API request to warehouse module
 * @param {string} action Action name (e.g., 'order:list')
 * @param {object} data Request data
 * @returns {Promise<object>}
 */
export async function warehouseApi(action, data = {}) {
  const [controller, method] = action.split(':');

  const response = await apiClient.post('', null, {
    params: {
      action: `orbita.warehouse:api:${controller}:${method}`,
    },
    data,
  });

  if (response.status === 'error') {
    const errorMessages = response.errors?.map(e => e.message).join(', ') || 'Unknown error';
    throw new Error(errorMessages);
  }

  return response.data || {};
}

export default apiClient;

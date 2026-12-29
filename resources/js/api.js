import axios from 'axios';
import i18n from './i18n';
import { navigationRef } from './routerBridge';
import { emitAppToast } from './toastEvents';
import {
  isStorefrontAuthPath,
  refreshCsrfCookie,
  tryAuthPageReloadOnce,
} from './csrfRecovery';

/**
 * Use xsrfCookieName/xsrfHeaderName so axios reads the XSRF-TOKEN cookie before each request.
 * The meta tag token is stale after login (session regeneration), causing 419 on cart/merge.
 * Laravel sends the fresh token in the cookie with every response.
 */
const API_UI_LOCALES = ['ca', 'es', 'en'];

export const api = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  xsrfCookieName: 'XSRF-TOKEN',
  xsrfHeaderName: 'X-XSRF-TOKEN',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  if (config.data instanceof FormData) {
    delete config.headers['Content-Type'];
  }
  const raw = typeof i18n.language === 'string' ? i18n.language.slice(0, 2) : 'ca';
  const code = API_UI_LOCALES.includes(raw) ? raw : 'ca';
  config.headers = config.headers ?? {};
  config.headers['Accept-Language'] = code;
  return config;
});

/** In-flight requests on this axios instance (storefront + admin shared client). Used for global loading UI (e.g. navbar gradient line). */
let apiPendingCount = 0;
const apiPendingListeners = new Set();

function notifyApiPending() {
  apiPendingListeners.forEach((fn) => fn(apiPendingCount));
}

function bumpApiPending(delta) {
  apiPendingCount = Math.max(0, apiPendingCount + delta);
  notifyApiPending();
}

/**
 * Subscribe to the count of pending `api` requests. Listener is called immediately and on each change.
 * @param {(n: number) => void} listener
 * @returns {() => void} unsubscribe
 */
export function subscribeApiPending(listener) {
  apiPendingListeners.add(listener);
  listener(apiPendingCount);
  return () => apiPendingListeners.delete(listener);
}

export function getApiPendingCount() {
  return apiPendingCount;
}

api.interceptors.request.use((config) => {
  bumpApiPending(1);
  return config;
});

function handle419Failure(err) {
  const path = typeof window !== 'undefined' ? window.location.pathname : '';
  emitAppToast(i18n.t('errors.session_expired_toast'), 'warning');

  const onAdminLogin = /^\/admin\/login\/?$/.test(path);
  const onSessionExpired = path.startsWith('/session-expired');
  if (onAdminLogin || onSessionExpired) {
    return Promise.reject(err);
  }

  if (isStorefrontAuthPath(path) && tryAuthPageReloadOnce()) {
    emitAppToast(i18n.t('errors.session_renewed_retry'), 'info');
    window.location.reload();
    return Promise.reject(err);
  }

  const target = path.startsWith('/admin') ? '/admin/login' : '/session-expired';
  if (navigationRef.current) {
    navigationRef.current(target, { replace: true });
  } else {
    window.location.assign(target);
  }
  return Promise.reject(err);
}

api.interceptors.response.use(
  (response) => {
    bumpApiPending(-1);
    return response;
  },
  async (err) => {
    bumpApiPending(-1);

    const status = err.response?.status;
    const config = err.config;

    if (status === 419 && config && !config._csrfRetried) {
      config._csrfRetried = true;
      try {
        await refreshCsrfCookie();
        return api.request(config);
      } catch {
        return handle419Failure(err);
      }
    }

    if (status === 419) {
      return handle419Failure(err);
    }

    if (!err.response && err.request) {
      const canceled =
        axios.isCancel(err) ||
        err.code === 'ERR_CANCELED' ||
        err.name === 'CanceledError';
      if (!canceled) {
        emitAppToast(i18n.t('errors.network'), 'error');
      }
    }

    if (status === 401) {
      const url = String(config?.url || '');
      const isAdminApi = url.includes('admin/') || url.startsWith('admin');
      if (!isAdminApi && typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('serra:storefront-unauthenticated'));
      }
    }
    return Promise.reject(err);
  }
);

export default api;

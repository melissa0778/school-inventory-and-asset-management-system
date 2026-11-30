// src/services/api.js
// ------------------------------------------------------------------
// HTTP client for the School Inventory PHP API.
//
// Handles:
//   - Building URLs from action names
//   - JSON encoding/decoding
//   - Sending & persisting PHP session cookies (using AsyncStorage)
//   - Timeouts and friendly error messages
//
// All other services import from here.
// ------------------------------------------------------------------

import AsyncStorage from '@react-native-async-storage/async-storage';
import { Platform } from 'react-native';
import { API_BASE, url as buildUrl, ENDPOINTS } from '../config/api';

// Key used to persist the PHP session cookie across app restarts
const COOKIE_KEY = '@school_iams/session_cookie';

// Request timeout (ms)
const TIMEOUT_MS = 15000;

// ------------------------------------------------------------------
// Cookie storage helpers
// ------------------------------------------------------------------
let cachedCookie = null;

async function loadCookie() {
  if (cachedCookie !== null) return cachedCookie;
  try {
    cachedCookie = await AsyncStorage.getItem(COOKIE_KEY);
  } catch {
    cachedCookie = null;
  }
  return cachedCookie;
}

async function saveCookie(setCookieHeader) {
  if (!setCookieHeader) return;
  // Only keep the name=value part of the cookie
  const value = String(setCookieHeader).split(';')[0];
  if (!value) return;
  cachedCookie = value;
  try {
    await AsyncStorage.setItem(COOKIE_KEY, value);
  } catch {
    /* ignore storage errors */
  }
}

export async function clearCookie() {
  cachedCookie = null;
  try {
    await AsyncStorage.removeItem(COOKIE_KEY);
  } catch {
    /* ignore */
  }
}

// ------------------------------------------------------------------
// Core request helper
// ------------------------------------------------------------------
async function request(fullUrl, { method = 'GET', body = null, headers = {} } = {}) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), TIMEOUT_MS);

  try {
    const cookie = Platform.OS === 'web' ? null : await loadCookie();

    const finalHeaders = {
      Accept: 'application/json',
      ...headers,
    };

    if (body !== null && body !== undefined && !finalHeaders['Content-Type']) {
      finalHeaders['Content-Type'] = 'application/json';
    }

    if (cookie) {
      finalHeaders['Cookie'] = cookie;
    }

    const response = await fetch(fullUrl, {
      method,
      headers: finalHeaders,
      credentials: 'include',
      body: body !== null && body !== undefined
        ? (typeof body === 'string' ? body : JSON.stringify(body))
        : undefined,
      signal: controller.signal,
    });

    // Save any new cookie set by the server (PHP session)
    const setCookie = Platform.OS === 'web' ? null : response.headers.get('set-cookie');
    if (setCookie) await saveCookie(setCookie);

    // Read body as text first (so we can log it if parsing fails)
    const text = await response.text();

    let json;
    try {
      json = text ? JSON.parse(text) : {};
    } catch {
      throw new ApiError(
        `Server returned non-JSON response (HTTP ${response.status}) from ${response.url || fullUrl}.`,
        response.status,
        text.slice(0, 200),
      );
    }

    // Our API always returns { success: boolean, ... }
    if (!response.ok || json.success === false) {
      throw new ApiError(
        json.error || `Request failed (HTTP ${response.status})`,
        response.status,
        json,
      );
    }

    return json.data !== undefined ? json.data : json;
  } catch (err) {
    if (err.name === 'AbortError') {
      throw new ApiError('Request timed out. Check your WiFi / server.', 0, null);
    }
    if (err instanceof ApiError) throw err;
    // Network failure (offline, wrong IP, server down)
    throw new ApiError(
      `Network error: ${err.message}. Is the server reachable at ${API_BASE}?`,
      0,
      null,
    );
  } finally {
    clearTimeout(timer);
  }
}

// ------------------------------------------------------------------
// Public helpers
// ------------------------------------------------------------------

/**
 * GET an action.
 *   get(ENDPOINTS.assets)              → list assets
 *   get(ENDPOINTS.asset, {id: 5})      → one asset
 *   get(ENDPOINTS.dashboard)           → dashboard stats
 */
export async function get(action, params = null, options = {}) {
  return request(buildUrl(action, params), { method: 'GET', ...options });
}

/**
 * POST an action with a JSON body.
 *   post(ENDPOINTS.login, {username, password})
 *   post(ENDPOINTS.assetCreate, {...})
 */
export async function post(action, body = {}, options = {}) {
  return request(buildUrl(action), {
    method: 'POST',
    body,
    ...options,
  });
}

/**
 * Convenience: ping the API to see if the backend is reachable.
 * Returns true/false instead of throwing.
 */
export async function ping() {
  try {
    await get(ENDPOINTS.ping);
    return true;
  } catch {
    return false;
  }
}

// ------------------------------------------------------------------
// Custom error class (so callers can inspect HTTP status)
// ------------------------------------------------------------------
export class ApiError extends Error {
  constructor(message, status = 0, payload = null) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.payload = payload;
  }
}

// ------------------------------------------------------------------
// Re-export so callers can `import { ENDPOINTS } from '../services/api'`
// instead of reaching into config/api.
// ------------------------------------------------------------------
export { ENDPOINTS, API_BASE };
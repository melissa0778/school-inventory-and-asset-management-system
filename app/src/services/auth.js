// src/services/auth.js
// ------------------------------------------------------------------
// Authentication service.
//
// Wraps services/api.js with login/logout/session logic.
// Persists the logged-in user in AsyncStorage so the app remembers
// who you are after a restart.
// ------------------------------------------------------------------

import AsyncStorage from '@react-native-async-storage/async-storage';
import { get, post, clearCookie, ENDPOINTS } from './api';

// AsyncStorage key for the logged-in user object
const USER_KEY = '@school_iams/user';

// ------------------------------------------------------------------
// Login
// ------------------------------------------------------------------
/**
 * Log in with username + password.
 * On success returns the user object: { user_id, username, full_name, role, ... }
 * Throws ApiError on failure.
 */
export async function login(username, password) {
  const user = await post(ENDPOINTS.login, {
    username: String(username).trim(),
    password: String(password),
  });

  // Save locally
  try {
    await AsyncStorage.setItem(USER_KEY, JSON.stringify(user));
  } catch {
    /* ignore storage errors */
  }

  return user;
}

// ------------------------------------------------------------------
// Logout
// ------------------------------------------------------------------
/**
 * Log out — clears session cookie + cached user.
 * (We don't have a PHP logout endpoint yet; the cookie is dropped
 * client-side, and the server session expires on its own.)
 */
export async function logout() {
  try {
    await post(ENDPOINTS.logout);
  } catch {
    /* ignore */
  } finally {
    await clearCookie();
  }
  try {
    await AsyncStorage.removeItem(USER_KEY);
  } catch {
    /* ignore */
  }
}

// ------------------------------------------------------------------
// Load the currently remembered user (if any)
// ------------------------------------------------------------------
export async function getCurrentUser() {
  try {
    const raw = await AsyncStorage.getItem(USER_KEY);
    if (!raw) return null;
    const user = JSON.parse(raw);
    // Sanity check
    if (!user || typeof user !== 'object' || !user.user_id) return null;
    return user;
  } catch {
    return null;
  }
}

export async function saveCurrentUser(user) {
  if (!user || typeof user !== 'object' || !user.user_id) {
    throw new Error('Cannot save an invalid user profile.');
  }
  await AsyncStorage.setItem(USER_KEY, JSON.stringify(user));
}

// ------------------------------------------------------------------
// Optional: verify the session is still valid on the server
// ------------------------------------------------------------------
/**
 * Returns true if the API responds to a protected endpoint
 * (currently we don't have one, so this just pings).
 * Kept here so we can later swap it for a real check.
 */
export async function checkSession() {
  try {
    await get(ENDPOINTS.dashboard);
    return true;
  } catch {
    return false;
  }
}
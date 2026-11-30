// src/context/AuthContext.jsx
// ------------------------------------------------------------------
// Authentication context.
//
// Wraps the whole app and exposes:
//   - user        : the current user object, or null
//   - loading     : true while restoring the session at startup
//   - signIn()    : call to log in (delegates to services/auth)
//   - signOut()   : call to log out
//   - isAdmin()   : helper — is the user an Administrator?
//
// Usage:
//   const { user, signIn, signOut } = useAuth();
// ------------------------------------------------------------------

import React, { createContext, useContext, useEffect, useMemo, useState, useCallback } from 'react';
import * as authService from '../services/auth';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser]       = useState(null);
  const [loading, setLoading] = useState(true);

  // ----------------------------------------------------------------
  // Restore session on mount
  // ----------------------------------------------------------------
  useEffect(() => {
    let cancelled = false;
    const restoreTimeout = setTimeout(() => {
      if (!cancelled) {
        setUser(null);
        setLoading(false);
      }
    }, 5000);

    (async () => {
      try {
        const cached = await authService.getCurrentUser();
        if (!cancelled) setUser(cached);
      } catch {
        if (!cancelled) setUser(null);
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();

    return () => {
      cancelled = true;
      clearTimeout(restoreTimeout);
    };
  }, []);

  // ----------------------------------------------------------------
  // Actions
  // ----------------------------------------------------------------
  const signIn = useCallback(async (username, password) => {
    const u = await authService.login(username, password);
    setUser(u);
    return u;
  }, []);

  const signOut = useCallback(async () => {
    try {
      await authService.logout();
    } finally {
      setUser(null);
    }
  }, []);

  const updateUser = useCallback(async (updates) => {
    const updatedUser = { ...user, ...updates };
    await authService.saveCurrentUser(updatedUser);
    setUser(updatedUser);
    return updatedUser;
  }, [user]);

  // ----------------------------------------------------------------
  // Value exposed to consumers
  // ----------------------------------------------------------------
  const value = useMemo(() => ({
    user,
    loading,
    signIn,
    signOut,
    updateUser,
    isAdmin: () => (user?.role === 'Administrator'),
  }), [user, loading, signIn, signOut, updateUser]);

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
}

// ------------------------------------------------------------------
// Hook
// ------------------------------------------------------------------
export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth() must be used inside <AuthProvider>. ' +
                    'Wrap your app in AuthProvider in src/app/_layout.jsx.');
  }
  return ctx;
}
// src/app/_layout.jsx
// ------------------------------------------------------------------
// Root layout.
//
//   loading  → branded loading screen
//   !user    → Welcome (landing) screen with a "Sign In" button
//   user     → Tabs (Dashboard, Assets, Stock, More)
//
// Login is reached by tapping Sign In on the Welcome screen.
// ------------------------------------------------------------------

import { useEffect } from 'react';
import { DarkTheme, DefaultTheme, ThemeProvider, usePathname, useRouter } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { useColorScheme, View, ActivityIndicator, StyleSheet, Text } from 'react-native';
import { Image } from 'expo-image';
import { StatusBar } from 'expo-status-bar';

import { AnimatedSplashOverlay } from '@/components/animated-icon';
import AppTabs from '@/components/app-tabs';
import LoginScreen from './login';
import WelcomeScreen from './welcome';
import { AuthProvider, useAuth } from '@/context/AuthContext';

SplashScreen.preventAutoHideAsync();

function RootNavigator() {
  const { user, loading } = useAuth();
  const pathname = usePathname();
  const router = useRouter();

  useEffect(() => {
    if (!loading) {
      SplashScreen.hideAsync().catch(() => {});
    }
  }, [loading]);

  useEffect(() => {
    if (loading) return;

    if (user) {
      if (pathname === '/login' || pathname === '/welcome') {
        router.replace('/dashboard');
      }
      return;
    }

    if (pathname !== '/login' && pathname !== '/welcome') {
      router.replace('/welcome');
    }
  }, [loading, pathname, router, user]);

  if (loading) {
    return (
      <View style={styles.loading}>
        <StatusBar style="light" />
        <Image
          source={require('@/assets/images/iams-logo.png')}
          style={styles.loadingLogo}
          contentFit="contain"
          accessibilityLabel="School IAMS logo"
        />
        <ActivityIndicator size="large" color="#ffffff" style={{ marginTop: 16 }} />
        <Text style={styles.loadingSub}>Restoring session…</Text>
      </View>
    );
  }

  if (!user) {
    const isLoginRoute = pathname === '/login' || pathname.endsWith('/login');

    return (
      <>
        <StatusBar style="light" />
        {isLoginRoute ? <LoginScreen /> : <WelcomeScreen />}
      </>
    );
  }

  return (
    <>
      <StatusBar style="dark" />
      <AppTabs />
    </>
  );
}

export default function TabLayout() {
  const colorScheme = useColorScheme();

  return (
    <ThemeProvider value={colorScheme === 'dark' ? DarkTheme : DefaultTheme}>
      <AuthProvider>
        <AnimatedSplashOverlay />
        <RootNavigator />
      </AuthProvider>
    </ThemeProvider>
  );
}

const styles = StyleSheet.create({
  loading: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#0f172a',
    padding: 24,
  },
  loadingLogo: { width: 180, height: 170 },
  loadingSub: { marginTop: 8, color: '#94a3b8', fontSize: 13, letterSpacing: 0.3 },
});
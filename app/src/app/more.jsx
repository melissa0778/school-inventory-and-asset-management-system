// src/app/more.jsx
// ------------------------------------------------------------------
// "More" tab — profile, user info, quick links, logout.
// Final screen in the app.
// ------------------------------------------------------------------

import {
  Alert,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
  Linking,
  Platform,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';

import { useAuth } from '../context/AuthContext';
import { API_BASE } from '../services/api';

const COLORS = {
  primary: '#1e3a8a',
  bg: '#f1f5f9',
  card: '#ffffff',
  text: '#0f172a',
  textMuted: '#64748b',
  border: '#e2e8f0',
  danger: '#dc2626',
  dangerBg: '#fee2e2',
};

// ------------------------------------------------------------------
export default function MoreScreen() {
  const { user, signOut, isAdmin } = useAuth();
  const router = useRouter();

  // Nice initials for the avatar
  const initials = (user?.full_name || 'U')
    .split(' ')
    .map(w => w[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

  // -------- Logout with confirmation --------
  const completeLogout = async () => {
    await signOut();
    router.replace('/welcome');
  };

  const handleLogout = () => {
    if (Platform.OS === 'web') {
      if (globalThis.confirm('Are you sure you want to sign out of the app?')) {
        completeLogout();
      }
      return;
    }

    Alert.alert(
      'Sign out',
      'Are you sure you want to sign out of the app?',
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Sign Out',
          style: 'destructive',
          onPress: completeLogout,
        },
      ]
    );
  };

  // -------- Quick links --------
  const openWeb = () => {
    const url = API_BASE.replace(/back_end\/apis\.php$/, 'front_end/');
    Linking.openURL(url).catch(() => {
      Alert.alert('Cannot open browser', 'Please open the URL manually:\n' + url);
    });
  };

  const rows = [
    {
      icon: 'person-outline',
      label: 'Full Name',
      value: user?.full_name || '—',
    },
    {
      icon: 'at-outline',
      label: 'Username',
      value: user?.username || '—',
    },
    {
      icon: 'shield-checkmark-outline',
      label: 'Role',
      value: user?.role || '—',
    },
    {
      icon: 'time-outline',
      label: 'Account ID',
      value: user?.user_id ? `#${user.user_id}` : '—',
    },
  ];

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />

      {/* Header */}
      <View style={styles.header}>
        <Text style={styles.headerTitle}>More</Text>
        <Text style={styles.headerSub}>Account &amp; settings</Text>
      </View>

      <ScrollView contentContainerStyle={styles.scrollContent}>

        {/* -------- Profile card -------- */}
        <View style={styles.profileCard}>
          <View style={styles.avatar}>
            <Text style={styles.avatarText}>{initials}</Text>
          </View>
          <Text style={styles.profileName}>{user?.full_name || 'Unknown User'}</Text>
          <View style={styles.roleBadge}>
            <Ionicons name="shield-checkmark" size={12} color="#3730a3" />
            <Text style={styles.roleBadgeText}>{user?.role || 'User'}</Text>
          </View>
          <Text style={styles.profileUsername}>@{user?.username || 'unknown'}</Text>
        </View>

        {/* -------- Account details -------- */}
        <Text style={styles.sectionTitle}>Account Details</Text>
        <View style={styles.infoCard}>
          {rows.map((row, i) => (
            <View
              key={row.label}
              style={[styles.infoRow, i > 0 && styles.infoRowDivider]}
            >
              <View style={styles.infoLeft}>
                <View style={styles.infoIcon}>
                  <Ionicons name={row.icon} size={16} color={COLORS.primary} />
                </View>
                <Text style={styles.infoLabel}>{row.label}</Text>
              </View>
              <Text style={styles.infoValue} numberOfLines={1}>
                {row.value}
              </Text>
            </View>
          ))}
        </View>

        {/* -------- Quick links -------- */}
        <Text style={styles.sectionTitle}>Quick Links</Text>
        <View style={styles.infoCard}>

          <TouchableOpacity
            style={styles.linkRow}
            onPress={() => router.push('/profile')}
            activeOpacity={0.7}
          >
            <View style={styles.infoLeft}>
              <View style={styles.infoIcon}>
                <Ionicons name="person-outline" size={16} color={COLORS.primary} />
              </View>
              <Text style={styles.infoLabel}>Edit My Details</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#94a3b8" />
          </TouchableOpacity>

          <TouchableOpacity
            style={[styles.linkRow, styles.infoRowDivider]}
            onPress={() => router.push('/dashboard')}
            activeOpacity={0.7}
          >
            <View style={styles.infoLeft}>
              <View style={styles.infoIcon}>
                <Ionicons name="home-outline" size={16} color={COLORS.primary} />
              </View>
              <Text style={styles.infoLabel}>Dashboard</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#94a3b8" />
          </TouchableOpacity>

          <TouchableOpacity
            style={[styles.linkRow, styles.infoRowDivider]}
            onPress={() => router.push('/assets')}
            activeOpacity={0.7}
          >
            <View style={styles.infoLeft}>
              <View style={styles.infoIcon}>
                <Ionicons name="cube-outline" size={16} color={COLORS.primary} />
              </View>
              <Text style={styles.infoLabel}>Assets</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#94a3b8" />
          </TouchableOpacity>

          <TouchableOpacity
            style={[styles.linkRow, styles.infoRowDivider]}
            onPress={() => router.push('/stock')}
            activeOpacity={0.7}
          >
            <View style={styles.infoLeft}>
              <View style={styles.infoIcon}>
                <Ionicons name="file-tray-full-outline" size={16} color={COLORS.primary} />
              </View>
              <Text style={styles.infoLabel}>Stock</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#94a3b8" />
          </TouchableOpacity>

          <TouchableOpacity
            style={[styles.linkRow, styles.infoRowDivider]}
            onPress={openWeb}
            activeOpacity={0.7}
          >
            <View style={styles.infoLeft}>
              <View style={styles.infoIcon}>
                <Ionicons name="globe-outline" size={16} color={COLORS.primary} />
              </View>
              <Text style={styles.infoLabel}>Open Web Version</Text>
            </View>
            <Ionicons name="open-outline" size={16} color="#94a3b8" />
          </TouchableOpacity>

        </View>

        {/* -------- Admin section (only for Administrators) -------- */}
        {isAdmin && isAdmin() ? (
          <>
            <Text style={styles.sectionTitle}>Administrator</Text>
            <View style={styles.infoCard}>
              <TouchableOpacity
                style={styles.linkRow}
                onPress={() => router.push('/users')}
                activeOpacity={0.7}
              >
                <View style={styles.infoLeft}>
                  <View style={[styles.infoIcon, { backgroundColor: '#ede9fe' }]}>
                    <Ionicons name="people-outline" size={16} color="#6d28d9" />
                  </View>
                  <Text style={styles.infoLabel}>Manage Users</Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color="#94a3b8" />
              </TouchableOpacity>
            </View>
          </>
        ) : null}

        {/* -------- Sign out -------- */}
        <TouchableOpacity
          style={styles.logoutBtn}
          onPress={handleLogout}
          activeOpacity={0.85}
        >
          <Ionicons name="log-out-outline" size={20} color="#ffffff" />
          <Text style={styles.logoutText}>Sign Out</Text>
        </TouchableOpacity>

        {/* -------- About / version -------- */}
        <Text style={styles.versionText}>
          School IAMS · v1.0.0
        </Text>
        <Text style={styles.footer}>
          © {new Date().getFullYear()} School Inventory &amp; Asset Management System
        </Text>

        <View style={{ height: 30 }} />
      </ScrollView>
    </SafeAreaView>
  );
}

// ------------------------------------------------------------------
// Styles
// ------------------------------------------------------------------
const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },

  header: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 20,
    paddingTop: 12,
    paddingBottom: 18,
  },
  headerTitle: { color: '#ffffff', fontSize: 22, fontWeight: '800' },
  headerSub: { color: '#bfdbfe', fontSize: 12, marginTop: 2 },

  scrollContent: { padding: 16 },

  // Profile card
  profileCard: {
    backgroundColor: COLORS.card,
    borderRadius: 14,
    padding: 22,
    alignItems: 'center',
    marginBottom: 20,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  avatar: {
    width: 72, height: 72, borderRadius: 36,
    backgroundColor: '#eef2ff',
    alignItems: 'center', justifyContent: 'center',
    marginBottom: 12,
    borderWidth: 2, borderColor: '#c7d2fe',
  },
  avatarText: { fontSize: 26, fontWeight: '800', color: COLORS.primary },
  profileName: { fontSize: 18, fontWeight: '800', color: COLORS.text },
  roleBadge: {
    flexDirection: 'row', alignItems: 'center', gap: 5,
    backgroundColor: '#e0e7ff',
    paddingHorizontal: 12, paddingVertical: 5,
    borderRadius: 999, marginTop: 8,
  },
  roleBadgeText: { color: '#3730a3', fontSize: 11, fontWeight: '700' },
  profileUsername: {
    fontSize: 12, color: COLORS.textMuted, marginTop: 8,
    fontFamily: 'monospace',
  },

  // Section titles
  sectionTitle: {
    fontSize: 13, fontWeight: '700', color: COLORS.textMuted,
    textTransform: 'uppercase', letterSpacing: 0.5,
    marginBottom: 8, marginTop: 4, marginLeft: 4,
  },

  // Info card
  infoCard: {
    backgroundColor: COLORS.card,
    borderRadius: 12,
    marginBottom: 20,
    borderWidth: 1,
    borderColor: COLORS.border,
    overflow: 'hidden',
  },
  infoRow: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16, paddingVertical: 14,
    gap: 12,
  },
  infoRowDivider: {
    borderTopWidth: 1, borderTopColor: '#f1f5f9',
  },
  infoLeft: {
    flexDirection: 'row', alignItems: 'center',
    gap: 12, flex: 1,
  },
  infoIcon: {
    width: 30, height: 30, borderRadius: 8,
    backgroundColor: '#eef2ff',
    alignItems: 'center', justifyContent: 'center',
  },
  infoLabel: { fontSize: 14, fontWeight: '600', color: COLORS.text },
  infoValue: {
    fontSize: 13, color: COLORS.textMuted,
    maxWidth: '55%', textAlign: 'right',
  },

  // Link rows
  linkRow: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16, paddingVertical: 15,
    gap: 12,
  },

  // Logout button
  logoutBtn: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'center', gap: 8,
    backgroundColor: COLORS.danger,
    paddingVertical: 15, borderRadius: 12,
    marginTop: 4,
    shadowColor: '#000',
    shadowOpacity: 0.15,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 4 },
    elevation: 3,
  },
  logoutText: { color: '#ffffff', fontSize: 15, fontWeight: '700' },

  // Footer
  versionText: {
    textAlign: 'center', fontSize: 12,
    color: COLORS.textMuted, marginTop: 24, fontWeight: '600',
  },
  footer: {
    textAlign: 'center', fontSize: 11,
    color: '#94a3b8', marginTop: 4,
  },
});
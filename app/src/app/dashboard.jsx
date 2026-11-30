// src/app/index.jsx
// ------------------------------------------------------------------
// Dashboard screen — first screen after login.
//
// Shows four summary cards + a short list of recent assets,
// all fetched from the PHP API.
// ------------------------------------------------------------------

import { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  RefreshControl,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { useFocusEffect, useRouter } from 'expo-router';

import { useAuth } from '../context/AuthContext';
import { get, ENDPOINTS } from '../services/api';

const COLORS = {
  primary: '#1e3a8a',
  primaryDark: '#1e40af',
  bg: '#f1f5f9',
  card: '#ffffff',
  text: '#0f172a',
  textMuted: '#64748b',
  border: '#e2e8f0',
  good: '#166534',
  goodBg: '#dcfce7',
  warn: '#92400e',
  warnBg: '#fef3c7',
  danger: '#991b1b',
  dangerBg: '#fee2e2',
  info: '#1e40af',
  infoBg: '#dbeafe',
};

export default function DashboardScreen() {
  const { user, signOut } = useAuth();
  const router = useRouter();

  const [stats, setStats]         = useState(null);
  const [assets, setAssets]       = useState([]);
  const [loading, setLoading]     = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError]         = useState('');

  // -------- Fetch dashboard data --------
  const load = useCallback(async () => {
    setError('');
    try {
      const [statsRes, assetsRes] = await Promise.all([
        get(ENDPOINTS.dashboard),
        get(ENDPOINTS.assets),
      ]);

      // statsRes is the object returned in data: { totalAssets, ... }
      setStats(statsRes);

      // assetsRes is an array
      setAssets(Array.isArray(assetsRes) ? assetsRes.slice(0, 5) : []);
    } catch (e) {
      setError(e?.message || 'Failed to load dashboard.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  // Load once when focused, including the initial screen visit.
  useFocusEffect(
    useCallback(() => {
      load();
    }, [load])
  );

  const onRefresh = () => {
    setRefreshing(true);
    load();
  };

  const handleSignOut = async () => {
    await signOut();
    router.replace('/welcome');
  };

  // -------- Loading state --------
  if (loading && !stats) {
    return (
      <SafeAreaView style={styles.loadingWrap} edges={['top']}>
        <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />
        <ActivityIndicator size="large" color="#ffffff" />
        <Text style={styles.loadingText}>Loading dashboard…</Text>
      </SafeAreaView>
    );
  }

  // -------- Render --------
  const s = stats || {
    totalAssets: 0,
    totalStock: 0,
    lowStockCount: 0,
    activeMaintenance: 0,
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />

      {/* Header */}
      <View style={styles.header}>
        <Image
          source={require('@/assets/images/iams-logo.png')}
          style={styles.headerLogo}
          contentFit="contain"
          accessibilityLabel="School IAMS logo"
        />
        <View style={styles.headerLeft}>
          <Text style={styles.headerHi}>Hello, {user?.full_name?.split(' ')[0] || 'there'} 👋</Text>
          <Text style={styles.headerRole}>
            Signed in as <Text style={styles.headerRoleBold}>{user?.role || 'User'}</Text>
          </Text>
        </View>
        <TouchableOpacity
          style={styles.logoutBtn}
          onPress={handleSignOut}
          hitSlop={8}
        >
          <Ionicons name="log-out-outline" size={22} color="#ffffff" />
        </TouchableOpacity>
      </View>

      <ScrollView
        contentContainerStyle={styles.scrollContent}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
      >
        {error ? (
          <View style={styles.errorBox}>
            <Ionicons name="alert-circle" size={18} color={COLORS.danger} />
            <Text style={styles.errorText}>{error}</Text>
          </View>
        ) : null}

        {/* Stat cards */}
        <Text style={styles.sectionTitle}>System Status</Text>
        <View style={styles.statsGrid}>
          <StatCard
            icon="cube-outline"
            tint={COLORS.info}
            tintBg={COLORS.infoBg}
            value={s.totalAssets}
            label="Registered Assets"
          />
          <StatCard
            icon="file-tray-full-outline"
            tint={COLORS.good}
            tintBg={COLORS.goodBg}
            value={s.totalStock}
            label="Stock Items"
          />
          <StatCard
            icon="warning-outline"
            tint={s.lowStockCount > 0 ? COLORS.warn : COLORS.good}
            tintBg={s.lowStockCount > 0 ? COLORS.warnBg : COLORS.goodBg}
            value={s.lowStockCount}
            label="Low Stock Alerts"
          />
          <StatCard
            icon="construct-outline"
            tint={s.activeMaintenance > 0 ? COLORS.danger : COLORS.good}
            tintBg={s.activeMaintenance > 0 ? COLORS.dangerBg : COLORS.goodBg}
            value={s.activeMaintenance}
            label="Active Repairs"
          />
        </View>

        {/* Recent assets */}
        <View style={styles.rowBetween}>
          <Text style={styles.sectionTitle}>Recent Assets</Text>
          <TouchableOpacity onPress={() => router.push('/assets')}>
            <Text style={styles.linkText}>See all →</Text>
          </TouchableOpacity>
        </View>

        {assets.length === 0 ? (
          <View style={styles.emptyCard}>
            <Ionicons name="cube-outline" size={36} color="#94a3b8" />
            <Text style={styles.emptyText}>No assets registered yet</Text>
            <Text style={styles.emptySub}>
              Add one from the Assets tab to see it here.
            </Text>
          </View>
        ) : (
          assets.map(a => (
            <View key={a.asset_id} style={styles.assetCard}>
              <View style={styles.assetHeader}>
                <Text style={styles.assetName} numberOfLines={1}>
                  {a.asset_name}
                </Text>
                <View style={styles.tagBadge}>
                  <Text style={styles.tagText}>{a.asset_tag}</Text>
                </View>
              </View>
              <Text style={styles.metaRow}>
                <Text style={styles.metaLabel}>Category: </Text>
                {a.category_name || '—'}
              </Text>
              <Text style={styles.metaRow}>
                <Text style={styles.metaLabel}>Location: </Text>
                {a.location_name || '—'}
              </Text>
              <View style={styles.assetFooter}>
                <Text style={styles.metaLabel}>Condition:</Text>
                <ConditionBadge status={a.condition_status} />
              </View>
            </View>
          ))
        )}

        <View style={{ height: 40 }} />
      </ScrollView>
    </SafeAreaView>
  );
}

// ------------------------------------------------------------------
// Sub-components
// ------------------------------------------------------------------

function StatCard({ icon, tint, tintBg, value, label }) {
  return (
    <View style={styles.statCard}>
      <View style={[styles.statIconWrap, { backgroundColor: tintBg }]}>
        <Ionicons name={icon} size={22} color={tint} />
      </View>
      <Text style={styles.statValue}>{value ?? 0}</Text>
      <Text style={styles.statLabel}>{label}</Text>
    </View>
  );
}

function ConditionBadge({ status }) {
  const map = {
    'New':          { bg: '#dcfce7', fg: '#166534' },
    'Good':         { bg: '#dbeafe', fg: '#1e40af' },
    'Fair':         { bg: '#fef3c7', fg: '#92400e' },
    'Needs Repair': { bg: '#fed7aa', fg: '#9a3412' },
    'Obsolete':     { bg: '#e5e7eb', fg: '#374151' },
    'Lost':         { bg: '#fee2e2', fg: '#991b1b' },
    'Disposed':     { bg: '#f3f4f6', fg: '#6b7280' },
  };
  const c = map[status] || { bg: '#f1f5f9', fg: '#334155' };
  return (
    <View style={[styles.conditionBadge, { backgroundColor: c.bg }]}>
      <Text style={[styles.conditionText, { color: c.fg }]}>{status || '—'}</Text>
    </View>
  );
}

// ------------------------------------------------------------------
// Styles
// ------------------------------------------------------------------
const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },

  loadingWrap: {
    flex: 1, alignItems: 'center', justifyContent: 'center',
    backgroundColor: COLORS.primary,
  },
  loadingText: { color: '#dbeafe', marginTop: 12, fontSize: 14 },

  header: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 20,
    paddingTop: 12,
    paddingBottom: 20,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  headerLogo: { width: 46, height: 44, marginRight: 10 },
  headerLeft: { flex: 1 },
  headerHi: { color: '#ffffff', fontSize: 20, fontWeight: '800' },
  headerRole: { color: '#bfdbfe', fontSize: 12, marginTop: 4 },
  headerRoleBold: { color: '#ffffff', fontWeight: '700' },
  logoutBtn: {
    padding: 8,
    borderRadius: 8,
    backgroundColor: 'rgba(255,255,255,0.15)',
  },

  scrollContent: { padding: 16 },

  errorBox: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    padding: 12, marginBottom: 12,
    backgroundColor: COLORS.dangerBg, borderRadius: 8,
    borderWidth: 1, borderColor: '#fecaca',
  },
  errorText: { flex: 1, color: '#991b1b', fontSize: 13 },

  sectionTitle: {
    fontSize: 15, fontWeight: '700', color: COLORS.text,
    marginBottom: 10, marginTop: 6,
  },

  statsGrid: {
    flexDirection: 'row', flexWrap: 'wrap',
    justifyContent: 'space-between', marginBottom: 8,
  },
  statCard: {
    width: '48%',
    backgroundColor: COLORS.card,
    borderRadius: 12,
    padding: 14,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  statIconWrap: {
    width: 38, height: 38, borderRadius: 10,
    alignItems: 'center', justifyContent: 'center', marginBottom: 8,
  },
  statValue: { fontSize: 24, fontWeight: '800', color: COLORS.text },
  statLabel: { fontSize: 12, color: COLORS.textMuted, marginTop: 2, fontWeight: '500' },

  rowBetween: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between', marginTop: 12,
  },
  linkText: { color: COLORS.primary, fontWeight: '700', fontSize: 13 },

  emptyCard: {
    backgroundColor: COLORS.card,
    borderRadius: 12, padding: 24,
    alignItems: 'center',
    borderWidth: 1, borderColor: COLORS.border,
  },
  emptyText: { fontSize: 15, fontWeight: '600', color: '#475569', marginTop: 10 },
  emptySub: { fontSize: 12, color: '#94a3b8', marginTop: 4, textAlign: 'center' },

  assetCard: {
    backgroundColor: COLORS.card,
    borderRadius: 12,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  assetHeader: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between', marginBottom: 6,
  },
  assetName: { fontSize: 15, fontWeight: '700', color: COLORS.text, flex: 1 },
  tagBadge: {
    backgroundColor: '#f1f5f9', paddingHorizontal: 8,
    paddingVertical: 3, borderRadius: 6, marginLeft: 8,
  },
  tagText: {
    fontSize: 11, fontWeight: '700',
    color: COLORS.primary, fontFamily: 'monospace',
  },
  metaRow: { fontSize: 13, color: COLORS.textMuted, marginTop: 3 },
  metaLabel: { color: '#94a3b8', fontWeight: '600' },
  assetFooter: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    marginTop: 10, paddingTop: 8,
    borderTopWidth: 1, borderTopColor: '#f1f5f9',
  },
  conditionBadge: {
    paddingHorizontal: 10, paddingVertical: 3, borderRadius: 12,
  },
  conditionText: { fontSize: 11, fontWeight: '700' },
});
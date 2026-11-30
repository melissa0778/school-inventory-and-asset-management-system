// src/app/assets.jsx
// ------------------------------------------------------------------
// Assets screen — searchable, filterable list of school assets.
// Fetches GET ?action=assets and shows each item in a card.
// Tap a card to see full details in a modal.
// ------------------------------------------------------------------

import { useCallback, useMemo, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { useFocusEffect } from 'expo-router';

import { get, ENDPOINTS } from '../services/api';

const COLORS = {
  primary: '#1e3a8a',
  bg: '#f1f5f9',
  card: '#ffffff',
  text: '#0f172a',
  textMuted: '#64748b',
  border: '#e2e8f0',
  chipBg: '#eef2ff',
  chipText: '#1e3a8a',
  overlay: 'rgba(15, 23, 42, 0.55)',
};

// Conditions filter — used in the horizontal chip row
const CONDITIONS = ['All', 'New', 'Good', 'Fair', 'Needs Repair', 'Obsolete', 'Lost', 'Disposed'];

export default function AssetsScreen() {
  const [assets, setAssets]         = useState([]);
  const [loading, setLoading]       = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError]           = useState('');

  const [query, setQuery]           = useState('');
  const [condition, setCondition]   = useState('All');
  const [selected, setSelected]     = useState(null); // asset open in modal

  // -------- Load data --------
  const load = useCallback(async () => {
    setError('');
    try {
      const res = await get(ENDPOINTS.assets);
      setAssets(Array.isArray(res) ? res : []);
    } catch (e) {
      setError(e?.message || 'Failed to load assets.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load])
  );

  const onRefresh = () => {
    setRefreshing(true);
    load();
  };

  // -------- Filtering --------
  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    return assets.filter(a => {
      const matchesQuery =
        !q ||
        (a.asset_tag || '').toLowerCase().includes(q) ||
        (a.asset_name || '').toLowerCase().includes(q) ||
        (a.serial_number || '').toLowerCase().includes(q);

      const matchesCondition =
        condition === 'All' || a.condition_status === condition;

      return matchesQuery && matchesCondition;
    });
  }, [assets, query, condition]);

  // -------- Loading state --------
  if (loading && assets.length === 0) {
    return (
      <SafeAreaView style={styles.loadingWrap} edges={['top']}>
        <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />
        <ActivityIndicator size="large" color="#ffffff" />
        <Text style={styles.loadingText}>Loading assets…</Text>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />

      {/* Header */}
      <View style={styles.header}>
        <View>
          <Text style={styles.headerTitle}>Assets</Text>
          <Text style={styles.headerSub}>
            {filtered.length} of {assets.length} shown
          </Text>
        </View>
        <TouchableOpacity onPress={onRefresh} hitSlop={8} style={styles.refreshBtn}>
          <Ionicons name="refresh-outline" size={22} color="#ffffff" />
        </TouchableOpacity>
      </View>

      {/* Search + filters */}
      <View style={styles.filterBlock}>
        <View style={styles.searchWrap}>
          <Ionicons name="search-outline" size={18} color={COLORS.textMuted} />
          <TextInput
            style={styles.searchInput}
            placeholder="Search by tag, name, or serial…"
            placeholderTextColor="#94a3b8"
            value={query}
            onChangeText={setQuery}
            autoCapitalize="none"
            autoCorrect={false}
          />
          {query.length > 0 ? (
            <Pressable onPress={() => setQuery('')} hitSlop={8}>
              <Ionicons name="close-circle" size={18} color={COLORS.textMuted} />
            </Pressable>
          ) : null}
        </View>

        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.chipRow}
        >
          {CONDITIONS.map(c => {
            const active = condition === c;
            return (
              <TouchableOpacity
                key={c}
                onPress={() => setCondition(c)}
                style={[styles.chip, active && styles.chipActive]}
                activeOpacity={0.85}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {c}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {/* Error banner */}
      {error ? (
        <View style={styles.errorBox}>
          <Ionicons name="alert-circle" size={18} color="#991b1b" />
          <Text style={styles.errorText}>{error}</Text>
        </View>
      ) : null}

      {/* List */}
      <FlatList
        data={filtered}
        keyExtractor={item => String(item.asset_id)}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={onRefresh} />
        }
        ListEmptyComponent={
          <View style={styles.emptyCard}>
            <Ionicons name="cube-outline" size={40} color="#94a3b8" />
            <Text style={styles.emptyText}>
              {assets.length === 0
                ? 'No assets registered yet'
                : 'No assets match your filters'}
            </Text>
            <Text style={styles.emptySub}>
              {assets.length === 0
                ? 'Add assets from the web admin to see them here.'
                : 'Try clearing the search or picking "All".'}
            </Text>
          </View>
        }
        renderItem={({ item }) => (
          <AssetCard asset={item} onPress={() => setSelected(item)} />
        )}
      />

      {/* Detail modal */}
      <AssetDetailModal
        asset={selected}
        onClose={() => setSelected(null)}
      />
    </SafeAreaView>
  );
}

// ------------------------------------------------------------------
// AssetCard
// ------------------------------------------------------------------
function AssetCard({ asset, onPress }) {
  return (
    <TouchableOpacity style={styles.assetCard} onPress={onPress} activeOpacity={0.85}>
      <View style={styles.assetHeader}>
        <Text style={styles.assetName} numberOfLines={1}>
          {asset.asset_name}
        </Text>
        <View style={styles.tagBadge}>
          <Text style={styles.tagText}>{asset.asset_tag}</Text>
        </View>
      </View>

      <View style={styles.metaBlock}>
        <View style={styles.metaLine}>
          <Ionicons name="pricetag-outline" size={14} color={COLORS.textMuted} />
          <Text style={styles.metaText}>{asset.category_name || '—'}</Text>
        </View>
        <View style={styles.metaLine}>
          <Ionicons name="location-outline" size={14} color={COLORS.textMuted} />
          <Text style={styles.metaText}>{asset.location_name || '—'}</Text>
        </View>
        <View style={styles.metaLine}>
          <Ionicons name="person-outline" size={14} color={COLORS.textMuted} />
          <Text style={styles.metaText}>{asset.custodian_name || '—'}</Text>
        </View>
      </View>

      <View style={styles.assetFooter}>
        <ConditionBadge status={asset.condition_status} />
        <Ionicons name="chevron-forward" size={18} color="#94a3b8" />
      </View>
    </TouchableOpacity>
  );
}

// ------------------------------------------------------------------
// Condition badge
// ------------------------------------------------------------------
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
// Detail modal
// ------------------------------------------------------------------
function AssetDetailModal({ asset, onClose }) {
  if (!asset) return null;

  const rows = [
    { label: 'Asset Tag',     value: asset.asset_tag },
    { label: 'Name',          value: asset.asset_name },
    { label: 'Category',      value: asset.category_name },
    { label: 'Serial Number', value: asset.serial_number },
    { label: 'Model',         value: asset.model },
    { label: 'Location',      value: asset.location_name },
    { label: 'Custodian',     value: asset.custodian_name },
    { label: 'Purchase Date', value: asset.purchase_date },
    {
      label: 'Purchase Cost',
      value: asset.purchase_cost
        ? `UGX ${Number(asset.purchase_cost).toLocaleString()}`
        : null,
    },
    { label: 'Supplier',      value: asset.supplier },
  ].filter(r => r.value !== null && r.value !== undefined && r.value !== '');

  return (
    <Modal
      visible={!!asset}
      animationType="slide"
      transparent
      onRequestClose={onClose}
    >
      <View style={styles.modalBackdrop}>
        <View style={styles.modalSheet}>
          <View style={styles.modalHeader}>
            <Text style={styles.modalTitle} numberOfLines={1}>
              {asset.asset_name}
            </Text>
            <TouchableOpacity onPress={onClose} hitSlop={10} style={styles.modalClose}>
              <Ionicons name="close" size={22} color={COLORS.text} />
            </TouchableOpacity>
          </View>

          <View style={styles.modalTagRow}>
            <View style={styles.tagBadge}>
              <Text style={styles.tagText}>{asset.asset_tag}</Text>
            </View>
            <ConditionBadge status={asset.condition_status} />
          </View>

          <ScrollView style={styles.modalBody}>
            {rows.map(row => (
              <View key={row.label} style={styles.detailRow}>
                <Text style={styles.detailLabel}>{row.label}</Text>
                <Text style={styles.detailValue}>{row.value}</Text>
              </View>
            ))}
          </ScrollView>

          <TouchableOpacity style={styles.modalBtn} onPress={onClose} activeOpacity={0.85}>
            <Text style={styles.modalBtnText}>Close</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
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
    paddingBottom: 18,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  headerTitle: { color: '#ffffff', fontSize: 22, fontWeight: '800' },
  headerSub: { color: '#bfdbfe', fontSize: 12, marginTop: 2 },
  refreshBtn: {
    padding: 8,
    borderRadius: 8,
    backgroundColor: 'rgba(255,255,255,0.15)',
  },

  filterBlock: {
    backgroundColor: '#ffffff',
    paddingTop: 12,
    paddingBottom: 8,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
  },
  searchWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginHorizontal: 16,
    paddingHorizontal: 12,
    paddingVertical: 10,
    backgroundColor: '#f8fafc',
    borderRadius: 10,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  searchInput: {
    flex: 1,
    fontSize: 14,
    color: COLORS.text,
    paddingVertical: 0,
  },

  chipRow: {
    paddingHorizontal: 16,
    paddingTop: 10,
    gap: 8,
  },
  chip: {
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: 999,
    backgroundColor: '#f1f5f9',
    borderWidth: 1,
    borderColor: 'transparent',
  },
  chipActive: {
    backgroundColor: COLORS.chipBg,
    borderColor: COLORS.primary,
  },
  chipText: { fontSize: 12, fontWeight: '600', color: COLORS.textMuted },
  chipTextActive: { color: COLORS.chipText },

  errorBox: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    margin: 16, padding: 12,
    backgroundColor: '#fee2e2', borderRadius: 8,
    borderWidth: 1, borderColor: '#fecaca',
  },
  errorText: { flex: 1, color: '#991b1b', fontSize: 13 },

  listContent: { padding: 16, paddingBottom: 40 },

  emptyCard: {
    backgroundColor: COLORS.card,
    borderRadius: 12,
    padding: 28,
    alignItems: 'center',
    borderWidth: 1, borderColor: COLORS.border,
    marginTop: 20,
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
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 8,
  },
  assetName: { fontSize: 15, fontWeight: '700', color: COLORS.text, flex: 1 },
  tagBadge: {
    backgroundColor: '#f1f5f9',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
    marginLeft: 8,
  },
  tagText: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.primary,
    fontFamily: 'monospace',
  },

  metaBlock: { gap: 4, marginBottom: 8 },
  metaLine: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  metaText: { fontSize: 12, color: COLORS.textMuted, flex: 1 },

  assetFooter: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: '#f1f5f9',
  },
  conditionBadge: {
    paddingHorizontal: 10,
    paddingVertical: 3,
    borderRadius: 12,
  },
  conditionText: { fontSize: 11, fontWeight: '700' },

  // Modal
  modalBackdrop: {
    flex: 1,
    backgroundColor: COLORS.overlay,
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#ffffff',
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    paddingTop: 16,
    paddingHorizontal: 20,
    paddingBottom: 24,
    maxHeight: '85%',
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 12,
  },
  modalTitle: { fontSize: 17, fontWeight: '700', color: COLORS.text, flex: 1 },
  modalClose: { padding: 4 },
  modalTagRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 16,
  },
  modalBody: { marginBottom: 8 },
  detailRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f1f5f9',
    gap: 12,
  },
  detailLabel: { color: COLORS.textMuted, fontSize: 13, fontWeight: '600' },
  detailValue: { color: COLORS.text, fontSize: 13, flexShrink: 1, textAlign: 'right' },
  modalBtn: {
    backgroundColor: COLORS.primary,
    paddingVertical: 13,
    borderRadius: 10,
    alignItems: 'center',
    marginTop: 12,
  },
  modalBtnText: { color: '#ffffff', fontSize: 15, fontWeight: '700' },
});
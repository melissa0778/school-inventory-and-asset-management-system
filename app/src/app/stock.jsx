// src/app/stock.jsx
// ------------------------------------------------------------------
// Stock screen — consumable items with low-stock highlighting.
// Fetches GET ?action=stock, shows cards, taps open a detail modal.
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
  ok: '#166534',
  okBg: '#dcfce7',
  warn: '#92400e',
  warnBg: '#fef3c7',
  out: '#991b1b',
  outBg: '#fee2e2',
};

// Filter chips for stock state
const STOCK_FILTERS = [
  { key: 'all',  label: 'All' },
  { key: 'ok',   label: 'Healthy' },
  { key: 'low',  label: 'Low' },
  { key: 'out',  label: 'Out' },
];

export default function StockScreen() {
  const [items, setItems]           = useState([]);
  const [loading, setLoading]       = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError]           = useState('');

  const [query, setQuery]           = useState('');
  const [filter, setFilter]         = useState('all');
  const [selected, setSelected]     = useState(null);

  // -------- Load data --------
  const load = useCallback(async () => {
    setError('');
    try {
      const res = await get(ENDPOINTS.stock);
      // Ensure quantity is numeric and is_low_stock is boolean
      const normalised = (Array.isArray(res) ? res : []).map(r => ({
        ...r,
        quantity_in_stock: Number(r.quantity_in_stock) || 0,
        reorder_level:     Number(r.reorder_level) || 0,
        unit_cost:         r.unit_cost != null ? Number(r.unit_cost) : null,
      }));
      setItems(normalised);
    } catch (e) {
      setError(e?.message || 'Failed to load stock.');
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

  // -------- Derive stock state + filter --------
  const withState = useMemo(() => {
    return items.map(it => {
      const state =
        it.quantity_in_stock === 0 ? 'out'
        : it.quantity_in_stock <= it.reorder_level ? 'low'
        : 'ok';
      return { ...it, stock_state: state };
    });
  }, [items]);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    return withState.filter(it => {
      const matchesQuery =
        !q ||
        (it.item_code || '').toLowerCase().includes(q) ||
        (it.item_name || '').toLowerCase().includes(q) ||
        (it.category_name || '').toLowerCase().includes(q);

      const matchesFilter =
        filter === 'all' || it.stock_state === filter;

      return matchesQuery && matchesFilter;
    });
  }, [withState, query, filter]);

  // Counts for the header summary
  const counts = useMemo(() => {
    return {
      total: withState.length,
      ok:    withState.filter(i => i.stock_state === 'ok').length,
      low:   withState.filter(i => i.stock_state === 'low').length,
      out:   withState.filter(i => i.stock_state === 'out').length,
    };
  }, [withState]);

  // -------- Loading state --------
  if (loading && items.length === 0) {
    return (
      <SafeAreaView style={styles.loadingWrap} edges={['top']}>
        <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />
        <ActivityIndicator size="large" color="#ffffff" />
        <Text style={styles.loadingText}>Loading stock…</Text>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />

      {/* Header */}
      <View style={styles.header}>
        <View>
          <Text style={styles.headerTitle}>Stock</Text>
          <Text style={styles.headerSub}>
            {counts.total} items · {counts.low} low · {counts.out} out
          </Text>
        </View>
        <TouchableOpacity onPress={onRefresh} hitSlop={8} style={styles.refreshBtn}>
          <Ionicons name="refresh-outline" size={22} color="#ffffff" />
        </TouchableOpacity>
      </View>

      {/* Summary strip */}
      <View style={styles.summaryRow}>
        <SummaryPill icon="cube-outline"          label="Total"   value={counts.total} tint={COLORS.primary} bg="#eef2ff" />
        <SummaryPill icon="checkmark-circle"      label="Healthy" value={counts.ok}    tint={COLORS.ok}    bg={COLORS.okBg} />
        <SummaryPill icon="alert-circle"          label="Low"     value={counts.low}   tint={COLORS.warn}  bg={COLORS.warnBg} />
        <SummaryPill icon="close-circle"          label="Out"     value={counts.out}   tint={COLORS.out}   bg={COLORS.outBg} />
      </View>

      {/* Search + filter chips */}
      <View style={styles.filterBlock}>
        <View style={styles.searchWrap}>
          <Ionicons name="search-outline" size={18} color={COLORS.textMuted} />
          <TextInput
            style={styles.searchInput}
            placeholder="Search by code, name, category…"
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
          {STOCK_FILTERS.map(f => {
            const active = filter === f.key;
            return (
              <TouchableOpacity
                key={f.key}
                onPress={() => setFilter(f.key)}
                style={[styles.chip, active && styles.chipActive]}
                activeOpacity={0.85}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {f.label}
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
        keyExtractor={item => String(item.item_id)}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={onRefresh} />
        }
        ListEmptyComponent={
          <View style={styles.emptyCard}>
            <Ionicons name="file-tray-full-outline" size={40} color="#94a3b8" />
            <Text style={styles.emptyText}>
              {items.length === 0
                ? 'No stock items yet'
                : 'No items match your filters'}
            </Text>
            <Text style={styles.emptySub}>
              {items.length === 0
                ? 'Receive stock from the web admin to see items here.'
                : 'Try clearing the search or picking "All".'}
            </Text>
          </View>
        }
        renderItem={({ item }) => (
          <StockCard item={item} onPress={() => setSelected(item)} />
        )}
      />

      <StockDetailModal
        item={selected}
        onClose={() => setSelected(null)}
      />
    </SafeAreaView>
  );
}

// ------------------------------------------------------------------
// Summary pill (top row)
// ------------------------------------------------------------------
function SummaryPill({ icon, label, value, tint, bg }) {
  return (
    <View style={styles.summaryPill}>
      <View style={[styles.summaryIcon, { backgroundColor: bg }]}>
        <Ionicons name={icon} size={16} color={tint} />
      </View>
      <Text style={styles.summaryValue}>{value}</Text>
      <Text style={styles.summaryLabel}>{label}</Text>
    </View>
  );
}

// ------------------------------------------------------------------
// StockCard
// ------------------------------------------------------------------
function StockCard({ item, onPress }) {
  const state = item.stock_state;
  const stateColor =
    state === 'out' ? COLORS.out :
    state === 'low' ? COLORS.warn :
    COLORS.ok;
  const stateBg =
    state === 'out' ? COLORS.outBg :
    state === 'low' ? COLORS.warnBg :
    COLORS.okBg;
  const stateText =
    state === 'out' ? 'Out of Stock' :
    state === 'low' ? 'Low Stock'    :
    'Healthy';

  const qtyColor =
    state === 'out' ? '#991b1b' :
    state === 'low' ? '#b45309' :
    '#166534';

  return (
    <TouchableOpacity
      style={[styles.stockCard, state === 'low' && styles.stockCardLow]}
      onPress={onPress}
      activeOpacity={0.85}
    >
      <View style={styles.stockHeader}>
        <Text style={styles.stockName} numberOfLines={1}>
          {item.item_name}
        </Text>
        <View style={[styles.stateBadge, { backgroundColor: stateBg }]}>
          <Text style={[styles.stateText, { color: stateColor }]}>{stateText}</Text>
        </View>
      </View>

      <View style={styles.stockMetaRow}>
        <View style={styles.metaLine}>
          <Ionicons name="barcode-outline" size={14} color={COLORS.textMuted} />
          <Text style={styles.metaText}>{item.item_code}</Text>
        </View>
        <View style={styles.metaLine}>
          <Ionicons name="pricetag-outline" size={14} color={COLORS.textMuted} />
          <Text style={styles.metaText}>{item.category_name || '—'}</Text>
        </View>
      </View>

      <View style={styles.stockFooter}>
        <View>
          <Text style={styles.qtyLabel}>In stock</Text>
          <Text style={[styles.qtyValue, { color: qtyColor }]}>
            {item.quantity_in_stock} {item.unit_of_measure}
          </Text>
        </View>
        <View style={styles.reorderBlock}>
          <Text style={styles.qtyLabel}>Reorder at</Text>
          <Text style={styles.reorderValue}>{item.reorder_level}</Text>
        </View>
        <Ionicons name="chevron-forward" size={18} color="#94a3b8" />
      </View>
    </TouchableOpacity>
  );
}

// ------------------------------------------------------------------
// Detail modal
// ------------------------------------------------------------------
function StockDetailModal({ item, onClose }) {
  if (!item) return null;

  const stateLabel =
    item.stock_state === 'out' ? 'Out of Stock' :
    item.stock_state === 'low' ? 'Low Stock'    :
    'Healthy';

  const totalValue =
    item.unit_cost != null
      ? item.quantity_in_stock * item.unit_cost
      : null;

  const rows = [
    { label: 'Item Code',        value: item.item_code },
    { label: 'Item Name',        value: item.item_name },
    { label: 'Category',         value: item.category_name },
    { label: 'Unit of Measure',  value: item.unit_of_measure },
    { label: 'Quantity in Stock', value: String(item.quantity_in_stock) },
    { label: 'Reorder Level',    value: String(item.reorder_level) },
    {
      label: 'Unit Cost',
      value: item.unit_cost != null
        ? `UGX ${Number(item.unit_cost).toLocaleString()}`
        : null,
    },
    {
      label: 'Total Value',
      value: totalValue != null
        ? `UGX ${Number(totalValue).toLocaleString()}`
        : null,
    },
  ].filter(r => r.value !== null && r.value !== undefined && r.value !== '');

  return (
    <Modal
      visible={!!item}
      animationType="slide"
      transparent
      onRequestClose={onClose}
    >
      <View style={styles.modalBackdrop}>
        <View style={styles.modalSheet}>
          <View style={styles.modalHeader}>
            <Text style={styles.modalTitle} numberOfLines={1}>
              {item.item_name}
            </Text>
            <TouchableOpacity onPress={onClose} hitSlop={10} style={styles.modalClose}>
              <Ionicons name="close" size={22} color={COLORS.text} />
            </TouchableOpacity>
          </View>

          <View style={styles.modalTagRow}>
            <View style={styles.tagBadge}>
              <Text style={styles.tagText}>{item.item_code}</Text>
            </View>
            <View style={[
              styles.stateBadge,
              {
                backgroundColor:
                  item.stock_state === 'out' ? COLORS.outBg :
                  item.stock_state === 'low' ? COLORS.warnBg :
                  COLORS.okBg,
              },
            ]}>
              <Text style={[
                styles.stateText,
                {
                  color:
                    item.stock_state === 'out' ? COLORS.out :
                    item.stock_state === 'low' ? COLORS.warn :
                    COLORS.ok,
                },
              ]}>{stateLabel}</Text>
            </View>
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

  summaryRow: {
    flexDirection: 'row',
    paddingHorizontal: 12,
    paddingVertical: 12,
    backgroundColor: '#ffffff',
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
    gap: 8,
  },
  summaryPill: {
    flex: 1,
    alignItems: 'center',
    paddingVertical: 4,
  },
  summaryIcon: {
    width: 30, height: 30, borderRadius: 8,
    alignItems: 'center', justifyContent: 'center', marginBottom: 4,
  },
  summaryValue: { fontSize: 16, fontWeight: '800', color: COLORS.text },
  summaryLabel: { fontSize: 10, color: COLORS.textMuted, fontWeight: '600' },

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
    flex: 1, fontSize: 14, color: COLORS.text, paddingVertical: 0,
  },

  chipRow: {
    paddingHorizontal: 16, paddingTop: 10, gap: 8,
  },
  chip: {
    paddingHorizontal: 14, paddingVertical: 7,
    borderRadius: 999, backgroundColor: '#f1f5f9',
    borderWidth: 1, borderColor: 'transparent',
  },
  chipActive: {
    backgroundColor: COLORS.chipBg, borderColor: COLORS.primary,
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
    borderRadius: 12, padding: 28,
    alignItems: 'center',
    borderWidth: 1, borderColor: COLORS.border,
    marginTop: 20,
  },
  emptyText: { fontSize: 15, fontWeight: '600', color: '#475569', marginTop: 10 },
  emptySub: { fontSize: 12, color: '#94a3b8', marginTop: 4, textAlign: 'center' },

  stockCard: {
    backgroundColor: COLORS.card,
    borderRadius: 12,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  stockCardLow: {
    borderLeftWidth: 4,
    borderLeftColor: '#f59e0b',
  },
  stockHeader: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 8, gap: 8,
  },
  stockName: { fontSize: 15, fontWeight: '700', color: COLORS.text, flex: 1 },
  stateBadge: {
    paddingHorizontal: 10, paddingVertical: 3, borderRadius: 12,
  },
  stateText: { fontSize: 11, fontWeight: '700' },

  stockMetaRow: {
    flexDirection: 'row',
    gap: 16,
    marginBottom: 10,
  },
  metaLine: { flexDirection: 'row', alignItems: 'center', gap: 5 },
  metaText: { fontSize: 12, color: COLORS.textMuted },

  stockFooter: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: '#f1f5f9',
    gap: 12,
  },
  qtyLabel: { fontSize: 10, color: '#94a3b8', fontWeight: '600', textTransform: 'uppercase' },
  qtyValue: { fontSize: 15, fontWeight: '800', marginTop: 2 },
  reorderBlock: { alignItems: 'center' },
  reorderValue: { fontSize: 14, fontWeight: '700', color: COLORS.text, marginTop: 2 },

  // Modal
  modalBackdrop: {
    flex: 1, backgroundColor: COLORS.overlay,
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#ffffff',
    borderTopLeftRadius: 20, borderTopRightRadius: 20,
    paddingTop: 16, paddingHorizontal: 20, paddingBottom: 24,
    maxHeight: '85%',
  },
  modalHeader: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between', marginBottom: 12,
  },
  modalTitle: { fontSize: 17, fontWeight: '700', color: COLORS.text, flex: 1 },
  modalClose: { padding: 4 },
  modalTagRow: {
    flexDirection: 'row', alignItems: 'center',
    justifyContent: 'space-between', marginBottom: 16,
  },
  tagBadge: {
    backgroundColor: '#f1f5f9', paddingHorizontal: 10,
    paddingVertical: 4, borderRadius: 6,
  },
  tagText: {
    fontSize: 11, fontWeight: '700',
    color: COLORS.primary, fontFamily: 'monospace',
  },
  modalBody: { marginBottom: 8 },
  detailRow: {
    flexDirection: 'row', justifyContent: 'space-between',
    paddingVertical: 10, borderBottomWidth: 1,
    borderBottomColor: '#f1f5f9', gap: 12,
  },
  detailLabel: { color: COLORS.textMuted, fontSize: 13, fontWeight: '600' },
  detailValue: { color: COLORS.text, fontSize: 13, flexShrink: 1, textAlign: 'right' },
  modalBtn: {
    backgroundColor: COLORS.primary,
    paddingVertical: 13, borderRadius: 10,
    alignItems: 'center', marginTop: 12,
  },
  modalBtnText: { color: '#ffffff', fontSize: 15, fontWeight: '700' },
});
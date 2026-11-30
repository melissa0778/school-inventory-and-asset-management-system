import { useCallback, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
  Platform,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { useFocusEffect, useRouter } from 'expo-router';

import { useAuth } from '../context/AuthContext';
import { ENDPOINTS, get, post } from '../services/api';

const ROLES = ['Administrator', 'Bursar', 'Storekeeper', 'Head Teacher', 'Auditor'];
const COLORS = {
  primary: '#1e3a8a',
  background: '#f1f5f9',
  card: '#ffffff',
  text: '#0f172a',
  muted: '#64748b',
  border: '#e2e8f0',
  danger: '#b91c1c',
  dangerBg: '#fee2e2',
  success: '#166534',
  successBg: '#dcfce7',
};

const EMPTY_FORM = {
  username: '',
  full_name: '',
  email: '',
  phone: '',
  role: 'Bursar',
  password: '',
  is_active: true,
};

export default function UsersScreen() {
  const { user, isAdmin } = useAuth();
  const router = useRouter();
  const [users, setUsers] = useState([]);
  const [form, setForm] = useState(EMPTY_FORM);
  const [editingId, setEditingId] = useState(null);
  const [rolePickerOpen, setRolePickerOpen] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const loadUsers = useCallback(async () => {
    setError('');
    try {
      const response = await get(ENDPOINTS.users);
      setUsers(Array.isArray(response) ? response : []);
    } catch (e) {
      setError(e?.message || 'Could not load user accounts.');
    } finally {
      setLoading(false);
    }
  }, []);

  useFocusEffect(useCallback(() => {
    if (isAdmin?.()) loadUsers();
  }, [isAdmin, loadUsers]));

  if (!isAdmin?.()) {
    return (
      <SafeAreaView style={styles.safe}>
        <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />
        <View style={styles.header}>
          <Text style={styles.headerTitle}>User Management</Text>
        </View>
        <View style={styles.emptyState}>
          <Text style={styles.errorText}>Administrator access is required.</Text>
          <TouchableOpacity style={styles.primaryButton} onPress={() => router.replace('/dashboard')}>
            <Text style={styles.primaryButtonText}>Return to Dashboard</Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  const setField = (key, value) => setForm(current => ({ ...current, [key]: value }));

  const startCreate = () => {
    setEditingId(null);
    setForm({ ...EMPTY_FORM });
    setShowPassword(false);
    setError('');
    setNotice('');
  };

  const startEdit = account => {
    setEditingId(account.user_id);
    setForm({
      username: account.username || '',
      full_name: account.full_name || '',
      email: account.email || '',
      phone: account.phone || '',
      role: account.role || ROLES[1],
      password: '',
      is_active: Boolean(account.is_active),
    });
    setShowPassword(false);
    setError('');
    setNotice('');
  };

  const saveUser = async () => {
    if (saving) return;
    setError('');
    setNotice('');
    if (!form.username.trim() || !form.full_name.trim() || (!editingId && !form.password)) {
      setError('Full name, username, and a password for new accounts are required.');
      return;
    }
    if (form.password && !/^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}$/.test(form.password)) {
      setError('Passwords must be 6–12 characters and contain both letters and numbers.');
      return;
    }

    setSaving(true);
    try {
      if (editingId) {
        await post(ENDPOINTS.userUpdate, {
          ...form,
          user_id: editingId,
          username: form.username.trim(),
          full_name: form.full_name.trim(),
        });
        setNotice('User account updated.');
      } else {
        await post(ENDPOINTS.userCreate, {
          ...form,
          username: form.username.trim(),
          full_name: form.full_name.trim(),
        });
        setNotice('User account created.');
      }
      setForm({ ...EMPTY_FORM });
      setEditingId(null);
      await loadUsers();
    } catch (e) {
      setError(e?.message || 'Could not save user account.');
    } finally {
      setSaving(false);
    }
  };

  const toggleAccount = account => {
    const nextActive = !account.is_active;
    const message = nextActive
      ? `Activate access for ${account.full_name}?`
      : `Deactivate access for ${account.full_name}?`;
    const updateStatus = async () => {
      setError('');
      try {
        await post(ENDPOINTS.userUpdate, {
          user_id: account.user_id,
          username: account.username,
          full_name: account.full_name,
          email: account.email || '',
          phone: account.phone || '',
          role: account.role,
          is_active: nextActive,
          password: '',
        });
        if (editingId === account.user_id) setEditingId(null);
        setNotice(`Account ${nextActive ? 'activated' : 'deactivated'}.`);
        await loadUsers();
      } catch (e) {
        setError(e?.message || 'Could not update account status.');
      }
    };

    if (Platform.OS === 'web') {
      if (globalThis.confirm(message)) updateStatus();
      return;
    }
    Alert.alert('Confirm account status', message, [
      { text: 'Cancel', style: 'cancel' },
      { text: nextActive ? 'Activate' : 'Deactivate', style: nextActive ? 'default' : 'destructive', onPress: updateStatus },
    ]);
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />
      <View style={styles.header}>
        <Text style={styles.headerTitle}>Manage Users</Text>
        <Text style={styles.headerSubtitle}>Add accounts and manage staff access</Text>
      </View>

      <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
        {error ? <Text style={styles.errorBanner}>{error}</Text> : null}
        {notice ? <Text style={styles.successBanner}>{notice}</Text> : null}

        <View style={styles.card}>
          <View style={styles.cardHeadingRow}>
            <Text style={styles.cardTitle}>{editingId ? 'Edit User' : 'Add User'}</Text>
            {editingId ? (
              <TouchableOpacity onPress={startCreate}>
                <Text style={styles.cancelText}>Cancel edit</Text>
              </TouchableOpacity>
            ) : null}
          </View>
          <Text style={styles.label}>Full Name</Text>
          <TextInput style={styles.input} value={form.full_name} onChangeText={v => setField('full_name', v)} maxLength={100} />
          <Text style={styles.label}>Username</Text>
          <TextInput style={styles.input} value={form.username} onChangeText={v => setField('username', v)} autoCapitalize="none" maxLength={50} />
          <Text style={styles.label}>Email (optional)</Text>
          <TextInput style={styles.input} value={form.email} onChangeText={v => setField('email', v)} keyboardType="email-address" autoCapitalize="none" maxLength={254} />
          <Text style={styles.label}>Phone (optional)</Text>
          <TextInput style={styles.input} value={form.phone} onChangeText={v => setField('phone', v)} keyboardType="phone-pad" maxLength={30} />
          <Text style={styles.label}>Role</Text>
          <TouchableOpacity style={styles.roleButton} onPress={() => setRolePickerOpen(v => !v)}>
            <Text style={styles.roleButtonText}>{form.role}</Text>
            <Ionicons name={rolePickerOpen ? 'chevron-up' : 'chevron-down'} size={18} color={COLORS.muted} />
          </TouchableOpacity>
          {rolePickerOpen ? (
            <View style={styles.roleOptions}>
              {ROLES.map(role => (
                <TouchableOpacity
                  key={role}
                  style={styles.roleOption}
                  onPress={() => {
                    setField('role', role);
                    setRolePickerOpen(false);
                  }}
                >
                  <Text style={[styles.roleOptionText, role === form.role && styles.selectedRole]}>{role}</Text>
                  {role === form.role ? <Ionicons name="checkmark" size={18} color={COLORS.primary} /> : null}
                </TouchableOpacity>
              ))}
            </View>
          ) : null}
          <Text style={styles.label}>
            {editingId
              ? 'New Password (6–12 letters and numbers; leave blank to keep current)'
              : 'Password (6–12 letters and numbers)'}
          </Text>
          <View style={styles.passwordInputWrap}>
            <TextInput
              style={[styles.input, styles.passwordInput]}
              value={form.password}
              onChangeText={v => setField('password', v)}
              secureTextEntry={!showPassword}
              autoCapitalize="none"
              maxLength={12}
            />
            <TouchableOpacity
              style={styles.passwordToggle}
              onPress={() => setShowPassword(value => !value)}
              accessibilityRole="button"
              accessibilityLabel={showPassword ? 'Hide password' : 'Show password'}
            >
              <Ionicons name={showPassword ? 'eye-off-outline' : 'eye-outline'} size={21} color={COLORS.muted} />
            </TouchableOpacity>
          </View>
          {editingId ? (
            <TouchableOpacity
              style={styles.activeToggle}
              onPress={() => setField('is_active', !form.is_active)}
              disabled={Number(editingId) === Number(user?.user_id) && form.is_active}
            >
              <Ionicons
                name={form.is_active ? 'checkbox' : 'square-outline'}
                size={21}
                color={form.is_active ? COLORS.primary : COLORS.muted}
              />
              <Text style={styles.activeToggleText}>
                Account active{Number(editingId) === Number(user?.user_id) ? ' (your account must remain active)' : ''}
              </Text>
            </TouchableOpacity>
          ) : null}
          <TouchableOpacity style={[styles.primaryButton, saving && styles.disabledButton]} onPress={saveUser} disabled={saving}>
            {saving ? <ActivityIndicator color="#fff" /> : (
              <Text style={styles.primaryButtonText}>{editingId ? 'Save Changes' : 'Create User'}</Text>
            )}
          </TouchableOpacity>
        </View>

        <View style={styles.listHeading}>
          <Text style={styles.cardTitle}>Accounts</Text>
          <TouchableOpacity onPress={loadUsers} accessibilityLabel="Refresh users">
            <Ionicons name="refresh" size={21} color={COLORS.primary} />
          </TouchableOpacity>
        </View>

        {loading ? <ActivityIndicator size="large" color={COLORS.primary} style={styles.loader} /> : null}
        {!loading && users.length === 0 ? (
          <View style={styles.card}><Text style={styles.mutedText}>No user accounts found.</Text></View>
        ) : null}
        {users.map(account => (
          <View key={account.user_id} style={styles.userCard}>
            <View style={styles.userHeader}>
              <View style={styles.userIdentity}>
                <Text style={styles.userName}>{account.full_name}</Text>
                <Text style={styles.username}>@{account.username}</Text>
              </View>
              <View style={[styles.statusBadge, account.is_active ? styles.activeBadge : styles.inactiveBadge]}>
                <Text style={[styles.statusText, account.is_active ? styles.activeText : styles.inactiveText]}>
                  {account.is_active ? 'Active' : 'Inactive'}
                </Text>
              </View>
            </View>
            <Text style={styles.roleText}>{account.role}</Text>
            {account.email ? <Text style={styles.mutedText}>{account.email}</Text> : null}
            <View style={styles.userActions}>
              <TouchableOpacity style={styles.secondaryButton} onPress={() => startEdit(account)}>
                <Ionicons name="create-outline" size={17} color={COLORS.primary} />
                <Text style={styles.secondaryButtonText}>Edit</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.secondaryButton, account.is_active ? styles.deactivateButton : styles.activateButton]}
                onPress={() => toggleAccount(account)}
                disabled={Number(account.user_id) === Number(user?.user_id)}
              >
                <Ionicons name={account.is_active ? 'person-remove-outline' : 'person-add-outline'} size={17} color={account.is_active ? COLORS.danger : COLORS.success} />
                <Text style={[styles.secondaryButtonText, account.is_active ? styles.dangerText : styles.greenText]}>
                  {account.is_active ? 'Deactivate' : 'Activate'}
                </Text>
              </TouchableOpacity>
            </View>
          </View>
        ))}
        <Text style={styles.footerNote}>Accounts are deactivated, not deleted, to preserve audit history.</Text>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.background },
  header: { paddingHorizontal: 20, paddingTop: 12, paddingBottom: 18, backgroundColor: COLORS.primary },
  headerTitle: { color: '#fff', fontSize: 22, fontWeight: '800' },
  headerSubtitle: { color: '#bfdbfe', fontSize: 12, marginTop: 3 },
  content: { padding: 16, paddingBottom: 36 },
  card: { backgroundColor: COLORS.card, borderRadius: 14, borderWidth: 1, borderColor: COLORS.border, padding: 16, marginBottom: 16 },
  cardHeadingRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 },
  cardTitle: { color: COLORS.text, fontSize: 17, fontWeight: '800' },
  cancelText: { color: COLORS.primary, fontSize: 13, fontWeight: '700' },
  label: { color: '#334155', fontSize: 13, fontWeight: '700', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 9, paddingHorizontal: 12, paddingVertical: 10, backgroundColor: '#fff', color: COLORS.text, fontSize: 15 },
  passwordInputWrap: { position: 'relative', justifyContent: 'center' },
  passwordInput: { paddingRight: 48 },
  passwordToggle: { position: 'absolute', right: 5, height: 42, width: 42, alignItems: 'center', justifyContent: 'center' },
  roleButton: { minHeight: 44, paddingHorizontal: 12, borderWidth: 1, borderColor: '#cbd5e1', borderRadius: 9, backgroundColor: '#fff', flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  roleButtonText: { color: COLORS.text, fontSize: 15 },
  roleOptions: { backgroundColor: '#fff', borderWidth: 1, borderColor: COLORS.border, borderRadius: 9, marginTop: 5, overflow: 'hidden' },
  roleOption: { minHeight: 42, paddingHorizontal: 12, flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', borderBottomWidth: 1, borderBottomColor: '#f1f5f9' },
  roleOptionText: { color: COLORS.text, fontSize: 14 },
  selectedRole: { color: COLORS.primary, fontWeight: '800' },
  activeToggle: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 14, marginBottom: 3 },
  activeToggleText: { color: COLORS.text, fontSize: 13, flex: 1 },
  primaryButton: { minHeight: 46, marginTop: 16, backgroundColor: COLORS.primary, borderRadius: 9, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 16 },
  primaryButtonText: { color: '#fff', fontSize: 15, fontWeight: '800' },
  disabledButton: { opacity: 0.65 },
  listHeading: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginHorizontal: 3, marginBottom: 10 },
  loader: { marginVertical: 24 },
  userCard: { backgroundColor: COLORS.card, borderWidth: 1, borderColor: COLORS.border, borderRadius: 13, padding: 15, marginBottom: 11 },
  userHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start', gap: 10 },
  userIdentity: { flex: 1 },
  userName: { color: COLORS.text, fontSize: 16, fontWeight: '800' },
  username: { color: COLORS.muted, fontSize: 13, marginTop: 2 },
  roleText: { color: COLORS.primary, fontSize: 13, fontWeight: '700', marginTop: 8 },
  mutedText: { color: COLORS.muted, fontSize: 13, marginTop: 5 },
  statusBadge: { paddingHorizontal: 9, paddingVertical: 4, borderRadius: 99 },
  activeBadge: { backgroundColor: COLORS.successBg },
  inactiveBadge: { backgroundColor: COLORS.dangerBg },
  statusText: { fontSize: 11, fontWeight: '800' },
  activeText: { color: COLORS.success },
  inactiveText: { color: COLORS.danger },
  userActions: { flexDirection: 'row', gap: 9, marginTop: 13 },
  secondaryButton: { borderWidth: 1, borderColor: COLORS.border, borderRadius: 8, minHeight: 38, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, paddingHorizontal: 11 },
  secondaryButtonText: { color: COLORS.primary, fontSize: 13, fontWeight: '700' },
  deactivateButton: { borderColor: '#fecaca' },
  activateButton: { borderColor: '#bbf7d0' },
  dangerText: { color: COLORS.danger },
  greenText: { color: COLORS.success },
  errorBanner: { color: '#991b1b', backgroundColor: COLORS.dangerBg, borderRadius: 9, padding: 12, marginBottom: 12, fontSize: 13 },
  successBanner: { color: COLORS.success, backgroundColor: COLORS.successBg, borderRadius: 9, padding: 12, marginBottom: 12, fontSize: 13 },
  errorText: { color: COLORS.danger, textAlign: 'center', marginBottom: 8 },
  emptyState: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 24 },
  footerNote: { color: COLORS.muted, fontSize: 12, lineHeight: 18, marginTop: 5, marginHorizontal: 3 },
});

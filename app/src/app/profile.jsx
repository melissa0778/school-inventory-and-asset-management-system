import { useState } from 'react';
import {
  ActivityIndicator,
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
import { useRouter } from 'expo-router';

import { useAuth } from '../context/AuthContext';
import { ENDPOINTS, post } from '../services/api';

const COLORS = {
  primary: '#1e3a8a',
  background: '#f1f5f9',
  card: '#ffffff',
  text: '#0f172a',
  muted: '#64748b',
  border: '#cbd5e1',
  danger: '#991b1b',
  dangerBg: '#fee2e2',
  success: '#166534',
  successBg: '#dcfce7',
};

export default function ProfileScreen() {
  const { user, updateUser } = useAuth();
  const router = useRouter();
  const [form, setForm] = useState({
    full_name: user?.full_name || '',
    email: user?.email || '',
    phone: user?.phone || '',
    password: '',
  });
  const [showPassword, setShowPassword] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const setField = (key, value) => setForm(current => ({ ...current, [key]: value }));
  const saveProfile = async () => {
    if (saving) return;
    setError('');
    setNotice('');
    if (!form.full_name.trim()) {
      setError('Please enter your full name.');
      return;
    }
    if (form.password && !/^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}$/.test(form.password)) {
      setError('Passwords must be 6–12 characters and contain both letters and numbers.');
      return;
    }

    setSaving(true);
    try {
      const updated = await post(ENDPOINTS.profileUpdate, {
        full_name: form.full_name.trim(),
        email: form.email.trim(),
        phone: form.phone.trim(),
        password: form.password,
      });
      await updateUser(updated);
      setForm(current => ({ ...current, password: '' }));
      setNotice('Your details have been updated.');
    } catch (e) {
      setError(e?.message || 'Could not update your details.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <StatusBar barStyle="light-content" backgroundColor={COLORS.primary} />
      <View style={styles.header}>
        <TouchableOpacity style={styles.backButton} onPress={() => router.back()} accessibilityLabel="Go back">
          <Ionicons name="arrow-back" size={22} color="#ffffff" />
        </TouchableOpacity>
        <View>
          <Text style={styles.title}>My Details</Text>
          <Text style={styles.subtitle}>Update your profile information</Text>
        </View>
      </View>

      <ScrollView contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
        <View style={styles.card}>
          <Text style={styles.label}>Username (cannot be changed)</Text>
          <TextInput style={[styles.input, styles.readOnly]} value={user?.username || ''} editable={false} />

          <Text style={styles.label}>Full Name</Text>
          <TextInput style={styles.input} value={form.full_name} onChangeText={value => setField('full_name', value)} maxLength={100} />

          <Text style={styles.label}>Email (optional)</Text>
          <TextInput
            style={styles.input}
            value={form.email}
            onChangeText={value => setField('email', value)}
            keyboardType="email-address"
            autoCapitalize="none"
            maxLength={254}
          />

          <Text style={styles.label}>Phone (optional)</Text>
          <TextInput
            style={styles.input}
            value={form.phone}
            onChangeText={value => setField('phone', value)}
            keyboardType="phone-pad"
            maxLength={30}
          />

          <Text style={styles.label}>New Password (6–12 letters and numbers; leave blank to keep current)</Text>
          <View style={styles.passwordInputWrap}>
            <TextInput
              style={[styles.input, styles.passwordInput]}
              value={form.password}
              onChangeText={value => setField('password', value)}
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

          {error ? <Text style={styles.error}>{error}</Text> : null}
          {notice ? <Text style={styles.notice}>{notice}</Text> : null}

          <TouchableOpacity style={[styles.saveButton, saving && styles.disabled]} onPress={saveProfile} disabled={saving}>
            {saving ? <ActivityIndicator color="#ffffff" /> : <Text style={styles.saveButtonText}>Save My Details</Text>}
          </TouchableOpacity>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.background },
  header: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingHorizontal: 18, paddingTop: 12, paddingBottom: 18, backgroundColor: COLORS.primary },
  backButton: { width: 38, height: 38, alignItems: 'center', justifyContent: 'center' },
  title: { color: '#ffffff', fontSize: 21, fontWeight: '800' },
  subtitle: { color: '#bfdbfe', fontSize: 12, marginTop: 2 },
  content: { padding: 16 },
  card: { backgroundColor: COLORS.card, borderWidth: 1, borderColor: '#e2e8f0', borderRadius: 14, padding: 17 },
  label: { color: '#334155', fontSize: 13, fontWeight: '700', marginTop: 12, marginBottom: 5 },
  input: { minHeight: 45, borderWidth: 1, borderColor: COLORS.border, borderRadius: 9, paddingHorizontal: 12, paddingVertical: 10, backgroundColor: '#ffffff', color: COLORS.text, fontSize: 15 },
  readOnly: { backgroundColor: '#f1f5f9', color: COLORS.muted },
  passwordInputWrap: { position: 'relative', justifyContent: 'center' },
  passwordInput: { paddingRight: 48 },
  passwordToggle: { position: 'absolute', right: 5, height: 42, width: 42, alignItems: 'center', justifyContent: 'center' },
  error: { color: COLORS.danger, backgroundColor: COLORS.dangerBg, borderRadius: 8, padding: 11, marginTop: 14, fontSize: 13 },
  notice: { color: COLORS.success, backgroundColor: COLORS.successBg, borderRadius: 8, padding: 11, marginTop: 14, fontSize: 13 },
  saveButton: { minHeight: 46, marginTop: 18, borderRadius: 9, backgroundColor: COLORS.primary, alignItems: 'center', justifyContent: 'center' },
  saveButtonText: { color: '#ffffff', fontSize: 15, fontWeight: '800' },
  disabled: { opacity: 0.65 },
});

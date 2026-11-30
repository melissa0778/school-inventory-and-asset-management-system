// src/app/welcome.jsx
// ------------------------------------------------------------------
// Mobile landing screen — modern school inventory system.
// Uses a light theme with green accents and diagonal stripes,
// mirroring the web landing page at front_end/index.php.
// ------------------------------------------------------------------

import { useState } from 'react';
import {
  Dimensions,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';

const { width: SCREEN_W } = Dimensions.get('window');
const IS_WIDE = SCREEN_W >= 720;

// Colour palette — matches the reference image
const C = {
  bg: '#f8fafb',
  white: '#ffffff',
  charcoal: '#1f2937',
  charcoalSoft: '#374151',
  grey: '#4b5563',
  greyLight: '#6b7280',
  border: '#e5e7eb',
  green: '#5ea817',
  greenDark: '#4a8b12',
  greenSoft: '#ecf7e0',
  greenSoftBorder: '#c5e2a8',
  greenText: '#3f7a0e',
};

export default function WelcomeScreen() {
  const router = useRouter();
  const [showAbout, setShowAbout] = useState(false);

  const FEATURES = [
    {
      icon: 'cube-outline',
      title: 'Asset Register',
      desc: 'Every computer, desk and piece of equipment, tracked.',
    },
    {
      icon: 'file-tray-full-outline',
      title: 'Stock Control',
      desc: 'Receive, issue and monitor consumables in real time.',
    },
    {
      icon: 'construct-outline',
      title: 'Maintenance',
      desc: 'Log repairs, services and inspections with full history.',
    },
    {
      icon: 'lock-closed-outline',
      title: 'Secure Access',
      desc: 'Role-based permissions for every staff member.',
    },
  ];

  return (
    <SafeAreaView style={styles.safe} edges={['top', 'bottom']}>
      <StatusBar barStyle="dark-content" backgroundColor={C.bg} />

      {/* Diagonal stripe background */}
      <View pointerEvents="none" style={styles.stripes} />

      <ScrollView
        contentContainerStyle={styles.scrollContent}
        showsVerticalScrollIndicator={false}
      >
        {/* -------- Top bar -------- */}
        <View style={styles.topbar}>
          <View style={styles.brand}>
            <Image
              source={require('@/assets/images/iams-logo.png')}
              style={styles.brandLogo}
              contentFit="contain"
              accessibilityLabel="School IAMS logo"
            />
            <View>
              <Text style={styles.brandName}>School IAMS</Text>
              <Text style={styles.brandTag}>Inventory &amp; Asset Management</Text>
            </View>
          </View>
        </View>

        {/* -------- Hero -------- */}
        <View style={styles.hero}>
          <View style={styles.eyebrow}>
            <View style={styles.eyebrowDot} />
            <Text style={styles.eyebrowText}>TRUSTED SCHOOL PLATFORM</Text>
          </View>

          <Text style={styles.heroTitle}>
            INVENTORY
          </Text>
          <Text style={[styles.heroTitle, styles.heroTitleAccent]}>
            MANAGEMENT
          </Text>
          <Text style={styles.heroSubtitle}>
            System for Schools
          </Text>

          <Text style={styles.heroLead}>
            Track every asset, manage consumable stock, schedule maintenance,
            and generate reports — all from one secure, easy-to-use platform.
          </Text>
        </View>

        {/* -------- Hero illustration -------- */}
        <View style={styles.heroImage}>
          <Image
            source={require('@/assets/images/hero-inventory.jpg')}
            style={styles.heroPhoto}
            contentFit="cover"
          />
          <View style={styles.heroImageGlow} />
        </View>

        {/* -------- Actions -------- */}
        <View style={styles.actions}>
          <TouchableOpacity
            style={styles.btnPrimary}
            onPress={() => router.push('/login')}
            activeOpacity={0.85}
          >
            <Text style={styles.btnPrimaryText}>Get Started</Text>
            <Ionicons name="arrow-forward" size={18} color={C.white} />
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.btnGhost}
            onPress={() => setShowAbout(v => !v)}
            activeOpacity={0.85}
          >
            <Ionicons
              name={showAbout ? 'chevron-up' : 'information-circle-outline'}
              size={16}
              color={C.charcoal}
            />
            <Text style={styles.btnGhostText}>
              {showAbout ? 'Hide Information' : 'Learn More'}
            </Text>
          </TouchableOpacity>
        </View>

        {/* -------- Features -------- */}
        <View style={styles.featuresGrid}>
          {FEATURES.map(f => (
            <View key={f.title} style={styles.featureCard}>
              <View style={styles.featureIcon}>
                <Ionicons name={f.icon} size={18} color={C.green} />
              </View>
              <Text style={styles.featureTitle}>{f.title}</Text>
              <Text style={styles.featureDesc}>{f.desc}</Text>
            </View>
          ))}
        </View>

        {/* -------- About (toggled) -------- */}
        {showAbout ? (
          <View style={styles.aboutCard}>
            <Text style={styles.aboutHeading}>About the system</Text>
            <Text style={styles.aboutText}>
              The School Inventory and Asset Management System keeps track of
              everything the school owns — computers, furniture, laboratory
              equipment, sports gear, vehicles and buildings — as well as
              consumable stock such as stationery and cleaning materials.
            </Text>
            <Text style={styles.aboutText}>
              It records purchases, tracks movements, schedules maintenance,
              calculates depreciation, and supports periodic physical
              verification and disposal of school property.
            </Text>
            <View style={styles.aboutBadge}>
              <Ionicons name="school-outline" size={13} color={C.green} />
              <Text style={styles.aboutBadgeText}>
                Nursery · Primary · Secondary
              </Text>
            </View>
          </View>
        ) : null}

        {/* -------- Footer -------- */}
        <View style={styles.footerWrap}>
          <Text style={styles.footer}>
            © {new Date().getFullYear()} School Inventory &amp; Asset Management System
          </Text>
          <Text style={styles.footerSub}>
            Built with PHP · MySQL · React Native
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

// ------------------------------------------------------------------
// Styles
// ------------------------------------------------------------------
const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: C.bg },

  // Diagonal stripe background layer
  stripes: {
    position: 'absolute',
    top: 0, left: 0, right: 0, bottom: 0,
    opacity: 0.5,
    // Simulated with thin rotated views (RN has no repeating-gradient)
    // — we just use a very light tinted rectangle instead.
    backgroundColor: 'rgba(229,231,235,0.18)',
  },

  scrollContent: {
    paddingHorizontal: 24,
    paddingBottom: 32,
  },

  // Top bar
  topbar: {
    paddingTop: 10,
    paddingBottom: 20,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  brand: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  brandLogo: { width: 56, height: 54 },
  brandName: {
    fontSize: 18, fontWeight: '800', color: C.charcoal,
    letterSpacing: -0.3,
  },
  brandTag: {
    fontSize: 11, color: C.greyLight, marginTop: 1,
    fontWeight: '500',
  },

  // Hero text
  hero: { marginTop: 8, marginBottom: 24 },

  eyebrow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    alignSelf: 'flex-start',
    backgroundColor: C.greenSoft,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
    marginBottom: 18,
  },
  eyebrowDot: {
    width: 6, height: 6, borderRadius: 3,
    backgroundColor: C.green,
  },
  eyebrowText: {
    color: C.greenText,
    fontSize: 10.5,
    fontWeight: '800',
    letterSpacing: 0.7,
  },

  heroTitle: {
    fontSize: IS_WIDE ? 52 : 38,
    fontWeight: '900',
    color: C.charcoal,
    letterSpacing: -1.2,
    lineHeight: IS_WIDE ? 56 : 42,
  },
  heroTitleAccent: {
    color: C.green,
  },
  heroSubtitle: {
    fontSize: IS_WIDE ? 26 : 20,
    fontWeight: '700',
    color: C.charcoalSoft,
    letterSpacing: -0.4,
    marginTop: 4,
    marginBottom: 16,
  },
  heroLead: {
    fontSize: 15,
    color: C.grey,
    lineHeight: 22,
    maxWidth: 520,
  },

  // Illustration block
  heroImage: {
    marginTop: 8,
    marginBottom: 28,
    height: IS_WIDE ? 260 : 200,
    borderRadius: 20,
    backgroundColor: C.greenSoft,
    alignItems: 'center',
    justifyContent: 'center',
    overflow: 'hidden',
    shadowColor: '#000',
    shadowOpacity: 0.08,
    shadowRadius: 24,
    shadowOffset: { width: 0, height: 12 },
    elevation: 3,
  },
  heroPhoto: {
    position: 'absolute',
    width: '100%',
    height: '100%',
  },
  heroImageGlow: {
    position: 'absolute',
    top: -60,
    right: -60,
    width: 220,
    height: 220,
    borderRadius: 110,
    backgroundColor: 'rgba(94,168,23,0.18)',
  },
  // Actions
  actions: {
    gap: 12,
    marginBottom: 28,
  },
  btnPrimary: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 10,
    backgroundColor: C.green,
    paddingVertical: 16,
    borderRadius: 12,
    shadowColor: C.green,
    shadowOpacity: 0.35,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 6 },
    elevation: 4,
  },
  btnPrimaryText: {
    color: C.white,
    fontSize: 16,
    fontWeight: '800',
    letterSpacing: 0.2,
  },
  btnGhost: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: C.white,
    borderWidth: 1.5,
    borderColor: C.border,
    paddingVertical: 14,
    borderRadius: 12,
  },
  btnGhostText: {
    color: C.charcoal,
    fontSize: 14,
    fontWeight: '700',
  },

  // Feature cards
  featuresGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    marginBottom: 20,
  },
  featureCard: {
    width: IS_WIDE ? '48.5%' : '100%',
    backgroundColor: C.white,
    borderWidth: 1,
    borderColor: C.border,
    borderRadius: 14,
    padding: 16,
    marginBottom: 12,
  },
  featureIcon: {
    width: 38, height: 38, borderRadius: 10,
    backgroundColor: C.greenSoft,
    alignItems: 'center', justifyContent: 'center',
    marginBottom: 10,
  },
  featureTitle: {
    fontSize: 14, fontWeight: '800',
    color: C.charcoal, marginBottom: 3,
  },
  featureDesc: {
    fontSize: 12.5, color: C.greyLight,
    lineHeight: 18,
  },

  // About card
  aboutCard: {
    backgroundColor: C.white,
    borderWidth: 1,
    borderColor: C.border,
    borderRadius: 14,
    padding: 18,
    marginBottom: 20,
  },
  aboutHeading: {
    fontSize: 15, fontWeight: '800',
    color: C.charcoal, marginBottom: 10,
  },
  aboutText: {
    fontSize: 13.5, color: C.grey,
    lineHeight: 21, marginBottom: 10,
  },
  aboutBadge: {
    flexDirection: 'row', alignItems: 'center',
    gap: 6, marginTop: 6,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: C.border,
  },
  aboutBadgeText: {
    color: C.greenText, fontSize: 11,
    fontWeight: '700', letterSpacing: 0.3,
  },

  // Footer
  footerWrap: {
    marginTop: 8,
    paddingTop: 20,
    borderTopWidth: 1,
    borderTopColor: C.border,
    alignItems: 'center',
  },
  footer: {
    fontSize: 11.5, color: C.greyLight,
    textAlign: 'center',
  },
  footerSub: {
    fontSize: 10.5, color: C.greyLight,
    textAlign: 'center', marginTop: 4,
    opacity: 0.75,
  },
});
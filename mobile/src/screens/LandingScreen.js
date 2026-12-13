import React from 'react';
import {
  StyleSheet,
  View,
  Text,
  ScrollView,
  TouchableOpacity,
  Image,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

// 4 Fitur Utama Aplikasi
const CORE_FEATURES = [
  {
    icon: 'git-compare-outline',
    color: '#6366f1',
    title: 'Barter Keahlian Peer-to-Peer',
    desc: 'Tukarkan keahlian yang kamu kuasai (Teach) dengan materi yang ingin kamu pelajari (Learn). Seluruh proses belajar berbasis gotong-royong ilmu tanpa transaksi uang.',
  },
  {
    icon: 'videocam-outline',
    color: '#34d399',
    title: 'Sesi Video Call Terstruktur (10–30 Menit)',
    desc: 'Pertemuan tatap muka langsung 1-on-1 berdurasi efisien. Menggunakan teknologi WebRTC peer-to-peer yang terenkripsi aman dan langsung antar perangkat.',
  },
  {
    icon: 'sparkles-outline',
    color: '#8b5cf6',
    title: 'SwapBot AI Facilitator',
    desc: 'Asisten cerdas di dalam ruang obrolan yang otomatis menyelaraskan jadwal, merangkum catatan materi penting, serta menjaga alokasi waktu bicara agar adil dan seimbang.',
  },
  {
    icon: 'flash-outline',
    color: '#f5b942',
    title: 'Arena Kuis Battle 1v1',
    desc: 'Uji pemahaman dan kecepatan berpikirmu melawan sesama pengguna dalam duel kuis 60 detik dengan bank soal adaptif berbasis AI.',
  },
];

// Alur Cara Kerja Aplikasi
const APP_STEPS = [
  {
    num: '1',
    title: 'Tentukan Keahlian',
    desc: 'Pilih skill yang bisa kamu ajarkan dan skill target yang ingin kamu pelajari di profilmu.',
  },
  {
    num: '2',
    title: 'Temukan Mitra Belajar',
    desc: 'Algoritma pencocokan membantu menemukan partner yang saling melengkapi kebutuhan belajarmu.',
  },
  {
    num: '3',
    title: 'Jadwalkan & Video Call',
    desc: 'Sepakati waktu pertemuan, buka ruang video call, dan bertukar ilmu dengan bimbingan SwapBot.',
  },
  {
    num: '4',
    title: 'Dapatkan XP & Naik Level',
    desc: 'Selesaikan sesi, berikan ulasan saling membangun, dan kumpulkan poin XP untuk meningkatkan level.',
  },
];

// Bidang Keahlian yang Tersedia (Umum, Mahasiswa, SMK, SMA, SMP, SD)
const SKILL_CATEGORIES = [
  { label: 'Umum & Keterampilan Praktis', count: '15 Skill', icon: 'cafe-outline', color: '#2fd8a0' },
  { label: 'Mahasiswa & Karir Profesional', count: '11 Skill', icon: 'code-slash-outline', color: '#7c5cff' },
  { label: 'Bahasa Asing & Komunikasi', count: '7 Skill', icon: 'language-outline', color: '#38bdf8' },
  { label: 'SMK (Sekolah Menengah Kejuruan)', count: '10 Skill', icon: 'construct-outline', color: '#f5b942' },
  { label: 'SMA / MA & UTBK-SNBT', count: '8 Skill', icon: 'flask-outline', color: '#ec4899' },
  { label: 'SMP / MTs (Menengah Pertama)', count: '7 Skill', icon: 'book-outline', color: '#a78bfa' },
  { label: 'SD / MI (Sekolah Dasar)', count: '8 Skill', icon: 'color-palette-outline', color: '#fb923c' },
];

export default function LandingScreen({
  onLogin,
  onRegister,
  onExplore,
  onBattle,
  onContinueAsGuest,
  onClose,
}) {
  const insets = useSafeAreaInsets();

  return (
    <View style={[styles.container, { paddingTop: insets.top }]}>
      <StatusBar style="light" />

      {/* ================= HEADER BAR ================= */}
      <View style={styles.headerBar}>
        <View style={styles.brandRow}>
          <Image
            source={require('../../assets/logo-light.png')}
            style={styles.brandLogo}
            resizeMode="contain"
          />
          <View>
            <Text style={styles.brandText}>
              Skill<Text style={styles.brandHighlight}>Swap</Text>
            </Text>
            <Text style={styles.brandTagline}>Informasi Platform</Text>
          </View>
        </View>

        <View style={styles.headerActions}>
          {onClose && (
            <TouchableOpacity
              style={styles.closeBtn}
              onPress={onClose}
              activeOpacity={0.7}
            >
              <Ionicons name="close" size={20} color="#94a3b8" />
            </TouchableOpacity>
          )}
          <TouchableOpacity
            style={styles.btnHeaderLogin}
            onPress={onLogin}
            activeOpacity={0.75}
          >
            <Text style={styles.btnHeaderLoginText}>Masuk</Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={styles.btnHeaderRegister}
            onPress={onRegister}
            activeOpacity={0.85}
          >
            <Text style={styles.btnHeaderRegisterText}>Daftar</Text>
          </TouchableOpacity>
        </View>
      </View>

      <ScrollView
        contentContainerStyle={styles.scrollContent}
        showsVerticalScrollIndicator={false}
      >
        {/* ================= HERO SECTION ================= */}
        <View style={styles.heroSection}>
          <View style={styles.heroGlowLeft} />
          <View style={styles.heroGlowRight} />

          <View style={styles.heroBadge}>
            <Ionicons name="sparkles" size={13} color="#2fd8a0" style={{ marginRight: 6 }} />
            <Text style={styles.heroBadgeText}>BARTER ILMU • UMUM HINGGA SD–MAHASISWA</Text>
          </View>

          <Text style={styles.heroTitle}>
            Tukar Keahlian,{' '}
            <Text style={{ color: '#a78bfa' }}>Tumbuh Bersama</Text> Tanpa Biaya
          </Text>

          <Text style={styles.heroDesc}>
            Platform edukasi peer-to-peer untuk Umum, Pelajar SD/SMP/SMA/SMK, hingga Mahasiswa &amp; Profesional. Belajar via video call 1-on-1, asisten AI, dan duel kuis interaktif.
          </Text>

          {/* Quick Stats Strip */}
          <View style={styles.statsStrip}>
            <View style={styles.statBox}>
              <Text style={[styles.statNum, { color: '#a78bfa' }]}>7</Text>
              <Text style={styles.statLbl}>Kategori</Text>
            </View>
            <View style={styles.statDivider} />
            <View style={styles.statBox}>
              <Text style={[styles.statNum, { color: '#2fd8a0' }]}>66+</Text>
              <Text style={styles.statLbl}>Keahlian</Text>
            </View>
            <View style={styles.statDivider} />
            <View style={styles.statBox}>
              <Text style={[styles.statNum, { color: '#f5b942' }]}>100%</Text>
              <Text style={styles.statLbl}>Bebas Biaya</Text>
            </View>
          </View>

          {/* Action Buttons */}
          <View style={styles.heroActionsCol}>
            <TouchableOpacity
              style={styles.btnPrimary}
              onPress={onRegister || onExplore}
              activeOpacity={0.88}
            >
              <Text style={styles.btnPrimaryText}>Mulai Bergabung Sekarang 🚀</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.btnSecondary}
              onPress={onContinueAsGuest || onExplore}
              activeOpacity={0.8}
            >
              <Ionicons name="compass-outline" size={17} color="#a5b4fc" style={{ marginRight: 6 }} />
              <Text style={styles.btnSecondaryText}>Jelajah Aplikasi (Mode Tamu)</Text>
            </TouchableOpacity>
          </View>
        </View>

        {/* ================= 4 FITUR UTAMA ================= */}
        <View style={styles.sectionWrap}>
          <Text style={styles.sectionHeading}>Fitur Utama Aplikasi</Text>
          <Text style={styles.sectionSub}>
            Empat pilar fungsional yang membentuk ekosistem pertukaran skill di platform:
          </Text>

          <View style={styles.featureList}>
            {CORE_FEATURES.map((item, idx) => (
              <View key={idx} style={styles.featureCard}>
                <View style={[styles.featureIconWrap, { backgroundColor: `${item.color}15` }]}>
                  <Ionicons name={item.icon} size={22} color={item.color} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.featureTitle}>{item.title}</Text>
                  <Text style={styles.featureDesc}>{item.desc}</Text>
                </View>
              </View>
            ))}
          </View>
        </View>

        {/* ================= CARA KERJA ================= */}
        <View style={styles.sectionWrap}>
          <Text style={styles.sectionHeading}>Bagaimana SkillSwap Bekerja</Text>
          <Text style={styles.sectionSub}>
            Alur sederhana dari pendaftaran hingga penyelesaian sesi pertukaran ilmu:
          </Text>

          <View style={styles.stepsCol}>
            {APP_STEPS.map((step, idx) => (
              <View key={idx} style={styles.stepCard}>
                <View style={styles.stepNumCircle}>
                  <Text style={styles.stepNumText}>{step.num}</Text>
                </View>
                <View style={{ flex: 1, marginLeft: 12 }}>
                  <Text style={styles.stepCardTitle}>{step.title}</Text>
                  <Text style={styles.stepCardDesc}>{step.desc}</Text>
                </View>
              </View>
            ))}
          </View>
        </View>

        {/* ================= KATEGORI KEAHLIAN ================= */}
        <View style={styles.sectionWrap}>
          <Text style={styles.sectionHeading}>Bidang Keahlian yang Tersedia</Text>
          <Text style={styles.sectionSub}>
            Katalog materi yang dapat diajarkan maupun dipelajari bersama pengguna lain:
          </Text>

          <View style={styles.categoryWrap}>
            {SKILL_CATEGORIES.map((cat, idx) => (
              <View key={idx} style={styles.catPillItem}>
                <Ionicons name={cat.icon} size={15} color={cat.color || '#a78bfa'} style={{ marginRight: 6 }} />
                <Text style={styles.catPillLabel}>{cat.label}</Text>
                <Text style={styles.catPillCount}>({cat.count})</Text>
              </View>
            ))}
          </View>
        </View>

        {/* ================= KEAMANAN & TEKNOLOGI ================= */}
        <View style={styles.sectionWrap}>
          <Text style={styles.sectionHeading}>Keamanan &amp; Standar Sistem</Text>
          <Text style={styles.sectionSub}>
            Fondasi teknis yang menjamin kenyamanan dan privasi pengguna:
          </Text>

          <View style={styles.securityGrid}>
            <View style={styles.securityItem}>
              <Ionicons name="shield-checkmark-outline" size={20} color="#34d399" style={{ marginBottom: 6 }} />
              <Text style={styles.securityItemTitle}>Privasi WebRTC Langsung</Text>
              <Text style={styles.securityItemDesc}>
                Panggilan video berjalan peer-to-peer antar browser/perangkat tanpa penyimpanan video di server.
              </Text>
            </View>

            <View style={styles.securityItem}>
              <Ionicons name="flame-outline" size={20} color="#f59e0b" style={{ marginBottom: 6 }} />
              <Text style={styles.securityItemTitle}>Gamifikasi &amp; Streak Harian</Text>
              <Text style={styles.securityItemDesc}>
                Menjaga kebiasaan belajar rutin dengan pelacakan streak, perolehan XP, dan koleksi lencana prestasi.
              </Text>
            </View>

            <View style={styles.securityItem}>
              <Ionicons name="server-outline" size={20} color="#6366f1" style={{ marginBottom: 6 }} />
              <Text style={styles.securityItemTitle}>Sinkronisasi Real-Time</Text>
              <Text style={styles.securityItemDesc}>
                Terhubung dengan backend Laravel 12 API yang menjamin konsistensi data antara versi website dan mobile.
              </Text>
            </View>

            <View style={styles.securityItem}>
              <Ionicons name="heart-outline" size={20} color="#ec4899" style={{ marginBottom: 6 }} />
              <Text style={styles.securityItemTitle}>100% Bebas Biaya</Text>
              <Text style={styles.securityItemDesc}>
                Platform murni berbasis barter ilmu. Tidak ada sistem langganan berbayar atau biaya tersembunyi.
              </Text>
            </View>
          </View>
        </View>

        {/* ================= CALL TO ACTION RINGKAS ================= */}
        <View style={styles.ctaCard}>
          <Text style={styles.ctaTitle}>Siap Memulai Pertukaran Keahlian?</Text>
          <Text style={styles.ctaSub}>
            Daftarkan diri secara gratis dan temukan mitra belajar yang tepat hari ini.
          </Text>

          <TouchableOpacity
            style={styles.btnCtaRegister}
            onPress={onRegister}
            activeOpacity={0.88}
          >
            <Text style={styles.btnCtaRegisterText}>Buat Akun Gratis 🚀</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.ctaLoginLink}
            onPress={onLogin}
            activeOpacity={0.7}
          >
            <Text style={styles.ctaLoginLinkText}>
              Sudah memiliki akun? <Text style={{ color: '#a78bfa', fontWeight: '800' }}>Masuk di sini ➔</Text>
            </Text>
          </TouchableOpacity>
        </View>

        {/* ================= FOOTER ================= */}
        <View style={styles.footerWrap}>
          <Text style={styles.footerBrand}>SkillSwap Mobile • Versi 2.1</Text>
          <Text style={styles.footerInfo}>
            React Native Expo SDK 58 &amp; Laravel 12 API Monorepo
          </Text>
          <Text style={styles.footerCopy}>
            SkillSwap Platform © 2026. Hak Cipta Dilindungi.
          </Text>
        </View>
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  scrollContent: {
    paddingBottom: 40,
  },

  // Header Bar
  headerBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: 'rgba(16, 11, 44, 0.96)',
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(124, 92, 255, 0.16)',
  },
  brandRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  brandLogo: {
    width: 28,
    height: 28,
  },
  brandText: {
    fontSize: 16,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.3,
  },
  brandHighlight: {
    color: '#a78bfa',
  },
  brandTagline: {
    fontSize: 9,
    color: '#64748b',
    fontWeight: '600',
  },
  headerActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  closeBtn: {
    padding: 6,
    marginRight: 2,
  },
  btnHeaderLogin: {
    paddingVertical: 6,
    paddingHorizontal: 12,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.18)',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
  },
  btnHeaderLoginText: {
    color: '#f8fafc',
    fontSize: 12,
    fontWeight: '700',
  },
  btnHeaderRegister: {
    paddingVertical: 7,
    paddingHorizontal: 15,
    borderRadius: 10,
    backgroundColor: '#7c5cff',
  },
  btnHeaderRegisterText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
  },

  // Hero Section
  heroSection: {
    paddingHorizontal: 20,
    paddingTop: 26,
    paddingBottom: 22,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(124, 92, 255, 0.14)',
    position: 'relative',
    overflow: 'hidden',
  },
  heroGlowLeft: {
    position: 'absolute',
    width: 220,
    height: 220,
    borderRadius: 110,
    backgroundColor: 'rgba(124, 92, 255, 0.16)',
    top: -90,
    left: -70,
  },
  heroGlowRight: {
    position: 'absolute',
    width: 180,
    height: 180,
    borderRadius: 90,
    backgroundColor: 'rgba(47, 216, 160, 0.1)',
    top: -40,
    right: -60,
  },
  heroBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.32)',
    paddingVertical: 5,
    paddingHorizontal: 11,
    borderRadius: 999,
    marginBottom: 14,
  },
  heroBadgeText: {
    color: '#2fd8a0',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  heroTitle: {
    fontSize: 24,
    fontWeight: '900',
    color: '#ffffff',
    lineHeight: 32,
    marginBottom: 10,
    letterSpacing: -0.4,
  },
  heroDesc: {
    fontSize: 13.5,
    color: '#b3aed8',
    lineHeight: 20.5,
    marginBottom: 18,
  },

  // Stats Strip
  statsStrip: {
    flexDirection: 'row',
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.24)',
    borderRadius: 16,
    paddingVertical: 13,
    alignItems: 'center',
    justifyContent: 'space-around',
    marginBottom: 18,
  },
  statBox: {
    alignItems: 'center',
    flex: 1,
  },
  statNum: {
    fontSize: 16,
    fontWeight: '900',
    marginBottom: 1,
  },
  statLbl: {
    color: '#94a3b8',
    fontSize: 10,
    fontWeight: '600',
  },
  statDivider: {
    width: 1,
    height: 22,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
  },

  // Hero Actions
  heroActionsCol: {
    gap: 10,
  },
  btnPrimary: {
    backgroundColor: '#7c5cff',
    paddingVertical: 14,
    borderRadius: 14,
    alignItems: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.4,
    shadowRadius: 8,
    elevation: 4,
  },
  btnPrimaryText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  btnSecondary: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.12)',
    paddingVertical: 12,
    borderRadius: 12,
  },
  btnSecondaryText: {
    color: '#cbd5e1',
    fontSize: 13,
    fontWeight: '700',
  },

  // Section Styles
  sectionWrap: {
    paddingHorizontal: 18,
    paddingTop: 24,
    paddingBottom: 6,
  },
  sectionHeading: {
    fontSize: 18,
    fontWeight: '900',
    color: '#ffffff',
    marginBottom: 4,
    letterSpacing: -0.2,
  },
  sectionSub: {
    fontSize: 12,
    color: '#94a3b8',
    lineHeight: 18,
    marginBottom: 16,
  },

  // Feature List
  featureList: {
    gap: 12,
  },
  featureCard: {
    flexDirection: 'row',
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.2)',
    borderRadius: 16,
    padding: 15,
    alignItems: 'flex-start',
  },
  featureIconWrap: {
    width: 40,
    height: 40,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 12,
    marginTop: 2,
  },
  featureTitle: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
    marginBottom: 4,
  },
  featureDesc: {
    color: '#94a3b8',
    fontSize: 12,
    lineHeight: 17,
  },

  // Steps
  stepsCol: {
    gap: 10,
  },
  stepCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(22, 29, 47, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 12,
    padding: 12,
  },
  stepNumCircle: {
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: 'rgba(99, 102, 241, 0.2)',
    borderWidth: 1,
    borderColor: '#6366f1',
    alignItems: 'center',
    justifyContent: 'center',
  },
  stepNumText: {
    color: '#a5b4fc',
    fontSize: 13,
    fontWeight: '900',
  },
  stepCardTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
    marginBottom: 2,
  },
  stepCardDesc: {
    color: '#94a3b8',
    fontSize: 11,
    lineHeight: 16,
  },

  // Category Wrap
  categoryWrap: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  catPillItem: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 999,
    paddingVertical: 7,
    paddingHorizontal: 12,
  },
  catPillLabel: {
    color: '#cbd5e1',
    fontSize: 11,
    fontWeight: '700',
  },
  catPillCount: {
    color: '#64748b',
    fontSize: 10,
    marginLeft: 4,
  },

  // Security Grid
  securityGrid: {
    gap: 10,
  },
  securityItem: {
    backgroundColor: 'rgba(22, 29, 47, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 12,
    padding: 12,
  },
  securityItemTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
    marginBottom: 2,
  },
  securityItemDesc: {
    color: '#94a3b8',
    fontSize: 11,
    lineHeight: 16,
  },

  // CTA Card
  ctaCard: {
    marginHorizontal: 16,
    marginTop: 20,
    marginBottom: 20,
    backgroundColor: '#130f2e',
    borderWidth: 1,
    borderColor: 'rgba(99, 102, 241, 0.35)',
    borderRadius: 16,
    padding: 18,
    alignItems: 'center',
  },
  ctaTitle: {
    fontSize: 16,
    fontWeight: '900',
    color: '#ffffff',
    textAlign: 'center',
    marginBottom: 6,
  },
  ctaSub: {
    color: '#94a3b8',
    fontSize: 12,
    textAlign: 'center',
    lineHeight: 17,
    marginBottom: 16,
    paddingHorizontal: 6,
  },
  btnCtaRegister: {
    width: '100%',
    backgroundColor: '#6366f1',
    paddingVertical: 12,
    borderRadius: 10,
    alignItems: 'center',
    marginBottom: 10,
  },
  btnCtaRegisterText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },
  ctaLoginLink: {
    paddingVertical: 4,
  },
  ctaLoginLinkText: {
    color: '#94a3b8',
    fontSize: 12,
  },

  // Footer
  footerWrap: {
    alignItems: 'center',
    paddingHorizontal: 20,
    paddingTop: 8,
  },
  footerBrand: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
    marginBottom: 2,
  },
  footerInfo: {
    color: '#64748b',
    fontSize: 10,
    textAlign: 'center',
    marginBottom: 3,
  },
  footerCopy: {
    color: '#475569',
    fontSize: 9,
    textAlign: 'center',
  },
});

import React from 'react';
import { View, Text, StyleSheet, ScrollView, TouchableOpacity, Image } from 'react-native';
import { currentUser } from '../config/api';

export default function HomeScreen({ onNavigate }) {
  const user = currentUser;
  const xpInCurrentLevel = user.xp % 100;

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      {/* Top Header */}
      <View style={styles.header}>
        <View style={styles.userRow}>
          <Image
            source={{ uri: user.avatar }}
            style={styles.avatar}
          />
          <View>
            <Text style={styles.greeting}>Halo kembali,</Text>
            <Text style={styles.userName}>{user.name}</Text>
          </View>
        </View>
        <View style={styles.headerBadges}>
          <View style={styles.levelBadge}>
            <Text style={styles.levelText}>Lvl {user.level}</Text>
          </View>
          <View style={styles.ratingBadge}>
            <Text style={styles.ratingText}>⭐ {user.rating.toFixed(1)}</Text>
          </View>
        </View>
      </View>

      {/* Streak Banner (Duolingo Style) */}
      <View style={styles.streakCard}>
        <View style={styles.streakIconWrap}>
          <Text style={styles.streakFireIcon}>🔥</Text>
        </View>
        <View style={styles.streakInfo}>
          <Text style={styles.streakCount}>{user.streak_count} Hari Runtutan Aktif!</Text>
          <Text style={styles.streakDesc}>
            Aktivitas swap dihitung lokal WIB. Pertahankan rutinitas belajarmu sebelum 3 hari kosong!
          </Text>
        </View>
      </View>

      {/* XP & Battle Tier Card */}
      <View style={styles.card}>
        <View style={styles.cardHeader}>
          <View>
            <Text style={styles.cardLabel}>PENGALAMAN &amp; TIER BATTLE</Text>
            <Text style={styles.xpText}>{user.xp} XP</Text>
          </View>
          <View style={styles.tierPill}>
            <Text style={styles.tierPillText}>Tier {user.xp_tier}</Text>
          </View>
        </View>

        {/* Level Progress Bar */}
        <View style={styles.progressContainer}>
          <View style={styles.progressBarBg}>
            <View style={[styles.progressBarFill, { width: `${xpInCurrentLevel}%` }]} />
          </View>
          <View style={styles.progressLabels}>
            <Text style={styles.progressSubtext}>Level {user.level}</Text>
            <Text style={styles.progressSubtext}>{xpInCurrentLevel}/100 XP menuju Level {user.level + 1}</Text>
          </View>
        </View>
      </View>

      {/* 1v1 Battle Arena Banner */}
      <TouchableOpacity
        style={styles.battleBanner}
        activeOpacity={0.88}
        onPress={() => onNavigate('battle')}
      >
        <View style={styles.battleBannerContent}>
          <View style={styles.battleTag}>
            <Text style={styles.battleTagText}>⚔️ ARENA 1v1 TERBUKA</Text>
          </View>
          <Text style={styles.battleTitle}>Tantang Lawan di Tier {user.xp_tier}!</Text>
          <Text style={styles.battleDesc}>
            Jawab soal buatan AI dalam 6 detik &amp; raih bonus kecepatan poin.
          </Text>
        </View>
        <View style={styles.battleArrow}>
          <Text style={styles.battleArrowText}>&rarr;</Text>
        </View>
      </TouchableOpacity>

      {/* Active Swap Card */}
      <View style={styles.card}>
        <View style={styles.sectionHeader}>
          <Text style={styles.sectionTitle}>Sesi Swap Berjalan</Text>
          <TouchableOpacity onPress={() => onNavigate('swaps')}>
            <Text style={styles.linkText}>Lihat Semua &rarr;</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.swapItem}>
          <View style={styles.swapPartnerRow}>
            <Text style={styles.partnerName}>Siti Nurhaliza</Text>
            <Text style={styles.swapBadgeOngoing}>Ongoing</Text>
          </View>
          <Text style={styles.swapExchange}>
            Kamu mengajar: <Text style={styles.boldText}>Laravel Framework</Text>
          </Text>
          <Text style={styles.swapExchange}>
            Siti mengajar: <Text style={styles.boldText}>Figma UI/UX Design</Text>
          </Text>
          <View style={styles.meetingScheduleBox}>
            <Text style={styles.meetingScheduleText}>
              📅 Jadwal Sesi 2: Besok, 14:00 WIB (Durasi 20 Menit)
            </Text>
          </View>
        </View>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#090d16' },
  content: { padding: 16, paddingBottom: 100 },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 20,
    marginTop: 10,
  },
  userRow: { flexDirection: 'row', alignItems: 'center' },
  avatar: { width: 48, height: 48, borderRadius: 24, marginRight: 12, borderWidth: 2, borderColor: '#6366f1' },
  greeting: { color: '#94a3b8', fontSize: 13, fontWeight: '500' },
  userName: { color: '#ffffff', fontSize: 18, fontWeight: '800' },
  headerBadges: { flexDirection: 'row', gap: 6 },
  levelBadge: { backgroundColor: '#4f46e5', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 12 },
  levelText: { color: '#ffffff', fontSize: 12, fontWeight: '700' },
  ratingBadge: { backgroundColor: 'rgba(251, 191, 36, 0.15)', paddingHorizontal: 8, paddingVertical: 4, borderRadius: 12 },
  ratingText: { color: '#fbbf24', fontSize: 12, fontWeight: '700' },

  streakCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(239, 68, 68, 0.12)',
    borderColor: 'rgba(239, 68, 68, 0.3)',
    borderWidth: 1,
    borderRadius: 16,
    padding: 14,
    marginBottom: 16,
  },
  streakIconWrap: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: 'rgba(239, 68, 68, 0.25)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 12,
  },
  streakFireIcon: { fontSize: 22 },
  streakInfo: { flex: 1 },
  streakCount: { color: '#f87171', fontSize: 16, fontWeight: '800' },
  streakDesc: { color: '#cbd5e1', fontSize: 11, marginTop: 2, lineHeight: 16 },

  card: {
    backgroundColor: '#161d2f',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 16,
    marginBottom: 16,
  },
  cardHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 12 },
  cardLabel: { color: '#94a3b8', fontSize: 10, fontWeight: '700', letterSpacing: 0.5 },
  xpText: { color: '#ffffff', fontSize: 24, fontWeight: '900', marginTop: 2 },
  tierPill: { backgroundColor: '#fbbf24', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 8 },
  tierPillText: { color: '#1e1b4b', fontWeight: '800', fontSize: 12 },

  progressContainer: { marginTop: 4 },
  progressBarBg: { height: 8, backgroundColor: 'rgba(255, 255, 255, 0.1)', borderRadius: 4, overflow: 'hidden' },
  progressBarFill: { height: '100%', backgroundColor: '#6366f1', borderRadius: 4 },
  progressLabels: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 6 },
  progressSubtext: { color: '#94a3b8', fontSize: 11 },

  battleBanner: {
    backgroundColor: '#312e81',
    borderRadius: 16,
    padding: 18,
    marginBottom: 16,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderWidth: 1,
    borderColor: '#6366f1',
  },
  battleBannerContent: { flex: 1, marginRight: 10 },
  battleTag: { backgroundColor: 'rgba(239, 68, 68, 0.3)', alignSelf: 'flex-start', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 6, marginBottom: 6 },
  battleTagText: { color: '#fca5a5', fontSize: 10, fontWeight: '800' },
  battleTitle: { color: '#ffffff', fontSize: 16, fontWeight: '800', marginBottom: 4 },
  battleDesc: { color: '#c7d2fe', fontSize: 11, lineHeight: 15 },
  battleArrow: { width: 36, height: 36, borderRadius: 18, backgroundColor: '#6366f1', justifyContent: 'center', alignItems: 'center' },
  battleArrowText: { color: '#ffffff', fontSize: 18, fontWeight: 'bold' },

  sectionHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 },
  sectionTitle: { color: '#ffffff', fontSize: 15, fontWeight: '700' },
  linkText: { color: '#818cf8', fontSize: 12, fontWeight: '600' },
  swapItem: { backgroundColor: 'rgba(255, 255, 255, 0.03)', padding: 12, borderRadius: 12, borderWidth: 1, borderColor: 'rgba(255, 255, 255, 0.05)' },
  swapPartnerRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 },
  partnerName: { color: '#ffffff', fontSize: 14, fontWeight: '700' },
  swapBadgeOngoing: { backgroundColor: 'rgba(52, 211, 153, 0.15)', color: '#34d399', fontSize: 10, fontWeight: '700', paddingHorizontal: 6, paddingVertical: 2, borderRadius: 4 },
  swapExchange: { color: '#94a3b8', fontSize: 12, marginBottom: 2 },
  boldText: { color: '#f8fafc', fontWeight: '600' },
  meetingScheduleBox: { marginTop: 8, backgroundColor: 'rgba(99, 102, 241, 0.1)', padding: 8, borderRadius: 8 },
  meetingScheduleText: { color: '#a5b4fc', fontSize: 11, fontWeight: '600' },
});

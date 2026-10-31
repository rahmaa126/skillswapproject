import React from 'react';
import { View, Text, StyleSheet, ScrollView, TouchableOpacity, Image, Alert } from 'react-native';
import { currentUser } from '../config/api';

const BADGES = [
  { id: 1, name: 'Streak 7 Hari', icon: '🔥', desc: 'Swap aktif 7 hari berturut-turut' },
  { id: 2, name: 'Battle Champion', icon: '🏆', desc: 'Menang 5x battle di Arena 1v1' },
  { id: 3, name: 'Top Mentor', icon: '⭐', desc: 'Rating 5.0 di 3 sesi berturut-turut' },
  { id: 4, name: 'Streak 30 Hari', icon: '⚡', desc: 'Terkunci (Perlu 30 hari aktif)' },
];

export default function ProfileScreen() {
  const user = currentUser;

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      {/* Profile Header */}
      <View style={styles.profileCard}>
        <Image source={{ uri: user.avatar }} style={styles.avatar} />
        <Text style={styles.name}>{user.name}</Text>
        <Text style={styles.username}>@{user.username} &bull; {user.email}</Text>

        <View style={styles.pillsRow}>
          <View style={styles.pillLevel}>
            <Text style={styles.pillLevelText}>Level {user.level}</Text>
          </View>
          <View style={styles.pillTier}>
            <Text style={styles.pillTierText}>Tier {user.xp_tier}</Text>
          </View>
          <View style={styles.pillStreak}>
            <Text style={styles.pillStreakText}>🔥 {user.streak_count} Hari</Text>
          </View>
        </View>

        <Text style={styles.bio}>
          Senior Backend Laravel enthusiast. Ingin belajar UI/UX Figma dan Bahasa Jepang.
        </Text>
      </View>

      {/* Badges Shelf */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>🏅 Koleksi Lencana (Badges)</Text>
        <View style={styles.badgesGrid}>
          {BADGES.map((b) => (
            <View key={b.id} style={styles.badgeItem}>
              <View style={styles.badgeIconWrap}>
                <Text style={{ fontSize: 24 }}>{b.icon}</Text>
              </View>
              <Text style={styles.badgeName}>{b.name}</Text>
              <Text style={styles.badgeDesc}>{b.desc}</Text>
            </View>
          ))}
        </View>
      </View>

      {/* XP & Swap History Overview */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>📊 Statistik &amp; Audit XP</Text>
        <View style={styles.statRow}>
          <Text style={styles.statLabel}>Total XP Terkumpul:</Text>
          <Text style={styles.statValueBold}>{user.xp} XP</Text>
        </View>
        <View style={styles.statRow}>
          <Text style={styles.statLabel}>Total Sesi Swap Berhasil:</Text>
          <Text style={styles.statValueBold}>{user.total_swaps} Sesi</Text>
        </View>
        <View style={styles.statRow}>
          <Text style={styles.statLabel}>Rating Rata-rata:</Text>
          <Text style={[styles.statValueBold, { color: '#fbbf24' }]}>⭐ {user.rating.toFixed(2)} / 5.00</Text>
        </View>
        <View style={styles.statRow}>
          <Text style={styles.statLabel}>Rekor Streak Terpanjang:</Text>
          <Text style={[styles.statValueBold, { color: '#f87171' }]}>🔥 {user.longest_streak} Hari</Text>
        </View>
      </View>

      {/* Network Server Info */}
      <View style={styles.serverCard}>
        <Text style={styles.serverLabel}>📡 SERVER REST API GATEWAY</Text>
        <Text style={styles.serverUrl}>http://192.168.1.7:8000/api/v1</Text>
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#090d16' },
  content: { padding: 16, paddingBottom: 100 },

  profileCard: { backgroundColor: '#161d2f', borderRadius: 20, padding: 20, alignItems: 'center', borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)', marginBottom: 16 },
  avatar: { width: 72, height: 72, borderRadius: 36, borderWidth: 3, borderColor: '#6366f1', marginBottom: 10 },
  name: { color: '#ffffff', fontSize: 18, fontWeight: '800' },
  username: { color: '#94a3b8', fontSize: 12, marginTop: 2, marginBottom: 10 },
  pillsRow: { flexDirection: 'row', gap: 6, marginBottom: 12 },
  pillLevel: { backgroundColor: '#4f46e5', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 12 },
  pillLevelText: { color: '#ffffff', fontSize: 11, fontWeight: '700' },
  pillTier: { backgroundColor: '#fbbf24', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 12 },
  pillTierText: { color: '#1e1b4b', fontSize: 11, fontWeight: '800' },
  pillStreak: { backgroundColor: 'rgba(239, 68, 68, 0.2)', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 12 },
  pillStreakText: { color: '#f87171', fontSize: 11, fontWeight: '700' },
  bio: { color: '#cbd5e1', fontSize: 12, textAlign: 'center', lineHeight: 18 },

  card: { backgroundColor: '#161d2f', borderRadius: 16, padding: 16, borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)', marginBottom: 16 },
  cardTitle: { color: '#ffffff', fontSize: 14, fontWeight: '700', marginBottom: 12 },
  badgesGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  badgeItem: { width: '48%', backgroundColor: 'rgba(255,255,255,0.03)', padding: 12, borderRadius: 12, alignItems: 'center', borderWidth: 1, borderColor: 'rgba(255,255,255,0.06)' },
  badgeIconWrap: { width: 44, height: 44, borderRadius: 22, backgroundColor: 'rgba(255,255,255,0.05)', justifyContent: 'center', alignItems: 'center', marginBottom: 6 },
  badgeName: { color: '#ffffff', fontSize: 12, fontWeight: '700', textAlign: 'center' },
  badgeDesc: { color: '#94a3b8', fontSize: 10, textAlign: 'center', marginTop: 2 },

  statRow: { flexDirection: 'row', justifyContent: 'space-between', paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: 'rgba(255,255,255,0.04)' },
  statLabel: { color: '#94a3b8', fontSize: 12 },
  statValueBold: { color: '#ffffff', fontSize: 12, fontWeight: '700' },

  serverCard: { backgroundColor: 'rgba(16, 185, 129, 0.08)', borderRadius: 12, padding: 12, borderWidth: 1, borderColor: 'rgba(16, 185, 129, 0.2)' },
  serverLabel: { color: '#34d399', fontSize: 10, fontWeight: '800', marginBottom: 2 },
  serverUrl: { color: '#ffffff', fontSize: 12, fontFamily: 'monospace' },
});

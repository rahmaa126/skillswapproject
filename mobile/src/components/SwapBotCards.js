import React, { useState } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  Modal,
  ScrollView,
  Alert,
  Image,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { apiService } from '../config/api';

/**
 * 1. Calendar Sync Card (Phase 1: Smart Scheduling)
 */
export function CalendarSyncCard({ payload, conversationId }) {
  const [synced, setSynced] = useState(false);
  const [loading, setLoading] = useState(false);

  const rawDate = payload?.scheduled_datetime_iso || '';
  let formattedDate = 'Waktu Belajar Disepakati';
  let formattedTime = '19:00 WIB';

  if (rawDate) {
    try {
      const d = new Date(rawDate);
      formattedDate = d.toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
      });
      formattedTime = d.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
      }) + ' WIB';
    } catch (e) { }
  }

  const handleSync = async () => {
    if (synced || loading) return;
    setLoading(true);
    try {
      await apiService.syncSwapBotSchedule(
        conversationId,
        rawDate || new Date().toISOString(),
        payload?.reminder_minutes_before || 15
      );
      setSynced(true);
      Alert.alert(
        'Jadwal Tersimpan! 📅',
        `Sesi belajar dijadwalkan pada ${formattedDate} (${formattedTime}). Pengingat otomatis disetel ${payload?.reminder_minutes_before || 15} menit sebelumnya.`
      );
    } catch (e) {
      Alert.alert('Gagal Menyinkronkan', 'Terjadi kendala saat menyimpan jadwal.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <View style={cardStyles.cardBox}>
      <View style={cardStyles.headerRow}>
        <View style={[cardStyles.iconCircle, { backgroundColor: 'rgba(47, 216, 160, 0.18)' }]}>
          <Ionicons name="calendar" size={16} color="#2fd8a0" />
        </View>
        <Text style={cardStyles.cardTitle}>Smart Schedule & Timezone Sync</Text>
      </View>

      <View style={cardStyles.datetimeRow}>
        <View style={cardStyles.dateBadge}>
          <Ionicons name="time-outline" size={13} color="#2fd8a0" style={{ marginRight: 4 }} />
          <Text style={cardStyles.datetimeText}>{formattedDate} • {formattedTime}</Text>
        </View>
      </View>

      <Text style={cardStyles.cardSubtext}>
        Pengingat otomatis {payload?.reminder_minutes_before || 15} menit sebelum sesi barter dimulai.
      </Text>

      <TouchableOpacity
        style={[cardStyles.actionBtn, synced && cardStyles.actionBtnSuccess]}
        onPress={handleSync}
        disabled={synced || loading}
        activeOpacity={0.8}
      >
        <Ionicons
          name={synced ? 'checkmark-circle' : 'notifications'}
          size={14}
          color={synced ? '#ffffff' : '#0c0822'}
          style={{ marginRight: 6 }}
        />
        <Text style={[cardStyles.actionBtnText, synced && { color: '#ffffff' }]}>
          {synced ? 'Jadwal Disinkronkan' : loading ? 'Menyimpan...' : 'Setel Pengingat Kalender'}
        </Text>
      </TouchableOpacity>
    </View>
  );
}

/**
 * 2. Resource Snippet Card (Phase 2: Learning Assistant)
 */
export function ResourceSnippetCard({ payload }) {
  const title = payload?.resource_title || 'Tips & Rumus Kilat Pembelajaran';
  const content = payload?.resource_content || '';

  return (
    <View style={cardStyles.cardBox}>
      <View style={cardStyles.headerRow}>
        <View style={[cardStyles.iconCircle, { backgroundColor: 'rgba(124, 92, 255, 0.2)' }]}>
          <Ionicons name="bulb" size={16} color="#a78bfa" />
        </View>
        <Text style={cardStyles.cardTitle}>{title}</Text>
      </View>

      {content ? (
        <View style={cardStyles.snippetBox}>
          <Text style={cardStyles.snippetText}>{content}</Text>
        </View>
      ) : null}

      <View style={cardStyles.tagRow}>
        <View style={cardStyles.tagPill}>
          <Ionicons name="sparkles" size={11} color="#a78bfa" style={{ marginRight: 4 }} />
          <Text style={cardStyles.tagText}>Rangkuman Instan SwapBot</Text>
        </View>
      </View>
    </View>
  );
}

/**
 * 3. Summary & Complete Card (Phase 3: Key Takeaways & Completion)
 */
export function SummaryAndCompleteCard({ payload, onOpenRating }) {
  const takeaways = payload?.final_key_takeaways || [];

  return (
    <View style={cardStyles.cardBox}>
      <View style={cardStyles.headerRow}>
        <View style={[cardStyles.iconCircle, { backgroundColor: 'rgba(236, 72, 153, 0.2)' }]}>
          <Ionicons name="ribbon" size={16} color="#f472b6" />
        </View>
        <Text style={cardStyles.cardTitle}>Rangkuman Materi & Selesaikan Sesi</Text>
      </View>

      <Text style={cardStyles.sectionHeader}>POIN ILMU YANG DIPELAJARI:</Text>
      <View style={cardStyles.takeawaysCol}>
        {takeaways.length > 0 ? (
          takeaways
            .filter((point) => typeof point === 'string' && !point.includes('{"') && !point.includes('action_triggered'))
            .map((point, idx) => (
              <View key={idx} style={cardStyles.takeawayRow}>
                <Ionicons name="checkmark-circle" size={15} color="#2fd8a0" style={{ marginRight: 6, marginTop: 1 }} />
                <Text style={cardStyles.takeawayText}>{point.replace(/^[•\s]+/, '')}</Text>
              </View>
            ))
        ) : (
          <Text style={cardStyles.cardSubtext}>Diskusi materi berjalan intensif dan konstruktif.</Text>
        )}
      </View>

      <TouchableOpacity
        style={[cardStyles.actionBtn, { backgroundColor: '#7c5cff' }]}
        onPress={onOpenRating}
        activeOpacity={0.8}
      >
        <Ionicons name="star" size={14} color="#ffffff" style={{ marginRight: 6 }} />
        <Text style={[cardStyles.actionBtnText, { color: '#ffffff' }]}>
          Selesaikan Sesi & Beri Rating
        </Text>
      </TouchableOpacity>
    </View>
  );
}

/**
 * 4. Gamification & Battle Bridge Card (Phase 3: Post-Rating + 1v1 Battle)
 */
export function GamificationAndBattleCard({ payload, onNavigateBattle }) {
  const xp = payload?.xp_awarded || 150;
  const badges = payload?.awarded_badges || [];
  const battleTopic = payload?.cta_battle_topic || 'Keahlian Barter';

  return (
    <View style={cardStyles.cardBox}>
      <View style={cardStyles.headerRow}>
        <View style={[cardStyles.iconCircle, { backgroundColor: 'rgba(245, 158, 11, 0.2)' }]}>
          <Ionicons name="trophy" size={16} color="#fbbf24" />
        </View>
        <Text style={cardStyles.cardTitle}>Sesi Swap Berhasil Diselesaikan! 🎉</Text>
      </View>

      <View style={cardStyles.rewardBanner}>
        <View style={cardStyles.xpCircle}>
          <Text style={cardStyles.xpValue}>+{xp}</Text>
          <Text style={cardStyles.xpUnit}>XP</Text>
        </View>
        <View style={{ flex: 1, marginLeft: 12 }}>
          <Text style={cardStyles.rewardTitle}>Bonus Barter Keahlian</Text>
          <Text style={cardStyles.rewardDesc}>XP telah ditambahkan ke profil kedua pembelajar!</Text>
        </View>
      </View>

      {badges.length > 0 && (
        <View style={{ marginTop: 10 }}>
          <Text style={cardStyles.sectionHeader}>BADGE APRESIASI SWAPBOT:</Text>
          <View style={cardStyles.badgeListRow}>
            {badges.map((b, idx) => (
              <View key={idx} style={cardStyles.badgePill}>
                <Ionicons name="medal" size={13} color="#fbbf24" style={{ marginRight: 5 }} />
                <Text style={cardStyles.badgeText}>{b.user}: <Text style={{ fontWeight: '800' }}>{b.badge_name}</Text></Text>
              </View>
            ))}
          </View>
        </View>
      )}

      <TouchableOpacity
        style={[cardStyles.actionBtn, { backgroundColor: '#ec4899', marginTop: 12 }]}
        onPress={() => onNavigateBattle && onNavigateBattle(battleTopic)}
        activeOpacity={0.8}
      >
        <Ionicons name="flash" size={14} color="#ffffff" style={{ marginRight: 6 }} />
        <Text style={[cardStyles.actionBtnText, { color: '#ffffff' }]}>
          Uji di Skill Battle 1v1 ({battleTopic})
        </Text>
      </TouchableOpacity>
    </View>
  );
}

/**
 * 5. Battle Challenge Invitation Card (1v1 AI-crafted Quiz Duel)
 */
export function BattleChallengeInvitationCard({
  payload,
  conversationId,
  currentUserId,
  onRespondBattle,
  onLaunchBattle,
}) {
  const [loading, setLoading] = useState(false);
  const battleId = payload?.battle_id || 0;
  const status = payload?.status || 'pending';
  const isChallenger = (payload?.challenger_id == currentUserId);
  const p1Agreed = payload?.player1_agreed !== undefined ? Boolean(payload.player1_agreed) : (status === 'active' || status === 'finished');
  const p2Agreed = payload?.player2_agreed !== undefined ? Boolean(payload.player2_agreed) : (status === 'active' || status === 'finished');
  const iAgreed = isChallenger ? p1Agreed : p2Agreed;
  const timeLimitRound = payload?.time_limit_per_round || 60;

  const handleAction = async (action) => {
    if (loading) return;
    setLoading(true);
    if (onRespondBattle) {
      await onRespondBattle(battleId, action);
    }
    setLoading(false);
  };

  return (
    <View style={[cardStyles.cardBox, { borderColor: 'rgba(124, 92, 255, 0.4)' }]}>
      {/* Header */}
      <View style={cardStyles.headerRow}>
        <View style={[cardStyles.iconCircle, { backgroundColor: 'rgba(251, 191, 36, 0.2)' }]}>
          <Ionicons name="flash" size={16} color="#fbbf24" />
        </View>
        <Text style={cardStyles.cardTitle}>Arena Duel 1v1 Tantangan AI</Text>
        <View style={[
          cardStyles.battleStatusBadge,
          status === 'active' && { backgroundColor: 'rgba(47, 216, 160, 0.15)', borderColor: 'rgba(47, 216, 160, 0.35)' },
          status === 'finished' && { backgroundColor: 'rgba(124, 92, 255, 0.2)', borderColor: 'rgba(124, 92, 255, 0.45)' },
          status === 'cancelled' && { backgroundColor: 'rgba(239, 68, 68, 0.15)', borderColor: 'rgba(239, 68, 68, 0.35)' },
        ]}>
          <Text style={[
            cardStyles.battleStatusBadgeText,
            status === 'active' && { color: '#2fd8a0' },
            status === 'finished' && { color: '#c4b5fd' },
            status === 'cancelled' && { color: '#f87171' },
          ]}>
            {status === 'pending' ? 'Menunggu Persetujuan' : status === 'active' ? 'Battle Aktif' : status === 'finished' ? 'Selesai' : 'Dibatalkan'}
          </Text>
        </View>
      </View>

      {/* VS Banner */}
      <View style={cardStyles.battleVsBanner}>
        <View style={cardStyles.fighterCol}>
          <Image
            source={{ uri: payload?.challenger_avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}
            style={cardStyles.fighterAvatar}
          />
          <Text style={cardStyles.fighterName} numberOfLines={1}>{payload?.challenger_name || 'Player 1'}</Text>
          <Text style={cardStyles.fighterSkill} numberOfLines={1}>{payload?.challenger_skill || 'Skill'}</Text>
          <Text style={{ fontSize: 10, fontWeight: '700', marginTop: 3, color: p1Agreed ? '#2fd8a0' : '#fbbf24' }}>
            {p1Agreed ? '✓ Setuju' : '⏳ Belum Setuju'}
          </Text>
        </View>

        <View style={cardStyles.battleVsBadge}>
          <Text style={cardStyles.battleVsBadgeText}>VS</Text>
        </View>

        <View style={cardStyles.fighterCol}>
          <Image
            source={{ uri: payload?.opponent_avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}
            style={cardStyles.fighterAvatar}
          />
          <Text style={cardStyles.fighterName} numberOfLines={1}>{payload?.opponent_name || 'Player 2'}</Text>
          <Text style={cardStyles.fighterSkill} numberOfLines={1}>{payload?.opponent_skill || 'Skill'}</Text>
          <Text style={{ fontSize: 10, fontWeight: '700', marginTop: 3, color: p2Agreed ? '#2fd8a0' : '#fbbf24' }}>
            {p2Agreed ? '✓ Setuju' : '⏳ Belum Setuju'}
          </Text>
        </View>
      </View>

      {/* Meta info */}
      <View style={cardStyles.battleMetaBox}>
        <View style={{ flexDirection: 'row', alignItems: 'center', marginBottom: 3 }}>
          <Ionicons name="layers" size={13} color="#a78bfa" style={{ marginRight: 5 }} />
          <Text style={cardStyles.battleMetaText}>
            <Text style={{ fontWeight: '700', color: '#fff' }}>Soal Campuran: </Text>
            {(payload?.mixed_categories || []).join(' + ')}
          </Text>
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center' }}>
          <Ionicons name="stopwatch" size={13} color="#2fd8a0" style={{ marginRight: 5 }} />
          <Text style={cardStyles.battleMetaText}>
            <Text style={{ fontWeight: '700', color: '#fff' }}>Aturan: </Text>
            {timeLimitRound} Detik / Soal • Penilaian XP &amp; Kecepatan
          </Text>
        </View>
      </View>

      {/* Action Buttons depending on mutual consent */}
      {status === 'pending' && (
        !iAgreed ? (
          <View style={{ flexDirection: 'row', gap: 8, marginTop: 10 }}>
            <TouchableOpacity
              style={[cardStyles.actionBtn, { flex: 1, backgroundColor: '#10b981' }]}
              onPress={() => handleAction('accept')}
              disabled={loading}
            >
              <Ionicons name="checkmark" size={16} color="#fff" style={{ marginRight: 4 }} />
              <Text style={[cardStyles.actionBtnText, { color: '#fff' }]}>Setuju Battle</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={[cardStyles.actionBtn, { flex: 1, backgroundColor: 'rgba(239, 68, 68, 0.2)', borderWidth: 1, borderColor: 'rgba(239, 68, 68, 0.4)' }]}
              onPress={() => handleAction('reject')}
              disabled={loading}
            >
              <Ionicons name="close" size={16} color="#f87171" style={{ marginRight: 4 }} />
              <Text style={[cardStyles.actionBtnText, { color: '#f87171' }]}>Tolak</Text>
            </TouchableOpacity>
          </View>
        ) : (
          <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 10 }}>
            <Text style={{ color: '#2fd8a0', fontSize: 11, fontWeight: '700', flex: 1, marginRight: 8 }}>
              ✓ Kamu sudah setuju! Menunggu partner...
            </Text>
            <TouchableOpacity
              style={{ backgroundColor: 'rgba(239, 68, 68, 0.2)', paddingHorizontal: 10, paddingVertical: 5, borderRadius: 8 }}
              onPress={() => handleAction('reject')}
            >
              <Text style={{ color: '#f87171', fontSize: 11, fontWeight: '700' }}>Batalkan</Text>
            </TouchableOpacity>
          </View>
        )
      )}

      {status === 'active' && (
        <TouchableOpacity
          style={[cardStyles.actionBtn, { backgroundColor: '#7c5cff', marginTop: 10 }]}
          onPress={() => onLaunchBattle && onLaunchBattle(battleId, payload)}
        >
          <Ionicons name="game-controller" size={16} color="#fff" style={{ marginRight: 5 }} />
          <Text style={[cardStyles.actionBtnText, { color: '#fff' }]}>KEDUANYA SETUJU • MULAI BATTLE ⚔️</Text>
        </TouchableOpacity>
      )}

      {status === 'finished' && (
        <View style={{ marginTop: 8, padding: 8, backgroundColor: 'rgba(47, 216, 160, 0.12)', borderWidth: 1, borderColor: 'rgba(47, 216, 160, 0.35)', borderRadius: 8, alignItems: 'center' }}>
          <Text style={{ color: '#2fd8a0', fontSize: 11, fontWeight: '700', textAlign: 'center' }}>
            🏆 Pemenang: {payload?.winner_name || 'Selesai'} ({payload?.player1_score || 0} XP vs {payload?.player2_score || 0} XP)
          </Text>
        </View>
      )}

      {status === 'cancelled' && (
        <View style={{ marginTop: 8, padding: 6, backgroundColor: 'rgba(239, 68, 68, 0.1)', borderRadius: 8, alignItems: 'center' }}>
          <Text style={{ color: '#f87171', fontSize: 11 }}>❌ Tantangan dibatalkan (salah satu pengguna menolak duel).</Text>
        </View>
      )}
    </View>
  );
}

/**
 * 6. Floating Notes Bottom Sheet Modal (Catatan Materi AI SwapBot)
 */
export function SwapBotNotesModal({ visible, notes, onClose }) {
  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={modalStyles.overlay}>
        <View style={modalStyles.sheetContainer}>
          <View style={modalStyles.sheetHeader}>
            <View style={{ flexDirection: 'row', alignItems: 'center' }}>
              <View style={modalStyles.headerIconCircle}>
                <Ionicons name="document-text" size={16} color="#2fd8a0" />
              </View>
              <div>
                <Text style={modalStyles.title}>Catatan Materi AI</Text>
                <Text style={modalStyles.subtitle}>Dirangkum otomatis oleh SwapBot</Text>
              </div>
            </View>
            <TouchableOpacity onPress={onClose} style={modalStyles.closeBtn}>
              <Ionicons name="close" size={20} color="#94a3b8" />
            </TouchableOpacity>
          </View>

          <ScrollView style={modalStyles.scrollBody} contentContainerStyle={{ paddingBottom: 20 }}>
            {notes && notes.length > 0 ? (
              notes.map((note, idx) => (
                <View key={idx} style={modalStyles.noteCard}>
                  <View style={modalStyles.noteIdx}>
                    <Text style={modalStyles.noteIdxText}>{idx + 1}</Text>
                  </View>
                  <Text style={modalStyles.noteText}>{note}</Text>
                </View>
              ))
            ) : (
              <View style={modalStyles.emptyWrap}>
                <Ionicons name="sparkles" size={32} color="#64748b" style={{ marginBottom: 8 }} />
                <Text style={modalStyles.emptyText}>Belum ada poin materi terdeteksi.</Text>
                <Text style={modalStyles.emptySubtext}>
                  SwapBot akan mencatat poin ilmu secara otomatis seiring obrolan berlangsung.
                </Text>
              </View>
            )}
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

/**
 * 6. Master SwapBot Chat Message Bubble Component
 */
export default function SwapBotMessageItem({
  message,
  conversationId,
  currentUserId,
  onOpenRating,
  onNavigateBattle,
  onRespondBattle,
  onLaunchBattle,
}) {
  let att = message?.attachment;
  const rawText = message?.text || message?.message || message?.body || '';
  if (!att && typeof rawText === 'string' && rawText.trim().startsWith('{')) {
    try {
      att = JSON.parse(rawText);
    } catch (e) {
      att = null;
    }
  }

  const payload = att?.ui_component?.payload || message?.attachment?.ui_component?.payload || message?.attachment?.payload || {};
  const uiType = att?.ui_component?.type || message?.attachment?.ui_component?.type || message?.attachment?.type || 'NONE';

  let displayText = att?.message || att?.chat_message || '';
  if (!displayText) {
    if (typeof rawText === 'string' && rawText.trim().startsWith('{')) {
      try {
        const parsed = JSON.parse(rawText);
        displayText = parsed.message || parsed.chat_message || '';
      } catch (e) {
        displayText = rawText;
      }
    } else {
      displayText = rawText;
    }
  }

  return (
    <View style={styles.botRowWrap}>
      {/* Bot Header Pill */}
      <View style={styles.botHeaderPill}>
        <View style={styles.botAvatarCircle}>
          <Ionicons name="sparkles" size={13} color="#0c0822" />
        </View>
        <Text style={styles.botHeaderName}>SwapBot</Text>
        <View style={styles.aiBadge}>
          <Text style={styles.aiBadgeText}>AI FACILITATOR</Text>
        </View>
        <Text style={styles.botTime}>{message.time || 'Baru saja'}</Text>
      </View>

      {/* Main Bot Bubble */}
      <View style={styles.botBubble}>
        <Text style={styles.botMsgText}>{displayText}</Text>

        {/* Embedded Dynamic Interactive Component */}
        {uiType === 'CALENDAR_SYNC_CARD' && (
          <CalendarSyncCard payload={payload} conversationId={conversationId} />
        )}
        {uiType === 'RESOURCE_SNIPPET_CARD' && (
          <ResourceSnippetCard payload={payload} />
        )}
        {uiType === 'SUMMARY_AND_COMPLETE_CARD' && (
          <SummaryAndCompleteCard payload={payload} onOpenRating={onOpenRating} />
        )}
        {uiType === 'GAMIFICATION_AND_BATTLE_CARD' && (
          <GamificationAndBattleCard payload={payload} onNavigateBattle={onNavigateBattle} />
        )}
        {uiType === 'BATTLE_CHALLENGE_INVITATION_CARD' && (
          <BattleChallengeInvitationCard
            payload={payload}
            conversationId={conversationId}
            currentUserId={currentUserId}
            onRespondBattle={onRespondBattle}
            onLaunchBattle={onLaunchBattle}
          />
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  botRowWrap: {
    marginVertical: 10,
    paddingHorizontal: 12,
  },
  botHeaderPill: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 6,
    paddingLeft: 4,
  },
  botAvatarCircle: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: '#2fd8a0',
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 6,
  },
  botHeaderName: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
    marginRight: 6,
  },
  aiBadge: {
    backgroundColor: 'rgba(124, 92, 255, 0.25)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.5)',
    borderRadius: 6,
    paddingHorizontal: 5,
    paddingVertical: 1,
    marginRight: 8,
  },
  aiBadgeText: {
    color: '#c4b5fd',
    fontSize: 9,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  botTime: {
    color: '#64748b',
    fontSize: 10,
  },
  botBubble: {
    backgroundColor: '#161233',
    borderRadius: 18,
    borderTopLeftRadius: 4,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    padding: 14,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.15,
    shadowRadius: 10,
    elevation: 3,
  },
  botMsgText: {
    color: '#f1f5f9',
    fontSize: 14,
    lineHeight: 20,
    fontWeight: '500',
  },
});

const cardStyles = StyleSheet.create({
  cardBox: {
    marginTop: 12,
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 12,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 8,
  },
  iconCircle: {
    width: 28,
    height: 28,
    borderRadius: 14,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 8,
  },
  cardTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
    flex: 1,
  },
  datetimeRow: {
    marginVertical: 4,
  },
  dateBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.1)',
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 5,
    alignSelf: 'flex-start',
  },
  datetimeText: {
    color: '#2fd8a0',
    fontSize: 12,
    fontWeight: '700',
  },
  cardSubtext: {
    color: '#94a3b8',
    fontSize: 11,
    lineHeight: 16,
    marginTop: 4,
  },
  sectionHeader: {
    color: '#94a3b8',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.8,
    marginTop: 6,
    marginBottom: 4,
  },
  snippetBox: {
    backgroundColor: '#0c0822',
    borderRadius: 10,
    borderLeftWidth: 3,
    borderLeftColor: '#7c5cff',
    padding: 10,
    marginVertical: 6,
  },
  snippetText: {
    color: '#cbd5e1',
    fontSize: 12,
    lineHeight: 18,
    fontFamily: 'monospace',
  },
  tagRow: {
    flexDirection: 'row',
    marginTop: 4,
  },
  tagPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  tagText: {
    color: '#c4b5fd',
    fontSize: 10,
    fontWeight: '600',
  },
  takeawaysCol: {
    marginVertical: 4,
  },
  takeawayRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    marginVertical: 3,
  },
  takeawayText: {
    color: '#e2e8f0',
    fontSize: 12,
    flex: 1,
    lineHeight: 17,
  },
  rewardBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 158, 11, 0.1)',
    borderWidth: 1,
    borderColor: 'rgba(245, 158, 11, 0.3)',
    borderRadius: 12,
    padding: 10,
    marginVertical: 6,
  },
  xpCircle: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: '#fbbf24',
    alignItems: 'center',
    justifyContent: 'center',
  },
  xpValue: {
    color: '#0c0822',
    fontSize: 13,
    fontWeight: '900',
    lineHeight: 14,
  },
  xpUnit: {
    color: '#0c0822',
    fontSize: 9,
    fontWeight: '800',
  },
  rewardTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },
  rewardDesc: {
    color: '#cbd5e1',
    fontSize: 11,
  },
  badgeListRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
    marginTop: 4,
  },
  badgePill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 8,
    paddingHorizontal: 8,
    paddingVertical: 4,
  },
  badgeText: {
    color: '#e2e8f0',
    fontSize: 11,
  },
  actionBtn: {
    backgroundColor: '#2fd8a0',
    borderRadius: 10,
    paddingVertical: 9,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 10,
  },
  actionBtnSuccess: {
    backgroundColor: 'rgba(47, 216, 160, 0.2)',
    borderWidth: 1,
    borderColor: '#2fd8a0',
  },
  actionBtnText: {
    color: '#0c0822',
    fontSize: 12,
    fontWeight: '800',
  },

  // 1v1 Battle Invitation Card Styles
  battleStatusBadge: {
    backgroundColor: 'rgba(245, 158, 11, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(245, 158, 11, 0.35)',
    paddingHorizontal: 7,
    paddingVertical: 2,
    borderRadius: 8,
  },
  battleStatusBadgeText: {
    color: '#fbbf24',
    fontSize: 10,
    fontWeight: '700',
  },
  battleVsBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: 'rgba(0, 0, 0, 0.25)',
    borderRadius: 12,
    padding: 10,
    marginVertical: 8,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.05)',
  },
  fighterCol: {
    flex: 1,
    alignItems: 'center',
  },
  fighterAvatar: {
    width: 38,
    height: 38,
    borderRadius: 19,
    borderWidth: 1.5,
    borderColor: '#7c5cff',
    marginBottom: 4,
  },
  fighterName: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '700',
  },
  fighterSkill: {
    color: '#2fd8a0',
    fontSize: 10,
    fontWeight: '600',
  },
  battleVsBadge: {
    backgroundColor: 'rgba(236, 72, 153, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(236, 72, 153, 0.35)',
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 8,
    marginHorizontal: 8,
  },
  battleVsBadgeText: {
    color: '#ec4899',
    fontSize: 12,
    fontWeight: '900',
  },
  battleMetaBox: {
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderRadius: 8,
    padding: 8,
    marginTop: 4,
  },
  battleMetaText: {
    color: '#cbd5e1',
    fontSize: 11,
    lineHeight: 16,
  },
});

const modalStyles = StyleSheet.create({
  overlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.65)',
    justifyContent: 'flex-end',
  },
  sheetContainer: {
    backgroundColor: '#130f2e',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    maxHeight: '80%',
    padding: 20,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
  },
  sheetHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 16,
    paddingBottom: 12,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
  },
  headerIconCircle: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 10,
  },
  title: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  subtitle: {
    color: '#94a3b8',
    fontSize: 11,
  },
  closeBtn: {
    padding: 6,
  },
  scrollBody: {
    maxHeight: 400,
  },
  noteCard: {
    flexDirection: 'row',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderRadius: 12,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    padding: 12,
    marginBottom: 8,
  },
  noteIdx: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: 'rgba(124, 92, 255, 0.3)',
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 10,
    marginTop: 1,
  },
  noteIdxText: {
    color: '#c4b5fd',
    fontSize: 11,
    fontWeight: '800',
  },
  noteText: {
    color: '#e2e8f0',
    fontSize: 13,
    lineHeight: 19,
    flex: 1,
  },
  emptyWrap: {
    alignItems: 'center',
    paddingVertical: 36,
  },
  emptyText: {
    color: '#cbd5e1',
    fontSize: 14,
    fontWeight: '700',
  },
  emptySubtext: {
    color: '#64748b',
    fontSize: 12,
    textAlign: 'center',
    marginTop: 4,
    paddingHorizontal: 20,
  },
});


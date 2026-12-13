import React, { useState, useEffect, useRef, useCallback } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  Alert,
  Image,
  ActivityIndicator,
  Vibration,
  Modal,
  TextInput,
  AppState,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  currentUser,
  setCurrentUser,
  subscribeUserChange,
  apiService,
} from '../config/api';

const TIME_LIMIT_SEC = 60.0;
const TIME_LIMIT_MS = 60000;

export default function BattleScreen() {
  const insets = useSafeAreaInsets();
  const [user, setUser] = useState(currentUser);
  const [battleState, setBattleState] = useState('idle'); // 'idle' | 'searching' | 'active' | 'waiting_opponent' | 'finished'

  // Single Source of Truth skills & direct challenge state
  const [mySkills, setMySkills] = useState([]);
  const [selectedSkill, setSelectedSkill] = useState(null);
  const [opponents, setOpponents] = useState([]);
  const [loadingOpponents, setLoadingOpponents] = useState(false);
  const [incomingChallenges, setIncomingChallenges] = useState([]);
  const [battleHistory, setBattleHistory] = useState([]);
  const [loadingInit, setLoadingInit] = useState(true);

  // Add Skill Modal (writes to user_skills via /user/skills)
  const [addSkillVisible, setAddSkillVisible] = useState(false);
  const [allCatalogSkills, setAllCatalogSkills] = useState([]);
  const [skillSearch, setSkillSearch] = useState('');
  const [newSkillId, setNewSkillId] = useState(null);
  const [newSkillType, setNewSkillType] = useState('teach');
  const [newSkillLevel, setNewSkillLevel] = useState('beginner');
  const [savingSkill, setSavingSkill] = useState(false);

  // Matchmaking state
  const [searchCountdown, setSearchCountdown] = useState(8);
  const [showBotFallback, setShowBotFallback] = useState(false);

  // Live Battle state
  const [liveBattle, setLiveBattle] = useState(null);
  const [currentRoundIdx, setCurrentRoundIdx] = useState(0);
  const [timeLeft, setTimeLeft] = useState(TIME_LIMIT_SEC);
  const [selectedOption, setSelectedOption] = useState(null);
  const [roundFeedback, setRoundFeedback] = useState(null);
  const [submittingAnswer, setSubmittingAnswer] = useState(false);

  const timerRef = useRef(null);
  const searchPollRef = useRef(null);
  const searchCountdownRef = useRef(null);
  const waitingPollRef = useRef(null);
  const battleStateRef = useRef(battleState);
  battleStateRef.current = battleState;

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      if (newUser) setUser({ ...newUser });
    });
    return unsub;
  }, []);

  const loadOpponentsForSkill = useCallback(async (skillId) => {
    if (!skillId) {
      setOpponents([]);
      return;
    }
    setLoadingOpponents(true);
    try {
      const list = await apiService.getBattleOpponents(skillId, false);
      setOpponents(Array.isArray(list) ? list : []);
    } catch (e) {
      setOpponents([]);
    } finally {
      setLoadingOpponents(false);
    }
  }, []);

  const openBattlePayload = useCallback((bData) => {
    if (!bData) return;
    clearInterval(searchPollRef.current);
    clearInterval(searchCountdownRef.current);
    clearInterval(timerRef.current);
    clearInterval(waitingPollRef.current);

    setLiveBattle(bData);

    if (bData.is_finished || bData.status === 'completed' || bData.status === 'finished') {
      setBattleState('finished');
      return;
    }
    if (bData.waiting_opponent) {
      setBattleState('waiting_opponent');
      return;
    }

    const answered = bData.viewer_answered_rounds || [];
    const rounds = bData.rounds || [];
    let resumeIdx = rounds.findIndex((r) => !answered.includes(r.round_no));
    if (resumeIdx < 0) resumeIdx = 0;

    const serverRemSec = Math.max(0.5, Math.min(TIME_LIMIT_SEC, (bData.remaining_ms ?? TIME_LIMIT_MS) / 1000));
    setCurrentRoundIdx(resumeIdx);
    setTimeLeft(Math.round(serverRemSec * 10) / 10);
    setSelectedOption(null);
    setRoundFeedback(null);
    setBattleState('active');
  }, []);

  const loadLobbyData = useCallback(async (silent = false) => {
    if (!silent) setLoadingInit(true);
    try {
      const [skillsData, chalData, histData, qStatus] = await Promise.all([
        apiService.getBattleMySkills(),
        apiService.getBattleChallenges(),
        apiService.getBattleHistory(),
        apiService.getBattleQueueStatus(),
      ]);

      const validSkills = Array.isArray(skillsData) ? skillsData : [];
      setMySkills(validSkills);

      if (validSkills.length > 0) {
        setSelectedSkill((prev) => {
          const match = prev && validSkills.find((s) => s.skill_id === prev.skill_id);
          const chosen = match || validSkills[0];
          loadOpponentsForSkill(chosen.skill_id);
          return chosen;
        });
      } else {
        setSelectedSkill(null);
        setOpponents([]);
      }

      if (chalData && Array.isArray(chalData.incoming)) {
        setIncomingChallenges(chalData.incoming);
      }
      if (Array.isArray(histData)) {
        setBattleHistory(histData);
      }

      // Auto-resume matched/ongoing duel on open or reconnect
      if (qStatus && qStatus.status === 'matched' && qStatus.battle && battleStateRef.current === 'idle') {
        openBattlePayload(qStatus.battle);
      }
    } catch (e) {
      // ignore transient error
    } finally {
      if (!silent) setLoadingInit(false);
    }
  }, [loadOpponentsForSkill, openBattlePayload]);

  useEffect(() => {
    loadLobbyData(false);
  }, [loadLobbyData]);

  // Reconnect sync when app returns from background
  useEffect(() => {
    const sub = AppState.addEventListener('change', async (nextState) => {
      if (nextState === 'active') {
        if (liveBattle && (battleStateRef.current === 'active' || battleStateRef.current === 'waiting_opponent')) {
          const synced = await apiService.syncBattleState(liveBattle.id);
          if (synced) {
            openBattlePayload(synced);
          }
        } else if (battleStateRef.current === 'idle') {
          loadLobbyData(true);
        }
      }
    });
    return () => sub.remove();
  }, [liveBattle, loadLobbyData, openBattlePayload]);

  // Poll incoming challenges when idle
  useEffect(() => {
    if (battleState !== 'idle') return undefined;
    const id = setInterval(async () => {
      try {
        const [chalData, qStatus] = await Promise.all([
          apiService.getBattleChallenges(),
          apiService.getBattleQueueStatus(),
        ]);
        if (chalData && Array.isArray(chalData.incoming)) {
          setIncomingChallenges(chalData.incoming);
        }
        if (qStatus && qStatus.status === 'matched' && qStatus.battle) {
          openBattlePayload(qStatus.battle);
        }
      } catch (e) {}
    }, 5000);
    return () => clearInterval(id);
  }, [battleState, openBattlePayload]);

  // Active round 60-second countdown timer
  useEffect(() => {
    if (battleState === 'active' && roundFeedback === null) {
      timerRef.current = setInterval(() => {
        setTimeLeft((prev) => {
          if (prev <= 0.1) {
            clearInterval(timerRef.current);
            handleTimeout();
            return 0;
          }
          return Math.round((prev - 0.1) * 10) / 10;
        });
      }, 100);
    }
    return () => clearInterval(timerRef.current);
  }, [battleState, currentRoundIdx, roundFeedback]);

  // Waiting opponent polling
  useEffect(() => {
    if (battleState !== 'waiting_opponent' || !liveBattle?.id) return undefined;
    waitingPollRef.current = setInterval(async () => {
      try {
        const synced = await apiService.syncBattleState(liveBattle.id);
        if (synced && (synced.is_finished || synced.status === 'completed' || synced.status === 'finished')) {
          clearInterval(waitingPollRef.current);
          applyBattleOutcomeUserXp(synced);
          setLiveBattle(synced);
          setBattleState('finished');
        }
      } catch (e) {}
    }, 2000);
    return () => clearInterval(waitingPollRef.current);
  }, [battleState, liveBattle?.id]);

  const applyBattleOutcomeUserXp = (bData) => {
    const isP1 = Number(bData.player1_id) === Number(user.id);
    const earnedXp = isP1 ? Number(bData.player1_xp_gain || 0) : Number(bData.player2_xp_gain || 0);
    const isWinner = !bData.is_draw && Number(bData.winner_id) === Number(user.id);
    if (earnedXp > 0) {
      const nextXp = (user.xp || 0) + earnedXp;
      setCurrentUser({
        ...user,
        xp: nextXp,
        level: Math.floor(nextXp / 300) + 1,
        battles_won: (user.battles_won || 0) + (isWinner ? 1 : 0),
      });
    }
    apiService.getBattleHistory().then((h) => {
      if (Array.isArray(h)) setBattleHistory(h);
    }).catch(() => {});
  };

  const handleOpenAddSkill = async () => {
    setAddSkillVisible(true);
    if (allCatalogSkills.length === 0) {
      const catalog = await apiService.getSkills();
      if (Array.isArray(catalog)) {
        setAllCatalogSkills(catalog);
        if (catalog.length > 0) setNewSkillId(catalog[0].id);
      }
    }
  };

  const handleSaveSkillToProfile = async () => {
    if (!newSkillId) {
      Alert.alert('Perhatian', 'Pilih skill terlebih dahulu.');
      return;
    }
    setSavingSkill(true);
    try {
      const res = await apiService.addUserSkill(newSkillId, newSkillType, newSkillLevel);
      if (res && res.ok) {
        setAddSkillVisible(false);
        await loadLobbyData(true);
        Alert.alert('Berhasil', 'Skill berhasil disimpan ke profil dan siap untuk Battle Arena!');
      } else {
        Alert.alert('Gagal', res?.message || 'Tidak dapat menyimpan skill.');
      }
    } catch (e) {
      Alert.alert('Error', 'Terjadi kesalahan saat menyimpan skill.');
    } finally {
      setSavingSkill(false);
    }
  };

  const startMatchmaking = async () => {
    if (!selectedSkill) {
      Alert.alert('Belum Ada Skill', 'Tambahkan minimal 1 skill di profilmu terlebih dahulu.');
      return;
    }

    setBattleState('searching');
    setSearchCountdown(8);
    setShowBotFallback(false);

    try {
      const res = await apiService.joinBattleQueue(selectedSkill.skill_id, false);
      if (!res || !res.ok) {
        setBattleState('idle');
        Alert.alert('Perhatian', res?.message || 'Minimal 50 XP untuk mengikuti Battle Arena 1v1.');
        return;
      }

      if (res.status === 'matched' && res.data?.battle) {
        openBattlePayload(res.data.battle);
        return;
      }

      let sec = 8;
      searchCountdownRef.current = setInterval(() => {
        sec -= 1;
        setSearchCountdown(Math.max(0, sec));
        if (sec <= 0) {
          clearInterval(searchCountdownRef.current);
          setShowBotFallback(true);
        }
      }, 1000);

      searchPollRef.current = setInterval(async () => {
        try {
          const st = await apiService.getBattleQueueStatus();
          if (st && st.status === 'matched' && st.battle) {
            openBattlePayload(st.battle);
          }
        } catch (e) {}
      }, 1500);
    } catch (e) {
      setBattleState('idle');
      Alert.alert('Error', 'Gagal terhubung ke server matchmaking.');
    }
  };

  const handleStartWithBot = async () => {
    if (!selectedSkill) return;
    clearInterval(searchPollRef.current);
    clearInterval(searchCountdownRef.current);
    const res = await apiService.joinBattleQueue(selectedSkill.skill_id, true);
    if (res && res.ok && res.data?.battle) {
      openBattlePayload(res.data.battle);
    } else {
      setBattleState('idle');
      Alert.alert('Gagal', res?.message || 'Gagal memulai duel melawan AI Bot.');
    }
  };

  const handleCancelSearch = async () => {
    clearInterval(searchPollRef.current);
    clearInterval(searchCountdownRef.current);
    setBattleState('idle');
    await apiService.cancelBattleQueue().catch(() => {});
  };

  const handleDirectChallenge = async (opp) => {
    if (!selectedSkill) return;
    const res = await apiService.sendBattleChallenge(selectedSkill.skill_id, opp.id);
    if (res && res.ok) {
      Alert.alert(
        'Tantangan Terkirim ⚔️',
        `Undangan duel keahlian ${selectedSkill.skill_name} telah dikirim ke ${opp.name} (berlaku 5 menit).`
      );
    } else {
      Alert.alert('Gagal', res?.message || 'Tidak dapat mengirim tantangan duel.');
    }
  };

  const handleRespondIncomingChallenge = async (challengeId, action) => {
    const res = await apiService.respondDirectBattleChallenge(challengeId, action);
    setIncomingChallenges((prev) => prev.filter((c) => c.id !== challengeId));
    if (res && res.ok) {
      if (action === 'accept' && res.data?.battle) {
        openBattlePayload(res.data.battle);
      } else {
        Alert.alert('Info', 'Tantangan duel ditolak.');
      }
    } else {
      Alert.alert('Gagal', res?.message || 'Tantangan sudah tidak aktif atau kedaluwarsa.');
    }
  };

  const submitAnswerToServer = async (chosenIdx, isTimeout) => {
    if (submittingAnswer || !liveBattle) return;
    const rounds = liveBattle.rounds || [];
    const round = rounds[currentRoundIdx];
    if (!round) return;

    setSubmittingAnswer(true);
    clearInterval(timerRef.current);

    const elapsedMs = isTimeout
      ? TIME_LIMIT_MS
      : Math.min(TIME_LIMIT_MS, Math.max(100, Math.round((TIME_LIMIT_SEC - timeLeft) * 1000)));

    try {
      const res = await apiService.submitBattleAnswer(
        liveBattle.id,
        round.round_no,
        chosenIdx,
        elapsedMs,
        isTimeout
      );
      const data = res?.data || {};
      if (data.battle) {
        setLiveBattle(data.battle);
      }

      const isCorrect = Boolean(data.is_correct);
      try {
        Vibration.vibrate(isCorrect ? 50 : [0, 80, 50, 80]);
      } catch (e) {}

      setRoundFeedback({
        isCorrect,
        isTimeout,
        responseTimeMs: data.response_time_ms || elapsedMs,
        correctOption: data.correct_option ?? round.correct_option,
        explanation: data.explanation || round.explanation,
      });
    } catch (e) {
      Alert.alert('Koneksi Terputus', 'Gagal mengirim jawaban. Mencoba sinkronisasi ulang...');
      const synced = await apiService.syncBattleState(liveBattle.id);
      if (synced) openBattlePayload(synced);
    } finally {
      setSubmittingAnswer(false);
    }
  };

  const handleTimeout = () => {
    if (selectedOption !== null || roundFeedback !== null) return;
    submitAnswerToServer(null, true);
  };

  const handleSelectOption = (idx) => {
    if (selectedOption !== null || roundFeedback !== null || submittingAnswer) return;
    setSelectedOption(idx);
    submitAnswerToServer(idx, false);
  };

  const handleNextRound = () => {
    if (!liveBattle) return;
    if (liveBattle.is_finished || liveBattle.status === 'completed' || liveBattle.status === 'finished') {
      applyBattleOutcomeUserXp(liveBattle);
      setBattleState('finished');
      return;
    }

    const rounds = liveBattle.rounds || [];
    if (currentRoundIdx + 1 < rounds.length) {
      setCurrentRoundIdx((prev) => prev + 1);
      setTimeLeft(TIME_LIMIT_SEC);
      setSelectedOption(null);
      setRoundFeedback(null);
    } else {
      setBattleState('waiting_opponent');
    }
  };

  const rounds = liveBattle?.rounds || [];
  const currentRound = rounds[currentRoundIdx] || rounds[0];
  const progressRatio = Math.max(0, Math.min(1, timeLeft / TIME_LIMIT_SEC));

  const isP1 = Number(liveBattle?.player1_id) === Number(user?.id);
  const myData = isP1 ? liveBattle?.player1 : liveBattle?.player2;
  const oppData = isP1 ? liveBattle?.player2 : liveBattle?.player1;
  const myCorrect = isP1 ? (liveBattle?.player1_correct ?? 0) : (liveBattle?.player2_correct ?? 0);
  const oppCorrect = isP1 ? (liveBattle?.player2_correct ?? 0) : (liveBattle?.player1_correct ?? 0);
  const myTimeMs = isP1 ? (liveBattle?.player1_total_time_ms ?? 0) : (liveBattle?.player2_total_time_ms ?? 0);
  const oppTimeMs = isP1 ? (liveBattle?.player2_total_time_ms ?? 0) : (liveBattle?.player1_total_time_ms ?? 0);
  const myXpEarned = isP1 ? (liveBattle?.player1_xp_gain ?? 0) : (liveBattle?.player2_xp_gain ?? 0);
  const isDraw = Boolean(liveBattle?.is_draw || liveBattle?.result === 'draw');
  const isWon = !isDraw && Number(liveBattle?.winner_id) === Number(user?.id);

  const filteredCatalogSkills = allCatalogSkills.filter((sk) => {
    if (!skillSearch.trim()) return true;
    const q = skillSearch.toLowerCase();
    return sk.name.toLowerCase().includes(q) || (sk.category?.name || '').toLowerCase().includes(q);
  });

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={[styles.content, { paddingBottom: Math.max(insets.bottom + 84, 96) }]}
      showsVerticalScrollIndicator={false}
    >
      {/* ================= 1. IDLE / LOBBY STATE ================= */}
      {battleState === 'idle' && (
        <View>
          {/* Incoming Direct Challenges Banner */}
          {incomingChallenges.map((ch) => (
            <View key={ch.id} style={styles.incomingBanner}>
              <View style={{ flexDirection: 'row', alignItems: 'center', marginBottom: 8 }}>
                <Ionicons name="flash" size={16} color="#f5b942" style={{ marginRight: 6 }} />
                <Text style={styles.incomingTitle}>Tantangan Duel 1v1 Masuk!</Text>
              </View>
              <Text style={styles.incomingSub}>
                <Text style={{ fontWeight: '800', color: '#fff' }}>{ch.challenger?.name}</Text> menantangmu pada skill{' '}
                <Text style={{ fontWeight: '800', color: '#2fd8a0' }}>{ch.skill?.name}</Text> (60 detik/soal • Hadiah +65 XP).
              </Text>
              <View style={{ flexDirection: 'row', gap: 10, marginTop: 10 }}>
                <TouchableOpacity
                  style={styles.btnIncomingAccept}
                  onPress={() => handleRespondIncomingChallenge(ch.id, 'accept')}
                >
                  <Text style={styles.btnIncomingAcceptText}>Terima &amp; Mulai</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  style={styles.btnIncomingDecline}
                  onPress={() => handleRespondIncomingChallenge(ch.id, 'decline')}
                >
                  <Text style={styles.btnIncomingDeclineText}>Tolak</Text>
                </TouchableOpacity>
              </View>
            </View>
          ))}

          {/* Header Hero Banner */}
          <View style={styles.lobbyHeader}>
            <View style={styles.badgeLiveRow}>
              <View style={styles.liveDot} />
              <Text style={styles.badgeLiveText}>BATTLE ARENA 1V1 • 60 DETIK/SOAL</Text>
            </View>
            <Text style={styles.lobbyTitle}>Uji Ketangkasan Intelektual ⚔️</Text>
            <Text style={styles.lobbySubtitle}>
              Skill duel diambil langsung dari profilmu. Penilaian berdasarkan akurasi benar terbanyak, tie-breaker waktu tercepat. Hadiah +65 XP Menang / +33 XP Imbang!
            </Text>
          </View>

          {/* Rule Cards Grid */}
          <View style={styles.rulesGrid}>
            <View style={styles.ruleBox}>
              <View style={[styles.ruleIconCircle, { backgroundColor: 'rgba(239, 68, 68, 0.15)' }]}>
                <Ionicons name="timer-outline" size={18} color="#ff5c7a" />
              </View>
              <Text style={styles.ruleTitle}>60 Detik / Soal</Text>
              <Text style={styles.ruleSub}>Presisi milidetik &amp; auto-sync server</Text>
            </View>

            <View style={styles.ruleBox}>
              <View style={[styles.ruleIconCircle, { backgroundColor: 'rgba(124, 92, 255, 0.15)' }]}>
                <Ionicons name="checkmark-done-outline" size={18} color="#a78bfa" />
              </View>
              <Text style={styles.ruleTitle}>Akurasi &amp; Speed</Text>
              <Text style={styles.ruleSub}>Benar terbanyak, seri diadu waktu</Text>
            </View>

            <View style={styles.ruleBox}>
              <View style={[styles.ruleIconCircle, { backgroundColor: 'rgba(47, 216, 160, 0.15)' }]}>
                <Ionicons name="flash-outline" size={18} color="#2fd8a0" />
              </View>
              <Text style={styles.ruleTitle}>+65 XP Juara</Text>
              <Text style={styles.ruleSub}>Imbang +33 XP • Kalah 0 XP</Text>
            </View>
          </View>

          {/* Single Source of Truth Skill Picker (Synced with Profile) */}
          <View style={styles.categorySection}>
            <View style={styles.sectionTitleRow}>
              <Text style={styles.sectionHeaderLabel}>SKILL DARI PROFILMU ({mySkills.length}):</Text>
              <TouchableOpacity onPress={handleOpenAddSkill} style={styles.btnAddSkillInline}>
                <Ionicons name="add-circle" size={15} color="#2fd8a0" />
                <Text style={styles.btnAddSkillInlineText}>Tambah Keahlian Lain</Text>
              </TouchableOpacity>
            </View>

            {loadingInit ? (
              <ActivityIndicator color="#7c5cff" style={{ marginVertical: 16 }} />
            ) : mySkills.length === 0 ? (
              <View style={styles.emptySkillBox}>
                <Text style={styles.emptySkillTitle}>Belum Ada Skill di Profil</Text>
                <Text style={styles.emptySkillDesc}>
                  Tambahkan keahlian ke profilmu terlebih dahulu agar dapat mengikuti Matchmaking atau menantang lawan.
                </Text>
                <TouchableOpacity style={styles.btnStartMatch} onPress={handleOpenAddSkill}>
                  <Text style={styles.btnStartMatchText}>+ Tambah Skill ke Profil</Text>
                </TouchableOpacity>
              </View>
            ) : (
              <View style={{ marginTop: 10, gap: 8 }}>
                {mySkills.map((sk) => {
                  const isActive = selectedSkill?.skill_id === sk.skill_id;
                  return (
                    <TouchableOpacity
                      key={sk.skill_id}
                      style={[styles.skillCardItem, isActive && styles.skillCardItemActive]}
                      onPress={() => {
                        setSelectedSkill(sk);
                        loadOpponentsForSkill(sk.skill_id);
                      }}
                      activeOpacity={0.85}
                    >
                      <View style={{ flex: 1 }}>
                        <Text style={styles.skillCardTitle}>{sk.skill_name}</Text>
                        <Text style={styles.skillCardMeta}>
                          {sk.category_name} • Level {String(sk.skill_level || 'beginner').toUpperCase()}
                        </Text>
                      </View>
                      <Ionicons
                        name={isActive ? 'checkmark-circle' : 'ellipse-outline'}
                        size={22}
                        color={isActive ? '#7c5cff' : '#575080'}
                      />
                    </TouchableOpacity>
                  );
                })}
              </View>
            )}
          </View>

          {/* Big CTA Matchmaking Button */}
          {mySkills.length > 0 && (
            <TouchableOpacity
              style={styles.btnStartMatch}
              onPress={startMatchmaking}
              activeOpacity={0.88}
            >
              <View style={styles.btnStartMatchContent}>
                <Ionicons name="flash" size={20} color="#0c0822" style={{ marginRight: 8 }} />
                <Text style={styles.btnStartMatchText}>Mulai Smart Matchmaking 1v1</Text>
              </View>
            </TouchableOpacity>
          )}

          {/* Direct Challenge Section: Rekan Komunitas yang Siap Ditandingi */}
          {selectedSkill && (
            <View style={styles.historyCard}>
              <View style={styles.historyHeaderRow}>
                <Ionicons name="people-outline" size={17} color="#a78bfa" style={{ marginRight: 6 }} />
                <Text style={styles.historyTitle}>
                  Rekan Komunitas Siap Ditandingi ({selectedSkill.skill_name})
                </Text>
              </View>

              {loadingOpponents ? (
                <ActivityIndicator color="#a78bfa" style={{ marginVertical: 14 }} />
              ) : opponents.length === 0 ? (
                <Text style={styles.noOpponentText}>
                  Belum ada rekan komunitas lain dengan skill {selectedSkill.skill_name} dan minimal 50 XP.
                </Text>
              ) : (
                opponents.map((opp) => (
                  <View key={opp.id} style={styles.oppRow}>
                    <Image
                      source={{ uri: opp.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}
                      style={styles.oppAvatar}
                    />
                    <View style={{ flex: 1, marginHorizontal: 10 }}>
                      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                        <Text style={styles.oppName}>{opp.name}</Text>
                        {opp.is_online && <View style={styles.onlineDotSmall} />}
                      </View>
                      <Text style={styles.oppMeta}>
                        {opp.is_same_skill_level ? '★ Level Setara' : `Level ${String(opp.skill_level || 'beginner').toUpperCase()}`} • LVL {opp.level} • {opp.xp} XP
                      </Text>
                    </View>
                    <TouchableOpacity
                      style={styles.btnChallengeSmall}
                      onPress={() => handleDirectChallenge(opp)}
                    >
                      <Text style={styles.btnChallengeSmallText}>Tantang</Text>
                    </TouchableOpacity>
                  </View>
                ))
              )}
            </View>
          )}

          {/* Riwayat Duel */}
          {battleHistory.length > 0 && (
            <View style={[styles.historyCard, { marginTop: 16 }]}>
              <View style={styles.historyHeaderRow}>
                <Ionicons name="shield-checkmark-outline" size={16} color="#2fd8a0" style={{ marginRight: 6 }} />
                <Text style={styles.historyTitle}>Riwayat Pertandingan Terakhir</Text>
              </View>

              {battleHistory.slice(0, 5).map((bh, idx) => {
                const bhIsDraw = Boolean(bh.is_draw || bh.result === 'draw');
                const bhIsWinner = !bhIsDraw && Number(bh.winner_id) === Number(user?.id);
                const oppName = bh.is_bot_match
                  ? 'SwapBot AI Rival'
                  : Number(bh.player1_id) === Number(user?.id)
                  ? bh.player2?.name
                  : bh.player1?.name;

                return (
                  <View key={bh.id || idx} style={styles.historyItem}>
                    <View style={{ flex: 1, paddingRight: 8 }}>
                      <Text style={styles.historySkillText}>
                        {bh.skill?.name || 'Duel Skill'}
                      </Text>
                      <Text style={styles.historyOppText}>
                        Lawan: {oppName || 'Mitra Komunitas'}
                      </Text>
                    </View>
                    <View style={{ alignItems: 'flex-end' }}>
                      <View
                        style={[
                          styles.historyStatusBadge,
                          bhIsWinner ? styles.badgeWinner : styles.badgeFinished,
                        ]}
                      >
                        <Text
                          style={[
                            styles.historyStatusBadgeText,
                            bhIsWinner ? styles.textWinner : styles.textFinished,
                          ]}
                        >
                          {bhIsDraw ? 'Imbang +33 XP' : bhIsWinner ? 'Menang +65 XP' : 'Kalah • 0 XP'}
                        </Text>
                      </View>
                      <Text style={styles.historyScoreText}>
                        Benar: {bh.player1_correct ?? 0} - {bh.player2_correct ?? 0}
                      </Text>
                    </View>
                  </View>
                );
              })}
            </View>
          )}
        </View>
      )}

      {/* ================= 2. MATCHMAKING RADAR STATE ================= */}
      {battleState === 'searching' && (
        <View style={styles.searchingContainer}>
          <View style={styles.radarOuterRing}>
            <View style={styles.radarMiddleRing}>
              <View style={styles.radarCoreCircle}>
                <Ionicons name="flash" size={36} color="#2fd8a0" />
              </View>
            </View>
          </View>

          <Text style={styles.searchingTitle}>Mencari Lawan Tanding...</Text>
          <Text style={styles.searchingSub}>
            Skill: {selectedSkill?.skill_name} (Level {String(selectedSkill?.skill_level || 'beginner').toUpperCase()})
          </Text>

          <View style={styles.searchingCountdownPill}>
            <Ionicons name="timer-outline" size={16} color="#f5b942" style={{ marginRight: 6 }} />
            <Text style={styles.searchingCountdownText}>
              {showBotFallback
                ? 'Belum ada lawan online saat ini'
                : `Menunggu lawan... 00:0${searchCountdown}s`}
            </Text>
          </View>

          {showBotFallback && (
            <TouchableOpacity style={[styles.btnStartMatch, { width: '100%', marginTop: 18 }]} onPress={handleStartWithBot}>
              <View style={styles.btnStartMatchContent}>
                <Ionicons name="hardware-chip-outline" size={18} color="#0c0822" style={{ marginRight: 8 }} />
                <Text style={styles.btnStartMatchText}>Tantang AI Master Bot Sekarang</Text>
              </View>
            </TouchableOpacity>
          )}

          <TouchableOpacity style={[styles.btnBackLobby, { width: '100%', marginTop: 12 }]} onPress={handleCancelSearch}>
            <Text style={styles.btnBackLobbyText}>Batalkan Antrean</Text>
          </TouchableOpacity>
        </View>
      )}

      {/* ================= 3. ACTIVE BATTLE HUD & ARENA (60 DETIK/SOAL) ================= */}
      {battleState === 'active' && currentRound && (
        <View>
          <View style={styles.hudCard}>
            <View style={styles.hudPlayerLeft}>
              <View style={styles.hudAvatarRingUser}>
                <Image source={{ uri: myData?.avatar || user?.avatar }} style={styles.hudAvatar} />
              </View>
              <View style={{ marginLeft: 8 }}>
                <Text style={styles.hudPlayerName} numberOfLines={1}>
                  {(myData?.name || user?.name || 'Kamu').split(' ')[0]}
                </Text>
                <Text style={styles.hudScoreUser}>
                  {myCorrect} Benar • {(myTimeMs / 1000).toFixed(1)}s
                </Text>
              </View>
            </View>

            <View style={styles.hudCenterCol}>
              <View style={styles.roundPillBadge}>
                <Text style={styles.roundPillText}>
                  RONDE {currentRound.round_no || currentRoundIdx + 1}/{rounds.length}
                </Text>
              </View>
              <View style={[styles.timerUrgentBadge, timeLeft <= 10.0 && styles.timerDangerBadge]}>
                <Ionicons
                  name="timer-outline"
                  size={13}
                  color={timeLeft <= 10.0 ? '#ff5c7a' : '#2fd8a0'}
                  style={{ marginRight: 3 }}
                />
                <Text style={[styles.timerUrgentText, timeLeft <= 10.0 && styles.timerDangerText]}>
                  {Number(timeLeft ?? 0).toFixed(1)}s
                </Text>
              </View>
            </View>

            <View style={styles.hudPlayerRight}>
              <View style={{ alignItems: 'flex-end', marginRight: 8 }}>
                <Text style={styles.hudPlayerName} numberOfLines={1}>
                  {(oppData?.name || 'Lawan').split(' ')[0]}
                </Text>
                <Text style={styles.hudScoreOpp}>
                  {oppCorrect} Benar • {(oppTimeMs / 1000).toFixed(1)}s
                </Text>
              </View>
              <View style={styles.hudAvatarRingOpp}>
                <Image
                  source={{ uri: oppData?.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}
                  style={styles.hudAvatar}
                />
              </View>
            </View>
          </View>

          <View style={styles.timerTrack}>
            <View
              style={[
                styles.timerFill,
                {
                  width: `${progressRatio * 100}%`,
                  backgroundColor: timeLeft <= 10.0 ? '#ff5c7a' : '#2fd8a0',
                },
              ]}
            />
          </View>

          <View style={styles.questionCard}>
            <View style={styles.questionTopicRow}>
              <View style={styles.topicBadgePill}>
                <Ionicons name="book-outline" size={12} color="#a78bfa" style={{ marginRight: 4 }} />
                <Text style={styles.topicBadgeText}>
                  {liveBattle?.skill?.name || 'DUEL SKILL'}
                </Text>
              </View>
              <Text style={styles.maxPointHint}>Maks 60.0s / Soal</Text>
            </View>
            <Text style={styles.questionTitle}>{currentRound.question}</Text>
          </View>

          <View style={styles.optionsList}>
            {(currentRound.options || []).map((opt, idx) => {
              const isSelected = selectedOption === idx;
              let optionStyle = styles.optionItemDefault;
              let letterStyle = styles.optionLetterBoxDefault;

              if (isSelected && !roundFeedback) {
                optionStyle = styles.optionItemSelected;
                letterStyle = styles.optionLetterBoxSelected;
              } else if (roundFeedback) {
                if (idx === roundFeedback.correctOption) {
                  optionStyle = styles.optionItemCorrect;
                  letterStyle = styles.optionLetterBoxCorrect;
                } else if (isSelected && !roundFeedback.isCorrect) {
                  optionStyle = styles.optionItemWrong;
                  letterStyle = styles.optionLetterBoxWrong;
                }
              }

              return (
                <TouchableOpacity
                  key={idx}
                  style={[styles.optionItemBase, optionStyle]}
                  activeOpacity={0.8}
                  disabled={roundFeedback !== null || submittingAnswer}
                  onPress={() => handleSelectOption(idx)}
                >
                  <View style={[styles.optionLetterBoxBase, letterStyle]}>
                    <Text style={styles.optionLetterText}>{String.fromCharCode(65 + idx)}</Text>
                  </View>
                  <Text style={[styles.optionTextBase, styles.optionTextDefault]}>{opt}</Text>
                </TouchableOpacity>
              );
            })}
          </View>

          {roundFeedback && (
            <View
              style={[
                styles.feedbackBox,
                roundFeedback.isCorrect ? styles.feedbackBoxCorrect : styles.feedbackBoxWrong,
              ]}
            >
              <View style={styles.feedbackHeaderRow}>
                <Ionicons
                  name={roundFeedback.isCorrect ? 'checkmark-circle' : 'close-circle'}
                  size={22}
                  color={roundFeedback.isCorrect ? '#2fd8a0' : '#ff5c7a'}
                />
                <Text
                  style={[
                    styles.feedbackTitle,
                    { color: roundFeedback.isCorrect ? '#2fd8a0' : '#ff5c7a' },
                  ]}
                >
                  {roundFeedback.isTimeout
                    ? 'Waktu Habis! (0 Benar • 60.0s)'
                    : roundFeedback.isCorrect
                    ? `Benar! (${(roundFeedback.responseTimeMs / 1000).toFixed(2)} detik) 🎉`
                    : `Kurang Tepat (${(roundFeedback.responseTimeMs / 1000).toFixed(2)} detik) 😅`}
                </Text>
              </View>

              {roundFeedback.explanation ? (
                <Text style={styles.feedbackExplanation}>{roundFeedback.explanation}</Text>
              ) : null}

              <TouchableOpacity style={styles.btnNextRound} onPress={handleNextRound} activeOpacity={0.88}>
                <Text style={styles.btnNextRoundText}>
                  {currentRoundIdx + 1 < rounds.length
                    ? 'Lanjut Ronde Berikutnya ➔'
                    : 'Lihat Hasil Pertandingan 🏆'}
                </Text>
              </TouchableOpacity>
            </View>
          )}
        </View>
      )}

      {/* ================= 4. WAITING OPPONENT ================= */}
      {battleState === 'waiting_opponent' && (
        <View style={styles.searchingContainer}>
          <ActivityIndicator size="large" color="#f5b942" style={{ marginBottom: 16 }} />
          <Text style={styles.searchingTitle}>Menunggu Lawan Selesai...</Text>
          <Text style={styles.searchingSub}>
            Seluruh soalmu telah terkirim ke server. Sistem akan mengevaluasi akurasi &amp; waktu tercepat begitu lawan selesai.
          </Text>
        </View>
      )}

      {/* ================= 5. RESULTS / VICTORY STATE ================= */}
      {battleState === 'finished' && (
        <View style={styles.finishedContainer}>
          <View
            style={[
              styles.trophyRingBox,
              isWon ? styles.trophyWonRing : styles.trophyLostRing,
            ]}
          >
            <Ionicons
              name={isDraw ? 'git-compare' : isWon ? 'trophy' : 'medal-outline'}
              size={54}
              color={isWon || isDraw ? '#f5b942' : '#a78bfa'}
            />
          </View>

          <Text style={styles.finishedTitle}>
            {isDraw ? 'Hasil Imbang! 🤝' : isWon ? 'Kemenangan Gemilang! 🎉' : 'Pertarungan Sengit! 🥈'}
          </Text>
          <Text style={styles.finishedSubtitle}>
            {isDraw
              ? 'Akurasi dan total waktu milidetik kalian persis sama!'
              : isWon
              ? 'Akurasi & kecepatanmu mengungguli lawan!'
              : 'Lawan unggul di akurasi atau kecepatan kali ini. Ayo coba lagi!'}
          </Text>

          <View style={styles.scoreboardCard}>
            <View style={styles.scoreboardCol}>
              <Image source={{ uri: myData?.avatar || user?.avatar }} style={styles.scoreAvatar} />
              <Text style={styles.scoreName} numberOfLines={1}>
                {(myData?.name || user?.name || 'Kamu').split(' ')[0]}
              </Text>
              <Text style={styles.scoreValueUser}>{myCorrect} Benar</Text>
              <Text style={styles.scoreLabel}>{(myTimeMs / 1000).toFixed(2)} detik</Text>
            </View>

            <View style={styles.scoreDivider}>
              <Text style={styles.scoreDividerText}>VS</Text>
            </View>

            <View style={styles.scoreboardCol}>
              <Image
                source={{ uri: oppData?.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100' }}
                style={styles.scoreAvatar}
              />
              <Text style={styles.scoreName} numberOfLines={1}>
                {(oppData?.name || 'Lawan').split(' ')[0]}
              </Text>
              <Text style={styles.scoreValueOpp}>{oppCorrect} Benar</Text>
              <Text style={styles.scoreLabel}>{(oppTimeMs / 1000).toFixed(2)} detik</Text>
            </View>
          </View>

          <View style={styles.rewardBanner}>
            <Ionicons name="flash" size={18} color="#2fd8a0" style={{ marginRight: 6 }} />
            <Text style={styles.rewardText}>
              {isDraw
                ? `+${myXpEarned || 33} XP Imbang ditambahkan ke profil!`
                : isWon
                ? `+${myXpEarned || 65} XP Kemenangan ditambahkan ke profil!`
                : '0 XP (Kalah • Terus asah skill di latihan!)'}
            </Text>
          </View>

          <View style={styles.finishedActionCol}>
            <TouchableOpacity style={styles.btnBattleAgain} onPress={startMatchmaking} activeOpacity={0.88}>
              <Ionicons name="flash" size={18} color="#0c0822" style={{ marginRight: 6 }} />
              <Text style={styles.btnBattleAgainText}>Mainkan Duel Lagi</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.btnBackLobby}
              onPress={() => {
                setLiveBattle(null);
                setBattleState('idle');
                loadLobbyData(true);
              }}
              activeOpacity={0.8}
            >
              <Text style={styles.btnBackLobbyText}>Kembali ke Lobby</Text>
            </TouchableOpacity>
          </View>
        </View>
      )}

      {/* ================= MODAL: TAMBAH KEAHLIAN KE PROFIL (SINGLE SOURCE OF TRUTH) ================= */}
      <Modal
        visible={addSkillVisible}
        transparent
        animationType="slide"
        onRequestClose={() => setAddSkillVisible(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalBox}>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 }}>
              <Text style={styles.modalTitle}>Tambah Keahlian ke Profil</Text>
              <TouchableOpacity onPress={() => setAddSkillVisible(false)}>
                <Ionicons name="close" size={22} color="#8f8bb0" />
              </TouchableOpacity>
            </View>
            <Text style={styles.modalDesc}>
              Skill yang disimpan di sini otomatis tersinkron dengan halaman Profile dan Battle Arena.
            </Text>

            <TextInput
              style={styles.modalInput}
              placeholder="Cari skill (cth: Canva, Laravel, Inggris)..."
              placeholderTextColor="#6d6896"
              value={skillSearch}
              onChangeText={setSkillSearch}
            />

            <ScrollView style={{ maxHeight: 165, marginVertical: 10 }}>
              {filteredCatalogSkills.slice(0, 30).map((sk) => {
                const picked = newSkillId === sk.id;
                return (
                  <TouchableOpacity
                    key={sk.id}
                    style={[styles.modalSkillRow, picked && styles.modalSkillRowActive]}
                    onPress={() => setNewSkillId(sk.id)}
                  >
                    <Text style={styles.modalSkillText}>
                      {sk.name} ({sk.category?.name || 'Umum'})
                    </Text>
                    {picked && <Ionicons name="checkmark-circle" size={18} color="#2fd8a0" />}
                  </TouchableOpacity>
                );
              })}
            </ScrollView>

            <Text style={styles.modalFieldLabel}>Tipe &amp; Level Kemahiran:</Text>
            <View style={{ flexDirection: 'row', gap: 8, marginBottom: 8 }}>
              {['teach', 'learn'].map((tp) => (
                <TouchableOpacity
                  key={tp}
                  style={[styles.pillChoice, newSkillType === tp && styles.pillChoiceActive]}
                  onPress={() => setNewSkillType(tp)}
                >
                  <Text style={styles.pillChoiceText}>{tp === 'teach' ? 'Ajar (Teach)' : 'Belajar (Learn)'}</Text>
                </TouchableOpacity>
              ))}
            </View>

            <View style={{ flexDirection: 'row', gap: 8, marginBottom: 16 }}>
              {['beginner', 'intermediate', 'advanced'].map((lv) => (
                <TouchableOpacity
                  key={lv}
                  style={[styles.pillChoice, newSkillLevel === lv && styles.pillChoiceActive]}
                  onPress={() => setNewSkillLevel(lv)}
                >
                  <Text style={styles.pillChoiceText}>{lv.toUpperCase()}</Text>
                </TouchableOpacity>
              ))}
            </View>

            <TouchableOpacity
              style={[styles.btnStartMatch, { marginBottom: 0 }]}
              onPress={handleSaveSkillToProfile}
              disabled={savingSkill}
            >
              <Text style={styles.btnStartMatchText}>
                {savingSkill ? 'Menyimpan...' : 'Simpan Keahlian'}
              </Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#0f0b24' },
  content: { padding: 16, paddingBottom: 110 },
  incomingBanner: {
    backgroundColor: 'rgba(124, 92, 255, 0.16)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    borderRadius: 16,
    padding: 14,
    marginBottom: 16,
  },
  incomingTitle: { color: '#ffffff', fontWeight: '800', fontSize: 13.5 },
  incomingSub: { color: '#c4b5fd', fontSize: 12, lineHeight: 17 },
  btnIncomingAccept: {
    flex: 1,
    backgroundColor: '#2fd8a0',
    borderRadius: 10,
    paddingVertical: 9,
    alignItems: 'center',
  },
  btnIncomingAcceptText: { color: '#0c0822', fontWeight: '900', fontSize: 12.5 },
  btnIncomingDecline: {
    paddingHorizontal: 16,
    backgroundColor: 'rgba(255, 92, 122, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(255, 92, 122, 0.4)',
    borderRadius: 10,
    paddingVertical: 9,
    alignItems: 'center',
  },
  btnIncomingDeclineText: { color: '#ff5c7a', fontWeight: '800', fontSize: 12.5 },
  lobbyHeader: { marginBottom: 16 },
  badgeLiveRow: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(236, 72, 153, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(236, 72, 153, 0.35)',
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 3,
    alignSelf: 'flex-start',
    marginBottom: 8,
  },
  liveDot: { width: 6, height: 6, borderRadius: 3, backgroundColor: '#ec4899', marginRight: 6 },
  badgeLiveText: { color: '#f472b6', fontSize: 9.5, fontWeight: '800', letterSpacing: 0.5 },
  lobbyTitle: { fontSize: 22, fontWeight: '900', color: '#ffffff', marginBottom: 4 },
  lobbySubtitle: { fontSize: 12.5, color: '#8f8bb0', lineHeight: 18 },
  rulesGrid: { flexDirection: 'row', gap: 8, marginBottom: 18 },
  ruleBox: {
    flex: 1,
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 14,
    padding: 10,
    alignItems: 'center',
  },
  ruleIconCircle: { width: 32, height: 32, borderRadius: 16, justifyContent: 'center', alignItems: 'center', marginBottom: 6 },
  ruleTitle: { color: '#ffffff', fontSize: 11, fontWeight: '800', textAlign: 'center', marginBottom: 2 },
  ruleSub: { color: '#8f8bb0', fontSize: 9.5, textAlign: 'center', lineHeight: 13 },
  categorySection: { marginBottom: 16 },
  sectionTitleRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  sectionHeaderLabel: { color: '#8f8bb0', fontSize: 10.5, fontWeight: '800', letterSpacing: 0.7 },
  btnAddSkillInline: { flexDirection: 'row', alignItems: 'center', gap: 4 },
  btnAddSkillInlineText: { color: '#2fd8a0', fontSize: 11.5, fontWeight: '800' },
  emptySkillBox: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.08)',
    borderRadius: 16,
    padding: 16,
    marginTop: 10,
    alignItems: 'center',
  },
  emptySkillTitle: { color: '#fff', fontWeight: '800', fontSize: 14, marginBottom: 4 },
  emptySkillDesc: { color: '#8f8bb0', fontSize: 12, textAlign: 'center', marginBottom: 14 },
  skillCardItem: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    padding: 13,
  },
  skillCardItemActive: {
    backgroundColor: 'rgba(124, 92, 255, 0.16)',
    borderColor: '#7c5cff',
  },
  skillCardTitle: { color: '#ffffff', fontWeight: '800', fontSize: 13.5 },
  skillCardMeta: { color: '#9c96c2', fontSize: 11.5, marginTop: 2 },
  btnStartMatch: {
    backgroundColor: '#2fd8a0',
    borderRadius: 16,
    paddingVertical: 15,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 18,
  },
  btnStartMatchContent: { flexDirection: 'row', alignItems: 'center' },
  btnStartMatchText: { color: '#0c0822', fontSize: 14.5, fontWeight: '900' },
  historyCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 18,
    padding: 16,
  },
  historyHeaderRow: { flexDirection: 'row', alignItems: 'center', marginBottom: 12 },
  historyTitle: { color: '#ffffff', fontSize: 13.5, fontWeight: '800', flex: 1 },
  noOpponentText: { color: '#8f8bb0', fontSize: 12, textAlign: 'center', paddingVertical: 12 },
  oppRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 10,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255,255,255,0.06)',
  },
  oppAvatar: { width: 38, height: 38, borderRadius: 19, borderWidth: 1.5, borderColor: '#7c5cff' },
  oppName: { color: '#fff', fontWeight: '800', fontSize: 13 },
  onlineDotSmall: { width: 7, height: 7, borderRadius: 4, backgroundColor: '#2fd8a0' },
  oppMeta: { color: '#9c96c2', fontSize: 11, marginTop: 2 },
  btnChallengeSmall: {
    backgroundColor: '#7c5cff',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 7,
  },
  btnChallengeSmallText: { color: '#fff', fontWeight: '800', fontSize: 11.5 },
  historyItem: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 10,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.05)',
  },
  historySkillText: { color: '#ffffff', fontSize: 13, fontWeight: '700' },
  historyOppText: { color: '#8f8bb0', fontSize: 11, marginTop: 2 },
  historyStatusBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 8, marginBottom: 3 },
  badgeWinner: { backgroundColor: 'rgba(47, 216, 160, 0.15)' },
  badgeFinished: { backgroundColor: 'rgba(124, 92, 255, 0.15)' },
  historyStatusBadgeText: { fontSize: 10.5, fontWeight: '800' },
  textWinner: { color: '#2fd8a0' },
  textFinished: { color: '#a78bfa' },
  historyScoreText: { color: '#8f8bb0', fontSize: 10.5, fontWeight: '600' },
  searchingContainer: { alignItems: 'center', justifyContent: 'center', paddingVertical: 54, paddingHorizontal: 20 },
  radarOuterRing: {
    width: 150,
    height: 150,
    borderRadius: 75,
    borderWidth: 1.5,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: 'rgba(124, 92, 255, 0.05)',
    marginBottom: 24,
  },
  radarMiddleRing: {
    width: 110,
    height: 110,
    borderRadius: 55,
    borderWidth: 1.5,
    borderColor: 'rgba(47, 216, 160, 0.45)',
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.08)',
  },
  radarCoreCircle: {
    width: 72,
    height: 72,
    borderRadius: 36,
    backgroundColor: '#17123d',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 2,
    borderColor: '#2fd8a0',
  },
  searchingTitle: { color: '#ffffff', fontSize: 18, fontWeight: '900', marginBottom: 6, textAlign: 'center' },
  searchingSub: { color: '#8f8bb0', fontSize: 12.5, textAlign: 'center', marginBottom: 20 },
  searchingCountdownPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 185, 66, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.35)',
    borderRadius: 999,
    paddingHorizontal: 14,
    paddingVertical: 7,
  },
  searchingCountdownText: { color: '#f5b942', fontSize: 12, fontWeight: '800' },
  hudCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    borderRadius: 18,
    padding: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 10,
  },
  hudPlayerLeft: { flexDirection: 'row', alignItems: 'center', flex: 1 },
  hudPlayerRight: { flexDirection: 'row', alignItems: 'center', justifyContent: 'flex-end', flex: 1 },
  hudAvatarRingUser: { width: 38, height: 38, borderRadius: 19, borderWidth: 2, borderColor: '#2fd8a0', justifyContent: 'center', alignItems: 'center' },
  hudAvatarRingOpp: { width: 38, height: 38, borderRadius: 19, borderWidth: 2, borderColor: '#ec4899', justifyContent: 'center', alignItems: 'center' },
  hudAvatar: { width: 32, height: 32, borderRadius: 16 },
  hudPlayerName: { color: '#ffffff', fontSize: 12, fontWeight: '800', maxWidth: 68 },
  hudScoreUser: { color: '#2fd8a0', fontSize: 10.5, fontWeight: '900' },
  hudScoreOpp: { color: '#f472b6', fontSize: 10.5, fontWeight: '900' },
  hudCenterCol: { alignItems: 'center', paddingHorizontal: 8 },
  roundPillBadge: { backgroundColor: 'rgba(124, 92, 255, 0.22)', borderRadius: 8, paddingHorizontal: 8, paddingVertical: 2, marginBottom: 4 },
  roundPillText: { color: '#c4b5fd', fontSize: 9.5, fontWeight: '900' },
  timerUrgentBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 8,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  timerDangerBadge: { backgroundColor: 'rgba(255, 92, 122, 0.18)', borderColor: 'rgba(255, 92, 122, 0.45)' },
  timerUrgentText: { color: '#2fd8a0', fontSize: 12.5, fontWeight: '900' },
  timerDangerText: { color: '#ff5c7a' },
  timerTrack: { width: '100%', height: 6, backgroundColor: '#1e194d', borderRadius: 3, overflow: 'hidden', marginBottom: 16 },
  timerFill: { height: '100%', borderRadius: 3 },
  questionCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 18,
    padding: 18,
    marginBottom: 16,
  },
  questionTopicRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 },
  topicBadgePill: { flexDirection: 'row', alignItems: 'center', backgroundColor: 'rgba(124, 92, 255, 0.15)', borderRadius: 8, paddingHorizontal: 8, paddingVertical: 4 },
  topicBadgeText: { color: '#a78bfa', fontSize: 10.5, fontWeight: '800' },
  maxPointHint: { color: '#2fd8a0', fontSize: 10.5, fontWeight: '700' },
  questionTitle: { color: '#ffffff', fontSize: 15.5, fontWeight: '800', lineHeight: 22.5 },
  optionsList: { gap: 10, marginBottom: 16 },
  optionItemBase: { flexDirection: 'row', alignItems: 'center', padding: 14, borderRadius: 14, borderWidth: 1.5 },
  optionItemDefault: { backgroundColor: '#17123d', borderColor: 'rgba(255, 255, 255, 0.08)' },
  optionItemSelected: { backgroundColor: 'rgba(124, 92, 255, 0.15)', borderColor: '#7c5cff' },
  optionItemCorrect: { backgroundColor: 'rgba(47, 216, 160, 0.14)', borderColor: '#2fd8a0' },
  optionItemWrong: { backgroundColor: 'rgba(255, 92, 122, 0.14)', borderColor: '#ff5c7a' },
  optionLetterBoxBase: { width: 28, height: 28, borderRadius: 8, justifyContent: 'center', alignItems: 'center', marginRight: 12 },
  optionLetterBoxDefault: { backgroundColor: 'rgba(255, 255, 255, 0.06)' },
  optionLetterBoxSelected: { backgroundColor: '#7c5cff' },
  optionLetterBoxCorrect: { backgroundColor: '#2fd8a0' },
  optionLetterBoxWrong: { backgroundColor: '#ff5c7a' },
  optionLetterText: { color: '#ffffff', fontSize: 12, fontWeight: '900' },
  optionTextBase: { flex: 1, fontSize: 13.5, fontWeight: '600', lineHeight: 19 },
  optionTextDefault: { color: '#ffffff' },
  feedbackBox: { borderRadius: 16, padding: 16, borderWidth: 1, marginBottom: 16 },
  feedbackBoxCorrect: { backgroundColor: 'rgba(47, 216, 160, 0.1)', borderColor: 'rgba(47, 216, 160, 0.35)' },
  feedbackBoxWrong: { backgroundColor: 'rgba(255, 92, 122, 0.1)', borderColor: 'rgba(255, 92, 122, 0.35)' },
  feedbackHeaderRow: { flexDirection: 'row', alignItems: 'center', marginBottom: 8 },
  feedbackTitle: { fontSize: 14.5, fontWeight: '900', marginLeft: 8 },
  feedbackExplanation: { color: '#d0cde8', fontSize: 12.5, lineHeight: 18, marginBottom: 14 },
  btnNextRound: { backgroundColor: '#7c5cff', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  btnNextRoundText: { color: '#ffffff', fontSize: 13.5, fontWeight: '800' },
  finishedContainer: { alignItems: 'center', paddingVertical: 20 },
  trophyRingBox: { width: 100, height: 100, borderRadius: 50, justifyContent: 'center', alignItems: 'center', borderWidth: 3, marginBottom: 16 },
  trophyWonRing: { backgroundColor: 'rgba(245, 185, 66, 0.14)', borderColor: '#f5b942' },
  trophyLostRing: { backgroundColor: 'rgba(124, 92, 255, 0.14)', borderColor: '#7c5cff' },
  finishedTitle: { color: '#ffffff', fontSize: 22, fontWeight: '900', marginBottom: 4 },
  finishedSubtitle: { color: '#8f8bb0', fontSize: 12.5, textAlign: 'center', marginBottom: 20 },
  scoreboardCard: {
    width: '100%',
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 20,
    paddingVertical: 18,
    paddingHorizontal: 20,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
  },
  scoreboardCol: { alignItems: 'center', flex: 1 },
  scoreAvatar: { width: 48, height: 48, borderRadius: 24, borderWidth: 2, borderColor: '#7c5cff', marginBottom: 6 },
  scoreName: { color: '#ffffff', fontSize: 13, fontWeight: '800', marginBottom: 4 },
  scoreValueUser: { color: '#2fd8a0', fontSize: 20, fontWeight: '900' },
  scoreValueOpp: { color: '#ec4899', fontSize: 20, fontWeight: '900' },
  scoreLabel: { color: '#8f8bb0', fontSize: 10.5, fontWeight: '700', marginTop: 2 },
  scoreDivider: { paddingHorizontal: 12 },
  scoreDividerText: { color: '#7c5cff', fontSize: 16, fontWeight: '900' },
  rewardBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 12,
    paddingVertical: 10,
    paddingHorizontal: 16,
    marginBottom: 22,
  },
  rewardText: { color: '#ffffff', fontSize: 12.5, fontWeight: '700' },
  finishedActionCol: { width: '100%', gap: 10 },
  btnBattleAgain: {
    backgroundColor: '#2fd8a0',
    borderRadius: 14,
    paddingVertical: 14,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
  },
  btnBattleAgainText: { color: '#0c0822', fontSize: 14.5, fontWeight: '900' },
  btnBackLobby: {
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: 'center',
  },
  btnBackLobbyText: { color: '#c4b5fd', fontSize: 13.5, fontWeight: '700' },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(6, 4, 18, 0.85)',
    justifyContent: 'center',
    padding: 18,
  },
  modalBox: {
    backgroundColor: '#15103a',
    borderRadius: 20,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    padding: 18,
  },
  modalTitle: { color: '#fff', fontSize: 16.5, fontWeight: '900' },
  modalDesc: { color: '#9c96c2', fontSize: 12, marginBottom: 12 },
  modalInput: {
    backgroundColor: 'rgba(255,255,255,0.06)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.12)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 9,
    color: '#fff',
    fontSize: 13,
  },
  modalSkillRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 9,
    paddingHorizontal: 10,
    borderRadius: 10,
    marginBottom: 4,
    backgroundColor: 'rgba(255,255,255,0.03)',
  },
  modalSkillRowActive: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderWidth: 1,
    borderColor: '#7c5cff',
  },
  modalSkillText: { color: '#fff', fontSize: 12.5, fontWeight: '600', flex: 1 },
  modalFieldLabel: { color: '#c4b5fd', fontSize: 11.5, fontWeight: '800', marginBottom: 6 },
  pillChoice: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: 'rgba(255,255,255,0.05)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.1)',
    alignItems: 'center',
  },
  pillChoiceActive: { backgroundColor: '#7c5cff', borderColor: '#7c5cff' },
  pillChoiceText: { color: '#fff', fontSize: 11, fontWeight: '800' },
});

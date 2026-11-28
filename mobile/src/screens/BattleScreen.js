import React, { useState, useEffect, useRef } from 'react';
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
  Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import {
  currentUser,
  setCurrentUser,
  subscribeUserChange,
  REGISTERED_USERS,
  apiService,
} from '../config/api';

// 10 Authentic questions approved in db_skillswap2 (`battle_questions`)
const DB_BATTLE_QUESTIONS = [
  {
    id: 1,
    round_no: 1,
    skill: 'Laravel Framework',
    category: 'TEKNOLOGI',
    question:
      'Artisan command mana yang digunakan untuk menjalankan antrean queue worker sebagai daemon background?',
    options: [
      'php artisan queue:work',
      'php artisan queue:listen',
      'php artisan queue:restart',
      'php artisan queue:process',
    ],
    correct_option: 0,
    explanation:
      'Perintah queue:work menjalankan worker sebagai daemon dengan performa optimal tanpa reload framework per job.',
  },
  {
    id: 2,
    round_no: 2,
    skill: 'Laravel Framework',
    category: 'TEKNOLOGI',
    question:
      'Method Eloquent apa yang digunakan untuk mencegah N+1 query problem saat mengambil relasi?',
    options: ['with()', 'load()', 'join()', 'has()'],
    correct_option: 0,
    explanation:
      'Eager loading dengan with() mengeksekusi query relasi dalam satu batch (WHERE IN), mencegah N+1 issue.',
  },
  {
    id: 3,
    round_no: 3,
    skill: 'React Native & Expo',
    category: 'TEKNOLOGI',
    question:
      'Hook apa yang disediakan React Navigation untuk mengakses objek navigation di functional component bersarang?',
    options: [
      'useNavigation()',
      'useRoute()',
      'useHistory()',
      'useNavigator()',
    ],
    correct_option: 0,
    explanation:
      'useNavigation() memberikan akses ke prop navigation tanpa harus passing prop manual melalui pohon komponen.',
  },
  {
    id: 4,
    round_no: 4,
    skill: 'Figma UI/UX Design',
    category: 'DESAIN',
    question:
      'Fitur Figma apa yang paling esensial untuk membuat komponen tombol yang fleksibel menyesuaikan panjang teks dan padding?',
    options: [
      'Auto Layout',
      'Component Sets',
      'Smart Animate',
      'Variant Inspector',
    ],
    correct_option: 0,
    explanation:
      'Auto Layout menerapkan layout berbasis flexbox yang otomatis menyesuaikan padding dan dimensi saat konten berubah.',
  },
  {
    id: 5,
    round_no: 5,
    skill: 'Python for Machine Learning',
    category: 'TEKNOLOGI',
    question:
      'Library Python apa yang menjadi standar industri untuk manipulasi DataFrame dan analisis tabular data?',
    options: ['Pandas', 'NumPy', 'SciPy', 'Matplotlib'],
    correct_option: 0,
    explanation:
      'Pandas menyediakan struktur data DataFrame yang efisien untuk membersihkan dan mentransformasi data tabular.',
  },
  {
    id: 6,
    round_no: 6,
    skill: 'Bahasa Jepang (JLPT N3-N2)',
    category: 'BAHASA',
    question:
      'Manakah partikel bahasa Jepang yang tepat untuk menandai subjek topik utama dalam sebuah kalimat umum?',
    options: ['は (wa)', 'が (ga)', 'を (o)', 'に (ni)'],
    correct_option: 0,
    explanation:
      'Partikel は (dibaca wa) berfungsi sebagai topic marker yang menandai apa yang sedang dibicarakan.',
  },
  {
    id: 7,
    round_no: 7,
    skill: 'Microsoft Excel & Pemodelan Finansial',
    category: 'EXCEL',
    question:
      'Fungsi Excel modern apa yang menggantikan VLOOKUP dengan kemampuan mencari nilai ke kiri maupun kanan tanpa indeks kolom?',
    options: ['XLOOKUP', 'HLOOKUP', 'INDEX-MATCH', 'OFFSET'],
    correct_option: 0,
    explanation:
      'XLOOKUP adalah fungsi modern di Microsoft Excel 365 yang lebih fleksibel, cepat, dan otomatis mencari data ke segala arah.',
  },
  {
    id: 8,
    round_no: 8,
    skill: 'Microsoft Excel & Pemodelan Finansial',
    category: 'EXCEL',
    question:
      'Simbol apa yang digunakan di Microsoft Excel untuk mengunci referensi sel agar bernilai absolut ($) saat disalin?',
    options: [
      '$ (Tanda Dolar)',
      '# (Tanda Pagar)',
      '& (Ampersand)',
      '% (Persen)',
    ],
    correct_option: 0,
    explanation:
      'Tanda $ digunakan untuk membuat referensi sel absolut (misal $A$1) sehingga baris atau kolom tidak bergeser saat diformat.',
  },
  {
    id: 9,
    round_no: 9,
    skill: 'Akuntansi Dasar & Siklus Pembukuan',
    category: 'AKUNTANSI',
    question:
      'Manakah rumusan persamaan dasar akuntansi yang benar dan menjadi fondasi neraca keuangan?',
    options: [
      'Aset = Kewajiban (Liabilitas) + Ekuitas Modal',
      'Aset = Pendapatan - Beban Operasional',
      'Ekuitas = Aset + Utang Lancar',
      'Laba Bersih = Kas Masuk + Modal Saham',
    ],
    correct_option: 0,
    explanation:
      'Persamaan Aset = Kewajiban + Ekuitas adalah prinsip keseimbangan debet-kredit yang mendasari akuntansi berpasangan.',
  },
  {
    id: 10,
    round_no: 10,
    skill: 'Administrasi Perkantoran & Arsip Digital',
    category: 'PERKANTORAN',
    question:
      'Metode pengarsipan dokumen berbasis abjad nama pengirim atau instansi dikenal dengan istilah sistem apa?',
    options: [
      'Alphabetical Filing System',
      'Chronological Filing System',
      'Geographical Filing System',
      'Numerical Dewey System',
    ],
    correct_option: 0,
    explanation:
      'Sistem abjad (Alphabetical) mengelompokkan dokumen berdasarkan urutan nama orang, badan, atau instansi dari A sampai Z.',
  },
];

const getInitials = (name) => {
  if (!name) return 'SS';
  const parts = name.trim().split(/\s+/);
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
};

export default function BattleScreen() {
  const [user, setUser] = useState(currentUser);
  const [battleState, setBattleState] = useState('idle'); // 'idle' | 'searching' | 'countdown' | 'active' | 'finished'
  const [currentRoundIdx, setCurrentRoundIdx] = useState(0);
  const [timeLeft, setTimeLeft] = useState(6.0);
  const [playerScore, setPlayerScore] = useState(0);
  const [opponentScore, setOpponentScore] = useState(0);
  const [selectedOption, setSelectedOption] = useState(null);
  const [roundFeedback, setRoundFeedback] = useState(null);
  const [battleOpponent, setBattleOpponent] = useState(null);
  const [activeBattleId, setActiveBattleId] = useState(null);
  const [rounds, setRounds] = useState([]);
  const [searchCountdown, setSearchCountdown] = useState(3);
  const [battleHistory, setBattleHistory] = useState([]);
  const [selectedSkillCategory, setSelectedSkillCategory] = useState('Semua');

  const timerRef = useRef(null);
  const searchTimerRef = useRef(null);

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
    });
    return unsub;
  }, []);

  // Fetch initial battle history from backend
  useEffect(() => {
    const loadInitData = async () => {
      try {
        const hist = await apiService.getBattleHistory();
        if (hist && Array.isArray(hist)) {
          setBattleHistory(hist);
        }
      } catch (e) {
        // Quiet fallback
      }
    };
    loadInitData();
  }, []);

  // Opponent fallback
  const defaultOpponent =
    REGISTERED_USERS.find((u) => u.id !== user.id) || REGISTERED_USERS[1];
  const opponent = battleOpponent || defaultOpponent;

  // Active round countdown timer (6.0 seconds)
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

  // Start Matchmaking Flow
  const startMatchmaking = async () => {
    setBattleState('searching');
    setSearchCountdown(3);

    // Pick 3 multi-discipline questions
    let candidateQuestions = DB_BATTLE_QUESTIONS;
    if (selectedSkillCategory !== 'Semua') {
      const filtered = DB_BATTLE_QUESTIONS.filter(
        (q) => q.category.toLowerCase() === selectedSkillCategory.toLowerCase()
      );
      if (filtered.length >= 2) candidateQuestions = filtered;
    }

    const shuffled = [...candidateQuestions]
      .sort(() => 0.5 - Math.random())
      .slice(0, 3)
      .map((q, idx) => ({ ...q, round_no: idx + 1 }));

    setRounds(shuffled);

    // Try joining backend battle queue
    try {
      const res = await apiService.joinBattleQueue(user.primaryTeachSkillId || 36);
      if (res && res.status === 'matched' && res.data && res.data.battle) {
        const b = res.data.battle;
        setActiveBattleId(b.id);
        const opp = b.player1_id === user.id ? b.player2 : b.player1;
        if (opp) setBattleOpponent(opp);
      }
    } catch (e) {}

    // Matchmaking counter
    let count = 3;
    searchTimerRef.current = setInterval(() => {
      count -= 1;
      setSearchCountdown(count);
      if (count <= 0) {
        clearInterval(searchTimerRef.current);
        setBattleState('countdown');

        // Reveal opponent and launch battle
        setTimeout(() => {
          setBattleState('active');
          setCurrentRoundIdx(0);
          setTimeLeft(6.0);
          setPlayerScore(0);
          setOpponentScore(0);
          setSelectedOption(null);
          setRoundFeedback(null);
        }, 1200);
      }
    }, 1000);
  };

  const handleTimeout = () => {
    try {
      Vibration.vibrate([0, 100, 50, 100]);
    } catch (e) {}

    setRoundFeedback({
      isCorrect: false,
      points: 0,
      text: 'Waktu Habis! (0 Poin)',
      explanation: 'Waktu menjawab 6.0 detik telah habis untuk ronde ini.',
    });
    setOpponentScore((prev) => prev + 110);

    if (activeBattleId) {
      const round = rounds[currentRoundIdx];
      if (round && round.id) {
        apiService
          .submitBattleAnswer(activeBattleId, round.id, null, 6000)
          .catch(() => {});
      }
    }
  };

  const handleSelectOption = (idx) => {
    if (selectedOption !== null || roundFeedback !== null) return;

    clearInterval(timerRef.current);
    setSelectedOption(idx);

    const round = rounds[currentRoundIdx];
    const isCorrect = idx === round.correct_option;

    let points = 0;
    if (isCorrect) {
      points = 100 + Math.round(100 * (timeLeft / 6.0));
      try {
        Vibration.vibrate(50);
      } catch (e) {}
    } else {
      try {
        Vibration.vibrate([0, 80, 50, 80]);
      } catch (e) {}
    }

    setPlayerScore((prev) => prev + points);

    // Realistic opponent score simulation based on tier
    const oppEarned = isCorrect
      ? Math.max(85, points - Math.floor(Math.random() * 30))
      : Math.floor(Math.random() * 2) === 0
      ? 120
      : 0;
    setOpponentScore((prev) => prev + oppEarned);

    setRoundFeedback({
      isCorrect,
      points,
      explanation: round.explanation,
    });

    if (activeBattleId && round.id) {
      const timeTakenMs = Math.round((6.0 - timeLeft) * 1000);
      apiService
        .submitBattleAnswer(activeBattleId, round.id, idx, timeTakenMs)
        .catch(() => {});
    }
  };

  const handleNextRound = () => {
    if (currentRoundIdx + 1 < rounds.length) {
      setCurrentRoundIdx((prev) => prev + 1);
      setTimeLeft(6.0);
      setSelectedOption(null);
      setRoundFeedback(null);
    } else {
      setBattleState('finished');
      const isWon = playerScore >= opponentScore;
      const earnedXp = isWon ? 100 : 35;

      const newXp = (user.xp || 0) + earnedXp;
      const newLvl = Math.floor(newXp / 300) + 1;

      setCurrentUser({
        ...user,
        xp: newXp,
        level: newLvl,
      });

      apiService
        .getBattleHistory()
        .then((hist) => {
          if (hist && Array.isArray(hist)) setBattleHistory(hist);
        })
        .catch(() => {});
    }
  };

  const currentRound = rounds[currentRoundIdx] || rounds[0];
  const progressRatio = Math.max(0, Math.min(1, timeLeft / 6.0));
  const isWon = playerScore >= opponentScore;

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      showsVerticalScrollIndicator={false}
    >
      {/* ================= 1. IDLE / LOBBY STATE ================= */}
      {battleState === 'idle' && (
        <View>
          {/* Header Hero Banner */}
          <View style={styles.lobbyHeader}>
            <View style={styles.badgeLiveRow}>
              <View style={styles.liveDot} />
              <Text style={styles.badgeLiveText}>ARENA DUEL 1V1 REAL-TIME</Text>
            </View>
            <Text style={styles.lobbyTitle}>Uji Ketangkasan Intelektual ⚔️</Text>
            <Text style={styles.lobbySubtitle}>
              Tantang sesama rekan komunitas dalam kuis multidisiplin 3 ronde. Jawab cepat dan tepat dalam 6 detik untuk merebut bonus XP!
            </Text>
          </View>

          {/* VS Match Card Preview */}
          <View style={styles.fighterCard}>
            {/* Player You */}
            <View style={styles.fighterSide}>
              <View style={styles.fighterAvatarRing}>
                <Image
                  source={{ uri: user.avatar }}
                  style={styles.fighterAvatar}
                />
              </View>
              <Text style={styles.fighterName} numberOfLines={1}>
                {user.name.split(' ')[0]}
              </Text>
              <View style={styles.fighterTierPill}>
                <Text style={styles.fighterTierText}>
                  LVL {user?.level ?? 1} • {user?.xp ?? 0} XP
                </Text>
              </View>
            </View>

            {/* VS Badge in Center */}
            <View style={styles.vsCenterCol}>
              <View style={styles.vsCircle}>
                <Text style={styles.vsCircleText}>VS</Text>
              </View>
              <Text style={styles.vsMatchRate}>Smart Match</Text>
            </View>

            {/* Opponent Placeholder */}
            <View style={[styles.fighterSide, { alignItems: 'center' }]}>
              <View
                style={[
                  styles.fighterAvatarRing,
                  { borderColor: 'rgba(236, 72, 153, 0.6)' },
                ]}
              >
                <Image
                  source={{ uri: opponent.avatar }}
                  style={styles.fighterAvatar}
                />
              </View>
              <Text style={styles.fighterName} numberOfLines={1}>
                {opponent.name.split(' ')[0]}
              </Text>
              <View style={[styles.fighterTierPill, styles.fighterTierOpponent]}>
                <Text style={styles.fighterTierText}>
                  LVL {opponent.level || 1} • Rival
                </Text>
              </View>
            </View>
          </View>

          {/* Category Filter Pills */}
          <View style={styles.categorySection}>
            <Text style={styles.sectionHeaderLabel}>PILIH BIDANG KEAHLIAN DUEL:</Text>
            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              style={{ marginTop: 8 }}
            >
              {[
                'Semua',
                'Teknologi',
                'Desain',
                'Bahasa',
                'Excel',
                'Akuntansi',
                'Perkantoran',
              ].map((cat) => {
                const isActive = selectedSkillCategory === cat;
                return (
                  <TouchableOpacity
                    key={cat}
                    style={[
                      styles.catFilterPill,
                      isActive && styles.catFilterPillActive,
                    ]}
                    onPress={() => setSelectedSkillCategory(cat)}
                    activeOpacity={0.8}
                  >
                    <Text
                      style={[
                        styles.catFilterText,
                        isActive && styles.catFilterTextActive,
                      ]}
                    >
                      {cat}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </ScrollView>
          </View>

          {/* Rule Cards Grid */}
          <View style={styles.rulesGrid}>
            <View style={styles.ruleBox}>
              <View style={[styles.ruleIconCircle, { backgroundColor: 'rgba(239, 68, 68, 0.15)' }]}>
                <Ionicons name="timer-outline" size={18} color="#ff5c7a" />
              </View>
              <Text style={styles.ruleTitle}>6.0 Detik / Soal</Text>
              <Text style={styles.ruleSub}>Refleks cepat menentukan perolehan skor</Text>
            </View>

            <View style={styles.ruleBox}>
              <View style={[styles.ruleIconCircle, { backgroundColor: 'rgba(124, 92, 255, 0.15)' }]}>
                <Ionicons name="layers-outline" size={18} color="#a78bfa" />
              </View>
              <Text style={styles.ruleTitle}>3 Ronde Studi Kasus</Text>
              <Text style={styles.ruleSub}>Soal standar industri terverifikasi DB</Text>
            </View>

            <View style={styles.ruleBox}>
              <View style={[styles.ruleIconCircle, { backgroundColor: 'rgba(47, 216, 160, 0.15)' }]}>
                <Ionicons name="flash-outline" size={18} color="#2fd8a0" />
              </View>
              <Text style={styles.ruleTitle}>+100 XP Juara</Text>
              <Text style={styles.ruleSub}>Dongkrak peringkat &amp; reputasi akun</Text>
            </View>
          </View>

          {/* Big CTA Matchmaking Button */}
          <TouchableOpacity
            style={styles.btnStartMatch}
            onPress={startMatchmaking}
            activeOpacity={0.88}
          >
            <View style={styles.btnStartMatchContent}>
              <Ionicons
                name="flash"
                size={20}
                color="#0c0822"
                style={{ marginRight: 8 }}
              />
              <Text style={styles.btnStartMatchText}>
                Mulai Matchmaking 1v1
              </Text>
            </View>
          </TouchableOpacity>

          {/* Riwayat Duel */}
          {battleHistory.length > 0 && (
            <View style={styles.historyCard}>
              <View style={styles.historyHeaderRow}>
                <Ionicons
                  name="shield-checkmark-outline"
                  size={16}
                  color="#2fd8a0"
                  style={{ marginRight: 6 }}
                />
                <Text style={styles.historyTitle}>Riwayat Pertandingan Terakhir</Text>
              </View>

              {battleHistory.slice(0, 4).map((bh, idx) => {
                const isWinner = bh.winner_id === user.id;
                const oppName =
                  bh.player1_id === user.id
                    ? bh.player2?.name
                    : bh.player1?.name;
                return (
                  <View key={bh.id || idx} style={styles.historyItem}>
                    <View style={{ flex: 1, paddingRight: 8 }}>
                      <Text style={styles.historySkillText}>
                        {bh.skill?.name || 'Duel Multidisiplin'}
                      </Text>
                      <Text style={styles.historyOppText}>
                        Lawan: {oppName || 'Mitra Komunitas'}
                      </Text>
                    </View>
                    <View style={{ alignItems: 'flex-end' }}>
                      <View
                        style={[
                          styles.historyStatusBadge,
                          isWinner
                            ? styles.badgeWinner
                            : styles.badgeFinished,
                        ]}
                      >
                        <Text
                          style={[
                            styles.historyStatusBadgeText,
                            isWinner
                              ? styles.textWinner
                              : styles.textFinished,
                          ]}
                        >
                          {isWinner ? 'Menang +100 XP' : 'Selesai'}
                        </Text>
                      </View>
                      <Text style={styles.historyScoreText}>
                        Skor: {bh.player1_score ?? 200} - {bh.player2_score ?? 150}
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
      {(battleState === 'searching' || battleState === 'countdown') && (
        <View style={styles.searchingContainer}>
          <View style={styles.radarOuterRing}>
            <View style={styles.radarMiddleRing}>
              <View style={styles.radarCoreCircle}>
                <Ionicons name="flash" size={36} color="#2fd8a0" />
              </View>
            </View>
          </View>

          <Text style={styles.searchingTitle}>
            {battleState === 'searching'
              ? 'Menghubungkan ke Lawan Tanding...'
              : 'Lawan Ditemukan! Bersiap...'}
          </Text>
          <Text style={styles.searchingSub}>
            Mencocokkan keahlian dengan {opponent.name} (Tingkat Kemahiran Seimbang)
          </Text>

          <View style={styles.searchingCountdownPill}>
            <Ionicons
              name="timer-outline"
              size={16}
              color="#f5b942"
              style={{ marginRight: 6 }}
            />
            <Text style={styles.searchingCountdownText}>
              Duel dimulai dalam 00:0{searchCountdown} detik
            </Text>
          </View>
        </View>
      )}

      {/* ================= 3. ACTIVE BATTLE HUD & ARENA ================= */}
      {battleState === 'active' && (
        <View>
          {/* Executive Battle HUD Header */}
          <View style={styles.hudCard}>
            {/* Player You */}
            <View style={styles.hudPlayerLeft}>
              <View style={styles.hudAvatarRingUser}>
                <Image source={{ uri: user.avatar }} style={styles.hudAvatar} />
              </View>
              <View style={{ marginLeft: 8 }}>
                <Text style={styles.hudPlayerName} numberOfLines={1}>
                  {user.name.split(' ')[0]}
                </Text>
                <Text style={styles.hudScoreUser}>{playerScore} Pts</Text>
              </View>
            </View>

            {/* Center: Round & Timer */}
            <View style={styles.hudCenterCol}>
              <View style={styles.roundPillBadge}>
                <Text style={styles.roundPillText}>
                  RONDE {currentRound.round_no || currentRoundIdx + 1}/3
                </Text>
              </View>
              <View
                style={[
                  styles.timerUrgentBadge,
                  timeLeft <= 2.2 && styles.timerDangerBadge,
                ]}
              >
                <Ionicons
                  name="timer-outline"
                  size={13}
                  color={timeLeft <= 2.2 ? '#ff5c7a' : '#2fd8a0'}
                  style={{ marginRight: 3 }}
                />
                <Text
                  style={[
                    styles.timerUrgentText,
                    timeLeft <= 2.2 && styles.timerDangerText,
                  ]}
                >
                  {Number(timeLeft ?? 0).toFixed(1)}s
                </Text>
              </View>
            </View>

            {/* Player Opponent */}
            <View style={styles.hudPlayerRight}>
              <View style={{ alignItems: 'flex-end', marginRight: 8 }}>
                <Text style={styles.hudPlayerName} numberOfLines={1}>
                  {opponent.name.split(' ')[0]}
                </Text>
                <Text style={styles.hudScoreOpp}>{opponentScore} Pts</Text>
              </View>
              <View style={styles.hudAvatarRingOpp}>
                <Image
                  source={{ uri: opponent.avatar }}
                  style={styles.hudAvatar}
                />
              </View>
            </View>
          </View>

          {/* Shrinking Countdown Progress Bar */}
          <View style={styles.timerTrack}>
            <View
              style={[
                styles.timerFill,
                {
                  width: `${progressRatio * 100}%`,
                  backgroundColor:
                    timeLeft <= 2.2 ? '#ff5c7a' : '#2fd8a0',
                },
              ]}
            />
          </View>

          {/* Question Card */}
          <View style={styles.questionCard}>
            <View style={styles.questionTopicRow}>
              <View style={styles.topicBadgePill}>
                <Ionicons
                  name="book-outline"
                  size={12}
                  color="#a78bfa"
                  style={{ marginRight: 4 }}
                />
                <Text style={styles.topicBadgeText}>
                  {currentRound.skill || 'STUDI KASUS'}
                </Text>
              </View>
              <Text style={styles.maxPointHint}>Maks. 200 Pts</Text>
            </View>
            <Text style={styles.questionTitle}>{currentRound.question}</Text>
          </View>

          {/* 4 Interactive Multiple-Choice Options */}
          <View style={styles.optionsList}>
            {currentRound.options.map((opt, idx) => {
              const isSelected = selectedOption === idx;
              let optionStyle = styles.optionItemDefault;
              let textStyle = styles.optionTextDefault;
              let letterStyle = styles.optionLetterBoxDefault;

              if (isSelected && !roundFeedback) {
                optionStyle = styles.optionItemSelected;
                letterStyle = styles.optionLetterBoxSelected;
              } else if (roundFeedback) {
                if (idx === currentRound.correct_option) {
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
                  onPress={() => handleSelectOption(idx)}
                >
                  <View style={[styles.optionLetterBoxBase, letterStyle]}>
                    <Text style={styles.optionLetterText}>
                      {String.fromCharCode(65 + idx)}
                    </Text>
                  </View>
                  <Text style={[styles.optionTextBase, textStyle]}>{opt}</Text>
                </TouchableOpacity>
              );
            })}
          </View>

          {/* Round Feedback Bottom Alert */}
          {roundFeedback && (
            <View
              style={[
                styles.feedbackBox,
                roundFeedback.isCorrect
                  ? styles.feedbackBoxCorrect
                  : styles.feedbackBoxWrong,
              ]}
            >
              <View style={styles.feedbackHeaderRow}>
                <Ionicons
                  name={
                    roundFeedback.isCorrect
                      ? 'checkmark-circle'
                      : 'close-circle'
                  }
                  size={22}
                  color={roundFeedback.isCorrect ? '#2fd8a0' : '#ff5c7a'}
                />
                <Text
                  style={[
                    styles.feedbackTitle,
                    { color: roundFeedback.isCorrect ? '#2fd8a0' : '#ff5c7a' },
                  ]}
                >
                  {roundFeedback.isCorrect
                    ? `Benar! +${roundFeedback.points} Poin 🎉`
                    : 'Kurang Tepat! 😅'}
                </Text>
              </View>

              {roundFeedback.explanation ? (
                <Text style={styles.feedbackExplanation}>
                  {roundFeedback.explanation}
                </Text>
              ) : null}

              <TouchableOpacity
                style={styles.btnNextRound}
                onPress={handleNextRound}
                activeOpacity={0.88}
              >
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

      {/* ================= 4. RESULTS / VICTORY STATE ================= */}
      {battleState === 'finished' && (
        <View style={styles.finishedContainer}>
          <View
            style={[
              styles.trophyRingBox,
              isWon ? styles.trophyWonRing : styles.trophyLostRing,
            ]}
          >
            <Ionicons
              name={isWon ? 'trophy' : 'medal-outline'}
              size={54}
              color={isWon ? '#f5b942' : '#a78bfa'}
            />
          </View>

          <Text style={styles.finishedTitle}>
            {isWon ? 'Kemenangan Gemilang! 🎉' : 'Pertarungan Sengit! 🥈'}
          </Text>
          <Text style={styles.finishedSubtitle}>
            {isWon
              ? 'Refleks & pemahaman materimu luar biasa cepat!'
              : 'Selisih poin sangat tipis, terus asah keahlianmu!'}
          </Text>

          {/* Scoreboard Comparison Card */}
          <View style={styles.scoreboardCard}>
            {/* You */}
            <View style={styles.scoreboardCol}>
              <Image source={{ uri: user.avatar }} style={styles.scoreAvatar} />
              <Text style={styles.scoreName} numberOfLines={1}>
                {user.name.split(' ')[0]}
              </Text>
              <Text style={styles.scoreValueUser}>{playerScore}</Text>
              <Text style={styles.scoreLabel}>POIN KAMU</Text>
            </View>

            <View style={styles.scoreDivider}>
              <Text style={styles.scoreDividerText}>VS</Text>
            </View>

            {/* Opponent */}
            <View style={styles.scoreboardCol}>
              <Image
                source={{ uri: opponent.avatar }}
                style={styles.scoreAvatar}
              />
              <Text style={styles.scoreName} numberOfLines={1}>
                {opponent.name.split(' ')[0]}
              </Text>
              <Text style={styles.scoreValueOpp}>{opponentScore}</Text>
              <Text style={styles.scoreLabel}>POIN LAWAN</Text>
            </View>
          </View>

          {/* Reward XP Banner */}
          <View style={styles.rewardBanner}>
            <Ionicons name="flash" size={18} color="#2fd8a0" style={{ marginRight: 6 }} />
            <Text style={styles.rewardText}>
              +{isWon ? '100' : '35'} XP telah ditambahkan ke profil Anda!
            </Text>
          </View>

          {/* Action Buttons */}
          <View style={styles.finishedActionCol}>
            <TouchableOpacity
              style={styles.btnBattleAgain}
              onPress={startMatchmaking}
              activeOpacity={0.88}
            >
              <Ionicons
                name="flash"
                size={18}
                color="#0c0822"
                style={{ marginRight: 6 }}
              />
              <Text style={styles.btnBattleAgainText}>Mainkan Duel Lagi</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.btnBackLobby}
              onPress={() => setBattleState('idle')}
              activeOpacity={0.8}
            >
              <Text style={styles.btnBackLobbyText}>Kembali ke Lobby</Text>
            </TouchableOpacity>
          </View>
        </View>
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0f0b24',
  },
  content: {
    padding: 16,
    paddingBottom: 110,
  },

  // 1. LOBBY HEADER
  lobbyHeader: {
    marginBottom: 16,
  },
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
  liveDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: '#ec4899',
    marginRight: 6,
  },
  badgeLiveText: {
    color: '#f472b6',
    fontSize: 9.5,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  lobbyTitle: {
    fontSize: 22,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.3,
    marginBottom: 4,
  },
  lobbySubtitle: {
    fontSize: 12.5,
    color: '#8f8bb0',
    lineHeight: 18,
  },

  // FIGHTER PREVIEW CARD
  fighterCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 20,
    paddingVertical: 18,
    paddingHorizontal: 16,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.2,
    shadowRadius: 10,
    elevation: 3,
  },
  fighterSide: {
    alignItems: 'center',
    flex: 1,
  },
  fighterAvatarRing: {
    width: 58,
    height: 58,
    borderRadius: 29,
    borderWidth: 2,
    borderColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 6,
  },
  fighterAvatar: {
    width: 50,
    height: 50,
    borderRadius: 25,
  },
  fighterName: {
    color: '#ffffff',
    fontSize: 13.5,
    fontWeight: '800',
    marginBottom: 3,
  },
  fighterTierPill: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  fighterTierOpponent: {
    backgroundColor: 'rgba(236, 72, 153, 0.2)',
  },
  fighterTierText: {
    color: '#c4b5fd',
    fontSize: 9.5,
    fontWeight: '800',
  },
  vsCenterCol: {
    alignItems: 'center',
    paddingHorizontal: 12,
  },
  vsCircle: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.4,
    shadowRadius: 8,
    elevation: 4,
    marginBottom: 4,
  },
  vsCircleText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '900',
    letterSpacing: 0.5,
  },
  vsMatchRate: {
    color: '#8f8bb0',
    fontSize: 10,
    fontWeight: '700',
  },

  // CATEGORY FILTER
  categorySection: {
    marginBottom: 16,
  },
  sectionHeaderLabel: {
    color: '#8f8bb0',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.8,
  },
  catFilterPill: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 999,
    paddingHorizontal: 13,
    paddingVertical: 6,
    marginRight: 8,
  },
  catFilterPillActive: {
    backgroundColor: '#7c5cff',
    borderColor: '#7c5cff',
  },
  catFilterText: {
    color: '#8f8bb0',
    fontSize: 11.5,
    fontWeight: '700',
  },
  catFilterTextActive: {
    color: '#ffffff',
    fontWeight: '800',
  },

  // RULES GRID
  rulesGrid: {
    flexDirection: 'row',
    gap: 8,
    marginBottom: 18,
  },
  ruleBox: {
    flex: 1,
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 14,
    padding: 10,
    alignItems: 'center',
    textAlign: 'center',
  },
  ruleIconCircle: {
    width: 32,
    height: 32,
    borderRadius: 16,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 6,
  },
  ruleTitle: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '800',
    textAlign: 'center',
    marginBottom: 2,
  },
  ruleSub: {
    color: '#8f8bb0',
    fontSize: 9.5,
    textAlign: 'center',
    lineHeight: 13,
  },

  // START MATCH BUTTON
  btnStartMatch: {
    backgroundColor: '#2fd8a0',
    borderRadius: 16,
    paddingVertical: 14,
    alignItems: 'center',
    marginBottom: 20,
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 10,
    elevation: 4,
  },
  btnStartMatchContent: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  btnStartMatchText: {
    color: '#0c0822',
    fontSize: 15,
    fontWeight: '900',
    letterSpacing: 0.2,
  },

  // RIWAYAT DUEL
  historyCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 18,
    padding: 16,
  },
  historyHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  historyTitle: {
    color: '#ffffff',
    fontSize: 13.5,
    fontWeight: '800',
  },
  historyItem: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.05)',
  },
  historySkillText: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '700',
  },
  historyOppText: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 2,
  },
  historyStatusBadge: {
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    marginBottom: 2,
  },
  badgeWinner: {
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.3)',
  },
  badgeFinished: {
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
  },
  historyStatusBadgeText: {
    fontSize: 10,
    fontWeight: '800',
  },
  textWinner: {
    color: '#2fd8a0',
  },
  textFinished: {
    color: '#94a3b8',
  },
  historyScoreText: {
    color: '#8f8bb0',
    fontSize: 10,
  },

  // 2. MATCHMAKING SCREEN
  searchingContainer: {
    alignItems: 'center',
    paddingVertical: 40,
    paddingHorizontal: 16,
  },
  radarOuterRing: {
    width: 140,
    height: 140,
    borderRadius: 70,
    backgroundColor: 'rgba(47, 216, 160, 0.06)',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 24,
  },
  radarMiddleRing: {
    width: 100,
    height: 100,
    borderRadius: 50,
    backgroundColor: 'rgba(47, 216, 160, 0.14)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  radarCoreCircle: {
    width: 64,
    height: 64,
    borderRadius: 32,
    backgroundColor: '#17123d',
    borderWidth: 2,
    borderColor: '#2fd8a0',
    justifyContent: 'center',
    alignItems: 'center',
  },
  searchingTitle: {
    color: '#ffffff',
    fontSize: 18,
    fontWeight: '900',
    textAlign: 'center',
    marginBottom: 6,
  },
  searchingSub: {
    color: '#8f8bb0',
    fontSize: 12.5,
    textAlign: 'center',
    lineHeight: 18,
    marginBottom: 16,
  },
  searchingCountdownPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.35)',
    borderRadius: 999,
    paddingHorizontal: 14,
    paddingVertical: 6,
  },
  searchingCountdownText: {
    color: '#f5b942',
    fontSize: 12,
    fontWeight: '800',
  },

  // 3. BATTLE HUD & QUESTION
  hudCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 18,
    padding: 12,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  hudPlayerLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
  },
  hudPlayerRight: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'flex-end',
    flex: 1,
  },
  hudAvatarRingUser: {
    width: 38,
    height: 38,
    borderRadius: 19,
    borderWidth: 1.5,
    borderColor: '#2fd8a0',
  },
  hudAvatarRingOpp: {
    width: 38,
    height: 38,
    borderRadius: 19,
    borderWidth: 1.5,
    borderColor: '#ec4899',
  },
  hudAvatar: {
    width: '100%',
    height: '100%',
    borderRadius: 19,
  },
  hudPlayerName: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
  },
  hudScoreUser: {
    color: '#2fd8a0',
    fontSize: 13,
    fontWeight: '900',
  },
  hudScoreOpp: {
    color: '#ec4899',
    fontSize: 13,
    fontWeight: '900',
  },
  hudCenterCol: {
    alignItems: 'center',
    paddingHorizontal: 6,
  },
  roundPillBadge: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    marginBottom: 4,
  },
  roundPillText: {
    color: '#c4b5fd',
    fontSize: 9.5,
    fontWeight: '800',
  },
  timerUrgentBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  timerUrgentText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '800',
  },
  timerDangerBadge: {
    backgroundColor: 'rgba(255, 92, 122, 0.2)',
  },
  timerDangerText: {
    color: '#ff5c7a',
  },

  // TIMER TRACK BAR
  timerTrack: {
    height: 6,
    borderRadius: 999,
    backgroundColor: '#130f2e',
    overflow: 'hidden',
    marginBottom: 14,
  },
  timerFill: {
    height: '100%',
    borderRadius: 999,
  },

  // QUESTION CARD
  questionCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 18,
    padding: 16,
    marginBottom: 14,
  },
  questionTopicRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  topicBadgePill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  topicBadgeText: {
    color: '#c4b5fd',
    fontSize: 9.5,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  maxPointHint: {
    color: '#f5b942',
    fontSize: 10.5,
    fontWeight: '800',
  },
  questionTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
    lineHeight: 22,
  },

  // OPTIONS LIST
  optionsList: {
    gap: 10,
    marginBottom: 16,
  },
  optionItemBase: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: 14,
    borderWidth: 1.5,
    padding: 12,
  },
  optionItemDefault: {
    backgroundColor: '#17123d',
    borderColor: 'rgba(255, 255, 255, 0.08)',
  },
  optionItemSelected: {
    backgroundColor: 'rgba(124, 92, 255, 0.18)',
    borderColor: '#7c5cff',
  },
  optionItemCorrect: {
    backgroundColor: 'rgba(47, 216, 160, 0.18)',
    borderColor: '#2fd8a0',
  },
  optionItemWrong: {
    backgroundColor: 'rgba(255, 92, 122, 0.18)',
    borderColor: '#ff5c7a',
  },
  optionLetterBoxBase: {
    width: 28,
    height: 28,
    borderRadius: 8,
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
  },
  optionLetterBoxDefault: {
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
  },
  optionLetterBoxSelected: {
    backgroundColor: '#7c5cff',
  },
  optionLetterBoxCorrect: {
    backgroundColor: '#2fd8a0',
  },
  optionLetterBoxWrong: {
    backgroundColor: '#ff5c7a',
  },
  optionLetterText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
  },
  optionTextBase: {
    flex: 1,
    color: '#ffffff',
    fontSize: 13,
    lineHeight: 18,
  },
  optionTextDefault: {},

  // ROUND FEEDBACK
  feedbackBox: {
    borderRadius: 16,
    borderWidth: 1.5,
    padding: 14,
    marginTop: 6,
    marginBottom: 20,
  },
  feedbackBoxCorrect: {
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderColor: '#2fd8a0',
  },
  feedbackBoxWrong: {
    backgroundColor: 'rgba(255, 92, 122, 0.12)',
    borderColor: '#ff5c7a',
  },
  feedbackHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 4,
  },
  feedbackTitle: {
    fontSize: 14.5,
    fontWeight: '800',
    marginLeft: 6,
  },
  feedbackExplanation: {
    color: '#e2e8f0',
    fontSize: 11.5,
    lineHeight: 16,
    marginBottom: 12,
    marginTop: 4,
  },
  btnNextRound: {
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingVertical: 11,
    alignItems: 'center',
  },
  btnNextRoundText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },

  // 4. FINISHED VICTORY SCREEN
  finishedContainer: {
    alignItems: 'center',
    paddingVertical: 20,
  },
  trophyRingBox: {
    width: 96,
    height: 96,
    borderRadius: 48,
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 2,
    marginBottom: 14,
  },
  trophyWonRing: {
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    borderColor: '#f5b942',
  },
  trophyLostRing: {
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    borderColor: '#7c5cff',
  },
  finishedTitle: {
    color: '#ffffff',
    fontSize: 22,
    fontWeight: '900',
    marginBottom: 4,
  },
  finishedSubtitle: {
    color: '#8f8bb0',
    fontSize: 12.5,
    textAlign: 'center',
    marginBottom: 20,
  },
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
  scoreboardCol: {
    alignItems: 'center',
    flex: 1,
  },
  scoreAvatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    borderWidth: 2,
    borderColor: '#7c5cff',
    marginBottom: 6,
  },
  scoreName: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
    marginBottom: 4,
  },
  scoreValueUser: {
    color: '#2fd8a0',
    fontSize: 24,
    fontWeight: '900',
  },
  scoreValueOpp: {
    color: '#ec4899',
    fontSize: 24,
    fontWeight: '900',
  },
  scoreLabel: {
    color: '#8f8bb0',
    fontSize: 9.5,
    fontWeight: '800',
    letterSpacing: 0.5,
    marginTop: 2,
  },
  scoreDivider: {
    paddingHorizontal: 12,
  },
  scoreDividerText: {
    color: '#7c5cff',
    fontSize: 16,
    fontWeight: '900',
  },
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
  rewardText: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '700',
  },
  finishedActionCol: {
    width: '100%',
    gap: 10,
  },
  btnBattleAgain: {
    backgroundColor: '#2fd8a0',
    borderRadius: 14,
    paddingVertical: 14,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    elevation: 4,
  },
  btnBattleAgainText: {
    color: '#0c0822',
    fontSize: 14.5,
    fontWeight: '900',
  },
  btnBackLobby: {
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: 'center',
  },
  btnBackLobbyText: {
    color: '#c4b5fd',
    fontSize: 13.5,
    fontWeight: '700',
  },
});

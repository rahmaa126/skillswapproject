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
} from 'react-native';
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
      'Persamaan dasar akuntansi selalu berimbang: Harta/Aset = Kewajiban/Utang + Modal/Ekuitas pemilik.',
  },
  {
    id: 10,
    round_no: 10,
    skill: 'Desain Grafis Canva',
    question:
      'Format file ekspor mana di Canva yang paling direkomendasikan untuk hasil cetak fisik resolusi tajam dengan opsi CMYK?',
    options: [
      'PDF Cetak (PDF Print)',
      'GIF Animasi',
      'JPG Standar 72 DPI',
      'MP4 Video',
    ],
    correct_option: 0,
    explanation:
      'PDF Cetak mempertahankan resolusi 300 DPI dan mendukung profil warna CMYK untuk percetakan offset profesional.',
  },
];

export default function BattleScreen() {
  const [user, setUser] = useState(currentUser);
  const [battleState, setBattleState] = useState('idle'); // 'idle' | 'searching' | 'active' | 'finished'
  const [rounds, setRounds] = useState(DB_BATTLE_QUESTIONS.slice(0, 3));
  const [currentRoundIdx, setCurrentRoundIdx] = useState(0);
  const [timeLeft, setTimeLeft] = useState(6.0);
  const [selectedOption, setSelectedOption] = useState(null);
  const [roundFeedback, setRoundFeedback] = useState(null);
  const [playerScore, setPlayerScore] = useState(0);
  const [opponentScore, setOpponentScore] = useState(0);
  const [activeBattleId, setActiveBattleId] = useState(null);
  const [battleHistory, setBattleHistory] = useState([]);
  const [battleOpponent, setBattleOpponent] = useState(null);
  const [availableSkills, setAvailableSkills] = useState([]);
  const [selectedSkillId, setSelectedSkillId] = useState(36);

  const timerRef = useRef(null);

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
    });
    return unsub;
  }, []);

  // Fetch battle history & available skills
  useEffect(() => {
    const loadInitData = async () => {
      try {
        const [hist, skills] = await Promise.all([
          apiService.getBattleHistory(),
          apiService.getSkills(),
        ]);
        if (hist && Array.isArray(hist)) {
          setBattleHistory(hist);
        }
        if (skills && Array.isArray(skills)) {
          setAvailableSkills(skills);
          if (skills.length > 0 && !selectedSkillId) {
            setSelectedSkillId(skills[0].id);
          }
        }
      } catch (e) {
        console.warn('Battle init notice:', e);
      }
    };
    loadInitData();
  }, []);

  // Opponent based on actual DB users or matched opponent
  const defaultOpponent =
    REGISTERED_USERS.find((u) => u.id !== user.id) || REGISTERED_USERS[1];
  const opponent = battleOpponent || defaultOpponent;

  // Timer effect during active round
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

  const startMatchmaking = async () => {
    const skillId = selectedSkillId || user.primaryTeachSkillId || 36;
    setBattleState('searching');

    let backendMatched = false;
    try {
      const res = await apiService.joinBattleQueue(skillId);
      if (res && res.status === 'matched' && res.data && res.data.battle) {
        backendMatched = true;
        const b = res.data.battle;
        setActiveBattleId(b.id);
        const opp = b.player1_id === user.id ? b.player2 : b.player1;
        if (opp) setBattleOpponent(opp);

        if (b.rounds && b.rounds.length > 0) {
          const apiRounds = b.rounds.map((r, idx) => ({
            id: r.question?.id || idx + 1,
            round_no: r.round_no || idx + 1,
            skill: b.skill?.name || 'Duel Keahlian',
            question: r.question?.question || 'Pertanyaan Duel',
            options: Array.isArray(r.question?.options)
              ? r.question.options
              : typeof r.question?.options === 'string'
              ? JSON.parse(r.question.options)
              : ['A', 'B', 'C', 'D'],
            correct_option: Number(r.question?.correct_option ?? 0),
            explanation: r.question?.explanation || 'Jawaban diverifikasi berdasarkan silabus.',
          }));
          setRounds(apiRounds);
        }
      }
    } catch (e) {
      console.warn('Backend match join fallback:', e);
    }

    if (!backendMatched) {
      // Offline / immediate bot match resilience
      const shuffled = [...DB_BATTLE_QUESTIONS]
        .sort(() => 0.5 - Math.random())
        .slice(0, 3)
        .map((q, idx) => ({ ...q, round_no: idx + 1 }));
      setRounds(shuffled);
    }

    setTimeout(() => {
      setBattleState('active');
      setCurrentRoundIdx(0);
      setTimeLeft(6.0);
      setPlayerScore(0);
      setOpponentScore(0);
      setSelectedOption(null);
      setRoundFeedback(null);
    }, 1800);
  };

  const handleTimeout = () => {
    setRoundFeedback({
      isCorrect: false,
      points: 0,
      text: 'Waktu Habis! (0 Poin)',
    });
    setOpponentScore((prev) => prev + 120);

    if (activeBattleId) {
      const round = rounds[currentRoundIdx];
      if (round && round.id) {
        apiService.submitBattleAnswer(activeBattleId, round.id, null, 6000).catch(() => {});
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
    }

    setPlayerScore((prev) => prev + points);
    const oppRoundScore = isCorrect ? Math.max(90, points - 25) : 130;
    setOpponentScore((prev) => prev + oppRoundScore);

    setRoundFeedback({
      isCorrect,
      points,
      explanation: round.explanation,
    });

    // Report answer to backend if active battle
    if (activeBattleId && round.id) {
      const timeTakenMs = Math.round((6.0 - timeLeft) * 1000);
      apiService.submitBattleAnswer(activeBattleId, round.id, idx, timeTakenMs).catch(() => {});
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
      // Award XP if won
      const isWon = playerScore >= opponentScore;
      const xpPool = 100 + (user.xp_tier || 50);
      const earnedXp = isWon ? Math.round(xpPool * 0.7) : Math.round(xpPool * 0.3);

      setCurrentUser({
        ...user,
        xp: (user.xp || 0) + earnedXp,
      });

      // Refresh battle history
      apiService.getBattleHistory().then((hist) => {
        if (hist && Array.isArray(hist)) setBattleHistory(hist);
      }).catch(() => {});
    }
  };

  const currentRound = rounds[currentRoundIdx] || rounds[0];
  const progressRatio = Math.max(0, Math.min(1, timeLeft / 6.0));

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      showsVerticalScrollIndicator={false}
    >
      {battleState === 'idle' && (
        <View style={styles.idleContainer}>
          <View style={styles.arenaHeaderBox}>
            <View style={styles.arenaBadge}>
              <Text style={styles.arenaBadgeText}>KOMPETISI LIVE</Text>
            </View>
            <Text style={styles.arenaTitle}>Arena Duel 1v1</Text>
            <Text style={styles.arenaSubtitle}>
              Tantang sesama anggota di{' '}
              <Text style={{ color: '#fbbf24', fontWeight: 'bold' }}>
                Tier {user.xp_tier}
              </Text>
              . Jawab 3 soal multidisiplin secepat mungkin untuk bonus skor kecepatan!
            </Text>
          </View>

          <View style={styles.rulesCard}>
            <Text style={styles.rulesHeader}>📜 Peraturan Pertarungan:</Text>
            <Text style={styles.ruleItem}>
              • Batas waktu menjawab:{' '}
              <Text style={{ color: '#ef4444', fontWeight: 'bold' }}>
                6.0 Detik
              </Text>{' '}
              per ronde.
            </Text>
            <Text style={styles.ruleItem}>
              • Jawaban Benar = 100 poin + bonus kecepatan live.
            </Text>
            <Text style={styles.ruleItem}>
              • XP Pool ={' '}
              <Text style={{ color: '#fbbf24', fontWeight: 'bold' }}>
                {100 + user.xp_tier} XP
              </Text>{' '}
              diberikan kepada pemenang.
            </Text>
          </View>

          <TouchableOpacity
            style={styles.startBattleBtn}
            onPress={startMatchmaking}
            activeOpacity={0.85}
          >
            <Text style={styles.startBattleBtnText}>
              Cari Lawan Matchmaking 🚀
            </Text>
          </TouchableOpacity>

          {/* Riwayat Duel Parity with Web */}
          {battleHistory.length > 0 && (
            <View style={styles.historyCard}>
              <Text style={styles.historyTitle}>⚔️ Riwayat Duel Terakhir</Text>
              {battleHistory.slice(0, 5).map((bh, idx) => {
                const isWinner = bh.winner_id === user.id;
                const oppName = bh.player1_id === user.id ? bh.player2?.name : bh.player1?.name;
                return (
                  <View key={bh.id || idx} style={styles.historyRow}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.historySkillText}>{bh.skill?.name || 'Duel Keahlian'}</Text>
                      <Text style={styles.historyOppText}>vs {oppName || 'Lawan'}</Text>
                    </View>
                    <View style={{ alignItems: 'flex-end' }}>
                      <Text style={[styles.historyStatusText, { color: isWinner ? '#10b981' : '#f59e0b' }]}>
                        {isWinner ? 'Menang 🏆' : 'Selesai 🥈'}
                      </Text>
                      <Text style={styles.historyScoreText}>
                        {bh.player1_score} - {bh.player2_score}
                      </Text>
                    </View>
                  </View>
                );
              })}
            </View>
          )}
        </View>
      )}

      {battleState === 'searching' && (
        <View style={[styles.idleContainer, { paddingVertical: 60 }]}>
          <View style={styles.radarCircle}>
            <Text style={{ fontSize: 32 }}>⚔️</Text>
          </View>
          <Text style={styles.searchingTitle}>Mencari Lawan Tanding...</Text>
          <Text style={styles.searchingSub}>
            Menghubungkan ke {opponent.name} di Tier {user.xp_tier}
          </Text>
          <View style={styles.searchingBadge}>
            <Text style={styles.searchingBadgeText}>
              Bank Soal: {DB_BATTLE_QUESTIONS.length} Soal DB Terverifikasi
            </Text>
          </View>
        </View>
      )}

      {battleState === 'active' && (
        <View>
          {/* Battle HUD */}
          <View style={styles.hudCard}>
            <View style={styles.hudPlayer}>
              <Image source={{ uri: user.avatar }} style={styles.hudAvatar} />
              <View>
                <Text style={styles.hudName}>{user.name}</Text>
                <Text style={styles.hudScore}>{playerScore} Pts</Text>
              </View>
            </View>

            <View style={styles.hudCenter}>
              <View style={styles.vsBadge}>
                <Text style={styles.hudVs}>VS</Text>
              </View>
              <Text style={styles.hudRound}>Ronde {currentRound.round_no}/3</Text>
            </View>

            <View style={[styles.hudPlayer, { justifyContent: 'flex-end' }]}>
              <View style={{ alignItems: 'flex-end', marginRight: 8 }}>
                <Text style={styles.hudName}>{opponent.name}</Text>
                <Text style={[styles.hudScore, { color: '#ec4899' }]}>
                  {opponentScore} Pts
                </Text>
              </View>
              <Image
                source={{ uri: opponent.avatar }}
                style={[styles.hudAvatar, { borderColor: '#ec4899' }]}
              />
            </View>
          </View>

          {/* Countdown Timer Bar */}
          <View style={styles.timerBarContainer}>
            <View
              style={[
                styles.timerBarFill,
                {
                  width: `${progressRatio * 100}%`,
                  backgroundColor:
                    timeLeft <= 2.0 ? '#ef4444' : '#8b5cf6',
                },
              ]}
            />
          </View>
          <View style={styles.timerNumberRow}>
            <Text style={styles.timerSkill}>Topik: {currentRound.skill}</Text>
            <Text
              style={[
                styles.timerSec,
                timeLeft <= 2.0 && { color: '#ef4444', fontWeight: '900' },
              ]}
            >
              ⏱️ {Number(timeLeft ?? 0).toFixed(1)}s
            </Text>
          </View>

          {/* Question Box */}
          <View style={styles.questionCard}>
            <Text style={styles.questionText}>{currentRound.question}</Text>
          </View>

          {/* Options */}
          {currentRound.options.map((opt, idx) => {
            let itemStyle = styles.optionCard;
            if (selectedOption === idx) {
              itemStyle = [styles.optionCard, styles.optionSelected];
            }
            if (roundFeedback) {
              if (idx === currentRound.correct_option) {
                itemStyle = [styles.optionCard, styles.optionCorrect];
              } else if (selectedOption === idx && !roundFeedback.isCorrect) {
                itemStyle = [styles.optionCard, styles.optionWrong];
              }
            }

            return (
              <TouchableOpacity
                key={idx}
                style={itemStyle}
                activeOpacity={0.8}
                onPress={() => handleSelectOption(idx)}
              >
                <View style={styles.optionLetterBadge}>
                  <Text style={styles.optionLetter}>
                    {String.fromCharCode(65 + idx)}
                  </Text>
                </View>
                <Text style={styles.optionText}>{opt}</Text>
              </TouchableOpacity>
            );
          })}

          {/* Round Feedback Banner */}
          {roundFeedback && (
            <View
              style={[
                styles.feedbackBox,
                roundFeedback.isCorrect
                  ? styles.feedbackCorrect
                  : styles.feedbackWrong,
              ]}
            >
              <Text style={styles.feedbackTitle}>
                {roundFeedback.isCorrect
                  ? `Benar! +${roundFeedback.points} Poin 🎉`
                  : 'Kurang Tepat! 😅'}
              </Text>
              {roundFeedback.explanation ? (
                <Text style={styles.feedbackDesc}>
                  {roundFeedback.explanation}
                </Text>
              ) : null}
              <TouchableOpacity
                style={styles.nextRoundBtn}
                onPress={handleNextRound}
                activeOpacity={0.8}
              >
                <Text style={styles.nextRoundBtnText}>
                  {currentRoundIdx + 1 < rounds.length
                    ? 'Ronde Selanjutnya ➔'
                    : 'Lihat Hasil Pertarungan 🏆'}
                </Text>
              </TouchableOpacity>
            </View>
          )}
        </View>
      )}

      {battleState === 'finished' && (
        <View style={styles.resultContainer}>
          <Text style={{ fontSize: 48, marginBottom: 8 }}>
            {playerScore >= opponentScore ? '🏆' : '🥈'}
          </Text>
          <Text style={styles.resultTitle}>
            {playerScore >= opponentScore ? 'Kamu Menang!' : 'Pertandingan Ketat!'}
          </Text>
          <Text style={styles.resultDesc}>
            {playerScore >= opponentScore
              ? `Luar biasa! Kamu mengalahkan ${opponent.name} dan berhak mendapatkan bonus XP.`
              : `Kerja bagus! Selisih skor tipis dengan ${opponent.name}. Coba lagi untuk menaikkan peringkat.`}
          </Text>

          <View style={styles.scoreComparisonCard}>
            <View style={styles.scoreCol}>
              <Text style={styles.scoreLabel}>Skor Kamu</Text>
              <Text style={styles.scoreVal}>{playerScore}</Text>
            </View>
            <View style={styles.scoreDivider} />
            <View style={styles.scoreCol}>
              <Text style={styles.scoreLabel}>Skor {opponent.name}</Text>
              <Text style={[styles.scoreVal, { color: '#ec4899' }]}>
                {opponentScore}
              </Text>
            </View>
          </View>

          <TouchableOpacity
            style={styles.startBattleBtn}
            onPress={() => setBattleState('idle')}
            activeOpacity={0.85}
          >
            <Text style={styles.startBattleBtnText}>Kembali ke Lobi Arena</Text>
          </TouchableOpacity>
        </View>
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  content: {
    padding: 16,
    paddingBottom: 120,
  },
  center: {
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },
  lockedTitle: {
    color: '#ffffff',
    fontSize: 20,
    fontWeight: '800',
    marginBottom: 8,
  },
  lockedDesc: {
    color: '#94a3b8',
    fontSize: 14,
    textAlign: 'center',
    lineHeight: 20,
    marginBottom: 12,
  },
  lockedSub: {
    color: '#64748b',
    fontSize: 12,
  },

  idleContainer: {
    alignItems: 'center',
    paddingVertical: 12,
  },
  arenaHeaderBox: {
    alignItems: 'center',
    marginBottom: 20,
  },
  arenaBadge: {
    backgroundColor: 'rgba(245, 158, 11, 0.15)',
    borderWidth: 1,
    borderColor: '#f59e0b',
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 999,
    marginBottom: 8,
  },
  arenaBadgeText: {
    color: '#f59e0b',
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  arenaTitle: {
    color: '#ffffff',
    fontSize: 24,
    fontWeight: '900',
    marginBottom: 8,
  },
  arenaSubtitle: {
    color: '#8e8bb3',
    fontSize: 13,
    textAlign: 'center',
    lineHeight: 19,
    paddingHorizontal: 16,
  },

  rulesCard: {
    width: '100%',
    backgroundColor: '#100b2c',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 16,
    padding: 16,
    marginBottom: 24,
  },
  rulesHeader: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
    marginBottom: 10,
  },
  ruleItem: {
    color: '#8e8bb3',
    fontSize: 12,
    lineHeight: 20,
    marginBottom: 4,
  },

  startBattleBtn: {
    width: '100%',
    backgroundColor: '#7c5cff',
    paddingVertical: 14,
    borderRadius: 14,
    alignItems: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.4,
    shadowRadius: 14,
    elevation: 6,
  },
  startBattleBtnText: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },

  radarCircle: {
    width: 80,
    height: 80,
    borderRadius: 40,
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderWidth: 2,
    borderColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 20,
  },
  searchingTitle: {
    color: '#ffffff',
    fontSize: 18,
    fontWeight: '800',
    marginBottom: 6,
  },
  searchingSub: {
    color: '#8e8bb3',
    fontSize: 13,
    marginBottom: 16,
  },
  searchingBadge: {
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
  },
  searchingBadgeText: {
    color: '#c4b5fd',
    fontSize: 11,
    fontWeight: '700',
  },

  // HUD
  hudCard: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    backgroundColor: '#100b2c',
    borderRadius: 18,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 14,
    marginBottom: 14,
  },
  hudPlayer: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    flex: 1,
  },
  hudAvatar: {
    width: 40,
    height: 40,
    borderRadius: 20,
    borderWidth: 1.5,
    borderColor: '#7c5cff',
  },
  hudName: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '700',
  },
  hudScore: {
    color: '#2fd8a0',
    fontSize: 14,
    fontWeight: '800',
  },
  hudCenter: {
    alignItems: 'center',
    paddingHorizontal: 8,
  },
  vsBadge: {
    backgroundColor: 'rgba(239, 68, 68, 0.2)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 6,
    marginBottom: 2,
  },
  hudVs: {
    color: '#ef4444',
    fontSize: 11,
    fontWeight: '900',
  },
  hudRound: {
    color: '#8e8bb3',
    fontSize: 10,
    fontWeight: '700',
  },

  timerBarContainer: {
    height: 6,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 3,
    overflow: 'hidden',
    marginBottom: 6,
  },
  timerBarFill: {
    height: '100%',
    borderRadius: 3,
  },
  timerNumberRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  timerSkill: {
    color: '#a78bfa',
    fontSize: 11,
    fontWeight: '700',
  },
  timerSec: {
    color: '#f5b942',
    fontSize: 13,
    fontWeight: '800',
  },

  questionCard: {
    backgroundColor: '#15103a',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    padding: 18,
    marginBottom: 14,
  },
  questionText: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '700',
    lineHeight: 22,
  },

  optionCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#100b2c',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 12,
    marginBottom: 10,
  },
  optionSelected: {
    borderColor: '#7c5cff',
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
  },
  optionCorrect: {
    borderColor: '#2fd8a0',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
  },
  optionWrong: {
    borderColor: '#ef4444',
    backgroundColor: 'rgba(239, 68, 68, 0.15)',
  },
  optionLetterBadge: {
    width: 26,
    height: 26,
    borderRadius: 13,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
  },
  optionLetter: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
  },
  optionText: {
    color: '#e2e8f0',
    fontSize: 13,
    fontWeight: '600',
    flex: 1,
  },

  feedbackBox: {
    borderRadius: 14,
    padding: 14,
    marginTop: 6,
    borderWidth: 1,
  },
  feedbackCorrect: {
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderColor: 'rgba(47, 216, 160, 0.4)',
  },
  feedbackWrong: {
    backgroundColor: 'rgba(239, 68, 68, 0.12)',
    borderColor: 'rgba(239, 68, 68, 0.4)',
  },
  feedbackTitle: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
    marginBottom: 4,
  },
  feedbackDesc: {
    color: '#cbd5e1',
    fontSize: 12,
    lineHeight: 18,
    marginBottom: 12,
  },
  nextRoundBtn: {
    backgroundColor: '#7c5cff',
    paddingVertical: 10,
    borderRadius: 10,
    alignItems: 'center',
  },
  nextRoundBtnText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },

  resultContainer: {
    alignItems: 'center',
    paddingVertical: 24,
  },
  resultTitle: {
    color: '#ffffff',
    fontSize: 22,
    fontWeight: '900',
    marginBottom: 8,
  },
  resultDesc: {
    color: '#8e8bb3',
    fontSize: 13,
    textAlign: 'center',
    lineHeight: 19,
    paddingHorizontal: 16,
    marginBottom: 20,
  },
  scoreComparisonCard: {
    flexDirection: 'row',
    width: '100%',
    backgroundColor: '#100b2c',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 16,
    marginBottom: 24,
  },
  scoreCol: {
    flex: 1,
    alignItems: 'center',
  },
  scoreLabel: {
    color: '#8e8bb3',
    fontSize: 12,
    fontWeight: '600',
    marginBottom: 4,
  },
  scoreVal: {
    color: '#2fd8a0',
    fontSize: 26,
    fontWeight: '900',
  },
  scoreDivider: {
    width: 1,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
  },
  historyCard: {
    width: '100%',
    backgroundColor: '#100b2c',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 16,
    marginTop: 20,
  },
  historyTitle: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
    marginBottom: 12,
  },
  historyRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.05)',
  },
  historySkillText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },
  historyOppText: {
    color: '#8e8bb3',
    fontSize: 11,
    marginTop: 2,
  },
  historyStatusText: {
    fontSize: 12,
    fontWeight: '800',
  },
  historyScoreText: {
    color: '#94a3b8',
    fontSize: 11,
    marginTop: 2,
  },
});

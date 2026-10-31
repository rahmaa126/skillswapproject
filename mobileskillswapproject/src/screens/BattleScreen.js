import React, { useState, useEffect, useRef } from 'react';
import { View, Text, StyleSheet, ScrollView, TouchableOpacity, Alert } from 'react-native';
import { currentUser } from '../config/api';

const SAMPLE_ROUNDS = [
  {
    round_no: 1,
    skill: 'Microsoft Excel',
    question: 'Fungsi Excel modern apa yang menggantikan VLOOKUP dengan kemampuan pencarian ke kiri maupun ke kanan secara fleksibel?',
    options: [
      '=XLOOKUP()',
      '=INDEX_MATCH()',
      '=LOOKUP_EX()',
      '=SEARCH()',
    ],
    correct_option: 0,
    explanation: 'XLOOKUP menggantikan VLOOKUP dan HLOOKUP tanpa batasan kolom pencarian harus di kiri.',
  },
  {
    round_no: 2,
    skill: 'Akuntansi Dasar',
    question: 'Berdasarkan persamaan dasar akuntansi, rumus yang benar untuk posisi keuangan adalah?',
    options: [
      'Aset = Liabilitas + Ekuitas',
      'Aset = Liabilitas - Ekuitas',
      'Liabilitas = Aset + Ekuitas',
      'Ekuitas = Liabilitas + Aset',
    ],
    correct_option: 0,
    explanation: 'Persamaan dasar akuntansi adalah Aset = Liabilitas + Ekuitas (Kewajiban + Modal).',
  },
  {
    round_no: 3,
    skill: 'Desain Grafis (Canva & Cetak)',
    question: 'Format profil warna standar yang wajib digunakan saat mengekspor materi desain untuk dicetak fisik adalah?',
    options: [
      'CMYK (Cyan Magenta Yellow Black)',
      'RGB (Red Green Blue)',
      'HEX Code Color',
      'HSL (Hue Saturation Lightness)',
    ],
    correct_option: 0,
    explanation: 'CMYK adalah standar model warna 4-tinta untuk percetakan fisik, sedangkan RGB untuk tampilan layar digital.',
  },
];

export default function BattleScreen() {
  const user = currentUser;
  const [battleState, setBattleState] = useState('idle'); // 'idle' | 'searching' | 'active' | 'finished'
  const [currentRoundIdx, setCurrentRoundIdx] = useState(0);
  const [timeLeft, setTimeLeft] = useState(6.0);
  const [selectedOption, setSelectedOption] = useState(null);
  const [roundFeedback, setRoundFeedback] = useState(null);
  const [playerScore, setPlayerScore] = useState(0);
  const [opponentScore, setOpponentScore] = useState(0);

  const timerRef = useRef(null);

  // Check battle eligibility
  if (!user.can_battle) {
    return (
      <View style={[styles.container, styles.center]}>
        <Text style={{ fontSize: 48, marginBottom: 12 }}>🔒</Text>
        <Text style={styles.lockedTitle}>Arena Battle Terkunci</Text>
        <Text style={styles.lockedDesc}>
          Kamu membutuhkan minimal <Text style={{ color: '#fbbf24', fontWeight: 'bold' }}>XP Tier 50 (50 XP)</Text> untuk masuk ke arena matchmaking 1v1.
        </Text>
        <Text style={styles.lockedSub}>XP kamu saat ini: {user.xp} XP (Tier {user.xp_tier})</Text>
      </View>
    );
  }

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

  const startMatchmaking = () => {
    setBattleState('searching');
    setTimeout(() => {
      setBattleState('active');
      setCurrentRoundIdx(0);
      setTimeLeft(6.0);
      setPlayerScore(0);
      setOpponentScore(0);
      setSelectedOption(null);
      setRoundFeedback(null);
    }, 2000);
  };

  const handleTimeout = () => {
    setRoundFeedback({
      isCorrect: false,
      points: 0,
      text: 'Waktu Habis! (0 Poin)',
    });
    // Opponent gets score
    setOpponentScore((prev) => prev + 120);
  };

  const handleSelectOption = (idx) => {
    if (selectedOption !== null || roundFeedback !== null) return;

    clearInterval(timerRef.current);
    setSelectedOption(idx);

    const round = SAMPLE_ROUNDS[currentRoundIdx];
    const isCorrect = (idx === round.correct_option);

    let points = 0;
    if (isCorrect) {
      // Rumus Speed Bonus: 100 + 100 * (sisa_waktu / 6)
      points = 100 + Math.round(100 * (timeLeft / 6.0));
    }

    setPlayerScore((prev) => prev + points);
    // Opponent random realistic score
    const oppRoundScore = isCorrect ? Math.max(90, points - 25) : 130;
    setOpponentScore((prev) => prev + oppRoundScore);

    setRoundFeedback({
      isCorrect,
      points,
      explanation: round.explanation,
    });
  };

  const handleNextRound = () => {
    if (currentRoundIdx + 1 < SAMPLE_ROUNDS.length) {
      setCurrentRoundIdx((prev) => prev + 1);
      setTimeLeft(6.0);
      setSelectedOption(null);
      setRoundFeedback(null);
    } else {
      setBattleState('finished');
    }
  };

  const currentRound = SAMPLE_ROUNDS[currentRoundIdx];
  const progressRatio = Math.max(0, Math.min(1, timeLeft / 6.0));

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      {battleState === 'idle' && (
        <View style={styles.idleContainer}>
          <Text style={styles.arenaTitle}>⚔️ 1v1 Battle Arena</Text>
          <Text style={styles.arenaSubtitle}>
            Tantang sesama master di <Text style={{ color: '#fbbf24', fontWeight: 'bold' }}>Tier {user.xp_tier}</Text>. Jawab 3 soal AI secepat mungkin untuk bonus skor!
          </Text>

          <View style={styles.rulesCard}>
            <Text style={styles.rulesHeader}>📜 Peraturan Pertarungan:</Text>
            <Text style={styles.ruleItem}>&bull; Waktu menjawab: <Text style={{ color: '#ef4444', fontWeight: 'bold' }}>6 Detik</Text> per soal.</Text>
            <Text style={styles.ruleItem}>&bull; Jawaban Benar = 100 + (Sisa Waktu/6 * 100) poin.</Text>
            <Text style={styles.ruleItem}>&bull; XP Pool = <Text style={{ color: '#fbbf24', fontWeight: 'bold' }}>100 + Tier = {100 + user.xp_tier} XP</Text> dibagi proporsional ke pemenang.</Text>
          </View>

          <TouchableOpacity style={styles.startBattleBtn} onPress={startMatchmaking}>
            <Text style={styles.startBattleBtnText}>Cari Lawan Matchmaking 🚀</Text>
          </TouchableOpacity>
        </View>
      )}

      {battleState === 'searching' && (
        <View style={[styles.idleContainer, { paddingVertical: 60 }]}>
          <Text style={{ fontSize: 48, marginBottom: 16 }}>⏳</Text>
          <Text style={styles.searchingTitle}>Mencari Lawan Seimbang...</Text>
          <Text style={styles.searchingSub}>Menghubungkan ke lawan dengan Skill sama di Tier {user.xp_tier}</Text>
          <View style={styles.searchingBadge}>
            <Text style={styles.searchingBadgeText}>Skill: Excel, Akuntansi & Desain &bull; Tier {user.xp_tier}</Text>
          </View>
        </View>
      )}

      {battleState === 'active' && (
        <View>
          {/* Battle HUD */}
          <View style={styles.hudCard}>
            <View style={styles.hudPlayer}>
              <Text style={styles.hudName}>{user.name}</Text>
              <Text style={styles.hudScore}>{playerScore} Pts</Text>
            </View>
            <View style={styles.hudCenter}>
              <Text style={styles.hudVs}>VS</Text>
              <Text style={styles.hudRound}>Ronde {currentRound.round_no}/3</Text>
            </View>
            <View style={[styles.hudPlayer, { alignItems: 'flex-end' }]}>
              <Text style={styles.hudName}>Siti (Tier {user.xp_tier})</Text>
              <Text style={[styles.hudScore, { color: '#ec4899' }]}>{opponentScore} Pts</Text>
            </View>
          </View>

          {/* Countdown Timer Bar */}
          <View style={styles.timerBarContainer}>
            <View style={[styles.timerBarFill, { width: `${progressRatio * 100}%` }]} />
          </View>
          <View style={styles.timerNumberRow}>
            <Text style={styles.timerSkill}>{currentRound.skill}</Text>
            <Text style={[styles.timerSec, timeLeft <= 2.0 && { color: '#ef4444' }]}>
              ⏱️ {timeLeft.toFixed(1)} Detik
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
                <Text style={styles.optionLetter}>{String.fromCharCode(65 + idx)}</Text>
                <Text style={styles.optionText}>{opt}</Text>
              </TouchableOpacity>
            );
          })}

          {/* Feedback & Next Button */}
          {roundFeedback && (
            <View style={styles.feedbackCard}>
              <Text style={[styles.feedbackTitle, roundFeedback.isCorrect ? { color: '#34d399' } : { color: '#f87171' }]}>
                {roundFeedback.isCorrect ? `Benar! +${roundFeedback.points} Poin Speed Bonus 🎉` : 'Salah / Terlewat! 0 Poin'}
              </Text>
              {roundFeedback.explanation && (
                <Text style={styles.feedbackExp}>{roundFeedback.explanation}</Text>
              )}
              <TouchableOpacity style={styles.nextRoundBtn} onPress={handleNextRound}>
                <Text style={styles.nextRoundBtnText}>
                  {currentRoundIdx + 1 < SAMPLE_ROUNDS.length ? 'Lanjut ke Ronde Berikutnya &rarr;' : 'Lihat Hasil Battle 🏆'}
                </Text>
              </TouchableOpacity>
            </View>
          )}
        </View>
      )}

      {battleState === 'finished' && (
        <View style={styles.finishCard}>
          <Text style={{ fontSize: 48, marginBottom: 8 }}>
            {playerScore > opponentScore ? '👑' : (playerScore === opponentScore ? '🤝' : '🥈')}
          </Text>
          <Text style={styles.finishTitle}>
            {playerScore > opponentScore ? 'KAMU MENANG!' : (playerScore === opponentScore ? 'SERI (DRAW)' : 'BATTLE SELESAI')}
          </Text>
          <Text style={styles.finishSubtitle}>
            Skor Akhir: <Text style={{ color: '#6366f1', fontWeight: 'bold' }}>{playerScore}</Text> vs <Text style={{ color: '#ec4899', fontWeight: 'bold' }}>{opponentScore}</Text>
          </Text>

          <View style={styles.xpRewardBox}>
            <Text style={styles.xpRewardLabel}>DISTRIBUSI XP POOL</Text>
            <Text style={styles.xpRewardValue}>
              +{playerScore > opponentScore ? Math.round((100 + user.xp_tier) * 0.7) : Math.round((100 + user.xp_tier) * 0.3)} XP
            </Text>
            <Text style={styles.xpRewardDesc}>
              XP otomatis masuk ke profilmu dan memperkuat posisi di Leaderboard!
            </Text>
          </View>

          <TouchableOpacity style={styles.startBattleBtn} onPress={() => setBattleState('idle')}>
            <Text style={styles.startBattleBtnText}>Kembali ke Lobi Arena</Text>
          </TouchableOpacity>
        </View>
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#090d16' },
  content: { padding: 16, paddingBottom: 100 },
  center: { justifyContent: 'center', alignItems: 'center', padding: 24 },

  lockedTitle: { color: '#ffffff', fontSize: 20, fontWeight: '800', marginBottom: 8 },
  lockedDesc: { color: '#94a3b8', fontSize: 13, textAlign: 'center', lineHeight: 18, marginBottom: 8 },
  lockedSub: { color: '#64748b', fontSize: 12 },

  idleContainer: { alignItems: 'center', paddingVertical: 20 },
  arenaTitle: { color: '#ffffff', fontSize: 24, fontWeight: '900', marginBottom: 8 },
  arenaSubtitle: { color: '#cbd5e1', fontSize: 13, textAlign: 'center', lineHeight: 18, marginBottom: 20 },

  rulesCard: { backgroundColor: '#161d2f', borderRadius: 16, padding: 16, borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)', width: '100%', marginBottom: 24 },
  rulesHeader: { color: '#ffffff', fontSize: 14, fontWeight: '700', marginBottom: 8 },
  ruleItem: { color: '#94a3b8', fontSize: 12, lineHeight: 18, marginBottom: 4 },

  startBattleBtn: { backgroundColor: '#6366f1', width: '100%', paddingVertical: 14, borderRadius: 14, alignItems: 'center' },
  startBattleBtnText: { color: '#ffffff', fontSize: 15, fontWeight: '800' },

  searchingTitle: { color: '#ffffff', fontSize: 18, fontWeight: '800', marginBottom: 6 },
  searchingSub: { color: '#94a3b8', fontSize: 12, textAlign: 'center', marginBottom: 14 },
  searchingBadge: { backgroundColor: 'rgba(99, 102, 241, 0.2)', paddingHorizontal: 12, paddingVertical: 6, borderRadius: 8 },
  searchingBadgeText: { color: '#a5b4fc', fontSize: 12, fontWeight: '600' },

  hudCard: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', backgroundColor: '#161d2f', padding: 14, borderRadius: 14, marginBottom: 12 },
  hudPlayer: { flex: 1 },
  hudName: { color: '#cbd5e1', fontSize: 12, fontWeight: '600' },
  hudScore: { color: '#818cf8', fontSize: 18, fontWeight: '900', marginTop: 2 },
  hudCenter: { alignItems: 'center', paddingHorizontal: 10 },
  hudVs: { color: '#ef4444', fontWeight: '900', fontSize: 14 },
  hudRound: { color: '#94a3b8', fontSize: 10, marginTop: 2 },

  timerBarContainer: { height: 6, backgroundColor: 'rgba(255,255,255,0.1)', borderRadius: 3, overflow: 'hidden', marginBottom: 6 },
  timerBarFill: { height: '100%', backgroundColor: '#6366f1' },
  timerNumberRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 12 },
  timerSkill: { color: '#94a3b8', fontSize: 11, fontWeight: '600' },
  timerSec: { color: '#fbbf24', fontSize: 12, fontWeight: '800' },

  questionCard: { backgroundColor: '#1e1b4b', padding: 18, borderRadius: 14, borderWidth: 1, borderColor: '#6366f1', marginBottom: 14 },
  questionText: { color: '#ffffff', fontSize: 15, fontWeight: '700', lineHeight: 22 },

  optionCard: { flexDirection: 'row', alignItems: 'center', backgroundColor: '#161d2f', padding: 14, borderRadius: 12, borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)', marginBottom: 10 },
  optionSelected: { borderColor: '#6366f1', backgroundColor: 'rgba(99, 102, 241, 0.15)' },
  optionCorrect: { borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.2)' },
  optionWrong: { borderColor: '#ef4444', backgroundColor: 'rgba(239, 68, 68, 0.2)' },
  optionLetter: { width: 24, height: 24, borderRadius: 12, backgroundColor: 'rgba(255,255,255,0.1)', color: '#ffffff', textAlign: 'center', lineHeight: 24, fontSize: 12, fontWeight: 'bold', marginRight: 10 },
  optionText: { color: '#f8fafc', fontSize: 13, flex: 1 },

  feedbackCard: { backgroundColor: '#161d2f', padding: 14, borderRadius: 14, borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)', marginTop: 8 },
  feedbackTitle: { fontSize: 14, fontWeight: '800', marginBottom: 4 },
  feedbackExp: { color: '#94a3b8', fontSize: 11, lineHeight: 16, marginBottom: 12 },
  nextRoundBtn: { backgroundColor: '#4f46e5', paddingVertical: 10, borderRadius: 10, alignItems: 'center' },
  nextRoundBtnText: { color: '#ffffff', fontSize: 13, fontWeight: '700' },

  finishCard: { backgroundColor: '#161d2f', borderRadius: 20, padding: 24, alignItems: 'center', borderWidth: 1, borderColor: 'rgba(255,255,255,0.1)' },
  finishTitle: { color: '#ffffff', fontSize: 22, fontWeight: '900', marginBottom: 4 },
  finishSubtitle: { color: '#94a3b8', fontSize: 14, marginBottom: 16 },
  xpRewardBox: { backgroundColor: 'rgba(251, 191, 36, 0.1)', borderColor: 'rgba(251, 191, 36, 0.3)', borderWidth: 1, borderRadius: 14, padding: 16, width: '100%', alignItems: 'center', marginBottom: 20 },
  xpRewardLabel: { color: '#fbbf24', fontSize: 11, fontWeight: '800' },
  xpRewardValue: { color: '#ffffff', fontSize: 26, fontWeight: '900', marginVertical: 4 },
  xpRewardDesc: { color: '#cbd5e1', fontSize: 11, textAlign: 'center' },
});

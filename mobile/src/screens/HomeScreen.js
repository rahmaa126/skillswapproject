import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  Image,
  Alert,
  Modal,
  ActivityIndicator,
  Vibration,
} from 'react-native';
import {
  currentUser,
  setCurrentUser,
  mobileAppState,
  subscribeUserChange,
  REGISTERED_USERS,
  apiService,
} from '../config/api';

const DAYS_OF_WEEK = [
  { label: 'Sen', active: true },
  { label: 'Sel', active: true },
  { label: 'Rab', active: true },
  { label: 'Kam', active: true },
  { label: 'Jum', active: true },
  { label: 'Sab', active: false },
  { label: 'Min', active: false },
];

const formatRating = (rating) => {
  const num = Number(rating);
  return !isNaN(num) && isFinite(num) ? num.toFixed(1) : '5.0';
};

export default function HomeScreen({ onNavigate }) {
  const [user, setUser] = useState(currentUser);
  const [pendingRequests, setPendingRequests] = useState(
    mobileAppState.pendingSwapRequests
  );
  const [activeSwaps, setActiveSwaps] = useState(mobileAppState.activeSwaps);

  // Notifications State
  const [isNotifModalOpen, setIsNotifModalOpen] = useState(false);
  const [notificationsList, setNotificationsList] = useState([]);
  const [unreadNotifCount, setUnreadNotifCount] = useState(0);

  const fetchNotifications = async () => {
    try {
      const res = await apiService.getNotifications();
      if (res && res.data) {
        setNotificationsList(res.data);
        setUnreadNotifCount(res.unread_count || 0);
      }
    } catch (e) {
      console.warn('Notifications fetch fallback:', e);
    }
  };

  useEffect(() => {
    fetchNotifications();
    const timer = setInterval(fetchNotifications, 10000);
    return () => clearInterval(timer);
  }, []);

  const handleMarkAllNotifsRead = async () => {
    try {
      await apiService.markAllNotificationsRead();
      setUnreadNotifCount(0);
      setNotificationsList((prev) => prev.map((n) => ({ ...n, is_read: 1 })));
    } catch (e) {}
  };

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
    });
    return unsub;
  }, []);

  const xpInCurrentLevel = user.xp % 300;

  // Duolingo Practice Arena State
  const [isPracticeModalOpen, setIsPracticeModalOpen] = useState(false);
  const [practiceSkill, setPracticeSkill] = useState({ id: null, name: 'Desain Grafis Canva', category: 'DESAIN', level: 'INTERMEDIATE' });
  const [practiceQuestions, setPracticeQuestions] = useState([]);
  const [currentQIndex, setCurrentQIndex] = useState(0);
  const [selectedOption, setSelectedOption] = useState(null);
  const [isAnswerChecked, setIsAnswerChecked] = useState(false);
  const [correctCount, setCorrectCount] = useState(0);
  const [earnedPracticeXp, setEarnedPracticeXp] = useState(0);
  const [isQuizCompleted, setIsQuizCompleted] = useState(false);
  const [isLoadingQuestions, setIsLoadingQuestions] = useState(false);
  const [isClaimingXp, setIsClaimingXp] = useState(false);

  // Fallback Questions Bank (Ensures flawless offline resilience on mobile)
  const FALLBACK_QUESTIONS = [
    {
      id: 'fb1',
      question: 'Apa fungsi utama prinsip kontras (Contrast) dalam desain antarmuka aplikasi?',
      options: [
        'Membuat tampilan terlihat ramai dan penuh warna',
        'Membedakan elemen penting dari latar belakang agar fokus pengguna terarah',
        'Menyamarkan tombol penting agar pengguna menebak',
        'Mengurangi kecepatan performa rendering aplikasi'
      ],
      correct_option: 1,
      explanation: 'Kontras yang tepat menonjolkan aksi utama (CTA) dan memandu mata pengguna ke bagian terpenting.',
      points: 15
    },
    {
      id: 'fb2',
      question: 'Dalam negosiasi atau komunikasi profesional, apa yang dimaksud dengan pendekatan Win-Win?',
      options: [
        'Hanya satu pihak yang mendapatkan keuntungan penuh',
        'Kedua belah pihak mencapai kesepakatan bernilai yang saling menguntungkan',
        'Menghindari kesepakatan dan menunda diskusi',
        'Menyerah sepenuhnya tanpa menyampaikan kebutuhan sendiri'
      ],
      correct_option: 1,
      explanation: 'Pendekatan Win-Win mengedepankan sinergi dan kolaborasi jangka panjang yang menguntungkan semua pihak.',
      points: 15
    },
    {
      id: 'fb3',
      question: 'Dalam manajemen waktu, apa manfaat utama dari teknik Time-Blocking?',
      options: [
        'Mengerjakan semua hal sekaligus secara multitasking',
        'Mengalokasikan jendela waktu khusus untuk fokus mendalam pada satu prioritas',
        'Menghapus jadwal istirahat',
        'Menunda pekerjaan hingga batas waktu terakhir'
      ],
      correct_option: 1,
      explanation: 'Time-Blocking membantu deep work dengan mencegah distraksi dan multitasking yang menguras energi mental.',
      points: 15
    },
    {
      id: 'fb4',
      question: 'Manakah praktik penulisan kode yang mencerminkan prinsip DRY (Don\'t Repeat Yourself)?',
      options: [
        'Menyalin kode logika yang sama ke beberapa komponen berbeda',
        'Mengekstrak fungsi atau komponen modular yang bisa digunakan kembali',
        'Menulis seluruh kode dalam satu file tanpa pemisahan',
        'Menghindari pembuatan variabel'
      ],
      correct_option: 1,
      explanation: 'Prinsip DRY mendorong modularitas agar kode mudah diperbaiki, diuji, dan dikembangkan.',
      points: 15
    },
    {
      id: 'fb5',
      question: 'Saat melakukan presentasi atau public speaking, mengapa struktur alur pesan (Story Arc) penting?',
      options: [
        'Agar durasi presentasi menjadi lebih lama',
        'Memudahkan audiens memahami inti masalah dan terinspirasi mengambil aksi',
        'Menghindari sesi tanya jawab',
        'Hanya untuk memenuhi slide yang kosong'
      ],
      correct_option: 1,
      explanation: 'Struktur alur yang rapi menjaga fokus emosional dan logika audiens dari awal hingga penutup.',
      points: 15
    },
    {
      id: 'fb6',
      question: 'Dalam tipografi modern, apa yang dimaksud dengan Readability (Keterbacaan)?',
      options: [
        'Ukuran file font yang diunduh dari internet',
        'Seberapa mudah mata pembaca mencerna baris-baris teks dengan nyaman',
        'Jumlah font berbeda yang dipakai dalam satu paragraf',
        'Warna teks yang sama persis dengan warna background'
      ],
      correct_option: 1,
      explanation: 'Readability dipengaruhi oleh line-height, letter-spacing, dan ukuran font yang proporsional.',
      points: 15
    },
    {
      id: 'fb7',
      question: 'Apa ciri utama pendengar aktif (Active Listener) saat berdiskusi tentang keahlian baru?',
      options: [
        'Langsung memotong pembicaraan ketika memiliki ide lain',
        'Memberikan konfirmasi pemahaman dan menanyakan pertanyaan klarifikasi',
        'Melihat jam tangan terus menerus',
        'Mengingat kesalahan tata bahasa lawan bicara'
      ],
      correct_option: 1,
      explanation: 'Pendengar aktif memastikan pesan dipahami dengan benar melalui parafrase dan pertanyaan positif.',
      points: 15
    },
    {
      id: 'fb8',
      question: 'Apa kunci keberhasilan utama dalam sesi Skill Swap (barter ilmu) dua arah?',
      options: [
        'Menguasai seluruh waktu sesi tanpa memberi kesempatan rekan bicara',
        'Komitmen jadwal, persiapan materi terarah, dan latihan praktik langsung',
        'Tidak perlu mempersiapkan tujuan belajar apapun',
        'Hanya mengandalkan teori tanpa mencoba implementasi'
      ],
      correct_option: 1,
      explanation: 'Praktik langsung (hands-on) dan komitmen waktu adalah kunci retensi pemahaman dalam transfer keahlian.',
      points: 15
    }
  ];

  // Dynamic or Curated Learn Skills for Practice
  const practiceSkillsList = [
    {
      id: user.primaryLearnSkillId || 55,
      name: user.learnSkills?.[0] || 'Bahasa Jepang (JLPT N5-N2)',
      category: 'BAHASA',
      level: 'INTERMEDIATE',
    },
    {
      id: 36,
      name: 'Desain Grafis Canva & UI',
      category: 'DESAIN',
      level: 'INTERMEDIATE',
    },
    {
      id: 42,
      name: 'Public Speaking & Negosiasi',
      category: 'KOMUNIKASI',
      level: 'BEGINNER',
    },
    {
      id: 18,
      name: 'Python & Data Automation',
      category: 'TEKNOLOGI',
      level: 'MENENGAH',
    },
  ];

  // Start Practice Session
  const startPractice = async (skillItem) => {
    setPracticeSkill(skillItem);
    setCurrentQIndex(0);
    setSelectedOption(null);
    setIsAnswerChecked(false);
    setCorrectCount(0);
    setEarnedPracticeXp(0);
    setIsQuizCompleted(false);
    setIsPracticeModalOpen(true);
    setIsLoadingQuestions(true);

    try {
      const res = await apiService.getPracticeQuestions(skillItem.id, skillItem.name);
      if (res && res.questions && res.questions.length > 0) {
        setPracticeQuestions(res.questions);
      } else {
        setPracticeQuestions(FALLBACK_QUESTIONS);
      }
    } catch (err) {
      setPracticeQuestions(FALLBACK_QUESTIONS);
    } finally {
      setIsLoadingQuestions(false);
    }
  };

  // Option Selected
  const handleSelectOption = (idx) => {
    if (isAnswerChecked) return;
    setSelectedOption(idx);
    try {
      Vibration.vibrate(20);
    } catch (e) {}
  };

  // Check Answer or Next Question
  const handlePracticeAction = () => {
    if (!isAnswerChecked) {
      if (selectedOption === null) return;

      const currentQ = practiceQuestions[currentQIndex];
      const isCorrect = (selectedOption === currentQ.correct_option);

      setIsAnswerChecked(true);

      if (isCorrect) {
        setCorrectCount((prev) => prev + 1);
        const pts = currentQ.points || 15;
        setEarnedPracticeXp((prev) => prev + pts);
        try {
          Vibration.vibrate(60);
        } catch (e) {}
      } else {
        try {
          Vibration.vibrate([0, 50, 60, 50]);
        } catch (e) {}
      }
    } else {
      // Advance to next question
      if (currentQIndex < practiceQuestions.length - 1) {
        setCurrentQIndex((prev) => prev + 1);
        setSelectedOption(null);
        setIsAnswerChecked(false);
      } else {
        // Complete quiz!
        const bonus = 20;
        setEarnedPracticeXp((prev) => prev + bonus);
        setIsQuizCompleted(true);
        try {
          Vibration.vibrate([0, 100, 80, 150]);
        } catch (e) {}
      }
    }
  };

  // Claim XP & Synchronize
  const handleClaimXp = async () => {
    if (isClaimingXp) return;
    setIsClaimingXp(true);

    const totalQuestions = practiceQuestions.length;
    const finalXp = earnedPracticeXp;

    try {
      const payload = {
        skill_id: practiceSkill.id,
        skill_name: practiceSkill.name,
        correct_count: correctCount,
        total_questions: totalQuestions,
        earned_xp: finalXp,
      };

      const result = await apiService.claimPracticeXp(payload);
      setIsPracticeModalOpen(false);

      const newTotalXp = result?.new_xp ?? (user.xp + finalXp);
      const newLvl = result?.new_level ?? (Math.floor(newTotalXp / 300) + 1);

      Alert.alert(
        'Selamat! XP Bertambah 🎉',
        `Kamu berhasil menyelesaikan latihan "${practiceSkill.name}" dengan skor ${correctCount}/${totalQuestions} Benar!\n\n+${finalXp} XP telah ditambahkan ke akunmu. Level kamu sekarang: Level ${newLvl}.`,
        [{ text: 'Luar Biasa!', style: 'default' }]
      );
    } catch (e) {
      // Fallback local state update if offline
      const newTotalXp = user.xp + finalXp;
      const newLvl = Math.floor(newTotalXp / 300) + 1;
      setCurrentUser({
        ...user,
        xp: newTotalXp,
        level: newLvl,
        xp_tier: newTotalXp % 300,
      });
      setIsPracticeModalOpen(false);
      Alert.alert(
        'Latihan Selesai! 🎉',
        `+${finalXp} XP berhasil diperoleh secara offline. Total XP kamu: ${newTotalXp} XP.`
      );
    } finally {
      setIsClaimingXp(false);
    }
  };

  // Exit Modal Confirmation
  const confirmCloseModal = () => {
    if (isQuizCompleted || practiceQuestions.length === 0) {
      setIsPracticeModalOpen(false);
      return;
    }
    Alert.alert(
      'Keluar dari Latihan?',
      'Progres latihan saat ini belum disimpan. Apakah kamu yakin ingin keluar?',
      [
        { text: 'Lanjut Latihan', style: 'cancel' },
        {
          text: 'Keluar',
          style: 'destructive',
          onPress: () => setIsPracticeModalOpen(false),
        },
      ]
    );
  };

  // Handle Accept Swap Request
  const handleAcceptSwap = (reqId) => {
    const req = pendingRequests.find((r) => r.id === reqId);
    if (!req) return;

    Alert.alert(
      'Konfirmasi Terima Swap',
      `Terima pengajuan swap dari ${req.fromUser.name}? Kalian akan langsung terhubung untuk sesi belajar & video call.`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: '✓ Terima & Mulai',
          onPress: async () => {
            try {
              await apiService.acceptSwap(reqId);
            } catch (e) {}

            setPendingRequests((prev) => prev.filter((r) => r.id !== reqId));
            mobileAppState.pendingSwapRequests =
              mobileAppState.pendingSwapRequests.filter((r) => r.id !== reqId);

            const newSwap = {
              id: Date.now(),
              partner: req.fromUser,
              partnerSkill: req.offeredSkill,
              mySkill: req.requestedSkill,
              status: 'ongoing',
              progress: 'Sesi 1 Terjadwal',
              scheduleText: 'Hari ini, 16:00 WIB (Durasi 30 Menit)',
            };
            setActiveSwaps((prev) => [newSwap, ...prev]);
            mobileAppState.activeSwaps.unshift(newSwap);

            Alert.alert(
              'Swap Diterima! 🎉',
              `Koneksi dengan ${req.fromUser.name} telah aktif. Kamu sekarang bisa mengirim pesan dan melakukan video call tatap muka.`,
              [
                { text: 'Nanti', style: 'cancel' },
                {
                  text: 'Buka Chat & Call',
                  onPress: () => onNavigate('swaps'),
                },
              ]
            );
          },
        },
      ]
    );
  };

  // Handle Reject Swap Request
  const handleRejectSwap = (reqId) => {
    Alert.alert(
      'Tolak Permintaan',
      'Apakah kamu yakin ingin menolak tawaran swap ini?',
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Tolak',
          style: 'destructive',
          onPress: async () => {
            try {
              await apiService.rejectSwap(reqId);
            } catch (e) {}

            setPendingRequests((prev) => prev.filter((r) => r.id !== reqId));
            mobileAppState.pendingSwapRequests =
              mobileAppState.pendingSwapRequests.filter((r) => r.id !== reqId);
            Alert.alert('Permintaan Ditolak', 'Permintaan swap telah dibatalkan.');
          },
        },
      ]
    );
  };

  const recommendedPartner =
    REGISTERED_USERS.find((u) => u.id !== user.id) || REGISTERED_USERS[1];

  return (
    <View style={styles.container}>
      <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.content}>
        {/* Hero Welcome Card */}
      <View style={styles.heroCard}>
        <View style={styles.heroTopRow}>
          <View style={styles.userWrap}>
            <View style={styles.avatarRing}>
              <Image source={{ uri: user.avatar }} style={styles.avatar} />
              <View style={styles.verifiedDot}>
                <Text style={styles.verifiedDotText}>✓</Text>
              </View>
            </View>
            <View style={{ marginLeft: 12 }}>
              <Text style={styles.greetingText}>Selamat datang kembali,</Text>
              <Text style={styles.userName}>{user.name}</Text>
              <Text style={styles.userLocation}>📍 {user.location}</Text>
            </View>
          </View>

          <View style={styles.heroBadgesCol}>
            <TouchableOpacity
              style={styles.notifBellBtn}
              onPress={() => {
                fetchNotifications();
                setIsNotifModalOpen(true);
              }}
              activeOpacity={0.8}
            >
              <Text style={{ fontSize: 16 }}>🔔</Text>
              {unreadNotifCount > 0 && (
                <View style={styles.notifBadgeDot}>
                  <Text style={styles.notifBadgeText}>{unreadNotifCount}</Text>
                </View>
              )}
            </TouchableOpacity>
            <View style={styles.levelBadge}>
              <Text style={styles.levelBadgeText}>LEVEL {user.level}</Text>
            </View>
            <View style={styles.ratingBadge}>
              <Text style={styles.ratingBadgeText}>★ {formatRating(user?.rating)}</Text>
            </View>
          </View>
        </View>

        {/* Level XP Progress Bar */}
        <View style={styles.xpSection}>
          <View style={styles.xpHeaderRow}>
            <Text style={styles.xpLabel}>PROGRESS LEVEL</Text>
            <Text style={styles.xpVal}>
              {xpInCurrentLevel}/300 XP <Text style={{ color: '#8e8bb3' }}>({300 - xpInCurrentLevel} XP lagi)</Text>
            </Text>
          </View>
          <View style={styles.xpBarTrack}>
            <View
              style={[
                styles.xpBarFill,
                { width: `${Math.max(10, Math.min(100, Math.round((xpInCurrentLevel / 300) * 100)))}%` },
              ]}
            />
          </View>
        </View>
      </View>

      {/* Gamified 7-Day Streak Tracker Card */}
      <View style={styles.streakCard}>
        <View style={styles.streakHeader}>
          <View style={styles.streakFlameWrap}>
            <Text style={styles.streakFlame}>🔥</Text>
          </View>
          <View style={{ flex: 1, marginLeft: 12 }}>
            <Text style={styles.streakTitle}>
              {user.streak_count} Hari Runtutan Swap Aktif!
            </Text>
            <Text style={styles.streakSub}>
              Pertahankan konsistensi harianmu untuk menjaga bonus XP.
            </Text>
          </View>
        </View>

        {/* 7-Day Matrix */}
        <View style={styles.streakMatrix}>
          {DAYS_OF_WEEK.map((d, idx) => (
            <View key={idx} style={styles.dayCol}>
              <View
                style={[
                  styles.dayCircle,
                  d.active && styles.dayCircleActive,
                ]}
              >
                <Text
                  style={[
                    styles.dayCircleText,
                    d.active && styles.dayCircleTextActive,
                  ]}
                >
                  {d.active ? '✓' : '•'}
                </Text>
              </View>
              <Text style={styles.dayLabel}>{d.label}</Text>
            </View>
          ))}
        </View>
      </View>

      {/* PERMINTAAN SWAP MASUK NOTIFIKASI CARD */}
      {pendingRequests.length > 0 && (
        <View style={styles.pendingCard}>
          <View style={styles.pendingHeader}>
            <View style={styles.pendingTitleWrap}>
              <Text style={styles.bellIcon}>🔔</Text>
              <Text style={styles.pendingTitle}>
                Permintaan Swap Masuk ({pendingRequests.length})
              </Text>
            </View>
            <View style={styles.badgeNew}>
              <Text style={styles.badgeNewText}>BARU</Text>
            </View>
          </View>

          {pendingRequests.map((req) => (
            <View key={req.id} style={styles.reqItem}>
              <View style={styles.reqUserRow}>
                <Image
                  source={{ uri: req.fromUser.avatar }}
                  style={styles.reqAvatar}
                />
                <View style={{ flex: 1 }}>
                  <Text style={styles.reqUserName}>{req.fromUser.name}</Text>
                  <Text style={styles.reqDate}>{req.date}</Text>
                </View>
                <View style={styles.matchPill}>
                  <Text style={styles.matchPillText}>⚡ 96% Match</Text>
                </View>
              </View>

              <View style={styles.exchangeBox}>
                <View style={styles.exchangeTagRow}>
                  <Text style={styles.exchangeBadgeTeach}>MENAWARKAN</Text>
                  <Text style={styles.exchangeTextBold}>{req.offeredSkill}</Text>
                </View>
                <View style={[styles.exchangeTagRow, { marginTop: 6 }]}>
                  <Text style={styles.exchangeBadgeLearn}>MEMINTA</Text>
                  <Text style={styles.exchangeTextBold}>{req.requestedSkill}</Text>
                </View>
              </View>

              {req.note ? (
                <Text style={styles.reqNote}>&ldquo;{req.note}&rdquo;</Text>
              ) : null}

              <View style={styles.reqActionButtons}>
                <TouchableOpacity
                  style={styles.btnDecline}
                  onPress={() => handleRejectSwap(req.id)}
                  activeOpacity={0.8}
                >
                  <Text style={styles.btnDeclineText}>✕ Tolak</Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.btnAccept}
                  onPress={() => handleAcceptSwap(req.id)}
                  activeOpacity={0.8}
                >
                  <Text style={styles.btnAcceptText}>✓ Terima Swap</Text>
                </TouchableOpacity>
              </View>
            </View>
          ))}
        </View>
      )}

      {/* 1v1 Battle Arena Banner */}
      <TouchableOpacity
        style={styles.battleBanner}
        activeOpacity={0.88}
        onPress={() => onNavigate('battle')}
      >
        <View style={styles.battleBannerContent}>
          <View style={styles.battleTag}>
            <Text style={styles.battleTagText}>⚔️ ARENA DUEL 1v1</Text>
          </View>
          <Text style={styles.battleTitle}>
            Tantang Lawan di Tier {user.xp_tier}!
          </Text>
          <Text style={styles.battleDesc}>
            Jawab soal multidisiplin dalam 6 detik &amp; menangkan XP bonus.
          </Text>
        </View>
        <View style={styles.battleArrow}>
          <Text style={styles.battleArrowText}>➔</Text>
        </View>
      </TouchableOpacity>

      {/* Rekomendasi Partner AI Match */}
      <View style={styles.card}>
        <View style={styles.sectionHeader}>
          <View>
            <Text style={styles.sectionTitle}>Partner Rekomendasi AI</Text>
            <Text style={styles.sectionSubtitle}>
              Kecocokan tertinggi dengan keahlian belajarmu
            </Text>
          </View>
          <TouchableOpacity onPress={() => onNavigate('explore')}>
            <Text style={styles.linkText}>Jelajah ➔</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.recommendCard}>
          <View style={styles.recPartnerHeader}>
            <Image
              source={{ uri: recommendedPartner.avatar }}
              style={styles.recAvatar}
            />
            <View style={{ flex: 1, marginLeft: 12 }}>
              <View
                style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}
              >
                <Text style={styles.recName}>{recommendedPartner.name}</Text>
                <View style={styles.recPillMatch}>
                  <Text style={styles.recPillMatchText}>⚡ 96% Match</Text>
                </View>
              </View>
              <Text style={styles.recLocation}>
                📍 {recommendedPartner.location}
              </Text>
            </View>
          </View>

          <View style={styles.skillPillBox}>
            <Text style={styles.skillPillLabel}>BISA MENGAJAR:</Text>
            <Text style={styles.skillPillVal}>
              ✓ {recommendedPartner.teachSkills[0]}
            </Text>
          </View>

          <View style={[styles.skillPillBox, { marginTop: 6 }]}>
            <Text style={[styles.skillPillLabel, { color: '#a78bfa' }]}>
              TARGET BELAJAR:
            </Text>
            <Text style={[styles.skillPillVal, { color: '#e0e7ff' }]}>
              🎯 {recommendedPartner.learnSkills[0]}
            </Text>
          </View>

          <TouchableOpacity
            style={styles.btnQuickSwap}
            activeOpacity={0.85}
            onPress={() => onNavigate('explore')}
          >
            <Text style={styles.btnQuickSwapText}>🤝 Ajukan Swap Skill</Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* Sesi Swap Berjalan (Active Swaps) */}
      <View style={styles.card}>
        <View style={styles.sectionHeader}>
          <View>
            <Text style={styles.sectionTitle}>
              Sesi Swap Berjalan ({activeSwaps.length})
            </Text>
            <Text style={styles.sectionSubtitle}>
              Pertemuan terjadwal &amp; tatap muka video call
            </Text>
          </View>
          <TouchableOpacity onPress={() => onNavigate('swaps')}>
            <Text style={styles.linkText}>Buka Chat ➔</Text>
          </TouchableOpacity>
        </View>

        {activeSwaps.length > 0 ? (
          activeSwaps.map((s) => (
            <View key={s.id} style={styles.swapItem}>
              <View style={styles.swapPartnerRow}>
                <Text style={styles.partnerName}>{s.partner.name}</Text>
                <View style={styles.ongoingBadge}>
                  <View style={styles.ongoingDot} />
                  <Text style={styles.ongoingText}>Aktif</Text>
                </View>
              </View>
              <Text style={styles.swapExchange}>
                Kamu mengajar: <Text style={styles.boldText}>{s.mySkill}</Text>
              </Text>
              <Text style={styles.swapExchange}>
                {s.partner.name} mengajar:{' '}
                <Text style={styles.boldText}>{s.partnerSkill}</Text>
              </Text>
              <View style={styles.meetingScheduleBox}>
                <Text style={styles.meetingScheduleText}>
                  📅 {s.scheduleText}
                </Text>
              </View>
              <TouchableOpacity
                style={styles.btnOpenCall}
                onPress={() => onNavigate('swaps')}
                activeOpacity={0.85}
              >
                <Text style={styles.btnOpenCallText}>
                  📹 Masuk ke Ruang Chat &amp; Call (30m)
                </Text>
              </TouchableOpacity>
            </View>
          ))
        ) : (
          <Text style={styles.emptyText}>
            Belum ada sesi swap aktif. Mulai jelajahi partner sekarang!
          </Text>
        )}
      </View>

      {/* Skill yang Ingin Dipelajari & Arena Latihan AI (Duolingo Style) */}
      <View style={styles.card}>
        <View style={styles.sectionHeader}>
          <View>
            <Text style={styles.sectionTitle}>🎯 Skill yang Ingin Dipelajari</Text>
            <Text style={styles.sectionSubtitle}>
              Latih pemahamanmu dengan kuis studi kasus ala Duolingo
            </Text>
          </View>
        </View>

        <View style={styles.practiceListContainer}>
          {practiceSkillsList.map((skillItem, index) => (
            <View key={index} style={styles.practiceSkillItem}>
              <View style={styles.practiceSkillInfoCol}>
                <View style={styles.practiceBadgeRow}>
                  <View style={styles.practiceCategoryPill}>
                    <Text style={styles.practiceCategoryPillText}>
                      {skillItem.category} • {skillItem.level}
                    </Text>
                  </View>
                  <Text style={styles.practiceStreakInfo}>🔥 8 Soal • +120 XP</Text>
                </View>
                <Text style={styles.practiceSkillName}>{skillItem.name}</Text>
              </View>

              <TouchableOpacity
                style={styles.btnPracticePill}
                activeOpacity={0.85}
                onPress={() => startPractice(skillItem)}
              >
                <Text style={styles.btnPracticePillText}>⚡ Latih Skill</Text>
              </TouchableOpacity>
            </View>
          ))}
        </View>
      </View>
    </ScrollView>

    {/* MODAL PUSAT NOTIFIKASI PARITY WITH WEB */}
    <Modal
      animationType="slide"
      transparent={true}
      visible={isNotifModalOpen}
      onRequestClose={() => setIsNotifModalOpen(false)}
    >
      <View style={styles.notifModalOverlay}>
        <View style={styles.notifModalSheet}>
          <View style={styles.notifModalHeader}>
            <View style={{ flexDirection: 'row', alignItems: 'center' }}>
              <Text style={{ fontSize: 18, marginRight: 8 }}>🔔</Text>
              <Text style={styles.notifModalTitle}>Pusat Notifikasi</Text>
              {unreadNotifCount > 0 && (
                <View style={styles.notifCountPill}>
                  <Text style={styles.notifCountPillText}>{unreadNotifCount} baru</Text>
                </View>
              )}
            </View>
            <TouchableOpacity
              onPress={() => setIsNotifModalOpen(false)}
              style={styles.notifCloseBtn}
            >
              <Text style={styles.notifCloseText}>✕</Text>
            </TouchableOpacity>
          </View>

          {unreadNotifCount > 0 && (
            <TouchableOpacity
              style={styles.btnMarkAllRead}
              onPress={handleMarkAllNotifsRead}
              activeOpacity={0.8}
            >
              <Text style={styles.btnMarkAllReadText}>✓ Tandai Semua Telah Dibaca</Text>
            </TouchableOpacity>
          )}

          <ScrollView showsVerticalScrollIndicator={false} style={{ maxHeight: 380 }}>
            {notificationsList.length > 0 ? (
              notificationsList.map((notif, idx) => (
                <View
                  key={notif.id || idx}
                  style={[
                    styles.notifItemCard,
                    !notif.is_read && styles.notifItemUnread,
                  ]}
                >
                  <View style={styles.notifItemTop}>
                    <Text style={styles.notifItemTitle}>{notif.title}</Text>
                    {!notif.is_read && <View style={styles.unreadDot} />}
                  </View>
                  <Text style={styles.notifItemBody}>{notif.body}</Text>
                  <Text style={styles.notifItemTime}>
                    {notif.created_at ? new Date(notif.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB' : 'Baru saja'}
                  </Text>
                </View>
              ))
            ) : (
              <View style={styles.emptyNotifBox}>
                <Text style={{ fontSize: 32, marginBottom: 8 }}>📭</Text>
                <Text style={styles.emptyNotifTitle}>Belum Ada Notifikasi</Text>
                <Text style={styles.emptyNotifSub}>Ajakan swap dan info sesi barumu akan muncul di sini.</Text>
              </View>
            )}
          </ScrollView>
        </View>
      </View>
    </Modal>

    {/* Duolingo Practice Arena Fullscreen Modal */}
    <Modal
      visible={isPracticeModalOpen}
      animationType="slide"
      transparent={false}
      onRequestClose={confirmCloseModal}
    >
      <View style={styles.duoModalScreen}>
        {/* Header Modal */}
        <View style={styles.duoModalHeader}>
          <TouchableOpacity
            style={styles.duoCloseBtn}
            onPress={confirmCloseModal}
            activeOpacity={0.7}
          >
            <Text style={styles.duoCloseBtnText}>✕</Text>
          </TouchableOpacity>

          <View style={styles.duoProgressWrap}>
            <View style={styles.duoProgressTrack}>
              <View
                style={[
                  styles.duoProgressFill,
                  {
                    width: `${Math.max(
                      12.5,
                      Math.round(
                        ((currentQIndex + (isQuizCompleted ? 1 : 0)) /
                          Math.max(1, practiceQuestions.length || 8)) *
                          100
                      )
                    )}%`,
                  },
                ]}
              />
            </View>
            <View style={styles.duoProgressLabelsRow}>
              <Text style={styles.duoProgressCountText}>
                {isQuizCompleted
                  ? 'Selesai (8 Soal)'
                  : `Soal ${currentQIndex + 1} dari ${practiceQuestions.length || 8}`}
              </Text>
              <Text style={styles.duoProgressXpText}>+{earnedPracticeXp} XP</Text>
            </View>
          </View>

          <View style={styles.duoSkillBadge}>
            <Text style={styles.duoSkillBadgeText} numberOfLines={1}>
              ⚡ {practiceSkill.name}
            </Text>
          </View>
        </View>

        {/* Content Body */}
        {isLoadingQuestions ? (
          <View style={styles.duoLoadingBox}>
            <ActivityIndicator size="large" color="#2fd8a0" />
            <Text style={styles.duoLoadingText}>
              Menyiapkan 8 soal latihan studi kasus...
            </Text>
          </View>
        ) : isQuizCompleted ? (
          /* Result Summary Screen */
          <ScrollView contentContainerStyle={styles.duoResultScreen}>
            <View style={styles.duoTrophyRing}>
              <Text style={styles.duoTrophyIcon}>🏆</Text>
            </View>
            <Text style={styles.duoResultTitle}>Latihan Selesai! 🎉</Text>
            <Text style={styles.duoResultSubtitle}>
              Pemahaman keahlianmu meningkat pesat hari ini.
            </Text>

            <View style={styles.duoStatsCardRow}>
              <View style={styles.duoStatCard}>
                <Text style={styles.duoStatCardVal}>
                  {correctCount}/{practiceQuestions.length || 8}
                </Text>
                <Text style={styles.duoStatCardLbl}>BENAR</Text>
              </View>

              <View style={[styles.duoStatCard, styles.duoStatCardHighlight]}>
                <Text
                  style={[
                    styles.duoStatCardVal,
                    { color: '#2fd8a0', fontWeight: '900' },
                  ]}
                >
                  +{earnedPracticeXp}
                </Text>
                <Text style={styles.duoStatCardLbl}>XP DIRAIH</Text>
              </View>

              <View style={styles.duoStatCard}>
                <Text style={styles.duoStatCardVal}>
                  {Math.round(
                    (correctCount / Math.max(1, practiceQuestions.length || 8)) *
                      100
                  )}
                  %
                </Text>
                <Text style={styles.duoStatCardLbl}>AKURASI</Text>
              </View>
            </View>

            <TouchableOpacity
              style={styles.duoBtnClaim}
              activeOpacity={0.85}
              disabled={isClaimingXp}
              onPress={handleClaimXp}
            >
              {isClaimingXp ? (
                <ActivityIndicator size="small" color="#ffffff" />
              ) : (
                <Text style={styles.duoBtnClaimText}>✨ Klaim XP & Selesai</Text>
              )}
            </TouchableOpacity>
          </ScrollView>
        ) : (
          /* Quiz Question Screen */
          <ScrollView contentContainerStyle={styles.duoQuizBody}>
            <View style={styles.duoQuestionSubRow}>
              <Text style={styles.duoQuestionCategoryText}>
                💡 {practiceSkill.category || 'UNIVERSAL'} • STUDI KASUS & KONSEP
              </Text>
            </View>

            <Text style={styles.duoQuestionTitle}>
              {practiceQuestions[currentQIndex]?.question || 'Memuat pertanyaan...'}
            </Text>

            {/* 4 Option Choice Cards */}
            <View style={styles.duoOptionsList}>
              {practiceQuestions[currentQIndex]?.options?.map((opt, idx) => {
                const isSelected = selectedOption === idx;
                const isCorrect =
                  isAnswerChecked &&
                  idx === practiceQuestions[currentQIndex]?.correct_option;
                const isWrong =
                  isAnswerChecked &&
                  isSelected &&
                  idx !== practiceQuestions[currentQIndex]?.correct_option;

                return (
                  <TouchableOpacity
                    key={idx}
                    activeOpacity={0.8}
                    style={[
                      styles.duoOptionCard,
                      isSelected && styles.duoOptionCardSelected,
                      isCorrect && styles.duoOptionCardCorrect,
                      isWrong && styles.duoOptionCardWrong,
                    ]}
                    onPress={() => handleSelectOption(idx)}
                  >
                    <View
                      style={[
                        styles.duoOptionKeyBadge,
                        isSelected && styles.duoOptionKeyBadgeSelected,
                        isCorrect && styles.duoOptionKeyBadgeCorrect,
                        isWrong && styles.duoOptionKeyBadgeWrong,
                      ]}
                    >
                      <Text
                        style={[
                          styles.duoOptionKeyText,
                          isSelected && styles.duoOptionKeyTextSelected,
                          isCorrect && styles.duoOptionKeyTextCorrect,
                          isWrong && styles.duoOptionKeyTextWrong,
                        ]}
                      >
                        {['A', 'B', 'C', 'D'][idx] || idx + 1}
                      </Text>
                    </View>

                    <Text
                      style={[
                        styles.duoOptionText,
                        isSelected && styles.duoOptionTextSelected,
                        isCorrect && styles.duoOptionTextCorrect,
                        isWrong && styles.duoOptionTextWrong,
                      ]}
                    >
                      {opt}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </View>
          </ScrollView>
        )}

        {/* Duolingo Bottom Action Bar & Instant Feedback */}
        {!isQuizCompleted && !isLoadingQuestions && (
          <View
            style={[
              styles.duoBottomBar,
              isAnswerChecked &&
                (selectedOption ===
                practiceQuestions[currentQIndex]?.correct_option
                  ? styles.duoBottomBarCorrect
                  : styles.duoBottomBarWrong),
            ]}
          >
            {isAnswerChecked && (
              <View style={styles.duoFeedbackRow}>
                <View
                  style={[
                    styles.duoFeedbackIconCircle,
                    selectedOption ===
                    practiceQuestions[currentQIndex]?.correct_option
                      ? styles.iconCircleCorrect
                      : styles.iconCircleWrong,
                  ]}
                >
                  <Text style={styles.duoFeedbackIconEmoji}>
                    {selectedOption ===
                    practiceQuestions[currentQIndex]?.correct_option
                      ? '✓'
                      : '✕'}
                  </Text>
                </View>

                <View style={{ flex: 1, marginLeft: 12 }}>
                  <Text
                    style={[
                      styles.duoFeedbackTitle,
                      selectedOption ===
                      practiceQuestions[currentQIndex]?.correct_option
                        ? styles.duoFeedbackTitleCorrect
                        : styles.duoFeedbackTitleWrong,
                    ]}
                  >
                    {selectedOption ===
                    practiceQuestions[currentQIndex]?.correct_option
                      ? 'Tepat sekali!'
                      : 'Kurang tepat'}
                  </Text>
                  <Text style={styles.duoFeedbackDesc}>
                    {practiceQuestions[currentQIndex]?.explanation ||
                      'Pahami konsep dasarnya dan terus berlatih!'}
                  </Text>
                </View>
              </View>
            )}

            <TouchableOpacity
              style={[
                styles.duoActionBtn,
                selectedOption === null && styles.duoActionBtnDisabled,
                isAnswerChecked &&
                  (selectedOption ===
                  practiceQuestions[currentQIndex]?.correct_option
                    ? styles.duoActionBtnNextCorrect
                    : styles.duoActionBtnNextWrong),
              ]}
              disabled={selectedOption === null}
              onPress={handlePracticeAction}
              activeOpacity={0.85}
            >
              <Text
                style={[
                  styles.duoActionBtnText,
                  selectedOption === null && styles.duoActionBtnTextDisabled,
                  isAnswerChecked &&
                    selectedOption ===
                      practiceQuestions[currentQIndex]?.correct_option &&
                    styles.duoActionBtnTextNextCorrect,
                ]}
              >
                {!isAnswerChecked ? 'Periksa Jawaban' : 'Lanjut ➔'}
              </Text>
            </TouchableOpacity>
          </View>
        )}
      </View>
    </Modal>
  </View>
);
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#070913',
  },
  content: {
    padding: 16,
    paddingBottom: 110,
  },
  heroCard: {
    backgroundColor: '#0d1024',
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.25)',
    borderRadius: 22,
    padding: 18,
    marginBottom: 16,
    shadowColor: '#8b5cf6',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.15,
    shadowRadius: 18,
    elevation: 4,
  },
  heroTopRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
  },
  userWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
  },
  avatarRing: {
    position: 'relative',
  },
  avatar: {
    width: 52,
    height: 52,
    borderRadius: 26,
    borderWidth: 2,
    borderColor: '#8b5cf6',
  },
  verifiedDot: {
    position: 'absolute',
    bottom: -1,
    right: -1,
    width: 16,
    height: 16,
    borderRadius: 8,
    backgroundColor: '#10b981',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1.5,
    borderColor: '#0d1024',
  },
  verifiedDotText: {
    color: '#ffffff',
    fontSize: 9,
    fontWeight: '900',
  },
  greetingText: {
    color: '#94a3b8',
    fontSize: 12,
  },
  userName: {
    color: '#ffffff',
    fontSize: 18,
    fontWeight: '800',
    letterSpacing: -0.4,
  },
  userLocation: {
    color: '#c4b5fd',
    fontSize: 11,
    marginTop: 2,
  },
  heroBadgesCol: {
    alignItems: 'flex-end',
    gap: 6,
  },
  levelBadge: {
    backgroundColor: '#4f46e5',
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: 8,
  },
  levelBadgeText: {
    color: '#ffffff',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  ratingBadge: {
    backgroundColor: 'rgba(245, 158, 11, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(245, 158, 11, 0.4)',
    paddingHorizontal: 8,
    paddingVertical: 2.5,
    borderRadius: 8,
  },
  ratingBadgeText: {
    color: '#fbbf24',
    fontSize: 11,
    fontWeight: '800',
  },
  xpSection: {
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.06)',
    paddingTop: 12,
  },
  xpHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 6,
  },
  xpLabel: {
    color: '#64748b',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.8,
  },
  xpVal: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '700',
  },
  xpBarTrack: {
    height: 7,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 4,
    overflow: 'hidden',
  },
  xpBarFill: {
    height: '100%',
    backgroundColor: '#8b5cf6',
    borderRadius: 4,
  },
  streakCard: {
    backgroundColor: '#0d1024',
    borderWidth: 1,
    borderColor: 'rgba(249, 115, 22, 0.25)',
    borderRadius: 20,
    padding: 16,
    marginBottom: 16,
  },
  streakHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 14,
  },
  streakFlameWrap: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: 'rgba(249, 115, 22, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  streakFlame: {
    fontSize: 22,
  },
  streakTitle: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  streakSub: {
    color: '#94a3b8',
    fontSize: 11,
    marginTop: 2,
    lineHeight: 16,
  },
  streakMatrix: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.05)',
  },
  dayCol: {
    alignItems: 'center',
    gap: 4,
  },
  dayCircle: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
  },
  dayCircleActive: {
    backgroundColor: '#f97316',
    borderColor: '#f97316',
  },
  dayCircleText: {
    color: '#64748b',
    fontSize: 11,
  },
  dayCircleTextActive: {
    color: '#ffffff',
    fontWeight: '900',
  },
  dayLabel: {
    color: '#64748b',
    fontSize: 10,
    fontWeight: '600',
  },
  pendingCard: {
    backgroundColor: '#120f2b',
    borderWidth: 1,
    borderColor: 'rgba(236, 72, 153, 0.35)',
    borderRadius: 20,
    padding: 16,
    marginBottom: 16,
  },
  pendingHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  pendingTitleWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  bellIcon: {
    fontSize: 16,
  },
  pendingTitle: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  badgeNew: {
    backgroundColor: '#ec4899',
    paddingHorizontal: 7,
    paddingVertical: 2,
    borderRadius: 6,
  },
  badgeNewText: {
    color: '#ffffff',
    fontSize: 9,
    fontWeight: '900',
    letterSpacing: 0.5,
  },
  reqItem: {
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderRadius: 14,
    padding: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
  },
  reqUserRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 10,
  },
  reqAvatar: {
    width: 38,
    height: 38,
    borderRadius: 19,
    marginRight: 10,
    borderWidth: 1.5,
    borderColor: '#8b5cf6',
  },
  reqUserName: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },
  reqDate: {
    color: '#94a3b8',
    fontSize: 10,
    marginTop: 1,
  },
  matchPill: {
    backgroundColor: 'rgba(16, 185, 129, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  matchPillText: {
    color: '#34d399',
    fontSize: 11,
    fontWeight: '800',
  },
  exchangeBox: {
    backgroundColor: '#0a0d1d',
    borderRadius: 10,
    padding: 10,
    marginBottom: 10,
  },
  exchangeTagRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  exchangeBadgeTeach: {
    color: '#34d399',
    fontSize: 9,
    fontWeight: '800',
    backgroundColor: 'rgba(16, 185, 129, 0.15)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
  },
  exchangeBadgeLearn: {
    color: '#c4b5fd',
    fontSize: 9,
    fontWeight: '800',
    backgroundColor: 'rgba(139, 92, 246, 0.15)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
  },
  exchangeTextBold: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '600',
    flex: 1,
  },
  reqNote: {
    color: '#cbd5e1',
    fontSize: 11,
    fontStyle: 'italic',
    marginBottom: 12,
  },
  reqActionButtons: {
    flexDirection: 'row',
    gap: 10,
  },
  btnDecline: {
    flex: 1,
    backgroundColor: 'rgba(239, 68, 68, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.3)',
    borderRadius: 12,
    paddingVertical: 10,
    alignItems: 'center',
  },
  btnDeclineText: {
    color: '#f87171',
    fontSize: 12,
    fontWeight: '700',
  },
  btnAccept: {
    flex: 1.5,
    backgroundColor: '#8b5cf6',
    borderRadius: 12,
    paddingVertical: 10,
    alignItems: 'center',
    shadowColor: '#8b5cf6',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    elevation: 3,
  },
  btnAcceptText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
  },
  battleBanner: {
    backgroundColor: '#111633',
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.4)',
    borderRadius: 20,
    padding: 16,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 16,
  },
  battleBannerContent: {
    flex: 1,
  },
  battleTag: {
    backgroundColor: 'rgba(245, 158, 11, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
    alignSelf: 'flex-start',
    marginBottom: 6,
  },
  battleTagText: {
    color: '#fbbf24',
    fontSize: 9,
    fontWeight: '900',
  },
  battleTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  battleDesc: {
    color: '#94a3b8',
    fontSize: 11,
    marginTop: 2,
    lineHeight: 16,
  },
  battleArrow: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: '#8b5cf6',
    justifyContent: 'center',
    alignItems: 'center',
    marginLeft: 12,
  },
  battleArrowText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '900',
  },
  card: {
    backgroundColor: '#0d1024',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    marginBottom: 16,
  },
  sectionHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginBottom: 14,
  },
  sectionTitle: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  sectionSubtitle: {
    color: '#64748b',
    fontSize: 11,
    marginTop: 2,
  },
  linkText: {
    color: '#c4b5fd',
    fontSize: 12,
    fontWeight: '700',
  },
  recommendCard: {
    backgroundColor: 'rgba(255, 255, 255, 0.02)',
    borderRadius: 14,
    padding: 14,
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.2)',
  },
  recPartnerHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  recAvatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    borderWidth: 1.5,
    borderColor: '#8b5cf6',
  },
  recName: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  recPillMatch: {
    backgroundColor: 'rgba(16, 185, 129, 0.15)',
    paddingHorizontal: 7,
    paddingVertical: 2,
    borderRadius: 6,
  },
  recPillMatchText: {
    color: '#34d399',
    fontSize: 10,
    fontWeight: '800',
  },
  recLocation: {
    color: '#94a3b8',
    fontSize: 11,
    marginTop: 2,
  },
  skillPillBox: {
    backgroundColor: '#080a18',
    borderRadius: 8,
    padding: 8,
  },
  skillPillLabel: {
    color: '#34d399',
    fontSize: 9,
    fontWeight: '800',
  },
  skillPillVal: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '600',
    marginTop: 2,
  },
  btnQuickSwap: {
    backgroundColor: '#8b5cf6',
    borderRadius: 12,
    paddingVertical: 11,
    alignItems: 'center',
    marginTop: 12,
  },
  btnQuickSwapText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },
  swapItem: {
    backgroundColor: 'rgba(255, 255, 255, 0.02)',
    borderRadius: 14,
    padding: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.05)',
  },
  swapPartnerRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  partnerName: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  ongoingBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(16, 185, 129, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 12,
    gap: 5,
  },
  ongoingDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: '#10b981',
  },
  ongoingText: {
    color: '#34d399',
    fontSize: 10,
    fontWeight: '800',
  },
  swapExchange: {
    color: '#94a3b8',
    fontSize: 12,
    marginBottom: 2,
  },
  boldText: {
    color: '#ffffff',
    fontWeight: '700',
  },
  meetingScheduleBox: {
    backgroundColor: '#080a18',
    borderRadius: 8,
    padding: 8,
    marginVertical: 8,
  },
  meetingScheduleText: {
    color: '#c4b5fd',
    fontSize: 11,
    fontWeight: '600',
  },
  btnOpenCall: {
    backgroundColor: 'rgba(139, 92, 246, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.4)',
    borderRadius: 12,
    paddingVertical: 10,
    alignItems: 'center',
  },
  btnOpenCallText: {
    color: '#c4b5fd',
    fontSize: 12,
    fontWeight: '700',
  },
  emptyText: {
    color: '#64748b',
    fontSize: 12,
    textAlign: 'center',
    paddingVertical: 16,
  },

  // Practice Card & Duolingo Arena Styles
  practiceListContainer: {
    marginTop: 8,
    gap: 10,
  },
  practiceSkillItem: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#0c0f24',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    borderRadius: 14,
    padding: 12,
  },
  practiceSkillInfoCol: {
    flex: 1,
    marginRight: 10,
  },
  practiceBadgeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginBottom: 4,
  },
  practiceCategoryPill: {
    backgroundColor: 'rgba(139, 92, 246, 0.18)',
    borderRadius: 6,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.3)',
  },
  practiceCategoryPillText: {
    color: '#c4b5fd',
    fontSize: 9,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  practiceStreakInfo: {
    color: '#fbbf24',
    fontSize: 10,
    fontWeight: '700',
  },
  practiceSkillName: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },
  btnPracticePill: {
    backgroundColor: '#2fd8a0',
    borderRadius: 20,
    paddingHorizontal: 12,
    paddingVertical: 8,
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.3,
    shadowRadius: 6,
    elevation: 3,
  },
  btnPracticePillText: {
    color: '#07251d',
    fontSize: 11,
    fontWeight: '800',
  },

  // Modal Screen Styles
  duoModalScreen: {
    flex: 1,
    backgroundColor: '#090b1c',
  },
  duoModalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingTop: 45,
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
    backgroundColor: '#0d1026',
    gap: 12,
  },
  duoCloseBtn: {
    width: 36,
    height: 36,
    borderRadius: 10,
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  duoCloseBtnText: {
    color: '#94a3b8',
    fontSize: 16,
    fontWeight: '800',
  },
  duoProgressWrap: {
    flex: 1,
  },
  duoProgressTrack: {
    height: 10,
    borderRadius: 5,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    overflow: 'hidden',
  },
  duoProgressFill: {
    height: '100%',
    backgroundColor: '#2fd8a0',
    borderRadius: 5,
  },
  duoProgressLabelsRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginTop: 4,
  },
  duoProgressCountText: {
    color: '#94a3b8',
    fontSize: 10,
    fontWeight: '700',
  },
  duoProgressXpText: {
    color: '#fbbf24',
    fontSize: 10,
    fontWeight: '800',
  },
  duoSkillBadge: {
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.3)',
    borderRadius: 12,
    paddingHorizontal: 8,
    paddingVertical: 5,
    maxWidth: 120,
  },
  duoSkillBadgeText: {
    color: '#2fd8a0',
    fontSize: 10,
    fontWeight: '800',
  },

  // Loading Screen
  duoLoadingBox: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
  },
  duoLoadingText: {
    color: '#94a3b8',
    fontSize: 13,
    fontWeight: '600',
    marginTop: 14,
    textAlign: 'center',
  },

  // Quiz Body Screen
  duoQuizBody: {
    padding: 20,
    paddingBottom: 40,
  },
  duoQuestionSubRow: {
    marginBottom: 8,
  },
  duoQuestionCategoryText: {
    color: '#a78bfa',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.8,
  },
  duoQuestionTitle: {
    color: '#ffffff',
    fontSize: 17,
    fontWeight: '800',
    lineHeight: 25,
    marginBottom: 20,
  },
  duoOptionsList: {
    gap: 12,
  },
  duoOptionCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#10142f',
    borderWidth: 2,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 16,
    padding: 14,
  },
  duoOptionCardSelected: {
    borderColor: '#8b5cf6',
    backgroundColor: 'rgba(139, 92, 246, 0.14)',
  },
  duoOptionCardCorrect: {
    borderColor: '#2fd8a0',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
  },
  duoOptionCardWrong: {
    borderColor: '#ff5c7a',
    backgroundColor: 'rgba(255, 92, 122, 0.15)',
  },
  duoOptionKeyBadge: {
    width: 30,
    height: 30,
    borderRadius: 8,
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 12,
  },
  duoOptionKeyBadgeSelected: {
    backgroundColor: '#8b5cf6',
  },
  duoOptionKeyBadgeCorrect: {
    backgroundColor: '#2fd8a0',
  },
  duoOptionKeyBadgeWrong: {
    backgroundColor: '#ff5c7a',
  },
  duoOptionKeyText: {
    color: '#94a3b8',
    fontSize: 12,
    fontWeight: '800',
  },
  duoOptionKeyTextSelected: {
    color: '#ffffff',
  },
  duoOptionKeyTextCorrect: {
    color: '#07251d',
  },
  duoOptionKeyTextWrong: {
    color: '#ffffff',
  },
  duoOptionText: {
    flex: 1,
    color: '#e2e8f0',
    fontSize: 13,
    fontWeight: '600',
    lineHeight: 18,
  },
  duoOptionTextSelected: {
    color: '#ffffff',
  },
  duoOptionTextCorrect: {
    color: '#ffffff',
    fontWeight: '700',
  },
  duoOptionTextWrong: {
    color: '#ffffff',
  },

  // Bottom Feedback & Action Bar
  duoBottomBar: {
    backgroundColor: '#0c0f24',
    borderTopWidth: 2,
    borderTopColor: 'rgba(255, 255, 255, 0.08)',
    padding: 16,
    paddingBottom: 24,
  },
  duoBottomBarCorrect: {
    backgroundColor: '#081e19',
    borderTopColor: '#2fd8a0',
  },
  duoBottomBarWrong: {
    backgroundColor: '#240f16',
    borderTopColor: '#ff5c7a',
  },
  duoFeedbackRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    marginBottom: 14,
  },
  duoFeedbackIconCircle: {
    width: 38,
    height: 38,
    borderRadius: 19,
    alignItems: 'center',
    justifyContent: 'center',
  },
  iconCircleCorrect: {
    backgroundColor: 'rgba(47, 216, 160, 0.2)',
    borderWidth: 2,
    borderColor: '#2fd8a0',
  },
  iconCircleWrong: {
    backgroundColor: 'rgba(255, 92, 122, 0.2)',
    borderWidth: 2,
    borderColor: '#ff5c7a',
  },
  duoFeedbackIconEmoji: {
    fontSize: 16,
    fontWeight: '900',
    color: '#ffffff',
  },
  duoFeedbackTitle: {
    fontSize: 15,
    fontWeight: '800',
    marginBottom: 3,
  },
  duoFeedbackTitleCorrect: {
    color: '#2fd8a0',
  },
  duoFeedbackTitleWrong: {
    color: '#ff5c7a',
  },
  duoFeedbackDesc: {
    color: '#cbd5e1',
    fontSize: 11,
    lineHeight: 15,
  },
  duoActionBtn: {
    backgroundColor: '#8b5cf6',
    borderRadius: 14,
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  duoActionBtnDisabled: {
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
  },
  duoActionBtnNextCorrect: {
    backgroundColor: '#2fd8a0',
  },
  duoActionBtnNextWrong: {
    backgroundColor: '#ff5c7a',
  },
  duoActionBtnText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  duoActionBtnTextDisabled: {
    color: 'rgba(255, 255, 255, 0.25)',
  },
  duoActionBtnTextNextCorrect: {
    color: '#07251d',
  },

  // Results Screen Styles
  duoResultScreen: {
    flexGrow: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
  },
  duoTrophyRing: {
    width: 80,
    height: 80,
    borderRadius: 40,
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    borderWidth: 2,
    borderColor: '#f5b942',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 16,
  },
  duoTrophyIcon: {
    fontSize: 38,
  },
  duoResultTitle: {
    color: '#ffffff',
    fontSize: 22,
    fontWeight: '900',
    marginBottom: 6,
    textAlign: 'center',
  },
  duoResultSubtitle: {
    color: '#94a3b8',
    fontSize: 12,
    textAlign: 'center',
    marginBottom: 24,
  },
  duoStatsCardRow: {
    flexDirection: 'row',
    gap: 10,
    width: '100%',
    marginBottom: 28,
  },
  duoStatCard: {
    flex: 1,
    backgroundColor: '#0e122b',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    paddingVertical: 14,
    alignItems: 'center',
  },
  duoStatCardHighlight: {
    borderColor: 'rgba(47, 216, 160, 0.35)',
    backgroundColor: 'rgba(47, 216, 160, 0.08)',
  },
  duoStatCardVal: {
    color: '#ffffff',
    fontSize: 18,
    fontWeight: '900',
    marginBottom: 2,
  },
  duoStatCardLbl: {
    color: '#64748b',
    fontSize: 9,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  duoBtnClaim: {
    backgroundColor: '#2fd8a0',
    borderRadius: 30,
    paddingVertical: 14,
    paddingHorizontal: 32,
    width: '100%',
    alignItems: 'center',
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.35,
    shadowRadius: 10,
    elevation: 4,
  },
  duoBtnClaimText: {
    color: '#07251d',
    fontSize: 15,
    fontWeight: '900',
  },

  notifBellBtn: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 6,
    position: 'relative',
  },
  notifBadgeDot: {
    position: 'absolute',
    top: -4,
    right: -4,
    backgroundColor: '#ef4444',
    borderRadius: 9,
    minWidth: 16,
    height: 16,
    justifyContent: 'center',
    alignItems: 'center',
    paddingHorizontal: 3,
  },
  notifBadgeText: {
    color: '#ffffff',
    fontSize: 9,
    fontWeight: '900',
  },

  notifModalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.75)',
    justifyContent: 'flex-end',
  },
  notifModalSheet: {
    backgroundColor: '#0d1024',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.25)',
    padding: 20,
    maxHeight: '80%',
  },
  notifModalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.06)',
    paddingBottom: 10,
  },
  notifModalTitle: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  notifCountPill: {
    backgroundColor: 'rgba(239, 68, 68, 0.2)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 10,
    marginLeft: 6,
  },
  notifCountPillText: {
    color: '#ef4444',
    fontSize: 10,
    fontWeight: '800',
  },
  notifCloseBtn: {
    padding: 4,
  },
  notifCloseText: {
    color: '#8e8bb3',
    fontSize: 18,
    fontWeight: '700',
  },

  btnMarkAllRead: {
    backgroundColor: 'rgba(139, 92, 246, 0.12)',
    borderRadius: 8,
    paddingVertical: 6,
    paddingHorizontal: 12,
    alignItems: 'center',
    marginBottom: 12,
  },
  btnMarkAllReadText: {
    color: '#c4b5fd',
    fontSize: 11,
    fontWeight: '700',
  },

  notifItemCard: {
    backgroundColor: '#15103a',
    borderRadius: 14,
    padding: 12,
    marginBottom: 8,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
  },
  notifItemUnread: {
    borderColor: 'rgba(124, 92, 255, 0.4)',
    backgroundColor: 'rgba(124, 92, 255, 0.1)',
  },
  notifItemTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 4,
  },
  notifItemTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
    flex: 1,
  },
  unreadDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: '#2fd8a0',
    marginLeft: 6,
  },
  notifItemBody: {
    color: '#94a3b8',
    fontSize: 12,
    lineHeight: 16,
    marginBottom: 6,
  },
  notifItemTime: {
    color: '#64748b',
    fontSize: 10,
  },

  emptyNotifBox: {
    alignItems: 'center',
    paddingVertical: 40,
  },
  emptyNotifTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
    marginBottom: 4,
  },
  emptyNotifSub: {
    color: '#8e8bb3',
    fontSize: 12,
    textAlign: 'center',
    paddingHorizontal: 20,
  },
});

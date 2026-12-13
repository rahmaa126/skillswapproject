import React, { useState, useEffect, useRef } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  TextInput,
  Alert,
  Image,
  Modal,
  ActivityIndicator,
  Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  currentUser,
  mobileAppState,
  subscribeUserChange,
  REGISTERED_USERS,
  apiService,
} from '../config/api';

const formatRating = (rating) => {
  const num = Number(rating);
  return !isNaN(num) && isFinite(num) ? num.toFixed(1) : '5.0';
};

const getInitials = (name) => {
  if (!name) return 'SS';
  const parts = name.trim().split(/\s+/);
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
};

export default function ExploreScreen() {
  const insets = useSafeAreaInsets();
  const [user, setUser] = useState(currentUser);
  const [selectedCategory, setSelectedCategory] = useState('Semua');
  const [isCategoryPickerOpen, setIsCategoryPickerOpen] = useState(false);
  const [search, setSearch] = useState('');
  const [isSearchFocused, setIsSearchFocused] = useState(false);
  const searchInputRef = useRef(null);

  // Swap Proposal Modal State
  const [selectedPartnerForSwap, setSelectedPartnerForSwap] = useState(null);
  const [swapNote, setSwapNote] = useState('');
  const [offeredSkill, setOfferedSkill] = useState('');
  const [myTeachSkillId, setMyTeachSkillId] = useState(null);
  const [partnerTeachSkillId, setPartnerTeachSkillId] = useState(null);
  const [isSubmittingProposal, setIsSubmittingProposal] = useState(false);

  // API data state
  const [apiUsers, setApiUsers] = useState([]);
  const [userSwaps, setUserSwaps] = useState([]);
  const [isLoading, setIsLoading] = useState(false);

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
    });
    return unsub;
  }, []);

  const loadSwaps = async () => {
    try {
      const res = await apiService.getSwaps();
      if (res && Array.isArray(res)) {
        setUserSwaps(res);
      }
    } catch (e) {
      // Quiet fallback
    }
  };

  // Fetch real users from Backend API on mount
  const fetchDiscoverData = async () => {
    setIsLoading(true);
    try {
      const usersData = await apiService.getDiscoverUsers();
      if (usersData && Array.isArray(usersData) && usersData.length > 0) {
        setApiUsers(usersData);
      }
    } catch (e) {
      // Quiet fallback
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    fetchDiscoverData();
    loadSwaps();
  }, []);

  // Check swap proposal status for partner
  const getSwapStatusForPartner = (partnerId, partnerObj) => {
    const pId = Number(partnerId);
    const myId = Number(user?.id);

    // 1. Direct partnerObj swap_info from backend if present
    if (partnerObj?.swap_info) {
      return {
        status: partnerObj.swap_info.status,
        isRequester: partnerObj.swap_info.is_requester,
      };
    }

    // 2. Local pending proposal in mobileAppState
    const localPending = (mobileAppState.pendingSwapRequests || []).find((r) => {
      const targetId = Number(r.toUserId || r.partnerId || r.to_user_id || r.target_id);
      return targetId === pId && r.status === 'pending';
    });
    if (localPending) {
      return { status: 'pending', isRequester: true };
    }

    // 3. User swaps list from backend
    const match = (userSwaps || []).find((s) => {
      const sReq = Number(s.requester_id);
      const sPart = Number(s.partner_id);
      const isReq = sReq === myId && sPart === pId;
      const isPart = sPart === myId && sReq === pId;
      return (isReq || isPart) && ['pending', 'accepted', 'ongoing'].includes(s.status);
    });
    if (match) {
      return {
        status: match.status,
        isRequester: Number(match.requester_id) === myId,
      };
    }

    return null;
  };

  // Background debounced search to query backend without disrupting active typing
  useEffect(() => {
    if (!search.trim()) return;
    const timer = setTimeout(async () => {
      try {
        const usersData = await apiService.getDiscoverUsers(search.trim());
        if (usersData && Array.isArray(usersData) && usersData.length > 0) {
          setApiUsers((prev) => {
            const map = new Map();
            (prev || []).forEach((u) => map.set(u.id, u));
            usersData.forEach((u) => map.set(u.id, u));
            return Array.from(map.values());
          });
        }
      } catch (e) {
        // quiet
      }
    }, 500);
    return () => clearTimeout(timer);
  }, [search]);

  const categories = [
    'Semua',
    'Pelajaran SD (Sekolah Dasar)',
    'Pelajaran SMP (Sekolah Menengah Pertama)',
    'Pelajaran SMA & SMK',
    'Kuliah & Akademik Lanjut',
    'Teknologi Informasi & Pemrograman',
    'Desain Grafis & Multimedia',
    'Bahasa Asing & Komunikasi',
    'Bisnis, Manajemen & Pemasaran Digital',
    'Administrasi, Akuntansi & Keuangan',
    'Fotografi & Videografi',
    'Kuliner & Tata Boga',
    'Kriya, Kerajinan Tangan & Musik',
    'Kebugaran, Olahraga & Kesehatan',
  ];

  // Helper matcher for category filtering
  const matchesCategory = (partnerCat, selectedCat) => {
    if (!selectedCat || selectedCat === 'Semua') return true;
    if (!partnerCat) return false;
    const p = partnerCat.toLowerCase();
    const s = selectedCat.toLowerCase();
    if (p === s) return true;
    if (p.includes(s) || s.includes(p)) return true;
    if (s.includes('sd') && (p.includes('sd') || p.includes('sekolah dasar') || p.includes('calistung'))) return true;
    if (s.includes('smp') && (p.includes('smp') || p.includes('sekolah menengah pertama'))) return true;
    if (s.includes('sma') && (p.includes('sma') || p.includes('smk') || p.includes('fisika') || p.includes('kimia') || p.includes('biologi') || p.includes('ekonomi'))) return true;
    if (s.includes('kuliah') && (p.includes('kuliah') || p.includes('akademik') || p.includes('skripsi') || p.includes('kalkulus'))) return true;
    if ((s.includes('teknologi') || s.includes('pemrograman')) && (p.includes('teknologi') || p.includes('pemrograman') || p.includes('it') || p.includes('web') || p.includes('laravel') || p.includes('react') || p.includes('python'))) return true;
    if (s.includes('desain') && (p.includes('desain') || p.includes('multimedia') || p.includes('grafis') || p.includes('canva') || p.includes('figma'))) return true;
    if (s.includes('bahasa') && (p.includes('bahasa') || p.includes('inggris') || p.includes('jepang') || p.includes('mandarin') || p.includes('korea') || p.includes('toefl'))) return true;
    if (s.includes('bisnis') && (p.includes('bisnis') || p.includes('marketing') || p.includes('pemasaran') || p.includes('iklan') || p.includes('sales'))) return true;
    if (s.includes('administrasi') && (p.includes('administrasi') || p.includes('akuntansi') || p.includes('keuangan') || p.includes('pajak') || p.includes('excel'))) return true;
    if ((s.includes('fotografi') || s.includes('videografi')) && (p.includes('foto') || p.includes('video') || p.includes('capcut'))) return true;
    if (s.includes('kuliner') && (p.includes('kuliner') || p.includes('boga') || p.includes('masak') || p.includes('kopi') || p.includes('baking'))) return true;
    if (s.includes('kriya') && (p.includes('kriya') || p.includes('musik') || p.includes('kerajinan') || p.includes('gitar') || p.includes('jahit'))) return true;
    if (s.includes('kebugaran') && (p.includes('kebugaran') || p.includes('olahraga') || p.includes('kesehatan') || p.includes('fitness') || p.includes('gym'))) return true;
    return false;
  };

  // Map users: use real API users if available, fallback to REGISTERED_USERS
  const sourceUsers =
    Array.isArray(apiUsers) && apiUsers.length > 0
      ? apiUsers
      : Array.isArray(REGISTERED_USERS)
        ? REGISTERED_USERS
        : [];

  const realPartners = (Array.isArray(sourceUsers) ? sourceUsers : []).map((u) => {
    if (!u) return null;
    const teachSkillsList = Array.isArray(u.teachSkills)
      ? u.teachSkills
      : Array.isArray(u.teach_skills)
        ? u.teach_skills
        : [];
    const learnSkillsList = Array.isArray(u.learnSkills)
      ? u.learnSkills
      : Array.isArray(u.learn_skills)
        ? u.learn_skills
        : [];

    const firstTeach = teachSkillsList[0];
    const firstLearn = learnSkillsList[0];

    const teachSkillName =
      typeof firstTeach === 'string'
        ? firstTeach
        : firstTeach?.name || 'Keahlian Umum';
    const learnSkillName =
      typeof firstLearn === 'string'
        ? firstLearn
        : firstLearn?.name || 'Target Belajar';

    const teachSkillId = typeof firstTeach === 'object' ? firstTeach?.id : 35;
    const learnSkillId = typeof firstLearn === 'object' ? firstLearn?.id : 36;

    let category = '';
    if (typeof firstTeach === 'object' && firstTeach?.category?.name) {
      category = firstTeach.category.name;
    } else if (typeof firstTeach === 'object' && firstTeach?.category_name) {
      category = firstTeach.category_name;
    } else if (u.category) {
      category = u.category;
    } else {
      const lowerTeach = (teachSkillName || '').toLowerCase();
      if (lowerTeach.includes(' sd') || lowerTeach.includes('sekolah dasar') || lowerTeach.includes('calistung')) {
        category = 'Pelajaran SD (Sekolah Dasar)';
      } else if (lowerTeach.includes(' smp') || lowerTeach.includes('sekolah menengah pertama')) {
        category = 'Pelajaran SMP (Sekolah Menengah Pertama)';
      } else if (lowerTeach.includes(' sma') || lowerTeach.includes(' smk') || lowerTeach.includes('fisika') || lowerTeach.includes('kimia') || lowerTeach.includes('biologi')) {
        category = 'Pelajaran SMA & SMK';
      } else if (lowerTeach.includes('kuliah') || lowerTeach.includes('skripsi') || lowerTeach.includes('kalkulus') || lowerTeach.includes('statistika')) {
        category = 'Kuliah & Akademik Lanjut';
      } else if (
        lowerTeach.includes('desain') ||
        lowerTeach.includes('canva') ||
        lowerTeach.includes('figma') ||
        lowerTeach.includes('ui/ux') ||
        lowerTeach.includes('photoshop') ||
        lowerTeach.includes('blender')
      ) {
        category = 'Desain Grafis & Multimedia';
      } else if (
        lowerTeach.includes('bahasa') ||
        lowerTeach.includes('jepang') ||
        lowerTeach.includes('inggris') ||
        lowerTeach.includes('mandarin') ||
        lowerTeach.includes('korea')
      ) {
        category = 'Bahasa Asing & Komunikasi';
      } else if (
        lowerTeach.includes('laravel') ||
        lowerTeach.includes('react') ||
        lowerTeach.includes('python') ||
        lowerTeach.includes('koding') ||
        lowerTeach.includes('web') ||
        lowerTeach.includes('sql')
      ) {
        category = 'Teknologi Informasi & Pemrograman';
      } else if (
        lowerTeach.includes('bisnis') ||
        lowerTeach.includes('marketing') ||
        lowerTeach.includes('negosiasi') ||
        lowerTeach.includes('sales')
      ) {
        category = 'Bisnis, Manajemen & Pemasaran Digital';
      } else if (
        lowerTeach.includes('foto') ||
        lowerTeach.includes('video') ||
        lowerTeach.includes('capcut') ||
        lowerTeach.includes('kamera')
      ) {
        category = 'Fotografi & Videografi';
      } else if (
        lowerTeach.includes('masak') ||
        lowerTeach.includes('kuliner') ||
        lowerTeach.includes('kopi') ||
        lowerTeach.includes('baking')
      ) {
        category = 'Kuliner & Tata Boga';
      } else if (
        lowerTeach.includes('gitar') ||
        lowerTeach.includes('musik') ||
        lowerTeach.includes('jahit') ||
        lowerTeach.includes('rajut')
      ) {
        category = 'Kriya, Kerajinan Tangan & Musik';
      } else if (
        lowerTeach.includes('fitness') ||
        lowerTeach.includes('gym') ||
        lowerTeach.includes('yoga') ||
        lowerTeach.includes('olahraga')
      ) {
        category = 'Kebugaran, Olahraga & Kesehatan';
      } else {
        category = 'Administrasi, Akuntansi & Keuangan';
      }
    }

    return {
      ...u,
      teachSkill: teachSkillName,
      learnSkill: learnSkillName,
      primaryTeachSkillId: teachSkillId,
      primaryLearnSkillId: learnSkillId,
      category,
      matchScore: u.match_percentage || 96,
      avatar:
        u.avatar ||
        'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200',
    };
  }).filter(Boolean);

  // Filter out current active user and apply category/search
  const filteredPartners = realPartners.filter((p) => {
    if (p.id === user.id) return false;

    const categoryMatches =
      selectedCategory === 'Semua' || matchesCategory(p.category, selectedCategory);

    if (search.trim() !== '') {
      const q = search.toLowerCase().trim();
      const matchName = (p.name || '').toLowerCase().includes(q);
      const matchUsername = (p.username || '').toLowerCase().includes(q);
      const matchTeach = (p.teachSkill || '').toLowerCase().includes(q);
      const matchLearn = (p.learnSkill || '').toLowerCase().includes(q);
      const matchLoc = (p.location || '').toLowerCase().includes(q);
      const matchBio = (p.bio || '').toLowerCase().includes(q);
      const matchCat = (p.category || '').toLowerCase().includes(q);

      const allTeach = Array.isArray(p.teachSkills)
        ? p.teachSkills
        : Array.isArray(p.teach_skills)
          ? p.teach_skills
          : [];
      const allLearn = Array.isArray(p.learnSkills)
        ? p.learnSkills
        : Array.isArray(p.learn_skills)
          ? p.learn_skills
          : [];

      const matchAllTeach = allTeach.some((s) => {
        const sName = typeof s === 'string' ? s : s?.name || '';
        return sName.toLowerCase().includes(q);
      });
      const matchAllLearn = allLearn.some((s) => {
        const sName = typeof s === 'string' ? s : s?.name || '';
        return sName.toLowerCase().includes(q);
      });

      const queryMatches =
        matchName ||
        matchUsername ||
        matchTeach ||
        matchLearn ||
        matchLoc ||
        matchBio ||
        matchCat ||
        matchAllTeach ||
        matchAllLearn;

      return queryMatches && categoryMatches;
    }

    return categoryMatches;
  });

  const handleOpenSwapModal = (partner) => {
    setSelectedPartnerForSwap(partner);
    const myTeachList = user.teachSkills || user.teach_skills || [];
    const myFirstTeach = myTeachList[0];
    const mySkillName =
      typeof myFirstTeach === 'string'
        ? myFirstTeach
        : myFirstTeach?.name || 'Keahlian Saya';
    setOfferedSkill(mySkillName);

    const mySkillId =
      typeof myFirstTeach === 'object' ? myFirstTeach?.id : (user.primaryTeachSkillId || 36);
    setMyTeachSkillId(mySkillId);

    const partnerTeachList = partner.teachSkills || partner.teach_skills || [];
    const partnerFirstTeach = partnerTeachList[0];
    const partnerSkillId =
      partner.teachSkillId ||
      (typeof partnerFirstTeach === 'object' ? partnerFirstTeach?.id : (partner.primaryTeachSkillId || 35));
    setPartnerTeachSkillId(partnerSkillId);

    setSwapNote(
      'Halo, saya tertarik bertukar keahlian denganmu! Apakah bersedia untuk sesi swap skill bersama?'
    );
  };

  const handleSendSwapProposal = async () => {
    if (!offeredSkill.trim()) {
      Alert.alert('Perhatian', 'Harap tentukan keahlian yang akan kamu ajarkan.');
      return;
    }

    setIsSubmittingProposal(true);
    const mySkillId = myTeachSkillId || user.primaryTeachSkillId || 36;
    const partnerSkillId =
      partnerTeachSkillId ||
      selectedPartnerForSwap.primaryTeachSkillId ||
      35;

    const newRequest = {
      id: Date.now(),
      fromUser: user,
      toUserId: selectedPartnerForSwap.id,
      offeredSkill: offeredSkill.trim(),
      requestedSkill: selectedPartnerForSwap.teachSkill,
      status: 'pending',
      date: 'Baru saja',
      note: swapNote.trim(),
    };

    try {
      const res = await apiService.sendSwapRequest(
        selectedPartnerForSwap.id,
        mySkillId,
        partnerSkillId,
        swapNote.trim()
      );
      if (res && res.ok && res.status === 'success') {
        Alert.alert(
          'Sukses Mengajukan Swap! 🎉',
          `Permintaan swap berhasil dikirim ke ${selectedPartnerForSwap.name}! Notifikasi konfirmasi telah dikirim ke partner.`
        );
      } else {
        Alert.alert(
          'Perhatian',
          res?.message || 'Gagal mengajukan swap skill. Silakan periksa kembali atau coba lagi.'
        );
        setIsSubmittingProposal(false);
        return;
      }
    } catch (e) {
      console.warn('Swap proposal notice:', e);
      Alert.alert('Gagal', 'Tidak dapat terhubung ke server untuk mengirim pengajuan swap.');
      setIsSubmittingProposal(false);
      return;
    }

    if (!mobileAppState.pendingSwapRequests) {
      mobileAppState.pendingSwapRequests = [];
    }
    mobileAppState.pendingSwapRequests.push(newRequest);

    setUserSwaps((prev) => [
      ...prev,
      {
        id: newRequest.id,
        requester_id: user.id,
        partner_id: selectedPartnerForSwap.id,
        status: 'pending',
      },
    ]);

    setApiUsers((prev) =>
      prev.map((u) => {
        if (Number(u.id) === Number(selectedPartnerForSwap.id)) {
          return {
            ...u,
            swap_info: {
              status: 'pending',
              is_requester: true,
            },
          };
        }
        return u;
      })
    );

    setIsSubmittingProposal(false);
    setSelectedPartnerForSwap(null);
    setSwapNote('');
  };

  return (
    <View style={styles.container}>
      <ScrollView
        contentContainerStyle={[styles.content, { paddingBottom: Math.max(insets.bottom + 84, 96) }]}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
      >
        {/* Modern Header Banner */}
        <View style={styles.headerBox}>
          <View style={styles.headerBadge}>
            <Ionicons
              name="compass-outline"
              size={13}
              color="#2fd8a0"
              style={{ marginRight: 4 }}
            />
            <Text style={styles.headerBadgeText}>KOMUNITAS &amp; PARTNER</Text>
          </View>
          <Text style={styles.headerTitle}>Jelajahi Rekan Belajar 🚀</Text>
          <Text style={styles.headerSubtitle}>
            Temukan rekan belajar dengan kecocokan barter tertinggi, tukar pengalaman, dan mulai sesi video call interaktif.
          </Text>
        </View>

        {/* Sleek Search Bar */}
        <View
          style={[
            styles.searchBar,
            isSearchFocused && styles.searchBarFocused,
          ]}
        >
          <Ionicons
            name="search-outline"
            size={18}
            color={isSearchFocused ? '#2fd8a0' : '#64748b'}
            style={styles.searchIcon}
          />
          <TextInput
            ref={searchInputRef}
            style={styles.searchInput}
            placeholder="Cari nama rekan, keahlian, atau kota..."
            placeholderTextColor="#64748b"
            value={search}
            onFocus={() => setIsSearchFocused(true)}
            onBlur={() => setIsSearchFocused(false)}
            onChangeText={setSearch}
            autoCapitalize="none"
            autoCorrect={false}
            returnKeyType="search"
          />
          {search !== '' && (
            <TouchableOpacity
              onPress={() => setSearch('')}
              activeOpacity={0.7}
              style={styles.clearBtn}
            >
              <Ionicons name="close-circle" size={18} color="#94a3b8" />
            </TouchableOpacity>
          )}
        </View>

        {/* Filter Kategori (Dropdown Vertikal - Mirip Profil) */}
        <View style={styles.categoryDropdownWrapper}>
          <TouchableOpacity
            style={[
              styles.categoryDropdownBtn,
              isCategoryPickerOpen && styles.categoryDropdownBtnActive,
            ]}
            onPress={() => setIsCategoryPickerOpen(!isCategoryPickerOpen)}
            activeOpacity={0.8}
          >
            <View style={{ flexDirection: 'row', alignItems: 'center', flex: 1, marginRight: 8 }}>
              <Ionicons name="filter" size={15} color="#2fd8a0" style={{ marginRight: 6 }} />
              <Text style={styles.categoryDropdownLabel}>Kategori:</Text>
              <Text style={styles.categoryDropdownValue} numberOfLines={1}>
                {selectedCategory}
              </Text>
            </View>
            <Ionicons
              name={isCategoryPickerOpen ? 'chevron-up' : 'chevron-down'}
              size={16}
              color="#94a3b8"
            />
          </TouchableOpacity>

          {isCategoryPickerOpen && (
            <View style={styles.categoryDropdownMenu}>
              <ScrollView
                nestedScrollEnabled={true}
                style={{ maxHeight: 200 }}
                showsVerticalScrollIndicator={true}
              >
                {categories.map((cat) => {
                  const isSelected = selectedCategory === cat;
                  return (
                    <TouchableOpacity
                      key={cat}
                      style={[
                        styles.categoryDropdownItem,
                        isSelected && styles.categoryDropdownItemActive,
                      ]}
                      onPress={() => {
                        setSelectedCategory(cat);
                        setIsCategoryPickerOpen(false);
                      }}
                      activeOpacity={0.7}
                    >
                      <Text
                        style={[
                          styles.categoryDropdownItemText,
                          isSelected && styles.categoryDropdownItemTextActive,
                        ]}
                        numberOfLines={1}
                      >
                        {cat}
                      </Text>
                      {isSelected && (
                        <Ionicons name="checkmark-circle" size={16} color="#2fd8a0" />
                      )}
                    </TouchableOpacity>
                  );
                })}
              </ScrollView>
            </View>
          )}
        </View>

        {/* Section Feed Header */}
        <View style={styles.feedHeaderRow}>
          <View>
            <Text style={styles.feedTitle}>
              Terdaftar ({filteredPartners.length})
            </Text>
            <Text style={styles.feedSubtitle}>
              Sesuai profil dan kriteria pencarian Anda
            </Text>
          </View>
          <View style={styles.liveStatusBadge}>
            <View style={styles.livePulseDot} />
            <Text style={styles.liveStatusText}>Aktif</Text>
          </View>
        </View>

        {/* Loading Indicator */}
        {isLoading && (
          <View style={styles.centerLoading}>
            <ActivityIndicator size="small" color="#2fd8a0" />
            <Text style={styles.loadingText}>Memperbarui daftar mitra...</Text>
          </View>
        )}

        {/* Partners Cards Feed */}
        <View style={styles.partnersList}>
          {filteredPartners.length > 0 ? (
            filteredPartners.map((p) => (
              <View key={p.id} style={styles.partnerCard}>
                {/* Top Profile Header */}
                <View style={styles.partnerTopRow}>
                  <View style={styles.avatarWrap}>
                    <Image
                      source={{ uri: p.avatar }}
                      style={styles.partnerAvatar}
                    />
                    {p.is_online_status ? <View style={styles.onlineDot} /> : null}
                  </View>

                  <View style={styles.partnerMetaCol}>
                    <View style={styles.nameMatchRow}>
                      <Text style={styles.partnerName} numberOfLines={1}>
                        {p.name}
                      </Text>
                      <View style={styles.matchBadge}>
                        <Ionicons
                          name="flash"
                          size={11}
                          color="#2fd8a0"
                          style={{ marginRight: 2 }}
                        />
                        <Text style={styles.matchBadgeText}>
                          {p.matchScore}% Match
                        </Text>
                      </View>
                    </View>

                    <View style={styles.subMetaRow}>
                      <View style={styles.metaSubItem}>
                        <Ionicons
                          name="location-outline"
                          size={12}
                          color="#8f8bb0"
                          style={{ marginRight: 2 }}
                        />
                        <Text style={styles.locationText} numberOfLines={1}>
                          {p.location || 'Indonesia'}
                        </Text>
                      </View>
                      <Text style={styles.metaDivider}>•</Text>
                      <View style={styles.metaSubItem}>
                        <Ionicons
                          name="star"
                          size={12}
                          color="#f5b942"
                          style={{ marginRight: 2 }}
                        />
                        <Text style={styles.ratingText}>
                          {formatRating(p?.rating)} (Lvl {p?.level ?? 1})
                        </Text>
                      </View>
                    </View>
                  </View>
                </View>

                {/* Bio Snippet */}
                {p.bio ? (
                  <Text style={styles.partnerBio} numberOfLines={2}>
                    &ldquo;{p.bio}&rdquo;
                  </Text>
                ) : null}

                {/* Dual Skills Exchange Box */}
                <View style={styles.skillsSection}>
                  {/* Bisa Mengajar */}
                  <View style={styles.skillBoxTeach}>
                    <View style={styles.skillTagHeader}>
                      <Ionicons
                        name="checkmark-circle"
                        size={13}
                        color="#2fd8a0"
                        style={{ marginRight: 4 }}
                      />
                      <Text style={styles.skillTagLabelTeach}>BISA MENGAJAR</Text>
                    </View>
                    <Text style={styles.skillTagValueTeach} numberOfLines={1}>
                      {p.teachSkill}
                    </Text>
                  </View>

                  {/* Target Belajar */}
                  <View style={styles.skillBoxLearn}>
                    <View style={styles.skillTagHeader}>
                      <Ionicons
                        name="school"
                        size={13}
                        color="#a78bfa"
                        style={{ marginRight: 4 }}
                      />
                      <Text style={styles.skillTagLabelLearn}>TARGET BELAJAR</Text>
                    </View>
                    <Text style={styles.skillTagValueLearn} numberOfLines={1}>
                      {p.learnSkill}
                    </Text>
                  </View>
                </View>

                {/* CTA Swap Action Button with Dynamic Status */}
                {(() => {
                  const swapInfo = getSwapStatusForPartner(p.id, p);

                  if (swapInfo?.status === 'pending') {
                    if (swapInfo.isRequester) {
                      return (
                        <View style={styles.btnSwapPending}>
                          <Ionicons
                            name="time-outline"
                            size={16}
                            color="#f5b942"
                            style={{ marginRight: 6 }}
                          />
                          <Text style={styles.btnSwapPendingText}>Menunggu Konfirmasi</Text>
                        </View>
                      );
                    } else {
                      return (
                        <TouchableOpacity
                          style={styles.btnSwapIncoming}
                          activeOpacity={0.88}
                          onPress={() => {
                            Alert.alert(
                              'Permintaan Masuk 📬',
                              `${p.name} telah mengajak kamu swap skill! Kunjungi tab "Swap & Chat" untuk merespon dan menyetujui sesi barter ini.`,
                              [{ text: 'Tutup', style: 'cancel' }]
                            );
                          }}
                        >
                          <Ionicons
                            name="mail-unread-outline"
                            size={16}
                            color="#2fd8a0"
                            style={{ marginRight: 6 }}
                          />
                          <Text style={styles.btnSwapIncomingText}>Permintaan Masuk (Tinjau)</Text>
                        </TouchableOpacity>
                      );
                    }
                  }

                  if (swapInfo?.status === 'accepted' || swapInfo?.status === 'ongoing') {
                    return (
                      <TouchableOpacity
                        style={styles.btnSwapActive}
                        activeOpacity={0.88}
                        onPress={() => {
                          Alert.alert(
                            'Sesi Swap Aktif 💬',
                            `Kamu dan ${p.name} sudah terhubung! Silakan buka tab "Swap & Chat" untuk melanjutkan obrolan dan berbagi jadwal belajar.`,
                            [{ text: 'Oke', style: 'default' }]
                          );
                        }}
                      >
                        <Ionicons
                          name="chatbubbles-outline"
                          size={16}
                          color="#c4b5fd"
                          style={{ marginRight: 6 }}
                        />
                        <Text style={styles.btnSwapActiveText}>Swap Aktif (Buka Obrolan)</Text>
                      </TouchableOpacity>
                    );
                  }

                  return (
                    <TouchableOpacity
                      style={styles.btnAjukanSwap}
                      activeOpacity={0.88}
                      onPress={() => handleOpenSwapModal(p)}
                    >
                      <Ionicons
                        name="git-compare-outline"
                        size={16}
                        color="#0c0822"
                        style={{ marginRight: 6 }}
                      />
                      <Text style={styles.btnAjukanSwapText}>Ajukan Swap Skill</Text>
                    </TouchableOpacity>
                  );
                })()}
              </View>
            ))
          ) : (
            <View style={styles.emptyState}>
              <View style={styles.emptyStateRing}>
                <Ionicons name="search-outline" size={32} color="#a78bfa" />
              </View>
              <Text style={styles.emptyStateTitle}>Mitra Tidak Ditemukan</Text>
              <Text style={styles.emptyStateSub}>
                {selectedCategory !== 'Semua'
                  ? `Tidak ada rekan yang cocok dengan kata kunci "${search}" pada kategori ${selectedCategory}.`
                  : `Tidak ada rekan yang cocok dengan kata kunci "${search}".`}
              </Text>
              {search !== '' && selectedCategory !== 'Semua' && (
                <TouchableOpacity
                  style={[
                    styles.btnResetFilter,
                    {
                      backgroundColor: 'rgba(47, 216, 160, 0.16)',
                      borderColor: 'rgba(47, 216, 160, 0.4)',
                      marginBottom: 8,
                    },
                  ]}
                  onPress={() => setSelectedCategory('Semua')}
                >
                  <Text style={[styles.btnResetFilterText, { color: '#2fd8a0' }]}>
                    Cari "{search}" di Semua Kategori
                  </Text>
                </TouchableOpacity>
              )}
              {(search !== '' || selectedCategory !== 'Semua') && (
                <TouchableOpacity
                  style={styles.btnResetFilter}
                  onPress={() => {
                    setSearch('');
                    setSelectedCategory('Semua');
                  }}
                >
                  <Text style={styles.btnResetFilterText}>Reset Filter &amp; Pencarian</Text>
                </TouchableOpacity>
              )}
            </View>
          )}
        </View>
      </ScrollView>

      {/* MODAL AJUKAN SWAP SKILL */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={selectedPartnerForSwap !== null}
        onRequestClose={() => setSelectedPartnerForSwap(null)}
      >
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { paddingBottom: Math.max(insets.bottom, 20) }]}>
            {/* Modal Header */}
            <View style={styles.modalHeader}>
              <View style={styles.modalHeaderTitleRow}>
                <Ionicons
                  name="swap-horizontal"
                  size={20}
                  color="#2fd8a0"
                  style={{ marginRight: 6 }}
                />
                <Text style={styles.modalTitle}>Ajukan Pertukaran Skill</Text>
              </View>
              <TouchableOpacity
                onPress={() => setSelectedPartnerForSwap(null)}
                style={styles.modalCloseBtn}
              >
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            {selectedPartnerForSwap && (
              <ScrollView showsVerticalScrollIndicator={false}>
                {/* Partner Card Preview */}
                <View style={styles.modalPartnerInfo}>
                  <Image
                    source={{ uri: selectedPartnerForSwap.avatar }}
                    style={styles.modalPartnerAvatar}
                  />
                  <View style={{ flex: 1, marginLeft: 12 }}>
                    <Text style={styles.modalPartnerName}>
                      {selectedPartnerForSwap.name}
                    </Text>
                    <Text style={styles.modalPartnerLoc}>
                      📍 {selectedPartnerForSwap.location || 'Indonesia'}
                    </Text>
                    <View style={styles.modalBadgeRow}>
                      <Text style={styles.modalBadgeText}>
                        ⚡ {selectedPartnerForSwap.matchScore}% Cocok
                      </Text>
                    </View>
                  </View>
                </View>

                {/* Form Group: Keahlian yang Dipelajari dari Mitra */}
                <View style={styles.modalFormGroup}>
                  <Text style={styles.modalLabel}>
                    KEAHLIAN YANG AKAN DIPELAJARI DARI REKAN:
                  </Text>
                  <View style={styles.modalReadonlyBox}>
                    <Ionicons
                      name="school-outline"
                      size={16}
                      color="#2fd8a0"
                      style={{ marginRight: 6 }}
                    />
                    <Text style={styles.modalReadonlyText}>
                      {selectedPartnerForSwap.teachSkill}
                    </Text>
                  </View>
                </View>

                {/* Form Group: Keahlian yang Kamu Tawarkan */}
                <View style={styles.modalFormGroup}>
                  <Text style={styles.modalLabel}>
                    KEAHLIAN YANG KAMU AJARKAN KEPADA REKAN:
                  </Text>
                  <View style={styles.modalInputWrap}>
                    <Ionicons
                      name="checkmark-circle-outline"
                      size={16}
                      color="#a78bfa"
                      style={{ marginRight: 6 }}
                    />
                    <TextInput
                      style={styles.modalInput}
                      value={offeredSkill}
                      onChangeText={setOfferedSkill}
                      placeholder="Misal: Desain Grafis Canva"
                      placeholderTextColor="#64748b"
                    />
                  </View>
                </View>

                {/* Form Group: Pesan Ajakan */}
                <View style={styles.modalFormGroup}>
                  <Text style={styles.modalLabel}>
                    PESAN AJAKAN ATAU JADWAL BELAJAR:
                  </Text>
                  <TextInput
                    style={[
                      styles.modalTextarea,
                      { height: 80, textAlignVertical: 'top' },
                    ]}
                    multiline
                    value={swapNote}
                    onChangeText={setSwapNote}
                    placeholder="Tuliskan tujuan belajar, ketersediaan hari, atau topik spesifik yang ingin dibahas..."
                    placeholderTextColor="#64748b"
                  />
                </View>

                {/* Submit Action Button */}
                <TouchableOpacity
                  style={styles.btnSubmitProposal}
                  onPress={handleSendSwapProposal}
                  activeOpacity={0.88}
                  disabled={isSubmittingProposal}
                >
                  {isSubmittingProposal ? (
                    <ActivityIndicator color="#0c0822" size="small" />
                  ) : (
                    <View style={styles.btnSubmitProposalContent}>
                      <Ionicons
                        name="paper-plane"
                        size={16}
                        color="#0c0822"
                        style={{ marginRight: 6 }}
                      />
                      <Text style={styles.btnSubmitProposalText}>
                        Kirim Permintaan Swap
                      </Text>
                    </View>
                  )}
                </TouchableOpacity>
              </ScrollView>
            )}
          </View>
        </View>
      </Modal>
    </View>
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

  // HEADER BANNER
  headerBox: {
    marginBottom: 16,
  },
  headerBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.3)',
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 3,
    alignSelf: 'flex-start',
    marginBottom: 6,
  },
  headerBadgeText: {
    color: '#2fd8a0',
    fontSize: 9.5,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  headerTitle: {
    fontSize: 20,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.3,
    marginBottom: 4,
  },
  headerSubtitle: {
    fontSize: 12.5,
    color: '#8f8bb0',
    lineHeight: 17,
  },

  // SEARCH BAR
  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#130f2e',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    paddingHorizontal: 14,
    height: 46,
    marginBottom: 12,
  },
  searchBarFocused: {
    borderColor: '#7c5cff',
    backgroundColor: '#17123d',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 8,
    elevation: 3,
  },
  searchIcon: {
    marginRight: 8,
  },
  searchInput: {
    flex: 1,
    color: '#ffffff',
    fontSize: 13,
    height: '100%',
    paddingVertical: 0,
  },
  clearBtn: {
    padding: 4,
  },

  // CATEGORY DROPDOWN (MATCHING PROFILE SCREEN)
  categoryDropdownWrapper: {
    marginBottom: 16,
  },
  categoryDropdownBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#15103a',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  categoryDropdownBtnActive: {
    borderColor: '#2fd8a0',
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
  },
  categoryDropdownLabel: {
    fontSize: 12,
    color: '#8e8bb3',
    fontWeight: '700',
    marginRight: 6,
  },
  categoryDropdownValue: {
    fontSize: 13,
    color: '#ffffff',
    fontWeight: '800',
    flex: 1,
  },
  categoryDropdownMenu: {
    backgroundColor: '#171240',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.4)',
    borderRadius: 12,
    marginTop: 6,
    overflow: 'hidden',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.35,
    shadowRadius: 8,
    elevation: 8,
  },
  categoryDropdownItem: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.05)',
  },
  categoryDropdownItemActive: {
    backgroundColor: 'rgba(47, 216, 160, 0.16)',
  },
  categoryDropdownItemText: {
    fontSize: 12.5,
    color: '#c4c1e0',
    fontWeight: '600',
    flex: 1,
    marginRight: 6,
  },
  categoryDropdownItemTextActive: {
    color: '#2fd8a0',
    fontWeight: '800',
  },

  // FEED HEADER ROW
  feedHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 12,
  },
  feedTitle: {
    fontSize: 15,
    fontWeight: '800',
    color: '#ffffff',
  },
  feedSubtitle: {
    fontSize: 11,
    color: '#8f8bb0',
    marginTop: 1,
  },
  liveStatusBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  livePulseDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: '#2fd8a0',
    marginRight: 5,
  },
  liveStatusText: {
    color: '#2fd8a0',
    fontSize: 10,
    fontWeight: '800',
  },

  // LOADING
  centerLoading: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 12,
    gap: 8,
  },
  loadingText: {
    color: '#8f8bb0',
    fontSize: 12,
  },

  // PARTNER CARD
  partnersList: {
    gap: 12,
  },
  partnerCard: {
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.22)',
    borderRadius: 20,
    padding: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.18,
    shadowRadius: 10,
    elevation: 3,
  },
  partnerTopRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 10,
  },
  avatarWrap: {
    position: 'relative',
  },
  partnerAvatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    borderWidth: 2,
    borderColor: '#7c5cff',
  },
  onlineDot: {
    position: 'absolute',
    bottom: 0,
    right: 0,
    width: 12,
    height: 12,
    borderRadius: 6,
    backgroundColor: '#2fd8a0',
    borderWidth: 2,
    borderColor: '#17123d',
  },
  partnerMetaCol: {
    flex: 1,
    marginLeft: 12,
  },
  nameMatchRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  partnerName: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
    flex: 1,
    marginRight: 8,
  },
  matchBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  matchBadgeText: {
    color: '#2fd8a0',
    fontSize: 10,
    fontWeight: '800',
  },
  subMetaRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginTop: 3,
  },
  metaSubItem: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  locationText: {
    color: '#8f8bb0',
    fontSize: 11,
  },
  metaDivider: {
    color: '#64748b',
    marginHorizontal: 6,
    fontSize: 10,
  },
  ratingText: {
    color: '#f5b942',
    fontSize: 11,
    fontWeight: '700',
  },
  partnerBio: {
    color: '#cbd5e1',
    fontSize: 12,
    fontStyle: 'italic',
    lineHeight: 16,
    marginBottom: 12,
  },

  // DUAL SKILLS BOX
  skillsSection: {
    gap: 8,
    marginBottom: 14,
  },
  skillBoxTeach: {
    backgroundColor: 'rgba(47, 216, 160, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.25)',
    borderRadius: 12,
    paddingVertical: 8,
    paddingHorizontal: 12,
  },
  skillTagHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 2,
  },
  skillTagLabelTeach: {
    color: '#2fd8a0',
    fontSize: 9.5,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  skillTagValueTeach: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '700',
  },
  skillBoxLearn: {
    backgroundColor: 'rgba(124, 92, 255, 0.1)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 12,
    paddingVertical: 8,
    paddingHorizontal: 12,
  },
  skillTagLabelLearn: {
    color: '#c4b5fd',
    fontSize: 9.5,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  skillTagValueLearn: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '700',
  },

  // CTA BUTTON
  btnAjukanSwap: {
    backgroundColor: '#2fd8a0',
    borderRadius: 12,
    paddingVertical: 10,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.25,
    shadowRadius: 6,
    elevation: 3,
  },
  btnAjukanSwapText: {
    color: '#0c0822',
    fontSize: 13,
    fontWeight: '800',
  },
  btnSwapPending: {
    backgroundColor: 'rgba(245, 185, 66, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.45)',
    borderRadius: 12,
    paddingVertical: 10,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
  },
  btnSwapPendingText: {
    color: '#f5b942',
    fontSize: 13,
    fontWeight: '800',
  },
  btnSwapIncoming: {
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.45)',
    borderRadius: 12,
    paddingVertical: 10,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
  },
  btnSwapIncomingText: {
    color: '#2fd8a0',
    fontSize: 13,
    fontWeight: '800',
  },
  btnSwapActive: {
    backgroundColor: 'rgba(124, 92, 255, 0.16)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    borderRadius: 12,
    paddingVertical: 10,
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
  },
  btnSwapActiveText: {
    color: '#c4b5fd',
    fontSize: 13,
    fontWeight: '800',
  },

  // EMPTY STATE
  emptyState: {
    alignItems: 'center',
    paddingVertical: 36,
    paddingHorizontal: 20,
  },
  emptyStateRing: {
    width: 64,
    height: 64,
    borderRadius: 32,
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 12,
  },
  emptyStateTitle: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
    marginBottom: 4,
  },
  emptyStateSub: {
    color: '#8f8bb0',
    fontSize: 12,
    textAlign: 'center',
    lineHeight: 17,
  },
  btnResetFilter: {
    marginTop: 14,
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.4)',
    paddingHorizontal: 14,
    paddingVertical: 6,
    borderRadius: 999,
  },
  btnResetFilterText: {
    color: '#c4b5fd',
    fontSize: 11.5,
    fontWeight: '800',
  },

  // MODAL STYLES
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(7, 9, 19, 0.85)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#17123d',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    padding: 20,
    maxHeight: '85%',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
  },
  modalHeaderTitleRow: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  modalTitle: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  modalCloseBtn: {
    padding: 4,
  },
  modalPartnerInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    padding: 12,
    marginBottom: 16,
  },
  modalPartnerAvatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    borderWidth: 1.5,
    borderColor: '#2fd8a0',
  },
  modalPartnerName: {
    color: '#ffffff',
    fontSize: 14.5,
    fontWeight: '800',
  },
  modalPartnerLoc: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 1,
  },
  modalBadgeRow: {
    marginTop: 3,
  },
  modalBadgeText: {
    color: '#2fd8a0',
    fontSize: 10,
    fontWeight: '700',
  },
  modalFormGroup: {
    marginBottom: 14,
  },
  modalLabel: {
    color: '#8f8bb0',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.6,
    marginBottom: 6,
  },
  modalReadonlyBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#100c2a',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.3)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  modalReadonlyText: {
    color: '#2fd8a0',
    fontSize: 13,
    fontWeight: '700',
  },
  modalInputWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#100c2a',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    borderRadius: 12,
    paddingHorizontal: 12,
  },
  modalInput: {
    flex: 1,
    color: '#ffffff',
    fontSize: 13,
    paddingVertical: 10,
  },
  modalTextarea: {
    backgroundColor: '#100c2a',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    color: '#ffffff',
    fontSize: 12.5,
  },
  btnSubmitProposal: {
    backgroundColor: '#2fd8a0',
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: 'center',
    marginTop: 8,
    marginBottom: 20,
  },
  btnSubmitProposalContent: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  btnSubmitProposalText: {
    color: '#0c0822',
    fontSize: 13.5,
    fontWeight: '800',
  },
});

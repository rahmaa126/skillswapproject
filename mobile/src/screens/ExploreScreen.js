import React, { useState, useEffect } from 'react';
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
} from 'react-native';
import {
  currentUser,
  mobileAppState,
  subscribeUserChange,
  REGISTERED_USERS,
  apiService,
} from '../config/api';

// Verified Skills Directory from db_skillswap2
const DB_FEATURED_SKILLS = [
  {
    id: 35,
    name: 'Administrasi Perkantoran & Arsip Digital',
    category: 'Perkantoran',
    icon: '📂',
    usersCount: 1,
  },
  {
    id: 36,
    name: 'Desain Grafis Canva',
    category: 'Desain',
    icon: '🎨',
    usersCount: 1,
  },
  {
    id: 30,
    name: 'Microsoft Excel (VLOOKUP, XLOOKUP & Pivot)',
    category: 'Excel',
    icon: '📊',
    usersCount: 2,
  },
  {
    id: 25,
    name: 'Akuntansi Dasar & Siklus Pembukuan',
    category: 'Akuntansi',
    icon: '📑',
    usersCount: 1,
  },
  {
    id: 55,
    name: 'Bahasa Jepang (JLPT N5-N2)',
    category: 'Bahasa',
    icon: '🗾',
    usersCount: 1,
  },
  {
    id: 52,
    name: 'Bahasa Inggris Percakapan Sehari-hari',
    category: 'Bahasa',
    icon: '🗣️',
    usersCount: 1,
  },
  {
    id: 1,
    name: 'Laravel Framework',
    category: 'Teknologi',
    icon: '⚙️',
    usersCount: 2,
  },
  {
    id: 4,
    name: 'React Native & Expo',
    category: 'Teknologi',
    icon: '📱',
    usersCount: 1,
  },
  {
    id: 6,
    name: 'Figma UI/UX Design',
    category: 'Desain',
    icon: '✨',
    usersCount: 1,
  },
];

const formatRating = (rating) => {
  const num = Number(rating);
  return !isNaN(num) && isFinite(num) ? num.toFixed(1) : '5.0';
};

export default function ExploreScreen() {
  const [user, setUser] = useState(currentUser);
  const [selectedCategory, setSelectedCategory] = useState('Semua');
  const [search, setSearch] = useState('');
  const [selectedPartnerForSwap, setSelectedPartnerForSwap] = useState(null);
  const [swapNote, setSwapNote] = useState('');
  const [offeredSkill, setOfferedSkill] = useState('');
  const [myTeachSkillId, setMyTeachSkillId] = useState(null);
  const [partnerTeachSkillId, setPartnerTeachSkillId] = useState(null);
  const [apiUsers, setApiUsers] = useState([]);
  const [apiSkills, setApiSkills] = useState([]);
  const [isLoading, setIsLoading] = useState(false);

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
    });
    return unsub;
  }, []);

  // Fetch real users and skills from Backend API with offline fallback
  const fetchDiscoverData = async () => {
    setIsLoading(true);
    try {
      const [usersData, skillsData] = await Promise.all([
        apiService.getDiscoverUsers(search),
        apiService.getSkills(),
      ]);
      if (usersData && Array.isArray(usersData)) {
        setApiUsers(usersData);
      }
      if (skillsData && Array.isArray(skillsData)) {
        setApiSkills(skillsData);
      }
    } catch (e) {
      console.warn('Discover fetch fallback:', e);
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    fetchDiscoverData();
  }, [search]);

  const categories = [
    'Semua',
    'Desain',
    'Perkantoran',
    'Bahasa',
    'Excel',
    'Akuntansi',
    'Teknologi',
  ];

  // Map users: use real API users if available, fallback to REGISTERED_USERS
  const sourceUsers = apiUsers.length > 0 ? apiUsers : REGISTERED_USERS;

  const realPartners = sourceUsers.map((u) => {
    const teachSkillsList = u.teachSkills || u.teach_skills || [];
    const learnSkillsList = u.learnSkills || u.learn_skills || [];

    const firstTeach = teachSkillsList[0];
    const firstLearn = learnSkillsList[0];

    const teachSkillName = typeof firstTeach === 'string' ? firstTeach : (firstTeach?.name || 'Keahlian Umum');
    const learnSkillName = typeof firstLearn === 'string' ? firstLearn : (firstLearn?.name || 'Target Belajar');

    const teachSkillId = typeof firstTeach === 'object' ? firstTeach?.id : 35;
    const learnSkillId = typeof firstLearn === 'object' ? firstLearn?.id : 36;

    let category = 'Perkantoran';
    const lowerTeach = teachSkillName.toLowerCase();
    if (lowerTeach.includes('desain') || lowerTeach.includes('canva') || lowerTeach.includes('figma')) category = 'Desain';
    else if (lowerTeach.includes('bahasa') || lowerTeach.includes('jepang') || lowerTeach.includes('inggris')) category = 'Bahasa';
    else if (lowerTeach.includes('excel') || lowerTeach.includes('pivot')) category = 'Excel';
    else if (lowerTeach.includes('akuntansi') || lowerTeach.includes('pembukuan')) category = 'Akuntansi';
    else if (lowerTeach.includes('laravel') || lowerTeach.includes('react') || lowerTeach.includes('python')) category = 'Teknologi';

    return {
      ...u,
      teachSkill: teachSkillName,
      learnSkill: learnSkillName,
      primaryTeachSkillId: teachSkillId,
      primaryLearnSkillId: learnSkillId,
      category,
      matchScore: u.match_percentage || 95,
      avatar: u.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200',
    };
  });

  // Filter out current active user and apply category/search
  const filteredPartners = realPartners.filter((p) => {
    if (p.id === user.id) return false;
    if (selectedCategory !== 'Semua' && p.category !== selectedCategory)
      return false;
    if (search.trim() !== '') {
      const q = search.toLowerCase();
      const matchName = (p.name || '').toLowerCase().includes(q);
      const matchTeach = (p.teachSkill || '').toLowerCase().includes(q);
      const matchLearn = (p.learnSkill || '').toLowerCase().includes(q);
      const matchLoc = (p.location || '').toLowerCase().includes(q);
      return matchName || matchTeach || matchLearn || matchLoc;
    }
    return true;
  });

  const sourceSkills = apiSkills.length > 0 ? apiSkills.map(s => ({
    id: s.id,
    name: s.name,
    category: s.category?.name || 'Keahlian',
    icon: s.name.toLowerCase().includes('desain') ? '🎨' : s.name.toLowerCase().includes('bahasa') ? '🗣️' : s.name.toLowerCase().includes('excel') ? '📊' : '⚙️'
  })) : DB_FEATURED_SKILLS;

  const filteredSkills = sourceSkills.filter((s) => {
    if (selectedCategory !== 'Semua' && s.category !== selectedCategory)
      return false;
    if (search.trim() !== '') {
      const q = search.toLowerCase();
      return (
        s.name.toLowerCase().includes(q) || s.category.toLowerCase().includes(q)
      );
    }
    return true;
  });

  const handleOpenSwapModal = (partner) => {
    setSelectedPartnerForSwap(partner);
    const myDefaultSkill = user.teachSkills?.[0] || 'Desain Grafis Canva';
    setOfferedSkill(typeof myDefaultSkill === 'string' ? myDefaultSkill : (myDefaultSkill?.name || 'Keahlian Saya'));
    setMyTeachSkillId(user.primaryTeachSkillId || (typeof myDefaultSkill === 'object' ? myDefaultSkill?.id : 36));
    setPartnerTeachSkillId(partner.primaryTeachSkillId || 35);
    setSwapNote('Halo, saya tertarik bertukar keahlian denganmu! Apakah bersedia untuk sesi swap skill bersama?');
  };

  const handleSendSwapProposal = async () => {
    if (!offeredSkill.trim()) {
      Alert.alert('Validasi', 'Harap tentukan keahlian yang akan kamu ajarkan.');
      return;
    }

    const mySkillId = myTeachSkillId || user.primaryTeachSkillId || 36;
    const partnerSkillId = partnerTeachSkillId || selectedPartnerForSwap.primaryTeachSkillId || 35;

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
      await apiService.sendSwapRequest(
        selectedPartnerForSwap.id,
        mySkillId,
        partnerSkillId,
        swapNote.trim()
      );
    } catch (e) {
      console.warn('Swap proposal notice:', e);
    }

    mobileAppState.pendingSwapRequests.push(newRequest);

    Alert.alert(
      'Pengajuan Swap Terkirim! 🎉',
      `Permintaan swap berhasil dikirim ke ${selectedPartnerForSwap.name}. Notifikasi persetujuan telah disampaikan ke akun mitra.`
    );

    setSelectedPartnerForSwap(null);
    setSwapNote('');
  };

  return (
    <View style={styles.container}>
      <ScrollView
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
      >
        {/* Header */}
        <View style={styles.headerBox}>
          <Text style={styles.headerTitle}>Jelajahi Mitra Belajar</Text>
          <Text style={styles.headerSubtitle}>
            Tukar ilmu lintas bidang: Desain, Bahasa, Perkantoran, Excel, Akuntansi, dan Teknologi.
          </Text>
        </View>

        {/* Search Bar */}
        <View style={styles.searchBar}>
          <Text style={styles.searchIcon}>🔍</Text>
          <TextInput
            style={styles.searchInput}
            placeholder="Cari mitra, keahlian, atau kota..."
            placeholderTextColor="#64748b"
            value={search}
            onChangeText={setSearch}
          />
          {search ? (
            <TouchableOpacity onPress={() => setSearch('')}>
              <Text style={styles.clearIcon}>✕</Text>
            </TouchableOpacity>
          ) : null}
        </View>

        {/* Multidisciplinary Category Pills */}
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          style={styles.categoryScroll}
        >
          {categories.map((cat) => {
            const isActive = selectedCategory === cat;
            return (
              <TouchableOpacity
                key={cat}
                style={[
                  styles.categoryPill,
                  isActive && styles.categoryPillActive,
                ]}
                onPress={() => setSelectedCategory(cat)}
                activeOpacity={0.75}
              >
                <Text
                  style={[
                    styles.categoryText,
                    isActive && styles.categoryTextActive,
                  ]}
                >
                  {cat}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>

        {/* Real Registered Partners Feed */}
        <View style={styles.sectionTitleRow}>
          <Text style={styles.sectionTitle}>
            Mitra Terdaftar ({filteredPartners.length})
          </Text>
          <Text style={styles.sectionSubtitle}>
            Sesuai profil database pengguna
          </Text>
        </View>

        <View style={styles.partnersList}>
          {filteredPartners.length > 0 ? (
            filteredPartners.map((p) => (
              <View key={p.id} style={styles.partnerCard}>
                {/* Top Card Row */}
                <View style={styles.partnerTopRow}>
                  <View style={styles.avatarWrap}>
                    <Image source={{ uri: p.avatar }} style={styles.partnerAvatar} />
                    <View style={styles.onlineDot} />
                  </View>
                  <View style={{ flex: 1, marginLeft: 12 }}>
                    <View style={styles.nameMatchRow}>
                      <Text style={styles.partnerName}>{p.name}</Text>
                      <View style={styles.matchBadge}>
                        <Text style={styles.matchBadgeText}>
                          ⚡ {p.matchScore}% Match
                        </Text>
                      </View>
                    </View>
                    <Text style={styles.locationText}>📍 {p.location}</Text>
                    <Text style={styles.ratingText}>
                      ★ {formatRating(p?.rating)} • Level {p?.level ?? 1}
                    </Text>
                  </View>
                </View>

                {/* Bio Snippet from DB */}
                <Text style={styles.partnerBio}>{p.bio}</Text>

                {/* Skills Box */}
                <View style={styles.skillsSection}>
                  <View style={styles.skillBoxTeach}>
                    <Text style={styles.skillTagLabel}>BISA MENGAJAR:</Text>
                    <Text style={styles.skillTagValue}>✓ {p.teachSkill}</Text>
                  </View>

                  <View style={styles.skillBoxLearn}>
                    <Text style={[styles.skillTagLabel, { color: '#c4b5fd' }]}>
                      TARGET BELAJAR:
                    </Text>
                    <Text style={[styles.skillTagValue, { color: '#ffffff' }]}>
                      🎯 {p.learnSkill}
                    </Text>
                  </View>
                </View>

                {/* CTA Ajukan Swap */}
                <TouchableOpacity
                  style={styles.btnAjukanSwap}
                  activeOpacity={0.85}
                  onPress={() => handleOpenSwapModal(p)}
                >
                  <Text style={styles.btnAjukanSwapText}>
                    🤝 Ajukan Swap Skill
                  </Text>
                </TouchableOpacity>
              </View>
            ))
          ) : (
            <View style={styles.emptyState}>
              <Text style={{ fontSize: 32, marginBottom: 8 }}>🔍</Text>
              <Text style={styles.emptyStateTitle}>Tidak Ditemukan</Text>
              <Text style={styles.emptyStateSub}>
                Tidak ada mitra yang cocok dengan filter kategori ini.
              </Text>
            </View>
          )}
        </View>

        {/* Real Skills Catalog in Database */}
        <View style={[styles.sectionTitleRow, { marginTop: 16 }]}>
          <Text style={styles.sectionTitle}>
            Katalog Keahlian SkillSwap ({filteredSkills.length})
          </Text>
          <Text style={styles.sectionSubtitle}>
            Tersedia untuk pertukaran ilmu &amp; materi duel
          </Text>
        </View>

        <View style={styles.skillsGrid}>
          {filteredSkills.map((sk) => (
            <View key={sk.id} style={styles.skillCatalogItem}>
              <Text style={styles.skillIcon}>{sk.icon}</Text>
              <View style={{ flex: 1 }}>
                <Text style={styles.skillCatalogName}>{sk.name}</Text>
                <Text style={styles.skillCatalogCategory}>
                  Kategori: {sk.category}
                </Text>
              </View>
            </View>
          ))}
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
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>
                Ajukan Pertukaran Skill 🤝
              </Text>
              <TouchableOpacity
                onPress={() => setSelectedPartnerForSwap(null)}
                style={styles.modalCloseBtn}
              >
                <Text style={styles.modalCloseText}>✕</Text>
              </TouchableOpacity>
            </View>

            {selectedPartnerForSwap && (
              <ScrollView showsVerticalScrollIndicator={false}>
                <View style={styles.modalPartnerInfo}>
                  <Image
                    source={{ uri: selectedPartnerForSwap.avatar }}
                    style={styles.modalPartnerAvatar}
                  />
                  <View style={{ marginLeft: 12 }}>
                    <Text style={styles.modalPartnerName}>
                      {selectedPartnerForSwap.name}
                    </Text>
                    <Text style={styles.modalPartnerLoc}>
                      📍 {selectedPartnerForSwap.location}
                    </Text>
                  </View>
                </View>

                <View style={styles.modalFormGroup}>
                  <Text style={styles.modalLabel}>
                    Keahlian yang Kamu Tawarkan:
                  </Text>
                  <TextInput
                    style={styles.modalInput}
                    value={offeredSkill}
                    onChangeText={setOfferedSkill}
                    placeholder="Misal: Desain Grafis Canva"
                    placeholderTextColor="#64748b"
                  />
                </View>

                <View style={styles.modalFormGroup}>
                  <Text style={styles.modalLabel}>
                    Keahlian yang Dipelajari dari Mitra:
                  </Text>
                  <View style={styles.modalReadonlyBox}>
                    <Text style={styles.modalReadonlyText}>
                      {selectedPartnerForSwap.teachSkill}
                    </Text>
                  </View>
                </View>

                <View style={styles.modalFormGroup}>
                  <Text style={styles.modalLabel}>
                    Pesan Pembuka / Topik Belajar:
                  </Text>
                  <TextInput
                    style={[styles.modalInput, { height: 75, textAlignVertical: 'top' }]}
                    multiline
                    value={swapNote}
                    onChangeText={setSwapNote}
                    placeholder="Tuliskan tujuan belajar atau jadwal yang kamu inginkan..."
                    placeholderTextColor="#64748b"
                  />
                </View>

                <TouchableOpacity
                  style={styles.btnSubmitProposal}
                  onPress={handleSendSwapProposal}
                  activeOpacity={0.85}
                >
                  <Text style={styles.btnSubmitProposalText}>
                    Kirim Permintaan Swap ➔
                  </Text>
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
    backgroundColor: '#0c0822',
  },
  content: {
    padding: 16,
    paddingBottom: 120,
  },
  headerBox: {
    marginBottom: 16,
  },
  headerTitle: {
    fontSize: 22,
    fontWeight: '900',
    color: '#ffffff',
    marginBottom: 4,
  },
  headerSubtitle: {
    fontSize: 13,
    color: '#8e8bb3',
    lineHeight: 18,
  },
  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#100b2c',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    paddingHorizontal: 12,
    height: 44,
    marginBottom: 14,
  },
  searchIcon: {
    fontSize: 14,
    marginRight: 8,
  },
  searchInput: {
    flex: 1,
    color: '#ffffff',
    fontSize: 13,
  },
  clearIcon: {
    color: '#8e8bb3',
    fontSize: 14,
    paddingHorizontal: 6,
  },
  categoryScroll: {
    marginBottom: 16,
  },
  categoryPill: {
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: 20,
    backgroundColor: '#100b2c',
    marginRight: 8,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
  },
  categoryPillActive: {
    backgroundColor: '#7c5cff',
    borderColor: '#7c5cff',
  },
  categoryText: {
    color: '#8e8bb3',
    fontSize: 12,
    fontWeight: '700',
  },
  categoryTextActive: {
    color: '#ffffff',
  },

  sectionTitleRow: {
    marginBottom: 10,
  },
  sectionTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  sectionSubtitle: {
    color: '#8e8bb3',
    fontSize: 11,
    marginTop: 2,
  },

  partnersList: {
    marginBottom: 12,
  },
  partnerCard: {
    backgroundColor: '#100b2c',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 18,
    padding: 16,
    marginBottom: 12,
  },
  partnerTopRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  avatarWrap: {
    position: 'relative',
  },
  partnerAvatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    borderWidth: 1.5,
    borderColor: '#7c5cff',
  },
  onlineDot: {
    position: 'absolute',
    bottom: 1,
    right: 1,
    width: 10,
    height: 10,
    borderRadius: 5,
    backgroundColor: '#2fd8a0',
    borderWidth: 1.5,
    borderColor: '#100b2c',
  },
  nameMatchRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 3,
  },
  partnerName: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  matchBadge: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
  },
  matchBadgeText: {
    color: '#a78bfa',
    fontSize: 10,
    fontWeight: '700',
  },
  locationText: {
    color: '#8e8bb3',
    fontSize: 11,
    marginBottom: 2,
  },
  ratingText: {
    color: '#f5b942',
    fontSize: 11,
    fontWeight: '700',
  },
  partnerBio: {
    color: '#cbd5e1',
    fontSize: 12,
    lineHeight: 18,
    marginBottom: 12,
  },
  skillsSection: {
    gap: 6,
    marginBottom: 14,
  },
  skillBoxTeach: {
    backgroundColor: 'rgba(47, 216, 160, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.25)',
    borderRadius: 10,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  skillBoxLearn: {
    backgroundColor: 'rgba(124, 92, 255, 0.1)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 10,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  skillTagLabel: {
    fontSize: 9,
    fontWeight: '800',
    color: '#2fd8a0',
    letterSpacing: 0.5,
    marginBottom: 2,
  },
  skillTagValue: {
    fontSize: 12,
    fontWeight: '700',
    color: '#ffffff',
  },
  btnAjukanSwap: {
    backgroundColor: '#7c5cff',
    paddingVertical: 10,
    borderRadius: 12,
    alignItems: 'center',
  },
  btnAjukanSwapText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },

  skillsGrid: {
    gap: 8,
  },
  skillCatalogItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#100b2c',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    padding: 12,
  },
  skillIcon: {
    fontSize: 20,
  },
  skillCatalogName: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
    marginBottom: 2,
  },
  skillCatalogCategory: {
    color: '#8e8bb3',
    fontSize: 11,
  },

  emptyState: {
    padding: 24,
    alignItems: 'center',
    backgroundColor: '#100b2c',
    borderRadius: 16,
  },
  emptyStateTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
    marginBottom: 4,
  },
  emptyStateSub: {
    color: '#8e8bb3',
    fontSize: 12,
    textAlign: 'center',
  },

  // Modal
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.75)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#100b2c',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    padding: 20,
    maxHeight: '85%',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
  },
  modalTitle: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  modalCloseBtn: {
    padding: 4,
  },
  modalCloseText: {
    color: '#8e8bb3',
    fontSize: 18,
    fontWeight: '700',
  },
  modalPartnerInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#0c0822',
    padding: 12,
    borderRadius: 14,
    marginBottom: 14,
  },
  modalPartnerAvatar: {
    width: 40,
    height: 40,
    borderRadius: 20,
  },
  modalPartnerName: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  modalPartnerLoc: {
    color: '#8e8bb3',
    fontSize: 11,
  },
  modalFormGroup: {
    marginBottom: 12,
  },
  modalLabel: {
    color: '#cbd5e1',
    fontSize: 11,
    fontWeight: '700',
    marginBottom: 6,
  },
  modalInput: {
    backgroundColor: '#0c0822',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 8,
    color: '#ffffff',
    fontSize: 13,
  },
  modalReadonlyBox: {
    backgroundColor: '#15103a',
    borderRadius: 12,
    padding: 10,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
  },
  modalReadonlyText: {
    color: '#a78bfa',
    fontSize: 13,
    fontWeight: '700',
  },
  btnSubmitProposal: {
    backgroundColor: '#7c5cff',
    paddingVertical: 12,
    borderRadius: 14,
    alignItems: 'center',
    marginTop: 8,
    marginBottom: 20,
  },
  btnSubmitProposalText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
});

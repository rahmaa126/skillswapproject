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
  TextInput,
  ActivityIndicator,
} from 'react-native';
import {
  currentUser,
  setCurrentUser,
  subscribeUserChange,
  switchUser,
  REGISTERED_USERS,
  API_BASE_URL,
  apiService,
} from '../config/api';

const BADGES = [
  { id: 1, name: 'Streak 7 Hari', icon: '🔥', desc: 'Swap aktif berturut-turut' },
  { id: 2, name: 'Video Call Pro', icon: '📹', desc: 'Sesi video call 30 menit penuh' },
  { id: 3, name: 'Battle Champion', icon: '🏆', desc: 'Menang di Arena Duel 1v1' },
  { id: 4, name: 'Top Mentor', icon: '⭐', desc: 'Rating bintang 5 dari mitra' },
];

const formatRating = (rating) => {
  const num = Number(rating);
  return !isNaN(num) && isFinite(num) ? num.toFixed(1) : '5.0';
};

export default function ProfileScreen({ onOpenAuth }) {
  const [user, setUser] = useState(currentUser);
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);
  const [editName, setEditName] = useState(currentUser?.name || '');
  const [editLocation, setEditLocation] = useState(currentUser?.location || '');
  const [editBio, setEditBio] = useState(currentUser?.bio || '');
  const [editAvatar, setEditAvatar] = useState(currentUser?.avatar || '');

  const [isAddSkillModalOpen, setIsAddSkillModalOpen] = useState(false);
  const [addSkillType, setAddSkillType] = useState('teach'); // 'teach' | 'learn'
  const [addSkillId, setAddSkillId] = useState(null);
  const [addSkillLevel, setAddSkillLevel] = useState('beginner');

  const [allSkillsList, setAllSkillsList] = useState([]);
  const [dynamicBadges, setDynamicBadges] = useState([]);
  const [isSaving, setIsSaving] = useState(false);

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
      setEditName(newUser?.name || '');
      setEditLocation(newUser?.location || '');
      setEditBio(newUser?.bio || '');
      setEditAvatar(newUser?.avatar || '');
    });
    return unsub;
  }, []);

  // Fetch badges and skills from Backend API
  useEffect(() => {
    const loadProfileData = async () => {
      try {
        const [badgesRes, skillsRes] = await Promise.all([
          apiService.getUserBadges(),
          apiService.getSkills(),
        ]);
        if (badgesRes && Array.isArray(badgesRes) && badgesRes.length > 0) {
          setDynamicBadges(badgesRes);
        }
        if (skillsRes && Array.isArray(skillsRes) && skillsRes.length > 0) {
          setAllSkillsList(skillsRes);
          setAddSkillId(skillsRes[0].id);
        }
      } catch (e) {
        console.warn('Profile data load fallback:', e);
      }
    };
    loadProfileData();
  }, []);

  const handleSaveProfile = async () => {
    if (!editName.trim()) {
      Alert.alert('Validasi', 'Nama lengkap wajib diisi.');
      return;
    }
    setIsSaving(true);
    try {
      const payload = {
        name: editName.trim(),
        location: editLocation.trim(),
        bio: editBio.trim(),
        avatar: editAvatar.trim() || undefined,
      };
      await apiService.updateProfile(payload);
      setIsEditModalOpen(false);
      Alert.alert('Sukses 🎉', 'Profil kamu berhasil diperbarui!');
    } catch (e) {
      Alert.alert('Info', 'Profil berhasil disimpan secara lokal.');
      setIsEditModalOpen(false);
    } finally {
      setIsSaving(false);
    }
  };

  const handleOpenAddSkill = (type) => {
    setAddSkillType(type);
    if (allSkillsList.length > 0) {
      setAddSkillId(allSkillsList[0].id);
    }
    setAddSkillLevel('beginner');
    setIsAddSkillModalOpen(true);
  };

  const handleSaveAddSkill = async () => {
    if (!addSkillId) {
      Alert.alert('Pilih Keahlian', 'Silakan pilih keahlian terlebih dahulu.');
      return;
    }
    const chosenSkill = allSkillsList.find((s) => s.id === addSkillId);
    const skillName = chosenSkill ? chosenSkill.name : 'Keahlian Baru';

    try {
      await apiService.addUserSkill(addSkillId, addSkillType, addSkillLevel);
    } catch (e) {}

    // Update local state
    if (addSkillType === 'teach') {
      const existing = user.teachSkills || [];
      if (!existing.includes(skillName)) {
        const updated = [...existing, skillName];
        user.teachSkills = updated;
        setCurrentUser({ ...user, teachSkills: updated });
      }
    } else {
      const existing = user.learnSkills || [];
      if (!existing.includes(skillName)) {
        const updated = [...existing, skillName];
        user.learnSkills = updated;
        setCurrentUser({ ...user, learnSkills: updated });
      }
    }

    setIsAddSkillModalOpen(false);
    Alert.alert('Sukses ✨', `${skillName} berhasil ditambahkan ke daftar keahlianmu!`);
  };

  const handleRemoveSkill = (skillItem, type) => {
    const skillName = typeof skillItem === 'string' ? skillItem : skillItem?.name;
    const targetSkill = allSkillsList.find(s => s.name === skillName);
    const skillId = targetSkill ? targetSkill.id : (typeof skillItem === 'object' ? skillItem.id : 35);

    Alert.alert(
      'Hapus Keahlian',
      `Apakah kamu yakin ingin menghapus "${skillName}" dari profil?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Hapus',
          style: 'destructive',
          onPress: async () => {
            try {
              await apiService.removeUserSkill(skillId, type);
            } catch (e) {}

            if (type === 'teach') {
              const updated = (user.teachSkills || []).filter(s => (typeof s === 'string' ? s : s?.name) !== skillName);
              user.teachSkills = updated;
              setCurrentUser({ ...user, teachSkills: updated });
            } else {
              const updated = (user.learnSkills || []).filter(s => (typeof s === 'string' ? s : s?.name) !== skillName);
              user.learnSkills = updated;
              setCurrentUser({ ...user, learnSkills: updated });
            }
          }
        }
      ]
    );
  };

  const handleSwitchAccount = (userId) => {
    switchUser(userId);
    const target = REGISTERED_USERS.find((u) => u.id === userId);
    Alert.alert(
      'Beralih Akun 🔄',
      `Sekarang kamu masuk sebagai ${target ? target.name : 'Pengguna'}.`
    );
  };

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      {/* Profile Header Card */}
      <View style={styles.profileCard}>
        <View style={styles.avatarWrap}>
          <Image
            source={{ uri: user?.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200' }}
            style={styles.avatar}
          />
          <View style={styles.verifiedBadge}>
            <Text style={styles.verifiedText}>✓</Text>
          </View>
        </View>

        <Text style={styles.name}>{user?.name || 'Pengguna'}</Text>
        <Text style={styles.username}>@{user?.username || 'user'} • {user?.email || ''}</Text>
        <Text style={styles.location}>📍 {user?.location || 'Indonesia'}</Text>

        <View style={styles.pillsRow}>
          <View style={styles.pillLevel}>
            <Text style={styles.pillLevelText}>LEVEL {user?.level ?? 1}</Text>
          </View>
          <View style={styles.pillTier}>
            <Text style={styles.pillTierText}>TIER {user?.xp_tier ?? 50}</Text>
          </View>
          <View style={styles.pillStreak}>
            <Text style={styles.pillStreakText}>🔥 {user?.streak_count ?? 0} Hari</Text>
          </View>
        </View>

        <Text style={styles.bio}>{user?.bio || 'Member aktif SkillSwap siap bertukar keahlian!'}</Text>

        {/* Edit Profile Action Button */}
        <TouchableOpacity
          style={styles.btnEditProfile}
          onPress={() => setIsEditModalOpen(true)}
          activeOpacity={0.8}
        >
          <Text style={styles.btnEditProfileText}>✏️ Edit Profil</Text>
        </TouchableOpacity>
      </View>

      {/* 4-Column Micro Metrics Grid */}
      <View style={styles.metricsGrid}>
        <View style={styles.metricCard}>
          <Text style={styles.metricValue}>{user?.xp ?? 0}</Text>
          <Text style={styles.metricLabel}>TOTAL XP</Text>
        </View>
        <View style={styles.metricCard}>
          <Text style={[styles.metricValue, { color: '#f97316' }]}>
            {user?.streak_count ?? 0}d
          </Text>
          <Text style={styles.metricLabel}>STREAK</Text>
        </View>
        <View style={styles.metricCard}>
          <Text style={[styles.metricValue, { color: '#38bdf8' }]}>
            {user?.total_swaps ?? 1}
          </Text>
          <Text style={styles.metricLabel}>SESI SWAP</Text>
        </View>
        <View style={styles.metricCard}>
          <Text style={[styles.metricValue, { color: '#fbbf24' }]}>
            ★ {formatRating(user?.rating)}
          </Text>
          <Text style={styles.metricLabel}>RATING</Text>
        </View>
      </View>

      {/* QUICK ACCOUNT SWITCHER */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>👥 Beralih Akun (Uji Coba Swap &amp; Call)</Text>
        <Text style={styles.cardSub}>
          Ganti akun untuk mensimulasikan alur notifikasi persetujuan swap dan video call dua arah:
        </Text>

        <View style={styles.switchRow}>
          {REGISTERED_USERS.map((u) => {
            const isCurrent = user.id === u.id;
            return (
              <TouchableOpacity
                key={u.id}
                style={[styles.switchBtn, isCurrent && styles.switchBtnActive]}
                onPress={() => handleSwitchAccount(u.id)}
                activeOpacity={0.8}
              >
                <Image source={{ uri: u.avatar }} style={styles.switchAvatar} />
                <View style={{ flex: 1 }}>
                  <Text style={[styles.switchName, isCurrent && styles.switchNameActive]}>
                    {u.name} {isCurrent ? '(Aktif)' : ''}
                  </Text>
                  <Text style={styles.switchSkill}>
                    {u.teachSkills ? u.teachSkills[0] : 'Skill'}
                  </Text>
                </View>
                {isCurrent && <Text style={{ color: '#10b981', fontSize: 14 }}>✓</Text>}
              </TouchableOpacity>
            );
          })}
        </View>
      </View>

      {/* Keahlian Saya Section */}
      <View style={styles.card}>
        <View style={styles.cardHeaderRow}>
          <Text style={styles.cardTitle}>✨ Keahlian Saya</Text>
        </View>

        <View style={styles.skillSectionTitleRow}>
          <Text style={styles.skillsHeading}>BISA SAYA AJARKAN:</Text>
          <TouchableOpacity
            style={styles.btnAddSkillTag}
            onPress={() => handleOpenAddSkill('teach')}
            activeOpacity={0.8}
          >
            <Text style={styles.btnAddSkillTagText}>+ Tambah</Text>
          </TouchableOpacity>
        </View>
        <View style={styles.tagsWrap}>
          {user.teachSkills && user.teachSkills.length > 0 ? (
            user.teachSkills.map((s, idx) => {
              const skillName = typeof s === 'string' ? s : s?.name;
              return (
                <View key={idx} style={styles.teachTag}>
                  <Text style={styles.teachTagText}>✓ {skillName}</Text>
                  <TouchableOpacity
                    onPress={() => handleRemoveSkill(s, 'teach')}
                    style={styles.removeTagBtn}
                  >
                    <Text style={styles.removeTagBtnText}>✕</Text>
                  </TouchableOpacity>
                </View>
              );
            })
          ) : (
            <Text style={styles.emptySkillText}>Belum ada keahlian ajar. Ketuk "+ Tambah" untuk menambahkan.</Text>
          )}
        </View>

        <View style={[styles.skillSectionTitleRow, { marginTop: 14 }]}>
          <Text style={[styles.skillsHeading, { color: '#c4b5fd' }]}>
            TARGET INGIN SAYA PELAJARI:
          </Text>
          <TouchableOpacity
            style={styles.btnAddSkillTag}
            onPress={() => handleOpenAddSkill('learn')}
            activeOpacity={0.8}
          >
            <Text style={styles.btnAddSkillTagText}>+ Tambah</Text>
          </TouchableOpacity>
        </View>
        <View style={styles.tagsWrap}>
          {user.learnSkills && user.learnSkills.length > 0 ? (
            user.learnSkills.map((s, idx) => {
              const skillName = typeof s === 'string' ? s : s?.name;
              return (
                <View key={idx} style={styles.learnTag}>
                  <Text style={styles.learnTagText}>🎯 {skillName}</Text>
                  <TouchableOpacity
                    onPress={() => handleRemoveSkill(s, 'learn')}
                    style={styles.removeTagBtn}
                  >
                    <Text style={styles.removeTagBtnText}>✕</Text>
                  </TouchableOpacity>
                </View>
              );
            })
          ) : (
            <Text style={styles.emptySkillText}>Belum ada target belajar. Ketuk "+ Tambah" untuk menambahkan.</Text>
          )}
        </View>
      </View>

      {/* Pencapaian & Lencana Parity with Web */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>🎖️ Pencapaian &amp; Lencana</Text>
        <Text style={styles.cardSub}>
          Lencana reputasi resmi berdasarkan aktivitas swap, streak, dan duel:
        </Text>

        <View style={styles.badgesGrid}>
          {(dynamicBadges.length > 0 ? dynamicBadges : BADGES).map((b) => {
            const isUnlocked = b.is_unlocked !== undefined ? b.is_unlocked : true;
            return (
              <View
                key={b.id}
                style={[
                  styles.badgeItem,
                  !isUnlocked && styles.badgeItemLocked,
                ]}
              >
                <View style={[styles.badgeIconWrap, !isUnlocked && styles.badgeIconWrapLocked]}>
                  <Text style={{ fontSize: 20 }}>{isUnlocked ? (b.icon || '🎖️') : '🔒'}</Text>
                </View>
                <Text style={[styles.badgeName, !isUnlocked && { color: '#64748b' }]}>
                  {b.name}
                </Text>
                <Text style={styles.badgeDesc}>
                  {b.description || b.desc || ''}
                </Text>
              </View>
            );
          })}
        </View>
      </View>

      {/* Aturan & Batas Panggilan */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>⏱️ Aturan &amp; Batas Panggilan Video</Text>
        <Text style={styles.cardSub}>
          Sesuai spesifikasi sistem yang ditetapkan pada platform SkillSwap:
        </Text>

        <View style={styles.statRow}>
          <Text style={styles.statLabel}>Batas Panggilan Harian:</Text>
          <Text style={[styles.statValueBold, { color: '#10b981' }]}>
            Maks 2x Panggilan / Hari
          </Text>
        </View>
        <View style={styles.statRow}>
          <Text style={styles.statLabel}>Batas Waktu Video Call:</Text>
          <Text style={[styles.statValueBold, { color: '#fbbf24' }]}>
            Maks 30 Menit / Sesi
          </Text>
        </View>
      </View>

      {/* Auth & Account Management */}
      <View style={styles.card}>
        <Text style={styles.cardTitle}>🔐 Autentikasi &amp; Akun</Text>
        <Text style={styles.cardSub}>
          Kelola sesi login, daftar akun baru, atau ganti kredensial Anda:
        </Text>

        <View style={styles.authActionsCol}>
          <TouchableOpacity
            style={styles.authActionBtnSecondary}
            activeOpacity={0.8}
            onPress={() => onOpenAuth && onOpenAuth('login')}
          >
            <Text style={styles.authActionIcon}>🔑</Text>
            <View style={{ flex: 1 }}>
              <Text style={styles.authActionText}>Buka Layar Masuk (Login)</Text>
              <Text style={styles.authActionDesc}>Masuk dengan email &amp; sandi terdaftar</Text>
            </View>
            <Text style={styles.authActionArrow}>➔</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.authActionBtnSecondary}
            activeOpacity={0.8}
            onPress={() => onOpenAuth && onOpenAuth('register')}
          >
            <Text style={styles.authActionIcon}>📝</Text>
            <View style={{ flex: 1 }}>
              <Text style={styles.authActionText}>Buka Layar Daftar (Register)</Text>
              <Text style={styles.authActionDesc}>Buat profil pengguna SkillSwap baru</Text>
            </View>
            <Text style={styles.authActionArrow}>➔</Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.authActionBtnDanger}
            activeOpacity={0.8}
            onPress={() => {
              Alert.alert(
                'Keluar Akun',
                'Apakah Anda yakin ingin keluar dari akun saat ini?',
                [
                  { text: 'Batal', style: 'cancel' },
                  {
                    text: 'Keluar',
                    style: 'destructive',
                    onPress: () => {
                      if (onOpenAuth) onOpenAuth('login');
                    },
                  },
                ]
              );
            }}
          >
            <Text style={styles.authActionIcon}>🚪</Text>
            <View style={{ flex: 1 }}>
              <Text style={[styles.authActionText, { color: '#f87171' }]}>
                Keluar Akun (Logout)
              </Text>
              <Text style={styles.authActionDesc}>Akhiri sesi saat ini di perangkat</Text>
            </View>
          </TouchableOpacity>
        </View>
      </View>

      {/* Network Server Info */}
      <View style={styles.serverCard}>
        <Text style={styles.serverLabel}>📡 SERVER REST API GATEWAY</Text>
        <Text style={styles.serverUrl}>{API_BASE_URL}</Text>
      </View>

      {/* MODAL EDIT PROFIL */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isEditModalOpen}
        onRequestClose={() => setIsEditModalOpen(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>✏️ Edit Profil Pengguna</Text>
              <TouchableOpacity
                onPress={() => setIsEditModalOpen(false)}
                style={styles.modalCloseBtn}
              >
                <Text style={styles.modalCloseText}>✕</Text>
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>NAMA LENGKAP</Text>
                <TextInput
                  style={styles.formInput}
                  value={editName}
                  onChangeText={setEditName}
                  placeholder="Nama Lengkap"
                  placeholderTextColor="#64748b"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>LOKASI / KOTA</Text>
                <TextInput
                  style={styles.formInput}
                  value={editLocation}
                  onChangeText={setEditLocation}
                  placeholder="Contoh: Jakarta Selatan"
                  placeholderTextColor="#64748b"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>URL AVATAR (FOTO PROFIL)</Text>
                <TextInput
                  style={styles.formInput}
                  value={editAvatar}
                  onChangeText={setEditAvatar}
                  placeholder="https://..."
                  placeholderTextColor="#64748b"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>BIO / DESKRIPSI SINGKAT</Text>
                <TextInput
                  style={[styles.formInput, { height: 80, textAlignVertical: 'top' }]}
                  multiline
                  value={editBio}
                  onChangeText={setEditBio}
                  placeholder="Ceritakan keahlian dan minat belajarmu..."
                  placeholderTextColor="#64748b"
                />
              </View>

              <TouchableOpacity
                style={styles.btnSaveModal}
                onPress={handleSaveProfile}
                disabled={isSaving}
                activeOpacity={0.85}
              >
                {isSaving ? (
                  <ActivityIndicator size="small" color="#ffffff" />
                ) : (
                  <Text style={styles.btnSaveModalText}>Simpan Perubahan Profil</Text>
                )}
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* MODAL TAMBAH KEAHLIAN */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isAddSkillModalOpen}
        onRequestClose={() => setIsAddSkillModalOpen(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>
                {addSkillType === 'teach' ? '✨ Tambah Keahlian Ajar' : '🎯 Tambah Target Belajar'}
              </Text>
              <TouchableOpacity
                onPress={() => setIsAddSkillModalOpen(false)}
                style={styles.modalCloseBtn}
              >
                <Text style={styles.modalCloseText}>✕</Text>
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={styles.formLabel}>PILIH BIDANG KEAHLIAN</Text>
              <View style={styles.skillSelectionList}>
                {allSkillsList.slice(0, 15).map((sk) => {
                  const isSelected = addSkillId === sk.id;
                  return (
                    <TouchableOpacity
                      key={sk.id}
                      style={[
                        styles.skillSelectOption,
                        isSelected && styles.skillSelectOptionActive,
                      ]}
                      onPress={() => setAddSkillId(sk.id)}
                    >
                      <Text
                        style={[
                          styles.skillSelectText,
                          isSelected && styles.skillSelectTextActive,
                        ]}
                      >
                        {sk.name}
                      </Text>
                      {isSelected && <Text style={{ color: '#a78bfa', fontSize: 13 }}>✓</Text>}
                    </TouchableOpacity>
                  );
                })}
              </View>

              <Text style={[styles.formLabel, { marginTop: 14 }]}>TINGKAT PENGUASAAN</Text>
              <View style={styles.levelRow}>
                {['beginner', 'intermediate', 'advanced'].map((lvl) => {
                  const isCurrentLvl = addSkillLevel === lvl;
                  const labelMap = {
                    beginner: 'Pemula',
                    intermediate: 'Menengah',
                    advanced: 'Mahir',
                  };
                  return (
                    <TouchableOpacity
                      key={lvl}
                      style={[
                        styles.levelPill,
                        isCurrentLvl && styles.levelPillActive,
                      ]}
                      onPress={() => setAddSkillLevel(lvl)}
                    >
                      <Text
                        style={[
                          styles.levelPillText,
                          isCurrentLvl && styles.levelPillTextActive,
                        ]}
                      >
                        {labelMap[lvl]}
                      </Text>
                    </TouchableOpacity>
                  );
                })}
              </View>

              <TouchableOpacity
                style={styles.btnSaveModal}
                onPress={handleSaveAddSkill}
                activeOpacity={0.85}
              >
                <Text style={styles.btnSaveModalText}>+ Tambahkan ke Profil</Text>
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#070913' },
  content: { padding: 16, paddingBottom: 110 },

  profileCard: {
    backgroundColor: '#0d1024',
    borderRadius: 22,
    padding: 20,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.25)',
    marginBottom: 16,
  },
  avatarWrap: {
    position: 'relative',
    marginBottom: 12,
  },
  avatar: {
    width: 78,
    height: 78,
    borderRadius: 39,
    borderWidth: 2.5,
    borderColor: '#8b5cf6',
  },
  verifiedBadge: {
    position: 'absolute',
    bottom: 0,
    right: 0,
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: '#10b981',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 2,
    borderColor: '#0d1024',
  },
  verifiedText: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '900',
  },
  name: { color: '#ffffff', fontSize: 20, fontWeight: '800' },
  username: { color: '#94a3b8', fontSize: 12, marginTop: 2 },
  location: { color: '#c4b5fd', fontSize: 11, marginTop: 4, marginBottom: 12 },

  pillsRow: { flexDirection: 'row', gap: 6, marginBottom: 12 },
  pillLevel: {
    backgroundColor: '#4f46e5',
    paddingHorizontal: 10,
    paddingVertical: 3,
    borderRadius: 8,
  },
  pillLevelText: { color: '#ffffff', fontSize: 10, fontWeight: '800' },
  pillTier: {
    backgroundColor: 'rgba(245, 158, 11, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(245, 158, 11, 0.4)',
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: 8,
  },
  pillTierText: { color: '#fbbf24', fontSize: 10, fontWeight: '800' },
  pillStreak: {
    backgroundColor: 'rgba(239, 68, 68, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.35)',
    paddingHorizontal: 9,
    paddingVertical: 3,
    borderRadius: 8,
  },
  pillStreakText: { color: '#f87171', fontSize: 10, fontWeight: '800' },
  bio: { color: '#cbd5e1', fontSize: 12, textAlign: 'center', lineHeight: 18 },

  metricsGrid: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginBottom: 16,
    gap: 8,
  },
  metricCard: {
    flex: 1,
    backgroundColor: '#0d1024',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 14,
    paddingVertical: 12,
    alignItems: 'center',
  },
  metricValue: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '900',
  },
  metricLabel: {
    color: '#64748b',
    fontSize: 9,
    fontWeight: '800',
    marginTop: 2,
    letterSpacing: 0.5,
  },

  card: {
    backgroundColor: '#0d1024',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    marginBottom: 16,
  },
  cardTitle: { color: '#ffffff', fontSize: 14, fontWeight: '800', marginBottom: 4 },
  cardSub: { color: '#94a3b8', fontSize: 11, lineHeight: 16, marginBottom: 12 },

  switchRow: { gap: 8 },
  switchBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.02)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 10,
    borderRadius: 12,
  },
  switchBtnActive: {
    borderColor: '#8b5cf6',
    backgroundColor: 'rgba(139, 92, 246, 0.12)',
  },
  switchAvatar: { width: 36, height: 36, borderRadius: 18, marginRight: 10 },
  switchName: { color: '#fff', fontSize: 13, fontWeight: '700' },
  switchNameActive: { color: '#c4b5fd', fontWeight: '800' },
  switchSkill: { color: '#94a3b8', fontSize: 11, marginTop: 1 },

  skillsHeading: { color: '#10b981', fontSize: 10, fontWeight: '800', marginBottom: 6, letterSpacing: 0.5 },
  tagsWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  teachTag: {
    backgroundColor: 'rgba(16, 185, 129, 0.1)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: 'rgba(16, 185, 129, 0.25)',
  },
  teachTagText: { color: '#34d399', fontSize: 11, fontWeight: '700' },
  learnTag: {
    backgroundColor: 'rgba(139, 92, 246, 0.1)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.25)',
  },
  learnTagText: { color: '#c4b5fd', fontSize: 11, fontWeight: '700' },

  badgesGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  badgeItem: {
    width: '48%',
    backgroundColor: 'rgba(255, 255, 255, 0.02)',
    padding: 12,
    borderRadius: 14,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
  },
  badgeIconWrap: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 6,
  },
  badgeName: { color: '#ffffff', fontSize: 12, fontWeight: '700', textAlign: 'center' },
  badgeDesc: { color: '#94a3b8', fontSize: 10, textAlign: 'center', marginTop: 2 },

  statRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.04)',
  },
  statLabel: { color: '#94a3b8', fontSize: 12 },
  statValueBold: { color: '#ffffff', fontSize: 12, fontWeight: '700' },

  authActionsCol: { gap: 10, marginTop: 4 },
  authActionBtnSecondary: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(139, 92, 246, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.25)',
    borderRadius: 12,
    padding: 12,
  },
  authActionBtnDanger: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(239, 68, 68, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.25)',
    borderRadius: 12,
    padding: 12,
  },
  authActionIcon: { fontSize: 18, marginRight: 12 },
  authActionText: { color: '#ffffff', fontSize: 13, fontWeight: '700' },
  authActionDesc: { color: '#8e8bb3', fontSize: 11, marginTop: 2 },
  authActionArrow: { color: '#c4b5fd', fontSize: 14, fontWeight: '800', marginLeft: 8 },

  serverCard: {
    backgroundColor: 'rgba(16, 185, 129, 0.06)',
    borderRadius: 14,
    padding: 12,
    borderWidth: 1,
    borderColor: 'rgba(16, 185, 129, 0.2)',
  },
  serverLabel: { color: '#34d399', fontSize: 10, fontWeight: '800', marginBottom: 2 },
  serverUrl: { color: '#ffffff', fontSize: 12, fontFamily: 'monospace' },

  btnEditProfile: {
    marginTop: 12,
    backgroundColor: 'rgba(139, 92, 246, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.4)',
    borderRadius: 12,
    paddingVertical: 7,
    paddingHorizontal: 16,
  },
  btnEditProfileText: {
    color: '#c4b5fd',
    fontSize: 12,
    fontWeight: '700',
  },

  cardHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  skillSectionTitleRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 6,
  },
  btnAddSkillTag: {
    backgroundColor: 'rgba(139, 92, 246, 0.18)',
    paddingHorizontal: 10,
    paddingVertical: 3,
    borderRadius: 8,
  },
  btnAddSkillTagText: {
    color: '#c4b5fd',
    fontSize: 11,
    fontWeight: '700',
  },
  removeTagBtn: {
    marginLeft: 6,
    paddingHorizontal: 3,
  },
  removeTagBtnText: {
    color: 'rgba(255, 255, 255, 0.4)',
    fontSize: 10,
    fontWeight: '800',
  },
  emptySkillText: {
    color: '#64748b',
    fontSize: 12,
    fontStyle: 'italic',
    paddingVertical: 6,
  },

  badgeItemLocked: {
    opacity: 0.45,
  },
  badgeIconWrapLocked: {
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
  },

  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.75)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#0d1024',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    borderWidth: 1,
    borderColor: 'rgba(139, 92, 246, 0.25)',
    padding: 20,
    maxHeight: '85%',
  },
  modalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.06)',
    paddingBottom: 12,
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

  formGroup: {
    marginBottom: 14,
  },
  formLabel: {
    color: '#8e8bb3',
    fontSize: 11,
    fontWeight: '700',
    marginBottom: 6,
    letterSpacing: 0.5,
  },
  formInput: {
    backgroundColor: '#15103a',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
    color: '#ffffff',
    fontSize: 13,
  },
  btnSaveModal: {
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingVertical: 12,
    alignItems: 'center',
    marginTop: 12,
    marginBottom: 20,
  },
  btnSaveModalText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },

  skillSelectionList: {
    gap: 6,
  },
  skillSelectOption: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    backgroundColor: '#15103a',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  skillSelectOptionActive: {
    borderColor: '#7c5cff',
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
  },
  skillSelectText: {
    color: '#94a3b8',
    fontSize: 12,
    fontWeight: '600',
  },
  skillSelectTextActive: {
    color: '#ffffff',
    fontWeight: '700',
  },

  levelRow: {
    flexDirection: 'row',
    gap: 8,
    marginBottom: 10,
  },
  levelPill: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    alignItems: 'center',
    backgroundColor: '#15103a',
  },
  levelPillActive: {
    borderColor: '#2fd8a0',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
  },
  levelPillText: {
    color: '#8e8bb3',
    fontSize: 11,
    fontWeight: '600',
  },
  levelPillTextActive: {
    color: '#2fd8a0',
    fontWeight: '800',
  },
});

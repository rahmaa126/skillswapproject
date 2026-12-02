import React, { useState, useEffect, useMemo } from 'react';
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
  Platform,
  Share,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import {
  currentUser,
  setCurrentUser,
  subscribeUserChange,
  switchUser,
  REGISTERED_USERS,
  API_BASE_URL,
  apiService,
} from '../config/api';

const DEFAULT_BADGES = [
  { id: 1, name: 'Streak 7 Hari', icon: 'flame', desc: 'Swap aktif berturut-turut', is_unlocked: true, color: '#ef4444' },
  { id: 2, name: 'Video Call Pro', icon: 'videocam', desc: 'Sesi video call 30 menit penuh', is_unlocked: true, color: '#2fd8a0' },
  { id: 3, name: 'Battle Champion', icon: 'trophy', desc: 'Menang di Arena Duel 1v1', is_unlocked: true, color: '#f5b942' },
  { id: 4, name: 'Top Mentor', icon: 'star', desc: 'Rating bintang 5 dari mitra', is_unlocked: true, color: '#7c5cff' },
  { id: 5, name: 'Master Learner', icon: 'ribbon', desc: 'Menyelesaikan 10 sesi microlearning', is_unlocked: false, color: '#ec4899' },
  { id: 6, name: 'Community Pioneer', icon: 'shield-checkmark', desc: 'Bergabung di masa rilis awal', is_unlocked: true, color: '#38bdf8' },
];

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

const isCustomAvatarUrl = (url) => {
  const val = String(url || '').trim();
  if (!val) return false;
  const stockNeedles = [
    'photo-1535713875002-d1d0cf377fde',
    'photo-1534528741775-53994a69daeb',
    'default-avatar',
    'ui-avatars.com',
  ];
  return !stockNeedles.some((n) => val.includes(n));
};

export default function ProfileScreen({ onOpenAuth }) {
  const [user, setUser] = useState(currentUser);
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);
  const [editName, setEditName] = useState(currentUser?.name || '');
  const [editLocation, setEditLocation] = useState(currentUser?.location || '');
  const [editBio, setEditBio] = useState(currentUser?.bio || '');
  const [editAvatar, setEditAvatar] = useState(currentUser?.avatar || '');
  const [pickedAvatarFile, setPickedAvatarFile] = useState(null);

  const [isAddSkillModalOpen, setIsAddSkillModalOpen] = useState(false);
  const [addSkillType, setAddSkillType] = useState('teach'); // 'teach' | 'learn'
  const [addSkillId, setAddSkillId] = useState(null);
  const [skillSearchQuery, setSkillSearchQuery] = useState('');
  const [selectedCategoryFilter, setSelectedCategoryFilter] = useState('Semua');
  const [isCategoryPickerOpen, setIsCategoryPickerOpen] = useState(false);

  const [allSkillsList, setAllSkillsList] = useState([]);
  const [dynamicBadges, setDynamicBadges] = useState(DEFAULT_BADGES);
  const [isSaving, setIsSaving] = useState(false);
  const [showDevSwitcher, setShowDevSwitcher] = useState(false);

  const skillCategories = useMemo(() => {
    const cats = new Set();
    allSkillsList.forEach((s) => {
      if (s.category?.name) cats.add(s.category.name);
    });
    return ['Semua', ...Array.from(cats)];
  }, [allSkillsList]);

  const filteredSkills = useMemo(() => {
    return allSkillsList.filter((sk) => {
      const catName = sk.category?.name || '';
      const matchesCategory =
        selectedCategoryFilter === 'Semua' ||
        catName === selectedCategoryFilter;
      if (!matchesCategory) return false;

      if (!skillSearchQuery.trim()) return true;
      const q = skillSearchQuery.toLowerCase().trim();
      const nameMatch = sk.name?.toLowerCase().includes(q);
      const catMatch = catName.toLowerCase().includes(q);
      const descMatch = sk.description?.toLowerCase().includes(q);
      return nameMatch || catMatch || descMatch;
    });
  }, [allSkillsList, selectedCategoryFilter, skillSearchQuery]);

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      if (newUser) {
        const rawTeach = newUser.teachSkills || newUser.teach_skills || [];
        const rawLearn = newUser.learnSkills || newUser.learn_skills || [];
        const formatted = {
          ...newUser,
          teachSkills: Array.isArray(rawTeach) ? rawTeach : [],
          learnSkills: Array.isArray(rawLearn) ? rawLearn : [],
          teach_skills: Array.isArray(rawTeach) ? rawTeach : [],
          learn_skills: Array.isArray(rawLearn) ? rawLearn : [],
        };
        setUser(formatted);
        setEditName(newUser?.name || '');
        setEditLocation(newUser?.location || '');
        setEditBio(newUser?.bio || '');
        setEditAvatar(newUser?.avatar || '');
      }
    });
    return unsub;
  }, []);

  // Fetch badges, skills, and fresh user stats from Backend API
  useEffect(() => {
    const loadProfileData = async () => {
      try {
        const [dashRes, badgesRes, skillsRes] = await Promise.all([
          apiService.getDashboard(),
          apiService.getUserBadges(),
          apiService.getSkills(),
        ]);
        if (dashRes && dashRes.user) {
          const rawTeach = dashRes.user.teachSkills || dashRes.user.teach_skills || [];
          const rawLearn = dashRes.user.learnSkills || dashRes.user.learn_skills || [];
          const formatted = {
            ...dashRes.user,
            teachSkills: Array.isArray(rawTeach) ? rawTeach : [],
            learnSkills: Array.isArray(rawLearn) ? rawLearn : [],
            teach_skills: Array.isArray(rawTeach) ? rawTeach : [],
            learn_skills: Array.isArray(rawLearn) ? rawLearn : [],
          };
          setCurrentUser(formatted);
          setUser(formatted);
        }
        if (badgesRes && Array.isArray(badgesRes) && badgesRes.length > 0) {
          const mapped = badgesRes.map((b) => ({
            id: b.id,
            name: b.name,
            desc: b.description || b.desc || 'Lencana pencapaian',
            icon: b.icon || (b.criteria_key === 'battle_champ' ? 'trophy' : b.criteria_key === 'top_mentor' ? 'star' : 'ribbon'),
            is_unlocked: b.is_unlocked !== undefined ? b.is_unlocked : true,
            color: b.is_unlocked ? '#f5b942' : '#64748b',
          }));
          setDynamicBadges(mapped);
        }
        if (skillsRes && Array.isArray(skillsRes) && skillsRes.length > 0) {
          setAllSkillsList(skillsRes);
          setAddSkillId(skillsRes[0].id);
        }
      } catch (e) {
        // Fallback already in place
      }
    };
    loadProfileData();
  }, []);

  const handlePickProfilePhoto = async () => {
    try {
      const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!perm.granted) {
        Alert.alert('Izin Galeri Dibutuhkan', 'Izinkan akses galeri foto agar dapat mengunggah foto profil.');
        return;
      }
      const result = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        allowsEditing: true,
        aspect: [1, 1],
        quality: 0.85,
      });
      if (!result.canceled && result.assets && result.assets[0]) {
        const asset = result.assets[0];
        const ext = (asset.uri.split('.').pop() || 'jpg').toLowerCase();
        setPickedAvatarFile({
          uri: asset.uri,
          name: asset.fileName || `avatar_${Date.now()}.${ext}`,
          type: asset.mimeType || `image/${ext === 'png' ? 'png' : 'jpeg'}`,
        });
        setEditAvatar(asset.uri);
      }
    } catch (err) {
      Alert.alert('Gagal', 'Tidak dapat membuka galeri foto.');
    }
  };

  const handleSaveProfile = async () => {
    if (!editName.trim()) {
      Alert.alert('Validasi', 'Nama lengkap wajib diisi.');
      return;
    }

    const hasPhoto = Boolean(pickedAvatarFile) || Boolean(user?.has_profile_photo) || isCustomAvatarUrl(editAvatar);
    if (!hasPhoto) {
      Alert.alert(
        'Foto Profil Wajib',
        'Kamu wajib menambahkan foto profil pribadi! Pilih foto dari galeri atau masukkan URL foto profil terlebih dahulu.'
      );
      return;
    }

    setIsSaving(true);
    try {
      const payload = {
        name: editName.trim(),
        location: editLocation.trim(),
        bio: editBio.trim(),
        avatar: editAvatar.trim() || undefined,
        avatarFile: pickedAvatarFile || undefined,
      };
      const res = await apiService.updateProfile(payload);
      if (res && res.ok) {
        setPickedAvatarFile(null);
        setIsEditModalOpen(false);
        Alert.alert('Sukses 🎉', 'Profil & foto profil kamu berhasil diperbarui!');
      } else {
        Alert.alert('Gagal', res?.message || 'Foto profil wajib ditambahkan dan valid.');
      }
    } catch (e) {
      Alert.alert('Error', 'Gagal terhubung ke server saat menyimpan profil.');
    } finally {
      setIsSaving(false);
    }
  };

  const handleOpenAddSkill = (type) => {
    setAddSkillType(type);
    setSkillSearchQuery('');
    setSelectedCategoryFilter('Semua');
    setIsCategoryPickerOpen(false);
    if (allSkillsList.length > 0) {
      setAddSkillId(allSkillsList[0].id);
    }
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
      await apiService.addUserSkill(addSkillId, addSkillType, 'beginner');
    } catch (e) {}

    // Update local state
    if (addSkillType === 'teach') {
      const existing = user?.teachSkills || user?.teach_skills || [];
      const exists = existing.some((s) => (typeof s === 'string' ? s : s?.name) === skillName);
      if (!exists) {
        const updated = [...existing, chosenSkill || { id: addSkillId, name: skillName }];
        const updatedUser = {
          ...user,
          teachSkills: updated,
          teach_skills: updated,
        };
        setUser(updatedUser);
        setCurrentUser(updatedUser);
      }
    } else {
      const existing = user?.learnSkills || user?.learn_skills || [];
      const exists = existing.some((s) => (typeof s === 'string' ? s : s?.name) === skillName);
      if (!exists) {
        const updated = [...existing, chosenSkill || { id: addSkillId, name: skillName }];
        const updatedUser = {
          ...user,
          learnSkills: updated,
          learn_skills: updated,
        };
        setUser(updatedUser);
        setCurrentUser(updatedUser);
      }
    }

    setIsAddSkillModalOpen(false);
    Alert.alert('Sukses ✨', `${skillName} berhasil ditambahkan ke profilmu!`);
  };

  const handleRemoveSkill = (skillItem, type) => {
    const skillName = typeof skillItem === 'string' ? skillItem : skillItem?.name;
    const targetSkill = allSkillsList.find((s) => s.name === skillName);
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
              const currentList = user?.teachSkills || user?.teach_skills || [];
              const updated = currentList.filter(
                (s) => (typeof s === 'string' ? s : s?.name) !== skillName
              );
              const updatedUser = {
                ...user,
                teachSkills: updated,
                teach_skills: updated,
              };
              setUser(updatedUser);
              setCurrentUser(updatedUser);
            } else {
              const currentList = user?.learnSkills || user?.learn_skills || [];
              const updated = currentList.filter(
                (s) => (typeof s === 'string' ? s : s?.name) !== skillName
              );
              const updatedUser = {
                ...user,
                learnSkills: updated,
                learn_skills: updated,
              };
              setUser(updatedUser);
              setCurrentUser(updatedUser);
            }
          },
        },
      ]
    );
  };

  const handleShareProfile = async () => {
    try {
      await Share.share({
        message: `Kunjungi profil SkillSwap ${user?.name || 'Sobat'} (@${user?.username || 'user'})! Barter keahlian dan belajar bersama: https://skillswap.id/u/${user?.username || 'user'}`,
        title: 'Profil SkillSwap',
      });
    } catch (error) {
      // Quiet cancel
    }
  };

  const handleSwitchAccount = (userId) => {
    switchUser(userId);
    const target = REGISTERED_USERS.find((u) => u.id === userId);
    Alert.alert(
      'Beralih Akun 🔄',
      `Sekarang kamu masuk sebagai ${target ? target.name : 'Pengguna'}.`
    );
  };

  // Calculations for XP, Level, Photo & Daily Streak
  const userXp = Number(user?.xp ?? 0);
  const xpInCurrentLevel = userXp % 300;
  const currentLevel = user?.level || 1;
  const percentInLevel = Math.min(100, Math.round((xpInCurrentLevel / 300) * 100));
  const xpRemaining = 300 - xpInCurrentLevel;
  const hasProfilePhoto = Boolean(user?.has_profile_photo) || isCustomAvatarUrl(user?.avatar);
  const streakCount = Number(user?.streak_count ?? 0);
  const streakStatus = user?.streak_status || (streakCount > 0 ? 'at_risk' : 'lost');
  const isStreakLit = streakStatus === 'lit';

  const streakDaysStrip = useMemo(() => {
    const rawDays = Array.isArray(user?.activity_days) ? user.activity_days : [];
    const activeSet = new Set(rawDays.map((d) => String(d.activity_date || d).slice(0, 10)));
    const dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    const result = [];
    for (let offset = 6; offset >= 0; offset--) {
      const dt = new Date(Date.now() - offset * 86400000);
      const key = dt.toISOString().slice(0, 10);
      result.push({
        key,
        label: dayLabels[dt.getDay()],
        num: dt.getDate(),
        lit: activeSet.has(key) || (offset === 0 && isStreakLit),
        isToday: offset === 0,
      });
    }
    return result;
  }, [user?.activity_days, isStreakLit]);

  const teachSkillsList = useMemo(() => {
    const raw = user?.teachSkills || user?.teach_skills || [];
    return Array.isArray(raw) ? raw : [];
  }, [user?.teachSkills, user?.teach_skills]);

  const learnSkillsList = useMemo(() => {
    const raw = user?.learnSkills || user?.learn_skills || [];
    return Array.isArray(raw) ? raw : [];
  }, [user?.learnSkills, user?.learn_skills]);

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
      {/* =========================================================================
          HERO COVER BANNER & USER IDENTITY CARD
         ========================================================================= */}
      <View style={styles.heroCard}>
        {/* Decorative Cover Gradient Area */}
        <View style={styles.coverBanner}>
          <View style={styles.coverOverlay} />
          {/* Top Bar Actions on Cover */}
          <View style={styles.coverTopBar}>
            <View style={styles.brandTitleWrap}>
              <Ionicons name="person-circle-outline" size={18} color="#a78bfa" style={{ marginRight: 6 }} />
              <Text style={styles.coverTitle}>Profil Pengguna</Text>
            </View>
            <View style={styles.coverActionsRow}>
              <TouchableOpacity
                style={styles.coverIconBtn}
                activeOpacity={0.75}
                onPress={handleShareProfile}
              >
                <Ionicons name="share-social-outline" size={17} color="#ffffff" />
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.coverIconBtn}
                activeOpacity={0.75}
                onPress={() => setIsEditModalOpen(true)}
              >
                <Ionicons name="pencil-outline" size={17} color="#ffffff" />
              </TouchableOpacity>
            </View>
          </View>
        </View>

        {/* Profile Identity Body */}
        <View style={styles.heroBody}>
          {/* Overlapping Avatar with Camera Upload Trigger */}
          <TouchableOpacity
            style={styles.avatarContainer}
            activeOpacity={0.85}
            onPress={() => setIsEditModalOpen(true)}
          >
            <View style={[styles.avatarRing, !hasProfilePhoto && { borderColor: '#f5b942' }]}>
              <Image
                source={{
                  uri:
                    user?.avatar ||
                    'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200',
                }}
                style={styles.avatarImg}
              />
            </View>
            <View style={styles.cameraDot}>
              <Ionicons name="camera" size={14} color="#ffffff" />
            </View>
          </TouchableOpacity>

          {!hasProfilePhoto && (
            <TouchableOpacity
              style={styles.avatarWarningBanner}
              activeOpacity={0.85}
              onPress={() => setIsEditModalOpen(true)}
            >
              <Ionicons name="camera" size={18} color="#f5b942" style={{ marginRight: 8 }} />
              <View style={{ flex: 1 }}>
                <Text style={styles.avatarWarningTitle}>Foto Profil Wajib Ditambahkan!</Text>
                <Text style={styles.avatarWarningSub}>Ketuk di sini untuk mengunggah foto profil aslimu.</Text>
              </View>
              <Ionicons name="chevron-forward" size={16} color="#f5b942" />
            </TouchableOpacity>
          )}

          {/* Name & Handles */}
          <Text style={styles.userNameText}>{user?.name || 'Pengguna SkillSwap'}</Text>
          <Text style={styles.userHandleText}>
            @{user?.username || 'user'} • {user?.email || 'user@skillswap.id'}
          </Text>

          {/* Location & Status Row */}
          <View style={styles.locationRow}>
            <Ionicons name="location-sharp" size={13} color="#2fd8a0" style={{ marginRight: 4 }} />
            <Text style={styles.locationText}>{user?.location || 'Indonesia'}</Text>
            <Text style={styles.dotSeparator}>•</Text>
            <View style={styles.onlineBadge}>
              <View style={styles.onlineDot} />
              <Text style={styles.onlineText}>Aktif Sekarang</Text>
            </View>
          </View>

          {/* Gamification Status Badges Row */}
          <View style={styles.pillsRow}>
            <View style={styles.pillLevel}>
              <Ionicons name="star" size={11} color="#ffffff" style={{ marginRight: 4 }} />
              <Text style={styles.pillLevelText}>LVL {currentLevel}</Text>
            </View>
            <View style={styles.pillTier}>
              <Ionicons name="flash" size={11} color="#f5b942" style={{ marginRight: 3 }} />
              <Text style={styles.pillTierText}>TIER {user?.xp_tier ?? 0}</Text>
            </View>
            <View
              style={[
                styles.pillStreak,
                isStreakLit ? styles.pillStreakLit : streakStatus === 'at_risk' ? styles.pillStreakRisk : styles.pillStreakLost,
              ]}
            >
              <Ionicons
                name="flame"
                size={11}
                color={isStreakLit ? '#fb923c' : streakStatus === 'at_risk' ? '#f5b942' : '#94a3b8'}
                style={{ marginRight: 3 }}
              />
              <Text
                style={[
                  styles.pillStreakText,
                  { color: isStreakLit ? '#fdba74' : streakStatus === 'at_risk' ? '#fcd34d' : '#94a3b8' },
                ]}
              >
                {isStreakLit
                  ? `${streakCount} Hari • MENYALA`
                  : streakStatus === 'at_risk'
                  ? `${streakCount} Hari (Latihan Hari Ini)`
                  : '0 Hari (Padam H+1)'}
              </Text>
            </View>
            <View style={styles.pillRating}>
              <Ionicons name="ribbon" size={11} color="#2fd8a0" style={{ marginRight: 3 }} />
              <Text style={styles.pillRatingText}>{formatRating(user?.rating)} ★</Text>
            </View>
          </View>

          {/* Bio Quote Card */}
          <View style={styles.bioContainer}>
            <Ionicons
              name="chatbubble-ellipses-outline"
              size={14}
              color="#7c5cff"
              style={{ marginRight: 6, marginTop: 1 }}
            />
            <Text style={styles.bioText}>
              {user?.bio || 'Member aktif SkillSwap siap bertukar keahlian dan belajar ilmu baru bersama rekan komunitas!'}
            </Text>
          </View>

          {/* Primary Action Buttons */}
          <View style={styles.heroActionBtnsRow}>
            <TouchableOpacity
              style={styles.btnPrimaryEdit}
              activeOpacity={0.85}
              onPress={() => setIsEditModalOpen(true)}
            >
              <Ionicons name="pencil" size={15} color="#ffffff" style={{ marginRight: 6 }} />
              <Text style={styles.btnPrimaryEditText}>Edit Profil Lengkap</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.btnSecondaryShare}
              activeOpacity={0.8}
              onPress={handleShareProfile}
            >
              <Ionicons name="share-social-outline" size={16} color="#c4b5fd" />
            </TouchableOpacity>
          </View>
        </View>
      </View>

      {/* =========================================================================
          SECTION: GAMIFIKASI & METRIK STATISTIK
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="trending-up" size={18} color="#2fd8a0" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Gamifikasi &amp; Level XP</Text>
          </View>
          <View style={styles.badgeXpSummary}>
            <Text style={styles.badgeXpSummaryText}>{xpInCurrentLevel} / 300 XP</Text>
          </View>
        </View>

        {/* Progress Bar Track */}
        <View style={styles.progressTrack}>
          <View style={[styles.progressFill, { width: `${Math.max(8, percentInLevel)}%` }]} />
        </View>
        <View style={styles.progressStatsRow}>
          <Text style={styles.progressSubText}>{percentInLevel}% menuju Level {currentLevel + 1} (+50 XP bonus)</Text>
          <Text style={styles.progressSubText}>{xpRemaining} XP tersisa</Text>
        </View>

        {/* Daily Streak 7-Hari Menyala / Padam H+1 */}
        <View style={styles.streakStripBox}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 }}>
            <Text style={styles.streakStripTitle}>
              {isStreakLit ? '🔥 Streak Menyala Hari Ini!' : streakStatus === 'at_risk' ? '⏳ Segera Latihan / Swap Hari Ini' : '💨 Streak Padam (H+1)'}
            </Text>
            <Text style={styles.streakStripCount}>{streakCount} Hari</Text>
          </View>
          <View style={styles.streakDaysRow}>
            {streakDaysStrip.map((d) => (
              <View
                key={d.key}
                style={[
                  styles.streakDayCell,
                  d.lit && styles.streakDayCellLit,
                  d.isToday && styles.streakDayCellToday,
                ]}
              >
                <Text style={styles.streakDayLabel}>{d.label}</Text>
                <Text style={{ fontSize: 13, marginVertical: 2 }}>{d.lit ? '🔥' : '•'}</Text>
                <Text style={styles.streakDayNum}>{d.num}</Text>
              </View>
            ))}
          </View>
        </View>

        {/* 4-Box Micro Metrics Grid */}
        <View style={styles.metricsGrid}>
          {/* Card 1: Total XP */}
          <View style={styles.metricCard}>
            <View style={[styles.metricIconCircle, { backgroundColor: 'rgba(124, 92, 255, 0.15)' }]}>
              <Ionicons name="flash" size={16} color="#7c5cff" />
            </View>
            <Text style={styles.metricValue}>{userXp}</Text>
            <Text style={styles.metricLabel}>TOTAL XP</Text>
          </View>

          {/* Card 2: Streak Harian */}
          <View style={styles.metricCard}>
            <View style={[styles.metricIconCircle, { backgroundColor: 'rgba(239, 68, 68, 0.15)' }]}>
              <Ionicons name="flame" size={16} color="#ef4444" />
            </View>
            <Text style={[styles.metricValue, { color: '#ef4444' }]}>{user?.streak_count ?? 0}d</Text>
            <Text style={styles.metricLabel}>STREAK</Text>
          </View>

          {/* Card 3: Sesi Swap */}
          <View style={styles.metricCard}>
            <View style={[styles.metricIconCircle, { backgroundColor: 'rgba(56, 189, 248, 0.15)' }]}>
              <Ionicons name="sync" size={16} color="#38bdf8" />
            </View>
            <Text style={[styles.metricValue, { color: '#38bdf8' }]}>{user?.total_swaps ?? 0}</Text>
            <Text style={styles.metricLabel}>SESI SWAP</Text>
          </View>

          {/* Card 4: Rating Reputasi */}
          <View style={styles.metricCard}>
            <View style={[styles.metricIconCircle, { backgroundColor: 'rgba(245, 185, 66, 0.15)' }]}>
              <Ionicons name="star" size={16} color="#f5b942" />
            </View>
            <Text style={[styles.metricValue, { color: '#f5b942' }]}>★ {formatRating(user?.rating)}</Text>
            <Text style={styles.metricLabel}>RATING</Text>
          </View>
        </View>
      </View>

      {/* =========================================================================
          SECTION: KEAHLIAN YANG DIAJARKAN (TEACH SKILLS)
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="school-outline" size={18} color="#7c5cff" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Keahlian yang Diajarkan</Text>
            <View style={styles.countBadgePurple}>
              <Text style={styles.countBadgePurpleText}>
                {teachSkillsList.length}
              </Text>
            </View>
          </View>
          <TouchableOpacity
            style={styles.btnAddMiniPurple}
            activeOpacity={0.8}
            onPress={() => handleOpenAddSkill('teach')}
          >
            <Ionicons name="add" size={14} color="#ffffff" style={{ marginRight: 2 }} />
            <Text style={styles.btnAddMiniPurpleText}>Tambah</Text>
          </TouchableOpacity>
        </View>
        <Text style={styles.panelDesc}>
          Keahlian yang siap kamu bagikan dalam sesi barter ilmu dengan anggota komunitas:
        </Text>

        <View style={styles.chipsContainer}>
          {teachSkillsList.length > 0 ? (
            teachSkillsList.map((s, idx) => {
              const skillName = typeof s === 'string' ? s : s?.name;
              return (
                <View key={idx} style={styles.skillChipBox}>
                  <View style={styles.skillChipIconBox}>
                    <Ionicons name="checkmark" size={13} color="#2fd8a0" />
                  </View>
                  <Text style={styles.skillChipName}>{skillName}</Text>
                  <View style={styles.levelTagTeach}>
                    <Text style={styles.levelTagTeachText}>MAHIR</Text>
                  </View>
                  <TouchableOpacity
                    style={styles.btnChipDelete}
                    onPress={() => handleRemoveSkill(s, 'teach')}
                    activeOpacity={0.7}
                  >
                    <Ionicons name="close" size={14} color="#94a3b8" />
                  </TouchableOpacity>
                </View>
              );
            })
          ) : (
            <View style={styles.emptyStateBox}>
              <Ionicons name="add-circle-outline" size={26} color="#64748b" />
              <Text style={styles.emptyStateText}>
                Belum ada keahlian ajar. Ketuk "+ Tambah" untuk mendaftarkan skill kamu.
              </Text>
            </View>
          )}
        </View>
      </View>

      {/* =========================================================================
          SECTION: TARGET KEAHLIAN YANG DIPELAJARI (LEARN SKILLS)
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="locate-outline" size={18} color="#2fd8a0" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Target Ingin Dipelajari</Text>
            <View style={styles.countBadgeMint}>
              <Text style={styles.countBadgeMintText}>
                {learnSkillsList.length}
              </Text>
            </View>
          </View>
          <TouchableOpacity
            style={styles.btnAddMiniMint}
            activeOpacity={0.8}
            onPress={() => handleOpenAddSkill('learn')}
          >
            <Ionicons name="add" size={14} color="#0c0822" style={{ marginRight: 2 }} />
            <Text style={styles.btnAddMiniMintText}>Tambah</Text>
          </TouchableOpacity>
        </View>
        <Text style={styles.panelDesc}>
          Topik atau kompetensi yang ingin kamu kuasai lewat barter atau duel soal:
        </Text>

        <View style={styles.chipsContainer}>
          {learnSkillsList.length > 0 ? (
            learnSkillsList.map((s, idx) => {
              const skillName = typeof s === 'string' ? s : s?.name;
              return (
                <View key={idx} style={styles.skillChipBoxLearn}>
                  <View style={styles.skillChipIconBoxLearn}>
                    <Ionicons name="flame" size={13} color="#f5b942" />
                  </View>
                  <Text style={styles.skillChipName}>{skillName}</Text>
                  <View style={styles.levelTagLearn}>
                    <Text style={styles.levelTagLearnText}>TARGET</Text>
                  </View>
                  <TouchableOpacity
                    style={styles.btnChipDelete}
                    onPress={() => handleRemoveSkill(s, 'learn')}
                    activeOpacity={0.7}
                  >
                    <Ionicons name="close" size={14} color="#94a3b8" />
                  </TouchableOpacity>
                </View>
              );
            })
          ) : (
            <View style={styles.emptyStateBox}>
              <Ionicons name="compass-outline" size={26} color="#64748b" />
              <Text style={styles.emptyStateText}>
                Belum ada target belajar. Ketuk "+ Tambah" untuk menentukan target barumu.
              </Text>
            </View>
          )}
        </View>
      </View>

      {/* =========================================================================
          SECTION: KOLEKSI LENCANA KEHORMATAN (ACHIEVEMENTS)
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="trophy-outline" size={18} color="#f5b942" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Koleksi Lencana Kehormatan</Text>
          </View>
        </View>
        <Text style={styles.panelDesc}>
          Penghargaan reputasi atas keaktifan barter keahlian, streak, dan kemenangan duel:
        </Text>

        <View style={styles.badgesGrid}>
          {dynamicBadges.map((badge) => {
            const isUnlocked = badge.is_unlocked !== false;
            return (
              <View
                key={badge.id}
                style={[
                  styles.badgeCard,
                  !isUnlocked && styles.badgeCardLocked,
                ]}
              >
                <View
                  style={[
                    styles.badgeIconCircle,
                    { backgroundColor: isUnlocked ? 'rgba(245, 185, 66, 0.15)' : 'rgba(255, 255, 255, 0.05)' },
                    isUnlocked && { borderColor: 'rgba(245, 185, 66, 0.4)', borderWidth: 1 },
                  ]}
                >
                  <Ionicons
                    name={isUnlocked ? (badge.icon || 'trophy') : 'lock-closed'}
                    size={20}
                    color={isUnlocked ? badge.color || '#f5b942' : '#64748b'}
                  />
                </View>
                <Text style={[styles.badgeName, !isUnlocked && { color: '#64748b' }]} numberOfLines={1}>
                  {badge.name}
                </Text>
                <Text style={styles.badgeDesc} numberOfLines={2}>
                  {badge.desc}
                </Text>
                {isUnlocked ? (
                  <View style={styles.badgeUnlockedPill}>
                    <Ionicons name="checkmark-circle" size={11} color="#2fd8a0" style={{ marginRight: 3 }} />
                    <Text style={styles.badgeUnlockedText}>Terbuka</Text>
                  </View>
                ) : (
                  <View style={styles.badgeLockedPill}>
                    <Text style={styles.badgeLockedText}>Terkunci</Text>
                  </View>
                )}
              </View>
            );
          })}
        </View>
      </View>

      {/* =========================================================================
          SECTION: KEBIJAKAN & KUOTA PANGGILAN VIDEO
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="videocam-outline" size={18} color="#38bdf8" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Aturan &amp; Batas Video Call</Text>
          </View>
        </View>

        <View style={styles.policyRow}>
          <View style={styles.policyLeft}>
            <Ionicons name="infinite-outline" size={16} color="#2fd8a0" style={{ marginRight: 8 }} />
            <Text style={styles.policyLabel}>Batas Panggilan Harian</Text>
          </View>
          <View style={styles.policyValuePillMint}>
            <Text style={styles.policyValueMintText}>Tanpa Batas (Unlimited)</Text>
          </View>
        </View>

        <View style={styles.policyRow}>
          <View style={styles.policyLeft}>
            <Ionicons name="stopwatch-outline" size={16} color="#8f8bb0" style={{ marginRight: 8 }} />
            <Text style={styles.policyLabel}>Batas Durasi per Sesi</Text>
          </View>
          <View style={styles.policyValuePillYellow}>
            <Text style={styles.policyValueYellowText}>Maks 30 Menit / Sesi</Text>
          </View>
        </View>

        <View style={[styles.policyRow, { borderBottomWidth: 0 }]}>
          <View style={styles.policyLeft}>
            <Ionicons name="shield-checkmark-outline" size={16} color="#8f8bb0" style={{ marginRight: 8 }} />
            <Text style={styles.policyLabel}>Protokol Keamanan</Text>
          </View>
          <View style={styles.policyValuePillPurple}>
            <Text style={styles.policyValuePurpleText}>WebRTC P2P Enkripsi</Text>
          </View>
        </View>
      </View>

      {/* =========================================================================
          SECTION: PENGATURAN & AKUN
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="settings-outline" size={18} color="#ffffff" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Pengaturan &amp; Akun</Text>
          </View>
        </View>

        <View style={styles.settingsList}>
          {/* Landing Showcase shortcut */}
          <TouchableOpacity
            style={styles.settingItem}
            activeOpacity={0.75}
            onPress={() => onOpenAuth && onOpenAuth('landing')}
          >
            <View style={[styles.settingIconBox, { backgroundColor: 'rgba(124, 92, 255, 0.15)' }]}>
              <Ionicons name="sparkles" size={18} color="#a78bfa" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingItemTitle}>Halaman Informasi &amp; Showcase</Text>
              <Text style={styles.settingItemDesc}>Jelajahi panduan fitur &amp; statistik SkillSwap</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#64748b" />
          </TouchableOpacity>

          {/* Privacy & Security */}
          <TouchableOpacity
            style={styles.settingItem}
            activeOpacity={0.75}
            onPress={() =>
              Alert.alert(
                'Privasi & Keamanan',
                'Akun Anda dilindungi dengan standar otentikasi Sanctum dan sesi obrolan terenkripsi.'
              )
            }
          >
            <View style={[styles.settingIconBox, { backgroundColor: 'rgba(47, 216, 160, 0.15)' }]}>
              <Ionicons name="lock-closed" size={18} color="#2fd8a0" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingItemTitle}>Privasi &amp; Keamanan Akun</Text>
              <Text style={styles.settingItemDesc}>Pengaturan sandi dan data pribadi</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#64748b" />
          </TouchableOpacity>

          {/* Help Center */}
          <TouchableOpacity
            style={styles.settingItem}
            activeOpacity={0.75}
            onPress={() =>
              Alert.alert(
                'Pusat Bantuan',
                'Butuh bantuan atau kendala teknis? Hubungi tim dukungan di support@skillswap.id.'
              )
            }
          >
            <View style={[styles.settingIconBox, { backgroundColor: 'rgba(56, 189, 248, 0.15)' }]}>
              <Ionicons name="help-circle" size={18} color="#38bdf8" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingItemTitle}>Pusat Bantuan &amp; FAQ</Text>
              <Text style={styles.settingItemDesc}>Panduan penggunaan dan solusi kendala</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#64748b" />
          </TouchableOpacity>

          {/* Logout Action */}
          <TouchableOpacity
            style={styles.settingItemLogout}
            activeOpacity={0.75}
            onPress={() => {
              Alert.alert(
                'Konfirmasi Keluar',
                'Apakah Anda yakin ingin keluar dari sesi akun saat ini?',
                [
                  { text: 'Batal', style: 'cancel' },
                  {
                    text: 'Keluar',
                    style: 'destructive',
                    onPress: async () => {
                      try {
                        await apiService.logout();
                      } catch (e) {}
                      if (onOpenAuth) onOpenAuth('landing');
                    },
                  },
                ]
              );
            }}
          >
            <View style={styles.settingIconBoxLogout}>
              <Ionicons name="log-out-outline" size={18} color="#ef4444" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingLogoutTitle}>Keluar Akun (Logout)</Text>
              <Text style={styles.settingItemDesc}>Akhiri sesi login di perangkat ini</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#ef4444" />
          </TouchableOpacity>
        </View>
      </View>

      {/* =========================================================================
          DISCREET DEVELOPER / TEST SWITCHER (COLLAPSIBLE ACCORDION)
         ========================================================================= */}
      <View style={styles.devCard}>
        <TouchableOpacity
          style={styles.devCardHeader}
          activeOpacity={0.75}
          onPress={() => setShowDevSwitcher(!showDevSwitcher)}
        >
          <View style={styles.devHeaderLeft}>
            <Ionicons name="hardware-chip-outline" size={16} color="#8f8bb0" style={{ marginRight: 6 }} />
            <Text style={styles.devHeaderText}>Mode Uji Coba Simulasi Akun</Text>
          </View>
          <Ionicons
            name={showDevSwitcher ? 'chevron-up' : 'chevron-down'}
            size={16}
            color="#8f8bb0"
          />
        </TouchableOpacity>

        {showDevSwitcher && (
          <View style={styles.devBody}>
            <Text style={styles.devSubText}>
              Beralih profil seketika untuk mensimulasikan permintaan swap dan video call dua arah:
            </Text>
            <View style={styles.switchAccountsCol}>
              {(REGISTERED_USERS || []).map((u) => {
                const isCurrent = user.id === u.id;
                return (
                  <TouchableOpacity
                    key={u.id}
                    style={[styles.switchAccountBtn, isCurrent && styles.switchAccountBtnActive]}
                    onPress={() => handleSwitchAccount(u.id)}
                    activeOpacity={0.8}
                  >
                    <Image source={{ uri: u.avatar }} style={styles.switchAvatar} />
                    <View style={{ flex: 1, marginLeft: 10 }}>
                      <Text style={[styles.switchName, isCurrent && styles.switchNameActive]}>
                        {u.name} {isCurrent ? '(Aktif)' : ''}
                      </Text>
                      <Text style={styles.switchSkillText}>
                        {u.teachSkills ? u.teachSkills[0] : 'Keahlian'}
                      </Text>
                    </View>
                    {isCurrent ? (
                      <Ionicons name="checkmark-circle" size={18} color="#2fd8a0" />
                    ) : (
                      <Text style={styles.btnPilihText}>Pilih</Text>
                    )}
                  </TouchableOpacity>
                );
              })}
            </View>
          </View>
        )}
      </View>

      {/* Server Endpoint Footer */}
      <View style={styles.serverInfoWrap}>
        <Ionicons name="cloud-done-outline" size={12} color="#2fd8a0" style={{ marginRight: 5 }} />
        <Text style={styles.serverInfoText}>REST API Gateway: {API_BASE_URL}</Text>
      </View>

      {/* =========================================================================
          MODAL: EDIT PROFIL
         ========================================================================= */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isEditModalOpen}
        onRequestClose={() => setIsEditModalOpen(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                <Ionicons name="create-outline" size={18} color="#7c5cff" style={{ marginRight: 8 }} />
                <Text style={styles.modalTitle}>Edit Profil Pengguna</Text>
              </View>
              <TouchableOpacity
                onPress={() => setIsEditModalOpen(false)}
                style={styles.modalCloseBtn}
                activeOpacity={0.7}
              >
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={{ paddingBottom: 24 }}>
              <View style={styles.editPhotoCard}>
                <Image
                  source={{ uri: editAvatar || user?.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}
                  style={styles.editPhotoPreview}
                />
                <View style={{ flex: 1, marginLeft: 12 }}>
                  <Text style={styles.formLabel}>FOTO PROFIL (WAJIB) *</Text>
                  <TouchableOpacity style={styles.btnPickGallery} onPress={handlePickProfilePhoto} activeOpacity={0.85}>
                    <Ionicons name="images-outline" size={16} color="#ffffff" style={{ marginRight: 6 }} />
                    <Text style={styles.btnPickGalleryText}>
                      {pickedAvatarFile ? 'Ganti Foto Terpilih' : 'Pilih dari Galeri'}
                    </Text>
                  </TouchableOpacity>
                </View>
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>NAMA LENGKAP</Text>
                <TextInput
                  style={styles.formInput}
                  value={editName}
                  onChangeText={setEditName}
                  placeholder="Nama Lengkap Kamu"
                  placeholderTextColor="#64748b"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>LOKASI / KOTA</Text>
                <TextInput
                  style={styles.formInput}
                  value={editLocation}
                  onChangeText={setEditLocation}
                  placeholder="Contoh: Jakarta Selatan, Indonesia"
                  placeholderTextColor="#64748b"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>URL AVATAR (FOTO PROFIL)</Text>
                <TextInput
                  style={styles.formInput}
                  value={editAvatar}
                  onChangeText={setEditAvatar}
                  placeholder="https://images.unsplash.com/..."
                  placeholderTextColor="#64748b"
                  autoCapitalize="none"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>BIO &amp; DESKRIPSI SINGKAT</Text>
                <TextInput
                  style={[styles.formInput, { height: 90, textAlignVertical: 'top', paddingTop: 10 }]}
                  multiline
                  value={editBio}
                  onChangeText={setEditBio}
                  placeholder="Ceritakan keahlian yang kamu kuasai dan hal yang ingin dipelajari..."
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
                  <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                    <Ionicons name="checkmark" size={16} color="#ffffff" style={{ marginRight: 6 }} />
                    <Text style={styles.btnSaveModalText}>Simpan Perubahan Profil</Text>
                  </View>
                )}
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* =========================================================================
          MODAL: TAMBAH KEAHLIAN
         ========================================================================= */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isAddSkillModalOpen}
        onRequestClose={() => setIsAddSkillModalOpen(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalSheet}>
            <View style={styles.modalHeader}>
              <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                <Ionicons
                  name={addSkillType === 'teach' ? 'school' : 'locate'}
                  size={18}
                  color={addSkillType === 'teach' ? '#7c5cff' : '#2fd8a0'}
                  style={{ marginRight: 8 }}
                />
                <Text style={styles.modalTitle}>
                  {addSkillType === 'teach' ? 'Tambah Keahlian Ajar' : 'Tambah Target Belajar'}
                </Text>
              </View>
              <TouchableOpacity
                onPress={() => setIsAddSkillModalOpen(false)}
                style={styles.modalCloseBtn}
                activeOpacity={0.7}
              >
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={{ paddingBottom: 24 }}>
              <Text style={styles.formLabel}>CARI & PILIH BIDANG KEAHLIAN</Text>

              {/* Form Search Keahlian */}
              <View style={styles.skillSearchWrapper}>
                <Ionicons name="search" size={17} color="#94a3b8" style={{ marginRight: 8 }} />
                <TextInput
                  style={styles.skillSearchTextInput}
                  placeholder="Ketik nama keahlian (misal: Roti, Kopi, Gitar, Excel...)"
                  placeholderTextColor="#64748b"
                  value={skillSearchQuery}
                  onChangeText={setSkillSearchQuery}
                  autoCapitalize="none"
                  autoCorrect={false}
                />
                {skillSearchQuery.length > 0 && (
                  <TouchableOpacity onPress={() => setSkillSearchQuery('')} style={{ padding: 4 }}>
                    <Ionicons name="close-circle" size={18} color="#94a3b8" />
                  </TouchableOpacity>
                )}
              </View>

              {/* Filter Kategori (Dropdown Vertikal - Tanpa Geser Samping) */}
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
                    <Ionicons name="filter" size={15} color="#a78bfa" style={{ marginRight: 6 }} />
                    <Text style={styles.categoryDropdownLabel}>Kategori:</Text>
                    <Text style={styles.categoryDropdownValue} numberOfLines={1}>
                      {selectedCategoryFilter}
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
                      style={{ maxHeight: 180 }}
                      showsVerticalScrollIndicator={true}
                    >
                      {skillCategories.map((cat) => {
                        const isSelected = selectedCategoryFilter === cat;
                        return (
                          <TouchableOpacity
                            key={cat}
                            style={[
                              styles.categoryDropdownItem,
                              isSelected && styles.categoryDropdownItemActive,
                            ]}
                            onPress={() => {
                              setSelectedCategoryFilter(cat);
                              setIsCategoryPickerOpen(false);
                            }}
                            activeOpacity={0.7}
                          >
                            <Text
                              style={[
                                styles.categoryDropdownItemText,
                                isSelected && styles.categoryDropdownItemTextActive,
                              ]}
                            >
                              {cat}
                            </Text>
                            {isSelected && (
                              <Ionicons name="checkmark-circle" size={16} color="#7c5cff" />
                            )}
                          </TouchableOpacity>
                        );
                      })}
                    </ScrollView>
                  </View>
                )}
              </View>

              {/* Status & Counter */}
              <View style={styles.resultsCounterRow}>
                <Text style={styles.resultsCounterText}>
                  Tersedia <Text style={{ color: '#a78bfa', fontWeight: '800' }}>{filteredSkills.length}</Text> keahlian
                </Text>
                {addSkillId && (
                  <Text style={styles.selectedSkillBadgeText} numberOfLines={1}>
                    Terpilih: {allSkillsList.find((s) => s.id === addSkillId)?.name || '-'}
                  </Text>
                )}
              </View>

              {/* List Pilihan Skill */}
              <View style={styles.skillSelectBoxContainer}>
                <ScrollView
                  nestedScrollEnabled={true}
                  style={{ maxHeight: 280 }}
                  showsVerticalScrollIndicator={true}
                >
                  {filteredSkills.length === 0 ? (
                    <View style={styles.emptySkillsState}>
                      <Ionicons name="search-outline" size={24} color="#64748b" style={{ marginBottom: 4 }} />
                      <Text style={styles.emptySkillsText}>Tidak menemukan keahlian "{skillSearchQuery}"</Text>
                      <Text style={styles.emptySkillsSubText}>Coba kata kunci lain atau pilih tab "Semua"</Text>
                    </View>
                  ) : (
                    filteredSkills.map((sk) => {
                      const isSelected = addSkillId === sk.id;
                      return (
                        <TouchableOpacity
                          key={sk.id}
                          style={[
                            styles.skillSelectOption,
                            isSelected && styles.skillSelectOptionActive,
                          ]}
                          onPress={() => setAddSkillId(sk.id)}
                          activeOpacity={0.8}
                        >
                          <View style={{ flex: 1, marginRight: 8 }}>
                            <Text
                              style={[
                                styles.skillSelectText,
                                isSelected && styles.skillSelectTextActive,
                              ]}
                            >
                              {sk.name}
                            </Text>
                            {sk.category?.name && (
                              <Text style={styles.skillCategoryTagText}>
                                {sk.category.name}
                              </Text>
                            )}
                          </View>
                          {isSelected ? (
                            <Ionicons name="checkmark-circle" size={19} color="#7c5cff" />
                          ) : (
                            <Ionicons name="radio-button-off" size={17} color="rgba(255, 255, 255, 0.2)" />
                          )}
                        </TouchableOpacity>
                      );
                    })
                  )}
                </ScrollView>
              </View>

              <TouchableOpacity
                style={[styles.btnSaveModal, { marginTop: 18 }]}
                onPress={handleSaveAddSkill}
                activeOpacity={0.85}
              >
                <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                  <Ionicons name="add-circle" size={16} color="#ffffff" style={{ marginRight: 6 }} />
                  <Text style={styles.btnSaveModalText}>Tambahkan ke Profil</Text>
                </View>
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>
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
    paddingBottom: 110,
  },

  // =========================================================================
  // HERO COVER & IDENTITY CARD
  // =========================================================================
  heroCard: {
    backgroundColor: '#17123d',
    borderRadius: 24,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.22)',
    marginBottom: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.35,
    shadowRadius: 10,
    elevation: 6,
  },
  coverBanner: {
    height: 90,
    backgroundColor: '#1f154d',
    position: 'relative',
    justifyContent: 'flex-start',
  },
  coverOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: 'rgba(124, 92, 255, 0.12)',
  },
  coverTopBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingTop: 12,
  },
  brandTitleWrap: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  coverTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
    letterSpacing: 0.3,
  },
  coverActionsRow: {
    flexDirection: 'row',
    gap: 8,
  },
  coverIconBtn: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: 'rgba(12, 8, 34, 0.65)',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.12)',
  },

  heroBody: {
    paddingHorizontal: 20,
    paddingBottom: 20,
    alignItems: 'center',
  },
  avatarContainer: {
    marginTop: -44,
    marginBottom: 10,
    position: 'relative',
  },
  avatarRing: {
    width: 86,
    height: 86,
    borderRadius: 43,
    borderWidth: 3,
    borderColor: '#7c5cff',
    backgroundColor: '#100b2c',
    overflow: 'hidden',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.45,
    shadowRadius: 8,
    elevation: 8,
  },
  avatarImg: {
    width: '100%',
    height: '100%',
  },
  verifiedDot: {
    position: 'absolute',
    bottom: 2,
    right: 2,
    backgroundColor: '#17123d',
    borderRadius: 10,
  },

  userNameText: {
    color: '#ffffff',
    fontSize: 20,
    fontWeight: '800',
    textAlign: 'center',
  },
  userHandleText: {
    color: '#8f8bb0',
    fontSize: 12,
    marginTop: 2,
    textAlign: 'center',
  },
  locationRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginTop: 6,
    marginBottom: 12,
  },
  locationText: {
    color: '#2fd8a0',
    fontSize: 12,
    fontWeight: '600',
  },
  dotSeparator: {
    color: 'rgba(255, 255, 255, 0.3)',
    marginHorizontal: 8,
  },
  onlineBadge: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  onlineDot: {
    width: 7,
    height: 7,
    borderRadius: 3.5,
    backgroundColor: '#2fd8a0',
    marginRight: 5,
  },
  onlineText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '600',
  },

  pillsRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'center',
    gap: 6,
    marginBottom: 14,
  },
  pillLevel: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#7c5cff',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 999,
  },
  pillLevelText: {
    color: '#ffffff',
    fontSize: 10.5,
    fontWeight: '800',
  },
  pillTier: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.35)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
  },
  pillTierText: {
    color: '#f5b942',
    fontSize: 10.5,
    fontWeight: '800',
  },
  pillStreak: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(239, 68, 68, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.35)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
  },
  pillStreakText: {
    color: '#ef4444',
    fontSize: 10.5,
    fontWeight: '800',
  },
  pillRating: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
  },
  pillRatingText: {
    color: '#2fd8a0',
    fontSize: 10.5,
    fontWeight: '800',
  },

  bioContainer: {
    flexDirection: 'row',
    backgroundColor: 'rgba(12, 8, 34, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 14,
    padding: 12,
    marginBottom: 16,
    width: '100%',
  },
  bioText: {
    flex: 1,
    color: '#cbd5e1',
    fontSize: 12,
    lineHeight: 18,
  },

  heroActionBtnsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    width: '100%',
  },
  btnPrimaryEdit: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#7c5cff',
    paddingVertical: 10,
    borderRadius: 14,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.35,
    shadowRadius: 6,
    elevation: 3,
  },
  btnPrimaryEditText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },
  btnSecondaryShare: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: 'rgba(124, 92, 255, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    justifyContent: 'center',
    alignItems: 'center',
  },

  // =========================================================================
  // CARD PANELS (SHARED)
  // =========================================================================
  cardPanel: {
    backgroundColor: '#17123d',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.18)',
    marginBottom: 16,
  },
  panelHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 6,
  },
  panelHeaderTitleLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
  },
  panelTitle: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  panelDesc: {
    color: '#8f8bb0',
    fontSize: 11.5,
    lineHeight: 16,
    marginBottom: 12,
  },

  // GAMIFICATION METRICS
  badgeXpSummary: {
    backgroundColor: 'rgba(124, 92, 255, 0.18)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  badgeXpSummaryText: {
    color: '#a78bfa',
    fontSize: 11,
    fontWeight: '800',
  },
  progressTrack: {
    height: 8,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 4,
    overflow: 'hidden',
    marginTop: 6,
    marginBottom: 6,
  },
  progressFill: {
    height: '100%',
    backgroundColor: '#7c5cff',
    borderRadius: 4,
  },
  progressStatsRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginBottom: 14,
  },
  progressSubText: {
    color: '#8f8bb0',
    fontSize: 10.5,
    fontWeight: '600',
  },
  metricsGrid: {
    flexDirection: 'row',
    gap: 8,
    marginTop: 4,
  },
  metricCard: {
    flex: 1,
    backgroundColor: 'rgba(12, 8, 34, 0.55)',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    paddingVertical: 10,
    alignItems: 'center',
  },
  metricIconCircle: {
    width: 32,
    height: 32,
    borderRadius: 16,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 4,
  },
  metricValue: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  metricLabel: {
    color: '#8f8bb0',
    fontSize: 8.5,
    fontWeight: '800',
    letterSpacing: 0.5,
    marginTop: 2,
  },

  // SKILLS CHIPS
  countBadgePurple: {
    backgroundColor: 'rgba(124, 92, 255, 0.25)',
    paddingHorizontal: 6,
    paddingVertical: 1,
    borderRadius: 6,
    marginLeft: 6,
  },
  countBadgePurpleText: {
    color: '#a78bfa',
    fontSize: 10,
    fontWeight: '800',
  },
  btnAddMiniPurple: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#7c5cff',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  btnAddMiniPurpleText: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '700',
  },

  countBadgeMint: {
    backgroundColor: 'rgba(47, 216, 160, 0.2)',
    paddingHorizontal: 6,
    paddingVertical: 1,
    borderRadius: 6,
    marginLeft: 6,
  },
  countBadgeMintText: {
    color: '#2fd8a0',
    fontSize: 10,
    fontWeight: '800',
  },
  btnAddMiniMint: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#2fd8a0',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  btnAddMiniMintText: {
    color: '#0c0822',
    fontSize: 11,
    fontWeight: '800',
  },

  chipsContainer: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  skillChipBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.65)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    paddingLeft: 8,
    paddingRight: 6,
    paddingVertical: 6,
    borderRadius: 12,
  },
  skillChipIconBox: {
    width: 18,
    height: 18,
    borderRadius: 9,
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 6,
  },
  skillChipName: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '700',
    marginRight: 6,
  },
  levelTagTeach: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
    marginRight: 4,
  },
  levelTagTeachText: {
    color: '#c4b5fd',
    fontSize: 9,
    fontWeight: '800',
  },
  btnChipDelete: {
    padding: 3,
  },

  skillChipBoxLearn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.65)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.3)',
    paddingLeft: 8,
    paddingRight: 6,
    paddingVertical: 6,
    borderRadius: 12,
  },
  skillChipIconBoxLearn: {
    width: 18,
    height: 18,
    borderRadius: 9,
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 6,
  },
  levelTagLearn: {
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
    marginRight: 4,
  },
  levelTagLearnText: {
    color: '#2fd8a0',
    fontSize: 9,
    fontWeight: '800',
  },

  emptyStateBox: {
    width: '100%',
    alignItems: 'center',
    paddingVertical: 18,
    backgroundColor: 'rgba(12, 8, 34, 0.4)',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.05)',
  },
  emptyStateText: {
    color: '#8f8bb0',
    fontSize: 11.5,
    textAlign: 'center',
    marginTop: 6,
    paddingHorizontal: 20,
  },

  // BADGES SHELF
  badgesGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  badgeCard: {
    width: '48.5%',
    backgroundColor: 'rgba(12, 8, 34, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.22)',
    borderRadius: 14,
    padding: 12,
    alignItems: 'center',
  },
  badgeCardLocked: {
    opacity: 0.5,
    borderColor: 'rgba(255, 255, 255, 0.06)',
  },
  badgeIconCircle: {
    width: 44,
    height: 44,
    borderRadius: 22,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 8,
  },
  badgeName: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
    textAlign: 'center',
  },
  badgeDesc: {
    color: '#8f8bb0',
    fontSize: 10,
    textAlign: 'center',
    marginTop: 2,
    marginBottom: 6,
    lineHeight: 14,
  },
  badgeUnlockedPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
  },
  badgeUnlockedText: {
    color: '#2fd8a0',
    fontSize: 9,
    fontWeight: '800',
  },
  badgeLockedPill: {
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
  },
  badgeLockedText: {
    color: '#94a3b8',
    fontSize: 9,
    fontWeight: '700',
  },

  // POLICY & VIDEO CALL
  policyRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.05)',
  },
  policyLeft: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  policyLabel: {
    color: '#cbd5e1',
    fontSize: 12,
    fontWeight: '500',
  },
  policyValuePillMint: {
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  policyValueMintText: {
    color: '#2fd8a0',
    fontSize: 10.5,
    fontWeight: '700',
  },
  policyValuePillYellow: {
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  policyValueYellowText: {
    color: '#f5b942',
    fontSize: 10.5,
    fontWeight: '700',
  },
  policyValuePillPurple: {
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  policyValuePurpleText: {
    color: '#a78bfa',
    fontSize: 10.5,
    fontWeight: '700',
  },

  // SETTINGS & LOGOUT
  settingsList: {
    gap: 8,
    marginTop: 4,
  },
  settingItem: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.05)',
    borderRadius: 14,
    padding: 12,
  },
  settingItemLogout: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(239, 68, 68, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.25)',
    borderRadius: 14,
    padding: 12,
    marginTop: 4,
  },
  settingIconBox: {
    width: 38,
    height: 38,
    borderRadius: 12,
    justifyContent: 'center',
    alignItems: 'center',
  },
  settingIconBoxLogout: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(239, 68, 68, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  settingItemTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },
  settingLogoutTitle: {
    color: '#ef4444',
    fontSize: 13,
    fontWeight: '800',
  },
  settingItemDesc: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 2,
  },

  // DEVELOPER SWITCHER
  devCard: {
    backgroundColor: 'rgba(12, 8, 34, 0.5)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 16,
    marginBottom: 16,
    overflow: 'hidden',
  },
  devCardHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 14,
  },
  devHeaderLeft: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  devHeaderText: {
    color: '#8f8bb0',
    fontSize: 12,
    fontWeight: '700',
  },
  devBody: {
    paddingHorizontal: 14,
    paddingBottom: 14,
  },
  devSubText: {
    color: '#64748b',
    fontSize: 11,
    marginBottom: 10,
  },
  switchAccountsCol: {
    gap: 8,
  },
  switchAccountBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 12,
    padding: 10,
  },
  switchAccountBtnActive: {
    borderColor: '#7c5cff',
    backgroundColor: 'rgba(124, 92, 255, 0.12)',
  },
  switchAvatar: {
    width: 36,
    height: 36,
    borderRadius: 18,
    borderWidth: 1.5,
    borderColor: '#7c5cff',
  },
  switchName: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '700',
  },
  switchNameActive: {
    color: '#a78bfa',
    fontWeight: '800',
  },
  switchSkillText: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 1,
  },
  btnPilihText: {
    color: '#7c5cff',
    fontSize: 11.5,
    fontWeight: '800',
  },

  serverInfoWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 10,
  },
  serverInfoText: {
    color: '#64748b',
    fontSize: 10.5,
  },

  // =========================================================================
  // MODALS
  // =========================================================================
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.8)',
    justifyContent: 'flex-end',
  },
  modalSheet: {
    backgroundColor: '#17123d',
    borderTopLeftRadius: 26,
    borderTopRightRadius: 26,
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
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
    paddingBottom: 12,
  },
  modalTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  modalCloseBtn: {
    padding: 4,
  },
  formGroup: {
    marginBottom: 14,
  },
  formLabel: {
    color: '#8f8bb0',
    fontSize: 10.5,
    fontWeight: '800',
    letterSpacing: 0.5,
    marginBottom: 6,
  },
  formInput: {
    backgroundColor: 'rgba(12, 8, 34, 0.8)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: Platform.OS === 'ios' ? 12 : 10,
    color: '#ffffff',
    fontSize: 13,
  },
  btnSaveModal: {
    backgroundColor: '#7c5cff',
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 14,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.4,
    shadowRadius: 6,
    elevation: 4,
  },
  btnSaveModalText: {
    color: '#ffffff',
    fontSize: 13.5,
    fontWeight: '800',
  },

  skillSearchWrapper: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.9)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: Platform.OS === 'ios' ? 10 : 8,
    marginBottom: 8,
  },
  skillSearchTextInput: {
    flex: 1,
    color: '#ffffff',
    fontSize: 13,
    padding: 0,
  },
  categoryDropdownWrapper: {
    marginBottom: 10,
    marginTop: 2,
    zIndex: 20,
  },
  categoryDropdownBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#15103a',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  categoryDropdownBtnActive: {
    borderColor: '#7c5cff',
    backgroundColor: 'rgba(124, 92, 255, 0.18)',
  },
  categoryDropdownLabel: {
    fontSize: 11.5,
    color: '#8e8bb3',
    fontWeight: '700',
    marginRight: 6,
  },
  categoryDropdownValue: {
    fontSize: 12.5,
    color: '#ffffff',
    fontWeight: '800',
    flex: 1,
  },
  categoryDropdownMenu: {
    backgroundColor: '#171240',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    borderRadius: 12,
    marginTop: 6,
    overflow: 'hidden',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.35,
    shadowRadius: 8,
    elevation: 6,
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
    backgroundColor: 'rgba(124, 92, 255, 0.22)',
  },
  categoryDropdownItemText: {
    fontSize: 12,
    color: '#b3aed8',
    fontWeight: '600',
    flex: 1,
    marginRight: 8,
  },
  categoryDropdownItemTextActive: {
    color: '#ffffff',
    fontWeight: '800',
  },
  resultsCounterRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
    marginTop: 2,
  },
  resultsCounterText: {
    fontSize: 11,
    color: '#8f8bb0',
  },
  selectedSkillBadgeText: {
    fontSize: 11,
    color: '#2fd8a0',
    fontWeight: '700',
    maxWidth: '50%',
  },
  skillSelectBoxContainer: {
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 12,
    backgroundColor: 'rgba(10, 7, 28, 0.6)',
    padding: 6,
  },
  emptySkillsState: {
    paddingVertical: 24,
    alignItems: 'center',
    justifyContent: 'center',
    width: '100%',
  },
  emptySkillsText: {
    color: '#cbd5e1',
    fontSize: 12.5,
    fontWeight: '700',
    textAlign: 'center',
  },
  emptySkillsSubText: {
    color: '#64748b',
    fontSize: 11,
    marginTop: 2,
    textAlign: 'center',
  },
  skillCategoryTagText: {
    fontSize: 10,
    color: '#a78bfa',
    marginTop: 2,
    fontWeight: '600',
  },
  skillSelectOption: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: 'rgba(12, 8, 34, 0.7)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 9,
    marginBottom: 6,
  },
  skillSelectOptionActive: {
    borderColor: '#7c5cff',
    backgroundColor: 'rgba(124, 92, 255, 0.22)',
  },
  skillSelectText: {
    color: '#cbd5e1',
    fontSize: 12.5,
    fontWeight: '600',
  },
  skillSelectTextActive: {
    color: '#ffffff',
    fontWeight: '800',
  },

  levelRow: {
    flexDirection: 'row',
    gap: 8,
    marginTop: 4,
  },
  levelPill: {
    flex: 1,
    paddingVertical: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.7)',
  },
  levelPillActive: {
    borderColor: '#2fd8a0',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
  },
  levelPillText: {
    color: '#8f8bb0',
    fontSize: 11.5,
    fontWeight: '600',
  },
  levelPillTextActive: {
    color: '#2fd8a0',
    fontWeight: '800',
  },
  cameraDot: {
    position: 'absolute',
    bottom: 0,
    right: 0,
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: '#7c5cff',
    borderWidth: 2,
    borderColor: '#17123d',
    justifyContent: 'center',
    alignItems: 'center',
  },
  avatarWarningBanner: {
    width: '100%',
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 185, 66, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.45)',
    borderRadius: 12,
    padding: 10,
    marginTop: 10,
    marginBottom: 4,
  },
  avatarWarningTitle: { color: '#fcd34d', fontSize: 12.5, fontWeight: '800' },
  avatarWarningSub: { color: '#e2dcf7', fontSize: 11, marginTop: 1 },
  pillStreakLit: {
    backgroundColor: 'rgba(249, 115, 22, 0.25)',
    borderColor: 'rgba(249, 115, 22, 0.7)',
  },
  pillStreakRisk: {
    backgroundColor: 'rgba(245, 185, 66, 0.16)',
    borderColor: 'rgba(245, 185, 66, 0.45)',
  },
  pillStreakLost: {
    backgroundColor: 'rgba(148, 163, 184, 0.12)',
    borderColor: 'rgba(148, 163, 184, 0.3)',
  },
  streakStripBox: {
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    padding: 12,
    marginTop: 12,
    marginBottom: 4,
  },
  streakStripTitle: { color: '#ffffff', fontSize: 12, fontWeight: '800' },
  streakStripCount: { color: '#fdba74', fontSize: 12, fontWeight: '900' },
  streakDaysRow: { flexDirection: 'row', justifyContent: 'space-between', gap: 5 },
  streakDayCell: {
    flex: 1,
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 10,
    paddingVertical: 6,
    alignItems: 'center',
  },
  streakDayCellLit: {
    backgroundColor: 'rgba(249, 115, 22, 0.22)',
    borderColor: 'rgba(249, 115, 22, 0.65)',
  },
  streakDayCellToday: {
    borderColor: '#2fd8a0',
  },
  streakDayLabel: { color: '#94a3b8', fontSize: 9.5, fontWeight: '700' },
  streakDayNum: { color: '#cbd5e1', fontSize: 9.5, fontWeight: '700' },
  editPhotoCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 14,
    padding: 12,
    marginBottom: 14,
  },
  editPhotoPreview: {
    width: 60,
    height: 60,
    borderRadius: 30,
    borderWidth: 2,
    borderColor: '#7c5cff',
  },
  btnPickGallery: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#7c5cff',
    borderRadius: 10,
    paddingVertical: 9,
    paddingHorizontal: 12,
    marginTop: 4,
  },
  btnPickGalleryText: { color: '#ffffff', fontSize: 12, fontWeight: '800' },
});

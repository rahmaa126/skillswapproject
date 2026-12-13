import React, { useState, useEffect, useMemo, useCallback } from 'react';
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
  RefreshControl,
  KeyboardAvoidingView,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  currentUser,
  setCurrentUser,
  subscribeUserChange,
  switchUser,
  REGISTERED_USERS,
  apiService,
} from '../config/api';

const FALLBACK_BADGES = [
  { id: 1, name: 'Streak 7 Hari', icon: 'flame', desc: 'Aktif barter atau duel 7 hari beruntun', is_unlocked: false, color: '#f97316' },
  { id: 2, name: 'Top Mentor', icon: 'star', desc: 'Raih rating bintang 5 di 3 sesi beruntun', is_unlocked: false, color: '#f5b942' },
  { id: 3, name: 'Battle Champion', icon: 'trophy', desc: 'Menangkan 5 duel kuis 1v1', is_unlocked: false, color: '#7c5cff' },
  { id: 4, name: 'Streak 30 Hari', icon: 'ribbon', desc: 'Konsisten belajar 30 hari penuh', is_unlocked: false, color: '#2fd8a0' },
];

const formatSkillCategoryTag = (skillItem) => {
  if (!skillItem || typeof skillItem === 'string') return 'Umum';
  return skillItem?.category?.name || skillItem?.category || 'Umum';
};

const FAQ_ITEMS = [
  {
    q: 'Bagaimana cara memulai barter keahlian?',
    a: 'Buka tab Jelajah, pilih partner dengan keahlian yang cocok, lalu ajukan permintaan Swap atau mulai chat terlebih dahulu.',
  },
  {
    q: 'Mengapa foto profil wajib ditambahkan?',
    a: 'Foto asli meningkatkan kepercayaan komunitas sebelum sesi diskusi teks maupun video call 1-on-1.',
  },
  {
    q: 'Bagaimana aturan Streak harian?',
    a: 'Lakukan minimal 1 aktivitas belajar, barter, atau duel setiap hari (waktu WIB). Jika terlewat 1 hari penuh, streak kembali ke 0.',
  },
  {
    q: 'Berapa batas durasi Video Call?',
    a: 'Setiap sesi video call berdurasi maksimal 30 menit tanpa batas jumlah panggilan harian dan terhubung via WebRTC terenkripsi.',
  },
];

const formatRating = (rating) => {
  const num = Number(rating);
  return !isNaN(num) && isFinite(num) && num > 0 ? num.toFixed(1) : '5.0';
};

const formatMemberSince = (dateValue) => {
  if (!dateValue) return 'Anggota Aktif';
  const d = new Date(dateValue);
  if (isNaN(d.getTime())) return 'Anggota Aktif';
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  return `Bergabung ${months[d.getMonth()]} ${d.getFullYear()}`;
};

const getWibDateParts = (offsetDays = 0) => {
  const wibMs = Date.now() + 7 * 3600 * 1000 - offsetDays * 86400000;
  const dt = new Date(wibMs);
  const dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  return {
    key: dt.toISOString().slice(0, 10),
    label: dayLabels[dt.getUTCDay()],
    num: dt.getUTCDate(),
  };
};

const resolveBadgeIcon = (rawIcon, criteriaKey) => {
  const src = `${rawIcon || ''} ${criteriaKey || ''}`.toLowerCase();
  if (src.includes('trophy') || src.includes('battle')) return 'trophy';
  if (src.includes('star') || src.includes('mentor')) return 'star';
  if (src.includes('fire') || src.includes('flame') || src.includes('streak')) return 'flame';
  if (src.includes('video') || src.includes('call')) return 'videocam';
  if (src.includes('shield')) return 'shield-checkmark';
  return 'ribbon';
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

const normalizeUserObject = (raw) => {
  if (!raw) return raw;
  const rawTeach = raw.teachSkills || raw.teach_skills || [];
  const rawLearn = raw.learnSkills || raw.learn_skills || [];
  return {
    ...raw,
    teachSkills: Array.isArray(rawTeach) ? rawTeach : [],
    learnSkills: Array.isArray(rawLearn) ? rawLearn : [],
    teach_skills: Array.isArray(rawTeach) ? rawTeach : [],
    learn_skills: Array.isArray(rawLearn) ? rawLearn : [],
  };
};

export default function ProfileScreen({ onOpenAuth }) {
  const insets = useSafeAreaInsets();
  const [user, setUser] = useState(() => normalizeUserObject(currentUser));
  const [refreshing, setRefreshing] = useState(false);

  // Edit Profile Modal State
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);
  const [editName, setEditName] = useState(currentUser?.name || '');
  const [editLocation, setEditLocation] = useState(currentUser?.location || '');
  const [editPhone, setEditPhone] = useState(currentUser?.phone || '');
  const [editBio, setEditBio] = useState(currentUser?.bio || '');
  const [editAvatarUrl, setEditAvatarUrl] = useState(
    isCustomAvatarUrl(currentUser?.avatar) ? currentUser.avatar : ''
  );
  const [showUrlInput, setShowUrlInput] = useState(false);
  const [pickedAvatarFile, setPickedAvatarFile] = useState(null);
  const [avatarLoadError, setAvatarLoadError] = useState(false);
  const [isSaving, setIsSaving] = useState(false);

  // Add Skill Modal State
  const [isAddSkillModalOpen, setIsAddSkillModalOpen] = useState(false);
  const [addSkillType, setAddSkillType] = useState('teach');
  const [addSkillLevel, setAddSkillLevel] = useState('intermediate');
  const [addSkillId, setAddSkillId] = useState(null);
  const [skillSearchQuery, setSkillSearchQuery] = useState('');
  const [selectedCategoryFilter, setSelectedCategoryFilter] = useState('Semua');
  const [isCategoryPickerOpen, setIsCategoryPickerOpen] = useState(false);

  // Data & Modals
  const [allSkillsList, setAllSkillsList] = useState([]);
  const [dynamicBadges, setDynamicBadges] = useState(FALLBACK_BADGES);
  // Info & Password Modal State
  const [infoModalMode, setInfoModalMode] = useState(null); // null | 'security' | 'faq' | 'call_policy' | 'dev_switch' | 'password'
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPasswords, setShowPasswords] = useState(false);
  const [isChangingPassword, setIsChangingPassword] = useState(false);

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
        selectedCategoryFilter === 'Semua' || catName === selectedCategoryFilter;
      if (!matchesCategory) return false;
      if (!skillSearchQuery.trim()) return true;
      const q = skillSearchQuery.toLowerCase().trim();
      return (
        sk.name?.toLowerCase().includes(q) ||
        catName.toLowerCase().includes(q) ||
        sk.description?.toLowerCase().includes(q)
      );
    });
  }, [allSkillsList, selectedCategoryFilter, skillSearchQuery]);

  const syncFormFieldsFromUser = useCallback((u) => {
    setEditName(u?.name || '');
    setEditLocation(u?.location || '');
    setEditPhone(u?.phone || '');
    setEditBio(u?.bio || '');
    setEditAvatarUrl(isCustomAvatarUrl(u?.avatar) ? String(u.avatar) : '');
    setAvatarLoadError(false);
  }, []);

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      if (newUser) {
        const formatted = normalizeUserObject(newUser);
        setUser(formatted);
        syncFormFieldsFromUser(formatted);
      }
    });
    return unsub;
  }, [syncFormFieldsFromUser]);

  const loadProfileData = useCallback(async () => {
    try {
      const [dashRes, badgesRes, skillsRes] = await Promise.all([
        apiService.getDashboard(),
        apiService.getUserBadges(),
        apiService.getSkills(),
      ]);
      if (dashRes && dashRes.user) {
        const formatted = normalizeUserObject(dashRes.user);
        setCurrentUser(formatted);
        setUser(formatted);
        syncFormFieldsFromUser(formatted);
      }
      if (badgesRes && Array.isArray(badgesRes) && badgesRes.length > 0) {
        const mapped = badgesRes.map((b) => {
          const isUnlocked = b.is_unlocked !== undefined ? Boolean(b.is_unlocked) : true;
          return {
            id: b.id,
            name: b.name,
            desc: b.description || b.desc || 'Lencana pencapaian SkillSwap',
            icon: resolveBadgeIcon(b.icon, b.criteria_key),
            is_unlocked: isUnlocked,
            color: isUnlocked ? '#f5b942' : '#64748b',
          };
        });
        setDynamicBadges(mapped);
      }
      if (skillsRes && Array.isArray(skillsRes) && skillsRes.length > 0) {
        setAllSkillsList(skillsRes);
        setAddSkillId((prev) => prev || skillsRes[0].id);
      }
    } catch (e) {
      // Retain cached data silently
    }
  }, [syncFormFieldsFromUser]);

  useEffect(() => {
    loadProfileData();
  }, [loadProfileData]);

  const handleRefresh = async () => {
    setRefreshing(true);
    await loadProfileData();
    setRefreshing(false);
  };

  const openEditModal = () => {
    syncFormFieldsFromUser(user);
    setPickedAvatarFile(null);
    setShowUrlInput(false);
    setIsEditModalOpen(true);
  };

  const processPickedAsset = (asset) => {
    if (!asset?.uri) return;
    if (asset.fileSize && asset.fileSize > 10 * 1024 * 1024) {
      Alert.alert('Foto Terlalu Besar', 'Ukuran foto profil maksimal 10 MB.');
      return;
    }
    const ext = (asset.uri.split('.').pop() || 'jpg').split('?')[0].toLowerCase();
    const safeExt = ['jpg', 'jpeg', 'png'].includes(ext) ? ext : 'jpg';
    const cleanUri = asset.uri.startsWith('/') ? `file://${asset.uri}` : asset.uri;
    setPickedAvatarFile({
      uri: cleanUri,
      name: asset.fileName || `avatar_${Date.now()}.${safeExt}`,
      type: asset.mimeType || (safeExt === 'png' ? 'image/png' : 'image/jpeg'),
    });
  };

  const handlePickFromGallery = async () => {
    try {
      const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (!perm.granted) {
        Alert.alert('Izin Galeri Dibutuhkan', 'Aktifkan izin galeri foto agar dapat mengganti foto profil.');
        return;
      }
      const result = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        allowsEditing: true,
        aspect: [1, 1],
        quality: 0.85,
      });
      if (!result.canceled && result.assets?.[0]) {
        processPickedAsset(result.assets[0]);
      }
    } catch (err) {
      Alert.alert('Gagal', 'Tidak dapat membuka galeri foto.');
    }
  };

  const handleCaptureFromCamera = async () => {
    try {
      const perm = await ImagePicker.requestCameraPermissionsAsync();
      if (!perm.granted) {
        Alert.alert('Izin Kamera Dibutuhkan', 'Aktifkan izin kamera untuk mengambil foto profil langsung.');
        return;
      }
      const result = await ImagePicker.launchCameraAsync({
        allowsEditing: true,
        aspect: [1, 1],
        quality: 0.85,
      });
      if (!result.canceled && result.assets?.[0]) {
        processPickedAsset(result.assets[0]);
      }
    } catch (err) {
      Alert.alert('Gagal', 'Tidak dapat membuka kamera.');
    }
  };

  const handleSaveProfile = async () => {
    if (!editName.trim()) {
      Alert.alert('Validasi', 'Nama lengkap wajib diisi.');
      return;
    }

    const trimmedUrl = editAvatarUrl.trim();
    const hasPhoto = Boolean(pickedAvatarFile) || Boolean(user?.has_profile_photo) || isCustomAvatarUrl(trimmedUrl);
    if (!hasPhoto) {
      Alert.alert(
        'Foto Profil Wajib',
        'Unggah foto dari galeri/kamera atau isi URL foto profil yang valid terlebih dahulu.'
      );
      return;
    }

    setIsSaving(true);
    try {
      const payload = {
        name: editName.trim(),
        location: editLocation.trim(),
        phone: editPhone.trim(),
        bio: editBio.trim(),
        avatar: !pickedAvatarFile && trimmedUrl ? trimmedUrl : undefined,
        avatarFile: pickedAvatarFile || undefined,
      };
      const res = await apiService.updateProfile(payload);
      if (res && res.ok) {
        setPickedAvatarFile(null);
        setAvatarLoadError(false);
        setIsEditModalOpen(false);
        Alert.alert('Profil Diperbarui', 'Perubahan profil dan foto kamu berhasil disimpan.');
      } else {
        Alert.alert('Gagal Menyimpan', res?.message || 'Format foto harus PNG, JPEG, atau JPG (maks. 10 MB).');
      }
    } catch (e) {
      Alert.alert('Koneksi Terganggu', 'Tidak dapat terhubung ke server saat menyimpan profil.');
    } finally {
      setIsSaving(false);
    }
  };

  const handleOpenAddSkill = (type) => {
    setAddSkillType(type);
    setAddSkillLevel(type === 'teach' ? 'intermediate' : 'beginner');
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
      Alert.alert('Pilih Keahlian', 'Silakan pilih salah satu keahlian terlebih dahulu.');
      return;
    }
    const chosenSkill = allSkillsList.find((s) => s.id === addSkillId);
    const skillName = chosenSkill ? chosenSkill.name : 'Keahlian Baru';
    const levelToSave = addSkillType === 'teach' ? addSkillLevel : 'beginner';

    try {
      await apiService.addUserSkill(addSkillId, addSkillType, levelToSave);
    } catch (e) {}

    const skillEntry = {
      ...(chosenSkill || { id: addSkillId, name: skillName }),
      pivot: { level: levelToSave, type: addSkillType },
    };

    if (addSkillType === 'teach') {
      const existing = user?.teachSkills || [];
      const filtered = existing.filter((s) => (typeof s === 'string' ? s : s?.name) !== skillName);
      const updated = [...filtered, skillEntry];
      const updatedUser = normalizeUserObject({ ...user, teachSkills: updated, teach_skills: updated });
      setUser(updatedUser);
      setCurrentUser(updatedUser);
    } else {
      const existing = user?.learnSkills || [];
      const filtered = existing.filter((s) => (typeof s === 'string' ? s : s?.name) !== skillName);
      const updated = [...filtered, skillEntry];
      const updatedUser = normalizeUserObject({ ...user, learnSkills: updated, learn_skills: updated });
      setUser(updatedUser);
      setCurrentUser(updatedUser);
    }

    setIsAddSkillModalOpen(false);
    Alert.alert('Keahlian Ditambahkan', `"${skillName}" berhasil disimpan ke profilmu.`);
  };

  const handleRemoveSkill = (skillItem, type) => {
    const skillName = typeof skillItem === 'string' ? skillItem : skillItem?.name;
    const targetSkill = allSkillsList.find((s) => s.name === skillName);
    const skillId = targetSkill ? targetSkill.id : typeof skillItem === 'object' ? skillItem.id : null;
    if (!skillId) return;

    Alert.alert(
      'Hapus Keahlian',
      `Hapus "${skillName}" dari daftar ${type === 'teach' ? 'keahlian ajar' : 'target belajar'}?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Hapus',
          style: 'destructive',
          onPress: async () => {
            try {
              await apiService.removeUserSkill(skillId, type);
            } catch (e) {}

            const key = type === 'teach' ? 'teachSkills' : 'learnSkills';
            const updated = (user?.[key] || []).filter(
              (s) => (typeof s === 'string' ? s : s?.name) !== skillName
            );
            const updatedUser = normalizeUserObject({
              ...user,
              [key]: updated,
              [type === 'teach' ? 'teach_skills' : 'learn_skills']: updated,
            });
            setUser(updatedUser);
            setCurrentUser(updatedUser);
          },
        },
      ]
    );
  };

  const handleShareProfile = async () => {
    const teachNames = teachSkillsList
      .slice(0, 3)
      .map((s) => (typeof s === 'string' ? s : s?.name))
      .filter(Boolean)
      .join(', ');
    const shareMsg = `Profil SkillSwap: ${user?.name || 'Pengguna'} (@${user?.username || 'member'})\nLevel ${currentLevel} • Rating ★ ${formatRating(user?.rating)}${teachNames ? `\nKeahlian: ${teachNames}` : ''}`;
    try {
      await Share.share({
        message: shareMsg,
        title: `Profil ${user?.name || 'SkillSwap'}`,
      });
    } catch (e) {}
  };

  const handleChangePassword = async () => {
    if (!currentPassword || !newPassword || !confirmPassword) {
      Alert.alert('Validasi', 'Semua kolom password wajib diisi.');
      return;
    }
    if (newPassword.length < 6) {
      Alert.alert('Validasi', 'Password baru minimal 6 karakter.');
      return;
    }
    if (newPassword !== confirmPassword) {
      Alert.alert('Validasi', 'Konfirmasi password baru tidak cocok.');
      return;
    }

    setIsChangingPassword(true);
    try {
      const res = await apiService.changePassword(currentPassword, newPassword, confirmPassword);
      if (res && res.ok) {
        setCurrentPassword('');
        setNewPassword('');
        setConfirmPassword('');
        setInfoModalMode(null);
        Alert.alert('Berhasil 🎉', res?.data?.message || 'Password akun berhasil diperbarui.');
      } else {
        Alert.alert('Gagal', res?.data?.message || res?.message || 'Password saat ini tidak sesuai.');
      }
    } catch (e) {
      Alert.alert('Error', 'Tidak dapat terhubung ke server.');
    } finally {
      setIsChangingPassword(false);
    }
  };

  const handleSwitchAccount = (userId) => {
    switchUser(userId);
    const target = REGISTERED_USERS.find((u) => u.id === userId);
    setInfoModalMode(null);
    Alert.alert('Akun Dialihkan', `Sekarang masuk sebagai ${target ? target.name : 'Pengguna'}.`);
  };

  // Computed metrics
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
    const result = [];
    for (let offset = 6; offset >= 0; offset--) {
      const part = getWibDateParts(offset);
      result.push({
        ...part,
        lit: activeSet.has(part.key) || (offset === 0 && isStreakLit),
        isToday: offset === 0,
      });
    }
    return result;
  }, [user?.activity_days, isStreakLit]);

  const teachSkillsList = useMemo(() => user?.teachSkills || [], [user?.teachSkills]);
  const learnSkillsList = useMemo(() => user?.learnSkills || [], [user?.learnSkills]);
  const unlockedBadgesCount = useMemo(
    () => dynamicBadges.filter((b) => b.is_unlocked !== false).length,
    [dynamicBadges]
  );

  const previewImageUri = pickedAvatarFile?.uri || editAvatarUrl.trim() || user?.avatar;

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={[styles.content, { paddingBottom: Math.max(insets.bottom + 84, 96) }]}
      showsVerticalScrollIndicator={false}
      refreshControl={
        <RefreshControl
          refreshing={refreshing}
          onRefresh={handleRefresh}
          tintColor="#a78bfa"
          colors={['#7c5cff', '#2fd8a0']}
        />
      }
    >
      {/* =========================================================================
          HERO COVER & IDENTITY CARD
         ========================================================================= */}
      <View style={styles.heroCard}>
        <View style={styles.coverBanner}>
          <View style={styles.coverGlowPrimary} />
          <View style={styles.coverGlowAccent} />
          <View style={styles.coverTopBar}>
            <View style={styles.verifiedStatusPill}>
              <Ionicons
                name={hasProfilePhoto ? 'shield-checkmark' : 'alert-circle'}
                size={13}
                color={hasProfilePhoto ? '#2fd8a0' : '#f5b942'}
                style={{ marginRight: 5 }}
              />
              <Text style={[styles.verifiedStatusText, !hasProfilePhoto && { color: '#fcd34d' }]}>
                {hasProfilePhoto ? 'Profil Terverifikasi' : 'Foto Belum Lengkap'}
              </Text>
            </View>

            <View style={styles.coverActionsRow}>
              <TouchableOpacity
                style={styles.coverIconBtn}
                activeOpacity={0.75}
                onPress={() => {
                  setCurrentPassword('');
                  setNewPassword('');
                  setConfirmPassword('');
                  setInfoModalMode('password');
                }}
              >
                <Ionicons name="key-outline" size={16} color="#e2dcf7" />
              </TouchableOpacity>
            </View>
          </View>
        </View>

        <View style={styles.heroBody}>
          <TouchableOpacity style={styles.avatarContainer} activeOpacity={0.85} onPress={openEditModal}>
            <View style={[styles.avatarRing, !hasProfilePhoto && { borderColor: '#f5b942' }]}>
              {user?.avatar && !avatarLoadError ? (
                <Image
                  source={{ uri: user.avatar }}
                  style={styles.avatarImg}
                  onError={() => setAvatarLoadError(true)}
                />
              ) : (
                <View style={styles.avatarFallbackBox}>
                  <Text style={styles.avatarFallbackText}>{getInitials(user?.name)}</Text>
                </View>
              )}
            </View>
            <View style={styles.cameraDot}>
              <Ionicons name="camera" size={14} color="#ffffff" />
            </View>
          </TouchableOpacity>

          <Text style={styles.userNameText}>{user?.name || 'Pengguna SkillSwap'}</Text>
          <Text style={styles.userHandleText}>
            @{user?.username || 'member'} • {user?.email || '-'}
          </Text>

          <View style={styles.metaChipsRow}>
            <View style={styles.metaChip}>
              <Ionicons name="location-outline" size={12} color="#2fd8a0" style={{ marginRight: 4 }} />
              <Text style={styles.metaChipText} numberOfLines={1}>
                {user?.location ? user.location.replace(/\b\w/g, (c) => c.toUpperCase()) : 'Indonesia'}
              </Text>
            </View>
            <View style={styles.metaChip}>
              <Ionicons name="calendar-outline" size={12} color="#a78bfa" style={{ marginRight: 4 }} />
              <Text style={styles.metaChipText}>{formatMemberSince(user?.created_at)}</Text>
            </View>
            {Boolean(user?.phone) && (
              <View style={styles.metaChip}>
                <Ionicons name="call-outline" size={12} color="#38bdf8" style={{ marginRight: 4 }} />
                <Text style={styles.metaChipText}>{user.phone}</Text>
              </View>
            )}
          </View>

          {!hasProfilePhoto && (
            <TouchableOpacity style={styles.avatarWarningBanner} activeOpacity={0.85} onPress={openEditModal}>
              <View style={styles.avatarWarningIconBox}>
                <Ionicons name="camera" size={17} color="#f5b942" />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.avatarWarningTitle}>Lengkapi Foto Profil Aslimu</Text>
                <Text style={styles.avatarWarningSub}>Ketuk untuk memilih foto dari galeri atau kamera.</Text>
              </View>
              <Ionicons name="chevron-forward" size={16} color="#f5b942" />
            </TouchableOpacity>
          )}

          {/* Clean 3-Column KPI Strip */}
          <View style={styles.kpiStrip}>
            <View style={styles.kpiCol}>
              <Text style={styles.kpiValue}>{userXp}</Text>
              <Text style={styles.kpiLabel}>TOTAL XP</Text>
            </View>
            <View style={styles.kpiDivider} />
            <View style={styles.kpiCol}>
              <Text style={[styles.kpiValue, { color: '#38bdf8' }]}>{user?.total_swaps ?? 0}</Text>
              <Text style={styles.kpiLabel}>SESI SWAP</Text>
            </View>
            <View style={styles.kpiDivider} />
            <View style={styles.kpiCol}>
              <Text style={[styles.kpiValue, { color: '#f5b942' }]}>★ {formatRating(user?.rating)}</Text>
              <Text style={styles.kpiLabel}>RATING</Text>
            </View>
          </View>

          <View style={styles.bioContainer}>
            <Ionicons
              name="document-text-outline"
              size={14}
              color="#7c5cff"
              style={{ marginRight: 8, marginTop: 2 }}
            />
            <Text style={[styles.bioText, !user?.bio && { color: '#64748b', fontStyle: 'italic' }]}>
              {user?.bio?.trim()
                ? user.bio
                : 'Belum ada bio singkat. Tambahkan deskripsi agar calon partner mengenal minat belajarmu.'}
            </Text>
          </View>

          <View style={styles.heroActionBtnsRow}>
            <TouchableOpacity style={styles.btnPrimaryEdit} activeOpacity={0.85} onPress={openEditModal}>
              <Ionicons name="create-outline" size={16} color="#ffffff" style={{ marginRight: 6 }} />
              <Text style={styles.btnPrimaryEditText}>Edit Profil &amp; Foto</Text>
            </TouchableOpacity>

            <TouchableOpacity style={styles.btnSecondaryShare} activeOpacity={0.8} onPress={handleShareProfile}>
              <Ionicons name="share-social-outline" size={17} color="#c4b5fd" />
            </TouchableOpacity>
          </View>
        </View>
      </View>

      {/* =========================================================================
          LEVEL PROGRESS & 7-DAY STREAK
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="stats-chart" size={17} color="#2fd8a0" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Progres &amp; Aktivitas Harian</Text>
          </View>
          <View style={styles.levelBadgePill}>
            <Text style={styles.levelBadgePillText}>
              LVL {currentLevel} • TIER {user?.xp_tier ?? 0}
            </Text>
          </View>
        </View>

        <View style={styles.xpRowHeader}>
          <Text style={styles.xpRowLabel}>{percentInLevel}% menuju Level {currentLevel + 1}</Text>
          <Text style={styles.xpRowValue}>{xpInCurrentLevel} / 300 XP</Text>
        </View>
        <View style={styles.progressTrack}>
          <View style={[styles.progressFill, { width: `${Math.max(6, percentInLevel)}%` }]} />
        </View>
        <Text style={styles.progressHintText}>
          Butuh {xpRemaining} XP lagi untuk naik level (+50 XP bonus otomatis)
        </Text>

        <View style={styles.streakStripBox}>
          <View style={styles.streakHeaderRow}>
            <View style={{ flexDirection: 'row', alignItems: 'center' }}>
              <Ionicons
                name="flame"
                size={15}
                color={isStreakLit ? '#fb923c' : streakStatus === 'at_risk' ? '#f5b942' : '#94a3b8'}
                style={{ marginRight: 6 }}
              />
              <Text style={styles.streakStripTitle}>
                {isStreakLit
                  ? 'Streak Menyala Hari Ini'
                  : streakStatus === 'at_risk'
                  ? 'Aktifkan Swap/Duel Hari Ini'
                  : 'Belum Ada Streak Aktif'}
              </Text>
            </View>
            <Text style={[styles.streakStripCount, !isStreakLit && { color: '#94a3b8' }]}>
              {streakCount} Hari
            </Text>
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
                <Ionicons
                  name={d.lit ? 'flame' : 'ellipse-outline'}
                  size={14}
                  color={d.lit ? '#fb923c' : '#475569'}
                  style={{ marginVertical: 4 }}
                />
                <Text style={[styles.streakDayNum, d.isToday && { color: '#2fd8a0' }]}>{d.num}</Text>
              </View>
            ))}
          </View>
        </View>
      </View>

      {/* =========================================================================
          KEAHLIAN YANG DIAJARKAN
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="school-outline" size={18} color="#7c5cff" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Keahlian Dikuasai</Text>
            <View style={styles.countBadgePurple}>
              <Text style={styles.countBadgePurpleText}>{teachSkillsList.length}</Text>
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
          Keahlian yang dapat kamu ajarkan dalam sesi pertukaran ilmu:
        </Text>

        <View style={styles.chipsContainer}>
          {teachSkillsList.length > 0 ? (
            teachSkillsList.map((s, idx) => {
              const skillName = typeof s === 'string' ? s : s?.name;
              const catLabel = formatSkillCategoryTag(s);
              return (
                <View key={`${skillName}-${idx}`} style={styles.skillChipBox}>
                  <View style={styles.skillChipIconBox}>
                    <Ionicons name="checkmark" size={12} color="#2fd8a0" />
                  </View>
                  <Text style={styles.skillChipName}>{skillName}</Text>
                  <View style={styles.levelTagTeach}>
                    <Text style={styles.levelTagTeachText} numberOfLines={1}>{catLabel}</Text>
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
            <TouchableOpacity style={styles.emptyStateBox} activeOpacity={0.8} onPress={() => handleOpenAddSkill('teach')}>
              <Ionicons name="add-circle-outline" size={24} color="#a78bfa" />
              <Text style={styles.emptyStateText}>
                Belum ada keahlian ajar. Ketuk di sini untuk menambahkan skill.
              </Text>
            </TouchableOpacity>
          )}
        </View>
      </View>

      {/* =========================================================================
          TARGET INGIN DIPELAJARI
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="compass-outline" size={18} color="#2fd8a0" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Target Ingin Dipelajari</Text>
            <View style={styles.countBadgeMint}>
              <Text style={styles.countBadgeMintText}>{learnSkillsList.length}</Text>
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
          Bidang yang ingin kamu pelajari lewat barter atau duel kuis:
        </Text>

        <View style={styles.chipsContainer}>
          {learnSkillsList.length > 0 ? (
            learnSkillsList.map((s, idx) => {
              const skillName = typeof s === 'string' ? s : s?.name;
              const catLabel = formatSkillCategoryTag(s);
              return (
                <View key={`${skillName}-${idx}`} style={styles.skillChipBoxLearn}>
                  <View style={styles.skillChipIconBoxLearn}>
                    <Ionicons name="sparkles" size={11} color="#f5b942" />
                  </View>
                  <Text style={styles.skillChipName}>{skillName}</Text>
                  <View style={styles.levelTagLearn}>
                    <Text style={styles.levelTagLearnText} numberOfLines={1}>{catLabel}</Text>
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
            <TouchableOpacity style={styles.emptyStateBox} activeOpacity={0.8} onPress={() => handleOpenAddSkill('learn')}>
              <Ionicons name="compass-outline" size={24} color="#2fd8a0" />
              <Text style={styles.emptyStateText}>
                Belum ada target belajar. Ketuk di sini untuk menentukan targetmu.
              </Text>
            </TouchableOpacity>
          )}
        </View>
      </View>

      {/* =========================================================================
          KOLEKSI LENCANA KEHORMATAN
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="trophy-outline" size={18} color="#f5b942" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Lencana Pencapaian</Text>
          </View>
          <View style={styles.badgeCountSummary}>
            <Text style={styles.badgeCountSummaryText}>
              {unlockedBadgesCount} / {dynamicBadges.length} Terbuka
            </Text>
          </View>
        </View>
        <Text style={styles.panelDesc}>
          Lencana terbuka otomatis saat milestone barter, streak, dan duel tercapai:
        </Text>

        <View style={styles.badgesGrid}>
          {dynamicBadges.map((badge) => {
            const isUnlocked = badge.is_unlocked !== false;
            return (
              <View
                key={badge.id}
                style={[styles.badgeCard, !isUnlocked && styles.badgeCardLocked]}
              >
                <View
                  style={[
                    styles.badgeIconCircle,
                    { backgroundColor: isUnlocked ? 'rgba(245, 185, 66, 0.14)' : 'rgba(255, 255, 255, 0.05)' },
                    isUnlocked && { borderColor: 'rgba(245, 185, 66, 0.4)', borderWidth: 1 },
                  ]}
                >
                  <Ionicons
                    name={isUnlocked ? badge.icon : 'lock-closed'}
                    size={20}
                    color={isUnlocked ? badge.color || '#f5b942' : '#64748b'}
                  />
                </View>
                <Text style={[styles.badgeName, !isUnlocked && { color: '#94a3b8' }]} numberOfLines={1}>
                  {badge.name}
                </Text>
                <Text style={styles.badgeDesc} numberOfLines={2}>
                  {badge.desc}
                </Text>
                {isUnlocked ? (
                  <View style={styles.badgeUnlockedPill}>
                    <Ionicons name="checkmark-circle" size={11} color="#2fd8a0" style={{ marginRight: 3 }} />
                    <Text style={styles.badgeUnlockedText}>Diraih</Text>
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
          PENGATURAN AKUN & PREFERENSI
         ========================================================================= */}
      <View style={styles.cardPanel}>
        <View style={styles.panelHeaderRow}>
          <View style={styles.panelHeaderTitleLeft}>
            <Ionicons name="settings-outline" size={18} color="#ffffff" style={{ marginRight: 8 }} />
            <Text style={styles.panelTitle}>Akun &amp; Preferensi</Text>
          </View>
        </View>

        <View style={styles.settingsList}>
          <TouchableOpacity
            style={styles.settingItem}
            activeOpacity={0.75}
            onPress={() => {
              setCurrentPassword('');
              setNewPassword('');
              setConfirmPassword('');
              setInfoModalMode('password');
            }}
          >
            <View style={[styles.settingIconBox, { backgroundColor: 'rgba(245, 185, 66, 0.15)' }]}>
              <Ionicons name="key-outline" size={18} color="#f5b942" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingItemTitle}>Ubah Password &amp; Keamanan</Text>
              <Text style={styles.settingItemDesc}>Perbarui kata sandi akun secara berkala</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#64748b" />
          </TouchableOpacity>

          <TouchableOpacity style={styles.settingItem} activeOpacity={0.75} onPress={() => setInfoModalMode('call_policy')}>
            <View style={[styles.settingIconBox, { backgroundColor: 'rgba(56, 189, 248, 0.15)' }]}>
              <Ionicons name="videocam-outline" size={18} color="#38bdf8" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingItemTitle}>Standar &amp; Kuota Video Call</Text>
              <Text style={styles.settingItemDesc}>Maks. 30 menit/sesi • Tanpa batas harian</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#64748b" />
          </TouchableOpacity>

          <TouchableOpacity style={styles.settingItem} activeOpacity={0.75} onPress={() => setInfoModalMode('security')}>
            <View style={[styles.settingIconBox, { backgroundColor: 'rgba(47, 216, 160, 0.15)' }]}>
              <Ionicons name="shield-checkmark-outline" size={18} color="#2fd8a0" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingItemTitle}>Keamanan &amp; Status Akun</Text>
              <Text style={styles.settingItemDesc}>Verifikasi email, enkripsi P2P, &amp; privasi</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#64748b" />
          </TouchableOpacity>

          <TouchableOpacity style={styles.settingItem} activeOpacity={0.75} onPress={() => setInfoModalMode('faq')}>
            <View style={[styles.settingIconBox, { backgroundColor: 'rgba(124, 92, 255, 0.15)' }]}>
              <Ionicons name="help-circle-outline" size={18} color="#a78bfa" />
            </View>
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={styles.settingItemTitle}>Panduan &amp; FAQ SkillSwap</Text>
              <Text style={styles.settingItemDesc}>Aturan barter, streak harian, dan duel kuis</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#64748b" />
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.settingItemLogout}
            activeOpacity={0.75}
            onPress={() => {
              Alert.alert(
                'Keluar dari Akun',
                'Kamu perlu login kembali untuk mengakses percakapan dan sesi bartermu.',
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
              <Text style={styles.settingLogoutTitle}>Keluar Akun</Text>
              <Text style={styles.settingItemDesc}>Akhiri sesi pada perangkat ini</Text>
            </View>
            <Ionicons name="chevron-forward" size={16} color="#ef4444" />
          </TouchableOpacity>
        </View>
      </View>

      <TouchableOpacity
        activeOpacity={0.8}
        onLongPress={() => setInfoModalMode('dev_switch')}
        delayLongPress={700}
        style={styles.footerVersionWrap}
      >
        <Text style={styles.footerVersionText}>SkillSwap Mobile • v1.0</Text>
      </TouchableOpacity>

      {/* =========================================================================
          MODAL: EDIT PROFIL & UNGGAH FOTO
         ========================================================================= */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isEditModalOpen}
        onRequestClose={() => setIsEditModalOpen(false)}
      >
        <KeyboardAvoidingView
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
          style={styles.modalOverlay}
        >
          <View style={[styles.modalSheet, { paddingBottom: Math.max(insets.bottom, 20) }]}>
            <View style={styles.modalHeader}>
              <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                <Ionicons name="create-outline" size={18} color="#a78bfa" style={{ marginRight: 8 }} />
                <Text style={styles.modalTitle}>Edit Profil &amp; Foto</Text>
              </View>
              <TouchableOpacity
                onPress={() => setIsEditModalOpen(false)}
                style={styles.modalCloseBtn}
                activeOpacity={0.7}
              >
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false} keyboardShouldPersistTaps="handled" contentContainerStyle={{ paddingBottom: 16 }}>
              <View style={styles.editPhotoCard}>
                {previewImageUri && (pickedAvatarFile || isCustomAvatarUrl(previewImageUri)) ? (
                  <Image source={{ uri: previewImageUri }} style={styles.editPhotoPreview} />
                ) : (
                  <View style={[styles.avatarFallbackBox, styles.editPhotoPreview]}>
                    <Text style={[styles.avatarFallbackText, { fontSize: 20 }]}>{getInitials(editName || user?.name)}</Text>
                  </View>
                )}
                <View style={{ flex: 1, marginLeft: 14 }}>
                  <Text style={styles.formLabel}>FOTO PROFIL (WAJIB) *</Text>
                  <View style={{ flexDirection: 'row', gap: 8, marginTop: 2 }}>
                    <TouchableOpacity style={styles.btnPickGallery} onPress={handlePickFromGallery} activeOpacity={0.85}>
                      <Ionicons name="images-outline" size={15} color="#ffffff" style={{ marginRight: 5 }} />
                      <Text style={styles.btnPickGalleryText}>Galeri</Text>
                    </TouchableOpacity>
                    <TouchableOpacity style={styles.btnPickCamera} onPress={handleCaptureFromCamera} activeOpacity={0.85}>
                      <Ionicons name="camera-outline" size={15} color="#c4b5fd" style={{ marginRight: 5 }} />
                      <Text style={styles.btnPickCameraText}>Kamera</Text>
                    </TouchableOpacity>
                  </View>
                  {pickedAvatarFile ? (
                    <Text style={styles.pickedFileHint} numberOfLines={1}>
                      Terpilih: {pickedAvatarFile.name}
                    </Text>
                  ) : (
                    <TouchableOpacity onPress={() => setShowUrlInput((v) => !v)} style={{ marginTop: 6 }}>
                      <Text style={styles.toggleUrlLink}>
                        {showUrlInput ? 'Sembunyikan input URL' : 'Atau masukkan URL foto eksternal'}
                      </Text>
                    </TouchableOpacity>
                  )}
                </View>
              </View>

              {showUrlInput && !pickedAvatarFile && (
                <View style={styles.formGroup}>
                  <Text style={styles.formLabel}>URL FOTO EKSTERNAL (OPSIONAL)</Text>
                  <TextInput
                    style={styles.formInput}
                    value={editAvatarUrl}
                    onChangeText={setEditAvatarUrl}
                    placeholder="https://contoh.com/foto-kamu.jpg"
                    placeholderTextColor="#64748b"
                    autoCapitalize="none"
                  />
                </View>
              )}

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>NAMA LENGKAP *</Text>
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
                  placeholder="Contoh: Bandung, Indonesia"
                  placeholderTextColor="#64748b"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>NOMOR TELEPON / WHATSAPP</Text>
                <TextInput
                  style={styles.formInput}
                  value={editPhone}
                  onChangeText={setEditPhone}
                  placeholder="Contoh: 08123456789"
                  placeholderTextColor="#64748b"
                  keyboardType="phone-pad"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>BIO &amp; KEAHLIAN SINGKAT</Text>
                <TextInput
                  style={[styles.formInput, { height: 88, textAlignVertical: 'top', paddingTop: 10 }]}
                  multiline
                  value={editBio}
                  onChangeText={setEditBio}
                  placeholder="Ceritakan pengalamanmu dan topik yang ingin kamu pelajari..."
                  placeholderTextColor="#64748b"
                />
              </View>

              <TouchableOpacity
                style={[styles.btnSaveModal, isSaving && { opacity: 0.7 }]}
                onPress={handleSaveProfile}
                disabled={isSaving}
                activeOpacity={0.85}
              >
                {isSaving ? (
                  <ActivityIndicator size="small" color="#ffffff" />
                ) : (
                  <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                    <Ionicons name="checkmark" size={16} color="#ffffff" style={{ marginRight: 6 }} />
                    <Text style={styles.btnSaveModalText}>Simpan Perubahan</Text>
                  </View>
                )}
              </TouchableOpacity>
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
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
          <View style={[styles.modalSheet, { paddingBottom: Math.max(insets.bottom, 20) }]}>
            <View style={styles.modalHeader}>
              <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                <Ionicons
                  name={addSkillType === 'teach' ? 'school' : 'compass'}
                  size={18}
                  color={addSkillType === 'teach' ? '#7c5cff' : '#2fd8a0'}
                  style={{ marginRight: 8 }}
                />
                <Text style={styles.modalTitle}>
                  {addSkillType === 'teach' ? 'Tambah Keahlian Dikuasai' : 'Tambah Target Belajar'}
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

            <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={{ paddingBottom: 16 }}>
              <Text style={styles.formLabel}>CARI &amp; PILIH KEAHLIAN</Text>
              <View style={styles.skillSearchWrapper}>
                <Ionicons name="search" size={17} color="#94a3b8" style={{ marginRight: 8 }} />
                <TextInput
                  style={styles.skillSearchTextInput}
                  placeholder="Ketik nama keahlian..."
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

              <View style={styles.categoryDropdownWrapper}>
                <TouchableOpacity
                  style={[styles.categoryDropdownBtn, isCategoryPickerOpen && styles.categoryDropdownBtnActive]}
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
                  <Ionicons name={isCategoryPickerOpen ? 'chevron-up' : 'chevron-down'} size={16} color="#94a3b8" />
                </TouchableOpacity>

                {isCategoryPickerOpen && (
                  <View style={styles.categoryDropdownMenu}>
                    <ScrollView nestedScrollEnabled={true} style={{ maxHeight: 170 }} showsVerticalScrollIndicator={true}>
                      {skillCategories.map((cat) => {
                        const isSelected = selectedCategoryFilter === cat;
                        return (
                          <TouchableOpacity
                            key={cat}
                            style={[styles.categoryDropdownItem, isSelected && styles.categoryDropdownItemActive]}
                            onPress={() => {
                              setSelectedCategoryFilter(cat);
                              setIsCategoryPickerOpen(false);
                            }}
                            activeOpacity={0.7}
                          >
                            <Text style={[styles.categoryDropdownItemText, isSelected && styles.categoryDropdownItemTextActive]}>
                              {cat}
                            </Text>
                            {isSelected && <Ionicons name="checkmark-circle" size={16} color="#7c5cff" />}
                          </TouchableOpacity>
                        );
                      })}
                    </ScrollView>
                  </View>
                )}
              </View>

              <View style={styles.resultsCounterRow}>
                <Text style={styles.resultsCounterText}>
                  Tersedia <Text style={{ color: '#a78bfa', fontWeight: '800' }}>{filteredSkills.length}</Text> keahlian
                </Text>
                {addSkillId && (
                  <Text style={styles.selectedSkillBadgeText} numberOfLines={1}>
                    Dipilih: {allSkillsList.find((s) => s.id === addSkillId)?.name || '-'}
                  </Text>
                )}
              </View>

              <View style={styles.skillSelectBoxContainer}>
                <ScrollView nestedScrollEnabled={true} style={{ maxHeight: 240 }} showsVerticalScrollIndicator={true}>
                  {filteredSkills.length === 0 ? (
                    <View style={styles.emptySkillsState}>
                      <Ionicons name="search-outline" size={24} color="#64748b" style={{ marginBottom: 4 }} />
                      <Text style={styles.emptySkillsText}>Tidak ada keahlian "{skillSearchQuery}"</Text>
                      <Text style={styles.emptySkillsSubText}>Coba kata kunci lain atau pilih "Semua"</Text>
                    </View>
                  ) : (
                    filteredSkills.map((sk) => {
                      const isSelected = addSkillId === sk.id;
                      return (
                        <TouchableOpacity
                          key={sk.id}
                          style={[styles.skillSelectOption, isSelected && styles.skillSelectOptionActive]}
                          onPress={() => setAddSkillId(sk.id)}
                          activeOpacity={0.8}
                        >
                          <View style={{ flex: 1, marginRight: 8 }}>
                            <Text style={[styles.skillSelectText, isSelected && styles.skillSelectTextActive]}>
                              {sk.name}
                            </Text>
                            {sk.category?.name && (
                              <Text style={styles.skillCategoryTagText}>{sk.category.name}</Text>
                            )}
                          </View>
                          <Ionicons
                            name={isSelected ? 'checkmark-circle' : 'radio-button-off'}
                            size={18}
                            color={isSelected ? '#7c5cff' : 'rgba(255, 255, 255, 0.2)'}
                          />
                        </TouchableOpacity>
                      );
                    })
                  )}
                </ScrollView>
              </View>

              <TouchableOpacity style={[styles.btnSaveModal, { marginTop: 16 }]} onPress={handleSaveAddSkill} activeOpacity={0.85}>
                <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                  <Ionicons name="add-circle" size={16} color="#ffffff" style={{ marginRight: 6 }} />
                  <Text style={styles.btnSaveModalText}>Simpan Keahlian</Text>
                </View>
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* =========================================================================
          MODAL: INFORMASI AKUN, STANDAR CALL, & FAQ
         ========================================================================= */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={infoModalMode !== null}
        onRequestClose={() => setInfoModalMode(null)}
      >
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { paddingBottom: Math.max(insets.bottom, 20) }]}>
            <View style={styles.modalHeader}>
              <Text style={styles.modalTitle}>
                {infoModalMode === 'password'
                  ? 'Ubah Password Akun'
                  : infoModalMode === 'call_policy'
                  ? 'Standar & Kuota Video Call'
                  : infoModalMode === 'security'
                  ? 'Keamanan & Status Akun'
                  : infoModalMode === 'dev_switch'
                  ? 'Pengalihan Akun Cepat (QA)'
                  : 'Panduan & FAQ SkillSwap'}
              </Text>
              <TouchableOpacity onPress={() => setInfoModalMode(null)} style={styles.modalCloseBtn} activeOpacity={0.7}>
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={{ paddingBottom: 16 }}>
              {infoModalMode === 'password' && (
                <View>
                  <View style={styles.formGroup}>
                    <Text style={styles.formLabel}>PASSWORD SAAT INI *</Text>
                    <TextInput
                      style={styles.formInput}
                      secureTextEntry={!showPasswords}
                      value={currentPassword}
                      onChangeText={setCurrentPassword}
                      placeholder="Masukkan password saat ini"
                      placeholderTextColor="#64748b"
                    />
                  </View>
                  <View style={styles.formGroup}>
                    <Text style={styles.formLabel}>PASSWORD BARU (MIN. 6 KARAKTER) *</Text>
                    <TextInput
                      style={styles.formInput}
                      secureTextEntry={!showPasswords}
                      value={newPassword}
                      onChangeText={setNewPassword}
                      placeholder="Masukkan password baru"
                      placeholderTextColor="#64748b"
                    />
                  </View>
                  <View style={styles.formGroup}>
                    <Text style={styles.formLabel}>KONFIRMASI PASSWORD BARU *</Text>
                    <TextInput
                      style={styles.formInput}
                      secureTextEntry={!showPasswords}
                      value={confirmPassword}
                      onChangeText={setConfirmPassword}
                      placeholder="Ulangi password baru"
                      placeholderTextColor="#64748b"
                    />
                  </View>

                  <TouchableOpacity
                    onPress={() => setShowPasswords((v) => !v)}
                    style={{ flexDirection: 'row', alignItems: 'center', marginBottom: 14 }}
                    activeOpacity={0.75}
                  >
                    <Ionicons
                      name={showPasswords ? 'eye-off-outline' : 'eye-outline'}
                      size={16}
                      color="#a78bfa"
                      style={{ marginRight: 6 }}
                    />
                    <Text style={{ color: '#c4b5fd', fontSize: 12, fontWeight: '600' }}>
                      {showPasswords ? 'Sembunyikan Password' : 'Tampilkan Password'}
                    </Text>
                  </TouchableOpacity>

                  <TouchableOpacity
                    style={[styles.btnSaveModal, isChangingPassword && { opacity: 0.7 }]}
                    onPress={handleChangePassword}
                    disabled={isChangingPassword}
                    activeOpacity={0.85}
                  >
                    {isChangingPassword ? (
                      <ActivityIndicator size="small" color="#ffffff" />
                    ) : (
                      <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                        <Ionicons name="key" size={16} color="#ffffff" style={{ marginRight: 6 }} />
                        <Text style={styles.btnSaveModalText}>Simpan Password Baru</Text>
                      </View>
                    )}
                  </TouchableOpacity>
                </View>
              )}

              {infoModalMode === 'call_policy' && (
                <View>
                  <View style={styles.policyRow}>
                    <View style={styles.policyLeft}>
                      <Ionicons name="infinite-outline" size={16} color="#2fd8a0" style={{ marginRight: 8 }} />
                      <Text style={styles.policyLabel}>Batas Panggilan Harian</Text>
                    </View>
                    <View style={styles.policyValuePillMint}>
                      <Text style={styles.policyValueMintText}>Tanpa Batas</Text>
                    </View>
                  </View>
                  <View style={styles.policyRow}>
                    <View style={styles.policyLeft}>
                      <Ionicons name="stopwatch-outline" size={16} color="#f5b942" style={{ marginRight: 8 }} />
                      <Text style={styles.policyLabel}>Durasi per Sesi</Text>
                    </View>
                    <View style={styles.policyValuePillYellow}>
                      <Text style={styles.policyValueYellowText}>Maks 30 Menit</Text>
                    </View>
                  </View>
                  <View style={[styles.policyRow, { borderBottomWidth: 0 }]}>
                    <View style={styles.policyLeft}>
                      <Ionicons name="shield-checkmark-outline" size={16} color="#a78bfa" style={{ marginRight: 8 }} />
                      <Text style={styles.policyLabel}>Protokol Media</Text>
                    </View>
                    <View style={styles.policyValuePillPurple}>
                      <Text style={styles.policyValuePurpleText}>WebRTC Terenkripsi</Text>
                    </View>
                  </View>
                </View>
              )}

              {infoModalMode === 'security' && (
                <View style={{ gap: 10 }}>
                  <View style={styles.infoRowCard}>
                    <Text style={styles.infoRowLabel}>EMAIL TERDAFTAR</Text>
                    <Text style={styles.infoRowVal}>{user?.email || '-'}</Text>
                  </View>
                  <View style={styles.infoRowCard}>
                    <Text style={styles.infoRowLabel}>VERIFIKASI FOTO PROFIL</Text>
                    <Text style={[styles.infoRowVal, { color: hasProfilePhoto ? '#2fd8a0' : '#f5b942' }]}>
                      {hasProfilePhoto ? 'Terpasang & Valid' : 'Belum Lengkap'}
                    </Text>
                  </View>
                  <View style={styles.infoRowCard}>
                    <Text style={styles.infoRowLabel}>ENKRIPSI &amp; OTENTIKASI</Text>
                    <Text style={styles.infoRowVal}>Token Bearer Sanctum &amp; WebRTC DTLS-SRTP</Text>
                  </View>
                </View>
              )}

              {infoModalMode === 'faq' && (
                <View style={{ gap: 10 }}>
                  {FAQ_ITEMS.map((item, idx) => (
                    <View key={idx} style={styles.infoRowCard}>
                      <Text style={styles.faqQuestion}>{item.q}</Text>
                      <Text style={styles.faqAnswer}>{item.a}</Text>
                    </View>
                  ))}
                </View>
              )}

              {infoModalMode === 'dev_switch' && (
                <View style={{ gap: 8 }}>
                  {(REGISTERED_USERS || []).map((u) => {
                    const isCurrent = user?.id === u.id;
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
                            {u.teachSkills ? u.teachSkills[0] : 'Member'}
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
              )}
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

  // HERO CARD
  heroCard: {
    backgroundColor: '#17123d',
    borderRadius: 24,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.24)',
    marginBottom: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.35,
    shadowRadius: 12,
    elevation: 6,
  },
  coverBanner: {
    height: 96,
    backgroundColor: '#1f154d',
    position: 'relative',
    overflow: 'hidden',
  },
  coverGlowPrimary: {
    position: 'absolute',
    width: 180,
    height: 180,
    borderRadius: 90,
    backgroundColor: 'rgba(124, 92, 255, 0.28)',
    top: -70,
    left: -40,
  },
  coverGlowAccent: {
    position: 'absolute',
    width: 140,
    height: 140,
    borderRadius: 70,
    backgroundColor: 'rgba(47, 216, 160, 0.16)',
    top: -40,
    right: -20,
  },
  coverTopBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 14,
    paddingTop: 12,
  },
  verifiedStatusPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.65)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.12)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  verifiedStatusText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '700',
  },
  coverActionsRow: {
    flexDirection: 'row',
    gap: 8,
  },
  coverIconBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: 'rgba(12, 8, 34, 0.65)',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.14)',
  },
  heroBody: {
    paddingHorizontal: 18,
    paddingBottom: 18,
    alignItems: 'center',
  },
  avatarContainer: {
    marginTop: -46,
    marginBottom: 10,
    position: 'relative',
  },
  avatarRing: {
    width: 92,
    height: 92,
    borderRadius: 46,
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
  avatarFallbackBox: {
    width: '100%',
    height: '100%',
    backgroundColor: '#251b58',
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarFallbackText: {
    color: '#e2dcf7',
    fontSize: 26,
    fontWeight: '800',
  },
  cameraDot: {
    position: 'absolute',
    bottom: 0,
    right: 0,
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: '#7c5cff',
    borderWidth: 2.5,
    borderColor: '#17123d',
    justifyContent: 'center',
    alignItems: 'center',
  },
  userNameText: {
    color: '#ffffff',
    fontSize: 20,
    fontWeight: '800',
    textAlign: 'center',
  },
  userHandleText: {
    color: '#94a3b8',
    fontSize: 12,
    marginTop: 2,
    textAlign: 'center',
  },
  metaChipsRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'center',
    gap: 8,
    marginTop: 10,
    marginBottom: 14,
  },
  metaChip: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
    maxWidth: '90%',
  },
  metaChipText: {
    color: '#cbd5e1',
    fontSize: 11,
    fontWeight: '600',
  },
  avatarWarningBanner: {
    width: '100%',
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 185, 66, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.45)',
    borderRadius: 14,
    padding: 11,
    marginBottom: 14,
  },
  avatarWarningIconBox: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: 'rgba(245, 185, 66, 0.2)',
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 10,
  },
  avatarWarningTitle: { color: '#fcd34d', fontSize: 12.5, fontWeight: '800' },
  avatarWarningSub: { color: '#e2dcf7', fontSize: 11, marginTop: 1 },

  kpiStrip: {
    flexDirection: 'row',
    alignItems: 'center',
    width: '100%',
    backgroundColor: 'rgba(12, 8, 34, 0.6)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    borderRadius: 16,
    paddingVertical: 12,
    marginBottom: 14,
  },
  kpiCol: {
    flex: 1,
    alignItems: 'center',
  },
  kpiDivider: {
    width: 1,
    height: 28,
    backgroundColor: 'rgba(255, 255, 255, 0.1)',
  },
  kpiValue: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  kpiLabel: {
    color: '#8f8bb0',
    fontSize: 9.5,
    fontWeight: '700',
    letterSpacing: 0.6,
    marginTop: 2,
  },
  bioContainer: {
    flexDirection: 'row',
    backgroundColor: 'rgba(12, 8, 34, 0.48)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 14,
    padding: 12,
    marginBottom: 14,
    width: '100%',
  },
  bioText: {
    flex: 1,
    color: '#cbd5e1',
    fontSize: 12.5,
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
    paddingVertical: 11,
    borderRadius: 14,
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

  // SHARED PANELS
  cardPanel: {
    backgroundColor: '#17123d',
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.18)',
    marginBottom: 14,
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
    fontSize: 14.5,
    fontWeight: '800',
  },
  panelDesc: {
    color: '#8f8bb0',
    fontSize: 11.5,
    lineHeight: 16,
    marginBottom: 12,
  },

  // PROGRESS & STREAK
  levelBadgePill: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.4)',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 999,
  },
  levelBadgePillText: {
    color: '#c4b5fd',
    fontSize: 10.5,
    fontWeight: '800',
  },
  xpRowHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 6,
  },
  xpRowLabel: {
    color: '#cbd5e1',
    fontSize: 11.5,
    fontWeight: '600',
  },
  xpRowValue: {
    color: '#a78bfa',
    fontSize: 11.5,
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
  progressHintText: {
    color: '#8f8bb0',
    fontSize: 10.5,
    marginBottom: 12,
  },
  streakStripBox: {
    backgroundColor: 'rgba(12, 8, 34, 0.5)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    borderRadius: 14,
    padding: 12,
  },
  streakHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  streakStripTitle: { color: '#ffffff', fontSize: 12, fontWeight: '700' },
  streakStripCount: { color: '#fb923c', fontSize: 12, fontWeight: '800' },
  streakDaysRow: { flexDirection: 'row', justifyContent: 'space-between', gap: 5 },
  streakDayCell: {
    flex: 1,
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    borderRadius: 10,
    paddingVertical: 6,
    alignItems: 'center',
  },
  streakDayCellLit: {
    backgroundColor: 'rgba(249, 115, 22, 0.18)',
    borderColor: 'rgba(249, 115, 22, 0.55)',
  },
  streakDayCellToday: {
    borderColor: '#2fd8a0',
  },
  streakDayLabel: { color: '#94a3b8', fontSize: 9.5, fontWeight: '700' },
  streakDayNum: { color: '#cbd5e1', fontSize: 9.5, fontWeight: '700' },

  // SKILLS
  countBadgePurple: {
    backgroundColor: 'rgba(124, 92, 255, 0.25)',
    paddingHorizontal: 7,
    paddingVertical: 1,
    borderRadius: 6,
    marginLeft: 6,
  },
  countBadgePurpleText: { color: '#a78bfa', fontSize: 10.5, fontWeight: '800' },
  btnAddMiniPurple: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#7c5cff',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  btnAddMiniPurpleText: { color: '#ffffff', fontSize: 11, fontWeight: '700' },
  countBadgeMint: {
    backgroundColor: 'rgba(47, 216, 160, 0.2)',
    paddingHorizontal: 7,
    paddingVertical: 1,
    borderRadius: 6,
    marginLeft: 6,
  },
  countBadgeMintText: { color: '#2fd8a0', fontSize: 10.5, fontWeight: '800' },
  btnAddMiniMint: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#2fd8a0',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
  },
  btnAddMiniMintText: { color: '#0c0822', fontSize: 11, fontWeight: '800' },
  chipsContainer: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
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
  skillChipName: { color: '#ffffff', fontSize: 12, fontWeight: '700', marginRight: 6 },
  levelTagTeach: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
    marginRight: 4,
  },
  levelTagTeachText: { color: '#c4b5fd', fontSize: 9, fontWeight: '800' },
  btnChipDelete: { padding: 3 },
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
  levelTagLearnText: { color: '#2fd8a0', fontSize: 9, fontWeight: '800' },
  emptyStateBox: {
    width: '100%',
    alignItems: 'center',
    paddingVertical: 18,
    backgroundColor: 'rgba(12, 8, 34, 0.4)',
    borderRadius: 14,
    borderWidth: 1,
    borderStyle: 'dashed',
    borderColor: 'rgba(255, 255, 255, 0.12)',
  },
  emptyStateText: {
    color: '#94a3b8',
    fontSize: 11.5,
    textAlign: 'center',
    marginTop: 6,
    paddingHorizontal: 20,
  },

  // BADGES
  badgeCountSummary: {
    backgroundColor: 'rgba(245, 185, 66, 0.14)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
  },
  badgeCountSummaryText: { color: '#f5b942', fontSize: 10.5, fontWeight: '800' },
  badgesGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  badgeCard: {
    width: '48.5%',
    backgroundColor: 'rgba(12, 8, 34, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.25)',
    borderRadius: 14,
    padding: 12,
    alignItems: 'center',
  },
  badgeCardLocked: {
    opacity: 0.6,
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
  badgeName: { color: '#ffffff', fontSize: 12, fontWeight: '800', textAlign: 'center' },
  badgeDesc: { color: '#8f8bb0', fontSize: 10, textAlign: 'center', marginTop: 2, marginBottom: 8, lineHeight: 14 },
  badgeUnlockedPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
  },
  badgeUnlockedText: { color: '#2fd8a0', fontSize: 9.5, fontWeight: '800' },
  badgeLockedPill: {
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
  },
  badgeLockedText: { color: '#94a3b8', fontSize: 9.5, fontWeight: '700' },

  // SETTINGS & FOOTER
  settingsList: { gap: 8, marginTop: 4 },
  settingItem: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(12, 8, 34, 0.55)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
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
  settingIconBox: { width: 38, height: 38, borderRadius: 12, justifyContent: 'center', alignItems: 'center' },
  settingIconBoxLogout: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: 'rgba(239, 68, 68, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  settingItemTitle: { color: '#ffffff', fontSize: 13, fontWeight: '700' },
  settingLogoutTitle: { color: '#ef4444', fontSize: 13, fontWeight: '800' },
  settingItemDesc: { color: '#8f8bb0', fontSize: 11, marginTop: 2 },
  footerVersionWrap: { alignItems: 'center', paddingVertical: 10 },
  footerVersionText: { color: '#475569', fontSize: 11, fontWeight: '600' },

  // MODALS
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
    maxHeight: '88%',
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
  modalTitle: { color: '#ffffff', fontSize: 15, fontWeight: '800' },
  modalCloseBtn: { padding: 4 },
  formGroup: { marginBottom: 14 },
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
  editPhotoCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    borderRadius: 16,
    padding: 12,
    marginBottom: 14,
  },
  editPhotoPreview: {
    width: 68,
    height: 68,
    borderRadius: 34,
    borderWidth: 2,
    borderColor: '#7c5cff',
    overflow: 'hidden',
    flexShrink: 0,
  },
  btnPickGallery: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#7c5cff',
    borderRadius: 10,
    paddingVertical: 8,
    paddingHorizontal: 10,
  },
  btnPickGalleryText: { color: '#ffffff', fontSize: 12, fontWeight: '800' },
  btnPickCamera: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: 'rgba(124, 92, 255, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.4)',
    borderRadius: 10,
    paddingVertical: 8,
    paddingHorizontal: 10,
  },
  btnPickCameraText: { color: '#c4b5fd', fontSize: 12, fontWeight: '700' },
  pickedFileHint: { color: '#2fd8a0', fontSize: 11, fontWeight: '700', marginTop: 6 },
  toggleUrlLink: { color: '#a78bfa', fontSize: 11, fontWeight: '600', textDecorationLine: 'underline' },
  btnSaveModal: {
    backgroundColor: '#7c5cff',
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 8,
  },
  btnSaveModalText: { color: '#ffffff', fontSize: 13.5, fontWeight: '800' },

  // SKILL PICKER MODAL
  levelRow: { flexDirection: 'row', gap: 8, marginTop: 2 },
  levelPill: {
    flex: 1,
    paddingVertical: 9,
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
  levelPillText: { color: '#8f8bb0', fontSize: 11.5, fontWeight: '600' },
  levelPillTextActive: { color: '#2fd8a0', fontWeight: '800' },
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
  skillSearchTextInput: { flex: 1, color: '#ffffff', fontSize: 13, padding: 0 },
  categoryDropdownWrapper: { marginBottom: 10, zIndex: 20 },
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
  categoryDropdownBtnActive: { borderColor: '#7c5cff', backgroundColor: 'rgba(124, 92, 255, 0.18)' },
  categoryDropdownLabel: { fontSize: 11.5, color: '#8e8bb3', fontWeight: '700', marginRight: 6 },
  categoryDropdownValue: { fontSize: 12.5, color: '#ffffff', fontWeight: '800', flex: 1 },
  categoryDropdownMenu: {
    backgroundColor: '#171240',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    borderRadius: 12,
    marginTop: 6,
    overflow: 'hidden',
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
  categoryDropdownItemActive: { backgroundColor: 'rgba(124, 92, 255, 0.22)' },
  categoryDropdownItemText: { fontSize: 12, color: '#b3aed8', fontWeight: '600', flex: 1, marginRight: 8 },
  categoryDropdownItemTextActive: { color: '#ffffff', fontWeight: '800' },
  resultsCounterRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  resultsCounterText: { fontSize: 11, color: '#8f8bb0' },
  selectedSkillBadgeText: { fontSize: 11, color: '#2fd8a0', fontWeight: '700', maxWidth: '50%' },
  skillSelectBoxContainer: {
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 12,
    backgroundColor: 'rgba(10, 7, 28, 0.6)',
    padding: 6,
  },
  emptySkillsState: { paddingVertical: 22, alignItems: 'center', justifyContent: 'center' },
  emptySkillsText: { color: '#cbd5e1', fontSize: 12.5, fontWeight: '700', textAlign: 'center' },
  emptySkillsSubText: { color: '#64748b', fontSize: 11, marginTop: 2, textAlign: 'center' },
  skillCategoryTagText: { fontSize: 10, color: '#a78bfa', marginTop: 2, fontWeight: '600' },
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
  skillSelectOptionActive: { borderColor: '#7c5cff', backgroundColor: 'rgba(124, 92, 255, 0.22)' },
  skillSelectText: { color: '#cbd5e1', fontSize: 12.5, fontWeight: '600' },
  skillSelectTextActive: { color: '#ffffff', fontWeight: '800' },

  // INFO MODALS
  policyRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 12,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.06)',
  },
  policyLeft: { flexDirection: 'row', alignItems: 'center' },
  policyLabel: { color: '#cbd5e1', fontSize: 12.5, fontWeight: '600' },
  policyValuePillMint: { backgroundColor: 'rgba(47, 216, 160, 0.15)', paddingHorizontal: 9, paddingVertical: 4, borderRadius: 8 },
  policyValueMintText: { color: '#2fd8a0', fontSize: 11, fontWeight: '700' },
  policyValuePillYellow: { backgroundColor: 'rgba(245, 185, 66, 0.15)', paddingHorizontal: 9, paddingVertical: 4, borderRadius: 8 },
  policyValueYellowText: { color: '#f5b942', fontSize: 11, fontWeight: '700' },
  policyValuePillPurple: { backgroundColor: 'rgba(124, 92, 255, 0.15)', paddingHorizontal: 9, paddingVertical: 4, borderRadius: 8 },
  policyValuePurpleText: { color: '#a78bfa', fontSize: 11, fontWeight: '700' },
  infoRowCard: {
    backgroundColor: 'rgba(12, 8, 34, 0.6)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    borderRadius: 12,
    padding: 12,
  },
  infoRowLabel: { color: '#8f8bb0', fontSize: 10, fontWeight: '800', letterSpacing: 0.5, marginBottom: 4 },
  infoRowVal: { color: '#ffffff', fontSize: 13, fontWeight: '700' },
  faqQuestion: { color: '#ffffff', fontSize: 13, fontWeight: '800', marginBottom: 4 },
  faqAnswer: { color: '#cbd5e1', fontSize: 12, lineHeight: 18 },
  switchAccountBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 12,
    padding: 10,
  },
  switchAccountBtnActive: { borderColor: '#7c5cff', backgroundColor: 'rgba(124, 92, 255, 0.12)' },
  switchAvatar: { width: 36, height: 36, borderRadius: 18, borderWidth: 1.5, borderColor: '#7c5cff' },
  switchName: { color: '#ffffff', fontSize: 12.5, fontWeight: '700' },
  switchNameActive: { color: '#a78bfa', fontWeight: '800' },
  switchSkillText: { color: '#8f8bb0', fontSize: 11, marginTop: 1 },
  btnPilihText: { color: '#7c5cff', fontSize: 11.5, fontWeight: '800' },
});

import React, { useState, useEffect, useRef } from 'react';
import {
  StyleSheet,
  View,
  Text,
  TouchableOpacity,
  Alert,
  LogBox,
  AppState,
  Modal,
  Animated,
  Image,
  PermissionsAndroid,
  Platform,
  Linking,
  useWindowDimensions,
} from 'react-native';
import { SafeAreaProvider, SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  requestCameraPermissionsAsync,
  requestMicrophonePermissionsAsync,
} from 'expo-camera';
import VideoCallModal from './src/components/VideoCallModal';

LogBox.ignoreLogs([
  'SafeAreaView has been deprecated',
]);
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';

import {
  currentUser,
  subscribeUserChange,
  subscribeLevelUp,
  emitLevelUpEvent,
  switchUser,
  REGISTERED_USERS,
  loadStoredSession,
  apiService,
} from './src/config/api';
import HomeScreen from './src/screens/HomeScreen';
import ExploreScreen from './src/screens/ExploreScreen';
import BattleScreen from './src/screens/BattleScreen';
import SwapsScreen from './src/screens/SwapsScreen';
import ProfileScreen from './src/screens/ProfileScreen';
import LoginScreen from './src/screens/LoginScreen';
import RegisterScreen from './src/screens/RegisterScreen';
import VerifyCodeScreen from './src/screens/VerifyCodeScreen';
import LandingScreen from './src/screens/LandingScreen';

// Professional vector icon component for bottom navigation
const TabGlyph = ({ type, active, badgeCount = 0 }) => {
  const tint = active ? '#a78bfa' : '#64748b';

  switch (type) {
    case 'home':
      return (
        <View style={styles.glyphWrap}>
          <Ionicons
            name={active ? 'home' : 'home-outline'}
            size={20}
            color={tint}
          />
        </View>
      );
    case 'explore':
      return (
        <View style={styles.glyphWrap}>
          <Ionicons
            name={active ? 'compass' : 'compass-outline'}
            size={21}
            color={tint}
          />
        </View>
      );
    case 'battle':
      return (
        <View style={styles.glyphWrap}>
          <Ionicons
            name={active ? 'flash' : 'flash-outline'}
            size={20}
            color={active ? '#f59e0b' : tint}
          />
        </View>
      );
    case 'swaps':
      return (
        <View style={styles.glyphWrap}>
          <Ionicons
            name={active ? 'chatbubbles' : 'chatbubbles-outline'}
            size={20}
            color={tint}
          />
          {badgeCount > 0 ? (
            <View style={styles.tabUnreadBadge}>
              <Text style={styles.tabUnreadBadgeText}>
                {badgeCount > 99 ? '99+' : badgeCount}
              </Text>
            </View>
          ) : null}
        </View>
      );
    case 'profile':
      return (
        <View style={styles.glyphWrap}>
          <Ionicons
            name={active ? 'person' : 'person-outline'}
            size={20}
            color={tint}
          />
        </View>
      );
    default:
      return null;
  }
};

function AppContent() {
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const isCompactScreen = width < 360;
  const [currentTab, setCurrentTab] = useState('home');
  // Inisialisasi: Jika sudah ada sesi tersimpan, langsung masuk ke app. Jika belum, tampilkan Landing Page.
  const [authMode, setAuthMode] = useState(currentUser ? null : 'landing'); // 'landing' | 'login' | 'register' | 'verify' | null
  const [verifyEmail, setVerifyEmail] = useState('');
  const [user, setUser] = useState(currentUser);
  const [isInChat, setIsInChat] = useState(false);
  const [unreadChatCount, setUnreadChatCount] = useState(0);
  const [pendingSwapsCount, setPendingSwapsCount] = useState(0);
  const [incomingSwapBanner, setIncomingSwapBanner] = useState(null);
  const knownPendingSwapIdsRef = useRef(new Set());
  const isFirstNotifSyncRef = useRef(true);
  const [levelUpModalData, setLevelUpModalData] = useState(null);
  const levelUpScale = useRef(new Animated.Value(0.65)).current;
  const levelUpOpacity = useRef(new Animated.Value(0)).current;

  // Global Cross-Tab Video Call State
  const [incomingCallSession, setIncomingCallSession] = useState(null);
  const [activeVideoCall, setActiveVideoCall] = useState(null);
  const [callRefreshKey, setCallRefreshKey] = useState(0);
  const isStartingCallRef = useRef(false);
  const isAcceptingCallRef = useRef(false);

  const ensureCallMediaPermissions = async () => {
    try {
      let camGranted = false;
      let micGranted = false;

      if (Platform.OS === 'android') {
        const result = await PermissionsAndroid.requestMultiple([
          PermissionsAndroid.PERMISSIONS.CAMERA,
          PermissionsAndroid.PERMISSIONS.RECORD_AUDIO,
        ]);
        camGranted = result[PermissionsAndroid.PERMISSIONS.CAMERA] === PermissionsAndroid.RESULTS.GRANTED;
        micGranted = result[PermissionsAndroid.PERMISSIONS.RECORD_AUDIO] === PermissionsAndroid.RESULTS.GRANTED;
      }

      if (!camGranted) {
        const camRes = await requestCameraPermissionsAsync().catch(() => null);
        camGranted = Boolean(camRes?.granted);
      }
      if (!micGranted) {
        const micRes = await requestMicrophonePermissionsAsync().catch(() => null);
        micGranted = Boolean(micRes?.granted);
      }

      if (!camGranted || !micGranted) {
        Alert.alert(
          'Izin Kamera & Mikrofon Diperlukan',
          'Aktifkan izin Kamera dan Mikrofon untuk Expo Go di Pengaturan HP agar video & suara Anda bisa aktif.',
          [
            { text: 'Buka Pengaturan', onPress: () => Linking.openSettings().catch(() => {}) },
            { text: 'Lanjutkan Tanpa Media', style: 'cancel' },
          ]
        );
        return false;
      }
      return true;
    } catch (e) {
      return false;
    }
  };

  const handleStartOutgoingVideoCall = async (conversationId, partnerName = 'Mitra') => {
    if (!conversationId || isStartingCallRef.current || activeVideoCall) return;
    isStartingCallRef.current = true;
    try {
      await ensureCallMediaPermissions();
      const res = await apiService.initiateVideoCall(conversationId);
      if (!res || !res.call?.id) {
        Alert.alert('Gagal Memulai Panggilan', res?.message || res?.error || 'Sesi panggilan tidak dapat dibuat.');
        return;
      }
      const roomUrl = await apiService.getMobileVideoCallRoomUrl(res.call.id);
      if (!roomUrl) {
        Alert.alert('Gagal Memuat Ruang', 'Tautan ruang video call gagal dibuat.');
        return;
      }
      setActiveVideoCall({
        callId: res.call.id,
        roomUrl,
        partnerName,
        conversationId,
      });
    } catch (e) {
      Alert.alert('Kesalahan Jaringan', 'Tidak dapat menghubungi server untuk memulai Video Call.');
    } finally {
      isStartingCallRef.current = false;
    }
  };

  const handleAcceptGlobalIncomingCall = async () => {
    if (!incomingCallSession || isAcceptingCallRef.current || activeVideoCall) return;
    isAcceptingCallRef.current = true;
    const call = incomingCallSession;
    try {
      await ensureCallMediaPermissions();
      const resp = await apiService.respondVideoCall(call.id, 'accept');
      if (resp && resp.status === 'error') {
        setIncomingCallSession(null);
        Alert.alert('Panggilan Berakhir', resp.message || 'Panggilan sudah dibatalkan oleh pemanggil.');
        return;
      }
      const roomUrl = await apiService.getMobileVideoCallRoomUrl(call.id);
      setIncomingCallSession(null);
      if (!roomUrl) {
        Alert.alert('Gagal Memuat Ruang', 'Tautan ruang video call tidak tersedia.');
        return;
      }
      setActiveVideoCall({
        callId: call.id,
        roomUrl,
        partnerName: call?.caller?.name || 'Mitra',
        conversationId: call.conversation_id,
      });
    } catch (e) {
      setIncomingCallSession(null);
      Alert.alert('Gagal Menerima Panggilan', 'Terjadi kesalahan jaringan.');
    } finally {
      isAcceptingCallRef.current = false;
    }
  };

  const handleRejectGlobalIncomingCall = async () => {
    if (!incomingCallSession) return;
    const callId = incomingCallSession.id;
    setIncomingCallSession(null);
    try {
      await apiService.respondVideoCall(callId, 'reject');
    } catch (e) {}
  };

  useEffect(() => {
    const unsubLvl = subscribeLevelUp((evt) => {
      if (!evt) return;
      setLevelUpModalData(evt);
      levelUpScale.setValue(0.65);
      levelUpOpacity.setValue(0);
      Animated.parallel([
        Animated.spring(levelUpScale, {
          toValue: 1,
          friction: 5,
          tension: 90,
          useNativeDriver: true,
        }),
        Animated.timing(levelUpOpacity, {
          toValue: 1,
          duration: 280,
          useNativeDriver: true,
        }),
      ]).start();
    });
    return unsubLvl;
  }, [levelUpScale, levelUpOpacity]);

  useEffect(() => {
    if (!user || !user.id || authMode) return;

    let isMounted = true;
    const syncUnreadChats = async () => {
      try {
        const [convs, notifRes] = await Promise.all([
          apiService.getConversations(),
          apiService.getNotifications(),
        ]);
        if (isMounted && Array.isArray(convs)) {
          const total = convs.reduce((sum, c) => sum + Number(c.unread_count || 0), 0);
          setUnreadChatCount(total);
        }
        if (isMounted && notifRes) {
          const pendingSwaps = Array.isArray(notifRes.pending_swaps) ? notifRes.pending_swaps : [];
          setPendingSwapsCount(pendingSwaps.length);

          if (!isFirstNotifSyncRef.current) {
            const newlyArrived = pendingSwaps.find((sw) => !knownPendingSwapIdsRef.current.has(sw.id));
            if (newlyArrived) {
              setIncomingSwapBanner({
                id: newlyArrived.id,
                sender: newlyArrived.requester?.name || 'Rekan Komunitas',
                skill: newlyArrived.partner_skill?.name || newlyArrived.partnerSkill?.name || 'Skill Anda',
              });
              setTimeout(() => {
                setIncomingSwapBanner(null);
              }, 7000);
            }
          }
          pendingSwaps.forEach((sw) => knownPendingSwapIdsRef.current.add(sw.id));
          isFirstNotifSyncRef.current = false;

          if (Array.isArray(notifRes.data)) {
            const unreadLvl = notifRes.data.find((n) => n.type === 'level_up' && !n.is_read);
            if (unreadLvl) {
              emitLevelUpEvent({
                notification_id: unreadLvl.id,
                new_level: Number(unreadLvl.reference_id || user.level || 2),
                bonus_xp: 50,
                title: unreadLvl.title,
                body: unreadLvl.body,
              });
            }
          }
        }
      } catch (e) {}
    };

    syncUnreadChats();
    const timer = setInterval(syncUnreadChats, 4000);

    const appStateSub = AppState.addEventListener('change', (nextState) => {
      if (nextState === 'background' || nextState === 'inactive') {
        apiService.sendChatOffline();
      } else if (nextState === 'active') {
        syncUnreadChats();
      }
    });

    return () => {
      isMounted = false;
      clearInterval(timer);
      appStateSub.remove();
    };
  }, [user?.id, authMode]);

  // Global Incoming Video Call Polling across ALL tabs
  useEffect(() => {
    if (!user || !user.id || authMode || activeVideoCall) return;

    let isMounted = true;
    const pollIncomingCall = async () => {
      try {
        const res = await apiService.checkIncomingCall();
        if (!isMounted) return;
        if (res && res.incoming && res.call) {
          setIncomingCallSession(res.call);
        } else if (res && res.ok && !res.incoming) {
          setIncomingCallSession(null);
        }
      } catch (e) {}
    };

    pollIncomingCall();
    const timer = setInterval(pollIncomingCall, 2500);
    return () => {
      isMounted = false;
      clearInterval(timer);
    };
  }, [user?.id, authMode, Boolean(activeVideoCall)]);

  useEffect(() => {
    let isMounted = true;

    // Muat sesi tersimpan dari AsyncStorage / localStorage lalu verifikasi ke server
    loadStoredSession().then((session) => {
      if (isMounted && session && session.user) {
        setUser({ ...session.user });
        setAuthMode(null);
        apiService.getProfile().catch(() => {});
      }
    });

    const unsub = subscribeUserChange((newUser) => {
      if (newUser) {
        setUser({ ...newUser });
        setAuthMode(null);
      } else {
        setUser(null);
        setAuthMode('landing');
      }
    });
    return () => {
      isMounted = false;
      unsub();
    };
  }, []);

  const renderScreen = () => {
    switch (currentTab) {
      case 'home':
        return <HomeScreen onNavigate={(tab) => setCurrentTab(tab)} />;
      case 'explore':
        return <ExploreScreen />;
      case 'battle':
        return <BattleScreen />;
      case 'swaps':
        return (
          <SwapsScreen
            onNavigate={(tab) => setCurrentTab(tab)}
            onChatStateChange={(active) => setIsInChat(active)}
            onUnreadChange={(total) => setUnreadChatCount(total)}
            onStartVideoCall={handleStartOutgoingVideoCall}
            callRefreshKey={callRefreshKey}
          />
        );
      case 'profile':
        return <ProfileScreen onOpenAuth={(mode) => setAuthMode(mode)} />;
      case 'landing':
        return (
          <LandingScreen
            onLogin={() => {
              setCurrentTab('home');
              setAuthMode('login');
            }}
            onRegister={() => {
              setCurrentTab('home');
              setAuthMode('register');
            }}
            onExplore={() => setCurrentTab('explore')}
            onBattle={() => setCurrentTab('battle')}
            onContinueAsGuest={() => setCurrentTab('home')}
            onClose={() => setCurrentTab('home')}
          />
        );
      default:
        return <HomeScreen onNavigate={(tab) => setCurrentTab(tab)} />;
    }
  };

  const tabs = [
    { key: 'home', label: 'Beranda', type: 'home' },
    { key: 'explore', label: 'Jelajah', type: 'explore' },
    { key: 'battle', label: 'Battle 1v1', type: 'battle' },
    { key: 'swaps', label: 'Swap & Chat', type: 'swaps' },
    { key: 'profile', label: 'Profil', type: 'profile' },
  ];

  if (authMode === 'landing') {
    return (
      <SafeAreaView edges={['top', 'bottom', 'left', 'right']} style={styles.safeArea}>
        <StatusBar style="light" />
        <LandingScreen
          onLogin={() => {
            setCurrentTab('home');
            setAuthMode('login');
          }}
          onRegister={() => {
            setCurrentTab('home');
            setAuthMode('register');
          }}
          onExplore={() => {
            setAuthMode(null);
            setCurrentTab('explore');
          }}
          onBattle={() => {
            setAuthMode(null);
            setCurrentTab('battle');
          }}
          onContinueAsGuest={() => {
            setAuthMode(null);
            setCurrentTab('home');
          }}
          onClose={user ? () => setAuthMode(null) : undefined}
        />
      </SafeAreaView>
    );
  }

  if (authMode === 'login') {
    return (
      <SafeAreaView edges={['top', 'bottom', 'left', 'right']} style={styles.safeArea}>
        <StatusBar style="light" />
        <LoginScreen
          onLoginSuccess={(loggedUser) => {
            setAuthMode(null);
            setCurrentTab('home');
            Alert.alert(
              'Selamat Datang! 🎉',
              `Berhasil masuk sebagai ${loggedUser?.name || 'Pengguna'}.`
            );
          }}
          onNavigateToRegister={() => setAuthMode('register')}
          onNavigateToVerify={(email) => {
            setVerifyEmail(email);
            setAuthMode('verify');
          }}
          onClose={() => {
            setAuthMode(user ? null : 'landing');
          }}
        />
      </SafeAreaView>
    );
  }

  if (authMode === 'register') {
    return (
      <SafeAreaView edges={['top', 'bottom', 'left', 'right']} style={styles.safeArea}>
        <StatusBar style="light" />
        <RegisterScreen
          onRegisterSuccess={(newUser) => {
            setAuthMode(null);
            setCurrentTab('home');
            Alert.alert(
              'Akun Berhasil Dibuat! 🚀',
              `Selamat bergabung di SkillSwap, ${newUser?.name || 'Kawan'}!`
            );
          }}
          onNavigateToLogin={() => setAuthMode('login')}
          onNavigateToVerify={(email) => {
            setVerifyEmail(email);
            setAuthMode('verify');
          }}
          onClose={() => {
            setAuthMode(user ? null : 'landing');
          }}
        />
      </SafeAreaView>
    );
  }

  if (authMode === 'verify') {
    return (
      <SafeAreaView edges={['top', 'bottom', 'left', 'right']} style={styles.safeArea}>
        <StatusBar style="light" />
        <VerifyCodeScreen
          email={verifyEmail}
          onVerificationSuccess={(verifiedUser) => {
            setAuthMode(null);
            setCurrentTab('home');
            Alert.alert(
              'Email Terverifikasi! 🎉',
              `Selamat bergabung di SkillSwap, ${verifiedUser?.name || 'Kawan'}!`
            );
          }}
          onNavigateToLogin={() => setAuthMode('login')}
          onClose={() => {
            setAuthMode(user ? null : 'landing');
          }}
        />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView edges={['top', 'left', 'right']} style={styles.safeArea}>
      <StatusBar style="light" />
      <View style={styles.container}>
        {incomingSwapBanner && (
          <TouchableOpacity
            style={styles.globalSwapBanner}
            activeOpacity={0.9}
            onPress={() => {
              setIncomingSwapBanner(null);
              setIsInChat(false);
              setCurrentTab('swaps');
            }}
          >
            <View style={styles.globalSwapBannerIcon}>
              <Ionicons name="swap-horizontal" size={18} color="#0c0822" />
            </View>
            <View style={{ flex: 1, marginHorizontal: 10 }}>
              <Text style={styles.globalSwapBannerTitle} numberOfLines={1}>
                Ajakan Swap Baru dari {incomingSwapBanner.sender}!
              </Text>
              <Text style={styles.globalSwapBannerSub} numberOfLines={1}>
                Ingin belajar {incomingSwapBanner.skill} • Ketuk untuk konfirmasi
              </Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#2fd8a0" />
          </TouchableOpacity>
        )}
        {/* Main Screen Body */}
        <View style={styles.screenContainer}>{renderScreen()}</View>

        {/* Studio-Grade Floating Dock Bottom Navigation (Hidden inside active chat room for max typing space) */}
        {(!isInChat || currentTab !== 'swaps') && (
          <View
            style={[
              styles.bottomBarContainer,
              { paddingBottom: Math.max(insets.bottom, 10) },
            ]}
          >
            <View style={styles.bottomBar}>
              {tabs.map((tab) => {
                const isActive = currentTab === tab.key;
                return (
                  <TouchableOpacity
                    key={tab.key}
                    style={[styles.tabBtn, isActive && styles.tabBtnActive]}
                    activeOpacity={0.75}
                    onPress={() => {
                      setIsInChat(false);
                      setCurrentTab(tab.key);
                    }}
                  >
                    {isActive && <View style={styles.activeGlowLine} />}
                    <TabGlyph
                      type={tab.type}
                      active={isActive}
                      badgeCount={tab.key === 'swaps' ? (unreadChatCount + pendingSwapsCount) : 0}
                    />
                    <Text
                      numberOfLines={1}
                      style={[
                        styles.tabLabel,
                        isCompactScreen && { fontSize: 9 },
                        isActive && styles.tabLabelActive,
                      ]}
                    >
                      {tab.label}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </View>
          </View>
        )}
      </View>

      {/* Global Level-Up Celebration Animation Modal */}
      <Modal
        transparent
        visible={Boolean(levelUpModalData)}
        animationType="fade"
        onRequestClose={() => setLevelUpModalData(null)}
      >
        <View style={styles.lvlUpOverlay}>
          <Animated.View
            style={[
              styles.lvlUpCard,
              {
                opacity: levelUpOpacity,
                transform: [{ scale: levelUpScale }],
              },
            ]}
          >
            <View style={styles.lvlUpRing}>
              <Ionicons name="star" size={20} color="#fde047" />
              <Text style={styles.lvlUpNum}>{levelUpModalData?.new_level || 2}</Text>
            </View>
            <View style={styles.lvlUpPill}>
              <Text style={styles.lvlUpPillText}>LEVEL UP! NAIK TINGKAT</Text>
            </View>
            <Text style={styles.lvlUpTitle}>
              {levelUpModalData?.title || `Selamat Naik ke Level ${levelUpModalData?.new_level || 2}!`}
            </Text>
            <Text style={styles.lvlUpDesc}>
              {levelUpModalData?.body || 'Pencapaianmu luar biasa! Kamu naik level dan memperoleh tambahan bonus XP.'}
            </Text>
            <View style={styles.lvlUpBonusPill}>
              <Ionicons name="flash" size={16} color="#f5b942" style={{ marginRight: 6 }} />
              <Text style={styles.lvlUpBonusText}>
                +{levelUpModalData?.bonus_xp || 50} XP Bonus Naik Level
              </Text>
            </View>
            <TouchableOpacity
              style={styles.lvlUpCtaBtn}
              activeOpacity={0.85}
              onPress={async () => {
                const nid = levelUpModalData?.notification_id;
                setLevelUpModalData(null);
                if (nid) {
                  await apiService.markNotificationRead(nid).catch(() => {});
                }
              }}
            >
              <Text style={styles.lvlUpCtaText}>Keren! Lanjutkan</Text>
            </TouchableOpacity>
          </Animated.View>
        </View>
      </Modal>

      {/* Global Incoming Video Call Modal (Active on ALL tabs) */}
      <Modal
        animationType="fade"
        transparent={true}
        visible={Boolean(incomingCallSession) && !activeVideoCall}
        onRequestClose={handleRejectGlobalIncomingCall}
      >
        <View style={styles.incomingCallOverlay}>
          <View style={styles.incomingCallCard}>
            <View style={styles.incomingAvatarRing}>
              <Image
                source={{
                  uri:
                    incomingCallSession?.caller?.avatar ||
                    'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200',
                }}
                style={styles.incomingAvatarImg}
              />
            </View>
            <Text style={styles.incomingCallerTitle}>
              {incomingCallSession?.caller?.name || 'Rekan SkillSwap'}
            </Text>
            <Text style={styles.incomingCallSub}>Panggilan Video Masuk 📹</Text>
            <View style={styles.incomingActionsRow}>
              <TouchableOpacity
                style={styles.incomingRejectBtn}
                onPress={handleRejectGlobalIncomingCall}
                activeOpacity={0.8}
              >
                <Ionicons name="close" size={26} color="#ffffff" />
                <Text style={styles.incomingBtnLabel}>Tolak</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.incomingAcceptBtn}
                onPress={handleAcceptGlobalIncomingCall}
                activeOpacity={0.8}
              >
                <Ionicons name="videocam" size={26} color="#ffffff" />
                <Text style={styles.incomingBtnLabel}>Terima</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

      {/* Global Real WebRTC Video Call Modal */}
      <VideoCallModal
        visible={Boolean(activeVideoCall)}
        callSessionId={activeVideoCall?.callId || null}
        roomUrl={activeVideoCall?.roomUrl || null}
        partnerName={activeVideoCall?.partnerName || 'Mitra'}
        onClose={() => {
          setActiveVideoCall(null);
          setCallRefreshKey((prev) => prev + 1);
        }}
      />
    </SafeAreaView>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <AppContent />
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  container: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  screenContainer: {
    flex: 1,
  },
  bottomBarContainer: {
    backgroundColor: '#0a0d1d',
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.06)',
    paddingBottom: 10,
    paddingTop: 6,
  },
  bottomBar: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    alignItems: 'center',
    paddingHorizontal: 8,
  },
  tabBtn: {
    alignItems: 'center',
    justifyContent: 'center',
    flex: 1,
    paddingVertical: 6,
    borderRadius: 14,
    position: 'relative',
  },
  tabBtnActive: {
    backgroundColor: 'rgba(139, 92, 246, 0.12)',
  },
  activeGlowLine: {
    position: 'absolute',
    top: -6,
    width: 20,
    height: 3,
    borderRadius: 2,
    backgroundColor: '#8b5cf6',
  },
  glyphWrap: {
    height: 24,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 2,
    position: 'relative',
  },
  tabUnreadBadge: {
    position: 'absolute',
    top: -4,
    right: -12,
    backgroundColor: '#ec4899',
    borderRadius: 9,
    minWidth: 17,
    height: 17,
    paddingHorizontal: 4,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1.5,
    borderColor: '#0a0d1d',
  },
  tabUnreadBadgeText: {
    color: '#ffffff',
    fontSize: 9,
    fontWeight: '900',
  },
  tabLabel: {
    color: '#64748b',
    fontSize: 10,
    fontWeight: '600',
    letterSpacing: 0.2,
  },
  tabLabelActive: {
    color: '#c4b5fd',
    fontWeight: '800',
  },
  lvlUpOverlay: {
    flex: 1,
    backgroundColor: 'rgba(8, 5, 24, 0.85)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 22,
  },
  lvlUpCard: {
    width: '100%',
    maxWidth: 360,
    backgroundColor: '#191344',
    borderWidth: 1.5,
    borderColor: 'rgba(124, 92, 255, 0.65)',
    borderRadius: 24,
    padding: 24,
    alignItems: 'center',
  },
  lvlUpRing: {
    width: 92,
    height: 92,
    borderRadius: 46,
    backgroundColor: '#7c5cff',
    borderWidth: 4,
    borderColor: '#f5b942',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 14,
  },
  lvlUpNum: { color: '#ffffff', fontSize: 32, fontWeight: '900', lineHeight: 34 },
  lvlUpPill: {
    backgroundColor: 'rgba(47, 216, 160, 0.16)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.45)',
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 4,
    marginBottom: 10,
  },
  lvlUpPillText: { color: '#2fd8a0', fontSize: 10.5, fontWeight: '900', letterSpacing: 0.7 },
  lvlUpTitle: { color: '#ffffff', fontSize: 20, fontWeight: '900', textAlign: 'center', marginBottom: 6 },
  lvlUpDesc: { color: '#c4b5fd', fontSize: 12.5, lineHeight: 18, textAlign: 'center', marginBottom: 14 },
  lvlUpBonusPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 185, 66, 0.16)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.45)',
    borderRadius: 999,
    paddingHorizontal: 14,
    paddingVertical: 8,
    marginBottom: 18,
  },
  lvlUpBonusText: { color: '#fcd34d', fontWeight: '900', fontSize: 13.5 },
  lvlUpCtaBtn: {
    width: '100%',
    backgroundColor: '#2fd8a0',
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: 'center',
  },
  lvlUpCtaText: { color: '#091318', fontWeight: '900', fontSize: 14.5 },
  globalSwapBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#191344',
    borderWidth: 1.5,
    borderColor: '#2fd8a0',
    borderRadius: 14,
    marginHorizontal: 12,
    marginTop: 6,
    marginBottom: 4,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  globalSwapBannerIcon: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: '#2fd8a0',
    justifyContent: 'center',
    alignItems: 'center',
  },
  globalSwapBannerTitle: { color: '#ffffff', fontSize: 12.5, fontWeight: '800' },
  globalSwapBannerSub: { color: '#a5f3fc', fontSize: 11, marginTop: 1 },
  incomingCallOverlay: {
    flex: 1,
    backgroundColor: 'rgba(8, 4, 20, 0.88)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },
  incomingCallCard: {
    width: '100%',
    maxWidth: 340,
    backgroundColor: '#191344',
    borderWidth: 1.5,
    borderColor: 'rgba(124, 92, 255, 0.65)',
    borderRadius: 24,
    padding: 24,
    alignItems: 'center',
  },
  incomingAvatarRing: {
    width: 96,
    height: 96,
    borderRadius: 48,
    padding: 3,
    borderWidth: 2.5,
    borderColor: '#2fd8a0',
    marginBottom: 14,
  },
  incomingAvatarImg: {
    width: '100%',
    height: '100%',
    borderRadius: 45,
  },
  incomingCallerTitle: {
    color: '#ffffff',
    fontSize: 20,
    fontWeight: '800',
    textAlign: 'center',
  },
  incomingCallSub: {
    color: '#2fd8a0',
    fontSize: 13.5,
    fontWeight: '700',
    marginTop: 4,
    marginBottom: 22,
  },
  incomingActionsRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 28,
  },
  incomingRejectBtn: {
    width: 68,
    height: 68,
    borderRadius: 34,
    backgroundColor: '#ef4444',
    justifyContent: 'center',
    alignItems: 'center',
  },
  incomingAcceptBtn: {
    width: 68,
    height: 68,
    borderRadius: 34,
    backgroundColor: '#10b981',
    justifyContent: 'center',
    alignItems: 'center',
  },
  incomingBtnLabel: {
    color: '#ffffff',
    fontSize: 10.5,
    fontWeight: '800',
    marginTop: 2,
  },
});

import React, { useState, useEffect, useRef } from 'react';
import {
  StyleSheet,
  View,
  Text,
  TouchableOpacity,
  Platform,
  Alert,
  LogBox,
  AppState,
  Modal,
  Animated,
} from 'react-native';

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

export default function App() {
  const [currentTab, setCurrentTab] = useState('home');
  // Inisialisasi: Jika sudah ada sesi tersimpan, langsung masuk ke app. Jika belum, tampilkan Landing Page.
  const [authMode, setAuthMode] = useState(currentUser ? null : 'landing'); // 'landing' | 'login' | 'register' | 'verify' | null
  const [verifyEmail, setVerifyEmail] = useState('');
  const [user, setUser] = useState(currentUser);
  const [isInChat, setIsInChat] = useState(false);
  const [unreadChatCount, setUnreadChatCount] = useState(0);
  const [levelUpModalData, setLevelUpModalData] = useState(null);
  const levelUpScale = useRef(new Animated.Value(0.65)).current;
  const levelUpOpacity = useRef(new Animated.Value(0)).current;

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
        if (isMounted && notifRes && Array.isArray(notifRes.data)) {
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

  useEffect(() => {
    let isMounted = true;

    // Muat sesi tersimpan dari AsyncStorage / localStorage
    loadStoredSession().then((session) => {
      if (isMounted && session && session.user) {
        setUser({ ...session.user });
        setAuthMode(null);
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
      <View style={styles.safeArea}>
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
      </View>
    );
  }

  if (authMode === 'login') {
    return (
      <View style={styles.safeArea}>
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
      </View>
    );
  }

  if (authMode === 'register') {
    return (
      <View style={styles.safeArea}>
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
      </View>
    );
  }

  if (authMode === 'verify') {
    return (
      <View style={styles.safeArea}>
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
      </View>
    );
  }

  return (
    <View style={styles.safeArea}>
      <StatusBar style="light" />
      <View style={styles.container}>
        {/* Main Screen Body (Top bar with 'pro', 'masuk', 'pindah akun' completely removed) */}
        <View style={styles.screenContainer}>{renderScreen()}</View>

        {/* Studio-Grade Floating Dock Bottom Navigation (Hidden inside active chat room for max typing space) */}
        {(!isInChat || currentTab !== 'swaps') && (
          <View style={styles.bottomBarContainer}>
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
                      badgeCount={tab.key === 'swaps' ? unreadChatCount : 0}
                    />
                    <Text
                      style={[
                        styles.tabLabel,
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
    </View>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: '#0c0822',
    paddingTop: Platform.OS === 'android' ? 28 : 0,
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
    paddingBottom: Platform.OS === 'ios' ? 24 : 10,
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
});

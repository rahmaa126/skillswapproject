import React, { useState, useEffect } from 'react';
import {
  StyleSheet,
  View,
  Text,
  TouchableOpacity,
  SafeAreaView,
  Platform,
  Alert,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';

import {
  currentUser,
  subscribeUserChange,
  switchUser,
  REGISTERED_USERS,
  loadStoredSession,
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
const TabGlyph = ({ type, active }) => {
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
      <SafeAreaView style={styles.safeArea}>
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
      <SafeAreaView style={styles.safeArea}>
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
      <SafeAreaView style={styles.safeArea}>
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
      <SafeAreaView style={styles.safeArea}>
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
    <SafeAreaView style={styles.safeArea}>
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
                    <TabGlyph type={tab.type} active={isActive} />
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
    </SafeAreaView>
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
});

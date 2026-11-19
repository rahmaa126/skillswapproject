import React, { useState } from 'react';
import {
  StyleSheet,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  Image,
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  Alert,
} from 'react-native';
import { apiService, REGISTERED_USERS } from '../config/api';

export default function LoginScreen({
  onLoginSuccess,
  onNavigateToRegister,
  onContinueAsGuest,
}) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [rememberMe, setRememberMe] = useState(true);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');

  const handleLogin = async (loginEmail = email, loginPass = password) => {
    setErrorMessage('');
    setSuccessMessage('');

    if (!loginEmail.trim()) {
      setErrorMessage('Alamat email wajib diisi.');
      return;
    }
    if (!loginPass.trim()) {
      setErrorMessage('Kata sandi wajib diisi.');
      return;
    }

    setIsLoading(true);
    try {
      const res = await apiService.login(loginEmail.trim(), loginPass);
      setIsLoading(false);

      if (res && res.success) {
        setSuccessMessage(res.message || 'Login berhasil!');
        setTimeout(() => {
          if (onLoginSuccess) {
            onLoginSuccess(res.user);
          }
        }, 500);
      } else {
        const errorText =
          res?.errors?.email?.[0] ||
          res?.message ||
          'Email atau kata sandi tidak cocok.';
        setErrorMessage(errorText);
      }
    } catch (err) {
      setIsLoading(false);
      setErrorMessage('Terjadi kendala saat menghubungi server.');
    }
  };

  const handleQuickDemoLogin = (user) => {
    setEmail(user.email);
    setPassword(user.password || 'password');
    handleLogin(user.email, user.password || 'password');
  };

  return (
    <KeyboardAvoidingView
      style={styles.keyboardContainer}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView
        contentContainerStyle={styles.scrollContent}
        keyboardShouldPersistTaps="handled"
      >
        {/* Ambient Glow Circles */}
        <View style={styles.ambientGlowTop} />
        <View style={styles.ambientGlowBottom} />

        {/* Main Glassmorphic Auth Card */}
        <View style={styles.authCard}>
          {/* Brand Header */}
          <View style={styles.brandHeader}>
            <Image
              source={require('../../assets/logo-light.png')}
              style={styles.brandLogo}
            />
            <Text style={styles.brandTitle}>
              Skill<Text style={styles.brandTitleHighlight}>Swap</Text>
            </Text>
            <Text style={styles.brandSubtitle}>
              Masuk untuk melanjutkan barter skill &amp; duel soal 1v1.
            </Text>
          </View>

          {/* Error Alert Box */}
          {errorMessage !== '' && (
            <View style={styles.alertError}>
              <Text style={styles.alertErrorIcon}>⚠️</Text>
              <Text style={styles.alertErrorText}>{errorMessage}</Text>
            </View>
          )}

          {/* Success Alert Box */}
          {successMessage !== '' && (
            <View style={styles.alertSuccess}>
              <Text style={styles.alertSuccessIcon}>✓</Text>
              <Text style={styles.alertSuccessText}>{successMessage}</Text>
            </View>
          )}

          {/* Email Input Field */}
          <View style={styles.formGroup}>
            <Text style={styles.formLabel}>ALAMAT EMAIL</Text>
            <View style={styles.inputWrapper}>
              <Text style={styles.inputIconLeft}>✉️</Text>
              <TextInput
                style={styles.formControl}
                placeholder="nama@example.com"
                placeholderTextColor="#555075"
                keyboardType="email-address"
                autoCapitalize="none"
                autoCorrect={false}
                value={email}
                onChangeText={(val) => {
                  setEmail(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
            </View>
          </View>

          {/* Password Input Field */}
          <View style={styles.formGroup}>
            <Text style={styles.formLabel}>KATA SANDI</Text>
            <View style={styles.inputWrapper}>
              <Text style={styles.inputIconLeft}>🔒</Text>
              <TextInput
                style={[styles.formControl, { paddingRight: 48 }]}
                placeholder="••••••••"
                placeholderTextColor="#555075"
                secureTextEntry={!showPassword}
                autoCapitalize="none"
                value={password}
                onChangeText={(val) => {
                  setPassword(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
              <TouchableOpacity
                style={styles.btnToggleEye}
                onPress={() => setShowPassword(!showPassword)}
                activeOpacity={0.7}
              >
                <Text style={styles.eyeIcon}>{showPassword ? '🙈' : '👁️'}</Text>
              </TouchableOpacity>
            </View>
          </View>

          {/* Remember Me Option */}
          <View style={styles.rememberRow}>
            <TouchableOpacity
              style={styles.rememberLabel}
              activeOpacity={0.8}
              onPress={() => setRememberMe(!rememberMe)}
            >
              <View
                style={[
                  styles.checkboxBox,
                  rememberMe && styles.checkboxBoxActive,
                ]}
              >
                {rememberMe && <Text style={styles.checkMark}>✓</Text>}
              </View>
              <Text style={styles.rememberText}>Ingat Saya</Text>
            </TouchableOpacity>

            <TouchableOpacity
              activeOpacity={0.7}
              onPress={() =>
                Alert.alert(
                  'Bantuan Kata Sandi',
                  'Gunakan akun uji coba Rahma / Wati atau hubungi administrator untuk mereset kata sandi.'
                )
              }
            >
              <Text style={styles.forgotLink}>Lupa Sandi?</Text>
            </TouchableOpacity>
          </View>

          {/* Submit Button */}
          <TouchableOpacity
            style={styles.btnSubmit}
            activeOpacity={0.85}
            onPress={() => handleLogin()}
            disabled={isLoading}
          >
            {isLoading ? (
              <ActivityIndicator color="#ffffff" size="small" />
            ) : (
              <View style={styles.btnSubmitContent}>
                <Text style={styles.btnSubmitText}>Masuk Sekarang</Text>
                <Text style={styles.btnSubmitIcon}>➔</Text>
              </View>
            )}
          </TouchableOpacity>

          {/* QUICK DEMO USERS (Untuk kemudahan pengujian di Expo Go) */}
          <View style={styles.demoSection}>
            <Text style={styles.demoTitle}>⚡ MASUK CEPAT (AKUN UJI COBA)</Text>
            <View style={styles.demoRow}>
              {REGISTERED_USERS.map((u) => (
                <TouchableOpacity
                  key={u.id}
                  style={styles.demoChip}
                  onPress={() => handleQuickDemoLogin(u)}
                  activeOpacity={0.75}
                >
                  <Image source={{ uri: u.avatar }} style={styles.demoAvatar} />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.demoName}>{u.name}</Text>
                    <Text style={styles.demoRole}>
                      {u.teachSkills?.[0] || 'Member'}
                    </Text>
                  </View>
                  <Text style={styles.demoBadge}>Pilih</Text>
                </TouchableOpacity>
              ))}
            </View>
          </View>

          {/* Auth Footer Links */}
          <View style={styles.authFooter}>
            <Text style={styles.footerText}>
              Belum punya akun?{' '}
              <Text
                style={styles.footerLink}
                onPress={onNavigateToRegister}
              >
                Daftar Akun Gratis
              </Text>
            </Text>

            {onContinueAsGuest && (
              <TouchableOpacity
                style={styles.guestLinkWrap}
                onPress={onContinueAsGuest}
                activeOpacity={0.7}
              >
                <Text style={styles.guestLinkText}>
                  Lewati &amp; Lanjut Mode Tamu ➔
                </Text>
              </TouchableOpacity>
            )}
          </View>
        </View>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  keyboardContainer: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  scrollContent: {
    flexGrow: 1,
    justifyContent: 'center',
    alignItems: 'center',
    paddingHorizontal: 20,
    paddingVertical: 40,
    position: 'relative',
  },
  ambientGlowTop: {
    position: 'absolute',
    top: 30,
    left: '10%',
    width: 250,
    height: 250,
    borderRadius: 125,
    backgroundColor: 'rgba(124, 92, 255, 0.16)',
    filter: 'blur(50px)',
  },
  ambientGlowBottom: {
    position: 'absolute',
    bottom: 40,
    right: '10%',
    width: 240,
    height: 240,
    borderRadius: 120,
    backgroundColor: 'rgba(236, 72, 153, 0.12)',
    filter: 'blur(50px)',
  },
  authCard: {
    width: '100%',
    maxWidth: 440,
    backgroundColor: 'rgba(21, 16, 58, 0.92)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.28)',
    borderRadius: 24,
    padding: 24,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.2,
    shadowRadius: 24,
    elevation: 8,
  },
  brandHeader: {
    alignItems: 'center',
    marginBottom: 24,
  },
  brandLogo: {
    width: 48,
    height: 48,
    resizeMode: 'contain',
    marginBottom: 10,
  },
  brandTitle: {
    fontSize: 26,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.5,
  },
  brandTitleHighlight: {
    color: '#7c5cff',
  },
  brandSubtitle: {
    color: '#8e8bb3',
    fontSize: 13,
    textAlign: 'center',
    marginTop: 6,
    lineHeight: 18,
  },
  alertError: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 92, 122, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(255, 92, 122, 0.35)',
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
    marginBottom: 16,
    gap: 8,
  },
  alertErrorIcon: {
    fontSize: 14,
  },
  alertErrorText: {
    color: '#ff5c7a',
    fontSize: 12,
    fontWeight: '600',
    flex: 1,
  },
  alertSuccess: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
    marginBottom: 16,
    gap: 8,
  },
  alertSuccessIcon: {
    color: '#2fd8a0',
    fontSize: 14,
    fontWeight: '900',
  },
  alertSuccessText: {
    color: '#2fd8a0',
    fontSize: 12,
    fontWeight: '600',
    flex: 1,
  },
  formGroup: {
    marginBottom: 16,
  },
  formLabel: {
    color: '#8e8bb3',
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.8,
    marginBottom: 6,
  },
  inputWrapper: {
    position: 'relative',
    justifyContent: 'center',
  },
  inputIconLeft: {
    position: 'absolute',
    left: 14,
    zIndex: 2,
    fontSize: 15,
  },
  formControl: {
    backgroundColor: '#0d0928',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    borderRadius: 12,
    paddingVertical: 12,
    paddingLeft: 44,
    paddingRight: 16,
    color: '#ffffff',
    fontSize: 14,
  },
  btnToggleEye: {
    position: 'absolute',
    right: 12,
    padding: 6,
    zIndex: 2,
  },
  eyeIcon: {
    fontSize: 16,
  },
  rememberRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 20,
  },
  rememberLabel: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  checkboxBox: {
    width: 18,
    height: 18,
    borderRadius: 5,
    borderWidth: 1.5,
    borderColor: 'rgba(255, 255, 255, 0.25)',
    backgroundColor: '#0d0928',
    justifyContent: 'center',
    alignItems: 'center',
  },
  checkboxBoxActive: {
    borderColor: '#7c5cff',
    backgroundColor: '#7c5cff',
  },
  checkMark: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '900',
  },
  rememberText: {
    color: '#8e8bb3',
    fontSize: 12,
  },
  forgotLink: {
    color: '#a78bfa',
    fontSize: 12,
    fontWeight: '600',
  },
  btnSubmit: {
    backgroundColor: '#7c5cff',
    borderRadius: 999,
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.4,
    shadowRadius: 16,
    elevation: 6,
  },
  btnSubmitContent: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  btnSubmitText: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  btnSubmitIcon: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '900',
  },
  demoSection: {
    marginTop: 22,
    paddingTop: 18,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.08)',
  },
  demoTitle: {
    color: '#6c6794',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.8,
    marginBottom: 10,
  },
  demoRow: {
    gap: 8,
  },
  demoChip: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.2)',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 12,
  },
  demoAvatar: {
    width: 32,
    height: 32,
    borderRadius: 16,
    marginRight: 10,
    borderWidth: 1,
    borderColor: '#7c5cff',
  },
  demoName: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '700',
  },
  demoRole: {
    color: '#8e8bb3',
    fontSize: 10,
  },
  demoBadge: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    color: '#c7d2fe',
    fontSize: 10,
    fontWeight: '700',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  authFooter: {
    marginTop: 20,
    alignItems: 'center',
  },
  footerText: {
    color: '#8e8bb3',
    fontSize: 12,
  },
  footerLink: {
    color: '#d1c4ff',
    fontWeight: '800',
    textDecorationLine: 'underline',
  },
  guestLinkWrap: {
    marginTop: 12,
    paddingVertical: 4,
  },
  guestLinkText: {
    color: '#6c6794',
    fontSize: 11,
    fontWeight: '600',
  },
});


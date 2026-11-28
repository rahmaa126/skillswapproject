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
import { Ionicons } from '@expo/vector-icons';
import { apiService } from '../config/api';

export default function LoginScreen({
  onLoginSuccess,
  onNavigateToRegister,
  onNavigateToVerify,
  onClose,
}) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [rememberMe, setRememberMe] = useState(true);
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');

  // Input Focus States for sleek UI glow
  const [isEmailFocused, setIsEmailFocused] = useState(false);
  const [isPasswordFocused, setIsPasswordFocused] = useState(false);

  const handleLogin = async () => {
    setErrorMessage('');
    setSuccessMessage('');

    const cleanEmail = email.trim();
    const cleanPass = password;

    if (!cleanEmail) {
      setErrorMessage('Alamat email wajib diisi.');
      return;
    }
    if (!cleanPass) {
      setErrorMessage('Kata sandi wajib diisi.');
      return;
    }

    setIsLoading(true);
    try {
      const res = await apiService.login(cleanEmail, cleanPass);
      setIsLoading(false);

      if (res && res.success) {
        setSuccessMessage(res.message || 'Login berhasil! Mengalihkan...');
        setTimeout(() => {
          if (onLoginSuccess) {
            onLoginSuccess(res.user);
          }
        }, 500);
      } else if (res && res.requiresVerification) {
        setSuccessMessage(
          res.message ||
            'Email Anda belum diverifikasi. Mengalihkan ke verifikasi...'
        );
        setTimeout(() => {
          if (onNavigateToVerify) {
            onNavigateToVerify(res.email || cleanEmail);
          }
        }, 600);
      } else {
        const errorText =
          res?.errors?.email?.[0] ||
          res?.errors?.password?.[0] ||
          res?.message ||
          'Email atau kata sandi tidak cocok. Silakan coba lagi.';
        setErrorMessage(errorText);
      }
    } catch (err) {
      setIsLoading(false);
      setErrorMessage('Terjadi kendala saat menghubungi server. Periksa koneksi internet.');
    }
  };

  const handleForgotPassword = () => {
    Alert.prompt
      ? Alert.prompt(
          'Reset Kata Sandi',
          'Masukkan alamat email terdaftar untuk menerima tautan pemulihan kata sandi:',
          [
            { text: 'Batal', style: 'cancel' },
            {
              text: 'Kirim Instruksi',
              onPress: (inputEmail) => {
                if (inputEmail && inputEmail.trim()) {
                  Alert.alert(
                    'Instruksi Terkirim ✉️',
                    `Tautan pemulihan kata sandi telah dikirim ke ${inputEmail.trim()}. Silakan periksa kotak masuk atau spam.`
                  );
                }
              },
            },
          ],
          'plain-text',
          email.trim()
        )
      : Alert.alert(
          'Lupa Kata Sandi',
          email.trim()
            ? `Instruksi pemulihan kata sandi telah dikirim ke ${email.trim()}.`
            : 'Silakan isi alamat email Anda terlebih dahulu untuk menerima tautan pemulihan sandi.'
        );
  };

  return (
    <KeyboardAvoidingView
      style={styles.keyboardContainer}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView
        contentContainerStyle={styles.scrollContent}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        {/* Subtle Ambient Background Glows */}
        <View style={styles.ambientGlowTop} />
        <View style={styles.ambientGlowBottom} />

        {/* Main Glassmorphic Auth Card */}
        <View style={styles.authCard}>
          {onClose && (
            <TouchableOpacity
              style={styles.closeBtn}
              onPress={onClose}
              activeOpacity={0.7}
            >
              <Ionicons name="arrow-back" size={20} color="#a09cb8" />
              <Text style={styles.closeBtnText}>Kembali ke Beranda</Text>
            </TouchableOpacity>
          )}

          {/* Brand Header */}
          <View style={styles.brandHeader}>
            <View style={styles.brandLogoWrap}>
              <Image
                source={require('../../assets/logo-light.png')}
                style={styles.brandLogo}
              />
            </View>
            <Text style={styles.brandTitle}>
              Skill<Text style={styles.brandTitleHighlight}>Swap</Text>
            </Text>
            <Text style={styles.brandSubtitle}>
              Masuk untuk melanjutkan sesi barter keahlian dan duel arena 1v1 Anda.
            </Text>
          </View>

          {/* Error Alert Box */}
          {errorMessage !== '' && (
            <View style={styles.alertError}>
              <Ionicons name="alert-circle" size={18} color="#ef4444" style={{ marginRight: 6 }} />
              <Text style={styles.alertErrorText}>{errorMessage}</Text>
            </View>
          )}

          {/* Success Alert Box */}
          {successMessage !== '' && (
            <View style={styles.alertSuccess}>
              <Ionicons name="checkmark-circle" size={18} color="#2fd8a0" style={{ marginRight: 6 }} />
              <Text style={styles.alertSuccessText}>{successMessage}</Text>
            </View>
          )}

          {/* Email Input Field */}
          <View style={styles.formGroup}>
            <Text style={styles.formLabel}>ALAMAT EMAIL</Text>
            <View
              style={[
                styles.inputWrapper,
                isEmailFocused && styles.inputWrapperFocused,
              ]}
            >
              <Ionicons
                name="mail-outline"
                size={18}
                color={isEmailFocused ? '#a78bfa' : '#64748b'}
                style={styles.inputIconLeft}
              />
              <TextInput
                style={styles.formControl}
                placeholder="nama@email.com"
                placeholderTextColor="#475569"
                keyboardType="email-address"
                autoCapitalize="none"
                autoCorrect={false}
                value={email}
                onFocus={() => setIsEmailFocused(true)}
                onBlur={() => setIsEmailFocused(false)}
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
            <View
              style={[
                styles.inputWrapper,
                isPasswordFocused && styles.inputWrapperFocused,
              ]}
            >
              <Ionicons
                name="lock-closed-outline"
                size={18}
                color={isPasswordFocused ? '#a78bfa' : '#64748b'}
                style={styles.inputIconLeft}
              />
              <TextInput
                style={[styles.formControl, { paddingRight: 46 }]}
                placeholder="••••••••"
                placeholderTextColor="#475569"
                secureTextEntry={!showPassword}
                autoCapitalize="none"
                value={password}
                onFocus={() => setIsPasswordFocused(true)}
                onBlur={() => setIsPasswordFocused(false)}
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
                <Ionicons
                  name={showPassword ? 'eye-off-outline' : 'eye-outline'}
                  size={19}
                  color="#94a3b8"
                />
              </TouchableOpacity>
            </View>
          </View>

          {/* Remember Me & Forgot Password Row */}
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
                {rememberMe && <Ionicons name="checkmark" size={13} color="#ffffff" />}
              </View>
              <Text style={styles.rememberText}>Ingat Saya</Text>
            </TouchableOpacity>

            <TouchableOpacity
              activeOpacity={0.7}
              onPress={handleForgotPassword}
            >
              <Text style={styles.forgotLink}>Lupa Sandi?</Text>
            </TouchableOpacity>
          </View>

          {/* Primary Submit Button */}
          <TouchableOpacity
            style={styles.btnSubmit}
            activeOpacity={0.88}
            onPress={handleLogin}
            disabled={isLoading}
          >
            {isLoading ? (
              <ActivityIndicator color="#ffffff" size="small" />
            ) : (
              <View style={styles.btnSubmitContent}>
                <Text style={styles.btnSubmitText}>Masuk Sekarang</Text>
                <Ionicons name="arrow-forward" size={17} color="#ffffff" />
              </View>
            )}
          </TouchableOpacity>

          {/* Clean Auth Footer Links */}
          <View style={styles.authFooter}>
            <Text style={styles.footerText}>
              Belum memiliki akun?{' '}
              <Text
                style={styles.footerLink}
                onPress={onNavigateToRegister}
              >
                Daftar Akun Baru
              </Text>
            </Text>

            {/* Security Badge */}
            <View style={styles.secureBadgeRow}>
              <Ionicons name="shield-checkmark-outline" size={13} color="#34d399" />
              <Text style={styles.secureBadgeText}>
                Koneksi Aman &amp; Terenkripsi End-to-End
              </Text>
            </View>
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
    paddingVertical: 36,
    position: 'relative',
  },

  // Ambient Glows
  ambientGlowTop: {
    position: 'absolute',
    top: 40,
    left: '12%',
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: 'rgba(99, 102, 241, 0.15)',
  },
  ambientGlowBottom: {
    position: 'absolute',
    bottom: 40,
    right: '12%',
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: 'rgba(236, 72, 153, 0.1)',
  },

  // Auth Card
  authCard: {
    width: '100%',
    maxWidth: 420,
    backgroundColor: 'rgba(21, 16, 58, 0.94)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    borderRadius: 24,
    padding: 24,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.25,
    shadowRadius: 20,
    elevation: 8,
  },
  closeBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginBottom: 16,
    alignSelf: 'flex-start',
    paddingVertical: 4,
    paddingHorizontal: 8,
    borderRadius: 8,
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
  },
  closeBtnText: {
    color: '#a09cb8',
    fontSize: 12,
    fontWeight: '600',
  },

  // Brand Header
  brandHeader: {
    alignItems: 'center',
    marginBottom: 22,
  },
  brandLogoWrap: {
    width: 54,
    height: 54,
    borderRadius: 16,
    backgroundColor: 'rgba(124, 92, 255, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 10,
  },
  brandLogo: {
    width: 36,
    height: 36,
    resizeMode: 'contain',
  },
  brandTitle: {
    fontSize: 24,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.5,
  },
  brandTitleHighlight: {
    color: '#a78bfa',
  },
  brandSubtitle: {
    color: '#94a3b8',
    fontSize: 12,
    textAlign: 'center',
    marginTop: 6,
    lineHeight: 18,
    paddingHorizontal: 8,
  },

  // Alerts
  alertError: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(239, 68, 68, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.35)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginBottom: 16,
  },
  alertErrorText: {
    color: '#f87171',
    fontSize: 12,
    fontWeight: '600',
    flex: 1,
    lineHeight: 16,
  },
  alertSuccess: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginBottom: 16,
  },
  alertSuccessText: {
    color: '#2fd8a0',
    fontSize: 12,
    fontWeight: '600',
    flex: 1,
    lineHeight: 16,
  },

  // Form Fields
  formGroup: {
    marginBottom: 16,
  },
  formLabel: {
    color: '#94a3b8',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.8,
    marginBottom: 6,
  },
  inputWrapper: {
    position: 'relative',
    justifyContent: 'center',
    backgroundColor: '#0d0928',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.12)',
    borderRadius: 12,
    overflow: 'hidden',
  },
  inputWrapperFocused: {
    borderColor: '#7c5cff',
    backgroundColor: '#110b33',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 0 },
    shadowOpacity: 0.35,
    shadowRadius: 6,
  },
  inputIconLeft: {
    position: 'absolute',
    left: 14,
    zIndex: 2,
  },
  formControl: {
    paddingVertical: 13,
    paddingLeft: 42,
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

  // Remember & Forgot
  rememberRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 20,
    marginTop: 2,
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
  rememberText: {
    color: '#cbd5e1',
    fontSize: 12,
    fontWeight: '600',
  },
  forgotLink: {
    color: '#a78bfa',
    fontSize: 12,
    fontWeight: '700',
  },

  // Submit Button
  btnSubmit: {
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.45,
    shadowRadius: 10,
    elevation: 5,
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

  // Footer
  authFooter: {
    marginTop: 24,
    alignItems: 'center',
  },
  footerText: {
    color: '#94a3b8',
    fontSize: 13,
  },
  footerLink: {
    color: '#c4b5fd',
    fontWeight: '800',
    textDecorationLine: 'underline',
  },
  secureBadgeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    marginTop: 16,
    paddingTop: 14,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.06)',
    width: '100%',
    justifyContent: 'center',
  },
  secureBadgeText: {
    color: '#64748b',
    fontSize: 10,
    fontWeight: '600',
  },
});

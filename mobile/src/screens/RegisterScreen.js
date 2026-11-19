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
import { apiService } from '../config/api';

export default function RegisterScreen({
  onRegisterSuccess,
  onNavigateToLogin,
  onContinueAsGuest,
}) {
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [location, setLocation] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);

  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');

  const handleRegister = async () => {
    setErrorMessage('');
    setSuccessMessage('');

    if (!name.trim()) {
      setErrorMessage('Nama lengkap wajib diisi.');
      return;
    }
    if (!email.trim()) {
      setErrorMessage('Alamat email wajib diisi.');
      return;
    }
    if (!email.includes('@') || !email.includes('.')) {
      setErrorMessage('Format alamat email tidak valid.');
      return;
    }
    if (!password) {
      setErrorMessage('Kata sandi wajib diisi.');
      return;
    }
    if (password.length < 6) {
      setErrorMessage('Kata sandi minimal harus 6 karakter.');
      return;
    }
    if (password !== passwordConfirmation) {
      setErrorMessage('Konfirmasi kata sandi tidak cocok.');
      return;
    }

    setIsLoading(true);
    try {
      const res = await apiService.register({
        name: name.trim(),
        email: email.trim(),
        location: location.trim() || 'Indonesia',
        password,
        bio: 'Pengguna baru SkillSwap Mobile.',
      });

      setIsLoading(false);

      if (res && res.success) {
        setSuccessMessage('Registrasi akun berhasil! Selamat datang di SkillSwap.');
        setTimeout(() => {
          if (onRegisterSuccess) {
            onRegisterSuccess(res.user);
          }
        }, 800);
      } else {
        const errorDetail =
          res?.errors?.email?.[0] ||
          res?.errors?.password?.[0] ||
          res?.errors?.name?.[0] ||
          res?.message ||
          'Gagal mendaftarkan akun. Silakan periksa kembali data Anda.';
        setErrorMessage(errorDetail);
      }
    } catch (err) {
      setIsLoading(false);
      setErrorMessage('Terjadi kendala saat menghubungi server.');
    }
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
            <Text style={styles.brandTitle}>Daftar Akun Baru</Text>
            <Text style={styles.brandSubtitle}>
              Gabung bersama komunitas barter skill dan mulai bertukar ilmu!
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

          {/* Full Name */}
          <View style={styles.formGroup}>
            <Text style={styles.formLabel}>NAMA LENGKAP</Text>
            <View style={styles.inputWrapper}>
              <Text style={styles.inputIconLeft}>👤</Text>
              <TextInput
                style={styles.formControl}
                placeholder="Contoh: Rian Hidayat"
                placeholderTextColor="#555075"
                autoCapitalize="words"
                value={name}
                onChangeText={(val) => {
                  setName(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
            </View>
          </View>

          {/* Email */}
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

          {/* Location */}
          <View style={styles.formGroup}>
            <Text style={styles.formLabel}>LOKASI / KOTA (OPSIONAL)</Text>
            <View style={styles.inputWrapper}>
              <Text style={styles.inputIconLeft}>📍</Text>
              <TextInput
                style={styles.formControl}
                placeholder="Contoh: Bandung, Indonesia"
                placeholderTextColor="#555075"
                value={location}
                onChangeText={(val) => {
                  setLocation(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
            </View>
          </View>

          {/* Password */}
          <View style={styles.formGroup}>
            <Text style={styles.formLabel}>KATA SANDI (MIN. 6 KARAKTER)</Text>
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

          {/* Password Confirmation */}
          <View style={styles.formGroup}>
            <Text style={styles.formLabel}>KONFIRMASI KATA SANDI</Text>
            <View style={styles.inputWrapper}>
              <Text style={styles.inputIconLeft}>🛡️</Text>
              <TextInput
                style={[styles.formControl, { paddingRight: 48 }]}
                placeholder="••••••••"
                placeholderTextColor="#555075"
                secureTextEntry={!showConfirmPassword}
                autoCapitalize="none"
                value={passwordConfirmation}
                onChangeText={(val) => {
                  setPasswordConfirmation(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
              <TouchableOpacity
                style={styles.btnToggleEye}
                onPress={() => setShowConfirmPassword(!showConfirmPassword)}
                activeOpacity={0.7}
              >
                <Text style={styles.eyeIcon}>
                  {showConfirmPassword ? '🙈' : '👁️'}
                </Text>
              </TouchableOpacity>
            </View>
          </View>

          {/* Submit Button */}
          <TouchableOpacity
            style={styles.btnSubmit}
            activeOpacity={0.85}
            onPress={handleRegister}
            disabled={isLoading}
          >
            {isLoading ? (
              <ActivityIndicator color="#ffffff" size="small" />
            ) : (
              <View style={styles.btnSubmitContent}>
                <Text style={styles.btnSubmitText}>Buat Akun Saya</Text>
                <Text style={styles.btnSubmitIcon}>✨</Text>
              </View>
            )}
          </TouchableOpacity>

          {/* Auth Footer Links */}
          <View style={styles.authFooter}>
            <Text style={styles.footerText}>
              Sudah punya akun?{' '}
              <Text style={styles.footerLink} onPress={onNavigateToLogin}>
                Masuk di sini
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
    paddingVertical: 36,
    position: 'relative',
  },
  ambientGlowTop: {
    position: 'absolute',
    top: 20,
    left: '12%',
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: 'rgba(124, 92, 255, 0.16)',
    filter: 'blur(50px)',
  },
  ambientGlowBottom: {
    position: 'absolute',
    bottom: 20,
    right: '12%',
    width: 250,
    height: 250,
    borderRadius: 125,
    backgroundColor: 'rgba(236, 72, 153, 0.14)',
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
    shadowColor: '#ec4899',
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.2,
    shadowRadius: 24,
    elevation: 8,
  },
  brandHeader: {
    alignItems: 'center',
    marginBottom: 20,
  },
  brandLogo: {
    width: 44,
    height: 44,
    resizeMode: 'contain',
    marginBottom: 8,
  },
  brandTitle: {
    fontSize: 24,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.5,
  },
  brandSubtitle: {
    color: '#8e8bb3',
    fontSize: 12,
    textAlign: 'center',
    marginTop: 4,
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
    marginBottom: 14,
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
    marginBottom: 14,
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
    marginBottom: 13,
  },
  formLabel: {
    color: '#8e8bb3',
    fontSize: 10.5,
    fontWeight: '800',
    letterSpacing: 0.8,
    marginBottom: 5,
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
    paddingVertical: 11,
    paddingLeft: 44,
    paddingRight: 16,
    color: '#ffffff',
    fontSize: 13.5,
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
  btnSubmit: {
    backgroundColor: '#7c5cff',
    borderRadius: 999,
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 8,
    shadowColor: '#ec4899',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.35,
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
  },
  authFooter: {
    marginTop: 18,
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


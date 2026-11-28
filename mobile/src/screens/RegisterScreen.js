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
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { apiService } from '../config/api';

export default function RegisterScreen({
  onRegisterSuccess,
  onNavigateToLogin,
  onNavigateToVerify,
  onClose,
}) {
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [location, setLocation] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);

  // Focus states for glowing input fields
  const [focusedField, setFocusedField] = useState(null);

  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');

  const handleRegister = async () => {
    setErrorMessage('');
    setSuccessMessage('');

    const cleanName = name.trim();
    const cleanEmail = email.trim();
    const cleanLocation = location.trim();
    const cleanPassword = password;
    const cleanConfirm = passwordConfirmation;

    // Validasi Semua Input Wajib Diisi
    if (!cleanName) {
      setErrorMessage('Nama lengkap wajib diisi.');
      return;
    }
    if (!cleanEmail) {
      setErrorMessage('Alamat email wajib diisi.');
      return;
    }
    if (!cleanEmail.includes('@') || !cleanEmail.includes('.')) {
      setErrorMessage('Format alamat email tidak valid.');
      return;
    }
    if (!cleanLocation) {
      setErrorMessage('Kota atau domisili wajib diisi.');
      return;
    }
    if (!cleanPassword) {
      setErrorMessage('Kata sandi wajib diisi.');
      return;
    }
    if (cleanPassword.length < 6) {
      setErrorMessage('Kata sandi minimal harus 6 karakter.');
      return;
    }
    if (!cleanConfirm) {
      setErrorMessage('Konfirmasi kata sandi wajib diisi.');
      return;
    }
    if (cleanPassword !== cleanConfirm) {
      setErrorMessage('Konfirmasi kata sandi tidak cocok.');
      return;
    }

    setIsLoading(true);
    try {
      const res = await apiService.register({
        name: cleanName,
        email: cleanEmail,
        location: cleanLocation,
        password: cleanPassword,
        bio: 'Pengguna baru SkillSwap Mobile.',
      });

      setIsLoading(false);

      if (res && res.success) {
        if (res.requiresVerification) {
          setSuccessMessage(
            res.message ||
              'Kode verifikasi 6 digit telah dikirimkan ke email Anda!'
          );
          setTimeout(() => {
            if (onNavigateToVerify) {
              onNavigateToVerify(res.email || cleanEmail);
            }
          }, 600);
          return;
        }

        setSuccessMessage('Registrasi akun berhasil! Mengalihkan ke dashboard...');
        setTimeout(() => {
          if (onRegisterSuccess) {
            onRegisterSuccess(res.user);
          }
        }, 600);
      } else {
        const errorDetail =
          res?.errors?.email?.[0] ||
          res?.errors?.password?.[0] ||
          res?.errors?.name?.[0] ||
          res?.errors?.location?.[0] ||
          res?.message ||
          'Gagal mendaftarkan akun. Silakan periksa kembali data Anda.';
        setErrorMessage(errorDetail);
      }
    } catch (err) {
      setIsLoading(false);
      setErrorMessage('Terjadi kendala saat menghubungi server. Periksa koneksi internet Anda.');
    }
  };

  const isPasswordMatch =
    password.length >= 6 &&
    passwordConfirmation.length > 0 &&
    password === passwordConfirmation;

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
        {/* Ambient Glows */}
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
            <Text style={styles.brandTitle}>Daftar Akun Baru</Text>
            <Text style={styles.brandSubtitle}>
              Lengkapi data di bawah ini untuk memulai barter keahlian dan duel 1v1.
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

          {/* Full Name Field */}
          <View style={styles.formGroup}>
            <View style={styles.labelRow}>
              <Text style={styles.formLabel}>NAMA LENGKAP</Text>
              <Text style={styles.requiredStar}>*</Text>
            </View>
            <View
              style={[
                styles.inputWrapper,
                focusedField === 'name' && styles.inputWrapperFocused,
              ]}
            >
              <Ionicons
                name="person-outline"
                size={18}
                color={focusedField === 'name' ? '#a78bfa' : '#64748b'}
                style={styles.inputIconLeft}
              />
              <TextInput
                style={styles.formControl}
                placeholder="Nama Lengkap Anda"
                placeholderTextColor="#475569"
                autoCapitalize="words"
                value={name}
                onFocus={() => setFocusedField('name')}
                onBlur={() => setFocusedField(null)}
                onChangeText={(val) => {
                  setName(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
            </View>
          </View>

          {/* Email Field */}
          <View style={styles.formGroup}>
            <View style={styles.labelRow}>
              <Text style={styles.formLabel}>ALAMAT EMAIL</Text>
              <Text style={styles.requiredStar}>*</Text>
            </View>
            <View
              style={[
                styles.inputWrapper,
                focusedField === 'email' && styles.inputWrapperFocused,
              ]}
            >
              <Ionicons
                name="mail-outline"
                size={18}
                color={focusedField === 'email' ? '#a78bfa' : '#64748b'}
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
                onFocus={() => setFocusedField('email')}
                onBlur={() => setFocusedField(null)}
                onChangeText={(val) => {
                  setEmail(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
            </View>
          </View>

          {/* Location Field (Wajib Diisi) */}
          <View style={styles.formGroup}>
            <View style={styles.labelRow}>
              <Text style={styles.formLabel}>KOTA / DOMISILI</Text>
              <Text style={styles.requiredStar}>*</Text>
            </View>
            <View
              style={[
                styles.inputWrapper,
                focusedField === 'location' && styles.inputWrapperFocused,
              ]}
            >
              <Ionicons
                name="location-outline"
                size={18}
                color={focusedField === 'location' ? '#a78bfa' : '#64748b'}
                style={styles.inputIconLeft}
              />
              <TextInput
                style={styles.formControl}
                placeholder="Contoh: Jakarta, Bandung, Surabaya"
                placeholderTextColor="#475569"
                value={location}
                onFocus={() => setFocusedField('location')}
                onBlur={() => setFocusedField(null)}
                onChangeText={(val) => {
                  setLocation(val);
                  if (errorMessage) setErrorMessage('');
                }}
              />
            </View>
          </View>

          {/* Password Field */}
          <View style={styles.formGroup}>
            <View style={styles.labelRow}>
              <Text style={styles.formLabel}>KATA SANDI (MIN. 6 KARAKTER)</Text>
              <Text style={styles.requiredStar}>*</Text>
            </View>
            <View
              style={[
                styles.inputWrapper,
                focusedField === 'password' && styles.inputWrapperFocused,
              ]}
            >
              <Ionicons
                name="lock-closed-outline"
                size={18}
                color={focusedField === 'password' ? '#a78bfa' : '#64748b'}
                style={styles.inputIconLeft}
              />
              <TextInput
                style={[styles.formControl, { paddingRight: 46 }]}
                placeholder="••••••••"
                placeholderTextColor="#475569"
                secureTextEntry={!showPassword}
                autoCapitalize="none"
                value={password}
                onFocus={() => setFocusedField('password')}
                onBlur={() => setFocusedField(null)}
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

          {/* Password Confirmation Field */}
          <View style={styles.formGroup}>
            <View style={styles.labelRow}>
              <Text style={styles.formLabel}>KONFIRMASI KATA SANDI</Text>
              <Text style={styles.requiredStar}>*</Text>
              {isPasswordMatch && (
                <View style={styles.matchPill}>
                  <Ionicons name="checkmark-circle" size={13} color="#2fd8a0" style={{ marginRight: 3 }} />
                  <Text style={styles.matchPillText}>Cocok</Text>
                </View>
              )}
            </View>
            <View
              style={[
                styles.inputWrapper,
                focusedField === 'passwordConfirmation' && styles.inputWrapperFocused,
                isPasswordMatch && styles.inputWrapperSuccess,
              ]}
            >
              <Ionicons
                name="shield-checkmark-outline"
                size={18}
                color={focusedField === 'passwordConfirmation' ? '#a78bfa' : '#64748b'}
                style={styles.inputIconLeft}
              />
              <TextInput
                style={[styles.formControl, { paddingRight: 46 }]}
                placeholder="••••••••"
                placeholderTextColor="#475569"
                secureTextEntry={!showConfirmPassword}
                autoCapitalize="none"
                value={passwordConfirmation}
                onFocus={() => setFocusedField('passwordConfirmation')}
                onBlur={() => setFocusedField(null)}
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
                <Ionicons
                  name={showConfirmPassword ? 'eye-off-outline' : 'eye-outline'}
                  size={19}
                  color="#94a3b8"
                />
              </TouchableOpacity>
            </View>
          </View>

          {/* Terms & Agreement Note */}
          <Text style={styles.termsNote}>
            Dengan menekan tombol di bawah, Anda menyetujui Ketentuan Layanan &amp; Kebijakan Privasi SkillSwap.
          </Text>

          {/* Primary Register Button */}
          <TouchableOpacity
            style={styles.btnSubmit}
            activeOpacity={0.88}
            onPress={handleRegister}
            disabled={isLoading}
          >
            {isLoading ? (
              <ActivityIndicator color="#ffffff" size="small" />
            ) : (
              <View style={styles.btnSubmitContent}>
                <Text style={styles.btnSubmitText}>Daftar Akun Baru</Text>
                <Ionicons name="arrow-forward" size={17} color="#ffffff" />
              </View>
            )}
          </TouchableOpacity>

          {/* Clean Auth Footer Links */}
          <View style={styles.authFooter}>
            <Text style={styles.footerText}>
              Sudah memiliki akun?{' '}
              <Text style={styles.footerLink} onPress={onNavigateToLogin}>
                Masuk di sini
              </Text>
            </Text>

            {/* Security Badge */}
            <View style={styles.secureBadgeRow}>
              <Ionicons name="shield-checkmark-outline" size={13} color="#34d399" />
              <Text style={styles.secureBadgeText}>
                Data Anda Terlindungi &amp; Terenkripsi End-to-End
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
    top: 30,
    left: '12%',
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
  },
  ambientGlowBottom: {
    position: 'absolute',
    bottom: 30,
    right: '12%',
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: 'rgba(236, 72, 153, 0.12)',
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
    shadowColor: '#ec4899',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.22,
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
    marginBottom: 20,
  },
  brandLogoWrap: {
    width: 52,
    height: 52,
    borderRadius: 16,
    backgroundColor: 'rgba(124, 92, 255, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 10,
  },
  brandLogo: {
    width: 34,
    height: 34,
    resizeMode: 'contain',
  },
  brandTitle: {
    fontSize: 23,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.4,
  },
  brandSubtitle: {
    color: '#94a3b8',
    fontSize: 12,
    textAlign: 'center',
    marginTop: 5,
    lineHeight: 17,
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
    marginBottom: 14,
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
    marginBottom: 14,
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
    marginBottom: 14,
  },
  labelRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 6,
  },
  formLabel: {
    color: '#94a3b8',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.8,
  },
  requiredStar: {
    color: '#ec4899',
    fontSize: 12,
    fontWeight: '900',
    marginLeft: 3,
  },
  matchPill: {
    flexDirection: 'row',
    alignItems: 'center',
    marginLeft: 'auto',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    paddingVertical: 1,
    paddingHorizontal: 6,
    borderRadius: 6,
  },
  matchPillText: {
    color: '#2fd8a0',
    fontSize: 9,
    fontWeight: '800',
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
  inputWrapperSuccess: {
    borderColor: 'rgba(47, 216, 160, 0.45)',
  },
  inputIconLeft: {
    position: 'absolute',
    left: 14,
    zIndex: 2,
  },
  formControl: {
    paddingVertical: 12,
    paddingLeft: 42,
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

  // Terms Note
  termsNote: {
    color: '#64748b',
    fontSize: 11,
    lineHeight: 16,
    textAlign: 'center',
    marginVertical: 6,
    paddingHorizontal: 4,
  },

  // Submit Button
  btnSubmit: {
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 6,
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
    marginTop: 22,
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

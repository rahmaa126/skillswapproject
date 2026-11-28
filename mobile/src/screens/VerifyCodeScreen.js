import React, { useState, useEffect, useRef } from 'react';
import {
  StyleSheet,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { apiService } from '../config/api';

export default function VerifyCodeScreen({
  email = '',
  onVerificationSuccess,
  onNavigateToLogin,
  onClose,
}) {
  const [code, setCode] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [isResending, setIsResending] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');
  const [timer, setTimer] = useState(60);
  const [isFocused, setIsFocused] = useState(true);

  const inputRef = useRef(null);

  // Countdown timer for resending code
  useEffect(() => {
    let interval = null;
    if (timer > 0) {
      interval = setInterval(() => {
        setTimer((prev) => (prev > 0 ? prev - 1 : 0));
      }, 1000);
    }
    return () => {
      if (interval) clearInterval(interval);
    };
  }, [timer]);

  // Focus input automatically on mount
  useEffect(() => {
    const timeout = setTimeout(() => {
      if (inputRef.current) {
        inputRef.current.focus();
      }
    }, 300);
    return () => clearTimeout(timeout);
  }, []);

  const handleVerify = async (codeToVerify = code) => {
    const cleanCode = (codeToVerify || '').trim();
    setErrorMessage('');
    setSuccessMessage('');

    if (!cleanCode || cleanCode.length !== 6) {
      setErrorMessage('Harap masukkan 6 digit kode verifikasi.');
      return;
    }

    setIsLoading(true);
    try {
      const res = await apiService.verifyCode(email, cleanCode);
      setIsLoading(false);

      if (res && res.success) {
        setSuccessMessage(res.message || 'Verifikasi berhasil! Mengalihkan ke dashboard...');
        setTimeout(() => {
          if (onVerificationSuccess) {
            onVerificationSuccess(res.user);
          }
        }, 600);
      } else {
        const errText =
          res?.errors?.code?.[0] ||
          res?.message ||
          'Kode verifikasi yang Anda masukkan tidak valid.';
        setErrorMessage(errText);
      }
    } catch (err) {
      setIsLoading(false);
      setErrorMessage('Terjadi kendala jaringan saat memverifikasi. Silakan coba lagi.');
    }
  };

  const handleResend = async () => {
    if (timer > 0 || isResending) return;

    setErrorMessage('');
    setSuccessMessage('');
    setIsResending(true);

    try {
      const res = await apiService.resendCode(email);
      setIsResending(false);

      if (res && res.success) {
        setSuccessMessage(res.message || 'Kode verifikasi 6 digit baru telah dikirimkan ke email Anda.');
        setTimer(60);
        setCode('');
        if (inputRef.current) {
          inputRef.current.focus();
        }
      } else {
        setErrorMessage(res?.message || 'Gagal mengirim ulang kode. Silakan coba beberapa saat lagi.');
      }
    } catch (err) {
      setIsResending(false);
      setErrorMessage('Terjadi kendala jaringan saat mengirim ulang kode.');
    }
  };

  const handleCodeChange = (text) => {
    const filtered = text.replace(/[^0-9]/g, '').slice(0, 6);
    setCode(filtered);
    if (filtered.length === 6) {
      handleVerify(filtered);
    }
  };

  // Render individual digit boxes
  const renderDigitBoxes = () => {
    const boxes = [];
    for (let i = 0; i < 6; i++) {
      const digit = code[i] || '';
      const isCurrent = i === code.length && isFocused;
      const isFilled = !!digit;

      boxes.push(
        <View
          key={i}
          style={[
            styles.digitBox,
            isFilled && styles.digitBoxFilled,
            isCurrent && styles.digitBoxActive,
          ]}
        >
          <Text style={[styles.digitText, isFilled && styles.digitTextFilled]}>
            {digit}
          </Text>
        </View>
      );
    }
    return boxes;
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
        {/* Glow ambient background lights */}
        <View style={styles.glowOrbTop} pointerEvents="none" />
        <View style={styles.glowOrbBottom} pointerEvents="none" />

        {/* Top Bar with Close / Back Button */}
        <View style={styles.headerBar}>
          <TouchableOpacity
            style={styles.backBtn}
            activeOpacity={0.75}
            onPress={onClose || onNavigateToLogin}
          >
            <Ionicons name="arrow-back" size={20} color="#cbd5e1" />
            <Text style={styles.backBtnText}>Kembali</Text>
          </TouchableOpacity>
        </View>

        {/* Glassmorphic Verification Card */}
        <View style={styles.card}>
          {/* Header Icon Badge */}
          <View style={styles.iconBadgeWrap}>
            <View style={styles.iconBadge}>
              <Ionicons name="shield-checkmark" size={32} color="#fff" />
            </View>
          </View>

          <Text style={styles.title}>Verifikasi Email Anda</Text>
          <Text style={styles.subtitle}>
            Kami telah mengirimkan 6 digit kode verifikasi ke alamat email:
          </Text>

          {/* Email Badge Pill */}
          <View style={styles.emailPill}>
            <Ionicons name="mail" size={15} color="#a78bfa" />
            <Text style={styles.emailPillText} numberOfLines={1}>
              {email || 'email@anda.com'}
            </Text>
          </View>

          {/* Error & Success Messages */}
          {!!errorMessage && (
            <View style={styles.errorAlert}>
              <Ionicons name="alert-circle" size={18} color="#ff5c7a" />
              <Text style={styles.errorAlertText}>{errorMessage}</Text>
            </View>
          )}

          {!!successMessage && (
            <View style={styles.successAlert}>
              <Ionicons name="checkmark-circle" size={18} color="#2fd8a0" />
              <Text style={styles.successAlertText}>{successMessage}</Text>
            </View>
          )}

          {/* 6-Digit Code Input Section */}
          <TouchableOpacity
            activeOpacity={1}
            onPress={() => inputRef.current && inputRef.current.focus()}
            style={styles.codeContainer}
          >
            <Text style={styles.codeLabel}>MASUKKAN KODE 6 DIGIT</Text>

            {/* Displayed Digit Boxes */}
            <View style={styles.boxesRow}>{renderDigitBoxes()}</View>

            {/* Hidden Input for reliable native keyboard */}
            <TextInput
              ref={inputRef}
              value={code}
              onChangeText={handleCodeChange}
              keyboardType="number-pad"
              maxLength={6}
              onFocus={() => setIsFocused(true)}
              onBlur={() => setIsFocused(false)}
              style={styles.hiddenInput}
              autoFocus
              caretHidden
            />
          </TouchableOpacity>

          {/* Verify CTA Button */}
          <TouchableOpacity
            style={[styles.verifyBtn, (isLoading || code.length !== 6) && styles.verifyBtnDisabled]}
            activeOpacity={0.85}
            onPress={() => handleVerify()}
            disabled={isLoading || code.length !== 6}
          >
            {isLoading ? (
              <ActivityIndicator color="#fff" size="small" />
            ) : (
              <>
                <Text style={styles.verifyBtnText}>Verifikasi Sekarang</Text>
                <Ionicons name="arrow-forward" size={18} color="#fff" />
              </>
            )}
          </TouchableOpacity>

          {/* Resend Section with Countdown */}
          <View style={styles.resendSection}>
            <Text style={styles.resendPrompt}>Belum menerima kode verifikasi?</Text>
            {timer > 0 ? (
              <View style={styles.timerBadge}>
                <Ionicons name="time-outline" size={14} color="#f59e0b" />
                <Text style={styles.timerText}>
                  Kirim ulang kode dalam <Text style={styles.timerHighlight}>{timer} detik</Text>
                </Text>
              </View>
            ) : (
              <TouchableOpacity
                onPress={handleResend}
                disabled={isResending}
                activeOpacity={0.7}
                style={styles.resendBtn}
              >
                {isResending ? (
                  <ActivityIndicator color="#7c5cff" size="small" />
                ) : (
                  <>
                    <Ionicons name="refresh" size={15} color="#7c5cff" />
                    <Text style={styles.resendBtnText}>Kirim Ulang Kode Sekarang</Text>
                  </>
                )}
              </TouchableOpacity>
            )}
          </View>

          {/* Footer Back to Login */}
          <View style={styles.footerRow}>
            <Text style={styles.footerText}>Salah memasukkan email? </Text>
            <TouchableOpacity activeOpacity={0.7} onPress={onNavigateToLogin}>
              <Text style={styles.footerLink}>Ganti Akun / Masuk</Text>
            </TouchableOpacity>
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
    paddingHorizontal: 20,
    paddingVertical: 32,
    position: 'relative',
  },
  glowOrbTop: {
    position: 'absolute',
    top: -60,
    left: '20%',
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: 'rgba(124, 92, 255, 0.22)',
  },
  glowOrbBottom: {
    position: 'absolute',
    bottom: -60,
    right: '10%',
    width: 240,
    height: 240,
    borderRadius: 120,
    backgroundColor: 'rgba(236, 72, 153, 0.16)',
  },
  headerBar: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 16,
  },
  backBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingVertical: 6,
    paddingHorizontal: 10,
    borderRadius: 8,
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
  },
  backBtnText: {
    color: '#cbd5e1',
    fontSize: 13,
    fontWeight: '600',
  },
  card: {
    backgroundColor: 'rgba(21, 16, 58, 0.88)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.22)',
    borderRadius: 24,
    paddingVertical: 30,
    paddingHorizontal: 22,
    alignItems: 'center',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 16 },
    shadowOpacity: 0.5,
    shadowRadius: 28,
    elevation: 12,
  },
  iconBadgeWrap: {
    marginBottom: 16,
  },
  iconBadge: {
    width: 64,
    height: 64,
    borderRadius: 20,
    backgroundColor: '#7c5cff',
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.45,
    shadowRadius: 18,
    elevation: 8,
  },
  title: {
    fontSize: 22,
    fontWeight: '800',
    color: '#ffffff',
    letterSpacing: -0.3,
    textAlign: 'center',
    marginBottom: 6,
  },
  subtitle: {
    fontSize: 13,
    color: '#94a3b8',
    textAlign: 'center',
    lineHeight: 19,
    paddingHorizontal: 12,
  },
  emailPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(124, 92, 255, 0.16)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    paddingVertical: 6,
    paddingHorizontal: 14,
    borderRadius: 999,
    marginTop: 12,
    marginBottom: 16,
    maxWidth: '90%',
  },
  emailPillText: {
    color: '#d1c4ff',
    fontSize: 13,
    fontWeight: '700',
  },
  errorAlert: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: 'rgba(255, 92, 122, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(255, 92, 122, 0.35)',
    paddingVertical: 10,
    paddingHorizontal: 14,
    borderRadius: 12,
    width: '100%',
    marginBottom: 16,
  },
  errorAlertText: {
    color: '#ffa8b8',
    fontSize: 12.5,
    flex: 1,
    lineHeight: 17,
  },
  successAlert: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: 'rgba(47, 216, 160, 0.14)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    paddingVertical: 10,
    paddingHorizontal: 14,
    borderRadius: 12,
    width: '100%',
    marginBottom: 16,
  },
  successAlertText: {
    color: '#79f2c6',
    fontSize: 12.5,
    flex: 1,
    lineHeight: 17,
  },
  codeContainer: {
    width: '100%',
    alignItems: 'center',
    marginBottom: 20,
    position: 'relative',
  },
  codeLabel: {
    fontSize: 11,
    fontWeight: '800',
    color: '#8e8bb3',
    letterSpacing: 1.2,
    marginBottom: 12,
  },
  boxesRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    width: '100%',
    gap: 8,
  },
  digitBox: {
    flex: 1,
    height: 54,
    borderRadius: 12,
    backgroundColor: '#0d0928',
    borderWidth: 1.5,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  digitBoxActive: {
    borderColor: '#7c5cff',
    backgroundColor: '#15103a',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 0 },
    shadowOpacity: 0.6,
    shadowRadius: 10,
    elevation: 4,
  },
  digitBoxFilled: {
    borderColor: 'rgba(124, 92, 255, 0.5)',
    backgroundColor: '#120d33',
  },
  digitText: {
    fontSize: 22,
    fontWeight: '800',
    color: '#64748b',
    fontFamily: Platform.OS === 'ios' ? 'Courier' : 'monospace',
  },
  digitTextFilled: {
    color: '#ffffff',
  },
  hiddenInput: {
    position: 'absolute',
    top: 0,
    left: 0,
    width: '100%',
    height: '100%',
    opacity: 0,
  },
  verifyBtn: {
    width: '100%',
    backgroundColor: '#7c5cff',
    paddingVertical: 15,
    borderRadius: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.4,
    shadowRadius: 14,
    elevation: 6,
    marginBottom: 20,
  },
  verifyBtnDisabled: {
    opacity: 0.55,
  },
  verifyBtnText: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
    letterSpacing: 0.2,
  },
  resendSection: {
    alignItems: 'center',
    paddingTop: 16,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.08)',
    width: '100%',
    marginBottom: 16,
  },
  resendPrompt: {
    fontSize: 12.5,
    color: '#8e8bb3',
    marginBottom: 8,
  },
  timerBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(245, 158, 11, 0.1)',
    borderWidth: 1,
    borderColor: 'rgba(245, 158, 11, 0.25)',
    paddingVertical: 5,
    paddingHorizontal: 12,
    borderRadius: 8,
  },
  timerText: {
    fontSize: 12,
    color: '#cbd5e1',
  },
  timerHighlight: {
    color: '#f59e0b',
    fontWeight: '800',
  },
  resendBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingVertical: 4,
    paddingHorizontal: 8,
  },
  resendBtnText: {
    color: '#7c5cff',
    fontSize: 13,
    fontWeight: '700',
  },
  footerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginTop: 4,
  },
  footerText: {
    color: '#8e8bb3',
    fontSize: 12.5,
  },
  footerLink: {
    color: '#a78bfa',
    fontSize: 12.5,
    fontWeight: '700',
  },
});

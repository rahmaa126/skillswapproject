import React, { useState, useRef, useEffect } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  StyleSheet,
  Alert,
  BackHandler,
  Linking,
} from 'react-native';
import { WebView } from 'react-native-webview';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { apiService, setCustomApiBaseUrl } from '../config/api';

/**
 * Shared HTTPS WebRTC Video Call Modal for Expo Go via react-native-webview.
 * Renders the Laravel signed WebRTC room and handles safe hangup fallback.
 */
export default function VideoCallModal({
  visible,
  callSessionId,
  roomUrl,
  partnerName,
  onClose,
}) {
  const insets = useSafeAreaInsets();
  const [webLoading, setWebLoading] = useState(true);
  const [webError, setWebError] = useState(null);
  const [activeRoomUrl, setActiveRoomUrl] = useState(roomUrl);
  const [httpsInput, setHttpsInput] = useState('');
  const [isSwitchingUrl, setIsSwitchingUrl] = useState(false);
  const [openedInBrowser, setOpenedInBrowser] = useState(false);
  const closingRef = useRef(false);

  useEffect(() => {
    if (visible) {
      setWebLoading(true);
      setWebError(null);
      setActiveRoomUrl(roomUrl);
      setOpenedInBrowser(false);
    }
  }, [visible, roomUrl]);

  const handleOpenExternalBrowser = () => {
    if (!activeRoomUrl) return;
    setOpenedInBrowser(true);
    Linking.openURL(activeRoomUrl).catch(() => {
      setOpenedInBrowser(false);
      Alert.alert('Gagal Membuka Browser', 'Tidak dapat membuka ruang video di browser eksternal.');
    });
  };

  useEffect(() => {
    if (!visible) return undefined;
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      handleCloseSafe(true, 'back_press', 0);
      return true;
    });
    return () => sub.remove();
  }, [visible, callSessionId]);

  const handleApplyHttpsUrl = async () => {
    const cleaned = httpsInput.trim();
    if (!/^https:\/\/.+/i.test(cleaned)) {
      Alert.alert(
        'Format URL Tidak Valid',
        'Masukkan alamat diawali https:// (contoh: https://nama-tunnel.trycloudflare.com).'
      );
      return;
    }
    setIsSwitchingUrl(true);
    try {
      const updated = await setCustomApiBaseUrl(cleaned);
      if (!updated) {
        Alert.alert('Gagal', 'Alamat server HTTPS tidak valid.');
        return;
      }
      if (callSessionId) {
        const nextUrl = await apiService.getMobileVideoCallRoomUrl(callSessionId);
        if (nextUrl) {
          setWebError(null);
          setWebLoading(true);
          setActiveRoomUrl(nextUrl);
          return;
        }
      }
      Alert.alert(
        'URL HTTPS Disimpan',
        'Koneksi server berhasil diubah ke HTTPS. Silakan tutup dan mulai panggilan ulang.'
      );
    } catch (e) {
      Alert.alert('Gagal Menghubungkan', 'Pastikan URL tunnel HTTPS aktif dan mengarah ke server Laravel.');
    } finally {
      setIsSwitchingUrl(false);
    }
  };

  const handleCloseSafe = async (notifyEnd = false, reason = 'hangup', durationSeconds = 0) => {
    if (closingRef.current) return;
    closingRef.current = true;

    if (notifyEnd && callSessionId) {
      try {
        await apiService.respondVideoCall(callSessionId, 'end', durationSeconds);
      } catch (e) {}
    }

    setWebLoading(true);
    setWebError(null);
    if (onClose) {
      onClose({ reason, durationSeconds });
    }
    setTimeout(() => {
      closingRef.current = false;
    }, 400);
  };

  const handleWebViewMessage = (event) => {
    try {
      const payload = JSON.parse(event?.nativeEvent?.data || '{}');
      if (!payload || !payload.type) return;

      if (payload.type === 'call_rejected') {
        Alert.alert('Panggilan Ditolak', payload.message || 'Mitra menolak panggilan.');
        handleCloseSafe(false, 'rejected', 0);
      } else if (payload.type === 'partner_ended') {
        Alert.alert('Panggilan Berakhir', payload.message || 'Panggilan video telah selesai.');
        handleCloseSafe(false, 'partner_ended', Number(payload.duration_seconds || 0));
      } else if (payload.type === 'call_ended') {
        handleCloseSafe(false, payload.reason || 'hangup', Number(payload.duration_seconds || 0));
      } else if (payload.type === 'secure_context_required') {
        setWebError(
          'Kamera & mikrofon membutuhkan koneksi HTTPS. Pastikan API_BASE_URL memakai alamat https:// (Laragon SSL atau tunnel).'
        );
      } else if (payload.type === 'open_external_browser' && activeRoomUrl) {
        handleOpenExternalBrowser();
      }
    } catch (e) {}
  };

  if (!visible) {
    return null;
  }

  return (
    <View
      style={[
        styles.container,
        StyleSheet.absoluteFillObject,
        {
          zIndex: 9999,
          elevation: 9999,
          paddingTop: Math.max(insets.top, 6),
          paddingBottom: Math.max(insets.bottom, 8),
        },
      ]}
    >
      <View style={styles.nativeTopBar}>
        <View style={styles.titleRow}>
          <Ionicons name="videocam" size={16} color="#2fd8a0" style={{ marginRight: 6 }} />
          <Text style={styles.titleText} numberOfLines={1}>
            Video Call • {partnerName || 'Mitra'}
          </Text>
        </View>
        <View style={styles.topActionsRow}>
          {activeRoomUrl && !openedInBrowser ? (
            <TouchableOpacity
              style={styles.browserFallbackBtn}
              onPress={handleOpenExternalBrowser}
              activeOpacity={0.8}
            >
              <Ionicons name="open-outline" size={14} color="#c4b5fd" style={{ marginRight: 4 }} />
              <Text style={styles.browserFallbackText}>Browser</Text>
            </TouchableOpacity>
          ) : null}
          <TouchableOpacity
            style={styles.closeBtn}
            onPress={() => handleCloseSafe(true, 'manual_close', 0)}
            activeOpacity={0.8}
          >
            <Ionicons name="close" size={16} color="#ffffff" style={{ marginRight: 4 }} />
            <Text style={styles.closeBtnText}>Tutup</Text>
          </TouchableOpacity>
        </View>
      </View>

        {openedInBrowser ? (
          <View style={styles.errorBox}>
            <Ionicons name="globe-outline" size={42} color="#2fd8a0" />
            <Text style={styles.errorTitle}>Panggilan Berjalan di Browser HP</Text>
            <Text style={styles.errorDesc}>
              Kamera dan mikrofon aktif langsung melalui browser agar koneksi P2P berjalan lancar tanpa bentrok dengan WebView.
            </Text>
            <TouchableOpacity
              style={[styles.errorBackBtn, { backgroundColor: '#10b981' }]}
              onPress={handleOpenExternalBrowser}
            >
              <Text style={[styles.errorBackText, { color: '#062016' }]}>Buka Kembali Browser</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.errorBackBtn, { backgroundColor: '#ef4444', marginTop: 10 }]}
              onPress={() => handleCloseSafe(true, 'browser_end', 0)}
            >
              <Text style={styles.errorBackText}>Akhiri &amp; Tutup Panggilan</Text>
            </TouchableOpacity>
          </View>
        ) : webError ? (
          <View style={styles.errorBox}>
            <Ionicons name="warning-outline" size={38} color="#f59e0b" />
            <Text style={styles.errorTitle}>Koneksi Media Membutuhkan HTTPS</Text>
            <Text style={styles.errorDesc}>{webError}</Text>
            <View style={styles.httpsBox}>
              <Text style={styles.httpsLabel}>Tempel URL HTTPS Tunnel (mis. cloudflared):</Text>
              <TextInput
                style={styles.httpsInput}
                value={httpsInput}
                onChangeText={setHttpsInput}
                placeholder="https://xxxx.trycloudflare.com"
                placeholderTextColor="#64748b"
                autoCapitalize="none"
                autoCorrect={false}
                keyboardType="url"
              />
              <TouchableOpacity
                style={[styles.httpsApplyBtn, isSwitchingUrl && { opacity: 0.6 }]}
                disabled={isSwitchingUrl}
                onPress={handleApplyHttpsUrl}
              >
                <Text style={styles.httpsApplyText}>
                  {isSwitchingUrl ? 'Menghubungkan...' : 'Simpan & Hubungkan HTTPS'}
                </Text>
              </TouchableOpacity>
            </View>
            <TouchableOpacity
              style={styles.errorBackBtn}
              onPress={() => handleCloseSafe(true, 'error_close', 0)}
            >
              <Text style={styles.errorBackText}>Kembali ke Chat</Text>
            </TouchableOpacity>
          </View>
        ) : activeRoomUrl ? (
          <View style={styles.webWrap}>
            <WebView
              source={{ uri: activeRoomUrl }}
              style={styles.webView}
              javaScriptEnabled={true}
              domStorageEnabled={true}
              allowsInlineMediaPlayback={true}
              mediaPlaybackRequiresUserAction={false}
              mediaCapturePermissionGrantType="grant"
              sharedCookiesEnabled={true}
              thirdPartyCookiesEnabled={true}
              originWhitelist={['*']}
              onLoadEnd={() => setWebLoading(false)}
              onError={(syntheticEvent) => {
                const desc = syntheticEvent?.nativeEvent?.description || 'Gagal memuat ruang video call.';
                setWebLoading(false);
                setWebError(desc);
              }}
              onMessage={handleWebViewMessage}
            />
            {webLoading && (
              <View style={styles.loadingOverlay}>
                <ActivityIndicator size="large" color="#7c5cff" />
                <Text style={styles.loadingText}>Menyiapkan ruang WebRTC...</Text>
              </View>
            )}
          </View>
        ) : (
          <View style={styles.loadingOverlay}>
            <ActivityIndicator size="large" color="#7c5cff" />
            <Text style={styles.loadingText}>Menghubungkan sesi panggilan...</Text>
          </View>
        )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#080414',
  },
  nativeTopBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 14,
    paddingVertical: 8,
    backgroundColor: '#0f0a26',
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255,255,255,0.08)',
  },
  titleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
    marginRight: 10,
  },
  titleText: {
    color: '#ffffff',
    fontSize: 13.5,
    fontWeight: '800',
  },
  topActionsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  browserFallbackBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.5)',
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 5,
  },
  browserFallbackText: {
    color: '#ddd6fe',
    fontSize: 11.5,
    fontWeight: '700',
  },
  closeBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(239, 68, 68, 0.22)',
    borderWidth: 1,
    borderColor: 'rgba(239, 68, 68, 0.55)',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  closeBtnText: {
    color: '#fecaca',
    fontSize: 12,
    fontWeight: '700',
  },
  webWrap: {
    flex: 1,
    position: 'relative',
  },
  webView: {
    flex: 1,
    backgroundColor: '#080414',
  },
  loadingOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: '#080414',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },
  loadingText: {
    color: '#cbd5e1',
    fontSize: 13,
    fontWeight: '600',
    marginTop: 12,
  },
  errorBox: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 28,
  },
  errorTitle: {
    color: '#ffffff',
    fontSize: 17,
    fontWeight: '800',
    marginTop: 12,
    textAlign: 'center',
  },
  errorDesc: {
    color: '#cbd5e1',
    fontSize: 13,
    lineHeight: 19,
    marginTop: 8,
    textAlign: 'center',
  },
  errorBackBtn: {
    marginTop: 18,
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingHorizontal: 20,
    paddingVertical: 11,
  },
  errorBackText: {
    color: '#ffffff',
    fontWeight: '800',
    fontSize: 13.5,
  },
  httpsBox: {
    width: '100%',
    maxWidth: 340,
    marginTop: 16,
    backgroundColor: '#140e30',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    borderRadius: 14,
    padding: 12,
  },
  httpsLabel: {
    color: '#cbd5e1',
    fontSize: 12,
    fontWeight: '700',
    marginBottom: 8,
  },
  httpsInput: {
    backgroundColor: '#09061a',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.16)',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
    color: '#ffffff',
    fontSize: 13,
  },
  httpsApplyBtn: {
    marginTop: 10,
    backgroundColor: '#10b981',
    borderRadius: 10,
    paddingVertical: 10,
    alignItems: 'center',
  },
  httpsApplyText: {
    color: '#062016',
    fontWeight: '800',
    fontSize: 13,
  },
});

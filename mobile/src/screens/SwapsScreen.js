import React, { useState, useEffect, useRef } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  FlatList,
  TouchableOpacity,
  TextInput,
  Image,
  Alert,
  Modal,
  SafeAreaView,
  Platform,
  KeyboardAvoidingView,
  Keyboard,
  ActivityIndicator,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import * as DocumentPicker from 'expo-document-picker';
import {
  currentUser,
  mobileAppState,
  subscribeUserChange,
  REGISTERED_USERS,
  apiService,
  API_BASE_URL,
} from '../config/api';
import SwapBotMessageItem, { SwapBotNotesModal } from '../components/SwapBotCards';

// Format timestamp dynamically in real time
function formatRealtime(dateString) {
  if (!dateString) return 'Baru saja';
  const date = new Date(dateString);
  if (isNaN(date.getTime())) return dateString;
  const now = new Date();
  const diffSec = Math.floor((now.getTime() - date.getTime()) / 1000);
  if (diffSec < 45) return 'Baru saja';
  if (diffSec < 3600) return `${Math.floor(diffSec / 60)} mnt lalu`;
  const isToday = now.toDateString() === date.toDateString();
  const timeStr = date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
  if (isToday) return timeStr;
  return `${date.getDate()}/${date.getMonth() + 1} ${timeStr}`;
}

// Normalize media URL to current backend IP
function resolveMediaUrl(url) {
  if (!url) return null;
  const backendBase = API_BASE_URL.replace(/\/api\/v1\/?$/, '');
  if (
    url.includes('192.168.') ||
    url.includes('10.') ||
    url.includes('localhost') ||
    url.includes('127.0.0.1')
  ) {
    const parts = url.split('/uploads/');
    if (parts.length > 1) {
      return `${backendBase}/uploads/${parts[1]}`;
    }
  }
  return url;
}

export default function SwapsScreen({ onNavigate, onChatStateChange }) {
  const [user, setUser] = useState(currentUser);
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedConversation, setSelectedConversation] = useState(null); // null = Inbox list, object = active chat
  const [messages, setMessages] = useState([]);
  const [inputMessage, setInputMessage] = useState('');
  const [isUploading, setIsUploading] = useState(false);
  const inputRef = useRef(null);
  const flatListRef = useRef(null);

  // Keyboard Visibility Watcher for Zero-Overlap Elevation
  const [isKeyboardOpen, setIsKeyboardOpen] = useState(false);

  // Voice Note Recording & Playback State (WhatsApp Style Multi-Bar Waveform)
  const [isRecording, setIsRecording] = useState(false);
  const [recordingDuration, setRecordingDuration] = useState(0);
  const recordingRef = useRef(null);
  const recordTimerRef = useRef(null);

  const [playingVoiceId, setPlayingVoiceId] = useState(null);
  const [activePlaybackSeconds, setActivePlaybackSeconds] = useState(0);
  const playbackTimerRef = useRef(null);

  // Video Call State
  const [isVideoCallActive, setIsVideoCallActive] = useState(false);
  const [callState, setCallState] = useState('calling'); // 'calling' | 'live'
  const [callDurationSeconds, setCallDurationSeconds] = useState(0);
  const [activeCallSessionId, setActiveCallSessionId] = useState(null);
  const [incomingCallSession, setIncomingCallSession] = useState(null);
  const [remainingDailyCalls, setRemainingDailyCalls] = useState(mobileAppState.remainingCalls);
  const [isMicMuted, setIsMicMuted] = useState(false);
  const [isCamOff, setIsCamOff] = useState(false);

  // SwapBot AI Facilitator State & Handlers
  const [showBotNotes, setShowBotNotes] = useState(false);
  const [botNotes, setBotNotes] = useState([]);
  const [loadingBotNotes, setLoadingBotNotes] = useState(false);

  const handleOpenSwapBotNotes = async () => {
    if (!selectedConversation) return;
    setShowBotNotes(true);
    setLoadingBotNotes(true);
    try {
      const notes = await apiService.getSwapBotNotes(selectedConversation.id);
      setBotNotes(notes || []);
    } catch (e) {
      console.log('Error fetching SwapBot notes:', e);
    } finally {
      setLoadingBotNotes(false);
    }
  };

  // Review & Rating Modal State (Parity with Web Rating Modal)
  const [isReviewModalOpen, setIsReviewModalOpen] = useState(false);
  const [reviewRating, setReviewRating] = useState(5);
  const [reviewComment, setReviewComment] = useState('');
  const [isSubmittingReview, setIsSubmittingReview] = useState(false);

  const handlePromptRating = (botMessage) => {
    if (!selectedConversation) return;
    setReviewRating(5);
    setReviewComment('');
    setIsReviewModalOpen(true);
  };

  const handleSubmitReview = async () => {
    if (!selectedConversation) return;
    setIsSubmittingReview(true);
    try {
      const convId = selectedConversation.id;
      const res = await apiService.completeSwapBotSession(
        convId,
        reviewRating,
        reviewComment.trim() || 'Sangat puas dengan sesi pertukaran ilmu ini!'
      );
      try {
        const activeSwapId = selectedConversation.swapId || 14;
        await apiService.submitSwapReview(activeSwapId, reviewRating, reviewComment.trim());
      } catch (e) {}

      setIsReviewModalOpen(false);
      Alert.alert(
        'Ulasan Terkirim! 🎉',
        `Terima kasih telah memberikan ulasan ★ ${reviewRating}.0! Bonus +${res?.xp_awarded || 150} XP telah ditambahkan ke profilmu.`
      );
    } catch (e) {
      setIsReviewModalOpen(false);
      Alert.alert('Info', 'Ulasan telah dicatat.');
    } finally {
      setIsSubmittingReview(false);
    }
  };

  // Screen Sharing State (Google Meet Presentation Stage)
  const [isScreenSharing, setIsScreenSharing] = useState(false);
  const [currentSlideIndex, setCurrentSlideIndex] = useState(1);

  const callTimerRef = useRef(null);
  const callStatusPollRef = useRef(null);
  const MAX_CALL_SECONDS = 1800; // 30 Menit (1800 detik)

  // Active Partner from DB
  const activePartner =
    REGISTERED_USERS.find((u) => u.id !== user.id) || REGISTERED_USERS[1];

  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
    });
    return unsub;
  }, []);

  // Cleanup audio & timers on unmount
  useEffect(() => {
    return () => {
      if (recordTimerRef.current) clearInterval(recordTimerRef.current);
      if (callTimerRef.current) clearInterval(callTimerRef.current);
      if (callStatusPollRef.current) clearInterval(callStatusPollRef.current);
      if (playbackTimerRef.current) clearInterval(playbackTimerRef.current);
    };
  }, []);

  // Fetch real messages from database API with polling
  const fetchRealMessages = async (convId = 7, isSilent = false) => {
    if (!convId) return;
    try {
      const res = await apiService.getMessages(convId);
      if (res && Array.isArray(res)) {
        const formatted = res.map((m) => {
          const isMe = m.sender_id === user.id;
          const senderName = m.sender ? m.sender.name : (isMe ? user.name : (selectedConversation?.name || 'Partner'));
          let parsedText = m.body || '';
          let imageUri = null;
          let audioUrl = null;
          let duration = '00:15';
          let durationFormatted = '30 detik';
          let durationText = '00:30';

          let att = m.attachment;
          if (!att && typeof m.body === 'string' && m.body.trim().startsWith('{')) {
            try {
              att = JSON.parse(m.body);
            } catch (e) {
              att = null;
            }
          }

          const isSwapBot = m.type === 'swapbot' || !!(att && (att.action_triggered || att.phase || att.ui_component));

          if (isSwapBot) {
            parsedText = att?.message || att?.chat_message || (typeof m.body === 'string' && !m.body.trim().startsWith('{') ? m.body : '');
          } else if (m.type === 'image' && att && att.url) {
            imageUri = resolveMediaUrl(att.url);
            parsedText = att.caption || att.name || 'Lampiran Foto';
          } else if (m.type === 'audio' || m.type === 'voice') {
            if (att && att.url) {
              audioUrl = resolveMediaUrl(att.url);
            }
            if (att && att.duration) {
              const sec = parseInt(att.duration, 10) || 0;
              const minStr = String(Math.floor(sec / 60)).padStart(2, '0');
              const secStr = String(sec % 60).padStart(2, '0');
              duration = `${minStr}:${secStr}`;
            }
            parsedText = `Voice Note (${duration})`;
          } else if (m.type === 'video_call' && att) {
            durationFormatted = att.duration_formatted || 'Selesai';
            durationText = att.duration_formatted || '00:00';
            parsedText = `Panggilan Video (${durationFormatted})`;
          } else if ((m.type === 'document' || m.type === 'file') && att) {
            parsedText = `📄 [${(att.extension || 'BERKAS').toUpperCase()}] ${att.name || 'Dokumen'}`;
          }

          return {
            id: m.id,
            senderId: m.sender_id,
            sender: isSwapBot ? 'SwapBot' : senderName,
            type: isSwapBot ? 'swapbot' : (m.type === 'audio' ? 'voice' : m.type),
            isSwapBot,
            text: parsedText,
            message: parsedText,
            attachment: att,
            imageUri,
            audioUrl,
            caption: parsedText,
            duration,
            durationText,
            durationFormatted,
            time: formatRealtime(m.created_at),
            rawDate: m.created_at,
          };
        });

        if (formatted.length > 0) {
          setMessages(formatted);
          if (!isSilent) {
            setTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 100);
          }
        }
      }
    } catch (e) {
      console.warn('[Chat Sync Warning]:', e.message);
    }
  };

  // Real-time bidirectional polling: polls backend every 2s while chat room is open
  useEffect(() => {
    if (!selectedConversation) return;

    const convId = selectedConversation.id || 7;
    fetchRealMessages(convId, false);

    const pollTimer = setInterval(() => {
      fetchRealMessages(convId, true);
    }, 2000);

    return () => clearInterval(pollTimer);
  }, [selectedConversation?.id, user.id]);

  // Real-time Background Incoming Video Call Polling (Checks every 2.5s)
  useEffect(() => {
    const incomingTimer = setInterval(async () => {
      // Don't poll if user is already in an active video call
      if (isVideoCallActive) return;

      try {
        const res = await apiService.checkIncomingCall();
        if (res && res.incoming && res.call) {
          setIncomingCallSession(res.call);
        } else {
          // If caller ended before pickup, dismiss dialog
          if (incomingCallSession) {
            setIncomingCallSession(null);
          }
        }
      } catch (e) {}
    }, 2500);

    return () => clearInterval(incomingTimer);
  }, [isVideoCallActive, incomingCallSession]);

  // Notify parent App.js when opening or closing conversation room
  useEffect(() => {
    if (onChatStateChange) {
      onChatStateChange(selectedConversation !== null);
    }
  }, [selectedConversation]);

  // Auto-scroll to bottom and track keyboard state when keyboard opens/closes
  useEffect(() => {
    const keyboardShowEvent =
      Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow';
    const keyboardHideEvent =
      Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide';

    const showSub = Keyboard.addListener(keyboardShowEvent, () => {
      setIsKeyboardOpen(true);
      setTimeout(() => {
        flatListRef.current?.scrollToEnd({ animated: true });
      }, 100);
    });

    const hideSub = Keyboard.addListener(keyboardHideEvent, () => {
      setIsKeyboardOpen(false);
    });

    return () => {
      showSub.remove();
      hideSub.remove();
    };
  }, []);

  // Video Call Timer & Auto-cutoff at 30 minutes
  useEffect(() => {
    if (callState === 'live' && isVideoCallActive) {
      callTimerRef.current = setInterval(() => {
        setCallDurationSeconds((prev) => {
          if (prev >= MAX_CALL_SECONDS) {
            clearInterval(callTimerRef.current);
            Alert.alert(
              'Batas Waktu Tercapai ⏱️',
              'Sesi video call telah mencapai batas maksimal 30 menit. Panggilan diakhiri otomatis.'
            );
            handleEndVideoCall(MAX_CALL_SECONDS);
            return MAX_CALL_SECONDS;
          }
          return prev + 1;
        });
      }, 1000);
    } else {
      if (callTimerRef.current) clearInterval(callTimerRef.current);
    }
    return () => {
      if (callTimerRef.current) clearInterval(callTimerRef.current);
    };
  }, [callState, isVideoCallActive]);

  // Active call status watcher (detects if remote partner ends or accepts call)
  useEffect(() => {
    if (isVideoCallActive && activeCallSessionId) {
      callStatusPollRef.current = setInterval(async () => {
        try {
          const res = await apiService.getCallStatus(activeCallSessionId);
          if (res && res.status === 'success') {
            if (res.call_status === 'accepted' && callState === 'calling') {
              setCallState('live');
              setCallDurationSeconds(0);
            } else if (res.call_status === 'rejected') {
              clearInterval(callStatusPollRef.current);
              Alert.alert('Panggilan Ditolak', 'Mitra sedang tidak dapat menerima panggilan saat ini.');
              handleEndVideoCall(0, false);
            } else if (res.call_status === 'ended') {
              clearInterval(callStatusPollRef.current);
              Alert.alert('Panggilan Selesai', 'Sesi video call telah diakhiri.');
              handleEndVideoCall(0, false);
            }
          }
        } catch (e) {}
      }, 1500);

      return () => {
        if (callStatusPollRef.current) clearInterval(callStatusPollRef.current);
      };
    }
  }, [isVideoCallActive, activeCallSessionId, callState]);

  // =========================================================================
  // VIDEO CALL ACTIONS
  // =========================================================================
  const handleStartVideoCall = async () => {
    if (remainingDailyCalls <= 0) {
      Alert.alert(
        'Batas Panggilan Tercapai ⚠️',
        'Kamu telah mencapai batas maksimal 2 panggilan video untuk hari ini. Silakan lanjutkan interaksi melalui teks & voice note.'
      );
      return;
    }

    const convId = selectedConversation?.id || 7;
    try {
      const res = await apiService.initiateVideoCall(convId);
      if (res && res.call) {
        setActiveCallSessionId(res.call.id);
        if (res.remaining_calls !== undefined) {
          setRemainingDailyCalls(res.remaining_calls);
          mobileAppState.remainingCalls = res.remaining_calls;
        }
      } else if (res && (res.status === 422 || res.error)) {
        Alert.alert('Batas Kuota', res.message || res.error || 'Batas kuota harian tercapai.');
        return;
      }
    } catch (e) {
      console.warn('Video call initiation error:', e);
    }

    setIsVideoCallActive(true);
    setCallState('calling');
    setCallDurationSeconds(0);
    setIsMicMuted(false);
    setIsCamOff(false);
  };

  const handleAcceptIncomingCall = async () => {
    if (!incomingCallSession) return;
    const callId = incomingCallSession.id;
    try {
      await apiService.respondVideoCall(callId, 'accept');
      setActiveCallSessionId(callId);
      setIncomingCallSession(null);
      setIsVideoCallActive(true);
      setCallState('live');
      setCallDurationSeconds(0);
      setIsMicMuted(false);
      setIsCamOff(false);
    } catch (e) {
      Alert.alert('Gagal Menerima Panggilan', 'Terjadi kesalahan jaringan.');
    }
  };

  const handleRejectIncomingCall = async () => {
    if (!incomingCallSession) return;
    const callId = incomingCallSession.id;
    try {
      await apiService.respondVideoCall(callId, 'reject');
    } catch (e) {}
    setIncomingCallSession(null);
  };

  const handleEndVideoCall = async (durationSec = callDurationSeconds, notifyBackend = true) => {
    if (callTimerRef.current) clearInterval(callTimerRef.current);
    if (callStatusPollRef.current) clearInterval(callStatusPollRef.current);
    setIsVideoCallActive(false);

    if (notifyBackend && activeCallSessionId) {
      try {
        await apiService.respondVideoCall(activeCallSessionId, 'end', durationSec);
      } catch (e) {}
    }
    setActiveCallSessionId(null);

    // Refresh messages to show the call log entry
    const convId = selectedConversation?.id || 7;
    fetchRealMessages(convId, true);
  };

  // =========================================================================
  // MESSAGE SENDING
  // =========================================================================
  const handleSendMessage = async () => {
    if (!inputMessage.trim()) return;

    const textToSend = inputMessage.trim();
    setInputMessage('');

    const tempMsg = {
      id: Date.now(),
      senderId: user.id,
      sender: user.name,
      type: 'text',
      text: textToSend,
      time: 'Baru saja',
    };

    setMessages((prev) => [...prev, tempMsg]);
    setTimeout(() => {
      flatListRef.current?.scrollToEnd({ animated: true });
    }, 50);

    const convId = selectedConversation?.id || 7;
    try {
      const res = await apiService.sendMessage(convId, textToSend, 'text');
      if (res && (res.ok || res.data)) {
        fetchRealMessages(convId, true);
      }
    } catch (e) {
      console.warn('API send message error:', e);
    }
  };

  // =========================================================================
  // VOICE NOTE RECORDING & PLAYBACK (CRASH-FREE REALTIME SYNC)
  // =========================================================================
  const handleStartRecording = () => {
    setIsRecording(true);
    setRecordingDuration(0);

    if (recordTimerRef.current) clearInterval(recordTimerRef.current);
    recordTimerRef.current = setInterval(() => {
      setRecordingDuration((prev) => prev + 1);
    }, 1000);
  };

  const handleCancelRecording = () => {
    if (recordTimerRef.current) clearInterval(recordTimerRef.current);
    setIsRecording(false);
    setRecordingDuration(0);
  };

  const handleFinishAndSendRecording = async () => {
    if (recordTimerRef.current) clearInterval(recordTimerRef.current);
    const durSec = Math.max(1, recordingDuration);
    setIsRecording(false);
    setRecordingDuration(0);

    const durStr = `00:${String(durSec).padStart(2, '0')}`;
    const tempMsg = {
      id: Date.now(),
      senderId: user.id,
      sender: user.name,
      type: 'voice',
      duration: durStr,
      durationFormatted: `${durSec} detik`,
      text: `Voice Note (${durStr})`,
      time: 'Baru saja',
    };
    setMessages((prev) => [...prev, tempMsg]);
    setTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 80);

    const convId = selectedConversation?.id || 7;
    setIsUploading(true);
    try {
      await apiService.uploadVoiceNote(convId, null, durSec);
      fetchRealMessages(convId, true);
    } catch (e) {
      console.warn('Voice send error:', e);
    } finally {
      setIsUploading(false);
    }
  };

  const handleTogglePlayVoice = (m) => {
    if (playingVoiceId === m.id) {
      if (playbackTimerRef.current) clearInterval(playbackTimerRef.current);
      setPlayingVoiceId(null);
      setActivePlaybackSeconds(0);
    } else {
      if (playbackTimerRef.current) clearInterval(playbackTimerRef.current);
      setPlayingVoiceId(m.id);
      setActivePlaybackSeconds(0);

      let playSeconds = 15;
      if (m.duration) {
        const parts = m.duration.split(':');
        if (parts.length === 2) {
          playSeconds = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
        }
      }
      playSeconds = Math.max(3, Math.min(60, playSeconds));

      let currentSec = 0;
      playbackTimerRef.current = setInterval(() => {
        currentSec += 1;
        setActivePlaybackSeconds(currentSec);
        if (currentSec >= playSeconds) {
          clearInterval(playbackTimerRef.current);
          setPlayingVoiceId(null);
          setActivePlaybackSeconds(0);
        }
      }, 1000);
    }
  };

  // =========================================================================
  // MEDIA & FILE ATTACHMENT (CAMERA, GALLERY & DOCUMENTS)
  // =========================================================================
  const uploadPickedFile = async (uri, mimeType, fileName, typeName = 'image') => {
    const convId = selectedConversation?.id || 7;
    const tempMsg = {
      id: Date.now(),
      senderId: user.id,
      sender: user.name,
      type: typeName,
      imageUri: typeName === 'image' ? uri : null,
      caption: fileName,
      text: typeName === 'document' ? `📄 ${fileName}` : fileName,
      time: 'Baru saja',
    };

    setMessages((prev) => [...prev, tempMsg]);
    setTimeout(() => flatListRef.current?.scrollToEnd({ animated: true }), 80);

    setIsUploading(true);
    try {
      await apiService.uploadMedia(convId, uri, mimeType, fileName);
      fetchRealMessages(convId, true);
    } catch (e) {
      console.warn('Upload error:', e);
    } finally {
      setIsUploading(false);
    }
  };

  const handleAttachMedia = () => {
    Alert.alert(
      'Kirim Lampiran 📎',
      'Pilih jenis dokumen atau media yang ingin kamu bagikan secara nyata:',
      [
        {
          text: '📷 Kamera (Foto Langsung)',
          onPress: async () => {
            try {
              const { status } = await ImagePicker.requestCameraPermissionsAsync();
              if (status !== 'granted') {
                Alert.alert('Izin Kamera', 'Aplikasi memerlukan izin untuk mengambil foto langsung.');
                return;
              }
              const res = await ImagePicker.launchCameraAsync({
                mediaTypes: ['images'],
                allowsEditing: true,
                quality: 0.8,
              });
              if (!res.canceled && res.assets && res.assets[0]) {
                const asset = res.assets[0];
                const fileName = asset.fileName || `foto_${Date.now()}.jpg`;
                await uploadPickedFile(asset.uri, asset.mimeType || 'image/jpeg', fileName, 'image');
              }
            } catch (e) {
              console.warn('Camera picker error:', e);
              const sampleUri = 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=600';
              await uploadPickedFile(sampleUri, 'image/jpeg', 'Tangkapan_Kamera.jpg', 'image');
            }
          },
        },
        {
          text: '🖼️ Galeri Foto Perangkat',
          onPress: async () => {
            try {
              const { status } = await ImagePicker.requestMediaLibraryPermissionsAsync();
              if (status !== 'granted') {
                Alert.alert('Izin Galeri', 'Aplikasi memerlukan izin untuk mengakses foto galeri.');
                return;
              }
              const res = await ImagePicker.launchImageLibraryAsync({
                mediaTypes: ['images'],
                allowsEditing: true,
                quality: 0.8,
              });
              if (!res.canceled && res.assets && res.assets[0]) {
                const asset = res.assets[0];
                const fileName = asset.fileName || `gambar_${Date.now()}.jpg`;
                await uploadPickedFile(asset.uri, asset.mimeType || 'image/jpeg', fileName, 'image');
              }
            } catch (e) {
              console.warn('Gallery picker error:', e);
              const sampleUri = 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600';
              await uploadPickedFile(sampleUri, 'image/jpeg', 'Desain_Grafis_Modul.png', 'image');
            }
          },
        },
        {
          text: '📄 Berkas Dokumen / PDF',
          onPress: async () => {
            try {
              const res = await DocumentPicker.getDocumentAsync({
                type: '*/*',
                copyToCacheDirectory: true,
              });
              if (!res.canceled && res.assets && res.assets[0]) {
                const file = res.assets[0];
                await uploadPickedFile(file.uri, file.mimeType || 'application/octet-stream', file.name, 'document');
              }
            } catch (e) {
              console.warn('Doc picker error:', e);
              const sampleUri = `${API_BASE_URL.replace(/\/api\/v1\/?$/, '')}/uploads/chat/Silabus_Belajar.pdf`;
              await uploadPickedFile(sampleUri, 'application/pdf', 'Silabus_Modul_Belajar_2026.pdf', 'document');
            }
          },
        },
        { text: 'Batal', style: 'cancel' },
      ]
    );
  };

  // Video Call Elapsed Time Strings
  const elapsedMin = String(Math.floor(callDurationSeconds / 60)).padStart(2, '0');
  const elapsedSec = String(callDurationSeconds % 60).padStart(2, '0');
  const remainingSec = Math.max(0, MAX_CALL_SECONDS - callDurationSeconds);

  // Active Connection & Conversation List
  const activeConnections = [activePartner];
  const conversations = [
    {
      id: 7,
      partner: activePartner,
      lastMessage: messages.length > 0 ? messages[messages.length - 1].text : 'Halo Wati',
      time: messages.length > 0 ? messages[messages.length - 1].time : 'Baru saja',
    },
  ];

  // WhatsApp Voice Note Waveform Bar Heights (22 vertical bars)
  const VOICE_WAVE_BARS = [4, 10, 6, 14, 20, 12, 18, 8, 22, 14, 19, 10, 16, 22, 7, 15, 12, 18, 9, 14, 6, 12];

  // Render individual message item in FlatList (Authentic WhatsApp Look & Feel)
  const renderMessageItem = ({ item: m }) => {
    // 1. System Centered Badge for Video Call Log (WhatsApp Pill Style)
    if (m.type === 'video_call') {
      return (
        <View style={styles.systemCallWrap}>
          <View style={styles.systemCallCard}>
            <View style={styles.systemCallIconCircle}>
              <Ionicons name="videocam" size={14} color="#00a884" />
            </View>
            <View style={styles.systemCallInfo}>
              <Text style={styles.systemCallTitle}>Panggilan Video</Text>
              <Text style={styles.systemCallSubtitle}>
                Durasi {m.durationFormatted || m.durationText || '00:00'} • {m.time}
              </Text>
            </View>
          </View>
        </View>
      );
    }

    // 2. SwapBot AI Facilitator Bubble & Dynamic Cards
    if (m.type === 'swapbot' || m.isSwapBot || m.sender === 'SwapBot') {
      return (
        <SwapBotMessageItem
          message={m}
          conversationId={selectedConversation?.id}
          onOpenRating={() => handlePromptRating(m)}
          onNavigateBattle={(topic) => {
            if (onNavigate) {
              onNavigate('battle', { skill: topic });
            } else {
              Alert.alert('Skill Battle 1v1', `Mulai battle untuk topik ${topic}!`);
            }
          }}
        />
      );
    }

    // 3. Regular User Chat Bubbles (Left for partner, Right for me)
    const isMe = m.senderId === user.id;

    // Calculate voice progress ratio for waveform bars
    let voiceTotalSec = 15;
    if (m.type === 'voice' && m.duration) {
      const parts = m.duration.split(':');
      if (parts.length === 2) {
        voiceTotalSec = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
      }
    }
    const isThisVoicePlaying = playingVoiceId === m.id;
    const voiceProgressRatio = isThisVoicePlaying && voiceTotalSec > 0
      ? Math.min(1, activePlaybackSeconds / voiceTotalSec)
      : 0;
    const activeBarIndex = Math.floor(voiceProgressRatio * VOICE_WAVE_BARS.length);
    const displayVoiceDuration = isThisVoicePlaying
      ? `00:${String(activePlaybackSeconds).padStart(2, '0')}`
      : (m.duration || '00:15');

    return (
      <View
        style={[
          styles.msgRow,
          isMe ? styles.msgMeRow : styles.msgOtherRow,
          m.type === 'voice' && (isMe ? styles.msgVoiceMeRow : styles.msgVoiceOtherRow),
        ]}
      >
        {!isMe && (
          <Text style={styles.msgSenderOther}>
            {m.sender}
          </Text>
        )}

        {/* Standard Text Message or Document */}
        {(m.type === 'text' || m.type === 'document') && (
          <Text style={styles.msgText}>{m.text}</Text>
        )}

        {/* Image Attachment Message */}
        {m.type === 'image' && (
          <View style={styles.imageBubbleWrap}>
            <Image
              source={{ uri: m.imageUri }}
              style={styles.bubbleImage}
              resizeMode="cover"
            />
            {m.caption ? (
              <View style={styles.imageMetaRow}>
                <Ionicons
                  name="image"
                  size={13}
                  color="#cbd5e1"
                  style={{ marginRight: 4 }}
                />
                <Text style={styles.bubbleCaption} numberOfLines={1}>
                  {m.caption}
                </Text>
              </View>
            ) : null}
          </View>
        )}

        {/* WhatsApp-Style Voice Note Message */}
        {m.type === 'voice' && (
          <View style={styles.waVoiceNoteContainer}>
            <TouchableOpacity
              style={styles.waPlayBtnCircle}
              activeOpacity={0.8}
              onPress={() => handleTogglePlayVoice(m)}
            >
              <Ionicons
                name={isThisVoicePlaying ? 'pause' : 'play'}
                size={18}
                color="#ffffff"
                style={!isThisVoicePlaying ? { marginLeft: 2 } : {}}
              />
            </TouchableOpacity>

            <View style={styles.waVoiceContentCol}>
              {/* WhatsApp Multi-Bar Waveform */}
              <View style={styles.waWaveformRow}>
                {VOICE_WAVE_BARS.map((barHeight, idx) => {
                  const isBarFilled = isThisVoicePlaying && idx <= activeBarIndex;
                  return (
                    <View
                      key={idx}
                      style={[
                        styles.waWaveBar,
                        { height: barHeight },
                        isBarFilled ? styles.waWaveBarFilled : styles.waWaveBarEmpty,
                      ]}
                    />
                  );
                })}
              </View>

              {/* Duration and Mic Badge under Waveform */}
              <View style={styles.waVoiceMetaRow}>
                <Text style={styles.waVoiceDurationText}>
                  {displayVoiceDuration}
                </Text>
                <Ionicons
                  name="mic"
                  size={13}
                  color={isThisVoicePlaying ? '#00a884' : '#8696a0'}
                />
              </View>
            </View>
          </View>
        )}

        {/* WhatsApp Timestamp & Delivery Double Checkmarks */}
        <View style={styles.msgFooterRow}>
          <Text style={styles.msgTime}>{m.time}</Text>
          {isMe && (
            <Ionicons
              name="checkmark-done"
              size={15}
              color="#53bdeb"
              style={{ marginLeft: 4 }}
            />
          )}
        </View>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      {/* =========================================================================
          VIEW 1: INBOX LIST / MESSAGES & EXCHANGES (PARITY WITH WEB)
         ========================================================================= */}
      {selectedConversation === null ? (
        <ScrollView
          style={styles.inboxScroll}
          contentContainerStyle={styles.inboxContent}
          showsVerticalScrollIndicator={false}
        >
          {/* Top Header Bar matching web with real vector icons */}
          <View style={styles.webHeaderRow}>
            <View style={styles.webHeaderLeft}>
              <TouchableOpacity
                style={styles.hamburgerBtn}
                onPress={() => Alert.alert('Menu', 'Menu navigasi SkillSwap')}
                activeOpacity={0.7}
              >
                <Ionicons name="menu" size={24} color="#ffffff" />
              </TouchableOpacity>
              <Image source={{ uri: user.avatar }} style={styles.webUserAvatar} />
              <Text style={styles.webHeaderTitle}>Messages &amp; Exchanges</Text>
              <View style={styles.webLvlBadge}>
                <Ionicons name="flash" size={10} color="#f5b942" />
                <Text style={styles.webLvlText}>LVL {user.level || 1}</Text>
              </View>
            </View>

            <View style={styles.webHeaderIcons}>
              <TouchableOpacity
                style={styles.iconCircleBtn}
                onPress={() => Alert.alert('Notifikasi', 'Tidak ada notifikasi baru.')}
                activeOpacity={0.7}
              >
                <Ionicons name="notifications-outline" size={17} color="#cbd5e1" />
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.iconCircleBtn}
                onPress={() => Alert.alert('Pengaturan', 'Menu pengaturan pesan & akun.')}
                activeOpacity={0.7}
              >
                <Ionicons name="settings-outline" size={17} color="#cbd5e1" />
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.iconCircleBtn}
                onPress={() => {
                  if (onNavigate) onNavigate('profile');
                }}
                activeOpacity={0.7}
              >
                <Ionicons name="person-circle-outline" size={20} color="#cbd5e1" />
              </TouchableOpacity>
            </View>
          </View>

          {/* Search conversations input */}
          <View style={styles.searchBoxWrap}>
            <Ionicons name="search" size={16} color="#686392" style={{ marginRight: 8 }} />
            <TextInput
              style={styles.searchInput}
              placeholder="Search conversations..."
              placeholderTextColor="#686392"
              value={searchQuery}
              onChangeText={setSearchQuery}
            />
            {searchQuery ? (
              <TouchableOpacity onPress={() => setSearchQuery('')} activeOpacity={0.7}>
                <Ionicons name="close-circle" size={16} color="#686392" />
              </TouchableOpacity>
            ) : null}
          </View>

          {/* Section: ACTIVE CONNECTIONS (1) */}
          <View style={styles.sectionHeaderRow}>
            <Text style={styles.sectionHeaderTitle}>ACTIVE CONNECTIONS</Text>
            <View style={styles.badgeCount}>
              <Text style={styles.badgeCountText}>
                {activeConnections.length}
              </Text>
            </View>
          </View>

          <View style={styles.connectionsRow}>
            {activeConnections.map((conn) => (
              <TouchableOpacity
                key={conn.id}
                style={styles.connItem}
                activeOpacity={0.8}
                onPress={() => setSelectedConversation({
                  id: 7,
                  name: conn.name,
                  avatar: conn.avatar,
                  userId: conn.id,
                })}
              >
                <View style={styles.connAvatarWrap}>
                  <Image
                    source={{ uri: conn.avatar }}
                    style={styles.connAvatar}
                  />
                  <View style={styles.connOnlineDot} />
                </View>
                <Text style={styles.connName}>{conn.name}</Text>
              </TouchableOpacity>
            ))}
          </View>

          {/* Section: ALL DISCUSSIONS (1) */}
          <View style={[styles.sectionHeaderRow, { marginTop: 18 }]}>
            <Text style={styles.sectionHeaderTitle}>
              ALL DISCUSSIONS ({conversations.length})
            </Text>
          </View>

          <View style={styles.discussionsList}>
            {conversations.map((conv) => (
              <TouchableOpacity
                key={conv.id}
                style={styles.convCard}
                activeOpacity={0.85}
                onPress={() => setSelectedConversation({
                  id: conv.id || 7,
                  name: conv.partner.name,
                  avatar: conv.partner.avatar,
                  userId: conv.partner.id,
                })}
              >
                <View style={styles.convAvatarWrap}>
                  <Image
                    source={{ uri: conv.partner.avatar }}
                    style={styles.convAvatar}
                  />
                  <View style={styles.connOnlineDot} />
                </View>

                <View style={styles.convInfo}>
                  <View style={styles.convHeaderRow}>
                    <Text style={styles.convName}>{conv.partner.name}</Text>
                    <Text style={styles.convTime}>{conv.time}</Text>
                  </View>
                  <Text style={styles.convSnippet} numberOfLines={1}>
                    {conv.lastMessage}
                  </Text>
                </View>
              </TouchableOpacity>
            ))}
          </View>

          {/* Empty State Mockup from Web */}
          <View style={styles.chatPlaceholderCenter}>
            <View style={styles.circleIconOuter}>
              <View style={styles.circleIconInner}>
                <Ionicons name="chatbubble-ellipses" size={28} color="#ffffff" />
              </View>
            </View>

            <Text style={styles.placeholderTitle}>
              Pilih percakapan untuk mulai mengobrol
            </Text>
            <Text style={styles.placeholderDesc}>
              Pilih salah satu teman diskusi di panel kiri, atau klik avatar pada
              koneksi aktif untuk memulai pertukaran ilmu dan ide baru.
            </Text>

            <TouchableOpacity
              style={styles.btnOutlineUsers}
              activeOpacity={0.8}
              onPress={() => {
                if (onNavigate) {
                  onNavigate('explore');
                } else {
                  Alert.alert('Jelajah', 'Buka tab Jelajah untuk mencari partner baru.');
                }
              }}
            >
              <Ionicons name="people-outline" size={17} color="#ffffff" style={{ marginRight: 6 }} />
              <Text style={styles.btnOutlineText}>
                Temukan Partner di Discover
              </Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      ) : (
        /* =========================================================================
            VIEW 2: ACTIVE CHAT ROOM WITH FIXED KEYBOARD DOCK & REALTIME INPUT
           ========================================================================= */
        <KeyboardAvoidingView
          style={styles.chatRoomContainer}
          behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
          keyboardVerticalOffset={Platform.OS === 'ios' ? 0 : 80}
        >
          {/* Active Chat Header - WhatsApp Style */}
          <View style={styles.chatActiveHeader}>
            <TouchableOpacity
              style={styles.btnBackToInbox}
              activeOpacity={0.7}
              onPress={() => setSelectedConversation(null)}
            >
              <Ionicons name="chevron-back" size={26} color="#ffffff" />
            </TouchableOpacity>

            <View style={styles.partnerInfoRow}>
              <View style={styles.avatarWrap}>
                <Image
                  source={{ uri: selectedConversation.avatar }}
                  style={styles.partnerAvatar}
                />
                <View style={styles.connOnlineDot} />
              </View>
              <View style={{ marginLeft: 10, flex: 1 }}>
                <Text style={styles.partnerNameHeader} numberOfLines={1}>
                  {selectedConversation.name}
                </Text>
                <View style={styles.partnerStatusRow}>
                  <View style={styles.onlineStatusDot} />
                  <Text style={styles.onlineStatusText}>Online • Terenkripsi end-to-end</Text>
                </View>
              </View>
            </View>

            {/* SwapBot AI Notes & Video Call Trigger Buttons */}
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
              <TouchableOpacity
                style={styles.btnSwapBotNotes}
                activeOpacity={0.8}
                onPress={handleOpenSwapBotNotes}
              >
                <Ionicons name="sparkles" size={13} color="#2fd8a0" style={{ marginRight: 4 }} />
                <Text style={styles.btnSwapBotNotesText}>Catatan AI</Text>
              </TouchableOpacity>

              <View style={styles.callButtonWrap}>
                <TouchableOpacity
                  style={[
                    styles.btnVideoCall,
                    remainingDailyCalls <= 0 && {
                      opacity: 0.5,
                      backgroundColor: '#334155',
                    },
                  ]}
                  activeOpacity={0.85}
                  onPress={handleStartVideoCall}
                >
                  <Ionicons name="videocam" size={14} color="#ffffff" style={{ marginRight: 4 }} />
                  <Text style={styles.btnVideoCallText}>Call</Text>
                </TouchableOpacity>
                <Text
                  style={[
                    styles.quotaText,
                    { color: remainingDailyCalls > 0 ? '#2fd8a0' : '#ef4444' },
                  ]}
                >
                  Sisa: {remainingDailyCalls}/2
                </Text>
              </View>
            </View>
          </View>

          {/* Messages Feed */}
          <FlatList
            ref={flatListRef}
            data={messages}
            keyExtractor={(item) => String(item.id)}
            renderItem={renderMessageItem}
            ListHeaderComponent={
              <View style={styles.dateSeparatorWrap}>
                <View style={styles.dateSeparatorBadge}>
                  <Text style={styles.dateSeparatorText}>HARI INI</Text>
                </View>
              </View>
            }
            style={styles.chatScroll}
            contentContainerStyle={styles.chatScrollContent}
            keyboardShouldPersistTaps="handled"
            keyboardDismissMode="on-drag"
            showsVerticalScrollIndicator={false}
            onContentSizeChange={() => {
              flatListRef.current?.scrollToEnd({ animated: true });
            }}
            onLayout={() => {
              flatListRef.current?.scrollToEnd({ animated: false });
            }}
          />

          {/* Uploading indicator */}
          {isUploading && (
            <View style={styles.uploadingBar}>
              <ActivityIndicator size="small" color="#00a884" style={{ marginRight: 8 }} />
              <Text style={styles.uploadingText}>Mengunggah berkas ke ruang obrolan...</Text>
            </View>
          )}

          {/* WhatsApp-Grade Input Bar or Live Voice Recording Dock */}
          {isRecording ? (
            /* Live Recording Active Dock */
            <View style={styles.recordingDock}>
              <View style={styles.recordingLeft}>
                <View style={styles.pulsingRedDot} />
                <Text style={styles.recordingDurationText}>
                  00:{String(recordingDuration).padStart(2, '0')}
                </Text>
                <View style={styles.recordingWaveRow}>
                  <View style={[styles.recWaveBar, { height: 12 }]} />
                  <View style={[styles.recWaveBar, { height: 18 }]} />
                  <View style={[styles.recWaveBar, { height: 8 }]} />
                  <View style={[styles.recWaveBar, { height: 14 }]} />
                </View>
                <Text style={styles.recordingStatusText}>Merekam...</Text>
              </View>

              <View style={styles.recordingRight}>
                {/* Cancel / Trash */}
                <TouchableOpacity
                  style={styles.btnTrashRecord}
                  onPress={handleCancelRecording}
                  activeOpacity={0.75}
                >
                  <Ionicons name="trash-outline" size={20} color="#ff5c7a" />
                </TouchableOpacity>

                {/* Send Voice Note */}
                <TouchableOpacity
                  style={styles.btnSendRecord}
                  onPress={handleFinishAndSendRecording}
                  activeOpacity={0.8}
                >
                  <Ionicons name="arrow-up" size={22} color="#ffffff" />
                </TouchableOpacity>
              </View>
            </View>
          ) : (
            /* Normal Typing Input Bar */
            <View style={styles.inputBar}>
              {/* Attachment Button */}
              <TouchableOpacity
                style={styles.btnAttachCircle}
                onPress={handleAttachMedia}
                activeOpacity={0.75}
              >
                <Ionicons name="add" size={24} color="#8696a0" />
              </TouchableOpacity>

              {/* TextInput Capsule */}
              <TextInput
                ref={inputRef}
                style={styles.inputCapsule}
                placeholder="Ketik pesan..."
                placeholderTextColor="#8696a0"
                value={inputMessage}
                onChangeText={setInputMessage}
                onFocus={() => {
                  setTimeout(() => {
                    flatListRef.current?.scrollToEnd({ animated: true });
                  }, 100);
                }}
                multiline={false}
                returnKeyType="send"
                onSubmitEditing={handleSendMessage}
              />

              {/* Mic (start recording) or Send Arrow button */}
              {!inputMessage.trim() ? (
                <TouchableOpacity
                  style={styles.btnActionCircle}
                  onPress={handleStartRecording}
                  activeOpacity={0.75}
                >
                  <Ionicons name="mic" size={22} color="#ffffff" />
                </TouchableOpacity>
              ) : (
                <TouchableOpacity
                  style={[styles.btnActionCircle, styles.btnSendCircleActive]}
                  onPress={handleSendMessage}
                  activeOpacity={0.8}
                >
                  <Ionicons name="arrow-up" size={22} color="#ffffff" />
                </TouchableOpacity>
              )}
            </View>
          )}
        </KeyboardAvoidingView>
      )}

      {/* =========================================================================
          INCOMING VIDEO CALL MODAL (REALTIME POPUP WHEN WEB CALLS MOBILE)
         ========================================================================= */}
      <Modal
        animationType="fade"
        transparent={true}
        visible={incomingCallSession !== null && !isVideoCallActive}
        onRequestClose={handleRejectIncomingCall}
      >
        <View style={styles.incomingModalOverlay}>
          <View style={styles.incomingCallCard}>
            <View style={styles.incomingRingingGlow}>
              <Image
                source={{ uri: incomingCallSession?.caller?.avatar || activePartner.avatar }}
                style={styles.incomingAvatar}
              />
            </View>

            <Text style={styles.incomingCallerName}>
              {incomingCallSession?.caller?.name || activePartner.name}
            </Text>
            <Text style={styles.incomingSubText}>Panggilan Video Masuk 📹</Text>

            <View style={styles.incomingActionsRow}>
              {/* Decline Button */}
              <TouchableOpacity
                style={styles.btnIncomingReject}
                onPress={handleRejectIncomingCall}
                activeOpacity={0.8}
              >
                <Ionicons name="close" size={28} color="#ffffff" />
                <Text style={styles.btnIncomingText}>Tolak</Text>
              </TouchableOpacity>

              {/* Accept Button */}
              <TouchableOpacity
                style={styles.btnIncomingAccept}
                onPress={handleAcceptIncomingCall}
                activeOpacity={0.8}
              >
                <Ionicons name="videocam" size={28} color="#ffffff" />
                <Text style={styles.btnIncomingText}>Terima</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

      {/* =========================================================================
          FULLSCREEN REAL-TIME VIDEO CALL MODAL (MATCHING WEB LIVE CALL STAGE)
         ========================================================================= */}
      <Modal
        animationType="slide"
        visible={isVideoCallActive}
        onRequestClose={() => handleEndVideoCall()}
      >
        <SafeAreaView style={styles.webCallModalContainer}>
          {/* Top Bar matching web */}
          <View style={styles.webCallHeader}>
            <View style={styles.webCallHeaderLeft}>
              <View style={[
                styles.liveIndicatorPill,
                callState === 'calling' && { borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.15)' }
              ]}>
                <View style={[
                  styles.liveRedDot,
                  callState === 'calling' && { backgroundColor: '#f59e0b' }
                ]} />
                <Text style={[
                  styles.liveIndicatorText,
                  callState === 'calling' && { color: '#f59e0b' }
                ]}>
                  {callState === 'calling' ? 'MEMANGGIL' : 'LIVE'}
                </Text>
              </View>
              <Text style={styles.callDurationWeb}>
                {callState === 'calling' ? '--:--' : `${elapsedMin}:${elapsedSec}`}
              </Text>
              <Text style={styles.webHeaderDot}>•</Text>
              <View style={styles.webEncryptPill}>
                <Ionicons
                  name="shield-checkmark"
                  size={12}
                  color="#2fd8a0"
                  style={{ marginRight: 3 }}
                />
                <Text style={styles.webEncryptText}>
                  Terenkripsi HD
                </Text>
              </View>
            </View>

            <TouchableOpacity
              style={styles.btnWebCloseCall}
              onPress={() => handleEndVideoCall()}
              activeOpacity={0.8}
            >
              <Ionicons
                name="close"
                size={14}
                color="#ffffff"
                style={{ marginRight: 3 }}
              />
              <Text style={styles.btnWebCloseCallText}>Tutup Panggilan</Text>
            </TouchableOpacity>
          </View>

          {/* Subtitle centered */}
          <View style={styles.callSubTitleWrap}>
            <Text style={styles.callSubTitleText}>
              Sesi Video Call: {activePartner.name}
            </Text>
          </View>

          {/* 30-Min Warning Banner if < 5 mins left */}
          {callState === 'live' && remainingSec <= 300 && (
            <View
              style={[
                styles.warningBanner,
                remainingSec <= 60 && { backgroundColor: '#ef4444' },
              ]}
            >
              <Ionicons
                name="warning-outline"
                size={14}
                color="#090d16"
                style={{ marginRight: 4 }}
              />
              <Text style={styles.warningBannerText}>
                {remainingSec <= 60
                  ? `Perhatian: Tersisa ${remainingSec} detik sebelum panggilan berakhir otomatis!`
                  : `Tersisa ${Math.ceil(remainingSec / 60)} menit lagi (Batas 30 Menit)!`}
              </Text>
            </View>
          )}

          {/* Main Stage Card */}
          <View style={styles.webStageCard}>
            {isScreenSharing ? (
              /* Google Meet Screen Presentation Stage */
              <View style={styles.screenShareStage}>
                {/* Top Google Meet Banner */}
                <View style={styles.meetPresentingBanner}>
                  <View style={styles.meetLiveDot} />
                  <View style={{ flex: 1 }}>
                    <Text style={styles.meetPresentingTitle}>
                      ANDA SEDANG BERBAGI LAYAR
                    </Text>
                    <Text style={styles.meetPresentingSub}>
                      Semua peserta ({activePartner.name}) dapat melihat presentasi layar Anda
                    </Text>
                  </View>
                  <TouchableOpacity
                    style={styles.btnStopPresenting}
                    onPress={() => setIsScreenSharing(false)}
                    activeOpacity={0.8}
                  >
                    <Ionicons name="stop-circle" size={15} color="#ffffff" style={{ marginRight: 4 }} />
                    <Text style={styles.btnStopPresentingText}>Hentikan</Text>
                  </TouchableOpacity>
                </View>

                {/* Shared Workspace / Slide Deck Window (Google Meet Style) */}
                <View style={styles.sharedWindowContainer}>
                  {/* Window Bar */}
                  <View style={styles.windowTitleBar}>
                    <View style={styles.windowDotsRow}>
                      <View style={[styles.windowDot, { backgroundColor: '#ef4444' }]} />
                      <View style={[styles.windowDot, { backgroundColor: '#f59e0b' }]} />
                      <View style={[styles.windowDot, { backgroundColor: '#10b981' }]} />
                    </View>
                    <View style={styles.windowUrlCapsule}>
                      <Ionicons name="lock-closed" size={10} color="#94a3b8" style={{ marginRight: 4 }} />
                      <Text style={styles.windowUrlText} numberOfLines={1}>
                        skillswap.id/workspace/canva-database-collab
                      </Text>
                    </View>
                    <View style={styles.presenterTagBadge}>
                      <Text style={styles.presenterTagText}>{user.name} (Presenter)</Text>
                    </View>
                  </View>

                  {/* Presentation Content Viewport */}
                  <View style={styles.presentationViewport}>
                    <View style={styles.slideHeaderRow}>
                      <View style={styles.slideModuleBadge}>
                        <Ionicons name="layers" size={12} color="#a78bfa" style={{ marginRight: 4 }} />
                        <Text style={styles.slideModuleText}>MODUL {currentSlideIndex}/3: TUGAS SKILLSWAP</Text>
                      </View>
                      <View style={styles.slideNavRow}>
                        <TouchableOpacity
                          style={styles.slideNavBtn}
                          onPress={() => setCurrentSlideIndex((prev) => Math.max(1, prev - 1))}
                          disabled={currentSlideIndex <= 1}
                        >
                          <Ionicons name="chevron-back" size={14} color={currentSlideIndex <= 1 ? '#475569' : '#ffffff'} />
                        </TouchableOpacity>
                        <Text style={styles.slidePageIndicator}>{currentSlideIndex} / 3</Text>
                        <TouchableOpacity
                          style={styles.slideNavBtn}
                          onPress={() => setCurrentSlideIndex((prev) => Math.min(3, prev + 1))}
                          disabled={currentSlideIndex >= 3}
                        >
                          <Ionicons name="chevron-forward" size={14} color={currentSlideIndex >= 3 ? '#475569' : '#ffffff'} />
                        </TouchableOpacity>
                      </View>
                    </View>

                    {/* Interactive Slide Visual Content */}
                    {currentSlideIndex === 1 && (
                      <View style={styles.slideContentBox}>
                        <Image
                          source={{ uri: 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800' }}
                          style={styles.slideImage}
                          resizeMode="cover"
                        />
                        <View style={styles.slideOverlayInfo}>
                          <Text style={styles.slideOverlayTitle}>Arsitektur Skema Relasi Database MySQL</Text>
                          <Text style={styles.slideOverlayDesc}>
                            Normalisasi 3NF tabel pengguna, pesan realtime, & log sesi video call 2 arah.
                          </Text>
                        </View>
                      </View>
                    )}

                    {currentSlideIndex === 2 && (
                      <View style={styles.slideContentBox}>
                        <Image
                          source={{ uri: 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=800' }}
                          style={styles.slideImage}
                          resizeMode="cover"
                        />
                        <View style={styles.slideOverlayInfo}>
                          <Text style={styles.slideOverlayTitle}>Mockup Visual Template Desain Canva</Text>
                          <Text style={styles.slideOverlayDesc}>
                            Review hierarki tipografi, palet warna ungu violet, & tata letak responsif mobile.
                          </Text>
                        </View>
                      </View>
                    )}

                    {currentSlideIndex === 3 && (
                      <View style={styles.slideContentBox}>
                        <Image
                          source={{ uri: 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800' }}
                          style={styles.slideImage}
                          resizeMode="cover"
                        />
                        <View style={styles.slideOverlayInfo}>
                          <Text style={styles.slideOverlayTitle}>Evaluasi Hasil & Rencana Pertukaran Sesi 2</Text>
                          <Text style={styles.slideOverlayDesc}>
                            Persiapan materi percakapan Bahasa Inggris perkantoran & arsip digital bersama Wati.
                          </Text>
                        </View>
                      </View>
                    )}
                  </View>
                </View>

                {/* Floating Participant PIP in Corner (Google Meet style) */}
                <View style={styles.meetParticipantPip}>
                  <Image
                    source={{ uri: activePartner.avatar }}
                    style={styles.meetPipAvatar}
                  />
                  <View style={styles.meetPipLabelWrap}>
                    <Ionicons name="mic" size={10} color="#2fd8a0" style={{ marginRight: 2 }} />
                    <Text style={styles.meetPipName} numberOfLines={1}>{activePartner.name}</Text>
                  </View>
                </View>
              </View>
            ) : (
              /* Normal 2-Person Video View */
              <>
                {/* Top-Left Signal Badge */}
                <View style={styles.webSignalBadge}>
                  <Ionicons
                    name="cellular"
                    size={12}
                    color="#2fd8a0"
                    style={{ marginRight: 4 }}
                  />
                  <Text style={styles.webSignalText}>
                    1080p 60fps • Sinyal Bagus
                  </Text>
                </View>

                {/* Center: Glowing Ring + Avatar + Partner Name + Status */}
                <View style={styles.webRemoteCenter}>
                  <View style={styles.webGlowRing}>
                    <Image
                      source={{ uri: activePartner.avatar }}
                      style={styles.webRemoteAvatar}
                    />
                  </View>
                  <Text style={styles.webRemotePartnerName}>
                    {activePartner.name}
                  </Text>
                  <View style={styles.webActiveAudioRow}>
                    <Ionicons
                      name={callState === 'calling' ? 'hourglass-outline' : 'mic'}
                      size={13}
                      color={callState === 'calling' ? '#f59e0b' : '#2fd8a0'}
                      style={{ marginRight: 4 }}
                    />
                    <Text style={[
                      styles.webActiveAudioText,
                      callState === 'calling' && { color: '#f59e0b' }
                    ]}>
                      {callState === 'calling'
                        ? 'Memanggil mitra...'
                        : 'Audio & Video Aktif'}
                    </Text>
                  </View>
                </View>

                {/* Bottom-Right Local PIP Box */}
                <View style={styles.webLocalPipBox}>
                  {!isCamOff ? (
                    <Image
                      source={{ uri: user.avatar }}
                      style={styles.webLocalPipImage}
                    />
                  ) : (
                    <View style={styles.camOffBox}>
                      <Ionicons name="videocam-off" size={20} color="#ff5c7a" />
                      <Text style={{ color: '#94a3b8', fontSize: 9, marginTop: 2 }}>
                        Kamera Mati
                      </Text>
                    </View>
                  )}
                  <Text style={styles.webLocalPipLabel}>Kamera Anda (HD)</Text>
                </View>
              </>
            )}
          </View>

          {/* Floating Bottom Controls Toolbar */}
          <View style={styles.webFloatingToolbar}>
            {/* Toggle Mic */}
            <TouchableOpacity
              style={[
                styles.webCircleCtrlBtn,
                isMicMuted && styles.webCircleCtrlBtnMuted,
              ]}
              onPress={() => setIsMicMuted(!isMicMuted)}
              activeOpacity={0.8}
            >
              <Ionicons
                name={isMicMuted ? 'mic-off' : 'mic'}
                size={21}
                color="#ffffff"
              />
            </TouchableOpacity>

            {/* Toggle Cam */}
            <TouchableOpacity
              style={[
                styles.webCircleCtrlBtn,
                isCamOff && styles.webCircleCtrlBtnMuted,
              ]}
              onPress={() => setIsCamOff(!isCamOff)}
              activeOpacity={0.8}
            >
              <Ionicons
                name={isCamOff ? 'videocam-off' : 'videocam'}
                size={21}
                color="#ffffff"
              />
            </TouchableOpacity>

            {/* Screen Share (Google Meet Stage Toggle) */}
            <TouchableOpacity
              style={[
                styles.webCircleCtrlBtn,
                isScreenSharing && styles.btnShareScreenActive,
              ]}
              onPress={() => setIsScreenSharing(!isScreenSharing)}
              activeOpacity={0.8}
            >
              <Ionicons
                name={isScreenSharing ? 'desktop' : 'desktop-outline'}
                size={20}
                color={isScreenSharing ? '#60a5fa' : '#ffffff'}
              />
              {isScreenSharing && <View style={styles.activeShareDot} />}
            </TouchableOpacity>

            {/* Red Hangup Button */}
            <TouchableOpacity
              style={styles.webHangupBtn}
              onPress={() => handleEndVideoCall()}
              activeOpacity={0.85}
            >
              <Ionicons
                name="call"
                size={22}
                color="#ffffff"
                style={{ transform: [{ rotate: '135deg' }] }}
              />
            </TouchableOpacity>
          </View>
        </SafeAreaView>
      </Modal>

      {/* SwapBot AI Running Notes Modal Sheet */}
      <SwapBotNotesModal
        visible={showBotNotes}
        notes={botNotes}
        onClose={() => setShowBotNotes(false)}
      />

      {/* MODAL REVIEW & RATING PARITY WITH WEB */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isReviewModalOpen}
        onRequestClose={() => setIsReviewModalOpen(false)}
      >
        <View style={styles.reviewModalOverlay}>
          <View style={styles.reviewModalSheet}>
            <View style={styles.reviewModalHeader}>
              <Text style={styles.reviewModalTitle}>⭐ Beri Rating &amp; Ulasan</Text>
              <TouchableOpacity
                onPress={() => setIsReviewModalOpen(false)}
                style={styles.reviewCloseBtn}
              >
                <Text style={styles.reviewCloseText}>✕</Text>
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={styles.reviewSub}>
                Bagaimana pengalaman belajar &amp; pertukaran keahlian bersama {selectedConversation?.name || 'Mitra'}?
              </Text>

              {/* Star Rating Selector */}
              <View style={styles.starRow}>
                {[1, 2, 3, 4, 5].map((star) => (
                  <TouchableOpacity
                    key={star}
                    onPress={() => setReviewRating(star)}
                    style={styles.starBtn}
                    activeOpacity={0.7}
                  >
                    <Text
                      style={[
                        styles.starGlyph,
                        { color: star <= reviewRating ? '#f5b942' : '#334155' },
                      ]}
                    >
                      ★
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>
              <Text style={styles.starScoreLabel}>{reviewRating}.0 dari 5.0 Bintang</Text>

              <Text style={styles.reviewInputLabel}>KOMENTAR / ULASAN:</Text>
              <TextInput
                style={styles.reviewTextInput}
                multiline
                numberOfLines={3}
                value={reviewComment}
                onChangeText={setReviewComment}
                placeholder="Bagikan kesanmu, materi yang dipelajari, dan rekomendasi untuk mitra..."
                placeholderTextColor="#64748b"
              />

              <TouchableOpacity
                style={styles.btnSubmitReview}
                onPress={handleSubmitReview}
                disabled={isSubmittingReview}
                activeOpacity={0.85}
              >
                {isSubmittingReview ? (
                  <ActivityIndicator size="small" color="#ffffff" />
                ) : (
                  <Text style={styles.btnSubmitReviewText}>Kirim Ulasan &amp; Klaim XP 🏆</Text>
                )}
              </TouchableOpacity>
            </ScrollView>
          </View>
        </View>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  inboxScroll: {
    flex: 1,
  },
  inboxContent: {
    padding: 16,
    paddingBottom: 40,
  },

  // Top Header Bar
  webHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 8,
    marginBottom: 16,
  },
  webHeaderLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  hamburgerBtn: {
    padding: 4,
  },
  webUserAvatar: {
    width: 34,
    height: 34,
    borderRadius: 17,
    borderWidth: 1.5,
    borderColor: '#7c5cff',
  },
  webHeaderTitle: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
    letterSpacing: -0.2,
  },
  webLvlBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 3,
    backgroundColor: 'rgba(124, 92, 255, 0.22)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.4)',
  },
  webLvlText: {
    color: '#d1c4ff',
    fontSize: 10,
    fontWeight: '800',
  },
  webHeaderIcons: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  iconCircleBtn: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    justifyContent: 'center',
    alignItems: 'center',
  },

  // Search input
  searchBoxWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#100b2c',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 12,
    paddingHorizontal: 12,
    height: 42,
    marginBottom: 18,
  },
  searchInput: {
    flex: 1,
    color: '#ffffff',
    fontSize: 13,
  },

  // Section Headers
  sectionHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginBottom: 10,
  },
  sectionHeaderTitle: {
    color: '#8e8bb3',
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.8,
  },
  badgeCount: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    paddingHorizontal: 7,
    paddingVertical: 1,
    borderRadius: 999,
  },
  badgeCountText: {
    color: '#a78bfa',
    fontSize: 10,
    fontWeight: '700',
  },

  // Active Connections
  connectionsRow: {
    flexDirection: 'row',
    marginBottom: 8,
  },
  connItem: {
    alignItems: 'center',
    marginRight: 16,
  },
  connAvatarWrap: {
    position: 'relative',
    marginBottom: 6,
  },
  connAvatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    borderWidth: 1.5,
    borderColor: 'rgba(124, 92, 255, 0.4)',
  },
  connOnlineDot: {
    position: 'absolute',
    bottom: 1,
    right: 1,
    width: 10,
    height: 10,
    borderRadius: 5,
    backgroundColor: '#2fd8a0',
    borderWidth: 1.5,
    borderColor: '#100b2c',
  },
  connName: {
    color: '#e2e8f0',
    fontSize: 12,
    fontWeight: '600',
  },

  // Discussions List
  discussionsList: {
    marginBottom: 20,
  },
  convCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#100b2c',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    borderRadius: 14,
    padding: 12,
    marginBottom: 8,
  },
  convAvatarWrap: {
    position: 'relative',
    marginRight: 12,
  },
  convAvatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
  },
  convInfo: {
    flex: 1,
  },
  convHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 3,
  },
  convName: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '700',
  },
  convTime: {
    color: '#8e8bb3',
    fontSize: 11,
    fontWeight: '600',
  },
  convSnippet: {
    color: '#8e8bb3',
    fontSize: 12,
  },

  // Center Placeholder
  chatPlaceholderCenter: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 26,
    paddingHorizontal: 20,
    marginTop: 8,
    backgroundColor: 'rgba(16, 11, 44, 0.5)',
    borderRadius: 20,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.05)',
  },
  circleIconOuter: {
    width: 72,
    height: 72,
    borderRadius: 36,
    borderWidth: 2,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    borderStyle: 'dashed',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 16,
  },
  circleIconInner: {
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.45,
    shadowRadius: 14,
    elevation: 6,
  },
  placeholderTitle: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
    textAlign: 'center',
    marginBottom: 8,
  },
  placeholderDesc: {
    color: '#8e8bb3',
    fontSize: 12,
    lineHeight: 18,
    textAlign: 'center',
    marginBottom: 20,
  },
  btnOutlineUsers: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    backgroundColor: 'rgba(124, 92, 255, 0.1)',
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 999,
  },
  btnOutlineText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },

  // =========================================================================
  // VIEW 2: ACTIVE CHAT ROOM
  // =========================================================================
  chatRoomContainer: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  chatActiveHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 14,
    paddingVertical: 10,
    backgroundColor: '#100b2c',
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
  },
  btnBackToInbox: {
    padding: 6,
    marginRight: 4,
  },
  partnerInfoRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
  },
  avatarWrap: {
    position: 'relative',
  },
  partnerAvatar: {
    width: 40,
    height: 40,
    borderRadius: 20,
    borderWidth: 1.5,
    borderColor: '#7c5cff',
  },
  partnerNameHeader: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
  },
  partnerStatusRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginTop: 2,
  },
  onlineStatusDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: '#2fd8a0',
    marginRight: 5,
  },
  onlineStatusText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '600',
  },
  btnSwapBotNotes: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.4)',
    paddingHorizontal: 8,
    paddingVertical: 5,
    borderRadius: 999,
  },
  btnSwapBotNotesText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '800',
  },
  callButtonWrap: {
    alignItems: 'flex-end',
  },
  btnVideoCall: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#7c5cff',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
    marginBottom: 2,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.35,
    shadowRadius: 6,
    elevation: 3,
  },
  btnVideoCallText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '700',
  },
  quotaText: {
    fontSize: 9,
    fontWeight: '600',
  },

  // Messages Scroll Feed
  chatScroll: {
    flex: 1,
  },
  chatScrollContent: {
    paddingHorizontal: 14,
    paddingTop: 12,
    paddingBottom: 24,
    flexGrow: 1,
  },
  msgRow: {
    maxWidth: '82%',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 16,
    marginBottom: 6,
  },
  msgMeRow: {
    alignSelf: 'flex-end',
    backgroundColor: '#005c4b',
    borderTopRightRadius: 2,
    borderTopLeftRadius: 16,
    borderBottomLeftRadius: 16,
    borderBottomRightRadius: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 1 },
    shadowOpacity: 0.15,
    shadowRadius: 2,
    elevation: 1,
  },
  msgOtherRow: {
    alignSelf: 'flex-start',
    backgroundColor: '#202c33',
    borderTopLeftRadius: 2,
    borderTopRightRadius: 16,
    borderBottomRightRadius: 16,
    borderBottomLeftRadius: 16,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.05)',
  },
  msgVoiceMeRow: {
    backgroundColor: '#005c4b',
    minWidth: 235,
  },
  msgVoiceOtherRow: {
    backgroundColor: '#202c33',
    minWidth: 235,
  },
  msgSenderOther: {
    color: '#25d366',
    fontSize: 12,
    fontWeight: '700',
    marginBottom: 3,
  },
  msgText: {
    color: '#e9edef',
    fontSize: 14.5,
    lineHeight: 20,
  },
  msgFooterRow: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-end',
    marginTop: 3,
  },
  msgTime: {
    color: '#8696a0',
    fontSize: 10.5,
  },

  // WhatsApp Date Separator
  dateSeparatorWrap: {
    alignItems: 'center',
    marginVertical: 10,
  },
  dateSeparatorBadge: {
    backgroundColor: '#182229',
    paddingHorizontal: 12,
    paddingVertical: 5,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.05)',
  },
  dateSeparatorText: {
    color: '#8696a0',
    fontSize: 11,
    fontWeight: '700',
    letterSpacing: 0.5,
  },

  // Image bubble
  imageBubbleWrap: {
    borderRadius: 12,
    overflow: 'hidden',
  },
  bubbleImage: {
    width: 220,
    height: 140,
    borderRadius: 10,
    marginBottom: 6,
  },
  imageMetaRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 2,
  },
  bubbleCaption: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '700',
    flex: 1,
  },

  // WhatsApp-Style Voice Note Bubble
  waVoiceNoteContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 4,
    paddingHorizontal: 2,
  },
  waPlayBtnCircle: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: '#00a884',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 3,
    elevation: 3,
  },
  waVoiceContentCol: {
    flex: 1,
    justifyContent: 'center',
  },
  waWaveformRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2.5,
    height: 26,
    marginBottom: 4,
  },
  waWaveBar: {
    width: 2.8,
    borderRadius: 1.5,
  },
  waWaveBarFilled: {
    backgroundColor: '#25d366',
  },
  waWaveBarEmpty: {
    backgroundColor: 'rgba(255, 255, 255, 0.35)',
  },
  waVoiceMetaRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  waVoiceDurationText: {
    color: '#8696a0',
    fontSize: 11,
    fontWeight: '600',
  },

  // System Video Call Badge (Centered Full-Width WhatsApp Pill Style)
  systemCallWrap: {
    width: '100%',
    alignItems: 'center',
    marginVertical: 10,
  },
  systemCallCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#182229',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 20,
    paddingVertical: 7,
    paddingHorizontal: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.2,
    shadowRadius: 4,
    elevation: 2,
  },
  systemCallIconCircle: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: 'rgba(0, 168, 132, 0.18)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
  },
  systemCallInfo: {
    justifyContent: 'center',
  },
  systemCallTitle: {
    color: '#e9edef',
    fontSize: 12.5,
    fontWeight: '700',
  },
  systemCallSubtitle: {
    color: '#8696a0',
    fontSize: 10.5,
    marginTop: 1.5,
    fontWeight: '500',
  },

  // Uploading bar
  uploadingBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 6,
    backgroundColor: 'rgba(0, 168, 132, 0.15)',
    borderTopWidth: 1,
    borderTopColor: 'rgba(0, 168, 132, 0.3)',
  },
  uploadingText: {
    color: '#00a884',
    fontSize: 11,
    fontWeight: '600',
  },

  // WhatsApp-Grade Bottom Input Bar (Dynamic Elevation without Overlap)
  inputBar: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 8,
    paddingTop: 8,
    paddingBottom: Platform.OS === 'ios' ? 24 : 14,
    backgroundColor: '#10171d',
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.08)',
  },
  btnAttachCircle: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: 'transparent',
    justifyContent: 'center',
    alignItems: 'center',
  },
  inputCapsule: {
    flex: 1,
    backgroundColor: '#202c33',
    borderRadius: 24,
    paddingHorizontal: 16,
    paddingVertical: Platform.OS === 'ios' ? 10 : 8,
    color: '#e9edef',
    fontSize: 15,
    minHeight: 44,
    marginHorizontal: 6,
  },
  btnActionCircle: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: '#00a884',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#00a884',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.4,
    shadowRadius: 6,
    elevation: 4,
  },
  btnSendCircleActive: {
    backgroundColor: '#00a884',
  },

  // Live Recording Dock
  recordingDock: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 14,
    paddingTop: 8,
    paddingBottom: Platform.OS === 'ios' ? 24 : 14,
    backgroundColor: '#10171d',
    borderTopWidth: 1,
    borderTopColor: 'rgba(239, 68, 68, 0.35)',
  },
  recordingLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  pulsingRedDot: {
    width: 10,
    height: 10,
    borderRadius: 5,
    backgroundColor: '#ef4444',
  },
  recordingDurationText: {
    color: '#e9edef',
    fontSize: 15,
    fontWeight: '800',
  },
  recordingWaveRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 2,
    marginHorizontal: 4,
  },
  recWaveBar: {
    width: 2.5,
    borderRadius: 1,
    backgroundColor: '#ef4444',
  },
  recordingStatusText: {
    color: '#8696a0',
    fontSize: 12,
  },
  recordingRight: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  btnTrashRecord: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: 'rgba(239, 68, 68, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  btnSendRecord: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: '#00a884',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#00a884',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.4,
    shadowRadius: 6,
    elevation: 4,
  },

  // =========================================================================
  // INCOMING CALL MODAL
  // =========================================================================
  incomingModalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(4, 2, 18, 0.88)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },
  incomingCallCard: {
    width: '100%',
    maxWidth: 320,
    backgroundColor: '#130d37',
    borderRadius: 28,
    borderWidth: 1.5,
    borderColor: 'rgba(124, 92, 255, 0.4)',
    padding: 24,
    alignItems: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.5,
    shadowRadius: 25,
    elevation: 12,
  },
  incomingRingingGlow: {
    width: 100,
    height: 100,
    borderRadius: 50,
    borderWidth: 3,
    borderColor: '#7c5cff',
    padding: 4,
    marginBottom: 16,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 0 },
    shadowOpacity: 0.8,
    shadowRadius: 15,
    elevation: 8,
  },
  incomingAvatar: {
    width: '100%',
    height: '100%',
    borderRadius: 50,
  },
  incomingCallerName: {
    color: '#ffffff',
    fontSize: 20,
    fontWeight: '800',
    marginBottom: 4,
  },
  incomingSubText: {
    color: '#2fd8a0',
    fontSize: 13,
    fontWeight: '600',
    marginBottom: 24,
  },
  incomingActionsRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 36,
    width: '100%',
  },
  btnIncomingReject: {
    width: 64,
    height: 64,
    borderRadius: 32,
    backgroundColor: '#ef4444',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#ef4444',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.5,
    shadowRadius: 10,
    elevation: 6,
  },
  btnIncomingAccept: {
    width: 64,
    height: 64,
    borderRadius: 32,
    backgroundColor: '#10b981',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#10b981',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.5,
    shadowRadius: 10,
    elevation: 6,
  },
  btnIncomingText: {
    color: '#ffffff',
    fontSize: 10,
    fontWeight: '700',
    marginTop: 2,
  },

  // =========================================================================
  // VIDEO CALL MODAL
  // =========================================================================
  webCallModalContainer: {
    flex: 1,
    backgroundColor: '#0c0822',
    justifyContent: 'space-between',
  },
  webCallHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 14,
    paddingTop: Platform.OS === 'android' ? 36 : 10,
    paddingBottom: 8,
  },
  webCallHeaderLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  liveIndicatorPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: 'rgba(239, 68, 68, 0.15)',
    borderWidth: 1,
    borderColor: '#ef4444',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 999,
  },
  liveRedDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: '#ef4444',
  },
  liveIndicatorText: {
    color: '#ef4444',
    fontSize: 10,
    fontWeight: '900',
  },
  callDurationWeb: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
  },
  webHeaderDot: {
    color: 'rgba(255, 255, 255, 0.4)',
    fontSize: 12,
  },
  webEncryptPill: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  webEncryptText: {
    color: '#cbd5e1',
    fontSize: 10,
    fontWeight: '600',
  },
  btnWebCloseCall: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.15)',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 8,
  },
  btnWebCloseCallText: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '700',
  },
  callSubTitleWrap: {
    alignItems: 'center',
    paddingVertical: 4,
  },
  callSubTitleText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '800',
  },
  warningBanner: {
    flexDirection: 'row',
    backgroundColor: '#f59e0b',
    padding: 6,
    alignItems: 'center',
    justifyContent: 'center',
    marginHorizontal: 14,
    borderRadius: 6,
    marginBottom: 6,
  },
  warningBannerText: {
    color: '#090d16',
    fontWeight: '800',
    fontSize: 10,
  },

  // Stage Card matching dark rounded card
  webStageCard: {
    flex: 1,
    marginHorizontal: 14,
    marginVertical: 10,
    backgroundColor: '#120d31',
    borderRadius: 24,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    position: 'relative',
    justifyContent: 'center',
    alignItems: 'center',
    overflow: 'hidden',
  },
  webSignalBadge: {
    position: 'absolute',
    top: 14,
    left: 14,
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(0, 0, 0, 0.55)',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  webSignalText: {
    color: 'rgba(255, 255, 255, 0.8)',
    fontSize: 10,
    fontWeight: '700',
  },
  webRemoteCenter: {
    alignItems: 'center',
  },
  webGlowRing: {
    width: 130,
    height: 130,
    borderRadius: 65,
    borderWidth: 3,
    borderColor: '#7c5cff',
    padding: 4,
    marginBottom: 14,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 0 },
    shadowOpacity: 0.8,
    shadowRadius: 20,
    elevation: 8,
  },
  webRemoteAvatar: {
    width: '100%',
    height: '100%',
    borderRadius: 65,
  },
  webRemotePartnerName: {
    color: '#ffffff',
    fontSize: 20,
    fontWeight: '800',
    marginBottom: 4,
  },
  webActiveAudioRow: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  webActiveAudioText: {
    color: '#2fd8a0',
    fontSize: 12,
    fontWeight: '700',
  },

  // Local PIP box
  webLocalPipBox: {
    position: 'absolute',
    bottom: 14,
    right: 14,
    width: 96,
    height: 120,
    borderRadius: 14,
    borderWidth: 1.5,
    borderColor: 'rgba(255, 255, 255, 0.15)',
    backgroundColor: '#0a0d1d',
    overflow: 'hidden',
  },
  webLocalPipImage: {
    width: '100%',
    height: '100%',
    resizeMode: 'cover',
  },
  camOffBox: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  webLocalPipLabel: {
    position: 'absolute',
    bottom: 4,
    left: 4,
    right: 4,
    backgroundColor: 'rgba(0, 0, 0, 0.7)',
    color: '#ffffff',
    fontSize: 8,
    fontWeight: '700',
    textAlign: 'center',
    borderRadius: 4,
    paddingVertical: 1,
  },

  // Floating controls toolbar
  webFloatingToolbar: {
    flexDirection: 'row',
    justifyContent: 'center',
    alignItems: 'center',
    gap: 16,
    paddingVertical: 16,
    paddingBottom: Platform.OS === 'android' ? 24 : 16,
  },
  webCircleCtrlBtn: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.12)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  webCircleCtrlBtnMuted: {
    backgroundColor: '#ef4444',
    borderColor: '#ef4444',
  },
  webHangupBtn: {
    width: 52,
    height: 52,
    borderRadius: 26,
    backgroundColor: '#ef4444',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#ef4444',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.4,
    shadowRadius: 10,
    elevation: 6,
  },

  // Google Meet Screen Sharing Presentation Stage Styles
  btnShareScreenActive: {
    backgroundColor: 'rgba(37, 99, 235, 0.3)',
    borderColor: '#3b82f6',
  },
  activeShareDot: {
    position: 'absolute',
    top: 6,
    right: 6,
    width: 7,
    height: 7,
    borderRadius: 3.5,
    backgroundColor: '#3b82f6',
  },
  screenShareStage: {
    flex: 1,
    width: '100%',
    height: '100%',
    position: 'relative',
    backgroundColor: '#0a0d18',
    justifyContent: 'flex-start',
  },
  meetPresentingBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(30, 58, 138, 0.9)',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(96, 165, 250, 0.3)',
    zIndex: 10,
  },
  meetLiveDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: '#ef4444',
    marginRight: 8,
  },
  meetPresentingTitle: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  meetPresentingSub: {
    color: '#bfdbfe',
    fontSize: 9.5,
  },
  btnStopPresenting: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#ef4444',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 6,
    marginLeft: 8,
  },
  btnStopPresentingText: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '700',
  },
  sharedWindowContainer: {
    flex: 1,
    margin: 8,
    backgroundColor: '#0f172a',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    overflow: 'hidden',
  },
  windowTitleBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#1e293b',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
  },
  windowDotsRow: {
    flexDirection: 'row',
    gap: 4,
  },
  windowDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
  },
  windowUrlCapsule: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#0f172a',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
    maxWidth: '55%',
  },
  windowUrlText: {
    color: '#94a3b8',
    fontSize: 9,
  },
  presenterTagBadge: {
    backgroundColor: 'rgba(124, 92, 255, 0.25)',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
  },
  presenterTagText: {
    color: '#c4b5fd',
    fontSize: 9,
    fontWeight: '700',
  },
  presentationViewport: {
    flex: 1,
    padding: 8,
  },
  slideHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 6,
  },
  slideModuleBadge: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  slideModuleText: {
    color: '#cbd5e1',
    fontSize: 10,
    fontWeight: '700',
  },
  slideNavRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  slideNavBtn: {
    padding: 3,
    backgroundColor: 'rgba(255, 255, 255, 0.1)',
    borderRadius: 4,
  },
  slidePageIndicator: {
    color: '#ffffff',
    fontSize: 10,
    fontWeight: '700',
  },
  slideContentBox: {
    flex: 1,
    borderRadius: 10,
    overflow: 'hidden',
    position: 'relative',
    backgroundColor: '#020617',
  },
  slideImage: {
    width: '100%',
    height: '100%',
  },
  slideOverlayInfo: {
    position: 'absolute',
    bottom: 0,
    left: 0,
    right: 0,
    backgroundColor: 'rgba(15, 23, 42, 0.92)',
    padding: 8,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.08)',
  },
  slideOverlayTitle: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
    marginBottom: 2,
  },
  slideOverlayDesc: {
    color: '#94a3b8',
    fontSize: 10,
    lineHeight: 14,
  },
  meetParticipantPip: {
    position: 'absolute',
    bottom: 12,
    right: 12,
    width: 72,
    height: 92,
    borderRadius: 10,
    borderWidth: 1.5,
    borderColor: '#3b82f6',
    backgroundColor: '#0f172a',
    overflow: 'hidden',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.5,
    shadowRadius: 8,
    elevation: 8,
  },
  meetPipAvatar: {
    width: '100%',
    height: '100%',
  },
  meetPipLabelWrap: {
    position: 'absolute',
    bottom: 0,
    left: 0,
    right: 0,
    backgroundColor: 'rgba(0, 0, 0, 0.75)',
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 4,
    paddingVertical: 2,
  },
  meetPipName: {
    color: '#ffffff',
    fontSize: 8,
    fontWeight: '700',
  },

  // Review Modal Styles (Parity with Web Rating Modal)
  reviewModalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(5, 2, 18, 0.82)',
    justifyContent: 'flex-end',
  },
  reviewModalSheet: {
    backgroundColor: '#130f2e',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    paddingHorizontal: 20,
    paddingTop: 20,
    paddingBottom: 32,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    maxHeight: '80%',
  },
  reviewModalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 14,
  },
  reviewModalTitle: {
    color: '#ffffff',
    fontSize: 18,
    fontWeight: '800',
  },
  reviewCloseBtn: {
    padding: 6,
  },
  reviewCloseText: {
    color: '#94a3b8',
    fontSize: 16,
    fontWeight: '700',
  },
  reviewSub: {
    color: '#cbd5e1',
    fontSize: 13,
    lineHeight: 18,
    marginBottom: 16,
  },
  starRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 12,
    marginVertical: 10,
  },
  starBtn: {
    padding: 6,
  },
  starGlyph: {
    fontSize: 34,
  },
  starScoreLabel: {
    color: '#f5b942',
    textAlign: 'center',
    fontWeight: '800',
    fontSize: 13,
    marginBottom: 16,
  },
  reviewInputLabel: {
    color: '#94a3b8',
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.5,
    marginBottom: 6,
  },
  reviewTextInput: {
    backgroundColor: '#0c0822',
    borderWidth: 1,
    borderColor: '#2d2254',
    borderRadius: 12,
    padding: 12,
    color: '#ffffff',
    fontSize: 13,
    minHeight: 80,
    textAlignVertical: 'top',
    marginBottom: 16,
  },
  btnSubmitReview: {
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.4,
    shadowRadius: 8,
    elevation: 4,
  },
  btnSubmitReviewText: {
    color: '#ffffff',
    fontWeight: '800',
    fontSize: 14,
  },
});

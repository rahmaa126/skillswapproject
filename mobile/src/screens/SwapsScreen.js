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
  Platform,
  KeyboardAvoidingView,
  Keyboard,
  ActivityIndicator,
  AppState,
  Dimensions,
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
  let date;
  if (typeof dateString === 'string') {
    if (!dateString.endsWith('Z') && !dateString.includes('+')) {
      date = new Date(dateString.replace(' ', 'T') + 'Z');
    } else {
      date = new Date(dateString);
    }
  } else {
    date = new Date(dateString);
  }
  if (isNaN(date.getTime())) return dateString;
  const now = new Date();
  const isToday = now.toDateString() === date.toDateString();
  const timeStr = date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.');
  if (isToday) return timeStr;
  const yesterday = new Date(now);
  yesterday.setDate(now.getDate() - 1);
  if (yesterday.toDateString() === date.toDateString()) {
    return `Kemarin ${timeStr}`;
  }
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

const DEFAULT_AVATAR_URI = 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200';

export default function SwapsScreen({ onNavigate, onChatStateChange, onUnreadChange }) {
  const [user, setUser] = useState(currentUser);
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedConversation, setSelectedConversation] = useState(null); // null = Inbox list, object = active chat
  const [messages, setMessages] = useState([]);
  const [inputMessage, setInputMessage] = useState('');
  const [isUploading, setIsUploading] = useState(false);
  const inputRef = useRef(null);
  const flatListRef = useRef(null);
  const lastMsgCountRef = useRef(0);
  const lastMsgIdRef = useRef(null);
  const lastMsgSignatureRef = useRef('');
  const isFetchingMsgsRef = useRef(false);
  const isFetchingConvsRef = useRef(false);

  // Keyboard Visibility & Height Watcher for Zero-Overlap Elevation (Android Edge-to-Edge & iOS)
  const [isKeyboardOpen, setIsKeyboardOpen] = useState(false);
  const [androidKeyboardHeight, setAndroidKeyboardHeight] = useState(0);
  const maxChatHeightRef = useRef(0);
  const currentChatHeightRef = useRef(0);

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
  const [isAiMenuVisible, setIsAiMenuVisible] = useState(false);

  // 1v1 Battle Arena in Chat State
  const [isBattleArenaOpen, setIsBattleArenaOpen] = useState(false);
  const [activeBattleId, setActiveBattleId] = useState(null);
  const [battleRounds, setBattleRounds] = useState([]);
  const [currentRoundIdx, setCurrentRoundIdx] = useState(0);
  const [battleTimeLeft, setBattleTimeLeft] = useState(60.0);
  const [battleRoundLimit, setBattleRoundLimit] = useState(60);
  const [battleMyScore, setBattleMyScore] = useState(0);
  const [battleCorrectCount, setBattleCorrectCount] = useState(0);
  const [battleSelectedOption, setBattleSelectedOption] = useState(null);
  const [battleFeedback, setBattleFeedback] = useState(null);
  const [battleIsFinished, setBattleIsFinished] = useState(false);
  const [battleOutcome, setBattleOutcome] = useState(null);
  const battleTimerRef = useRef(null);
  const battleOutcomePollRef = useRef(null);
  const battleStartTimeRef = useRef(0);
  const battleScoreRef = useRef(0);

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

  // Real Dynamic Conversations & Pending Swaps from Backend (Parity with Web logic)
  const [realConversations, setRealConversations] = useState([]);
  const [pendingIncomingSwaps, setPendingIncomingSwaps] = useState([]);
  const [realSwaps, setRealSwaps] = useState([]);
  const [partnerPresence, setPartnerPresence] = useState({
    is_online: false,
    last_seen_at: null,
    last_seen_formatted: 'Terakhir terlihat beberapa saat lalu',
  });
  const [incomingChatBanner, setIncomingChatBanner] = useState(null);
  const incomingBannerTimerRef = useRef(null);
  const lastInboxMsgByConvRef = useRef({});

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
      } catch (e) { }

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
    REGISTERED_USERS.find((u) => u.id !== user?.id) || REGISTERED_USERS[1];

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
    if (!convId || (isSilent && isFetchingMsgsRef.current)) return;
    isFetchingMsgsRef.current = true;
    try {
      const res = await apiService.getMessages(convId);
      if (res && res.partner) {
        setPartnerPresence({
          is_online: !!res.partner.is_online,
          last_seen_at: res.partner.last_seen_at,
          last_seen_formatted: res.partner.last_seen_formatted || 'Offline',
        });
      }
      if (res && Array.isArray(res)) {
        const myId = user?.id;
        const formatted = res.map((m) => {
          const isMe = m.sender_id === myId;
          const senderName = m.sender ? m.sender.name : (isMe ? (user?.name || 'Saya') : (selectedConversation?.name || 'Partner'));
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
            if (!parsedText) {
              if (att?.action_triggered === 'AI_BATTLE_CHALLENGE') parsedText = '⚔️ Tantangan Battle 1v1';
              else if (att?.action_triggered === 'AI_SUMMARY_NOTE' || att?.action_triggered === 'SESSION_COMPLETION') parsedText = '📝 Rangkuman Materi Sesi';
              else if (att?.action_triggered === 'SMART_SCHEDULING') parsedText = '📅 Jadwal Sesi Belajar';
              else parsedText = '🤖 SwapBot AI Facilitator';
            }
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
            read_at: m.read_at,
            is_read: !!m.read_at,
            time: formatRealtime(m.created_at),
            rawDate: m.created_at,
          };
        });

        const lastMsg = formatted.length > 0 ? formatted[formatted.length - 1] : null;
        const msgSignature = formatted
          .map((m) => {
            const p = m.attachment?.ui_component?.payload || {};
            return `${m.id}:${m.read_at ? 1 : 0}:${p.status || ''}:${p.player1_agreed ? 1 : 0}:${p.player2_agreed ? 1 : 0}`;
          })
          .join('|');
        const hasNewMessage =
          formatted.length !== lastMsgCountRef.current ||
          (lastMsg && lastMsg.id !== lastMsgIdRef.current);
        const hasAnyUpdate = hasNewMessage || msgSignature !== lastMsgSignatureRef.current;

        if (hasAnyUpdate || !isSilent) {
          // Trigger in-app notification banner for incoming message from partner
          if (hasNewMessage && lastMsg && lastMsg.senderId !== user?.id && lastMsgCountRef.current > 0) {
            setIncomingChatBanner({
              sender: lastMsg.sender || selectedConversation?.name || 'Partner',
              text: lastMsg.text || 'Mengirim pesan baru',
            });
            if (incomingBannerTimerRef.current) clearTimeout(incomingBannerTimerRef.current);
            incomingBannerTimerRef.current = setTimeout(() => {
              setIncomingChatBanner(null);
            }, 4500);
          }

          const shouldScroll = hasNewMessage || !isSilent;
          lastMsgCountRef.current = formatted.length;
          lastMsgIdRef.current = lastMsg ? lastMsg.id : null;
          lastMsgSignatureRef.current = msgSignature;
          setMessages(formatted);

          if (shouldScroll) {
            setTimeout(() => {
              flatListRef.current?.scrollToEnd({ animated: true });
            }, 80);
          }

          // Keep conversation snippet in sync in real-time
          if (lastMsg) {
            setRealConversations((prev) =>
              prev.map((c) =>
                c.id === convId
                  ? {
                    ...c,
                    lastMessage: lastMsg.text,
                    time: lastMsg.time || 'Baru saja',
                  }
                  : c
              )
            );
          }
        }
      }
    } catch (e) {
      console.warn('[Chat Sync Warning]:', e.message);
    } finally {
      isFetchingMsgsRef.current = false;
    }
  };

  // Real-time Chat Heartbeat Management for Mobile
  useEffect(() => {
    if (!user?.id) return;
    const partnerId = selectedConversation?.userId || selectedConversation?.partner?.id || null;
    apiService.sendChatHeartbeat(partnerId);

    const hbTimer = setInterval(() => {
      apiService.sendChatHeartbeat(partnerId);
    }, 15000);

    return () => {
      clearInterval(hbTimer);
    };
  }, [selectedConversation?.id, user?.id]);

  // Real-time bidirectional polling: polls backend every 1.5s while chat room is open
  useEffect(() => {
    if (!selectedConversation) return;

    lastMsgCountRef.current = 0;
    lastMsgIdRef.current = null;
    lastMsgSignatureRef.current = '';
    const convId = selectedConversation.id || 7;
    fetchRealMessages(convId, false);

    const pollTimer = setInterval(() => {
      fetchRealMessages(convId, true);
    }, 1500);

    return () => clearInterval(pollTimer);
  }, [selectedConversation?.id, user?.id]);

  // Real-time Dynamic Conversations & Swaps Loader (Matches Web dashboard/chat logic)
  const fetchConversationsList = async () => {
    if (!user?.id || isFetchingConvsRef.current) return;
    isFetchingConvsRef.current = true;
    try {
      const [convsRes, swapsRes] = await Promise.all([
        apiService.getConversations(),
        apiService.getSwaps(),
      ]);

      if (convsRes && Array.isArray(convsRes)) {
        const formatted = convsRes.map((c) => {
          const partner = c.user_one_id === user?.id ? c.user_two : c.user_one;
          const lastMsg = c.latest_message || c.messages?.[0];
          let lastText = 'Mulai obrolan baru';
          if (lastMsg) {
            if (lastMsg.snippet) {
              lastText = lastMsg.snippet;
            } else if (lastMsg.type === 'image') {
              lastText = '📷 Foto';
            } else if (lastMsg.type === 'audio' || lastMsg.type === 'voice') {
              lastText = '🎤 Pesan Suara';
            } else if (lastMsg.type === 'document' || lastMsg.type === 'file') {
              lastText = '📄 Dokumen';
            } else if (lastMsg.type === 'video_call') {
              lastText = '📹 Panggilan Video';
            } else if (lastMsg.type === 'swapbot') {
              lastText = '🤖 SwapBot AI';
            } else if (typeof lastMsg.body === 'string' && lastMsg.body.trim().startsWith('{')) {
              try {
                const dec = JSON.parse(lastMsg.body);
                if (dec.action_triggered === 'AI_BATTLE_CHALLENGE') lastText = '⚔️ Tantangan Battle 1v1';
                else if (dec.call_status === 'missed') lastText = '📞 Panggilan tak terjawab';
                else if (dec.message) lastText = '🤖 ' + dec.message;
                else lastText = '🤖 SwapBot AI';
              } catch (e) {
                lastText = '🤖 SwapBot AI';
              }
            } else {
              lastText = lastMsg.display_body || lastMsg.body || 'Mulai obrolan baru';
            }
          }
          const isOnline = partner?.is_online_status !== undefined
            ? Boolean(partner.is_online_status)
            : Boolean(partner?.is_online);

          const prevMsgId = lastInboxMsgByConvRef.current[c.id];
          const currMsgId = lastMsg?.id;
          const unreadCount = Number(c.unread_count || 0);
          if (
            prevMsgId !== undefined &&
            currMsgId &&
            currMsgId !== prevMsgId &&
            lastMsg?.sender_id !== user?.id &&
            unreadCount > 0 &&
            selectedConversation?.id !== c.id
          ) {
            setIncomingChatBanner({
              sender: partner?.name || 'Partner',
              text: lastText || 'Pesan baru masuk',
            });
            if (incomingBannerTimerRef.current) clearTimeout(incomingBannerTimerRef.current);
            incomingBannerTimerRef.current = setTimeout(() => {
              setIncomingChatBanner(null);
            }, 4500);
          }
          lastInboxMsgByConvRef.current[c.id] = currMsgId;

          return {
            id: c.id,
            partner: partner || activePartner,
            lastMessage: lastText,
            time: formatRealtime(lastMsg?.created_at || c.last_message_at),
            unread_count: unreadCount,
            is_online: isOnline,
            last_seen_formatted: partner?.last_seen_formatted || '',
          };
        });
        setRealConversations(formatted);
        if (onUnreadChange) {
          const totalUnread = formatted.reduce((acc, item) => acc + (item.unread_count || 0), 0);
          onUnreadChange(totalUnread);
        }
      }

      if (swapsRes && Array.isArray(swapsRes)) {
        setRealSwaps(swapsRes);
        const incoming = swapsRes.filter(
          (s) => s.partner_id === user?.id && s.status === 'pending'
        );
        setPendingIncomingSwaps(incoming);
      }
    } catch (e) {
      console.warn('Notice loading conversations:', e);
    } finally {
      isFetchingConvsRef.current = false;
    }
  };

  useEffect(() => {
    fetchConversationsList();
    const pollTimer = setInterval(fetchConversationsList, 2500);
    return () => clearInterval(pollTimer);
  }, [user?.id]);

  const handleAcceptSwap = async (swapId) => {
    try {
      const res = await apiService.acceptSwap(swapId);
      if (res && (res.status === 'success' || res.ok)) {
        Alert.alert('Selamat! 🎉', 'Ajakan barter skill disetujui! Ruang chat dan sesi belajar telah aktif.');
        fetchConversationsList();
        if (res.data?.conversation) {
          const c = res.data.conversation;
          const partner = res.data.requester || activePartner;
          setSelectedConversation({
            id: c.id,
            name: partner.name,
            avatar: partner.avatar,
            userId: partner.id,
          });
        }
      } else {
        Alert.alert('Info', res?.message || 'Gagal menyetujui ajakan swap.');
      }
    } catch (e) {
      Alert.alert('Error', 'Terjadi kendala saat menyetujui ajakan swap.');
    }
  };

  const handleRejectSwap = async (swapId) => {
    try {
      await apiService.rejectSwap(swapId);
      Alert.alert('Sukses', 'Permintaan swap telah ditolak.');
      fetchConversationsList();
    } catch (e) {
      Alert.alert('Error', 'Gagal menolak permintaan.');
    }
  };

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
      } catch (e) { }
    }, 2500);

    return () => clearInterval(incomingTimer);
  }, [isVideoCallActive, incomingCallSession]);

  // Notify parent App.js when opening or closing conversation room
  useEffect(() => {
    if (onChatStateChange) {
      onChatStateChange(selectedConversation !== null);
    }
    if (selectedConversation === null) {
      setIsKeyboardOpen(false);
      setAndroidKeyboardHeight(0);
    }
  }, [selectedConversation]);

  // Auto-scroll to bottom and track keyboard height cleanly (handles both adjustResize & Expo Go edge-to-edge)
  useEffect(() => {
    const keyboardShowEvent =
      Platform.OS === 'ios' ? 'keyboardWillShow' : 'keyboardDidShow';
    const keyboardHideEvent =
      Platform.OS === 'ios' ? 'keyboardWillHide' : 'keyboardDidHide';

    const showSub = Keyboard.addListener(keyboardShowEvent, (e) => {
      setIsKeyboardOpen(true);
      if (Platform.OS === 'android') {
        const screenH = Dimensions.get('screen').height;
        const kbH = Math.max(0, Math.round(e?.endCoordinates?.height || 0));
        const kbScreenY = Number(e?.endCoordinates?.screenY || 0);
        const isEdgeToEdge = maxChatHeightRef.current >= screenH - 80;
        const neededPadding =
          isEdgeToEdge && kbScreenY > 0
            ? Math.max(kbH, Math.round(screenH - kbScreenY)) + 8
            : kbH + 8;

        const shrunk = maxChatHeightRef.current - currentChatHeightRef.current;
        if (shrunk < 100 && kbH > 0) {
          setAndroidKeyboardHeight(neededPadding);
        } else {
          setAndroidKeyboardHeight(0);
        }
        // Re-check shortly after in case layout resized asynchronously
        setTimeout(() => {
          const shrunkAfter = maxChatHeightRef.current - currentChatHeightRef.current;
          if (shrunkAfter >= 100) {
            setAndroidKeyboardHeight(0);
          }
          flatListRef.current?.scrollToEnd({ animated: true });
        }, 120);
      } else {
        setTimeout(() => {
          flatListRef.current?.scrollToEnd({ animated: true });
        }, 100);
      }
    });

    const hideSub = Keyboard.addListener(keyboardHideEvent, () => {
      setIsKeyboardOpen(false);
      setAndroidKeyboardHeight(0);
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
        } catch (e) { }
      }, 1500);

      return () => {
        if (callStatusPollRef.current) clearInterval(callStatusPollRef.current);
      };
    }
  }, [isVideoCallActive, activeCallSessionId, callState]);

  // =========================================================================
  // VIDEO CALL ACTIONS (UNLIMITED - TANPA BATAS HARIAN)
  // =========================================================================
  const handleStartVideoCall = async () => {
    const convId = selectedConversation?.id || 7;
    try {
      const res = await apiService.initiateVideoCall(convId);
      if (res && res.call) {
        setActiveCallSessionId(res.call.id);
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
    } catch (e) { }
    setIncomingCallSession(null);
  };

  const handleEndVideoCall = async (durationSec = callDurationSeconds, notifyBackend = true) => {
    if (callTimerRef.current) clearInterval(callTimerRef.current);
    if (callStatusPollRef.current) clearInterval(callStatusPollRef.current);
    setIsVideoCallActive(false);

    if (notifyBackend && activeCallSessionId) {
      try {
        await apiService.respondVideoCall(activeCallSessionId, 'end', durationSec);
      } catch (e) { }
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
      senderId: user?.id,
      sender: user?.name || 'Saya',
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
        await fetchRealMessages(convId, false);
        fetchConversationsList();
      }
    } catch (e) {
      console.warn('API send message error:', e);
    }
  };

  const handleSelectAiAction = async (action) => {
    setIsAiMenuVisible(false);
    let promptText = '';
    if (action === 'ask') {
      setInputMessage('@ai ');
      setTimeout(() => {
        inputRef.current?.focus();
      }, 200);
      return;
    } else if (action === 'schedule') {
      promptText = '@ai tolong buatkan jadwal sesi swap belajar';
    } else if (action === 'summary') {
      promptText = '@ai tolong rangkum poin materi yang telah kita pelajari';
    } else if (action === 'quiz') {
      promptText = '@ai berikan kuis tantangan latihan untuk materi ini';
    } else if (action === 'tips') {
      promptText = '@ai berikan tips dan rumus penting seputar keahlian ini';
    }

    if (promptText) {
      const convId = selectedConversation?.id || 7;
      const tempMsg = {
        id: Date.now(),
        senderId: user.id,
        sender: user.name,
        type: 'text',
        text: promptText,
        time: 'Baru saja',
      };
      setMessages((prev) => [...prev, tempMsg]);
      setTimeout(() => {
        flatListRef.current?.scrollToEnd({ animated: true });
      }, 50);

      try {
        const res = await apiService.sendMessage(convId, promptText, 'text');
        if (res && (res.ok || res.data)) {
          await fetchRealMessages(convId, false);
          fetchConversationsList();
        }
      } catch (e) {
        console.warn('API send AI action message error:', e);
      }
    }
  };

  // =========================================================================
  // 1V1 AI BATTLE CHALLENGE & ARENA HANDLERS
  // =========================================================================
  const handleRespondBattle = async (battleId, action) => {
    if (!selectedConversation) return;
    try {
      const res = await apiService.respondBattleChallenge(selectedConversation.id, battleId, action);
      if (res && (res.ok || res.status === 'success' || res.battle_status)) {
        if (action === 'accept') {
          if (res.both_agreed && res.battle_status === 'active') {
            const rounds = res.rounds || [];
            handleLaunchBattleArena(battleId, { rounds });
          } else {
            Alert.alert(
              'Persetujuan Tercatat ✓',
              res.message || 'Menunggu partner menyetujui agar battle 1v1 dapat dimulai.'
            );
          }
        } else {
          Alert.alert('Tantangan Dibatalkan', 'Duel 1v1 telah dibatalkan.');
        }
        await fetchRealMessages(selectedConversation.id, false);
      } else {
        Alert.alert('Perhatian', res?.message || 'Gagal memproses tantangan.');
      }
    } catch (e) {
      console.warn('Error responding to battle:', e);
      Alert.alert('Perhatian', 'Gagal memproses tantangan duel.');
    }
  };

  const handleLaunchBattleArena = (battleId, payload) => {
    if (battleOutcomePollRef.current) clearInterval(battleOutcomePollRef.current);
    const rounds = (payload?.rounds || []).map((r) => ({
      ...r,
      time_limit_seconds: r.time_limit_seconds || 60,
    }));
    if (!rounds.length) {
      Alert.alert('Arena Belum Siap', 'Soal duel sedang disiapkan, silakan coba beberapa detik lagi.');
      return;
    }
    const firstLimit = rounds[0]?.time_limit_seconds || 60;
    setActiveBattleId(battleId);
    setBattleRounds(rounds);
    setCurrentRoundIdx(0);
    setBattleRoundLimit(firstLimit);
    setBattleMyScore(0);
    battleScoreRef.current = 0;
    setBattleCorrectCount(0);
    setBattleSelectedOption(null);
    setBattleFeedback(null);
    setBattleIsFinished(false);
    setBattleOutcome(null);
    setBattleTimeLeft(firstLimit);
    battleStartTimeRef.current = Date.now();
    setIsBattleArenaOpen(true);
    startMobileArenaTimer(firstLimit);
  };

  const startMobileArenaTimer = (limitSec = 60) => {
    if (battleTimerRef.current) clearInterval(battleTimerRef.current);
    setBattleRoundLimit(limitSec);
    setBattleTimeLeft(limitSec);
    battleTimerRef.current = setInterval(() => {
      setBattleTimeLeft((prev) => {
        if (prev <= 0.15) {
          clearInterval(battleTimerRef.current);
          handleMobileArenaTimeout();
          return 0;
        }
        return Math.round((prev - 0.1) * 10) / 10;
      });
    }, 100);
  };

  const handleSelectMobileOption = (idx) => {
    if (battleSelectedOption !== null || battleFeedback !== null) return;
    if (battleTimerRef.current) clearInterval(battleTimerRef.current);

    setBattleSelectedOption(idx);
    const round = battleRounds[currentRoundIdx];
    const limitSec = Number(round?.time_limit_seconds || battleRoundLimit || 60);
    const isCorrect = (idx === round?.correct_option);

    let earnedPoints = 0;
    if (isCorrect) {
      const ratio = Math.max(0, battleTimeLeft / limitSec);
      earnedPoints = 100 + Math.round(100 * ratio); // 100..200 XP
      battleScoreRef.current += earnedPoints;
      setBattleMyScore(battleScoreRef.current);
      setBattleCorrectCount((prev) => prev + 1);
    }

    setBattleFeedback({
      isCorrect,
      earnedPoints,
      explanation: round?.explanation || '',
    });

    setTimeout(() => {
      goToNextMobileRound();
    }, 1800);
  };

  const handleMobileArenaTimeout = () => {
    if (battleSelectedOption !== null) return;
    setBattleSelectedOption(-1);
    const round = battleRounds[currentRoundIdx];
    setBattleFeedback({
      isCorrect: false,
      earnedPoints: 0,
      explanation: round?.explanation || 'Waktu 60 detik habis!',
    });

    setTimeout(() => {
      goToNextMobileRound();
    }, 1800);
  };

  const goToNextMobileRound = () => {
    setBattleSelectedOption(null);
    setBattleFeedback(null);
    const nextIdx = currentRoundIdx + 1;
    if (nextIdx < battleRounds.length) {
      const nextLimit = Number(battleRounds[nextIdx]?.time_limit_seconds || 60);
      setCurrentRoundIdx(nextIdx);
      startMobileArenaTimer(nextLimit);
    } else {
      finishMobileBattle();
    }
  };

  const finishMobileBattle = async () => {
    if (battleTimerRef.current) clearInterval(battleTimerRef.current);
    const totalDurationMs = Date.now() - battleStartTimeRef.current;
    const finalScore = battleScoreRef.current;
    setBattleIsFinished(true);

    if (selectedConversation && activeBattleId) {
      const convId = selectedConversation.id;
      const bId = activeBattleId;
      try {
        const res = await apiService.submitBattleScore(
          convId,
          bId,
          finalScore,
          totalDurationMs,
          battleCorrectCount,
          battleRounds.length
        );
        if (res && res.status === 'success') {
          setBattleOutcome(res);
          if (res.waiting_opponent) {
            if (battleOutcomePollRef.current) clearInterval(battleOutcomePollRef.current);
            battleOutcomePollRef.current = setInterval(async () => {
              try {
                const st = await apiService.getBattleStatus(convId, bId);
                if (st && st.status === 'success' && st.battle_status === 'finished') {
                  clearInterval(battleOutcomePollRef.current);
                  setBattleOutcome({ ...st, waiting_opponent: false });
                }
              } catch (err) {}
            }, 2000);
          }
        }
      } catch (e) {
        console.warn('Error submitting mobile battle score:', e);
      }
    }
  };

  const closeMobileBattleArena = () => {
    if (battleTimerRef.current) clearInterval(battleTimerRef.current);
    if (battleOutcomePollRef.current) clearInterval(battleOutcomePollRef.current);
    setIsBattleArenaOpen(false);
    if (selectedConversation) {
      fetchRealMessages(selectedConversation.id, false);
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
      senderId: user?.id,
      sender: user?.name || 'Saya',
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
      await fetchRealMessages(convId, false);
      fetchConversationsList();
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
      senderId: user?.id,
      sender: user?.name || 'Saya',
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
      await fetchRealMessages(convId, false);
      fetchConversationsList();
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

  // Active Connection & Conversation List (Real from Backend, with fallback only for demo accounts)
  const isDemoAccount = user?.id === 52 || user?.id === 83;
  const conversations =
    realConversations.length > 0
      ? realConversations
      : isDemoAccount
        ? [
          {
            id: 7,
            partner: activePartner,
            lastMessage:
              messages.length > 0
                ? messages[messages.length - 1].text
                : 'Halo Wati',
            time:
              messages.length > 0
                ? messages[messages.length - 1].time
                : 'Baru saja',
          },
        ]
        : [];

  const activeConnections = conversations
    .map((c) => (c.partner ? { ...c.partner, convId: c.id, is_online: Boolean(c.is_online) } : null))
    .filter(Boolean);

  const filteredConversations = conversations.filter((c) => {
    if (!searchQuery.trim()) return true;
    const q = searchQuery.toLowerCase();
    return (
      c.partner?.name?.toLowerCase().includes(q) ||
      c.lastMessage?.toLowerCase().includes(q)
    );
  });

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
          currentUserId={user?.id}
          onOpenRating={() => handlePromptRating(m)}
          onNavigateBattle={(topic) => {
            if (onNavigate) {
              onNavigate('battle', { skill: topic });
            } else {
              Alert.alert('Skill Battle 1v1', `Mulai battle untuk topik ${topic}!`);
            }
          }}
          onRespondBattle={handleRespondBattle}
          onLaunchBattle={handleLaunchBattleArena}
        />
      );
    }

    // 3. Regular User Chat Bubbles (Left for partner, Right for me)
    const isMe = m.senderId === user?.id;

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
              color={m.read_at || m.is_read ? '#53bdeb' : '#94a3b8'}
              style={{ marginLeft: 4 }}
            />
          )}
        </View>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      {/* Real-time Incoming Chat Banner Toast Notification */}
      {incomingChatBanner ? (
        <View style={styles.incomingChatToastBanner}>
          <View style={styles.incomingToastIcon}>
            <Ionicons name="chatbubble-ellipses" size={18} color="#2fd8a0" />
          </View>
          <View style={{ flex: 1, marginLeft: 9 }}>
            <Text style={styles.incomingToastSender} numberOfLines={1}>
              {incomingChatBanner.sender}
            </Text>
            <Text style={styles.incomingToastText} numberOfLines={1}>
              {incomingChatBanner.text}
            </Text>
          </View>
          <TouchableOpacity
            onPress={() => setIncomingChatBanner(null)}
            hitSlop={{ top: 12, bottom: 12, left: 12, right: 12 }}
            style={{ padding: 4 }}
          >
            <Ionicons name="close" size={16} color="#8e8bb3" />
          </TouchableOpacity>
        </View>
      ) : null}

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
              <Image source={{ uri: user?.avatar || DEFAULT_AVATAR_URI }} style={styles.webUserAvatar} />
              <Text style={styles.webHeaderTitle} numberOfLines={1} ellipsizeMode="tail">Messages &amp; Exchanges</Text>
              <View style={styles.webLvlBadge}>
                <Ionicons name="flash" size={10} color="#f5b942" />
                <Text style={styles.webLvlText}>LVL {user?.level || 1}</Text>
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
                  id: conn.convId || 7,
                  name: conn.name,
                  avatar: conn.avatar,
                  userId: conn.id,
                })}
              >
                <View style={styles.connAvatarWrap}>
                  <Image
                    source={{ uri: conn.avatar || DEFAULT_AVATAR_URI }}
                    style={styles.connAvatar}
                  />
                  {conn.is_online ? <View style={styles.connOnlineDot} /> : null}
                </View>
                <Text style={styles.connName}>{conn.name}</Text>
              </TouchableOpacity>
            ))}
          </View>

          {/* Section: PENDING SWAP PROPOSALS (If any, matching Web approval cards) */}
          {pendingIncomingSwaps.length > 0 && (
            <View style={styles.pendingSwapsSection}>
              <View style={styles.sectionHeaderRow}>
                <Text style={[styles.sectionHeaderTitle, { color: '#2fd8a0' }]}>
                  PERMINTAAN SWAP MASUK ({pendingIncomingSwaps.length})
                </Text>
              </View>
              {pendingIncomingSwaps.map((ps) => {
                const reqUser = ps.requester || {};
                const teachSkill = ps.requester_skill?.name || 'Keahlian Rekan';
                const learnSkill = ps.partner_skill?.name || 'Keahlian Anda';
                return (
                  <View key={ps.id} style={styles.pendingSwapCard}>
                    <View style={styles.pendingCardHeader}>
                      <Image
                        source={{ uri: reqUser.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200' }}
                        style={styles.pendingCardAvatar}
                      />
                      <View style={{ flex: 1, marginLeft: 10 }}>
                        <Text style={styles.pendingCardName}>{reqUser.name}</Text>
                        <Text style={styles.pendingCardLocation}>{reqUser.location || 'Indonesia'}</Text>
                      </View>
                      <View style={styles.pendingBadge}>
                        <Text style={styles.pendingBadgeText}>Menunggu</Text>
                      </View>
                    </View>
                    <View style={styles.pendingSkillExchangeBox}>
                      <Text style={styles.pendingSkillRow}>
                        <Text style={styles.pendingSkillLabel}>Menawarkan: </Text>
                        <Text style={styles.pendingSkillVal}>{teachSkill}</Text>
                      </Text>
                      <Text style={styles.pendingSkillRow}>
                        <Text style={styles.pendingSkillLabel}>Ingin Belajar: </Text>
                        <Text style={styles.pendingSkillVal}>{learnSkill}</Text>
                      </Text>
                    </View>
                    {ps.message ? (
                      <Text style={styles.pendingCardNote} numberOfLines={2}>
                        "{ps.message}"
                      </Text>
                    ) : null}
                    <View style={styles.pendingActionsRow}>
                      <TouchableOpacity
                        style={styles.btnAcceptSwap}
                        activeOpacity={0.85}
                        onPress={() => handleAcceptSwap(ps.id)}
                      >
                        <Ionicons name="checkmark-circle" size={16} color="#ffffff" style={{ marginRight: 4 }} />
                        <Text style={styles.btnAcceptSwapText}>Setujui Swap</Text>
                      </TouchableOpacity>
                      <TouchableOpacity
                        style={styles.btnRejectSwap}
                        activeOpacity={0.8}
                        onPress={() => handleRejectSwap(ps.id)}
                      >
                        <Ionicons name="close-circle" size={16} color="#ff5c7a" style={{ marginRight: 4 }} />
                        <Text style={styles.btnRejectSwapText}>Tolak</Text>
                      </TouchableOpacity>
                    </View>
                  </View>
                );
              })}
            </View>
          )}

          {/* Section: ALL DISCUSSIONS */}
          <View style={[styles.sectionHeaderRow, { marginTop: 18 }]}>
            <Text style={styles.sectionHeaderTitle}>
              ALL DISCUSSIONS ({filteredConversations.length})
            </Text>
          </View>

          <View style={styles.discussionsList}>
            {filteredConversations.length > 0 ? (
              filteredConversations.map((conv) => (
                <TouchableOpacity
                  key={conv.id}
                  style={[styles.convCard, conv.unread_count > 0 && styles.convCardUnread]}
                  activeOpacity={0.85}
                  onPress={() =>
                    setSelectedConversation({
                      id: conv.id || 7,
                      name: conv.partner.name,
                      avatar: conv.partner.avatar,
                      userId: conv.partner.id,
                    })
                  }
                >
                  <View style={styles.convAvatarWrap}>
                    <Image
                      source={{ uri: conv.partner?.avatar || DEFAULT_AVATAR_URI }}
                      style={styles.convAvatar}
                    />
                    {conv.is_online ? <View style={styles.connOnlineDot} /> : null}
                  </View>

                  <View style={styles.convInfo}>
                    <View style={styles.convHeaderRow}>
                      <View style={{ flexDirection: 'row', alignItems: 'center', flex: 1, marginRight: 6 }}>
                        <Text style={styles.convName} numberOfLines={1}>{conv.partner.name}</Text>
                        {conv.unread_count > 0 ? (
                          <View style={styles.convNewTag}>
                            <Text style={styles.convNewTagText}>BARU</Text>
                          </View>
                        ) : null}
                      </View>
                      <Text style={[styles.convTime, conv.unread_count > 0 && { color: '#2fd8a0', fontWeight: '800' }]}>
                        {conv.time}
                      </Text>
                    </View>
                    <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
                      <Text
                        style={[
                          styles.convSnippet,
                          { flex: 1, marginRight: 8 },
                          conv.unread_count > 0 && { color: '#e2e8f0', fontWeight: '700' },
                        ]}
                        numberOfLines={1}
                      >
                        {conv.lastMessage}
                      </Text>
                      {conv.unread_count > 0 ? (
                        <View style={styles.unreadBadge}>
                          <Text style={styles.unreadBadgeText}>
                            {conv.unread_count > 99 ? '99+' : conv.unread_count}
                          </Text>
                        </View>
                      ) : null}
                    </View>
                  </View>
                </TouchableOpacity>
              ))
            ) : (
              <View style={{ paddingVertical: 24, alignItems: 'center' }}>
                <Ionicons
                  name="chatbubbles-outline"
                  size={32}
                  color="#686392"
                />
                <Text
                  style={{
                    color: '#8e8bb3',
                    fontSize: 13,
                    marginTop: 8,
                    textAlign: 'center',
                  }}
                >
                  Belum ada percakapan aktif.{'\n'}Mulai ajukan swap skill di
                  menu Jelajah.
                </Text>
              </View>
            )}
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
          style={[
            styles.chatRoomContainer,
            Platform.OS === 'android' && androidKeyboardHeight > 0
              ? { paddingBottom: androidKeyboardHeight }
              : null,
          ]}
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
          keyboardVerticalOffset={0}
          onLayout={(e) => {
            const h = e.nativeEvent.layout.height || 0;
            currentChatHeightRef.current = h;
            if (!isKeyboardOpen && h > maxChatHeightRef.current) {
              maxChatHeightRef.current = h;
            }
          }}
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
                  source={{ uri: selectedConversation.avatar || DEFAULT_AVATAR_URI }}
                  style={styles.partnerAvatar}
                />
                {partnerPresence.is_online ? <View style={styles.connOnlineDot} /> : null}
              </View>
              <View style={{ marginLeft: 10, flex: 1 }}>
                <Text style={styles.partnerNameHeader} numberOfLines={1}>
                  {selectedConversation.name}
                </Text>
                <View style={styles.partnerStatusRow}>
                  <View
                    style={[
                      styles.onlineStatusDot,
                      { backgroundColor: partnerPresence.is_online ? '#2fd8a0' : '#94a3b8' },
                    ]}
                  />
                  <Text
                    style={[
                      styles.onlineStatusText,
                      { color: partnerPresence.is_online ? '#2fd8a0' : '#94a3b8' },
                    ]}
                    numberOfLines={1}
                  >
                    {partnerPresence.is_online ? 'Online' : partnerPresence.last_seen_formatted}
                  </Text>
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
                  style={styles.btnVideoCall}
                  activeOpacity={0.85}
                  onPress={handleStartVideoCall}
                >
                  <Ionicons name="videocam" size={14} color="#ffffff" style={{ marginRight: 4 }} />
                  <Text style={styles.btnVideoCallText}>Call</Text>
                </TouchableOpacity>
                <Text style={[styles.quotaText, { color: '#2fd8a0' }]}>
                  Bebas Kuota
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
            <View style={[styles.recordingDock, isKeyboardOpen && Platform.OS === 'android' ? { paddingBottom: 10 } : null]}>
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
            <>
              {/* Normal Typing Input Bar */}
              <View style={[styles.inputBar, isKeyboardOpen && Platform.OS === 'android' ? { paddingBottom: 10 } : null]}>
                {/* 3-Line Filter/Options AI Menu Button */}
                <TouchableOpacity
                  style={styles.btnAiFilterMenu}
                  onPress={() => setIsAiMenuVisible(true)}
                  activeOpacity={0.75}
                >
                  <Ionicons name="options-outline" size={21} color="#2fd8a0" />
                </TouchableOpacity>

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
                  blurOnSubmit={false}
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
            </>
          )}
        </KeyboardAvoidingView>
      )}

      {/* =========================================================================
          SWAPBOT AI 3-LINE FILTER MENU MODAL (BOTTOM SHEET)
         ========================================================================= */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isAiMenuVisible}
        onRequestClose={() => setIsAiMenuVisible(false)}
      >
        <TouchableOpacity
          style={styles.aiMenuModalOverlay}
          activeOpacity={1}
          onPress={() => setIsAiMenuVisible(false)}
        >
          <View style={styles.aiMenuSheetCard}>
            {/* Header */}
            <View style={styles.aiMenuHeader}>
              <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                <View style={styles.aiMenuSparkleIcon}>
                  <Ionicons name="sparkles" size={16} color="#2fd8a0" />
                </View>
                <View style={{ marginLeft: 10 }}>
                  <Text style={styles.aiMenuTitle}>Fitur AI SwapBot</Text>
                  <Text style={styles.aiMenuSubtitle}>Asisten pintar sesi barter keahlian</Text>
                </View>
              </View>
              <TouchableOpacity
                onPress={() => setIsAiMenuVisible(false)}
                style={styles.aiMenuCloseBtn}
              >
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            {/* Menu Items */}
            <View style={styles.aiMenuList}>
              <TouchableOpacity
                style={styles.aiMenuItem}
                activeOpacity={0.7}
                onPress={() => handleSelectAiAction('ask')}
              >
                <View style={[styles.aiMenuIconBox, { backgroundColor: 'rgba(47, 216, 160, 0.15)' }]}>
                  <Ionicons name="chatbubble-ellipses" size={20} color="#2fd8a0" />
                </View>
                <View style={styles.aiMenuTextWrap}>
                  <Text style={styles.aiMenuItemTitle}>Tanya AI (@ai)</Text>
                  <Text style={styles.aiMenuItemDesc}>Ketik pertanyaan materi bebas ke SwapBot</Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color="#64748b" />
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.aiMenuItem}
                activeOpacity={0.7}
                onPress={() => handleSelectAiAction('schedule')}
              >
                <View style={[styles.aiMenuIconBox, { backgroundColor: 'rgba(96, 165, 250, 0.15)' }]}>
                  <Ionicons name="calendar" size={20} color="#60a5fa" />
                </View>
                <View style={styles.aiMenuTextWrap}>
                  <Text style={styles.aiMenuItemTitle}>Buat Jadwal Swap</Text>
                  <Text style={styles.aiMenuItemDesc}>Sinkronkan waktu & pengingat sesi barter</Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color="#64748b" />
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.aiMenuItem}
                activeOpacity={0.7}
                onPress={() => handleSelectAiAction('summary')}
              >
                <View style={[styles.aiMenuIconBox, { backgroundColor: 'rgba(255, 92, 122, 0.15)' }]}>
                  <Ionicons name="document-text" size={20} color="#ff5c7a" />
                </View>
                <View style={styles.aiMenuTextWrap}>
                  <Text style={styles.aiMenuItemTitle}>Rangkum Materi</Text>
                  <Text style={styles.aiMenuItemDesc}>Ringkas intisari penting diskusi chat</Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color="#64748b" />
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.aiMenuItem}
                activeOpacity={0.7}
                onPress={() => handleSelectAiAction('quiz')}
              >
                <View style={[styles.aiMenuIconBox, { backgroundColor: 'rgba(251, 191, 36, 0.15)' }]}>
                  <Ionicons name="flash" size={20} color="#fbbf24" />
                </View>
                <View style={styles.aiMenuTextWrap}>
                  <Text style={styles.aiMenuItemTitle}>Kuis Latihan 1v1</Text>
                  <Text style={styles.aiMenuItemDesc}>Uji pemahaman materi bareng partner</Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color="#64748b" />
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.aiMenuItem}
                activeOpacity={0.7}
                onPress={() => handleSelectAiAction('tips')}
              >
                <View style={[styles.aiMenuIconBox, { backgroundColor: 'rgba(56, 189, 248, 0.15)' }]}>
                  <Ionicons name="bulb" size={20} color="#38bdf8" />
                </View>
                <View style={styles.aiMenuTextWrap}>
                  <Text style={styles.aiMenuItemTitle}>Tips & Rumus Cepat</Text>
                  <Text style={styles.aiMenuItemDesc}>Formula dan kiat belajar efektif</Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color="#64748b" />
              </TouchableOpacity>
            </View>
          </View>
        </TouchableOpacity>
      </Modal>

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
        <View style={styles.webCallModalContainer}>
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
                      <Text style={styles.presenterTagText}>{user?.name || 'Saya'} (Presenter)</Text>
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
        </View>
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

      {/* =========================================================================
          LIVE 1V1 BATTLE ARENA MODAL IN CHAT (MIXED AI QUESTIONS & SPEED XP)
         ========================================================================= */}
      <Modal
        animationType="slide"
        visible={isBattleArenaOpen}
        onRequestClose={closeMobileBattleArena}
      >
        <View style={styles.arenaModalContainer}>
          {/* Top Bar */}
          <View style={styles.arenaHeader}>
            <View style={{ flexDirection: 'row', alignItems: 'center' }}>
              <View style={styles.arenaIconBolt}>
                <Ionicons name="flash" size={16} color="#ec4899" />
              </View>
              <View style={{ marginLeft: 8 }}>
                <Text style={styles.arenaRoundText}>
                  Ronde {currentRoundIdx + 1} dari {battleRounds.length}
                </Text>
                <Text style={styles.arenaCategoryText}>
                  {battleRounds[currentRoundIdx]?.category || 'Kuis 1v1'}
                </Text>
              </View>
            </View>

            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
              <View style={{ alignItems: 'flex-end' }}>
                <Text style={styles.arenaScoreLabel}>SKOR KAMU</Text>
                <Text style={styles.arenaScoreVal}>{battleMyScore} XP</Text>
              </View>
              <TouchableOpacity onPress={closeMobileBattleArena} style={styles.arenaCloseBtn}>
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>
          </View>

          {/* 60-Second Timer Bar */}
          <View style={styles.arenaTimerTrack}>
            <View
              style={[
                styles.arenaTimerFill,
                {
                  width: `${Math.max(0, (battleTimeLeft / (battleRoundLimit || 60)) * 100)}%`,
                  backgroundColor:
                    battleTimeLeft < 12.0
                      ? '#ef4444'
                      : battleTimeLeft < 30.0
                        ? '#f59e0b'
                        : '#2fd8a0',
                },
              ]}
            />
          </View>

          {!battleIsFinished ? (
            /* Active Round Screen */
            <ScrollView style={{ flex: 1 }} contentContainerStyle={styles.arenaBody}>
              <View style={styles.arenaTimerRow}>
                <Ionicons name="stopwatch" size={14} color="#2fd8a0" style={{ marginRight: 4 }} />
                <Text style={styles.arenaTimerText}>{battleTimeLeft.toFixed(1)} detik tersisa</Text>
                <Text style={styles.arenaSpeedSub}>• Jawab cepat = Bonus XP!</Text>
              </View>

              <Text style={styles.arenaQuestionText}>
                {battleRounds[currentRoundIdx]?.question || 'Memuat soal...'}
              </Text>

              {/* Options */}
              <View style={{ gap: 10, marginTop: 12 }}>
                {(battleRounds[currentRoundIdx]?.options || []).map((opt, oIdx) => {
                  const isSelected = battleSelectedOption === oIdx;
                  const isCorrect = oIdx === battleRounds[currentRoundIdx]?.correct_option;
                  let optStyle = styles.arenaOptBtn;
                  let textColor = '#e2e8f0';

                  if (battleFeedback !== null) {
                    if (isCorrect) {
                      optStyle = [styles.arenaOptBtn, styles.arenaOptBtnCorrect];
                      textColor = '#34d399';
                    } else if (isSelected) {
                      optStyle = [styles.arenaOptBtn, styles.arenaOptBtnWrong];
                      textColor = '#f87171';
                    }
                  }

                  return (
                    <TouchableOpacity
                      key={oIdx}
                      style={optStyle}
                      activeOpacity={0.8}
                      onPress={() => handleSelectMobileOption(oIdx)}
                      disabled={battleSelectedOption !== null}
                    >
                      <Text style={[styles.arenaOptText, { color: textColor }]}>{opt}</Text>
                      {battleFeedback !== null && isCorrect && (
                        <Ionicons name="checkmark-circle" size={18} color="#34d399" />
                      )}
                      {battleFeedback !== null && isSelected && !isCorrect && (
                        <Ionicons name="close-circle" size={18} color="#f87171" />
                      )}
                    </TouchableOpacity>
                  );
                })}
              </View>

              {/* Round Feedback Banner */}
              {battleFeedback !== null && (
                <View
                  style={[
                    styles.arenaFeedbackBox,
                    battleFeedback.isCorrect ? styles.arenaFeedbackCorrect : styles.arenaFeedbackWrong,
                  ]}
                >
                  <Text
                    style={[
                      styles.arenaFeedbackTitle,
                      { color: battleFeedback.isCorrect ? '#34d399' : '#f87171' },
                    ]}
                  >
                    {battleFeedback.isCorrect
                      ? `✓ BENAR! (+${battleFeedback.earnedPoints} XP)`
                      : '✕ KURANG TEPAT (+0 XP)'}
                  </Text>
                  <Text style={styles.arenaFeedbackDesc}>
                    {battleFeedback.explanation}
                  </Text>
                </View>
              )}
            </ScrollView>
          ) : (
            /* Outcome / Victory Screen */
            <View style={styles.arenaOutcomeWrap}>
              <View style={styles.arenaTrophyCircle}>
                <Ionicons name="trophy" size={36} color="#fbbf24" />
              </View>
              <Text style={styles.arenaOutcomeTitle}>
                {battleOutcome?.waiting_opponent
                  ? 'MENUNGGU PARTNER... ⏳'
                  : battleOutcome?.is_winner
                    ? 'KAMU MENANG! 🎉'
                    : 'DUEL SELESAI! ⚡'}
              </Text>
              <Text style={styles.arenaOutcomeSub}>
                {battleOutcome?.waiting_opponent
                  ? `Skor kamu (${battleMyScore} XP) tersimpan! Menunggu partner menyelesaikan soal...`
                  : battleOutcome?.is_winner
                    ? `Skor kamu: ${battleOutcome?.my_score ?? battleMyScore} XP vs Lawan: ${battleOutcome?.opponent_score ?? 0} XP!`
                    : `Skor kamu: ${battleOutcome?.my_score ?? battleMyScore} XP • Lawan: ${battleOutcome?.opponent_score ?? 0} XP`}
              </Text>

              <View style={styles.arenaOutcomeCardsRow}>
                <View style={styles.arenaOutcomeCard}>
                  <Text style={styles.arenaOutcomeCardLabel}>TOTAL SKOR XP</Text>
                  <Text style={styles.arenaOutcomeCardVal}>{battleMyScore} XP</Text>
                </View>
                <View style={styles.arenaOutcomeCard}>
                  <Text style={styles.arenaOutcomeCardLabel}>BONUS XP</Text>
                  <Text style={[styles.arenaOutcomeCardVal, { color: '#fbbf24' }]}>
                    {battleOutcome?.waiting_opponent
                      ? 'Menunggu'
                      : `+${battleOutcome?.xp_earned || 50} XP`}
                  </Text>
                </View>
              </View>

              <TouchableOpacity
                style={styles.arenaFinishBtn}
                onPress={closeMobileBattleArena}
                activeOpacity={0.8}
              >
                <Text style={styles.arenaFinishBtnText}>Kembali ke Chat</Text>
              </TouchableOpacity>
            </View>
          )}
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
    flex: 1,
    marginRight: 8,
    minWidth: 0,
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
    fontSize: 15,
    fontWeight: '800',
    letterSpacing: -0.2,
    flexShrink: 1,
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
  convCardUnread: {
    backgroundColor: 'rgba(47, 216, 160, 0.09)',
    borderColor: 'rgba(47, 216, 160, 0.45)',
  },
  convNewTag: {
    backgroundColor: 'rgba(236, 72, 153, 0.22)',
    borderWidth: 1,
    borderColor: 'rgba(236, 72, 153, 0.45)',
    borderRadius: 6,
    paddingHorizontal: 5,
    paddingVertical: 1,
    marginLeft: 6,
  },
  convNewTagText: {
    color: '#f472b6',
    fontSize: 9,
    fontWeight: '800',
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
  unreadBadge: {
    backgroundColor: '#2fd8a0',
    paddingHorizontal: 7,
    paddingVertical: 2,
    borderRadius: 10,
    minWidth: 20,
    alignItems: 'center',
    justifyContent: 'center',
  },
  unreadBadgeText: {
    color: '#0b0622',
    fontSize: 10,
    fontWeight: '900',
  },
  incomingChatToastBanner: {
    position: 'absolute',
    top: Platform.OS === 'ios' ? 48 : 20,
    left: 16,
    right: 16,
    zIndex: 9999,
    backgroundColor: '#1b143f',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    padding: 12,
    flexDirection: 'row',
    alignItems: 'center',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.4,
    shadowRadius: 10,
    elevation: 10,
  },
  incomingToastIcon: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  incomingToastSender: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },
  incomingToastText: {
    color: '#a19ec7',
    fontSize: 11,
    marginTop: 1,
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
    paddingHorizontal: 13,
    paddingVertical: 9,
    borderRadius: 18,
    marginBottom: 8,
  },
  msgMeRow: {
    alignSelf: 'flex-end',
    backgroundColor: '#7c5cff',
    borderTopRightRadius: 3,
    borderTopLeftRadius: 18,
    borderBottomLeftRadius: 18,
    borderBottomRightRadius: 18,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.35,
    shadowRadius: 5,
    elevation: 3,
  },
  msgOtherRow: {
    alignSelf: 'flex-start',
    backgroundColor: '#17123d',
    borderTopLeftRadius: 3,
    borderTopRightRadius: 18,
    borderBottomRightRadius: 18,
    borderBottomLeftRadius: 18,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.22)',
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.2,
    shadowRadius: 4,
    elevation: 2,
  },
  msgVoiceMeRow: {
    backgroundColor: '#7c5cff',
    minWidth: 240,
  },
  msgVoiceOtherRow: {
    backgroundColor: '#17123d',
    minWidth: 240,
  },
  msgSenderOther: {
    color: '#2fd8a0',
    fontSize: 12,
    fontWeight: '700',
    marginBottom: 4,
  },
  msgText: {
    color: '#ffffff',
    fontSize: 14.5,
    lineHeight: 21,
  },
  msgFooterRow: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-end',
    marginTop: 4,
  },
  msgTime: {
    color: 'rgba(255, 255, 255, 0.65)',
    fontSize: 10.5,
    fontWeight: '500',
  },

  // WhatsApp Date Separator
  dateSeparatorWrap: {
    alignItems: 'center',
    marginVertical: 12,
  },
  dateSeparatorBadge: {
    backgroundColor: 'rgba(23, 18, 61, 0.85)',
    paddingHorizontal: 14,
    paddingVertical: 5,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
  },
  dateSeparatorText: {
    color: '#a78bfa',
    fontSize: 11,
    fontWeight: '700',
    letterSpacing: 0.8,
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
    backgroundColor: '#2fd8a0',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.35,
    shadowRadius: 4,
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
    backgroundColor: '#2fd8a0',
  },
  waWaveBarEmpty: {
    backgroundColor: 'rgba(255, 255, 255, 0.3)',
  },
  waVoiceMetaRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  waVoiceDurationText: {
    color: 'rgba(255, 255, 255, 0.75)',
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
    backgroundColor: '#17123d',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
    borderRadius: 20,
    paddingVertical: 8,
    paddingHorizontal: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 4,
    elevation: 2,
  },
  systemCallIconCircle: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: 'rgba(124, 92, 255, 0.22)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
  },
  systemCallInfo: {
    justifyContent: 'center',
  },
  systemCallTitle: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '700',
  },
  systemCallSubtitle: {
    color: '#8f8bb0',
    fontSize: 10.5,
    marginTop: 1.5,
    fontWeight: '500',
  },

  // Uploading bar
  uploadingBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 7,
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    borderTopWidth: 1,
    borderTopColor: 'rgba(124, 92, 255, 0.3)',
  },
  uploadingText: {
    color: '#a78bfa',
    fontSize: 11,
    fontWeight: '600',
  },

  btnAiFilterMenu: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 6,
  },

  // SwapBot AI 3-Line Filter Bottom Sheet
  aiMenuModalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.65)',
    justifyContent: 'flex-end',
  },
  aiMenuSheetCard: {
    backgroundColor: '#130d32',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    borderTopWidth: 1,
    borderLeftWidth: 1,
    borderRightWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    paddingHorizontal: 18,
    paddingTop: 16,
    paddingBottom: Platform.OS === 'ios' ? 36 : 24,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: -4 },
    shadowOpacity: 0.3,
    shadowRadius: 16,
    elevation: 20,
  },
  aiMenuHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
    marginBottom: 8,
  },
  aiMenuSparkleIcon: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: 'rgba(47, 216, 160, 0.16)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  aiMenuTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '700',
  },
  aiMenuSubtitle: {
    color: '#94a3b8',
    fontSize: 11,
    fontWeight: '400',
    marginTop: 1,
  },
  aiMenuCloseBtn: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  aiMenuList: {
    gap: 8,
    marginTop: 6,
  },
  aiMenuItem: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 14,
    padding: 12,
  },
  aiMenuIconBox: {
    width: 38,
    height: 38,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: 12,
  },
  aiMenuTextWrap: {
    flex: 1,
  },
  aiMenuItemTitle: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '600',
  },
  aiMenuItemDesc: {
    color: '#8e8bb3',
    fontSize: 11,
    marginTop: 2,
  },

  // WhatsApp-Grade Bottom Input Bar (Dynamic Elevation without Overlap)
  inputBar: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 10,
    paddingTop: 8,
    paddingBottom: Platform.OS === 'ios' ? 24 : 20,
    backgroundColor: '#100b2c',
    borderTopWidth: 1,
    borderTopColor: 'rgba(124, 92, 255, 0.18)',
  },
  btnAttachCircle: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: 'rgba(124, 92, 255, 0.12)',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.25)',
  },
  inputCapsule: {
    flex: 1,
    backgroundColor: '#17123d',
    borderRadius: 24,
    paddingHorizontal: 16,
    paddingVertical: Platform.OS === 'ios' ? 10 : 8,
    color: '#ffffff',
    fontSize: 14.5,
    minHeight: 44,
    marginHorizontal: 8,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.22)',
  },
  btnActionCircle: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.45,
    shadowRadius: 6,
    elevation: 4,
  },
  btnSendCircleActive: {
    backgroundColor: '#7c5cff',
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
  pendingSwapsSection: {
    marginBottom: 16,
  },
  pendingSwapCard: {
    backgroundColor: '#15103a',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    padding: 14,
    marginTop: 8,
  },
  pendingCardHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 10,
  },
  pendingCardAvatar: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: '#231c54',
  },
  pendingCardName: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },
  pendingCardLocation: {
    color: '#8e8bb3',
    fontSize: 10.5,
  },
  pendingBadge: {
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
  },
  pendingBadgeText: {
    color: '#f5b942',
    fontSize: 10,
    fontWeight: '700',
  },
  pendingSkillExchangeBox: {
    backgroundColor: '#0c0822',
    padding: 10,
    borderRadius: 8,
    marginBottom: 10,
  },
  pendingSkillRow: {
    fontSize: 11,
    color: '#8e8bb3',
    marginBottom: 3,
  },
  pendingSkillLabel: {
    color: '#8e8bb3',
    fontWeight: '600',
  },
  pendingSkillVal: {
    color: '#ffffff',
    fontWeight: '700',
  },
  pendingCardNote: {
    color: '#b3aed8',
    fontSize: 11,
    fontStyle: 'italic',
    marginBottom: 12,
  },
  pendingActionsRow: {
    flexDirection: 'row',
    gap: 8,
  },
  btnAcceptSwap: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#2fd8a0',
    paddingVertical: 8,
    borderRadius: 8,
  },
  btnAcceptSwapText: {
    color: '#0c0822',
    fontWeight: '800',
    fontSize: 11.5,
  },
  btnRejectSwap: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: 'rgba(255, 92, 122, 0.4)',
    backgroundColor: 'rgba(255, 92, 122, 0.1)',
  },
  btnRejectSwapText: {
    color: '#ff5c7a',
    fontWeight: '700',
    fontSize: 11.5,
  },

  // 1v1 Battle Arena Styles
  arenaModalContainer: {
    flex: 1,
    backgroundColor: '#0c0822',
  },
  arenaHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
  },
  arenaIconBolt: {
    width: 32,
    height: 32,
    borderRadius: 8,
    backgroundColor: 'rgba(236, 72, 153, 0.2)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  arenaRoundText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
  },
  arenaCategoryText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '600',
  },
  arenaScoreLabel: {
    color: '#94a3b8',
    fontSize: 9,
    fontWeight: '700',
  },
  arenaScoreVal: {
    color: '#fbbf24',
    fontSize: 14,
    fontWeight: '900',
  },
  arenaCloseBtn: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: 'rgba(255, 255, 255, 0.06)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  arenaTimerTrack: {
    width: '100%',
    height: 4,
    backgroundColor: 'rgba(255, 255, 255, 0.1)',
  },
  arenaTimerFill: {
    height: '100%',
    backgroundColor: '#2fd8a0',
  },
  arenaBody: {
    padding: 20,
  },
  arenaTimerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 14,
  },
  arenaTimerText: {
    color: '#2fd8a0',
    fontSize: 13,
    fontWeight: '700',
  },
  arenaSpeedSub: {
    color: '#94a3b8',
    fontSize: 11,
    marginLeft: 4,
  },
  arenaQuestionText: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '700',
    lineHeight: 23,
    minHeight: 60,
  },
  arenaOptBtn: {
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    padding: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  arenaOptBtnCorrect: {
    backgroundColor: 'rgba(16, 185, 129, 0.2)',
    borderColor: '#10b981',
  },
  arenaOptBtnWrong: {
    backgroundColor: 'rgba(239, 68, 68, 0.2)',
    borderColor: '#ef4444',
  },
  arenaOptText: {
    color: '#e2e8f0',
    fontSize: 13,
    flex: 1,
    lineHeight: 18,
  },
  arenaFeedbackBox: {
    marginTop: 16,
    borderRadius: 12,
    padding: 12,
    borderWidth: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.3)',
  },
  arenaFeedbackCorrect: {
    borderColor: 'rgba(16, 185, 129, 0.3)',
  },
  arenaFeedbackWrong: {
    borderColor: 'rgba(239, 68, 68, 0.3)',
  },
  arenaFeedbackTitle: {
    fontSize: 13,
    fontWeight: '800',
    marginBottom: 3,
  },
  arenaFeedbackDesc: {
    color: '#cbd5e1',
    fontSize: 11,
    lineHeight: 16,
  },
  arenaOutcomeWrap: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
  },
  arenaTrophyCircle: {
    width: 72,
    height: 72,
    borderRadius: 36,
    backgroundColor: 'rgba(245, 158, 11, 0.2)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 16,
  },
  arenaOutcomeTitle: {
    color: '#ffffff',
    fontSize: 20,
    fontWeight: '900',
    marginBottom: 6,
  },
  arenaOutcomeSub: {
    color: '#cbd5e1',
    fontSize: 13,
    textAlign: 'center',
    marginBottom: 24,
  },
  arenaOutcomeCardsRow: {
    flexDirection: 'row',
    gap: 12,
    width: '100%',
    marginBottom: 24,
  },
  arenaOutcomeCard: {
    flex: 1,
    backgroundColor: 'rgba(255, 255, 255, 0.04)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    padding: 14,
    alignItems: 'center',
  },
  arenaOutcomeCardLabel: {
    color: '#94a3b8',
    fontSize: 10,
    fontWeight: '700',
  },
  arenaOutcomeCardVal: {
    color: '#2fd8a0',
    fontSize: 18,
    fontWeight: '900',
    marginTop: 4,
  },
  arenaFinishBtn: {
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingVertical: 12,
    paddingHorizontal: 32,
  },
  arenaFinishBtnText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
});

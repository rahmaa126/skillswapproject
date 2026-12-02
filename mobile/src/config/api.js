// SkillSwap Mobile API & State Gateway (Synced with Laravel Backend & MySQL DB)
// Host IP: 192.168.1.10:8000
import AsyncStorage from '@react-native-async-storage/async-storage';

export const API_BASE_URL = 'http://192.168.1.6:8000/api/v1';

// Real users directly retrieved from database db_skillswap2.users
export const REGISTERED_USERS = [
  {
    id: 52,
    name: 'Rahma',
    username: 'rahma',
    email: 'rahmawatiauliya32@gmail.com',
    password: 'password',
    role: 'user',
    location: 'KABUPATEN KARAWANG',
    bio: 'Penggemar desain grafis & template visual Canva. Sedang antusias mempelajari Bahasa Jepang (JLPT N5-N2).',
    level: 1,
    xp: 0,
    xp_tier: 50,
    streak_count: 5,
    longest_streak: 12,
    rating: 5.0,
    total_swaps: 1,
    can_battle: true,
    avatar:
      'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
    teachSkills: ['Desain Grafis Canva'],
    learnSkills: ['Bahasa Jepang (JLPT N5-N2)'],
    primaryTeachSkillId: 36,
    primaryLearnSkillId: 55,
  },
  {
    id: 83,
    name: 'Wati',
    username: 'wati',
    email: 'rahmawati.auliya.fict@krw.horizon.ac.id',
    password: 'password',
    role: 'user',
    location: 'Tangerang',
    bio: 'Praktisi tata kelola administrasi perkantoran, arsip digital, & surat resmi. Ingin mendalami percakapan Bahasa Inggris.',
    level: 1,
    xp: 0,
    xp_tier: 50,
    streak_count: 4,
    longest_streak: 9,
    rating: 4.95,
    total_swaps: 1,
    can_battle: true,
    avatar:
      'https://images.unsplash.com/photo-1580489944761-15a19d654956?w=200&auto=format&fit=crop&q=80',
    teachSkills: ['Administrasi Perkantoran & Arsip Digital'],
    learnSkills: ['Bahasa Inggris Percakapan Sehari-hari'],
    primaryTeachSkillId: 35,
    primaryLearnSkillId: 52,
  },
  {
    id: 264,
    name: 'Yusnia Aulia Rizki',
    username: 'yusniaauliarizki727',
    email: 'yusniaauliarizki@gmail.com',
    password: 'password',
    role: 'user',
    location: 'Karawang',
    bio: 'Pengguna baru SkillSwap Mobile.',
    level: 1,
    xp: 0,
    xp_tier: 0,
    streak_count: 0,
    longest_streak: 0,
    rating: 0.0,
    total_swaps: 0,
    can_battle: true,
    avatar:
      'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200',
    teachSkills: [],
    learnSkills: [],
    primaryTeachSkillId: null,
    primaryLearnSkillId: null,
  },
  {
    id: 269,
    name: 'Qyla',
    username: 'raastore.30384',
    email: 'raastore.30@gmail.com',
    password: 'password',
    role: 'user',
    location: 'Karawang',
    bio: 'Pengguna baru SkillSwap Mobile.',
    level: 1,
    xp: 65,
    xp_tier: 0,
    streak_count: 0,
    longest_streak: 0,
    rating: 0.0,
    total_swaps: 0,
    can_battle: true,
    avatar:
      'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=200',
    teachSkills: ['Bahasa Inggris Bisnis & Korespondensi Email'],
    learnSkills: ['Akuntansi Dasar & Siklus Pembukuan', 'Bahasa Inggris Bisnis'],
    teach_skills: [
      { id: 92, name: 'Bahasa Inggris Bisnis & Korespondensi Email' },
    ],
    learn_skills: [
      { id: 25, name: 'Akuntansi Dasar & Siklus Pembukuan' },
      { id: 10, name: 'Bahasa Inggris Bisnis' },
    ],
    primaryTeachSkillId: 92,
    primaryLearnSkillId: 25,
  },
];

export const STORAGE_KEYS = {
  USER: '@skillswap_user',
  TOKEN: '@skillswap_token',
  IS_AUTH: '@skillswap_is_auth',
};

// Helper for synchronous web localStorage restoration
const getInitialWebSession = () => {
  try {
    if (typeof window !== 'undefined' && window.localStorage) {
      const storedUser = window.localStorage.getItem(STORAGE_KEYS.USER);
      const storedToken = window.localStorage.getItem(STORAGE_KEYS.TOKEN);
      const storedAuth = window.localStorage.getItem(STORAGE_KEYS.IS_AUTH);
      if (storedUser) {
        return {
          user: JSON.parse(storedUser),
          token: storedToken || null,
          isAuthenticated: storedAuth === 'true',
        };
      }
    }
  } catch (e) {
    // Silent fallback
  }
  return null;
};

const initialSession = getInitialWebSession();
export let currentUser = initialSession?.user || null;
export let authToken = initialSession?.token || null;
export let isAuthenticated = initialSession?.isAuthenticated || !!initialSession?.user;

const listeners = new Set();
const authListeners = new Set();

export const subscribeUserChange = (fn) => {
  listeners.add(fn);
  return () => listeners.delete(fn);
};

export const subscribeAuthChange = (fn) => {
  authListeners.add(fn);
  return () => authListeners.delete(fn);
};

export const setIsAuthenticated = (status) => {
  isAuthenticated = status;
  authListeners.forEach((fn) => fn(isAuthenticated));
};

export const saveSession = async (user, token = null) => {
  try {
    if (user) {
      currentUser = user;
      isAuthenticated = true;
      if (token) authToken = token;

      const userJson = JSON.stringify(user);
      if (typeof window !== 'undefined' && window.localStorage) {
        window.localStorage.setItem(STORAGE_KEYS.USER, userJson);
        if (authToken) {
          window.localStorage.setItem(STORAGE_KEYS.TOKEN, authToken);
        }
        window.localStorage.setItem(STORAGE_KEYS.IS_AUTH, 'true');
      }
      await AsyncStorage.setItem(STORAGE_KEYS.USER, userJson);
      if (authToken) {
        await AsyncStorage.setItem(STORAGE_KEYS.TOKEN, authToken);
      }
      await AsyncStorage.setItem(STORAGE_KEYS.IS_AUTH, 'true');
    }
  } catch (e) {
    console.warn('[Session] Failed to save session:', e.message);
  }
};

export const clearSession = async () => {
  try {
    currentUser = null;
    authToken = null;
    isAuthenticated = false;

    if (typeof window !== 'undefined' && window.localStorage) {
      window.localStorage.removeItem(STORAGE_KEYS.USER);
      window.localStorage.removeItem(STORAGE_KEYS.TOKEN);
      window.localStorage.removeItem(STORAGE_KEYS.IS_AUTH);
    }
    await AsyncStorage.removeItem(STORAGE_KEYS.USER);
    await AsyncStorage.removeItem(STORAGE_KEYS.TOKEN);
    await AsyncStorage.removeItem(STORAGE_KEYS.IS_AUTH);
  } catch (e) {
    console.warn('[Session] Failed to clear session:', e.message);
  }
};

export const loadStoredSession = async () => {
  try {
    // 1. Check synchronous Web localStorage first
    if (typeof window !== 'undefined' && window.localStorage) {
      const storedUser = window.localStorage.getItem(STORAGE_KEYS.USER);
      const storedToken = window.localStorage.getItem(STORAGE_KEYS.TOKEN);
      if (storedUser) {
        const user = JSON.parse(storedUser);
        currentUser = user;
        authToken = storedToken || null;
        isAuthenticated = true;
        return { user, token: authToken, isAuthenticated: true };
      }
    }

    // 2. Check AsyncStorage for Native iOS / Android / Expo
    const storedUser = await AsyncStorage.getItem(STORAGE_KEYS.USER);
    const storedToken = await AsyncStorage.getItem(STORAGE_KEYS.TOKEN);
    if (storedUser) {
      const user = JSON.parse(storedUser);
      currentUser = user;
      authToken = storedToken || null;
      isAuthenticated = true;
      return { user, token: authToken, isAuthenticated: true };
    }
  } catch (e) {
    console.warn('[Session] Failed to load stored session:', e.message);
  }
  return null;
};

export const setCurrentUser = (user) => {
  if (user) {
    const rawTeach =
      user.teachSkills ||
      user.teach_skills ||
      (user.id === 269 ? ['Bahasa Inggris Bisnis & Korespondensi Email'] : []);
    const rawLearn =
      user.learnSkills ||
      user.learn_skills ||
      (user.id === 269
        ? ['Akuntansi Dasar & Siklus Pembukuan', 'Bahasa Inggris Bisnis']
        : []);

    const formattedUser = {
      id: user.id,
      name: user.name || 'Pengguna',
      username:
        user.username || (user.email ? user.email.split('@')[0] : 'user'),
      email: user.email || '',
      role: user.role || 'user',
      location: user.location || 'Indonesia',
      bio: user.bio || '',
      level: Number(user.level) || 1,
      xp: Number(user.xp ?? 0),
      xp_tier: Number(user.xp_tier ?? 0),
      streak_count: Number(user.streak_count ?? 0),
      longest_streak: Number(user.longest_streak ?? 0),
      rating:
        user.rating !== undefined && user.rating !== null
          ? parseFloat(user.rating)
          : 0.0,
      total_swaps: Number(user.total_swaps ?? 0),
      can_battle: user.can_battle ?? true,
      avatar:
        user.avatar ||
        'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200',
      ...user,
      teachSkills: Array.isArray(rawTeach) ? rawTeach : [],
      learnSkills: Array.isArray(rawLearn) ? rawLearn : [],
      teach_skills: Array.isArray(rawTeach) ? rawTeach : [],
      learn_skills: Array.isArray(rawLearn) ? rawLearn : [],
      badges: user.badges || [],
    };
    currentUser = formattedUser;
    isAuthenticated = true;
    saveSession(formattedUser, authToken);
  } else {
    currentUser = null;
    isAuthenticated = false;
    clearSession();
  }
  listeners.forEach((fn) => fn(currentUser));
};

export const switchUser = async (userId) => {
  const found = REGISTERED_USERS.find((u) => u.id === userId);
  if (found) {
    setCurrentUser(found);
    authToken = null; // Clear previous token
    // Attempt automatic login to acquire Sanctum token
    try {
      const loginRes = await apiFetch('/auth/login', {
        method: 'POST',
        body: JSON.stringify({
          email: found.email,
          password: found.password || 'password',
        }),
      });
      if (loginRes && loginRes.data && loginRes.data.token) {
        authToken = loginRes.data.token;
        if (loginRes.data.user) {
          setCurrentUser(loginRes.data.user);
        }
      }
    } catch (e) {
      // Offline fallback
    }

    listeners.forEach((fn) => fn(currentUser));
  }
};

// Global Mobile State for Swaps & Call Limits (synced with db_skillswap2)
export const mobileAppState = {
  dailyCallLimit: null, // Unlimited video calls
  remainingCalls: 999, // Bebas kuota
  maxCallDurationSeconds: 1800, // 30 Menit limit
  pendingSwapRequests: [],
  activeSwaps: [],
};

// Universal API Client with Sanctum Auth Token Injection & Auto-Authentication
export const ensureAuthToken = async () => {
  if (authToken) return authToken;
  if (!currentUser || !currentUser.email) return null;
  try {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 4000);
    const res = await fetch(`${API_BASE_URL}/auth/login`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        email: currentUser.email,
        password: currentUser.password || 'password',
      }),
      signal: controller.signal,
    });
    clearTimeout(timeoutId);
    const data = await res.json().catch(() => ({}));
    if (data && data.data && data.data.token) {
      authToken = data.data.token;
      return authToken;
    }
  } catch (e) {
    console.warn('[Auto Auth] Could not reach backend login:', e.message);
  }
  return null;
};

export const apiFetch = async (endpoint, options = {}) => {
  if (!authToken && !endpoint.startsWith('/auth')) {
    await ensureAuthToken();
  }
  const url = `${API_BASE_URL}${endpoint}`;
  try {
    const timeoutDuration = options.isFormData ? 15000 : 7000;
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), timeoutDuration);

    const headers = {
      Accept: 'application/json',
      ...(options.headers || {}),
    };

    if (!options.isFormData) {
      headers['Content-Type'] = 'application/json';
    }

    if (authToken) {
      headers['Authorization'] = `Bearer ${authToken}`;
    }

    const fetchOptions = {
      ...options,
      headers,
      signal: controller.signal,
    };
    delete fetchOptions.isFormData;

    const res = await fetch(url, fetchOptions);
    clearTimeout(timeoutId);

    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      return { ok: false, status: res.status, ...data };
    }
    return { ok: true, status: res.status, ...data };
  } catch (err) {
    console.warn(`[SkillSwap API Warning] (${url}):`, err.message);
    return null;
  }
};

// High-level API Service Handlers
export const apiService = {
  // Authentication
  login: async (email, password) => {
    const res = await apiFetch('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email, password }),
    });

    // Check for unverified email (parity with web platform)
    if (
      res &&
      (res.requires_verification ||
        res.status === 'unverified' ||
        res.status === 403) &&
      (res.requires_verification || res.status === 'unverified')
    ) {
      return {
        success: false,
        requiresVerification: true,
        email: res.data?.email || email,
        message:
          res.message ||
          'Email Anda belum diverifikasi. Kode verifikasi 6 digit telah dikirimkan ke email Anda.',
      };
    }

    if (res && res.ok && res.data) {
      if (res.data.token) {
        authToken = res.data.token;
      }
      if (res.data.user) {
        setCurrentUser(res.data.user);
      }
      setIsAuthenticated(true);
      return {
        success: true,
        user: res.data.user,
        message: res.message || 'Login berhasil',
      };
    }
    // Fallback using real db users
    const match = REGISTERED_USERS.find(
      (u) => u.email.toLowerCase() === email.toLowerCase()
    );
    if (
      match &&
      (!password || password === 'password' || match.password === password)
    ) {
      setCurrentUser(match);
      setIsAuthenticated(true);
      return {
        success: true,
        user: match,
        message: 'Login berhasil (Offline Mode)',
      };
    }
    return {
      success: false,
      message: res?.message || 'Email atau kata sandi tidak cocok.',
      errors: res?.errors || null,
    };
  },

  register: async ({ name, email, password, location, bio }) => {
    const res = await apiFetch('/auth/register', {
      method: 'POST',
      body: JSON.stringify({ name, email, password, location, bio }),
    });

    if (res && res.ok) {
      if (res.requires_verification) {
        return {
          success: true,
          requiresVerification: true,
          email: res.data?.email || email,
          userId: res.data?.user_id,
          message:
            res.message ||
            'Pendaftaran berhasil! Kode verifikasi 6 digit telah dikirimkan ke email Anda.',
        };
      }
      if (res.data && res.data.token) {
        authToken = res.data.token;
      }
      if (res.data && res.data.user) {
        setCurrentUser(res.data.user);
      }
      setIsAuthenticated(true);
      return {
        success: true,
        user: res.data.user,
        message: res.message || 'Registrasi akun berhasil',
      };
    }
    if (res && !res.ok) {
      return {
        success: false,
        message: res.message || 'Gagal mendaftar akun.',
        errors: res.errors || null,
      };
    }
    const newUser = {
      id: Date.now(),
      name,
      email,
      username: email.split('@')[0],
      location: location || 'Indonesia',
      bio: bio || 'Pengguna baru SkillSwap Mobile.',
      level: 1,
      xp: 0,
      xp_tier: 0,
      streak_count: 0,
      longest_streak: 0,
      rating: 0,
      avatar:
        'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200',
      teachSkills: [],
      learnSkills: [],
    };
    setCurrentUser(newUser);
    setIsAuthenticated(true);
    return { success: true, user: newUser, message: 'Akun berhasil dibuat!' };
  },

  verifyCode: async (email, code) => {
    const res = await apiFetch('/auth/verify-code', {
      method: 'POST',
      body: JSON.stringify({ email, code }),
    });
    if (res && res.ok && res.data) {
      if (res.data.token) {
        authToken = res.data.token;
      }
      if (res.data.user) {
        setCurrentUser(res.data.user);
      }
      setIsAuthenticated(true);
      return {
        success: true,
        user: res.data.user,
        message: res.message || 'Selamat, email Anda berhasil diverifikasi!',
      };
    }
    return {
      success: false,
      message: res?.message || 'Kode verifikasi yang Anda masukkan tidak valid.',
      errors: res?.errors || null,
    };
  },

  resendCode: async (email) => {
    const res = await apiFetch('/auth/resend-code', {
      method: 'POST',
      body: JSON.stringify({ email }),
    });
    if (res && res.ok) {
      return {
        success: true,
        message:
          res.message ||
          'Kode verifikasi 6 digit baru telah dikirimkan ke email Anda.',
      };
    }
    return {
      success: false,
      message: res?.message || 'Gagal mengirim ulang kode verifikasi.',
      errors: res?.errors || null,
    };
  },

  logout: async () => {
    try {
      await apiFetch('/auth/logout', { method: 'POST' });
    } catch (e) {}
    await clearSession();
    listeners.forEach((fn) => fn(null));
    return { success: true };
  },

  // Dashboard (Summary parity with Web)
  getDashboard: async () => {
    const res = await apiFetch('/dashboard');
    return res && res.ok ? res.data : null;
  },

  // Swaps
  getDiscoverUsers: async (search = '', skillId = '') => {
    let url = '/users/discover';
    const params = [];
    if (search) params.push(`search=${encodeURIComponent(search)}`);
    if (skillId) params.push(`skill_id=${encodeURIComponent(skillId)}`);
    if (params.length > 0) url += `?${params.join('&')}`;
    const res = await apiFetch(url);
    return res && res.ok ? res.data : null;
  },
  getMatches: async () => {
    const res = await apiFetch('/matches');
    return res && res.ok ? res.data : null;
  },
  getSwaps: async () => {
    const res = await apiFetch('/swaps');
    return res && res.ok ? res.data : null;
  },
  sendSwapRequest: async (partnerId, reqSkillId, partnerSkillId, message) => {
    const res = await apiFetch('/swaps/request', {
      method: 'POST',
      body: JSON.stringify({
        partner_id: partnerId,
        requester_skill_id: reqSkillId,
        partner_skill_id: partnerSkillId,
        message,
      }),
    });
    return res;
  },
  acceptSwap: async (swapId) => {
    const res = await apiFetch(`/swaps/${swapId}/accept`, { method: 'POST' });
    return res;
  },
  rejectSwap: async (swapId) => {
    const res = await apiFetch(`/swaps/${swapId}/reject`, { method: 'POST' });
    return res;
  },
  submitSwapReview: async (swapId, rating, comment = '') => {
    const res = await apiFetch(`/swaps/${swapId}/review`, {
      method: 'POST',
      body: JSON.stringify({ rating, comment }),
    });
    return res;
  },

  // Notifications
  getNotifications: async () => {
    const res = await apiFetch('/notifications');
    return res && res.ok ? res : { unread_count: 0, data: [] };
  },
  markAllNotificationsRead: async () => {
    const res = await apiFetch('/notifications/mark-all-read', { method: 'POST' });
    return res;
  },

  // Profile & User Skills & Badges
  updateProfile: async (payload) => {
    const res = await apiFetch('/user/profile', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    if (res && res.ok && res.data && res.data.user) {
      setCurrentUser(res.data.user);
    }
    return res;
  },
  getUserSkills: async () => {
    const res = await apiFetch('/user/skills');
    return res && res.ok ? res.data : null;
  },
  addUserSkill: async (skillId, type, level = 'beginner') => {
    const res = await apiFetch('/user/skills', {
      method: 'POST',
      body: JSON.stringify({ skill_id: skillId, type, level }),
    });
    return res;
  },
  removeUserSkill: async (skillId, type) => {
    const res = await apiFetch(`/user/skills/${skillId}/${type}`, {
      method: 'DELETE',
    });
    return res;
  },
  getUserBadges: async () => {
    const res = await apiFetch('/user/badges');
    return res && res.ok ? res.data : [];
  },

  // 1v1 Battle Arena
  joinBattleQueue: async (skillId) => {
    const res = await apiFetch('/battles/queue/join', {
      method: 'POST',
      body: JSON.stringify({ skill_id: skillId }),
    });
    return res;
  },
  getBattleQueueStatus: async () => {
    const res = await apiFetch('/battles/queue/status');
    return res;
  },
  cancelBattleQueue: async () => {
    const res = await apiFetch('/battles/queue/cancel', { method: 'POST' });
    return res;
  },
  getBattleDetails: async (battleId) => {
    const res = await apiFetch(`/battles/${battleId}`);
    return res && res.ok ? res.data : null;
  },
  submitBattleAnswer: async (battleId, questionId, chosenOption, timeTakenMs = 0) => {
    const res = await apiFetch(`/battles/${battleId}/answer`, {
      method: 'POST',
      body: JSON.stringify({
        question_id: questionId,
        chosen_option: chosenOption,
        time_taken_ms: timeTakenMs,
      }),
    });
    return res;
  },
  challengeBattle: async (skillId, opponentId) => {
    const res = await apiFetch('/battles/challenge', {
      method: 'POST',
      body: JSON.stringify({ skill_id: skillId, opponent_id: opponentId }),
    });
    return res;
  },
  getBattleHistory: async () => {
    const res = await apiFetch('/battles/history');
    return res && res.ok ? res.data : [];
  },

  // Chat & Messaging
  getConversations: async () => {
    const res = await apiFetch('/conversations');
    return res && res.ok ? res.data : null;
  },
  getMessages: async (conversationId) => {
    const res = await apiFetch(`/conversations/${conversationId}/messages`);
    if (!res || !res.ok) return null;
    const msgList = Array.isArray(res.data) ? res.data : [];
    msgList.partner = res.partner || null;
    return msgList;
  },
  sendChatHeartbeat: async (partnerId = null) => {
    const res = await apiFetch('/chat/heartbeat', {
      method: 'POST',
      body: JSON.stringify({ partner_id: partnerId }),
    });
    return res && res.ok ? res : null;
  },
  sendChatOffline: async () => {
    const res = await apiFetch('/chat/offline', {
      method: 'POST',
    });
    return res && res.ok ? res : null;
  },
  sendMessage: async (conversationId, body, type = 'text') => {
    const res = await apiFetch(`/conversations/${conversationId}/messages`, {
      method: 'POST',
      body: JSON.stringify({ body, type }),
    });
    return res;
  },
  uploadMedia: async (conversationId, fileUri, mimeType, fileName, caption = '') => {
    const formData = new FormData();
    formData.append('file', {
      uri: fileUri,
      name: fileName || `file_${Date.now()}`,
      type: mimeType || 'image/jpeg',
    });
    if (caption) {
      formData.append('body', caption);
    }
    const res = await apiFetch(`/conversations/${conversationId}/messages`, {
      method: 'POST',
      body: formData,
      isFormData: true,
    });
    return res;
  },
  uploadVoiceNote: async (conversationId, audioUri, durationSeconds = 5) => {
    if (audioUri && (audioUri.startsWith('file:') || audioUri.startsWith('content:'))) {
      const formData = new FormData();
      formData.append('audio', {
        uri: audioUri,
        name: `voice_${Date.now()}.m4a`,
        type: 'audio/m4a',
      });
      formData.append('type', 'audio');
      formData.append('duration', String(durationSeconds));
      const res = await apiFetch(`/conversations/${conversationId}/messages`, {
        method: 'POST',
        body: formData,
        isFormData: true,
      });
      return res;
    } else {
      const sampleAudioUrl = audioUri || 'https://cdn.freesound.org/previews/274/274178_4486188-lq.mp3';
      const payload = JSON.stringify({
        url: sampleAudioUrl,
        name: 'Voice Note',
        duration: durationSeconds,
      });
      const res = await apiFetch(`/conversations/${conversationId}/messages`, {
        method: 'POST',
        body: JSON.stringify({ body: payload, type: 'audio', duration: durationSeconds }),
      });
      return res;
    }
  },

  // Video Call Signaling (Exact backend routes)
  initiateVideoCall: async (conversationId) => {
    const res = await apiFetch('/chat/video-call/initiate', {
      method: 'POST',
      body: JSON.stringify({ conversation_id: conversationId }),
    });
    return res;
  },
  checkIncomingCall: async () => {
    const res = await apiFetch('/chat/video-call/incoming');
    return res;
  },
  getCallStatus: async (callId) => {
    const res = await apiFetch(`/chat/video-call/${callId}/status`);
    return res;
  },
  respondVideoCall: async (callId, action, durationSeconds = 0) => {
    const res = await apiFetch(`/chat/video-call/${callId}/respond`, {
      method: 'POST',
      body: JSON.stringify({ action, duration_seconds: durationSeconds }),
    });
    return res;
  },

  // Skills
  getSkills: async () => {
    const res = await apiFetch('/skills');
    return res && res.ok ? res.data : null;
  },
  getCategories: async () => {
    const res = await apiFetch('/categories');
    return res && res.ok ? res.data : null;
  },

  // Duolingo Practice Arena
  getPracticeQuestions: async (skillId, skillName, categoryName) => {
    let url = '/practice/questions';
    const params = [`_t=${Date.now()}`];
    if (skillId) params.push(`skill_id=${encodeURIComponent(skillId)}`);
    if (skillName) params.push(`skill_name=${encodeURIComponent(skillName)}`);
    if (categoryName) params.push(`category_name=${encodeURIComponent(categoryName)}`);
    if (params.length > 0) url += `?${params.join('&')}`;
    const res = await apiFetch(url);
    if (res && res.questions && Array.isArray(res.questions)) {
      return res;
    }
    return null;
  },
  getQuestions: async (skillId, skillName, categoryName) => {
    return apiService.getPracticeQuestions(skillId, skillName, categoryName);
  },
  claimPracticeXp: async (payload) => {
    const res = await apiFetch('/practice/claim-xp', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    if (res && res.data) {
      if (res.data.new_xp !== undefined) {
        setCurrentUser({
          ...currentUser,
          xp: res.data.new_xp,
          level: res.data.new_level,
          xp_tier: res.data.xp_in_level,
        });
      }
      return res.data;
    }
    return null;
  },

  // SwapBot AI Learning Assistant & Facilitator
  evaluateSwapBot: async (conversationId, triggerType = null) => {
    const res = await apiFetch(`/conversations/${conversationId}/swapbot/evaluate`, {
      method: 'POST',
      body: JSON.stringify({ trigger_type: triggerType }),
    });
    return res;
  },
  getSwapBotNotes: async (conversationId) => {
    const res = await apiFetch(`/conversations/${conversationId}/swapbot/notes`);
    return res && res.notes ? res.notes : [];
  },
  syncSwapBotSchedule: async (conversationId, scheduledDatetimeIso, reminderMinutes = 15) => {
    const res = await apiFetch(`/conversations/${conversationId}/swapbot/sync-schedule`, {
      method: 'POST',
      body: JSON.stringify({
        scheduled_datetime_iso: scheduledDatetimeIso,
        reminder_minutes: reminderMinutes,
      }),
    });
    return res;
  },
  completeSwapBotSession: async (conversationId, rating = 5, feedback = '') => {
    const res = await apiFetch(`/conversations/${conversationId}/swapbot/complete-and-rate`, {
      method: 'POST',
      body: JSON.stringify({ rating, feedback }),
    });
    if (res && res.xp_awarded && currentUser) {
      setCurrentUser({
        ...currentUser,
        xp: (currentUser.xp || 0) + res.xp_awarded,
      });
    }
    return res;
  },
  respondBattleChallenge: async (conversationId, battleId, action = 'accept') => {
    const res = await apiFetch(`/conversations/${conversationId}/swapbot/battle/${battleId}/respond`, {
      method: 'POST',
      body: JSON.stringify({ action }),
    });
    return res;
  },
  submitBattleScore: async (conversationId, battleId, score, timeTakenMs, correctCount = 0, totalRounds = 4) => {
    const res = await apiFetch(`/conversations/${conversationId}/swapbot/battle/${battleId}/submit`, {
      method: 'POST',
      body: JSON.stringify({
        score,
        time_taken_ms: timeTakenMs,
        correct_count: correctCount,
        total_rounds: totalRounds,
      }),
    });
    if (res && res.xp_earned && currentUser) {
      setCurrentUser({
        ...currentUser,
        xp: (currentUser.xp || 0) + res.xp_earned,
        battles_won: (currentUser.battles_won || 0) + (res.is_winner ? 1 : 0),
      });
    }
    return res;
  },
};

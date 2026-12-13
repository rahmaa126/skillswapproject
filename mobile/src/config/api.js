// SkillSwap Mobile API & State Gateway (Synced with Laravel Backend & MySQL DB)
// Host IP: 192.168.1.10:8000
import AsyncStorage from '@react-native-async-storage/async-storage';

const DEFAULT_API_BASE_URL = 'https://ferry-shopping-eve-worthy.trycloudflare.com/api/v1';
export let API_BASE_URL = DEFAULT_API_BASE_URL;

// Master user list comes strictly from backend db_skillswap2 (no hardcoded offline users)
export const REGISTERED_USERS = [];

export const STORAGE_KEYS = {
  USER: '@skillswap_user',
  TOKEN: '@skillswap_token',
  IS_AUTH: '@skillswap_is_auth',
  API_BASE_URL: '@skillswap_api_base_url',
};

const normalizeApiBaseUrl = (rawUrl) => {
  if (!rawUrl || typeof rawUrl !== 'string') return null;
  const trimmed = rawUrl.trim().replace(/\/+$/, '');
  if (!/^https?:\/\//i.test(trimmed)) return null;
  return trimmed.endsWith('/api/v1') ? trimmed : `${trimmed}/api/v1`;
};

export const setCustomApiBaseUrl = async (rawUrl) => {
  const normalized = normalizeApiBaseUrl(rawUrl);
  if (!normalized) return null;
  API_BASE_URL = normalized;
  try {
    if (typeof window !== 'undefined' && window.localStorage) {
      window.localStorage.setItem(STORAGE_KEYS.API_BASE_URL, normalized);
    }
    await AsyncStorage.setItem(STORAGE_KEYS.API_BASE_URL, normalized);
  } catch (e) { }
  return API_BASE_URL;
};

export const resetCustomApiBaseUrl = async () => {
  API_BASE_URL = DEFAULT_API_BASE_URL;
  try {
    if (typeof window !== 'undefined' && window.localStorage) {
      window.localStorage.removeItem(STORAGE_KEYS.API_BASE_URL);
    }
    await AsyncStorage.removeItem(STORAGE_KEYS.API_BASE_URL);
  } catch (e) { }
  return API_BASE_URL;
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
const levelUpListeners = new Set();

export const subscribeUserChange = (fn) => {
  listeners.add(fn);
  return () => listeners.delete(fn);
};

export const subscribeAuthChange = (fn) => {
  authListeners.add(fn);
  return () => authListeners.delete(fn);
};

export const subscribeLevelUp = (fn) => {
  levelUpListeners.add(fn);
  return () => levelUpListeners.delete(fn);
};

let lastShownLevelUp = 0;
export const emitLevelUpEvent = (evt) => {
  if (!evt || !evt.new_level) return;
  if (evt.new_level <= lastShownLevelUp && !evt.force) return;
  lastShownLevelUp = evt.new_level;
  levelUpListeners.forEach((fn) => fn(evt));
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
    if (!/^https:\/\//i.test(DEFAULT_API_BASE_URL)) {
      try {
        const savedUrl = (typeof window !== 'undefined' && window.localStorage)
          ? window.localStorage.getItem(STORAGE_KEYS.API_BASE_URL)
          : await AsyncStorage.getItem(STORAGE_KEYS.API_BASE_URL);
        const normalizedSaved = normalizeApiBaseUrl(savedUrl);
        if (normalizedSaved) {
          API_BASE_URL = normalizedSaved;
        }
      } catch (e) { }
    }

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
  const prevUser = currentUser;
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
      has_profile_photo: Boolean(user.has_profile_photo),
      is_streak_active_today: Boolean(user.is_streak_active_today),
      streak_status: user.streak_status || 'lost',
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

    if (prevUser && Number(prevUser.id) === Number(formattedUser.id) && formattedUser.level > Number(prevUser.level || 1)) {
      emitLevelUpEvent({
        old_level: Number(prevUser.level || 1),
        new_level: formattedUser.level,
        bonus_xp: 50 * (formattedUser.level - Number(prevUser.level || 1)),
        new_xp: formattedUser.xp,
      });
    }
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

const uploadMultipart = async (endpoint, formData, timeoutMs = 120000, _retried = false) => {
  if (!authToken && !endpoint.startsWith('/auth')) {
    await ensureAuthToken();
  }
  const url = `${API_BASE_URL}${endpoint}`;
  const result = await new Promise((resolve) => {
    try {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', url);
      xhr.timeout = timeoutMs;
      xhr.setRequestHeader('Accept', 'application/json');
      if (authToken) {
        xhr.setRequestHeader('Authorization', `Bearer ${authToken}`);
      }
      xhr.onload = () => {
        let data = {};
        try {
          data = xhr.responseText ? JSON.parse(xhr.responseText) : {};
        } catch (e) { }
        const ok = xhr.status >= 200 && xhr.status < 300;
        const fallbackMsg =
          xhr.status === 413
            ? 'Ukuran berkas melebihi batas 100 MB.'
            : !ok
              ? data?.message || data?.error || `Upload gagal (HTTP ${xhr.status}).`
              : data?.message;
        resolve({ ok, status: xhr.status, ...data, message: fallbackMsg });
      };
      xhr.onerror = () => {
        resolve({
          ok: false,
          status: 0,
          message: 'Gagal mengunggah berkas ke server. Pastikan koneksi & tunnel aktif.',
        });
      };
      xhr.ontimeout = () => {
        resolve({
          ok: false,
          status: 408,
          message: 'Waktu unggah habis (timeout). Cek jaringan Anda lalu coba lagi.',
        });
      };
      xhr.send(formData);
    } catch (err) {
      resolve({
        ok: false,
        status: 0,
        message: err?.message || 'Gagal menyiapkan unggahan berkas.',
      });
    }
  });

  if (result && result.status === 401 && !_retried && !endpoint.startsWith('/auth')) {
    authToken = null;
    const newToken = await ensureAuthToken();
    if (newToken) {
      if (currentUser) {
        saveSession(currentUser, newToken);
      }
      return uploadMultipart(endpoint, formData, timeoutMs, true);
    }
  }
  return result;
};

export const apiFetch = async (endpoint, options = {}, _retried = false) => {
  if (options.isFormData) {
    return uploadMultipart(endpoint, options.body);
  }
  if (!authToken && !endpoint.startsWith('/auth')) {
    await ensureAuthToken();
  }
  const url = `${API_BASE_URL}${endpoint}`;
  try {
    const timeoutDuration = 15000;
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), timeoutDuration);

    const headers = {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(options.headers || {}),
    };

    if (authToken) {
      headers['Authorization'] = `Bearer ${authToken}`;
    }

    const fetchOptions = {
      ...options,
      headers,
      signal: controller.signal,
    };

    const res = await fetch(url, fetchOptions);
    clearTimeout(timeoutId);

    if (res.status === 401 && !_retried && !endpoint.startsWith('/auth')) {
      authToken = null;
      const newToken = await ensureAuthToken();
      if (newToken) {
        if (currentUser) {
          saveSession(currentUser, newToken);
        }
        return apiFetch(endpoint, options, true);
      }
      setCurrentUser(null);
    }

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
    } catch (e) { }
    await clearSession();
    listeners.forEach((fn) => fn(null));
    return { success: true };
  },

  // Dashboard (Summary parity with Web)
  getDashboard: async () => {
    const res = await apiFetch('/dashboard');
    return res && res.ok ? res.data : null;
  },

  getProfile: async () => {
    const res = await apiFetch('/auth/me');
    if (res && res.ok && res.data) {
      const userObj = res.data.user || res.data;
      if (userObj && userObj.id) {
        setCurrentUser(userObj);
      }
      return userObj;
    }
    return null;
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
  markNotificationRead: async (notifId) => {
    const res = await apiFetch(`/notifications/${notifId}/read`, { method: 'POST' });
    return res;
  },

  // Profile & User Skills & Badges
  updateProfile: async (payload) => {
    let res;
    if (payload && payload.avatarFile && payload.avatarFile.uri) {
      const formData = new FormData();
      formData.append('name', payload.name || '');
      if (payload.location !== undefined) formData.append('location', payload.location || '');
      if (payload.bio !== undefined) formData.append('bio', payload.bio || '');
      if (payload.phone !== undefined) formData.append('phone', payload.phone || '');
      if (payload.avatar && /^https?:\/\//i.test(payload.avatar)) {
        formData.append('avatar', payload.avatar);
      }
      formData.append('avatar_file', {
        uri: payload.avatarFile.uri,
        name: payload.avatarFile.name || `avatar_${Date.now()}.jpg`,
        type: payload.avatarFile.type || 'image/jpeg',
      });
      res = await apiFetch('/user/profile', {
        method: 'POST',
        body: formData,
        isFormData: true,
      });
    } else {
      res = await apiFetch('/user/profile', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
    }
    if (res && res.ok && res.data && res.data.user) {
      setCurrentUser(res.data.user);
    }
    return res;
  },
  changePassword: async (currentPassword, newPassword, newPasswordConfirmation) => {
    const res = await apiFetch('/user/password', {
      method: 'POST',
      body: JSON.stringify({
        current_password: currentPassword,
        new_password: newPassword,
        new_password_confirmation: newPasswordConfirmation,
      }),
    });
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

  // 1v1 Battle Arena (Single Source of Truth + 60s + Server Reconnect Sync)
  getBattleMySkills: async () => {
    const res = await apiFetch('/battles/my-skills');
    return res && res.ok ? res.data : [];
  },
  getBattleOpponents: async (skillId, strictLevel = false) => {
    const url = `/battles/opponents?skill_id=${encodeURIComponent(skillId)}${strictLevel ? '&strict_level=1' : ''}`;
    const res = await apiFetch(url);
    return res && res.ok ? res.data : [];
  },
  getBattleChallenges: async () => {
    const res = await apiFetch('/battles/challenges');
    return res && res.ok ? res.data : { incoming: [], outgoing: [] };
  },
  sendBattleChallenge: async (skillId, opponentId) => {
    const res = await apiFetch('/battles/challenges', {
      method: 'POST',
      body: JSON.stringify({
        skill_id: skillId,
        opponent_id: opponentId,
        platform: 'mobile',
      }),
    });
    return res;
  },
  respondDirectBattleChallenge: async (challengeId, action = 'accept') => {
    const res = await apiFetch(`/battles/challenges/${challengeId}/respond`, {
      method: 'POST',
      body: JSON.stringify({ action }),
    });
    return res;
  },
  joinBattleQueue: async (skillId, allowBotFallback = false) => {
    const res = await apiFetch('/battles/queue/join', {
      method: 'POST',
      body: JSON.stringify({
        skill_id: skillId,
        platform: 'mobile',
        allow_bot_fallback: allowBotFallback,
      }),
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
  syncBattleState: async (battleId) => {
    const res = await apiFetch(`/battles/${battleId}/sync`);
    return res && res.ok ? res.data : null;
  },
  getBattleDetails: async (battleId) => {
    const res = await apiFetch(`/battles/${battleId}`);
    return res && res.ok ? res.data : null;
  },
  submitBattleAnswer: async (battleId, roundNo, chosenOption, responseTimeMs = 0, isTimeout = false) => {
    const res = await apiFetch(`/battles/${battleId}/answer`, {
      method: 'POST',
      body: JSON.stringify({
        round_no: roundNo,
        chosen_option: chosenOption,
        response_time_ms: responseTimeMs,
        time_taken_ms: responseTimeMs,
        is_timeout: isTimeout,
      }),
    });
    return res;
  },
  challengeBattle: async (skillId, opponentId) => {
    return apiService.sendBattleChallenge(skillId, opponentId);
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
    if (!audioUri) {
      return { ok: false, message: 'Rekaman audio tidak ditemukan.' };
    }

    const formData = new FormData();
    const cleanUri = String(audioUri);
    const ext = cleanUri.toLowerCase().includes('.webm')
      ? 'webm'
      : cleanUri.toLowerCase().includes('.3gp')
        ? '3gp'
        : 'm4a';
    const mime =
      ext === 'webm' ? 'audio/webm' : ext === '3gp' ? 'audio/3gpp' : 'audio/mp4';

    if (cleanUri.startsWith('blob:')) {
      const resp = await fetch(cleanUri);
      const blob = await resp.blob();
      formData.append('audio', blob, `voice_${Date.now()}.${ext}`);
    } else {
      formData.append('audio', {
        uri: cleanUri,
        name: `voice_${Date.now()}.${ext}`,
        type: mime,
      });
    }

    formData.append('type', 'audio');
    formData.append('duration', String(Math.max(1, Number(durationSeconds) || 1)));
    const res = await apiFetch(`/conversations/${conversationId}/messages`, {
      method: 'POST',
      body: formData,
      isFormData: true,
    });
    return res;
  },

  // Video Call Signaling & Mobile WebRTC Room (Exact backend routes)
  getWebBaseUrl: () => API_BASE_URL.replace(/\/api\/v1\/?$/, ''),
  initiateVideoCall: async (conversationId, offerSdp = null) => {
    const payload = { conversation_id: conversationId };
    if (offerSdp) payload.offer_sdp = offerSdp;
    const res = await apiFetch('/chat/video-call/initiate', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    if (!res) {
      return {
        ok: false,
        message: 'Tidak dapat terhubung ke server. Periksa koneksi internet atau URL tunnel HTTPS.',
      };
    }
    return res;
  },
  getMobileVideoCallRoomUrl: async (callId) => {
    const res = await apiFetch(`/chat/video-call/${callId}/room-url`, {
      method: 'POST',
    });
    if (res && res.signed_path) {
      return `${API_BASE_URL.replace(/\/api\/v1\/?$/, '')}${res.signed_path}`;
    }
    return null;
  },
  checkIncomingCall: async () => {
    const res = await apiFetch('/chat/video-call/incoming');
    return res;
  },
  getCallStatus: async (callId) => {
    const res = await apiFetch(`/chat/video-call/${callId}/status`);
    return res;
  },
  respondVideoCall: async (callId, action, durationSeconds = 0, answerSdp = null) => {
    const payload = { action, duration_seconds: durationSeconds };
    if (answerSdp) payload.answer_sdp = answerSdp;
    const res = await apiFetch(`/chat/video-call/${callId}/respond`, {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return res;
  },
  sendIceCandidate: async (callId, candidate) => {
    const res = await apiFetch(`/chat/video-call/${callId}/ice-candidate`, {
      method: 'POST',
      body: JSON.stringify({ candidate }),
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
          xp_tier: Math.floor(res.data.new_xp / 50) * 50,
          streak_count: res.data.streak_count ?? currentUser?.streak_count ?? 1,
          longest_streak: res.data.longest_streak ?? currentUser?.longest_streak ?? 1,
          is_streak_active_today: res.data.is_streak_active_today ?? true,
          streak_status: res.data.streak_status ?? 'lit',
        });
      }
      if (res.data.level_up) {
        emitLevelUpEvent(res.data.level_up);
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
      const nextXp = (currentUser.xp || 0) + res.xp_awarded;
      const nextLvl = Math.floor(nextXp / 300) + 1;
      setCurrentUser({
        ...currentUser,
        xp: nextXp,
        level: nextLvl,
        xp_tier: Math.floor(nextXp / 50) * 50,
        is_streak_active_today: true,
        streak_status: 'lit',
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
  getBattleStatus: async (conversationId, battleId) => {
    const res = await apiFetch(`/conversations/${conversationId}/swapbot/battle/${battleId}/status`);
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
      const nextXp = (currentUser.xp || 0) + res.xp_earned;
      const nextLvl = Math.floor(nextXp / 300) + 1;
      setCurrentUser({
        ...currentUser,
        xp: nextXp,
        level: nextLvl,
        xp_tier: Math.floor(nextXp / 50) * 50,
        is_streak_active_today: true,
        streak_status: 'lit',
        battles_won: (currentUser.battles_won || 0) + (res.is_winner ? 1 : 0),
      });
    }
    return res;
  },
};

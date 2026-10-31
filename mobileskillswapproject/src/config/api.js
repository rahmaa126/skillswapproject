// API Configuration for SkillSwap Mobile (Expo SDK 58)
// Host IP: 192.168.1.7:8000

export const API_BASE_URL = 'http://192.168.1.7:8000/api/v1';

// Active User state helper (default: Budi Santoso, tier 200)
export let currentUser = {
  id: 2,
  name: 'Budi Santoso',
  username: 'budi_dev',
  email: 'budi@example.com',
  level: 3,
  xp: 240,
  xp_tier: 200,
  streak_count: 8,
  longest_streak: 15,
  rating: 4.90,
  total_swaps: 12,
  can_battle: true,
  avatar: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200&auto=format&fit=crop&q=80',
};

export const setCurrentUser = (user) => {
  currentUser = { ...currentUser, ...user };
};

// API Client
export const apiFetch = async (endpoint, options = {}) => {
  const url = `${API_BASE_URL}${endpoint}`;
  try {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 4000);

    const res = await fetch(url, {
      ...options,
      signal: controller.signal,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        ...(options.headers || {}),
      },
    });
    clearTimeout(timeoutId);

    if (!res.ok) {
      throw new Error(`HTTP Error ${res.status}`);
    }
    return await res.json();
  } catch (err) {
    console.warn(`[SkillSwap API Warning] (${url}):`, err.message);
    return null; // Return null so fallback/mock data handles it gracefully
  }
};

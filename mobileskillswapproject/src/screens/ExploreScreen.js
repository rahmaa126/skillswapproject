import React, { useState } from 'react';
import { View, Text, StyleSheet, ScrollView, TouchableOpacity, TextInput, Alert, Image } from 'react-native';

const INITIAL_PARTNERS = [
  {
    id: 3,
    name: 'Siti Nurhaliza',
    avatar: 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=200&auto=format&fit=crop&q=80',
    rating: 5.0,
    matchScore: 96,
    teachSkill: 'Figma UI/UX Design',
    learnSkill: 'Laravel Framework',
    location: 'Yogyakarta',
  },
  {
    id: 4,
    name: 'Andi Wijaya',
    avatar: 'https://images.unsplash.com/photo-1570295999919-56ceb5ecca61?w=200&auto=format&fit=crop&q=80',
    rating: 4.8,
    matchScore: 88,
    teachSkill: 'React Native & Expo',
    learnSkill: 'Python Machine Learning',
    location: 'Surabaya',
  },
  {
    id: 5,
    name: 'Dewi Lestari',
    avatar: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=200&auto=format&fit=crop&q=80',
    rating: 4.75,
    matchScore: 82,
    teachSkill: 'Bahasa Jepang (JLPT N2)',
    learnSkill: 'Web Development Dasar',
    location: 'Jakarta Selatan',
  },
];

export default function ExploreScreen() {
  const [selectedCategory, setSelectedCategory] = useState('Semua');
  const [search, setSearch] = useState('');
  const [partners, setPartners] = useState(INITIAL_PARTNERS);

  const categories = ['Semua', 'Web', 'Mobile', 'Design', 'AI', 'Bahasa', 'Musik'];

  const handleRequestSwap = (partnerName) => {
    Alert.alert(
      'Ajukan Swap Skill',
      `Kirimkan permintaan tukar keahlian dengan ${partnerName}?`,
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Kirim Request',
          onPress: () => Alert.alert('Sukses 🎉', `Permintaan swap telah dikirim ke ${partnerName}!`),
        },
      ]
    );
  };

  const filteredPartners = partners.filter(p =>
    p.name.toLowerCase().includes(search.toLowerCase()) ||
    p.teachSkill.toLowerCase().includes(search.toLowerCase())
  );

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <Text style={styles.headerTitle}>Jelajahi &amp; Temukan Partner</Text>
      <Text style={styles.headerSubtitle}>
        AI Rekomendasi mencocokkan keahlian yang ingin kamu pelajari.
      </Text>

      {/* Search Input */}
      <View style={styles.searchBar}>
        <Text style={styles.searchIcon}>🔍</Text>
        <TextInput
          style={styles.searchInput}
          placeholder="Cari skill (misal: Figma, React Native)..."
          placeholderTextColor="#64748b"
          value={search}
          onChangeText={setSearch}
        />
      </View>

      {/* Category Pills */}
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.categoryScroll}>
        {categories.map((cat) => (
          <TouchableOpacity
            key={cat}
            style={[styles.categoryPill, selectedCategory === cat && styles.categoryPillActive]}
            onPress={() => setSelectedCategory(cat)}
          >
            <Text style={[styles.categoryText, selectedCategory === cat && styles.categoryTextActive]}>
              {cat}
            </Text>
          </TouchableOpacity>
        ))}
      </ScrollView>

      {/* Partners List */}
      <Text style={styles.sectionTitle}>Partner Swap Paling Cocok ({filteredPartners.length})</Text>

      {filteredPartners.map((p) => (
        <View key={p.id} style={styles.partnerCard}>
          <View style={styles.partnerTop}>
            <Image source={{ uri: p.avatar }} style={styles.avatar} />
            <View style={styles.partnerInfo}>
              <View style={styles.nameRow}>
                <Text style={styles.partnerName}>{p.name}</Text>
                <View style={styles.matchBadge}>
                  <Text style={styles.matchText}>{p.matchScore}% Match</Text>
                </View>
              </View>
              <Text style={styles.locationText}>📍 {p.location} &bull; ⭐ {p.rating.toFixed(1)}</Text>
            </View>
          </View>

          <View style={styles.skillRow}>
            <View style={styles.skillBoxTeach}>
              <Text style={styles.skillLabelTeach}>MENGAJAR</Text>
              <Text style={styles.skillValue}>{p.teachSkill}</Text>
            </View>
            <View style={styles.skillBoxLearn}>
              <Text style={styles.skillLabelLearn}>BELAJAR</Text>
              <Text style={styles.skillValue}>{p.learnSkill}</Text>
            </View>
          </View>

          <TouchableOpacity
            style={styles.swapButton}
            onPress={() => handleRequestSwap(p.name)}
          >
            <Text style={styles.swapButtonText}>Ajak Swap Skill 🤝</Text>
          </TouchableOpacity>
        </View>
      ))}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#090d16' },
  content: { padding: 16, paddingBottom: 100 },
  headerTitle: { color: '#ffffff', fontSize: 20, fontWeight: '800', marginTop: 10 },
  headerSubtitle: { color: '#94a3b8', fontSize: 12, marginTop: 4, marginBottom: 16 },

  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#161d2f',
    borderRadius: 12,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    paddingHorizontal: 12,
    marginBottom: 14,
  },
  searchIcon: { fontSize: 14, marginRight: 8 },
  searchInput: { flex: 1, color: '#ffffff', height: 44, fontSize: 13 },

  categoryScroll: { marginBottom: 20 },
  categoryPill: {
    backgroundColor: '#161d2f',
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: 20,
    marginRight: 8,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
  },
  categoryPillActive: { backgroundColor: '#4f46e5', borderColor: '#6366f1' },
  categoryText: { color: '#94a3b8', fontSize: 12, fontWeight: '600' },
  categoryTextActive: { color: '#ffffff' },

  sectionTitle: { color: '#ffffff', fontSize: 15, fontWeight: '700', marginBottom: 12 },

  partnerCard: {
    backgroundColor: '#161d2f',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    padding: 14,
    marginBottom: 14,
  },
  partnerTop: { flexDirection: 'row', alignItems: 'center', marginBottom: 12 },
  avatar: { width: 44, height: 44, borderRadius: 22, marginRight: 12 },
  partnerInfo: { flex: 1 },
  nameRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  partnerName: { color: '#ffffff', fontSize: 15, fontWeight: '700' },
  matchBadge: { backgroundColor: 'rgba(52, 211, 153, 0.15)', paddingHorizontal: 8, paddingVertical: 2, borderRadius: 8 },
  matchText: { color: '#34d399', fontSize: 11, fontWeight: '800' },
  locationText: { color: '#94a3b8', fontSize: 11, marginTop: 2 },

  skillRow: { flexDirection: 'row', gap: 8, marginBottom: 12 },
  skillBoxTeach: { flex: 1, backgroundColor: 'rgba(99, 102, 241, 0.1)', padding: 10, borderRadius: 10 },
  skillLabelTeach: { color: '#818cf8', fontSize: 9, fontWeight: '800', marginBottom: 2 },
  skillBoxLearn: { flex: 1, backgroundColor: 'rgba(236, 72, 153, 0.1)', padding: 10, borderRadius: 10 },
  skillLabelLearn: { color: '#f472b6', fontSize: 9, fontWeight: '800', marginBottom: 2 },
  skillValue: { color: '#f8fafc', fontSize: 12, fontWeight: '600' },

  swapButton: {
    backgroundColor: '#6366f1',
    paddingVertical: 10,
    borderRadius: 10,
    alignItems: 'center',
  },
  swapButtonText: { color: '#ffffff', fontSize: 13, fontWeight: '700' },
});

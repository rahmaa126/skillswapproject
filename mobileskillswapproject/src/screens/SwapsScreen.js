import React, { useState } from 'react';
import { View, Text, StyleSheet, ScrollView, TouchableOpacity, TextInput, Image } from 'react-native';

const INITIAL_MESSAGES = [
  { id: 1, sender: 'Siti Nurhaliza', isMe: false, text: 'Halo Mas Budi! Siap swap Laravel dengan Figma besok?' },
  { id: 2, sender: 'Budi Santoso', isMe: true, text: 'Halo Mbak Siti! Siap banget, materi Auto Layout dan Design System sudah saya siapkan.' },
  { id: 3, sender: 'Siti Nurhaliza', isMe: false, text: 'Keren! Sesi video call 20 menit besok pukul 14:00 WIB ya.' },
];

export default function SwapsScreen() {
  const [activeTab, setActiveTab] = useState('detail'); // 'detail' | 'chat'
  const [messages, setMessages] = useState(INITIAL_MESSAGES);
  const [inputMessage, setInputMessage] = useState('');

  const sendMessage = () => {
    if (!inputMessage.trim()) return;
    setMessages(prev => [
      ...prev,
      { id: Date.now(), sender: 'Budi Santoso', isMe: true, text: inputMessage.trim() }
    ]);
    setInputMessage('');
  };

  return (
    <View style={styles.container}>
      {/* Header Tabs */}
      <View style={styles.topTabs}>
        <TouchableOpacity
          style={[styles.topTabBtn, activeTab === 'detail' && styles.topTabBtnActive]}
          onPress={() => setActiveTab('detail')}
        >
          <Text style={[styles.topTabText, activeTab === 'detail' && styles.topTabTextActive]}>
            Sesi &amp; Pertemuan
          </Text>
        </TouchableOpacity>
        <TouchableOpacity
          style={[styles.topTabBtn, activeTab === 'chat' && styles.topTabBtnActive]}
          onPress={() => setActiveTab('chat')}
        >
          <Text style={[styles.topTabText, activeTab === 'chat' && styles.topTabTextActive]}>
            Chat Partner (3)
          </Text>
        </TouchableOpacity>
      </View>

      {activeTab === 'detail' ? (
        <ScrollView style={styles.content} contentContainerStyle={{ paddingBottom: 100 }}>
          {/* Active Swap Card */}
          <View style={styles.card}>
            <View style={styles.cardHeader}>
              <View>
                <Text style={styles.cardSubtitle}>SESI SWAP AKTIF</Text>
                <Text style={styles.cardTitle}>Budi &amp; Siti Nurhaliza</Text>
              </View>
              <View style={styles.statusBadge}>
                <Text style={styles.statusText}>Ongoing</Text>
              </View>
            </View>

            {/* Meeting 1 (Completed) */}
            <View style={styles.meetingItem}>
              <View style={styles.meetingHeader}>
                <Text style={styles.meetingTitle}>Sesi 1: Belajar Laravel Framework</Text>
                <Text style={styles.meetingDoneBadge}>✓ Selesai</Text>
              </View>
              <Text style={styles.meetingSub}>Pengajar: Budi Santoso &bull; Pelajar: Siti Nurhaliza</Text>
              <Text style={styles.meetingDuration}>⏱️ Durasi Sah: 25 Menit (+50 XP Diklaim)</Text>
            </View>

            {/* Meeting 2 (Scheduled) */}
            <View style={[styles.meetingItem, { borderColor: '#6366f1' }]}>
              <View style={styles.meetingHeader}>
                <Text style={styles.meetingTitle}>Sesi 2: Belajar Figma UI/UX Design</Text>
                <Text style={styles.meetingSchedBadge}>Terjadwal</Text>
              </View>
              <Text style={styles.meetingSub}>Pengajar: Siti Nurhaliza &bull; Pelajar: Budi Santoso</Text>
              <Text style={[styles.meetingDuration, { color: '#fbbf24' }]}>📅 Besok, 14:00 - 14:30 WIB (20 Menit)</Text>
              
              <TouchableOpacity style={styles.joinBtn}>
                <Text style={styles.joinBtnText}>📹 Masuk Ruang Video Call</Text>
              </TouchableOpacity>
            </View>
          </View>
        </ScrollView>
      ) : (
        <View style={styles.chatContainer}>
          <ScrollView style={styles.chatScroll} contentContainerStyle={{ padding: 16 }}>
            {messages.map((m) => (
              <View key={m.id} style={[styles.msgRow, m.isMe ? styles.msgMe : styles.msgOther]}>
                <Text style={styles.msgSender}>{m.sender}</Text>
                <Text style={styles.msgText}>{m.text}</Text>
              </View>
            ))}
          </ScrollView>

          {/* Chat Input Bar */}
          <View style={styles.inputBar}>
            <TextInput
              style={styles.inputField}
              placeholder="Ketik pesan..."
              placeholderTextColor="#64748b"
              value={inputMessage}
              onChangeText={setInputMessage}
            />
            <TouchableOpacity style={styles.sendBtn} onPress={sendMessage}>
              <Text style={styles.sendBtnText}>Kirim</Text>
            </TouchableOpacity>
          </View>
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#090d16' },
  topTabs: { flexDirection: 'row', backgroundColor: '#161d2f', padding: 6, margin: 16, borderRadius: 12 },
  topTabBtn: { flex: 1, paddingVertical: 8, alignItems: 'center', borderRadius: 8 },
  topTabBtnActive: { backgroundColor: '#4f46e5' },
  topTabText: { color: '#94a3b8', fontSize: 13, fontWeight: '600' },
  topTabTextActive: { color: '#ffffff' },

  content: { paddingHorizontal: 16 },
  card: { backgroundColor: '#161d2f', borderRadius: 16, padding: 16, borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)' },
  cardHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 },
  cardSubtitle: { color: '#94a3b8', fontSize: 10, fontWeight: '700' },
  cardTitle: { color: '#ffffff', fontSize: 16, fontWeight: '800', marginTop: 2 },
  statusBadge: { backgroundColor: 'rgba(52, 211, 153, 0.15)', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 6 },
  statusText: { color: '#34d399', fontSize: 11, fontWeight: '700' },

  meetingItem: { backgroundColor: 'rgba(255,255,255,0.03)', borderRadius: 12, padding: 12, borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)', marginBottom: 12 },
  meetingHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 4 },
  meetingTitle: { color: '#ffffff', fontSize: 13, fontWeight: '700' },
  meetingDoneBadge: { color: '#34d399', fontSize: 11, fontWeight: '700' },
  meetingSchedBadge: { color: '#60a5fa', fontSize: 11, fontWeight: '700' },
  meetingSub: { color: '#94a3b8', fontSize: 11, marginBottom: 4 },
  meetingDuration: { color: '#34d399', fontSize: 11, fontWeight: '600' },
  joinBtn: { marginTop: 10, backgroundColor: '#4f46e5', paddingVertical: 8, borderRadius: 8, alignItems: 'center' },
  joinBtnText: { color: '#ffffff', fontSize: 12, fontWeight: '700' },

  chatContainer: { flex: 1 },
  chatScroll: { flex: 1 },
  msgRow: { maxWidth: '80%', padding: 12, borderRadius: 12, marginBottom: 10 },
  msgMe: { alignSelf: 'flex-end', backgroundColor: '#4f46e5' },
  msgOther: { alignSelf: 'flex-start', backgroundColor: '#1e293b' },
  msgSender: { color: 'rgba(255,255,255,0.6)', fontSize: 10, fontWeight: '700', marginBottom: 2 },
  msgText: { color: '#ffffff', fontSize: 13, lineHeight: 18 },

  inputBar: { flexDirection: 'row', padding: 12, backgroundColor: '#161d2f', borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.08)' },
  inputField: { flex: 1, backgroundColor: '#0f172a', color: '#ffffff', borderRadius: 8, paddingHorizontal: 12, height: 40, fontSize: 13, marginRight: 8 },
  sendBtn: { backgroundColor: '#6366f1', paddingHorizontal: 16, justifyContent: 'center', borderRadius: 8 },
  sendBtnText: { color: '#ffffff', fontWeight: '700', fontSize: 12 },
});

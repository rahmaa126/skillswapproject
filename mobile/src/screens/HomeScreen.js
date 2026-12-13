import React, { useState, useEffect } from 'react';
import {
  StyleSheet,
  View,
  Text,
  ScrollView,
  TouchableOpacity,
  Image,
  Modal,
  TextInput,
  ActivityIndicator,
  Alert,
  Vibration,
  Platform,
  useWindowDimensions,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import {
  currentUser,
  setCurrentUser,
  mobileAppState,
  subscribeUserChange,
  REGISTERED_USERS,
  apiService,
} from '../config/api';

// Format rating helper
const formatRating = (rating) => {
  const num = Number(rating);
  return !isNaN(num) && isFinite(num) ? num.toFixed(1) : '0.0';
};

// Initials avatar helper (e.g. "Rahma" -> "RA", "John Doe" -> "JD")
const getInitials = (name) => {
  if (!name) return 'SS';
  const parts = name.trim().split(/\s+/);
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return name.slice(0, 2).toUpperCase();
};

// Dynamic time-based greeting (Pagi / Siang / Sore / Malam)
const getTimeGreeting = () => {
  const hour = new Date().getHours();
  if (hour >= 4 && hour < 11) return 'Selamat Pagi';
  if (hour >= 11 && hour < 15) return 'Selamat Siang';
  if (hour >= 15 && hour < 18) return 'Selamat Sore';
  return 'Selamat Malam';
};

// Level tier description
const getTierName = (xp) => {
  if (xp >= 300) return 'Master';
  if (xp >= 150) return 'Expert';
  return 'Newcomer';
};

export default function HomeScreen({ onNavigate }) {
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const isCompactWidth = width < 360;
  const [user, setUser] = useState(currentUser);
  const [pendingRequests, setPendingRequests] = useState(
    mobileAppState.pendingSwapRequests || []
  );
  const [activeSwaps, setActiveSwaps] = useState(
    mobileAppState.activeSwaps || []
  );

  // Welcome banner dismiss state
  const [showWelcomeBanner, setShowWelcomeBanner] = useState(true);

  // Quick navigation drawer state
  const [isDrawerOpen, setIsDrawerOpen] = useState(false);

  // Notifications State & Modal
  const [isNotifModalOpen, setIsNotifModalOpen] = useState(false);
  const [notificationsList, setNotificationsList] = useState([]);
  const [unreadNotifCount, setUnreadNotifCount] = useState(0);
  const [respondingSwapId, setRespondingSwapId] = useState(null);

  // Add Skill Modal State
  const [isAddSkillModalOpen, setIsAddSkillModalOpen] = useState(false);
  const [addSkillType, setAddSkillType] = useState('teach'); // 'teach' | 'learn'
  const [allSkillsCatalog, setAllSkillsCatalog] = useState([]);
  const [selectedModalSkillId, setSelectedModalSkillId] = useState(null);
  const [modalSkillSearch, setModalSkillSearch] = useState('');
  const [modalCategoryFilter, setModalCategoryFilter] = useState('Semua');
  const [selectedPracticeCategory, setSelectedPracticeCategory] = useState('Semua');
  const [practiceSearchQuery, setPracticeSearchQuery] = useState('');
  const [isPracticeCatOpen, setIsPracticeCatOpen] = useState(false);
  const [isModalCatOpen, setIsModalCatOpen] = useState(false);

  // User Skills Local State for instant reactive addition
  const [userTeachSkills, setUserTeachSkills] = useState(() => {
    const raw = currentUser?.teachSkills || currentUser?.teach_skills || [];
    return Array.isArray(raw)
      ? raw.map((ts) => ({
          id: ts.id,
          name: typeof ts === 'string' ? ts : ts.name,
          level: ts.pivot?.level || ts.level || 'Beginner',
          category: ts.category?.name || ts.category || 'DESAIN',
        }))
      : [];
  });
  const [userLearnSkills, setUserLearnSkills] = useState(() => {
    const raw = currentUser?.learnSkills || currentUser?.learn_skills || [];
    return Array.isArray(raw)
      ? raw.map((ls) => ({
          id: ls.id,
          name: typeof ls === 'string' ? ls : ls.name,
          category: ls.category?.name || ls.category || 'UMUM',
          level: (ls.pivot?.level || ls.level || 'BEGINNER').toUpperCase(),
          soalCount: 8,
          xpBonus: 120,
        }))
      : [];
  });

  // Duolingo Practice Arena State
  const [isPracticeModalOpen, setIsPracticeModalOpen] = useState(false);
  const [practiceSkill, setPracticeSkill] = useState({
    id: null,
    name: 'Figma UI/UX Design',
    category: 'UI/UX & VISUAL DESIGN',
    level: 'BEGINNER',
  });
  const [practiceQuestions, setPracticeQuestions] = useState([]);
  const [currentQIndex, setCurrentQIndex] = useState(0);
  const [selectedOption, setSelectedOption] = useState(null);
  const [isAnswerChecked, setIsAnswerChecked] = useState(false);
  const [correctCount, setCorrectCount] = useState(0);
  const [earnedPracticeXp, setEarnedPracticeXp] = useState(0);
  const [isQuizCompleted, setIsQuizCompleted] = useState(false);
  const [isLoadingQuestions, setIsLoadingQuestions] = useState(false);
  const [isClaimingXp, setIsClaimingXp] = useState(false);

  // Contextual Fallback Questions Generator matching the exact category & skill
  const getFallbackQuestionsForSkill = (item) => {
    const sName = item?.name || 'Keahlian';
    const cName = item?.category?.name || item?.category || '';
    const lower = `${sName} ${cName}`.toLowerCase();

    // 1. Kuliner & Tata Boga
    if (
      lower.includes('kuliner') || lower.includes('boga') || lower.includes('masak') ||
      lower.includes('resep') || lower.includes('baking') || lower.includes('roti') ||
      lower.includes('pastry') || lower.includes('kue') || lower.includes('barista') ||
      lower.includes('kopi') || lower.includes('brew') || lower.includes('makanan')
    ) {
      return [
        {
          id: 'fb_k1',
          question: `Dalam praktik kuliner dan memasak ${sName}, apa tujuan utama prinsip "Mise en Place"?`,
          options: [
            'Menyiapkan, menakar, dan memotong seluruh bahan sebelum proses memasak dimulai',
            'Mencuci piring hanya setelah seluruh tamu selesai makan',
            'Menghidangkan makanan dalam kondisi dingin tanpa pemanasan',
            'Mengganti bumbu dapur alami dengan bahan pengawet buatan',
          ],
          correct_option: 0,
          explanation: 'Mise en Place memastikan juru masak bekerja efisien, terorganisir, dan menghindari masakan gosong.',
          points: 15,
        },
        {
          id: 'fb_k2',
          question: 'Saat memanggang roti (baking), proses pembentukan gluten yang optimal dipengaruhi oleh:',
          options: [
            'Teknik pengulenan (kneading) yang tepat dan hidrasi air yang seimbang',
            'Memasukkan adonan langsung ke dalam freezer beku',
            'Menambahkan cuka berlebih ke adonan ragi',
            'Memanggang pada suhu oven yang sangat rendah di bawah 50°C',
          ],
          correct_option: 0,
          explanation: 'Pengulenan yang cukup menyelaraskan protein glutenin dan gliadin menjadi jaring gluten elastis yang menahan gas ragi.',
          points: 15,
        },
        {
          id: 'fb_k3',
          question: 'Dalam metode seduh kopi manual brew (seperti V60), faktor apa yang paling krusial untuk mencegah over-extraction?',
          options: [
            'Mengatur ukuran gilingan biji kopi (grind size) tidak terlalu halus dan membatasi waktu seduh',
            'Menggunakan air mendidih bersuhu di atas 110°C secara berulang',
            'Mengaduk bubuk kopi dengan sendok logam secepat mungkin',
            'Menyaring kopi tanpa menggunakan kertas filter kertas khusus',
          ],
          correct_option: 0,
          explanation: 'Gilingan yang terlalu halus menyebabkan ekstraksi berlebih yang memicu rasa pahit getir (astringent) pada seduhan kopi.',
          points: 15,
        },
        {
          id: 'fb_k4',
          question: 'Teknik pengolahan sayuran dengan metode "Blanching" bertujuan untuk:',
          options: [
            'Mempertahankan warna cerah alami, tekstur renyah, dan menghentikan enzim perusak nutrisi',
            'Membuat sayuran menjadi sangat layu dan hancur berkuah',
            'Mengeringkan sayuran hingga menjadi bubuk bumbu instan',
            'Menghilangkan seluruh kandungan serat alami sayuran',
          ],
          correct_option: 0,
          explanation: 'Blanching (rebus cepat lalu rendam air es) menghentikan enzim pengurai dan mempertahankan kesegaran sayuran.',
          points: 15,
        },
      ];
    }

    // 2. Kebugaran, Olahraga & Kesehatan
    if (
      lower.includes('kebugaran') || lower.includes('olahraga') || lower.includes('fitness') ||
      lower.includes('gym') || lower.includes('yoga') || lower.includes('lari') ||
      lower.includes('marathon') || lower.includes('renang') || lower.includes('kalistenik') ||
      lower.includes('badminton') || lower.includes('bela diri') || lower.includes('nutrisi')
    ) {
      return [
        {
          id: 'fb_o1',
          question: `Dalam program latihan ${sName}, prinsip "Progressive Overload" menuntut kita untuk:`,
          options: [
            'Meningkatkan beban, repetisi, atau intensitas latihan secara terukur dan bertahap seiring waktu',
            'Mengangkat beban paling berat langsung di hari pertama latihan',
            'Mengurangi volume latihan secara drastis setiap minggunya',
            'Berlatih tanpa pernah beristirahat tidur di malam hari',
          ],
          correct_option: 0,
          explanation: 'Progressive Overload adalah fondasi peningkatan kekuatan dan massa otot secara aman dan berkelanjutan.',
          points: 15,
        },
        {
          id: 'fb_o2',
          question: 'Saat berlari jarak menengah atau maraton, menjaga frekuensi langkah kaki (Cadence) di kisaran 170-180 SPM berguna untuk:',
          options: [
            'Mengurangi benturan keras pada sendi lutut dan meningkatkan efisiensi dorongan langkah',
            'Membuat napas langsung terengah-engah sejak kilometer pertama',
            'Menambah gesekan telapak kaki agar sol sepatu cepat tipis',
            'Memperlambat ritme peredaran oksigen ke otot paha',
          ],
          correct_option: 0,
          explanation: 'Cadence yang optimal mencegah overstriding dan mengurangi beban kejut pada sendi lutut secara signifikan.',
          points: 15,
        },
        {
          id: 'fb_o3',
          question: 'Peran makronutrisi protein pasca-latihan intensif (Post-Workout Recovery) adalah:',
          options: [
            'Menyediakan asam amino untuk memperbaiki robekan mikro serat otot dan memicu sintesis otot baru',
            'Menyimpan cadangan lemak jahat di pembuluh darah',
            'Menghilangkan kebutuhan cairan tubuh sehingga tidak perlu minum air',
            'Menghentikan detak jantung agar langsung kembali ke kondisi tidur',
          ],
          correct_option: 0,
          explanation: 'Asam amino dari protein memperbaiki mikro lesi otot sehingga otot kembali lebih kuat dan padat.',
          points: 15,
        },
        {
          id: 'fb_o4',
          question: 'Pada olahraga renang gaya bebas, posisi kepala yang ideal untuk meminimalkan hambatan air adalah:',
          options: [
            'Mata menatap ke dasar kolam dengan leher rileks dan hanya menoleh menyamping saat bernapas',
            'Mendongak ke depan sepanjang waktu untuk melihat dinding kolam',
            'Membenamkan seluruh kepala jauh ke bawah dasar kolam',
            'Memutar kepala ke kanan dan ke kiri pada setiap kayuhan tangan',
          ],
          correct_option: 0,
          explanation: 'Posisi kepala netral menjaga streamline tubuh lurus di permukaan air tanpa menarik pinggul ke bawah.',
          points: 15,
        },
      ];
    }

    // 3. Musik & Audio
    if (
      lower.includes('musik') || lower.includes('gitar') || lower.includes('piano') ||
      lower.includes('keyboard') || lower.includes('vokal') || lower.includes('nyanyi') ||
      lower.includes('drum') || lower.includes('biola') || lower.includes('podcast') ||
      lower.includes('audio') || lower.includes('lirik')
    ) {
      return [
        {
          id: 'fb_m1',
          question: `Dalam penguasaan instrumen/vokal ${sName}, alat metronom berfungsi utama untuk:`,
          options: [
            'Melatih kestabilan tempo, akurasi ketukan ritmik, dan konsistensi beat',
            'Mengubah nada vokal menjadi suara robot secara otomatis',
            'Merekam suara rekaman langsung ke platform streaming musik',
            'Menambah volume suara speaker menjadi maksimal',
          ],
          correct_option: 0,
          explanation: 'Metronom memberikan denyut acuan ketukan konstan yang melatih memori tempo musisi secara konsisten.',
          points: 15,
        },
        {
          id: 'fb_m2',
          question: 'Dalam teknik olah vokal, fungsi rongga resonansi (Resonator) pada kepala dan dada adalah:',
          options: [
            'Memperkuat volume dan memperkaya warna nada (timbre) vokal tanpa membebani pita suara',
            'Menyaring udara pernapasan agar tidak berbau makanan',
            'Mengubah lirik bahasa Indonesia menjadi bahasa asing',
            'Membuat nada suara selalu bernada fals di setiap bait',
          ],
          correct_option: 0,
          explanation: 'Rongga resonansi bertindak sebagai pengeras suara alami tubuh yang menghasilkan proyeksi vokal hangat dan bertenaga.',
          points: 15,
        },
        {
          id: 'fb_m3',
          question: 'Pada alat musik gitar, akord Triad Mayor tersusun atas interval nada:',
          options: [
            'Nada Pokok (Root), Terts Mayor (jarak 2 laras), dan Kuint Sempurna (jarak 3.5 laras)',
            'Nada Pokok dan satu nada acak di fret tertinggi',
            'Hanya dua nada minor yang dibunyikan bergantian pelan',
            'Tiga nada kromatik berurutan di senar yang sama',
          ],
          correct_option: 0,
          explanation: 'Kombinasi interval 1, 3, dan 5 menghasilkan harmoni nada mayor yang mantap dan cerah didengar.',
          points: 15,
        },
        {
          id: 'fb_m4',
          question: 'Pada rekaman vokal/podcast, fungsi Pop Filter di depan mikrofon adalah:',
          options: [
            'Meredam letupan hembusan angin dari huruf plosif seperti P dan B',
            'Menghilangkan suara nafas secara otomatis',
            'Mengubah modulasi suara menjadi sangat melengking tinggi',
            'Memperjelas suara dengungan kipas angin ruangan',
          ],
          correct_option: 0,
          explanation: 'Pop filter memecah hembusan angin kuat dari mulut sebelum membentur membran kapsul mikrofon sensitif.',
          points: 15,
        },
      ];
    }

    // 4. Bahasa Asing & Komunikasi (Inggris, Jepang, dsb)
    if (
      lower.includes('bahasa') || lower.includes('inggris') || lower.includes('english') ||
      lower.includes('jepang') || lower.includes('japan') || lower.includes('korea') ||
      lower.includes('mandarin') || lower.includes('toefl') || lower.includes('ielts') ||
      lower.includes('jlpt')
    ) {
      return [
        {
          id: 'fb_l1',
          question: `Metode paling efektif dalam mempertahankan kosakata baru pada pembelajaran ${sName} adalah:`,
          options: [
            'Spaced Repetition System (pengulangan terjadwal) dan menggunakan kata dalam kalimat aktif',
            'Menghafal kamus ratusan kata dalam semalam tanpa pernah mengulanginya',
            'Menerjemahkan kata satu per satu tanpa memahami konteks budaya aslinya',
            'Menghindari percakapan dengan penutur asli karena takut berbuat salah',
          ],
          correct_option: 0,
          explanation: 'Spaced repetition menantang otak memanggil kembali ingatan pada interval waktu optimal agar tersimpan permanen.',
          points: 15,
        },
        {
          id: 'fb_l2',
          question: 'Teknik "Shadowing" dalam melatih kelancaran mendengar dan berbicara dilakukan dengan cara:',
          options: [
            'Mendengarkan rekaman penutur asli dan menirukan ucapannya secara simultan dengan jeda sepersekian detik',
            'Menuliskan kembali seluruh dialog film dari awal hingga akhir tanpa audio',
            'Merekam suara sendiri dalam ruangan gelap gulita',
            'Membaca teks terjemahan bahasa ibu di dalam hati',
          ],
          correct_option: 0,
          explanation: 'Shadowing melatih memori otot bibir dan otak dalam memproduksi ritme serta intonasi bicara alami layaknya penutur asli.',
          points: 15,
        },
        {
          id: 'fb_l3',
          question: 'Istilah "False Friends" dalam pembelajaran bahasa merujuk pada:',
          options: [
            'Kata-kata dalam dua bahasa berbeda yang bentuk ejaannya mirip tetapi artinya bertolak belakang atau berbeda jauh',
            'Rekan belajar yang tidak mau diajak berlatih berbicara',
            'Aplikasi kamus yang tidak memiliki fitur suara audio',
            'Kosakata yang hanya boleh digunakan oleh anak-anak',
          ],
          correct_option: 0,
          explanation: 'False friends sering menjebak pembelajar karena asumsi kemiripan bentuk tulisan padahal maknanya berbeda di bahasa sasaran.',
          points: 15,
        },
        {
          id: 'fb_l4',
          question: 'Hambatan mental terbesar yang sering menghalangi pembelajar pemula untuk lancar berkomunikasi adalah:',
          options: [
            'Rasa takut membuat kesalahan tata bahasa dan malu dihakimi orang lain (Perfectionism trap)',
            'Kurangnya jumlah kamus cetak di rumah',
            'Menghabiskan terlalu banyak waktu untuk mempraktikkan percakapan langsung',
            'Usia yang sudah tidak balita lagi',
          ],
          correct_option: 0,
          explanation: 'Komunikasi sejati berfokus pada tersampaikannya pesan dan saling memahami, bukan kesempurnaan tanpa cela sejak hari pertama.',
          points: 15,
        },
      ];
    }

    // 5. Akuntansi, Finansial & Administrasi
    if (
      lower.includes('akuntansi') || lower.includes('keuangan') || lower.includes('pembukuan') ||
      lower.includes('pajak') || lower.includes('excel') || lower.includes('administrasi') ||
      lower.includes('spt') || lower.includes('neraca')
    ) {
      return [
        {
          id: 'fb_a1',
          question: `Fondasi persamaan dasar akuntansi yang menjadi pilar neraca keuangan pada ${sName} adalah:`,
          options: [
            'Aset = Liabilitas (Kewajiban/Utang) + Ekuitas (Modal Pemilik)',
            'Aset = Pendapatan Kotor - Beban Operasional',
            'Ekuitas = Kas Masuk + Penjualan Tunai',
            'Liabilitas = Aset Lancar x Suku Bunga Bank',
          ],
          correct_option: 0,
          explanation: 'Harta entitas selalu dibiayai oleh dua sumber: klaim pihak ketiga (utang) dan klaim pemilik (ekuitas).',
          points: 15,
        },
        {
          id: 'fb_a2',
          question: 'Fungsi formula modern apa di Excel yang menggantikan VLOOKUP dengan kemampuan mencari data ke segala arah?',
          options: [
            'XLOOKUP',
            'HLOOKUP',
            'SUMIFS',
            'CONCATENATE',
          ],
          correct_option: 0,
          explanation: 'XLOOKUP lebih fleksibel dan tidak mensyaratkan kolom pencarian harus berada di paling kiri tabel seperti VLOOKUP klasik.',
          points: 15,
        },
        {
          id: 'fb_a3',
          question: 'Simbol apa yang digunakan di formula spreadsheet untuk mengunci referensi sel agar bernilai absolut ($)?',
          options: [
            '$ (Tanda Dolar)',
            '# (Tanda Pagar)',
            '& (Ampersand)',
            '% (Persen)',
          ],
          correct_option: 0,
          explanation: 'Tanda dollar (misal: $A$1) mencegah pergeseran alamat sel saat formula disalin ke baris atau kolom sekitarnya.',
          points: 15,
        },
        {
          id: 'fb_a4',
          question: 'Dalam manajemen arus kas usaha, laporan Arus Kas (Cash Flow) mencakup tiga pilar aktivitas utama yaitu:',
          options: [
            'Aktivitas Operasi, Aktivitas Investasi, dan Aktivitas Pendanaan',
            'Aktivitas Penjualan, Pembelian Bahan, dan Liburan Direksi',
            'Pencatatan Piutang, Pengeluaran Bunga, dan Dividen Saham',
            'Kas Bank, Kas Tunai, dan Kas Bon Karyawan',
          ],
          correct_option: 0,
          explanation: 'Ketiga pilar tersebut memberikan gambaran utuh bagaimana kas dihasilkan dan dialokasikan oleh entitas.',
          points: 15,
        },
      ];
    }

    // 6. Teknologi, Pemrograman & Web
    if (
      lower.includes('teknologi') || lower.includes('pemrograman') || lower.includes('coding') ||
      lower.includes('web') || lower.includes('laravel') || lower.includes('python') ||
      lower.includes('javascript') || lower.includes('git')
    ) {
      return [
        {
          id: 'fb_t1',
          question: `Dalam arsitektur pengembangan web dan aplikasi ${sName}, pola MVC membagi tanggung jawab menjadi:`,
          options: [
            'Model (Logika Data), View (Antarmuka Pengguna), Controller (Logika Alur Bisnis)',
            'Main, Variable, Constant',
            'Module, Value, Class',
            'Monitor, Vector, Cache',
          ],
          correct_option: 0,
          explanation: 'Pemisahan MVC membuat basis kode mudah dipelihara, diuji, dan dikembangkan secara modular.',
          points: 15,
        },
        {
          id: 'fb_t2',
          question: 'Dalam sistem kontrol versi Git, perintah untuk membuat percabangan fitur baru adalah:',
          options: [
            'git checkout -b nama-cabang',
            'git branch --all-merge',
            'git push origin new',
            'git commit -m "new branch"',
          ],
          correct_option: 0,
          explanation: 'Perintah `git checkout -b` membuat cabang independen dan langsung beralih ke cabang tersebut agar pengujian aman.',
          points: 15,
        },
        {
          id: 'fb_t3',
          question: 'Pada arsitektur RESTful API backend, metode HTTP yang tepat digunakan untuk memperbarui sebagian data resource adalah:',
          options: [
            'PATCH',
            'GET',
            'DELETE',
            'OPTIONS',
          ],
          correct_option: 0,
          explanation: 'Metode PATCH digunakan untuk modifikasi data parsial, sedangkan PUT menggantikan seluruh representasi resource secara utuh.',
          points: 15,
        },
        {
          id: 'fb_t4',
          question: 'Teknik pemrograman utama untuk mencegah serangan siber SQL Injection pada database adalah:',
          options: [
            'Menggunakan Prepared Statements dan Parameterized Queries (seperti pada PDO/ORM)',
            'Menghubungkan input pengguna langsung ke string query SQL dengan tanda kutip',
            'Mematikan firewall server web',
            'Menyimpan seluruh data sensitif dalam teks biasa',
          ],
          correct_option: 0,
          explanation: 'Prepared statements memisahkan struktur query dari parameter data sehingga input berbahaya tidak dapat dieksekusi sebagai query.',
          points: 15,
        },
      ];
    }

    // 7. Desain Grafis & UI/UX
    if (
      lower.includes('desain') || lower.includes('figma') || lower.includes('ui') ||
      lower.includes('ux') || lower.includes('canva') || lower.includes('photoshop')
    ) {
      return [
        {
          id: 'fb_d1',
          question: 'Apa fungsi utama prinsip Kontras (Contrast) dalam desain antarmuka aplikasi?',
          options: [
            'Membedakan elemen penting dari latar belakang agar fokus pengguna terarah',
            'Membuat tampilan terlihat ramai dan penuh warna kontras',
            'Menyamarkan tombol penting agar pengguna menebak',
            'Mengurangi kecepatan performa rendering aplikasi',
          ],
          correct_option: 0,
          explanation: 'Kontras yang tepat menonjolkan aksi utama (CTA) dan memandu mata pengguna ke bagian terpenting.',
          points: 15,
        },
        {
          id: 'fb_d2',
          question: 'Dalam perancangan antarmuka Figma, apa fungsi utama dari konsep "Auto Layout"?',
          options: [
            'Membuat tata letak komponen adaptif dan responsif otomatis terhadap isi konten',
            'Mengubah warna gambar secara acak sesuai palet warna sistem',
            'Mengompres ukuran file vektor agar lebih ringan diunduh',
            'Menghubungkan frame halaman secara langsung ke server hosting',
          ],
          correct_option: 0,
          explanation: 'Auto Layout memungkinkan bingkai menyesuaikan ukuran dan jarak antar elemen secara otomatis saat konten berubah.',
          points: 15,
        },
        {
          id: 'fb_d3',
          question: 'Format warna apa yang wajib dipilih saat mengekspor karya visual digital untuk layar gadget?',
          options: [
            'RGB (Red, Green, Blue)',
            'CMYK (Cyan, Magenta, Yellow, Black)',
            'Pantone Spot Color',
            'Grayscale 1-Bit',
          ],
          correct_option: 0,
          explanation: 'Layar perangkat digital memancarkan cahaya berbasis RGB, sedangkan CMYK ditujukan untuk media cetak tinta fisik.',
          points: 15,
        },
        {
          id: 'fb_d4',
          question: 'Apa manfaat utama menerapkan "Design System" dan komponen Master?',
          options: [
            'Menjaga konsistensi antarmuka produk dan mempercepat alur kerja kolaborasi tim',
            'Menghilangkan kebutuhan programmer dalam membuat kode aplikasi',
            'Membatasi desainer agar tidak bisa mencoba ide warna baru',
            'Membuat ukuran file desain menjadi 0 kilobyte',
          ],
          correct_option: 0,
          explanation: 'Design System menjamin setiap tombol, tipografi, dan warna seragam di seluruh layar produk.',
          points: 15,
        },
      ];
    }

    // 8. Universal Fallback
    return [
      {
        id: 'fb_u1',
        question: `Dalam mendalami keahlian ${sName}, fondasi utama yang paling menentukan keberhasilan jangka panjang adalah:`,
        options: [
          'Pemahaman konsep inti secara fundamental dan latihan terstruktur berkelanjutan',
          'Menghafal trik instan tanpa memahami latar belakang teorinya',
          'Membeli perlengkapan termahal sebelum mulai belajar',
          'Menghindari evaluasi hasil karya dari mentor berpengalaman',
        ],
        correct_option: 0,
        explanation: 'Penguasaan dasar konseptual yang kuat memungkinkan Anda beradaptasi dengan variasi kasus baru secara mandiri.',
        points: 15,
      },
      {
        id: 'fb_u2',
        question: 'Strategi "Deliberate Practice" (Latihan Terarah) menekankan pada:',
        options: [
          'Berlatih pada batas kemampuan dengan fokus spesifik memperbaiki kelemahan di bawah bimbingan umpan balik objektif',
          'Mengulang-ulang tugas yang sudah sangat mudah tanpa tantangan baru',
          'Berlatih hanya saat suasana hati sedang ingin saja',
          'Melakukan aktivitas secara multitasking tanpa konsentrasi mendalam',
        ],
        correct_option: 0,
        explanation: 'Latihan terarah menuntut konsentrasi penuh pada aspek spesifik yang perlu ditingkatkan untuk melompati titik stagnasi kemampuan.',
        points: 15,
      },
      {
        id: 'fb_u3',
        question: `Ketika menghadapi studi kasus kompleks pada ${sName}, langkah awal pemecahan masalah yang paling bijak adalah:`,
        options: [
          'Mendekomposisi masalah besar menjadi bagian-bagian kecil yang lebih mudah dikelola (Divide and Conquer)',
          'Langsung menerapkan kesimpulan pertama yang terlintas tanpa analisis',
          'Menyalahkan kondisi eksternal dan menunda pekerjaan',
          'Mengerjakan semua aspek sekaligus secara serampangan',
        ],
        correct_option: 0,
        explanation: 'Memecah masalah menjadi modul-modul kecil mempermudah identifikasi akar penyebab dan perumusan solusi sistematis.',
        points: 15,
      },
      {
        id: 'fb_u4',
        question: 'Dalam ekosistem SkillSwap, cara paling efektif untuk menguji apakah Anda benar-benar telah menguasai keahlian ini adalah:',
        options: [
          'Mampu mengajarkannya kembali kepada orang lain dengan bahasa sederhana dan mudah dipahami (Feynman Technique)',
          'Menyimpan seluruh pengetahuan untuk diri sendiri agar tidak tersaingi',
          'Menggunakan istilah-istilah rumit agar terdengar sangat ahli di depan pemula',
          'Menghindari sesi pertukaran ilmu bersama komunitas',
        ],
        correct_option: 0,
        explanation: 'Teknik Feynman membuktikan bahwa jika Anda mampu menjelaskan suatu konsep secara sederhana kepada orang lain, berarti Anda telah memahaminya secara mendalam.',
        points: 15,
      },
    ];
  };

  // Sync user state on update
  useEffect(() => {
    const unsub = subscribeUserChange((newUser) => {
      setUser({ ...newUser });
    });
    return unsub;
  }, []);

  // Fetch real Dashboard Data from backend (synced with website logic)
  const fetchDashboardData = async () => {
    try {
      const data = await apiService.getDashboard();
      if (data) {
        if (data.user) {
          setCurrentUser(data.user);
          setUser({ ...data.user });
          const rawTeach =
            data.user.teachSkills || data.user.teach_skills || [];
          setUserTeachSkills(
            Array.isArray(rawTeach)
              ? rawTeach.map((ts) => ({
                  id: ts.id,
                  name: typeof ts === 'string' ? ts : ts.name,
                  level: ts.pivot?.level || ts.level || 'Beginner',
                  category: ts.category?.name || ts.category || 'DESAIN',
                }))
              : []
          );
          const rawLearn =
            data.user.learnSkills || data.user.learn_skills || [];
          setUserLearnSkills(
            Array.isArray(rawLearn)
              ? rawLearn.map((ls) => ({
                  id: ls.id,
                  name: typeof ls === 'string' ? ls : ls.name,
                  category: ls.category?.name || ls.category || 'UMUM',
                  level: (
                    ls.pivot?.level ||
                    ls.level ||
                    'BEGINNER'
                  ).toUpperCase(),
                  soalCount: 8,
                  xpBonus: 120,
                }))
              : []
          );
        }
        if (data.active_swaps && Array.isArray(data.active_swaps)) {
          setActiveSwaps(data.active_swaps);
        }
        const rawIncoming = Array.isArray(data.incoming_pending_swaps)
          ? data.incoming_pending_swaps
          : (Array.isArray(data.pending_swaps)
            ? data.pending_swaps.filter((s) => Number(s.partner_id) === Number(user?.id) && s.status === 'pending')
            : null);
        if (rawIncoming) {
          setPendingRequests(rawIncoming);
        }
      }
    } catch (e) {
      // Quiet fallback
    }
  };

  // Fetch notifications & incoming swap confirmations periodically
  const fetchNotifications = async () => {
    try {
      const res = await apiService.getNotifications();
      if (res) {
        if (Array.isArray(res.data)) {
          setNotificationsList(res.data);
        }
        if (Array.isArray(res.pending_swaps)) {
          setPendingRequests(res.pending_swaps);
        }
        setUnreadNotifCount(Number(res.unread_count || 0));
      }
    } catch (e) {
      // Quiet fallback
    }
  };

  const handleRespondSwapInNotif = async (swapId, action) => {
    if (!swapId || respondingSwapId === swapId) return;
    setRespondingSwapId(swapId);
    try {
      const res = action === 'accept'
        ? await apiService.acceptSwap(swapId)
        : await apiService.rejectSwap(swapId);
      if (res && (res.ok || res.status === 'success')) {
        setPendingRequests((prev) => prev.filter((item) => item.id !== swapId));
        fetchNotifications();
        fetchDashboardData();
        if (action === 'accept') {
          setIsNotifModalOpen(false);
          Alert.alert(
            'Swap Disetujui! 🎉',
            res?.message || 'Ruang obrolan dan sesi pertukaran skill telah aktif.'
          );
          if (onNavigate) onNavigate('swaps');
        } else {
          Alert.alert('Info', res?.message || 'Permintaan swap telah ditolak.');
        }
      } else {
        setPendingRequests((prev) => prev.filter((item) => item.id !== swapId));
        fetchNotifications();
        Alert.alert('Perhatian', res?.message || 'Permintaan swap sudah diproses sebelumnya.');
      }
    } catch (e) {
      Alert.alert('Error', 'Terjadi kesalahan jaringan.');
    } finally {
      setRespondingSwapId(null);
    }
  };

  useEffect(() => {
    fetchDashboardData();
    fetchNotifications();
    apiService.getSkills().then((res) => {
      if (Array.isArray(res) && res.length > 0) {
        setAllSkillsCatalog(res);
      }
    }).catch(() => {});
    const dashTimer = setInterval(fetchDashboardData, 4500);
    const notifTimer = setInterval(fetchNotifications, 4500);
    return () => {
      clearInterval(dashTimer);
      clearInterval(notifTimer);
    };
  }, [user?.id]);

  const handleMarkAllNotifsRead = async () => {
    try {
      await apiService.markAllNotificationsRead();
      setUnreadNotifCount(0);
      setNotificationsList((prev) => prev.map((n) => ({ ...n, is_read: 1 })));
    } catch (e) {}
  };

  // Calculations for XP & Level
  const userXp = Number(user?.xp ?? 0);
  const xpInCurrentLevel = userXp % 300;
  const currentLevel = Number(user?.level) || 1;
  const percentInLevel = Math.min(
    100,
    Math.round((xpInCurrentLevel / 300) * 100)
  );
  const xpRemaining = 300 - xpInCurrentLevel;
  const tierName = getTierName(userXp);

  // Active swap details
  const activeSwap = activeSwaps && activeSwaps.length > 0 ? activeSwaps[0] : null;
  const partnerUser =
    activeSwap?.requester_id === user.id ? activeSwap?.partner : (activeSwap?.partner || activeSwap?.requester);
  const partnerName = partnerUser?.name || 'Wati';

  // Open Duolingo practice session
  const startPractice = async (skillItem) => {
    setPracticeSkill(skillItem);
    setIsPracticeModalOpen(true);
    setCurrentQIndex(0);
    setSelectedOption(null);
    setIsAnswerChecked(false);
    setCorrectCount(0);
    setEarnedPracticeXp(0);
    setIsQuizCompleted(false);
    setIsLoadingQuestions(true);

    try {
      const categoryName = skillItem.category?.name || skillItem.category || '';
      const res = await apiService.getPracticeQuestions(skillItem.id, skillItem.name, categoryName);

      if (res && res.questions && Array.isArray(res.questions) && res.questions.length >= 4) {
        setPracticeQuestions(res.questions);
      } else if (res && res.data && Array.isArray(res.data) && res.data.length >= 4) {
        const formatted = res.data.map((q, idx) => ({
          id: q.id || `q_${idx}`,
          question: q.question_text || q.question,
          options: q.options || [
            q.option_a || 'Opsi A',
            q.option_b || 'Opsi B',
            q.option_c || 'Opsi C',
            q.option_d || 'Opsi D',
          ],
          correct_option: q.correct_option !== undefined ? q.correct_option : 0,
          explanation: q.explanation || 'Pemahaman yang tepat pada studi kasus ini penting untuk efektivitas hasil.',
          points: q.points || 15,
          difficulty: q.difficulty || (idx < 4 ? 'easy' : (idx < 8 ? 'medium' : 'hard')),
          level_label: q.level_label || (idx < 4 ? 'Level 1: Pengenalan Dasar' : (idx < 8 ? 'Level 2: Pemahaman & Praktik' : 'Level 3: Penerapan Tingkat Lanjut')),
        }));
        setPracticeQuestions(formatted);
      } else {
        setPracticeQuestions(getFallbackQuestionsForSkill(skillItem));
      }
    } catch (err) {
      setPracticeQuestions(getFallbackQuestionsForSkill(skillItem));
    } finally {
      setIsLoadingQuestions(false);
    }
  };

  const handleSelectOption = (index) => {
    if (isAnswerChecked) return;
    setSelectedOption(index);
  };

  const handleCheckAnswer = () => {
    if (selectedOption === null) return;
    setIsAnswerChecked(true);

    const currentQ = practiceQuestions[currentQIndex];
    const isCorrect = selectedOption === currentQ.correct_option;

    if (isCorrect) {
      setCorrectCount((prev) => prev + 1);
      setEarnedPracticeXp((prev) => prev + (currentQ.points || 15));
      try {
        Vibration.vibrate(50);
      } catch (e) {}
    } else {
      try {
        Vibration.vibrate([0, 80, 50, 80]);
      } catch (e) {}
    }
  };

  const handleNextQuestion = () => {
    if (currentQIndex < practiceQuestions.length - 1) {
      setCurrentQIndex((prev) => prev + 1);
      setSelectedOption(null);
      setIsAnswerChecked(false);
    } else {
      setIsQuizCompleted(true);
    }
  };

  const handleFinishAndClaimXp = async () => {
    setIsClaimingXp(true);
    const finalXp = Math.max(earnedPracticeXp, correctCount * 15);

    try {
      const claimRes = await apiService.claimPracticeXp({
        user_id: user?.id || currentUser?.id,
        email: user?.email || currentUser?.email,
        skill_id: practiceSkill.id,
        skill_name: practiceSkill.name,
        correct_count: correctCount,
        total_questions: practiceQuestions.length,
        earned_xp: finalXp,
      });

      const newXp = (claimRes && claimRes.new_xp !== undefined)
        ? Number(claimRes.new_xp)
        : (Number(user?.xp || 0) + finalXp);
      const newLvl = (claimRes && claimRes.new_level !== undefined)
        ? Number(claimRes.new_level)
        : Math.floor(newXp / 300) + 1;
      const xpTier = (claimRes && claimRes.xp_in_level !== undefined)
        ? Number(claimRes.xp_in_level)
        : (newXp % 300);

      const updatedUser = {
        ...user,
        xp: newXp,
        level: newLvl,
        xp_tier: xpTier,
      };

      setCurrentUser(updatedUser);
      setUser(updatedUser);

      setIsClaimingXp(false);
      setIsPracticeModalOpen(false);

      Alert.alert(
        'Selamat! XP Bertambah 🎉',
        `Kamu berhasil menyelesaikan latihan "${practiceSkill.name}" dengan skor ${correctCount}/${practiceQuestions.length} Benar!\n\n+${finalXp} XP telah ditambahkan ke akunmu. Total XP: ${newXp} (Level ${newLvl}).`,
        [{ text: 'Luar Biasa!', style: 'default' }]
      );
    } catch (err) {
      const newXp = Number(user?.xp || 0) + finalXp;
      const newLvl = Math.floor(newXp / 300) + 1;
      const fallbackUser = { ...user, xp: newXp, level: newLvl, xp_tier: newXp % 300 };
      setCurrentUser(fallbackUser);
      setUser(fallbackUser);
      setIsClaimingXp(false);
      setIsPracticeModalOpen(false);
    }
  };

  // Category & Skill Memoized Lists
  const catalogCategories = React.useMemo(() => {
    const cats = new Set();
    allSkillsCatalog.forEach((s) => {
      if (s.category?.name) cats.add(s.category.name);
    });
    return ['Semua', ...Array.from(cats)];
  }, [allSkillsCatalog]);

  const modalFilteredSkills = React.useMemo(() => {
    const q = modalSkillSearch.toLowerCase().trim();
    return allSkillsCatalog.filter((sk) => {
      const catName = sk.category?.name || 'Umum';
      const matchCat = modalCategoryFilter === 'Semua' || catName === modalCategoryFilter;
      if (!matchCat) return false;
      if (!q) return true;
      return sk.name?.toLowerCase().includes(q) || catName.toLowerCase().includes(q);
    });
  }, [allSkillsCatalog, modalCategoryFilter, modalSkillSearch]);

  const practiceCategories = React.useMemo(() => {
    const cats = new Set();
    userLearnSkills.forEach((u) => {
      if (u.category) cats.add(u.category);
    });
    return ['Semua', ...Array.from(cats)];
  }, [userLearnSkills]);

  const practiceFilteredList = React.useMemo(() => {
    const q = practiceSearchQuery.toLowerCase().trim();
    return userLearnSkills.filter((item) => {
      const cat = item.category || 'Umum';
      const matchCat = selectedPracticeCategory === 'Semua' || cat === selectedPracticeCategory;
      if (!matchCat) return false;
      if (!q) return true;
      return item.name?.toLowerCase().includes(q) || cat.toLowerCase().includes(q);
    });
  }, [userLearnSkills, selectedPracticeCategory, practiceSearchQuery]);

  // Add Skill Handler
  const handleSaveSkill = async () => {
    if (!selectedModalSkillId) {
      Alert.alert('Pilih Keahlian', 'Silakan pilih salah satu keahlian dari daftar terlebih dahulu.');
      return;
    }

    const chosenSkill = allSkillsCatalog.find((s) => s.id === selectedModalSkillId);
    const skillName = chosenSkill ? chosenSkill.name : 'Keahlian';
    const catName = chosenSkill?.category?.name || 'Umum';

    try {
      await apiService.addUserSkill(selectedModalSkillId, addSkillType, 'beginner');
    } catch (e) {
      console.log('Notice adding skill:', e);
    }

    if (addSkillType === 'teach') {
      setUserTeachSkills((prev) => {
        const filtered = prev.filter((s) => s.name !== skillName);
        return [...filtered, { id: selectedModalSkillId, name: skillName, category: catName }];
      });
      Alert.alert('Sukses', `Keahlian "${skillName}" berhasil ditambahkan ke profil mengajar Anda!`);
    } else {
      setUserLearnSkills((prev) => {
        const filtered = prev.filter((s) => s.name !== skillName);
        return [
          ...filtered,
          {
            id: selectedModalSkillId,
            name: skillName,
            category: catName,
            soalCount: 10,
            xpBonus: 150,
          },
        ];
      });
      Alert.alert('Sukses', `Skill "${skillName}" siap dilatih di arena kuis!`);
    }

    setSelectedModalSkillId(null);
    setModalSkillSearch('');
    setIsAddSkillModalOpen(false);
    fetchDashboardData();
  };

  // Logout Handler (Accessible via Drawer menu)
  const handleLogout = () => {
    Alert.alert(
      'Konfirmasi Keluar',
      'Apakah Anda yakin ingin keluar dari akun SkillSwap?',
      [
        { text: 'Batal', style: 'cancel' },
        {
          text: 'Keluar',
          style: 'destructive',
          onPress: async () => {
            try {
              await apiService.logout();
            } catch (e) {}
            onNavigate && onNavigate('landing');
          },
        },
      ]
    );
  };

  return (
    <View style={styles.container}>
      <ScrollView
        style={styles.scrollView}
        contentContainerStyle={[
          styles.scrollContent,
          isCompactWidth && { paddingHorizontal: 12 },
          { paddingBottom: Math.max(insets.bottom + 84, 96) },
        ]}
        showsVerticalScrollIndicator={false}
      >
        {/* TOP NAVBAR / GREETING BAR (Ikon Logout dihapus dari header) */}
        <View style={styles.topNavbar}>
          {/* Left: Hamburger Menu + Avatar + Greeting + Level Pill */}
          <View style={styles.navLeft}>
            <TouchableOpacity
              style={styles.btnHamburger}
              activeOpacity={0.7}
              onPress={() => setIsDrawerOpen(true)}
            >
              <Ionicons name="menu-outline" size={24} color="#ffffff" />
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.avatarCircle}
              activeOpacity={0.8}
              onPress={() => onNavigate && onNavigate('profile')}
            >
              <Text style={styles.avatarText}>{getInitials(user?.name)}</Text>
            </TouchableOpacity>

            <View style={styles.greetingWrap}>
              <View style={styles.greetingTitleRow}>
                <Text style={styles.greetingText}>
                  {getTimeGreeting()}, {user?.name?.split(' ')[0] || 'Pengguna'} 👋
                </Text>
                <View style={styles.levelBadgePill}>
                  <Text style={styles.levelBadgePillText}>⚡ LVL {currentLevel}</Text>
                </View>
              </View>
            </View>
          </View>

          {/* Right: Hanya Notification Bell + Settings Cog */}
          <View style={styles.navRight}>
            <TouchableOpacity
              style={styles.navIconBtn}
              activeOpacity={0.7}
              onPress={() => {
                fetchNotifications();
                setIsNotifModalOpen(true);
              }}
            >
              <Ionicons name="notifications-outline" size={19} color="#ffffff" />
              {unreadNotifCount > 0 && <View style={styles.navNotifDot} />}
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.navIconBtn}
              activeOpacity={0.7}
              onPress={() => onNavigate && onNavigate('profile')}
            >
              <Ionicons name="settings-outline" size={19} color="#ffffff" />
            </TouchableOpacity>
          </View>
        </View>

        {/* WELCOME ALERT BANNER (Dismissible) */}
        {showWelcomeBanner && (
          <View style={styles.welcomeBanner}>
            <View style={styles.welcomeBannerContent}>
              <View style={styles.welcomeBannerIconBox}>
                <Ionicons name="checkmark" size={14} color="#0c0822" />
              </View>
              <Text style={styles.welcomeBannerText}>
                Halo <Text style={{ fontWeight: '700' }}>{user?.name || 'Sobat'}</Text>, selamat datang di SkillSwap!
              </Text>
            </View>
            <TouchableOpacity
              style={styles.welcomeBannerCloseBtn}
              activeOpacity={0.7}
              onPress={() => setShowWelcomeBanner(false)}
            >
              <Ionicons name="close" size={16} color="#2fd8a0" />
            </TouchableOpacity>
          </View>
        )}

        {/* PENDING SWAP REQUEST ALERT (If any) */}
        {pendingRequests.length > 0 && (
          <View style={styles.pendingAlertCard}>
            <View style={styles.pendingAlertLeft}>
              <View style={styles.pendingAlertIcon}>
                <Ionicons name="git-pull-request-outline" size={20} color="#2fd8a0" />
              </View>
              <View style={{ flex: 1, marginLeft: 10 }}>
                <Text style={styles.pendingAlertTitle}>
                  Permintaan Barter Keahlian Baru Masuk!
                </Text>
                <Text style={styles.pendingAlertDesc}>
                  Rekan belajar ingin bertukar keahlian denganmu.
                </Text>
              </View>
            </View>
            <TouchableOpacity
              style={styles.btnPendingAction}
              activeOpacity={0.8}
              onPress={() => onNavigate && onNavigate('swaps')}
            >
              <Text style={styles.btnPendingActionText}>Lihat &amp; Setujui</Text>
            </TouchableOpacity>
          </View>
        )}

        {/* 2-COLUMN SIDE-BY-SIDE STATS: RATING REPUTASI & EXCHANGES */}
        <View style={styles.statsGridTwoCols}>
          {/* Card 1: Rating Reputasi */}
          <View style={styles.statCardHalf}>
            <View style={styles.statCardTopRow}>
              <Text style={styles.statLabel}>RATING REPUTASI</Text>
              <View style={[styles.statIconBoxSmall, styles.statIconYellow]}>
                <Ionicons name="star" size={16} color="#f5b942" />
              </View>
            </View>

            <View style={styles.statValueRow}>
              <Text style={styles.statValue}>{formatRating(user?.rating)}</Text>
              <Text style={styles.starIconText}>★</Text>
            </View>
            <Text style={styles.statDesc}>Berdasarkan ulasan swap aktif</Text>
          </View>

          {/* Card 2: Exchanges Selesai */}
          <View style={styles.statCardHalf}>
            <View style={styles.statCardTopRow}>
              <Text style={styles.statLabel}>EXCHANGES</Text>
              <View style={[styles.statIconBoxSmall, styles.statIconMint]}>
                <Ionicons name="sync" size={16} color="#2fd8a0" />
              </View>
            </View>

            <View style={styles.statValueRow}>
              <Text style={styles.statValue}>
                {activeSwaps.filter((s) => s.status === 'completed').length}
              </Text>
              <Text style={styles.statUnitText}> selesai</Text>
            </View>
            <Text style={styles.statDesc}>Pertukaran ilmu sukses</Text>
          </View>
        </View>

        {/* SECTION: LEVEL PROGRESS */}
        <View style={styles.sectionBlock}>
          <View style={styles.cardPanel}>
            <View style={styles.levelBannerHeader}>
              <View style={styles.levelBadgeLarge}>
                <Ionicons name="trophy" size={22} color="#ffffff" />
              </View>
              <View style={{ flex: 1, marginLeft: 12 }}>
                <Text style={styles.levelCardTitle}>
                  LEVEL {currentLevel} – {tierName}
                </Text>
                <Text style={styles.levelCardSubtitle}>
                  Tingkatkan level dengan menyelesaikan sesi swap &amp; battle
                </Text>
              </View>
              <Text style={styles.levelFractionText}>
                {xpInCurrentLevel} / 300 XP
              </Text>
            </View>

            {/* Progress Bar Track */}
            <View style={styles.progressTrack}>
              <View
                style={[
                  styles.progressFill,
                  { width: `${Math.max(6, percentInLevel)}%` },
                ]}
              />
            </View>

            {/* Progress Bottom Stats */}
            <View style={styles.progressFooter}>
              <Text style={styles.progressFooterText}>
                {percentInLevel}% menuju Level {currentLevel + 1}
              </Text>
              <Text style={styles.progressFooterText}>
                {xpRemaining} XP tersisa
              </Text>
            </View>
          </View>
        </View>

        {/* SECTION: KEAHLIAN KAMU DAN SKILL YANG INGIN DIPELAJARI (ATAS - BAWAH) */}
        <View style={styles.sectionBlock}>
          {/* Card Atas: Keahlian Kamu (Mengajar) */}
          <View style={styles.cardPanel}>
            <View style={styles.cardHeaderWithAction}>
              <View style={{ flex: 1, paddingRight: 8 }}>
                <View style={styles.cardTitleWithIcon}>
                  <Ionicons
                    name="sparkles"
                    size={16}
                    color="#f5b942"
                    style={{ marginRight: 6 }}
                  />
                  <Text style={styles.cardHeaderTitle}>Keahlian Kamu</Text>
                </View>
                <Text style={styles.cardHeaderSubtitle}>
                  Keahlian yang siap kamu ajarkan kepada komunitas
                </Text>
              </View>

              <TouchableOpacity
                style={styles.btnAddPurple}
                activeOpacity={0.8}
                onPress={() => {
                  setAddSkillType('teach');
                  setModalCategoryFilter('Semua');
                  setModalSkillSearch('');
                  setSelectedModalSkillId(null);
                  setIsAddSkillModalOpen(true);
                }}
              >
                <Text style={styles.btnAddPurpleText}>+ Tambah</Text>
              </TouchableOpacity>
            </View>

            {/* Skill Chips Container */}
            <View style={styles.skillChipsContainer}>
              {userTeachSkills.length > 0 ? (
                userTeachSkills.map((sk, idx) => (
                  <View key={idx} style={styles.skillChip}>
                    <Ionicons
                      name="checkmark"
                      size={14}
                      color="#2fd8a0"
                      style={{ marginRight: 4 }}
                    />
                    <Text style={styles.skillChipText}>
                      {sk.name}
                    </Text>
                    {sk.category ? (
                      <View style={{ backgroundColor: 'rgba(124, 92, 255, 0.2)', borderRadius: 999, paddingHorizontal: 7, paddingVertical: 2, marginLeft: 6 }}>
                        <Text style={{ color: '#c4b5fd', fontSize: 10, fontWeight: '700' }}>{sk.category}</Text>
                      </View>
                    ) : null}
                  </View>
                ))
              ) : (
                <View style={styles.emptySkillsBox}>
                  <Ionicons
                    name="add-circle-outline"
                    size={28}
                    color="#64748b"
                  />
                  <Text style={styles.emptySkillsText}>
                    Belum ada keahlian mengajar yang ditambahkan.
                  </Text>
                </View>
              )}
            </View>
          </View>

          {/* Card Bawah: Skill yang Ingin Dipelajari (Target Belajar & Latihan Duolingo) */}
          <View style={[styles.cardPanel, styles.cardPanelHighlighted, { marginTop: 14 }]}>
            <View style={styles.cardHeaderWithAction}>
              <View style={{ flex: 1, paddingRight: 8 }}>
                <View style={styles.cardTitleWithIcon}>
                  <Ionicons
                    name="school"
                    size={18}
                    color="#2fd8a0"
                    style={{ marginRight: 6 }}
                  />
                  <Text style={styles.cardHeaderTitle}>
                    Skill yang Ingin Dipelajari
                  </Text>
                </View>
                <Text style={styles.cardHeaderSubtitle}>
                  Asah pemahamanmu dengan kuis interaktif ala Duolingo
                </Text>
              </View>

              <TouchableOpacity
                style={styles.btnAddMint}
                activeOpacity={0.8}
                onPress={() => {
                  setAddSkillType('learn');
                  setModalCategoryFilter('Semua');
                  setModalSkillSearch('');
                  setSelectedModalSkillId(null);
                  setIsModalCatOpen(false);
                  setIsAddSkillModalOpen(true);
                }}
              >
                <Text style={styles.btnAddMintText}>+ Tambah</Text>
              </TouchableOpacity>
            </View>

            {/* Search + 3-Line Filter Dropdown (Only when user has learn skills) */}
            {userLearnSkills.length > 0 && (
              <View style={{ marginBottom: 10 }}>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                  <View style={{ flex: 1, flexDirection: 'row', alignItems: 'center', backgroundColor: '#0f0b24', borderWidth: 1, borderColor: 'rgba(255,255,255,0.09)', borderRadius: 10, paddingHorizontal: 10 }}>
                    <Ionicons name="search" size={15} color="#8f8bb0" style={{ marginRight: 6 }} />
                    <TextInput
                      style={{ flex: 1, color: '#fff', fontSize: 12.5, paddingVertical: 8 }}
                      placeholder="Cari skill target belajar..."
                      placeholderTextColor="#64748b"
                      value={practiceSearchQuery}
                      onChangeText={setPracticeSearchQuery}
                    />
                    {practiceSearchQuery.length > 0 && (
                      <TouchableOpacity onPress={() => setPracticeSearchQuery('')}>
                        <Ionicons name="close-circle" size={16} color="#8f8bb0" />
                      </TouchableOpacity>
                    )}
                  </View>

                  <TouchableOpacity
                    activeOpacity={0.8}
                    onPress={() => setIsPracticeCatOpen((v) => !v)}
                    style={{
                      flexDirection: 'row',
                      alignItems: 'center',
                      backgroundColor: isPracticeCatOpen ? 'rgba(124, 92, 255, 0.24)' : 'rgba(124, 92, 255, 0.14)',
                      borderWidth: 1,
                      borderColor: isPracticeCatOpen ? '#7c5cff' : 'rgba(124, 92, 255, 0.34)',
                      borderRadius: 10,
                      paddingHorizontal: 11,
                      paddingVertical: 9,
                      maxWidth: 150,
                    }}
                  >
                    <Ionicons name="filter" size={14} color="#a78bfa" style={{ marginRight: 5 }} />
                    <Text style={{ color: '#e2dcf7', fontSize: 11.5, fontWeight: '700', marginRight: 4 }} numberOfLines={1}>
                      {selectedPracticeCategory === 'Semua' ? 'Kategori' : selectedPracticeCategory}
                    </Text>
                    <Ionicons name={isPracticeCatOpen ? 'chevron-up' : 'chevron-down'} size={13} color="#94a3b8" />
                  </TouchableOpacity>
                </View>

                {isPracticeCatOpen && (
                  <View style={{ marginTop: 6, backgroundColor: '#15103a', borderWidth: 1, borderColor: 'rgba(124, 92, 255, 0.38)', borderRadius: 12, padding: 4, maxHeight: 180 }}>
                    <ScrollView nestedScrollEnabled={true} showsVerticalScrollIndicator={true}>
                      {practiceCategories.map((cat) => {
                        const active = selectedPracticeCategory === cat;
                        return (
                          <TouchableOpacity
                            key={cat}
                            onPress={() => {
                              setSelectedPracticeCategory(cat);
                              setIsPracticeCatOpen(false);
                            }}
                            style={{
                              flexDirection: 'row',
                              alignItems: 'center',
                              justifyContent: 'space-between',
                              paddingVertical: 8,
                              paddingHorizontal: 10,
                              borderRadius: 8,
                              backgroundColor: active ? 'rgba(47, 216, 160, 0.15)' : 'transparent',
                            }}
                          >
                            <Text style={{ color: active ? '#2fd8a0' : '#cbd5e1', fontSize: 12.5, fontWeight: active ? '700' : '600' }}>
                              {cat === 'Semua' ? 'Semua Kategori' : cat}
                            </Text>
                            {active && <Ionicons name="checkmark-circle" size={15} color="#2fd8a0" />}
                          </TouchableOpacity>
                        );
                      })}
                    </ScrollView>
                  </View>
                )}
              </View>
            )}

            {/* Practice Skill Cards List */}
            <View style={styles.practiceSkillsList}>
              {userLearnSkills.length === 0 ? (
                <View style={styles.emptySkillsBox}>
                  <Ionicons
                    name="school-outline"
                    size={28}
                    color="#64748b"
                  />
                  <Text style={styles.emptySkillsText}>
                    Belum ada target belajar di profilmu. Ketuk "+ Tambah" untuk memilih skill.
                  </Text>
                </View>
              ) : practiceFilteredList.length > 0 ? (
                practiceFilteredList.map((item, idx) => (
                  <View key={`${item.id || item.name}-${idx}`} style={styles.practiceSkillCard}>
                    <View style={styles.practiceCardInfo}>
                      <View style={styles.practiceBadgeRow}>
                        <View style={styles.catLevelBadge}>
                          <Text style={styles.catLevelBadgeText} numberOfLines={1}>
                            {item.category}
                          </Text>
                        </View>
                        <View style={styles.streakXpBadge}>
                          <Ionicons
                            name="flame"
                            size={13}
                            color="#f5b942"
                            style={{ marginRight: 3 }}
                          />
                          <Text style={styles.streakXpBadgeText}>
                            {item.soalCount || 10} Soal • +{item.xpBonus || 150} XP
                          </Text>
                        </View>
                      </View>
                      <Text style={styles.practiceSkillTitle}>{item.name}</Text>
                    </View>

                    <TouchableOpacity
                      style={styles.btnPracticePill}
                      activeOpacity={0.85}
                      onPress={() => startPractice(item)}
                    >
                      <Ionicons
                        name="flash"
                        size={14}
                        color="#0c0822"
                        style={{ marginRight: 4 }}
                      />
                      <Text style={styles.btnPracticePillText}>Latih Skill</Text>
                    </TouchableOpacity>
                  </View>
                ))
              ) : (
                <View style={styles.emptySkillsBox}>
                  <Ionicons
                    name="search-outline"
                    size={28}
                    color="#64748b"
                  />
                  <Text style={styles.emptySkillsText}>
                    Tidak ada target belajar yang cocok pada kategori atau pencarian ini.
                  </Text>
                </View>
              )}
            </View>
          </View>
        </View>

        {/* SECTION: SESI SWAP (Dipindahkan setelah Skill yang Ingin Dipelajari) */}
        <View style={styles.sectionBlock}>
          <View style={styles.cardPanel}>
            <View style={styles.swapCardHeader}>
              <View style={styles.swapCardHeaderLeft}>
                <Ionicons
                  name="calendar-outline"
                  size={15}
                  color="#8f8bb0"
                  style={{ marginRight: 5 }}
                />
                <Text style={styles.swapCardHeaderTitle}>SESI SWAP</Text>
              </View>
              <View
                style={[
                  styles.statusBadgePill,
                  activeSwap
                    ? styles.statusBadgeActive
                    : styles.statusBadgeEmpty,
                ]}
              >
                <Text
                  style={[
                    styles.statusBadgeText,
                    activeSwap
                      ? styles.statusBadgeTextActive
                      : styles.statusBadgeTextEmpty,
                  ]}
                >
                  {activeSwap ? 'Aktif' : 'Status: Kosong'}
                </Text>
              </View>
            </View>

            <View style={styles.swapBody}>
              {activeSwap ? (
                <>
                  <Text style={styles.swapTitle}>Pertukaran Berjalan</Text>
                  <Text style={styles.swapSubtitle}>
                    Dengan <Text style={styles.boldWhite}>{partnerName}</Text>
                  </Text>
                </>
              ) : (
                <>
                  <Text style={styles.swapTitle}>Belum Ada Sesi Aktif</Text>
                  <Text style={styles.swapSubtitle}>
                    Kamu belum memiliki pertukaran skill yang sedang berjalan saat ini. Mulai barter keahlian dengan komunitas!
                  </Text>
                </>
              )}
            </View>

            <View style={styles.swapFooter}>
              <Text style={styles.swapFooterHint}>
                Katalog pengguna &amp; keahlian
              </Text>
              <TouchableOpacity
                style={styles.btnJelajahi}
                activeOpacity={0.85}
                onPress={() => onNavigate && onNavigate('explore')}
              >
                <Text style={styles.btnJelajahiText}>Jelajahi Skill →</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>

        {/* 1v1 BATTLE ARENA QUICK BANNER */}
        <TouchableOpacity
          style={styles.battleBanner}
          activeOpacity={0.88}
          onPress={() => onNavigate && onNavigate('battle')}
        >
          <View style={styles.battleBannerLeft}>
            <View style={styles.battleBadgePill}>
              <Text style={styles.battleBadgePillText}>⚔️ ARENA DUEL 1V1</Text>
            </View>
            <Text style={styles.battleBannerTitle}>
              Tantang Rekan Komunitas di Tier {tierName}!
            </Text>
            <Text style={styles.battleBannerDesc}>
              Adu cepat menjawab soal multidisiplin dalam 6 detik &amp; menangkan XP.
            </Text>
          </View>
          <View style={styles.battleArrowBox}>
            <Ionicons name="arrow-forward" size={18} color="#ffffff" />
          </View>
        </TouchableOpacity>
      </ScrollView>

      {/* MODAL: DUOLINGO INTERACTIVE PRACTICE QUIZ */}
      <Modal
        animationType="slide"
        transparent={false}
        visible={isPracticeModalOpen}
        onRequestClose={() => setIsPracticeModalOpen(false)}
      >
        <View
          style={[
            styles.duoModalRoot,
            {
              paddingTop: Math.max(insets.top, 14),
              paddingBottom: Math.max(insets.bottom, 12),
            },
          ]}
        >
          {/* Header Bar */}
          <View style={styles.duoHeaderBar}>
            <TouchableOpacity
              onPress={() => setIsPracticeModalOpen(false)}
              style={styles.duoCloseBtn}
            >
              <Ionicons name="close" size={24} color="#ffffff" />
            </TouchableOpacity>

            {/* Live Progress Bar */}
            <View style={styles.duoHeaderProgressTrack}>
              <View
                style={[
                  styles.duoHeaderProgressFill,
                  {
                    width: `${
                      practiceQuestions.length > 0
                        ? ((currentQIndex + (isAnswerChecked ? 1 : 0)) /
                            practiceQuestions.length) *
                          100
                        : 0
                    }%`,
                  },
                ]}
              />
            </View>

            <View style={styles.duoScorePill}>
              <Ionicons name="flash" size={14} color="#f5b942" />
              <Text style={styles.duoScoreText}>{earnedPracticeXp} XP</Text>
            </View>
          </View>

          {isLoadingQuestions ? (
            <View style={styles.duoCenterLoading}>
              <ActivityIndicator size="large" color="#2fd8a0" />
              <Text style={styles.duoLoadingText}>
                Memuat soal studi kasus interaktif...
              </Text>
            </View>
          ) : isQuizCompleted ? (
            /* Results Summary Screen */
            <ScrollView contentContainerStyle={styles.duoResultScreen}>
              <View style={styles.duoTrophyRing}>
                <Ionicons name="trophy" size={54} color="#f5b942" />
              </View>

              <Text style={styles.duoResultTitle}>Latihan Selesai! 🎉</Text>
              <Text style={styles.duoResultSub}>
                Kamu berhasil mengasah skill &ldquo;{practiceSkill.name}&rdquo;.
              </Text>

              <View style={styles.duoStatCardRow}>
                <View style={styles.duoStatBox}>
                  <Text style={styles.duoStatNum}>
                    {correctCount}/{practiceQuestions.length}
                  </Text>
                  <Text style={styles.duoStatLabel}>Benar</Text>
                </View>
                <View style={styles.duoStatBox}>
                  <Text style={[styles.duoStatNum, { color: '#2fd8a0' }]}>
                    +{Math.max(earnedPracticeXp, correctCount * 15)}
                  </Text>
                  <Text style={styles.duoStatLabel}>XP Diraih</Text>
                </View>
                <View style={styles.duoStatBox}>
                  <Text style={[styles.duoStatNum, { color: '#a78bfa' }]}>
                    {Math.round(
                      (correctCount / (practiceQuestions.length || 1)) * 100
                    )}
                    %
                  </Text>
                  <Text style={styles.duoStatLabel}>Akurasi</Text>
                </View>
              </View>

              <TouchableOpacity
                style={styles.duoBtnClaim}
                activeOpacity={0.88}
                onPress={handleFinishAndClaimXp}
                disabled={isClaimingXp}
              >
                {isClaimingXp ? (
                  <ActivityIndicator color="#0c0822" size="small" />
                ) : (
                  <Text style={styles.duoBtnClaimText}>Klaim XP &amp; Selesai</Text>
                )}
              </TouchableOpacity>
            </ScrollView>
          ) : (
            /* Question Screen */
            <ScrollView contentContainerStyle={styles.duoQuizBody}>
              <View style={styles.duoQuestionCategoryRow}>
                <Text style={styles.duoCategoryTag}>
                  {practiceSkill.category} • SOAL {currentQIndex + 1}/
                  {practiceQuestions.length}
                </Text>
                <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                  {practiceQuestions[currentQIndex]?.level_label ? (
                    <Text
                      style={{
                        fontSize: 10,
                        fontWeight: '700',
                        color:
                          practiceQuestions[currentQIndex]?.difficulty === 'easy'
                            ? '#2fd8a0'
                            : practiceQuestions[currentQIndex]?.difficulty === 'medium'
                              ? '#f5b942'
                              : '#ec4899',
                        marginRight: 8,
                        backgroundColor: 'rgba(255,255,255,0.08)',
                        paddingHorizontal: 6,
                        paddingVertical: 2,
                        borderRadius: 6,
                      }}
                    >
                      {practiceQuestions[currentQIndex]?.level_label}
                    </Text>
                  ) : null}
                  <Text style={styles.duoQuestionPoints}>+15 XP</Text>
                </View>
              </View>

              <Text style={styles.duoQuestionText}>
                {practiceQuestions[currentQIndex]?.question}
              </Text>

              {/* Multiple Choice Options */}
              <View style={styles.duoOptionsList}>
                {practiceQuestions[currentQIndex]?.options.map((opt, idx) => {
                  const isSelected = selectedOption === idx;
                  const isCorrect =
                    idx === practiceQuestions[currentQIndex]?.correct_option;
                  const isWrong = isSelected && !isCorrect;

                  let optStyle = styles.duoOptionDefault;
                  if (isSelected && !isAnswerChecked) {
                    optStyle = styles.duoOptionSelected;
                  } else if (isAnswerChecked) {
                    if (isCorrect) optStyle = styles.duoOptionCorrect;
                    else if (isWrong) optStyle = styles.duoOptionWrong;
                  }

                  return (
                    <TouchableOpacity
                      key={idx}
                      style={[styles.duoOptionBase, optStyle]}
                      activeOpacity={0.8}
                      onPress={() => handleSelectOption(idx)}
                    >
                      <View style={styles.duoOptionNumberBox}>
                        <Text style={styles.duoOptionLetter}>
                          {String.fromCharCode(65 + idx)}
                        </Text>
                      </View>
                      <Text style={styles.duoOptionText}>{opt}</Text>
                    </TouchableOpacity>
                  );
                })}
              </View>
            </ScrollView>
          )}

          {/* Feedback Bottom Sheet */}
          {!isLoadingQuestions && !isQuizCompleted && (
            <View
              style={[
                styles.duoBottomBar,
                isAnswerChecked
                  ? selectedOption ===
                    practiceQuestions[currentQIndex]?.correct_option
                    ? styles.duoBottomBarCorrect
                    : styles.duoBottomBarWrong
                  : null,
              ]}
            >
              {isAnswerChecked && (
                <View style={styles.duoFeedbackRow}>
                  <Ionicons
                    name={
                      selectedOption ===
                      practiceQuestions[currentQIndex]?.correct_option
                        ? 'checkmark-circle'
                        : 'close-circle'
                    }
                    size={26}
                    color={
                      selectedOption ===
                      practiceQuestions[currentQIndex]?.correct_option
                        ? '#2fd8a0'
                        : '#ff5c7a'
                    }
                  />
                  <View style={{ flex: 1, marginLeft: 10 }}>
                    <Text
                      style={[
                        styles.duoFeedbackTitle,
                        {
                          color:
                            selectedOption ===
                            practiceQuestions[currentQIndex]?.correct_option
                              ? '#2fd8a0'
                              : '#ff5c7a',
                        },
                      ]}
                    >
                      {selectedOption ===
                      practiceQuestions[currentQIndex]?.correct_option
                        ? 'Tepat Sekali! 🎉'
                        : 'Belum Tepat!'}
                    </Text>
                    <Text style={styles.duoExplanationText}>
                      {practiceQuestions[currentQIndex]?.explanation}
                    </Text>
                  </View>
                </View>
              )}

              {!isAnswerChecked ? (
                <TouchableOpacity
                  style={[
                    styles.duoActionBtn,
                    selectedOption === null && styles.duoActionBtnDisabled,
                  ]}
                  disabled={selectedOption === null}
                  onPress={handleCheckAnswer}
                >
                  <Text style={styles.duoActionBtnText}>Periksa Jawaban</Text>
                </TouchableOpacity>
              ) : (
                <TouchableOpacity
                  style={[
                    styles.duoActionBtn,
                    selectedOption ===
                    practiceQuestions[currentQIndex]?.correct_option
                      ? styles.duoActionBtnSuccess
                      : styles.duoActionBtnWrong,
                  ]}
                  onPress={handleNextQuestion}
                >
                  <Text style={styles.duoActionBtnText}>
                    {currentQIndex < practiceQuestions.length - 1
                      ? 'Lanjut ➔'
                      : 'Lihat Hasil Akhir'}
                  </Text>
                </TouchableOpacity>
              )}
            </View>
          )}
        </View>
      </Modal>

      {/* MODAL: ADD SKILL (Teach or Learn) */}
      <Modal
        animationType="fade"
        transparent={true}
        visible={isAddSkillModalOpen}
        onRequestClose={() => setIsAddSkillModalOpen(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.addSkillCard}>
            <View style={styles.addSkillHeader}>
              <Text style={styles.addSkillTitle}>
                {addSkillType === 'teach'
                  ? 'Tambah Keahlian Mengajar'
                  : 'Tambah Target Belajar'}
              </Text>
              <TouchableOpacity
                onPress={() => setIsAddSkillModalOpen(false)}
                style={styles.closeModalBtn}
              >
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            <Text style={styles.addSkillSubtitle}>
              {addSkillType === 'teach'
                ? 'Pilih keahlian yang siap kamu bagikan kepada rekan belajar.'
                : 'Pilih keahlian yang ingin kamu kuasai dan latih di arena kuis.'}
            </Text>

            {/* Search Skill */}
            <Text style={styles.inputFieldLabel}>CARI &amp; PILIH KEAHLIAN</Text>
            <View style={{ flexDirection: 'row', alignItems: 'center', backgroundColor: '#0f0b24', borderWidth: 1, borderColor: 'rgba(255,255,255,0.12)', borderRadius: 12, paddingHorizontal: 12, marginBottom: 10 }}>
              <Ionicons name="search" size={16} color="#94a3b8" style={{ marginRight: 8 }} />
              <TextInput
                style={{ flex: 1, color: '#fff', fontSize: 13.5, paddingVertical: 10 }}
                placeholder="Ketik nama keahlian (Umum, SMK, SMP, SD...)"
                placeholderTextColor="#64748b"
                value={modalSkillSearch}
                onChangeText={setModalSkillSearch}
              />
              {modalSkillSearch.length > 0 && (
                <TouchableOpacity onPress={() => setModalSkillSearch('')}>
                  <Ionicons name="close-circle" size={17} color="#94a3b8" />
                </TouchableOpacity>
              )}
            </View>

            {/* Category 3-Line Filter Dropdown */}
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 6 }}>
              <Text style={styles.inputFieldLabel}>FILTER KATEGORI</Text>
              <Text style={{ color: '#94a3b8', fontSize: 11, fontWeight: '600' }}>
                Tersedia <Text style={{ color: '#a78bfa', fontWeight: '800' }}>{modalFilteredSkills.length}</Text> keahlian
              </Text>
            </View>
            <View style={{ marginBottom: 10 }}>
              <TouchableOpacity
                activeOpacity={0.8}
                onPress={() => setIsModalCatOpen((v) => !v)}
                style={{
                  flexDirection: 'row',
                  alignItems: 'center',
                  justifyContent: 'space-between',
                  backgroundColor: isModalCatOpen ? 'rgba(124, 92, 255, 0.2)' : '#0f0b24',
                  borderWidth: 1,
                  borderColor: isModalCatOpen ? '#7c5cff' : 'rgba(124, 92, 255, 0.32)',
                  borderRadius: 12,
                  paddingHorizontal: 12,
                  paddingVertical: 10,
                }}
              >
                <View style={{ flexDirection: 'row', alignItems: 'center', flex: 1, marginRight: 8 }}>
                  <Ionicons name="filter" size={15} color="#a78bfa" style={{ marginRight: 8 }} />
                  <Text style={{ color: '#8f8bb0', fontSize: 12.5, marginRight: 4 }}>Kategori:</Text>
                  <Text style={{ color: '#ffffff', fontSize: 12.5, fontWeight: '700', flex: 1 }} numberOfLines={1}>
                    {modalCategoryFilter === 'Semua' ? 'Semua Kategori' : modalCategoryFilter}
                  </Text>
                </View>
                <Ionicons name={isModalCatOpen ? 'chevron-up' : 'chevron-down'} size={16} color="#94a3b8" />
              </TouchableOpacity>

              {isModalCatOpen && (
                <View style={{ marginTop: 6, backgroundColor: '#15103a', borderWidth: 1, borderColor: 'rgba(124, 92, 255, 0.38)', borderRadius: 12, padding: 4, maxHeight: 165 }}>
                  <ScrollView nestedScrollEnabled={true} showsVerticalScrollIndicator={true}>
                    {catalogCategories.map((cat) => {
                      const active = modalCategoryFilter === cat;
                      return (
                        <TouchableOpacity
                          key={cat}
                          onPress={() => {
                            setModalCategoryFilter(cat);
                            setIsModalCatOpen(false);
                          }}
                          style={{
                            flexDirection: 'row',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            paddingVertical: 8,
                            paddingHorizontal: 10,
                            borderRadius: 8,
                            backgroundColor: active ? 'rgba(124, 92, 255, 0.2)' : 'transparent',
                          }}
                        >
                          <Text style={{ color: active ? '#fff' : '#cbd5e1', fontSize: 12.5, fontWeight: active ? '700' : '600' }}>
                            {cat === 'Semua' ? 'Semua Kategori' : cat}
                          </Text>
                          {active && <Ionicons name="checkmark-circle" size={16} color="#7c5cff" />}
                        </TouchableOpacity>
                      );
                    })}
                  </ScrollView>
                </View>
              )}
            </View>

            {/* Selectable Skills List */}
            <View style={{ maxHeight: 220, backgroundColor: '#0c0822', borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)', borderRadius: 12, padding: 6 }}>
              <ScrollView nestedScrollEnabled={true} showsVerticalScrollIndicator={true}>
                {modalFilteredSkills.length === 0 ? (
                  <View style={{ padding: 20, alignItems: 'center' }}>
                    <Ionicons name="search-outline" size={24} color="#64748b" />
                    <Text style={{ color: '#94a3b8', fontSize: 12.5, marginTop: 6, textAlign: 'center' }}>
                      Tidak ada keahlian yang cocok.
                    </Text>
                  </View>
                ) : (
                  modalFilteredSkills.map((sk) => {
                    const isSelected = selectedModalSkillId === sk.id;
                    return (
                      <TouchableOpacity
                        key={sk.id}
                        onPress={() => setSelectedModalSkillId(sk.id)}
                        activeOpacity={0.8}
                        style={{
                          flexDirection: 'row',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                          paddingVertical: 9,
                          paddingHorizontal: 10,
                          borderRadius: 10,
                          marginBottom: 4,
                          backgroundColor: isSelected ? 'rgba(124, 92, 255, 0.22)' : 'rgba(255,255,255,0.02)',
                          borderWidth: 1,
                          borderColor: isSelected ? '#7c5cff' : 'transparent',
                        }}
                      >
                        <View style={{ flex: 1, marginRight: 8 }}>
                          <Text style={{ color: '#fff', fontSize: 13, fontWeight: '700' }}>{sk.name}</Text>
                          <Text style={{ color: '#a78bfa', fontSize: 11, marginTop: 2 }}>{sk.category?.name || 'Umum'}</Text>
                        </View>
                        <Ionicons
                          name={isSelected ? 'checkmark-circle' : 'radio-button-off'}
                          size={18}
                          color={isSelected ? '#7c5cff' : 'rgba(255,255,255,0.22)'}
                        />
                      </TouchableOpacity>
                    );
                  })
                )}
              </ScrollView>
            </View>

            {/* Action Buttons */}
            <View style={styles.addSkillActionRow}>
              <TouchableOpacity
                style={styles.btnCancelModal}
                onPress={() => setIsAddSkillModalOpen(false)}
              >
                <Text style={styles.btnCancelModalText}>Batal</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.btnConfirmModal}
                onPress={handleSaveSkill}
              >
                <Text style={styles.btnConfirmModalText}>Simpan Keahlian</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

      {/* MODAL: PUSAT NOTIFIKASI */}
      <Modal
        animationType="slide"
        transparent={true}
        visible={isNotifModalOpen}
        onRequestClose={() => setIsNotifModalOpen(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.notifModalCard}>
            <View style={styles.notifModalHeader}>
              <View style={styles.notifTitleWithCount}>
                <Ionicons name="notifications" size={18} color="#2fd8a0" />
                <Text style={styles.notifModalTitle}>Pemberitahuan</Text>
                {unreadNotifCount > 0 && (
                  <View style={styles.unreadCounterPill}>
                    <Text style={styles.unreadCounterText}>
                      {unreadNotifCount} Baru
                    </Text>
                  </View>
                )}
              </View>
              <TouchableOpacity
                onPress={() => setIsNotifModalOpen(false)}
                style={styles.closeModalBtn}
              >
                <Ionicons name="close" size={20} color="#94a3b8" />
              </TouchableOpacity>
            </View>

            {unreadNotifCount > 0 && (
              <TouchableOpacity
                style={styles.btnMarkAllRead}
                onPress={handleMarkAllNotifsRead}
              >
                <Text style={styles.btnMarkAllReadText}>
                  ✓ Tandai Semua Sudah Dibaca
                </Text>
              </TouchableOpacity>
            )}

            <ScrollView
              showsVerticalScrollIndicator={false}
              style={{ maxHeight: 420, marginTop: 10 }}
            >
              {pendingRequests.length > 0 && (
                <View style={{ marginBottom: 12 }}>
                  <Text style={styles.notifSectionTitle}>
                    AJAKAN SWAP MENUNGGU KONFIRMASI ({pendingRequests.length})
                  </Text>
                  {pendingRequests.map((req) => (
                    <View key={`swap-req-${req.id}`} style={styles.notifSwapCard}>
                      <Text style={styles.notifSwapTitle}>
                        {req.requester?.name || 'Rekan Komunitas'} mengajak Swap! 🤝
                      </Text>
                      <Text style={styles.notifSwapMeta}>
                        Ingin belajar: <Text style={{ color: '#2fd8a0', fontWeight: '700' }}>{req.partner_skill?.name || req.partnerSkill?.name || 'Skill Anda'}</Text>
                        {'\n'}Menawarkan: <Text style={{ color: '#c4b5fd', fontWeight: '700' }}>{req.requester_skill?.name || req.requesterSkill?.name || 'Skill Mitra'}</Text>
                      </Text>
                      {req.message ? (
                        <Text style={styles.notifSwapMsg}>&ldquo;{req.message}&rdquo;</Text>
                      ) : null}
                      <View style={styles.notifSwapBtnRow}>
                        <TouchableOpacity
                          style={[
                            styles.btnNotifAccept,
                            respondingSwapId === req.id && { opacity: 0.55 },
                          ]}
                          disabled={respondingSwapId === req.id}
                          onPress={() => handleRespondSwapInNotif(req.id, 'accept')}
                        >
                          <Text style={styles.btnNotifAcceptText}>
                            {respondingSwapId === req.id ? 'Memproses...' : '✓ Setujui Swap'}
                          </Text>
                        </TouchableOpacity>
                        <TouchableOpacity
                          style={[
                            styles.btnNotifReject,
                            respondingSwapId === req.id && { opacity: 0.55 },
                          ]}
                          disabled={respondingSwapId === req.id}
                          onPress={() => handleRespondSwapInNotif(req.id, 'reject')}
                        >
                          <Text style={styles.btnNotifRejectText}>Tolak</Text>
                        </TouchableOpacity>
                      </View>
                    </View>
                  ))}
                </View>
              )}

              {notificationsList.length > 0 ? (
                notificationsList.map((notif, idx) => (
                  <View
                    key={notif.id || idx}
                    style={[
                      styles.notifItem,
                      notif.is_read ? styles.notifItemRead : styles.notifItemUnread,
                    ]}
                  >
                    <View style={styles.notifIconCircle}>
                      <Ionicons
                        name={notif.type === 'swap_request' ? 'swap-horizontal' : 'chatbubble-ellipses-outline'}
                        size={16}
                        color={notif.type === 'swap_request' ? '#2fd8a0' : '#a78bfa'}
                      />
                    </View>
                    <View style={{ flex: 1, marginLeft: 10 }}>
                      <Text style={styles.notifItemTitle}>
                        {notif.title || 'Pemberitahuan SkillSwap'}
                      </Text>
                      <Text style={styles.notifItemDesc}>
                        {notif.body || notif.message || notif.data?.message || 'Ada pembaruan aktivitas.'}
                      </Text>
                      <Text style={styles.notifItemTime}>
                        {notif.created_at || 'Baru saja'}
                      </Text>
                    </View>
                  </View>
                ))
              ) : pendingRequests.length === 0 ? (
                <View style={styles.emptyNotifBox}>
                  <Ionicons
                    name="notifications-off-outline"
                    size={36}
                    color="#64748b"
                  />
                  <Text style={styles.emptyNotifText}>
                    Belum ada pemberitahuan baru saat ini.
                  </Text>
                </View>
              ) : null}
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* MODAL: QUICK NAVIGATION DRAWER (Hamburger) */}
      <Modal
        animationType="fade"
        transparent={true}
        visible={isDrawerOpen}
        onRequestClose={() => setIsDrawerOpen(false)}
      >
        <TouchableOpacity
          style={styles.drawerBackdrop}
          activeOpacity={1}
          onPress={() => setIsDrawerOpen(false)}
        >
          <View
            style={[
              styles.drawerCard,
              {
                paddingTop: Math.max(insets.top, 18),
                paddingBottom: Math.max(insets.bottom, 20),
              },
            ]}
          >
            {/* Drawer User Header */}
            <View style={styles.drawerUserBox}>
              <View style={styles.drawerAvatar}>
                <Text style={styles.drawerAvatarText}>
                  {getInitials(user?.name)}
                </Text>
              </View>
              <View style={{ flex: 1, marginLeft: 12 }}>
                <Text style={styles.drawerUserName}>{user?.name}</Text>
                <Text style={styles.drawerUserEmail}>{user?.email}</Text>
                <View style={styles.drawerLevelPill}>
                  <Text style={styles.drawerLevelPillText}>
                    ⚡ LEVEL {currentLevel} • {tierName}
                  </Text>
                </View>
              </View>
            </View>

            {/* Menu List */}
            <View style={styles.drawerMenuList}>
              <TouchableOpacity
                style={styles.drawerMenuItem}
                onPress={() => {
                  setIsDrawerOpen(false);
                }}
              >
                <Ionicons name="home-outline" size={20} color="#2fd8a0" />
                <Text style={[styles.drawerMenuText, { color: '#2fd8a0' }]}>
                  Dashboard Utama
                </Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.drawerMenuItem}
                onPress={() => {
                  setIsDrawerOpen(false);
                  onNavigate && onNavigate('explore');
                }}
              >
                <Ionicons name="compass-outline" size={20} color="#ffffff" />
                <Text style={styles.drawerMenuText}>Jelajah &amp; Cari Partner</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.drawerMenuItem}
                onPress={() => {
                  setIsDrawerOpen(false);
                  onNavigate && onNavigate('battle');
                }}
              >
                <Ionicons name="flash-outline" size={20} color="#ffffff" />
                <Text style={styles.drawerMenuText}>Arena Duel 1v1</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.drawerMenuItem}
                onPress={() => {
                  setIsDrawerOpen(false);
                  onNavigate && onNavigate('swaps');
                }}
              >
                <Ionicons name="chatbubbles-outline" size={20} color="#ffffff" />
                <Text style={styles.drawerMenuText}>Swap &amp; Chat</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.drawerMenuItem}
                onPress={() => {
                  setIsDrawerOpen(false);
                  onNavigate && onNavigate('profile');
                }}
              >
                <Ionicons name="person-outline" size={20} color="#ffffff" />
                <Text style={styles.drawerMenuText}>Profil &amp; Pengaturan</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.drawerMenuItem}
                onPress={() => {
                  setIsDrawerOpen(false);
                  onNavigate && onNavigate('landing');
                }}
              >
                <Ionicons
                  name="information-circle-outline"
                  size={20}
                  color="#ffffff"
                />
                <Text style={styles.drawerMenuText}>Tentang SkillSwap</Text>
              </TouchableOpacity>
            </View>

            {/* Drawer Logout */}
            <TouchableOpacity
              style={styles.drawerLogoutBtn}
              onPress={() => {
                setIsDrawerOpen(false);
                handleLogout();
              }}
            >
              <Ionicons name="log-out-outline" size={18} color="#ff5c7a" />
              <Text style={styles.drawerLogoutText}>Keluar dari Akun</Text>
            </TouchableOpacity>
          </View>
        </TouchableOpacity>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#0f0b24',
  },
  scrollView: {
    flex: 1,
  },
  scrollContent: {
    paddingHorizontal: 16,
    paddingTop: Platform.OS === 'ios' ? 12 : 16,
    paddingBottom: 110,
  },

  // TOP NAVBAR / GREETING BAR
  topNavbar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
    paddingVertical: 4,
  },
  navLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
  },
  btnHamburger: {
    width: 36,
    height: 36,
    borderRadius: 10,
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
  },
  avatarCircle: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.35,
    shadowRadius: 8,
    elevation: 4,
  },
  avatarText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
    letterSpacing: 0.5,
  },
  greetingWrap: {
    flex: 1,
  },
  greetingTitleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 6,
  },
  greetingText: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
    letterSpacing: -0.2,
  },
  levelBadgePill: {
    backgroundColor: 'rgba(124, 92, 255, 0.25)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.45)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  levelBadgePillText: {
    color: '#c4b5fd',
    fontSize: 10,
    fontWeight: '800',
  },
  navRight: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  navIconBtn: {
    width: 36,
    height: 36,
    borderRadius: 10,
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    position: 'relative',
  },
  navNotifDot: {
    position: 'absolute',
    top: 6,
    right: 6,
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: '#ff5c7a',
  },

  // WELCOME ALERT BANNER
  welcomeBanner: {
    backgroundColor: 'rgba(47, 216, 160, 0.12)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 14,
    paddingVertical: 10,
    paddingHorizontal: 12,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 16,
  },
  welcomeBannerContent: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
    paddingRight: 8,
  },
  welcomeBannerIconBox: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: '#2fd8a0',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 8,
  },
  welcomeBannerText: {
    color: '#ffffff',
    fontSize: 12.5,
    flex: 1,
  },
  welcomeBannerCloseBtn: {
    padding: 4,
  },

  // PENDING SWAP ALERT
  pendingAlertCard: {
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.4)',
    borderRadius: 14,
    padding: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 16,
  },
  pendingAlertLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
    paddingRight: 8,
  },
  pendingAlertIcon: {
    width: 36,
    height: 36,
    borderRadius: 10,
    backgroundColor: 'rgba(47, 216, 160, 0.2)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  pendingAlertTitle: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '800',
  },
  pendingAlertDesc: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 1,
  },
  btnPendingAction: {
    backgroundColor: '#2fd8a0',
    paddingVertical: 6,
    paddingHorizontal: 12,
    borderRadius: 8,
  },
  btnPendingActionText: {
    color: '#0c0822',
    fontSize: 11,
    fontWeight: '800',
  },

  // 2-COLUMN SIDE-BY-SIDE STATS: RATING REPUTASI & EXCHANGES
  statsGridTwoCols: {
    flexDirection: 'row',
    gap: 12,
    marginBottom: 14,
  },
  statCardHalf: {
    flex: 1,
    backgroundColor: '#1a1540',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.07)',
    borderRadius: 18,
    padding: 14,
    justifyContent: 'space-between',
    minHeight: 106,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.16,
    shadowRadius: 10,
    elevation: 3,
  },
  statCardTopRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginBottom: 4,
  },
  statLabel: {
    fontSize: 10,
    fontWeight: '800',
    color: '#8f8bb0',
    letterSpacing: 0.8,
    textTransform: 'uppercase',
  },
  statValueRow: {
    flexDirection: 'row',
    alignItems: 'baseline',
    marginVertical: 2,
  },
  statValue: {
    fontSize: 22,
    fontWeight: '900',
    color: '#ffffff',
    letterSpacing: -0.5,
  },
  starIconText: {
    color: '#f5b942',
    fontSize: 17,
    marginLeft: 3,
  },
  statUnitText: {
    fontSize: 12,
    color: '#8f8bb0',
    fontWeight: '600',
  },
  statDesc: {
    fontSize: 10.5,
    color: '#8f8bb0',
    lineHeight: 14,
  },
  statIconBoxSmall: {
    width: 32,
    height: 32,
    borderRadius: 10,
    justifyContent: 'center',
    alignItems: 'center',
  },
  statIconYellow: {
    backgroundColor: 'rgba(245, 185, 66, 0.16)',
  },
  statIconMint: {
    backgroundColor: 'rgba(47, 216, 160, 0.16)',
  },

  // SECTION BLOCKS & CARD PANEL
  sectionBlock: {
    marginBottom: 14,
  },
  cardPanel: {
    backgroundColor: '#1a1540',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.06)',
    borderRadius: 18,
    padding: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.15,
    shadowRadius: 10,
    elevation: 3,
  },
  cardPanelHighlighted: {
    backgroundColor: '#17123d',
    borderWidth: 1.5,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.15,
    shadowRadius: 12,
    elevation: 4,
  },

  // LEVEL PROGRESS CARD
  levelBannerHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  levelBadgeLarge: {
    width: 44,
    height: 44,
    borderRadius: 12,
    backgroundColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#7c5cff',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    elevation: 4,
  },
  levelCardTitle: {
    color: '#ffffff',
    fontSize: 14.5,
    fontWeight: '800',
    letterSpacing: -0.2,
  },
  levelCardSubtitle: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 2,
  },
  levelFractionText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '800',
    marginLeft: 6,
  },
  progressTrack: {
    height: 8,
    borderRadius: 999,
    backgroundColor: '#100c2a',
    overflow: 'hidden',
    marginVertical: 4,
  },
  progressFill: {
    height: '100%',
    borderRadius: 999,
    backgroundColor: '#7c5cff',
  },
  progressFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 6,
  },
  progressFooterText: {
    color: '#8f8bb0',
    fontSize: 11,
  },

  // SESI SWAP CARD
  swapCardHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  swapCardHeaderLeft: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  swapCardHeaderTitle: {
    fontSize: 11,
    fontWeight: '800',
    color: '#8f8bb0',
    letterSpacing: 0.8,
  },
  statusBadgePill: {
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderWidth: 1,
  },
  statusBadgeActive: {
    backgroundColor: 'rgba(47, 216, 160, 0.15)',
    borderColor: 'rgba(47, 216, 160, 0.35)',
  },
  statusBadgeEmpty: {
    backgroundColor: 'rgba(148, 163, 184, 0.12)',
    borderColor: 'rgba(148, 163, 184, 0.25)',
  },
  statusBadgeText: {
    fontSize: 10,
    fontWeight: '800',
  },
  statusBadgeTextActive: {
    color: '#2fd8a0',
  },
  statusBadgeTextEmpty: {
    color: '#94a3b8',
  },
  swapBody: {
    marginBottom: 14,
  },
  swapTitle: {
    color: '#ffffff',
    fontSize: 14.5,
    fontWeight: '800',
    marginBottom: 3,
  },
  swapSubtitle: {
    color: '#8f8bb0',
    fontSize: 12,
    lineHeight: 17,
  },
  boldWhite: {
    color: '#ffffff',
    fontWeight: '700',
  },
  swapFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.05)',
  },
  swapFooterHint: {
    color: '#8f8bb0',
    fontSize: 11,
  },
  btnJelajahi: {
    backgroundColor: '#2fd8a0',
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: 999,
  },
  btnJelajahiText: {
    color: '#0c0822',
    fontSize: 11.5,
    fontWeight: '800',
  },

  // CARD HEADERS WITH ACTIONS
  cardHeaderWithAction: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginBottom: 12,
  },
  cardTitleWithIcon: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  cardHeaderTitle: {
    color: '#ffffff',
    fontSize: 14.5,
    fontWeight: '800',
  },
  cardHeaderSubtitle: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 2,
    lineHeight: 15,
  },
  btnAddPurple: {
    backgroundColor: 'rgba(124, 92, 255, 0.18)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 5,
  },
  btnAddPurpleText: {
    color: '#c4b5fd',
    fontSize: 11,
    fontWeight: '800',
  },
  btnAddMint: {
    backgroundColor: 'rgba(47, 216, 160, 0.18)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.35)',
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 5,
  },
  btnAddMintText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '800',
  },

  // SKILL CHIPS
  skillChipsContainer: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
  },
  skillChip: {
    backgroundColor: '#251c56',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.35)',
    borderRadius: 999,
    paddingHorizontal: 12,
    paddingVertical: 7,
    flexDirection: 'row',
    alignItems: 'center',
  },
  skillChipText: {
    color: '#ffffff',
    fontSize: 11.5,
    fontWeight: '600',
  },
  emptySkillsBox: {
    width: '100%',
    alignItems: 'center',
    paddingVertical: 14,
  },
  emptySkillsText: {
    color: '#8f8bb0',
    fontSize: 11.5,
    marginTop: 6,
  },

  // PRACTICE SKILL CARDS (Duolingo Style)
  practiceSkillsList: {
    gap: 10,
  },
  practiceSkillCard: {
    backgroundColor: '#130f2e',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.22)',
    borderRadius: 14,
    padding: 12,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  practiceCardInfo: {
    flex: 1,
    paddingRight: 10,
  },
  practiceBadgeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 6,
    marginBottom: 4,
  },
  catLevelBadge: {
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    borderRadius: 4,
    paddingHorizontal: 6,
    paddingVertical: 2,
  },
  catLevelBadgeText: {
    color: '#c4b5fd',
    fontSize: 9.5,
    fontWeight: '800',
  },
  streakXpBadge: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  streakXpBadgeText: {
    color: '#f5b942',
    fontSize: 10,
    fontWeight: '700',
  },
  practiceSkillTitle: {
    color: '#ffffff',
    fontSize: 13.5,
    fontWeight: '800',
  },
  btnPracticePill: {
    backgroundColor: '#2fd8a0',
    borderRadius: 999,
    paddingHorizontal: 13,
    paddingVertical: 8,
    flexDirection: 'row',
    alignItems: 'center',
    shadowColor: '#2fd8a0',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.3,
    shadowRadius: 6,
    elevation: 3,
  },
  btnPracticePillText: {
    color: '#0c0822',
    fontSize: 11.5,
    fontWeight: '800',
  },

  // 1V1 BATTLE BANNER
  battleBanner: {
    backgroundColor: '#1a1540',
    borderWidth: 1,
    borderColor: 'rgba(236, 72, 153, 0.35)',
    borderRadius: 18,
    padding: 16,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 6,
    marginBottom: 20,
    shadowColor: '#ec4899',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.15,
    shadowRadius: 10,
    elevation: 3,
  },
  battleBannerLeft: {
    flex: 1,
    paddingRight: 12,
  },
  battleBadgePill: {
    backgroundColor: 'rgba(236, 72, 153, 0.2)',
    alignSelf: 'flex-start',
    borderRadius: 6,
    paddingHorizontal: 7,
    paddingVertical: 2,
    marginBottom: 6,
  },
  battleBadgePillText: {
    color: '#f472b6',
    fontSize: 9.5,
    fontWeight: '800',
  },
  battleBannerTitle: {
    color: '#ffffff',
    fontSize: 13.5,
    fontWeight: '800',
    marginBottom: 3,
  },
  battleBannerDesc: {
    color: '#8f8bb0',
    fontSize: 11,
    lineHeight: 15,
  },
  battleArrowBox: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: 'rgba(236, 72, 153, 0.25)',
    justifyContent: 'center',
    alignItems: 'center',
  },

  // MODAL OVERLAYS & SHARED
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(7, 9, 19, 0.85)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 20,
  },
  closeModalBtn: {
    padding: 4,
  },

  // ADD SKILL MODAL
  addSkillCard: {
    width: '100%',
    maxWidth: 400,
    backgroundColor: '#1a1540',
    borderRadius: 20,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    padding: 20,
  },
  addSkillHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 4,
  },
  addSkillTitle: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  addSkillSubtitle: {
    color: '#8f8bb0',
    fontSize: 11.5,
    marginBottom: 16,
    lineHeight: 16,
  },
  inputFieldLabel: {
    color: '#8f8bb0',
    fontSize: 10,
    fontWeight: '800',
    letterSpacing: 0.6,
    marginBottom: 6,
  },
  textInputBox: {
    backgroundColor: '#100c2a',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.1)',
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
    color: '#ffffff',
    fontSize: 13,
  },
  categoryPickerRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
  },
  catChoiceBtn: {
    backgroundColor: 'rgba(255, 255, 255, 0.05)',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  catChoiceBtnActive: {
    backgroundColor: '#7c5cff',
    borderColor: '#7c5cff',
  },
  catChoiceBtnText: {
    color: '#8f8bb0',
    fontSize: 11,
    fontWeight: '700',
  },
  catChoiceBtnTextActive: {
    color: '#ffffff',
  },
  addSkillActionRow: {
    flexDirection: 'row',
    justifyContent: 'flex-end',
    gap: 10,
    marginTop: 20,
  },
  btnCancelModal: {
    paddingVertical: 8,
    paddingHorizontal: 14,
    borderRadius: 10,
  },
  btnCancelModalText: {
    color: '#8f8bb0',
    fontSize: 12.5,
    fontWeight: '700',
  },
  btnConfirmModal: {
    backgroundColor: '#2fd8a0',
    paddingVertical: 8,
    paddingHorizontal: 16,
    borderRadius: 10,
  },
  btnConfirmModalText: {
    color: '#0c0822',
    fontSize: 12.5,
    fontWeight: '800',
  },

  // NOTIFICATION MODAL
  notifModalCard: {
    width: '100%',
    maxWidth: 420,
    backgroundColor: '#1a1540',
    borderRadius: 20,
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
    padding: 18,
  },
  notifModalHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  notifTitleWithCount: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  notifModalTitle: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '800',
    marginLeft: 6,
  },
  unreadCounterPill: {
    backgroundColor: '#ff5c7a',
    borderRadius: 999,
    paddingHorizontal: 7,
    paddingVertical: 2,
    marginLeft: 8,
  },
  unreadCounterText: {
    color: '#ffffff',
    fontSize: 9.5,
    fontWeight: '800',
  },
  btnMarkAllRead: {
    alignSelf: 'flex-start',
    paddingVertical: 4,
    paddingHorizontal: 8,
  },
  btnMarkAllReadText: {
    color: '#2fd8a0',
    fontSize: 11,
    fontWeight: '700',
  },
  notifItem: {
    flexDirection: 'row',
    padding: 10,
    borderRadius: 12,
    marginBottom: 8,
  },
  notifItemUnread: {
    backgroundColor: 'rgba(124, 92, 255, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(124, 92, 255, 0.3)',
  },
  notifItemRead: {
    backgroundColor: 'rgba(255, 255, 255, 0.03)',
  },
  notifIconCircle: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    justifyContent: 'center',
    alignItems: 'center',
  },
  notifSectionTitle: {
    color: '#2fd8a0',
    fontSize: 10.5,
    fontWeight: '900',
    letterSpacing: 0.6,
    marginBottom: 8,
  },
  notifSwapCard: {
    backgroundColor: 'rgba(47, 216, 160, 0.1)',
    borderWidth: 1,
    borderColor: 'rgba(47, 216, 160, 0.4)',
    borderRadius: 14,
    padding: 12,
    marginBottom: 8,
  },
  notifSwapTitle: { color: '#ffffff', fontSize: 13, fontWeight: '800', marginBottom: 4 },
  notifSwapMeta: { color: '#cbd5e1', fontSize: 11.5, lineHeight: 16 },
  notifSwapMsg: { color: '#a5b4fc', fontSize: 11, fontStyle: 'italic', marginTop: 4 },
  notifSwapBtnRow: { flexDirection: 'row', gap: 8, marginTop: 10 },
  btnNotifAccept: {
    flex: 1,
    backgroundColor: '#2fd8a0',
    borderRadius: 9,
    paddingVertical: 8,
    alignItems: 'center',
  },
  btnNotifAcceptText: { color: '#0c0822', fontWeight: '900', fontSize: 12 },
  btnNotifReject: {
    paddingHorizontal: 14,
    backgroundColor: 'rgba(255, 92, 122, 0.16)',
    borderWidth: 1,
    borderColor: 'rgba(255, 92, 122, 0.4)',
    borderRadius: 9,
    paddingVertical: 8,
    alignItems: 'center',
  },
  btnNotifRejectText: { color: '#ff5c7a', fontWeight: '800', fontSize: 12 },
  notifItemTitle: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '800',
  },
  notifItemDesc: {
    color: '#8f8bb0',
    fontSize: 11,
    marginTop: 2,
    lineHeight: 15,
  },
  notifItemTime: {
    color: '#64748b',
    fontSize: 9.5,
    marginTop: 4,
  },
  emptyNotifBox: {
    alignItems: 'center',
    paddingVertical: 24,
  },
  emptyNotifText: {
    color: '#8f8bb0',
    fontSize: 12,
    marginTop: 8,
  },

  // QUICK NAVIGATION DRAWER
  drawerBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.65)',
    justifyContent: 'flex-start',
  },
  drawerCard: {
    width: '78%',
    maxWidth: 320,
    height: '100%',
    backgroundColor: '#130f2e',
    borderRightWidth: 1,
    borderRightColor: 'rgba(255, 255, 255, 0.08)',
    paddingTop: Platform.OS === 'ios' ? 48 : 28,
    paddingHorizontal: 16,
    paddingBottom: 24,
    justifyContent: 'space-between',
  },
  drawerUserBox: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingBottom: 16,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.08)',
    marginBottom: 12,
  },
  drawerAvatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: '#7c5cff',
    justifyContent: 'center',
    alignItems: 'center',
  },
  drawerAvatarText: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '800',
  },
  drawerUserName: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },
  drawerUserEmail: {
    color: '#8f8bb0',
    fontSize: 10.5,
    marginTop: 1,
  },
  drawerLevelPill: {
    backgroundColor: 'rgba(124, 92, 255, 0.25)',
    alignSelf: 'flex-start',
    borderRadius: 999,
    paddingHorizontal: 6,
    paddingVertical: 1,
    marginTop: 4,
  },
  drawerLevelPillText: {
    color: '#c4b5fd',
    fontSize: 9,
    fontWeight: '800',
  },
  drawerMenuList: {
    flex: 1,
    paddingTop: 8,
    gap: 4,
  },
  drawerMenuItem: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 11,
    paddingHorizontal: 10,
    borderRadius: 10,
  },
  drawerMenuText: {
    color: '#ffffff',
    fontSize: 13,
    fontWeight: '700',
    marginLeft: 12,
  },
  drawerLogoutBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 12,
    paddingHorizontal: 10,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.08)',
  },
  drawerLogoutText: {
    color: '#ff5c7a',
    fontSize: 13,
    fontWeight: '700',
    marginLeft: 10,
  },

  // DUOLINGO PRACTICE QUIZ MODAL
  duoModalRoot: {
    flex: 1,
    backgroundColor: '#0f0b24',
    paddingTop: Platform.OS === 'ios' ? 44 : 20,
  },
  duoHeaderBar: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingVertical: 10,
    gap: 12,
  },
  duoCloseBtn: {
    padding: 4,
  },
  duoHeaderProgressTrack: {
    flex: 1,
    height: 10,
    borderRadius: 999,
    backgroundColor: '#1a1540',
    overflow: 'hidden',
  },
  duoHeaderProgressFill: {
    height: '100%',
    borderRadius: 999,
    backgroundColor: '#2fd8a0',
  },
  duoScorePill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    borderWidth: 1,
    borderColor: 'rgba(245, 185, 66, 0.35)',
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
    gap: 4,
  },
  duoScoreText: {
    color: '#f5b942',
    fontSize: 11.5,
    fontWeight: '800',
  },
  duoCenterLoading: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  duoLoadingText: {
    color: '#8f8bb0',
    fontSize: 13,
    marginTop: 12,
  },
  duoQuizBody: {
    padding: 20,
    paddingBottom: 100,
  },
  duoQuestionCategoryRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  duoCategoryTag: {
    color: '#a78bfa',
    fontSize: 11,
    fontWeight: '800',
    letterSpacing: 0.6,
  },
  duoQuestionPoints: {
    color: '#f5b942',
    fontSize: 12,
    fontWeight: '800',
  },
  duoQuestionText: {
    color: '#ffffff',
    fontSize: 17,
    fontWeight: '800',
    lineHeight: 24,
    marginBottom: 20,
  },
  duoOptionsList: {
    gap: 10,
  },
  duoOptionBase: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 2,
    borderRadius: 14,
    padding: 14,
  },
  duoOptionDefault: {
    backgroundColor: '#1a1540',
    borderColor: 'rgba(255, 255, 255, 0.08)',
  },
  duoOptionSelected: {
    backgroundColor: 'rgba(124, 92, 255, 0.2)',
    borderColor: '#7c5cff',
  },
  duoOptionCorrect: {
    backgroundColor: 'rgba(47, 216, 160, 0.18)',
    borderColor: '#2fd8a0',
  },
  duoOptionWrong: {
    backgroundColor: 'rgba(255, 92, 122, 0.18)',
    borderColor: '#ff5c7a',
  },
  duoOptionNumberBox: {
    width: 28,
    height: 28,
    borderRadius: 8,
    backgroundColor: 'rgba(255, 255, 255, 0.08)',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 12,
  },
  duoOptionLetter: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '800',
  },
  duoOptionText: {
    color: '#ffffff',
    fontSize: 13.5,
    flex: 1,
    lineHeight: 19,
  },
  duoBottomBar: {
    position: 'absolute',
    bottom: 0,
    left: 0,
    right: 0,
    backgroundColor: '#130f2e',
    borderTopWidth: 1,
    borderTopColor: 'rgba(255, 255, 255, 0.08)',
    padding: 16,
    paddingBottom: Platform.OS === 'ios' ? 28 : 16,
  },
  duoBottomBarCorrect: {
    backgroundColor: '#0c221a',
    borderTopColor: '#2fd8a0',
  },
  duoBottomBarWrong: {
    backgroundColor: '#260f18',
    borderTopColor: '#ff5c7a',
  },
  duoFeedbackRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    marginBottom: 12,
  },
  duoFeedbackTitle: {
    fontSize: 15,
    fontWeight: '800',
  },
  duoExplanationText: {
    color: '#e2e8f0',
    fontSize: 11.5,
    marginTop: 2,
    lineHeight: 16,
  },
  duoActionBtn: {
    backgroundColor: '#7c5cff',
    borderRadius: 12,
    paddingVertical: 13,
    alignItems: 'center',
  },
  duoActionBtnDisabled: {
    backgroundColor: 'rgba(124, 92, 255, 0.35)',
  },
  duoActionBtnSuccess: {
    backgroundColor: '#2fd8a0',
  },
  duoActionBtnWrong: {
    backgroundColor: '#ff5c7a',
  },
  duoActionBtnText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '800',
  },

  // DUOLINGO RESULT SCREEN
  duoResultScreen: {
    flexGrow: 1,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 24,
  },
  duoTrophyRing: {
    width: 96,
    height: 96,
    borderRadius: 48,
    backgroundColor: 'rgba(245, 185, 66, 0.15)',
    borderWidth: 2,
    borderColor: '#f5b942',
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 16,
  },
  duoResultTitle: {
    color: '#ffffff',
    fontSize: 22,
    fontWeight: '900',
  },
  duoResultSub: {
    color: '#8f8bb0',
    fontSize: 13,
    textAlign: 'center',
    marginTop: 6,
    marginBottom: 24,
  },
  duoStatCardRow: {
    flexDirection: 'row',
    gap: 12,
    marginBottom: 28,
  },
  duoStatBox: {
    backgroundColor: '#1a1540',
    borderWidth: 1,
    borderColor: 'rgba(255, 255, 255, 0.08)',
    borderRadius: 14,
    paddingVertical: 14,
    paddingHorizontal: 16,
    alignItems: 'center',
    minWidth: 84,
  },
  duoStatNum: {
    color: '#ffffff',
    fontSize: 18,
    fontWeight: '900',
  },
  duoStatLabel: {
    color: '#8f8bb0',
    fontSize: 10.5,
    marginTop: 2,
    textTransform: 'uppercase',
  },
  duoBtnClaim: {
    width: '100%',
    backgroundColor: '#2fd8a0',
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: 'center',
  },
  duoBtnClaimText: {
    color: '#0c0822',
    fontSize: 14,
    fontWeight: '800',
  },
});

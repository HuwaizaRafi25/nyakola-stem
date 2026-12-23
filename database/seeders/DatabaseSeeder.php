<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AiChatLog;
use App\Models\Chapter;
use App\Models\DiagnosticQuestion;
use App\Models\Discussion;
use App\Models\EmailLog;
use App\Models\ForumCategory;
use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\LearningDay;
use App\Models\Module;
use App\Models\TetesEvent;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi awal NYAKOLA.
     * - Selalu: akun penulis resmi "Tim NYAKOLA", modul resmi beserta soal, tema Balai Karsa, dan peta kurikulum.
     * - Admin: dari NYAKOLA_ADMIN_EMAIL + NYAKOLA_ADMIN_PASSWORD; di luar produksi ada admin bawaan untuk pengembangan.
     * - Contoh komunitas (akun siswa/mentor contoh, diskusi, progres): hanya bila nyakola.seed_samples aktif
     *   (bawaan: aktif di luar produksi, mati di produksi). Akun contoh memakai sandi yang diketahui, jadi jangan
     *   pernah diaktifkan di server publik.
     */
    public function run(): void
    {
        $tim = $this->systemAuthor();
        $admin = $this->seedAdmin();
        [$modulSolar, $modulBattery] = $this->seedOfficialContent($tim);
        $cats = $this->seedForumCategories();

        $samples = (bool) config('nyakola.seed_samples', false);
        if ($samples) {
            $this->seedSamples($modulSolar, $modulBattery, $cats, $tim);
        }

        $this->call(CurriculumSeeder::class);

        if ($samples) {
            $this->linkSampleThreads();
        }
    }

    private function systemAuthor(): User
    {
        return User::firstOrCreate(['email' => 'tim@nyakola.id'], [
            'name' => 'Tim NYAKOLA',
            'password' => Hash::make(Str::random(48)),
            'role' => 'mentor',
            'institution' => 'NYAKOLA',
            'avatar_code' => 'aru-happy',
            'is_demo' => false,
        ]);
    }

    private function seedAdmin(): ?User
    {
        $email = (string) config('nyakola.admin.email');
        $password = (string) config('nyakola.admin.password');

        if ($email === '' || $password === '') {
            if (app()->isProduction()) {
                $this->command?->warn('NYAKOLA_ADMIN_EMAIL/NYAKOLA_ADMIN_PASSWORD belum diisi: akun admin tidak dibuat.');

                return null;
            }
            [$email, $password] = ['admin@nyakola.id', 'nyakola2026'];
        }

        return User::firstOrCreate(['email' => $email], [
            'name' => (string) config('nyakola.admin.name', 'Admin NYAKOLA'),
            'password' => Hash::make($password),
            'role' => 'admin',
            'institution' => 'NYAKOLA',
            'avatar_code' => 'bara-ready',
            'is_demo' => false,
        ]);
    }

    /** Modul resmi yang sudah ada sebelum format paket: Sel Surya (E11-05) dan Baterai (E12-01). */
    private function seedOfficialContent(User $tim): array
    {
        $modulSolar = Module::create([
            'author_id' => $tim->id,
            'slug' => 'solar-cell-photovoltaic',
            'code' => 'EBT-01',
            'title' => 'Solar Cell — Konversi Energi Fotovoltaik',
            'subtitle' => 'Dari Foton Sinar Khatulistiwa Menuju Eksitasi Elektron P-N Junction, Kurva I-V, dan Titik Daya Maksimum (MPPT)',
            'category' => 'Energi Terbarukan',
            'order_index' => 1,
            'status' => 'published',
            'engine_type' => 'solar_pv_3d',
            'mystery_hook' => 'Mengapa instalasi PLTS di atap seng bengkel sekolah justru mengalami penurunan daya listrik pada pukul 13.00 WIB saat cuaca sedang terik-teriknya?',
            'summary' => 'Membedah secara runtut bagaimana cahaya matahari diubah langsung menjadi listrik DC oleh semikonduktor silikon, pengaruh sudut kemiringan dan bayangan awan terhadap arus, serta fenomena penurunan tegangan akibat panas tropis.',
            'roadmap_votes' => 248,
            'video_url' => '/videos/e11-05/00-opening.mp4',
            'video_mentor_name' => 'Anida — Video Pengiring Sel Surya',
            'video_choreography_json' => [
                [
                    'key' => 'opening',
                    'babak' => 0,
                    'role' => 'opening',
                    'video' => '/videos/e11-05/00-opening.mp4',
                    'duration' => 25,
                    'title' => 'Opening: Konteks Desa & Pompa Irigasi',
                    'caption' => 'Bayangkan sebuah desa petani yang membutuhkan pompa irigasi namun pasokan listriknya terbatas, padahal sinar matahari melimpah. Yuk, temukan solusinya lewat simulasi sel surya!',
                    'camera' => 'isometrik',
                    'focusKey' => null,
                    'params' => ['tiltAngle' => 32, 'sunHour' => 10.0, 'temperature' => 36],
                ],
                [
                    'key' => 'babak-1',
                    'babak' => 1,
                    'role' => 'babak',
                    'video' => '/videos/e11-05/01-babak-1.mp4',
                    'duration' => 15,
                    'title' => 'Babak 1: Orientasi & Panen Foton',
                    'caption' => 'Perhatikan butiran cahaya (foton) saat mengenai sel silikon. Pukul 12.00 siang dengan kemiringan panel 15° dan suhu 26°C menghasilkan daya sekitar 267 Watt.',
                    'focusKey' => 'sun',
                    'cues' => [
                        ['atPct' => 0.48, 'focusKey' => 'pv_surface'],
                    ],
                    'params' => ['tiltAngle' => 15, 'sunHour' => 12.0, 'temperature' => 26],
                ],
                [
                    'key' => 'babak-2',
                    'babak' => 2,
                    'role' => 'babak',
                    'video' => '/videos/e11-05/02-babak-2.mp4',
                    'duration' => 15,
                    'title' => 'Babak 2: Efek Iradiasi vs Arus Isc',
                    'caption' => 'Matahari bergeser ke pukul 16.00 sore dan kemiringan panel menjadi 38°. Cahaya berkurang sehingga arus listrik menurun dan daya turun menjadi sekitar 98 Watt.',
                    'focusKey' => 'sun',
                    'cues' => [
                        ['atPct' => 0.45, 'focusKey' => 'pv_surface'],
                    ],
                    'params' => ['tiltAngle' => 38, 'sunHour' => 16.0, 'temperature' => 28],
                ],
                [
                    'key' => 'babak-3',
                    'babak' => 3,
                    'role' => 'babak',
                    'video' => '/videos/e11-05/03-babak-3.mp4',
                    'duration' => 20,
                    'title' => 'Babak 3: Thermal Derating (Suhu 60°C)',
                    'caption' => 'Ketika suhu sel mencapai 60°C, tegangan menurun meski cahaya matahari masih kuat (thermal derating). Daya kini hanya sekitar 200 Watt — ventilasi bawah panel sangat penting.',
                    'focusKey' => 'pv_surface',
                    'cues' => [
                        ['atPct' => 0.52, 'focusKey' => 'junction_box'],
                    ],
                    'params' => ['tiltAngle' => 15, 'sunHour' => 12.5, 'temperature' => 60],
                ],
                [
                    'key' => 'babak-4',
                    'babak' => 4,
                    'role' => 'babak',
                    'video' => '/videos/e11-05/04-babak-4.mp4',
                    'duration' => 15,
                    'title' => 'Babak 4: Titik MPPT Optimal Misi',
                    'caption' => 'Dengan kemiringan 12°, suhu 25°C, dan pelacakan titik daya maksimum (MPPT), daya kembali mencapai sekitar 269 Watt. Pompa irigasi pun kembali berputar kencang!',
                    'focusKey' => 'mppt_inverter',
                    'cues' => [
                        ['atPct' => 0.48, 'focusKey' => 'pump_house'],
                    ],
                    'params' => ['tiltAngle' => 12, 'sunHour' => 12.0, 'temperature' => 25],
                ],
            ],
            'simulation_config_json' => [
                'nominal_wp' => 320,
                'temp_coeff' => 0.0042,
                'mission' => [
                    'title' => 'Misi Irigasi Sawah Desa Majalengka',
                    'description' => 'Kelompok tani di sekitar Kampus II Polman Majalengka membutuhkan daya listrik minimal 265 Watt dari satu modul surya 320 Wp untuk menggerakkan pompa air sawah. Atur kemiringan panel, waktu matahari, intensitas cahaya, dan kendalikan suhu panel agar daya mencapai target.',
                    'target_label' => 'Daya Output minimal 265 Watt',
                    'target_value' => 265,
                ],
                'formula' => 'P_out = V_mp * I_mp = P_stc * (G / 1000) * cos(dTheta) * [1 - 0.0042 * (T_cell - 25)]',
                'tips' => [
                    'Sisakan celah udara 10–15 cm di bawah rangka aluminium panel agar konveksi angin menurunkan suhu sel.',
                    'Untuk wilayah khatulistiwa seperti Jawa Barat, kemiringan 12°–18° memanen cahaya sekaligus membersihkan debu saat hujan.',
                    'Satu sel yang tertutup bayangan daun bisa menyeret arus seluruh string seri bila tidak dilengkapi bypass diode.',
                ],
                'prompt_chips' => [
                    'Jelaskan dengan perumpamaan sederhana mengapa suhu panel yang terlalu panas justru menurunkan tegangan listrik?',
                    'Berdasarkan posisi slider simulasiku saat ini, variabel mana yang paling menahan kenaikan daya Watt?',
                    'Bagaimana keluaran daya DC dari panel surya ini nantinya terhubung ke sistem baterai di Modul 02?',
                ],
            ],
            'ai_discussion_summary_json' => [
                'intisari' => 'Pelajar mendiskusikan paradoks suhu tropis di Indonesia: meskipun sinar matahari pukul 13.00 sangat terik, suhu atap seng yang memanaskan bagian bawah panel surya hingga 65 derajat Celsius membuat tegangan Voc turun sekitar 16%, sehingga ventilasi udara di bawah rangka sangat penting.',
                'perspektif_terbaik' => 'Nadia Suryani menyoroti bahwa kemiringan panel 10 hingga 15 derajat di Jawa Barat bukan sekadar mengejar sudut sinar, melainkan juga menciptakan efek pembersihan debu alami saat hujan.',
                'pertanyaan_pemicu' => 'Jika satu sudut dari 36 sel silikon yang tersusun seri tertutup bayangan daun, mengapa daya seluruh panel bisa turun drastis dan apa peran bypass diode?',
            ],
            'last_summarized_count' => 3,
        ]);

        Chapter::create([
            'module_id' => $modulSolar->id,
            'order_index' => 1,
            'badge_label' => 'Bab 01 • Fondasi Fenomena Alam',
            'title' => 'Mengapa Cahaya Matahari Bisa Menggerakkan Listrik Tanpa Mesin?',
            'reading_minutes' => 4,
            'body_narrative' => "Hampir seluruh pembangkit listrik konvensional—baik batubara, air, maupun gas—bekerja dengan satu prinsip mekanis yang sama: memutar turbin agar kumparan di dalam generator berputar menghasilkan listrik. Namun, sel surya (Photovoltaic) bekerja secara sunyi tanpa satu pun komponen yang bergerak.\n\nRahasianya terletak pada sifat alami cahaya. Cahaya matahari bukan sekadar gelombang hangat, melainkan aliran jutaan paket energi mikroskopis bernama foton. Ketika foton ini menumbuk material semikonduktor khusus seperti silikon kristalin, energinya mampu melepaskan elektron dari ikatan atomnya sehingga tercipta aliran listrik searah (DC).",
            'local_analogy' => 'Bayangkan dua petak sawah terasering bertingkat di lereng pegunungan Priangan. Petak bawah (Silikon Tipe-P) menampung air, sedangkan petak atas (Silikon Tipe-N) berada di ketinggian lebih tinggi. Foton sinar matahari bertindak seperti tenaga yang menimba air dari petak bawah naik ke petak atas. Selama pintu saluran ditutup, air yang mengumpul di atas menghasilkan beda ketinggian yang disebut Tegangan (Volt). Begitu saluran ke kincir beban dibuka lewat kabel, air mengalir deras turun sebagai Arus Listrik (Ampere).',
            'key_takeaway' => 'Sel surya memanen partikel cahaya (foton) melalui efek fotovoltaik, bukan memanen suhu panas matahari.',
        ]);

        Chapter::create([
            'module_id' => $modulSolar->id,
            'order_index' => 2,
            'badge_label' => 'Bab 02 • Mekanisme Fisis Internal',
            'title' => 'Di Dalam Lapisan Silikon: Cara Kerja Sambungan P-N (P-N Junction)',
            'reading_minutes' => 5,
            'body_narrative' => 'Silikon murni memiliki empat elektron valensi yang saling mengikat erat sehingga tidak mudah mengalirkan listrik. Agar mampu memisahkan muatan secara terarah, para insinyur melakukan proses doping (penambahan atom khusus dalam jumlah sangat kecil) untuk membentuk dua lapisan tipis yang saling menempel.',
            'process_steps_json' => [
                'Lapisan Atas — Silikon Tipe-N (Negative): Disisipi atom Fosfor bervalensi lima sehingga memiliki kelebihan elektron bebas yang mudah bergerak.',
                'Lapisan Bawah — Silikon Tipe-P (Positive): Disisipi atom Boron bervalensi tiga sehingga memiliki kekosongan elektron bermuatan positif yang disebut hole.',
                'Terbentuknya Zona Deplesi (P-N Junction): Di perbatasan kedua lapisan, elektron dari Tipe-N menyeberang mengisi hole di Tipe-P, melahirkan medan listrik internal permanen yang bekerja sebagai katup satu arah.',
                'Eksitasi Elektron oleh Foton: Ketika foton dengan energi melebihi celah pita silikon (1.12 eV) menembus kaca anti-reflektif, elektron terlepas dari ikatan. Medan listrik internal mendorong elektron naik ke jalur perak (busbar), mengalir melewati lampu atau pompa air, lalu kembali ke sisi bawah.',
            ],
            'key_takeaway' => 'Jumlah foton yang menumbuk permukaan panel setiap detik (Irradiance G dalam W/m2) berbanding lurus dengan besar arus listrik (Isc) yang dihasilkan.',
        ]);

        Chapter::create([
            'module_id' => $modulSolar->id,
            'order_index' => 3,
            'badge_label' => 'Bab 03 • Kurva Karakteristik & Miskonsepsi',
            'title' => 'Membaca Kurva I-V, Titik MPP, dan Paradoks Panas Tropis',
            'reading_minutes' => 5,
            'body_narrative' => "Di lapangan, salah satu kesalahpahaman paling umum pada pemasangan PLTS adalah anggapan bahwa cuaca yang semakin panas akan menaikkan produksi listrik. Pada kenyataannya, panel surya justru menyukai langit yang cerah dengan suhu udara yang sejuk dan berangin.\n\nKetika suhu permukaan sel silikon naik jauh di atas suhu standar uji laboratorium (25 derajat Celsius), getaran termal atom silikon menyempitkan celah pita energi semikonduktor. Dampaknya, tegangan rangkaian terbuka (Voc) merosot sekitar 0.38% hingga 0.45% untuk setiap kenaikan 1 derajat Celsius.",
            'process_steps_json' => [
                'Isc (Short-Circuit Current): Arus tertinggi saat tegangan nol (rangkaian singkat). Nilainya naik-turun sejajar lurus dengan intensitas cahaya matahari (Irradiance).',
                'Voc (Open-Circuit Voltage): Tegangan tertinggi saat arus nol (belum dibebani). Nilainya sangat peka terhadap kenaikan suhu sel surya.',
                'MPP (Maximum Power Point): Titik "lutut" pada kurva I-V tempat perkalian Tegangan (Vmp) dan Arus (Imp) menghasilkan daya Watt paling besar. Rangkaian MPPT bertugas menahan panel bekerja tepat di titik ini.',
            ],
            'key_takeaway' => 'Di iklim tropis Indonesia, memberi jarak ventilasi udara 10–15 cm di bawah rangka panel surya sangat krusial untuk mencegah kehilangan daya termal hingga 15–20%.',
        ]);

        Chapter::create([
            'module_id' => $modulSolar->id,
            'order_index' => 4,
            'badge_label' => 'Bab 04 • Contoh Perhitungan Rekayasa',
            'title' => 'Menghitung Daya Aktual Pompa Irigasi Sawah Desa (Worked Example)',
            'reading_minutes' => 5,
            'body_narrative' => 'Sebelum menguji langsung di Studio Simulasi 3D, mari kita ikuti satu perhitungan rekayasa langkah demi langkah agar kamu bisa membuktikan secara matematis bagaimana ventilasi suhu menentukan keberhasilan pompa irigasi desa.',
            'worked_example_json' => [
                'formula' => 'P_out = P_stc × (G / 1000) × cos(Δθ) × [1 - β × (T_cell - 25)]',
                'case' => 'Satu panel surya berkapasitas 320 Wp (STC: 1000 W/m2, 25°C, koefisien suhu β = 0.42%/°C) dipasang di Majalengka. Pada pukul 11.30 WIB, Irradiance mencapai 950 W/m2 dengan faktor sudut optimal 0.98. Bandingkan daya jika suhu sel mencapai 65°C (ventilasi buruk) melawan 33°C (ventilasi baik).',
                'steps' => [
                    'Langkah 1 — Hitung daya akibat cahaya dan sudut sebelum koreksi suhu: P_cahaya = 320 W × (950 / 1000) × 0.98 = 297.92 Watt.',
                    'Langkah 2 — Kondisi Panas (65°C): Kenaikan suhu ΔT = 65 - 25 = 40°C. Penurunan termal = 40 × 0.42% = 16.8%. Daya aktual = 297.92 × (1 - 0.168) = 247.8 Watt (Belum cukup untuk pompa 265 Watt).',
                    'Langkah 3 — Kondisi Ventilasi Baik (33°C): Kenaikan suhu ΔT = 33 - 25 = 8°C. Penurunan termal = 8 × 0.42% = 3.36%. Daya aktual = 297.92 × (1 - 0.0336) = 287.9 Watt (Berhasil menyalakan pompa dengan cadangan daya).',
                ],
                'conclusion' => 'Hanya dengan memperbaiki sirkulasi udara agar suhu panel turun dari 65°C ke 33°C, daya yang terselamatkan mencapai +40.1 Watt tanpa membeli panel tambahan.',
            ],
            'key_takeaway' => 'Sekarang kamu siap memverifikasi perhitungan ini secara langsung pada Studio Simulasi 3D Sel Surya.',
        ]);

        Chapter::create([
            'module_id' => $modulSolar->id,
            'order_index' => 5,
            'badge_label' => 'Bab 05 • Proteksi & Aplikasi Lapangan',
            'title' => 'Bayangan Parsial (Partial Shading), Bypass Diode, dan Desain Atap Tropis',
            'reading_minutes' => 4,
            'body_narrative' => "Sebanyak 60 sel silikon di dalam satu modul surya dirangkai secara seri agar tegangannya cukup tinggi (~38V Voc). Karena tersusun seri seperti gerbong kereta, arus yang mengalir pada seluruh modul dibatasi oleh sel yang paling lemah. Jika hanya satu sudut panel tertutup bayangan daun atau kotoran burung, sel yang terbayangi berubah dari penghasil listrik menjadi beban pemanas (hotspot).\n\nUntuk mencegah kerusakan permanen tersebut, kotak sambungan (junction box) di balik panel memasang komponen Bypass Diode yang mengalihkan jalur arus melewati kelompok sel yang sedang tertutup bayangan.",
            'local_analogy' => 'Bayangkan saluran irigasi sawah yang terhubung seri. Jika satu petak tersumbat daun kering, air di seluruh saluran meluap dan merusak pematang. Bypass diode berperan seperti saluran pelimpah darurat (by-pass) yang mengalirkan air melewati petak tersumbat agar sawah berikutnya tetap terairi.',
            'process_steps_json' => [
                'Hotspot Termal: Sel yang tertutup bayangan menerima arus paksa dari sel lain yang terang dan berubah menjadi resistor pemanas.',
                'Aktivasi Bypass Diode: Umumnya 1 modul 60-sel dibagi menjadi 3 sub-string masing-masing 20 sel yang dilindungi 1 dioda Schottky di Junction Box.',
                'Sinergi Ventilasi & Orientasi: Pemasangan rangka aluminium berjarak 10–15 cm dari atap seng mencegah penurunan Voc akibat panas konduksi.',
            ],
            'key_takeaway' => 'Keandalan panel surya di Indonesia ditentukan oleh tiga pilar praktis: orientasi sudut khatulistiwa, celah ventilasi anti-panas, dan proteksi bayangan lewat bypass diode.',
        ]);

        $modulBattery = Module::create([
            'author_id' => $tim->id,
            'slug' => 'battery-energy-storage',
            'code' => 'EBT-02',
            'title' => 'Battery & Battery Charger — Sistem Penyimpanan Energi',
            'subtitle' => 'Arsitektur Penyimpanan Elektrokimia, Konverter MPPT vs PWM, Kurva Pengisian CC-CV, dan Manajemen SoC/DoD',
            'category' => 'Energi Terbarukan',
            'order_index' => 2,
            'status' => 'published',
            'engine_type' => 'battery_ess_3d',
            'mystery_hook' => 'Mengapa banyak proyek PLTS terpusat dan lampu jalan tenaga surya di desa mati total dalam waktu kurang dari satu tahun, padahal panel suryanya masih berfungsi normal 100%?',
            'summary' => 'Kelanjutan langsung dari Modul Sel Surya: mengupas mengapa listrik panel surya wajib melewati Solar Charge Controller, keunggulan konversi daya MPPT dibanding PWM, tahapan pengisian CC-CV, serta batas aman Depth of Discharge (DoD).',
            'roadmap_votes' => 219,
            'video_url' => '/videos/e12-01/00-opening.mp4',
            'video_mentor_name' => 'Anida — Video Pengiring Sistem Baterai & ESS',
            'video_choreography_json' => [
                [
                    'key' => 'opening',
                    'babak' => 0,
                    'role' => 'opening',
                    'video' => '/videos/e12-01/00-opening.mp4',
                    'duration' => 25,
                    'title' => 'Opening: Posyandu & Kulkas Vaksin',
                    'caption' => 'Posyandu desa butuh listrik untuk lampu dan kulkas vaksin, termasuk saat malam hari ketika matahari tak lagi bersinar. Yuk, pelajari peran sistem penyimpanan energi!',
                    'camera' => 'isometrik',
                    'focusKey' => null,
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'pwm', 'soc' => 55, 'activeLoads' => 180],
                ],
                [
                    'key' => 'babak-1',
                    'babak' => 1,
                    'role' => 'babak',
                    'video' => '/videos/e12-01/01-babak-1.mp4',
                    'duration' => 15,
                    'title' => 'Babak 1: Panen Siang & Arsitektur ESS',
                    'caption' => 'Saat siang hari, panel surya menyuplai listrik ke Posyandu melalui sistem pengendali daya. Kelebihan energi disimpan ke baterai untuk dimanfaatkan saat malam.',
                    'focusKey' => 'ess_sun_pv',
                    'cues' => [
                        ['atPct' => 0.5, 'focusKey' => 'battery_bank'],
                    ],
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'mppt', 'soc' => 45, 'activeLoads' => 120],
                ],
                [
                    'key' => 'babak-2',
                    'babak' => 2,
                    'role' => 'babak',
                    'video' => '/videos/e12-01/02-babak-2.mp4',
                    'duration' => 15,
                    'title' => 'Babak 2: Duel MPPT vs PWM',
                    'caption' => 'Beralih dari kontroler MPPT ke PWM dengan beban sekitar 180 Watt membuat arus pengisian hanya 1,5 Ampere. MPPT memanfaatkan energi panel lebih optimal.',
                    'focusKey' => 'scc_controller',
                    'cues' => [
                        ['atPct' => 0.55, 'focusKey' => 'battery_bank'],
                    ],
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'pwm', 'soc' => 52, 'activeLoads' => 180],
                ],
                [
                    'key' => 'babak-3',
                    'babak' => 3,
                    'role' => 'babak',
                    'video' => '/videos/e12-01/03-babak-3.mp4',
                    'duration' => 20,
                    'title' => 'Babak 3: Otonomi Malam & Risiko Blackout',
                    'caption' => 'Saat malam tiba dengan kapasitas tersisa 12% dan beban 320 Watt, baterai cepat terkuras sehingga lampu dan kulkas vaksin Posyandu terancam padam total.',
                    'focusKey' => 'battery_bank',
                    'cues' => [
                        ['atPct' => 0.45, 'focusKey' => 'posyandu_load'],
                    ],
                    'params' => ['timeMode' => 'malam', 'chargerType' => 'mppt', 'soc' => 12, 'activeLoads' => 320],
                ],
                [
                    'key' => 'babak-4',
                    'babak' => 4,
                    'role' => 'babak',
                    'video' => '/videos/e12-01/04-babak-4.mp4',
                    'duration' => 15,
                    'title' => 'Babak 4: Keseimbangan Mikrogrid Aman',
                    'caption' => 'Gunakan pengontrol MPPT, atur beban menjadi 140 Watt, dan jaga kapasitas baterai di 78% agar misi berhasil. Sekarang ambil alih kendali dan coba atur sendiri!',
                    'focusKey' => 'scc_controller',
                    'cues' => [
                        ['atPct' => 0.48, 'focusKey' => 'battery_bank'],
                    ],
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'mppt', 'soc' => 78, 'activeLoads' => 140],
                ],
            ],
            'simulation_config_json' => [
                'battery_ah' => 100,
                'system_voltage' => 12.8,
                'mission' => [
                    'title' => 'Misi Ketahanan Listrik Posyandu Desa',
                    'description' => 'Posyandu desa membutuhkan penyimpanan energi yang aman agar lampu belajar dan kulkas vaksin tetap menyala 10 jam di malam hari tanpa melanggar batas aman Depth of Discharge. Pilih teknologi MPPT dan pastikan kapasitas baterai (SoC) terisi minimal 75% tanpa memicu peringatan overcharge.',
                    'target_label' => 'Mode MPPT dengan SoC minimal 75%',
                    'target_value' => 75,
                ],
                'formula' => 'SoC(t) = SoC(0) + [((I_charge - I_load) * dt) / C_nominal] * 100%  |  DoD = 100% - SoC',
                'tips' => [
                    'Gunakan MPPT untuk mengonversi selisih tegangan panel (32V) menjadi arus pengisian ekstra menuju baterai 12V.',
                    'Jangan pernah menyambung panel langsung (Direct) ke baterai tanpa pengatur CC-CV karena berisiko overcharge.',
                    'Jaga Depth of Discharge harian maksimal 70%–80% agar umur siklus LiFePO4 bertahan bertahun-tahun.',
                ],
                'prompt_chips' => [
                    'Mengapa saat pengisian baterai melewati 80% (tahap CV), arus pengisiannya justru harus dikecilkan?',
                    'Lihat simulasiku sekarang, apa perbedaan efisiensi nyata antara memilih MPPT, PWM, dan Direct?',
                    'Mengapa menguras baterai hingga 0% (DoD 100%) setiap malam merusak umur siklus baterai?',
                ],
            ],
            'ai_discussion_summary_json' => [
                'intisari' => 'Diskusi membandingkan ketahanan siklus baterai VRLA dengan LiFePO4 untuk PLTS desa, serta bagaimana algoritma pengisian CC-CV mencegah kerusakan kimia pada sel baterai.',
                'perspektif_terbaik' => 'Rizky Ramadhan menganalisis bahwa pemakaian PWM pada panel 32V untuk baterai 12V membuang lebih dari 40% daya karena tegangan panel dipaksa turun tanpa kompensasi kenaikan arus.',
                'pertanyaan_pemicu' => 'Bagaimana cara menghitung kapasitas baterai (Ah) jika sebuah Posyandu desa harus tetap menyala selama dua hari hujan berturut-turut (Days of Autonomy)?',
            ],
            'last_summarized_count' => 2,
        ]);

        Chapter::create([
            'module_id' => $modulBattery->id,
            'order_index' => 1,
            'badge_label' => 'Bab 01 • Filosofi Lumbung Energi',
            'title' => 'Mengatasi Sifat Intermiten Matahari dengan Sistem Penyimpanan',
            'reading_minutes' => 4,
            'body_narrative' => "Panel surya hanya memproduksi energi pada siang hari saat sinar matahari tersedia, sementara kebutuhan vital manusia—penerangan rumah, ruang belajar, hingga pendingin vaksin Posyandu—terus berjalan di malam hari. Tanpa sistem penyimpanan energi (Energy Storage System), listrik surya tidak akan mampu menopang kemandirian desa.\n\nAudit lapangan pada proyek PLTS pedesaan menunjukkan fakta penting: sebagian besar kegagalan sistem dalam tahun pertama bukanlah kerusakan panel surya, melainkan kematian dini baterai akibat pengisian tanpa kendali dan pengosongan yang terlalu dalam.",
            'local_analogy' => 'Dalam tradisi masyarakat Sunda di Kampung Naga, hasil panen padi tidak dihabiskan seketika, melainkan disimpan secara tertib di dalam Leuit (lumbung padi adat). Solar Charge Controller adalah penjaga pintu lumbung yang memastikan hasil panen listrik siang hari masuk dengan aman tanpa merusak struktur sel baterai, dan Battery Management System (BMS) memastikan warga selalu menyisakan cadangan minimal 20% agar lumbung tidak pernah kosong total.',
            'key_takeaway' => 'Keandalan sebuah PLTS mandiri sangat ditentukan oleh manajemen pengisian (charger) dan kedisiplinan menjaga batas aman kapasitas baterai.',
        ]);

        Chapter::create([
            'module_id' => $modulBattery->id,
            'order_index' => 2,
            'badge_label' => 'Bab 02 • Teknologi Pengendali Pengisian',
            'title' => 'Membandingkan Direct Connection, PWM, dan MPPT Charge Controller',
            'reading_minutes' => 5,
            'body_narrative' => 'Sebuah panel surya 320 Wp bekerja optimal pada tegangan sekitar 32 Volt, sedangkan sistem baterai 12 Volt diisi pada kisaran 13.8 hingga 14.4 Volt. Cara kita menjembatani perbedaan tegangan inilah yang menentukan efisiensi dan keselamatan sistem.',
            'process_steps_json' => [
                'Direct Connection (Tanpa Controller — Berbahaya): Tegangan panel terus menekan baterai bahkan ketika kapasitas sudah 100%. Kondisi overcharge memicu panas berlebih, pelepasan gas, dan kerusakan permanen sel.',
                'PWM (Pulse Width Modulation): Bekerja layaknya sakelar cepat yang menarik tegangan panel jatuh menyamai tegangan baterai (dari 32V turun ke 13.5V) tanpa menaikkan arus. Kelebihan tegangan terbuang sehingga efisiensi panen energi berkurang 30% hingga 45%.',
                'MPPT (Maximum Power Point Tracking): Menggunakan konverter DC-to-DC Buck pintar. Panel dibiarkan bekerja di titik daya maksimumnya (32V × 8.5A = 272W), lalu kelebihan tegangan dikonversi menjadi tambahan arus pengisian menuju baterai (sekitar 18.5 Ampere pada 14V) dengan efisiensi 95%–98%.',
            ],
            'key_takeaway' => 'MPPT menyelamatkan kelebihan tegangan panel surya dan mengubahnya menjadi tambahan arus pengisian baterai tanpa membuang daya.',
        ]);

        Chapter::create([
            'module_id' => $modulBattery->id,
            'order_index' => 3,
            'badge_label' => 'Bab 03 • Algoritma CC-CV, SoC & DoD',
            'title' => 'Mengapa Pengisian Baterai Wajib Melalui Tahap CC-CV?',
            'reading_minutes' => 5,
            'body_narrative' => 'Mengisi baterai elektrokimia mirip seperti menuangkan air ke dalam botol berleher sempit: saat botol masih kosong kita bisa menuang dengan debit deras, namun menjelang penuh pancuran harus dikecilkan perlahan agar air tidak meluap. Prinsip inilah yang dijalankan oleh algoritma tiga tahap CC-CV.',
            'process_steps_json' => [
                'Tahap 1 — Bulk / Constant Current (SoC 0% s.d. 80%): Pengisi daya mengalirkan arus maksimum yang stabil sementara tegangan baterai naik perlahan menuju batas puncak aman (14.4V).',
                'Tahap 2 — Absorption / Constant Voltage (SoC 80% s.d. 99%): Tegangan ditahan tetap konstan di 14.4V sementara arus pengisian turun secara eksponensial agar ion tertata merata tanpa panas berlebih.',
                'Tahap 3 — Float & Batas DoD (Depth of Discharge): Saat baterai penuh 100%, tegangan diturunkan ke mode jaga (13.6V). Pada malam hari, kedalaman pengurasan (DoD = 100% - SoC) sebaiknya dibatasi maksimal 70%–80% agar umur siklus baterai bertahan bertahun-tahun.',
            ],
            'key_takeaway' => 'Menjaga SoC baterai tidak turun di bawah 20%–30% setiap malam mampu melipatgandakan umur siklus baterai.',
        ]);

        Chapter::create([
            'module_id' => $modulBattery->id,
            'order_index' => 4,
            'badge_label' => 'Bab 04 • Contoh Perhitungan Rekayasa',
            'title' => 'Menghitung Arus MPPT dan Ketahanan Baterai Posyandu (Worked Example)',
            'reading_minutes' => 5,
            'body_narrative' => 'Mari kita hitung bersama kebutuhan arus pengisian dan batas kapasitas sore hari yang harus dicapai agar layanan kesehatan desa tidak pernah padam di malam hari.',
            'worked_example_json' => [
                'formula' => 'I_mppt = (P_panel × η_mppt) / V_charge   |   DoD = (I_beban × t_malam / C_nominal) × 100%',
                'case' => 'Posyandu desa menyimpan energi dari panel 260 Watt (aktual siang hari) ke baterai LiFePO4 12V 100 Ah. Di malam hari selama 10 jam, beban lampu dan kulkas vaksin menarik arus total 5 Ampere.',
                'steps' => [
                    'Langkah 1 — Arus Pengisian MPPT vs PWM: Dengan MPPT (efisiensi 96% pada 13.8V), I_mppt = (260 × 0.96) / 13.8 = 18.1 Ampere. Bandingkan dengan PWM yang hanya meneruskan arus panel sekitar 8.1 Ampere.',
                    'Langkah 2 — Kurasan Energi Malam Hari: Muatan terpakai selama 10 jam = 5 A × 10 jam = 50 Ah. Dari kapasitas 100 Ah, baterai terkuras sebesar DoD = (50 / 100) × 100% = 50%.',
                    'Langkah 3 — Target SoC Sore Hari: Agar di pagi hari sisa energi tidak jatuh di bawah batas aman 25%, maka pada sore hari baterai wajib terisi minimal SoC = 25% + 50% = 75%.',
                ],
                'conclusion' => 'Kombinasi MPPT dan target SoC sore minimal 75% menjamin Posyandu menyala semalaman penuh sekaligus menjaga kesehatan sel baterai.',
            ],
            'key_takeaway' => 'Gunakan angka hasil perhitungan ini untuk menuntaskan Misi Ketahanan Listrik Posyandu di Studio Simulasi 3D.',
        ]);

        Chapter::create([
            'module_id' => $modulBattery->id,
            'order_index' => 5,
            'badge_label' => 'Bab 05 • C-Rate, Days of Autonomy & LCOE',
            'title' => 'Menentukan Kapasitas Bank Baterai untuk Hari Mendung & Umur Pakai Desa',
            'reading_minutes' => 4,
            'body_narrative' => "Di daerah pedesaan Indonesia yang sering mengalami hujan dua hari berturut-turut, merancang baterai hanya untuk satu malam saja membuat listrik desa padam ketika cuaca mendung. Insinyur energi terbarukan memperhitungkan Days of Autonomy (DoA) dan C-Rate pengisian aman.\n\nIstilah C-Rate menyatakan laju arus relatif terhadap kapasitas nominal (Ah). Baterai 100 Ah pada laju 0.2C aman diisi maksimal 0.2 × 100 = 20 Ampere. Selain itu, membandingkan biaya awal (CAPEX) dengan jumlah siklus hidup (LCOE per siklus) membuktikan bahwa teknologi LiFePO4 yang tahan ribuan siklus hingga DoD 80% jauh lebih hemat dalam jangka 5 tahun dibanding aki VRLA biasa.",
            'local_analogy' => 'Menghitung Days of Autonomy mirip menyiapkan cadangan beras di Leuit untuk menghadapi masa paceklik hujan 2–3 hari berturut-turut, sementara C-Rate adalah batas kecepatan mengisi gentong agar tidak meluber dan retak.',
            'process_steps_json' => [
                'Rumus Kapasitas Mandiri (Ah): C_bank = (Energi_harian_Wh × Days_of_Autonomy) / (V_sistem × DoD_maks × η_sistem).',
                'Batas Arus Aman (C-Rate): Untuk baterai 100 Ah dengan batas 0.2C–0.3C, arus dari MPPT idealnya dijaga pada rentang 18–25 Ampere.',
                'Integrasi BMS (Battery Management System): Memantau tegangan tiap sel, suhu kerja, serta memutus beban otomatis (Low Voltage Disconnect) sebelum SoC jatuh di bawah 20%.',
            ],
            'key_takeaway' => 'Merancang penyimpanan energi desa wajib memperhitungkan cadangan hari mendung (DoA), laju aman C-Rate, dan keekonomian siklus jangka panjang.',
        ]);

        Module::create([
            'author_id' => $tim->id,
            'slug' => 'coastal-wind-turbine',
            'code' => 'EBT-04',
            'title' => 'Aerodinamika Turbin Angin Pesisir Nusantara',
            'subtitle' => 'Batas Hukum Betz (59.3%), Kecepatan Angin Muson, dan Pengendalian Sudut Pitch Bilah',
            'category' => 'Energi Terbarukan',
            'order_index' => 4,
            'status' => 'coming_soon',
            'engine_type' => 'coming_soon',
            'summary' => 'Eksperimen virtual ekstraksi energi kinetik angin pesisir selatan Jawa, Sulawesi, dan Nusa Tenggara.',
            'roadmap_votes' => 139,
            'simulation_config_json' => [
                'syllabus_preview' => [
                    'Bab 01: Mengapa Daya Angin Sebanding dengan Pangkat Tiga Kecepatan (v^3)?',
                    'Bab 02: Pembuktian Batas Teoretis Hukum Betz (59.3%)',
                    'Bab 03: Gaya Angkat (Lift) vs Hambatan (Drag) pada Profil Bilah Airfoil',
                    'Bab 04: Pengendalian Sudut Pitch untuk Keamanan Badai Pesisir',
                ],
                'target_kompetensi' => 'Memahami hubungan eksponensial kecepatan angin terhadap daya poros generator.',
            ],
        ]);

        Module::create([
            'author_id' => $tim->id,
            'slug' => 'smart-microgrid-scada',
            'code' => 'EBT-05',
            'title' => 'Smart Microgrid & Pemantauan SCADA Industri',
            'subtitle' => 'Integrasi Hibrida PLTS-Baterai, Load Shedding Otomatis, dan Telemetri Real-Time',
            'category' => 'Sistem Kendali & Vokasi',
            'order_index' => 5,
            'status' => 'coming_soon',
            'engine_type' => 'coming_soon',
            'summary' => 'Sistem kendali dan akuisisi data (SCADA) berstandar vokasi untuk manajemen jaringan listrik pintar masa depan.',
            'roadmap_votes' => 187,
            'simulation_config_json' => [
                'syllabus_preview' => [
                    'Bab 01: Arsitektur Microgrid Hibrida untuk Pulau Terluar Indonesia',
                    'Bab 02: Protokol Telemetri Industri pada Sensor Arus dan Tegangan',
                    'Bab 03: Strategi Penyeimbangan Beban Puncak dan Prioritas Fasilitas Kesehatan',
                    'Bab 04: Deteksi Anomali dan Isolasi Gangguan Jaringan Otomatis',
                ],
                'target_kompetensi' => 'Selaras dengan kurikulum Training of Trainers SCADA EBT Polman Bandung.',
            ],
        ]);

        Module::create([
            'author_id' => $tim->id,
            'slug' => 'electric-mobility-drivetrain',
            'code' => 'STEM-06',
            'title' => 'E-Mobility & Konversi Motor BLDC Kendaraan Listrik',
            'subtitle' => 'Medan Magnet Putar, Inverter Tiga Fasa, dan Pengereman Regeneratif',
            'category' => 'Manufaktur & Mekatronika',
            'order_index' => 6,
            'status' => 'coming_soon',
            'engine_type' => 'coming_soon',
            'summary' => 'Menghubungkan penyimpanan baterai EBT dengan ekosistem transportasi ramah lingkungan dan rekayasa manufaktur.',
            'roadmap_votes' => 152,
            'simulation_config_json' => [
                'syllabus_preview' => [
                    'Bab 01: Prinsip Gaya Lorentz pada Motor Brushless DC (BLDC)',
                    'Bab 02: Pengaturan Torsi Tanjakan melalui Duty Cycle Inverter',
                    'Bab 03: Regenerative Braking — Mengembalikan Energi Kinetik ke Baterai',
                    'Bab 04: Analisis Efisiensi Stasiun Penukaran Baterai Tenaga Surya',
                ],
                'target_kompetensi' => 'Memahami integrasi ekosistem EBT dari pembangkit surya hingga mobilitas listrik.',
            ],
        ]);

        Module::create([
            'author_id' => $tim->id,
            'slug' => 'applied-math-financial-rates',
            'code' => 'MTK-01',
            'title' => 'Logika Laju Perubahan & Bunga Majemuk Kontekstual',
            'subtitle' => 'Dari Manajemen Arus Kas Warung Desa hingga Pemodelan Pertumbuhan Eksponensial',
            'category' => 'Matematika Terapan',
            'order_index' => 7,
            'status' => 'coming_soon',
            'engine_type' => 'coming_soon',
            'summary' => 'Membuktikan bahwa aljabar, fungsi eksponen, dan laju perubahan sangat dekat dengan keputusan finansial sehari-hari masyarakat.',
            'roadmap_votes' => 176,
            'simulation_config_json' => [
                'syllabus_preview' => [
                    'Bab 01: Mengapa Laju Perubahan Linear Berbeda Drastis dari Pertumbuhan Majemuk?',
                    'Bab 02: Simulasi Arus Kas Harian dan Titik Impas Usaha Mikro Desa',
                    'Bab 03: Membaca Grafik Eksponensial pada Pinjaman vs Tabungan Jangka Panjang',
                    'Bab 04: Optimasi Alokasi Biaya Energi & Investasi Peralatan Produktif',
                ],
                'target_kompetensi' => 'Menghubungkan penalaran aljabar dan fungsi matematis dengan literasi finansial praktis (mendukung perbaikan literasi numerasi PISA Indonesia).',
            ],
        ]);

        $solarQuestions = [
            [
                'order_index' => 1,
                'topic_index' => 2,
                'question_text' => 'Pada siang hari yang terik di Bandung, suhu permukaan panel surya meningkat dari 25°C menjadi 60°C sementara intensitas cahaya matahari (Irradiance) tetap 1000 W/m2. Apa yang terjadi pada tegangan (Voc) dan daya keluaran panel surya?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Tegangan dan daya keluaran meningkat pesat karena panel menerima tambahan energi panas.', 'misconception_tag' => 'TEMP_PARADOX', 'misconception_title' => 'Paradoks Panas: Mengira suhu panas menaikkan tegangan sel fotovoltaik'],
                    ['key' => 'B', 'text' => 'Tegangan (Voc) dan daya maksimum menurun karena kenaikan suhu menyempitkan celah pita energi semikonduktor silikon.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'C', 'text' => 'Tegangan dan arus tetap konstan selama nilai Irradiance tidak berubah dari 1000 W/m2.', 'misconception_tag' => 'TEMP_IGNORE', 'misconception_title' => 'Independensi Termal: Mengabaikan koefisien penurunan suhu silikon'],
                    ['key' => 'D', 'text' => 'Arus hubung singkat (Isc) jatuh hingga mendekati nol akibat pemuaian kaca panel.', 'misconception_tag' => 'ISC_THERMAL_CONFUSION', 'misconception_title' => 'Tertukar antara karakteristik arus Isc dan tegangan Voc terhadap suhu'],
                ],
                'correct_option' => 'B',
                'scientific_explanation' => 'Sel surya bekerja berdasarkan foton cahaya, bukan panas termal. Kenaikan suhu di atas 25°C menurunkan tegangan Voc sekitar 0.38%–0.45% per °C sehingga daya total berkurang.',
            ],
            [
                'order_index' => 2,
                'topic_index' => 2,
                'question_text' => 'Ketika awan tebal melintas sehingga Irradiance turun dari 1000 W/m2 menjadi 400 W/m2 pada suhu konstan, besaran manakah pada kurva I-V yang turun secara paling proporsional?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Arus listrik (Isc dan Imp) turun secara proporsional mengikuti berkurangnya jumlah foton yang menumbuk sel.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'B', 'text' => 'Tegangan Voc turun drastis menjadi 40% dari tegangan semula sementara arusnya tetap tinggi.', 'misconception_tag' => 'VOC_IRRADIANCE_LINEAR', 'misconception_title' => 'Linearitas Tegangan: Mengira Voc berbanding lurus dengan intensitas cahaya'],
                    ['key' => 'C', 'text' => 'Hambatan dalam silikon menghilang sehingga arus melonjak naik.', 'misconception_tag' => 'RESISTANCE_INVERSION', 'misconception_title' => 'Kesalahan memahami hubungan fluks foton dengan pembawa muatan bebas'],
                    ['key' => 'D', 'text' => 'Baik tegangan maupun arus tidak berubah selama sudut kemiringan panel tetap.', 'misconception_tag' => 'ANGLE_ONLY_BIAS', 'misconception_title' => 'Mengira daya panel hanya ditentukan sudut mekanis tanpa Irradiance'],
                ],
                'correct_option' => 'A',
                'scientific_explanation' => 'Jumlah elektron bebas yang tereksitasi sebanding dengan fluks foton (Irradiance). Karena itu arus Isc turun linear mengikuti intensitas cahaya, sedangkan Voc hanya berubah sedikit secara logaritmik.',
            ],
            [
                'order_index' => 3,
                'topic_index' => 2,
                'question_text' => 'Apa tujuan utama pencarian Titik Daya Maksimum (Maximum Power Point / MPP) pada kurva karakteristik I-V panel surya?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Menahan panel agar selalu bekerja pada tegangan tertinggi (Voc) walaupun arusnya nol.', 'misconception_tag' => 'MPP_IS_VOC', 'misconception_title' => 'Mengira daya maksimum terjadi pada tegangan rangkaian terbuka (Voc)'],
                    ['key' => 'B', 'text' => 'Menahan panel bekerja pada arus hubung singkat (Isc) maksimum.', 'misconception_tag' => 'MPP_IS_ISC', 'misconception_title' => 'Mengira daya maksimum terjadi saat arus hubung singkat (V = 0)'],
                    ['key' => 'C', 'text' => 'Menemukan kombinasi tegangan (Vmp) dan arus (Imp) pada lutut kurva yang menghasilkan perkalian daya Watt terbesar.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'D', 'text' => 'Memperbesar luas penampang fisik sel silikon saat cuaca mendung.', 'misconception_tag' => 'PHYSICAL_SCALING', 'misconception_title' => 'Salah memahami fungsi pencocokan impedansi elektronik MPPT'],
                ],
                'correct_option' => 'C',
                'scientific_explanation' => 'Pada titik Voc (I = 0) dan titik Isc (V = 0), daya listrik sama dengan nol. Daya maksimum berada tepat di titik lutut kurva (Vmp × Imp).',
            ],
            [
                'order_index' => 4,
                'topic_index' => 4,
                'question_text' => 'Mengapa satu daun kering yang menutupi hanya 1 sel dari 60 sel surya tersusun seri dapat menurunkan daya modul secara drastis, dan komponen apa yang melindunginya?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Tidak berpengaruh, 59 sel lain tetap menyalurkan 98% daya tanpa gangguan.', 'misconception_tag' => 'SHADING_LINEAR_MYTH', 'misconception_title' => 'Mengira bayangan pada 1 sel hanya mengurangi daya sebesar 1/60 secara linear'],
                    ['key' => 'B', 'text' => 'Sel yang terbayangi menghambat arus seluruh rangkaian seri sehingga memicu panas (hotspot), sehingga Bypass Diode di Junction Box mengalihkan arus melewati sub-string tersebut.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'C', 'text' => 'Karena seluruh kaca panel langsung retak oleh bayangan daun.', 'misconception_tag' => 'GLASS_THERMAL_MYTH', 'misconception_title' => 'Salah memahami efek listrik seri pada partial shading'],
                    ['key' => 'D', 'text' => 'Tegangan Voc naik dua kali lipat dan memutus kabel inverter.', 'misconception_tag' => 'SHADING_VOC_SPIKE', 'misconception_title' => 'Mengira bayangan menaikkan tegangan rangkaian terbuka'],
                ],
                'correct_option' => 'B',
                'scientific_explanation' => 'Dalam rangkaian seri, arus seluruh sel dibatasi oleh sel dengan iluminasi terendah. Bypass diode memotong jalur sub-string yang terbayangi agar tidak menjadi hotspot dan mempertahankan sisa produksi modul.',
            ],
        ];

        foreach ($solarQuestions as $q) {
            DiagnosticQuestion::create(array_merge($q, ['module_id' => $modulSolar->id]));
        }

        $batteryQuestions = [
            [
                'order_index' => 1,
                'topic_index' => 1,
                'question_text' => 'Mengapa menghubungkan panel surya (Vmp 18V–36V) langsung ke baterai 12V tanpa Solar Charge Controller sangat berbahaya?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Tanpa regulasi CC-CV dan pemutus tegangan, baterai mengalami overcharging, panas berlebih, hingga kerusakan sel permanen ketika SoC mencapai 100%.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'B', 'text' => 'Tidak berbahaya, sambungan langsung justru paling efisien karena tanpa komponen perantara.', 'misconception_tag' => 'DIRECT_CONNECT_OVERCHARGE', 'misconception_title' => 'Bahaya Direct Charging: Mengabaikan risiko overvoltage dan overcharging baterai'],
                    ['key' => 'C', 'text' => 'Karena panel surya menghasilkan listrik AC sementara baterai membutuhkan DC.', 'misconception_tag' => 'SOLAR_AC_CONFUSION', 'misconception_title' => 'Tertukar Jenis Arus: Mengira panel surya menghasilkan arus bolak-balik (AC)'],
                    ['key' => 'D', 'text' => 'Karena baterai hanya dapat diisi pada malam hari saat suhu dingin.', 'misconception_tag' => 'NIGHT_CHARGE_MYTH', 'misconception_title' => 'Salah memahami siklus pengisian energi fotovoltaik'],
                ],
                'correct_option' => 'A',
                'scientific_explanation' => 'Baterai memiliki batas tegangan aman pengisian (sekitar 14.4V untuk sistem 12V). Tanpa kendali CC-CV, tegangan panel terus memaksa arus masuk saat baterai jenuh sehingga memicu kerusakan sel.',
            ],
            [
                'order_index' => 2,
                'topic_index' => 2,
                'question_text' => 'Pada metode pengisian CC-CV, apa yang dilakukan pengendali pengisian saat State of Charge (SoC) baterai sudah melewati 80% (tahap Absorption / CV)?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Melipatgandakan arus sebesar-besarnya agar sisa 20% kapasitas penuh seketika.', 'misconception_tag' => 'CV_HIGH_CURRENT', 'misconception_title' => 'Fase Akhir Pengisian: Mengira arus diperbesar saat baterai hampir penuh'],
                    ['key' => 'B', 'text' => 'Menahan tegangan tetap konstan pada batas aman sembari menurunkan arus secara bertahap agar elektroda tidak rusak.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'C', 'text' => 'Membalikkan kutub positif dan negatif untuk mendinginkan baterai.', 'misconception_tag' => 'POLARITY_REVERSAL', 'misconception_title' => 'Kesalahan konsep polaritas rangkaian elektrokimia'],
                    ['key' => 'D', 'text' => 'Memutus tegangan menjadi 0 Volt sejak SoC 80% sehingga baterai tidak pernah bisa penuh.', 'misconception_tag' => 'CV_EARLY_CUTOFF', 'misconception_title' => 'Mengira tahap Absorption langsung memutus pengisian total'],
                ],
                'correct_option' => 'B',
                'scientific_explanation' => 'Tahap Constant Voltage menjaga tegangan pada batas puncak aman sementara arus mengecil perlahan hingga sel terisi penuh tanpa stres termal.',
            ],
            [
                'order_index' => 3,
                'topic_index' => 2,
                'question_text' => 'Jika baterai PLTS Posyandu 100 Ah dikuras rutin hingga tersisa SoC 10% (DoD = 90%) setiap malam dibanding dijaga pada SoC minimal 30% (DoD = 70%), apa dampak jangka panjangnya?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Baterai makin awet karena seluruh muatannya dikosongkan tuntas setiap hari.', 'misconception_tag' => 'DOD_100_MYTH', 'misconception_title' => 'Mitos Pengosongan Penuh: Mengira baterai PLTS awet bila dikuras hingga DoD > 90%'],
                    ['key' => 'B', 'text' => 'Umur siklus (Cycle Life) menyusut drastis akibat degradasi elektrokimia berat pada elektroda saat deep discharge berulang.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'C', 'text' => 'Kapasitas nominal baterai bertambah menjadi 200 Ah secara otomatis.', 'misconception_tag' => 'CAPACITY_GROWTH_MYTH', 'misconception_title' => 'Kesalahan konsep konservasi kapasitas elektrokimia'],
                    ['key' => 'D', 'text' => 'Depth of Discharge sama sekali tidak berpengaruh terhadap umur baterai.', 'misconception_tag' => 'DOD_NO_EFFECT', 'misconception_title' => 'Mengabaikan kurva hubungan DoD dengan Cycle Life baterai'],
                ],
                'correct_option' => 'B',
                'scientific_explanation' => 'Semakin dalam DoD harian, semakin cepat degradasi material aktif elektroda. Membatasi DoD di bawah 70%–80% menjaga umur siklus jauh lebih panjang.',
            ],
            [
                'order_index' => 4,
                'topic_index' => 4,
                'question_text' => 'Sebuah baterai LiFePO4 12.8V 100 Ah memiliki batas rekomendasi pengisian aman 0.2C. Berapakah arus pengisian maksimum dari MPPT yang disarankan?',
                'options_json' => [
                    ['key' => 'A', 'text' => '2 Ampere agar baterai tetap dingin.', 'misconception_tag' => 'CRATE_FACTOR_10X_LOW', 'misconception_title' => 'Salah menggeser koma desimal saat mengalikan C-Rate dengan kapasitas Ah'],
                    ['key' => 'B', 'text' => '20 Ampere (0.2 × 100 Ah), sesuai definisi laju C-Rate terhadap kapasitas nominal baterai.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'C', 'text' => '200 Ampere karena harus mengisi penuh dalam 30 menit.', 'misconception_tag' => 'CRATE_OVER_LIMIT', 'misconception_title' => 'Mengira laju 0.2C lebih besar daripada kapasitas nominal 1C'],
                    ['key' => 'D', 'text' => '12.8 Ampere mengikuti nilai tegangan sistem baterai.', 'misconception_tag' => 'VOLT_AS_CRATE', 'misconception_title' => 'Tertukar antara satuan tegangan (Volt) dan kapasitas muatan (Ah)'],
                ],
                'correct_option' => 'B',
                'scientific_explanation' => 'Laju 1C setara dengan arus sebesar angka kapasitas Ah dalam 1 jam (100 A). Jadi 0.2C berarti 0.2 × 100 Ah = 20 Ampere.',
            ],
        ];

        foreach ($batteryQuestions as $q) {
            DiagnosticQuestion::create(array_merge($q, ['module_id' => $modulBattery->id]));
        }

        return [$modulSolar, $modulBattery];
    }

    /** Tema Balai Karsa berlaku untuk semua rumpun STEM. */
    private function seedForumCategories(): array
    {
        $rows = [
            'konsep' => ['tanya-konsep', 'Tanya konsep', 'Bagian materi yang belum jelas, dari modul mana pun.', '#123F30'],
            'soal' => ['latihan-soal', 'Latihan dan soal', 'Membahas soal latihan, ujian, atau PR. Tulis langkah yang sudah kamu coba.', '#3B8EC9'],
            'proyek' => ['proyek-percobaan', 'Proyek dan percobaan', 'Berbagi percobaan, rangkaian, kode, atau proyek STEM yang sedang dikerjakan.', '#398B60'],
            'belajar' => ['cara-belajar', 'Cara belajar', 'Mengatur waktu, mengatasi buntu, dan menjaga semangat belajar.', '#B88900'],
        ];

        $cats = [];
        $i = 0;
        foreach ($rows as $key => [$slug, $name, $desc, $hex]) {
            $cats[$key] = ForumCategory::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'description' => $desc, 'accent_hex' => $hex, 'order_index' => ++$i,
            ]);
        }

        return $cats;
    }

    /** Contoh komunitas untuk pengembangan dan demo lokal. Lihat catatan di run(). */
    private function seedSamples(Module $modulSolar, Module $modulBattery, array $cats, User $tim): void
    {
        $password = Hash::make('nyakola2026');

        $siswaBaru = User::create([
            'name' => 'Galih Pratama',
            'email' => 'siswa.baru@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMKN 1 Majalengka',
            'avatar_code' => 'raka-komodo',
            'is_demo' => true,
            'cognitive_profile_json' => [
                'prior_exposure' => 'pemula_murni',
                'math_comfort' => 'worked_example',
                'learning_goal' => 'konsep_dasar',
                'auto_tour' => true,
            ],
        ]);

        $siswaAktif = User::create([
            'name' => 'Nadia Suryani',
            'email' => 'siswa.aktif@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 1 Sumedang',
            'grade' => 11,
            'focus_strand' => 'engineering',
            'onboarded_at' => now()->subDays(12),
            'avatar_code' => 'bara-badak',
            'is_demo' => true,
            'cognitive_profile_json' => [
                'prior_exposure' => 'pernah_teori',
                'math_comfort' => 'tantangan_rumus',
                'learning_goal' => 'proyek_vokasi',
                'auto_tour' => false,
            ],
        ]);

        $mentor = User::create([
            'name' => 'Ir. Hendra Wijaya, M.T.',
            'email' => 'mentor.ebt@nyakola.id',
            'password' => $password,
            'role' => 'mentor',
            'institution' => 'Polman Bandung — Pusat EBT RESD',
            'avatar_code' => 'aru-cendrawasih',
            'is_demo' => true,
        ]);

        $peer1 = User::create([
            'name' => 'Rizky Ramadhan',
            'email' => 'rizky@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 3 Bandung',
            'grade' => 10,
            'onboarded_at' => now()->subDays(20),
            'avatar_code' => 'raka-komodo',
            'is_demo' => false,
        ]);

        $peer2 = User::create([
            'name' => 'Siti Nurbaya Putri',
            'email' => 'siti@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMKN 2 Bandung',
            'grade' => 12,
            'onboarded_at' => now()->subDays(30),
            'avatar_code' => 'aru-cendrawasih',
            'is_demo' => false,
        ]);

        $modulMikrohidro = Module::create([
            'author_id' => $mentor->id,
            'slug' => 'mikrohidro-pltmh-desa',
            'code' => 'EBT-03',
            'title' => 'Mikrohidro (PLTMH) — Konversi Energi Fluida Sungai Desa',
            'subtitle' => 'Contoh Modul Buatan Mentor dengan Interactive Diagram Hotspot & Kalkulator Fisika Dinamis Tanpa Koding',
            'category' => 'Energi Terbarukan',
            'order_index' => 3,
            'status' => 'pending_review',
            'engine_type' => 'interactive_diagram',
            'mystery_hook' => 'Mengapa aliran sungai kecil di pegunungan Jawa Barat yang curam justru bisa menghasilkan listrik lebih besar dibanding sungai besar di dataran rendah?',
            'summary' => 'Modul yang disusun langsung oleh Mentor EBT melalui Studio Pembuat Modul Nyakola untuk memodelkan daya pembangkit listrik tenaga mikrohidro dari debit air (Q) dan tinggi jatuhan (Head).',
            'roadmap_votes' => 164,
            'video_mentor_name' => 'Ir. Hendra Wijaya — Pengantar PLTMH',
            'simulation_config_json' => [
                'diagram_style' => 'microhydro_schematic',
                'inputs' => [
                    ['key' => 'Q', 'label' => 'Debit Aliran Sungai (Q)', 'unit' => 'L/detik', 'min' => 10, 'max' => 250, 'step' => 5, 'default' => 85],
                    ['key' => 'H', 'label' => 'Tinggi Jatuhan Efektif (Head)', 'unit' => 'meter', 'min' => 2, 'max' => 45, 'step' => 1, 'default' => 14],
                    ['key' => 'eff', 'label' => 'Efisiensi Turbin Crossflow', 'unit' => '%', 'min' => 45, 'max' => 85, 'step' => 1, 'default' => 74],
                ],
                'outputs' => [
                    ['key' => 'P', 'label' => 'Daya Listrik Generator', 'unit' => 'Watt', 'formula' => '9.81 * Q * H * (eff / 100)'],
                    ['key' => 'E', 'label' => 'Produksi Energi Harian', 'unit' => 'kWh/hari', 'formula' => '(9.81 * Q * H * (eff / 100) * 24) / 1000'],
                ],
                'hotspots' => [
                    ['x' => 18, 'y' => 28, 'title' => 'Bak Penenang (Forebay)', 'desc' => 'Mengendapkan pasir dan mengatur kestabilan tekanan sebelum air masuk ke pipa pesat.'],
                    ['x' => 48, 'y' => 54, 'title' => 'Pipa Pesat (Penstock)', 'desc' => 'Menyalurkan air dari ketinggian Head (H) sehingga energi potensial berubah menjadi tekanan kinetik tinggi.'],
                    ['x' => 76, 'y' => 72, 'title' => 'Turbin Crossflow & Generator', 'desc' => 'Mengubah tumbukan jet air menjadi torsi mekanis untuk memutar generator listrik 50 Hz.'],
                ],
                'mission' => [
                    'title' => 'Misi Elektrifikasi 15 Rumah Dusun Pegunungan',
                    'description' => 'Atur kombinasi Debit Sungai (Q), Tinggi Jatuhan (H), dan Efisiensi Turbin hingga generator menghasilkan daya minimal 12.000 Watt (12 kW).',
                    'target_output' => 'P',
                    'target_value' => 12000,
                ],
                'prompt_chips' => [
                    'Mengapa menambah tinggi jatuhan (Head) sering kali lebih hemat biaya dibanding memperbesar saluran debit?',
                    'Apa peran Electronic Load Controller (ELC) pada PLTMH ketika warga mematikan lampu di siang hari?',
                ],
            ],
        ]);

        Chapter::create([
            'module_id' => $modulMikrohidro->id,
            'order_index' => 1,
            'badge_label' => 'Bab 01 • Hidrologi Pegunungan Nusantara',
            'title' => 'Prinsip Run-of-River: Listrik Mandiri Tanpa Bendungan Raksasa',
            'reading_minutes' => 4,
            'body_narrative' => 'Berbeda dari PLTA raksasa yang menenggelamkan lembah, Pembangkit Listrik Tenaga Mikrohidro (PLTMH) menggunakan skema aliran langsung (run-of-river). Sebagian kecil aliran sungai dialihkan melalui saluran pembawa menuju bak penenang, lalu dijatuhkan melalui pipa pesat (penstock) menuju turbin sebelum airnya dikembalikan sepenuhnya ke sungai.',
            'local_analogy' => 'Layaknya kincir bambu tradisional di parit pesawahan yang berputar terus-menerus 24 jam tanpa bahan bakar, PLTMH mengoptimalkan beda ketinggian bukit agar pancuran air memiliki tekanan kuat.',
            'key_takeaway' => 'Daya mikrohidro bergantung pada hasil kali Debit (Q) dan Tinggi Jatuhan (H) dengan persamaan P = 9.81 × Q × H × η.',
        ]);

        UserModuleProgress::create([
            'user_id' => $siswaAktif->id,
            'module_id' => $modulSolar->id,
            'last_chapter_order' => 5,
            'pre_score' => 67,
            'post_score' => 100,
            'cbm_mastery_index' => 94.0,
            'mastery_level' => 'nyakola_tuntas',
            'mission_completed' => true,
            'last_simulation_state_json' => ['tiltAngle' => 18, 'sunHour' => 11.5, 'irradiance' => 940, 'temperature' => 31, 'powerOutput' => 284],
            'detected_misconceptions_json' => [],
            'time_spent_seconds' => 1480,
        ]);

        UserModuleProgress::create([
            'user_id' => $siswaAktif->id,
            'module_id' => $modulBattery->id,
            'last_chapter_order' => 2,
            'pre_score' => 67,
            'post_score' => null,
            'cbm_mastery_index' => 68.5,
            'mastery_level' => 'paham_rentan',
            'mission_completed' => false,
            'last_simulation_state_json' => ['timeMode' => 'day', 'chargerType' => 'mppt', 'soc' => 64, 'activeLoads' => 2],
            'detected_misconceptions_json' => ['DOD_100_MYTH'],
            'time_spent_seconds' => 860,
        ]);

        $solarQ1 = DiagnosticQuestion::where('module_id', $modulSolar->id)->where('order_index', 1)->first();
        $solarQ2 = DiagnosticQuestion::where('module_id', $modulSolar->id)->where('order_index', 2)->first();
        $battQ1 = DiagnosticQuestion::where('module_id', $modulBattery->id)->where('order_index', 1)->first();
        $battQ3 = DiagnosticQuestion::where('module_id', $modulBattery->id)->where('order_index', 3)->first();

        UserQuestionAttempt::create([
            'user_id' => $siswaAktif->id,
            'module_id' => $modulSolar->id,
            'diagnostic_question_id' => $solarQ1->id,
            'phase' => 'post',
            'selected_option' => 'B',
            'is_correct' => true,
            'confidence_level' => 'high',
            'cbm_quadrant' => 'mastery',
        ]);

        UserQuestionAttempt::create([
            'user_id' => $peer1->id,
            'module_id' => $modulSolar->id,
            'diagnostic_question_id' => $solarQ1->id,
            'phase' => 'pre',
            'selected_option' => 'A',
            'is_correct' => false,
            'confidence_level' => 'high',
            'cbm_quadrant' => 'critical_misconception',
            'misconception_tag' => 'TEMP_PARADOX',
            'misconception_title' => 'Paradoks Panas: Mengira suhu panas menaikkan tegangan sel fotovoltaik',
        ]);

        UserQuestionAttempt::create([
            'user_id' => $peer2->id,
            'module_id' => $modulSolar->id,
            'diagnostic_question_id' => $solarQ1->id,
            'phase' => 'pre',
            'selected_option' => 'A',
            'is_correct' => false,
            'confidence_level' => 'high',
            'cbm_quadrant' => 'critical_misconception',
            'misconception_tag' => 'TEMP_PARADOX',
            'misconception_title' => 'Paradoks Panas: Mengira suhu panas menaikkan tegangan sel fotovoltaik',
        ]);

        UserQuestionAttempt::create([
            'user_id' => $peer1->id,
            'module_id' => $modulSolar->id,
            'diagnostic_question_id' => $solarQ2->id,
            'phase' => 'pre',
            'selected_option' => 'B',
            'is_correct' => false,
            'confidence_level' => 'medium',
            'cbm_quadrant' => 'knowledge_gap',
            'misconception_tag' => 'VOC_IRRADIANCE_LINEAR',
            'misconception_title' => 'Linearitas Tegangan: Mengira Voc berbanding lurus dengan intensitas cahaya',
        ]);

        UserQuestionAttempt::create([
            'user_id' => $siswaAktif->id,
            'module_id' => $modulBattery->id,
            'diagnostic_question_id' => $battQ3->id,
            'phase' => 'pre',
            'selected_option' => 'A',
            'is_correct' => false,
            'confidence_level' => 'high',
            'cbm_quadrant' => 'critical_misconception',
            'misconception_tag' => 'DOD_100_MYTH',
            'misconception_title' => 'Mitos Pengosongan Penuh: Mengira baterai PLTS awet bila dikuras hingga DoD > 90%',
        ]);

        UserQuestionAttempt::create([
            'user_id' => $peer2->id,
            'module_id' => $modulBattery->id,
            'diagnostic_question_id' => $battQ1->id,
            'phase' => 'pre',
            'selected_option' => 'B',
            'is_correct' => false,
            'confidence_level' => 'high',
            'cbm_quadrant' => 'critical_misconception',
            'misconception_tag' => 'DIRECT_CONNECT_OVERCHARGE',
            'misconception_title' => 'Bahaya Direct Charging: Mengabaikan risiko overvoltage dan overcharging baterai',
        ]);

        $disc1 = Discussion::create([
            'module_id' => $modulSolar->id,
            'user_id' => $siswaAktif->id,
            'body' => 'Setelah mempelajari Bab 3 dan 4 lalu mencoba studio 3D, aku baru mengerti kenapa PLTS di atap bengkel dayanya turun tiap pukul 13.00. Panel dipasang rapat ke atap seng tanpa celah angin sehingga suhunya tembus 62 derajat Celsius dan Voc-nya turun sekitar 15 persen.',
            'is_mentor_verified' => true,
            'upvotes' => 14,
        ]);

        Discussion::create([
            'module_id' => $modulSolar->id,
            'user_id' => $mentor->id,
            'parent_id' => $disc1->id,
            'body' => 'Pengamatan lapangan yang sangat presisi, Nadia. Pada praktik pemasangan yang baik, panel diberi celah udara (air gap) minimal 10 sampai 15 cm di bawah modul agar konveksi angin menjaga suhu sel tetap stabil.',
            'is_mentor_verified' => true,
            'upvotes' => 19,
        ]);

        Discussion::create([
            'module_id' => $modulSolar->id,
            'user_id' => $peer1->id,
            'body' => 'Untuk wilayah Jawa Barat yang dekat khatulistiwa, sudut kemiringan 10 sampai 15 derajat berarti bukan sekadar menangkap sinar matahari, tapi juga membantu air hujan membersihkan debu kaca ya?',
            'is_mentor_verified' => false,
            'upvotes' => 8,
        ]);

        $discBatt = Discussion::create([
            'module_id' => $modulBattery->id,
            'user_id' => $peer1->id,
            'body' => 'Di simulasi Modul 2 tadi sangat terasa perbedaannya: saat kupilih mode PWM pada panel 320 Wp, arus masuk ke baterai jauh lebih kecil dibanding mode MPPT. Apakah itu karena PWM memotong tegangan tanpa menaikkan arus?',
            'is_mentor_verified' => true,
            'upvotes' => 11,
        ]);

        Discussion::create([
            'module_id' => $modulBattery->id,
            'user_id' => $siswaAktif->id,
            'parent_id' => $discBatt->id,
            'body' => 'Benar sekali, Rizky. MPPT memiliki rangkaian DC-to-DC Buck yang mengonversi selisih tegangan (Vmp - Vbat) menjadi tambahan arus pengisian sehingga daya panel tidak terbuang sia-sia.',
            'is_mentor_verified' => true,
            'upvotes' => 9,
        ]);

        $t1 = ForumThread::create([
            'forum_category_id' => $cats['proyek']->id,
            'user_id' => $siswaAktif->id,
            'slug' => 'perbandingan-baterai-lifepo4-vs-vrla-untuk-plts-desa',
            'title' => 'Perbandingan Baterai LiFePO4 vs VRLA Gel untuk Proyek PLTS Posyandu Desa',
            'body' => 'Halo rekan-rekan Balai Karsa, tim kami sedang merancang purwarupa PLTS 300 Wp untuk penerangan balai warga. Secara anggaran awal, baterai VRLA 100 Ah memang lebih murah dibanding LiFePO4. Namun melihat simulasi Depth of Discharge di Modul 02, VRLA hanya disarankan DoD 50% sedangkan LiFePO4 bisa aman di DoD 80% dengan ribuan siklus. Menurut rekan-rekan dan Bapak/Ibu Mentor, untuk jangka waktu 3 tahun mana yang sebenarnya lebih hemat?',
            'is_pinned' => true,
            'is_solved' => true,
            'views_count' => 84,
            'upvotes' => 16,
            'ai_summary_text' => 'Diskusi menyimpulkan bahwa meski biaya awal VRLA lebih rendah, LiFePO4 lebih ekonomis untuk penggunaan di atas 2 tahun karena ketahanan DoD 80% dan jumlah siklus yang 4 hingga 5 kali lebih panjang.',
            'cover_path' => 'images/nyakola/footer-eco-nusantara.webp',
            'module_id' => $modulBattery->id,
        ]);

        ForumReply::create([
            'forum_thread_id' => $t1->id,
            'user_id' => $mentor->id,
            'body' => 'Pertanyaan kalkulasi teknik yang sangat baik, Nadia. Gunakan indikator LCOE (Levelized Cost of Energy) per siklus. VRLA umumnya perlu diganti tiap 1.5 tahun di iklim tropis Indonesia, sedangkan LiFePO4 dengan BMS yang baik bertahan 5 hingga 8 tahun. Jadi untuk layanan vital seperti Posyandu, LiFePO4 jauh lebih berkelanjutan.',
            'is_best_answer' => true,
            'is_mentor_verified' => true,
            'upvotes' => 14,
        ]);

        $t2 = ForumThread::create([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $peer1->id,
            'slug' => 'cara-mudah-memahami-c-rate-pada-spesifikasi-baterai',
            'module_id' => $modulBattery->id,
            'title' => 'Bagaimana Cara Mudah Memahami Istilah C-Rate (0.2C, 0.5C, 1C) pada Baterai?',
            'body' => 'Saat membaca datasheet baterai di Modul 02, aku sering melihat rekomendasi pengisian maksimal 0.2C atau 0.5C. Cara menghitungnya dalam satuan Ampere bagaimana ya supaya tidak salah memilih arus MPPT?',
            'is_solved' => true,
            'views_count' => 52,
            'upvotes' => 9,
        ]);

        ForumReply::create([
            'forum_thread_id' => $t2->id,
            'user_id' => $siswaAktif->id,
            'body' => 'Gampang kok Rizky: huruf C itu mewakili kapasitas nominal Ah baterai. Jadi untuk baterai 100 Ah, laju 1C artinya 100 Ampere (penuh/habis dalam 1 jam). Kalau spesifikasi menyarankan arus pengisian aman 0.2C, berarti tinggal kalikan 0.2 × 100 Ah = 20 Ampere maksimal.',
            'is_best_answer' => true,
            'is_mentor_verified' => true,
            'upvotes' => 12,
        ]);

        ForumThread::create([
            'forum_category_id' => $cats['belajar']->id,
            'user_id' => $peer2->id,
            'slug' => 'cara-membagi-waktu-belajar-dengan-pr-sekolah',
            'title' => 'Bagaimana cara kalian membagi waktu belajar dengan PR sekolah?',
            'body' => 'Pulang sekolah sering sudah capek, lalu masih ada PR. Aku ingin tetap belajar sedikit setiap hari di sini, tapi sering lupa atau malas. Teman-teman biasanya belajar jam berapa dan berapa lama?',
            'views_count' => 41,
            'upvotes' => 11,
        ]);

        ForumThread::create([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $siswaBaru->id,
            'slug' => 'kenapa-penumpang-terdorong-ke-depan-saat-angkot-mengerem',
            'title' => 'Kenapa penumpang terdorong ke depan saat angkot mengerem mendadak?',
            'body' => 'Di topik pertama Hukum Newton dijelaskan soal kelembaman. Tapi aku masih bingung: kan tidak ada yang mendorong penumpang ke depan, kenapa badan kita tetap maju? Apakah ada gaya ke depan yang muncul saat mengerem?',
            'views_count' => 29,
            'upvotes' => 13,
        ]);

        AiChatLog::create([
            'user_id' => $siswaAktif->id,
            'module_id' => $modulSolar->id,
            'role' => 'user',
            'message' => 'Bara, saat suhu panel surya di simulasiku naik ke 65 derajat Celsius, kenapa daya Watt-nya turun padahal mataharinya cerah 950 W/m2?',
            'simulation_snapshot_json' => ['tiltAngle' => 18, 'irradiance' => 950, 'temperature' => 65, 'powerOutput' => 242],
        ]);

        AiChatLog::create([
            'user_id' => $siswaAktif->id,
            'module_id' => $modulSolar->id,
            'role' => 'assistant',
            'message' => 'Pertanyaan yang jeli, Nadia. Coba perhatikan nilai tegangan Voc di meteran simulasimu ketika suhu digeser dari 25 ke 65 derajat Celsius. Panas berlebih menyempitkan celah pita silikon sehingga tegangan turun sekitar 0.42% tiap derajat. Jika tegangannya menyusut sementara arusnya relatif tetap, apa pengaruhnya terhadap hasil kali P = V × I?',
            'simulation_snapshot_json' => ['tiltAngle' => 18, 'irradiance' => 950, 'temperature' => 65, 'powerOutput' => 242],
        ]);

        ActivityLog::create([
            'user_id' => $mentor->id,
            'actor_name' => $mentor->name,
            'actor_role' => 'mentor',
            'action' => 'module.submitted',
            'target_type' => 'Module',
            'target_id' => $modulMikrohidro->id,
            'description' => 'Mengajukan draf modul baru EBT-03 (Mikrohidro PLTMH) lengkap dengan skema interaktif dan rumus fisika untuk ditinjau Admin.',
            'ip_address' => '127.0.0.1',
        ]);

        ActivityLog::create([
            'user_id' => $mentor->id,
            'actor_name' => $mentor->name,
            'actor_role' => 'mentor',
            'action' => 'discussion.verified',
            'target_type' => 'Discussion',
            'target_id' => $disc1->id,
            'description' => 'Memverifikasi akurasi ilmiah argumen Nadia Suryani tentang efek celah ventilasi atap PLTS pada Modul EBT-01.',
            'ip_address' => '127.0.0.1',
        ]);

        EmailLog::create([
            'user_id' => $siswaAktif->id,
            'recipient_email' => $siswaAktif->email,
            'recipient_name' => $siswaAktif->name,
            'category' => 'spaced_repetition_report',
            'subject' => '[NYAKOLA] Rapor Ketuntasan EBT-01 & Pengingat Memori Jangka Panjang',
            'body_html' => '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;"><h2 style="margin-top:0;">Selamat, Nadia Suryani!</h2><p>Kamu telah menuntaskan modul <strong>EBT-01: Solar Cell — Konversi Energi Fotovoltaik</strong> dengan peningkatan skor dari <strong>67%</strong> menjadi <strong>100%</strong> (Indeks Keyakinan CBM: 94%).</p><p style="background:#E9F2DF;padding:14px;border-radius:10px;"><strong>Pengingat Spaced Repetition (3 Hari Lagi):</strong> Untuk melawan kurva lupa, ingat satu prinsip kunci ini — <em>Irradiance menentukan Arus (Isc), sedangkan Suhu memengaruhi Tegangan (Voc).</em></p><p>Lanjutkan perjalananmu ke <strong>Modul EBT-02: Battery & Battery Charger</strong> untuk memahami bagaimana listrik surya disimpan aman di malam hari.</p></div>',
            'delivery_status' => 'logged_local',
            'sent_at' => now()->subHours(3),
        ]);

        EmailLog::create([
            'user_id' => $mentor->id,
            'recipient_email' => $mentor->email,
            'recipient_name' => $mentor->name,
            'category' => 'module_approval',
            'subject' => '[NYAKOLA] Pengajuan Modul EBT-03 Mikrohidro Diterima Antrean Kurasi',
            'body_html' => '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;"><h2 style="margin-top:0;">Terima kasih, Ir. Hendra Wijaya, M.T.</h2><p>Draf modul <strong>EBT-03: Mikrohidro (PLTMH)</strong> beserta konfigurasi variabel fisika dan hotspot interaktif telah tercatat dalam antrean tinjauan Administrator Kurikulum Nyakola.</p></div>',
            'delivery_status' => 'logged_local',
            'sent_at' => now()->subHour(),
        ]);


        $this->seedSampleWorld($siswaAktif, [$peer1, $peer2]);
    }

    /** Runtut, tetes, dan lencana contoh supaya dasbor, profil, dan Papan Pekan bisa dicoba. */
    private function seedSampleWorld(User $aktif, array $peers): void
    {
        // Nadia: belajar 1–4 dan 6–9 hari lalu; hari ke-5 ditutup hari jeda.
        $plan = [1 => 42, 2 => 25, 3 => 48, 4 => 18, 6 => 40, 7 => 35, 8 => 22, 9 => 30, 11 => 15];
        $total = 0;
        foreach ($plan as $daysAgo => $tetes) {
            $day = now()->subDays($daysAgo)->toDateString();
            LearningDay::create(['user_id' => $aktif->id, 'day' => $day, 'actions' => 3, 'tetes' => $tetes]);
            TetesEvent::create(['user_id' => $aktif->id, 'key' => 'contoh:'.$day, 'amount' => $tetes, 'reason' => 'belajar', 'label' => 'Belajar di modul E11-05 dan E12-01', 'day' => $day, 'created_at' => now()->subDays($daysAgo)]);
            $total += $tetes;
        }
        $jeda = now()->subDays(5)->toDateString();
        TetesEvent::create(['user_id' => $aktif->id, 'key' => 'jeda:'.$jeda, 'amount' => 0, 'reason' => 'jeda', 'label' => 'Hari jeda menjaga runtutmu', 'day' => $jeda, 'created_at' => now()->subDays(4)]);

        $aktif->forceFill([
            'daily_goal' => 40,
            'tetes_total' => $total,
            'streak_current' => 9,
            'streak_longest' => 9,
            'streak_last_day' => now()->subDay()->toDateString(),
            'streak_freezes' => 0,
            'leaderboard_visible' => true,
            'bio' => 'Suka merakit. Sedang belajar menyimpan energi surya.',
            'learner_profile_json' => [
                'school' => 'sma', 'goal' => 'kejar',
                'confidence' => ['science' => 'lumayan', 'technology' => 'lumayan', 'engineering' => 'yakin', 'mathematics' => 'bingung'],
                'obstacles' => ['sendirian'],
            ],
        ])->save();
        foreach (['langkah-pertama', 'runtut-3', 'runtut-7', 'paham-pertama'] as $i => $badge) {
            UserBadge::create(['user_id' => $aktif->id, 'badge' => $badge, 'awarded_at' => now()->subDays(11 - $i * 3), 'seen' => true]);
        }

        // Teman sekelas Nadia, supaya Papan Pekan kelas 11 tidak kosong.
        $classmate = User::create([
            'name' => 'Dimas Arya Nugraha',
            'email' => 'dimas@nyakola.id',
            'password' => $aktif->password,
            'role' => 'student',
            'institution' => $aktif->institution,
            'grade' => 11,
            'focus_strand' => 'science',
            'onboarded_at' => now()->subDays(9),
            'avatar_code' => 'raka-happy',
            'daily_goal' => 20,
            'is_demo' => false,
        ]);
        $others = array_merge($peers, [$classmate]);
        foreach ($others as $n => $peer) {
            $sum = 0;
            foreach ([0, 1, 2, 3] as $k) {
                $daysAgo = $k * ($n + 1);
                if (now()->subDays($daysAgo)->lt(now()->startOfWeek())) {
                    continue;
                }
                $day = now()->subDays($daysAgo)->toDateString();
                $amount = 12 + 9 * (($n + $k) % 3);
                LearningDay::firstOrCreate(['user_id' => $peer->id, 'day' => $day], ['actions' => 2, 'tetes' => $amount]);
                TetesEvent::firstOrCreate(['user_id' => $peer->id, 'key' => 'contoh:'.$day], ['amount' => $amount, 'reason' => 'belajar', 'label' => 'Belajar di NYAKOLA', 'day' => $day, 'created_at' => now()->subDays($daysAgo)]);
                $sum += $amount;
            }
            $peer->forceFill(['tetes_total' => $sum, 'streak_current' => 1, 'streak_longest' => 3, 'streak_last_day' => now()->toDateString(), 'leaderboard_visible' => true])->save();
        }
    }

    /** Tautkan diskusi contoh ke modul paket (yang baru ada setelah CurriculumSeeder). */
    private function linkSampleThreads(): void
    {
        $newton = Module::where('slug', 'hukum-newton')->value('id');
        if ($newton) {
            ForumThread::where('slug', 'kenapa-penumpang-terdorong-ke-depan-saat-angkot-mengerem')->update(['module_id' => $newton]);
        }
    }
}

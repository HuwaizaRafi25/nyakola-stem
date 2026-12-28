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
use App\Models\StudySession;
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
                    'title' => 'Pembuka: Konteks desa & pompa irigasi',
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
                    'title' => 'Babak 1: Orientasi & panen foton',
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
                    'title' => 'Babak 2: Efek iradiasi pada arus Isc',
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
                    'title' => 'Babak 3: Panas menurunkan tegangan (60°C)',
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
                    'title' => 'Babak 4: Titik MPPT optimal untuk misi',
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
            'badge_label' => 'Bab 01 • Fondasi fenomena alam',
            'title' => 'Mengapa cahaya matahari bisa menggerakkan listrik tanpa mesin?',
            'reading_minutes' => 4,
            'body_narrative' => "Hampir seluruh pembangkit listrik konvensional—baik batubara, air, maupun gas—bekerja dengan satu prinsip mekanis yang sama: memutar turbin agar kumparan di dalam generator berputar menghasilkan listrik. Namun, sel surya (Photovoltaic) bekerja secara sunyi tanpa satu pun komponen yang bergerak.\n\nRahasianya terletak pada sifat alami cahaya. Cahaya matahari bukan sekadar gelombang hangat, melainkan aliran jutaan paket energi mikroskopis bernama foton. Ketika foton ini menumbuk material semikonduktor khusus seperti silikon kristalin, energinya mampu melepaskan elektron dari ikatan atomnya sehingga tercipta aliran listrik searah (DC).",
            'local_analogy' => 'Bayangkan dua petak sawah terasering bertingkat di lereng pegunungan Nusantara. Petak bawah (Silikon Tipe-P) menampung air, sedangkan petak atas (Silikon Tipe-N) berada di ketinggian lebih tinggi. Foton sinar matahari bertindak seperti tenaga yang menimba air dari petak bawah naik ke petak atas. Selama pintu saluran ditutup, air yang mengumpul di atas menghasilkan beda ketinggian yang disebut Tegangan (Volt). Begitu saluran ke kincir beban dibuka lewat kabel, air mengalir deras turun sebagai Arus Listrik (Ampere).',
            'key_takeaway' => 'Sel surya memanen partikel cahaya (foton) melalui efek fotovoltaik, bukan memanen suhu panas matahari.',
        ]);

        Chapter::create([
            'module_id' => $modulSolar->id,
            'order_index' => 2,
            'badge_label' => 'Bab 02 • Mekanisme di dalam sel',
            'title' => 'Di dalam lapisan silikon: cara kerja sambungan P-N',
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
            'badge_label' => 'Bab 03 • Kurva karakteristik',
            'title' => 'Membaca kurva I-V, titik MPP, dan paradoks panas tropis',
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
            'badge_label' => 'Bab 04 • Contoh perhitungan',
            'title' => 'Menghitung daya aktual pompa irigasi sawah desa',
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
            'badge_label' => 'Bab 05 • Proteksi dan aplikasi lapangan',
            'title' => 'Bayangan parsial, dioda bypass, dan desain atap tropis',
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
                    'title' => 'Pembuka: Posyandu & kulkas vaksin',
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
                    'title' => 'Babak 1: Panen siang & arsitektur ESS',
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
                    'title' => 'Babak 2: MPPT dibanding PWM',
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
                    'title' => 'Babak 3: Otonomi malam & risiko padam',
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
                    'title' => 'Babak 4: Keseimbangan mikrogrid aman',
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
            'badge_label' => 'Bab 01 • Lumbung energi',
            'title' => 'Mengatasi sifat matahari yang putus-sambung dengan penyimpanan',
            'reading_minutes' => 4,
            'body_narrative' => "Panel surya hanya memproduksi energi pada siang hari saat sinar matahari tersedia, sementara kebutuhan vital manusia—penerangan rumah, ruang belajar, hingga pendingin vaksin Posyandu—terus berjalan di malam hari. Tanpa sistem penyimpanan energi (Energy Storage System), listrik surya tidak akan mampu menopang kemandirian desa.\n\nAudit lapangan pada proyek PLTS pedesaan menunjukkan fakta penting: sebagian besar kegagalan sistem dalam tahun pertama bukanlah kerusakan panel surya, melainkan kematian dini baterai akibat pengisian tanpa kendali dan pengosongan yang terlalu dalam.",
            'local_analogy' => 'Di berbagai penjuru Nusantara—mulai dari lumbung padi di Jawa dan Bali, leuit di Tatar Sunda, sampai rangkiang di Minangkabau—hasil panen tidak langsung dihabiskan seketika, melainkan disimpan rapi untuk berjaga di musim paceklik. Solar Charge Controller berperan seperti penjaga pintu lumbung yang mengatur aliran listrik siang hari agar masuk dengan aman tanpa merusak sel baterai, sementara Battery Management System (BMS) memastikan cadangan minimal 20% selalu tersisa agar lumbung energi tidak pernah benar-benar kosong.',
            'key_takeaway' => 'Keandalan sebuah PLTS mandiri sangat ditentukan oleh manajemen pengisian (charger) dan kedisiplinan menjaga batas aman kapasitas baterai.',
        ]);

        Chapter::create([
            'module_id' => $modulBattery->id,
            'order_index' => 2,
            'badge_label' => 'Bab 02 • Pengendali pengisian',
            'title' => 'Membandingkan sambungan langsung, PWM, dan MPPT',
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
            'badge_label' => 'Bab 03 • CC-CV, SoC, dan DoD',
            'title' => 'Mengapa pengisian baterai wajib melalui tahap CC-CV?',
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
            'badge_label' => 'Bab 04 • Contoh perhitungan',
            'title' => 'Menghitung arus MPPT dan ketahanan baterai posyandu',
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
            'badge_label' => 'Bab 05 • C-rate, hari otonomi, dan LCOE',
            'title' => 'Menentukan kapasitas baterai untuk hari mendung dan umur pakai',
            'reading_minutes' => 4,
            'body_narrative' => "Di daerah pedesaan Indonesia yang sering mengalami hujan dua hari berturut-turut, merancang baterai hanya untuk satu malam saja membuat listrik desa padam ketika cuaca mendung. Insinyur energi terbarukan memperhitungkan Days of Autonomy (DoA) dan C-Rate pengisian aman.\n\nIstilah C-Rate menyatakan laju arus relatif terhadap kapasitas nominal (Ah). Baterai 100 Ah pada laju 0.2C aman diisi maksimal 0.2 × 100 = 20 Ampere. Selain itu, membandingkan biaya awal (CAPEX) dengan jumlah siklus hidup (LCOE per siklus) membuktikan bahwa teknologi LiFePO4 yang tahan ribuan siklus hingga DoD 80% jauh lebih hemat dalam jangka 5 tahun dibanding aki VRLA biasa.",
            'local_analogy' => 'Menghitung Days of Autonomy mirip menyiapkan cadangan beras di lumbung untuk menghadapi hujan 2–3 hari berturut-turut, sementara C-Rate adalah batas kecepatan mengisi wadah agar tidak meluber dan rusak.',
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
                    ['key' => 'B', 'text' => 'Tegangan (Voc) dan daya maksimum menurun karena suhu menyempitkan celah pita silikon.', 'misconception_tag' => null, 'misconception_title' => null],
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
                    ['key' => 'A', 'text' => 'Arus listrik (Isc dan Imp), mengikuti berkurangnya jumlah foton yang diterima sel.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'B', 'text' => 'Tegangan Voc, yang turun drastis menjadi 40% sementara arusnya tetap tinggi seperti semula.', 'misconception_tag' => 'VOC_IRRADIANCE_LINEAR', 'misconception_title' => 'Linearitas Tegangan: Mengira Voc berbanding lurus dengan intensitas cahaya'],
                    ['key' => 'C', 'text' => 'Hambatan dalam silikon, yang menghilang sehingga arusnya melonjak naik.', 'misconception_tag' => 'RESISTANCE_INVERSION', 'misconception_title' => 'Kesalahan memahami hubungan fluks foton dengan pembawa muatan bebas'],
                    ['key' => 'D', 'text' => 'Tidak ada, tegangan dan arus tetap selama sudut kemiringan panel tidak berubah.', 'misconception_tag' => 'ANGLE_ONLY_BIAS', 'misconception_title' => 'Mengira daya panel hanya ditentukan sudut mekanis tanpa Irradiance'],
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
                    ['key' => 'B', 'text' => 'Menahan panel agar selalu bekerja pada arus hubung singkat (Isc) yang maksimum.', 'misconception_tag' => 'MPP_IS_ISC', 'misconception_title' => 'Mengira daya maksimum terjadi saat arus hubung singkat (V = 0)'],
                    ['key' => 'C', 'text' => 'Menemukan pasangan tegangan (Vmp) dan arus (Imp) yang memberi daya terbesar.', 'misconception_tag' => null, 'misconception_title' => null],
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
                    ['key' => 'A', 'text' => 'Daun hanya mengurangi 1/60 cahaya, jadi 59 sel lain tetap menyalurkan 98% daya; tidak perlu pelindung.', 'misconception_tag' => 'SHADING_LINEAR_MYTH', 'misconception_title' => 'Mengira bayangan pada 1 sel hanya mengurangi daya sebesar 1/60 secara linear'],
                    ['key' => 'B', 'text' => 'Bayangan daun membuat seluruh kaca panel langsung retak; bingkai aluminium yang melindunginya.', 'misconception_tag' => 'GLASS_THERMAL_MYTH', 'misconception_title' => 'Salah memahami efek listrik seri pada partial shading'],
                    ['key' => 'C', 'text' => 'Sel yang terbayangi menghambat arus seluruh rangkaian seri; Bypass Diode memberi arus jalan pintas.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'D', 'text' => 'Tegangan Voc naik dua kali lipat dan memutus kabel inverter; sekring yang melindunginya.', 'misconception_tag' => 'SHADING_VOC_SPIKE', 'misconception_title' => 'Mengira bayangan menaikkan tegangan rangkaian terbuka'],
                ],
                'correct_option' => 'C',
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
                    ['key' => 'A', 'text' => 'Tidak berbahaya, sambungan langsung justru paling efisien karena tanpa komponen perantara.', 'misconception_tag' => 'DIRECT_CONNECT_OVERCHARGE', 'misconception_title' => 'Bahaya Direct Charging: Mengabaikan risiko overvoltage dan overcharging baterai'],
                    ['key' => 'B', 'text' => 'Baterai terisi berlebih tanpa pemutus tegangan, lalu panas dan rusak permanen.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'C', 'text' => 'Panel surya menghasilkan listrik AC, sementara baterai membutuhkan listrik DC.', 'misconception_tag' => 'SOLAR_AC_CONFUSION', 'misconception_title' => 'Tertukar Jenis Arus: Mengira panel surya menghasilkan arus bolak-balik (AC)'],
                    ['key' => 'D', 'text' => 'Baterai hanya dapat diisi pada malam hari saat suhu udaranya dingin.', 'misconception_tag' => 'NIGHT_CHARGE_MYTH', 'misconception_title' => 'Salah memahami siklus pengisian energi fotovoltaik'],
                ],
                'correct_option' => 'B',
                'scientific_explanation' => 'Baterai memiliki batas tegangan aman pengisian (sekitar 14.4V untuk sistem 12V). Tanpa kendali CC-CV, tegangan panel terus memaksa arus masuk saat baterai jenuh sehingga memicu kerusakan sel.',
            ],
            [
                'order_index' => 2,
                'topic_index' => 2,
                'question_text' => 'Pada metode pengisian CC-CV, apa yang dilakukan pengendali pengisian saat State of Charge (SoC) baterai sudah melewati 80% (tahap Absorption / CV)?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Menahan tegangan tetap pada batas aman sambil arusnya turun bertahap.', 'misconception_tag' => null, 'misconception_title' => null],
                    ['key' => 'B', 'text' => 'Melipatgandakan arus sebesar-besarnya agar sisa 20% kapasitas penuh seketika.', 'misconception_tag' => 'CV_HIGH_CURRENT', 'misconception_title' => 'Fase Akhir Pengisian: Mengira arus diperbesar saat baterai hampir penuh'],
                    ['key' => 'C', 'text' => 'Membalikkan kutub positif dan negatif untuk mendinginkan baterai.', 'misconception_tag' => 'POLARITY_REVERSAL', 'misconception_title' => 'Kesalahan konsep polaritas rangkaian elektrokimia'],
                    ['key' => 'D', 'text' => 'Memutus tegangan menjadi 0 Volt sejak SoC 80% sehingga baterai tidak pernah bisa penuh.', 'misconception_tag' => 'CV_EARLY_CUTOFF', 'misconception_title' => 'Mengira tahap Absorption langsung memutus pengisian total'],
                ],
                'correct_option' => 'A',
                'scientific_explanation' => 'Tahap Constant Voltage menjaga tegangan pada batas puncak aman sementara arus mengecil perlahan hingga sel terisi penuh tanpa stres termal.',
            ],
            [
                'order_index' => 3,
                'topic_index' => 2,
                'question_text' => 'Jika baterai PLTS Posyandu 100 Ah dikuras rutin hingga tersisa SoC 10% (DoD = 90%) setiap malam dibanding dijaga pada SoC minimal 30% (DoD = 70%), apa dampak jangka panjangnya?',
                'options_json' => [
                    ['key' => 'A', 'text' => 'Baterai makin awet karena seluruh muatannya dikosongkan tuntas setiap hari.', 'misconception_tag' => 'DOD_100_MYTH', 'misconception_title' => 'Mitos Pengosongan Penuh: Mengira baterai PLTS awet bila dikuras hingga DoD > 90%'],
                    ['key' => 'B', 'text' => 'Kapasitas nominal baterai bertambah menjadi 200 Ah secara otomatis.', 'misconception_tag' => 'CAPACITY_GROWTH_MYTH', 'misconception_title' => 'Kesalahan konsep konservasi kapasitas elektrokimia'],
                    ['key' => 'C', 'text' => 'Tidak ada dampaknya, karena Depth of Discharge tidak berpengaruh pada umur baterai.', 'misconception_tag' => 'DOD_NO_EFFECT', 'misconception_title' => 'Mengabaikan kurva hubungan DoD dengan Cycle Life baterai'],
                    ['key' => 'D', 'text' => 'Umur siklus (Cycle Life) baterai menyusut drastis karena sering dikuras dalam.', 'misconception_tag' => null, 'misconception_title' => null],
                ],
                'correct_option' => 'D',
                'scientific_explanation' => 'Semakin dalam DoD harian, semakin cepat degradasi material aktif elektroda. Membatasi DoD di bawah 70%–80% menjaga umur siklus jauh lebih panjang.',
            ],
            [
                'order_index' => 4,
                'topic_index' => 4,
                'question_text' => 'Sebuah baterai LiFePO4 12.8V 100 Ah memiliki batas rekomendasi pengisian aman 0.2C. Berapakah arus pengisian maksimum dari MPPT yang disarankan?',
                'options_json' => [
                    ['key' => 'A', 'text' => '2 Ampere, agar baterai tetap dingin selama diisi.', 'misconception_tag' => 'CRATE_FACTOR_10X_LOW', 'misconception_title' => 'Salah menggeser koma desimal saat mengalikan C-Rate dengan kapasitas Ah'],
                    ['key' => 'B', 'text' => '200 Ampere, agar baterai terisi penuh dalam 30 menit.', 'misconception_tag' => 'CRATE_OVER_LIMIT', 'misconception_title' => 'Mengira laju 0.2C lebih besar daripada kapasitas nominal 1C'],
                    ['key' => 'C', 'text' => '12,8 Ampere, mengikuti nilai tegangan sistem baterai.', 'misconception_tag' => 'VOLT_AS_CRATE', 'misconception_title' => 'Tertukar antara satuan tegangan (Volt) dan kapasitas muatan (Ah)'],
                    ['key' => 'D', 'text' => '20 Ampere, yaitu 0,2 × kapasitas 100 Ah.', 'misconception_tag' => null, 'misconception_title' => null],
                ],
                'correct_option' => 'D',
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
            'bio' => 'Praktisi energi terbarukan dan pembimbing proyek rekayasa untuk pelajar SMA dan SMK.',
            'avatar_code' => 'aru-cendrawasih',
            'is_demo' => true,
        ]);

        $mentorSains = User::create([
            'name' => 'Rina Kusuma, S.Pd.',
            'email' => 'mentor.sains@nyakola.id',
            'password' => $password,
            'role' => 'mentor',
            'institution' => 'SMAN 1 Yogyakarta',
            'bio' => 'Pengajar Fisika dan Matematika SMA. Suka menemani siswa membongkar konsep dari kejadian sehari-hari.',
            'avatar_code' => 'aru-happy',
            'is_demo' => false,
        ]);

        $peer1 = User::create([
            'name' => 'Rizky Ramadhan',
            'email' => 'rizky@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 3 Bandung',
            'grade' => 10,
            'focus_strand' => 'science',
            'bio' => 'Suka eksperimen fisika dan lagi mendalami gerak serta kelistrikan dasar.',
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
            'focus_strand' => 'engineering',
            'bio' => 'Pelajar SMK yang senang merakit sistem kelistrikan dan berbagi catatan belajar.',
            'onboarded_at' => now()->subDays(30),
            'avatar_code' => 'aru-cendrawasih',
            'is_demo' => false,
        ]);

        $fajar = User::create([
            'name' => 'Fajar Hidayat',
            'email' => 'fajar@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 1 Makassar',
            'grade' => 10,
            'focus_strand' => 'science',
            'bio' => 'Lagi ngejar materi mekanika dan senang ngoprek sensor Arduino di rumah.',
            'onboarded_at' => now()->subDays(18),
            'avatar_code' => 'raka-happy',
            'is_demo' => false,
        ]);

        $kirana = User::create([
            'name' => 'Kirana Putri Maharani',
            'email' => 'kirana@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 5 Surabaya',
            'grade' => 11,
            'focus_strand' => 'mathematics',
            'bio' => 'Paling suka latihan matriks dan statistika. Kadang masih suka ketukar tanda minus.',
            'onboarded_at' => now()->subDays(16),
            'avatar_code' => 'aru-curious',
            'is_demo' => false,
        ]);

        $bagas = User::create([
            'name' => 'Bagas Pratama Siregar',
            'email' => 'bagas@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 1 Medan',
            'grade' => 10,
            'focus_strand' => 'technology',
            'bio' => 'Baru mulai belajar algoritma dan gerbang logika, target bikin proyek mini semester ini.',
            'onboarded_at' => now()->subDays(14),
            'avatar_code' => 'bara-ready',
            'is_demo' => false,
        ]);

        $ayu = User::create([
            'name' => 'Ni Luh Ayu Lestari',
            'email' => 'ayu@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 1 Denpasar',
            'grade' => 11,
            'focus_strand' => 'science',
            'bio' => 'Senang diskusi fluida dan termodinamika. Yuk belajar bareng biar makin kebayang.',
            'onboarded_at' => now()->subDays(22),
            'avatar_code' => 'aru-reading',
            'is_demo' => false,
        ]);

        $rafi = User::create([
            'name' => 'Rafi Akbar Maulana',
            'email' => 'rafi@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMKN 4 Pontianak',
            'grade' => 12,
            'focus_strand' => 'engineering',
            'bio' => 'Anak SMK kelistrikan. Lagi dalami energi surya, baterai, dan sistem kontrol.',
            'onboarded_at' => now()->subDays(25),
            'avatar_code' => 'bara-thinking',
            'is_demo' => false,
        ]);

        $salma = User::create([
            'name' => 'Salma Azzahra',
            'email' => 'salma@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 1 Padang',
            'grade' => 12,
            'focus_strand' => 'mathematics',
            'bio' => 'Pelan-pelan menuntaskan turunan, integral, dan listrik dinamis buat persiapan kuliah.',
            'onboarded_at' => now()->subDays(19),
            'avatar_code' => 'raka-reading',
            'is_demo' => false,
        ]);

        $yohanes = User::create([
            'name' => 'Yohanes Wenda',
            'email' => 'yohanes@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 1 Jayapura',
            'grade' => 11,
            'focus_strand' => 'engineering',
            'bio' => 'Tertarik banget sama energi angin dan mikrohidro untuk daerah pegunungan.',
            'onboarded_at' => now()->subDays(15),
            'avatar_code' => 'bara-happy',
            'is_demo' => false,
        ]);

        $aulia = User::create([
            'name' => 'Aulia Rahmawati',
            'email' => 'aulia@nyakola.id',
            'password' => $password,
            'role' => 'student',
            'institution' => 'SMAN 3 Yogyakarta',
            'grade' => 10,
            'focus_strand' => 'mathematics',
            'bio' => 'Suka gambar grafik fungsi dan cari pola di soal peluang.',
            'onboarded_at' => now()->subDays(11),
            'avatar_code' => 'aru-happy',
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
            'selected_option' => 'A',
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

        $this->seedRichForum(
            $cats,
            $modulSolar,
            $modulBattery,
            [
                'baru' => $siswaBaru,
                'aktif' => $siswaAktif,
                'mentor' => $mentor,
                'rina' => $mentorSains,
                'rizky' => $peer1,
                'siti' => $peer2,
                'fajar' => $fajar,
                'kirana' => $kirana,
                'bagas' => $bagas,
                'ayu' => $ayu,
                'rafi' => $rafi,
                'salma' => $salma,
                'yohanes' => $yohanes,
                'aulia' => $aulia,
            ]
        );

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
            'subject' => '[NYAKOLA] Rapor Evaluasi E11-05',
            'body_html' => '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;"><h2 style="margin-top:0;">Selamat, Nadia Suryani!</h2><p>Kamu telah menuntaskan modul <strong>E11-05: Solar Cell — Konversi Energi Fotovoltaik</strong> dengan peningkatan skor dari <strong>67%</strong> menjadi <strong>100%</strong> (skor keyakinan: 94).</p><p style="background:#E9F2DF;padding:14px;border-radius:10px;"><strong>Ingat lagi dalam 3 hari:</strong> satu prinsip kunci — <em>Irradiance menentukan Arus (Isc), sedangkan Suhu memengaruhi Tegangan (Voc).</em></p><p>Lanjutkan perjalananmu ke <strong>Modul EBT-02: Battery & Battery Charger</strong> untuk memahami bagaimana listrik surya disimpan aman di malam hari.</p></div>',
            'delivery_status' => 'logged_local',
            'sent_at' => now()->subHours(3),
        ]);

        EmailLog::create([
            'user_id' => $mentor->id,
            'recipient_email' => $mentor->email,
            'recipient_name' => $mentor->name,
            'category' => 'module_approval',
            'subject' => '[NYAKOLA] Draf modul E11-07 masuk antrean kurasi',
            'body_html' => '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;"><h2 style="margin-top:0;">Terima kasih, Ir. Hendra Wijaya, M.T.</h2><p>Draf modul <strong>E11-07: Mikrohidro (PLTMH)</strong> beserta konfigurasi variabel fisika dan hotspot interaktif telah tercatat dalam antrean tinjauan Administrator Kurikulum Nyakola.</p></div>',
            'delivery_status' => 'logged_local',
            'sent_at' => now()->subHour(),
        ]);


        $this->seedSampleWorld($siswaAktif, [$peer1, $peer2, $fajar, $kirana, $bagas, $ayu, $rafi, $salma, $yohanes, $aulia]);
    }

    /** Percakapan Balai Karsa yang realistis lintas kota dan rumpun STEM (2 halaman penuh). */
    private function seedRichForum(array $cats, Module $modulSolar, Module $modulBattery, array $u): void
    {
        $addThread = function (array $attrs, array $replies = []) {
            $createdAt = $attrs['created_at'] ?? now()->subDays(2);
            unset($attrs['created_at']);
            $thread = new ForumThread($attrs);
            $thread->created_at = $createdAt;
            $thread->updated_at = $createdAt;
            $thread->save();

            foreach ($replies as $idx => $r) {
                $rAt = $createdAt->copy()->addHours(2 + $idx * 3);
                $reply = new ForumReply([
                    'forum_thread_id' => $thread->id,
                    'user_id' => $r['user']->id,
                    'body' => $r['body'],
                    'is_best_answer' => (bool) ($r['best'] ?? false),
                    'is_mentor_verified' => (bool) ($r['verified'] ?? $r['user']->isMentor()),
                    'upvotes' => (int) ($r['upvotes'] ?? 0),
                ]);
                $reply->created_at = $rAt;
                $reply->updated_at = $rAt;
                $reply->save();
            }

            return $thread;
        };

        // 1. Disematkan · Proyek · Diskusi panjang 5 balasan
        $addThread([
            'forum_category_id' => $cats['proyek']->id,
            'user_id' => $u['aktif']->id,
            'slug' => 'perbandingan-baterai-lifepo4-vs-vrla-untuk-plts-desa',
            'title' => 'Perbandingan Baterai LiFePO4 vs VRLA Gel untuk Proyek PLTS Posyandu Desa',
            'body' => "Halo teman-teman Balai Karsa, tim kami lagi merancang purwarupa PLTS 300 Wp buat penerangan dan kulkas kecil Posyandu. Dari segi harga awal, baterai VRLA 100 Ah memang jauh lebih ramah di kantong dibanding LiFePO4.\n\nTapi habis nyoba simulasi Depth of Discharge di Modul E12-01, VRLA cuma aman dikuras sampai DoD 50%, sedangkan LiFePO4 kuat sampai DoD 80% dengan ribuan siklus. Kalau dihitung buat pemakaian 3–5 tahun, sebenarnya mana yang lebih hemat dan aman ya?",
            'is_pinned' => true,
            'is_solved' => true,
            'views_count' => 148,
            'upvotes' => 24,
            'ai_summary_text' => 'Peserta sepakat bahwa meski biaya beli awal VRLA lebih murah, LiFePO4 jauh lebih ekonomis untuk pemakaian jangka panjang di atas 2 tahun karena kapasitas terpakainya lebih besar (DoD 80%), bobotnya jauh lebih ringan untuk logistik daerah terpencil, dan umur siklusnya 4–5 kali lebih panjang.',
            'cover_path' => 'images/nyakola/footer-eco-nusantara.webp',
            'module_id' => $modulBattery->id,
            'created_at' => now()->subDays(9),
        ], [
            [
                'user' => $u['rafi'],
                'upvotes' => 7,
                'body' => 'Di bengkel SMK-ku di Pontianak kemarin kami sempat bongkar PLTS kecil yang pakai VRLA 100 Ah. Baru jalan sekitar 14 bulan tegangannya sudah drop tiap jam 11 malam karena ternyata warga sering menyalakan beban sampai baterai hampir habis. Jadi kapasitas terpakai VRLA yang beneran aman itu cuma sekitar 50 Ah, artinya buat dapat energi bersih 80 Ah kamu butuh dua aki VRLA.',
            ],
            [
                'user' => $u['yohanes'],
                'upvotes' => 5,
                'body' => 'Setuju sama Rafi. Tambahan satu lagi yang sering kelupaan: beratnya! Di daerah pegunungan Papua tempatku, bawa dua aki VRLA itu bisa lebih dari 60 kg, ongkos angkutnya saja sudah mahal. LiFePO4 kapasitas sama beratnya kurang dari separuhnya, jadi jauh lebih realistis buat lokasi yang akses jalannya belum mulus.',
            ],
            [
                'user' => $u['aktif'],
                'upvotes' => 3,
                'body' => 'Wah baru kepikiran soal berat dan jumlah unitnya! Kalau butuh dua VRLA biar setara 1 LiFePO4, berarti selisih harga awalnya sebenarnya nggak sejauh yang kukira ya? Cuma yang bikin agak ragu, apakah semua controller MPPT cocok sama LiFePO4?',
            ],
            [
                'user' => $u['mentor'],
                'best' => true,
                'verified' => true,
                'upvotes' => 19,
                'body' => "Analisis Nadia, Rafi, dan Yohanes sudah tepat sekali. Dalam rekayasa energi, kita menilai baterai pakai biaya per siklus energi terpakai (LCOE), bukan harga beli di hari pertama.\n\n1. Untuk 80 Ah terpakai per malam, VRLA (DoD 50%) butuh minimal 160 Ah, sedangkan LiFePO4 (DoD 80%) cukup 100 Ah.\n2. Di suhu ruang tropis Indonesia (30–35°C), umur VRLA biasanya 1,5–2 tahun, sementara LiFePO4 dengan BMS aktif bisa bertahan 5–8 tahun.\n3. Soal MPPT: pastikan pilih MPPT yang punya profil pengisian LiFePO4 (tegangan serap 14,4V–14,6V dan tanpa mode equalization, karena mode equalization milik aki timbal justru merusak sel litium).",
            ],
            [
                'user' => $u['aktif'],
                'upvotes' => 6,
                'body' => 'Detail tentang mode equalization itu super penting, Pak! Untung sempat nanya di sini sebelum beli komponennya. Aku jadikan pilihan penanya ya, makasih banyak Pak Hendra, Rafi, dan Yohanes!',
            ],
        ]);

        // 2. Konsep · Hukum Newton · Diskusi panjang 5 balasan
        $addThread([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $u['baru']->id,
            'slug' => 'kenapa-penumpang-terdorong-ke-depan-saat-angkot-mengerem',
            'title' => 'Kenapa penumpang terdorong ke depan saat angkot mengerem mendadak?',
            'body' => "Di topik pertama Hukum Newton dijelaskan soal kelembaman. Tapi aku masih agak bingung: pas angkot ngerem mendadak, kan nggak ada tangan atau benda yang mendorong badan kita dari belakang. Terus kenapa badan kita bisa ke depan? Apakah pas ngerem itu tiba-tiba muncul gaya dorong ke depan?",
            'is_solved' => true,
            'views_count' => 112,
            'upvotes' => 18,
            'created_at' => now()->subDays(8),
        ], [
            [
                'user' => $u['fajar'],
                'upvotes' => 8,
                'body' => 'Dulu aku juga mikir gitu, Galih! Coba bayangin kamu lagi megang gelas berisi air sambil lari, lalu kaki kamu mendadak berhenti. Airnya tumpah ke depan bukan karena ada yang dorong dari belakang, tapi karena airnya masih mempertahankan gerak majunya sementara gelasnya berhenti duluan.',
            ],
            [
                'user' => $u['baru'],
                'upvotes' => 2,
                'body' => 'Ohhh masuk akal juga analogi gelas airnya. Berarti pas kita ngerasa "terdorong" itu sebenarnya cuma kursi dan lantai angkotnya yang berhenti duluan, sedangkan badan atas kita lanjut meluncur ke depan ya?',
            ],
            [
                'user' => $u['aulia'],
                'upvotes' => 6,
                'body' => 'Betul banget! Coba buka lagi Studio 3D topik 1 Hukum Newton terus perhatikan panah gayanya pas rem ditekan. Di situ kelihatan jelas nggak ada panah gaya ke depan sama sekali—yang ada cuma gaya gesek rem ke belakang pada kendaraan.',
            ],
            [
                'user' => $u['rina'],
                'best' => true,
                'verified' => true,
                'upvotes' => 15,
                'body' => "Tepat sekali penjelasan Fajar dan Aulia! Ini salah satu miskonsepsi paling klasik di fisika.\n\nKalau dilihat dari pinggir jalan (kerangka diam), TIDAK ADA gaya ke depan yang bekerja pada penumpang. Sebelum direm, angkot dan badanmu sama-sama melaju misalnya 40 km/jam. Saat rem bekerja, lantai dan kursi mendapat gaya ke belakang sehingga melambat. Badanmu cenderung mempertahankan kecepatan 40 km/jam sesuai Hukum I Newton (inersia), makanya badanmu tampak maju relatif terhadap kursi.\n\nItu juga alasan kenapa sabuk pengaman penting: dialah yang memberi gaya ke belakang pada badanmu agar ikut melambat bersama mobil.",
            ],
            [
                'user' => $u['baru'],
                'upvotes' => 4,
                'body' => 'Baru bener-bener ngeh sekarang! Pantas saja di soal Cek awal tadi aku jawab "ada gaya dorong ke depan" dengan yakin ternyata salah. Makasih semuanya!',
            ],
        ]);

        // 3. Konsep · Fluida · Diskusi sangat panjang 6 balasan
        $addThread([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $u['ayu']->id,
            'slug' => 'kenapa-air-di-pipa-menyempit-tekanannya-malah-turun',
            'title' => 'Kok air yang lewat pipa menyempit tekanannya malah turun, bukan naik?',
            'body' => "Jujur bagian pipa Venturi di modul Fluida bikin kepalaku muter. Di logika sehari-hari, kalau selang air ujungnya dipencet biar sempit, semprotannya jadi makin kencang—jadi kupikir tekanannya pasti makin tinggi dong?\n\nTapi di percobaan Studio dan Hukum Bernoulli malah kebalik: di leher pipa yang sempit, kecepatan air naik tapi tekanannya justru paling rendah sampai bisa menyedot cairan dari tabung bawah. Gimana sih cara membayangkan biar ini masuk akal?",
            'is_solved' => true,
            'views_count' => 134,
            'upvotes' => 21,
            'created_at' => now()->subDays(7),
        ], [
            [
                'user' => $u['kirana'],
                'upvotes' => 9,
                'body' => 'Sama persis, Ayu! Aku juga tadi di soal Cek awal pilih "tekanan naik" pakai tombol Sangat yakin, eh langsung kena merah. Ternyata kita sering tertukar antara "kecepatan semprotan" dengan "tekanan ke dinding pipa".',
            ],
            [
                'user' => $u['rizky'],
                'upvotes' => 7,
                'body' => 'Cara mikir yang bikin aku langsung paham: bayangin massa air yang mau masuk dari pipa lebar ke leher sempit. Supaya airnya dipercepat (dari lambat ke cepat), HARUS ada dorongan lebih kuat dari belakang daripada dari depan. Artinya tekanan di pipa lebar (belakang) wajib lebih tinggi daripada tekanan di leher sempit (depan)!',
            ],
            [
                'user' => $u['ayu'],
                'upvotes' => 4,
                'body' => 'Eh tunggu Rizky, keren banget cara mikir itu! Jadi kalau tekanan di bagian sempit justru lebih tinggi, airnya malah bakal ketahan dan melambat bukannya makin ngebut ya?',
            ],
            [
                'user' => $u['rizky'],
                'upvotes' => 6,
                'body' => 'Nah iya! Itu langsung nyambung sama Hukum II Newton juga. Karena air butuh resultan gaya ke depan untuk bertambah cepat di bagian sempit, tekanan di bagian sempit harus lebih kecil daripada tekanan di bagian lebar.',
            ],
            [
                'user' => $u['rina'],
                'best' => true,
                'verified' => true,
                'upvotes' => 18,
                'body' => "Penjelasan Rizky memakai sebab-akibat gaya itu luar biasa jernih. Kamu juga bisa melihatnya dari kekekalan energi Bernoulli: energi total tiap satuan volume air itu tetap (tekanan + energi kinetik).\n\nSaat masuk pipa sempit, debit air tetap sehingga laju air wajib naik drastis. Tambahan energi kinetik itu tidak muncul dari udara kosong—ia \"dibayar\" dari penurunan energi tekanannya. Makanya di bagian leher sempit, tekanan terhadap dinding pipa turun cukup rendah untuk mengisap pupuk cair atau bahan bakar pada karburator.\n\nKalau ujung selang kamu pencet, yang terasa sakit di tanganmu itu tumbukan momentum air berkecepatan tinggi, bukan tekanan statis di dalam leher selangnya.",
            ],
            [
                'user' => $u['ayu'],
                'upvotes' => 5,
                'body' => 'Akhirnya klik di kepala! Bagian "tambahan energi kinetik dibayar dari penurunan tekanan" bikin rumus Bernoulli nggak terasa hafalan lagi. Makasih Rizky, Kirana, dan Bu Rina!',
            ],
        ]);

        // 4. Latihan soal · Matriks · Diskusi panjang 5 balasan
        $addThread([
            'forum_category_id' => $cats['soal']->id,
            'user_id' => $u['kirana']->id,
            'slug' => 'tips-biar-tidak-kebalik-urutan-perkalian-matriks',
            'title' => 'Suka kebalik urutan perkalian matriks A × B sama B × A, ada cara cepat ngeceknya?',
            'body' => "Pas ngerjain latihan Modul M11-02 (Matriks) tentang rekap stok koperasi, aku sering salah pasang posisi matriks: harusnya harga × jumlah atau jumlah × harga. Kadang ukurannya sama-sama 2×2 jadi nggak ketahuan salah posisi, tapi hasil akhirnya beda jauh. Teman-teman punya trik khusus biar nggak kebalik?",
            'is_solved' => true,
            'views_count' => 96,
            'upvotes' => 15,
            'created_at' => now()->subDays(6),
        ], [
            [
                'user' => $u['salma'],
                'upvotes' => 8,
                'body' => 'Trik paling ampuh menurutku: tulis LABEL satuan di pinggir baris dan kolomnya! Misal matriks pertama barisnya = nama toko, kolomnya = jenis barang (buku, pulpen). Supaya nyambung, matriks kedua BARIS-nya wajib jenis barang (buku, pulpen) dan kolomnya = harga. Label yang ketemu di tengah harus sama persis.',
            ],
            [
                'user' => $u['fajar'],
                'upvotes' => 5,
                'body' => 'Bener banget cara Salma. Aku juga biasain pakai jari: telunjuk kiri jalan mendatar menyusuri baris matriks kiri, telunjuk kanan jalan turun menyusuri kolom matriks kanan. Kalau item yang ditunjuk kiri (misal jumlah pulpen) nggak cocok sama yang ditunjuk kanan (misal harga buku), langsung ketahuan urutannya terbalik.',
            ],
            [
                'user' => $u['kirana'],
                'upvotes' => 3,
                'body' => 'Ohh jadi kalau (Toko × Barang) dikali (Barang × Harga), hasilnya otomatis jadi (Toko × Harga) ya! Kalau kubalik jadi (Barang × Harga) × (Toko × Barang), bagian tengahnya "Harga" ketemu "Toko"—nggak nyambung sama sekali!',
            ],
            [
                'user' => $u['rina'],
                'best' => true,
                'verified' => true,
                'upvotes' => 13,
                'body' => 'Tepat sekali, Kirana! Itu adalah penerapan analisis dimensi dalam aljabar linear. Prinsip "label dalam harus cocok dan akan saling menghilangkan" bekerja bukan cuma untuk ukuran 2×2, tapi juga nanti di pemodelan data dan pemrograman. Coba terapkan cara tulis label ini di misi koperasi Studio M11-02, pasti jauh lebih cepat dan minim salah hitung.',
            ],
            [
                'user' => $u['kirana'],
                'upvotes' => 4,
                'body' => 'Barusan dicoba di Latihan Asah 10 soal dan nol kesalahan posisi! Makasih banyak Salma, Fajar, dan Bu Rina.',
            ],
        ]);

        // 5. Cara belajar · Diskusi panjang 5 balasan
        $addThread([
            'forum_category_id' => $cats['belajar']->id,
            'user_id' => $u['siti']->id,
            'slug' => 'cara-membagi-waktu-belajar-dengan-pr-sekolah',
            'title' => 'Bagaimana cara kalian membagi waktu belajar dengan PR sekolah?',
            'body' => "Pulang sekolah sore sering sudah capek, ditambah ada tugas praktik dan PR. Aku pengen banget tetap rutin belajar sedikit tiap hari di NYAKOLA supaya runtut nggak putus, tapi sering keburu ketiduran. Kalian biasanya nyelipin waktu belajar jam berapa dan strategi apa yang paling jalan?",
            'is_solved' => true,
            'views_count' => 121,
            'upvotes' => 22,
            'created_at' => now()->subDays(6)->addHours(5),
        ], [
            [
                'user' => $u['aktif'],
                'upvotes' => 10,
                'body' => 'Aku dulu juga sering tumbang kalau nunggu malam banget, Siti. Sekarang aku pasang aturan kecil: habis Maghrib sebelum buka media sosial, aku kerjain 1 topik atau 1 misi studio dulu sekitar 15–20 menit. Karena pendek, rasanya nggak berat. Habis itu baru ngerjain PR sekolah.',
            ],
            [
                'user' => $u['bagas'],
                'upvotes' => 8,
                'body' => 'Yang paling nolong aku justru nurunin target harian di Profil jadi "Santai (20 tetes)" pas pekan lagi banyak tugas sekolah. Ternyata efek psikologisnya gede banget: nggak merasa gagal tiap hari, runtut tetap aman, dan sering kali pas udah mulai malah keterusan sampai 40 tetes sendiri.',
            ],
            [
                'user' => $u['yohanes'],
                'upvotes' => 6,
                'body' => 'Kalau aku kebalikannya Nadia—malam sering ngantuk, jadi aku ambil 15 menit pagi habis subuh sebelum berangkat sekolah. Otak masih segar, biasanya cukup buat 1 Latihan Asah 10 soal atau review kartu Diuji ulang.',
            ],
            [
                'user' => $u['rina'],
                'best' => true,
                'verified' => true,
                'upvotes' => 16,
                'body' => "Senang sekali membaca strategi kalian yang semuanya realistis. Dalam riset belajar, sesi pendek 15–20 menit yang rutin jauh lebih kuat menempel di memori jangka panjang dibanding belajar maraton 3 jam seminggu sekali.\n\nTiga kunci dari cerita teman-teman di atas: (1) kaitkan ke kebiasaan yang sudah ada (habis Maghrib atau pagi sebelum berangkat), (2) kecilkan target saat jadwal sekolah padat agar tidak berhenti total, dan (3) pakai modul yang kebetulan sedang dibahas guru di kelas supaya sekali jalan dapat dua manfaat.",
            ],
            [
                'user' => $u['siti'],
                'upvotes' => 5,
                'body' => 'Ide nurunin target ke 20 tetes pas lagi padat tugas sama belajar 15 menit sebelum buka HP bakal langsung kucoba mulai malam ini. Makasih banyak teman-teman dan Bu Rina!',
            ],
        ]);

        // 6. Konsep · C-Rate Baterai · 4 balasan
        $addThread([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $u['rizky']->id,
            'slug' => 'cara-mudah-memahami-c-rate-pada-spesifikasi-baterai',
            'module_id' => $modulBattery->id,
            'title' => 'Bagaimana Cara Mudah Memahami Istilah C-Rate (0.2C, 0.5C, 1C) pada Baterai?',
            'body' => 'Saat membaca datasheet baterai di Modul E12-01, aku sering melihat rekomendasi arus pengisian maksimal 0.2C atau 0.5C. Cara menerjemahkannya ke satuan Ampere gimana ya supaya tidak salah atur arus MPPT?',
            'is_solved' => true,
            'views_count' => 78,
            'upvotes' => 14,
            'created_at' => now()->subDays(5),
        ], [
            [
                'user' => $u['aktif'],
                'best' => true,
                'verified' => true,
                'upvotes' => 12,
                'body' => 'Gampang kok Rizky: huruf C itu mewakili kapasitas nominal Ah baterai. Jadi untuk baterai 100 Ah, laju 1C artinya arus 100 Ampere (habis atau penuh dalam 1 jam). Kalau spesifikasi menyarankan pengisian aman 0,2C, tinggal kalikan 0,2 × 100 Ah = 20 Ampere maksimal.',
            ],
            [
                'user' => $u['rafi'],
                'upvotes' => 6,
                'body' => 'Tambahan praktis: untuk aki VRLA/timbal biasanya mentok aman di 0,1C sampai 0,2C biar nggak cepat panas dan kembung. Kalau LiFePO4 lebih lega, sering kali aman di 0,5C (misal 50 A untuk 100 Ah), meski tetap cek lembar spesifikasi pabriknya.',
            ],
            [
                'user' => $u['mentor'],
                'verified' => true,
                'upvotes' => 9,
                'body' => 'Jawaban Nadia dan tambahan Rafi tepat sekali. Ingat juga sisi waktunya: laju 0,2C berarti butuh sekitar 1 / 0,2 = 5 jam pengisian dari kosong ke penuh (ditambah sedikit waktu untuk tahap Constant Voltage di 20% terakhir).',
            ],
            [
                'user' => $u['rizky'],
                'upvotes' => 3,
                'body' => 'Baru ngeh ternyata angka 1 dibagi C-Rate itu langsung jadi perkiraan jam pengisiannya juga. Jelas banget sekarang, makasih!',
            ],
        ]);

        // 7. Konsep · Kinematika · 4 balasan
        $addThread([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $u['fajar']->id,
            'slug' => 'beda-kelajuan-rata-rata-dan-kecepatan-rata-rata-bolak-balik',
            'title' => 'Bedanya kelajuan rata-rata sama kecepatan rata-rata pas lintasan bolak-balik itu gimana sih?',
            'body' => 'Tadi ada soal: seorang pelari muter lapangan 400 meter lalu balik tepat ke garis start dalam 80 detik. Di pembahasan, kelajuan rata-ratanya 5 m/s tapi kecepatan rata-ratanya 0 m/s. Masa orang capek-capek lari dibilang kecepatannya nol?',
            'is_solved' => true,
            'views_count' => 83,
            'upvotes' => 13,
            'created_at' => now()->subDays(5)->addHours(6),
        ], [
            [
                'user' => $u['aulia'],
                'upvotes' => 7,
                'body' => 'Bayangin kamu jalan dari rumah ke warung 200 m lalu pulang lagi ke rumah. Kakimu tetap jalan total 400 m (itu jarak -> menghasilkan kelajuan 5 m/s). Tapi kalau dilihat posisi awal dan akhir, kamu balik ke titik yang sama, jadi perpindahannya nol -> kecepatan rata-ratanya nol.',
            ],
            [
                'user' => $u['fajar'],
                'upvotes' => 3,
                'body' => 'Kalau angka di spidometer motor itu berarti kelajuan sesaat ya, bukan kecepatan rata-rata?',
            ],
            [
                'user' => $u['rina'],
                'best' => true,
                'verified' => true,
                'upvotes' => 11,
                'body' => 'Tepat sekali, Fajar! Spidometer hanya membaca besar laju pada detik itu tanpa peduli arah (kelajuan sesaat). Kecepatan selalu menyertakan arah (besaran vektor), makanya di fisika gerak ke kanan (+) dan gerak balik ke kiri (-) saling meniadakan ketika dihitung sebagai kecepatan rata-rata.',
            ],
            [
                'user' => $u['fajar'],
                'upvotes' => 3,
                'body' => 'Siap Bu, sekarang bedanya jarak-kelajuan (skalar) dan perpindahan-kecepatan (vektor) langsung kebayang di kepala.',
            ],
        ]);

        // 8. Latihan soal · Logika Digital · 4 balasan
        $addThread([
            'forum_category_id' => $cats['soal']->id,
            'user_id' => $u['bagas']->id,
            'slug' => 'cek-tabel-kebenaran-gerbang-nand-lampu-taman',
            'title' => 'Bantu cek tabel kebenaran rangkaian gerbang NAND buat sensor lampu taman',
            'body' => "Lagi nyoba soal rangkaian logika di Modul T10-04. Kalau input A = sensor gelap (1 = gelap) dan B = sensor gerak (1 = ada orang), terus keduanya masuk gerbang NAND, apakah tabelku ini benar?\nA=0, B=0 -> 1\nA=0, B=1 -> 1\nA=1, B=0 -> 0\nA=1, B=1 -> 0\nSoalnya pas kucoba di Studio kok baris ketiganya beda.",
            'is_solved' => true,
            'views_count' => 64,
            'upvotes' => 9,
            'created_at' => now()->subDays(4),
        ], [
            [
                'user' => $u['rafi'],
                'best' => true,
                'verified' => true,
                'upvotes' => 10,
                'body' => 'Ketemu letak kelirunya di baris ketiga, Bagas! NAND itu kebalikan dari AND. Di gerbang AND, kalau A=1 dan B=0 hasilnya 0. Begitu dibalik (NOT), hasilnya jadi 1. Jadi gerbang NAND cuma mengeluarkan 0 kalau SEMUA inputnya 1 (A=1 dan B=1).',
            ],
            [
                'user' => $u['bagas'],
                'upvotes' => 3,
                'body' => 'Aduh iya, aku tadi langsung nebak asal ada 1 berarti jadi 0! Berarti kalau pengen lampu menyala HANYA saat gelap (1) DAN ada orang (1), aku harusnya pakai gerbang AND, atau NAND yang ditambah satu gerbang NOT lagi ya?',
            ],
            [
                'user' => $u['mentor'],
                'verified' => true,
                'upvotes' => 8,
                'body' => 'Betul sekali, Bagas! Di praktik elektronika, rangkaian NAND diikuti NOT sering dipakai karena chip IC gerbang NAND (seperti 7400) bersifat universal dan sangat murah. Keren karena kamu langsung menguji dugaanmu di Studio.',
            ],
            [
                'user' => $u['bagas'],
                'upvotes' => 2,
                'body' => 'Sip, makasih Rafi dan Pak Hendra! Barusan lulus misi Studio T10-04.',
            ],
        ]);

        // 9. Konsep · Suhu dan Kalor · 3 balasan
        $addThread([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $u['ayu']->id,
            'slug' => 'kenapa-suhu-es-diam-di-nol-derajat-saat-mencair',
            'title' => 'Kenapa pas es mencair suhunya diam di 0°C padahal kompornya masih menyala terus?',
            'body' => 'Di grafik pemanasan es pada Modul S11-05, garisnya mendatar di 0°C cukup lama padahal kalor terus masuk. Kemanakah perginya energi panas dari kompor selama suhunya tidak naik?',
            'is_solved' => true,
            'views_count' => 71,
            'upvotes' => 12,
            'created_at' => now()->subDays(4)->addHours(7),
        ], [
            [
                'user' => $u['rizky'],
                'upvotes' => 6,
                'body' => 'Energinya nggak hilang kok, Ayu. Selama es berubah jadi air cair, semua panas yang masuk dipakai buat memutus ikatan kristal es supaya molekul air bisa bergerak bebas. Itu yang disebut kalor laten lebur. Baru setelah semua es jadi air, panas selanjutnya dipakai menaikkan suhu lagi.',
            ],
            [
                'user' => $u['rina'],
                'best' => true,
                'verified' => true,
                'upvotes' => 10,
                'body' => 'Jawaban Rizky sangat tepat. Suhu mengukur energi kinetik rata-rata gerak molekul, sedangkan saat perubahan wujud energi panas diubah menjadi energi potensial untuk melonggarkan ikatan antarmolekul. Hal yang sama terjadi saat air mendidih di 100°C—membesarkan api kompor tidak membuat air lebih panas dari 100°C, hanya mempercepat penguapannya.',
            ],
            [
                'user' => $u['ayu'],
                'upvotes' => 4,
                'body' => 'Ooh baru tahu juga soal air mendidih nggak bisa lewat 100°C meski api dibesarkan! Pantesan kalau masak mi, habis mendidih apinya cukup dikecilkan biar hemat gas.',
            ],
        ]);

        // 10. Latihan soal · Probabilitas · 3 balasan
        $addThread([
            'forum_category_id' => $cats['soal']->id,
            'user_id' => $u['aulia']->id,
            'slug' => 'kenapa-jumlah-dua-dadu-paling-sering-tujuh',
            'title' => 'Kenapa jumlah dua dadu paling sering keluar angka 7, bukan angka lain?',
            'body' => 'Habis coba Studio Peluang (M10-06) melempar dua dadu 200 kali, puncak grafiknya selalu ngumpul di angka 7. Padahal kan tiap sisi dadu peluangnya sama 1/6?',
            'is_solved' => true,
            'views_count' => 59,
            'upvotes' => 11,
            'created_at' => now()->subDays(3),
        ], [
            [
                'user' => $u['kirana'],
                'best' => true,
                'verified' => true,
                'upvotes' => 9,
                'body' => 'Memang tiap pasangan (misal 1+1 atau 3+4) peluangnya sama yaitu 1/36, Aulia. Bedanya di BANYAK CARA bikin jumlah itu:\n- Jumlah 2 cuma punya 1 cara: (1,1)\n- Jumlah 7 punya 6 cara: (1,6), (2,5), (3,4), (4,3), (5,2), (6,1).\nJadi peluang jumlah 7 itu 6/36 = 1/6, enam kali lebih sering dibanding jumlah 2 atau 12!',
            ],
            [
                'user' => $u['rina'],
                'verified' => true,
                'upvotes' => 7,
                'body' => 'Tepat sekali, Kirana. Membuat tabel 6×6 pasangan dadu merah dan dadu biru membantu kita tidak lupa bahwa (3,4) dan (4,3) adalah dua kejadian berbeda.',
            ],
            [
                'user' => $u['aulia'],
                'upvotes' => 3,
                'body' => 'Pantesan! Kemarin aku ngira (3,4) dan (4,3) cuma dihitung sekali. Makasih Kirana dan Bu Rina.',
            ],
        ]);

        // 11. Proyek · Energi Angin · 3 balasan
        $addThread([
            'forum_category_id' => $cats['proyek']->id,
            'user_id' => $u['yohanes']->id,
            'slug' => 'turbin-angin-sumbu-vertikal-untuk-angin-pantai-berubah-arah',
            'title' => 'Di daerah pantai anginnya kencang tapi berubah arah, turbin sumbu vertikal lebih cocok nggak?',
            'body' => 'Kelompok kami mau bikin miniatur pembangkit angin untuk tugas prakarya kelas 11. Di pinggir pantai dekat sekolah, arah angin sering berubah antara siang dan sore. Kalau pakai turbin sumbu vertikal (VAWT) kan bisa menangkap angin dari segala arah tanpa ekor pengarah. Apa kekurangannya dibanding turbin baling-baling biasa?',
            'is_solved' => false,
            'views_count' => 67,
            'upvotes' => 10,
            'created_at' => now()->subDays(3)->addHours(5),
        ], [
            [
                'user' => $u['rafi'],
                'upvotes' => 5,
                'body' => 'Kelebihan VAWT memang nggak perlu mekanisme pengarah arah angin dan generatornya bisa ditaruh di bawah jadi gampang dirawat. Tapi waktu kami coba di bengkel, efisiensinya lebih rendah daripada turbin sumbu horizontal (HAWT) karena salah satu bilahnya selalu berputar melawan angin.',
            ],
            [
                'user' => $u['mentor'],
                'verified' => true,
                'upvotes' => 11,
                'body' => 'Catatan lapangan Rafi akurat. Untuk skala edukasi atau area berangin turbulen dekat gedung, VAWT tipe Savonius atau Darrieus sangat menarik karena torsi awalnya besar dan aman di kecepatan rendah. Namun bila angin pantai bertiup cukup stabil di atas 4 m/s dan targetmu daya maksimal, HAWT tiga bilah dengan sirip ekor (tail vane) tetap jauh lebih efisien mendekati batas Betz.',
            ],
            [
                'user' => $u['yohanes'],
                'upvotes' => 4,
                'body' => 'Wah, berarti buat prototipe kami coba bandingkan data tegangan HAWT 3 bilah pakai sirip ekor lawan Savonius dari pipa PVC belah dua ya, Pak. Bakal seru buat laporan!',
            ],
        ]);

        // 12. Konsep · Listrik Dinamis · 3 balasan
        $addThread([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $u['salma']->id,
            'slug' => 'kenapa-nambah-lampu-paralel-arus-total-malah-makin-besar',
            'title' => 'Pas nambah lampu paralel di rangkaian rumah, arus totalnya kok malah makin besar?',
            'body' => 'Aku masih suka kagok di Modul S12-02: bukannya tiap lampu punya hambatan? Kok kalau kita nambah lampu lagi secara paralel, hambatan totalnya malah turun dan arus dari sumber listrik jadi makin gede?',
            'is_solved' => true,
            'views_count' => 74,
            'upvotes' => 13,
            'created_at' => now()->subDays(2)->addHours(2),
        ], [
            [
                'user' => $u['rafi'],
                'best' => true,
                'verified' => true,
                'upvotes' => 9,
                'body' => 'Bayangin pintu keluar stadion, Salma. Satu pintu sempit bikin penonton antre (hambatan besar). Kalau kamu buka pintu kedua dan ketiga di sebelahnya (paralel), meski tiap pintu sama sempitnya, total orang yang bisa keluar per detik jadi tiga kali lebih banyak! Sama persis dengan jalur arus listrik.',
            ],
            [
                'user' => $u['mentor'],
                'verified' => true,
                'upvotes' => 10,
                'body' => 'Analogi pintu stadion dari Rafi sangat pas. Ini juga menjelaskan kenapa colokan listrik yang ditumpuk banyak peralatan berdaya besar (setrika, pemanas air, penanak nasi) bisa membuat MCB rumah turun: setiap alat menambah cabang paralel sehingga arus total di kabel utama melonjak melebihi batas aman.',
            ],
            [
                'user' => $u['salma'],
                'upvotes' => 4,
                'body' => 'Langsung kebayang sama kasus MCB rumah anjlok pas nyalain setrika bareng dispenser! Makasih Rafi dan Pak Hendra.',
            ],
        ]);

        // 13. Latihan soal · Turunan · 2 balasan (belum diverifikasi mentor, status Ada jawaban)
        $addThread([
            'forum_category_id' => $cats['soal']->id,
            'user_id' => $u['salma']->id,
            'slug' => 'kapan-pakai-aturan-rantai-pada-turunan-fungsi',
            'title' => 'Bingung kapan pakai aturan rantai saat menurunkan fungsi berpangkat',
            'body' => 'Kalau ketemu f(x) = (3x + 2)^4, aku sering lupa mengalikan turunan bagian dalamnya (angka 3). Ada patokan sederhana nggak kapan suatu fungsi wajib pakai aturan rantai?',
            'is_solved' => false,
            'views_count' => 42,
            'upvotes' => 7,
            'created_at' => now()->subDays(2)->addHours(10),
        ], [
            [
                'user' => $u['kirana'],
                'upvotes' => 6,
                'body' => 'Aku pakai aturan "kupas bawang", Salma: setiap kali di dalam pangkat, akar, atau sin/cos isinya BUKAN cuma x polos (misalnya 3x + 2 atau x^2 - 1), pasti pakai aturan rantai. Turunkan kulit luarnya dulu -> 4(3x+2)^3, baru dikali turunan isinya -> 3. Jadi hasilnya 12(3x+2)^3.',
            ],
            [
                'user' => $u['salma'],
                'upvotes' => 2,
                'body' => 'Cek "bukan x polos" itu gampang banget diingat! Aku catat di buku latihanku ya, makasih Kirana.',
            ],
        ]);

        // 14. Menunggu jawaban (0 balasan) · Konsep · Fisika Modern
        $addThread([
            'forum_category_id' => $cats['konsep']->id,
            'user_id' => $u['rafi']->id,
            'slug' => 'kenapa-cahaya-merah-terang-tidak-memicu-efek-fotolistrik',
            'title' => 'Di efek fotolistrik, kenapa cahaya merah yang sangat terang tetap tidak bisa mengeluarkan elektron?',
            'body' => 'Aku baru mulai Modul S12-06 (Fisika Modern). Di Studio, saat intensitas cahaya merah dinaikkan sampai mentok, arus fotoelektronnya tetap 0 mA. Tapi begitu diganti cahaya biru yang redup saja, elektron langsung lepas. Kenapa intensitas besar tidak bisa menggantikan frekuensi?',
            'is_solved' => false,
            'views_count' => 27,
            'upvotes' => 8,
            'created_at' => now()->subHours(18),
        ]);

        // 15. Menunggu jawaban (0 balasan) · Proyek · IoT
        $addThread([
            'forum_category_id' => $cats['proyek']->id,
            'user_id' => $u['bagas']->id,
            'slug' => 'proyek-penyiram-tanaman-otomatis-sensor-kelembapan-tanah',
            'title' => 'Ada yang pernah bikin penyiram tanaman otomatis pakai sensor kelembapan tanah?',
            'body' => 'Aku lagi coba gabungin materi Modul T11-02 (Sensor) dan T11-04 (IoT) buat kebun cabai kecil di belakang rumah. Masalahnya probe sensor kelembapan murah yang resistif cepat berkarat kalau kena tanah basah terus. Ada rekomendasi tipe sensor yang lebih awet dan cara kalibrasinya?',
            'is_solved' => false,
            'views_count' => 19,
            'upvotes' => 5,
            'created_at' => now()->subHours(11),
        ]);

        // 16. Menunggu jawaban (0 balasan) · Cara belajar
        $addThread([
            'forum_category_id' => $cats['belajar']->id,
            'user_id' => $u['aulia']->id,
            'slug' => 'tips-membaca-soal-cerita-fisika-yang-panjang',
            'title' => 'Tips biar nggak langsung panik pas lihat soal cerita fisika yang paragrafnya panjang',
            'body' => 'Setiap ketemu soal cerita penalaran yang panjang (apalagi ada tabel atau grafik percobaan), aku sering langsung bingung harus mulai dari rumus yang mana. Biasanya kalian bikin sketsa dulu atau langsung tandai angka-angkanya?',
            'is_solved' => false,
            'views_count' => 15,
            'upvotes' => 6,
            'created_at' => now()->subHours(4),
        ]);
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

        // Teman sekelas Nadia, supaya Papan Pekan kelas 11 (dan satu sekolah) hidup.
        $classmate = User::create([
            'name' => 'Dimas Arya Nugraha',
            'email' => 'dimas@nyakola.id',
            'password' => $aktif->password,
            'role' => 'student',
            'institution' => $aktif->institution,
            'grade' => 11,
            'focus_strand' => 'science',
            'bio' => 'Lagi semangat beresin modul suhu, kalor, dan fluida bareng teman kelas.',
            'onboarded_at' => now()->subDays(9),
            'avatar_code' => 'raka-happy',
            'daily_goal' => 20,
            'is_demo' => false,
        ]);
        $others = array_merge($peers, [$classmate]);
        foreach ($others as $n => $peer) {
            $sum = 0;
            $today = now()->toDateString();
            // Pastikan tiap pelajar punya minimal 1 aktivitas di pekan berjalan agar Papan Pekan kelas 10–12 selalu hidup.
            $baseAmount = 18 + 7 * ($n % 4);
            LearningDay::firstOrCreate(['user_id' => $peer->id, 'day' => $today], ['actions' => 2, 'tetes' => $baseAmount]);
            TetesEvent::firstOrCreate(['user_id' => $peer->id, 'key' => 'contoh:'.$today], ['amount' => $baseAmount, 'reason' => 'belajar', 'label' => 'Belajar di NYAKOLA', 'day' => $today, 'created_at' => now()->subHours($n + 1)]);
            $sum += $baseAmount;

            foreach ([1, 2, 3, 4] as $k) {
                $daysAgo = $k;
                if (now()->subDays($daysAgo)->lt(now()->startOfWeek())) {
                    continue;
                }
                if (($n + $k) % 2 === 1) {
                    continue;
                }
                $day = now()->subDays($daysAgo)->toDateString();
                $amount = 14 + 8 * (($n + $k) % 3);
                LearningDay::firstOrCreate(['user_id' => $peer->id, 'day' => $day], ['actions' => 2, 'tetes' => $amount]);
                TetesEvent::firstOrCreate(['user_id' => $peer->id, 'key' => 'contoh:'.$day], ['amount' => $amount, 'reason' => 'belajar', 'label' => 'Belajar di NYAKOLA', 'day' => $day, 'created_at' => now()->subDays($daysAgo)]);
                $sum += $amount;
            }
            $peer->forceFill([
                'tetes_total' => $sum + 30 + ($n * 11),
                'streak_current' => 2 + ($n % 5),
                'streak_longest' => 4 + ($n % 6),
                'streak_last_day' => $today,
                'leaderboard_visible' => true,
            ])->save();
            UserBadge::firstOrCreate(['user_id' => $peer->id, 'badge' => 'langkah-pertama'], ['awarded_at' => now()->subDays(7), 'seen' => true]);
            if ($n % 2 === 0) {
                UserBadge::firstOrCreate(['user_id' => $peer->id, 'badge' => 'runtut-3'], ['awarded_at' => now()->subDays(3), 'seen' => true]);
            }
        }
    }

    /** Tautkan diskusi, sesi Ruang Bersama, dan progres teman ke modul resmi setelah CurriculumSeeder berjalan. */
    private function linkSampleThreads(): void
    {
        $bySlug = Module::where('status', 'published')->pluck('id', 'slug');

        $threadLinks = [
            'kenapa-penumpang-terdorong-ke-depan-saat-angkot-mengerem' => 'hukum-newton',
            'kenapa-air-di-pipa-menyempit-tekanannya-malah-turun' => 's11-04-fluida-statis-dan-dinamis',
            'tips-biar-tidak-kebalik-urutan-perkalian-matriks' => 'm11-02-matriks',
            'beda-kelajuan-rata-rata-dan-kecepatan-rata-rata-bolak-balik' => 'kinematika-gerak',
            'cek-tabel-kebenaran-gerbang-nand-lampu-taman' => 't10-04-sistem-bilangan-dan-logika-digital',
            'kenapa-suhu-es-diam-di-nol-derajat-saat-mencair' => 's11-05-suhu-dan-kalor',
            'kenapa-jumlah-dua-dadu-paling-sering-tujuh' => 'm10-06-probabilitas-dasar',
            'turbin-angin-sumbu-vertikal-untuk-angin-pantai-berubah-arah' => 'e11-06-energi-angin',
            'kenapa-nambah-lampu-paralel-arus-total-malah-makin-besar' => 's12-02-listrik-dinamis',
            'kapan-pakai-aturan-rantai-pada-turunan-fungsi' => 'm12-02-turunan',
            'kenapa-cahaya-merah-terang-tidak-memicu-efek-fotolistrik' => 's12-06-fisika-modern',
            'proyek-penyiram-tanaman-otomatis-sensor-kelembapan-tanah' => 't11-04-internet-of-things-iot',
        ];
        foreach ($threadLinks as $threadSlug => $moduleSlug) {
            if (isset($bySlug[$moduleSlug])) {
                ForumThread::where('slug', $threadSlug)->update(['module_id' => $bySlug[$moduleSlug]]);
            }
        }

        // Progres belajar teman-teman di berbagai modul agar fitur "teman sedang menekuni modul ini" terasa hidup.
        $users = User::whereIn('email', [
            'mentor.ebt@nyakola.id', 'mentor.sains@nyakola.id', 'siswa.aktif@nyakola.id',
            'rizky@nyakola.id', 'siti@nyakola.id', 'dimas@nyakola.id',
            'fajar@nyakola.id', 'kirana@nyakola.id', 'bagas@nyakola.id',
            'ayu@nyakola.id', 'rafi@nyakola.id', 'salma@nyakola.id',
            'yohanes@nyakola.id', 'aulia@nyakola.id',
        ])->get()->keyBy('email');

        $peerActivity = [
            ['fajar@nyakola.id', 'hukum-newton', 2, 1],
            ['aulia@nyakola.id', 'hukum-newton', 3, 2],
            ['rizky@nyakola.id', 'hukum-newton', 2, 2],
            ['fajar@nyakola.id', 'kinematika-gerak', 2, 1],
            ['bagas@nyakola.id', 't10-04-sistem-bilangan-dan-logika-digital', 3, 3],
            ['aulia@nyakola.id', 'm10-06-probabilitas-dasar', 2, 1],
            ['kirana@nyakola.id', 'm11-02-matriks', 3, 2],
            ['ayu@nyakola.id', 's11-04-fluida-statis-dan-dinamis', 2, 2],
            ['dimas@nyakola.id', 's11-05-suhu-dan-kalor', 2, 1],
            ['yohanes@nyakola.id', 'solar-cell-photovoltaic', 4, 1],
            ['kirana@nyakola.id', 'solar-cell-photovoltaic', 3, 1],
            ['dimas@nyakola.id', 'battery-energy-storage', 3, 1],
            ['rafi@nyakola.id', 'battery-energy-storage', 5, 1],
            ['yohanes@nyakola.id', 'battery-energy-storage', 2, 0],
            ['yohanes@nyakola.id', 'e11-06-energi-angin', 2, 1],
            ['rafi@nyakola.id', 's12-02-listrik-dinamis', 3, 2],
            ['salma@nyakola.id', 's12-02-listrik-dinamis', 2, 1],
            ['siti@nyakola.id', 's12-02-listrik-dinamis', 3, 2],
            ['salma@nyakola.id', 'm12-02-turunan', 2, 1],
        ];
        foreach ($peerActivity as $idx => [$email, $modSlug, $topicsDone, $missions]) {
            $u = $users[$email] ?? null;
            $modId = $bySlug[$modSlug] ?? null;
            if (! $u || ! $modId) {
                continue;
            }
            UserModuleProgress::firstOrCreate(
                ['user_id' => $u->id, 'module_id' => $modId],
                [
                    'last_chapter_order' => $topicsDone,
                    'pre_score' => 60 + ($idx % 3) * 10,
                    'topics_total' => 3,
                    'topics_done' => min(3, $topicsDone),
                    'missions_passed' => $missions,
                    'last_activity_at' => now()->subHours(3 + $idx * 4),
                    'time_spent_seconds' => 600 + ($idx % 5) * 240,
                ]
            );
        }

        // Sesi Ruang Bersama: 4 jadwal mendatang + 2 sesi selesai berisi ringkasan nyata.
        $mentorHendra = $users['mentor.ebt@nyakola.id'] ?? null;
        $mentorRina = $users['mentor.sains@nyakola.id'] ?? null;
        if (! $mentorHendra || ! $mentorRina) {
            return;
        }

        $sessionsSpec = [
            [
                'code' => 'nyakola-newton-bedah',
                'host' => $mentorRina,
                'module' => 'hukum-newton',
                'kind' => 'mentor',
                'title' => 'Bedah tuntas diagram gaya & jebakan soal Hukum Newton',
                'agenda' => 'Kita bahas bareng kenapa benda bergerak tetap tidak butuh gaya dorong bersih, cara menggambar gaya normal di bidang miring, lalu langsung latihan 3 soal penalaran bareng.',
                'starts_at' => now()->addDay()->setTime(19, 0),
                'duration' => 60,
                'capacity' => 12,
                'status' => 'scheduled',
                'summary' => null,
                'participants' => ['fajar@nyakola.id', 'aulia@nyakola.id', 'rizky@nyakola.id', 'bagas@nyakola.id'],
                'joined' => false,
            ],
            [
                'code' => 'nyakola-plts-klinik',
                'host' => $mentorHendra,
                'module' => 'solar-cell-photovoltaic',
                'kind' => 'mentor',
                'title' => 'Klinik proyek PLTS & hitung kapasitas baterai untuk sekolah',
                'agenda' => 'Sesi tanya jawab terbuka soal pemilihan panel, selisih efisiensi PWM vs MPPT, dan cara menghitung kapasitas baterai agar tidak cepat drop saat hari mendung.',
                'starts_at' => now()->addDays(2)->setTime(19, 30),
                'duration' => 60,
                'capacity' => 12,
                'status' => 'scheduled',
                'summary' => null,
                'participants' => ['siswa.aktif@nyakola.id', 'rafi@nyakola.id', 'yohanes@nyakola.id', 'siti@nyakola.id'],
                'joined' => false,
            ],
            [
                'code' => 'nyakola-matriks-bareng',
                'host' => $users['kirana@nyakola.id'],
                'module' => 'm11-02-matriks',
                'kind' => 'bareng',
                'title' => 'Latihan bareng perkalian & invers matriks sebelum ulangan',
                'agenda' => 'Bawa catatan modul M11-02. Kita kerjain bareng soal cerita koperasi dan determinan 2×2 biar nggak ketukar baris dan kolom lagi.',
                'starts_at' => now()->addDays(3)->setTime(16, 0),
                'duration' => 45,
                'capacity' => 8,
                'status' => 'scheduled',
                'summary' => null,
                'participants' => ['ayu@nyakola.id', 'dimas@nyakola.id', 'siswa.aktif@nyakola.id'],
                'joined' => false,
            ],
            [
                'code' => 'nyakola-listrik-kirchhoff',
                'host' => $users['rafi@nyakola.id'],
                'module' => 's12-02-listrik-dinamis',
                'kind' => 'bareng',
                'title' => 'Ngerjain soal rangkaian seri-paralel & Hukum Kirchhoff bareng',
                'agenda' => 'Belajar santai membahas 5 soal rangkaian campuran dari bank soal. Cocok buat yang masih sering ragu menentukan arah loop arus.',
                'starts_at' => now()->addDays(4)->setTime(19, 0),
                'duration' => 50,
                'capacity' => 8,
                'status' => 'scheduled',
                'summary' => null,
                'participants' => ['salma@nyakola.id', 'siti@nyakola.id', 'yohanes@nyakola.id'],
                'joined' => false,
            ],
            [
                'code' => 'nyakola-bernoulli-rekap',
                'host' => $mentorRina,
                'module' => 's11-04-fluida-statis-dan-dinamis',
                'kind' => 'mentor',
                'title' => 'Bongkar miskonsepsi Hukum Bernoulli dan pipa Venturi',
                'agenda' => 'Membuktikan lewat simulasi Studio mengapa tekanan di leher pipa justru turun ketika kelajuan fluida meningkat.',
                'starts_at' => now()->subDays(3)->setTime(19, 0),
                'duration' => 60,
                'capacity' => 12,
                'status' => 'completed',
                'summary' => 'Kesimpulan sesi: (1) Debit tetap membuat kecepatan naik di penampang sempit; (2) Agar fluida bisa dipercepat masuk ke leher pipa, tekanan di belakang harus lebih besar daripada tekanan di leher; (3) Penurunan tekanan inilah yang mengisap cairan di alat penyemprot dan Venturi.',
                'participants' => ['ayu@nyakola.id', 'kirana@nyakola.id', 'rizky@nyakola.id', 'dimas@nyakola.id'],
                'joined' => true,
            ],
            [
                'code' => 'nyakola-mppt-posyandu',
                'host' => $users['siswa.aktif@nyakola.id'],
                'module' => 'battery-energy-storage',
                'kind' => 'bareng',
                'title' => 'Diskusi misi Posyandu: kenapa MPPT jauh lebih hemat dari PWM',
                'agenda' => 'Bandingin angka arus pengisian di Studio E12-01 dan hitung cadangan baterai 2 hari mendung.',
                'starts_at' => now()->subDays(6)->setTime(16, 30),
                'duration' => 45,
                'capacity' => 8,
                'status' => 'completed',
                'summary' => 'Berhasil menyelesaikan misi Posyandu bersama! Kuncinya: PWM memaksa tegangan panel 32V turun ke 13,5V tanpa menaikkan arus, sedangkan MPPT mengonversi selisih tegangan itu menjadi tambahan arus pengisian sehingga baterai penuh jauh lebih cepat.',
                'participants' => ['rafi@nyakola.id', 'yohanes@nyakola.id', 'dimas@nyakola.id'],
                'joined' => true,
            ],
        ];

        foreach ($sessionsSpec as $spec) {
            if (! $spec['host']) {
                continue;
            }
            $session = StudySession::firstOrCreate(
                ['room_code' => $spec['code']],
                [
                    'host_id' => $spec['host']->id,
                    'module_id' => $bySlug[$spec['module']] ?? null,
                    'kind' => $spec['kind'],
                    'title' => $spec['title'],
                    'agenda' => $spec['agenda'],
                    'starts_at' => $spec['starts_at'],
                    'duration_minutes' => $spec['duration'],
                    'capacity' => $spec['capacity'],
                    'status' => $spec['status'],
                    'summary' => $spec['summary'],
                ]
            );
            $attach = [$spec['host']->id => ['joined_at' => $spec['joined'] ? $spec['starts_at'] : null]];
            foreach ($spec['participants'] as $email) {
                if (isset($users[$email])) {
                    $attach[$users[$email]->id] = ['joined_at' => $spec['joined'] ? $spec['starts_at'] : null];
                }
            }
            $session->participants()->syncWithoutDetaching($attach);
        }
    }
}

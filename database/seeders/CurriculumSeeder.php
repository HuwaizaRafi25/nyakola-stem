<?php

namespace Database\Seeders;

use App\Models\DiagnosticQuestion;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Services\BankImporter;
use App\Services\PackageImporter;
use App\Services\SavedAnswerRemapper;
use App\Support\Curriculum;
use App\Support\TopicMap;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Menyusun katalog NYAKOLA mengikuti peta kurikulum Kelas → Rumpun → Modul:
 * - empat modul Sains dan empat modul Teknologi Kelas 10 (paket interaktif) terbit dan soalnya masuk bank soal;
 * - modul energi lama dipetakan ke kode kurikulum resmi;
 * - judul lain dari peta kurikulum menjadi slot kosong (coming_soon) yang bisa diklaim mentor di Studio Modul.
 * Aman dijalankan berulang.
 */
class CurriculumSeeder extends Seeder
{
    /** Modul paket yang sudah lulus produksi. */
    private const PACKAGES = [
                'E10-01' => [
            'slug' => 'e10-01-engineering-design-process',
            'file' => 'resources/nyakola-engineering-10/engineering-design-process.html',
            'subtitle' => 'Kenali masalah, rancang solusi, dan perbaiki berdasarkan hasil pengujian.',
            'hook' => 'Mengapa seorang insinyur tidak langsung membangun ketika menemukan masalah?',
            'summary' => 'Rancang model jembatan melalui identifikasi kebutuhan, perbandingan prototipe, pengujian, dan iterasi.',
            'goals' => [
                'Mengidentifikasi kebutuhan, kriteria, dan batasan desain.',
                'Membandingkan alternatif solusi dan prototipe berdasarkan data.',
                'Mengevaluasi hasil pengujian untuk memperbaiki rancangan.',
            ],
        ],
        'E10-02' => [
            'slug' => 'e10-02-pesawat-sederhana',
            'file' => 'resources/nyakola-engineering-10/pesawat-sederhana.html',
            'subtitle' => 'Permudah pekerjaan dengan memahami hubungan gaya, jarak, dan usaha.',
            'hook' => 'Bagaimana alat sederhana membantu kita mengangkat benda dengan gaya lebih kecil?',
            'summary' => 'Eksplorasi tuas, katrol, dan bidang miring melalui simulasi gaya, keuntungan mekanis, dan usaha.',
            'goals' => [
                'Menganalisis hubungan lengan dan momen gaya pada tuas.',
                'Menghitung gaya dan panjang tarikan pada sistem katrol.',
                'Membandingkan gaya, jarak, usaha, dan efisiensi bidang miring.',
            ],
        ],
        'E10-03' => [
            'slug' => 'e10-03-mekanisme-dan-mesin-dasar',
            'file' => 'resources/nyakola-engineering-10/mekanisme-dan-mesin-dasar.html',
            'subtitle' => 'Ubah gerak, atur transmisi, dan pahami cara kerja sistem mesin.',
            'hook' => 'Bagaimana putaran motor dapat berubah menjadi gerakan lurus pada sebuah mesin?',
            'summary' => 'Eksplorasi mekanisme engkol, transmisi roda gigi, sabuk, rantai, dan sistem konveyor.',
            'goals' => [
                'Menganalisis perubahan rotasi menjadi gerak bolak-balik.',
                'Menghitung rasio transmisi, putaran, dan torsi ideal.',
                'Menentukan konfigurasi konveyor berdasarkan target kecepatan.',
            ],
        ],
        'E10-04' => [
            'slug' => 'e10-04-pengenalan-energi-terbarukan',
            'file' => 'resources/nyakola-engineering-10/pengenalan-energi-terbarukan.html',
            'subtitle' => 'Pahami sumber, konversi, dan pemilihan solusi energi terbarukan.',
            'hook' => 'Bagaimana sebuah desa dapat memenuhi kebutuhan listrik dengan sumber energi di sekitarnya?',
            'summary' => 'Eksplorasi potensi energi surya, konversi energi mikrohidro, dan pemilihan kombinasi sumber energi.',
            'goals' => [
                'Membedakan sumber energi dan memperkirakan produksi energi harian.',
                'Menghitung daya dan efisiensi konversi pada model mikrohidro.',
                'Memilih kombinasi energi berdasarkan kebutuhan, anggaran, dan dampak.',
            ],
        ],
                'M10-01' => [
            'slug' => 'm10-01-eksponen-dan-logaritma',
            'file' => 'resources/nyakola-matematika-10/eksponen-dan-logaritma.html',
            'subtitle' => 'Pahami perpangkatan, pertumbuhan eksponensial, dan logaritma.',
            'hook' => 'Bagaimana sebuah populasi dapat bertambah berkali-kali lipat dalam waktu singkat?',
            'summary' => 'Eksplorasi sifat eksponen, model pertumbuhan dan peluruhan, serta hubungan eksponen dengan logaritma.',
            'goals' => [
                'Menerapkan sifat-sifat eksponen.',
                'Menganalisis pertumbuhan dan peluruhan eksponensial.',
                'Menggunakan logaritma untuk menyelesaikan permasalahan.',
            ],
        ],
        'M10-02' => [
            'slug' => 'm10-02-persamaan-dan-pertidaksamaan',
            'file' => 'resources/nyakola-matematika-10/persamaan-dan-pertidaksamaan.html',
            'subtitle' => 'Temukan solusi dan batasan melalui model matematika.',
            'hook' => 'Bagaimana matematika membantu menentukan pilihan ketika anggaran terbatas?',
            'summary' => 'Eksplorasi persamaan linear, sistem persamaan linear dua variabel, dan pertidaksamaan.',
            'goals' => [
                'Menyelesaikan persamaan linear satu variabel.',
                'Menganalisis sistem persamaan linear dua variabel.',
                'Menentukan himpunan solusi pertidaksamaan.',
            ],
        ],
        'M10-03' => [
            'slug' => 'm10-03-fungsi-dan-grafik',
            'file' => 'resources/nyakola-matematika-10/fungsi-dan-grafik.html',
            'subtitle' => 'Pahami hubungan antarvariabel melalui fungsi dan grafik.',
            'hook' => 'Bagaimana sebuah grafik dapat membantu kita memprediksi suatu perubahan?',
            'summary' => 'Eksplorasi konsep fungsi, fungsi linear, dan fungsi kuadrat melalui grafik interaktif.',
            'goals' => [
                'Membedakan relasi dan fungsi serta menentukan domain dan range.',
                'Menganalisis gradien dan grafik fungsi linear.',
                'Menganalisis karakteristik grafik fungsi kuadrat.',
            ],
        ],
        'M10-04' => [
            'slug' => 'm10-04-trigonometri-dasar',
            'file' => 'resources/nyakola-matematika-10/trigonometri-dasar.html',
            'subtitle' => 'Temukan hubungan sudut, panjang sisi, dan jarak.',
            'hook' => 'Bagaimana mengukur tinggi sebuah bangunan tanpa harus memanjatnya?',
            'summary' => 'Eksplorasi perbandingan trigonometri, lingkaran satuan, serta penerapan sudut elevasi dan depresi.',
            'goals' => [
                'Menentukan nilai sinus, cosinus, dan tangen.',
                'Menganalisis sudut dan nilai trigonometri pada lingkaran satuan.',
                'Menerapkan trigonometri dalam pengukuran jarak dan tinggi.',
            ],
        ],
        'M10-05' => [
            'slug' => 'm10-05-statistika-dasar',
            'file' => 'resources/nyakola-matematika-10/statistika-dasar.html',
            'subtitle' => 'Ubah data menjadi informasi yang bermakna.',
            'hook' => 'Apakah nilai rata-rata selalu mampu menggambarkan kondisi sebenarnya?',
            'summary' => 'Eksplorasi penyajian data, ukuran pemusatan, dan ukuran penyebaran data.',
            'goals' => [
                'Menginterpretasikan tabel dan diagram data.',
                'Menentukan dan membandingkan mean, median, dan modus.',
                'Menganalisis ukuran penyebaran data.',
            ],
        ],
        'M10-06' => [
            'slug' => 'm10-06-probabilitas-dasar',
            'file' => 'resources/nyakola-matematika-10/probabilitas-dasar.html',
            'subtitle' => 'Pahami peluang dan ketidakpastian melalui eksperimen.',
            'hook' => 'Bisakah matematika membantu kita memahami kejadian yang tidak pasti?',
            'summary' => 'Eksplorasi ruang sampel, peluang empiris dan teoretis, serta peluang kejadian majemuk.',
            'goals' => [
                'Menentukan ruang sampel dan peluang kejadian.',
                'Membandingkan peluang empiris dengan peluang teoretis.',
                'Menganalisis peluang kejadian majemuk dan bersyarat.',
            ],
        ],
        'T10-01' => [
            'slug' => 't10-01-computational-thinking',
            'file' => 'resources/nyakola-teknologi-10/computational-thinking.html',
            'subtitle' => 'Pecah masalah, temukan pola, dan pilih informasi yang relevan.',
            'hook' => 'Semua petugas sibuk, mengapa masih ada paket yang menunggu label?',
            'summary' => 'Bantu koperasi sekolah membagi tugas, memperkirakan kedatangan pesanan, dan memilih data untuk kasir dan kurir.',
            'goals' => [
                'Urai pekerjaan menjadi tugas kecil. Tentukan hasil tiap tugas dan cara menggabungkannya.',
                'Cari keteraturan, buat prediksi, lalu periksa apakah data baru mendukungnya.',
                'Pilih informasi yang cukup untuk mengambil keputusan. Periksa apa yang hilang.',
            ],
        ],
        'T10-02' => [
            'slug' => 't10-02-algoritma-dasar',
            'file' => 'resources/nyakola-teknologi-10/algoritma-dasar.html',
            'subtitle' => 'Susun urutan, pilih cabang, dan hentikan perulangan pada waktu yang tepat.',
            'hook' => 'Apa yang terjadi bila label berat dicetak sebelum peti ditimbang?',
            'summary' => 'Susun instruksi untuk mengirim peti dari gudang tani, memilah berat, dan menghitung jumlah buah.',
            'goals' => [
                'Susun proses penimbangan sampai peti siap dikirim.',
                'Bedakan batas ketat dan batas yang mencakup nilai sama.',
                'Tentukan jumlah putaran dan periksa kapan proses berhenti.',
            ],
        ],
        'T10-03' => [
            'slug' => 't10-03-pemrograman-dasar',
            'file' => 'resources/nyakola-teknologi-10/pemrograman-dasar.html',
            'subtitle' => 'Telusuri nilai variabel, kondisi dan perulangan dalam potongan Python.',
            'hook' => 'Kiriman datang, mengapa jumlah bibit justru berkurang?',
            'summary' => 'Perbaiki pencatatan stok, aturan pemesanan dan jumlah panen dengan simulasi Python terbatas di kebun sekolah.',
            'goals' => [
                'Telusuri perubahan nilai stok setelah transaksi.',
                'Uji syarat pada stok di bawah, sama dengan, dan di atas batas.',
                'Gunakan for untuk mengumpulkan hasil dari beberapa baris.',
            ],
        ],
        'T10-04' => [
            'slug' => 't10-04-sistem-bilangan-dan-logika-digital',
            'file' => 'resources/nyakola-teknologi-10/sistem-bilangan-dan-logika-digital.html',
            'subtitle' => 'Baca bilangan biner, heksadesimal dan keluaran gerbang logika.',
            'hook' => 'Bagaimana lampu taman dapat menyala hanya ketika gelap dan ada orang?',
            'summary' => 'Atur sakelar pada panel taman, terjemahkan kode dan uji aturan lampu dengan dua sensor.',
            'goals' => [
                'Baca dan susun kode biner empat bit.',
                'Hubungkan delapan bit dengan dua digit heksadesimal.',
                'Uji AND, OR, dan NOT dengan dua sensor.',
            ],
        ],
        'S10-01' => [
            'slug' => 'besaran-dan-pengukuran',
            'file' => 'resources/nyakola-sains-10/besaran-pengukuran.html',
            'subtitle' => 'Satuan, alat ukur, dan seberapa yakin kita pada sebuah hasil ukur.',
            'hook' => 'Beras yang sama ditimbang di dua warung dan hasilnya berbeda. Mana yang benar, atau keduanya benar?',
            'summary' => 'Kamu belajar membedakan besaran pokok dan turunan, memilih alat ukur yang tepat, lalu menuliskan hasil ukur beserta ketidakpastian dan angka pentingnya.',
            'goals' => [
                'Menyatakan sebuah besaran dalam satuan SI dan mengubah satuannya dengan benar.',
                'Memilih alat ukur sesuai ketelitian yang dibutuhkan dan membaca skalanya.',
                'Menuliskan hasil ukur lengkap dengan ketidakpastian dan angka penting.',
            ],
        ],
        'S10-02' => [
            'slug' => 'vektor',
            'file' => 'resources/nyakola-sains-10/vektor.html',
            'subtitle' => 'Besaran yang punya arah, dan cara menggabungkannya.',
            'hook' => 'Kamu berlari 400 meter mengelilingi lapangan lalu berhenti di garis start. Berapa jauh sebenarnya kamu berpindah?',
            'summary' => 'Kamu belajar membedakan skalar dan vektor, menjumlahkan vektor searah, berlawanan, dan tegak lurus, lalu menguraikan vektor menjadi komponennya.',
            'goals' => [
                'Membedakan jarak dan perpindahan serta besaran skalar dan vektor.',
                'Menghitung resultan dua vektor, termasuk yang saling tegak lurus.',
                'Menguraikan sebuah vektor menjadi komponen mendatar dan tegak.',
            ],
        ],
        'S10-03' => [
            'slug' => 'kinematika-gerak',
            'file' => 'resources/nyakola-sains-10/kinematika.html',
            'subtitle' => 'Menjelaskan gerak lewat posisi, kecepatan, dan percepatan.',
            'hook' => 'Angkot dan motor sama-sama tiba dalam 10 menit. Apakah keduanya pasti sama cepat?',
            'summary' => 'Kamu belajar membedakan kelajuan dan kecepatan, membaca gerak lurus beraturan dari grafik, dan memprediksi gerak yang dipercepat.',
            'goals' => [
                'Membedakan kelajuan rata-rata dan kecepatan rata-rata dari data perjalanan.',
                'Membaca dan membuat grafik posisi–waktu untuk gerak lurus beraturan.',
                'Memprediksi kecepatan dan jarak benda yang dipercepat secara tetap.',
            ],
        ],
        'S10-04' => [
            'slug' => 'hukum-newton',
            'file' => 'resources/nyakola-sains-10/hukum-newton.html',
            'subtitle' => 'Kapan benda tetap diam, kapan berubah gerak, dan mengapa gaya selalu berpasangan.',
            'hook' => 'Gerobak penuh hasil panen lebih sulit didorong, dan juga lebih sulit dihentikan. Mengapa?',
            'summary' => 'Kamu belajar tiga Hukum Newton di gerobak Pak Asep: kelembaman, hubungan gaya–massa–percepatan, dan pasangan gaya aksi–reaksi.',
            'goals' => [
                'Menjelaskan mengapa benda mempertahankan geraknya ketika resultan gaya nol.',
                'Menghitung percepatan dari resultan gaya dan massa.',
                'Menunjukkan pasangan aksi–reaksi dan mengapa keduanya tidak saling meniadakan.',
            ],
        ],
    ];

    /** Modul lama yang sudah ada dipetakan ke kode kurikulum. */
    private const LEGACY_MAP = [
        'solar-cell-photovoltaic' => 'E11-05',
        'battery-energy-storage' => 'E12-01',
        'mikrohidro-pltmh-desa' => 'E11-07',
        'coastal-wind-turbine' => 'E11-06',
        'smart-microgrid-scada' => 'E12-02',
    ];

    /** Modul bab lama yang resmi dan terbit. */
    private const FLAGSHIP_LEGACY = ['E11-05', 'E12-01'];

    /**
     * Judul babak video pengiring modul bab dalam sentence case. Sama seperti CHAPTER_COPY, hanya judul
     * yang masih persis judul lama yang diganti, jadi suntingan mentor tidak tertimpa. [judul lama => judul baru]
     */
    private const VIDEO_TITLE_COPY = [
        'Opening: Konteks Desa & Pompa Irigasi' => 'Pembuka: Konteks desa & pompa irigasi',
        'Babak 1: Orientasi & Panen Foton' => 'Babak 1: Orientasi & panen foton',
        'Babak 2: Efek Iradiasi vs Arus Isc' => 'Babak 2: Efek iradiasi pada arus Isc',
        'Babak 3: Thermal Derating (Suhu 60°C)' => 'Babak 3: Panas menurunkan tegangan (60°C)',
        'Babak 4: Titik MPPT Optimal Misi' => 'Babak 4: Titik MPPT optimal untuk misi',
        'Opening: Posyandu & Kulkas Vaksin' => 'Pembuka: Posyandu & kulkas vaksin',
        'Babak 1: Panen Siang & Arsitektur ESS' => 'Babak 1: Panen siang & arsitektur ESS',
        'Babak 2: Duel MPPT vs PWM' => 'Babak 2: MPPT dibanding PWM',
        'Babak 3: Otonomi Malam & Risiko Blackout' => 'Babak 3: Otonomi malam & risiko padam',
        'Babak 4: Keseimbangan Mikrogrid Aman' => 'Babak 4: Keseimbangan mikrogrid aman',
    ];

    /** Stub peta jalan lama yang tidak ada di peta kurikulum resmi. */
    private const RETIRED_STUBS = ['electric-mobility-drivetrain', 'applied-math-financial-rates', 'sains-kelas-10'];

    /**
     * Judul bab modul native dalam sentence case. Hanya mengganti bab yang judulnya masih persis judul lama,
     * jadi suntingan mentor tidak tertimpa. [label lama, judul lama, label baru, judul baru]
     */
    private const CHAPTER_COPY = [
        ['Bab 01 • Fondasi Fenomena Alam', 'Mengapa Cahaya Matahari Bisa Menggerakkan Listrik Tanpa Mesin?', 'Bab 01 • Fondasi fenomena alam', 'Mengapa cahaya matahari bisa menggerakkan listrik tanpa mesin?'],
        ['Bab 02 • Mekanisme Fisis Internal', 'Di Dalam Lapisan Silikon: Cara Kerja Sambungan P-N (P-N Junction)', 'Bab 02 • Mekanisme di dalam sel', 'Di dalam lapisan silikon: cara kerja sambungan P-N'],
        ['Bab 03 • Kurva Karakteristik & Miskonsepsi', 'Membaca Kurva I-V, Titik MPP, dan Paradoks Panas Tropis', 'Bab 03 • Kurva karakteristik', 'Membaca kurva I-V, titik MPP, dan paradoks panas tropis'],
        ['Bab 04 • Contoh Perhitungan Rekayasa', 'Menghitung Daya Aktual Pompa Irigasi Sawah Desa (Worked Example)', 'Bab 04 • Contoh perhitungan', 'Menghitung daya aktual pompa irigasi sawah desa'],
        ['Bab 05 • Proteksi & Aplikasi Lapangan', 'Bayangan Parsial (Partial Shading), Bypass Diode, dan Desain Atap Tropis', 'Bab 05 • Proteksi dan aplikasi lapangan', 'Bayangan parsial, dioda bypass, dan desain atap tropis'],
        ['Bab 01 • Filosofi Lumbung Energi', 'Mengatasi Sifat Intermiten Matahari dengan Sistem Penyimpanan', 'Bab 01 • Lumbung energi', 'Mengatasi sifat matahari yang putus-sambung dengan penyimpanan'],
        ['Bab 02 • Teknologi Pengendali Pengisian', 'Membandingkan Direct Connection, PWM, dan MPPT Charge Controller', 'Bab 02 • Pengendali pengisian', 'Membandingkan sambungan langsung, PWM, dan MPPT'],
        ['Bab 03 • Algoritma CC-CV, SoC & DoD', 'Mengapa Pengisian Baterai Wajib Melalui Tahap CC-CV?', 'Bab 03 • CC-CV, SoC, dan DoD', 'Mengapa pengisian baterai wajib melalui tahap CC-CV?'],
        ['Bab 04 • Contoh Perhitungan Rekayasa', 'Menghitung Arus MPPT dan Ketahanan Baterai Posyandu (Worked Example)', 'Bab 04 • Contoh perhitungan', 'Menghitung arus MPPT dan ketahanan baterai posyandu'],
        ['Bab 05 • C-Rate, Days of Autonomy & LCOE', 'Menentukan Kapasitas Bank Baterai untuk Hari Mendung & Umur Pakai Desa', 'Bab 05 • C-rate, hari otonomi, dan LCOE', 'Menentukan kapasitas baterai untuk hari mendung dan umur pakai'],
    ];

    public function run(): void
    {
        // Periksa slot teknologi sebelum menyentuh modul atau bank soal milik mentor.
        foreach (['T10-01', 'T10-02', 'T10-03', 'T10-04',
                'E10-01', 'E10-02', 'E10-03', 'E10-04',
                'M10-01', 'M10-02', 'M10-03',
    'M10-04', 'M10-05', 'M10-06',
                ] as $code) {
            $meta = self::PACKAGES[$code];
            $slots = Module::where('code', $code)->orWhere('slug', $meta['slug'])->get();
            foreach ($slots as $slot) {
                $emptySlot = $slot->status === 'coming_soon' && empty($slot->package_path);
                $official = $slot->delivery === 'package' && $slot->package_path === $meta['file'];
                if ($slots->count() > 1 || $slot->author_id !== null || $slot->code !== $code
                    || $slot->slug !== $meta['slug'] || (! $emptySlot && ! $official)) {
                    throw new \RuntimeException("Slot {$code} sudah digunakan atau berbeda. Periksa modul sebelum melanjutkan.");
                }
            }
        }

        Module::whereIn('slug', self::RETIRED_STUBS)
            ->whereDoesntHave('userProgress')
            ->delete();

        $rows = $this->curriculumRows();
        $order = 1;
        $legacyByCode = array_flip(self::LEGACY_MAP);

        foreach ($rows as $row) {
            [$strand, $grade] = Curriculum::parseCode($row['kode']) ?? [null, null];
            $order++;

            if (isset(self::PACKAGES[$row['kode']])) {
                $this->seedPackage($row, $strand, $grade, $order);

                continue;
            }

            if (isset($legacyByCode[$row['kode']])) {
                Module::where('slug', $legacyByCode[$row['kode']])->update([
                    'code' => $row['kode'],
                    'grade' => $grade,
                    'strand' => $strand,
                    'category' => Curriculum::strandLabel($strand),
                    'order_index' => min(255, $order),
                    // Hanya modul bab resmi yang unggulan; draf contoh mentor lama tetap modul biasa.
                    'is_flagship' => in_array($row['kode'], self::FLAGSHIP_LEGACY, true),
                ]);

                continue;
            }

            // Slot kurikulum yang belum ditulis. Slot yang sudah diklaim mentor (atau modul lain dengan kode sama)
            // tidak disentuh, karena seeder ini dijalankan di setiap deploy.
            if (Module::where('code', $row['kode'])->where(fn ($q) => $q->whereNotNull('author_id')->orWhere('status', '!=', 'coming_soon'))->exists()) {
                continue;
            }
            $this->saveEmptySlot($row, $strand, $grade, $order);
        }

        // Modul yang kini paket tidak lagi memakai soal diagnostik bab lamanya.
        QuestionItem::where('source', 'legacy')
            ->whereIn('module_id', Module::where('delivery', 'package')->pluck('id'))
            ->delete();

        TopicMap::backfill();
        foreach (self::CHAPTER_COPY as [$oldBadge, $oldTitle, $newBadge, $newTitle]) {
            \App\Models\Chapter::where('title', $oldTitle)->update(['badge_label' => $newBadge, 'title' => $newTitle]);
        }
        $this->syncVideoTitles();
        $this->syncChapterQuestions();
        $this->importLegacyDiagnostics();

        foreach (app(BankImporter::class)->importAll() as $code => $r) {
            if ($r['errors'] && $this->command) {
                $this->command->warn("Bank soal {$code}: ".implode('; ', array_slice($r['errors'], 0, 5)));
            }
        }

        Cache::forget('nyakola_landing_stats');
    }

    /**
     * Cek awal dan Evaluasi modul bab memakai set soal yang berbeda dan masing-masing mencakup semua bab.
     * Soal lama hanya diberi fase bila belum punya; soal baru dibuat sekali, jadi suntingan mentor tidak tertimpa.
     * Pilihan jawaban diperbarui hanya bila isinya masih sama dengan versi resmi sebelumnya (`replaces`).
     */
    private function syncChapterQuestions(): void
    {
        foreach (Module::whereIn('code', self::FLAGSHIP_LEGACY)->where('delivery', 'native')->get() as $module) {
            $set = TopicMap::chapterSet($module->code);
            foreach ($set['existing'] as $old) {
                DiagnosticQuestion::where('module_id', $module->id)->whereNull('phase')
                    ->where('question_text', 'like', $old['starts_with'].'%')->update(['phase' => $old['phase']]);
                $question = DiagnosticQuestion::where('module_id', $module->id)->whereNull('seed_key')
                    ->where('question_text', 'like', $old['starts_with'].'%')->first();
                $this->refreshOptions($module, $question, $old);
            }
            foreach ($set['items'] as $i => $item) {
                $question = DiagnosticQuestion::firstOrCreate(
                    ['module_id' => $module->id, 'seed_key' => $item['id']],
                    [
                        'phase' => $item['phase'],
                        'order_index' => 10 + $i,
                        'topic_index' => $item['topic_index'],
                        'question_text' => $item['question_text'],
                        'options_json' => array_map(fn ($o) => $o + ['misconception_tag' => null, 'misconception_title' => null], $item['options']),
                        'correct_option' => $item['correct_option'],
                        'scientific_explanation' => $item['scientific_explanation'],
                    ]
                );
                $this->refreshOptions($module, $question, $item);
            }
        }
    }

    /** Mengganti pilihan jawaban yang belum pernah disunting, sekaligus memindahkan jawaban siswa yang tersimpan. */
    private function refreshOptions(Module $module, ?DiagnosticQuestion $question, array $item): void
    {
        if (! $question || ! isset($item['options'], $item['replaces'])) {
            return;
        }
        $parts = [$question->question_text, ...array_column($question->options_json ?? [], 'text'), $question->correct_option];
        if (! in_array(sha1(implode("\n", $parts)), $item['replaces'], true)) {
            return;
        }

        $answers = app(SavedAnswerRemapper::class);
        $map = SavedAnswerRemapper::mapOptions($question->options_json, $question->correct_option, $item['options'], $item['correct_option']);
        $question->update([
            'options_json' => array_map(fn ($o) => $o + ['misconception_tag' => null, 'misconception_title' => null], $item['options']),
            'correct_option' => $item['correct_option'],
        ]);
        $answers->diagnosticQuestion($module, $question->id, $map);
    }

    /** Judul babak video pengiring di modul bab yang sudah terpasang di server mengikuti VIDEO_TITLE_COPY. */
    private function syncVideoTitles(): void
    {
        foreach (Module::whereIn('code', self::FLAGSHIP_LEGACY)->get() as $module) {
            $stages = (array) ($module->video_choreography_json ?? []);
            $changed = false;
            foreach ($stages as $i => $stage) {
                $title = is_array($stage) ? ($stage['title'] ?? null) : null;
                if (is_string($title) && isset(self::VIDEO_TITLE_COPY[$title])) {
                    $stages[$i]['title'] = self::VIDEO_TITLE_COPY[$title];
                    $changed = true;
                }
            }
            if ($changed) {
                $module->update(['video_choreography_json' => $stages]);
            }
        }
    }

    private function seedPackage(array $row, ?string $strand, ?int $grade, int $order): void
    {
        $meta = self::PACKAGES[$row['kode']];

        $module = Module::updateOrCreate(
            ['slug' => $meta['slug']],
            [
                'code' => $row['kode'],
                'title' => $row['judul'],
                'subtitle' => $meta['subtitle'],
                'category' => Curriculum::strandLabel($strand),
                'grade' => $grade,
                'strand' => $strand,
                'delivery' => 'package',
                'is_flagship' => true,
                'order_index' => min(255, $order),
                'status' => 'published',
                'engine_type' => 'interactive_diagram',
                'mystery_hook' => $meta['hook'],
                'summary' => $meta['summary'],
                'learning_goals_json' => $meta['goals'],
                'estimated_minutes' => 90,
                'video_mentor_name' => $meta['video_by'] ?? 'Aru',
                'video_url' => null,
                'video_choreography_json' => $meta['videos'] ?? null,
            ]
        );

        $report = app(PackageImporter::class)->import($module, $meta['file']);
        if (! $report['ok'] && $this->command) {
            $this->command->warn("Paket {$row['kode']} belum valid: ".implode('; ', $report['errors']));
        }
    }

    /** Soal diagnostik modul lama ikut masuk bank soal supaya modul lama juga bisa diujikan. */
    private function importLegacyDiagnostics(): void
    {
        $modules = Module::with('diagnosticQuestions')->where('delivery', 'native')->get();

        foreach ($modules as $module) {
            foreach ($module->diagnosticQuestions as $q) {
                $old = QuestionItem::where('module_id', $module->id)->where('external_id', 'DQ'.$q->id)->first();
                $item = QuestionItem::updateOrCreate(
                    ['module_id' => $module->id, 'external_id' => 'DQ'.$q->id],
                    [
                        'topic_index' => $q->topic_index,
                        'origin_phase' => $q->phase === 'post' ? 'evaluasi' : 'diagnostik',
                        'type' => 'mcq',
                        'stem' => $q->question_text,
                        'options_json' => collect($q->options_json ?? [])->map(fn ($o) => [
                            'key' => $o['key'] ?? '',
                            'text' => $o['text'] ?? '',
                            'why' => isset($o['misconception_title']) ? 'Sering terjadi: '.$o['misconception_title'].'.' : '',
                        ])->values()->all(),
                        'answer_json' => ['key' => $q->correct_option],
                        'explanation' => $q->scientific_explanation,
                        'source' => 'legacy',
                        'review_status' => 'verified',
                    ]
                );
                if ($old) {
                    app(SavedAnswerRemapper::class)->module($module, [$item->id => SavedAnswerRemapper::mapOptions(
                        $old->options_json, $old->answer_json['key'] ?? null, $item->options_json, $item->answer_json['key'] ?? null
                    )]);
                }
            }
        }
    }

    /**
     * Mengembalikan satu slot kurikulum menjadi slot kosong, mis. setelah admin menghapus draf mentor.
     * Tidak melakukan apa pun bila kodenya tidak ada di peta kurikulum atau slotnya sedang dipakai.
     */
    public function restoreSlot(string $code): void
    {
        $order = 1;
        foreach ($this->curriculumRows() as $row) {
            $order++;
            if ($row['kode'] !== $code || isset(self::PACKAGES[$code])) {
                continue;
            }
            if (Module::where('code', $code)->exists()) {
                return;
            }
            [$strand, $grade] = Curriculum::parseCode($code) ?? [null, null];
            $this->saveEmptySlot($row, $strand, $grade, $order);
        }
    }

    private function saveEmptySlot(array $row, ?string $strand, ?int $grade, int $order): void
    {
        $slot = Module::firstOrNew(['slug' => Str::slug($row['kode'].' '.$row['judul'])]);
        $slot->fill([
            'code' => $row['kode'],
            'title' => $row['judul'],
            'category' => Curriculum::strandLabel($strand),
            'grade' => $grade,
            'strand' => $strand,
            'order_index' => min(255, $order),
            'status' => 'coming_soon',
            'engine_type' => 'coming_soon',
        ]);
        if (! $slot->exists) {
            $slot->subtitle = '';
            $slot->summary = '';
        }
        $slot->save();
    }

    private function curriculumRows(): array
    {
        $handle = fopen(database_path('data/peta-kurikulum.csv'), 'r');
        $header = fgetcsv($handle);
        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            if (count($line) === count($header)) {
                $rows[] = array_combine($header, $line);
            }
        }
        fclose($handle);

        return $rows;
    }
}

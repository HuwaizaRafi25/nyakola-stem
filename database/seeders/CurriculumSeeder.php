<?php

namespace Database\Seeders;

use App\Models\DiagnosticQuestion;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Services\BankImporter;
use App\Services\MissionCheck;
use App\Services\ModuleReadiness;
use App\Services\PackageImporter;
use App\Services\SavedAnswerRemapper;
use App\Support\Curriculum;
use App\Support\TopicMap;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyusun katalog NYAKOLA mengikuti peta kurikulum Kelas → Rumpun → Modul:
 * - paket resmi diperiksa bersama bank soal sebelum terbit;
 * - modul energi lama dipetakan ke kode kurikulum resmi;
 * - judul lain dari peta kurikulum menjadi slot kosong (coming_soon) yang bisa diklaim mentor di Studio Modul.
 * Aman dijalankan berulang.
 */
class CurriculumSeeder extends Seeder
{
    /** Modul paket yang sudah lulus produksi. */
    public const PACKAGES = [
        'S11-01' => [
            'slug' => 's11-01-momentum-dan-impuls',
            'file' => 'resources/nyakola-sains-11/momentum-dan-impuls.html',
            'subtitle' => 'Selidiki gerak, perubahan momentum, dan tumbukan lewat percobaan troli.',
            'hook' => 'Mengapa troli penuh buku lebih sulit dihentikan dalam waktu yang sama?',
            'summary' => 'Bandingkan momentum dua troli, baca grafik gaya terhadap waktu, lalu prediksi gerak setelah kedua troli menyatu.',
            'goals' => [
                'Menghitung momentum dan menafsirkan arah gerak.',
                'Menghubungkan luas grafik gaya terhadap waktu dengan impuls dan jarak henti.',
                'Memprediksi kecepatan dan membandingkan energi kinetik sebelum dan sesudah tumbukan.',
            ],
        ],
        'S11-02' => [
            'slug' => 's11-02-dinamika-rotasi',
            'file' => 'resources/nyakola-sains-11/dinamika-rotasi.html',
            'subtitle' => 'Selidiki momen gaya, momen inersia, dan momentum sudut lewat palang, dudukan putar, dan penari.',
            'hook' => 'Mengapa gaya yang sama kadang memutar benda dan kadang tidak?',
            'summary' => 'Hitung momen gaya, nilai data roda, lalu atur putaran penari dengan dua batas sekaligus.',
            'goals' => [
                'Menghitung momen gaya dan arah putar.',
                'Menyimpulkan sebaran massa dari data momen gaya dan percepatan sudut.',
                'Memprediksi perubahan kecepatan sudut saat momentum sudut kekal.',
            ],
        ],
        'S11-03' => [
            'slug' => 's11-03-elastisitas',
            'file' => 'resources/nyakola-sains-11/elastisitas.html',
            'subtitle' => 'Tegangan, pegas, dan getaran.',
            'hook' => 'Mengapa kawat, pegas, dan ayunan kembali ke bentuk semula, dan kapan tidak lagi?',
            'summary' => 'Hitung modulus Young dari data tarikan, rancang susunan pegas untuk bangku taman, dan setel ayunan berpegas dari periode dan kelajuannya.',
            'goals' => [
                'Menghitung tegangan, regangan, dan modulus Young, lalu mengenali bahan.',
                'Merancang susunan pegas yang memenuhi batas turun dan batas gaya.',
                'Memprediksi periode dan kelajuan terbesar getaran massa pada pegas.',
            ],
        ],
        'S11-04' => [
            'slug' => 's11-04-fluida-statis-dan-dinamis',
            'file' => 'resources/nyakola-sains-11/fluida-statis-dinamis.html',
            'subtitle' => 'Tekanan, gaya apung, dan aliran.',
            'hook' => 'Mengapa air bisa menekan, mengangkat, dan mengisap tanpa mesin?',
            'summary' => 'Periksa tekanan keran dari tandon, uji kerajinan logam dengan penimbangan di cairan, dan rancang pipa berleher yang mengisap pupuk cair.',
            'goals' => [
                'Menghitung tekanan zat cair dari kedalaman dan memakai hukum Pascal.',
                'Menyimpulkan massa jenis benda dari penimbangan di udara dan di cairan.',
                'Merancang pipa berleher yang memenuhi batas debit, kelajuan, dan tekanan.',
            ],
        ],
        'M11-01' => [
            'slug' => 'm11-01-komposisi-dan-invers-fungsi',
            'file' => 'resources/nyakola-matematika-11/komposisi-dan-invers-fungsi.html',
            'subtitle' => 'Pahami domain, komposisi, dan pembalikan fungsi lewat alur pesanan.',
            'hook' => 'Ketika diskon dan ongkir masuk nota yang sama, apakah urutan memengaruhi harga akhir?',
            'summary' => 'Telusuri masukan dan keluaran fungsi, bandingkan urutan komposisi, lalu balik operasi untuk memeriksa invers.',
            'goals' => [
                'Membedakan masukan yang sah dan keluaran yang tercapai pada sebuah fungsi.',
                'Menghitung dan membandingkan urutan komposisi dua fungsi.',
                'Menentukan invers fungsi dan memverifikasi kedua komposisinya.',
            ],
        ],
        'M11-02' => [
            'slug' => 'm11-02-matriks',
            'file' => 'resources/nyakola-matematika-11/matriks.html',
            'subtitle' => 'Kelola data terstruktur, perkalian, determinan, dan invers matriks.',
            'hook' => 'Bagaimana memastikan stok rak koperasi tidak tertukar saat menghitung saldo dua nota?',
            'summary' => 'Baca data menggunakan indeks baris dan kolom, kalikan matriks untuk saldo bersih, lalu uji determinan sebelum invers.',
            'goals' => [
                'Membaca dan menafsirkan elemen matriks berdasarkan indeks baris dan kolom.',
                'Menghitung hasil perkalian matriks dengan memadukan baris dan kolom.',
                'Menguji determinan matriks 2×2 untuk menentukan keberadaan invers.',
            ],
        ],
        'M11-03' => [
            'slug' => 'm11-03-geometri-dan-transformasi',
            'file' => 'resources/nyakola-matematika-11/geometri-dan-transformasi.html',
            'subtitle' => 'Selidiki translasi, refleksi, dan dilatasi pada koordinat nyata.',
            'hook' => 'Apa yang tetap sama saat motif batik digeser, lampu dicerminkan, atau denah taman diperbesar?',
            'summary' => 'Uji perubahan koordinat titik dan ukuran bangun melalui translasi motif, refleksi cermin, dan dilatasi denah.',
            'goals' => [
                'Menentukan bayangan titik dan sifat translasi yang mempertahankan bentuk serta orientasi.',
                'Menghitung posisi bayangan refleksi terhadap garis vertikal dengan jarak sama ke cermin.',
                'Menentukan skala dilatasi dan membandingkan rasio sisi serta luas bangun.',
            ],
        ],
        'M11-04' => [
            'slug' => 'm11-04-trigonometri-lanjutan',
            'file' => 'resources/nyakola-matematika-11/trigonometri-lanjutan.html',
            'subtitle' => 'Eksplorasi sudut rangkap, fase gelombang, dan relasi sisi-sudut segitiga.',
            'hook' => 'Mengapa roda berdiameter setengah berputar dua kali lebih cepat daripada roda penggeraknya?',
            'summary' => 'Amati nilai trigonometri sudut rangkap, pergeseran fase gelombang tanpa mengubah amplitudo, dan aturan sudut pada segitiga.',
            'goals' => [
                'Menganalisis identitas dan keluaran sudut rangkap pada gerak melingkar.',
                'Menjelaskan perubahan fase gelombang sinus dengan amplitudo tetap.',
                'Menerapkan hubungan sudut dan panjang sisi segitiga untuk mengukur jarak.',
            ],
        ],
        'M11-05' => [
            'slug' => 'm11-05-barisan-dan-deret',
            'file' => 'resources/nyakola-matematika-11/barisan-dan-deret.html',
            'subtitle' => 'Modelkan pola bertambah tetap dan tumbuh berlipat dalam barisan dan deret.',
            'hook' => 'Bagaimana memperkirakan kursi tribun, total kotak gudang, dan panel pameran bertingkat?',
            'summary' => 'Bandingkan barisan aritmetika berselisih tetap, jumlah deret aritmetika, dan pertumbuhan geometri berrasio tetap.',
            'goals' => [
                'Menentukan suku ke-n barisan aritmetika berdasarkan selisih tetap.',
                'Menghitung jumlah parsial deret aritmetika dari penambahan berurutan.',
                'Memprediksi suku dan jumlah pertumbuhan geometri dengan rasio tetap.',
            ],
        ],
        'M11-06' => [
            'slug' => 'm11-06-analisis-data-dan-statistika',
            'file' => 'resources/nyakola-matematika-11/analisis-data-dan-statistika.html',
            'subtitle' => 'Uji efek pencilan, sebaran data, dan prediksi regresi linear.',
            'hook' => 'Mengapa satu hari pinjaman ekstrem dapat menggeser rata-rata meski data lain tetap?',
            'summary' => 'Bandingkan kepekaan rata-rata dan median terhadap pencilan, ukur sebaran data, dan evaluasi prediksi tren linear.',
            'goals' => [
                'Menganalisis pengaruh pencilan terhadap nilai rata-rata.',
                'Menghitung ukuran sebaran dan membandingkannya dengan kestabilan median.',
                'Menafsirkan garis regresi linear serta selisih prediksi terhadap pengamatan.',
            ],
        ],
        'T11-01' => [
            'slug' => 't11-01-pemrograman-lanjutan',
            'file' => 'resources/nyakola-teknologi-11/pemrograman-lanjutan.html',
            'subtitle' => 'Bangun fungsi teruji, saring daftar, dan telusuri pencarian linear.',
            'hook' => 'Mengapa dua kasir bisa memberi harga berbeda saat aturan hitung tidak dipisah menjadi fungsi?',
            'summary' => 'Pisahkan aturan hitung ke fungsi dengan nilai balik, saring daftar skor tanpa merusak urutan, dan uji pencarian linear.',
            'goals' => [
                'Merancang fungsi dengan parameter dan nilai balik yang dapat diuji ulang.',
                'Menyaring elemen daftar sambil membedakan indeks, nilai, dan jumlah hasil.',
                'Menelusuri pencarian linear dengan indeks berbasis nol, jumlah pemeriksaan, dan tanda gagal.',
            ],
        ],
        'T11-02' => [
            'slug' => 't11-02-sensor-dan-aktuator',
            'file' => 'resources/nyakola-teknologi-11/sensor-dan-aktuator.html',
            'subtitle' => 'Kalibrasi pembacaan sensor, atur pulsa aktuator, dan uji ambang keputusan.',
            'hook' => 'Mengapa suhu di layar lemari bibit bisa lebih tinggi daripada termometer acuan?',
            'summary' => 'Bandingkan bacaan sensor dengan acuan untuk kalibrasi, atur siklus kerja PWM pada lampu, dan rancang ambang pompa kebun.',
            'goals' => [
                'Menghitung galat dan mengkalibrasi pembacaan sensor terhadap acuan.',
                'Menjelaskan hubungan waktu aktif dan padam dalam satu periode pulsa aktuator.',
                'Menguji keputusan kendali di bawah, tepat pada, dan di atas nilai ambang.',
            ],
        ],
        'T11-03' => [
            'slug' => 't11-03-mikrokontroler',
            'file' => 'resources/nyakola-teknologi-11/mikrokontroler.html',
            'subtitle' => 'Konversi tegangan ke bilangan, atur periode program, dan kendalikan keadaan.',
            'hook' => 'Bagaimana pengendali kecil mengubah cahaya yang berubah terus menjadi angka dan hitungan tombol?',
            'summary' => 'Eksplorasi konversi tegangan dengan resolusi ADC, dampak periode sampling, serta deteksi transisi keadaan tombol.',
            'goals' => [
                'Mengonversi tegangan menjadi bilangan sesuai acuan dan resolusi ADC.',
                'Menentukan periode perulangan sesuai kebutuhan pengamatan perubahan sinyal.',
                'Membedakan pembacaan status tahan dan deteksi peralihan keadaan pada kendali.',
            ],
        ],
        'T11-04' => [
            'slug' => 't11-04-internet-of-things-iot',
            'file' => 'resources/nyakola-teknologi-11/internet-of-things.html',
            'subtitle' => 'Rancang interval telemetri, kelola antrean gerbang, dan jaga kesegaran data.',
            'hook' => 'Apakah angka terbaru di papan cuaca sekolah pasti menggambarkan keadaan saat ini?',
            'summary' => 'Seimbangkan interval kirim dengan anggaran data, telusuri antrean pesan di gerbang, dan audit cap waktu serta sumber data.',
            'goals' => [
                'Memilih interval kirim telemetri sesuai kebutuhan informasi dan anggaran data.',
                'Membedakan jumlah pesan yang tiba, diterima gerbang, dan ditampilkan.',
                'Memeriksa kesegaran cap waktu, satuan, dan sumber data pada sistem IoT.',
            ],
        ],
        'T11-05' => [
            'slug' => 't11-05-pengolahan-dan-visualisasi-data',
            'file' => 'resources/nyakola-teknologi-11/pengolahan-dan-visualisasi-data.html',
            'subtitle' => 'Bersihkan data duplikat, rangkum sebaran waktu tunggu, dan uji klaim grafik.',
            'hook' => 'Apakah batang grafik yang tampak tinggi selalu berarti jumlah pinjaman melonjak besar?',
            'summary' => 'Tentukan kunci pembersihan catatan duplikat, bandingkan pusat dan sebaran waktu tunggu, serta periksa skala grafik.',
            'goals' => [
                'Memilih kunci baris yang tepat sebelum menghapus catatan duplikat.',
                'Membandingkan rata-rata, median, dan sebaran saat terdapat nilai ekstrem.',
                'Mengevaluasi judul, skala sumbu, dan sumber sebelum menyimpulkan pola grafik.',
            ],
        ],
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
    public const LEGACY_MAP = [
        'solar-cell-photovoltaic' => 'E11-05',
        'battery-energy-storage' => 'E12-01',
        'coastal-wind-turbine' => 'E11-06',
        'smart-microgrid-scada' => 'E12-02',
    ];

    /** Draf contoh Mikrohidro. Pernah menempati E11-07; sekarang arsip rujukan, terpisah dari modul resminya. */
    public const SAMPLE_DRAFT = ['slug' => 'mikrohidro-pltmh-desa', 'code' => 'EBT-03', 'slot' => 'E11-07',
        'owner' => 'mentor.ebt@nyakola.id', 'title' => 'Mikrohidro (PLTMH) — Konversi Energi Fluida Sungai Desa'];

    /**
     * Slot yang disiapkan tim untuk modul resmi. Tidak bisa diklaim lewat Studio Modul atau diisi arsip mentor.
     * Hanya mencegah klaim baru: karya mentor yang sudah ada di slot itu tidak disentuh.
     * Setelah paketnya masuk PACKAGES, hapus kodenya dari sini. Urutan gelombang: docs/master-production-roadmap.md.
     */
    public const RESERVED = [
        // Batch 10
        'M12-01' => 'Limit Fungsi',
        'T12-06' => 'Sistem Tertanam (Embedded Systems)',
        'S11-05' => 'Suhu dan Kalor',
        'E11-01' => 'Struktur dan Material',
        'M12-02' => 'Turunan',
        'E11-02' => 'Sistem Mekanik',
        'S11-06' => 'Termodinamika',
        'T12-03' => 'Internet of Things Lanjutan',
        'S12-01' => 'Listrik Statis',
        'E11-04' => 'Sistem Otomasi Dasar',
        // Gelombang 3
        'E11-07' => 'Energi Air (Mikrohidro)',
    ];

    /** Modul paket resmi dengan pemeriksaan kesiapan ketat sebelum publikasi. */
    private const STRICT_PACKAGES = [
        'S11-01', 'S11-02', 'S11-03', 'S11-04',
        'M11-01', 'M11-02', 'M11-03', 'M11-04', 'M11-05', 'M11-06',
        'T11-01', 'T11-02', 'T11-03', 'T11-04', 'T11-05',
    ];

    /** Modul bab lama yang resmi dan terbit. */
    public const FLAGSHIP_LEGACY = ['E11-05', 'E12-01'];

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
    public const RETIRED_STUBS = ['electric-mobility-drivetrain', 'applied-math-financial-rates', 'sains-kelas-10'];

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
        DB::transaction(fn () => $this->syncCurriculum());
        Cache::forget('nyakola_landing_stats');
    }

    private function syncCurriculum(): void
    {
        $this->archiveSampleDraft();

        // Kunci identitas sebelum menulis konten atau soal, termasuk saat mengisi slot baru.
        foreach (self::PACKAGES as $code => $meta) {
            $slots = Module::where('code', $code)->orWhere('slug', $meta['slug'])->lockForUpdate()->get();
            if (self::slotConflict($code, $slots)) {
                throw new \RuntimeException("Slot {$code} sudah digunakan atau berbeda. Periksa modul sebelum melanjutkan.");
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
                Module::where('slug', $legacyByCode[$row['kode']])
                    ->whereIn('code', ['EBT-01', 'EBT-02', 'EBT-03', 'EBT-04', 'EBT-05'])
                    ->update([
                    'code' => $row['kode'],
                    'grade' => $grade,
                    'strand' => $strand,
                    'category' => Curriculum::strandLabel($strand),
                    'order_index' => min(255, $order),
                    // Hanya modul bab resmi yang unggulan; draf contoh mentor lama tetap modul biasa.
                    'is_flagship' => in_array($row['kode'], self::FLAGSHIP_LEGACY, true),
                ]);

                // Modul lamanya bisa tidak ada (misalnya tanpa akun contoh). Slot biasa tetap dibuat supaya peta selalu 72.
                if (in_array($row['kode'], self::FLAGSHIP_LEGACY, true) || Module::where('code', $row['kode'])->exists()) {
                    continue;
                }
            }

            // Slot kurikulum yang belum ditulis. Slot yang sudah diklaim mentor (atau modul lain dengan kode sama)
            // tidak disentuh, karena seeder ini dijalankan di setiap deploy.
            if (Module::where('code', $row['kode'])->get()->contains(fn (Module $m) => ! $m->neverOwned() || $m->status !== 'coming_soon')) {
                continue;
            }
            $this->saveEmptySlot($row, $strand, $grade, $order);
        }

        // Modul yang kini paket tidak lagi memakai soal diagnostik bab lamanya.
        QuestionItem::where('source', 'legacy')
            ->whereIn('module_id', Module::whereIn('code', array_keys(self::PACKAGES))->pluck('id'))
            ->delete();

        TopicMap::backfill();
        foreach (self::CHAPTER_COPY as [$oldBadge, $oldTitle, $newBadge, $newTitle]) {
            \App\Models\Chapter::where('title', $oldTitle)
                ->whereIn('module_id', Module::whereIn('code', self::FLAGSHIP_LEGACY)->select('id'))
                ->update(['badge_label' => $newBadge, 'title' => $newTitle]);
        }
        $this->syncVideoTitles();
        $this->syncChapterQuestions();
        $this->importLegacyDiagnostics();

        // Bank paket sudah diimpor bersama paketnya. Hanya dua modul bab resmi yang tersisa.
        foreach (self::FLAGSHIP_LEGACY as $code) {
            $module = Module::where('code', $code)->where('slug', $legacyByCode[$code])
                ->where('delivery', 'native')->where('is_flagship', true)->first();
            if ($module) {
                $this->importBank($module);
            }
        }
    }

    /**
     * Alasan slot paket resmi tidak boleh ditulis, atau null bila aman. Dipakai juga oleh nyakola:slot-check.
     *
     * @param  \Illuminate\Support\Collection<int, Module>  $slots  semua baris dengan kode atau slug resmi itu
     */
    public static function slotConflict(string $code, $slots): ?string
    {
        $meta = self::PACKAGES[$code];
        if ($slots->count() > 1) {
            return 'Lebih dari satu modul memakai kode atau slug resmi.';
        }
        $slot = $slots->first();

        return match (true) {
            $slot === null => null,
            $slot->author_id !== null => 'Slot dimiliki mentor.',
            ! $slot->neverOwned() => 'Slot berisi karya mentor yang akunnya sudah dihapus.',
            $slot->code !== $code => 'Slug resmi dipakai modul berkode lain.',
            $slot->slug !== $meta['slug'] => 'Slug berbeda dari slug resmi.',
            $slot->status === 'coming_soon' && empty($slot->package_path) => null,
            $slot->delivery === 'package' && $slot->package_path === $meta['file'] => null,
            default => 'Slot berisi modul lain.',
        };
    }

    /** Baris draf contoh yang masih perlu diarsipkan. Judul dan pemiliknya harus bawaan; karya mentor sungguhan tidak disentuh. */
    public static function sampleDraft(): ?Module
    {
        $d = self::SAMPLE_DRAFT;
        $draft = Module::with('author')->where('slug', $d['slug'])->first();

        return $draft && ! $draft->isArchived() && in_array($draft->code, [$d['code'], $d['slot']], true)
            && in_array($draft->status, ['draft', 'pending_review'], true)
            && $draft->title === $d['title'] && $draft->author?->email === $d['owner'] ? $draft : null;
    }

    /** ID, slug, pemilik, bab, dan isi draf tetap. Yang berubah hanya kode, status, dan penanda kelasnya. */
    private function archiveSampleDraft(): void
    {
        $draft = self::sampleDraft();
        $draft?->forceFill([
            'code' => self::SAMPLE_DRAFT['code'],
            'status' => 'draft',
            'grade' => null,
            'strand' => null,
            'simulation_config_json' => (array) $draft->simulation_config_json
                + ['arsip' => ['rujukan_untuk' => self::SAMPLE_DRAFT['slot'], 'pada' => now()->toIso8601String()]],
        ])->save();
    }

    private function importBank(Module $module): void
    {
        $bank = app(BankImporter::class);
        $path = $bank->directory().'/'.$module->code.'.json';
        $json = is_file($path) ? file_get_contents($path) : '';
        if ((json_decode($json, true)['module'] ?? null) !== $module->code) {
            throw new \RuntimeException("Identitas bank {$module->code} tidak cocok.");
        }
        $result = $bank->import($module, $path);
        if ($result['errors'] || $result['skipped'] || ! $result['imported']) {
            throw new \RuntimeException("Impor bank {$module->code} gagal: ".implode('; ', $result['errors']));
        }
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
                'status' => Module::where('code', $row['kode'])->value('status') ?? 'coming_soon',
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
        if (! $report['ok']) {
            throw new \RuntimeException("Paket {$module->code} tidak valid: ".implode('; ', $report['errors']));
        }

        $this->importBank($module);
        $module->refresh();
        $review = app(ModuleReadiness::class)->check($module);
        if (! $review['ready'] || $module->chapters()->count() !== 3) {
            throw new \RuntimeException("Paket {$module->code} belum siap terbit.");
        }

        if (in_array($module->code, self::STRICT_PACKAGES, true)) {
            $bank = $review['bank'];
            $check = app(MissionCheck::class);
            $counts = collect($report['questions'])->countBy('phase');
            if ($counts->get('diagnostik') !== 5 || $counts->get('latihan') !== 15 || $counts->get('evaluasi') !== 10
                || $bank['verified'] < 100 || $bank['weakest_topic'] < 20 || $bank['hots'] * 10 < $bank['verified'] * 3
                || $bank['types']['essay'] < 5 || ! collect($review['checks'])->firstWhere('key', 'extra')['ok']) {
                throw new \RuntimeException("Materi atau bank {$module->code} belum lengkap.");
            }
            foreach ([0, 1, 2] as $topic) {
                if (! $check->passSet($module, $topic)) {
                    throw new \RuntimeException("Nilai lulus misi {$module->code} belum lengkap.");
                }
            }
        }

        $module->update(['status' => 'published']);
    }

    /** Soal diagnostik modul lama ikut masuk bank soal supaya modul lama juga bisa diujikan. */
    private function importLegacyDiagnostics(): void
    {
        $modules = Module::with('diagnosticQuestions')->whereIn('code', self::FLAGSHIP_LEGACY)->where('delivery', 'native')->get();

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

    public static function slotSlug(array $row): string
    {
        return Str::slug($row['kode'].' '.$row['judul']);
    }

    private function saveEmptySlot(array $row, ?string $strand, ?int $grade, int $order): void
    {
        $slot = Module::firstOrNew(['slug' => self::slotSlug($row)]);
        if ($slot->exists && ! $slot->neverOwned()) {
            return; // slug-nya dipakai karya mentor; nyakola:slot-check melaporkannya
        }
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

    public function curriculumRows(): array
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

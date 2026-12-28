<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PackagePlayerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\MentorApplicationController;
use App\Http\Controllers\MentorController;
use App\Http\Controllers\ModuleStudioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\StudySessionController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\TopicStepController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/modul', [PublicPageController::class, 'modules'])->name('modules.index');
Route::get('/tentang', [PublicPageController::class, 'about'])->name('tentang');
Route::get('/privasi', [PublicPageController::class, 'privacy'])->name('privasi');

// Lamaran mentor: terpisah dari pendaftaran siswa dan tidak membuat akun.
Route::get('/gabung-mentor', [MentorApplicationController::class, 'create'])->name('mentor-apply.create');
Route::post('/gabung-mentor', [MentorApplicationController::class, 'store'])->middleware('throttle:6,10,gabung-mentor')->name('mentor-apply.store');
Route::get('/gabung-mentor/terkirim', [MentorApplicationController::class, 'sent'])->name('mentor-apply.sent');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
    Route::get('/lupa-sandi', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-sandi', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1,lupa-sandi')->name('password.email');
    Route::get('/atur-sandi/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/atur-sandi', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1,atur-sandi')->name('password.update');
});

Route::post('/auth/demo/{persona}', [AuthController::class, 'demoLogin'])->middleware('throttle:20,1')->name('auth.demo');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/kotak-surat', [AuthController::class, 'emailInbox'])->middleware('auth')->name('emails.index');

// Profil, Papan Pekan, Pendamping.
Route::get('/foto-profil/{file}', [ProfileController::class, 'avatar'])
    ->where('file', 'u[0-9]+_[a-z0-9]{8}\.(jpg|jpeg|png|webp)')
    ->name('profile.avatar');
Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profil/sandi', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1,sandi')->name('profile.password');
    Route::post('/profil/pendamping', [ProfileController::class, 'createGuardianLink'])->middleware('throttle:6,1,pendamping')->name('profile.guardian.create');
    Route::delete('/profil/pendamping', [ProfileController::class, 'revokeGuardianLink'])->name('profile.guardian.revoke');
    Route::get('/profil/data-saya', [ProfileController::class, 'exportData'])->middleware('throttle:6,1')->name('profile.export');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->middleware('throttle:6,1')->name('profile.destroy');
    Route::get('/pelajar/{user}', [ProfileController::class, 'publicProfile'])->whereNumber('user')->name('profile.public');
});
Route::get('/papan', [ProfileController::class, 'board'])->middleware(['auth', 'role:student'])->name('board');
Route::get('/pendamping/{token}', [ProfileController::class, 'guardian'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1,pendamping-lihat')->name('guardian.show');

// Ruang Bersama: sesi video bersama mentor atau teman.
Route::get('/ruang-bersama', [StudySessionController::class, 'index'])->name('sessions.index');
Route::middleware('auth')->group(function () {
    Route::get('/ruang-bersama/buat', [StudySessionController::class, 'create'])->name('sessions.create');
    Route::post('/ruang-bersama', [StudySessionController::class, 'store'])->middleware('throttle:6,1,sesi-buat')->name('sessions.store');
    Route::post('/ruang-bersama/{session}/ikut', [StudySessionController::class, 'toggle'])->middleware('throttle:20,1,sesi-ikut')->name('sessions.toggle');
    Route::get('/ruang-bersama/{session}/masuk', [StudySessionController::class, 'enter'])->name('sessions.enter');
    Route::post('/ruang-bersama/{session}/ringkasan', [StudySessionController::class, 'summary'])->name('sessions.summary');
    Route::post('/ruang-bersama/{session}/batal', [StudySessionController::class, 'cancel'])->name('sessions.cancel');
    Route::post('/ruang-bersama/{session}/laporkan', [StudySessionController::class, 'report'])->middleware('throttle:5,10,sesi-lapor')->name('sessions.report');
});
Route::get('/ruang-bersama/{session}', [StudySessionController::class, 'show'])->whereNumber('session')->name('sessions.show');

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/mulai', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/mulai', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
});

Route::get('/modul/{slug}', [LearningController::class, 'overview'])->name('learn.overview');

// Modul paket interaktif (materi + studio 3D + latihan dalam satu paket HTML).
Route::get('/modul/{slug}/belajar', [PackagePlayerController::class, 'player'])->name('learn.player');
Route::get('/modul/{slug}/paket', [PackagePlayerController::class, 'package'])->name('learn.player.package');

// Latihan Asah dan Ujian Ketuntasan.
Route::middleware('auth')->group(function () {
    Route::get('/modul/{slug}/asesmen/{kind}', [AssessmentController::class, 'start'])->whereIn('kind', ['drill', 'mastery'])->name('assess.start');
    Route::get('/asesmen/{attempt}', [AssessmentController::class, 'show'])->name('assess.show');
    Route::post('/asesmen/{attempt}/jawab', [AssessmentController::class, 'respond'])->middleware('throttle:240,1,jawab')->name('assess.respond');
    Route::post('/asesmen/{attempt}/periksa/{item}', [AssessmentController::class, 'check'])->middleware('throttle:60,1,periksa')->name('assess.check');
    Route::post('/asesmen/{attempt}/tambah-soal', [AssessmentController::class, 'generate'])->middleware('throttle:6,1,soal-ai')->name('assess.generate');
    Route::post('/asesmen/{attempt}/kirim', [AssessmentController::class, 'submit'])->middleware('throttle:20,1,kirim')->name('assess.submit');
    Route::get('/asesmen/{attempt}/hasil', [AssessmentController::class, 'result'])->name('assess.result');
    Route::post('/asesmen/{attempt}/refleksi', [AssessmentController::class, 'reflect'])->middleware('throttle:20,1,refleksi')->name('assess.reflect');
});
Route::get('/modul/{slug}/cek', [LearningController::class, 'diagnostic'])->name('learn.diagnostic');
Route::post('/modul/{slug}/cek', [LearningController::class, 'submitDiagnostic'])->middleware('throttle:20,1')->name('learn.diagnostic.submit');

Route::post('/panduan-belajar', [LearningController::class, 'guideSeen'])->middleware(['auth', 'throttle:20,1,panduan'])->name('learn.guide-seen');

Route::get('/modul/{slug}/bab/{order}', [LearningController::class, 'chapter'])->name('learn.chapter');
// Modul topik (asal paket): membaca topik membuka studionya, latihan topik dinilai server per soal.
Route::post('/modul/{slug}/topik/{topik}/baca', [TopicStepController::class, 'read'])->middleware('throttle:300|60,1,topik')->block(5, 5)->whereNumber('topik')->name('learn.topic.read');
Route::post('/modul/{slug}/topik/{topik}/latihan/{item}', [TopicStepController::class, 'quiz'])->middleware('throttle:300|60,1,latihan')->block(5, 5)->whereNumber(['topik', 'item'])->name('learn.topic.quiz');
// Langkah studio modul topik. Siswa dan tamu: urutan dijaga server; progres tamu hanya di sesi. Staf: dinilai tanpa disimpan.
// Batas tamu lebih longgar karena dihitung per alamat IP, dan satu kelas biasanya berbagi satu jaringan.
// block() mencegah dua langkah yang dikirim bersamaan saling menimpa progres tamu di sesi.
Route::prefix('/modul/{slug}/topik/{topik}')->whereNumber('topik')->middleware('throttle:600|120,1,studio')->group(function () {
    Route::post('/prediksi', [TopicStepController::class, 'predict'])->block(5, 5)->name('learn.topic.predict');
    Route::post('/uji/{which}', [TopicStepController::class, 'trial'])->whereIn('which', ['A', 'B'])->block(5, 5)->name('learn.topic.trial');
    Route::post('/bandingkan', [TopicStepController::class, 'compare'])->block(5, 5)->name('learn.topic.compare');
    Route::post('/misi', [TopicStepController::class, 'mission'])->block(5, 5)->name('learn.topic.mission');
    Route::post('/refleksi', [TopicStepController::class, 'reflect'])->block(5, 5)->name('learn.topic.reflect');
});
Route::post('/modul/{slug}/waktu', [LearningController::class, 'trackTime'])->middleware(['auth', 'throttle:30,1'])->name('learn.track-time');

Route::get('/modul/{slug}/simulasi', [LearningController::class, 'simulation'])->name('learn.simulation');
Route::post('/modul/{slug}/misi', [LearningController::class, 'completeMission'])->middleware('throttle:15,1')->name('learn.mission');

// Diskusi per modul sudah digabung ke Balai Karsa. Tautan lama diarahkan ke pertanyaan modul itu.
Route::get('/modul/{slug}/diskusi', fn (string $slug) => redirect()->route('forum.index', ['modul' => $slug]))->name('learn.discussion');
Route::post('/modul/{slug}/bara-ai', [LearningController::class, 'askBaraAi'])->middleware(['auth', 'throttle:15,1'])->name('learn.ai-chat');

Route::get('/balai-karsa', [ForumController::class, 'index'])->name('forum.index');
Route::post('/balai-karsa', [ForumController::class, 'storeThread'])->middleware(['auth', 'throttle:10,1'])->name('forum.store');
Route::get('/balai-karsa/{slug}', [ForumController::class, 'show'])->name('forum.show');
Route::post('/balai-karsa/{slug}/balas', [ForumController::class, 'storeReply'])->middleware(['auth', 'throttle:15,1'])->name('forum.reply');
Route::post('/balai-karsa/balasan/{reply}/terbaik', [ForumController::class, 'markBestReply'])->middleware('auth')->name('forum.best-reply');
Route::post('/balai-karsa/balasan/{reply}/terbantu', [ForumController::class, 'thankReply'])->middleware(['auth', 'throttle:30,1'])->name('forum.reply-helpful');
Route::post('/balai-karsa/topik/{thread}/upvote', [ForumController::class, 'upvoteThread'])->middleware(['auth', 'throttle:20,1'])->name('forum.upvote');
Route::post('/balai-karsa/balasan/{reply}/verifikasi', [ForumController::class, 'verifyReply'])->middleware(['auth', 'role:mentor'])->name('forum.verify-reply');
Route::post('/balai-karsa/topik/{thread}/sematkan', [ForumController::class, 'pinThread'])->middleware(['auth', 'role:mentor'])->name('forum.pin');
Route::post('/balai-karsa/{slug}/ringkas', [ForumController::class, 'summarizeThread'])->middleware(['auth', 'throttle:10,1'])->name('forum.summarize');

Route::middleware(['auth', 'role:mentor,admin'])->prefix('mentor')->name('mentor.')->group(function () {
    Route::get('/', [MentorController::class, 'dashboard'])->name('dashboard');
    Route::get('/ekspor-cbm', [MentorController::class, 'exportCbmCsv'])->name('export-cbm');
    Route::get('/modul/{module}/kelola', [MentorController::class, 'manageModule'])->name('modules.manage');
    Route::post('/modul/{module}/bab', [MentorController::class, 'storeChapter'])->name('chapters.store');
    Route::patch('/bab/{chapter}', [MentorController::class, 'updateChapter'])->name('chapters.update');
    Route::delete('/bab/{chapter}', [MentorController::class, 'deleteChapter'])->name('chapters.delete');
    Route::post('/modul/{module}/soal', [MentorController::class, 'storeQuestion'])->name('questions.store');
    Route::patch('/soal/{question}', [MentorController::class, 'updateQuestion'])->name('questions.update');
    Route::delete('/soal/{question}', [MentorController::class, 'deleteQuestion'])->name('questions.delete');

    // Studio Modul: identitas → paket → bank soal → pratinjau → ajukan kurasi.
    Route::get('/studio/baru', [ModuleStudioController::class, 'create'])->name('studio.create');
    Route::get('/studio/kit/{file}', [ModuleStudioController::class, 'kit'])->whereIn('file', ['referensi-hukum-newton', 'contoh-materi-pendalaman'])->name('studio.kit');
    Route::post('/studio', [ModuleStudioController::class, 'store'])->name('studio.store');
    Route::get('/studio/{module}', [ModuleStudioController::class, 'show'])->name('studio.show');
    Route::post('/studio/{module}/identitas', [ModuleStudioController::class, 'updateIdentity'])->name('studio.identity');
    Route::post('/studio/{module}/paket', [ModuleStudioController::class, 'uploadPackage'])->middleware('throttle:12,1,paket-unggah')->name('studio.package');
    Route::post('/studio/{module}/materi', [ModuleStudioController::class, 'uploadExtra'])->middleware('throttle:12,1,materi-unggah')->name('studio.extra');
    Route::post('/studio/{module}/soal', [ModuleStudioController::class, 'storeQuestion'])->name('studio.questions.store');
    Route::post('/studio/{module}/soal/impor', [ModuleStudioController::class, 'importQuestions'])->middleware('throttle:12,1,soal-impor')->name('studio.questions.import');
    Route::post('/studio/{module}/soal/draf-ai', [ModuleStudioController::class, 'draftQuestions'])->middleware('throttle:10,1,soal-draf-ai')->name('studio.questions.draft');
    Route::patch('/studio/{module}/soal/{item}', [ModuleStudioController::class, 'updateQuestion'])->name('studio.questions.update');
    Route::post('/studio/{module}/soal/{item}/tinjau', [ModuleStudioController::class, 'reviewQuestion'])->name('studio.questions.review');
    Route::delete('/studio/{module}/soal/{item}', [ModuleStudioController::class, 'deleteQuestion'])->name('studio.questions.delete');
    Route::post('/studio/{module}/ajukan', [ModuleStudioController::class, 'submit'])->name('studio.submit');
    Route::post('/studio/{module}/tarik', [ModuleStudioController::class, 'withdraw'])->name('studio.withdraw');
    Route::post('/studio/{module}/revisi', [ModuleStudioController::class, 'startRevision'])->middleware('throttle:12,1,revisi-buka')->name('studio.revision');
    Route::delete('/studio/{module}/revisi', [ModuleStudioController::class, 'cancelRevision'])->name('studio.revision.cancel');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/modul/{module}/setujui', [AdminController::class, 'approveModule'])->name('modules.approve');
    Route::post('/modul/{module}/ubah', [AdminController::class, 'updateModule'])->name('modules.update');
    Route::delete('/modul/{module}', [AdminController::class, 'archiveModule'])->name('modules.archive');
    Route::post('/modul/{module}/kembalikan', [AdminController::class, 'restoreModule'])->name('modules.restore');
    Route::post('/modul/{module}/revisi', [AdminController::class, 'returnModule'])->name('modules.return');
    Route::post('/modul/{module}/alihkan', [AdminController::class, 'transferModule'])->name('modules.transfer');
    Route::post('/mentor', [MentorApplicationController::class, 'storeMentor'])->name('mentors.store');
    Route::post('/mentor/{targetUser}/tautan-sandi', [MentorApplicationController::class, 'resendInvite'])->name('mentors.invite');
    Route::post('/lamaran/{application}/setujui', [MentorApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/lamaran/{application}/tolak', [MentorApplicationController::class, 'reject'])->name('applications.reject');
    Route::delete('/lamaran/{application}', [MentorApplicationController::class, 'destroy'])->name('applications.delete');
    Route::post('/pengguna', [AdminController::class, 'storeUser'])->name('users.store');
    Route::patch('/pengguna/{targetUser}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::post('/pengguna/{targetUser}/peran', [AdminController::class, 'updateUserRole'])->name('users.role');
    Route::post('/pengguna/{targetUser}/setujui-mentor', [AdminController::class, 'approveMentorRequest'])->name('users.approve-mentor');
    Route::post('/pengguna/{targetUser}/tolak-mentor', [AdminController::class, 'rejectMentorRequest'])->name('users.reject-mentor');
    Route::delete('/pengguna/{targetUser}', [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::post('/forum/tema', [AdminController::class, 'storeForumCategory'])->name('forum.categories.store');
    Route::patch('/forum/tema/{category}', [AdminController::class, 'updateForumCategory'])->name('forum.categories.update');
    Route::delete('/forum/tema/{category}', [AdminController::class, 'deleteForumCategory'])->name('forum.categories.delete');
    Route::post('/forum/topik/{thread}/sematkan', [AdminController::class, 'togglePinThread'])->name('forum.threads.pin');
    Route::post('/forum/topik/{thread}/kunci', [AdminController::class, 'toggleLockThread'])->name('forum.threads.lock');
    Route::delete('/forum/topik/{thread}', [AdminController::class, 'deleteThread'])->name('forum.threads.delete');
    Route::post('/sesi/{session}/batal', [AdminController::class, 'cancelSession'])->name('sessions.cancel');
});
// Tautan lama paket Sains Kelas 10 diarahkan ke modul resminya di katalog.
$legacyPackages = [
    'besaran-pengukuran.html' => 'besaran-dan-pengukuran',
    'vektor.html' => 'vektor',
    'kinematika.html' => 'kinematika-gerak',
    'hukum-newton.html' => 'hukum-newton',
];
Route::get('/sains/10', fn () => redirect()->route('modules.index', ['kelas' => 10, 'rumpun' => 'science']))->name('sains10.index');
Route::get('/sains/10/{file}', function (string $file) use ($legacyPackages) {
    return isset($legacyPackages[$file])
        ? redirect()->route('learn.overview', $legacyPackages[$file])
        : redirect()->route('modules.index', ['kelas' => 10, 'rumpun' => 'science']);
})->name('sains10.chapter');
Route::get('/fisika', fn () => redirect()->route('sains10.index'));
Route::get('/fisika/{file}', fn (string $file) => redirect()->route('sains10.chapter', ['file' => $file]));

<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\MentorController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\StudentDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/modul', [PublicPageController::class, 'modules'])->name('modules.index');
Route::post('/modul/{module}/vote', [PublicPageController::class, 'voteModule'])->name('modules.vote');
Route::get('/tentang', [PublicPageController::class, 'about'])->name('tentang');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->name('register.submit');
Route::post('/auth/demo/{persona}', [AuthController::class, 'demoLogin'])->name('auth.demo');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/kotak-surat', [AuthController::class, 'emailInbox'])->name('emails.index');

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/profil-belajar', [StudentDashboardController::class, 'updateCognitiveProfile'])->name('dashboard.profile.update');
});

Route::get('/modul/{slug}', [LearningController::class, 'overview'])->name('learn.overview');
Route::get('/modul/{slug}/cek', [LearningController::class, 'diagnostic'])->name('learn.diagnostic');
Route::post('/modul/{slug}/cek', [LearningController::class, 'submitDiagnostic'])->name('learn.diagnostic.submit');

Route::get('/modul/{slug}/bab/{order}', [LearningController::class, 'chapter'])->name('learn.chapter');
Route::post('/modul/{slug}/waktu', [LearningController::class, 'trackTime'])->name('learn.track-time');

Route::get('/modul/{slug}/simulasi', [LearningController::class, 'simulation'])->name('learn.simulation');
Route::post('/modul/{slug}/misi', [LearningController::class, 'completeMission'])->name('learn.mission');

// di sini
Route::get('/modul/{slug}/diskusi', [LearningController::class, 'discussion'])->name('learn.discussion');
Route::post('/modul/{slug}/diskusi', [LearningController::class, 'postDiscussion'])->middleware('throttle:15,1')->name('learn.discussion.post');
Route::post('/diskusi/{discussion}/upvote', [LearningController::class, 'upvoteDiscussion'])->name('learn.discussion.upvote');
Route::post('/modul/{slug}/bara-ai', [LearningController::class, 'askBaraAi'])->middleware('throttle:15,1')->name('learn.ai-chat');
Route::post('/modul/{slug}/diskusi/ringkas', [LearningController::class, 'summarizeDiscussion'])->middleware('throttle:10,1')->name('learn.discussion.summarize');


Route::get('/balai-karsa', [ForumController::class, 'index'])->name('forum.index');
Route::post('/balai-karsa', [ForumController::class, 'storeThread'])->middleware('throttle:10,1')->name('forum.store');
Route::get('/balai-karsa/{slug}', [ForumController::class, 'show'])->name('forum.show');
Route::post('/balai-karsa/{slug}/balas', [ForumController::class, 'storeReply'])->middleware('throttle:15,1')->name('forum.reply');
Route::post('/balai-karsa/balasan/{reply}/terbaik', [ForumController::class, 'markBestReply'])->middleware('auth')->name('forum.best-reply');
Route::post('/balai-karsa/topik/{thread}/upvote', [ForumController::class, 'upvoteThread'])->name('forum.upvote');
Route::post('/balai-karsa/{slug}/ringkas', [ForumController::class, 'summarizeThread'])->middleware('throttle:10,1')->name('forum.summarize');

Route::middleware(['auth', 'role:mentor,admin'])->prefix('mentor')->name('mentor.')->group(function () {
    Route::get('/', [MentorController::class, 'dashboard'])->name('dashboard');
    Route::get('/ekspor-cbm', [MentorController::class, 'exportCbmCsv'])->name('export-cbm');
    Route::post('/modul', [MentorController::class, 'storeModule'])->name('modules.store');
    Route::get('/modul/{module}/kelola', [MentorController::class, 'manageModule'])->name('modules.manage');
    Route::post('/modul/{module}/bab', [MentorController::class, 'storeChapter'])->name('chapters.store');
    Route::patch('/bab/{chapter}', [MentorController::class, 'updateChapter'])->name('chapters.update');
    Route::delete('/bab/{chapter}', [MentorController::class, 'deleteChapter'])->name('chapters.delete');
    Route::post('/modul/{module}/soal', [MentorController::class, 'storeQuestion'])->name('questions.store');
    Route::patch('/soal/{question}', [MentorController::class, 'updateQuestion'])->name('questions.update');
    Route::delete('/soal/{question}', [MentorController::class, 'deleteQuestion'])->name('questions.delete');
    Route::post('/diskusi/{discussion}/verifikasi', [MentorController::class, 'verifyDiscussion'])->name('discussions.verify');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/modul/{module}/setujui', [AdminController::class, 'approveModule'])->name('modules.approve');
    Route::post('/modul/{module}/ubah', [AdminController::class, 'updateModule'])->name('modules.update');
    Route::delete('/modul/{module}', [AdminController::class, 'deleteModule'])->name('modules.delete');
    Route::post('/pengguna', [AdminController::class, 'storeUser'])->name('users.store');
    Route::post('/pengguna/{targetUser}/peran', [AdminController::class, 'updateUserRole'])->name('users.role');
    Route::delete('/pengguna/{targetUser}', [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::post('/forum/tema', [AdminController::class, 'storeForumCategory'])->name('forum.categories.store');
    Route::delete('/forum/tema/{category}', [AdminController::class, 'deleteForumCategory'])->name('forum.categories.delete');
    Route::post('/forum/topik/{thread}/sematkan', [AdminController::class, 'togglePinThread'])->name('forum.threads.pin');
    Route::post('/forum/topik/{thread}/kunci', [AdminController::class, 'toggleLockThread'])->name('forum.threads.lock');
    Route::delete('/forum/topik/{thread}', [AdminController::class, 'deleteThread'])->name('forum.threads.delete');
    Route::delete('/diskusi/{discussion}', [AdminController::class, 'deleteDiscussion'])->name('discussions.delete');
});


@extends('layouts.app')
@php $title ??= 'Panel Admin · NYAKOLA'; @endphp

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-10">
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-5 border-b border-nyakola-forest/10 pb-8">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-nyakola-mint/75 border border-nyakola-fresh/15 p-1.5 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="bara-digital" alt="Bara Administrator" class="w-full h-full" />
            </div>
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Tata Kelola Sistem & Kurikulum</span>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Panel Administrator NYAKOLA</h1>
                <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">Kendali penuh atas kurasi modul, hak akses pengguna, tema Balai Karsa, dan log aktivitas sistem.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('emails.index') }}" class="px-5 py-2.5 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Kotak Surat Email ({{ $health['emails_count'] }})
            </a>
            <a href="{{ route('mentor.dashboard') }}" class="px-5 py-2.5 rounded-full nyakola-btn-secondary text-xs">
                Studio Buat Modul
            </a>
        </div>
    </header>

    @if($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-xs font-semibold text-rose-900 space-y-1">
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <aside class="lg:col-span-3">
            <nav class="nyakola-surface rounded-3xl p-3 flex lg:flex-col gap-1.5 overflow-x-auto" aria-label="Menu Admin">
                @php
                    $navItems = [
                        'ringkasan' => 'Ringkasan & Kurasi',
                        'modul' => 'Manajemen Modul',
                        'pengguna' => 'Pengguna & RBAC',
                        'forum' => 'Balai Karsa & Moderasi',
                        'aktivitas' => 'Audit Activity Log',
                    ];
                @endphp
                @foreach($navItems as $key => $label)
                    <a
                        href="{{ route('admin.dashboard', ['tab' => $key]) }}"
                        class="px-4 py-3 rounded-2xl text-xs font-bold whitespace-nowrap flex items-center justify-between gap-2 transition {{ $activeTab === $key ? 'bg-nyakola-forest text-nyakola-yellow shadow-sm' : 'text-nyakola-forest hover:bg-nyakola-mint hc-ink' }}"
                    >
                        <span>{{ $label }}</span>
                        @if($key === 'ringkasan' && ($health['pending_count'] + ($health['pending_mentors_count'] ?? 0)) > 0)
                            <span class="px-2 py-0.5 rounded-full bg-nyakola-yellow text-nyakola-forest text-[10px] font-extrabold">{{ $health['pending_count'] + ($health['pending_mentors_count'] ?? 0) }}</span>
                        @elseif($key === 'pengguna' && ($health['pending_mentors_count'] ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full bg-nyakola-yellow text-nyakola-forest text-[10px] font-extrabold">{{ $health['pending_mentors_count'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </aside>

        <section class="lg:col-span-9 space-y-8">
            @if($activeTab === 'ringkasan')
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Modul Terbit</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['modules_published'] }} / {{ $modules->count() }}</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $health['pending_count'] }} menunggu kurasi</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Pengguna RBAC</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['users_count'] }} Akun</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">3 Peran Terisolasi</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Rekaman Belajar</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['attempts_count'] }} CBM</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $health['ai_logs_count'] }} dialog Bara AI</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Mesin AI & Runtime</span>
                        <p class="font-display font-extrabold text-sm text-nyakola-forest mt-1 hc-ink">{{ $health['gemini_ready'] ? 'Gemini (' . $health['gemini_model'] . ')' : 'Mode Fallback Fisika' }}</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">Status: {{ $health['gemini_status'] }} • PHP {{ $health['php_version'] }}</span>
                    </div>
                </div>

                <div class="nyakola-surface-mint rounded-[2rem] p-7 sm:p-8 space-y-5">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Antrean Kurasi Kurikulum</span>
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Modul Kiriman Mentor Menunggu Persetujuan</h2>
                    </div>

                    @forelse($pendingModules as $pm)
                        <div class="p-5 rounded-2xl bg-nyakola-paper border border-nyakola-forest/15 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hc-panel">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-nyakola-fresh">{{ $pm->code }}</span>
                                    <span class="text-nyakola-forest/60 hc-muted">Diajukan oleh {{ $pm->author->name ?? 'Mentor' }} • {{ $pm->engine_type }}</span>
                                </div>
                                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $pm->title }}</h3>
                                <p class="text-xs text-nyakola-forest/75 hc-muted">{{ $pm->summary }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('learn.simulation', $pm->slug) }}" class="px-4 py-2 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">Pratinjau Lab</a>
                                <form action="{{ route('admin.modules.approve', $pm->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-5 py-2.5 rounded-full nyakola-btn-primary text-xs">Setujui & Terbitkan</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-nyakola-forest/75 hc-muted">Seluruh pengajuan modul Mentor telah ditinjau.</p>
                    @endforelse
                </div>

                @if(isset($pendingMentors) && $pendingMentors->isNotEmpty())
                    <div class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-5 border-2 border-nyakola-yellow/60">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Verifikasi RBAC Pendidik</span>
                            <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Pengajuan Akun Mentor Menunggu Persetujuan ({{ $pendingMentors->count() }})</h2>
                        </div>
                        <div class="space-y-3">
                            @foreach($pendingMentors as $pmUser)
                                <div class="p-4 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                    <div>
                                        <span class="font-bold text-sm text-nyakola-forest block hc-ink">{{ $pmUser->name }}</span>
                                        <span class="text-xs text-nyakola-forest/70 hc-muted">{{ $pmUser->email }} • {{ $pmUser->institution }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <form action="{{ route('admin.users.approve-mentor', $pmUser->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-4 py-2 rounded-full nyakola-btn-primary text-xs">Setujui Mentor</button>
                                        </form>
                                        <form action="{{ route('admin.users.reject-mentor', $pmUser->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-3.5 py-2 rounded-full bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white text-xs font-bold transition">Tolak</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif

            @if($activeTab === 'modul')
                <div class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-6">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Manajemen Seluruh Modul & Video Mentor</h2>
                        <a href="{{ route('mentor.dashboard') }}" class="text-xs font-bold text-nyakola-fresh underline">+ Buat Modul Baru</a>
                    </div>

                    <div class="space-y-4">
                        @foreach($modules as $mod)
                            <div class="p-5 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 space-y-4 hc-panel">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <span class="text-xs font-bold text-nyakola-fresh">{{ $mod->code }} • {{ $mod->chapters_count }} Bab • {{ $mod->diagnostic_questions_count }} Soal • {{ $mod->roadmap_votes }} Dukungan</span>
                                        <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $mod->title }}</h3>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('mentor.modules.manage', $mod->id) }}" class="px-3.5 py-1.5 rounded-full bg-nyakola-forest text-nyakola-cream text-xs font-bold">Kelola Bab & Soal</a>
                                        <form action="{{ route('admin.modules.delete', $mod->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Modul {{ $mod->code }}?', 'Seluruh bab materi dan soal diagnostik modul ini akan ikut dihapus permanen.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-full bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white text-xs font-bold transition">Hapus</button>
                                        </form>
                                    </div>
                                </div>

                                <form action="{{ route('admin.modules.update', $mod->id) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-2.5 text-xs">
                                    @csrf
                                    <input type="text" name="title" value="{{ $mod->title }}" required class="md:col-span-4 px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                                    <input type="text" name="video_url" value="{{ $mod->video_url }}" placeholder="/videos/nida-solar-cell.mp4" class="md:col-span-4 px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                                    <select name="status" class="md:col-span-2 px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-bold">
                                        <option value="published" {{ $mod->status === 'published' ? 'selected' : '' }}>Terbit</option>
                                        <option value="pending_review" {{ $mod->status === 'pending_review' ? 'selected' : '' }}>Review</option>
                                        <option value="coming_soon" {{ $mod->status === 'coming_soon' ? 'selected' : '' }}>Roadmap</option>
                                        <option value="draft" {{ $mod->status === 'draft' ? 'selected' : '' }}>Draft</option>
                                    </select>
                                    <button type="submit" class="md:col-span-2 py-2 rounded-xl nyakola-btn-primary text-xs">Simpan</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($activeTab === 'pengguna')
                @if(isset($pendingMentors) && $pendingMentors->isNotEmpty())
                    <div class="nyakola-surface rounded-[2rem] p-7 space-y-4 border-2 border-nyakola-yellow/60">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Antrean Verifikasi Mentor ({{ $pendingMentors->count() }})</h2>
                        <div class="space-y-2.5">
                            @foreach($pendingMentors as $pmUser)
                                <div class="p-4 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                    <div>
                                        <span class="font-bold text-sm text-nyakola-forest block hc-ink">{{ $pmUser->name }}</span>
                                        <span class="text-xs text-nyakola-forest/70 hc-muted">{{ $pmUser->email }} • {{ $pmUser->institution }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <form action="{{ route('admin.users.approve-mentor', $pmUser->id) }}" method="POST">@csrf<button type="submit" class="px-4 py-1.5 rounded-full nyakola-btn-primary text-xs">Setujui</button></form>
                                        <form action="{{ route('admin.users.reject-mentor', $pmUser->id) }}" method="POST">@csrf<button type="submit" class="px-3.5 py-1.5 rounded-full bg-rose-50 text-rose-800 text-xs font-bold">Tolak</button></form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-4">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Tambah Pengguna Baru</h2>
                    <form action="{{ route('admin.users.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                        @csrf
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama Lengkap" class="px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="Email" class="px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="institution" value="{{ old('institution', 'Polman Bandung') }}" required class="px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <select name="role" class="px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-bold">
                            <option value="student" {{ old('role') === 'student' ? 'selected' : '' }}>Pelajar</option>
                            <option value="mentor" {{ old('role') === 'mentor' ? 'selected' : '' }}>Mentor</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                        <div class="flex gap-2">
                            <input type="password" name="password" minlength="6" required placeholder="Sandi (6+)" class="w-full px-3 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                            <button type="submit" class="px-4 py-2.5 rounded-xl nyakola-btn-primary shrink-0">Tambah</button>
                        </div>
                    </form>
                </div>

                <div class="nyakola-surface rounded-[2rem] p-7 space-y-4">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Daftar Akun Terdaftar ({{ $users->count() }})</h2>
                    <div class="space-y-3">
                        @foreach($users as $u)
                            <div class="p-4 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div>
                                    <span class="font-bold text-sm text-nyakola-forest block hc-ink">
                                        {{ $u->name }}
                                        @if($u->id === auth()->id())
                                            <span class="ml-1 px-2 py-0.5 rounded-full bg-nyakola-mint text-[10px] text-nyakola-forest">Akun Aktif</span>
                                        @endif
                                    </span>
                                    <span class="text-xs text-nyakola-forest/65 hc-muted">{{ $u->email }} • {{ $u->institution }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($u->id === auth()->id())
                                        <span class="px-3 py-1.5 rounded-xl bg-nyakola-forest text-nyakola-yellow text-xs font-bold">Administrator</span>
                                    @else
                                        <form action="{{ route('admin.users.role', $u->id) }}" method="POST" class="flex items-center gap-1.5 text-xs">
                                            @csrf
                                            <select name="role" class="px-3 py-1.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-bold">
                                                <option value="student" {{ $u->role === 'student' ? 'selected' : '' }}>Pelajar</option>
                                                <option value="mentor" {{ $u->role === 'mentor' ? 'selected' : '' }}>Mentor</option>
                                                <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                            </select>
                                            <button type="submit" class="px-3.5 py-1.5 rounded-xl nyakola-btn-secondary text-xs">Ubah</button>
                                        </form>
                                        <form action="{{ route('admin.users.delete', $u->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Akun {{ $u->name }}?', 'Akun dan seluruh progres belajarnya akan dihapus dari sistem.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white text-xs font-bold transition">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($activeTab === 'forum')
                <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-5">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Kelola Kanal Tema Balai Karsa</h2>
                    <form action="{{ route('admin.forum.categories.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 text-xs">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Tema Baru (misal: Olimpiade STEM)" class="sm:col-span-4 px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="description" placeholder="Deskripsi singkat kanal tema..." class="sm:col-span-6 px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <button type="submit" class="sm:col-span-2 py-2.5 rounded-xl nyakola-btn-primary">Tambah Tema</button>
                    </form>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($forumCategories as $cat)
                            <div class="p-4 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 flex items-center justify-between gap-3 hc-panel">
                                <div>
                                    <span class="font-bold text-sm text-nyakola-forest block hc-ink">{{ $cat->name }}</span>
                                    <span class="text-[11px] text-nyakola-fresh">{{ $cat->threads_count }} Topik</span>
                                </div>
                                <form action="{{ route('admin.forum.categories.delete', $cat->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Kanal {{ $cat->name }}?', 'Seluruh topik di dalam kanal tema ini akan ikut terhapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-rose-50 text-rose-800 text-xs font-bold">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="nyakola-surface rounded-[2rem] p-7 space-y-4">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Moderasi Topik Balai Karsa</h2>
                    <div class="space-y-3">
                        @foreach($forumThreads as $th)
                            <div class="p-4 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div>
                                    <span class="text-[11px] font-bold text-nyakola-fresh">{{ $th->category->name ?? '' }} • {{ $th->user->name ?? '' }}</span>
                                    <p class="font-bold text-sm text-nyakola-forest hc-ink">{{ $th->title }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-xs shrink-0">
                                    <form action="{{ route('admin.forum.threads.pin', $th->id) }}" method="POST">@csrf<button type="submit" class="px-3 py-1 rounded-lg {{ $th->is_pinned ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint text-nyakola-forest' }} font-bold">{{ $th->is_pinned ? 'Lepas Semat' : 'Sematkan' }}</button></form>
                                    <form action="{{ route('admin.forum.threads.lock', $th->id) }}" method="POST">@csrf<button type="submit" class="px-3 py-1 rounded-lg {{ $th->is_locked ? 'bg-amber-600 text-white' : 'bg-nyakola-mint text-nyakola-forest' }} font-bold">{{ $th->is_locked ? 'Buka Kunci' : 'Kunci' }}</button></form>
                                    <form action="{{ route('admin.forum.threads.delete', $th->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Topik Balai Karsa?', 'Topik diskusi ini beserta seluruh balasannya akan dihapus.')">@csrf @method('DELETE')<button type="submit" class="px-3 py-1 rounded-lg bg-rose-50 text-rose-800 font-bold">Hapus</button></form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="nyakola-surface rounded-[2rem] p-7 space-y-4">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Moderasi Diskusi Ruang Karsa Modul ({{ $discussions->count() }})</h2>
                    <div class="space-y-3">
                        @forelse($discussions as $disc)
                            <div class="p-4 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hc-panel">
                                <div class="space-y-1">
                                    <span class="text-[11px] font-bold text-nyakola-fresh">{{ $disc->module->code ?? 'Modul' }} • {{ $disc->user->name ?? 'Pengguna' }} • {{ $disc->created_at->diffForHumans() }}</span>
                                    <p class="text-xs text-nyakola-forest/85 leading-relaxed hc-ink">{{ $disc->body }}</p>
                                </div>
                                <form action="{{ route('admin.discussions.delete', $disc->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Komentar Ruang Karsa?', 'Komentar diskusi modul ini akan dihapus permanen.')" class="shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white text-xs font-bold transition">Hapus</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-nyakola-forest/70 hc-muted">Belum ada komentar Ruang Karsa yang tercatat.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            @if($activeTab === 'aktivitas')
                <div class="nyakola-surface rounded-[2rem] p-7 space-y-5">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Audit Trail Transparan</span>
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Log Aktivitas Sistem Terbaru</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-nyakola-forest/15 text-nyakola-forest/65 hc-muted">
                                    <th class="py-3 pr-4">Waktu</th>
                                    <th class="py-3 px-3">Aktor</th>
                                    <th class="py-3 px-3">Aksi</th>
                                    <th class="py-3 pl-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-nyakola-forest/10">
                                @foreach($activityLogs as $log)
                                    <tr>
                                        <td class="py-3 pr-4 whitespace-nowrap text-nyakola-forest/65 hc-muted">{{ $log->created_at->translatedFormat('d M H:i') }}</td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <strong class="text-nyakola-forest block hc-ink">{{ $log->actor_name }}</strong>
                                            <span class="text-[10px] uppercase font-bold text-nyakola-fresh">{{ $log->actor_role }}</span>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded bg-nyakola-mint font-mono text-[11px] font-bold text-nyakola-forest">{{ $log->action }}</span></td>
                                        <td class="py-3 pl-3 text-nyakola-forest/85 leading-relaxed hc-ink">{{ $log->description }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

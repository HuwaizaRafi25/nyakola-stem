@extends('layouts.app')
@php
    $title ??= 'Panel admin · NYAKOLA';
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-10">
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-5 border-b border-nyakola-forest/10 pb-8">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-nyakola-mint/75 border border-nyakola-fresh/15 p-1.5 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="bara-digital" alt="Bara Administrator" class="w-full h-full" />
            </div>
            <div class="space-y-1">
                                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Panel admin</h1>
                <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">Kurasi modul, peran pengguna, moderasi Balai Karsa, dan log aktivitas.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('emails.index') }}" class="px-5 py-2.5 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Kotak surat ({{ $health['emails_count'] }})
            </a>
            <a href="{{ route('mentor.dashboard') }}" class="px-5 py-2.5 rounded-full nyakola-btn-secondary text-xs">
                Studio Modul
            </a>
        </div>
    </header>

    @if($errors->any())
        <div class="rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 px-5 py-4 text-xs font-semibold text-nyakola-forest space-y-1">
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <aside class="lg:col-span-3">
            <nav class="nyakola-surface rounded-3xl p-3 flex lg:flex-col gap-1.5 overflow-x-auto" aria-label="Menu admin">
                @php
                    $navItems = [
                        'ringkasan' => 'Ringkasan & kurasi',
                        'modul' => 'Semua modul',
                        'pengguna' => 'Pengguna & peran',
                        'forum' => 'Moderasi Balai Karsa',
                        'aktivitas' => 'Log aktivitas',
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
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Modul terbit</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['modules_published'] }} / {{ $modules->whereNotNull('grade')->count() }}</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $health['pending_count'] }} menunggu kurasi</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Pengguna</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['users_count'] }} akun</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">Siswa, mentor, admin</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Jawaban tercatat</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['attempts_count'] }}</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $health['ai_logs_count'] }} percakapan dengan Bara</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Layanan AI</span>
                        <p class="font-display font-extrabold text-sm text-nyakola-forest mt-1 hc-ink">{{ $health['gemini_ready'] ? 'Gemini (' . $health['gemini_model'] . ')' : 'Tanpa AI (bantuan bawaan)' }}</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">Status: {{ $health['gemini_status'] }} • PHP {{ $health['php_version'] }}</span>
                    </div>
                </div>

                <div class="nyakola-surface-mint rounded-[2rem] p-7 sm:p-8 space-y-5">
                    <div>
                                                <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Kiriman mentor yang menunggu kurasi</h2>
                    </div>

                    @forelse($pendingModules as $pm)
                        <div class="p-5 rounded-2xl bg-nyakola-paper border border-nyakola-forest/15 flex flex-col gap-4 hc-panel">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-nyakola-fresh">{{ $pm->curriculumCode() }}</span>
                                    @if($pm->isRevision())<span class="px-2.5 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest font-bold hc-panel">Revisi modul terbit</span>@endif
                                    <span class="text-nyakola-forest/60 hc-muted">Diajukan oleh {{ $pm->authorName() ?? 'mentor' }} · {{ $pm->placementLabel() }}</span>
                                </div>
                                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $pm->title }}</h3>
                                <p class="text-xs text-nyakola-forest/75 hc-muted">{{ $pm->summary }}</p>
                                @if($pm->isRevision())<p class="text-xs font-semibold text-nyakola-forest hc-ink">Siswa masih memakai versi terbit. Daftar perubahannya ada di Studio.</p>@endif
                                @if(! empty($pendingGaps[$pm->id]))
                                    <p class="text-xs text-nyakola-forest hc-ink"><span class="font-bold text-nyakola-coral">Belum bisa terbit.</span> Kurang: {{ implode('; ', $pendingGaps[$pm->id]) }}.</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('learn.overview', $pm->slug) }}" class="inline-flex items-center min-h-11 px-4 rounded-full bg-nyakola-mint text-nyakola-forest text-sm font-bold">Pratinjau</a>
                                <a href="{{ $pm->manageUrl() }}" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-sm font-semibold hover:bg-nyakola-mint transition hc-ink">Periksa di Studio</a>
                                @if(empty($pendingGaps[$pm->id]))
                                    <form action="{{ route('admin.modules.approve', $pm->id) }}" method="POST" class="basis-full space-y-2">
                                        @csrf
                                        <input type="hidden" name="pengajuan" value="{{ $pm->internal('pengajuan')['nomor'] ?? '' }}">
                                        <label class="flex items-start gap-3 min-h-11 text-sm text-nyakola-forest hc-ink"><input type="checkbox" name="tinjauan" value="1" required class="mt-0.5 w-5 h-5 shrink-0 accent-nyakola-fresh"><span>Materi, kunci jawaban, dan studionya sudah kutinjau.</span></label>
                                        <button type="submit" class="inline-flex items-center min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm">{{ $pm->isRevision() ? 'Terbitkan revisi' : 'Terbitkan' }}</button>
                                    </form>
                                @endif
                                @include('admin.partials.return-form', ['target' => $pm])
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-nyakola-forest/75 hc-muted">Tidak ada kiriman yang menunggu. Semua sudah ditinjau.</p>
                    @endforelse
                </div>

                @if(isset($pendingMentors) && $pendingMentors->isNotEmpty())
                    <div class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-5 border-2 border-nyakola-yellow/60">
                        <div>
                                                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Pengajuan akun mentor ({{ $pendingMentors->count() }})</h2>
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
                                            <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-full nyakola-btn-secondary text-sm">Setujui sebagai mentor</button>
                                        </form>
                                        <form action="{{ route('admin.users.reject-mentor', $pmUser->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-3.5 py-2 rounded-full bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-xs font-bold transition">Tolak</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif

            @if($activeTab === 'modul')
                @php
                    // Satu daftar per status. Terbit hanya lewat kurasi (ModuleReadiness), bukan dari sini.
                    $groups = [
                        'published' => ['Terbit', 'Tampil di katalog untuk siswa.'],
                        'pending_review' => ['Menunggu kurasi', 'Diajukan mentor. Periksa lalu terbitkan di tab Ringkasan & kurasi.'],
                        'draft' => ['Draf', 'Sedang disusun mentor di Studio Modul.'],
                        'arsip' => ['Arsip', 'Draf yang disingkirkan dari slotnya. Isinya tetap tersimpan dan hanya bisa dibaca.'],
                        'coming_soon' => ['Slot kosong', 'Slot kurikulum yang belum diambil mentor. Tidak tampil sebagai modul di katalog.'],
                    ];
                    $revisedIds = $modules->filter->isRevision()->map(fn ($m) => $m->internal('revisi')['untuk']);
                    $byStatus = $modules->groupBy(fn ($m) => $m->isArchived() ? 'arsip' : $m->status);
                @endphp
                <div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-8 hc-panel">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div class="space-y-1">
                            <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Semua modul</h2>
                            <p class="text-sm text-nyakola-forest/70 hc-muted">Isi modul diubah di Studio Modul. Di sini kamu bisa meninjau, menarik modul dari katalog, atau mengarsipkan draf.</p>
                        </div>
                        <a href="{{ route('mentor.studio.create') }}" class="inline-flex items-center min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm">Buat modul baru</a>
                    </div>

                    @foreach($groups as $statusKey => [$groupLabel, $groupHint])
                        @php $list = $byStatus->get($statusKey, collect()); @endphp
                        @continue($list->isEmpty())
                        <section class="space-y-3" @if($statusKey === 'coming_soon') x-data="{ open: false }" @endif>
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $groupLabel }} <span class="text-nyakola-forest/50">· {{ $list->count() }}</span></h3>
                                <p class="text-xs text-nyakola-forest/65 hc-muted">{{ $groupHint }}</p>
                            </div>
                            @if($statusKey === 'coming_soon')
                                <button type="button" @click="open = !open" :aria-expanded="open" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-sm font-semibold hover:bg-nyakola-mint transition hc-ink" x-text="open ? 'Sembunyikan slot kosong' : 'Lihat {{ $list->count() }} slot kosong'"></button>
                            @endif
                            <ul class="divide-y divide-nyakola-forest/10 border-y border-nyakola-forest/10" @if($statusKey === 'coming_soon') x-show="open" x-cloak @endif>
                                @foreach($list as $mod)
                                    <li class="py-3 flex flex-col sm:flex-row sm:items-center gap-3">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-nyakola-fresh hc-muted">{{ $mod->curriculumCode() }} · {{ $mod->placementLabel() }}@if($mod->isRevision()) · Revisi modul terbit @endif @if($mod->authorName() && $statusKey !== 'coming_soon') · {{ $mod->authorName() }}{{ $mod->author ? '' : ' (akun dihapus)' }} @endif @if($statusKey === 'coming_soon' && isset(\Database\Seeders\CurriculumSeeder::RESERVED[$mod->code])) · Dicadangkan untuk modul resmi @endif</p>
                                            <p class="font-semibold text-nyakola-forest truncate hc-ink">{{ $mod->title }}</p>
                                            @if($statusKey !== 'coming_soon')
                                                <p class="text-xs text-nyakola-forest/65 hc-muted">{{ $mod->isPackage() ? 'Paket' : 'Modul bab' }} · {{ $mod->question_items_count }} soal di bank · {{ $mod->forum_threads_count }} pertanyaan di Balai Karsa</p>
                                            @endif
                                        </div>
                                        @if($statusKey !== 'coming_soon')
                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                <a href="{{ route('learn.overview', $mod->slug) }}" class="inline-flex items-center min-h-11 px-4 rounded-full text-sm font-semibold text-nyakola-fresh hover:bg-nyakola-mint transition hc-ink">Pratinjau</a>
                                                @if($statusKey !== 'arsip')
                                                <a href="{{ $mod->manageUrl() }}" class="inline-flex items-center min-h-11 px-4 rounded-full nyakola-btn-secondary text-sm">{{ $mod->isPackage() ? 'Buka di Studio Modul' : 'Kelola bab & soal' }}</a>
                                                @endif
                                                @if($statusKey === 'published')
                                                    <form action="{{ route('admin.modules.update', $mod->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Tarik {{ $mod->code }} dari katalog?', 'Modul kembali menjadi draf dan tidak tampil ke siswa. Progres siswa yang sudah ada tetap tersimpan.')">
                                                        @csrf
                                                        <input type="hidden" name="action" value="unpublish">
                                                        <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-sm font-semibold hover:bg-nyakola-mint transition hc-ink">Tarik dari katalog</button>
                                                    </form>
                                                @elseif($statusKey === 'arsip')
                                                    @if($mod->isRestorable())
                                                        <form action="{{ route('admin.modules.restore', $mod->id) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-sm font-semibold hover:bg-nyakola-mint transition hc-ink">Kembalikan ke {{ $mod->simulation_config_json['arsip']['code'] }}</button>
                                                        </form>
                                                    @endif
                                                @elseif($mod->isFlagship())
                                                    <form action="{{ route('admin.modules.approve', $mod->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Terbitkan kembali {{ $mod->code }}?', 'Lanjutkan hanya bila materi, kunci jawaban, dan studionya sudah kamu tinjau. Modul langsung tampil ke siswa.')">
                                                        @csrf
                                                        <input type="hidden" name="tinjauan" value="1">
                                                        <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-sm font-semibold hover:bg-nyakola-mint transition hc-ink">Terbitkan kembali</button>
                                                    </form>
                                                @elseif(! $mod->isRevision() && ! $revisedIds->contains($mod->id))
                                                    <form action="{{ route('admin.modules.archive', $mod->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Arsipkan draf {{ $mod->code }}?', 'Isi draf tetap tersimpan dan bisa dikembalikan. Slotnya kosong lagi untuk mentor lain.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-full bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-sm font-semibold transition">Arsipkan draf</button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif

            @if($activeTab === 'pengguna')
                @if(isset($pendingMentors) && $pendingMentors->isNotEmpty())
                    <div class="nyakola-surface rounded-[2rem] p-7 space-y-4 border-2 border-nyakola-yellow/60">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Antrean verifikasi mentor ({{ $pendingMentors->count() }})</h2>
                        <div class="space-y-2.5">
                            @foreach($pendingMentors as $pmUser)
                                <div class="p-4 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                    <div>
                                        <span class="font-bold text-sm text-nyakola-forest block hc-ink">{{ $pmUser->name }}</span>
                                        <span class="text-xs text-nyakola-forest/70 hc-muted">{{ $pmUser->email }} • {{ $pmUser->institution }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <form action="{{ route('admin.users.approve-mentor', $pmUser->id) }}" method="POST">@csrf<button type="submit" class="px-4 py-1.5 rounded-full nyakola-btn-primary text-xs">Setujui</button></form>
                                        <form action="{{ route('admin.users.reject-mentor', $pmUser->id) }}" method="POST">@csrf<button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#FCE6E2] text-nyakola-forest text-xs font-bold">Tolak</button></form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-4">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Tambah pengguna</h2>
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
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Daftar akun terdaftar ({{ $users->count() }})</h2>
                    <div class="space-y-3">
                        @foreach($users as $u)
                            <div class="p-4 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div>
                                    <span class="font-bold text-sm text-nyakola-forest block hc-ink">
                                        {{ $u->name }}
                                        @if($u->id === auth()->id())
                                            <span class="ml-1 px-2 py-0.5 rounded-full bg-nyakola-mint text-[10px] text-nyakola-forest">Akun aktif</span>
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
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-xs font-bold transition">Hapus</button>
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
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Tema Balai Karsa</h2>
                    <form action="{{ route('admin.forum.categories.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 text-xs">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Tema Baru (misal: Olimpiade STEM)" class="sm:col-span-4 px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="description" placeholder="Deskripsi singkat kanal tema..." class="sm:col-span-6 px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <button type="submit" class="sm:col-span-2 py-2.5 rounded-xl nyakola-btn-primary">Tambah tema</button>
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
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-[#FCE6E2] text-nyakola-forest text-xs font-bold">Hapus</button>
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
                                    <form action="{{ route('admin.forum.threads.pin', $th->id) }}" method="POST">@csrf<button type="submit" class="px-3 py-1 rounded-lg {{ $th->is_pinned ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint text-nyakola-forest' }} font-bold">{{ $th->is_pinned ? 'Lepas semat' : 'Sematkan' }}</button></form>
                                    <form action="{{ route('admin.forum.threads.lock', $th->id) }}" method="POST">@csrf<button type="submit" class="px-3 py-1 rounded-lg {{ $th->is_locked ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint text-nyakola-forest' }} font-bold">{{ $th->is_locked ? 'Buka kunci' : 'Kunci' }}</button></form>
                                    <form action="{{ route('admin.forum.threads.delete', $th->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Topik Balai Karsa?', 'Topik diskusi ini beserta seluruh balasannya akan dihapus.')">@csrf @method('DELETE')<button type="submit" class="px-3 py-1 rounded-lg bg-[#FCE6E2] text-nyakola-forest font-bold">Hapus</button></form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($activeTab === 'aktivitas')
                <div class="nyakola-surface rounded-[2rem] p-7 space-y-5">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Jejak aktivitas</span>
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Log aktivitas terbaru</h2>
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

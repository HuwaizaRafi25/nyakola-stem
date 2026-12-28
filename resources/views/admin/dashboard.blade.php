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
                <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">Tinjauan modul, lamaran mentor, pengelolaan pengguna, moderasi Balai Karsa & Ruang Bersama, dan log aktivitas.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('emails.index', ['cakupan' => 'sistem']) }}" class="inline-flex items-center min-h-11 px-5 py-2.5 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Log email sistem ({{ $health['emails_count'] }})
            </a>
            <a href="{{ route('mentor.dashboard') }}" class="inline-flex items-center min-h-11 px-5 py-2.5 rounded-full nyakola-btn-secondary text-xs">
                Ruang mentor
            </a>
        </div>
    </header>

    @if($errors->any())
        <div class="rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 px-5 py-4 text-xs font-semibold text-nyakola-forest space-y-1" role="alert">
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
                        'ringkasan' => 'Ringkasan & tinjauan',
                        'modul' => 'Semua modul',
                        'mentor' => 'Lamaran Mentor',
                        'pengguna' => 'Pengguna & peran',
                        'forum' => 'Moderasi komunitas',
                        'aktivitas' => 'Log aktivitas',
                    ];
                @endphp
                @foreach($navItems as $key => $label)
                    <a
                        href="{{ route('admin.dashboard', ['tab' => $key]) }}"
                        class="min-h-11 px-4 py-3 rounded-2xl text-xs font-bold whitespace-nowrap flex items-center justify-between gap-2 transition {{ $activeTab === $key ? 'bg-nyakola-forest text-nyakola-yellow shadow-sm' : 'text-nyakola-forest hover:bg-nyakola-mint hc-ink' }}"
                    >
                        <span>{{ $label }}</span>
                        @php
                            $navBadge = [
                                'ringkasan' => $health['pending_count'],
                                'mentor' => $health['pending_mentors_count'],
                                'forum' => $health['reported_sessions_count'],
                            ][$key] ?? 0;
                        @endphp
                        @if($navBadge > 0)
                            <span class="px-2 py-0.5 rounded-full bg-nyakola-yellow text-nyakola-forest text-[10px] font-extrabold">{{ $navBadge }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </aside>

        <section class="lg:col-span-9 space-y-8">
            @if($activeTab === 'ringkasan')
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1 hc-panel">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Modul terbit</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['modules_published'] }} / {{ $modules->whereNotNull('grade')->count() }}</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $health['pending_count'] }} menunggu tinjauan</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1 hc-panel">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Pengguna</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['users_count'] }} akun</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $userRoleCounts['student'] }} siswa · {{ $userRoleCounts['mentor'] }} mentor · {{ $userRoleCounts['admin'] }} admin</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1 hc-panel">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Jawaban tercatat</span>
                        <p class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $health['attempts_count'] }}</p>
                        <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $health['ai_logs_count'] }} percakapan dengan Bara</span>
                    </div>
                    <div class="nyakola-surface rounded-3xl p-5 space-y-1 hc-panel">
                        <span class="text-[11px] font-bold uppercase text-nyakola-fresh">Layanan sistem</span>
                        <p class="font-display font-extrabold text-sm text-nyakola-forest mt-1 hc-ink">{{ $health['gemini_ready'] ? 'Gemini (' . $health['gemini_model'] . ')' : 'Tanpa AI (bantuan bawaan)' }}</p>
                        <span class="block text-[11px] text-nyakola-forest/65 hc-muted">AI: {{ \App\Support\StaffLabel::aiStatus($health['gemini_status']) }} • Email: {{ $health['smtp_ready'] ? 'SMTP aktif' : 'log lokal' }} • PHP {{ $health['php_version'] }}</span>
                    </div>
                </div>

                <div class="nyakola-surface-mint rounded-[2rem] p-7 sm:p-8 space-y-5 hc-panel">
                    <div>
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Kiriman mentor yang menunggu tinjauan</h2>
                    </div>

                    @forelse($pendingModules as $pm)
                        @php
                            $pmReady = $pendingChecks[$pm->id]['ready'] && empty($pendingGaps[$pm->id]);
                            $pmRequired = collect($pendingChecks[$pm->id]['checks'])->where('required', true);
                        @endphp
                        <div class="p-5 rounded-2xl bg-nyakola-paper border border-nyakola-forest/15 space-y-4 hc-panel" data-kiriman="{{ $pm->code }}">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-nyakola-fresh">{{ $pm->curriculumCode() }}</span>
                                    @if($pm->isRevision())<span class="px-2.5 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest font-bold hc-panel">Revisi modul terbit</span>@endif
                                    <span class="text-nyakola-forest/60 hc-muted">Diajukan oleh {{ $pm->authorName() ?? 'mentor' }} · {{ $pm->placementLabel() }}</span>
                                </div>
                                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $pm->title }}</h3>
                                <p class="text-xs text-nyakola-forest/75 hc-muted">{{ $pm->summary }}</p>
                                @if($pm->isRevision())<p class="text-xs font-semibold text-nyakola-forest hc-ink">Siswa masih memakai versi terbit. Daftar perubahannya ada di Studio.</p>@endif
                            </div>
                            <div class="rounded-2xl bg-nyakola-cream/70 p-4 space-y-2 hc-panel">
                                <p class="text-xs font-bold text-nyakola-forest hc-ink">Syarat wajib · {{ $pmRequired->where('ok', true)->count() }}/{{ $pmRequired->count() }} terpenuhi{{ $pmReady ? '' : '. Belum bisa terbit.' }}</p>
                                <ul class="grid sm:grid-cols-2 gap-x-5 gap-y-2">
                                    @foreach($pmRequired as $c)
                                        <li class="flex gap-2 text-xs" data-check="{{ $c['key'] }}" data-state="{{ $c['ok'] ? 'ok' : 'failed' }}">
                                            <span class="shrink-0 w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold text-white {{ $c['ok'] ? 'bg-nyakola-fresh' : 'bg-nyakola-coral' }}" aria-hidden="true">{{ $c['ok'] ? '✓' : '!' }}</span>
                                            <span class="min-w-0"><span class="font-semibold text-nyakola-forest hc-ink">{{ $c['label'] }}</span><span class="sr-only">{{ $c['ok'] ? ' (terpenuhi)' : ' (belum terpenuhi)' }}</span>
                                                <span class="block text-nyakola-forest/70 hc-muted">{{ $c['detail'] }}</span></span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('learn.overview', $pm->slug) }}" class="inline-flex items-center min-h-11 px-4 rounded-full bg-nyakola-mint text-nyakola-forest text-sm font-bold">Pratinjau sebagai siswa</a>
                                <a href="{{ $pm->manageUrl() }}" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-sm font-semibold hover:bg-nyakola-mint transition hc-ink">Periksa di Studio</a>
                                @if($pmReady)
                                    <form action="{{ route('admin.modules.approve', $pm->id) }}" method="POST" class="basis-full space-y-2">
                                        @csrf
                                        <input type="hidden" name="pengajuan" value="{{ $pm->internal('pengajuan')['nomor'] ?? '' }}">
                                        <label class="flex items-start gap-3 min-h-11 text-sm text-nyakola-forest hc-ink"><input type="checkbox" name="tinjauan" value="1" required class="mt-0.5 w-5 h-5 shrink-0 accent-nyakola-fresh"><span>Materi, kunci jawaban, dan studionya sudah kutinjau.</span></label>
                                        <button type="submit" class="inline-flex items-center min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm">{{ $pm->isRevision() ? 'Terbitkan revisi' : 'Terbitkan' }}</button>
                                    </form>
                                @endif
                                <details class="basis-full" @if($errors->has('revision_note') && old('module_id') == $pm->id) open @endif>
                                    <summary class="cursor-pointer inline-flex items-center min-h-11 text-sm font-bold text-nyakola-forest underline underline-offset-4 hc-ink">Kembalikan untuk revisi</summary>
                                    <form method="POST" action="{{ route('admin.modules.return', $pm) }}" class="space-y-2 max-w-xl">
                                        @csrf
                                        <input type="hidden" name="module_id" value="{{ $pm->id }}">
                                        <label class="block space-y-1"><span class="text-sm font-bold text-nyakola-forest hc-ink">Catatan revisi <x-field-mark /></span> <span class="block text-xs text-nyakola-forest/75 hc-muted">Mentor membaca catatan ini di Studio Modul. Sebutkan bagian yang perlu diperbaiki.</span>
                                            <textarea name="revision_note" rows="3" required minlength="5" maxlength="1000" class="nyakola-input">{{ old('module_id') == $pm->id ? old('revision_note') : '' }}</textarea></label>
                                        @if($errors->has('revision_note') && old('module_id') == $pm->id)<p class="text-xs font-semibold text-nyakola-forest hc-ink" role="alert">{{ $errors->first('revision_note') }}</p>@endif
                                        <button class="min-h-11 px-5 rounded-full border border-nyakola-forest/25 text-sm font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">Kirim catatan revisi</button>
                                    </form>
                                </details>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-nyakola-forest/75 hc-muted">Tidak ada kiriman yang menunggu. Semua sudah ditinjau.</p>
                    @endforelse
                </div>

                @if($health['pending_mentors_count'] > 0)
                    <a href="{{ route('admin.dashboard', ['tab' => 'mentor']) }}" class="nyakola-surface rounded-[2rem] p-6 flex flex-wrap items-center justify-between gap-3 hover:bg-nyakola-mint transition hc-panel">
                        <span class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $health['pending_mentors_count'] }} lamaran mentor menunggu tinjauan</span>
                        <span class="text-sm font-bold text-nyakola-fresh hc-ink">Tinjau lamaran →</span>
                    </a>
                @endif

                @if($health['reported_sessions_count'] > 0)
                    <a href="{{ route('admin.dashboard', ['tab' => 'forum']) }}" class="nyakola-surface rounded-[2rem] p-6 border border-nyakola-coral/40 flex flex-wrap items-center justify-between gap-3 hover:bg-[#FCE6E2]/50 transition hc-panel">
                        <span class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $health['reported_sessions_count'] }} sesi Ruang Bersama aktif pernah dilaporkan</span>
                        <span class="text-sm font-bold text-nyakola-coral hc-ink">Tinjau di moderasi →</span>
                    </a>
                @endif
            @endif

            @if($activeTab === 'mentor')
                @include('admin.partials.mentor-tab')
            @endif

            @if($activeTab === 'modul')
                @php
                    // Satu daftar per status. Terbit hanya lewat tinjauan (ModuleReadiness), bukan dari sini.
                    $groups = [
                        'published' => ['Terbit', 'Tampil di katalog untuk siswa.'],
                        'pending_review' => ['Menunggu tinjauan', 'Diajukan mentor. Periksa lalu terbitkan di tab Ringkasan & tinjauan.'],
                        'draft' => ['Draf', 'Sedang disusun mentor di Studio Modul.'],
                        'arsip' => ['Arsip', 'Draf yang disingkirkan dari slotnya. Isinya tetap tersimpan dan hanya bisa dibaca.'],
                        'coming_soon' => ['Slot kosong', 'Slot kurikulum yang belum diambil mentor. Tidak tampil sebagai modul di katalog.'],
                    ];
                    $revisedIds = $modules->filter->isRevision()->map(fn ($m) => $m->internal('revisi')['untuk']);
                    $byStatus = $modules->groupBy(fn ($m) => $m->isArchived() ? 'arsip' : $m->status);
                @endphp
                <div
                    class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-6 hc-panel"
                    x-data="{
                        q: '',
                        grade: '',
                        strand: '',
                        matches(text, g, s) {
                            const needle = this.q.trim().toLowerCase();
                            if (needle && !text.includes(needle)) return false;
                            if (this.grade && g !== this.grade) return false;
                            if (this.strand && s !== this.strand) return false;
                            return true;
                        }
                    }"
                >
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div class="space-y-1">
                            <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Semua modul</h2>
                            <p class="text-sm text-nyakola-forest/70 hc-muted">Isi modul diubah di Studio Modul. Di sini kamu bisa menyaring, meninjau, menarik modul dari katalog, atau mengarsipkan draf.</p>
                        </div>
                        <a href="{{ route('mentor.studio.create') }}" class="inline-flex items-center min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm">Buat modul baru</a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 p-4 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/10 hc-panel">
                        <label class="sm:col-span-6 block">
                            <span class="sr-only">Cari kode, judul, atau penyusun</span>
                            <input type="search" x-model="q" placeholder="Cari kode, judul, atau penyusun..." class="nyakola-input text-sm">
                        </label>
                        <label class="sm:col-span-3 block">
                            <span class="sr-only">Filter kelas</span>
                            <select x-model="grade" class="nyakola-input text-sm font-semibold">
                                <option value="">Semua kelas</option>
                                <option value="10">Kelas 10</option>
                                <option value="11">Kelas 11</option>
                                <option value="12">Kelas 12</option>
                                <option value="luar">Di luar peta</option>
                            </select>
                        </label>
                        <label class="sm:col-span-3 block">
                            <span class="sr-only">Filter rumpun</span>
                            <select x-model="strand" class="nyakola-input text-sm font-semibold">
                                <option value="">Semua rumpun</option>
                                <option value="science">Sains</option>
                                <option value="technology">Teknologi</option>
                                <option value="engineering">Rekayasa</option>
                                <option value="mathematics">Matematika</option>
                            </select>
                        </label>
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
                                    @php
                                        $modSearch = strtolower(trim($mod->curriculumCode().' '.$mod->title.' '.($mod->authorName() ?? 'Tim NYAKOLA')));
                                        $modGrade = $mod->grade ? (string) $mod->grade : 'luar';
                                        $modStrand = (string) ($mod->strand ?? '');
                                    @endphp
                                    <li
                                        class="py-3 flex flex-col sm:flex-row sm:items-center gap-3"
                                        data-search="{{ $modSearch }}"
                                        data-grade="{{ $modGrade }}"
                                        data-strand="{{ $modStrand }}"
                                        x-show="matches($el.dataset.search, $el.dataset.grade, $el.dataset.strand)"
                                    >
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
                @php $addingOpen = $errors->any() && old('form_kind') === 'tambah'; @endphp
                <div class="nyakola-surface-mint rounded-[2rem] p-6 sm:p-8 space-y-5 hc-panel" x-data="{ open: @js($addingOpen), newRole: @js(old('role', 'student')) }">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1">
                            <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Pengguna & peran</h2>
                            <p class="text-sm text-nyakola-forest/75 hc-muted">Tambah, ubah profil lengkap, atur ulang kata sandi, ubah peran, atau hapus akun. Mentor baru dengan tautan undangan dapat dibuat lewat <a href="{{ route('admin.dashboard', ['tab' => 'mentor']) }}" class="font-bold underline underline-offset-4">Lamaran Mentor</a>.</p>
                        </div>
                        <button type="button" @click="open = !open" :aria-expanded="open" class="min-h-11 px-6 rounded-full nyakola-btn-primary text-sm shrink-0" x-text="open ? 'Tutup formulir' : '+ Tambah pengguna'">+ Tambah pengguna</button>
                    </div>

                    <form x-show="open" x-cloak action="{{ route('admin.users.store') }}" method="POST" class="rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 p-5 space-y-4 hc-panel">
                        @csrf
                        <input type="hidden" name="form_kind" value="tambah">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <label class="space-y-1">
                                <span class="text-sm font-bold text-nyakola-forest hc-ink">Nama lengkap <x-field-mark /></span>
                                <input type="text" name="name" value="{{ $addingOpen ? old('name') : '' }}" required maxlength="120" placeholder="Nama lengkap" class="nyakola-input">
                            </label>
                            <label class="space-y-1">
                                <span class="text-sm font-bold text-nyakola-forest hc-ink">Email <x-field-mark /></span>
                                <input type="email" name="email" value="{{ $addingOpen ? old('email') : '' }}" required maxlength="190" placeholder="nama@contoh.id" class="nyakola-input">
                            </label>
                            <label class="space-y-1">
                                <span class="text-sm font-bold text-nyakola-forest hc-ink">Sekolah atau instansi <x-field-mark optional /></span>
                                <input type="text" name="institution" value="{{ $addingOpen ? old('institution') : '' }}" maxlength="120" placeholder="Nama sekolah atau instansi" class="nyakola-input">
                            </label>
                            <label class="space-y-1">
                                <span class="text-sm font-bold text-nyakola-forest hc-ink">Peran <x-field-mark /></span>
                                <select name="role" x-model="newRole" class="nyakola-input font-semibold">
                                    <option value="student">Siswa</option>
                                    <option value="mentor">Mentor</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </label>
                            <label class="space-y-1" x-show="newRole === 'student'">
                                <span class="text-sm font-bold text-nyakola-forest hc-ink">Kelas <x-field-mark optional /></span>
                                <select name="grade" class="nyakola-input font-semibold">
                                    <option value="">Belum ditentukan</option>
                                    <option value="10" @selected($addingOpen && (string) old('grade') === '10')>Kelas 10</option>
                                    <option value="11" @selected($addingOpen && (string) old('grade') === '11')>Kelas 11</option>
                                    <option value="12" @selected($addingOpen && (string) old('grade') === '12')>Kelas 12</option>
                                </select>
                            </label>
                            <div class="space-y-1">
                                <label for="admin-new-user-password" class="text-sm font-bold text-nyakola-forest hc-ink">Kata sandi <x-field-mark /></label>
                                <x-password-input id="admin-new-user-password" name="password" minlength="8" autocomplete="new-password" required />
                                <p class="text-xs text-nyakola-forest/65 hc-muted">Minimal 8 karakter.</p>
                            </div>
                        </div>
                        <button type="submit" class="min-h-11 px-6 rounded-full nyakola-btn-secondary text-sm">Simpan pengguna baru</button>
                    </form>
                </div>

                <div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-5 hc-panel">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Daftar akun terdaftar ({{ $filteredUsers->total() }})</h2>
                        <div class="flex flex-wrap gap-1.5 text-xs">
                            @php
                                $roleTabs = [
                                    '' => 'Semua ('.$userRoleCounts['all'].')',
                                    'student' => 'Siswa ('.$userRoleCounts['student'].')',
                                    'mentor' => 'Mentor ('.$userRoleCounts['mentor'].')',
                                    'admin' => 'Admin ('.$userRoleCounts['admin'].')',
                                ];
                            @endphp
                            @foreach($roleTabs as $rk => $rLabel)
                                <a
                                    href="{{ route('admin.dashboard', array_filter(['tab' => 'pengguna', 'peran' => $rk ?: null, 'cari_pengguna' => $userSearch ?: null])) }}"
                                    class="inline-flex items-center min-h-11 px-4 rounded-full font-bold transition {{ $userRole === $rk ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-cream/80 text-nyakola-forest hover:bg-nyakola-mint hc-ink' }}"
                                >{{ $rLabel }}</a>
                            @endforeach
                        </div>
                    </div>

                    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-col sm:flex-row gap-2">
                        <input type="hidden" name="tab" value="pengguna">
                        @if($userRole)<input type="hidden" name="peran" value="{{ $userRole }}">@endif
                        <input type="search" name="cari_pengguna" value="{{ $userSearch }}" placeholder="Cari nama, email, atau sekolah..." class="nyakola-input flex-1 text-sm">
                        <button type="submit" class="min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm shrink-0">Cari</button>
                        @if($userSearch || $userRole)
                            <a href="{{ route('admin.dashboard', ['tab' => 'pengguna']) }}" class="inline-flex items-center justify-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink shrink-0">Reset</a>
                        @endif
                    </form>

                    <div class="space-y-3">
                        @forelse($filteredUsers as $u)
                            @php
                                $isSelf = $u->id === auth()->id();
                                $editingThis = $errors->any() && (string) old('edit_user_id') === (string) $u->id;
                            @endphp
                            <div class="p-4 sm:p-5 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 space-y-3 hc-panel">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-sm text-nyakola-forest hc-ink">{{ $u->name }}</span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $u->isAdmin() ? 'bg-nyakola-forest text-nyakola-yellow' : ($u->isMentor() ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest') }}">{{ \App\Support\StaffLabel::role($u->role) }}</span>
                                            @if($isSelf)<span class="px-2 py-0.5 rounded-full bg-nyakola-mint text-[11px] font-bold text-nyakola-forest">Akun aktif</span>@endif
                                        </div>
                                        <p class="text-xs text-nyakola-forest/70 break-all hc-muted">{{ $u->email }}@if($u->institution) · {{ $u->institution }}@endif @if($u->isStudent() && $u->grade) · Kelas {{ $u->grade }}@endif</p>
                                        <p class="text-[11px] text-nyakola-forest/60 hc-muted">
                                            @if($u->isMentor())
                                                {{ $u->authored_modules_count }} modul disusun
                                            @elseif($u->isStudent())
                                                {{ $u->module_progress_count }} modul dimulai
                                            @else
                                                Pengelola sistem
                                            @endif
                                            · bergabung {{ $u->created_at?->translatedFormat('j M Y') ?? '-' }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        @if(! $isSelf)
                                            <form action="{{ route('admin.users.delete', $u->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus akun {{ $u->name }}?', 'Akun dan seluruh progres belajarnya akan dihapus. Modul yang pernah disusun tetap tersimpan di sistem.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-full bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-xs font-bold transition">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>

                                <details class="rounded-xl bg-nyakola-paper/90 border border-nyakola-forest/10 p-3.5 hc-panel" @if($editingThis) open @endif>
                                    <summary class="cursor-pointer min-h-11 flex items-center text-xs font-bold text-nyakola-forest hover:text-nyakola-fresh hc-ink">Edit data, peran, & kata sandi</summary>
                                    <form action="{{ route('admin.users.update', $u->id) }}" method="POST" class="mt-3 pt-3 border-t border-nyakola-forest/10 space-y-4" x-data="{ editRole: @js($editingThis ? old('role', $u->role) : $u->role) }">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="edit_user_id" value="{{ $u->id }}">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                                            <label class="space-y-1">
                                                <span class="font-bold text-nyakola-forest hc-ink">Nama lengkap <x-field-mark /></span>
                                                <input type="text" name="name" value="{{ $editingThis ? old('name', $u->name) : $u->name }}" required maxlength="120" class="nyakola-input text-xs">
                                            </label>
                                            <label class="space-y-1">
                                                <span class="font-bold text-nyakola-forest hc-ink">Email <x-field-mark /></span>
                                                <input type="email" name="email" value="{{ $editingThis ? old('email', $u->email) : $u->email }}" required maxlength="190" class="nyakola-input text-xs">
                                            </label>
                                            <label class="space-y-1">
                                                <span class="font-bold text-nyakola-forest hc-ink">Sekolah atau instansi <x-field-mark optional /></span>
                                                <input type="text" name="institution" value="{{ $editingThis ? old('institution', $u->institution) : $u->institution }}" maxlength="120" placeholder="Nama sekolah atau instansi" class="nyakola-input text-xs">
                                            </label>
                                            @if($isSelf)
                                                <div class="space-y-1">
                                                    <span class="font-bold text-nyakola-forest hc-ink block">Peran</span>
                                                    <input type="hidden" name="role" value="admin">
                                                    <p class="min-h-11 px-3.5 py-2.5 rounded-xl bg-nyakola-mint/60 text-nyakola-forest font-bold flex items-center">Admin (akun aktif tidak dapat diturunkan)</p>
                                                </div>
                                            @else
                                                <label class="space-y-1">
                                                    <span class="font-bold text-nyakola-forest hc-ink">Peran <x-field-mark /></span>
                                                    <select name="role" x-model="editRole" class="nyakola-input text-xs font-bold">
                                                        <option value="student">Siswa</option>
                                                        <option value="mentor">Mentor</option>
                                                        <option value="admin">Admin</option>
                                                    </select>
                                                </label>
                                            @endif
                                            <label class="space-y-1" x-show="editRole === 'student'">
                                                <span class="font-bold text-nyakola-forest hc-ink">Kelas <x-field-mark optional /></span>
                                                <select name="grade" class="nyakola-input text-xs font-semibold">
                                                    @php $currentGrade = (string) ($editingThis ? old('grade', $u->grade) : $u->grade); @endphp
                                                    <option value="">Belum ditentukan</option>
                                                    <option value="10" @selected($currentGrade === '10')>Kelas 10</option>
                                                    <option value="11" @selected($currentGrade === '11')>Kelas 11</option>
                                                    <option value="12" @selected($currentGrade === '12')>Kelas 12</option>
                                                </select>
                                            </label>
                                            <div class="space-y-1">
                                                <label for="edit-pass-{{ $u->id }}" class="font-bold text-nyakola-forest hc-ink">Kata sandi baru <x-field-mark optional /></label>
                                                <x-password-input id="edit-pass-{{ $u->id }}" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tetap" />
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-[11px] text-nyakola-forest/65 hc-muted">Isi kata sandi baru minimal 8 karakter hanya bila ingin mereset sandi pengguna.</span>
                                            <button type="submit" class="min-h-11 px-5 rounded-full nyakola-btn-secondary text-xs">Simpan perubahan</button>
                                        </div>
                                    </form>
                                </details>
                            </div>
                        @empty
                            <p class="text-sm text-nyakola-forest/70 hc-muted">Tidak ada akun yang cocok dengan filter tersebut.</p>
                        @endforelse
                    </div>

                    @if($filteredUsers->hasPages())
                        <div class="pt-2">{{ $filteredUsers->links() }}</div>
                    @endif
                </div>
            @endif

            @if($activeTab === 'forum')
                <div class="nyakola-surface-mint rounded-[2rem] p-6 sm:p-8 space-y-5 hc-panel">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Tema Balai Karsa</h2>
                    <form action="{{ route('admin.forum.categories.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 text-xs">
                        @csrf
                        <input type="text" name="name" required maxlength="80" placeholder="Nama tema baru (misal: Olimpiade STEM)" class="sm:col-span-4 nyakola-input text-xs">
                        <input type="text" name="description" maxlength="250" placeholder="Deskripsi singkat kanal tema..." class="sm:col-span-6 nyakola-input text-xs">
                        <button type="submit" class="sm:col-span-2 min-h-11 rounded-full nyakola-btn-primary text-xs">Tambah tema</button>
                    </form>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($forumCategories as $cat)
                            <div class="p-4 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 space-y-3 hc-panel">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="font-bold text-sm text-nyakola-forest block hc-ink">{{ $cat->name }}</span>
                                        @if($cat->description)<p class="text-xs text-nyakola-forest/65 hc-muted">{{ $cat->description }}</p>@endif
                                        <span class="text-[11px] font-semibold text-nyakola-fresh">{{ $cat->threads_count }} topik</span>
                                    </div>
                                    <form action="{{ route('admin.forum.categories.delete', $cat->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus tema {{ $cat->name }}?', 'Seluruh topik di dalam tema ini akan ikut terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center min-h-11 px-3.5 rounded-full bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-xs font-bold transition">Hapus</button>
                                    </form>
                                </div>
                                <details class="text-xs">
                                    <summary class="cursor-pointer inline-flex items-center min-h-11 font-bold text-nyakola-forest underline underline-offset-4 hc-ink">Edit nama & deskripsi</summary>
                                    <form action="{{ route('admin.forum.categories.update', $cat->id) }}" method="POST" class="mt-2 space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="name" value="{{ $cat->name }}" required maxlength="80" class="nyakola-input text-xs">
                                        <input type="text" name="description" value="{{ $cat->description }}" maxlength="250" placeholder="Deskripsi tema" class="nyakola-input text-xs">
                                        <button type="submit" class="min-h-11 px-4 rounded-full nyakola-btn-secondary text-xs">Simpan tema</button>
                                    </form>
                                </details>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-4 hc-panel">
                    <div class="space-y-1">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Moderasi Ruang Bersama</h2>
                        <p class="text-xs text-nyakola-forest/70 hc-muted">Sesi terjadwal dan sesi yang pernah dilaporkan peserta. Admin dapat meninjau atau membatalkan sesi bermasalah.</p>
                    </div>
                    <div class="space-y-3">
                        @forelse($studySessions as $sess)
                            @php $isReported = in_array($sess->id, $reportedSessionIds, true); @endphp
                            <div class="p-4 rounded-2xl {{ $isReported ? 'bg-[#FCE6E2]/60 border-nyakola-coral/40' : 'bg-nyakola-cream/75 border-nyakola-forest/10' }} border flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                        <span class="text-nyakola-fresh">{{ \App\Models\StudySession::KINDS[$sess->kind] ?? 'Sesi' }}</span>
                                        @if($isReported)<span class="px-2 py-0.5 rounded-full bg-nyakola-coral text-white">Dilaporkan</span>@endif
                                        @if($sess->status === 'cancelled')<span class="px-2 py-0.5 rounded-full bg-nyakola-forest/15 text-nyakola-forest">Dibatalkan</span>@endif
                                        <span class="text-nyakola-forest/65 hc-muted">{{ $sess->starts_at->translatedFormat('j M Y, H.i') }} WIB · {{ $sess->participants_count }}/{{ $sess->capacity }} peserta</span>
                                    </div>
                                    <a href="{{ route('sessions.show', $sess) }}" class="font-bold text-sm text-nyakola-forest hover:text-nyakola-fresh underline underline-offset-4 hc-ink block truncate">{{ $sess->title }}</a>
                                    <p class="text-xs text-nyakola-forest/65 hc-muted">Tuan rumah: {{ $sess->host->name ?? '-' }}@if($sess->module) · {{ $sess->module->code }}@endif</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="{{ route('sessions.show', $sess) }}" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">Buka sesi</a>
                                    @if($sess->status !== 'cancelled')
                                        <form action="{{ route('admin.sessions.cancel', $sess->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Batalkan sesi {{ $sess->title }}?', 'Sesi dibatalkan dan seluruh peserta diberi tahu lewat Kotak Surat.')">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-full bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-xs font-bold transition">Batalkan sesi</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-nyakola-forest/70 hc-muted">Tidak ada sesi Ruang Bersama aktif atau yang dilaporkan saat ini.</p>
                        @endforelse
                    </div>
                </div>

                <div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-4 hc-panel">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Moderasi Topik Balai Karsa ({{ $forumThreads->total() }})</h2>
                        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex gap-2">
                            <input type="hidden" name="tab" value="forum">
                            <input type="search" name="cari_topik" value="{{ $forumSearch }}" placeholder="Cari judul topik..." class="nyakola-input text-xs w-52">
                            <button type="submit" class="min-h-11 px-4 rounded-full nyakola-btn-secondary text-xs">Cari</button>
                        </form>
                    </div>
                    <div class="space-y-3">
                        @forelse($forumThreads as $th)
                            <div class="p-4 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                        <span class="text-nyakola-fresh">{{ $th->category->name ?? '' }} • {{ $th->user->name ?? '' }}</span>
                                        <span class="text-nyakola-forest/60 hc-muted">{{ $th->replies_count }} balasan</span>
                                        @if($th->is_pinned)<span class="px-2 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow">Disematkan</span>@endif
                                        @if($th->is_locked)<span class="px-2 py-0.5 rounded-full bg-nyakola-forest/15 text-nyakola-forest">Dikunci</span>@endif
                                    </div>
                                    <a href="{{ route('forum.show', $th->slug) }}" class="font-bold text-sm text-nyakola-forest hover:text-nyakola-fresh underline underline-offset-4 hc-ink block truncate">{{ $th->title }}</a>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 text-xs shrink-0">
                                    <form action="{{ route('admin.forum.threads.pin', $th->id) }}" method="POST">@csrf<button type="submit" class="min-h-11 px-3.5 rounded-full {{ $th->is_pinned ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint text-nyakola-forest' }} font-bold">{{ $th->is_pinned ? 'Lepas semat' : 'Sematkan' }}</button></form>
                                    <form action="{{ route('admin.forum.threads.lock', $th->id) }}" method="POST">@csrf<button type="submit" class="min-h-11 px-3.5 rounded-full {{ $th->is_locked ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint text-nyakola-forest' }} font-bold">{{ $th->is_locked ? 'Buka kunci' : 'Kunci' }}</button></form>
                                    <form action="{{ route('admin.forum.threads.delete', $th->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Topik Balai Karsa?', 'Topik diskusi ini beserta seluruh balasannya akan dihapus.')">@csrf @method('DELETE')<button type="submit" class="min-h-11 px-3.5 rounded-full bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white font-bold transition">Hapus</button></form>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-nyakola-forest/70 hc-muted">Belum ada topik diskusi yang cocok.</p>
                        @endforelse
                    </div>
                    @if($forumThreads->hasPages())
                        <div class="pt-2">{{ $forumThreads->links() }}</div>
                    @endif
                </div>
            @endif

            @if($activeTab === 'aktivitas')
                <div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-5 hc-panel">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Jejak aktivitas</span>
                            <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Log aktivitas ({{ $activityLogs->total() }})</h2>
                        </div>
                        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap gap-2 text-xs">
                            <input type="hidden" name="tab" value="aktivitas">
                            <select name="peran_log" class="nyakola-input text-xs font-semibold w-auto">
                                <option value="">Semua peran</option>
                                <option value="student" @selected($logRole === 'student')>Siswa</option>
                                <option value="mentor" @selected($logRole === 'mentor')>Mentor</option>
                                <option value="admin" @selected($logRole === 'admin')>Admin</option>
                                <option value="system" @selected($logRole === 'system')>Sistem</option>
                            </select>
                            <input type="search" name="cari_log" value="{{ $logSearch }}" placeholder="Cari aktor atau keterangan..." class="nyakola-input text-xs w-52">
                            <button type="submit" class="min-h-11 px-4 rounded-full nyakola-btn-secondary text-xs">Saring</button>
                            @if($logSearch || $logRole)
                                <a href="{{ route('admin.dashboard', ['tab' => 'aktivitas']) }}" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 font-semibold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">Reset</a>
                            @endif
                        </form>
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
                                @forelse($activityLogs as $log)
                                    <tr>
                                        <td class="py-3 pr-4 whitespace-nowrap text-nyakola-forest/65 hc-muted">{{ $log->created_at->translatedFormat('d M H:i') }}</td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <strong class="text-nyakola-forest block hc-ink">{{ $log->actor_name }}</strong>
                                            <span class="text-[10px] uppercase font-bold text-nyakola-fresh">{{ \App\Support\StaffLabel::role($log->actor_role) }}</span>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full bg-nyakola-mint text-[11px] font-bold text-nyakola-forest">{{ \App\Support\StaffLabel::action($log->action) }}</span></td>
                                        <td class="py-3 pl-3 text-nyakola-forest/85 leading-relaxed hc-ink">{{ \App\Support\StaffLabel::logText($log->description) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-6 text-center text-nyakola-forest/65 hc-muted">Belum ada catatan aktivitas yang cocok.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($activityLogs->hasPages())
                        <div class="pt-2">{{ $activityLogs->links() }}</div>
                    @endif
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

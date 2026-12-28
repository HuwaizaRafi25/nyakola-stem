@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@use('App\Support\StaffLabel')
@php
    $u = $profileUser;
    $isStaff = (bool) ($isStaffProfile ?? false);
    $avatarFile = fn ($code) => \App\Models\User::avatarAsset($code);
    $currentAvatarUrl = $u->avatarUrl();
    $hasUploaded = $u->hasUploadedAvatar();
    $passErrors = $errors->hasAny(['current_password', 'new_password', 'new_password_confirmation']);
@endphp
<div class="max-w-6xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">

@if($isStaff)
    {{-- Profil Staf (Admin / Mentor) --}}
    <section class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-7 sm:p-9 relative overflow-hidden">
        <svg class="absolute right-0 bottom-0 w-80 h-40 opacity-15 pointer-events-none" viewBox="0 0 320 160" aria-hidden="true">
            <path d="M0 160 C60 120 100 140 150 110 S240 60 320 70 V160Z" fill="#FED13A"/>
            <path d="M0 160 C80 140 130 150 190 130 S280 100 320 110 V160Z" fill="#68AC7B"/>
        </svg>
        <div class="relative flex flex-col sm:flex-row gap-6 sm:items-center">
            <img src="{{ $currentAvatarUrl }}" alt="" class="w-24 h-24 rounded-3xl bg-nyakola-mint object-cover border-2 border-white/15 shrink-0">
            <div class="space-y-1.5 flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-0.5 rounded-full bg-nyakola-yellow text-nyakola-forest text-xs font-extrabold">{{ StaffLabel::role($u->role) }}</span>
                    @if($u->institution)<span class="text-xs font-semibold text-nyakola-mint/85">{{ $u->institution }}</span>@endif
                </div>
                <h1 class="font-display font-extrabold text-3xl text-white">{{ $u->name }}</h1>
                <p class="text-sm text-nyakola-mint/85">{{ $u->email }} · bergabung {{ $u->created_at?->translatedFormat('F Y') }}</p>
                @if($u->bio)
                    <p class="text-sm text-nyakola-cream/90 max-w-xl">{{ $u->bio }}</p>
                @else
                    <p class="text-sm text-nyakola-mint/65">Tambahkan bio singkat di Pengaturan agar siswa dan rekan tim mengenal peranmu.</p>
                @endif
            </div>
            <div class="shrink-0">
                <a href="{{ $u->homeUrl() }}" class="inline-flex items-center justify-center min-h-11 px-5 py-2.5 rounded-full bg-white/15 hover:bg-white/25 text-white text-sm font-bold transition">
                    {{ $u->isAdmin() ? 'Buka Panel admin' : 'Buka Ruang mentor' }} →
                </a>
            </div>
        </div>

        @if($u->isAdmin())
            <dl class="relative mt-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Modul terbit</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ $staffStats['published_modules'] }}</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">dari {{ $staffStats['total_modules'] }} modul di sistem</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Antrean tinjauan</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ $staffStats['pending_modules'] + $staffStats['pending_applications'] }}</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">{{ $staffStats['pending_modules'] }} modul · {{ $staffStats['pending_applications'] }} lamaran mentor</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Pengguna</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ number_format($staffStats['users_count'], 0, ',', '.') }}</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">{{ $staffStats['students_count'] }} siswa · {{ $staffStats['mentors_count'] }} mentor</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Balai Karsa</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ $staffStats['threads_count'] }} topik</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">{{ $staffStats['replies_count'] }} balasan komunitas</dd>
                </div>
            </dl>
        @else
            <dl class="relative mt-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Modul disusun</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ $staffStats['authored_published'] }} terbit</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">dari {{ $staffStats['authored_total'] }} modul</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Pelajar dibimbing</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ $staffStats['learners_count'] }}</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">aktif di modulmu</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Balai Karsa</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ $staffStats['mentor_replies'] }} jawaban</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">{{ $staffStats['verified_answers'] }} jawaban terverifikasi</dd>
                </div>
                <div class="rounded-2xl bg-white/10 p-4">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Ruang Bersama</dt>
                    <dd class="font-display font-extrabold text-2xl text-white">{{ $staffStats['hosted_sessions'] }} sesi</dd>
                    <dd class="text-[11px] text-nyakola-mint/70">yang kamu pandu</dd>
                </div>
            </dl>
        @endif
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Pengaturan staf --}}
        <section aria-labelledby="staff-set-title" class="min-w-0 lg:col-span-7 nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-5">
            <h2 id="staff-set-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Pengaturan akun</h2>
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5"
                x-data="{
                    avatar: @js($u->avatar_code ?: 'raka-ready'),
                    preview: @js($currentAvatarUrl),
                    hasUpload: @js($hasUploaded),
                    removePhoto: false,
                    pickMascot(code, url) {
                        this.avatar = code;
                        this.preview = url;
                        this.removePhoto = true;
                        this.hasUpload = false;
                        const input = this.$el.querySelector('input[name=avatar_photo]');
                        if (input) input.value = '';
                    },
                    pickPhoto(e) {
                        const f = e.target?.files?.[0];
                        if (!f) return;
                        this.preview = URL.createObjectURL(f);
                        this.removePhoto = false;
                        this.hasUpload = true;
                    }
                }">
                @csrf
                <div class="space-y-1.5">
                    <label for="name" class="text-sm font-bold text-nyakola-forest hc-ink">Nama lengkap</label>
                    <input id="name" name="name" value="{{ old('name', $u->name) }}" required maxlength="120" class="nyakola-input">
                    @error('name')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1.5">
                    <label for="bio" class="text-sm font-bold text-nyakola-forest hc-ink">Bio singkat <span class="font-normal text-nyakola-forest/55 hc-muted">(opsional, maks. 160 karakter)</span></label>
                    <input id="bio" name="bio" value="{{ old('bio', $u->bio) }}" maxlength="160"
                        placeholder="{{ $u->isAdmin() ? 'Mis. Pengelola kurikulum dan penjaminan mutu modul NYAKOLA.' : 'Mis. Guru Fisika SMA, senang membimbing proyek energi terbarukan.' }}"
                        class="nyakola-input">
                    @error('bio')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1.5">
                    <label for="institution" class="text-sm font-bold text-nyakola-forest hc-ink">Instansi atau sekolah</label>
                    <input id="institution" name="institution" value="{{ old('institution', $u->institution) }}" maxlength="120"
                        placeholder="{{ $u->isAdmin() ? 'Mis. Tim Kurikulum NYAKOLA' : 'Mis. SMAN 1 Yogyakarta' }}"
                        class="nyakola-input">
                </div>

                <fieldset class="min-w-0 space-y-3">
                    <legend class="text-sm font-bold text-nyakola-forest hc-ink">Foto profil</legend>
                    <input type="hidden" name="avatar_code" :value="avatar">
                    <input type="hidden" name="remove_photo" :value="removePhoto ? 1 : 0">
                    <div class="flex flex-wrap items-center gap-4 p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/10 hc-panel" @change="pickPhoto($event)">
                        <img :src="preview" alt="Pratinjau foto profil" class="w-16 h-16 rounded-2xl bg-nyakola-mint object-cover border border-nyakola-forest/15 shrink-0">
                        <div class="flex-1 min-w-0 basis-48 space-y-1.5">
                            <x-file-input name="avatar_photo" accept="image/jpeg,image/png,image/webp" placeholder="Unggah foto sendiri (JPG/PNG/WebP, maks. 2 MB)" />
                            @error('avatar_photo')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
                            <template x-if="hasUpload">
                                <button type="button" @click="pickMascot('raka-ready', @js($avatarFile('raka-ready')))" class="text-xs font-bold text-nyakola-coral hover:underline">Hapus foto unggahan, pakai karakter NYAKOLA</button>
                            </template>
                        </div>
                    </div>
                    <p class="text-xs text-nyakola-forest/60 hc-muted">Atau pilih ilustrasi karakter NYAKOLA:</p>
                    <div class="grid grid-cols-5 sm:grid-cols-9 gap-2">
                        @foreach($avatars as $code => $label)
                            <button type="button" @click="pickMascot('{{ $code }}', @js($avatarFile($code)))" :aria-pressed="!hasUpload && avatar === '{{ $code }}'" title="{{ $label }}"
                                class="rounded-2xl p-0.5 border-2 transition" :class="!hasUpload && avatar === '{{ $code }}' ? 'border-nyakola-forest' : 'border-transparent hover:border-nyakola-forest/30'">
                                <img src="{{ $avatarFile($code) }}" alt="{{ $label }}" class="w-full aspect-square rounded-xl bg-nyakola-mint object-cover">
                            </button>
                        @endforeach
                    </div>
                </fieldset>

                <button type="submit" class="px-6 py-3 rounded-full nyakola-btn-primary text-sm">Simpan perubahan</button>
            </form>
        </section>

        {{-- Keamanan & akses cepat staf --}}
        <div class="min-w-0 lg:col-span-5 space-y-6">
            <section aria-labelledby="pwd-title" class="nyakola-surface rounded-[2rem] p-6 sm:p-7 space-y-4">
                <div class="space-y-1">
                    <h2 id="pwd-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Ganti kata sandi</h2>
                    <p class="text-xs text-nyakola-forest/65 hc-muted">Pakai sandi minimal 8 karakter yang tidak dipakai di tempat lain.</p>
                </div>
                <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                    @csrf
                    <div class="space-y-1">
                        <label for="current_password" class="text-xs font-bold text-nyakola-forest hc-ink">Kata sandi saat ini</label>
                        <x-password-input id="current_password" autocomplete="current-password" required />
                        @error('current_password')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
                    </div>
                    <div class="space-y-1">
                        <label for="new_password" class="text-xs font-bold text-nyakola-forest hc-ink">Kata sandi baru</label>
                        <x-password-input id="new_password" autocomplete="new-password" minlength="8" required />
                        @error('new_password')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
                    </div>
                    <div class="space-y-1">
                        <label for="new_password_confirmation" class="text-xs font-bold text-nyakola-forest hc-ink">Ulangi kata sandi baru</label>
                        <x-password-input id="new_password_confirmation" autocomplete="new-password" minlength="8" required />
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center min-h-11 px-6 rounded-full nyakola-btn-secondary text-sm">Perbarui kata sandi</button>
                </form>
            </section>

            <section aria-labelledby="quick-title" class="rounded-[2rem] bg-nyakola-mint/60 border border-nyakola-fresh/20 p-6 sm:p-7 space-y-3 hc-panel">
                <h2 id="quick-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Akses cepat</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @if($u->isAdmin())
                        <a href="{{ route('admin.dashboard', ['tab' => 'modul']) }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Tinjauan modul <span aria-hidden="true">→</span></a>
                        <a href="{{ route('admin.dashboard', ['tab' => 'pengguna']) }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Manajemen pengguna <span aria-hidden="true">→</span></a>
                        <a href="{{ route('admin.dashboard', ['tab' => 'mentor']) }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Lamaran mentor <span aria-hidden="true">→</span></a>
                        <a href="{{ route('emails.index', ['tab' => 'sistem']) }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Log email sistem <span aria-hidden="true">→</span></a>
                    @else
                        <a href="{{ route('mentor.dashboard') }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Ruang mentor <span aria-hidden="true">→</span></a>
                        <a href="{{ route('mentor.studio.create') }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Susun modul baru <span aria-hidden="true">→</span></a>
                        <a href="{{ route('forum.index') }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Balai Karsa <span aria-hidden="true">→</span></a>
                        <a href="{{ route('sessions.index') }}" class="inline-flex items-center justify-between min-h-11 px-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest text-xs font-bold text-nyakola-forest transition hc-panel">Ruang Bersama <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            </section>
        </div>
    </div>
@else
    @php
        $earnedCount = $badges->whereNotNull('earned')->count();
        // Kalender: kolom = pekan (Senin di atas). Sisipkan sel kosong agar hari pertama jatuh di baris yang benar.
        $calDays = array_keys($calendar);
        $lead = $calDays ? (\Illuminate\Support\Carbon::parse($calDays[0])->dayOfWeekIso - 1) : 0;
        $activeDays = collect($calendar)->filter(fn ($d) => $d['tetes'] > 0)->count();
        $level = fn ($t) => $t <= 0 ? 0 : ($t < 20 ? 1 : ($t < 40 ? 2 : ($t < 80 ? 3 : 4)));
    @endphp

    {{-- Identitas siswa --}}
    <section class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-7 sm:p-9 relative overflow-hidden">
        <svg class="absolute right-0 bottom-0 w-80 h-40 opacity-15 pointer-events-none" viewBox="0 0 320 160" aria-hidden="true">
            <path d="M0 160 C60 120 100 140 150 110 S240 60 320 70 V160Z" fill="#FED13A"/>
            <path d="M0 160 C80 140 130 150 190 130 S280 100 320 110 V160Z" fill="#68AC7B"/>
        </svg>
        <div class="relative flex flex-col sm:flex-row gap-6 sm:items-center">
            <img src="{{ $currentAvatarUrl }}" alt="" class="w-24 h-24 rounded-3xl bg-nyakola-mint object-cover border-2 border-white/15 shrink-0">
            <div class="space-y-1.5 flex-1 min-w-0">
                <h1 class="font-display font-extrabold text-3xl text-white">{{ $u->name }}</h1>
                <p class="text-sm text-nyakola-mint/85">
                    Kelas {{ $u->grade ?: '-' }}@if($u->institution) · {{ $u->institution }}@endif · bergabung {{ $u->created_at?->translatedFormat('F Y') }}
                </p>
                @if($u->bio)
                    <p class="text-sm text-nyakola-cream/90 max-w-xl">{{ $u->bio }}</p>
                @elseif($own)
                    <p class="text-sm text-nyakola-mint/60">Belum ada bio. Tambahkan satu kalimat tentang dirimu di bagian Pengaturan di bawah.</p>
                @endif
            </div>
        </div>
        <dl class="relative mt-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Runtut</dt>
                <dd class="font-display font-extrabold text-2xl text-white flex items-center gap-2"><x-runtut-icon :active="$streak['today_done']" class="w-5 h-5" /> {{ $streak['current'] }} hari</dd>
                <dd class="text-[11px] text-nyakola-mint/70">terpanjang {{ $streak['longest'] }} hari</dd>
            </div>
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Tetes</dt>
                <dd class="font-display font-extrabold text-2xl text-white flex items-center gap-2"><x-tetes-icon class="w-5 h-5" /> {{ number_format((int) $u->tetes_total, 0, ',', '.') }}</dd>
                <dd class="text-[11px] text-nyakola-mint/70">{{ $weekTetes }} pekan ini</dd>
            </div>
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Modul</dt>
                <dd class="font-display font-extrabold text-2xl text-white">{{ $counts['tuntas'] }} tuntas</dd>
                <dd class="text-[11px] text-nyakola-mint/70">{{ $counts['paham'] }} paham · {{ $counts['kokoh'] }} kokoh</dd>
            </div>
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Bersama</dt>
                <dd class="font-display font-extrabold text-2xl text-white">{{ $counts['bantu'] }} bantuan</dd>
                <dd class="text-[11px] text-nyakola-mint/70">pilihan penanya · {{ $counts['sesi'] }} sesi diikuti</dd>
            </div>
        </dl>
    </section>

    <div class="grid lg:grid-cols-3 gap-8 items-start">
        <div class="lg:col-span-2 min-w-0 space-y-8">

            {{-- Kalender --}}
            <section aria-labelledby="cal-title" class="nyakola-surface rounded-[2rem] p-6 sm:p-7 space-y-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="cal-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">12 pekan terakhir</h2>
                    <span class="text-xs font-semibold text-nyakola-forest/60 hc-muted">{{ $activeDays }} hari belajar</span>
                </div>
                <div class="overflow-x-auto pb-1">
                    <div class="flex gap-2">
                        <div class="grid grid-rows-7 gap-[3px] text-[9px] font-semibold text-nyakola-forest/45 pr-1" aria-hidden="true">
                            @foreach(['Sen', '', 'Rab', '', 'Jum', '', 'Min'] as $l)<span class="h-3 leading-3">{{ $l }}</span>@endforeach
                        </div>
                        <div class="nyakola-cal" role="img" aria-label="Kalender belajar: {{ $activeDays }} hari belajar dalam 12 pekan terakhir">
                            @for($i = 0; $i < $lead; $i++)<span style="visibility:hidden"></span>@endfor
                            @foreach($calendar as $day => $d)
                                <span data-l="{{ $level($d['tetes']) }}" @if($d['jeda'] && $d['tetes'] === 0) data-jeda="1" @endif
                                    title="{{ \Illuminate\Support\Carbon::parse($day)->translatedFormat('D, j M') }}: {{ $d['tetes'] > 0 ? $d['tetes'].' tetes' : ($d['jeda'] ? 'hari jeda dipakai' : 'tidak belajar') }}"></span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] text-nyakola-forest/60 hc-muted">
                    <span class="flex items-center gap-1.5">Sedikit <span class="nyakola-cal !flex !gap-[3px]"><span data-l="1"></span><span data-l="2"></span><span data-l="3"></span><span data-l="4"></span></span> Banyak</span>
                    <span class="flex items-center gap-1.5"><span class="nyakola-cal !flex"><span data-jeda="1"></span></span> Hari jeda dipakai</span>
                    <span>{{ $streak['freezes'] }} hari jeda tersimpan</span>
                </div>
            </section>

            {{-- Lencana --}}
            <section id="lencana" aria-labelledby="badge-title" class="space-y-4 scroll-mt-24">
                <div class="flex items-baseline justify-between">
                    <h2 id="badge-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Lencana</h2>
                    <span class="text-xs font-semibold text-nyakola-forest/60 hc-muted">{{ $earnedCount }} dari {{ $badges->count() }}</span>
                </div>
                <ul class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($badges as $b)
                        @continue(! $own && ! $b['earned'])
                        <li class="rounded-2xl p-4 flex gap-3 items-start border {{ $b['earned'] ? 'bg-white border-nyakola-forest/10' : 'bg-nyakola-forest/[0.03] border-dashed border-nyakola-forest/15' }} hc-panel">
                            <x-lencana :icon="$b['icon']" :earned="(bool) $b['earned']" class="w-11 h-11 shrink-0" />
                            <div class="min-w-0">
                                <p class="text-sm font-bold {{ $b['earned'] ? 'text-nyakola-forest' : 'text-nyakola-forest/55' }} leading-snug hc-ink">{{ $b['name'] }}</p>
                                <p class="text-[11px] leading-snug {{ $b['earned'] ? 'text-nyakola-forest/65' : 'text-nyakola-forest/50' }} hc-muted">{{ $b['desc'] }}</p>
                                @if($b['earned'])
                                    <p class="text-[10px] text-nyakola-fresh font-semibold mt-1">{{ $b['earned']->translatedFormat('j M Y') }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if(! $own && $earnedCount === 0)
                    <p class="text-sm text-nyakola-forest/60 hc-muted">Belum ada lencana.</p>
                @endif
            </section>

            {{-- Modul --}}
            <section aria-labelledby="mod-title" class="space-y-4">
                <h2 id="mod-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Perjalanan modul</h2>
                @forelse($progress as $p)
                    @php $stage = $p->stage(); @endphp
                    <a href="{{ route('learn.overview', $p->module->slug) }}" class="flex items-center gap-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest/30 p-3 transition hc-panel">
                        <span class="w-24 h-14 rounded-xl overflow-hidden shrink-0 relative"><x-module-art :module="$p->module" class="absolute inset-0 w-full h-full" /></span>
                        <span class="flex-1 min-w-0">
                            <span class="text-[11px] font-bold text-nyakola-fresh">{{ $p->module->code }}</span>
                            <span class="block font-bold text-nyakola-forest truncate hc-ink">{{ $p->module->title }}</span>
                        </span>
                        <ol class="hidden sm:flex gap-1" aria-label="Tangga penguasaan">
                            @foreach(['mulai', 'paham', 'tuntas', 'kokoh'] as $st)
                                @php $on = array_search($st, ['mulai', 'paham', 'tuntas', 'kokoh']) <= array_search($stage, ['mulai', 'paham', 'tuntas', 'kokoh']); @endphp
                                <li class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $on ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-forest/5 text-nyakola-forest/40' }}">{{ Curriculum::stageMeta($st)['label'] }}</li>
                            @endforeach
                        </ol>
                        <span class="sm:hidden text-[10px] font-bold px-2 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow">{{ Curriculum::stageMeta($stage)['label'] }}</span>
                    </a>
                @empty
                    <p class="text-sm text-nyakola-forest/60 hc-muted">Belum ada modul yang dimulai. @if($own)<a href="{{ route('dashboard') }}" class="font-bold text-nyakola-fresh underline underline-offset-4">Mulai dari dasbor</a>@endif</p>
                @endforelse
            </section>
        </div>

        <aside class="space-y-6">
            @if($own)
                {{-- Masih keliru --}}
                @if($misconceptions->isNotEmpty())
                    <section class="rounded-[2rem] bg-white border border-nyakola-coral/30 p-6 space-y-3 hc-panel">
                        <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Yang masih keliru</h2>
                        <p class="text-xs text-nyakola-forest/65 hc-muted">Dari ujian terakhir tiap modul: kamu yakin, tapi jawabannya keliru.</p>
                        <ul class="space-y-2">
                            @foreach($misconceptions as $mc)
                                <li class="text-xs text-nyakola-forest/85 p-3 rounded-xl bg-nyakola-cream/70 hc-panel">
                                    <span class="font-bold text-nyakola-fresh">{{ $mc['module']->code ?? '' }}{{ $mc['concept'] ? ' · '.$mc['concept'] : '' }}</span>
                                    <span class="block line-clamp-2">{{ $mc['stem'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                {{-- Riwayat tetes --}}
                <section class="nyakola-surface rounded-[2rem] p-6 space-y-3">
                    <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tetes terakhir</h2>
                    @forelse($recent as $ev)
                        <div class="flex items-start justify-between gap-3 text-xs">
                            <span class="text-nyakola-forest/80 leading-snug hc-ink">{{ $ev->label }}<span class="block text-[10px] text-nyakola-forest/45 hc-muted">{{ $ev->created_at?->diffForHumans() }}</span></span>
                            <span class="font-bold text-nyakola-sky shrink-0">+{{ $ev->amount }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-nyakola-forest/60 hc-muted">Belum ada. Tetes pertama datang dari langkah belajar pertamamu.</p>
                    @endforelse
                    <details class="text-xs text-nyakola-forest/70 pt-2 border-t border-nyakola-forest/10 hc-muted">
                        <summary class="cursor-pointer flex items-center min-h-11 font-bold text-nyakola-forest hc-ink">Dari mana tetes didapat?</summary>
                        <ul class="mt-2 space-y-1 leading-relaxed">
                            <li>Menyelesaikan bacaan satu topik: 10</li>
                            <li>Menyelesaikan misi di studio: 15</li>
                            <li>Menjawab soal latihan: 2 per soal</li>
                            <li>Cek awal: 1 per soal, ditambah 10 saat selesai</li>
                            <li>Evaluasi: 20</li>
                            <li>Paham (lulus evaluasi akhir): 40</li>
                            <li>Tuntas: 50 · Kokoh: 80</li>
                            <li>Membalas pertanyaan di Balai Karsa: 3 (pilihan penanya: 20)</li>
                            <li>Hadir di Ruang Bersama: 10</li>
                        </ul>
                        <p class="mt-2">Setiap langkah hanya dihitung sekali. Mengulang halaman yang sama tidak menambah tetes.</p>
                    </details>
                </section>
            @else
                <section class="nyakola-surface rounded-[2rem] p-6 space-y-3 text-sm text-nyakola-forest/75 hc-muted">
                    <p>Profil ini tampil karena {{ $u->firstName() }} memilih untuk muncul di komunitas belajar NYAKOLA.</p>
                    <div class="flex flex-wrap gap-2">
                        @if(auth()->user()?->isStudent())
                            <a href="{{ route('board') }}" class="inline-flex items-center min-h-11 px-4 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">Lihat Papan Pekan</a>
                        @endif
                        <a href="{{ route('forum.index') }}" class="inline-flex items-center min-h-11 px-4 rounded-full bg-white border border-nyakola-forest/15 text-nyakola-forest text-xs font-bold hc-panel">Buka Balai Karsa</a>
                    </div>
                </section>
            @endif
        </aside>
    </div>

    @if($own)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
            {{-- Pengaturan siswa --}}
            <section aria-labelledby="set-title" class="min-w-0 nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-5">
                <h2 id="set-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Pengaturan</h2>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5"
                    x-data="{
                        avatar: @js($u->avatar_code ?: 'raka-ready'),
                        preview: @js($currentAvatarUrl),
                        hasUpload: @js($hasUploaded),
                        removePhoto: false,
                        pickMascot(code, url) {
                            this.avatar = code;
                            this.preview = url;
                            this.removePhoto = true;
                            this.hasUpload = false;
                            const input = this.$el.querySelector('input[name=avatar_photo]');
                            if (input) input.value = '';
                        },
                        pickPhoto(e) {
                            const f = e.target?.files?.[0];
                            if (!f) return;
                            this.preview = URL.createObjectURL(f);
                            this.removePhoto = false;
                            this.hasUpload = true;
                        }
                    }">
                    @csrf
                    <div class="space-y-1.5">
                        <label for="name" class="text-sm font-bold text-nyakola-forest hc-ink">Nama</label>
                        <input id="name" name="name" value="{{ old('name', $u->name) }}" required maxlength="120" class="nyakola-input">
                        @error('name')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="bio" class="text-sm font-bold text-nyakola-forest hc-ink">Bio <span class="font-normal text-nyakola-forest/55 hc-muted">(opsional, maks. 160 karakter)</span></label>
                        <input id="bio" name="bio" value="{{ old('bio', $u->bio) }}" maxlength="160" placeholder="Mis. Suka merakit, sedang belajar vektor." class="nyakola-input">
                    </div>
                    <div class="space-y-1.5">
                        <label for="institution" class="text-sm font-bold text-nyakola-forest hc-ink">Sekolah <span class="font-normal text-nyakola-forest/55 hc-muted">(untuk Papan Pekan satu sekolah)</span></label>
                        <input id="institution" name="institution" value="{{ old('institution', $u->institution) }}" maxlength="120" placeholder="Mis. SMAN 1 Bandung" class="nyakola-input">
                    </div>
                    <fieldset class="min-w-0 space-y-3">
                        <legend class="text-sm font-bold text-nyakola-forest hc-ink">Foto profil</legend>
                        <input type="hidden" name="avatar_code" :value="avatar">
                        <input type="hidden" name="remove_photo" :value="removePhoto ? 1 : 0">
                        <div class="flex flex-wrap items-center gap-4 p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/10 hc-panel" @change="pickPhoto($event)">
                            <img :src="preview" alt="Pratinjau foto profil" class="w-14 h-14 rounded-2xl bg-nyakola-mint object-cover border border-nyakola-forest/15 shrink-0">
                            <div class="flex-1 min-w-0 basis-48 space-y-1.5">
                                <x-file-input name="avatar_photo" accept="image/jpeg,image/png,image/webp" placeholder="Unggah foto sendiri (JPG/PNG/WebP, maks. 2 MB)" />
                                @error('avatar_photo')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
                                <template x-if="hasUpload">
                                    <button type="button" @click="pickMascot('raka-ready', @js($avatarFile('raka-ready')))" class="text-xs font-bold text-nyakola-coral hover:underline">Hapus foto unggahan, pakai karakter NYAKOLA</button>
                                </template>
                            </div>
                        </div>
                        <p class="text-xs text-nyakola-forest/60 hc-muted">Atau pilih ilustrasi karakter NYAKOLA:</p>
                        <div class="grid grid-cols-5 sm:grid-cols-9 gap-2">
                            @foreach($avatars as $code => $label)
                                <button type="button" @click="pickMascot('{{ $code }}', @js($avatarFile($code)))" :aria-pressed="!hasUpload && avatar === '{{ $code }}'" title="{{ $label }}"
                                    class="rounded-2xl p-0.5 border-2 transition" :class="!hasUpload && avatar === '{{ $code }}' ? 'border-nyakola-forest' : 'border-transparent hover:border-nyakola-forest/30'">
                                    <img src="{{ $avatarFile($code) }}" alt="{{ $label }}" class="w-full aspect-square rounded-xl bg-nyakola-mint object-cover">
                                </button>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset class="min-w-0 space-y-2">
                        <legend class="text-sm font-bold text-nyakola-forest hc-ink">Target tetes harian</legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach($goals as $g => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="daily_goal" value="{{ $g }}" class="peer sr-only" @checked((int) old('daily_goal', $u->daily_goal) === $g)>
                                    <span class="block text-center rounded-2xl border-2 border-nyakola-forest/15 peer-checked:border-nyakola-forest peer-checked:bg-nyakola-mint px-3 py-2.5 peer-focus-visible:ring-2 peer-focus-visible:ring-nyakola-yellow hc-panel">
                                        <span class="block text-sm font-bold text-nyakola-forest hc-ink">{{ $label }}</span>
                                        <span class="block text-[11px] text-nyakola-forest/60 hc-muted">{{ $g }} tetes</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="text-[11px] text-nyakola-forest/55 hc-muted">Target harian tidak memengaruhi runtut. Runtut cukup dengan satu langkah belajar sehari.</p>
                    </fieldset>
                    <label class="flex items-start gap-3 cursor-pointer min-h-11 py-1">
                        <input type="hidden" name="leaderboard_visible" value="0">
                        <input type="checkbox" name="leaderboard_visible" value="1" @checked($u->leaderboard_visible) class="mt-0.5 w-5 h-5 shrink-0 accent-[#123F30]">
                        <span class="text-sm text-nyakola-forest hc-ink">Tampilkan aku di Papan Pekan<span class="block text-xs text-nyakola-forest/60 hc-muted">Siswa lain bisa melihat nama, foto, runtut, lencana, dan modul yang sedang kamu pelajari. Hasil ujian dan jawabanmu tidak pernah ditampilkan.</span></span>
                    </label>
                    <button type="submit" class="px-6 py-3 rounded-full nyakola-btn-primary text-sm">Simpan perubahan</button>
                </form>
            </section>

            {{-- Pendamping & kata sandi --}}
            <div class="min-w-0 space-y-6">
                <section id="pendamping" aria-labelledby="guard-title" class="rounded-[2rem] bg-nyakola-mint/60 border border-nyakola-fresh/20 p-6 sm:p-8 space-y-4 scroll-mt-24 hc-panel" x-data="{ copied: false }">
                    <h2 id="guard-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Ajak orang tua atau kakak mendampingi</h2>
                    <p class="text-sm text-nyakola-forest/80 leading-relaxed hc-muted">Buat tautan khusus lalu kirimkan ke orang yang mendampingimu belajar. Lewat tautan itu mereka bisa melihat:</p>
                    <ul class="text-sm text-nyakola-forest/80 space-y-1.5 list-disc pl-5 hc-muted">
                        <li>hari-hari kamu belajar dan runtutmu,</li>
                        <li>modul yang sedang dan sudah kamu kuasai,</li>
                        <li>konsep yang masih keliru, dan cara membantumu tanpa harus menguasai materinya.</li>
                    </ul>
                    <p class="text-xs text-nyakola-forest/60 hc-muted">Mereka tidak bisa mengubah apa pun, tidak perlu akun, dan kamu bisa mematikan tautannya kapan saja.</p>
                    @if($guardianUrl)
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" readonly value="{{ $guardianUrl }}" class="nyakola-input text-xs" onclick="this.select()" aria-label="Tautan pendamping">
                            <button type="button" class="shrink-0 px-5 py-2.5 rounded-full nyakola-btn-secondary text-xs"
                                @click="navigator.clipboard.writeText(@js($guardianUrl)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                                x-text="copied ? 'Tersalin' : 'Salin tautan'">Salin tautan</button>
                        </div>
                        <div class="flex flex-wrap gap-3 items-center">
                            <a href="https://wa.me/?text={{ urlencode('Ini tautan untuk melihat perkembangan belajarku di NYAKOLA: '.$guardianUrl) }}" target="_blank" rel="noopener" class="text-xs font-bold px-4 py-2 rounded-full bg-white text-nyakola-forest border border-nyakola-forest/15 hover:border-nyakola-forest hc-panel">Kirim lewat WhatsApp</a>
                            <form method="POST" action="{{ route('profile.guardian.revoke') }}" onsubmit="return confirm('Matikan tautan pendamping? Tautan lama tidak bisa dibuka lagi.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-bold text-nyakola-coral hover:underline">Matikan tautan</button>
                            </form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('profile.guardian.create') }}">
                            @csrf
                            <button type="submit" class="px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Buat tautan pendamping</button>
                        </form>
                    @endif
                </section>

                <details class="nyakola-surface rounded-[2rem] p-6 sm:p-7" @if($passErrors) open @endif>
                    <summary class="cursor-pointer list-none flex items-center justify-between gap-3 font-display font-bold text-lg text-nyakola-forest hc-ink min-h-11">
                        <span>Ganti kata sandi</span>
                        <span class="text-xs font-bold text-nyakola-fresh">Atur</span>
                    </summary>
                    <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4">
                        @csrf
                        <div class="space-y-1">
                            <label for="current_password" class="text-xs font-bold text-nyakola-forest hc-ink">Kata sandi saat ini</label>
                            <x-password-input id="current_password" autocomplete="current-password" required />
                            @error('current_password')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1">
                            <label for="new_password" class="text-xs font-bold text-nyakola-forest hc-ink">Kata sandi baru</label>
                            <x-password-input id="new_password" autocomplete="new-password" minlength="8" required />
                            @error('new_password')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
                        </div>
                        <div class="space-y-1">
                            <label for="new_password_confirmation" class="text-xs font-bold text-nyakola-forest hc-ink">Ulangi kata sandi baru</label>
                            <x-password-input id="new_password_confirmation" autocomplete="new-password" minlength="8" required />
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center min-h-11 px-6 rounded-full nyakola-btn-secondary text-sm">Perbarui kata sandi</button>
                    </form>
                </details>
            </div>
        </div>
    @endif
@endif

@if($own)
    {{-- Data dan akun: hak unduh dan hapus (Kebijakan privasi) --}}
    <section id="data-akun" aria-labelledby="data-title" class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-5 scroll-mt-24"
        x-data="{ confirmOpen: {{ $errors->has('delete_password') ? 'true' : 'false' }} }">
        <div class="space-y-1.5">
            <h2 id="data-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Data dan akunmu</h2>
            <p class="text-sm text-nyakola-forest/75 hc-muted">Kamu bisa mengunduh semua data yang disimpan NYAKOLA tentangmu, atau menghapus akunmu. Penjelasannya ada di <a href="{{ route('privasi') }}" class="font-bold text-nyakola-fresh underline underline-offset-2">Kebijakan privasi</a>.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('profile.export') }}" class="inline-flex items-center justify-center min-h-11 px-6 rounded-full nyakola-btn-secondary text-sm">Unduh dataku</a>
            @unless($u->isAdmin())
                <button type="button" @click="confirmOpen = true" x-show="!confirmOpen" class="inline-flex items-center justify-center min-h-11 px-6 rounded-full border-2 border-nyakola-coral/50 text-nyakola-coral font-bold text-sm hover:bg-[#FCE6E2]">Hapus akun…</button>
            @endunless
        </div>
        @unless($u->isAdmin())
            <form method="POST" action="{{ route('profile.destroy') }}" x-show="confirmOpen" style="display:none" class="rounded-2xl border-2 border-nyakola-coral/40 bg-[#FCE6E2]/60 p-5 space-y-4 hc-panel">
                @csrf @method('DELETE')
                <div class="space-y-1">
                    <h3 class="font-bold text-nyakola-forest hc-ink">Hapus akun untuk selamanya?</h3>
                    <p class="text-sm text-nyakola-forest/80 hc-muted">Kemajuan, jawaban, tetes, lencana, percakapan dengan Bara, serta pertanyaan dan jawabanmu di Balai Karsa ikut terhapus dan tidak bisa dikembalikan. Unduh datamu dulu bila ingin menyimpannya.</p>
                    @if($u->isMentor())<p class="text-sm text-nyakola-forest/80 hc-muted">Modul yang kamu susun tetap tersedia untuk siswa, dan namamu tetap tercatat sebagai penyusunnya.</p>@endif
                </div>
                <div class="space-y-1.5 max-w-sm">
                    <label for="delete_password" class="block text-sm font-bold text-nyakola-forest hc-ink">Tulis kata sandimu untuk memastikan</label>
                    <x-password-input id="delete_password" autocomplete="current-password" required />
                    @error('delete_password')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
                </div>
                <div class="flex flex-col sm:flex-row gap-3">
                    <button type="submit" class="inline-flex items-center justify-center min-h-11 px-6 rounded-full bg-nyakola-coral text-white font-bold text-sm hover:bg-nyakola-forest">Ya, hapus akunku</button>
                    <button type="button" @click="confirmOpen = false" class="inline-flex items-center justify-center min-h-11 px-6 rounded-full text-sm font-bold text-nyakola-forest hover:bg-nyakola-mint">Batal</button>
                </div>
            </form>
        @else
            <p class="text-xs text-nyakola-forest/60 hc-muted">Akun admin dihapus oleh admin lain lewat Panel admin, supaya NYAKOLA tidak pernah kehilangan pengelola.</p>
        @endunless
    </section>
@endif
</div>
@endsection
